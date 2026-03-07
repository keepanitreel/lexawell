<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import {
    update as agentsUpdate,
    index as agentsIndex,
    destroy as agentsDestroy,
} from '@/actions/App/Http/Controllers/AgentController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface AgentTool {
    id: number;
    slug: string;
    name: string;
    description: string;
    pivot?: { configuration: Record<string, string> | null };
}

interface AgentDataSource {
    id: number;
    name: string;
    type: string;
    pivot: { priority: number };
}

interface Agent {
    id: number;
    name: string;
    description: string;
    icon: string;
    is_active: boolean;
    system_prompt: string | null;
    prompt_persona: string | null;
    prompt_instructions: string | null;
    prompt_constraints: string | null;
    prompt_output_format: string | null;
    tools: AgentTool[];
    data_sources: AgentDataSource[];
}

interface AvailableTool {
    id: number;
    slug: string;
    name: string;
    description: string;
}

interface AvailableDataSource {
    id: number;
    name: string;
    type: string;
    status: string;
}

const props = defineProps<{
    agent: Agent;
    availableTools: AvailableTool[];
    availableDataSources: AvailableDataSource[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Agents', href: '/agents' },
    { title: props.agent.name },
];

const name = ref(props.agent.name);
const description = ref(props.agent.description);
const icon = ref(props.agent.icon);
const isActive = ref(props.agent.is_active);
const enabledDataSources = ref<Record<number, boolean>>({});
const dataSourcePriorities = ref<Record<number, number>>({});

// Initialize from existing agent data sources
for (const ds of props.agent.data_sources) {
    enabledDataSources.value[ds.id] = true;
    dataSourcePriorities.value[ds.id] = ds.pivot.priority;
}

// Prompt fields
const promptPersona = ref(props.agent.prompt_persona ?? '');
const promptInstructions = ref(props.agent.prompt_instructions ?? '');
const promptConstraints = ref(props.agent.prompt_constraints ?? '');
const promptOutputFormat = ref(props.agent.prompt_output_format ?? '');
const advancedMode = ref(!!props.agent.system_prompt);
const systemPrompt = ref(props.agent.system_prompt ?? '');

// Tools — initialize from agent's current tools
const enabledTools = ref<Record<number, boolean>>({});
const toolConfigurations = ref<Record<number, Record<string, string>>>({});

for (const tool of props.agent.tools) {
    enabledTools.value[tool.id] = true;
    if (tool.pivot?.configuration) {
        toolConfigurations.value[tool.id] = { ...tool.pivot.configuration };
    }
}

const errors = ref<Record<string, string>>({});
const processing = ref(false);

const iconOptions = [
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
    return name.value.trim().length > 0 && description.value.trim().length > 0;
});

function toggleTool(toolId: number) {
    enabledTools.value[toolId] = !enabledTools.value[toolId];
}

