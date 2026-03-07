<script setup lang="ts">
import { Database, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { getCsrfHeaders } from '@/lib/utils';

const props = defineProps<{
    dataSourceId: number;
    initialTables: string[];
    modelValue: string[] | null;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string[] | null];
}>();

const tables = ref<string[]>(props.initialTables);
const refreshing = ref(false);
const error = ref<string | null>(null);

const allAllowed = computed(
    () => props.modelValue === null || props.modelValue === undefined,
);

const allowedCount = computed(() => {
    if (allAllowed.value) return tables.value.length;
    return props.modelValue?.length ?? 0;
});

const blockedCount = computed(() => tables.value.length - allowedCount.value);

function isAllowed(table: string): boolean {
    if (allAllowed.value) return true;
    return props.modelValue?.includes(table) ?? true;
}

function toggleTable(table: string) {
    if (allAllowed.value) {
        const newList = tables.value.filter((t) => t !== table);
        emit('update:modelValue', newList);
    } else {
        const current = props.modelValue ?? [];
        if (current.includes(table)) {
            const newList = current.filter((t) => t !== table);
            emit('update:modelValue', newList);
        } else {
            const newList = [...current, table];
            if (newList.length === tables.value.length) {
                emit('update:modelValue', null);
            } else {
                emit('update:modelValue', newList);
            }
        }
    }
}

function selectAll() {
    emit('update:modelValue', null);
}

function deselectAll() {
    emit('update:modelValue', []);
}

async function refresh() {
    refreshing.value = true;
    error.value = null;

    try {
        const response = await fetch(
            `/data-sources/${props.dataSourceId}/tables/refresh`,
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    ...getCsrfHeaders(),
                },
            },
        );
        const data = await response.json();
        tables.value = data.tables ?? [];
        if (data.error) {
            error.value = data.error;
        }
    } catch {
        error.value = 'Failed to load tables.';
    } finally {
        refreshing.value = false;
    }
}
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Database class="size-4 text-muted-foreground" />
                <h4 class="text-sm font-medium">Table Access</h4>
            </div>
            <button
                type="button"
                class="flex items-center gap-1.5 text-xs text-muted-foreground transition-colors hover:text-foreground"
                :disabled="refreshing"
                @click="refresh"
            >
                <RefreshCw
                    class="size-3.5"
                    :class="{ 'animate-spin': refreshing }"
                />
                {{
                    refreshing
                        ? tables.length
                            ? 'Refreshing...'
                            : 'Loading...'
                        : tables.length
                          ? 'Refresh'
                          : 'Load'
                }}
            </button>
        </div>

        <!-- Error -->
        <div
            v-if="error"
            class="rounded-md border border-destructive/20 bg-destructive/5 px-3 py-2 text-xs text-destructive"
        >
            {{ error }}
        </div>

        <!-- Table list -->
        <template v-if="tables.length > 0">
            <!-- Summary & actions -->
            <div class="flex items-center justify-between">
                <p class="text-xs text-muted-foreground">
                    {{ tables.length }}
                    {{ tables.length === 1 ? 'table' : 'tables' }} found
                    <template v-if="blockedCount > 0">
                        <span class="text-amber-600 dark:text-amber-400"
                            >&middot; {{ blockedCount }} blocked</span
                        >
                    </template>
                </p>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="text-xs text-muted-foreground transition-colors hover:text-foreground"
                        :class="{ 'font-medium text-foreground': allAllowed }"
                        @click="selectAll"
                    >
                        All on
                    </button>
                    <button
                        type="button"
                        class="text-xs text-muted-foreground transition-colors hover:text-foreground"
                        :class="{
                            'font-medium text-foreground':
                                !allAllowed && allowedCount === 0,
                        }"
                        @click="deselectAll"
                    >
                        All off
                    </button>
                </div>
            </div>

            <!-- Table items -->
            <div
                class="max-h-64 overflow-y-auto rounded-md border border-border"
            >
                <div
                    v-for="table in tables"
                    :key="table"
                    class="flex cursor-pointer items-center gap-2.5 border-b border-border px-3 py-2 transition-colors last:border-b-0 hover:bg-muted/50"
                    @click="toggleTable(table)"
                >
                    <Checkbox
                        :checked="isAllowed(table)"
                        :class="
                            isAllowed(table)
                                ? 'data-[state=checked]:border-green-600 data-[state=checked]:bg-green-600'
                                : ''
                        "
                        @click.stop
                        @update:checked="toggleTable(table)"
                    />
                    <span
                        class="font-mono text-xs select-none"
                        :class="
                            isAllowed(table)
                                ? 'text-foreground'
                                : 'text-amber-600 line-through dark:text-amber-400'
                        "
                    >
                        {{ table }}
                    </span>
                    <span
                        v-if="!isAllowed(table)"
                        class="ml-auto text-[10px] text-amber-600 dark:text-amber-400"
                    >
                        blocked
                    </span>
                </div>
            </div>

            <p class="text-[11px] text-muted-foreground">
                Toggle tables off to prevent the AI from querying them.
            </p>
        </template>

        <!-- No tables yet -->
        <p v-else-if="!error" class="py-2 text-xs text-muted-foreground">
            Click Load to fetch tables from the database.
        </p>
    </div>
</template>
