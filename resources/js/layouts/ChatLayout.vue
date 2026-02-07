<script setup lang="ts">
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { SidebarInset } from '@/components/ui/sidebar';
import { ref } from 'vue';

const contextPanelOpen = ref(false);

function toggleContextPanel() {
    contextPanelOpen.value = !contextPanelOpen.value;
}

defineExpose({ contextPanelOpen, toggleContextPanel });
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <SidebarInset class="overflow-hidden">
            <div class="flex h-[calc(100dvh-1px)] w-full">
                <div class="hidden w-64 shrink-0 border-r border-border md:block">
                    <slot name="sidebar" />
                </div>

                <div class="flex min-w-0 flex-1 flex-col">
                    <slot />
                </div>

                <div
                    v-if="contextPanelOpen"
                    class="hidden w-96 shrink-0 border-l border-border lg:block"
                >
                    <slot name="context" :toggle="toggleContextPanel" />
                </div>
            </div>
        </SidebarInset>
    </AppShell>
</template>
