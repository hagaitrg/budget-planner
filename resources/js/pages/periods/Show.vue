<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PixelProgressBar from '@/components/budget/PixelProgressBar.vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatBasisPoints, formatRupiah } from '@/lib/rupiah';
import { index as periodsIndex } from '@/routes/periods';
import { index as templatesIndex } from '@/routes/templates';
import type { PeriodBrief, PeriodSummary } from '@/types/budget';

const props = defineProps<{
    period: PeriodBrief;
    summary: PeriodSummary;
    expectedBalance: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Riwayat Periode',
                href: periodsIndex(),
            },
            {
                title: 'Evaluasi Periode',
                href: '#',
            },
        ],
    },
});
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 sm:p-6">
        <Head :title="`Evaluasi ${props.period.start_date}`" />

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-pixel text-2xl font-bold tracking-wide">
                        Evaluasi {{ period.start_date }} —
                        {{ period.end_date ?? 'Sekarang' }}
                    </h1>
                    <StatusBadge
                        :label="period.is_active ? 'Aktif' : 'Selesai'"
                        :variant="period.is_active ? 'default' : 'outline'"
                    />
                </div>
                <p class="text-sm text-muted-foreground">
                    Gunakan hasil evaluasi ini untuk menyempurnakan template
                    periode berikutnya.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link :href="periodsIndex()">
                        <ArrowLeft class="size-4" :stroke-width="2.25" />
                        Semua Periode
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="templatesIndex()">Ubah Template</Link>
                </Button>
            </div>
        </div>

        <!-- Totals Strip -->
        <section class="pixel-card p-5">
            <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-5">
                <div>
                    <dt
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Gaji
                    </dt>
                    <dd class="font-mono text-base font-bold tabular-nums">
                        {{ formatRupiah(period.salary) }}
                    </dd>
                </div>
                <div>
                    <dt
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Pengeluaran
                    </dt>
                    <dd class="font-mono text-base font-bold tabular-nums">
                        {{ formatRupiah(summary.totals.total_expense) }}
                    </dd>
                </div>
                <div>
                    <dt
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Sisa Jatah
                    </dt>
                    <dd class="font-mono text-base font-bold tabular-nums">
                        {{ formatRupiah(summary.totals.total_remaining) }}
                    </dd>
                </div>
                <div>
                    <dt
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Tidak Diketahui
                    </dt>
                    <dd class="font-mono text-base font-bold tabular-nums">
                        {{
                            formatRupiah(summary.totals.total_adjustment, {
                                signed: true,
                            })
                        }}
                    </dd>
                </div>
                <div>
                    <dt
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Saldo Seharusnya
                    </dt>
                    <dd class="font-mono text-base font-bold tabular-nums">
                        {{ formatRupiah(expectedBalance) }}
                    </dd>
                </div>
            </dl>
        </section>

        <div class="grid gap-5 lg:grid-cols-12">
            <!-- Allocation Performance -->
            <section class="pixel-card p-5 lg:col-span-7">
                <h2
                    class="mb-3 border-b-2 border-border pb-2.5 font-pixel text-sm font-bold tracking-wide uppercase"
                >
                    Realisasi per Pos
                </h2>
                <ul class="flex flex-col gap-4">
                    <li
                        v-for="allocation in summary.allocations"
                        :key="allocation.id"
                        class="space-y-1.5"
                    >
                        <div class="flex items-baseline justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold">
                                    {{ allocation.name }}
                                </span>
                                <StatusBadge
                                    v-if="allocation.is_overbudget"
                                    label="Minus"
                                    variant="destructive"
                                />
                            </div>
                            <span
                                class="font-mono text-sm font-bold tabular-nums"
                            >
                                {{ formatRupiah(allocation.remaining_amount) }}
                            </span>
                        </div>
                        <PixelProgressBar
                            :planned="allocation.planned_amount"
                            :spent="allocation.spent_amount"
                        />
                        <p
                            class="font-mono text-[11px] text-muted-foreground tabular-nums"
                        >
                            Terpakai {{ formatRupiah(allocation.spent_amount) }}
                            / {{ formatRupiah(allocation.planned_amount) }}
                        </p>
                    </li>
                </ul>
            </section>

            <!-- Comparison & Top 5 -->
            <div class="flex flex-col gap-5 lg:col-span-5">
                <section class="pixel-card p-5">
                    <h2
                        class="mb-3 border-b-2 border-border pb-2.5 font-pixel text-sm font-bold tracking-wide uppercase"
                    >
                        Perbandingan Periode Lalu
                    </h2>
                    <p
                        v-if="!summary.comparison.has_previous"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada periode sebelumnya untuk dibandingkan.
                    </p>
                    <div v-else class="flex flex-col gap-3">
                        <div class="border-2 border-border bg-muted p-3 text-sm">
                            <p class="text-xs text-muted-foreground">
                                Perubahan total pengeluaran
                            </p>
                            <p class="font-mono text-lg font-bold tabular-nums">
                                {{
                                    formatRupiah(
                                        summary.comparison.expense_delta ?? 0,
                                        { signed: true },
                                    )
                                }}
                                <span
                                    v-if="
                                        summary.comparison
                                            .expense_delta_basis_points !== null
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
                            </p>
                        </div>

                        <ul
                            v-if="summary.comparison.category_deltas.length > 0"
                            class="divide-y divide-dashed divide-border-subtle text-sm"
                        >
                            <li
                                v-for="delta in summary.comparison
                                    .category_deltas"
                                :key="`${delta.category_id ?? 'null'}`"
                                class="flex items-center justify-between gap-2 py-2"
                            >
                                <span class="truncate">
                                    {{ delta.category_name }}
                                </span>
                                <span
                                    class="shrink-0 font-mono font-bold tabular-nums"
                                >
                                    {{
                                        formatRupiah(delta.delta, {
                                            signed: true,
                                        })
                                    }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="pixel-card p-5">
                    <h2
                        class="mb-3 border-b-2 border-border pb-2.5 font-pixel text-sm font-bold tracking-wide uppercase"
                    >
                        5 Pengeluaran Terbesar
                    </h2>
                    <p
                        v-if="summary.top_expenses.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada pengeluaran tercatat.
                    </p>
                    <ul
                        v-else
                        class="divide-y divide-dashed divide-border-subtle text-sm"
                    >
                        <li
                            v-for="item in summary.top_expenses"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 py-2"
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
            </div>
        </div>
    </div>
</template>
