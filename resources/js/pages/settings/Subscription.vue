<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CreditCard, ExternalLink } from 'lucide-vue-next';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';

type UsageMetric = {
    current: number;
    limit: number | null;
};

type Plan = {
    key: string;
    name: string;
    limits: {
        members: number | null;
        messages_per_month: number | null;
        file_uploads: number | null;
        storage_mb: number | null;
        data_sources: number | null;
        task_groups: number | null;
        tools: string;
    };
};

type Props = {
    currentPlan: string;
    usage: {
        messages: UsageMetric;
        storage: UsageMetric;
        data_sources: UsageMetric;
        members: UsageMetric;
    };
    plans: Plan[];
    subscribed: boolean;
};

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Subscription',
        href: '/settings/subscription',
    },
];

const currentPlanName = computed(() => {
    const plan = props.plans.find((p) => p.key === props.currentPlan);
    return plan?.name ?? 'Free';
});

function usagePercent(metric: UsageMetric): number {
    if (metric.limit === null) {
        return 0;
    }
    return Math.min(100, Math.round((metric.current / metric.limit) * 100));
}

function formatLimit(value: number | null): string {
    if (value === null) {
        return 'Unlimited';
    }
    return value.toLocaleString();
}

function formatStorage(bytes: number): string {
    if (bytes >= 1073741824) {
        return (bytes / 1073741824).toFixed(1) + ' GB';
    }
    if (bytes >= 1048576) {
        return (bytes / 1048576).toFixed(0) + ' MB';
    }
    return (bytes / 1024).toFixed(0) + ' KB';
}

function formatStorageLimit(limit: number | null): string {
    if (limit === null) {
        return 'Unlimited';
    }
    return formatStorage(limit);
}

function isOverThreshold(metric: UsageMetric, threshold: number): boolean {
    if (metric.limit === null) {
        return false;
    }
    return metric.current / metric.limit >= threshold;
}

function checkout(plan: string) {
    router.post(`/settings/subscription/checkout/${plan}`);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Subscription" />

        <h1 class="sr-only">Subscription</h1>

        <SettingsLayout>
            <div class="space-y-6">
                <Heading
                    variant="small"
                    title="Subscription"
                    description="Manage your plan and view usage."
                />

                <Card>
                    <CardHeader>
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-base">
                                Current Plan
                            </CardTitle>
                            <Badge variant="secondary">
                                {{ currentPlanName }}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span class="text-muted-foreground">
                                    Messages
                                </span>
                                <span>
                                    {{ usage.messages.current.toLocaleString() }}
                                    /
                                    {{
                                        formatLimit(
                                            usage.messages.limit,
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="
                                        isOverThreshold(usage.messages, 0.8)
                                            ? 'bg-destructive'
                                            : 'bg-primary'
                                    "
                                    :style="{
                                        width:
                                            usagePercent(usage.messages) + '%',
                                    }"
                                />
                            </div>
                        </div>

                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span class="text-muted-foreground">
                                    Storage
                                </span>
                                <span>
                                    {{
                                        formatStorage(
                                            usage.storage.current,
                                        )
                                    }}
                                    /
                                    {{
                                        formatStorageLimit(
                                            usage.storage.limit,
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="
                                        isOverThreshold(usage.storage, 0.8)
                                            ? 'bg-destructive'
                                            : 'bg-primary'
                                    "
                                    :style="{
                                        width:
                                            usagePercent(usage.storage) + '%',
                                    }"
                                />
                            </div>
                        </div>

                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span class="text-muted-foreground">
                                    Data Sources
                                </span>
                                <span>
                                    {{ usage.data_sources.current }}
                                    /
                                    {{
                                        formatLimit(
                                            usage.data_sources.limit,
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="
                                        isOverThreshold(
                                            usage.data_sources,
                                            0.8,
                                        )
                                            ? 'bg-destructive'
                                            : 'bg-primary'
                                    "
                                    :style="{
                                        width:
                                            usagePercent(usage.data_sources) +
                                            '%',
                                    }"
                                />
                            </div>
                        </div>

                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span class="text-muted-foreground">
                                    Team Members
                                </span>
                                <span>
                                    {{ usage.members.current }}
                                    /
                                    {{
                                        formatLimit(usage.members.limit)
                                    }}
                                </span>
                            </div>
                        </div>

                        <div v-if="subscribed" class="pt-2">
                            <Link
                                href="/settings/subscription/portal"
                                class="inline-flex items-center gap-1 text-sm text-primary hover:underline"
                            >
                                <CreditCard class="h-4 w-4" />
                                Manage Billing
                                <ExternalLink class="h-3 w-3" />
                            </Link>
                        </div>
                    </CardContent>
                </Card>

                <Separator />

                <div>
                    <h3 class="mb-4 text-sm font-medium">
                        Compare Plans
                    </h3>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <Card
                            v-for="plan in plans"
                            :key="plan.key"
                            :class="{
                                'border-primary':
                                    plan.key === currentPlan,
                            }"
                        >
                            <CardHeader>
                                <CardTitle class="flex items-center justify-between text-base">
                                    {{ plan.name }}
                                    <Badge
                                        v-if="plan.key === currentPlan"
                                        variant="secondary"
                                        class="text-xs"
                                    >
                                        Current
                                    </Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="space-y-2 text-sm">
                                <div class="flex items-center gap-2">
                                    <Check class="h-3.5 w-3.5 text-primary" />
                                    <span>
                                        {{
                                            formatLimit(plan.limits.members)
                                        }}
                                        member{{
                                            plan.limits.members !== 1
                                                ? 's'
                                                : ''
                                        }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Check class="h-3.5 w-3.5 text-primary" />
                                    <span>
                                        {{
                                            formatLimit(
                                                plan.limits
                                                    .messages_per_month,
                                            )
                                        }}
                                        msg/mo
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Check class="h-3.5 w-3.5 text-primary" />
                                    <span>
                                        {{
                                            plan.limits.storage_mb
                                                ? plan.limits.storage_mb >= 1024
                                                    ? plan.limits.storage_mb /
                                                          1024 +
                                                      'GB'
                                                    : plan.limits
                                                          .storage_mb + 'MB'
                                                : 'Unlimited'
                                        }}
                                        storage
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Check class="h-3.5 w-3.5 text-primary" />
                                    <span>
                                        {{
                                            formatLimit(
                                                plan.limits.data_sources,
                                            )
                                        }}
                                        data sources
                                    </span>
                                </div>

                                <div class="pt-3">
                                    <Button
                                        v-if="
                                            plan.key !== currentPlan &&
                                            plan.key !== 'free'
                                        "
                                        class="w-full"
                                        size="sm"
                                        @click="checkout(plan.key)"
                                    >
                                        Upgrade to {{ plan.name }}
                                    </Button>
                                    <Button
                                        v-else-if="
                                            plan.key === currentPlan
                                        "
                                        variant="outline"
                                        class="w-full"
                                        size="sm"
                                        disabled
                                    >
                                        Current Plan
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
