<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Database,
    FileUp,
    Cloud,
    HardDrive,
    FileText,
    Pencil,
    Trash2,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Document {
    id: number;
    title: string;
    mime_type: string | null;
    file_size: number | null;
    chunk_count: number;
    created_at: string;
}

interface DataSource {
    id: number;
    name: string;
    description: string | null;
    type: string;
    status: string;
    error_message: string | null;
    documents: Document[];
    created_at: string;
}

const props = defineProps<{
    dataSource: DataSource;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Sources', href: '/data-sources' },
    { title: props.dataSource.name },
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

function formatFileSize(bytes: number | null): string {
    if (!bytes) return '—';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;

    return `${(bytes / 1048576).toFixed(1)} MB`;
}

function deleteDataSource() {
    if (confirm('Are you sure you want to delete this data source and all its documents?')) {
        router.delete(`/data-sources/${props.dataSource.id}`);
    }
}
</script>

<template>
    <Head :title="dataSource.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Button variant="ghost" size="icon" as-child>
                        <Link href="/data-sources">
                            <ArrowLeft class="size-4" />
                        </Link>
                    </Button>
                    <div class="flex items-center gap-3">
                        <div class="bg-muted flex size-10 items-center justify-center rounded-lg">
                            <component
                                :is="typeIcons[dataSource.type] || Database"
                                class="text-muted-foreground size-5"
                            />
                        </div>
                        <div>
                            <h1 class="text-2xl font-semibold">
                                {{ dataSource.name }}
                            </h1>
                            <p class="text-muted-foreground text-sm">
                                {{ typeLabels[dataSource.type] || dataSource.type }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Badge :variant="statusVariant(dataSource.status)">
                        {{ dataSource.status }}
                    </Badge>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="`/data-sources/${dataSource.id}/edit`">
                            <Pencil class="mr-2 size-4" />
                            Edit
                        </Link>
                    </Button>
                    <Button variant="destructive" size="sm" @click="deleteDataSource">
                        <Trash2 class="mr-2 size-4" />
                        Delete
                    </Button>
                </div>
            </div>

            <div
                v-if="dataSource.error_message"
                class="rounded-lg border border-destructive/30 bg-destructive/10 p-4"
            >
                <p class="text-sm text-destructive">{{ dataSource.error_message }}</p>
            </div>

            <p
                v-if="dataSource.description"
                class="text-muted-foreground text-sm"
            >
                {{ dataSource.description }}
            </p>

            <div>
                <h2 class="mb-4 text-lg font-medium">
                    Documents ({{ dataSource.documents.length }})
                </h2>

                <div
                    v-if="dataSource.documents.length === 0"
                    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border py-12"
                >
                    <FileText class="text-muted-foreground size-10" />
                    <p class="text-muted-foreground text-sm">
                        No documents yet. Files will appear here after upload.
                    </p>
                </div>

                <div v-else class="space-y-2">
                    <Card
                        v-for="doc in dataSource.documents"
                        :key="doc.id"
                    >
                        <CardHeader class="flex flex-row items-center justify-between space-y-0 py-3">
                            <div class="flex items-center gap-3">
                                <FileText class="text-muted-foreground size-5" />
                                <div>
                                    <CardTitle class="text-sm font-medium">
                                        {{ doc.title }}
                                    </CardTitle>
                                    <p class="text-muted-foreground text-xs">
                                        {{ doc.mime_type || 'Unknown type' }}
                                        &middot;
                                        {{ formatFileSize(doc.file_size) }}
                                        &middot;
                                        {{ doc.chunk_count }} chunks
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
