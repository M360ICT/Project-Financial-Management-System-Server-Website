<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DisbursementFormModal from '@/Components/DisbursementFormModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ExpenseFormModal from '@/Components/ExpenseFormModal.vue';
import RequisitionDetailModal from '@/Components/RequisitionDetailModal.vue';
import RequisitionFormModal from '@/Components/RequisitionFormModal.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatBytes, formatCurrency } from '@/utils/formatters';

const props = defineProps({
    project: {
        type: Object,
        required: true,
    },
    metrics: {
        type: Object,
        required: true,
    },
    assignments: {
        type: Array,
        default: () => [],
    },
    availableAccountants: {
        type: Array,
        default: () => [],
    },
    assignmentRoles: {
        type: Array,
        default: () => [],
    },
    projectStatuses: {
        type: Array,
        default: () => [],
    },
    paymentMethods: {
        type: Array,
        default: () => [],
    },
    returnMethods: {
        type: Array,
        default: () => [],
    },
    requisitions: {
        type: Array,
        default: () => [],
    },
    disbursements: {
        type: Array,
        default: () => [],
    },
    expenses: {
        type: Array,
        default: () => [],
    },
    additionalFundRequests: {
        type: Array,
        default: () => [],
    },
    fundReturns: {
        type: Array,
        default: () => [],
    },
    settlement: {
        type: Object,
        default: null,
    },
    auditLogs: {
        type: Array,
        default: () => [],
    },
    attachmentConfig: {
        type: Object,
        default: () => ({ max_kb: 10240, allowed_mimes: ['pdf', 'jpg', 'jpeg', 'png', 'webp'] }),
    },
    can: {
        type: Object,
        default: () => ({ update: false, manageAssignments: false, uploadAttachment: false }),
    },
});

const showEditModal = ref(false);
const activeTab = ref('requisitions');
const uploadingExpenseId = ref(null);
const showRequisitionForm = ref(false);
const editingRequisition = ref(null);
const activeRequisition = ref(null);
const showDisbursementForm = ref(false);
const showExpenseForm = ref(false);
const editingExpense = ref(null);
const showAdditionalFundForm = ref(false);
const showFundReturnForm = ref(false);

const openNewExpense = () => {
    editingExpense.value = null;
    showExpenseForm.value = true;
};

const openResubmitExpense = (expense) => {
    editingExpense.value = expense;
    showExpenseForm.value = true;
};

const verifyExpense = (expenseId, status) => {
    router.post(`/expenses/${expenseId}/verify`, { status }, { preserveScroll: true });
};

const confirmDisbursementReceipt = (disbursementId) => {
    router.post(`/disbursements/${disbursementId}/confirm-received`, {}, { preserveScroll: true });
};

const additionalFundForm = useForm({
    requested_amount: '',
    justification: '',
});

const submitAdditionalFund = () => {
    additionalFundForm.post(`/projects/${props.project.id}/additional-funds`, {
        preserveScroll: true,
        onSuccess: () => {
            additionalFundForm.reset();
            showAdditionalFundForm.value = false;
        },
    });
};

const reviewAdditionalFund = (id, decision, requestedAmount) => {
    router.post(
        `/additional-funds/${id}/review`,
        {
            decision,
            approved_amount: decision === 'approved' ? requestedAmount : undefined,
            review_notes: decision === 'rejected' ? 'Rejected by Admin.' : undefined,
        },
        { preserveScroll: true }
    );
};

const fundReturnForm = useForm({
    amount: '',
    return_method: 'cash',
    reference_number: '',
    reason: '',
    returned_at: new Date().toISOString().slice(0, 10),
    attachment: null,
});

const submitFundReturn = () => {
    fundReturnForm.post(`/projects/${props.project.id}/returns`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            fundReturnForm.reset();
            showFundReturnForm.value = false;
        },
    });
};

const reviewFundReturn = (id, status) => {
    router.post(`/returns/${id}/review`, { status }, { preserveScroll: true });
};

const settlementForm = useForm({
    closing_notes: '',
    close_project: false,
});

const submitSettlement = (closeProject = false) => {
    settlementForm.close_project = closeProject;
    settlementForm.post(`/projects/${props.project.id}/settlement`, {
        preserveScroll: true,
    });
};

const openNewRequisitionModal = () => {
    editingRequisition.value = null;
    showRequisitionForm.value = true;
};

const openEditRequisitionModal = (req) => {
    activeRequisition.value = null;
    editingRequisition.value = req;
    showRequisitionForm.value = true;
};

const editForm = useForm({
    code: props.project.code,
    name: props.project.name,
    client_name: props.project.client_name || '',
    description: props.project.description || '',
    allocated_budget: props.project.allocated_budget,
    currency: props.project.currency || 'USD',
    status: props.project.status,
    start_date: props.project.start_date || '',
    end_date: props.project.end_date || '',
});

