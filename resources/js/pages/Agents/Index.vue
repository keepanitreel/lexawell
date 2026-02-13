<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bot, Plus, Trash2 } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { create as agentsCreate, edit as agentsEdit, destroy as agentsDestroy } from '@/actions/App/Http/Controllers/AgentController';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface AgentTool {
    id: number;
    slug: string;
    name: string;
    pivot?: { configuration: Record<string, unknown> | null };
}

interface Agent {
    id: number;
    slug: string;
    name: string;
    description: string;
    icon: string;
    supported_data_source_types: string[];
    is_active: boolean;
    tools: AgentTool[];
}

defineProps<{
    agents: Agent[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Agents', href: '/agents' },
];

const dataSourceTypeLabels: Record<string, string> = {
    file_upload: 'file upload',
    database: 'database',
    google_drive: 'google drive',
    s3: 's3',
};

function deleteAgent(agent: Agent) {
    if (confirm(`Are you sure you want to delete "${agent.name}"?`)) {
        router.delete(agentsDestroy.url(agent.id));
    }
}
</script>

<template>
    <Head title="Agents" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Agents</h1>
                    <p class="text-muted-foreground text-sm">
                        Configure AI agents with custom prompts and tools.
                    </p>
                </div>
                <Button as-child>
                    <Link :href="agentsCreate.url()">
                        <Plus class="mr-2 size-4" />
                        New Agent
                    </Link>
                </Button>
            </div>

            <div
                v-if="agents.length === 0"
                class="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-border py-16"
            >
                <Bot class="text-muted-foreground size-12" />
                <div class="text-center">
                    <h3 class="text-lg font-medium">No agents yet</h3>
                    <p class="text-muted-foreground mt-1 text-sm">
                        Create your first agent to start chatting with your data.
                    </p>
                </div>
                <Button as-child>
                    <Link :href="agentsCreate.url()">
                        <Plus class="mr-2 size-4" />
                        New Agent
                    </Link>
                </Button>
            </div>

            <div
                v-else
                class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"
            >
                <Card
                    v-for="agent in agents"
                    :key="agent.id"
                    class="group transition-colors hover:border-primary/30"
                >
                    <CardHeader class="flex flex-row items-start justify-between space-y-0 pb-2">
                        <div class="flex items-center gap-3">
                            <div class="bg-muted flex size-10 items-center justify-center rounded-lg">
                                <Bot class="text-muted-foreground size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base">
                                    <Link
                                        :href="agentsEdit.url(agent.id)"
                                        class="hover:underline"
                                    >
                                        {{ agent.name }}
                                    </Link>
                                </CardTitle>
                                <CardDescription>
                                    {{ agent.slug }}
                                </CardDescription>
                            </div>
                        </div>
                        <Badge v-if="!agent.is_active" variant="secondary">
                            inactive
                        </Badge>
                    </CardHeader>
                    <CardContent>
                        <p class="text-muted-foreground mb-3 line-clamp-2 text-sm">
                            {{ agent.description }}
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge
                                v-for="type in agent.supported_data_source_types"
                                :key="type"
                                variant="secondary"
                                class="text-xs"
                            >
                                {{ dataSourceTypeLabels[type] || type }}
                            </Badge>
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-muted-foreground text-xs">
                                {{ agent.tools.length }}
                                {{ agent.tools.length === 1 ? 'tool' : 'tools' }}
                            </span>
                            <button
                                class="text-muted-foreground opacity-0 transition-opacity hover:text-destructive group-hover:opacity-100"
                                @click="deleteAgent(agent)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
