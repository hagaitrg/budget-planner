<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, ReceiptText, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    destroy as destroyTransaction,
    update as updateTransaction,
} from '@/actions/App/Http/Controllers/Budget/TransactionController';
import QuickExpenseDrawer from '@/components/budget/QuickExpenseDrawer.vue';
import RupiahInput from '@/components/budget/RupiahInput.vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/rupiah';
import { create as periodsCreate } from '@/routes/periods';
import { index as transactionsIndex } from '@/routes/transactions';
import type {
    PaymentMethod,
    PeriodBrief,
    QuickAddAllocation,
    QuickAddCategory,
    TransactionListItem,
    TransactionType,
} from '@/types/budget';
import {
    PAYMENT_METHOD_LABELS,
    PAYMENT_METHODS,
    TRANSACTION_TYPE_LABELS,
} from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Transaksi',
                href: transactionsIndex(),
            },
        ],
    },
});

const props = defineProps<{
    activePeriod: PeriodBrief | null;
    transactions: TransactionListItem[];
    allocations: QuickAddAllocation[];
    categories: QuickAddCategory[];
    lastPaymentMethod: PaymentMethod;
    defaultDate: string;
    filters: {
        type: TransactionType | null;
        allocation_id: number | null;
        category_id: number | null;
    };
}>();

const quickAddOpen = ref(false);

const filterType = ref<string>(props.filters.type ?? '');
const filterAllocationId = ref<string>(
    props.filters.allocation_id !== null
        ? String(props.filters.allocation_id)
        : '',
);
const filterCategoryId = ref<string>(
    props.filters.category_id !== null ? String(props.filters.category_id) : '',
);

