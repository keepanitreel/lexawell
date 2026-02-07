<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { KeyRound, Plus, Star, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ApiCredentialController from '@/actions/App/Http/Controllers/Settings/ApiCredentialController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { index } from '@/routes/settings/api-credentials';
import { type BreadcrumbItem } from '@/types';

type Credential = {
    id: number;
    provider: string;
    label: string;
    masked_key: string;
    is_default: boolean;
    created_at: string;
};

type Props = {
    credentials: Credential[];
};

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'API Credentials',
        href: index().url,
    },
];

const showAddForm = ref(false);

const form = useForm({
    provider: 'openai',
    label: '',
    api_key: '',
    is_default: false,
});

const providers = [
    { value: 'openai', label: 'OpenAI' },
    { value: 'anthropic', label: 'Anthropic' },
    { value: 'google', label: 'Google' },
] as const;

const providerLabels: Record<string, string> = {
    openai: 'OpenAI',
    anthropic: 'Anthropic',
    google: 'Google',
};

const groupedCredentials = computed(() => {
    const groups: Record<string, Credential[]> = {};
    for (const provider of providers) {
        const creds = props.credentials.filter(
            (c) => c.provider === provider.value,
        );
        if (creds.length > 0) {
            groups[provider.value] = creds;
        }
    }
    return groups;
});

function submitAdd() {
    form.post(ApiCredentialController.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showAddForm.value = false;
        },
    });
}

function toggleDefault(credential: Credential) {
    router.put(
        ApiCredentialController.update(credential.id).url,
        { is_default: !credential.is_default },
        { preserveScroll: true },
    );
}

function deleteCredential(credential: Credential) {
    if (!confirm(`Delete "${credential.label}"? This cannot be undone.`)) {
        return;
    }
    router.delete(ApiCredentialController.destroy(credential.id).url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="API Credentials" />

        <h1 class="sr-only">API Credentials</h1>

        <SettingsLayout>
            <div class="space-y-6">
                <Heading
                    variant="small"
                    title="API Credentials"
                    description="Manage your LLM provider API keys. Keys are encrypted at rest."
                />

                <div>
                    <Button
                        v-if="!showAddForm"
                        @click="showAddForm = true"
                    >
                        <Plus class="mr-1 h-4 w-4" />
                        Add API Key
                    </Button>
                </div>

                <Card v-if="showAddForm">
                    <CardHeader>
                        <CardTitle class="text-base">Add API Key</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            class="space-y-4"
                            @submit.prevent="submitAdd"
                        >
                            <div class="grid gap-2">
                                <Label for="provider">Provider</Label>
                                <select
                                    id="provider"
                                    v-model="form.provider"
                                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option
                                        v-for="p in providers"
                                        :key="p.value"
                                        :value="p.value"
                                    >
                                        {{ p.label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.provider" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="label">Label</Label>
                                <Input
                                    id="label"
                                    v-model="form.label"
                                    placeholder="e.g. Production Key"
                                />
                                <InputError :message="form.errors.label" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="api_key">API Key</Label>
                                <Input
                                    id="api_key"
                                    v-model="form.api_key"
                                    type="password"
                                    placeholder="sk-..."
                                />
                                <InputError :message="form.errors.api_key" />
                            </div>

                            <div class="flex items-center gap-4">
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    Save Key
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    @click="
                                        showAddForm = false;
                                        form.reset();
                                        form.clearErrors();
                                    "
                                >
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div
                    v-if="credentials.length === 0 && !showAddForm"
                    class="rounded-lg border border-dashed p-8 text-center"
                >
                    <KeyRound class="mx-auto h-8 w-8 text-muted-foreground" />
                    <p class="mt-2 text-sm text-muted-foreground">
                        No API keys added yet. Add a key to start using AI
                        agents.
                    </p>
                </div>

                <div
                    v-for="(creds, provider) in groupedCredentials"
                    :key="provider"
                    class="space-y-3"
                >
                    <h3 class="text-sm font-medium text-muted-foreground">
                        {{ providerLabels[provider] }}
                    </h3>

                    <Card
                        v-for="credential in creds"
                        :key="credential.id"
                    >
                        <CardContent class="flex items-center justify-between py-4">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-medium">
                                        {{ credential.label }}
                                    </span>
                                    <Badge
                                        v-if="credential.is_default"
                                        variant="secondary"
                                        class="text-xs"
                                    >
                                        Default
                                    </Badge>
                                </div>
                                <p
                                    class="font-mono text-xs text-muted-foreground truncate"
                                >
                                    {{ credential.masked_key }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    :title="
                                        credential.is_default
                                            ? 'Remove as default'
                                            : 'Set as default'
                                    "
                                    @click="toggleDefault(credential)"
                                >
                                    <Star
                                        class="h-4 w-4"
                                        :class="
                                            credential.is_default
                                                ? 'fill-current text-yellow-500'
                                                : 'text-muted-foreground'
                                        "
                                    />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    title="Delete"
                                    @click="deleteCredential(credential)"
                                >
                                    <Trash2 class="h-4 w-4 text-muted-foreground" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
