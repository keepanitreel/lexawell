<script setup lang="ts">
import { Database, Loader2, Send, Sparkles } from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';
import DataSourceContextController from '@/actions/App/Http/Controllers/DataSourceContextController';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { getCsrfHeaders } from '@/lib/utils';

type ChatMessage = {
    role: 'user' | 'assistant' | 'tool';
    content: string;
    toolName?: string;
};

const props = defineProps<{
    type: string;
    configuration?: Record<string, unknown>;
    dataSourceId?: number;
    modelValue: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const open = ref(false);
const messages = ref<ChatMessage[]>([]);
const inputMessage = ref('');
const isStreaming = ref(false);
const toolActivity = ref<string | null>(null);
const error = ref<string | null>(null);
const messagesContainer = ref<HTMLElement | null>(null);
const textarea = ref<HTMLTextAreaElement | null>(null);

function scrollToBottom() {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop =
                messagesContainer.value.scrollHeight;
        }
    });
}

watch(open, (isOpen) => {
    if (isOpen && messages.value.length === 0) {
        sendToApi([
            {
                role: 'user',
                content:
                    'Please analyze my data source and suggest a context description.',
            },
        ]);
    }
});

async function sendToApi(chatMessages: ChatMessage[]) {
    isStreaming.value = true;
    toolActivity.value = null;
    error.value = null;

    let assistantMessage: ChatMessage = { role: 'assistant', content: '' };
    messages.value.push(assistantMessage);
    scrollToBottom();

    try {
        const url = DataSourceContextController.url();

        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'text/event-stream',
                'X-Requested-With': 'XMLHttpRequest',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                type: props.type,
                configuration: props.configuration ?? null,
                data_source_id: props.dataSourceId ?? null,
                messages: chatMessages,
                current_context: props.modelValue || null,
            }),
        });

        if (!response.ok) {
            const body = await response.json().catch(() => null);
            throw new Error(
                body?.message ||
                    `HTTP ${response.status}: ${response.statusText}`,
            );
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
                    if (event.type === 'content_delta') {
                        assistantMessage.content += event.content;
                        messages.value = [...messages.value];
                        scrollToBottom();
                    } else if (event.type === 'tool_call') {
                        toolActivity.value =
                            event.tool === 'sql_query'
                                ? 'Running SQL query...'
                                : `Using ${event.tool}...`;
                        scrollToBottom();
                    } else if (event.type === 'tool_result') {
                        toolActivity.value = null;
                        messages.value.push({
                            role: 'tool',
                            content: event.result,
                            toolName: event.tool,
                        });
                        // Start a new assistant message for the next response
                        assistantMessage = { role: 'assistant', content: '' };
                        messages.value.push(assistantMessage);
                        messages.value = [...messages.value];
                        scrollToBottom();
                    } else if (event.type === 'error') {
                        error.value = event.message;
                    }
                } catch {
                    // Skip malformed JSON
                }
            }
        }

        // Clean up empty trailing assistant message
        const last = messages.value[messages.value.length - 1];
        if (last?.role === 'assistant' && !last.content) {
            messages.value.pop();
            messages.value = [...messages.value];
        }
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
    } finally {
        isStreaming.value = false;
        toolActivity.value = null;
    }
}

