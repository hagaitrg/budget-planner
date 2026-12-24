<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Scale } from '@lucide/vue';
import { computed } from 'vue';
import { store as storeBalanceCheck } from '@/actions/App/Http/Controllers/Budget/BalanceCheckController';
import RupiahInput from '@/components/budget/RupiahInput.vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/rupiah';
import { index as balanceChecksIndex } from '@/routes/balance-checks';
import { create as periodsCreate } from '@/routes/periods';
import { index as transactionsIndex } from '@/routes/transactions';
import type { BalanceCheckItem, PeriodBrief } from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Cek Saldo',
                href: balanceChecksIndex(),
            },
        ],
    },
});

const props = defineProps<{
    activePeriod: PeriodBrief | null;
    expectedBalance: number | null;
    checks: BalanceCheckItem[];
}>();

const form = useForm({
    actual_balance: null as number | null,
    create_adjustment: false,
    note: 'Tidak diketahui',
});

const liveDifference = computed(() => {
    if (props.expectedBalance === null || form.actual_balance === null) {
        return null;
    }

    return form.actual_balance - props.expectedBalance;
});

function formatDateTime(iso: string): string {
    return iso.slice(0, 16).replace('T', ' ');
}

function submit(): void {
    form.transform((data) => ({
        actual_balance: data.actual_balance ?? 0,
        create_adjustment: data.create_adjustment,
        note: data.note.trim() === '' ? null : data.note.trim(),
    })).submit(storeBalanceCheck(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('actual_balance', 'create_adjustment');
            form.note = 'Tidak diketahui';
        },
    });
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Cek Saldo Mingguan" />

        <div class="space-y-1">
            <h1
                class="font-pixel text-2xl font-bold tracking-wide text-foreground"
            >
                Cek Saldo Mingguan
            </h1>
            <p class="text-sm text-muted-foreground">
                Bandingkan saldo rekening harian, e-wallet, dan tunai (tanpa
                rekening tabungan) dengan catatan.
            </p>
        </div>

        <div
            v-if="!activePeriod || expectedBalance === null"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-6"
        >
            <span
                class="flex size-12 items-center justify-center border-2 border-border bg-info text-info-foreground"
            >
                <Scale class="size-6" :stroke-width="2.25" />
            </span>
            <p class="text-sm text-muted-foreground">
                Belum ada periode aktif untuk dicek saldonya.
            </p>
            <Button size="lg" as-child>
                <Link :href="periodsCreate()">Mulai Periode Gajian</Link>
            </Button>
        </div>

        <div v-else class="grid gap-5 lg:grid-cols-12">
            <!-- Form Cek Saldo -->
            <form
                class="pixel-card flex flex-col gap-4 p-5 lg:col-span-6"
                @submit.prevent="submit"
            >
                <div class="border-2 border-border bg-muted p-4">
                    <p
                        class="font-pixel text-[11px] text-muted-foreground uppercase"
                    >
                        Saldo Seharusnya Saat Ini
                    </p>
                    <p
                        class="mt-1 font-mono text-2xl font-bold text-foreground tabular-nums"
                    >
                        {{ formatRupiah(expectedBalance) }}
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label
                        for="actual_balance"
                        class="font-pixel text-xs tracking-wide uppercase"
                    >
                        Saldo Asli Sekarang
                    </Label>
                    <RupiahInput
                        id="actual_balance"
                        v-model="form.actual_balance"
                        allow-negative
                        placeholder="0"
                        required
                        :invalid="Boolean(form.errors.actual_balance)"
                    />
                    <InputError :message="form.errors.actual_balance" />
                </div>

                <div
                    v-if="liveDifference !== null"
                    class="border-2 border-border px-4 py-3 text-sm"
                    :class="
                        liveDifference === 0
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-accent text-accent-foreground'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-pixel text-xs font-bold uppercase">
                            {{ liveDifference === 0 ? 'Cocok' : 'Selisih' }}
                        </span>
                        <span class="font-mono text-base font-bold tabular-nums">
                            {{
                                formatRupiah(liveDifference, { signed: true })
                            }}
                        </span>
                    </div>
                </div>

                <template v-if="liveDifference !== null && liveDifference !== 0">
                    <div
                        class="flex flex-col gap-3 border-t border-dashed border-border-subtle pt-3"
                    >
                        <p class="text-xs text-muted-foreground">
                            Ingat transaksi yang terlewat?
                            <Link
                                :href="transactionsIndex()"
                                class="font-semibold text-foreground underline underline-offset-2"
                            >
                                Catat dulu di Transaksi
                            </Link>
                        </p>

                        <Label
                            for="create_adjustment"
                            class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"
                        >
                            <Checkbox
                                id="create_adjustment"
                                v-model="form.create_adjustment"
                            />
                            <span>
                                Buat penyesuaian otomatis: Tidak diketahui
                            </span>
                        </Label>

                        <div v-if="form.create_adjustment" class="grid gap-1.5">
                            <Label
                                for="adjustment_note"
                                class="font-pixel text-xs uppercase"
                            >
                                Catatan Penyesuaian
                            </Label>
                            <Input
                                id="adjustment_note"
                                v-model="form.note"
                                maxlength="255"
                            />
                            <InputError :message="form.errors.note" />
                        </div>
                    </div>
                </template>

                <InputError :message="form.errors.period" />

                <Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="form.processing || form.actual_balance === null"
                >
                    <Spinner v-if="form.processing" />
                    Simpan Cek Saldo
                </Button>
            </form>

            <!-- History -->
            <section class="pixel-card p-5 lg:col-span-6">
                <h2
                    class="mb-3 border-b-2 border-border pb-2.5 font-pixel text-sm font-bold tracking-wide uppercase"
                >
                    Riwayat Cek Saldo
                </h2>

                <p
                    v-if="checks.length === 0"
                    class="py-4 text-sm text-muted-foreground"
                >
                    Belum ada cek saldo pada periode ini.
                </p>

                <ul v-else class="divide-y divide-dashed divide-border-subtle">
                    <li
                        v-for="check in checks"
                        :key="check.id"
                        class="flex flex-col gap-1.5 py-3 text-sm"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs text-muted-foreground">
                                {{ formatDateTime(check.checked_at) }}
                            </span>
                            <StatusBadge
                                :label="
                                    check.difference === 0 ? 'Cocok' : 'Selisih'
                                "
                                :variant="
                                    check.difference === 0
                                        ? 'default'
                                        : 'accent'
                                "
                            />
                        </div>
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs text-muted-foreground">
                                Asli
                                <strong class="font-mono text-foreground tabular-nums">
                                    {{ formatRupiah(check.actual_balance) }}
                                </strong>
                                · Seharusnya
                                <strong class="font-mono text-foreground tabular-nums">
                                    {{ formatRupiah(check.expected_balance) }}
                                </strong>
                            </span>
                            <span class="shrink-0 font-mono font-bold tabular-nums">
                                {{
                                    formatRupiah(check.difference, {
                                        signed: true,
                                    })
                                }}
                            </span>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
