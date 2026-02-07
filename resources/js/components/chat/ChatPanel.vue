<script setup lang="ts">
import { nextTick, onMounted, onUpdated, ref, watch } from 'vue';
import ToolIndicator from './ToolIndicator.vue';

type Message = {
    id: number | string;
    role: 'user' | 'assistant' | 'tool';
    content: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

type Agent = {
    id: number;
    name: string;
    icon: string;
    slug: string;
};

const props = defineProps<{
    messages: Message[];
    agent: Agent | null;
    isStreaming?: boolean;
    currentToolCall?: { name: string; status: string } | null;
}>();

const messagesContainer = ref<HTMLElement | null>(null);

function scrollToBottom() {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
        }
    });
}

onMounted(scrollToBottom);
onUpdated(scrollToBottom);

watch(
    () => props.messages.length,
    () => scrollToBottom(),
);

function isToolMessage(message: Message): boolean {
    return message.role === 'tool' || (message.metadata?.tool_call != null);
}

function getToolInfo(message: Message): { name: string; result: unknown } | null {
    if (!message.metadata) return null;
    return {
        name: (message.metadata.tool_name as string) ?? 'Tool',
        result: message.metadata.tool_result ?? message.content,
    };
}
</script>

<template>
    <div ref="messagesContainer" class="flex-1 overflow-y-auto px-4 py-6">
        <div class="mx-auto max-w-3xl space-y-4">
            <div
                v-for="message in messages"
                :key="message.id"
                class="flex"
                :class="{ 'justify-end': message.role === 'user' }"
            >
                <!-- User message -->
                <div
                    v-if="message.role === 'user'"
                    class="max-w-[80%] rounded-xl border border-primary/20 bg-primary/10 px-4 py-2.5"
                >
                    <p class="whitespace-pre-wrap text-sm text-foreground">{{ message.content }}</p>
                </div>

                <!-- Tool invocation -->
                <div
                    v-else-if="isToolMessage(message)"
                    class="w-full max-w-[80%]"
                >
                    <div class="rounded-lg border border-secondary/20 bg-secondary/10 px-3 py-2">
                        <div class="flex items-center gap-2 text-xs text-secondary">
                            <span class="font-medium">{{ getToolInfo(message)?.name ?? 'Tool' }}</span>
                        </div>
                        <div v-if="message.content" class="mt-1.5 text-xs text-muted-foreground">
                            <pre class="max-h-40 overflow-auto whitespace-pre-wrap font-mono">{{ message.content }}</pre>
                        </div>
                    </div>
                </div>

                <!-- Assistant message -->
                <div
                    v-else
                    class="flex max-w-[80%] gap-2.5"
                >
                    <div class="mt-0.5 shrink-0 text-lg">
                        {{ agent?.icon ?? '🤖' }}
                    </div>
                    <div class="min-w-0 rounded-xl border border-border bg-card px-4 py-2.5">
                        <div class="mb-1 text-xs font-medium text-muted-foreground">
                            {{ agent?.name ?? 'Assistant' }}
                        </div>
                        <div class="whitespace-pre-wrap text-sm text-foreground">{{ message.content }}</div>
                    </div>
                </div>
            </div>

            <!-- Streaming tool indicator -->
            <ToolIndicator
                v-if="currentToolCall"
                :tool-name="currentToolCall.name"
                :status="currentToolCall.status"
            />

            <!-- Streaming typing indicator -->
            <div v-if="isStreaming && !currentToolCall" class="flex gap-2.5">
                <div class="mt-0.5 shrink-0 text-lg">{{ agent?.icon ?? '🤖' }}</div>
                <div class="rounded-xl border border-border bg-card px-4 py-2.5">
                    <div class="flex gap-1">
                        <span class="size-1.5 animate-bounce rounded-full bg-muted-foreground" style="animation-delay: 0ms" />
                        <span class="size-1.5 animate-bounce rounded-full bg-muted-foreground" style="animation-delay: 150ms" />
                        <span class="size-1.5 animate-bounce rounded-full bg-muted-foreground" style="animation-delay: 300ms" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
