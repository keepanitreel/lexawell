<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Database,
    FileUp,
    Cloud,
    HardDrive,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface DataSource {
    id: number;
    name: string;
    description: string | null;
    type: string;
    status: string;
    documents_count: number;
    created_at: string;
}

defineProps<{
    dataSources: DataSource[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
];

const typeIcons: Record<string, typeof Database> = {
    file_upload: FileUp,
    database: Database,
    google_drive: Cloud,
    s3: HardDrive,
};

const typeLabels: Record<string, string> = {
    file_upload: 'File Upload',
    database: 'Database',
    google_drive: 'Google Drive',
    s3: 'S3 Storage',
};

const statusVariant = (
    status: string,
): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (status) {
        case 'ready':
            return 'default';
        case 'indexing':
            return 'secondary';
        case 'failed':
            return 'destructive';
        default:
            return 'outline';
    }
};

function deleteDataSource(id: number) {
    if (confirm('Are you sure you want to delete this data source?')) {
        router.delete(`/data-sources/${id}`);
    }
}
</script>

<template>
    <Head title="Data Sources" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Data Sources</h1>
                    <p class="text-muted-foreground text-sm">
                        Manage files, databases, and cloud storage connections.
                    </p>
                </div>
                <Button as-child>
                    <Link href="/data-sources/create">
                        <Plus class="mr-2 size-4" />
                        Add Data Source
                    </Link>
                </Button>
            </div>

            <div
                v-if="dataSources.length === 0"
                class="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-border py-16"
            >
                <Database class="text-muted-foreground size-12" />
                <div class="text-center">
                    <h3 class="text-lg font-medium">No data sources yet</h3>
                    <p class="text-muted-foreground mt-1 text-sm">
                        Upload files or connect databases to get started.
                    </p>
                </div>
                <Button as-child>
                    <Link href="/data-sources/create">
                        <Plus class="mr-2 size-4" />
                        Add Data Source
                    </Link>
                </Button>
            </div>

            <div
                v-else
                class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"
            >
                <Card
                    v-for="source in dataSources"
                    :key="source.id"
                    class="group transition-colors hover:border-primary/30"
                >
                    <CardHeader class="flex flex-row items-start justify-between space-y-0 pb-2">
                        <div class="flex items-center gap-3">
                            <div class="bg-muted flex size-10 items-center justify-center rounded-lg">
                                <component
                                    :is="typeIcons[source.type] || Database"
                                    class="text-muted-foreground size-5"
                                />
                            </div>
                            <div>
                                <CardTitle class="text-base">
                                    <Link
                                        :href="`/data-sources/${source.id}`"
                                        class="hover:underline"
                                    >
                                        {{ source.name }}
                                    </Link>
                                </CardTitle>
                                <CardDescription>
                                    {{ typeLabels[source.type] || source.type }}
                                </CardDescription>
                            </div>
                        </div>
                        <Badge :variant="statusVariant(source.status)">
                            {{ source.status }}
                        </Badge>
                    </CardHeader>
                    <CardContent>
                        <p
                            v-if="source.description"
                            class="text-muted-foreground mb-3 line-clamp-2 text-sm"
                        >
                            {{ source.description }}
                        </p>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground text-xs">
                                {{ source.documents_count }}
                                {{ source.documents_count === 1 ? 'document' : 'documents' }}
                            </span>
                            <button
                                class="text-muted-foreground opacity-0 transition-opacity hover:text-destructive group-hover:opacity-100"
                                @click="deleteDataSource(source.id)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
