<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Cloud,
    Database,
    FileUp,
    HardDrive,
    Loader2,
    Upload,
    X,
    XCircle,
} from 'lucide-vue-next';
import { ref, computed, watch } from 'vue';
import ContextAssistant from '@/components/data-sources/ContextAssistant.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { getCsrfHeaders } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
    { title: 'Create' },
];

const step = ref(1);
const selectedType = ref('');
const name = ref('');
const description = ref('');
const aiContext = ref('');
const files = ref<File[]>([]);
const errors = ref<Record<string, string>>({});
const processing = ref(false);

// Database config
const dbDriver = ref('pgsql');
const dbHost = ref('localhost');
const dbPort = ref(5432);
const dbDatabase = ref('');
const dbUsername = ref('');
const dbPassword = ref('');

// S3 config
const s3Bucket = ref('');
const s3Region = ref('us-east-1');
const s3AccessKey = ref('');
const s3SecretKey = ref('');
const s3Prefix = ref('');
const s3Endpoint = ref('');
const s3Url = ref('');

// Test connection state
const testingConnection = ref(false);
const connectionResult = ref<{ success: boolean; message: string } | null>(
    null,
);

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
    },
    {
        value: 'google_drive',
        label: 'Google Drive',
        description: 'Import documents from your Google Drive.',
        icon: Cloud,
    },
    {
        value: 's3',
        label: 'S3 Storage',
        description: 'Connect to an Amazon S3 or compatible bucket.',
        icon: HardDrive,
    },
];

const canProceedToStep2 = computed(() => {
    return selectedType.value !== '' && selectedType.value !== 'google_drive';
});

const canSubmit = computed(() => {
    if (!name.value.trim()) return false;

    if (selectedType.value === 'file_upload') {
        return files.value.length > 0;
    }

    if (selectedType.value === 'database' || selectedType.value === 's3') {
        return connectionResult.value?.success === true;
    }

    return false;
});

const currentConfiguration = computed<Record<string, unknown>>(() => {
    if (selectedType.value === 'database') {
        return {
            driver: dbDriver.value,
            host: dbHost.value,
            port: Number(dbPort.value),
            database: dbDatabase.value,
            username: dbUsername.value,
            password: dbPassword.value,
        };
    }
    if (selectedType.value === 's3') {
        return {
            bucket: s3Bucket.value,
            region: s3Region.value,
            access_key: s3AccessKey.value,
            secret_key: s3SecretKey.value,
            prefix: s3Prefix.value || undefined,
            endpoint: s3Endpoint.value || undefined,
            url: s3Url.value || undefined,
        };
    }
    return {};
});

// Watch driver changes to update default port
watch(dbDriver, (newDriver) => {
    dbPort.value = newDriver === 'mysql' ? 3306 : 5432;
    connectionResult.value = null;
});

// Reset connection result when type changes
watch(selectedType, () => {
    connectionResult.value = null;
});

// Reset connection result when any database config field changes
watch([dbHost, dbPort, dbDatabase, dbUsername, dbPassword], () => {
    connectionResult.value = null;
});

// Reset connection result when any S3 config field changes
watch(
    [s3Bucket, s3Region, s3AccessKey, s3SecretKey, s3Prefix, s3Endpoint, s3Url],
    () => {
        connectionResult.value = null;
    },
);

function selectType(type: string) {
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

async function testConnection() {
    testingConnection.value = true;
    connectionResult.value = null;

    const configuration =
        selectedType.value === 'database'
            ? {
                  driver: dbDriver.value,
                  host: dbHost.value,
                  port: Number(dbPort.value),
                  database: dbDatabase.value,
                  username: dbUsername.value,
                  password: dbPassword.value,
              }
            : {
                  bucket: s3Bucket.value,
                  region: s3Region.value,
                  access_key: s3AccessKey.value,
                  secret_key: s3SecretKey.value,
                  prefix: s3Prefix.value || undefined,
                  endpoint: s3Endpoint.value || undefined,
                  url: s3Url.value || undefined,
              };

    try {
        const response = await fetch('/data-sources/test-connection', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                type: selectedType.value,
                configuration,
            }),
        });
        connectionResult.value = await response.json();
    } catch {
        connectionResult.value = {
            success: false,
            message: 'Network error. Please try again.',
        };
    } finally {
        testingConnection.value = false;
    }
}

