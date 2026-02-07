<script setup lang="ts">
import { FileText, History, Table2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';

type ChatMessage = {
    id: number | string;
    role: string;
    content: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

const props = defineProps<{
    messages: ChatMessage[];
}>();

const emit = defineEmits<{
    close: [];
}>();

const activeTab = ref<'documents' | 'queries' | 'activity'>('activity');

const tabs = [
    { key: 'documents' as const, label: 'Documents', icon: FileText },
    { key: 'queries' as const, label: 'Queries', icon: Table2 },
    { key: 'activity' as const, label: 'Activity', icon: History },
];

const toolMessages = computed(() =>
    props.messages.filter(
        (m) => m.role === 'tool' || m.metadata?.tool_name,
    ),
);

const documentReferences = computed(() =>
    toolMessages.value.filter(
        (m) => (m.metadata?.tool_name as string)?.includes('search') || (m.metadata?.tool_name as string)?.includes('document'),
    ),
);

const queryResults = computed(() =>
    toolMessages.value.filter(
        (m) => (m.metadata?.tool_name as string)?.includes('query') || (m.metadata?.tool_name as string)?.includes('database'),
    ),
);
</script>

<template>
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-border px-3 py-2">
            <div class="flex gap-1">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    class="flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition-colors"
                    :class="{
                        'bg-primary/10 text-primary': activeTab === tab.key,
                        'text-muted-foreground hover:text-foreground': activeTab !== tab.key,
                    }"
                    @click="activeTab = tab.key"
                >
                    <component :is="tab.icon" class="size-3.5" />
                    {{ tab.label }}
                </button>
            </div>
            <Button variant="ghost" size="icon-sm" @click="emit('close')">
                <X class="size-4" />
            </Button>
        </div>

        <div class="flex-1 overflow-y-auto p-3">
            <!-- Documents Tab -->
            <div v-if="activeTab === 'documents'">
                <div v-if="documentReferences.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    No documents referenced yet.
                </div>
                <div v-else class="space-y-2">
                    <div
                        v-for="doc in documentReferences"
                        :key="doc.id"
                        class="rounded-lg border border-border bg-card p-3"
                    >
                        <div class="text-xs font-medium text-foreground">
                            {{ (doc.metadata?.tool_name as string) ?? 'Document' }}
                        </div>
                        <pre v-if="doc.content" class="mt-1 max-h-32 overflow-auto whitespace-pre-wrap text-xs text-muted-foreground">{{ doc.content }}</pre>
                    </div>
                </div>
            </div>

            <!-- Queries Tab -->
            <div v-if="activeTab === 'queries'">
                <div v-if="queryResults.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    No query results yet.
                </div>
                <div v-else class="space-y-2">
                    <div
                        v-for="query in queryResults"
                        :key="query.id"
                        class="rounded-lg border border-border bg-card p-3"
                    >
                        <div class="text-xs font-medium text-foreground">
                            {{ (query.metadata?.tool_name as string) ?? 'Query' }}
                        </div>
                        <pre v-if="query.content" class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap font-mono text-xs text-muted-foreground">{{ query.content }}</pre>
                    </div>
                </div>
            </div>

            <!-- Activity Tab -->
            <div v-if="activeTab === 'activity'">
                <div v-if="toolMessages.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    No agent activity yet.
                </div>
                <div v-else class="space-y-2">
                    <div
                        v-for="activity in toolMessages"
                        :key="activity.id"
                        class="flex items-start gap-2 rounded-lg border border-border bg-card p-2.5"
                    >
                        <span class="mt-0.5 size-2 shrink-0 rounded-full bg-secondary" />
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-foreground">
                                {{ (activity.metadata?.tool_name as string)?.replace(/_/g, ' ') ?? 'Tool call' }}
                            </div>
                            <div class="mt-0.5 text-xs text-muted-foreground">
                                {{ new Date(activity.created_at).toLocaleTimeString() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
