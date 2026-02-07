<script setup lang="ts">
import { Send } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    disabled?: boolean;
}>();

const emit = defineEmits<{
    send: [message: string];
}>();

const message = ref('');
const textarea = ref<HTMLTextAreaElement | null>(null);

const charCount = computed(() => message.value.length);
const canSend = computed(() => message.value.trim().length > 0 && !props.disabled);

function autoResize() {
    if (!textarea.value) return;
    textarea.value.style.height = 'auto';
    textarea.value.style.height = Math.min(textarea.value.scrollHeight, 200) + 'px';
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        send();
    }
}

function send() {
    if (!canSend.value) return;
    emit('send', message.value.trim());
    message.value = '';
    if (textarea.value) {
        textarea.value.style.height = 'auto';
    }
}
</script>

<template>
    <div class="border-t border-border bg-background p-4">
        <div class="mx-auto max-w-3xl">
            <div class="flex items-end gap-2 rounded-xl border border-border bg-card p-2">
                <textarea
                    ref="textarea"
                    v-model="message"
                    rows="1"
                    :disabled="disabled"
                    placeholder="Type a message..."
                    class="max-h-[200px] min-h-[36px] flex-1 resize-none bg-transparent px-2 py-1.5 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none disabled:opacity-50"
                    @input="autoResize"
                    @keydown="handleKeydown"
                />
                <Button
                    size="icon-sm"
                    :disabled="!canSend"
                    @click="send"
                >
                    <Send class="size-4" />
                </Button>
            </div>
            <div class="mt-1 flex items-center justify-between px-1">
                <span class="text-xs text-muted-foreground">
                    <kbd class="rounded border border-border px-1 py-0.5 text-[10px]">Enter</kbd> to send,
                    <kbd class="rounded border border-border px-1 py-0.5 text-[10px]">Shift+Enter</kbd> for newline
                </span>
                <span v-if="charCount > 0" class="text-xs text-muted-foreground">{{ charCount }}</span>
            </div>
        </div>
    </div>
</template>
