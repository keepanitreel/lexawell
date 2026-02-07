<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Database,
    FileUp,
    Cloud,
    HardDrive,
    Upload,
    X,
} from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
    { title: 'Create' },
];

const step = ref(1);
const selectedType = ref('');
const name = ref('');
const description = ref('');
const files = ref<File[]>([]);
const errors = ref<Record<string, string>>({});
const processing = ref(false);

const types = [
    {
        value: 'file_upload',
        label: 'File Upload',
        description: 'Upload PDF, CSV, TXT, and other document files.',
        icon: FileUp,
    },
    {
        value: 'database',
        label: 'Database',
        description: 'Connect to a PostgreSQL, MySQL, or SQLite database.',
        icon: Database,
        comingSoon: true,
    },
    {
        value: 'google_drive',
        label: 'Google Drive',
        description: 'Import documents from your Google Drive.',
        icon: Cloud,
        comingSoon: true,
    },
    {
        value: 's3',
        label: 'S3 Storage',
        description: 'Connect to an Amazon S3 or compatible bucket.',
        icon: HardDrive,
        comingSoon: true,
    },
];

const canProceedToStep2 = computed(() => selectedType.value !== '');
const canProceedToStep3 = computed(() => {
    if (selectedType.value === 'file_upload') {
        return files.value.length > 0;
    }

    return true;
});
const canSubmit = computed(() => name.value.trim().length > 0);

function selectType(type: string) {
    const typeConfig = types.find((t) => t.value === type);
    if (typeConfig?.comingSoon) return;
    selectedType.value = type;
}

function handleFileSelect(event: Event) {
    const input = event.target as HTMLInputElement;
    if (input.files) {
        files.value = [...files.value, ...Array.from(input.files)];
    }
    input.value = '';
}

function handleDrop(event: DragEvent) {
    event.preventDefault();
    if (event.dataTransfer?.files) {
        files.value = [...files.value, ...Array.from(event.dataTransfer.files)];
    }
}

function removeFile(index: number) {
    files.value = files.value.filter((_, i) => i !== index);
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;

    return `${(bytes / 1048576).toFixed(1)} MB`;
}

