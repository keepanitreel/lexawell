<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import {
    store as taskGroupsStore,
    index as taskGroupsIndex,
} from '@/actions/App/Http/Controllers/TaskGroupController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Agent {
    id: number;
    name: string;
    icon: string;
    description: string;
}

defineProps<{
    agents: Agent[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Task Groups', href: '/task-groups' },
    { title: 'Create' },
];

const name = ref('');
const description = ref('');
const orchestratorPrompt = ref('');
const icon = ref('Layers');
const isShared = ref(false);
const selectedAgents = ref<Record<number, boolean>>({});
const roleDescriptions = ref<Record<number, string>>({});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

const iconOptions = [
    'Layers',
    'Bot',
    'Brain',
    'BookOpen',
    'Database',
    'FileSearch',
    'Search',
    'MessageSquare',
    'Sparkles',
    'Zap',
    'Globe',
    'Code',
    'FileText',
    'BarChart',
    'Shield',
    'Lightbulb',
];

const canSubmit = computed(() => {
    return (
        name.value.trim().length > 0 &&
        orchestratorPrompt.value.trim().length > 0 &&
        Object.values(selectedAgents.value).some(Boolean)
    );
});

function toggleAgent(agentId: number) {
    selectedAgents.value[agentId] = !selectedAgents.value[agentId];
}

function submit() {
    if (processing.value || !canSubmit.value) return;
    processing.value = true;

    const agents = Object.entries(selectedAgents.value)
        .filter(([, enabled]) => enabled)
        .map(([id]) => ({
            agent_id: Number(id),
            role_description: roleDescriptions.value[Number(id)] || null,
        }));

    router.post(
        taskGroupsStore.url(),
        {
            name: name.value,
            description: description.value || null,
            orchestrator_prompt: orchestratorPrompt.value,
            icon: icon.value,
            is_shared: isShared.value,
            agents,
        },
        {
            onError: (errs) => {
                errors.value = errs;
                processing.value = false;
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Create Task Group" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="mx-auto w-full max-w-2xl space-y-8">
                <div class="flex items-center gap-4">
                    <Button variant="ghost" size="icon" as-child>
                        <a :href="taskGroupsIndex.url()">
                            <ArrowLeft class="size-4" />
                        </a>
                    </Button>
                    <div>
                        <h1 class="text-2xl font-semibold">
                            Create Task Group
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Define a multi-agent workflow with an orchestrator
                            prompt.
                        </p>
                    </div>
                </div>

                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Basic Information</h2>

                    <div>
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            v-model="name"
                            placeholder="e.g. Research & Analysis Team"
                            class="mt-1.5"
                        />
                        <p
                            v-if="errors.name"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.name }}
                        </p>
                    </div>

                    <div>
                        <Label for="icon">Icon</Label>
                        <select
                            id="icon"
                            v-model="icon"
                            class="mt-1.5 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm text-foreground shadow-xs"
                        >
                            <option
                                v-for="opt in iconOptions"
                                :key="opt"
                                :value="opt"
                            >
                                {{ opt }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <Label for="description">Description</Label>
                        <textarea
                            id="description"
                            v-model="description"
                            rows="2"
                            placeholder="Brief description of this task group..."
                            class="mt-1.5 flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs"
                        />
                        <p
                            v-if="errors.description"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.description }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="is_shared"
                            :model-value="isShared"
                            @update:model-value="isShared = !!$event"
                        />
                        <Label for="is_shared">Share with team</Label>
                    </div>
                </section>

                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Orchestrator Prompt</h2>
                    <div>
                        <Label for="orchestrator_prompt">Prompt</Label>
                        <textarea
                            id="orchestrator_prompt"
                            v-model="orchestratorPrompt"
                            rows="6"
                            placeholder="Describe how the orchestrator should coordinate the agents..."
                            class="mt-1.5 flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs"
                        />
                        <p
                            v-if="errors.orchestrator_prompt"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.orchestrator_prompt }}
                        </p>
                    </div>
                </section>

                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Agents</h2>
                    <p class="text-sm text-muted-foreground">
                        Select agents to include in this task group.
                    </p>
                    <p v-if="errors.agents" class="text-sm text-destructive">
                        {{ errors.agents }}
                    </p>

                    <div
                        v-for="agent in agents"
                        :key="agent.id"
                        class="flex items-start gap-3 rounded-lg border p-3"
                    >
                        <Checkbox
                            :id="`agent-${agent.id}`"
                            :model-value="!!selectedAgents[agent.id]"
                            @update:model-value="toggleAgent(agent.id)"
                        />
                        <div class="flex-1 space-y-2">
                            <Label
                                :for="`agent-${agent.id}`"
                                class="font-medium"
                                >{{ agent.name }}</Label
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ agent.description }}
                            </p>
                            <div v-if="selectedAgents[agent.id]">
                                <Input
                                    v-model="roleDescriptions[agent.id]"
                                    placeholder="Role description for this agent (optional)"
                                    class="mt-1"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <div class="flex justify-end gap-3 pb-8">
                    <Button variant="outline" as-child>
                        <a :href="taskGroupsIndex.url()">Cancel</a>
                    </Button>
                    <Button
                        :disabled="!canSubmit || processing"
                        @click="submit"
                    >
                        {{ processing ? 'Creating...' : 'Create Task Group' }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