const openEditModal = () => {
    editForm.code = props.project.code;
    editForm.name = props.project.name;
    editForm.client_name = props.project.client_name || '';
    editForm.description = props.project.description || '';
    editForm.allocated_budget = props.project.allocated_budget;
    editForm.currency = props.project.currency || 'USD';
    editForm.status = props.project.status;
    editForm.start_date = props.project.start_date || '';
    editForm.end_date = props.project.end_date || '';
    editForm.clearErrors();
    showEditModal.value = true;
};

const submitUpdate = () => {
    editForm.patch(`/projects/${props.project.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

const assignForm = useForm({
    user_id: props.availableAccountants?.[0]?.id || '',
    assignment_role: props.assignmentRoles?.[0]?.value || 'accountant',
});

const submitAssignment = () => {
    assignForm.post(`/projects/${props.project.id}/assignments`, {
        preserveScroll: true,
    });
};

const revokeAssignment = (assignmentId) => {
    router.delete(`/projects/${props.project.id}/assignments/${assignmentId}`, {
        preserveScroll: true,
    });
};

const attachmentForm = useForm({
    file: null,
});

const startUploadFor = (expenseId) => {
    uploadingExpenseId.value = expenseId;
    attachmentForm.reset();
    attachmentForm.clearErrors();
};

const onFileChange = (event) => {
    attachmentForm.file = event.target.files?.[0] || null;
};

const submitAttachment = (expenseId) => {
    attachmentForm.post(`/projects/${props.project.id}/expenses/${expenseId}/attachments`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            attachmentForm.reset();
            uploadingExpenseId.value = null;
        },
    });
};

const activeAssignmentsCount = computed(() => props.assignments.filter((a) => a.is_active).length);

const tabs = computed(() => [
    { id: 'requisitions', label: 'Requisitions', count: props.requisitions.length },
    { id: 'disbursements', label: 'Disbursements', count: props.disbursements.length },
    { id: 'expenses', label: 'Expenses & Receipts', count: props.expenses.length },
    { id: 'additional', label: 'Additional Funds', count: props.additionalFundRequests.length },
    { id: 'returns', label: 'Fund Returns', count: props.fundReturns.length },
    { id: 'settlement', label: 'Final Settlement', count: props.settlement ? 1 : 0 },
]);

const allowedMimeLabel = computed(() => {
    return (props.attachmentConfig?.allowed_mimes || ['pdf', 'jpg', 'jpeg', 'png', 'webp'])
        .map((m) => String(m).toUpperCase())
        .join(', ');
});
</script>

<template>
    <AppLayout :title="project.code">
        <Head :title="`${project.code} — ${project.name}`" />

        <div class="space-y-6">
            <!-- Project Header -->
            <section class="erp-panel p-5">
                <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                href="/projects"
                                class="text-[12px] font-medium text-[var(--erp-text-muted)] hover:text-[var(--erp-primary)] hover:underline"
                            >
                                &larr; Projects
                            </Link>
                            <span class="text-[var(--erp-border)]">/</span>
                            <span class="font-mono text-[12px] font-semibold text-[var(--erp-text-primary)]">{{ project.code }}</span>
                            <StatusBadge :status="project.status" :label="project.status_label" size="xs" />
                        </div>

                        <h1 class="mt-2 text-[22px] font-semibold tracking-tight text-[var(--erp-text-primary)]">
                            {{ project.name }}
                        </h1>

                        <p v-if="project.description" class="mt-1.5 max-w-4xl text-[13px] text-[var(--erp-text-secondary)]">
                            {{ project.description }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1.5 border-t border-[var(--erp-divider)] pt-3 text-[12px] text-[var(--erp-text-muted)]">
                            <span v-if="project.client_name">
                                Client: <strong class="font-medium text-[var(--erp-text-primary)]">{{ project.client_name }}</strong>
                            </span>
                            <span>
                                Currency: <strong class="font-medium text-[var(--erp-text-primary)]">{{ project.currency }}</strong>
                            </span>
                            <span v-if="project.start_date || project.end_date">
                                Timeline:
                                <strong class="font-medium text-[var(--erp-text-primary)]">
                                    {{ project.start_date || 'TBD' }} &rarr; {{ project.end_date || 'Ongoing' }}
                                </strong>
                            </span>
                            <span v-if="project.creator">
                                Created by: <strong class="font-medium text-[var(--erp-text-primary)]">{{ project.creator.name }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <Link
                            :href="`/financial-overview?project_id=${project.id}`"
                            class="erp-btn-secondary erp-btn-compact"
                        >
                            Financial Ledger
                        </Link>
                        <button
                            v-if="can.update"
                            type="button"
                            @click="openEditModal"
                            class="erp-btn-primary erp-btn-compact"
                        >
                            Edit Project
                        </button>
                    </div>
                </div>
            </section>

            <!-- 6 Financial KPI Cards -->
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <StatCard
                    title="Allocated Budget"
                    :value="formatCurrency(metrics.total_budget, project.currency)"
                    subtitle="Approved project ceiling"
                    tone="slate"
                />
                <StatCard
                    title="Total Requisitioned"
                    :value="formatCurrency(metrics.total_requisitioned, project.currency)"
                    subtitle="Active non-rejected requisitions"
                    tone="indigo"
                />
                <StatCard
                    title="Total Disbursed"
                    :value="formatCurrency(metrics.total_disbursed, project.currency)"
                    subtitle="Funds released to project"
                    tone="sky"
                />
                <StatCard
                    title="Total Expensed"
                    :value="formatCurrency(metrics.total_expensed, project.currency)"
                    subtitle="Recorded &amp; verified expenditures"
                    tone="amber"
                />
                <StatCard
                    title="Total Returned"
                    :value="formatCurrency(metrics.total_returned, project.currency)"
                    subtitle="Surplus funds returned"
                    tone="slate"
                />
                <StatCard
                    title="Remaining Balance"
                    :value="formatCurrency(metrics.remaining_balance, project.currency)"
                    subtitle="Disbursed - Expensed - Returned"
                    tone="emerald"
                />
            </section>

            <!-- Accountant Assignment Panel -->
            <section class="erp-panel">
                <div class="flex flex-col justify-between gap-2 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">
                            Accountant Assignments ({{ activeAssignmentsCount }} active)
                        </h2>
                        <p class="text-xs text-slate-500">
                            Strict project isolation grants access exclusively to actively assigned accountants.
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <!-- Assign Form (Admin only) -->
                    <form
                        v-if="can.manageAssignments"
                        @submit.prevent="submitAssignment"
                        class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-12 sm:items-end"
                    >
                        <div class="sm:col-span-5">
                            <label for="assign-user" class="block text-xs font-semibold text-slate-700">
                                Active Accountant
                            </label>
                            <select
                                id="assign-user"
                                v-model="assignForm.user_id"
                                required
                                class="erp-select w-full"
                            >
                                <option value="" disabled>Select an active accountant...</option>
                                <option v-for="acct in availableAccountants" :key="acct.id" :value="acct.id">
                                    {{ acct.name }} ({{ acct.email }})
                                </option>
                            </select>
                            <p v-if="assignForm.errors.user_id" class="mt-1 text-xs text-rose-600">
                                {{ assignForm.errors.user_id }}
                            </p>
                        </div>

                        <div class="sm:col-span-4">
                            <label for="assign-role" class="block text-xs font-semibold text-slate-700">
                                Assignment Role
                            </label>
                            <select
                                id="assign-role"
                                v-model="assignForm.assignment_role"
                                class="erp-select w-full"
                            >
                                <option v-for="role in assignmentRoles" :key="role.value" :value="role.value">
                                    {{ role.label }}
                                </option>
                            </select>
                            <p v-if="assignForm.errors.assignment_role" class="mt-1 text-xs text-rose-600">
                                {{ assignForm.errors.assignment_role }}
                            </p>
                        </div>

                        <div class="sm:col-span-3">
                            <button
                                type="submit"
                                :disabled="assignForm.processing || !assignForm.user_id"
                                class="w-full rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                            >
                                {{ assignForm.processing ? 'Assigning...' : 'Assign Accountant' }}
                            </button>
                        </div>
                    </form>

                    <!-- Assignments Table -->
                    <div v-if="assignments.length === 0">
                        <EmptyState
                            title="No accountants assigned"
                            description="Assign an active accountant to enable project-scoped financial operations."
                        />
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Accountant</th>
                                    <th class="px-4 py-3">Project Role</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Assigned By</th>
                                    <th class="px-4 py-3">Assigned At</th>
                                    <th v-if="can.manageAssignments" class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="assignment in assignments" :key="assignment.id">
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ assignment.user_name }}</p>
                                        <p class="text-xs text-slate-500">{{ assignment.user_email }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :status="assignment.assignment_role"
                                            :label="assignment.assignment_role_label"
                                        />
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :status="assignment.is_active ? 'active' : 'revoked'"
                                            :label="assignment.is_active ? 'Active' : 'Revoked'"
                                        />
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        {{ assignment.assigned_by_name || '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        {{ assignment.assigned_at || '—' }}
                                        <p v-if="assignment.revoked_at" class="text-[11px] text-rose-600">
                                            Revoked: {{ assignment.revoked_at }}
                                        </p>
                                    </td>
                                    <td v-if="can.manageAssignments" class="px-4 py-3 text-right">
                                        <button
                                            v-if="assignment.is_active"
                                            type="button"
                                            @click="revokeAssignment(assignment.id)"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:bg-rose-100"
                                        >
                                            Revoke
                                        </button>
                                        <span v-else class="text-xs text-slate-400">Inactive</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Financial Lifecycle Tabs -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 bg-slate-50/60 px-4 pt-3 sm:px-6">
                    <nav class="-mb-px flex gap-2 overflow-x-auto" aria-label="Financial Lifecycle Sections">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            @click="activeTab = tab.id"
                            class="inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-xs font-semibold transition"
                            :class="
                                activeTab === tab.id
                                    ? 'border-slate-900 text-slate-900'
                                    : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800'
                            "
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                class="rounded-full px-2 py-0.5 text-[11px]"
                                :class="
                                    activeTab === tab.id
                                        ? 'bg-slate-900 text-white'
                                        : 'bg-slate-200/80 text-slate-700'
                                "
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </nav>
                </div>

                <div class="p-6">
                    <!-- 1. Requisitions -->
                    <div v-if="activeTab === 'requisitions'">
                        <div v-if="can.createRequisition" class="mb-4 flex justify-end">
                            <button
                                type="button"
                                @click="openNewRequisitionModal"
                                class="erp-btn-primary erp-btn-compact"
                            >
                                + New Requisition
                            </button>
                        </div>
                        <EmptyState
                            v-if="requisitions.length === 0"
                            title="No fund requisitions"
                            description="Requisitions submitted for this project will appear here."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Number &amp; Title</th>
                                        <th class="px-4 py-3">Requested By</th>
                                        <th class="px-4 py-3 text-right">Requested</th>
                                        <th class="px-4 py-3 text-right">Approved</th>
                                        <th class="px-4 py-3">Needed By</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="req in requisitions" :key="req.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3">
                                            <p class="font-mono text-xs font-semibold text-slate-800">{{ req.requisition_number }}</p>
                                            <p class="font-medium text-slate-900">{{ req.title }}</p>
                                            <p class="text-xs text-slate-500">{{ req.items_count }} line item(s) &middot; {{ req.reviews_count }} review(s)</p>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ req.requested_by_name || '—' }}</td>
                                        <td class="px-4 py-3 text-right font-medium text-slate-900 tabular-nums">
                                            {{ formatCurrency(req.requested_amount, project.currency) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-slate-700 tabular-nums">
                                            {{ req.approved_amount !== null ? formatCurrency(req.approved_amount, project.currency) : '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ req.needed_by_date || '—' }}</td>
                                        <td class="px-4 py-3">
                                            <StatusBadge :status="req.status" :label="req.status_label" />
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                @click="activeRequisition = req"
                                                class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                {{ req.can?.review ? 'Review' : 'View' }}
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 2. Disbursements -->
                    <div v-else-if="activeTab === 'disbursements'">
                        <div v-if="can.createDisbursement" class="mb-4 flex justify-end">
                            <button
                                type="button"
                                @click="showDisbursementForm = true"
                                class="erp-btn-primary erp-btn-compact"
                            >
                                + Record Disbursement
                            </button>
                        </div>
                        <EmptyState
                            v-if="disbursements.length === 0"
                            title="No fund disbursements"
                            description="Funds released to this project will appear here."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Disbursement #</th>
                                        <th class="px-4 py-3">Method &amp; Ref</th>
                                        <th class="px-4 py-3">Disbursed By</th>
                                        <th class="px-4 py-3">Recipient</th>
                                        <th class="px-4 py-3">Date</th>
                                        <th class="px-4 py-3">Receipt / Proof</th>
                                        <th class="px-4 py-3">Confirmation</th>
                                        <th class="px-4 py-3 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="item in disbursements" :key="item.id">
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                            {{ item.disbursement_number }}
                                            <p v-if="item.fund_requisition_number" class="font-sans text-[11px] font-normal text-slate-500">
                                                Ref: {{ item.fund_requisition_number }}
                                                <span v-if="item.selected_items_count > 0">({{ item.selected_items_count }} breakdown item(s))</span>
                                            </p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="text-xs font-medium text-slate-800">{{ item.payment_method_label }}</p>
                                            <p class="text-[11px] text-slate-500">{{ item.reference_number || 'No reference' }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ item.disbursed_by_name || '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ item.recipient_name || '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ item.disbursed_at || '—' }}</td>
                                        <td class="px-4 py-3 text-xs">
                                            <a
                                                v-for="att in item.attachments || []"
                                                :key="att.id"
                                                :href="att.download_url"
                                                class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100"
                                            >
                                                {{ att.original_name }}
                                            </a>
                                            <span v-if="!item.attachments || item.attachments.length === 0" class="text-slate-400">—</span>
                                        </td>
                                        <td class="px-4 py-3 text-xs">
                                            <span v-if="item.received_at" class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                                Received ({{ item.received_by_name }})
                                            </span>
                                            <button
                                                v-else-if="item.can_confirm_receipt"
                                                type="button"
                                                @click="confirmDisbursementReceipt(item.id)"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                            >
                                                Confirm Received
                                            </button>
                                            <span v-else class="text-[11px] text-amber-700">Awaiting Confirmation</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-900 tabular-nums">
                                            {{ formatCurrency(item.amount, project.currency) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 3. Expenses & Private Receipts -->
                    <div v-else-if="activeTab === 'expenses'" class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs text-slate-600">
                            <div>
                                <strong class="font-semibold text-slate-900">Private Storage Isolation:</strong>
                                Expense receipts are stored on the non-public <code class="font-mono text-slate-800">private</code> disk and streamed exclusively via policy-authorized downloads.
                                Allowed formats: {{ allowedMimeLabel }} (max {{ Math.round((attachmentConfig.max_kb || 10240) / 1024) }} MB).
                            </div>
                            <button
                                v-if="can.createExpense"
                                type="button"
                                @click="openNewExpense"
                                class="erp-btn-primary erp-btn-compact shrink-0"
                            >
                                + Record Expense
                            </button>
                        </div>

                        <EmptyState
                            v-if="expenses.length === 0"
                            title="No expenses recorded"
                            description="Project expenditures and supporting private receipt attachments will appear here."
                        />

                        <div v-else class="space-y-4">
                            <div
                                v-for="expense in expenses"
                                :key="expense.id"
                                class="rounded-xl border border-slate-200 p-4"
                            >
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-slate-800">{{ expense.expense_number }}</span>
                                            <StatusBadge :status="expense.status" :label="expense.status_label" />
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                                {{ expense.category }}
                                            </span>
                                        </div>
                                        <p class="mt-1.5 text-sm font-medium text-slate-900">{{ expense.description }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Vendor: {{ expense.vendor_name || '—' }} &middot; Date: {{ expense.expense_date || '—' }} &middot; Recorded by: {{ expense.recorded_by_name || '—' }}
                                        </p>
                                    </div>

                                    <div class="text-left sm:text-right">
                                        <p class="text-base font-semibold text-slate-900 tabular-nums">
                                            {{ formatCurrency(expense.amount, project.currency) }}
                                        </p>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5 sm:justify-end">
                                            <button
                                                v-if="can.verifyExpense && expense.status === 'recorded'"
                                                type="button"
                                                @click="verifyExpense(expense.id, 'verified')"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                                            >
                                                Verify
                                            </button>
                                            <button
                                                v-if="can.verifyExpense && expense.status === 'recorded'"
                                                type="button"
                                                @click="verifyExpense(expense.id, 'flagged')"
                                                class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-700"
                                            >
                                                Flag
                                            </button>
                                            <button
                                                v-if="expense.can_resubmit"
                                                type="button"
                                                @click="openResubmitExpense(expense)"
                                                class="erp-btn-primary erp-btn-compact"
                                            >
                                                Edit &amp; Resubmit
                                            </button>
                                            <button
                                                v-if="can.uploadAttachment"
                                                type="button"
                                                @click="startUploadFor(expense.id)"
                                                class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                                            >
                                                + Upload Receipt
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Inline Upload Form -->
                                <form
                                    v-if="can.uploadAttachment && uploadingExpenseId === expense.id"
                                    @submit.prevent="submitAttachment(expense.id)"
                                    class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:flex-row sm:items-center"
                                >
                                    <div class="flex-1">
                                        <label :for="`file-${expense.id}`" class="sr-only">Receipt file</label>
                                        <input
                                            :id="`file-${expense.id}`"
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                                            @change="onFileChange"
                                            required
                                            class="block w-full text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800"
                                        />
                                        <p v-if="attachmentForm.errors.file" class="mt-1 text-xs text-rose-600">
                                            {{ attachmentForm.errors.file }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="uploadingExpenseId = null"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            Cancel
                                        </button>
                                        <button
                                            type="submit"
                                            :disabled="attachmentForm.processing || !attachmentForm.file"
                                            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                                        >
                                            {{ attachmentForm.processing ? 'Uploading...' : 'Upload Securely' }}
                                        </button>
                                    </div>
                                </form>

                                <!-- Attachments List -->
                                <div v-if="expense.attachments && expense.attachments.length > 0" class="mt-3 border-t border-slate-100 pt-3">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                        Private Attachments ({{ expense.attachments.length }})
                                    </p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <a
                                            v-for="att in expense.attachments"
                                            :key="att.id"
                                            :href="att.download_url"
                                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-800 transition hover:border-slate-300 hover:bg-slate-100"
                                        >
                                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            <span>{{ att.original_name }}</span>
                                            <span class="text-[11px] text-slate-500">({{ formatBytes(att.file_size) }})</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Additional Fund Requests -->
                    <div v-else-if="activeTab === 'additional'" class="space-y-4">
                        <div v-if="can.createAdditionalFund" class="flex justify-end">
                            <button
                                type="button"
                                @click="showAdditionalFundForm = !showAdditionalFundForm"
                                class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                            >
                                {{ showAdditionalFundForm ? 'Close Form' : '+ Request Additional Fund' }}
                            </button>
                        </div>

                        <form
                            v-if="showAdditionalFundForm"
                            @submit.prevent="submitAdditionalFund"
                            class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4"
                        >
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Additional Amount ({{ project.currency }})</label>
                                    <input
                                        v-model="additionalFundForm.requested_amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs tabular-nums focus:border-slate-900 focus:outline-none"
                                        required
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Justification</label>
                                    <input
                                        v-model="additionalFundForm.justification"
                                        type="text"
                                        placeholder="Reason for additional funds..."
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                        required
                                    />
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    :disabled="additionalFundForm.processing"
                                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Submit Request
                                </button>
                            </div>
                        </form>

                        <EmptyState
                            v-if="additionalFundRequests.length === 0"
                            title="No additional fund requests"
                            description="Requests for supplemental funds will appear here."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Request #</th>
                                        <th class="px-4 py-3">Justification</th>
                                        <th class="px-4 py-3">Requested By</th>
                                        <th class="px-4 py-3 text-right">Requested</th>
                                        <th class="px-4 py-3 text-right">Approved</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="req in additionalFundRequests" :key="req.id">
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">{{ req.request_number }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ req.justification }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ req.requested_by_name || '—' }}</td>
                                        <td class="px-4 py-3 text-right font-medium text-slate-900 tabular-nums">
                                            {{ formatCurrency(req.requested_amount, project.currency) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-slate-700 tabular-nums">
                                            {{ req.approved_amount !== null ? formatCurrency(req.approved_amount, project.currency) : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <StatusBadge :status="req.status" :label="req.status_label" />
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div v-if="can.reviewAdditionalFund && req.status === 'submitted'" class="flex justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="reviewAdditionalFund(req.id, 'approved', req.requested_amount)"
                                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                                >
                                                    Approve
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="reviewAdditionalFund(req.id, 'rejected', req.requested_amount)"
                                                    class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
                                                >
                                                    Reject
                                                </button>
                                            </div>
                                            <span v-else class="text-xs text-slate-400">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 5. Fund Returns -->
                    <div v-else-if="activeTab === 'returns'" class="space-y-4">
                        <div v-if="can.createFundReturn" class="flex justify-end">
                            <button
                                type="button"
                                @click="showFundReturnForm = !showFundReturnForm"
                                class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                            >
                                {{ showFundReturnForm ? 'Close Form' : '+ Submit Fund Return' }}
                            </button>
                        </div>

                        <form
                            v-if="showFundReturnForm"
                            @submit.prevent="submitFundReturn"
                            class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4"
                        >
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Amount ({{ project.currency }})</label>
                                    <input
                                        v-model="fundReturnForm.amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs tabular-nums focus:border-slate-900 focus:outline-none"
                                        required
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Return Method</label>
                                    <select
                                        v-model="fundReturnForm.return_method"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                    >
                                        <option v-for="m in returnMethods" :key="m.value" :value="m.value">{{ m.label }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Reference (Optional)</label>
                                    <input
                                        v-model="fundReturnForm.reference_number"
                                        type="text"
                                        placeholder="Slip / Trx ID"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Receipt (Optional)</label>
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        @change="(e) => (fundReturnForm.attachment = e.target.files?.[0] || null)"
                                        class="block w-full text-xs text-slate-600"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <input
                                    v-model="fundReturnForm.reason"
                                    type="text"
                                    placeholder="Reason for fund return (e.g. Unused surplus balance)"
                                    class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                    required
                                />
                                <button
                                    type="submit"
                                    :disabled="fundReturnForm.processing"
                                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Submit Return
                                </button>
                            </div>
                        </form>

                        <EmptyState
                            v-if="fundReturns.length === 0"
                            title="No fund returns"
                            description="Surplus cash returned from this project will appear here."
                        />
                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Return #</th>
                                        <th class="px-4 py-3">Reason &amp; Method</th>
                                        <th class="px-4 py-3">Returned By</th>
                                        <th class="px-4 py-3">Date</th>
                                        <th class="px-4 py-3 text-right">Amount</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="ret in fundReturns" :key="ret.id">
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">{{ ret.return_number }}</td>
                                        <td class="px-4 py-3">
                                            <p class="text-xs font-medium text-slate-800">{{ ret.return_method_label }}</p>
                                            <p class="text-xs text-slate-500">{{ ret.reason }}</p>
                                            <div v-if="ret.attachments && ret.attachments.length > 0" class="mt-1 flex flex-wrap gap-1">
                                                <a
                                                    v-for="att in ret.attachments"
                                                    :key="att.id"
                                                    :href="att.download_url"
                                                    class="text-[11px] font-medium text-sky-700 hover:underline"
                                                >
                                                    {{ att.original_name }}
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ ret.returned_by_name || '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ ret.returned_at || '—' }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-900 tabular-nums">
                                            {{ formatCurrency(ret.amount, project.currency) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <StatusBadge :status="ret.status" :label="ret.status_label" />
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div v-if="can.reviewFundReturn && ret.status === 'initiated'" class="flex justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="reviewFundReturn(ret.id, 'acknowledged')"
                                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                                >
                                                    Confirm
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="reviewFundReturn(ret.id, 'rejected')"
                                                    class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700"
                                                >
                                                    Reject
                                                </button>
                                            </div>
                                            <span v-else class="text-xs text-slate-400">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 6. Final Settlement -->
                    <div v-else-if="activeTab === 'settlement'" class="space-y-4">
                        <div v-if="can.manageSettlement" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Admin Settlement &amp; Financial Closing
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Current Balance: Disbursed ({{ formatCurrency(metrics.total_disbursed, project.currency) }}) &minus; Expensed ({{ formatCurrency(metrics.total_expensed, project.currency) }}) &minus; Returned ({{ formatCurrency(metrics.total_returned, project.currency) }}) = <strong class="text-slate-900">{{ formatCurrency(metrics.remaining_balance, project.currency) }}</strong>
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <input
                                    v-model="settlementForm.closing_notes"
                                    type="text"
                                    placeholder="Closing notes or final reconciliation remarks..."
                                    class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    :disabled="settlementForm.processing"
                                    @click="submitSettlement(false)"
                                    class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100"
                                >
                                    Save Settlement
                                </button>
                                <button
                                    type="button"
                                    :disabled="settlementForm.processing"
                                    @click="submitSettlement(true)"
                                    class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Settle &amp; Close Project
                                </button>
                            </div>
                        </div>
                        <EmptyState
                            v-if="!settlement"
                            title="No settlement record yet"
                            description="A final project settlement statement will appear once prepared."
                        />
                        <div v-else class="rounded-xl border border-slate-200 bg-slate-50/60 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="font-mono text-xs font-semibold text-slate-600">{{ settlement.settlement_number }}</span>
                                    <h3 class="mt-0.5 text-base font-semibold text-slate-900">Final Settlement Summary</h3>
                                </div>
                                <StatusBadge :status="settlement.status" :label="settlement.status_label" />
                            </div>

                            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-4">
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Disbursed</p>
                                    <p class="mt-1 text-base font-semibold text-slate-900 tabular-nums">
                                        {{ formatCurrency(settlement.total_disbursed, project.currency) }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Spent</p>
                                    <p class="mt-1 text-base font-semibold text-slate-900 tabular-nums">
                                        {{ formatCurrency(settlement.total_spent, project.currency) }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Returned</p>
                                    <p class="mt-1 text-base font-semibold text-slate-900 tabular-nums">
                                        {{ formatCurrency(settlement.total_returned, project.currency) }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Variance</p>
                                    <p class="mt-1 text-base font-semibold text-emerald-700 tabular-nums">
                                        {{ formatCurrency(settlement.variance_amount, project.currency) }}
                                    </p>
                                </div>
                            </div>

                            <p v-if="settlement.closing_notes" class="mt-4 text-xs text-slate-600">
                                <strong class="font-semibold text-slate-800">Closing Notes:</strong> {{ settlement.closing_notes }}
                            </p>
                            <p class="mt-2 text-xs text-slate-500">
                                Prepared by: {{ settlement.prepared_by_name || '—' }}
                                <span v-if="settlement.approved_by_name"> &middot; Approved by: {{ settlement.approved_by_name }}</span>
                                <span v-if="settlement.settled_at"> &middot; Settled: {{ settlement.settled_at }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Project Audit Trail Preview -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Project Audit Trail Preview</h2>
                        <p class="text-xs text-slate-500">Latest immutable events scoped to {{ project.code }}</p>
                    </div>
                    <Link
                        :href="`/audit-logs?project_id=${project.id}`"
                        class="text-xs font-semibold text-slate-700 hover:text-slate-900 hover:underline"
                    >
                        Full project audit log &rarr;
                    </Link>
                </div>

                <div v-if="auditLogs.length === 0" class="p-6">
                    <EmptyState
                        title="No audit entries yet"
                        description="Project changes, assignments, and attachment downloads will be recorded here."
                    />
                </div>

                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="log in auditLogs" :key="log.id" class="flex flex-col justify-between gap-2 px-6 py-3.5 sm:flex-row sm:items-center">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <StatusBadge :status="log.action" size="xs" />
                            <span class="text-xs font-medium text-slate-900">{{ log.actor_name }}</span>
                            <span v-if="log.actor_role" class="text-xs text-slate-500">({{ log.actor_role }})</span>
                        </div>
                        <span class="text-xs text-slate-400">{{ log.created_at_human }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <!-- Edit Project Modal (Admin only) -->
        <div
            v-if="can.update && showEditModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-project-title"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h2 id="edit-project-title" class="text-lg font-semibold text-slate-900">
                            Edit Project — {{ project.code }}
                        </h2>
                        <p class="text-xs text-slate-500">Update project metadata, allocated budget, or lifecycle status.</p>
                    </div>
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close modal"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitUpdate" class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit-code" class="block text-xs font-semibold text-slate-700">Project Code *</label>
                            <input
                                id="edit-code"
                                v-model="editForm.code"
                                type="text"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.code" class="mt-1 text-xs text-rose-600">{{ editForm.errors.code }}</p>
                        </div>

                        <div>
                            <label for="edit-status" class="block text-xs font-semibold text-slate-700">Status</label>
                            <select
                                id="edit-status"
                                v-model="editForm.status"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            >
                                <option v-for="item in projectStatuses" :key="item.value" :value="item.value">
                                    {{ item.label }}
                                </option>
                            </select>
                            <p v-if="editForm.errors.status" class="mt-1 text-xs text-rose-600">{{ editForm.errors.status }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="edit-name" class="block text-xs font-semibold text-slate-700">Project Name *</label>
                        <input
                            id="edit-name"
                            v-model="editForm.name"
                            type="text"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        />
                        <p v-if="editForm.errors.name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="edit-budget" class="block text-xs font-semibold text-slate-700">Allocated Budget *</label>
                            <input
                                id="edit-budget"
                                v-model="editForm.allocated_budget"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.allocated_budget" class="mt-1 text-xs text-rose-600">{{ editForm.errors.allocated_budget }}</p>
                        </div>
                        <div>
                            <label for="edit-currency" class="block text-xs font-semibold text-slate-700">Currency</label>
                            <input
                                id="edit-currency"
                                v-model="editForm.currency"
                                type="text"
                                maxlength="3"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.currency" class="mt-1 text-xs text-rose-600">{{ editForm.errors.currency }}</p>
                        </div>
                        <div>
                            <label for="edit-client" class="block text-xs font-semibold text-slate-700">Client Name</label>
                            <input
                                id="edit-client"
                                v-model="editForm.client_name"
                                type="text"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.client_name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.client_name }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit-start" class="block text-xs font-semibold text-slate-700">Start Date</label>
                            <input
                                id="edit-start"
                                v-model="editForm.start_date"
                                type="date"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.start_date" class="mt-1 text-xs text-rose-600">{{ editForm.errors.start_date }}</p>
                        </div>
                        <div>
                            <label for="edit-end" class="block text-xs font-semibold text-slate-700">End Date</label>
                            <input
                                id="edit-end"
                                v-model="editForm.end_date"
                                type="date"
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                            />
                            <p v-if="editForm.errors.end_date" class="mt-1 text-xs text-rose-600">{{ editForm.errors.end_date }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="edit-description" class="block text-xs font-semibold text-slate-700">Description</label>
                        <textarea
                            id="edit-description"
                            v-model="editForm.description"
                            rows="3"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        ></textarea>
                        <p v-if="editForm.errors.description" class="mt-1 text-xs text-rose-600">{{ editForm.errors.description }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                        >
                            {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <RequisitionFormModal
            :show="showRequisitionForm"
            :projects="[project]"
            :fixed-project-id="project.id"
            :requisition="editingRequisition"
            @close="showRequisitionForm = false"
        />

        <RequisitionDetailModal
            :requisition="activeRequisition"
            @close="activeRequisition = null"
            @edit="openEditRequisitionModal"
        />

        <DisbursementFormModal
            :show="showDisbursementForm"
            :project="project"
            :requisitions="requisitions"
            :assignments="assignments"
            :payment-methods="paymentMethods"
            @close="showDisbursementForm = false"
        />

        <ExpenseFormModal
            :show="showExpenseForm"
            :project="project"
            :disbursements="disbursements"
            :expense="editingExpense"
            @close="showExpenseForm = false"
        />
    </AppLayout>
</template>
