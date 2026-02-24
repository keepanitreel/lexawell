<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 80 80"
        :class="className"
        v-bind="$attrs"
    >
        <defs>
            <linearGradient id="lw-mono" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#e9d5ff" />
                <stop offset="50%" stop-color="#c084fc" />
                <stop offset="100%" stop-color="#a855f7" />
            </linearGradient>
            <linearGradient id="ripple" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#818cf8" />
                <stop offset="40%" stop-color="#a5b4fc" />
                <stop offset="100%" stop-color="#67e8f9" />
            </linearGradient>
        </defs>

        <!-- Stylized LW monogram -->
        <path
            d="M12 10 L12 48 L30 48 L30 42 L19 42 L19 10 Z"
            fill="url(#lw-mono)"
        />
        <path
            d="M28 10 L36 42 L42 22 L48 42 L56 10 L49 10 L46 28 L42 14 L38 28 L35 10 Z"
            fill="url(#lw-mono)"
        />

        <!-- Ripple rings -->
        <ellipse cx="36" cy="56" rx="8" ry="2" fill="url(#ripple)" opacity="0.9" />
        <ellipse cx="36" cy="56" rx="16" ry="3.5" fill="none" stroke="url(#ripple)" stroke-width="1.8" opacity="0.7" />
        <ellipse cx="36" cy="56" rx="24" ry="5" fill="none" stroke="url(#ripple)" stroke-width="1.5" opacity="0.5" />
        <ellipse cx="36" cy="56" rx="32" ry="6.5" fill="none" stroke="url(#ripple)" stroke-width="1.2" opacity="0.3" />
    </svg>
</template>