function submit() {
    processing.value = true;
    errors.value = {};

    const tools = Object.entries(enabledTools.value)
        .filter(([, enabled]) => enabled)
        .map(([toolId]) => ({
            tool_id: Number(toolId),
            configuration:
                Object.keys(toolConfigurations.value[Number(toolId)] || {})
                    .length > 0
                    ? toolConfigurations.value[Number(toolId)]
                    : null,
        }));

    const dataSources = Object.entries(enabledDataSources.value)
        .filter(([, enabled]) => enabled)
        .map(([id]) => ({
            data_source_id: Number(id),
            priority: dataSourcePriorities.value[Number(id)] ?? 0,
        }));

    router.put(
        agentsUpdate.url(props.agent.id),
        {
            name: name.value,
            description: description.value,
            icon: icon.value,
            data_sources: dataSources,
            is_active: isActive.value,
            system_prompt: advancedMode.value
                ? systemPrompt.value || null
                : null,
            prompt_persona: !advancedMode.value
                ? promptPersona.value || null
                : null,
            prompt_instructions: !advancedMode.value
                ? promptInstructions.value || null
                : null,
            prompt_constraints: !advancedMode.value
                ? promptConstraints.value || null
                : null,
            prompt_output_format: !advancedMode.value
                ? promptOutputFormat.value || null
                : null,
            tools,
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

function deleteAgent() {
    if (confirm(`Are you sure you want to delete "${props.agent.name}"?`)) {
        router.delete(agentsDestroy.url(props.agent.id));
    }
}
</script>

<template>
    <Head :title="`Edit ${agent.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="mx-auto w-full max-w-2xl space-y-8">
                <!-- Header -->
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-semibold">Edit Agent</h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Update this agent's configuration, prompt, and
                            tools.
                        </p>
                    </div>
                    <Button
                        variant="destructive"
                        size="sm"
                        @click="deleteAgent"
                    >
                        Delete
                    </Button>
                </div>

                <!-- Basic Info -->
                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Basic Information</h2>

                    <div>
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            v-model="name"
                            placeholder="e.g. Document Analyst"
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
                        <p
                            v-if="errors.icon"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.icon }}
                        </p>
                    </div>

                    <div>
                        <Label for="description">Description</Label>
                        <textarea
                            id="description"
                            v-model="description"
                            rows="3"
                            class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                            placeholder="Describe what this agent does..."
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
                            id="is-active"
                            :model-value="isActive"
                            @update:model-value="isActive = !!$event"
                        />
                        <Label for="is-active" class="cursor-pointer"
                            >Active</Label
                        >
                    </div>
                </section>

                <!-- Data Sources -->
                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Data Sources</h2>
                    <p class="text-sm text-muted-foreground">
                        Choose which data sources this agent can access.
                    </p>

                    <div
                        v-if="props.availableDataSources.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No data sources available. Create a data source first.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="ds in props.availableDataSources"
                            :key="ds.id"
                            class="flex items-center gap-3 rounded-lg border border-border p-3"
                        >
                            <Checkbox
                                :id="`ds-${ds.id}`"
                                :model-value="!!enabledDataSources[ds.id]"
                                @update:model-value="
                                    enabledDataSources[ds.id] = !!$event
                                "
                            />
                            <div class="flex-1">
                                <Label
                                    :for="`ds-${ds.id}`"
                                    class="cursor-pointer font-medium"
                                >
                                    {{ ds.name }}
                                </Label>
                                <p class="text-xs text-muted-foreground">
                                    {{ ds.type }}
                                </p>
                            </div>
                            <div
                                v-if="enabledDataSources[ds.id]"
                                class="flex items-center gap-2"
                            >
                                <Label
                                    :for="`ds-priority-${ds.id}`"
                                    class="text-xs text-muted-foreground"
                                    >Priority</Label
                                >
                                <Input
                                    :id="`ds-priority-${ds.id}`"
                                    type="number"
                                    min="0"
                                    max="100"
                                    :model-value="
                                        String(dataSourcePriorities[ds.id] ?? 0)
                                    "
                                    class="w-20"
                                    @update:model-value="
                                        dataSourcePriorities[ds.id] =
                                            Number($event)
                                    "
                                />
                            </div>
                        </div>
                    </div>
                    <p
                        v-if="errors.data_sources"
                        class="text-sm text-destructive"
                    >
                        {{ errors.data_sources }}
                    </p>
                </section>

                <!-- Prompt Builder -->
                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-medium">System Prompt</h2>
                        <div class="flex items-center gap-2">
                            <Checkbox
                                id="advanced-mode"
                                :model-value="advancedMode"
                                @update:model-value="advancedMode = !!$event"
                            />
                            <Label
                                for="advanced-mode"
                                class="cursor-pointer text-sm"
                            >
                                Advanced Mode
                            </Label>
                        </div>
                    </div>

                    <template v-if="!advancedMode">
                        <div>
                            <Label for="persona">Persona / Role</Label>
                            <textarea
                                id="persona"
                                v-model="promptPersona"
                                rows="2"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="a helpful document analyst that specializes in extracting insights from uploaded files"
                            />
                            <p class="mt-1 text-xs text-muted-foreground">
                                Completes the sentence "You are..."
                            </p>
                            <p
                                v-if="errors.prompt_persona"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.prompt_persona }}
                            </p>
                        </div>

                        <div>
                            <Label for="instructions">Instructions</Label>
                            <textarea
                                id="instructions"
                                v-model="promptInstructions"
                                rows="4"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="When a user asks a question, search through the available documents to find relevant information."
                            />
                            <p
                                v-if="errors.prompt_instructions"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.prompt_instructions }}
                            </p>
                        </div>

                        <div>
                            <Label for="constraints">Constraints</Label>
                            <textarea
                                id="constraints"
                                v-model="promptConstraints"
                                rows="3"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="Never fabricate information. If you cannot find the answer in the documents, say so clearly."
                            />
                            <p
                                v-if="errors.prompt_constraints"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.prompt_constraints }}
                            </p>
                        </div>

                        <div>
                            <Label for="output-format">Output Format</Label>
                            <textarea
                                id="output-format"
                                v-model="promptOutputFormat"
                                rows="3"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="Respond in markdown. Use bullet points for lists and code blocks for SQL queries."
                            />
                            <p
                                v-if="errors.prompt_output_format"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.prompt_output_format }}
                            </p>
                        </div>
                    </template>

                    <template v-else>
                        <div>
                            <Label for="system-prompt">Raw System Prompt</Label>
                            <textarea
                                id="system-prompt"
                                v-model="systemPrompt"
                                rows="12"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 font-mono text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="You are a helpful assistant..."
                            />
                            <p class="mt-1 text-xs text-muted-foreground">
                                This raw prompt will be sent directly to the
                                LLM. Structured fields are ignored in advanced
                                mode.
                            </p>
                            <p
                                v-if="errors.system_prompt"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.system_prompt }}
                            </p>
                        </div>
                    </template>
                </section>

                <!-- Tools -->
                <section class="space-y-4">
                    <h2 class="text-lg font-medium">Tools</h2>
                    <p class="text-sm text-muted-foreground">
                        Enable tools this agent can use during conversations.
                    </p>

                    <div
                        v-if="availableTools.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No tools available. Tools are registered at the system
                        level.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="tool in availableTools"
                            :key="tool.id"
                            class="rounded-lg border border-border p-4"
                        >
                            <div class="flex items-start gap-3">
                                <Checkbox
                                    :id="`tool-${tool.id}`"
                                    :model-value="!!enabledTools[tool.id]"
                                    class="mt-0.5"
                                    @update:model-value="toggleTool(tool.id)"
                                />
                                <div class="flex-1">
                                    <Label
                                        :for="`tool-${tool.id}`"
                                        class="cursor-pointer font-medium"
                                    >
                                        {{ tool.name }}
                                    </Label>
                                    <p
                                        class="mt-0.5 text-sm text-muted-foreground"
                                    >
                                        {{ tool.description }}
                                    </p>

                                    <div
                                        v-if="enabledTools[tool.id]"
                                        class="mt-3 space-y-2 border-t border-border pt-3"
                                    >
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Configuration (optional key-value
                                            pairs)
                                        </p>
                                        <div class="flex gap-2">
                                            <Input
                                                placeholder="Key (e.g. max_results)"
                                                class="flex-1"
                                                @keydown.enter.prevent="
                                                    ($event: KeyboardEvent) => {
                                                        const input =
                                                            $event.target as HTMLInputElement;
                                                        if (input.value) {
                                                            if (
                                                                !toolConfigurations[
                                                                    tool.id
                                                                ]
                                                            )
                                                                toolConfigurations[
                                                                    tool.id
                                                                ] = {};
                                                            toolConfigurations[
                                                                tool.id
                                                            ][input.value] = '';
                                                            input.value = '';
                                                        }
                                                    }
                                                "
                                            />
                                        </div>
                                        <div
                                            v-for="(
                                                value, key
                                            ) in toolConfigurations[tool.id]"
                                            :key="key"
                                            class="flex items-center gap-2"
                                        >
                                            <span
                                                class="w-32 shrink-0 truncate text-sm text-muted-foreground"
                                            >
                                                {{ key }}
                                            </span>
                                            <Input
                                                :model-value="value"
                                                placeholder="Value"
                                                class="flex-1"
                                                @update:model-value="
                                                    toolConfigurations[tool.id][
                                                        key as string
                                                    ] = $event as string
                                                "
                                            />
                                            <button
                                                class="text-sm text-muted-foreground hover:text-destructive"
                                                @click="
                                                    delete toolConfigurations[
                                                        tool.id
                                                    ][key as string]
                                                "
                                            >
                                                &times;
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Actions -->
                <div class="flex justify-between border-t border-border pt-6">
                    <Button variant="outline" as-child>
                        <a :href="agentsIndex.url()">
                            <ArrowLeft class="mr-2 size-4" />
                            Back
                        </a>
                    </Button>
                    <Button
                        :disabled="!canSubmit || processing"
                        @click="submit"
                    >
                        {{ processing ? 'Saving...' : 'Save Changes' }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
