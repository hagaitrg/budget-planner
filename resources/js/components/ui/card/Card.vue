<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div
        data-slot="card"
        :class="
            cn(
                'flex flex-col gap-5 rounded-none border-2 border-border bg-card py-5 text-card-foreground shadow-[4px_4px_0_0_var(--pixel-shadow)]',
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
