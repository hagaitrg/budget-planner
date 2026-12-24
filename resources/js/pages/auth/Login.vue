<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Masuk ke akun',
        description: 'Catat uang gajian dalam hitungan detik',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div class="flex flex-col gap-5">
        <div
            v-if="status"
            class="border-2 border-border bg-primary px-3 py-2 text-sm font-medium text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)]"
        >
            {{ status }}
        </div>

        <PasskeyVerify />

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-4">
                <div class="grid gap-2">
                    <Label for="email" class="font-pixel text-xs tracking-wide uppercase">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="email@contoh.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <Label for="password" class="font-pixel text-xs tracking-wide uppercase">Password</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="inline-flex min-h-8 items-center text-xs text-muted-foreground hover:text-foreground"
                            :tabindex="5"
                        >
                            Lupa password?
                        </TextLink>
                    </div>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label
                        for="remember"
                        class="flex min-h-11 cursor-pointer items-center gap-3 text-sm"
                    >
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Ingat saya</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    Masuk
                </Button>
            </div>

            <div class="border-t border-dashed border-border-subtle pt-4 text-center text-sm text-muted-foreground">
                Belum punya akun?
                <TextLink :href="register()" :tabindex="5" class="font-semibold text-foreground">
                    Daftar
                </TextLink>
            </div>
        </Form>
    </div>
</template>
