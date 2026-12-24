<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertTriangle, ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { store as storePeriod } from '@/actions/App/Http/Controllers/Budget/PeriodController';
import RupiahInput from '@/components/budget/RupiahInput.vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatBasisPoints, formatRupiah } from '@/lib/rupiah';
import { dashboard } from '@/routes';
import { create as periodsCreate } from '@/routes/periods';
import { index as templatesIndex } from '@/routes/templates';
import type { ActiveTemplatePreview, PeriodBrief } from '@/types/budget';
import { ALLOCATION_TYPE_LABELS } from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mulai Gajian',
                href: periodsCreate(),
            },
        ],
    },
});

const props = defineProps<{
    templates: ActiveTemplatePreview[];
    defaultStartDate: string;
    activePeriod: PeriodBrief | null;
}>();

const form = useForm({
    salary: 0 as number | null,
    opening_balance: 0 as number | null,
    start_date: props.defaultStartDate,
});

const hasExactlyOneRemainder = computed(
    () =>
        props.templates.filter((item) => item.type === 'remainder').length ===
        1,
);

const preview = computed(() => {
    const salary = Math.max(0, Math.trunc(form.salary ?? 0));
    let nonRemainder = 0;

    const rows = props.templates.map((item) => {
        let planned = 0;

        if (item.type === 'fixed') {
            planned = item.value;
            nonRemainder += planned;
        } else if (item.type === 'percent') {
            // Pure integer floor division matching PHP intdiv($salary * $bp, 10_000)
            planned = Math.floor((salary * item.value) / 10000);
            nonRemainder += planned;
        }

        return {
            ...item,
            planned,
        };
    });

    const remainderAmount = salary - nonRemainder;

    const items = rows.map((row) =>
        row.type === 'remainder' ? { ...row, planned: remainderAmount } : row,
    );

    return {
        salary,
        nonRemainder,
        remainderAmount,
        shortfall: remainderAmount < 0 ? Math.abs(remainderAmount) : 0,
        items,
    };
});

const canSubmit = computed(
    () =>
        hasExactlyOneRemainder.value &&
        (form.salary ?? 0) > 0 &&
        preview.value.shortfall === 0 &&
        !form.processing,
);

