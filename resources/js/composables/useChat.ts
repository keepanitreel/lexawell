import { ref } from 'vue';
import { sendMessage as sendMessageAction } from '@/actions/App/Http/Controllers/ConversationController';

export type ChatMessage = {
    id: number | string;
    role: 'user' | 'assistant' | 'tool';
    content: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

export type ToolCall = {
    name: string;
    status: string;
};

function getCsrfHeaders(): Record<string, string> {
    // Prefer the XSRF-TOKEN cookie (refreshed by Laravel on every response, stays current with SPA navigation)
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    if (match) {
        return { 'X-XSRF-TOKEN': decodeURIComponent(match[1]) };
    }

    // Fallback to meta tag (only set on initial full page load)
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    return { 'X-CSRF-TOKEN': token };
}

export function useChat(conversationId: number, initialMessages: ChatMessage[] = []) {
    const messages = ref<ChatMessage[]>([...initialMessages]);
    const isStreaming = ref(false);
    const currentToolCall = ref<ToolCall | null>(null);
    const error = ref<string | null>(null);
    const title = ref<string | null>(null);

    async function sendMessage(content: string) {
        if (isStreaming.value) return;

        error.value = null;

        const userMessage: ChatMessage = {
            id: `temp-${Date.now()}`,
            role: 'user',
            content,
            metadata: null,
            created_at: new Date().toISOString(),
        };
        messages.value.push(userMessage);

        isStreaming.value = true;
        let assistantMessage: ChatMessage | null = null;

        try {
            const url = sendMessageAction.url(conversationId);

            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...getCsrfHeaders(),
                },
                body: JSON.stringify({ message: content }),
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const reader = response.body?.getReader();
            if (!reader) throw new Error('No response body');

            const decoder = new TextDecoder();
            let buffer = '';

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                buffer += decoder.decode(value, { stream: true });
                const lines = buffer.split('\n');
                buffer = lines.pop() ?? '';

                for (const line of lines) {
                    if (!line.startsWith('data: ')) continue;

                    const jsonStr = line.slice(6).trim();
                    if (!jsonStr) continue;

                    try {
                        const event = JSON.parse(jsonStr);
                        handleSSEEvent(event);
                    } catch {
                        // Skip malformed JSON
                    }
                }
            }

            // Process remaining buffer
            if (buffer.startsWith('data: ')) {
                try {
                    const event = JSON.parse(buffer.slice(6).trim());
                    handleSSEEvent(event);
                } catch {
                    // Skip
                }
            }
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'An error occurred';
        } finally {
            isStreaming.value = false;
            currentToolCall.value = null;
        }

        function handleSSEEvent(event: Record<string, unknown>) {
            switch (event.type) {
                case 'content_delta': {
                    if (!assistantMessage) {
                        assistantMessage = {
                            id: `stream-${Date.now()}`,
                            role: 'assistant',
                            content: '',
                            metadata: null,
                            created_at: new Date().toISOString(),
                        };
                        messages.value.push(assistantMessage);
                    }
                    assistantMessage.content = (assistantMessage.content ?? '') + (event.content as string);
                    // Trigger reactivity
                    messages.value = [...messages.value];
                    break;
                }
                case 'tool_call': {
                    currentToolCall.value = {
                        name: event.tool as string,
                        status: 'running',
                    };
                    break;
                }
                case 'tool_result': {
                    currentToolCall.value = null;
                    const toolMessage: ChatMessage = {
                        id: `tool-${Date.now()}`,
                        role: 'tool',
                        content: typeof event.result === 'string' ? event.result : JSON.stringify(event.result),
                        metadata: {
                            tool_name: event.tool as string,
                            tool_result: event.result,
                        },
                        created_at: new Date().toISOString(),
                    };
                    messages.value.push(toolMessage);
                    break;
                }
                case 'title_updated': {
                    title.value = event.title as string;
                    document.title = `${event.title} - Supportable`;
                    break;
                }
                case 'message_complete': {
                    if (assistantMessage && event.message_id) {
                        assistantMessage.id = event.message_id as number;
                    }
                    assistantMessage = null;
                    break;
                }
                case 'error': {
                    error.value = (event.message as string) ?? 'An error occurred';
                    break;
                }
            }
        }
    }

    return {
        messages,
        isStreaming,
        currentToolCall,
        error,
        title,
        sendMessage,
    };
}
