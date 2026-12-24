<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarRange, Plus } from '@lucide/vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/rupiah';
import {
    create as periodsCreate,
    index as periodsIndex,
    show as periodsShow,
} from '@/routes/periods';
import type { PeriodListItem } from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Riwayat Periode',
                href: periodsIndex(),
            },
        ],
    },
});

defineProps<{
    periods: PeriodListItem[];
}>();
</script>

<template>
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Riwayat Periode" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="space-y-1">
                <h1
                    class="font-pixel text-2xl font-bold tracking-wide text-foreground"
                >
                    Riwayat Periode
                </h1>
                <p class="text-sm text-muted-foreground">
                    Buka evaluasi detail setiap periode gajianmu.
                </p>
            </div>
            <Button size="lg" as-child>
                <Link :href="periodsCreate()">
                    <Plus class="size-4" :stroke-width="2.5" />
                    Gajian Baru
                </Link>
            </Button>
        </div>

        <div
            v-if="periods.length === 0"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-6"
        >
            <span
                class="flex size-12 items-center justify-center border-2 border-border bg-secondary text-secondary-foreground"
            >
                <CalendarRange class="size-6" :stroke-width="2.25" />
            </span>
            <p class="text-sm text-muted-foreground">
                Belum ada periode gajian yang pernah dimulai.
            </p>
            <Button size="lg" as-child>
                <Link :href="periodsCreate()">Mulai Periode Pertama</Link>
            </Button>
        </div>

        <div v-else class="flex flex-col gap-3">
            <Link
                v-for="period in periods"
                :key="period.id"
                :href="periodsShow(period.id)"
                class="pixel-card-sm flex flex-col gap-3 p-4 transition-transform duration-75 hover:bg-muted/40 active:translate-x-[2px] active:translate-y-[2px] active:shadow-none sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-pixel text-base font-bold">
                            {{ period.start_date }} —
                            {{ period.end_date ?? 'Sekarang' }}
                        </span>
                        <StatusBadge
                            :label="period.is_active ? 'Aktif' : 'Selesai'"
                            :variant="period.is_active ? 'default' : 'outline'"
                        />
                    </div>
                    <p
                        class="font-mono text-xs text-muted-foreground tabular-nums"
                    >
                        Gaji {{ formatRupiah(period.salary) }} · Saldo awal
                        {{ formatRupiah(period.opening_balance) }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-3 sm:justify-end">
                    <div class="text-left sm:text-right">
                        <p
                            class="font-pixel text-[11px] text-muted-foreground uppercase"
                        >
                            Total Keluar
                        </p>
                        <p class="font-mono text-base font-bold tabular-nums">
                            {{ formatRupiah(period.total_expense) }}
                        </p>
                    </div>
                    <ArrowRight class="size-5 shrink-0" :stroke-width="2.25" />
                </div>
            </Link>
        </div>
    </div>
</template>
