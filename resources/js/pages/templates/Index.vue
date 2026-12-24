<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Layers, Pencil, Plus, Power, Tag } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    deactivate as deactivateTemplate,
    seedDefaults,
    store as storeTemplate,
    update as updateTemplate,
} from '@/actions/App/Http/Controllers/Budget/AllocationTemplateController';
import {
    deactivate as deactivateCategory,
    store as storeCategory,
    update as updateCategory,
} from '@/actions/App/Http/Controllers/Budget/CategoryController';
import RupiahInput from '@/components/budget/RupiahInput.vue';
import StatusBadge from '@/components/budget/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatBasisPoints, formatRupiah } from '@/lib/rupiah';
import { index as templatesIndex } from '@/routes/templates';
import type {
    AllocationTemplateItem,
    AllocationType,
    CategoryItem,
} from '@/types/budget';
import { ALLOCATION_TYPE_LABELS } from '@/types/budget';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Template & Kategori',
                href: templatesIndex(),
            },
        ],
    },
});

const props = defineProps<{
    templates: AllocationTemplateItem[];
}>();

const activeTemplates = computed(() =>
    props.templates.filter((item) => item.is_active),
);
const inactiveTemplates = computed(() =>
    props.templates.filter((item) => !item.is_active),
);

const showInactive = ref(false);
const seedForm = useForm({});

function handleSeedDefaults(): void {
    seedForm.submit(seedDefaults());
}

function templateBadgeVariant(
    type: AllocationType,
): 'info' | 'secondary' | 'default' {
    if (type === 'fixed') {
        return 'info';
    }

    if (type === 'percent') {
        return 'secondary';
    }

    return 'default';
}

function formatTemplateValue(template: AllocationTemplateItem): string {
    if (template.type === 'fixed') {
        return formatRupiah(template.value);
    }

    if (template.type === 'percent') {
        return `${formatBasisPoints(template.value)} gaji`;
    }

    return 'Sisa gaji';
}

// --- Template Dialog ---
const templateDialogOpen = ref(false);
const editingTemplate = ref<AllocationTemplateItem | null>(null);
const percentInput = ref('10');

const templateForm = useForm({
    name: '',
    type: 'fixed' as AllocationType,
    value: 0 as number | null,
    is_bill: false,
    sort_order: 1,
});

function openCreateTemplate(): void {
    editingTemplate.value = null;
    templateForm.reset();
    templateForm.clearErrors();
    templateForm.type = activeTemplates.value.some(
        (item) => item.type === 'remainder',
    )
        ? 'fixed'
        : 'remainder';
    templateForm.value = templateForm.type === 'fixed' ? 0 : 0;
    templateForm.sort_order = props.templates.length + 1;
    percentInput.value = '10';
    templateDialogOpen.value = true;
}

function openEditTemplate(template: AllocationTemplateItem): void {
    editingTemplate.value = template;
    templateForm.clearErrors();
    templateForm.name = template.name;
    templateForm.type = template.type;
    templateForm.value = template.type === 'fixed' ? template.value : 0;
    templateForm.is_bill = template.is_bill;
    templateForm.sort_order = template.sort_order;
    percentInput.value =
        template.type === 'percent'
            ? (template.value / 100).toString().replace('.', ',')
            : '10';
    templateDialogOpen.value = true;
}

function parsePercentToBasisPoints(raw: string): number {
    const normalized = raw.replace(',', '.').trim();
    const num = Number.parseFloat(normalized);

    if (!Number.isFinite(num) || num < 0) {
        return 0;
    }

    return Math.min(10000, Math.round(num * 100));
}

function submitTemplate(): void {
    const resolvedValue =
        templateForm.type === 'fixed'
            ? (templateForm.value ?? 0)
            : templateForm.type === 'percent'
              ? parsePercentToBasisPoints(percentInput.value)
              : 0;

    templateForm
        .transform((data) => ({
            ...data,
            value: resolvedValue,
        }))
        .submit(
            editingTemplate.value !== null
                ? updateTemplate(editingTemplate.value.id)
                : storeTemplate(),
            {
                preserveScroll: true,
                onSuccess: () => {
                    templateDialogOpen.value = false;
                },
            },
        );
}

