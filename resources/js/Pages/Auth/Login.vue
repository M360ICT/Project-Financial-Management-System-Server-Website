<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign In" />

        <div class="mb-5">
            <h2 class="text-[18px] font-semibold text-[var(--erp-text-primary)]">Sign in to your account</h2>
            <p class="mt-1 text-[13px] text-[var(--erp-text-secondary)]">
                Enter your authorized credentials to continue.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="email" class="erp-label">
                    Email address
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    placeholder="name@company.com"
                    class="erp-input w-full"
                    :class="{ '!border-rose-500': form.errors.email }"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-600">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <label for="password" class="erp-label">
                    Password
                </label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                    placeholder="Enter your password"
                    class="erp-input w-full"
                    :class="{ '!border-rose-500': form.errors.password }"
                />
                <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-600">
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] text-[var(--erp-text-secondary)]">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-[var(--erp-primary)]"
                    />
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="erp-btn-primary w-full"
            >
                <span v-if="form.processing">Signing in...</span>
                <span v-else>Sign in</span>
            </button>
        </form>
    </GuestLayout>
</template>
