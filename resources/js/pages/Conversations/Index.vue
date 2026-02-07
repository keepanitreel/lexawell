<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{
    conversations: Array<{
        id: number;
        title: string;
        status: string;
        agent: { id: number; name: string; icon: string } | null;
        messages_count: number;
    }>;
}>();
</script>

<template>
    <Head title="Conversations" />

    <AppLayout>
        <div class="p-6">
            <h1 class="text-2xl font-bold text-white">Conversations</h1>
            <p class="mt-2 text-zinc-400">Chat interface coming in the frontend phase.</p>
        </div>
    </AppLayout>
</template>
