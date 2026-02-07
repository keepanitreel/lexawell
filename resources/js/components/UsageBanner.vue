<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

type UsageMetric = {
    current: number;
    limit: number | null;
};

type Props = {
    usage: {
        messages: UsageMetric;
        storage: UsageMetric;
        data_sources: UsageMetric;
        members: UsageMetric;
    } | null;
};

const props = defineProps<Props>();

const warningMetrics = computed(() => {
    if (!props.usage) {
        return [];
    }

    const warnings: string[] = [];
    const metrics: Record<string, { metric: UsageMetric; label: string }> = {
        messages: { metric: props.usage.messages, label: 'messages' },
        storage: { metric: props.usage.storage, label: 'storage' },
        data_sources: {
            metric: props.usage.data_sources,
            label: 'data sources',
        },
        members: { metric: props.usage.members, label: 'team members' },
    };

    for (const [, { metric, label }] of Object.entries(metrics)) {
        if (metric.limit === null) {
            continue;
        }
        const pct = metric.current / metric.limit;
        if (pct >= 0.8) {
            warnings.push(label);
        }
    }

    return warnings;
});

const blockedMetrics = computed(() => {
    if (!props.usage) {
        return [];
    }

    const blocked: string[] = [];
    const metrics: Record<string, { metric: UsageMetric; label: string }> = {
        messages: { metric: props.usage.messages, label: 'messages' },
        storage: { metric: props.usage.storage, label: 'storage' },
        data_sources: {
            metric: props.usage.data_sources,
            label: 'data sources',
        },
        members: { metric: props.usage.members, label: 'team members' },
    };

    for (const [, { metric, label }] of Object.entries(metrics)) {
        if (metric.limit === null) {
            continue;
        }
        if (metric.current >= metric.limit) {
            blocked.push(label);
        }
    }

    return blocked;
});

const showWarning = computed(
    () => warningMetrics.value.length > 0 && blockedMetrics.value.length === 0,
);
const showBlocked = computed(() => blockedMetrics.value.length > 0);
</script>

<template>
    <div
        v-if="showBlocked"
        class="flex items-center gap-3 rounded-lg border border-destructive/50 bg-destructive/10 px-4 py-3"
    >
        <XCircle class="h-5 w-5 shrink-0 text-destructive" />
        <p class="flex-1 text-sm text-destructive">
            You've reached your
            {{ blockedMetrics.join(', ') }}
            limit.
            <Link
                href="/settings/subscription"
                class="font-medium underline"
            >
                Upgrade your plan
            </Link>
            to continue.
        </p>
    </div>

    <div
        v-else-if="showWarning"
        class="flex items-center gap-3 rounded-lg border border-yellow-500/50 bg-yellow-500/10 px-4 py-3"
    >
        <AlertTriangle class="h-5 w-5 shrink-0 text-yellow-500" />
        <p class="flex-1 text-sm text-yellow-600 dark:text-yellow-400">
            You're approaching your
            {{ warningMetrics.join(', ') }}
            limit.
            <Link
                href="/settings/subscription"
                class="font-medium underline"
            >
                Consider upgrading
            </Link>
        </p>
    </div>
</template>
