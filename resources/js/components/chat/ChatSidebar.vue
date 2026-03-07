<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { MoreHorizontal, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    show as conversationsShow,
    destroy as conversationsDestroy,
} from '@/routes/conversations';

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

    return date.toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
}

const conversationToDelete = ref<Conversation | null>(null);
const showDeleteDialog = ref(false);

function confirmDelete(conversation: Conversation) {
    conversationToDelete.value = conversation;
    showDeleteDialog.value = true;
}

function deleteConversation() {
    if (!conversationToDelete.value) return;

    router.delete(conversationsDestroy.url(conversationToDelete.value.id), {
        onFinish: () => {
            showDeleteDialog.value = false;
            conversationToDelete.value = null;
        },
    });
}
</script>

<template>
    <div class="flex h-full flex-col">
        <div class="flex-1 overflow-y-auto">
            <div
                v-if="conversations.length === 0"
                class="p-4 text-center text-sm text-muted-foreground"
            >
                No conversations yet. Start one by selecting an agent.
            </div>

            <div
                v-for="group in groupedConversations"
                :key="group.label"
                class="py-2"
            >
                <div
                    class="px-3 py-1 text-xs font-medium text-muted-foreground"
                >
                    {{ group.label }}
                </div>
                <div class="space-y-0.5 px-1.5">
                    <Link
                        v-for="conversation in group.conversations"
                        :key="conversation.id"
                        :href="conversationsShow.url(conversation.id)"
                        class="group relative flex flex-col gap-0.5 rounded-md px-2.5 py-2 text-sm transition-colors hover:bg-sidebar-accent"
                        :class="{
                            'bg-primary/10 text-primary':
                                activeConversationId === conversation.id,
                            'text-sidebar-foreground':
                                activeConversationId !== conversation.id,
                        }"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="min-w-0 flex-1 truncate text-sm font-medium"
                            >
                                {{ conversation.title || 'New conversation' }}
                            </span>
                            <div class="flex items-center gap-1">
                                <span
                                    class="shrink-0 text-xs text-muted-foreground group-hover:hidden"
                                >
                                    {{ formatTime(conversation.updated_at) }}
                                </span>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            class="hidden size-6 items-center justify-center rounded text-muted-foreground group-hover:flex hover:bg-sidebar-accent hover:text-foreground"
                                            @click.prevent
                                        >
                                            <MoreHorizontal class="size-3.5" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="end"
                                        class="w-40"
                                    >
                                        <DropdownMenuItem
                                            class="text-destructive focus:text-destructive"
                                            @click.prevent="
                                                confirmDelete(conversation)
                                            "
                                        >
                                            <Trash2 class="mr-2 size-3.5" />
                                            Delete
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Badge
                                variant="secondary"
                                class="h-4 px-1.5 text-[10px] font-normal opacity-70"
                            >
                                {{ conversation.agent?.name ?? 'Assistant' }}
                            </Badge>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <Dialog v-model:open="showDeleteDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete conversation?</DialogTitle>
                    <DialogDescription>
                        This will permanently delete "{{
                            conversationToDelete?.title || 'this conversation'
                        }}" and all its messages.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showDeleteDialog = false"
                        >Cancel</Button
                    >
                    <Button variant="destructive" @click="deleteConversation"
                        >Delete</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