function sendMessage() {
    const content = inputMessage.value.trim();
    if (!content || isStreaming.value) return;

    messages.value.push({ role: 'user', content });
    inputMessage.value = '';
    scrollToBottom();

    if (textarea.value) {
        textarea.value.style.height = 'auto';
    }

    sendToApi([...messages.value]);
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

function autoResize() {
    if (!textarea.value) return;
    textarea.value.style.height = 'auto';
    textarea.value.style.height =
        Math.min(textarea.value.scrollHeight, 120) + 'px';
}

function extractContextBlock(content: string): string | null {
    const match = content.match(/```context\n([\s\S]*?)```/);
    return match ? match[1].trim() : null;
}

function applyContext(content: string) {
    const extracted = extractContextBlock(content);
    if (extracted) {
        emit('update:modelValue', extracted);
        open.value = false;
    }
}

function hasContextBlock(content: string): boolean {
    return /```context\n[\s\S]*?```/.test(content);
}
</script>

<template>
    <Button
        variant="ghost"
        size="sm"
        class="h-6 gap-1 px-2 text-xs text-muted-foreground hover:text-primary"
        @click="open = true"
    >
        <Sparkles class="size-3.5" />
        AI assist
    </Button>

    <Sheet v-model:open="open">
        <SheetContent side="right" class="flex w-full flex-col sm:max-w-lg">
            <SheetHeader>
                <SheetTitle class="flex items-center gap-2">
                    <Sparkles class="size-4" />
                    AI Context Assistant
                </SheetTitle>
                <SheetDescription>
                    Chat with AI to help describe your data source.
                </SheetDescription>
            </SheetHeader>

            <!-- Messages -->
            <div ref="messagesContainer" class="flex-1 overflow-y-auto px-1">
                <div class="space-y-3 py-4">
                    <template v-for="(msg, index) in messages" :key="index">
                        <!-- Tool result message -->
                        <div
                            v-if="msg.role === 'tool'"
                            class="flex justify-start"
                        >
                            <div
                                class="max-w-[85%] rounded-lg border border-border bg-background px-3 py-2 text-xs"
                            >
                                <div
                                    class="mb-1 flex items-center gap-1.5 font-medium text-muted-foreground"
                                >
                                    <Database class="size-3" />
                                    {{
                                        msg.toolName === 'sql_query'
                                            ? 'Query Result'
                                            : msg.toolName
                                    }}
                                </div>
                                <pre
                                    class="max-h-32 overflow-auto font-mono text-[11px] whitespace-pre-wrap text-foreground"
                                    >{{ msg.content }}</pre
                                >
                            </div>
                        </div>

                        <!-- User / Assistant message -->
                        <div
                            v-else
                            class="flex"
                            :class="
                                msg.role === 'user'
                                    ? 'justify-end'
                                    : 'justify-start'
                            "
                        >
                            <div
                                class="max-w-[85%] rounded-lg px-3 py-2 text-sm"
                                :class="
                                    msg.role === 'user'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-foreground'
                                "
                            >
                                <div class="whitespace-pre-wrap">
                                    {{ msg.content }}
                                </div>

                                <Button
                                    v-if="
                                        msg.role === 'assistant' &&
                                        hasContextBlock(msg.content) &&
                                        !isStreaming
                                    "
                                    size="sm"
                                    class="mt-2"
                                    @click="applyContext(msg.content)"
                                >
                                    Apply suggestion
                                </Button>
                            </div>
                        </div>
                    </template>

                    <!-- Tool activity indicator -->
                    <div v-if="toolActivity" class="flex justify-start">
                        <div
                            class="flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs text-muted-foreground"
                        >
                            <Loader2 class="size-3 animate-spin" />
                            {{ toolActivity }}
                        </div>
                    </div>

                    <!-- Thinking indicator -->
                    <div
                        v-if="
                            isStreaming &&
                            !toolActivity &&
                            messages[messages.length - 1]?.content === ''
                        "
                        class="flex justify-start"
                    >
                        <div
                            class="flex items-center gap-1.5 rounded-lg bg-muted px-3 py-2 text-sm text-muted-foreground"
                        >
                            <Loader2 class="size-3.5 animate-spin" />
                            Thinking...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error -->
            <div v-if="error" class="px-1 pb-2">
                <p
                    class="rounded-md bg-destructive/10 px-3 py-2 text-xs text-destructive"
                >
                    {{ error }}
                </p>
            </div>

            <!-- Input -->
            <div class="border-t border-border px-1 pt-3 pb-1">
                <div class="flex items-end gap-2">
                    <textarea
                        ref="textarea"
                        v-model="inputMessage"
                        rows="1"
                        :disabled="isStreaming"
                        placeholder="Describe your data or ask a question..."
                        class="max-h-[120px] min-h-[36px] flex-1 resize-none rounded-md border border-border bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:ring-1 focus:ring-ring focus:outline-none disabled:opacity-50"
                        @input="autoResize"
                        @keydown="handleKeydown"
                    />
                    <Button
                        size="icon-sm"
                        :disabled="!inputMessage.trim() || isStreaming"
                        @click="sendMessage"
                    >
                        <Send class="size-4" />
                    </Button>
                </div>
                <p class="mt-1.5 px-1 text-[10px] text-muted-foreground">
                    <kbd class="rounded border border-border px-1 py-0.5"
                        >Enter</kbd
                    >
                    to send
                </p>
            </div>
        </SheetContent>
    </Sheet>
</template>
