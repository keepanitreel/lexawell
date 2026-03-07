<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Layers, Pencil, Play, Trash2, Bot } from 'lucide-vue-next';
import {
    index as taskGroupsIndex,
    edit as taskGroupsEdit,
    destroy as taskGroupsDestroy,
    start as taskGroupsStart,
} from '@/actions/App/Http/Controllers/TaskGroupController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Agent {
    id: number;
    name: string;
    icon: string;
    description: string;
    pivot?: {
        role_description: string | null;
        sort_order: number;
    };
}

interface TaskGroup {
    id: number;
    name: string;
    description: string | null;
    orchestrator_prompt: string;
    icon: string;
    is_shared: boolean;
    agents: Agent[];
    user: { id: number; name: string } | null;
}

const props = defineProps<{
    taskGroup: TaskGroup;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Task Groups', href: '/task-groups' },
    { title: props.taskGroup.name },
];

function deleteTaskGroup() {
    if (confirm(`Are you sure you want to delete "${props.taskGroup.name}"?`)) {
        router.delete(taskGroupsDestroy.url(props.taskGroup.id));
    }
}

function startConversation() {
    router.post(taskGroupsStart.url(props.taskGroup.id));
}
</script>

<template>
    <Head :title="taskGroup.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="taskGroupsIndex.url()">
                            <ArrowLeft class="size-4" />
                        </Link>
                    </Button>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-10 items-center justify-center rounded-lg bg-muted"
                        >
                            <Layers class="size-5 text-muted-foreground" />
                        </div>
                        <div>
                            <h1 class="text-2xl font-semibold">
                                {{ taskGroup.name }}
                            </h1>
                            <div class="flex items-center gap-2">
                                <Badge
                                    v-if="taskGroup.is_shared"
                                    variant="secondary"
                                    >shared</Badge
                                >
                                <span
                                    v-if="taskGroup.user"
                                    class="text-sm text-muted-foreground"
                                >
                                    by {{ taskGroup.user.name }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Button
                        variant="default"
                        size="sm"
                        @click="startConversation"
                    >
                        <Play class="mr-2 size-4" />
                        Start Conversation
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="taskGroupsEdit.url(taskGroup.id)">
                            <Pencil class="mr-2 size-4" />
                            Edit
                        </Link>
                    </Button>
                    <Button
                        variant="destructive"
                        size="sm"
                        @click="deleteTaskGroup"
                    >
                        <Trash2 class="mr-2 size-4" />
                        Delete
                    </Button>
                </div>
            </div>

            <p
                v-if="taskGroup.description"
                class="text-sm text-muted-foreground"
            >
                {{ taskGroup.description }}
            </p>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Orchestrator Prompt</CardTitle>
                </CardHeader>
                <CardContent>
                    <pre
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                        >{{ taskGroup.orchestrator_prompt }}</pre
                    >
                </CardContent>
            </Card>

            <div>
                <h2 class="mb-4 text-lg font-medium">
                    Agents ({{ taskGroup.agents.length }})
                </h2>

                <div
                    v-if="taskGroup.agents.length === 0"
                    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border py-12"
                >
                    <Bot class="size-10 text-muted-foreground" />
                    <p class="text-sm text-muted-foreground">
                        No agents assigned.
                    </p>
                </div>

                <div v-else class="space-y-2">
                    <Card v-for="agent in taskGroup.agents" :key="agent.id">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 py-3"
                        >
                            <div class="flex items-center gap-3">
                                <Bot class="size-5 text-muted-foreground" />
                                <div>
                                    <CardTitle class="text-sm font-medium">{{
                                        agent.name
                                    }}</CardTitle>
                                    <p class="text-xs text-muted-foreground">
                                        {{ agent.description }}
                                    </p>
                                    <p
                                        v-if="agent.pivot?.role_description"
                                        class="mt-1 text-xs text-primary/80"
                                    >
                                        Role: {{ agent.pivot.role_description }}
                                    </p>
                                </div>
                            </div>
                        </CardHeader>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
