<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { BadgeVariants } from '@/components/ui/badge';

withDefaults(
    defineProps<{
        label: string;
        variant?: BadgeVariants['variant'];
    }>(),
    {
        variant: 'outline',
    },
);
</script>

<template>
    <Badge :variant="variant">{{ label }}</Badge>
</template>
