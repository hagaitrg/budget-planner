<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Check,
    Layers,
    Plus,
    Scale,
    Wallet,
} from '@lucide/vue';
import { ref } from 'vue';
import { store as payBill } from '@/actions/App/Http/Controllers/Budget/BillPaymentController';
import PixelProgressBar from '@/components/budget/PixelProgressBar.vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatBasisPoints, formatRupiah } from '@/lib/rupiah';
import { dashboard } from '@/routes';
import { index as balanceChecksIndex } from '@/routes/balance-checks';
import { create as periodsCreate, show as periodsShow } from '@/routes/periods';
import { index as templatesIndex } from '@/routes/templates';
import { index as transactionsIndex } from '@/routes/transactions';
import type {
    AllocationSummary,
    PaymentMethod,
    PeriodBrief,
    PeriodSummary,
    QuickAddData,
} from '@/types/budget';
import { PAYMENT_METHODS } from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    hasTemplates: boolean;
    activePeriod: PeriodBrief | null;
    summary: PeriodSummary | null;
    expectedBalance: number | null;
    bills: AllocationSummary[];
    quickAdd: QuickAddData | null;
}>();

const quickAddOpen = ref(false);

// --- Bill Payment Dialog ---
const billDialogOpen = ref(false);
const selectedBill = ref<AllocationSummary | null>(null);
const billForm = useForm({
    amount: null as number | null,
    payment_method: 'transfer' as PaymentMethod,
    occurred_on: '',
});

function openPayBill(bill: AllocationSummary): void {
    selectedBill.value = bill;
    billForm.clearErrors();
    billForm.amount = bill.planned_amount;
    billForm.payment_method = 'transfer';
    billForm.occurred_on = props.quickAdd?.defaultDate ?? '';
    billDialogOpen.value = true;
}

