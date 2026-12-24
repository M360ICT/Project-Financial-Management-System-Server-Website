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

const fillCredentials = (email) => {
    form.email = email;
    form.password = 'Password@123';
    form.clearErrors();
};
</script>

<template>
    <GuestLayout>
        <Head title="Sign In" />

        <div class="mb-6">
            <h2 class="text-lg font-semibold text-slate-900">Sign in to your account</h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter your portal credentials to continue as an Admin or Accountant.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4" novalidate>
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">
                    Email address
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    placeholder="name@pfms.test"
                    class="erp-input w-full"
                    :class="{ '!border-rose-500': form.errors.email }"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-600">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">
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
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20"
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

        <div class="mt-5 rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface-subtle)] p-3">
            <p class="text-[12px] font-medium text-[var(--erp-text-secondary)]">
                Seeded Portal Accounts (after database seeding)
            </p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <button
                    type="button"
                    @click="fillCredentials('admin@pfms.test')"
                    class="erp-btn-secondary erp-btn-compact"
                >
                    Admin Demo
                </button>
                <button
                    type="button"
                    @click="fillCredentials('accountant.one@pfms.test')"
                    class="erp-btn-secondary erp-btn-compact"
                >
                    Accountant 1
                </button>
                <button
                    type="button"
                    @click="fillCredentials('accountant.two@pfms.test')"
                    class="erp-btn-secondary erp-btn-compact"
                >
                    Accountant 2
                </button>
            </div>
        </div>
    </GuestLayout>
</template>
