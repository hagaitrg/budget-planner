<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { update as updateNotifications } from '@/actions/App/Http/Controllers/Settings/NotificationPreferenceController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit } from '@/routes/notifications';

type NotificationPreferenceForm = {
    weekly_balance_check_enabled: boolean;
    weekly_balance_check_day: number;
    weekly_balance_check_hour: number;
    unpaid_bills_enabled: boolean;
    budget_threshold_enabled: boolean;
    period_summary_enabled: boolean;
    payday_reminder_enabled: boolean;
    payday_day: number | null;
    include_amounts_in_email: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan notifikasi',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    preference: NotificationPreferenceForm;
    timezone: string;
}>();

const dayOptions = [
    { value: 0, label: 'Minggu' },
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
];

const hourOptions = Array.from({ length: 24 }, (_, hour) => ({
    value: hour,
    label: `${String(hour).padStart(2, '0')}:00`,
}));

const form = useForm({
    weekly_balance_check_enabled: props.preference.weekly_balance_check_enabled,
    weekly_balance_check_day: props.preference.weekly_balance_check_day,
    weekly_balance_check_hour: props.preference.weekly_balance_check_hour,
    unpaid_bills_enabled: props.preference.unpaid_bills_enabled,
    budget_threshold_enabled: props.preference.budget_threshold_enabled,
    period_summary_enabled: props.preference.period_summary_enabled,
    payday_reminder_enabled: props.preference.payday_reminder_enabled,
    payday_day:
        props.preference.payday_day === null
            ? ''
            : String(props.preference.payday_day),
    include_amounts_in_email: props.preference.include_amounts_in_email,
});

