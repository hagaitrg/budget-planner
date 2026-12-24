<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-none border-2 border-border bg-primary text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
    >
        <AppLogoIcon class="size-5" />
    </div>
    <div class="ml-1.5 grid flex-1 text-left text-sm">
        <span class="truncate font-pixel text-sm leading-tight font-bold tracking-wide">{{
            name
        }}</span>
    </div>
</template>
