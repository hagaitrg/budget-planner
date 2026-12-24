<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { login } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-background p-4 sm:p-6 md:p-10"
    >
        <div class="w-full max-w-md">
            <div class="pixel-card overflow-hidden">
                <div class="h-2.5 w-full border-b-2 border-border bg-primary" />
                <div class="flex flex-col gap-6 p-5 sm:p-7">
                    <div class="flex flex-col gap-4">
                        <Link
                            :href="login()"
                            class="inline-flex w-fit items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground"
                        >
                            <span
                                class="flex size-10 items-center justify-center rounded-none border-2 border-border bg-primary text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
                            >
                                <AppLogoIcon class="size-6" />
                            </span>
                            <span
                                class="font-pixel text-base font-bold tracking-wide text-foreground"
                            >
                                Payday Budget
                            </span>
                        </Link>
                        <div class="space-y-1">
                            <h1
                                class="font-pixel text-xl font-bold tracking-wide text-foreground sm:text-2xl"
                            >
                                {{ title }}
                            </h1>
                            <p
                                v-if="description"
                                class="text-sm text-muted-foreground"
                            >
                                {{ description }}
                            </p>
                        </div>
                    </div>
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
