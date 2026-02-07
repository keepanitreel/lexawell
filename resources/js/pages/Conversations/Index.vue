<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AgentSelector from '@/components/chat/AgentSelector.vue';
import ChatSidebar from '@/components/chat/ChatSidebar.vue';
import ChatLayout from '@/layouts/ChatLayout.vue';
import { index as conversationsIndex } from '@/routes/conversations';

const props = defineProps<{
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
        supported_data_source_types?: string[] | null;
    }>;
}>();

function handleNewConversation() {
    router.visit(conversationsIndex.url());
}
</script>

<template>
    <Head title="Conversations" />

    <ChatLayout>
        <template #sidebar>
            <ChatSidebar
                :conversations="conversations"
                @new-conversation="handleNewConversation"
            />
        </template>

        <AgentSelector :agents="agents" />
    </ChatLayout>
</template>
