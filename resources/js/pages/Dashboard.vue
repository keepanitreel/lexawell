<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Bot,
    Database,
    MessageSquare,
    Plus,
    ArrowRight,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

defineProps<{
    stats: {
        agents: number;
        dataSources: number;
        conversations: number;
    };
    recentConversations: Array<{
        id: number;
        title: string | null;
        status: string;
        agent: { id: number; name: string; icon: string } | null;
        updated_at: string;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

function formatDate(dateStr: string): string {
    const date = new Date(dateStr);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);

    if (diffMins < 1) {
        return 'Just now';
    }
    if (diffMins < 60) {
        return `${diffMins}m ago`;
    }
    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) {
        return `${diffHours}h ago`;
    }
    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) {
        return `${diffDays}d ago`;
    }
    return date.toLocaleDateString();
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Welcome -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Control Center
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Overview of your workspace at a glance.
                </p>
            </div>

            <!-- Stats cards -->
            <div class="grid gap-4 sm:grid-cols-3">
                <Link
                    href="/agents"
                    class="group rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-primary/30 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-500/10"
                        >
                            <Bot class="h-5 w-5 text-indigo-500" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-muted-foreground opacity-0 transition group-hover:opacity-100"
                        />
                    </div>
                    <div class="mt-3">
                        <p class="text-2xl font-bold">{{ stats.agents }}</p>
                        <p class="text-sm text-muted-foreground">Agents</p>
                    </div>
                </Link>

                <Link
                    href="/data-sources"
                    class="group rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-primary/30 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-500/10"
                        >
                            <Database class="h-5 w-5 text-purple-500" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-muted-foreground opacity-0 transition group-hover:opacity-100"
                        />
                    </div>
                    <div class="mt-3">
                        <p class="text-2xl font-bold">
                            {{ stats.dataSources }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            Data Sources
                        </p>
                    </div>
                </Link>

                <Link
                    href="/conversations"
                    class="group rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-primary/30 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-cyan-500/10"
                        >
                            <MessageSquare class="h-5 w-5 text-cyan-500" />
                        </div>
                        <ArrowRight
                            class="h-4 w-4 text-muted-foreground opacity-0 transition group-hover:opacity-100"
                        />
                    </div>
                    <div class="mt-3">
                        <p class="text-2xl font-bold">
                            {{ stats.conversations }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            Conversations
                        </p>
                    </div>
                </Link>
            </div>

            <!-- Quick actions + Recent conversations -->
            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Quick actions -->
                <div
                    class="rounded-xl border border-border bg-card p-5 shadow-sm"
                >
                    <h2
                        class="mb-4 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        Quick Actions
                    </h2>
                    <div class="grid gap-3">
                        <Link
                            href="/conversations"
                            class="flex items-center gap-3 rounded-lg border border-border p-3 transition hover:bg-muted/50"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-md bg-cyan-500/10"
                            >
                                <Plus class="h-4 w-4 text-cyan-500" />
                            </div>
                            <div>
                                <p class="text-sm font-medium">
                                    New Conversation
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Start chatting with your data
                                </p>
                            </div>
                        </Link>
                        <Link
                            href="/agents/create"
                            class="flex items-center gap-3 rounded-lg border border-border p-3 transition hover:bg-muted/50"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-md bg-indigo-500/10"
                            >
                                <Plus class="h-4 w-4 text-indigo-500" />
                            </div>
                            <div>
                                <p class="text-sm font-medium">Create Agent</p>
                                <p class="text-xs text-muted-foreground">
                                    Configure a new AI agent
                                </p>
                            </div>
                        </Link>
                        <Link
                            href="/data-sources/create"
                            class="flex items-center gap-3 rounded-lg border border-border p-3 transition hover:bg-muted/50"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-md bg-purple-500/10"
                            >
                                <Plus class="h-4 w-4 text-purple-500" />
                            </div>
                            <div>
                                <p class="text-sm font-medium">
                                    Add Data Source
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Connect a new database
                                </p>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Recent conversations -->
                <div
                    class="rounded-xl border border-border bg-card p-5 shadow-sm"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <h2
                            class="text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Recent Conversations
                        </h2>
                        <Link
                            href="/conversations"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            View all
                        </Link>
                    </div>
                    <div
                        v-if="recentConversations.length === 0"
                        class="flex flex-col items-center justify-center py-8 text-center"
                    >
                        <MessageSquare
                            class="mb-2 h-8 w-8 text-muted-foreground/40"
                        />
                        <p class="text-sm text-muted-foreground">
                            No conversations yet
                        </p>
                        <Link
                            href="/conversations"
                            class="mt-2 text-xs font-medium text-primary hover:underline"
                        >
                            Start your first conversation
                        </Link>
                    </div>
                    <div v-else class="grid gap-2">
                        <Link
                            v-for="conversation in recentConversations"
                            :key="conversation.id"
                            :href="'/conversations/' + conversation.id"
                            class="flex items-center justify-between rounded-lg border border-border p-3 transition hover:bg-muted/50"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{
                                        conversation.title ||
                                        'Untitled conversation'
                                    }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ conversation.agent?.name || 'No agent' }}
                                </p>
                            </div>
                            <span
                                class="ml-3 shrink-0 text-xs text-muted-foreground"
                            >
                                {{ formatDate(conversation.updated_at) }}
                            </span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