function submit(): void {
    form.transform((data) => ({
        salary: data.salary ?? 0,
        opening_balance: data.opening_balance ?? 0,
        start_date: data.start_date || props.defaultStartDate,
    })).submit(storePeriod());
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Mulai Periode Gajian" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-1">
                <h1
                    class="font-pixel text-2xl font-bold tracking-wide text-foreground"
                >
                    Mulai Gajian Baru
                </h1>
                <p class="text-sm text-muted-foreground">
                    Template akan disalin sebagai snapshot untuk periode ini.
                </p>
            </div>
            <Button variant="outline" as-child>
                <Link :href="dashboard()">
                    <ArrowLeft class="size-4" :stroke-width="2.25" />
                    Kembali
                </Link>
            </Button>
        </div>

        <div
            v-if="!hasExactlyOneRemainder"
            class="pixel-card flex flex-col items-start gap-3 bg-destructive p-5 text-destructive-foreground"
        >
            <div class="flex items-center gap-2">
                <AlertTriangle class="size-5" :stroke-width="2.5" />
                <h2 class="font-pixel text-base font-bold">
                    Template belum siap
                </h2>
            </div>
            <p class="text-sm">
                Pastikan terdapat tepat satu pos bertipe
                <strong>Sisa (remainder)</strong> yang aktif sebelum memulai
                periode gajian baru.
            </p>
            <Button variant="outline" as-child>
                <Link :href="templatesIndex()">Atur Template Sekarang</Link>
            </Button>
        </div>

        <div v-else class="grid gap-5 lg:grid-cols-12">
            <!-- Form -->
            <form
                class="pixel-card flex flex-col gap-5 p-5 lg:col-span-5"
                @submit.prevent="submit"
            >
                <div
                    v-if="activePeriod"
                    class="border-2 border-border bg-accent px-3 py-2.5 text-sm text-accent-foreground"
                >
                    Periode aktif sejak
                    <span class="font-mono font-bold">{{
                        activePeriod.start_date
                    }}</span>
                    akan otomatis ditutup saat periode baru disimpan.
                </div>

                <div class="grid gap-2">
                    <Label
                        for="salary"
                        class="font-pixel text-xs tracking-wide uppercase"
                    >
                        Gaji Bersih Diterima
                    </Label>
                    <RupiahInput
                        id="salary"
                        v-model="form.salary"
                        placeholder="10.000.000"
                        autofocus
                        required
                        :invalid="Boolean(form.errors.salary)"
                    />
                    <InputError :message="form.errors.salary" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="opening_balance"
                        class="font-pixel text-xs tracking-wide uppercase"
                    >
                        Saldo Sebelum Gajian
                    </Label>
                    <RupiahInput
                        id="opening_balance"
                        v-model="form.opening_balance"
                        allow-negative
                        placeholder="0"
                        :invalid="Boolean(form.errors.opening_balance)"
                    />
                    <p class="text-xs text-muted-foreground">
                        Total rekening harian, e-wallet, dan tunai sebelum gaji
                        masuk (tanpa rekening tabungan).
                    </p>
                    <InputError :message="form.errors.opening_balance" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="start_date"
                        class="font-pixel text-xs tracking-wide uppercase"
                    >
                        Tanggal Gajian
                    </Label>
                    <Input
                        id="start_date"
                        v-model="form.start_date"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.start_date" />
                </div>

                <InputError :message="form.errors.templates" />

                <Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="!canSubmit"
                >
                    <Spinner v-if="form.processing" />
                    Mulai Periode Gajian
                </Button>
            </form>

            <!-- Live Salary Split Preview -->
            <div class="flex flex-col gap-4 lg:col-span-7">
                <div
                    v-if="preview.salary > 0 && preview.shortfall > 0"
                    class="pixel-card flex flex-col gap-2 bg-destructive p-4 text-destructive-foreground"
                >
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="size-5" :stroke-width="2.5" />
                        <p class="font-pixel text-sm font-bold uppercase">
                            Gaji Kurang
                        </p>
                    </div>
                    <p class="text-sm">
                        Alokasi tetap &amp; persen melebihi gaji sebesar
                        <span class="font-mono font-bold tabular-nums">{{
                            formatRupiah(preview.shortfall)
                        }}</span
                        >. Ubah template alokasi agar sisa tidak negatif.
                    </p>
                    <div>
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="templatesIndex()">Ubah Template</Link>
                        </Button>
                    </div>
                </div>

                <div class="pixel-card p-5">
                    <div
                        class="flex items-baseline justify-between gap-2 border-b-2 border-border pb-3"
                    >
                        <h2
                            class="font-pixel text-sm font-bold tracking-wide uppercase"
                        >
                            Simulasi Pembagian Gaji
                        </h2>
                        <span
                            class="font-mono text-base font-bold tabular-nums"
                        >
                            {{ formatRupiah(preview.salary) }}
                        </span>
                    </div>

                    <ul class="divide-y divide-dashed divide-border-subtle">
                        <li
                            v-for="item in preview.items"
                            :key="item.id"
                            class="flex min-h-12 items-center justify-between gap-3 py-2.5"
                            :class="
                                item.type === 'remainder'
                                    ? 'bg-muted/60 px-2 -mx-2'
                                    : ''
                            "
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-sm font-medium">
                                        {{ item.name }}
                                    </span>
                                    <StatusBadge
                                        :label="
                                            item.type === 'percent'
                                                ? formatBasisPoints(item.value)
                                                : ALLOCATION_TYPE_LABELS[
                                                      item.type
                                                  ]
                                        "
                                        :variant="
                                            item.type === 'remainder'
                                                ? 'default'
                                                : item.type === 'percent'
                                                  ? 'secondary'
                                                  : 'info'
                                        "
                                    />
                                </div>
                            </div>
                            <span
                                class="shrink-0 font-mono text-sm font-bold tabular-nums"
                                :class="
                                    item.planned < 0
                                        ? 'text-destructive-foreground bg-destructive border-2 border-border px-2 py-0.5'
                                        : ''
                                "
                            >
                                {{ formatRupiah(item.planned) }}
                            </span>
                        </li>
                    </ul>

                    <div
                        class="mt-3 flex items-center justify-between border-t-2 border-border pt-3 text-sm"
                    >
                        <span class="font-pixel uppercase">Total Terbagi</span>
                        <span class="font-mono font-bold tabular-nums">
                            {{
                                formatRupiah(
                                    preview.nonRemainder +
                                        preview.remainderAmount,
                                )
                            }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
