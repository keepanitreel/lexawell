<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bot, Plus, Trash2 } from 'lucide-vue-next';
import {
    create as agentsCreate,
    edit as agentsEdit,
    destroy as agentsDestroy,
} from '@/actions/App/Http/Controllers/AgentController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Agent {
    id: number;
    name: string;
    description: string;
    icon: string;
    is_active: boolean;
}

defineProps<{
    agents: Agent[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Agents', href: '/agents' }];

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
                    <p class="text-sm text-muted-foreground">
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
                <Bot class="size-12 text-muted-foreground" />
                <div class="text-center">
                    <h3 class="text-lg font-medium">No agents yet</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Create your first agent to start chatting with your
                        data.
                    </p>
                </div>
                <Button as-child>
                    <Link :href="agentsCreate.url()">
                        <Plus class="mr-2 size-4" />
                        New Agent
                    </Link>
                </Button>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="agent in agents"
                    :key="agent.id"
                    class="group transition-colors hover:border-primary/30"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-lg bg-muted"
                            >
                                <Bot class="size-5 text-muted-foreground" />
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
                                <CardDescription class="line-clamp-2">
                                    {{ agent.description }}
                                </CardDescription>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Badge v-if="!agent.is_active" variant="secondary">
                                inactive
                            </Badge>
                            <button
                                class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 hover:text-destructive"
                                @click="deleteAgent(agent)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </CardHeader>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
