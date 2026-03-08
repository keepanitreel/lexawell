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
const openConversationMenuId = ref<number | null>(null);

function isConversationMenuOpen(conversationId: number): boolean {
    return openConversationMenuId.value === conversationId;
}

function setConversationMenuOpen(
    conversationId: number,
    isOpen: boolean,
): void {
    openConversationMenuId.value = isOpen ? conversationId : null;
}

function confirmDelete(conversation: Conversation): void {
    openConversationMenuId.value = null;
    conversationToDelete.value = conversation;
    showDeleteDialog.value = true;
}

function deleteConversation(): void {
    if (!conversationToDelete.value) {
        return;
    }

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
                    <div
                        v-for="conversation in group.conversations"
                        :key="conversation.id"
                        class="group relative"
                        data-test="conversation-row"
                    >
                        <Link
                            :href="conversationsShow.url(conversation.id)"
                            class="flex flex-col gap-0.5 rounded-md px-2.5 py-2 pr-10 text-sm transition-colors hover:bg-sidebar-accent"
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
                                    {{
                                        conversation.title
                                            || 'New conversation'
                                    }}
                                </span>
                                <span
                                    class="shrink-0 text-xs text-muted-foreground transition-opacity md:group-hover:opacity-0"
                                    :class="{
                                        'opacity-0':
                                            isConversationMenuOpen(
                                                conversation.id,
                                            ),
                                    }"
                                >
                                    {{ formatTime(conversation.updated_at) }}
                                </span>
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

                        <DropdownMenu
                            :open="isConversationMenuOpen(conversation.id)"
                            @update:open="
                                setConversationMenuOpen(
                                    conversation.id,
                                    $event,
                                )
                            "
                        >
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="absolute top-2 right-2 z-10 flex size-6 items-center justify-center rounded text-muted-foreground opacity-100 transition-opacity hover:bg-sidebar-accent hover:text-foreground focus-visible:opacity-100 focus-visible:outline-hidden md:opacity-0"
                                    :class="
                                        isConversationMenuOpen(conversation.id)
                                            ? 'md:opacity-100'
                                            : 'md:group-hover:opacity-100'
                                    "
                                    data-test="conversation-menu-trigger"
                                >
                                    <MoreHorizontal class="size-3.5" />
                                    <span class="sr-only">
                                        Open conversation actions
                                    </span>
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-40">
                                <DropdownMenuItem
                                    class="text-destructive focus:text-destructive"
                                    data-test="conversation-menu-delete"
                                    @select="confirmDelete(conversation)"
                                >
                                    <Trash2 class="mr-2 size-3.5" />
                                    Delete
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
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
