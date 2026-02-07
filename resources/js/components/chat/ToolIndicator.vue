<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    toolName: string;
    status: string;
}>();

const isActive = computed(() => props.status === 'running' || props.status === 'pending');

const statusLabel = computed(() => {
    const labels: Record<string, string> = {
        search_documents: 'Searching documents...',
        query_database: 'Querying database...',
        analyze_data: 'Analyzing data...',
    };

    if (isActive.value) {
        return labels[props.toolName] ?? `Running ${props.toolName.replace(/_/g, ' ')}...`;
    }

    return `Completed ${props.toolName.replace(/_/g, ' ')}`;
});
</script>

<template>
    <div class="flex items-center gap-2 rounded-lg border border-secondary/20 bg-secondary/10 px-3 py-2">
        <span
            class="size-2 rounded-full bg-secondary"
            :class="{ 'animate-streaming-pulse': isActive }"
        />
        <span class="text-xs font-medium text-secondary">{{ statusLabel }}</span>
    </div>
</template>
