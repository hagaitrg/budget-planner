<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Layers,
    LayoutGrid,
    Plus,
    ReceiptText,
    Scale,
} from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import { index as balanceChecksIndex } from '@/routes/balance-checks';
import { create as periodsCreate } from '@/routes/periods';
import { index as templatesIndex } from '@/routes/templates';
import { index as transactionsIndex } from '@/routes/transactions';

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <nav
        aria-label="Navigasi utama mobile"
        class="fixed inset-x-0 bottom-0 z-40 grid min-h-16 grid-cols-5 border-t-2 border-border bg-card md:hidden"
    >
        <Link
            :href="dashboard()"
            class="flex min-h-11 flex-col items-center justify-center gap-0.5 px-1 py-2 text-[11px] font-semibold transition-colors"
            :class="
                isCurrentUrl(dashboard())
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
            "
        >
            <LayoutGrid class="size-5" :stroke-width="2.25" />
            <span class="font-pixel leading-none">Beranda</span>
        </Link>

        <Link
            :href="transactionsIndex()"
            class="flex min-h-11 flex-col items-center justify-center gap-0.5 px-1 py-2 text-[11px] font-semibold transition-colors"
            :class="
                isCurrentUrl(transactionsIndex())
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
            "
        >
            <ReceiptText class="size-5" :stroke-width="2.25" />
            <span class="font-pixel leading-none">Catat</span>
        </Link>

        <Link
            :href="periodsCreate()"
            class="flex min-h-11 flex-col items-center justify-center px-1 py-1.5"
        >
            <span
                class="flex size-11 items-center justify-center rounded-none border-2 border-border bg-accent text-accent-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none"
            >
                <Plus class="size-5" :stroke-width="2.75" />
            </span>
            <span class="sr-only">Mulai Gajian</span>
        </Link>

        <Link
            :href="balanceChecksIndex()"
            class="flex min-h-11 flex-col items-center justify-center gap-0.5 px-1 py-2 text-[11px] font-semibold transition-colors"
            :class="
                isCurrentUrl(balanceChecksIndex())
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
            "
        >
            <Scale class="size-5" :stroke-width="2.25" />
            <span class="font-pixel leading-none">Saldo</span>
        </Link>

        <Link
            :href="templatesIndex()"
            class="flex min-h-11 flex-col items-center justify-center gap-0.5 px-1 py-2 text-[11px] font-semibold transition-colors"
            :class="
                isCurrentUrl(templatesIndex())
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
            "
        >
            <Layers class="size-5" :stroke-width="2.25" />
            <span class="font-pixel leading-none">Pos</span>
        </Link>
    </nav>
</template>
