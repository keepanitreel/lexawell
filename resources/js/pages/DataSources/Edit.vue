<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Loader2,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ContextAssistant from '@/components/data-sources/ContextAssistant.vue';
import TableList from '@/components/data-sources/TableList.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { getCsrfHeaders } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';

interface DataSource {
    id: number;
    name: string;
    description: string | null;
    type: string;
    ai_context: string | null;
    allowed_tables: string[] | null;
    configuration: Record<string, unknown> | null;
    schema_cache: { tables?: Record<string, unknown> } | null;
}

const props = defineProps<{
    dataSource: DataSource;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
    { title: props.dataSource.name },
];

const config = props.dataSource.configuration ?? {};

const name = ref(props.dataSource.name);
const description = ref(props.dataSource.description ?? '');
const aiContext = ref(props.dataSource.ai_context ?? '');
const allowedTables = ref<string[] | null>(
    props.dataSource.allowed_tables ?? null,
);
const cachedTables = computed(() => {
    const tables = props.dataSource.schema_cache?.tables;
    if (!tables) return [];
    return Object.keys(tables).sort();
});
const hasConfiguration = computed(
    () =>
        !!props.dataSource.configuration &&
        Object.keys(props.dataSource.configuration).length > 0,
);
const errors = ref<Record<string, string>>({});
const processing = ref(false);

// Collapsible state (default collapsed on edit page)
const dbConnectionOpen = ref(false);
const s3ConnectionOpen = ref(false);

// Database config
const dbDriver = ref(String(config.driver ?? 'pgsql'));
const dbHost = ref(String(config.host ?? 'localhost'));
const dbPort = ref(Number(config.port ?? 5432));
const dbDatabase = ref(String(config.database ?? ''));
const dbUsername = ref(String(config.username ?? ''));
const dbPassword = ref('');

// S3 config
const s3Bucket = ref(String(config.bucket ?? ''));
const s3Region = ref(String(config.region ?? 'us-east-1'));
const s3AccessKey = ref(String(config.access_key ?? ''));
const s3SecretKey = ref('');
const s3Prefix = ref(String(config.prefix ?? ''));
const s3Endpoint = ref(String(config.endpoint ?? ''));
const s3Url = ref(String(config.url ?? ''));

// Test connection state
const testingConnection = ref(false);
const connectionResult = ref<{ success: boolean; message: string } | null>(
    null,
);

// Connection summaries
const dbConnectionSummary = computed(() => {
    const driver = dbDriver.value;
    const user = dbUsername.value || 'user';
    const host = dbHost.value || 'localhost';
    const port = dbPort.value;
    const db = dbDatabase.value || 'database';
    return `${driver}://${user}@${host}:${port}/${db}`;
});

const s3ConnectionSummary = computed(() => {
    const bucket = s3Bucket.value || 'bucket';
    const region = s3Region.value || 'us-east-1';
    const prefix = s3Prefix.value ? `/${s3Prefix.value}` : '';
    const endpoint = s3Endpoint.value ? ` @ ${s3Endpoint.value}` : '';
    return `s3://${bucket}${prefix} (${region})${endpoint}`;
});

const hasRightColumn = computed(
    () =>
        props.dataSource.type === 'database' || props.dataSource.type === 's3',
);

const currentConfiguration = computed<Record<string, unknown>>(() => {
    if (props.dataSource.type === 'database') {
        return {
            driver: dbDriver.value,
            host: dbHost.value,
            port: Number(dbPort.value),
            database: dbDatabase.value,
            username: dbUsername.value,
            password: dbPassword.value || undefined,
        };
    }

    if (props.dataSource.type === 's3') {
        return {
            bucket: s3Bucket.value,
            region: s3Region.value,
            access_key: s3AccessKey.value,
            secret_key: s3SecretKey.value || undefined,
            prefix: s3Prefix.value || undefined,
            endpoint: s3Endpoint.value || undefined,
            url: s3Url.value || undefined,
        };
    }

    return {};
});

