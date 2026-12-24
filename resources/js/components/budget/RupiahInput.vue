<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { parseRupiahInput } from '@/lib/rupiah';

const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        id?: string;
        name?: string;
        placeholder?: string;
        allowNegative?: boolean;
        disabled?: boolean;
        required?: boolean;
        invalid?: boolean;
        autofocus?: boolean;
    }>(),
    {
        id: undefined,
        name: undefined,
        placeholder: '0',
        allowNegative: false,
        disabled: false,
        required: false,
        invalid: false,
        autofocus: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
}>();

const formatDigits = (value: number | null): string => {
    if (value === null) {
        return '';
    }

    const sign = value < 0 ? '-' : '';
    const formatted = Math.abs(Math.trunc(value))
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${sign}${formatted}`;
};

const displayValue = ref(formatDigits(props.modelValue));

watch(
    () => props.modelValue,
    (next) => {
        const currentParsed = parseRupiahInput(
            displayValue.value,
            props.allowNegative,
        );

        if (currentParsed !== next) {
            displayValue.value = formatDigits(next);
        }
    },
);

const isNegative = computed(() => displayValue.value.startsWith('-'));

function onInput(event: Event): void {
    const input = event.target as HTMLInputElement;
    const raw = input.value;
    const trimmed = raw.trim();

    if (props.allowNegative && trimmed === '-') {
        displayValue.value = '-';
        emit('update:modelValue', null);
        return;
    }

    const parsed = parseRupiahInput(raw, props.allowNegative);
    const formatted = formatDigits(parsed);
    displayValue.value = formatted;
    input.value = formatted;
    emit('update:modelValue', parsed);
}
</script>

<template>
    <div
        class="flex min-h-12 w-full items-stretch rounded-none border-2 bg-card text-foreground focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-foreground"
        :class="[
            invalid ? 'border-destructive-foreground' : 'border-input',
            disabled ? 'opacity-50' : '',
        ]"
    >
        <span
            class="flex shrink-0 items-center border-r-2 border-border bg-muted px-3 font-mono text-sm font-bold text-foreground select-none"
        >
            {{ isNegative ? '-Rp' : 'Rp' }}
        </span>
        <input
            :id="id"
            :name="name"
            :value="isNegative ? displayValue.slice(1) : displayValue"
            type="text"
            :inputmode="allowNegative ? 'text' : 'numeric'"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :aria-invalid="invalid || undefined"
            autocomplete="off"
            v-focus="autofocus"
            class="min-w-0 flex-1 bg-transparent px-3 font-mono text-base font-bold text-foreground tabular-nums outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed"
            @input="onInput"
        />
    </div>
</template>