function submitPayBill(): void {
    if (selectedBill.value === null) {
        return;
    }

    billForm
        .transform((data) => ({
            amount: data.amount ?? selectedBill.value?.planned_amount ?? 0,
            payment_method: data.payment_method,
            occurred_on: data.occurred_on || null,
        }))
        .submit(payBill(selectedBill.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                billDialogOpen.value = false;
            },
        });
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Dashboard" />

        <!-- Onboarding: No Templates -->
        <div
            v-if="!hasTemplates"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-7"
        >
            <span
                class="flex size-12 items-center justify-center border-2 border-border bg-secondary text-secondary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
            >
                <Layers class="size-6" :stroke-width="2.25" />
            </span>
            <div class="space-y-1">
                <h1 class="font-pixel text-2xl font-bold tracking-wide">
                    Siapkan Pos Anggaranmu
                </h1>
                <p class="max-w-lg text-sm text-muted-foreground">
                    Mulai dengan 8 pos template default (Tabungan, Sewa Kost,
                    Tagihan, Keinginan 10%, dan Kebutuhan Bulanan) lalu mulai
                    periode gajian pertamamu.
                </p>
            </div>
            <Button size="lg" as-child>
                <Link :href="templatesIndex()">
                    Atur 8 Pos Default
                    <ArrowRight class="size-4" :stroke-width="2.5" />
                </Link>
            </Button>
        </div>

        <!-- Onboarding: Has Templates, No Active Period -->
        <div
            v-else-if="!activePeriod || !summary"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-7"
        >
            <span
                class="flex size-12 items-center justify-center border-2 border-border bg-primary text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
            >
                <Wallet class="size-6" :stroke-width="2.25" />
            </span>
            <div class="space-y-1">
                <h1 class="font-pixel text-2xl font-bold tracking-wide">
                    Belum Ada Periode Gajian Aktif
                </h1>
                <p class="max-w-lg text-sm text-muted-foreground">
                    Input gaji bersih, tanggal gajian, dan saldo harian saat ini
                    untuk langsung membagi jatah tiap pos.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button size="lg" as-child>
                    <Link :href="periodsCreate()">
                        <Plus class="size-4" :stroke-width="2.5" />
                        Mulai Periode Gajian
                    </Link>
                </Button>
                <Button variant="outline" size="lg" as-child>
                    <Link :href="templatesIndex()">Ubah Template</Link>
                </Button>
            </div>
        </div>

        <!-- Active Period Dashboard (Asymmetric High-Density Layout) -->
        <template v-else>
            <!-- Dominant Hero Ledger Card -->
            <section class="pixel-card overflow-hidden">
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-border bg-primary px-4 py-2 text-primary-foreground"
                >
                    <span class="font-pixel text-xs font-bold uppercase">
                        Periode Aktif · Mulai {{ activePeriod.start_date }}
                    </span>
                    <Link
                        :href="periodsShow(activePeriod.id)"
                        class="font-pixel text-xs font-bold underline underline-offset-2"
                    >
                        Evaluasi
                    </Link>
                </div>

                <div class="flex flex-col gap-4 p-4 sm:p-6">
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div class="space-y-1">
                            <p
                                class="font-pixel text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Sisa Jatah Keseluruhan
                            </p>
                            <p
                                class="font-mono text-3xl leading-tight font-bold tracking-tight tabular-nums sm:text-4xl"
                                :class="
                                    summary.totals.total_remaining < 0
                                        ? 'text-destructive-foreground'
                                        : 'text-foreground'
                                "
                            >
                                {{ formatRupiah(summary.totals.total_remaining) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                size="lg"
                                class="flex-1 sm:flex-none"
                                @click="quickAddOpen = true"
                            >
                                <Plus class="size-5" :stroke-width="2.75" />
                                Catat
                            </Button>
                            <Button variant="outline" size="lg" as-child>
                                <Link :href="periodsCreate()">Gajian Baru</Link>
                            </Button>
                        </div>
                    </div>

                    <PixelProgressBar
                        :planned="summary.totals.total_planned"
                        :spent="summary.totals.total_expense"
                    />

                    <!-- Compact Ledger Strip (not equal decorative cards) -->
                    <dl
                        class="grid grid-cols-2 gap-3 border-t border-dashed border-border-subtle pt-4 text-sm sm:grid-cols-4"
                    >
                        <div>
                            <dt
                                class="font-pixel text-[11px] text-muted-foreground uppercase"
                            >
                                Saldo Seharusnya
                            </dt>
                            <dd class="font-mono font-bold tabular-nums">
                                {{ formatRupiah(expectedBalance ?? 0) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="font-pixel text-[11px] text-muted-foreground uppercase"
                            >
                                Terpakai
                            </dt>
                            <dd class="font-mono font-bold tabular-nums">
                                {{ formatRupiah(summary.totals.total_expense) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="font-pixel text-[11px] text-muted-foreground uppercase"
                            >
                                Gaji Periode
                            </dt>
                            <dd class="font-mono font-bold tabular-nums">
                                {{ formatRupiah(activePeriod.salary) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="font-pixel text-[11px] text-muted-foreground uppercase"
                            >
                                vs Periode Lalu
                            </dt>
                            <dd class="font-mono font-bold tabular-nums">
                                <span
                                    v-if="
                                        summary.comparison.has_previous &&
                                        summary.comparison.expense_delta !==
                                            null
                                    "
                                >
                                    {{
                                        formatRupiah(
                                            summary.comparison.expense_delta,
                                            { signed: true },
                                        )
                                    }}
                                    <span
                                        v-if="
                                            summary.comparison
                                                .expense_delta_basis_points !==
                                            null
                                        "
                                        class="text-xs text-muted-foreground"
                                    >
                                        ({{
                                            formatBasisPoints(
                                                summary.comparison
                                                    .expense_delta_basis_points,
                                            )
                                        }})
                                    </span>
                                </span>
                                <span v-else class="text-muted-foreground">
                                    Periode pertama
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <!-- Asymmetric Body Grid -->
            <div class="grid gap-5 lg:grid-cols-12">
                <!-- Left Column: Allocations + Bill Checklist -->
                <div class="flex flex-col gap-5 lg:col-span-7">
                    <!-- Checklist Tabungan & Tagihan -->
                    <section v-if="bills.length > 0" class="pixel-card p-4 sm:p-5">
                        <div
                            class="mb-3 flex items-center justify-between border-b-2 border-border pb-2.5"
                        >
                            <h2
                                class="font-pixel text-sm font-bold tracking-wide uppercase"
                            >
                                Checklist Tabungan &amp; Tagihan
                            </h2>
                            <span
                                class="font-mono text-xs font-bold text-muted-foreground tabular-nums"
                            >
                                {{
                                    bills.filter((b) => b.is_bill_paid).length
                                }}/{{ bills.length }}
                            </span>
                        </div>

                        <ul class="divide-y divide-dashed divide-border-subtle">
                            <li
                                v-for="bill in bills"
                                :key="bill.id"
                                class="flex min-h-13 items-center justify-between gap-3 py-2"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="truncate text-sm font-semibold"
                                            :class="
                                                bill.is_bill_paid
                                                    ? 'text-muted-foreground line-through'
                                                    : 'text-foreground'
                                            "
                                        >
                                            {{ bill.name }}
                                        </span>
                                        <StatusBadge
                                            :label="
                                                bill.is_bill_paid
                                                    ? 'Lunas'
                                                    : 'Belum bayar'
                                            "
                                            :variant="
                                                bill.is_bill_paid
                                                    ? 'default'
                                                    : 'accent'
                                            "
                                        />
                                    </div>
                                    <p
                                        class="font-mono text-xs text-muted-foreground tabular-nums"
                                    >
                                        Rencana
                                        {{ formatRupiah(bill.planned_amount) }}
                                    </p>
                                </div>

                                <span
                                    v-if="bill.is_bill_paid"
                                    class="inline-flex size-10 shrink-0 items-center justify-center border-2 border-border bg-primary text-primary-foreground"
                                    aria-label="Sudah dibayar"
                                >
                                    <Check class="size-5" :stroke-width="2.75" />
                                </span>
                                <Button
                                    v-else
                                    variant="accent"
                                    size="default"
                                    class="shrink-0"
                                    @click="openPayBill(bill)"
                                >
                                    Bayar
                                </Button>
                            </li>
                        </ul>
                    </section>

                    <!-- Daftar Pos Alokasi -->
                    <section class="pixel-card p-4 sm:p-5">
                        <div
                            class="mb-3 flex items-center justify-between border-b-2 border-border pb-2.5"
                        >
                            <h2
                                class="font-pixel text-sm font-bold tracking-wide uppercase"
                            >
                                Sisa per Pos Alokasi
                            </h2>
                            <Link
                                :href="templatesIndex()"
                                class="font-pixel text-xs underline underline-offset-2"
                            >
                                Template
                            </Link>
                        </div>

                        <ul class="flex flex-col gap-4">
                            <li
                                v-for="allocation in summary.allocations"
                                :key="allocation.id"
                                class="space-y-1.5"
                            >
                                <div
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <div
                                        class="flex min-w-0 flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="truncate text-sm font-semibold"
                                        >
                                            {{ allocation.name }}
                                        </span>
                                        <StatusBadge
                                            v-if="allocation.is_overbudget"
                                            label="Minus"
                                            variant="destructive"
                                        />
                                    </div>
                                    <span
                                        class="shrink-0 font-mono text-sm font-bold tabular-nums"
                                        :class="
                                            allocation.is_overbudget
                                                ? 'text-destructive-foreground'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{
                                            formatRupiah(
                                                allocation.remaining_amount,
                                            )
                                        }}
                                    </span>
                                </div>
                                <PixelProgressBar
                                    :planned="allocation.planned_amount"
                                    :spent="allocation.spent_amount"
                                />
                                <p
                                    class="font-mono text-[11px] text-muted-foreground tabular-nums"
                                >
                                    Terpakai
                                    {{ formatRupiah(allocation.spent_amount) }}
                                    /
                                    {{
                                        formatRupiah(allocation.planned_amount)
                                    }}
                                </p>
                            </li>
                        </ul>
                    </section>
                </div>

                <!-- Right Column: Top 5 + Category + Unknown Variance -->
                <div class="flex flex-col gap-5 lg:col-span-5">
                    <!-- 5 Pengeluaran Terbesar -->
                    <section class="pixel-card p-4 sm:p-5">
                        <div
                            class="mb-3 flex items-center justify-between border-b-2 border-border pb-2.5"
                        >
                            <h2
                                class="font-pixel text-sm font-bold tracking-wide uppercase"
                            >
                                5 Pengeluaran Terbesar
                            </h2>
                            <Link
                                :href="transactionsIndex()"
                                class="font-pixel text-xs underline underline-offset-2"
                            >
                                Semua
                            </Link>
                        </div>

                        <p
                            v-if="summary.top_expenses.length === 0"
                            class="py-3 text-sm text-muted-foreground"
                        >
                            Belum ada pengeluaran pada periode ini.
                        </p>
                        <ul
                            v-else
                            class="divide-y divide-dashed divide-border-subtle"
                        >
                            <li
                                v-for="item in summary.top_expenses"
                                :key="item.id"
                                class="flex min-h-11 items-center justify-between gap-3 py-2 text-sm"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{
                                            item.note ||
                                            item.category_name ||
                                            'Pengeluaran'
                                        }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.occurred_on }}
                                        <span v-if="item.category_name">
                                            · {{ item.category_name }}
                                        </span>
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 font-mono font-bold tabular-nums"
                                >
                                    {{ formatRupiah(item.amount) }}
                                </span>
                            </li>
                        </ul>
                    </section>

                    <!-- Total per Kategori -->
                    <section class="pixel-card p-4 sm:p-5">
                        <h2
                            class="mb-3 border-b-2 border-border pb-2.5 font-pixel text-sm font-bold tracking-wide uppercase"
                        >
                            Ringkasan per Kategori
                        </h2>

                        <p
                            v-if="summary.categories.length === 0"
                            class="py-3 text-sm text-muted-foreground"
                        >
                            Belum ada kategori tercatat.
                        </p>
                        <ul
                            v-else
                            class="divide-y divide-dashed divide-border-subtle"
                        >
                            <li
                                v-for="cat in summary.categories"
                                :key="`${cat.category_id ?? 'null'}`"
                                class="flex min-h-10 items-center justify-between gap-3 py-1.5 text-sm"
                            >
                                <span class="truncate">
                                    {{ cat.category_name }}
                                    <span class="text-xs text-muted-foreground">
                                        ({{ cat.transaction_count }})
                                    </span>
                                </span>
                                <span
                                    class="shrink-0 font-mono font-bold tabular-nums"
                                >
                                    {{ formatRupiah(cat.total_amount) }}
                                </span>
                            </li>
                        </ul>
                    </section>

                    <!-- Selisih Tidak Diketahui / Cek Saldo Shortcut -->
                    <section class="pixel-card flex flex-col gap-3 p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h2
                                    class="font-pixel text-sm font-bold tracking-wide uppercase"
                                >
                                    Total Tidak Diketahui
                                </h2>
                                <p
                                    class="font-mono text-xl font-bold tabular-nums"
                                >
                                    {{
                                        formatRupiah(
                                            summary.totals.total_adjustment,
                                            { signed: true },
                                        )
                                    }}
                                </p>
                            </div>
                            <span
                                class="flex size-10 shrink-0 items-center justify-center border-2 border-border bg-info text-info-foreground"
                            >
                                <Scale class="size-5" :stroke-width="2.25" />
                            </span>
                        </div>
                        <Button variant="outline" class="w-full" as-child>
                            <Link :href="balanceChecksIndex()">
                                Cek Saldo Mingguan
                            </Link>
                        </Button>
                    </section>
                </div>
            </div>

            <QuickExpenseDrawer
                v-if="quickAdd"
                v-model:open="quickAddOpen"
                :allocations="quickAdd.allocations"
                :categories="quickAdd.categories"
                :last-payment-method="quickAdd.lastPaymentMethod"
                :default-date="quickAdd.defaultDate"
            />

            <!-- Bill Payment Confirmation Dialog -->
            <Dialog v-model:open="billDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle class="font-pixel text-lg">
                            Tandai Tagihan Dibayar
                        </DialogTitle>
                        <DialogDescription>
                            {{ selectedBill?.name }} — sesuaikan nominal aktual
                            bila berbeda dari rencana.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        class="flex flex-col gap-4"
                        @submit.prevent="submitPayBill"
                    >
                        <div class="grid gap-1.5">
                            <Label
                                for="bill-amount"
                                class="font-pixel text-xs uppercase"
                            >
                                Nominal Aktual
                            </Label>
                            <RupiahInput
                                id="bill-amount"
                                v-model="billForm.amount"
                                required
                                :invalid="Boolean(billForm.errors.amount)"
                            />
                            <InputError :message="billForm.errors.amount" />
                        </div>

                        <div class="grid gap-1.5">
                            <span class="font-pixel text-xs uppercase">
                                Metode Bayar
                            </span>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="method in PAYMENT_METHODS"
                                    :key="method.value"
                                    type="button"
                                    class="min-h-11 border-2 border-border px-2 font-pixel text-xs font-semibold uppercase"
                                    :class="
                                        billForm.payment_method === method.value
                                            ? 'bg-info text-info-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]'
                                            : 'bg-card text-foreground hover:bg-muted'
                                    "
                                    @click="
                                        billForm.payment_method = method.value
                                    "
                                >
                                    {{ method.label }}
                                </button>
                            </div>
                        </div>

                        <DialogFooter class="gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                @click="billDialogOpen = false"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="billForm.processing"
                            >
                                <Spinner v-if="billForm.processing" />
                                Konfirmasi Lunas
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </template>
    </div>
</template>
