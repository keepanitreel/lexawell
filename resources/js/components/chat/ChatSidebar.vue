<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as conversationsIndex, show as conversationsShow } from '@/routes/conversations';

type Conversation = {
    id: number;
    title: string;
    status: string;
    agent: { id: number; name: string; icon: string } | null;
    messages_count: number;
    created_at: string;
    updated_at: string;
};

const props = defineProps<{
    conversations: Conversation[];
    activeConversationId?: number;
}>();

const emit = defineEmits<{
    newConversation: [];
}>();

const { isCurrentUrl } = useCurrentUrl();

type GroupedConversations = {
    label: string;
    conversations: Conversation[];
};

const groupedConversations = computed<GroupedConversations[]>(() => {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    const weekAgo = new Date(today);
    weekAgo.setDate(weekAgo.getDate() - 7);

    const groups: Record<string, Conversation[]> = {
        Today: [],
        Yesterday: [],
        'This Week': [],
        Older: [],
    };

    for (const conversation of props.conversations) {
        const date = new Date(conversation.updated_at);
        if (date >= today) {
            groups['Today'].push(conversation);
        } else if (date >= yesterday) {
            groups['Yesterday'].push(conversation);
        } else if (date >= weekAgo) {
            groups['This Week'].push(conversation);
        } else {
            groups['Older'].push(conversation);
        }
    }

    return Object.entries(groups)
        .filter(([, convos]) => convos.length > 0)
        .map(([label, conversations]) => ({ label, conversations }));
});

function getAgentIcon(agent: Conversation['agent']): string {
    return agent?.icon ?? '💬';
}

function formatTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);

    if (diffMins < 1) return 'now';
    if (diffMins < 60) return `${diffMins}m`;

    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours}h`;

    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) return `${diffDays}d`;

    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}
</script>

<template>
    <div class="flex h-full flex-col">
        <div class="flex items-center gap-2 border-b border-border p-3">
            <Button class="w-full gap-2" size="sm" @click="emit('newConversation')">
                <Plus class="size-4" />
                New Conversation
            </Button>
        </div>

        <div class="flex-1 overflow-y-auto">
            <div v-if="conversations.length === 0" class="p-4 text-center text-sm text-muted-foreground">
                No conversations yet. Start one by selecting an agent.
            </div>

            <div v-for="group in groupedConversations" :key="group.label" class="py-2">
                <div class="px-3 py-1 text-xs font-medium text-muted-foreground">
                    {{ group.label }}
                </div>
                <div class="space-y-0.5 px-1.5">
                    <Link
                        v-for="conversation in group.conversations"
                        :key="conversation.id"
                        :href="conversationsShow.url(conversation.id)"
                        class="flex items-center gap-2.5 rounded-md px-2 py-1.5 text-sm transition-colors hover:bg-sidebar-accent"
                        :class="{
                            'bg-primary/10 text-primary': activeConversationId === conversation.id,
                            'text-sidebar-foreground': activeConversationId !== conversation.id,
                        }"
                    >
                        <span class="shrink-0 text-base">{{ getAgentIcon(conversation.agent) }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ conversation.title }}</span>
                        <span class="shrink-0 text-xs text-muted-foreground">
                            {{ formatTime(conversation.updated_at) }}
                        </span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
