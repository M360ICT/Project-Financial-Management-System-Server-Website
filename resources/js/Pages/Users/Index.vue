<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SummaryStrip from '@/Components/SummaryStrip.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: '' }),
    },
    roles: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({ total: 0, active: 0, accountants: 0 }),
    },
});

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');
const showModal = ref(false);
const editingUser = ref(null);

const summaryItems = computed(() => [
    { label: 'Total Users', value: String(props.summary.total ?? 0) },
    { label: 'Active Accounts', value: String(props.summary.active ?? 0) },
    { label: 'Accountants', value: String(props.summary.accountants ?? 0) },
]);

const form = useForm({
    name: '',
    email: '',
    role: 'accountant',
    designation: '',
    password: '',
    password_confirmation: '',
    is_active: true,
});

const openCreate = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'accountant';
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (u) => {
    editingUser.value = u;
    form.clearErrors();
    form.name = u.name;
    form.email = u.email;
    form.role = u.role;
    form.designation = u.designation || '';
    form.password = '';
    form.password_confirmation = '';
    form.is_active = Boolean(u.is_active);
    showModal.value = true;
};

const submitForm = () => {
    if (editingUser.value) {
        form.patch(`/users/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
    } else {
        form.post('/users', {
            preserveScroll: true,
            onSuccess: () => (showModal.value = false),
        });
    }
};

const toggleActive = (u) => {
    router.post(`/users/${u.id}/toggle-active`, {}, { preserveScroll: true });
};

const applyFilters = () => {
    router.get(
        '/users',
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    search.value = '';
    roleFilter.value = '';
    applyFilters();
};
</script>

<template>
    <AppLayout title="User Management">
        <Head title="User Management" />

        <div class="space-y-4">
            <PageHeader
                title="User & Role Management"
                subtitle="Create, update, and manage portal access for Admin and Accountant users."
            >
                <template #actions>
                    <button type="button" @click="openCreate" class="erp-btn-primary">
                        + New User
                    </button>
                </template>
            </PageHeader>

            <SummaryStrip :items="summaryItems" />

            <!-- Search & Role Filter -->
            <div class="erp-panel flex flex-wrap items-center gap-2.5 p-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search name, email, or designation..."
                    class="erp-input min-w-[220px] flex-1"
                    @keyup.enter="applyFilters"
                />

                <select v-model="roleFilter" class="erp-select" @change="applyFilters">
                    <option value="">All Roles</option>
                    <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                </select>

                <button type="button" @click="applyFilters" class="erp-btn-primary">Apply</button>
                <button v-if="search || roleFilter" type="button" @click="resetFilters" class="erp-btn-secondary">Reset</button>
            </div>

            <!-- Users Table -->
            <div class="erp-panel overflow-hidden">
                <EmptyState
                    v-if="!users.data || users.data.length === 0"
                    title="No users found"
                    description="Try adjusting your search or role filter."
                />

                <div v-else class="overflow-x-auto">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th class="erp-th">User</th>
                                <th class="erp-th">Role</th>
                                <th class="erp-th">Designation</th>
                                <th class="erp-th">Status</th>
                                <th class="erp-th">Created</th>
                                <th class="erp-th !text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="u in users.data" :key="u.id">
                                <td class="erp-td">
                                    <p class="font-medium text-[var(--erp-text-primary)]">{{ u.name }}</p>
                                    <p class="text-[12px] text-[var(--erp-text-muted)]">{{ u.email }}</p>
                                </td>
                                <td class="erp-td">
                                    <StatusBadge :status="u.role" :label="u.role_label" size="xs" />
                                </td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-secondary)]">
                                    {{ u.designation || '—' }}
                                </td>
                                <td class="erp-td">
                                    <StatusBadge
                                        :status="u.is_active ? 'active' : 'inactive'"
                                        :label="u.is_active ? 'Active' : 'Inactive'"
                                        size="xs"
                                    />
                                </td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-muted)]">{{ u.created_at || '—' }}</td>
                                <td class="erp-td text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEdit(u)" class="erp-btn-secondary erp-btn-compact">
                                            Edit
                                        </button>
                                        <button
                                            v-if="!u.is_self"
                                            type="button"
                                            @click="toggleActive(u)"
                                            class="erp-btn-secondary erp-btn-compact"
                                        >
                                            {{ u.is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="users" />
            </div>
        </div>

        <!-- Create / Edit User Modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            @click.self="showModal = false"
        >
            <div class="erp-modal max-h-[90vh] w-full max-w-lg overflow-y-auto p-6">
                <div class="flex items-center justify-between border-b border-[var(--erp-border)] pb-3">
                    <h2 class="text-[16px] font-semibold text-[var(--erp-text-primary)]">
                        {{ editingUser ? `Edit User: ${editingUser.name}` : 'Create New User' }}
                    </h2>
                    <button type="button" @click="showModal = false" class="text-[var(--erp-text-muted)] hover:text-[var(--erp-text-primary)]">
                        &times;
                    </button>
                </div>

                <form class="mt-4 space-y-3.5" @submit.prevent="submitForm">
                    <div>
                        <label class="erp-label">Full Name</label>
                        <input v-model="form.name" type="text" class="erp-input w-full" required />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="erp-label">Email Address</label>
                        <input v-model="form.email" type="email" class="erp-input w-full" required />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="erp-label">Role</label>
                            <select v-model="form.role" class="erp-select w-full" required>
                                <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                            </select>
                            <p v-if="form.errors.role" class="mt-1 text-xs text-rose-600">{{ form.errors.role }}</p>
                        </div>

                        <div>
                            <label class="erp-label">Designation (Optional)</label>
                            <input v-model="form.designation" type="text" class="erp-input w-full" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="erp-label">
                                {{ editingUser ? 'New Password (Optional)' : 'Password' }}
                            </label>
                            <input
                                v-model="form.password"
                                type="password"
                                :required="!editingUser"
                                class="erp-input w-full"
                            />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label class="erp-label">Confirm Password</label>
                            <input
                                v-model="form.password_confirmation"
                                type="password"
                                :required="!editingUser || Boolean(form.password)"
                                class="erp-input w-full"
                            />
                        </div>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 text-[13px] text-[var(--erp-text-secondary)]">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300" />
                        <span>Active account (can sign in)</span>
                    </label>
                    <p v-if="form.errors.is_active" class="text-xs text-rose-600">{{ form.errors.is_active }}</p>

                    <div class="flex justify-end gap-2 border-t border-[var(--erp-border)] pt-4">
                        <button type="button" @click="showModal = false" class="erp-btn-secondary">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="erp-btn-primary">
                            {{ editingUser ? 'Save Changes' : 'Create User' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
