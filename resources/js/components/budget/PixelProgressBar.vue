<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    planned: number;
    spent: number;
}>();

const remainingRatio = computed(() => {
    if (props.planned <= 0) {
        return props.spent > 0 ? -1 : 1;
    }

    return (props.planned - props.spent) / props.planned;
});

const fillPercent = computed(() => {
    if (props.planned <= 0) {
        return props.spent > 0 ? 100 : 0;
    }

    const ratio = Math.max(0, Math.min(1, props.spent / props.planned));

    return Math.round(ratio * 100);
});

const isOverbudget = computed(() => props.spent > props.planned);
const isLow = computed(() => !isOverbudget.value && remainingRatio.value < 0.3);

const barClass = computed(() => {
    if (isOverbudget.value) {
        return 'bg-destructive pixel-striped';
    }

    if (isLow.value) {
        return 'bg-accent';
    }

    return 'bg-primary';
});
</script>

<template>
    <div
        class="relative h-4 w-full overflow-hidden rounded-none border-2 border-border bg-muted"
        role="progressbar"
        :aria-valuenow="fillPercent"
        aria-valuemin="0"
        aria-valuemax="100"
    >
        <div
            class="h-full transition-all duration-200"
            :class="barClass"
            :style="{ width: `${fillPercent}%` }"
        />
        <!-- Discrete 16-bit pixel segment dividers -->
        <div
            class="pointer-events-none absolute inset-0 grid grid-cols-10"
            aria-hidden="true"
        >
            <span
                v-for="segment in 10"
                :key="segment"
                class="border-r border-border/25 last:border-r-0"
            />
        </div>
    </div>
</template>
