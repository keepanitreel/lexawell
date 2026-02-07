<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { PanelRightOpen } from 'lucide-vue-next';
import { ref } from 'vue';
import ChatInput from '@/components/chat/ChatInput.vue';
import ChatPanel from '@/components/chat/ChatPanel.vue';
import ChatSidebar from '@/components/chat/ChatSidebar.vue';
import ContextPanel from '@/components/chat/ContextPanel.vue';
import { Button } from '@/components/ui/button';
import { useChat } from '@/composables/useChat';
import ChatLayout from '@/layouts/ChatLayout.vue';
import { index as conversationsIndex } from '@/routes/conversations';

const props = defineProps<{
    conversation: {
        id: number;
        title: string;
        status: string;
        agent: { id: number; name: string; icon: string; slug: string } | null;
        messages: Array<{
            id: number;
            role: 'user' | 'assistant' | 'tool';
            content: string | null;
            metadata: Record<string, unknown> | null;
            created_at: string;
        }>;
    };
    conversations: Array<{
        id: number;
        title: string;
        status: string;
        agent: { id: number; name: string; icon: string } | null;
        messages_count: number;
        created_at: string;
        updated_at: string;
    }>;
    agents: Array<{
        id: number;
        name: string;
        slug: string;
        icon: string;
        description: string;
    }>;
}>();

const chatLayout = ref<InstanceType<typeof ChatLayout> | null>(null);

const { messages, isStreaming, currentToolCall, error, sendMessage } = useChat(
    props.conversation.id,
    props.conversation.messages,
);

function handleNewConversation() {
    router.visit(conversationsIndex.url());
}

function handleSend(content: string) {
    sendMessage(content);
}
</script>

<template>
    <Head :title="conversation.title ?? 'Conversation'" />

    <ChatLayout ref="chatLayout">
        <template #sidebar>
            <ChatSidebar
                :conversations="conversations"
                :active-conversation-id="conversation.id"
                @new-conversation="handleNewConversation"
            />
        </template>

        <div class="flex h-full flex-col">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-border px-4 py-2">
                <div class="flex items-center gap-2">
                    <span class="text-lg">{{ conversation.agent?.icon ?? '🤖' }}</span>
                    <div>
                        <h1 class="text-sm font-medium text-foreground">{{ conversation.title }}</h1>
                        <p class="text-xs text-muted-foreground">{{ conversation.agent?.name ?? 'Assistant' }}</p>
                    </div>
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    @click="chatLayout?.toggleContextPanel()"
                >
                    <PanelRightOpen class="size-4" />
                </Button>
            </div>

            <!-- Error banner -->
            <div v-if="error" class="border-b border-destructive/20 bg-destructive/10 px-4 py-2 text-sm text-destructive">
                {{ error }}
            </div>

            <!-- Messages -->
            <ChatPanel
                :messages="messages"
                :agent="conversation.agent"
                :is-streaming="isStreaming"
                :current-tool-call="currentToolCall"
            />

            <!-- Input -->
            <ChatInput
                :disabled="isStreaming"
                @send="handleSend"
            />
        </div>

        <template #context>
            <ContextPanel
                :messages="messages"
                @close="chatLayout?.toggleContextPanel()"
            />
        </template>
    </ChatLayout>
</template>
