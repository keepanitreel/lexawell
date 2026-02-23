<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import ContextAssistant from '@/components/data-sources/ContextAssistant.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface DataSource {
    id: number;
    name: string;
    description: string | null;
    type: string;
    ai_context: string | null;
}

const props = defineProps<{
    dataSource: DataSource;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
    { title: props.dataSource.name, href: `/data-sources/${props.dataSource.id}` },
    { title: 'Edit' },
];

const name = ref(props.dataSource.name);
const description = ref(props.dataSource.description ?? '');
const aiContext = ref(props.dataSource.ai_context ?? '');
const errors = ref<Record<string, string>>({});
const processing = ref(false);

function submit() {
    processing.value = true;
    errors.value = {};

    router.put(`/data-sources/${props.dataSource.id}`, {
        name: name.value,
        description: description.value || undefined,
        ai_context: aiContext.value || undefined,
    }, {
        onError: (errs) => {
            errors.value = errs;
            processing.value = false;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
}
</script>

<template>
    <Head :title="`Edit ${dataSource.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="mx-auto w-full max-w-2xl">
                <div class="mb-6 flex items-center gap-4">
                    <Button variant="ghost" size="icon" as-child>
                        <a :href="`/data-sources/${dataSource.id}`">
                            <ArrowLeft class="size-4" />
                        </a>
                    </Button>
                    <h1 class="text-xl font-semibold">
                        Edit Data Source
                    </h1>
                </div>

                <div class="space-y-4">
                    <div>
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            v-model="name"
                            placeholder="e.g. Product Documentation"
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
                        <Label for="description">
                            Description
                            <span class="text-muted-foreground">(optional)</span>
                        </Label>
                        <Input
                            id="description"
                            v-model="description"
                            placeholder="Brief description of what this data source contains"
                            class="mt-1.5"
                        />
                        <p
                            v-if="errors.description"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.description }}
                        </p>
                    </div>

                    <div v-if="dataSource.type === 'database' || dataSource.type === 's3'">
                        <div class="flex items-center justify-between">
                            <Label for="ai-context">
                                Help the AI understand your data
                                <span class="text-muted-foreground">(optional)</span>
                            </Label>
                            <ContextAssistant
                                v-model="aiContext"
                                :type="dataSource.type"
                                :data-source-id="dataSource.id"
                            />
                        </div>
                        <textarea
                            id="ai-context"
                            v-model="aiContext"
                            rows="6"
                            class="border-input bg-background text-foreground placeholder:text-muted-foreground flex w-full rounded-md border px-3 py-2 text-sm shadow-xs mt-1.5 resize-y"
                            placeholder="Describe your tables, columns, relationships, and any domain-specific terminology. For example: 'The vins table stores vehicle identification numbers. created_at is when the record was added. The dealers table links to vins via dealer_id.'"
                        />
                        <p class="text-muted-foreground mt-1.5 text-xs">
                            This context helps the AI write accurate queries against your data.
                        </p>
                        <p
                            v-if="errors.ai_context"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ errors.ai_context }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <Button variant="outline" as-child>
                            <a :href="`/data-sources/${dataSource.id}`">
                                Cancel
                            </a>
                        </Button>
                        <Button
                            :disabled="!name.trim() || processing"
                            @click="submit"
                        >
                            {{ processing ? 'Saving...' : 'Save Changes' }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
