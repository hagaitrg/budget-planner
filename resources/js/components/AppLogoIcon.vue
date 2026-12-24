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
        viewBox="0 0 16 16"
        shape-rendering="crispEdges"
        :class="className"
        v-bind="$attrs"
    >
        <!-- Crisp 16x16 pixel ledger/coin emblem -->
        <rect x="3" y="2" width="10" height="2" fill="currentColor" />
        <rect x="2" y="4" width="12" height="8" fill="currentColor" />
        <rect x="3" y="12" width="10" height="2" fill="currentColor" />
        <rect x="4" y="4" width="8" height="8" fill="var(--card)" />
        <rect x="7" y="5" width="2" height="6" fill="currentColor" />
        <rect x="5" y="6" width="6" height="1.5" fill="currentColor" />
        <rect x="5" y="8.5" width="6" height="1.5" fill="currentColor" />
    </svg>
</template>
