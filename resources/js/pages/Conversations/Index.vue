<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AgentSelector from '@/components/chat/AgentSelector.vue';
import ChatSidebar from '@/components/chat/ChatSidebar.vue';
import ChatLayout from '@/layouts/ChatLayout.vue';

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
        icon: string;
        description: string;
        supported_data_source_types?: string[] | null;
    }>;
}>();

</script>

<template>
    <Head title="Conversations" />

    <ChatLayout>
        <template #sidebar>
            <ChatSidebar :conversations="conversations" />
        </template>

        <AgentSelector :agents="agents" />
    </ChatLayout>
</template>
