<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { store as storeTransaction } from '@/actions/App/Http/Controllers/Budget/TransactionController';
import RupiahInput from '@/components/budget/RupiahInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import type {
    PaymentMethod,
    QuickAddAllocation,
    QuickAddCategory,
    TransactionType,
} from '@/types/budget';
import { PAYMENT_METHODS } from '@/types/budget';

const props = defineProps<{
    open: boolean;
    allocations: QuickAddAllocation[];
    categories: QuickAddCategory[];
    lastPaymentMethod: PaymentMethod;
    defaultDate: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const mode = ref<Exclude<TransactionType, 'adjustment'>>('expense');

const form = useForm({
    type: 'expense' as TransactionType,
    amount: null as number | null,
    allocation_id: null as number | null,
    category_id: null as number | null,
    payment_method: props.lastPaymentMethod,
    occurred_on: props.defaultDate,
    note: '',
});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            form.clearErrors();
            mode.value = 'expense';
            form.type = 'expense';
            form.amount = null;
            form.allocation_id = props.allocations[0]?.id ?? null;
            form.category_id = null;
            form.payment_method = props.lastPaymentMethod;
            form.occurred_on = props.defaultDate;
            form.note = '';
        }
    },
);

function selectMode(nextMode: Exclude<TransactionType, 'adjustment'>): void {
    mode.value = nextMode;
    form.type = nextMode;
    form.clearErrors();

    if (nextMode === 'income') {
        form.allocation_id = null;
        form.category_id = null;
    } else if (form.allocation_id === null) {
        form.allocation_id = props.allocations[0]?.id ?? null;
    }
}

function selectCategory(category: QuickAddCategory): void {
    if (form.category_id === category.id) {
        form.category_id = null;
        return;
    }

    form.category_id = category.id;
    const matched = props.allocations.find(
        (item) => item.template_id === category.template_id,
    );

    if (matched) {
        form.allocation_id = matched.id;
    }
}

function onAllocationChange(): void {
    if (form.category_id === null) {
        return;
    }

    const selectedAllocation = props.allocations.find(
        (item) => item.id === form.allocation_id,
    );
    const selectedCategory = props.categories.find(
        (item) => item.id === form.category_id,
    );

    if (
        selectedAllocation &&
        selectedCategory &&
        selectedCategory.template_id !== selectedAllocation.template_id
    ) {
        form.category_id = null;
    }
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        type: mode.value,
        amount: data.amount ?? 0,
        allocation_id: mode.value === 'expense' ? data.allocation_id : null,
        category_id: mode.value === 'expense' ? data.category_id : null,
        note: data.note.trim() === '' ? null : data.note.trim(),
    })).submit(storeTransaction(), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
    });
}
</script>

<template>
    <div>
        <Sheet :open="open" @update:open="emit('update:open', $event)">
            <SheetContent side="bottom" class="mx-auto max-w-xl p-5 sm:p-6">
                <SheetHeader class="p-0 text-left">
                    <SheetTitle class="font-pixel text-lg font-bold">
                        Catat Cepat
                    </SheetTitle>
                    <SheetDescription class="text-sm text-muted-foreground">
                        Ketik nominal, pilih kategori, lalu simpan.
                    </SheetDescription>
                </SheetHeader>

                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <!-- Mode Switch -->
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            class="min-h-11 border-2 border-border font-pixel text-sm font-semibold transition-transform duration-75 active:translate-x-[2px] active:translate-y-[2px]"
                            :class="
                                mode === 'expense'
                                    ? 'bg-destructive text-destructive-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                    : 'bg-card text-muted-foreground hover:bg-muted'
                            "
                            @click="selectMode('expense')"
                        >
                            Pengeluaran
                        </button>
                        <button
                            type="button"
                            class="min-h-11 border-2 border-border font-pixel text-sm font-semibold transition-transform duration-75 active:translate-x-[2px] active:translate-y-[2px]"
                            :class="
                                mode === 'income'
                                    ? 'bg-primary text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                    : 'bg-card text-muted-foreground hover:bg-muted'
                            "
                            @click="selectMode('income')"
                        >
                            Pemasukan
                        </button>
                    </div>

                    <!-- Nominal -->
                    <div class="grid gap-1.5">
                        <Label
                            for="quick-amount"
                            class="font-pixel text-xs tracking-wide uppercase"
                        >
                            Nominal
                        </Label>
                        <RupiahInput
                            id="quick-amount"
                            v-model="form.amount"
                            placeholder="50.000"
                            autofocus
                            required
                            :invalid="Boolean(form.errors.amount)"
                        />
                        <InputError :message="form.errors.amount" />
                    </div>

                    <!-- Expense Category & Allocation -->
                    <template v-if="mode === 'expense'">
                        <div v-if="categories.length > 0" class="grid gap-1.5">
                            <span
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Kategori Cepat
                            </span>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="category in categories"
                                    :key="category.id"
                                    type="button"
                                    class="min-h-11 truncate border-2 border-border px-3 text-left text-sm font-medium transition-transform duration-75 active:translate-x-[2px] active:translate-y-[2px]"
                                    :class="
                                        form.category_id === category.id
                                            ? 'bg-secondary text-secondary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                            : 'bg-card text-foreground hover:bg-muted'
                                    "
                                    @click="selectCategory(category)"
                                >
                                    {{ category.name }}
                                </button>
                            </div>
                            <InputError :message="form.errors.category_id" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="quick-allocation"
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Pos Alokasi
                            </Label>
                            <select
                                id="quick-allocation"
                                v-model.number="form.allocation_id"
                                class="min-h-11 w-full rounded-none border-2 border-input bg-card px-3 text-base text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground"
                                @change="onAllocationChange"
                            >
                                <option
                                    v-for="allocation in allocations"
                                    :key="allocation.id"
                                    :value="allocation.id"
                                >
                                    {{ allocation.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.allocation_id" />
                        </div>
                    </template>

                    <!-- Payment Method Chips -->
                    <div class="grid gap-1.5">
                        <span class="font-pixel text-xs tracking-wide uppercase">
                            Metode Bayar
                        </span>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <button
                                v-for="method in PAYMENT_METHODS"
                                :key="method.value"
                                type="button"
                                class="min-h-11 border-2 border-border px-2 font-pixel text-xs font-semibold uppercase transition-transform duration-75 active:translate-x-[2px] active:translate-y-[2px]"
                                :class="
                                    form.payment_method === method.value
                                        ? 'bg-info text-info-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                        : 'bg-card text-foreground hover:bg-muted'
                                "
                                @click="form.payment_method = method.value"
                            >
                                {{ method.label }}
                            </button>
                        </div>
                        <InputError :message="form.errors.payment_method" />
                    </div>

                    <!-- Optional Date & Note -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-1.5">
                            <Label
                                for="quick-date"
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Tanggal
                            </Label>
                            <Input
                                id="quick-date"
                                v-model="form.occurred_on"
                                type="date"
                            />
                            <InputError :message="form.errors.occurred_on" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label
                                for="quick-note"
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Catatan (opsional)
                            </Label>
                            <Input
                                id="quick-note"
                                v-model="form.note"
                                placeholder="Mis. Kopi pagi"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.note" />
                        </div>
                    </div>

                    <InputError :message="form.errors.period" />

                    <Button
                        type="submit"
                        size="lg"
                        class="w-full"
                        :disabled="form.processing || !form.amount"
                    >
                        <Spinner v-if="form.processing" />
                        Simpan Transaksi
                    </Button>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