function submit() {
    processing.value = true;
    errors.value = {};

    const formData = new FormData();
    formData.append('name', name.value);
    formData.append('type', selectedType.value);
    if (description.value) {
        formData.append('description', description.value);
    }
    files.value.forEach((file) => {
        formData.append('files[]', file);
    });

    router.post('/data-sources', formData, {
        forceFormData: true,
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
    <Head title="Create Data Source" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="mx-auto w-full max-w-2xl">
                <!-- Step indicator -->
                <div class="mb-8 flex items-center justify-center gap-2">
                    <div
                        v-for="s in 3"
                        :key="s"
                        class="flex items-center gap-2"
                    >
                        <div
                            class="flex size-8 items-center justify-center rounded-full text-sm font-medium transition-colors"
                            :class="
                                s <= step
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            {{ s }}
                        </div>
                        <div
                            v-if="s < 3"
                            class="h-px w-12 transition-colors"
                            :class="
                                s < step ? 'bg-primary' : 'bg-border'
                            "
                        />
                    </div>
                </div>

                <!-- Step 1: Choose type -->
                <div v-if="step === 1">
                    <h2 class="mb-1 text-xl font-semibold">
                        Choose a source type
                    </h2>
                    <p class="text-muted-foreground mb-6 text-sm">
                        Select how you want to connect your data.
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <Card
                            v-for="type in types"
                            :key="type.value"
                            class="cursor-pointer transition-colors"
                            :class="[
                                selectedType === type.value
                                    ? 'border-primary bg-primary/5'
                                    : type.comingSoon
                                      ? 'cursor-not-allowed opacity-50'
                                      : 'hover:border-primary/30',
                            ]"
                            @click="selectType(type.value)"
                        >
                            <CardContent class="flex items-start gap-3 p-4">
                                <div class="bg-muted flex size-10 shrink-0 items-center justify-center rounded-lg">
                                    <component
                                        :is="type.icon"
                                        class="text-muted-foreground size-5"
                                    />
                                </div>
                                <div>
                                    <p class="font-medium">
                                        {{ type.label }}
                                        <span
                                            v-if="type.comingSoon"
                                            class="text-muted-foreground ml-1 text-xs"
                                        >
                                            Coming soon
                                        </span>
                                    </p>
                                    <p class="text-muted-foreground mt-0.5 text-sm">
                                        {{ type.description }}
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <Button
                            :disabled="!canProceedToStep2"
                            @click="step = 2"
                        >
                            Next
                            <ArrowRight class="ml-2 size-4" />
                        </Button>
                    </div>
                </div>

                <!-- Step 2: Configure -->
                <div v-if="step === 2">
                    <h2 class="mb-1 text-xl font-semibold">
                        Upload files
                    </h2>
                    <p class="text-muted-foreground mb-6 text-sm">
                        Drag and drop files or click to browse. Supported:
                        PDF, CSV, TXT, MD, DOC, DOCX, JSON, XLSX (max 50MB
                        each).
                    </p>

                    <div
                        class="flex flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed border-border px-6 py-12 transition-colors hover:border-primary/50"
                        @dragover.prevent
                        @drop="handleDrop"
                    >
                        <Upload class="text-muted-foreground size-10" />
                        <p class="text-muted-foreground text-sm">
                            Drag files here or
                            <label
                                class="cursor-pointer font-medium text-primary underline underline-offset-4"
                            >
                                browse
                                <input
                                    type="file"
                                    multiple
                                    class="hidden"
                                    accept=".pdf,.csv,.txt,.md,.doc,.docx,.json,.xlsx"
                                    @change="handleFileSelect"
                                />
                            </label>
                        </p>
                    </div>

                    <div v-if="files.length > 0" class="mt-4 space-y-2">
                        <div
                            v-for="(file, index) in files"
                            :key="index"
                            class="flex items-center justify-between rounded-lg border border-border px-3 py-2"
                        >
                            <div class="flex items-center gap-2 truncate">
                                <FileUp class="text-muted-foreground size-4 shrink-0" />
                                <span class="truncate text-sm">
                                    {{ file.name }}
                                </span>
                                <span class="text-muted-foreground shrink-0 text-xs">
                                    {{ formatFileSize(file.size) }}
                                </span>
                            </div>
                            <button
                                class="text-muted-foreground hover:text-destructive"
                                @click="removeFile(index)"
                            >
                                <X class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="errors['files'] || errors['files.0']"
                        class="mt-2 text-sm text-destructive"
                    >
                        {{ errors['files'] || errors['files.0'] }}
                    </div>

                    <div class="mt-6 flex justify-between">
                        <Button variant="outline" @click="step = 1">
                            <ArrowLeft class="mr-2 size-4" />
                            Back
                        </Button>
                        <Button
                            :disabled="!canProceedToStep3"
                            @click="step = 3"
                        >
                            Next
                            <ArrowRight class="ml-2 size-4" />
                        </Button>
                    </div>
                </div>

                <!-- Step 3: Name and describe -->
                <div v-if="step === 3">
                    <h2 class="mb-1 text-xl font-semibold">
                        Name your data source
                    </h2>
                    <p class="text-muted-foreground mb-6 text-sm">
                        Give it a name so you can easily find it later.
                    </p>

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
                    </div>

                    <div class="mt-6 flex justify-between">
                        <Button variant="outline" @click="step = 2">
                            <ArrowLeft class="mr-2 size-4" />
                            Back
                        </Button>
                        <Button
                            :disabled="!canSubmit || processing"
                            @click="submit"
                        >
                            {{ processing ? 'Creating...' : 'Create Data Source' }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
