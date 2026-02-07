<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as conversationsStore } from '@/actions/App/Http/Controllers/ConversationController';
import { Badge } from '@/components/ui/badge';

type Agent = {
    id: number;
    name: string;
    slug: string;
    icon: string;
    description: string;
    supported_data_source_types?: string[] | null;
};

defineProps<{
    agents: Agent[];
}>();

function selectAgent(agent: Agent) {
    const form = useForm({
        agent_id: agent.id,
        title: null as string | null,
    });

    form.post(conversationsStore.url());
}
</script>

<template>
    <div class="flex h-full flex-col items-center justify-center p-8">
        <div class="max-w-2xl text-center">
            <h2 class="text-2xl font-semibold text-foreground">Start a Conversation</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                Choose an agent to help you analyze your data.
            </p>
        </div>

        <div class="mt-8 grid w-full max-w-3xl grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button
                v-for="agent in agents"
                :key="agent.id"
                class="group flex flex-col items-start gap-3 rounded-xl border border-border bg-card p-4 text-left transition-all hover:border-primary/40 hover:shadow-primary-glow"
                @click="selectAgent(agent)"
            >
                <div class="flex items-center gap-3">
                    <span class="text-2xl">{{ agent.icon }}</span>
                    <h3 class="font-medium text-card-foreground group-hover:text-primary">
                        {{ agent.name }}
                    </h3>
                </div>
                <p class="text-sm text-muted-foreground">{{ agent.description }}</p>
                <div v-if="agent.supported_data_source_types?.length" class="flex flex-wrap gap-1.5">
                    <Badge
                        v-for="type in agent.supported_data_source_types"
                        :key="type"
                        variant="secondary"
                        class="text-xs"
                    >
                        {{ type.replace('_', ' ') }}
                    </Badge>
                </div>
            </button>
        </div>
    </div>
</template>