function submit(): void {
    form.transform((data) => ({
        weekly_balance_check_enabled: data.weekly_balance_check_enabled,
        weekly_balance_check_day: Number(data.weekly_balance_check_day),
        weekly_balance_check_hour: Number(data.weekly_balance_check_hour),
        unpaid_bills_enabled: data.unpaid_bills_enabled,
        budget_threshold_enabled: data.budget_threshold_enabled,
        period_summary_enabled: data.period_summary_enabled,
        payday_reminder_enabled: data.payday_reminder_enabled,
        payday_day:
            data.payday_day.trim() === '' ? null : Number(data.payday_day),
        include_amounts_in_email: data.include_amounts_in_email,
    })).submit(updateNotifications(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Pengaturan notifikasi" />

    <h1 class="sr-only">Pengaturan notifikasi</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Notifikasi Email"
            description="Atur pengingat berkala dan privasi email tanpa membuat inbox penuh"
        />

        <form class="space-y-5" @submit.prevent="submit">
            <section class="pixel-card space-y-4 p-4 sm:p-5">
                <h2
                    class="font-pixel text-xs font-bold tracking-wide text-foreground uppercase"
                >
                    Pengingat Rutin
                </h2>

                <div class="space-y-3">
                    <Label
                        for="weekly_balance_check_enabled"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="weekly_balance_check_enabled"
                            v-model="form.weekly_balance_check_enabled"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block"
                                >Pengingat Cek Saldo Mingguan</span
                            >
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Dikirim hanya jika belum ada cek saldo dalam 7
                                hari terakhir.
                            </span>
                        </span>
                    </Label>
                    <InputError
                        :message="form.errors.weekly_balance_check_enabled"
                    />

                    <div
                        class="grid grid-cols-1 gap-3 pl-8 sm:grid-cols-2"
                        :class="{
                            'opacity-60': !form.weekly_balance_check_enabled,
                        }"
                    >
                        <div class="grid gap-1.5">
                            <Label
                                for="weekly_balance_check_day"
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Hari
                            </Label>
                            <select
                                id="weekly_balance_check_day"
                                v-model.number="form.weekly_balance_check_day"
                                :disabled="!form.weekly_balance_check_enabled"
                                class="min-h-11 w-full rounded-none border-2 border-border bg-card px-3 text-sm text-foreground outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground disabled:cursor-not-allowed"
                            >
                                <option
                                    v-for="option in dayOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError
                                :message="form.errors.weekly_balance_check_day"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="weekly_balance_check_hour"
                                class="font-pixel text-xs tracking-wide uppercase"
                            >
                                Jam ({{ timezone }})
                            </Label>
                            <select
                                id="weekly_balance_check_hour"
                                v-model.number="form.weekly_balance_check_hour"
                                :disabled="!form.weekly_balance_check_enabled"
                                class="min-h-11 w-full rounded-none border-2 border-border bg-card px-3 text-sm text-foreground tabular-nums outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground disabled:cursor-not-allowed"
                            >
                                <option
                                    v-for="option in hourOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError
                                :message="form.errors.weekly_balance_check_hour"
                            />
                        </div>
                    </div>
                </div>

                <div class="border-t border-dashed border-border-subtle pt-3">
                    <Label
                        for="unpaid_bills_enabled"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="unpaid_bills_enabled"
                            v-model="form.unpaid_bills_enabled"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block">
                                Pengingat Tagihan &amp; Tabungan Belum Lunas
                            </span>
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Dikirim di awal periode hanya jika masih ada pos
                                tagihan berstatus belum bayar.
                            </span>
                        </span>
                    </Label>
                    <InputError :message="form.errors.unpaid_bills_enabled" />
                </div>

                <div
                    class="space-y-3 border-t border-dashed border-border-subtle pt-3"
                >
                    <Label
                        for="payday_reminder_enabled"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="payday_reminder_enabled"
                            v-model="form.payday_reminder_enabled"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block">
                                Pengingat Mulai Periode Gajian Baru
                            </span>
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Mencegah pengeluaran bulan baru tercatat di
                                periode lama.
                            </span>
                        </span>
                    </Label>
                    <InputError
                        :message="form.errors.payday_reminder_enabled"
                    />

                    <div
                        class="grid max-w-xs gap-1.5 pl-8"
                        :class="{
                            'opacity-60': !form.payday_reminder_enabled,
                        }"
                    >
                        <Label
                            for="payday_day"
                            class="font-pixel text-xs tracking-wide uppercase"
                        >
                            Tanggal gajian rutin (opsional)
                        </Label>
                        <Input
                            id="payday_day"
                            v-model="form.payday_day"
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="2"
                            placeholder="Contoh: 25"
                            :disabled="!form.payday_reminder_enabled"
                            class="tabular-nums"
                        />
                        <p class="text-xs text-muted-foreground">
                            Isi 1–31, atau kosongkan untuk pengingat otomatis
                            setelah 30 hari.
                        </p>
                        <InputError :message="form.errors.payday_day" />
                    </div>
                </div>
            </section>

            <section class="pixel-card space-y-3 p-4 sm:p-5">
                <h2
                    class="font-pixel text-xs font-bold tracking-wide text-foreground uppercase"
                >
                    Peringatan &amp; Ringkasan Otomatis
                </h2>

                <div>
                    <Label
                        for="budget_threshold_enabled"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="budget_threshold_enabled"
                            v-model="form.budget_threshold_enabled"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block">
                                Peringatan Pos Hampir Habis / Minus
                            </span>
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Dikirim saat pemakaian pos menembus 80% atau
                                lebih dari 100% (maksimal 1x per ambang per pos
                                per periode).
                            </span>
                        </span>
                    </Label>
                    <InputError
                        :message="form.errors.budget_threshold_enabled"
                    />
                </div>

                <div class="border-t border-dashed border-border-subtle pt-3">
                    <Label
                        for="period_summary_enabled"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="period_summary_enabled"
                            v-model="form.period_summary_enabled"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block">
                                Ringkasan Evaluasi Akhir Periode
                            </span>
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Dikirim otomatis saat periode lama ditutup
                                ketika kamu memulai periode gajian baru.
                            </span>
                        </span>
                    </Label>
                    <InputError :message="form.errors.period_summary_enabled" />
                </div>
            </section>

            <section class="pixel-card space-y-3 p-4 sm:p-5">
                <h2
                    class="font-pixel text-xs font-bold tracking-wide text-foreground uppercase"
                >
                    Privasi Email
                </h2>

                <div>
                    <Label
                        for="include_amounts_in_email"
                        class="flex min-h-11 cursor-pointer items-start gap-3 py-1 text-sm font-medium text-foreground"
                    >
                        <Checkbox
                            id="include_amounts_in_email"
                            v-model="form.include_amounts_in_email"
                            class="mt-0.5"
                        />
                        <span class="space-y-0.5">
                            <span class="block">
                                Sertakan nominal rupiah di email
                            </span>
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                            >
                                Default nonaktif agar lebih aman di layar
                                terkunci. Saat nonaktif, email hanya menampilkan
                                status dan persentase.
                            </span>
                        </span>
                    </Label>
                    <InputError
                        :message="form.errors.include_amounts_in_email"
                    />
                </div>
            </section>

            <div class="flex items-center gap-4">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing"
                    data-test="save-notification-preferences-button"
                >
                    <Spinner v-if="form.processing" />
                    Simpan Pengaturan
                </Button>
            </div>
        </form>
    </div>
</template>
