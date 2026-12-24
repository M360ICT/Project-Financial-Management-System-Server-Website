<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    assignedProjects: {
        type: Array,
        default: () => [],
    },
});

const profileForm = useForm({
    name: props.profile.name || '',
    phone: props.profile.phone || '',
    designation: props.profile.designation || '',
});

const submitProfile = () => {
    profileForm.patch('/profile', {
        preserveScroll: true,
    });
};

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submitPassword = () => {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};
</script>

<template>
    <AppLayout title="Profile">
        <Head title="User Profile" />

        <div class="space-y-6">
            <!-- Profile Header Card -->
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-900 text-sm font-bold text-white">
                            {{ (profile.name || 'U').slice(0, 2).toUpperCase() }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl font-semibold text-slate-900">{{ profile.name }}</h1>
                                <StatusBadge :status="profile.role" :label="profile.role_label" />
                                <StatusBadge
                                    :status="profile.is_active ? 'active' : 'inactive'"
                                    :label="profile.is_active ? 'Active Account' : 'Inactive'"
                                />
                            </div>
                            <p class="mt-0.5 text-sm text-slate-500">
                                {{ profile.email }}
                                <span v-if="profile.designation"> &middot; {{ profile.designation }}</span>
                            </p>
                        </div>
                    </div>

                    <p v-if="profile.created_at" class="text-xs text-slate-500">
                        Member since <span class="font-medium text-slate-700">{{ profile.created_at }}</span>
                    </p>
                </div>
            </section>

            <!-- Profile Details & Password Forms -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Editable Profile Form -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-sm font-semibold text-slate-900">Profile Details</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Update your display name, contact number, and organizational designation.
                    </p>

                    <form @submit.prevent="submitProfile" class="mt-5 space-y-4">
                        <div>
                            <label for="profile-name" class="block text-xs font-semibold text-slate-700">Full Name *</label>
                            <input
                                id="profile-name"
                                v-model="profileForm.name"
                                type="text"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="profileForm.errors.name" class="mt-1 text-xs text-rose-600">
                                {{ profileForm.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label for="profile-phone" class="block text-xs font-semibold text-slate-700">Phone Number</label>
                            <input
                                id="profile-phone"
                                v-model="profileForm.phone"
                                type="text"
                                placeholder="+1 (555) 010-2000"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="profileForm.errors.phone" class="mt-1 text-xs text-rose-600">
                                {{ profileForm.errors.phone }}
                            </p>
                        </div>

                        <div>
                            <label for="profile-designation" class="block text-xs font-semibold text-slate-700">Designation</label>
                            <input
                                id="profile-designation"
                                v-model="profileForm.designation"
                                type="text"
                                placeholder="Senior Project Accountant"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="profileForm.errors.designation" class="mt-1 text-xs text-rose-600">
                                {{ profileForm.errors.designation }}
                            </p>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="profileForm.processing"
                                class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                            >
                                {{ profileForm.processing ? 'Saving...' : 'Save Profile' }}
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Password Update Form -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-sm font-semibold text-slate-900">Change Password</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Keep your account secure with a strong password. All passwords are stored using bcrypt hashing.
                    </p>

                    <form @submit.prevent="submitPassword" class="mt-5 space-y-4">
                        <div>
                            <label for="current-password" class="block text-xs font-semibold text-slate-700">
                                Current Password *
                            </label>
                            <input
                                id="current-password"
                                v-model="passwordForm.current_password"
                                type="password"
                                autocomplete="current-password"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-rose-600">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div>
                            <label for="new-password" class="block text-xs font-semibold text-slate-700">
                                New Password *
                            </label>
                            <input
                                id="new-password"
                                v-model="passwordForm.password"
                                type="password"
                                autocomplete="new-password"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-rose-600">
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label for="confirm-password" class="block text-xs font-semibold text-slate-700">
                                Confirm New Password *
                            </label>
                            <input
                                id="confirm-password"
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="rounded-xl border border-slate-900 bg-white px-4 py-2 text-xs font-semibold text-slate-900 transition hover:bg-slate-900 hover:text-white disabled:opacity-60"
                            >
                                {{ passwordForm.processing ? 'Updating...' : 'Update Password' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- Assigned Projects / Access Scope -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">
                        {{ profile.role === 'admin' ? 'Portal Access Scope' : 'Assigned Projects' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{
                            profile.role === 'admin'
                                ? 'Administrators hold global oversight across all projects and financial records.'
                                : 'Active project assignments determining your isolated portal scope.'
                        }}
                    </p>
                </div>

                <div v-if="profile.role === 'admin'" class="p-6">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                        Your <strong class="font-semibold text-slate-900">Admin</strong> role provides unrestricted access to all projects, accountant assignments, financial workflows, and the global audit trail.
                        <Link href="/projects" class="ml-1 font-semibold text-slate-900 underline">
                            Browse all projects &rarr;
                        </Link>
                    </div>
                </div>

                <div v-else-if="assignedProjects.length === 0" class="p-6">
                    <EmptyState
                        title="No active project assignments"
                        description="Contact an administrator to be assigned to one or more projects."
                    />
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Project</th>
                                <th class="px-4 py-3">Assignment Role</th>
                                <th class="px-4 py-3">Project Status</th>
                                <th class="px-5 py-3 text-right">Allocated Budget</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="proj in assignedProjects" :key="proj.id">
                                <td class="px-5 py-3.5">
                                    <Link :href="`/projects/${proj.id}`" class="font-semibold text-slate-900 hover:underline">
                                        {{ proj.code }}
                                    </Link>
                                    <p class="text-xs text-slate-600">{{ proj.name }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <StatusBadge
                                        v-if="proj.assignment_role"
                                        :status="proj.assignment_role"
                                    />
                                </td>
                                <td class="px-4 py-3.5">
                                    <StatusBadge :status="proj.status" :label="proj.status_label" />
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums">
                                    {{ formatCurrency(proj.allocated_budget, proj.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
