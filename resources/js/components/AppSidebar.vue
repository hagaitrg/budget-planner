<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarRange,
    Layers,
    LayoutGrid,
    ReceiptText,
    Scale,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as balanceChecksIndex } from '@/routes/balance-checks';
import { index as periodsIndex } from '@/routes/periods';
import { index as templatesIndex } from '@/routes/templates';
import { index as transactionsIndex } from '@/routes/transactions';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Transaksi',
        href: transactionsIndex(),
        icon: ReceiptText,
    },
    {
        title: 'Cek Saldo',
        href: balanceChecksIndex(),
        icon: Scale,
    },
    {
        title: 'Template',
        href: templatesIndex(),
        icon: Layers,
    },
    {
        title: 'Periode',
        href: periodsIndex(),
        icon: CalendarRange,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
