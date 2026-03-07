<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

type Log = {
    id: number;
    action: string;
    auditable_type: string | null;
    auditable_id: number | null;
    metadata: Record<string, unknown> | null;
    ip_address: string | null;
    user: { id: number; name: string; email: string } | null;
    created_at: string;
};

defineProps<{
    logs: Log[];
    actionTypes: string[];
    currentFilter: string;
}>();

function filterByAction(action: string) {
    router.get(window.location.pathname, action ? { action } : {}, {
        preserveState: true,
        preserveScroll: true,
    });
}

function formatAction(action: string): string {
    return action
        .replace(/[._]/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());
}

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleString();
}
</script>

<template>
    <Head title="Audit Log" />

    <AppLayout>
        <SettingsLayout>
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-medium text-foreground">
                        Audit Log
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        Track security-relevant actions performed by team
                        members.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <select
                        class="rounded-md border border-border bg-card px-3 py-1.5 text-sm text-foreground"
                        :value="currentFilter"
                        @change="
                            filterByAction(
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option value="">All actions</option>
                        <option
                            v-for="action in actionTypes"
                            :key="action"
                            :value="action"
                        >
                            {{ formatAction(action) }}
                        </option>
                    </select>
                </div>

                <div class="rounded-lg border border-border">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs text-muted-foreground"
                            >
                                <th class="px-3 py-2">Timestamp</th>
                                <th class="px-3 py-2">User</th>
                                <th class="px-3 py-2">Action</th>
                                <th class="px-3 py-2">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="log in logs"
                                :key="log.id"
                                class="border-b border-border last:border-0"
                            >
                                <td
                                    class="px-3 py-2 whitespace-nowrap text-muted-foreground"
                                >
                                    {{ formatDate(log.created_at) }}
                                </td>
                                <td class="px-3 py-2 text-foreground">
                                    {{ log.user?.name ?? 'System' }}
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground"
                                    >
                                        {{ formatAction(log.action) }}
                                    </span>
                                </td>
                                <td
                                    class="px-3 py-2 text-xs text-muted-foreground"
                                >
                                    <span v-if="log.auditable_type">
                                        {{
                                            log.auditable_type.split('\\').pop()
                                        }}
                                        #{{ log.auditable_id }}
                                    </span>
                                    <span v-if="log.ip_address" class="ml-2">
                                        from {{ log.ip_address }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="logs.length === 0">
                                <td
                                    colspan="4"
                                    class="px-3 py-8 text-center text-muted-foreground"
                                >
                                    No audit log entries found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
