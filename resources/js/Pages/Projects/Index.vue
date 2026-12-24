<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    projects: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '' }),
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    currencyDefault: {
        type: String,
        default: 'BDT',
    },
    can: {
        type: Object,
        default: () => ({ create: false }),
    },
});

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const showCreateModal = ref(false);

const applyFilters = () => {
    router.get(
        '/projects',
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    applyFilters();
};

let searchTimeout = null;
watch(search, () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
});

const createForm = useForm({
    code: '',
    name: '',
    client_name: '',
    description: '',
    allocated_budget: '',
    currency: props.currencyDefault || 'BDT',
    status: 'active',
    start_date: '',
    end_date: '',
});

const submitCreate = () => {
    createForm.post('/projects', {
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};
</script>

<template>
    <AppLayout title="Projects">
        <Head title="Projects" />

        <div class="space-y-4">
            <PageHeader
                title="Projects"
                :subtitle="can.create ? 'Create, monitor, and manage project budgets and accountant assignments.' : 'Showing projects actively assigned to your account.'"
            >
                <template #actions>
                    <button
                        v-if="can.create"
                        type="button"
                        @click="showCreateModal = true"
                        class="erp-btn-primary"
                    >
                        + New Project
                    </button>
                </template>
            </PageHeader>

            <!-- Search & Filter Bar -->
            <form @submit.prevent="applyFilters" class="erp-panel grid grid-cols-1 gap-2.5 p-3 sm:grid-cols-12">
                <div class="sm:col-span-6">
                    <label for="project-search" class="sr-only">Search projects</label>
                    <input
                        id="project-search"
                        v-model="search"
                        type="search"
                        placeholder="Search by project code, name, or client..."
                        class="erp-input w-full"
                    />
                </div>
                <div class="sm:col-span-4">
                    <label for="project-status" class="sr-only">Filter by status</label>
                    <select
                        id="project-status"
                        v-model="statusFilter"
                        @change="applyFilters"
                        class="erp-select w-full"
                    >
                        <option value="">All Statuses</option>
                        <option v-for="item in statuses" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <button
                        type="button"
                        @click="resetFilters"
                        class="erp-btn-secondary w-full"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <!-- Projects Table -->
            <section class="erp-panel overflow-hidden">
                <div v-if="!projects.data || projects.data.length === 0" class="p-5">
                    <EmptyState
                        title="No matching projects"
                        description="Try adjusting your search query or status filter."
                    />
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th class="erp-th">Project</th>
                                <th class="erp-th">Status</th>
                                <th class="erp-th">Assigned Accountants</th>
                                <th class="erp-th !text-right">Budget</th>
                                <th class="erp-th !text-right">Disbursed</th>
                                <th class="erp-th !text-right">Expensed</th>
                                <th class="erp-th !text-right">Remaining</th>
                                <th class="erp-th !text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="project in projects.data" :key="project.id">
                                <td class="erp-td align-top">
                                    <Link
                                        :href="`/projects/${project.id}`"
                                        class="font-semibold text-[var(--erp-primary)] hover:underline"
                                    >
                                        {{ project.code }}
                                    </Link>
                                    <p class="mt-0.5 font-medium text-[var(--erp-text-primary)]">{{ project.name }}</p>
                                    <p v-if="project.client_name" class="text-[11px] text-[var(--erp-text-muted)]">
                                        {{ project.client_name }}
                                    </p>
                                </td>
                                <td class="erp-td align-top">
                                    <StatusBadge :status="project.status" :label="project.status_label" size="xs" />
                                </td>
                                <td class="erp-td align-top">
                                    <div v-if="project.active_accountants && project.active_accountants.length > 0" class="flex flex-wrap gap-1">
                                        <span
                                            v-for="acct in project.active_accountants"
                                            :key="acct.assignment_id"
                                            class="inline-flex items-center gap-1 rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface-subtle)] px-2 py-0.5 text-[11px] text-[var(--erp-text-secondary)]"
                                        >
                                            <span class="font-medium text-[var(--erp-text-primary)]">{{ acct.name }}</span>
                                            <span>({{ acct.assignment_role_label }})</span>
                                        </span>
                                    </div>
                                    <span v-else class="text-[12px] text-[var(--erp-text-muted)]">Unassigned</span>
                                </td>
                                <td class="erp-td text-right align-top font-medium tabular-nums">
                                    {{ formatCurrency(project.allocated_budget, project.currency) }}
                                </td>
                                <td class="erp-td text-right align-top tabular-nums text-[var(--erp-text-secondary)]">
                                    {{ formatCurrency(project.metrics?.total_disbursed, project.currency) }}
                                </td>
                                <td class="erp-td text-right align-top tabular-nums text-[var(--erp-text-secondary)]">
                                    {{ formatCurrency(project.metrics?.total_expensed, project.currency) }}
                                </td>
                                <td class="erp-td text-right align-top font-semibold tabular-nums text-[#216B43]">
                                    {{ formatCurrency(project.metrics?.remaining_balance, project.currency) }}
                                </td>
                                <td class="erp-td text-right align-top">
                                    <Link
                                        :href="`/projects/${project.id}`"
                                        class="erp-btn-secondary erp-btn-compact"
                                    >
                                        Open
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="projects" />
            </section>
        </div>

        <!-- Admin Create Project Modal -->
        <div
            v-if="can.create && showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-project-title"
        >
            <div class="erp-modal max-h-[90vh] w-full max-w-2xl overflow-y-auto p-6">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h2 id="create-project-title" class="text-lg font-semibold text-slate-900">
                            Create New Project
                        </h2>
                        <p class="text-xs text-slate-500">
                            Register a new project workspace and initial allocated budget.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateModal = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close modal"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new-code" class="block text-xs font-semibold text-slate-700">
                                Project Code *
                            </label>
                            <input
                                id="new-code"
                                v-model="createForm.code"
                                type="text"
                                required
                                placeholder="PRJ-2026-004"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.code" class="mt-1 text-xs text-rose-600">{{ createForm.errors.code }}</p>
                        </div>

                        <div>
                            <label for="new-status" class="block text-xs font-semibold text-slate-700">
                                Initial Status
                            </label>
                            <select
                                id="new-status"
                                v-model="createForm.status"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            >
                                <option v-for="item in statuses" :key="item.value" :value="item.value">
                                    {{ item.label }}
                                </option>
                            </select>
                            <p v-if="createForm.errors.status" class="mt-1 text-xs text-rose-600">{{ createForm.errors.status }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="new-name" class="block text-xs font-semibold text-slate-700">
                            Project Name *
                        </label>
                        <input
                            id="new-name"
                            v-model="createForm.name"
                            type="text"
                            required
                            placeholder="Regional Grid Modernization"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        />
                        <p v-if="createForm.errors.name" class="mt-1 text-xs text-rose-600">{{ createForm.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-1">
                            <label for="new-budget" class="block text-xs font-semibold text-slate-700">
                                Allocated Budget *
                            </label>
                            <input
                                id="new-budget"
                                v-model="createForm.allocated_budget"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                placeholder="100000.00"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.allocated_budget" class="mt-1 text-xs text-rose-600">{{ createForm.errors.allocated_budget }}</p>
                        </div>

                        <div>
                            <label for="new-currency" class="block text-xs font-semibold text-slate-700">
                                Currency (3-letter)
                            </label>
                            <input
                                id="new-currency"
                                v-model="createForm.currency"
                                type="text"
                                maxlength="3"
                                placeholder="USD"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.currency" class="mt-1 text-xs text-rose-600">{{ createForm.errors.currency }}</p>
                        </div>

                        <div>
                            <label for="new-client" class="block text-xs font-semibold text-slate-700">
                                Client / Sponsor
                            </label>
                            <input
                                id="new-client"
                                v-model="createForm.client_name"
                                type="text"
                                placeholder="Municipal Authority"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.client_name" class="mt-1 text-xs text-rose-600">{{ createForm.errors.client_name }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new-start" class="block text-xs font-semibold text-slate-700">
                                Start Date
                            </label>
                            <input
                                id="new-start"
                                v-model="createForm.start_date"
                                type="date"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.start_date" class="mt-1 text-xs text-rose-600">{{ createForm.errors.start_date }}</p>
                        </div>
                        <div>
                            <label for="new-end" class="block text-xs font-semibold text-slate-700">
                                End Date
                            </label>
                            <input
                                id="new-end"
                                v-model="createForm.end_date"
                                type="date"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="createForm.errors.end_date" class="mt-1 text-xs text-rose-600">{{ createForm.errors.end_date }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="new-description" class="block text-xs font-semibold text-slate-700">
                            Description
                        </label>
                        <textarea
                            id="new-description"
                            v-model="createForm.description"
                            rows="3"
                            placeholder="Scope, objectives, and financial governance notes..."
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        ></textarea>
                        <p v-if="createForm.errors.description" class="mt-1 text-xs text-rose-600">{{ createForm.errors.description }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                        >
                            {{ createForm.processing ? 'Creating...' : 'Create Project' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
