<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{
    conversation: {
        id: number;
        title: string;
        status: string;
        agent: { id: number; name: string; icon: string; slug: string } | null;
        messages: Array<{
            id: number;
            role: string;
            content: string | null;
            metadata: Record<string, unknown> | null;
            created_at: string;
        }>;
    };
    agents: Array<{
        id: number;
        name: string;
        slug: string;
        icon: string;
        description: string;
    }>;
}>();
</script>

<template>
    <Head :title="conversation.title ?? 'Conversation'" />

    <AppLayout>
        <div class="p-6">
            <h1 class="text-2xl font-bold text-white">{{ conversation.title }}</h1>
            <p class="mt-2 text-zinc-400">Chat interface coming in the frontend phase.</p>
        </div>
    </AppLayout>
</template>