function applyFilters(): void {
    router.get(
        transactionsIndex.url(),
        {
            type: filterType.value || undefined,
            allocation_id: filterAllocationId.value || undefined,
            category_id: filterCategoryId.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilters(): void {
    filterType.value = '';
    filterAllocationId.value = '';
    filterCategoryId.value = '';
    applyFilters();
}

const hasActiveFilter = computed(
    () =>
        filterType.value !== '' ||
        filterAllocationId.value !== '' ||
        filterCategoryId.value !== '',
);

function signedAmountText(item: TransactionListItem): string {
    if (item.type === 'expense') {
        return `-${formatRupiah(item.amount)}`;
    }

    if (item.type === 'income') {
        return `+${formatRupiah(item.amount)}`;
    }

    return formatRupiah(item.amount, { signed: true });
}

function typeBadgeVariant(
    type: TransactionType,
): 'destructive' | 'default' | 'secondary' {
    if (type === 'expense') {
        return 'destructive';
    }

    if (type === 'income') {
        return 'default';
    }

    return 'secondary';
}

// --- Edit Dialog ---
const editDialogOpen = ref(false);
const editingTransaction = ref<TransactionListItem | null>(null);
const editForm = useForm({
    amount: null as number | null,
    allocation_id: null as number | null,
    category_id: null as number | null,
    payment_method: null as PaymentMethod | null,
    occurred_on: '',
    note: '',
});

function openEdit(item: TransactionListItem): void {
    editingTransaction.value = item;
    editForm.clearErrors();
    editForm.amount = item.amount;
    editForm.allocation_id = item.allocation_id;
    editForm.category_id = item.category_id;
    editForm.payment_method = item.payment_method;
    editForm.occurred_on = item.occurred_on;
    editForm.note = item.note ?? '';
    editDialogOpen.value = true;
}

const editCategories = computed(() => {
    const selectedAllocation = props.allocations.find(
        (item) => item.id === editForm.allocation_id,
    );

    if (!selectedAllocation) {
        return props.categories;
    }

    return props.categories.filter(
        (cat) => cat.template_id === selectedAllocation.template_id,
    );
});

function submitEdit(): void {
    if (editingTransaction.value === null) {
        return;
    }

    editForm
        .transform((data) => ({
            ...data,
            amount: data.amount ?? 0,
            note: data.note.trim() === '' ? null : data.note.trim(),
        }))
        .submit(updateTransaction(editingTransaction.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                editDialogOpen.value = false;
            },
        });
}

// --- Delete Confirmation Dialog ---
const deleteDialogOpen = ref(false);
const deletingTransaction = ref<TransactionListItem | null>(null);
const deleteForm = useForm({});

function openDelete(item: TransactionListItem): void {
    deletingTransaction.value = item;
    deleteDialogOpen.value = true;
}

function submitDelete(): void {
    if (deletingTransaction.value === null) {
        return;
    }

    deleteForm.submit(destroyTransaction(deletingTransaction.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialogOpen.value = false;
        },
    });
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Transaksi" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="space-y-1">
                <h1
                    class="font-pixel text-2xl font-bold tracking-wide text-foreground"
                >
                    Riwayat Transaksi
                </h1>
                <p class="text-sm text-muted-foreground">
                    <span v-if="activePeriod">
                        Periode aktif mulai {{ activePeriod.start_date }}
                    </span>
                    <span v-else>Belum ada periode gajian aktif</span>
                </p>
            </div>
            <Button
                v-if="activePeriod"
                size="lg"
                @click="quickAddOpen = true"
            >
                <Plus class="size-5" :stroke-width="2.5" />
                Catat
            </Button>
        </div>

        <!-- No Active Period -->
        <div
            v-if="!activePeriod"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-6"
        >
            <span
                class="flex size-12 items-center justify-center border-2 border-border bg-secondary text-secondary-foreground"
            >
                <ReceiptText class="size-6" :stroke-width="2.25" />
            </span>
            <div class="space-y-1">
                <h2 class="font-pixel text-lg font-bold">
                    Belum ada periode aktif
                </h2>
                <p class="text-sm text-muted-foreground">
                    Mulai periode gajian baru untuk mencatat transaksi.
                </p>
            </div>
            <Button size="lg" as-child>
                <Link :href="periodsCreate()">Mulai Gajian</Link>
            </Button>
        </div>

        <template v-else>
            <!-- Filter Bar -->
            <div class="pixel-card-sm grid gap-3 p-4 sm:grid-cols-3">
                <div class="grid gap-1">
                    <Label
                        for="filter-type"
                        class="font-pixel text-[11px] uppercase"
                    >
                        Tipe
                    </Label>
                    <select
                        id="filter-type"
                        v-model="filterType"
                        class="min-h-11 rounded-none border-2 border-input bg-card px-2.5 text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Semua tipe</option>
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                        <option value="adjustment">Penyesuaian</option>
                    </select>
                </div>

                <div class="grid gap-1">
                    <Label
                        for="filter-allocation"
                        class="font-pixel text-[11px] uppercase"
                    >
                        Pos Alokasi
                    </Label>
                    <select
                        id="filter-allocation"
                        v-model="filterAllocationId"
                        class="min-h-11 rounded-none border-2 border-input bg-card px-2.5 text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Semua pos</option>
                        <option
                            v-for="allocation in allocations"
                            :key="allocation.id"
                            :value="String(allocation.id)"
                        >
                            {{ allocation.name }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-1">
                    <Label
                        for="filter-category"
                        class="font-pixel text-[11px] uppercase"
                    >
                        Kategori
                    </Label>
                    <select
                        id="filter-category"
                        v-model="filterCategoryId"
                        class="min-h-11 rounded-none border-2 border-input bg-card px-2.5 text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Semua kategori</option>
                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="String(category.id)"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                </div>

                <div v-if="hasActiveFilter" class="sm:col-span-3">
                    <Button variant="outline" size="sm" @click="resetFilters">
                        Reset Filter
                    </Button>
                </div>
            </div>

            <!-- Ledger List -->
            <div class="pixel-card p-4 sm:p-5">
                <p
                    v-if="transactions.length === 0"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada transaksi yang sesuai filter.
                </p>

                <ul v-else class="divide-y divide-dashed divide-border-subtle">
                    <li
                        v-for="item in transactions"
                        :key="item.id"
                        class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-sm font-semibold">
                                    {{
                                        item.note ||
                                        item.category_name ||
                                        item.allocation_name ||
                                        TRANSACTION_TYPE_LABELS[item.type]
                                    }}
                                </span>
                                <StatusBadge
                                    :label="TRANSACTION_TYPE_LABELS[item.type]"
                                    :variant="typeBadgeVariant(item.type)"
                                />
                                <StatusBadge
                                    v-if="item.is_bill_payment"
                                    label="Tagihan"
                                    variant="accent"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ item.occurred_on }}
                                <span v-if="item.allocation_name">
                                    · {{ item.allocation_name }}
                                </span>
                                <span v-if="item.category_name">
                                    / {{ item.category_name }}
                                </span>
                                <span v-if="item.payment_method">
                                    ·
                                    {{
                                        PAYMENT_METHOD_LABELS[
                                            item.payment_method
                                        ]
                                    }}
                                </span>
                            </p>
                        </div>

                        <div
                            class="flex shrink-0 items-center justify-between gap-2 sm:justify-end"
                        >
                            <span
                                class="font-mono text-sm font-bold tabular-nums"
                                :class="
                                    item.type === 'expense'
                                        ? 'text-destructive-foreground'
                                        : item.type === 'income'
                                          ? 'text-primary-foreground bg-primary px-1.5 py-0.5 border border-border'
                                          : 'text-foreground'
                                "
                            >
                                {{ signedAmountText(item) }}
                            </span>
                            <div class="flex gap-1.5">
                                <Button
                                    variant="outline"
                                    size="icon"
                                    aria-label="Edit transaksi"
                                    @click="openEdit(item)"
                                >
                                    <Pencil
                                        class="size-4"
                                        :stroke-width="2.25"
                                    />
                                </Button>
                                <Button
                                    variant="destructive"
                                    size="icon"
                                    aria-label="Hapus transaksi"
                                    @click="openDelete(item)"
                                >
                                    <Trash2
                                        class="size-4"
                                        :stroke-width="2.25"
                                    />
                                </Button>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <QuickExpenseDrawer
                v-model:open="quickAddOpen"
                :allocations="allocations"
                :categories="categories"
                :last-payment-method="lastPaymentMethod"
                :default-date="defaultDate"
            />

            <!-- Edit Transaction Dialog -->
            <Dialog v-model:open="editDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle class="font-pixel text-lg">
                            Edit Transaksi
                        </DialogTitle>
                        <DialogDescription>
                            {{
                                editingTransaction
                                    ? TRANSACTION_TYPE_LABELS[
                                          editingTransaction.type
                                      ]
                                    : ''
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        class="flex flex-col gap-4"
                        @submit.prevent="submitEdit"
                    >
                        <div class="grid gap-1.5">
                            <Label
                                for="edit-amount"
                                class="font-pixel text-xs uppercase"
                            >
                                Nominal
                            </Label>
                            <RupiahInput
                                id="edit-amount"
                                v-model="editForm.amount"
                                :allow-negative="
                                    editingTransaction?.type === 'adjustment'
                                "
                                required
                                :invalid="Boolean(editForm.errors.amount)"
                            />
                            <InputError :message="editForm.errors.amount" />
                        </div>

                        <template
                            v-if="editingTransaction?.type === 'expense'"
                        >
                            <div class="grid gap-1.5">
                                <Label
                                    for="edit-allocation"
                                    class="font-pixel text-xs uppercase"
                                >
                                    Pos Alokasi
                                </Label>
                                <select
                                    id="edit-allocation"
                                    v-model.number="editForm.allocation_id"
                                    :disabled="
                                        editingTransaction.is_bill_payment
                                    "
                                    class="min-h-11 rounded-none border-2 border-input bg-card px-3 text-base disabled:opacity-50"
                                >
                                    <option
                                        v-for="allocation in allocations"
                                        :key="allocation.id"
                                        :value="allocation.id"
                                    >
                                        {{ allocation.name }}
                                    </option>
                                </select>
                                <InputError
                                    :message="editForm.errors.allocation_id"
                                />
                            </div>

                            <div class="grid gap-1.5">
                                <Label
                                    for="edit-category"
                                    class="font-pixel text-xs uppercase"
                                >
                                    Kategori (opsional)
                                </Label>
                                <select
                                    id="edit-category"
                                    v-model="editForm.category_id"
                                    class="min-h-11 rounded-none border-2 border-input bg-card px-3 text-base"
                                >
                                    <option :value="null">
                                        Tanpa kategori
                                    </option>
                                    <option
                                        v-for="category in editCategories"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ category.name }}
                                    </option>
                                </select>
                                <InputError
                                    :message="editForm.errors.category_id"
                                />
                            </div>
                        </template>

                        <div
                            v-if="editingTransaction?.type !== 'adjustment'"
                            class="grid gap-1.5"
                        >
                            <span class="font-pixel text-xs uppercase">
                                Metode Bayar
                            </span>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="method in PAYMENT_METHODS"
                                    :key="method.value"
                                    type="button"
                                    class="min-h-11 border-2 border-border font-pixel text-xs font-semibold uppercase"
                                    :class="
                                        editForm.payment_method === method.value
                                            ? 'bg-info text-info-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                            : 'bg-card text-foreground hover:bg-muted'
                                    "
                                    @click="
                                        editForm.payment_method = method.value
                                    "
                                >
                                    {{ method.label }}
                                </button>
                            </div>
                            <InputError
                                :message="editForm.errors.payment_method"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="edit-date"
                                class="font-pixel text-xs uppercase"
                            >
                                Tanggal
                            </Label>
                            <Input
                                id="edit-date"
                                v-model="editForm.occurred_on"
                                type="date"
                                required
                            />
                            <InputError
                                :message="editForm.errors.occurred_on"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="edit-note"
                                class="font-pixel text-xs uppercase"
                            >
                                Catatan
                            </Label>
                            <Input
                                id="edit-note"
                                v-model="editForm.note"
                                maxlength="255"
                            />
                            <InputError :message="editForm.errors.note" />
                        </div>

                        <DialogFooter class="gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                @click="editDialogOpen = false"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="editForm.processing"
                            >
                                <Spinner v-if="editForm.processing" />
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <!-- Delete Confirmation Dialog -->
            <Dialog v-model:open="deleteDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle class="font-pixel text-lg">
                            Hapus Transaksi?
                        </DialogTitle>
                        <DialogDescription>
                            Tindakan ini tidak dapat dibatalkan.
                            <span v-if="deletingTransaction?.is_bill_payment">
                                Menghapus pembayaran tagihan akan mengembalikan
                                status tagihan menjadi Belum bayar.
                            </span>
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="deleteDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            :disabled="deleteForm.processing"
                            @click="submitDelete"
                        >
                            <Spinner v-if="deleteForm.processing" />
                            Ya, Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </template>
    </div>
</template>