function submit() {
    processing.value = true;
    errors.value = {};

    if (selectedType.value === 'file_upload') {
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
    } else {
        const configuration =
            selectedType.value === 'database'
                ? {
                      driver: dbDriver.value,
                      host: dbHost.value,
                      port: Number(dbPort.value),
                      database: dbDatabase.value,
                      username: dbUsername.value,
                      password: dbPassword.value,
                  }
                : {
                      bucket: s3Bucket.value,
                      region: s3Region.value,
                      access_key: s3AccessKey.value,
                      secret_key: s3SecretKey.value,
                      prefix: s3Prefix.value || undefined,
                      endpoint: s3Endpoint.value || undefined,
                      url: s3Url.value || undefined,
                  };

        router.post(
            '/data-sources',
            {
                name: name.value,
                description: description.value || undefined,
                type: selectedType.value,
                configuration,
                ai_context: aiContext.value || undefined,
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
                        v-for="s in 2"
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
                            v-if="s < 2"
                            class="h-px w-12 transition-colors"
                            :class="s < step ? 'bg-primary' : 'bg-border'"
                        />
                    </div>
                </div>

                <!-- Step 1: Choose type -->
                <div v-if="step === 1">
                    <h2 class="mb-1 text-xl font-semibold">
                        Choose a source type
                    </h2>
                    <p class="mb-6 text-sm text-muted-foreground">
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
                                    : 'hover:border-primary/30',
                            ]"
                            @click="selectType(type.value)"
                        >
                            <CardContent class="flex items-start gap-3 p-4">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted"
                                >
                                    <component
                                        :is="type.icon"
                                        class="size-5 text-muted-foreground"
                                    />
                                </div>
                                <div>
                                    <p class="font-medium">
                                        {{ type.label }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-sm text-muted-foreground"
                                    >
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

                <!-- Step 2: Name, describe, and configure -->
                <div v-if="step === 2">
                    <h2 class="mb-1 text-xl font-semibold">
                        Configure your data source
                    </h2>
                    <p class="mb-6 text-sm text-muted-foreground">
                        Name your data source and set up the connection.
                    </p>

                    <!-- Name and Description -->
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
                                <span class="text-muted-foreground"
                                    >(optional)</span
                                >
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

                    <hr class="my-6 border-border" />

                    <!-- File Upload -->
                    <template v-if="selectedType === 'file_upload'">
                        <h3 class="mb-1 text-base font-medium">Upload files</h3>
                        <p class="mb-4 text-sm text-muted-foreground">
                            Drag and drop files or click to browse. Supported:
                            PDF, CSV, TXT, MD, DOC, DOCX, JSON, XLSX (max 50MB
                            each).
                        </p>

                        <div
                            class="flex flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed border-border px-6 py-12 transition-colors hover:border-primary/50"
                            @dragover.prevent
                            @drop="handleDrop"
                        >
                            <Upload class="size-10 text-muted-foreground" />
                            <p class="text-sm text-muted-foreground">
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
                                    <FileUp
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                    <span class="truncate text-sm">
                                        {{ file.name }}
                                    </span>
                                    <span
                                        class="shrink-0 text-xs text-muted-foreground"
                                    >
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
                    </template>

                    <!-- Database -->
                    <template v-else-if="selectedType === 'database'">
                        <h3 class="mb-1 text-base font-medium">
                            Database connection
                        </h3>
                        <p class="mb-4 text-sm text-muted-foreground">
                            Provide your database credentials. The connection
                            will be read-only to keep your data safe.
                        </p>

                        <div class="space-y-4">
                            <div>
                                <Label for="db-driver">Driver</Label>
                                <select
                                    id="db-driver"
                                    v-model="dbDriver"
                                    class="mt-1.5 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm text-foreground shadow-xs"
                                >
                                    <option value="mysql">MySQL</option>
                                    <option value="pgsql">PostgreSQL</option>
                                </select>
                            </div>

                            <div>
                                <Label for="db-host">Host</Label>
                                <Input
                                    id="db-host"
                                    v-model="dbHost"
                                    placeholder="localhost"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="db-port">Port</Label>
                                <Input
                                    id="db-port"
                                    v-model="dbPort"
                                    type="number"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="db-database">Database</Label>
                                <Input
                                    id="db-database"
                                    v-model="dbDatabase"
                                    placeholder="my_database"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="db-username">Username</Label>
                                <Input
                                    id="db-username"
                                    v-model="dbUsername"
                                    placeholder="db_user"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="db-password">Password</Label>
                                <Input
                                    id="db-password"
                                    v-model="dbPassword"
                                    type="password"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Button
                                    variant="outline"
                                    :disabled="testingConnection"
                                    @click="testConnection"
                                >
                                    <Loader2
                                        v-if="testingConnection"
                                        class="mr-2 size-4 animate-spin"
                                    />
                                    Test Connection
                                </Button>

                                <div
                                    v-if="connectionResult"
                                    class="mt-3 flex items-center gap-2 text-sm"
                                >
                                    <CheckCircle2
                                        v-if="connectionResult.success"
                                        class="size-4 text-green-500"
                                    />
                                    <XCircle
                                        v-else
                                        class="size-4 text-destructive"
                                    />
                                    <span
                                        :class="
                                            connectionResult.success
                                                ? 'text-green-500'
                                                : 'text-destructive'
                                        "
                                    >
                                        {{ connectionResult.message }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- S3 -->
                    <template v-else-if="selectedType === 's3'">
                        <h3 class="mb-1 text-base font-medium">
                            S3 connection
                        </h3>
                        <p class="mb-4 text-sm text-muted-foreground">
                            Provide your S3 bucket credentials. We will index
                            the files in your bucket for search.
                        </p>

                        <div class="space-y-4">
                            <div>
                                <Label for="s3-bucket">Bucket</Label>
                                <Input
                                    id="s3-bucket"
                                    v-model="s3Bucket"
                                    placeholder="my-bucket"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="s3-region">Region</Label>
                                <Input
                                    id="s3-region"
                                    v-model="s3Region"
                                    placeholder="us-east-1"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="s3-access-key">Access Key</Label>
                                <Input
                                    id="s3-access-key"
                                    v-model="s3AccessKey"
                                    placeholder="AKIA..."
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="s3-secret-key">Secret Key</Label>
                                <Input
                                    id="s3-secret-key"
                                    v-model="s3SecretKey"
                                    type="password"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Label for="s3-endpoint">
                                    Endpoint
                                    <span class="text-muted-foreground"
                                        >(optional)</span
                                    >
                                </Label>
                                <Input
                                    id="s3-endpoint"
                                    v-model="s3Endpoint"
                                    placeholder="e.g. https://s3.us-west-2.amazonaws.com"
                                    class="mt-1.5"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Custom endpoint for S3-compatible services
                                    (MinIO, DigitalOcean Spaces, etc.)
                                </p>
                            </div>

                            <div>
                                <Label for="s3-url">
                                    URL
                                    <span class="text-muted-foreground"
                                        >(optional)</span
                                    >
                                </Label>
                                <Input
                                    id="s3-url"
                                    v-model="s3Url"
                                    placeholder="e.g. https://cdn.example.com"
                                    class="mt-1.5"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Custom base URL for accessing stored files
                                    (CDN or public URL).
                                </p>
                            </div>

                            <div>
                                <Label for="s3-prefix">
                                    Prefix
                                    <span class="text-muted-foreground"
                                        >(optional)</span
                                    >
                                </Label>
                                <Input
                                    id="s3-prefix"
                                    v-model="s3Prefix"
                                    placeholder="e.g. documents/"
                                    class="mt-1.5"
                                />
                            </div>

                            <div>
                                <Button
                                    variant="outline"
                                    :disabled="testingConnection"
                                    @click="testConnection"
                                >
                                    <Loader2
                                        v-if="testingConnection"
                                        class="mr-2 size-4 animate-spin"
                                    />
                                    Test Connection
                                </Button>

                                <div
                                    v-if="connectionResult"
                                    class="mt-3 flex items-center gap-2 text-sm"
                                >
                                    <CheckCircle2
                                        v-if="connectionResult.success"
                                        class="size-4 text-green-500"
                                    />
                                    <XCircle
                                        v-else
                                        class="size-4 text-destructive"
                                    />
                                    <span
                                        :class="
                                            connectionResult.success
                                                ? 'text-green-500'
                                                : 'text-destructive'
                                        "
                                    >
                                        {{ connectionResult.message }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Google Drive (placeholder) -->
                    <template v-else-if="selectedType === 'google_drive'">
                        <h3 class="mb-1 text-base font-medium">Google Drive</h3>

                        <Card class="mt-6">
                            <CardContent
                                class="flex flex-col items-center gap-4 p-8 text-center"
                            >
                                <div
                                    class="flex size-14 items-center justify-center rounded-full bg-muted"
                                >
                                    <Cloud
                                        class="size-7 text-muted-foreground"
                                    />
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    Google Drive integration is coming soon.
                                    OAuth setup will be available in a future
                                    update.
                                </p>
                            </CardContent>
                        </Card>
                    </template>

                    <!-- AI Context (database/s3 only) -->
                    <div
                        v-if="
                            selectedType === 'database' || selectedType === 's3'
                        "
                        class="mt-6"
                    >
                        <hr class="mb-6 border-border" />
                        <div>
                            <div class="flex items-center justify-between">
                                <Label for="ai-context">
                                    Help the AI understand your data
                                    <span class="text-muted-foreground"
                                        >(optional)</span
                                    >
                                </Label>
                                <ContextAssistant
                                    v-model="aiContext"
                                    :type="selectedType"
                                    :configuration="currentConfiguration"
                                />
                            </div>
                            <textarea
                                id="ai-context"
                                v-model="aiContext"
                                rows="4"
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="Describe your tables, columns, relationships, and any domain-specific terminology. For example: 'The vins table stores vehicle identification numbers. created_at is when the record was added. The dealers table links to vins via dealer_id.'"
                            />
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                This context helps the AI write accurate
                                queries. You can update this anytime from the
                                edit page.
                            </p>
                            <p
                                v-if="errors.ai_context"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.ai_context }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-between">
                        <Button variant="outline" @click="step = 1">
                            <ArrowLeft class="mr-2 size-4" />
                            Back
                        </Button>
                        <Button
                            :disabled="!canSubmit || processing"
                            @click="submit"
                        >
                            {{
                                processing
                                    ? 'Creating...'
                                    : 'Create Data Source'
                            }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