const deactivateTemplateForm = useForm({});

function handleDeactivateTemplate(template: AllocationTemplateItem): void {
    deactivateTemplateForm.submit(deactivateTemplate(template.id), {
        preserveScroll: true,
    });
}

// --- Category Dialog ---
const categoryDialogOpen = ref(false);
const editingCategory = ref<CategoryItem | null>(null);
const categoryForm = useForm({
    template_id: 0,
    name: '',
});

function openCreateCategory(template: AllocationTemplateItem): void {
    editingCategory.value = null;
    categoryForm.reset();
    categoryForm.clearErrors();
    categoryForm.template_id = template.id;
    categoryDialogOpen.value = true;
}

function openEditCategory(category: CategoryItem): void {
    editingCategory.value = category;
    categoryForm.clearErrors();
    categoryForm.template_id = category.template_id;
    categoryForm.name = category.name;
    categoryDialogOpen.value = true;
}

function submitCategory(): void {
    categoryForm.submit(
        editingCategory.value !== null
            ? updateCategory(editingCategory.value.id)
            : storeCategory(),
        {
            preserveScroll: true,
            onSuccess: () => {
                categoryDialogOpen.value = false;
            },
        },
    );
}

const deactivateCategoryForm = useForm({});

function handleDeactivateCategory(category: CategoryItem): void {
    deactivateCategoryForm.submit(deactivateCategory(category.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-5 p-4 sm:p-6">
        <Head title="Template & Kategori" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="space-y-1">
                <h1
                    class="font-pixel text-2xl font-bold tracking-wide text-foreground"
                >
                    Template & Kategori
                </h1>
                <p class="text-sm text-muted-foreground">
                    Perubahan template hanya berlaku untuk periode gajian
                    berikutnya.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="templates.length === 0"
                    variant="accent"
                    :disabled="seedForm.processing"
                    @click="handleSeedDefaults"
                >
                    <Spinner v-if="seedForm.processing" />
                    Pakai 8 Pos Default
                </Button>
                <Button @click="openCreateTemplate">
                    <Plus class="size-4" :stroke-width="2.5" />
                    Tambah Pos
                </Button>
            </div>
        </div>

        <div
            v-if="deactivateTemplateForm.errors.template"
            class="border-2 border-border bg-destructive px-4 py-3 text-sm font-medium text-destructive-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
        >
            {{ deactivateTemplateForm.errors.template }}
        </div>

        <!-- Empty State -->
        <div
            v-if="templates.length === 0"
            class="pixel-card flex flex-col items-start gap-4 p-5 sm:p-6"
        >
            <div
                class="flex size-12 items-center justify-center rounded-none border-2 border-border bg-secondary text-secondary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
            >
                <Layers class="size-6" :stroke-width="2.25" />
            </div>
            <div class="space-y-1">
                <h2 class="font-pixel text-lg font-bold">
                    Belum ada pos alokasi
                </h2>
                <p class="max-w-md text-sm text-muted-foreground">
                    Isi cepat dengan 8 pos bawaan (Tabungan &amp; Invest,
                    Keinginan 10%, Sewa Kost, Listrik, AI Subscription,
                    Internet, Bensin, dan Kebutuhan Bulanan) lalu sesuaikan
                    kapan saja.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    size="lg"
                    :disabled="seedForm.processing"
                    @click="handleSeedDefaults"
                >
                    <Spinner v-if="seedForm.processing" />
                    Pakai 8 Pos Default
                </Button>
                <Button
                    variant="outline"
                    size="lg"
                    @click="openCreateTemplate"
                >
                    Tambah Manual
                </Button>
            </div>
        </div>

        <!-- Active Templates -->
        <div v-else class="flex flex-col gap-3">
            <div
                v-for="template in activeTemplates"
                :key="template.id"
                class="pixel-card-sm p-4"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="font-pixel text-base font-bold text-foreground"
                            >
                                {{ template.name }}
                            </h2>
                            <StatusBadge
                                :label="ALLOCATION_TYPE_LABELS[template.type]"
                                :variant="templateBadgeVariant(template.type)"
                            />
                            <StatusBadge
                                v-if="template.is_bill"
                                label="Tagihan"
                                variant="accent"
                            />
                        </div>
                        <p
                            class="font-mono text-base font-bold text-foreground tabular-nums"
                        >
                            {{ formatTemplateValue(template) }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="default"
                            @click="openCreateCategory(template)"
                        >
                            <Tag class="size-4" :stroke-width="2.25" />
                            Kategori
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            :aria-label="`Edit ${template.name}`"
                            @click="openEditTemplate(template)"
                        >
                            <Pencil class="size-4" :stroke-width="2.25" />
                        </Button>
                        <Button
                            variant="destructive"
                            size="icon"
                            :disabled="
                                template.type === 'remainder' ||
                                deactivateTemplateForm.processing
                            "
                            :title="
                                template.type === 'remainder'
                                    ? 'Pos sisa tidak dapat dinonaktifkan'
                                    : 'Nonaktifkan pos'
                            "
                            :aria-label="`Nonaktifkan ${template.name}`"
                            @click="handleDeactivateTemplate(template)"
                        >
                            <Power class="size-4" :stroke-width="2.25" />
                        </Button>
                    </div>
                </div>

                <!-- Categories -->
                <div
                    v-if="template.categories.length > 0"
                    class="mt-3 flex flex-wrap gap-2 border-t border-dashed border-border-subtle pt-3"
                >
                    <div
                        v-for="category in template.categories"
                        :key="category.id"
                        class="inline-flex min-h-11 items-center gap-1 border-2 border-border px-2.5 text-sm"
                        :class="
                            category.is_active
                                ? 'bg-muted text-foreground'
                                : 'border-border-subtle bg-card text-muted-foreground line-through'
                        "
                    >
                        <span>{{ category.name }}</span>
                        <button
                            v-if="category.is_active"
                            type="button"
                            class="ml-1 inline-flex size-8 items-center justify-center rounded-none hover:bg-card focus-visible:outline-2 focus-visible:outline-foreground"
                            :aria-label="`Edit kategori ${category.name}`"
                            @click="openEditCategory(category)"
                        >
                            <Pencil class="size-3.5" :stroke-width="2.25" />
                        </button>
                        <button
                            v-if="category.is_active"
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-none text-destructive-foreground hover:bg-destructive focus-visible:outline-2 focus-visible:outline-foreground"
                            :aria-label="`Nonaktifkan kategori ${category.name}`"
                            @click="handleDeactivateCategory(category)"
                        >
                            <Power class="size-3.5" :stroke-width="2.25" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Inactive Templates -->
            <div v-if="inactiveTemplates.length > 0" class="pt-2">
                <Button
                    variant="outline"
                    class="w-full sm:w-auto"
                    @click="showInactive = !showInactive"
                >
                    {{ showInactive ? 'Sembunyikan' : 'Tampilkan' }} Pos
                    Nonaktif ({{ inactiveTemplates.length }})
                </Button>

                <div
                    v-if="showInactive"
                    class="mt-3 flex flex-col gap-2 opacity-80"
                >
                    <div
                        v-for="template in inactiveTemplates"
                        :key="template.id"
                        class="flex items-center justify-between gap-3 border-2 border-dashed border-border-subtle bg-muted px-4 py-3 text-sm"
                    >
                        <div class="min-w-0">
                            <p class="font-medium line-through">
                                {{ template.name }}
                            </p>
                            <p
                                class="font-mono text-xs text-muted-foreground tabular-nums"
                            >
                                {{ ALLOCATION_TYPE_LABELS[template.type] }} ·
                                {{ formatTemplateValue(template) }}
                            </p>
                        </div>
                        <StatusBadge label="Nonaktif" variant="outline" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Template Dialog -->
        <Dialog v-model:open="templateDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle class="font-pixel text-lg">
                        {{
                            editingTemplate
                                ? 'Edit Pos Template'
                                : 'Tambah Pos Template'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Atur nama, tipe hitungan, dan apakah pos ini masuk
                        checklist tagihan/tabungan.
                    </DialogDescription>
                </DialogHeader>

                <form class="flex flex-col gap-4" @submit.prevent="submitTemplate">
                    <div class="grid gap-2">
                        <Label
                            for="template-name"
                            class="font-pixel text-xs uppercase"
                        >
                            Nama Pos
                        </Label>
                        <Input
                            id="template-name"
                            v-model="templateForm.name"
                            placeholder="Mis. Sewa Kost"
                            required
                        />
                        <InputError :message="templateForm.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="template-type"
                            class="font-pixel text-xs uppercase"
                        >
                            Tipe Alokasi
                        </Label>
                        <select
                            id="template-type"
                            v-model="templateForm.type"
                            class="min-h-11 w-full rounded-none border-2 border-input bg-card px-3 text-base text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground"
                        >
                            <option value="fixed">Tetap (Rupiah)</option>
                            <option value="percent">Persen dari Gaji</option>
                            <option value="remainder">Sisa Gaji</option>
                        </select>
                        <InputError :message="templateForm.errors.type" />
                    </div>

                    <div v-if="templateForm.type === 'fixed'" class="grid gap-2">
                        <Label
                            for="template-value"
                            class="font-pixel text-xs uppercase"
                        >
                            Nominal Tetap
                        </Label>
                        <RupiahInput
                            id="template-value"
                            v-model="templateForm.value"
                            :invalid="Boolean(templateForm.errors.value)"
                        />
                        <InputError :message="templateForm.errors.value" />
                    </div>

                    <div
                        v-else-if="templateForm.type === 'percent'"
                        class="grid gap-2"
                    >
                        <Label
                            for="template-percent"
                            class="font-pixel text-xs uppercase"
                        >
                            Persentase Gaji (%)
                        </Label>
                        <div class="flex items-stretch border-2 border-input bg-card">
                            <input
                                id="template-percent"
                                v-model="percentInput"
                                type="text"
                                inputmode="decimal"
                                placeholder="10"
                                class="min-h-11 min-w-0 flex-1 bg-transparent px-3 font-mono text-base font-bold tabular-nums outline-none"
                            />
                            <span
                                class="flex items-center border-l-2 border-border bg-muted px-3 font-mono text-sm font-bold"
                            >
                                %
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Disimpan dalam basis poin (10% = 1.000 bp) dan
                            dibulatkan ke bawah.
                        </p>
                        <InputError :message="templateForm.errors.value" />
                    </div>

                    <div
                        v-else
                        class="border-2 border-border bg-muted px-3 py-2.5 text-sm text-foreground"
                    >
                        Nilai otomatis = gaji dikurangi seluruh pos lain.
                    </div>

                    <Label
                        for="template-is-bill"
                        class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"
                    >
                        <Checkbox
                            id="template-is-bill"
                            v-model="templateForm.is_bill"
                        />
                        <span>Tampilkan di checklist tagihan &amp; tabungan</span>
                    </Label>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="templateDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="templateForm.processing"
                        >
                            <Spinner v-if="templateForm.processing" />
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Add/Edit Category Dialog -->
        <Dialog v-model:open="categoryDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle class="font-pixel text-lg">
                        {{
                            editingCategory
                                ? 'Edit Kategori'
                                : 'Tambah Kategori'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Kategori membantu mengelompokkan transaksi di dalam pos
                        alokasi.
                    </DialogDescription>
                </DialogHeader>

                <form class="flex flex-col gap-4" @submit.prevent="submitCategory">
                    <div class="grid gap-2">
                        <Label
                            for="category-name"
                            class="font-pixel text-xs uppercase"
                        >
                            Nama Kategori
                        </Label>
                        <Input
                            id="category-name"
                            v-model="categoryForm.name"
                            placeholder="Mis. Makan Siang"
                            required
                        />
                        <InputError :message="categoryForm.errors.name" />
                        <InputError
                            :message="categoryForm.errors.template_id"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="categoryDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="categoryForm.processing"
                        >
                            <Spinner v-if="categoryForm.processing" />
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
