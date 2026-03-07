<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Database, MessageSquare, Bot } from 'lucide-vue-next';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>
    <Head title="LexaWell — Ask Your Data Anything" />
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <!-- Header -->
        <header class="flex items-center justify-between px-6 py-4 lg:px-12">
            <div class="flex items-center gap-2">
                <AppLogoIcon class="size-8" />
                <span class="text-lg font-semibold">LexaWell</span>
            </div>
            <nav class="flex items-center gap-3">
                <Link
                    v-if="$page.props.auth.user"
                    href="/dashboard"
                    class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        href="/login"
                        class="inline-flex items-center rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                    >
                        Log in
                    </Link>
                    <Link
                        v-if="canRegister"
                        href="/register"
                        class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90"
                    >
                        Get Started
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Hero -->
        <main
            class="flex flex-1 flex-col items-center justify-center px-6 py-16 lg:py-24"
        >
            <div class="mx-auto max-w-3xl text-center">
                <div
                    class="mb-6 inline-flex items-center rounded-full border border-border bg-muted/50 px-4 py-1.5 text-xs font-medium text-muted-foreground"
                >
                    AI-powered data exploration
                </div>
                <h1 class="mb-4 text-4xl font-bold tracking-tight lg:text-5xl">
                    Ask Your Data
                    <span
                        class="bg-gradient-to-r from-purple-500 to-indigo-500 bg-clip-text text-transparent"
                        >Anything</span
                    >
                </h1>
                <p class="mx-auto mb-10 max-w-xl text-lg text-muted-foreground">
                    Connect your databases, configure AI agents, and have
                    natural conversations with your data. No SQL required.
                </p>
                <div
                    class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center"
                >
                    <Link
                        v-if="$page.props.auth.user"
                        href="/dashboard"
                        class="inline-flex items-center rounded-md bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90"
                    >
                        Go to Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            v-if="canRegister"
                            href="/register"
                            class="inline-flex items-center rounded-md bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90"
                        >
                            Start for Free
                        </Link>
                        <Link
                            href="/login"
                            class="inline-flex items-center rounded-md border border-border px-6 py-2.5 text-sm font-medium transition hover:bg-muted"
                        >
                            Sign In
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Feature cards -->
            <div class="mx-auto mt-20 grid max-w-4xl gap-6 sm:grid-cols-3">
                <div
                    class="rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <div
                        class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-purple-500/10"
                    >
                        <Database class="h-5 w-5 text-purple-500" />
                    </div>
                    <h3 class="mb-1 font-semibold">Connect Sources</h3>
                    <p class="text-sm text-muted-foreground">
                        Link your PostgreSQL, MySQL, or ClickHouse databases in
                        seconds.
                    </p>
                </div>
                <div
                    class="rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <div
                        class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-500/10"
                    >
                        <Bot class="h-5 w-5 text-indigo-500" />
                    </div>
                    <h3 class="mb-1 font-semibold">Configure Agents</h3>
                    <p class="text-sm text-muted-foreground">
                        Set up AI agents with context about your schema and
                        business rules.
                    </p>
                </div>
                <div
                    class="rounded-xl border border-border bg-card p-6 shadow-sm"
                >
                    <div
                        class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-cyan-500/10"
                    >
                        <MessageSquare class="h-5 w-5 text-cyan-500" />
                    </div>
                    <h3 class="mb-1 font-semibold">Chat with Data</h3>
                    <p class="text-sm text-muted-foreground">
                        Ask questions in plain English and get instant, accurate
                        answers.
                    </p>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer
            class="border-t border-border px-6 py-6 text-center text-xs text-muted-foreground"
        >
            &copy; {{ new Date().getFullYear() }} LexaWell. All rights reserved.
        </footer>
    </div>
</template>
