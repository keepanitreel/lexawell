<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Layers, Plus, Trash2, Users } from 'lucide-vue-next';
import {
    create as taskGroupsCreate,
    edit as taskGroupsEdit,
    destroy as taskGroupsDestroy,
} from '@/actions/App/Http/Controllers/TaskGroupController';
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
    icon: string;
}

interface TaskGroup {
    id: number;
    name: string;
    description: string | null;
    icon: string;
    is_shared: boolean;
    agents_count: number;
    agents: Agent[];
}

defineProps<{
    taskGroups: TaskGroup[];
    agents: Agent[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Task Groups', href: '/task-groups' },
];

function deleteTaskGroup(taskGroup: TaskGroup) {
    if (confirm(`Are you sure you want to delete "${taskGroup.name}"?`)) {
        router.delete(taskGroupsDestroy.url(taskGroup.id));
    }
}
</script>

<template>
    <Head title="Task Groups" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Task Groups</h1>
                    <p class="text-sm text-muted-foreground">
                        Multi-agent workflow templates with orchestrator-driven
                        delegation.
                    </p>
                </div>
                <Button as-child>
                    <Link :href="taskGroupsCreate.url()">
                        <Plus class="mr-2 size-4" />
                        New Task Group
                    </Link>
                </Button>
            </div>

            <div
                v-if="taskGroups.length === 0"
                class="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-border py-16"
            >
                <Layers class="size-12 text-muted-foreground" />
                <div class="text-center">
                    <h3 class="text-lg font-medium">No task groups yet</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Create your first task group to orchestrate multiple
                        agents.
                    </p>
                </div>
                <Button as-child>
                    <Link :href="taskGroupsCreate.url()">
                        <Plus class="mr-2 size-4" />
                        New Task Group
                    </Link>
                </Button>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="group in taskGroups"
                    :key="group.id"
                    class="group transition-colors hover:border-primary/30"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-lg bg-muted"
                            >
                                <Layers class="size-5 text-muted-foreground" />
                            </div>
                            <div>
                                <CardTitle class="text-base">
                                    <Link
                                        :href="taskGroupsEdit.url(group.id)"
                                        class="hover:underline"
                                    >
                                        {{ group.name }}
                                    </Link>
                                </CardTitle>
                                <CardDescription class="line-clamp-2">
                                    {{ group.description || 'No description' }}
                                </CardDescription>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Badge v-if="group.is_shared" variant="secondary">
                                shared
                            </Badge>
                            <span
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Users class="size-3" />
                                {{ group.agents_count }}
                            </span>
                            <button
                                class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 hover:text-destructive"
                                @click="deleteTaskGroup(group)"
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