async function testConnection() {
    testingConnection.value = true;
    connectionResult.value = null;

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
                type: props.dataSource.type,
                configuration: currentConfiguration.value,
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

function deleteDataSource() {
    if (confirm('Are you sure you want to delete this data source?')) {
        router.delete(`/data-sources/${props.dataSource.id}`);
    }
}

function submit() {
    processing.value = true;
    errors.value = {};

    const hasConfiguration =
        props.dataSource.type === 'database' || props.dataSource.type === 's3';

    router.put(
        `/data-sources/${props.dataSource.id}`,
        {
            name: name.value,
            description: description.value || undefined,
            ai_context: aiContext.value || undefined,
            allowed_tables: allowedTables.value,
            ...(hasConfiguration
                ? { configuration: currentConfiguration.value }
                : {}),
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
    <Head :title="dataSource.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div
                class="mx-auto w-full"
                :class="hasRightColumn ? 'max-w-5xl' : 'max-w-2xl'"
            >
                <div class="mb-6 flex items-center gap-4">
                    <Button variant="ghost" size="icon" as-child>
                        <Link href="/data-sources">
                            <ArrowLeft class="size-4" />
                        </Link>
                    </Button>
                    <h1 class="text-xl font-semibold">
                        {{ dataSource.name }}
                    </h1>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                    <!-- Left column (3/5) -->
                    <div
                        class="space-y-4"
                        :class="
                            hasRightColumn ? 'lg:col-span-3' : 'lg:col-span-5'
                        "
                    >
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

                        <!-- AI Context -->
                        <div
                            v-if="
                                dataSource.type === 'database' ||
                                dataSource.type === 's3'
                            "
                        >
                            <div class="flex items-center justify-between">
                                <Label for="ai-context">
                                    Help the AI understand your data
                                    <span class="text-muted-foreground"
                                        >(optional)</span
                                    >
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
                                class="mt-1.5 flex w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-xs placeholder:text-muted-foreground"
                                placeholder="Describe your tables, columns, relationships, and any domain-specific terminology. For example: 'The vins table stores vehicle identification numbers. created_at is when the record was added. The dealers table links to vins via dealer_id.'"
                            />
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                This context helps the AI write accurate queries
                                against your data.
                            </p>
                            <p
                                v-if="errors.ai_context"
                                class="mt-1 text-sm text-destructive"
                            >
                                {{ errors.ai_context }}
                            </p>
                        </div>
                    </div>

                    <!-- Right column (2/5) - only for database/s3 -->
                    <div v-if="hasRightColumn" class="space-y-6 lg:col-span-2">
                        <!-- Database Connection (collapsible) -->
                        <Collapsible
                            v-if="dataSource.type === 'database'"
                            v-model:open="dbConnectionOpen"
                        >
                            <div class="rounded-lg border border-border">
                                <CollapsibleTrigger
                                    class="flex w-full items-center justify-between px-4 py-3 text-left transition-colors hover:bg-muted/50"
                                >
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-medium">
                                            Database Connection
                                        </h3>
                                        <p
                                            v-if="!dbConnectionOpen"
                                            class="max-w-[220px] truncate font-mono text-xs text-muted-foreground"
                                        >
                                            {{ dbConnectionSummary }}
                                        </p>
                                    </div>
                                    <ChevronDown
                                        v-if="dbConnectionOpen"
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                    <ChevronRight
                                        v-else
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                </CollapsibleTrigger>

                                <CollapsibleContent>
                                    <div
                                        class="border-t border-border px-4 py-4"
                                    >
                                        <p
                                            class="mb-4 text-xs text-muted-foreground"
                                        >
                                            Update your database credentials.
                                            The connection will be re-tested on
                                            save.
                                        </p>

                                        <div class="space-y-3">
                                            <div>
                                                <Label
                                                    for="db-driver"
                                                    class="text-xs"
                                                    >Driver</Label
                                                >
                                                <select
                                                    id="db-driver"
                                                    v-model="dbDriver"
                                                    class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm text-foreground shadow-xs"
                                                >
                                                    <option value="mysql">
                                                        MySQL
                                                    </option>
                                                    <option value="pgsql">
                                                        PostgreSQL
                                                    </option>
                                                </select>
                                            </div>

                                            <div>
                                                <Label
                                                    for="db-host"
                                                    class="text-xs"
                                                    >Host</Label
                                                >
                                                <Input
                                                    id="db-host"
                                                    v-model="dbHost"
                                                    placeholder="localhost"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="db-port"
                                                    class="text-xs"
                                                    >Port</Label
                                                >
                                                <Input
                                                    id="db-port"
                                                    v-model="dbPort"
                                                    type="number"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="db-database"
                                                    class="text-xs"
                                                    >Database</Label
                                                >
                                                <Input
                                                    id="db-database"
                                                    v-model="dbDatabase"
                                                    placeholder="my_database"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="db-username"
                                                    class="text-xs"
                                                    >Username</Label
                                                >
                                                <Input
                                                    id="db-username"
                                                    v-model="dbUsername"
                                                    placeholder="db_user"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="db-password"
                                                    class="text-xs"
                                                    >Password</Label
                                                >
                                                <Input
                                                    id="db-password"
                                                    v-model="dbPassword"
                                                    type="password"
                                                    placeholder="Leave blank to keep current"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        testingConnection
                                                    "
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
                                                    class="mt-2 flex items-center gap-2 text-sm"
                                                >
                                                    <CheckCircle2
                                                        v-if="
                                                            connectionResult.success
                                                        "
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
                                                        {{
                                                            connectionResult.message
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </CollapsibleContent>
                            </div>
                        </Collapsible>

                        <!-- S3 Connection (collapsible) -->
                        <Collapsible
                            v-if="dataSource.type === 's3'"
                            v-model:open="s3ConnectionOpen"
                        >
                            <div class="rounded-lg border border-border">
                                <CollapsibleTrigger
                                    class="flex w-full items-center justify-between px-4 py-3 text-left transition-colors hover:bg-muted/50"
                                >
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-medium">
                                            S3 Connection
                                        </h3>
                                        <p
                                            v-if="!s3ConnectionOpen"
                                            class="max-w-[220px] truncate font-mono text-xs text-muted-foreground"
                                        >
                                            {{ s3ConnectionSummary }}
                                        </p>
                                    </div>
                                    <ChevronDown
                                        v-if="s3ConnectionOpen"
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                    <ChevronRight
                                        v-else
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                </CollapsibleTrigger>

                                <CollapsibleContent>
                                    <div
                                        class="border-t border-border px-4 py-4"
                                    >
                                        <p
                                            class="mb-4 text-xs text-muted-foreground"
                                        >
                                            Update your S3 bucket credentials.
                                            The connection will be re-tested on
                                            save.
                                        </p>

                                        <div class="space-y-3">
                                            <div>
                                                <Label
                                                    for="s3-bucket"
                                                    class="text-xs"
                                                    >Bucket</Label
                                                >
                                                <Input
                                                    id="s3-bucket"
                                                    v-model="s3Bucket"
                                                    placeholder="my-bucket"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-region"
                                                    class="text-xs"
                                                    >Region</Label
                                                >
                                                <Input
                                                    id="s3-region"
                                                    v-model="s3Region"
                                                    placeholder="us-east-1"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-access-key"
                                                    class="text-xs"
                                                    >Access Key</Label
                                                >
                                                <Input
                                                    id="s3-access-key"
                                                    v-model="s3AccessKey"
                                                    placeholder="AKIA..."
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-secret-key"
                                                    class="text-xs"
                                                    >Secret Key</Label
                                                >
                                                <Input
                                                    id="s3-secret-key"
                                                    v-model="s3SecretKey"
                                                    type="password"
                                                    placeholder="Leave blank to keep current"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-endpoint"
                                                    class="text-xs"
                                                >
                                                    Endpoint
                                                    <span
                                                        class="text-muted-foreground"
                                                        >(optional)</span
                                                    >
                                                </Label>
                                                <Input
                                                    id="s3-endpoint"
                                                    v-model="s3Endpoint"
                                                    placeholder="e.g. https://s3.us-west-2.amazonaws.com"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-url"
                                                    class="text-xs"
                                                >
                                                    URL
                                                    <span
                                                        class="text-muted-foreground"
                                                        >(optional)</span
                                                    >
                                                </Label>
                                                <Input
                                                    id="s3-url"
                                                    v-model="s3Url"
                                                    placeholder="e.g. https://cdn.example.com"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Label
                                                    for="s3-prefix"
                                                    class="text-xs"
                                                >
                                                    Prefix
                                                    <span
                                                        class="text-muted-foreground"
                                                        >(optional)</span
                                                    >
                                                </Label>
                                                <Input
                                                    id="s3-prefix"
                                                    v-model="s3Prefix"
                                                    placeholder="e.g. documents/"
                                                    class="mt-1"
                                                />
                                            </div>

                                            <div>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        testingConnection
                                                    "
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
                                                    class="mt-2 flex items-center gap-2 text-sm"
                                                >
                                                    <CheckCircle2
                                                        v-if="
                                                            connectionResult.success
                                                        "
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
                                                        {{
                                                            connectionResult.message
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </CollapsibleContent>
                            </div>
                        </Collapsible>

                        <!-- Table List (database only, when connection exists) -->
                        <div
                            v-if="
                                dataSource.type === 'database' &&
                                hasConfiguration
                            "
                            class="rounded-lg border border-border px-4 py-4"
                        >
                            <TableList
                                v-model="allowedTables"
                                :data-source-id="dataSource.id"
                                :initial-tables="cachedTables"
                            />
                        </div>
                    </div>
                </div>

                <!-- Save/Delete buttons span full width below both columns -->
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="destructive" @click="deleteDataSource">
                        <Trash2 class="mr-2 size-4" />
                        Delete
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/data-sources"> Cancel </Link>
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
    </AppLayout>
</template>
