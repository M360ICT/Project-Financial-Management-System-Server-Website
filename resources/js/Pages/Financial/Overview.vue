<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
    projects: {
        type: Array,
        default: () => [],
    },
    selectedProjectId: {
        type: Number,
        default: null,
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
    settlements: {
        type: Array,
        default: () => [],
    },
});

const projectFilter = ref(props.selectedProjectId ? String(props.selectedProjectId) : '');

const selectedProject = computed(() => {
    if (!props.selectedProjectId) {
        return null;
    }
    return props.projects.find((p) => p.id === props.selectedProjectId) || null;
});

const currency = computed(() => selectedProject.value?.currency || 'BDT');

const applyProjectFilter = () => {
    router.get(
        '/financial-overview',
        {
            project_id: projectFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};
</script>

<template>
    <AppLayout title="Financial Overview">
        <Head title="Financial Overview" />

        <div class="space-y-5">
            <!-- Header & Project Selector -->
            <section class="erp-panel p-5">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Financial Lifecycle Overview</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Consolidated, project-isolated view across requisitions, disbursements, expenses, returns, and settlements.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <label for="financial-project-filter" class="sr-only">Filter by project</label>
                        <select
                            id="financial-project-filter"
                            v-model="projectFilter"
                            @change="applyProjectFilter"
                            class="w-full min-w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        >
                            <option value="">All Accessible Projects</option>
                            <option v-for="proj in projects" :key="proj.id" :value="String(proj.id)">
                                {{ proj.code }} — {{ proj.name }}
                            </option>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Aggregated KPI Cards -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <StatCard
                    title="Allocated Budget"
                    :value="formatCurrency(metrics.total_budget, currency)"
                    tone="slate"
                />
                <StatCard
                    title="Requisitioned"
                    :value="formatCurrency(metrics.total_requisitioned, currency)"
                    tone="indigo"
                />
                <StatCard
                    title="Disbursed"
                    :value="formatCurrency(metrics.total_disbursed, currency)"
                    tone="sky"
                />
                <StatCard
                    title="Expensed"
                    :value="formatCurrency(metrics.total_expensed, currency)"
                    tone="amber"
                />
                <StatCard
                    title="Returned"
                    :value="formatCurrency(metrics.total_returned, currency)"
                    tone="slate"
                />
                <StatCard
                    title="Remaining Balance"
                    :value="formatCurrency(metrics.remaining_balance, currency)"
                    subtitle="Disbursed - Expensed - Returned"
                    tone="emerald"
                />
            </section>

            <!-- Stage 1: Requisitions -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">1. Fund Requisitions ({{ requisitions.length }})</h2>
                </div>
                <div v-if="requisitions.length === 0" class="p-6">
                    <EmptyState title="No requisitions found" description="No requisitions match the current scope." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Requisition</th>
                                <th class="px-4 py-3">Project</th>
                                <th class="px-4 py-3">Requested By</th>
                                <th class="px-4 py-3 text-right">Requested</th>
                                <th class="px-4 py-3 text-right">Approved</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="req in requisitions" :key="req.id">
                                <td class="px-5 py-3.5">
                                    <p class="font-mono text-xs font-semibold text-slate-800">{{ req.requisition_number }}</p>
                                    <p class="font-medium text-slate-900">{{ req.title }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <Link v-if="req.project" :href="`/projects/${req.project.id}`" class="font-semibold text-slate-800 hover:underline">
                                        {{ req.project.code }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">{{ req.requested_by_name || '—' }}</td>
                                <td class="px-4 py-3.5 text-right font-medium text-slate-900 tabular-nums">
                                    {{ formatCurrency(req.requested_amount, req.project?.currency || currency) }}
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">
                                    {{ req.approved_amount !== null ? formatCurrency(req.approved_amount, req.project?.currency || currency) : '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <StatusBadge :status="req.status" :label="req.status_label" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Stage 2: Disbursements -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">2. Fund Disbursements ({{ disbursements.length }})</h2>
                </div>
                <div v-if="disbursements.length === 0" class="p-6">
                    <EmptyState title="No disbursements found" description="No disbursements match the current scope." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Disbursement #</th>
                                <th class="px-4 py-3">Project</th>
                                <th class="px-4 py-3">Method &amp; Ref</th>
                                <th class="px-4 py-3">Recipient</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-5 py-3 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in disbursements" :key="item.id">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ item.disbursement_number }}</td>
                                <td class="px-4 py-3.5 text-xs">
                                    <Link v-if="item.project" :href="`/projects/${item.project.id}`" class="font-semibold text-slate-800 hover:underline">
                                        {{ item.project.code }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">
                                    {{ item.payment_method_label }}
                                    <span v-if="item.reference_number" class="text-slate-400"> ({{ item.reference_number }})</span>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">{{ item.recipient_name || '—' }}</td>
                                <td class="px-4 py-3.5 text-xs text-slate-600">{{ item.disbursed_at || '—' }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-900 tabular-nums">
                                    {{ formatCurrency(item.amount, item.project?.currency || currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Stage 3: Expenses & Private Downloads -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">3. Expenses &amp; Private Attachments ({{ expenses.length }})</h2>
                </div>
                <div v-if="expenses.length === 0" class="p-6">
                    <EmptyState title="No expenses found" description="No expenses match the current scope." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Expense #</th>
                                <th class="px-4 py-3">Project</th>
                                <th class="px-4 py-3">Category &amp; Vendor</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-5 py-3">Private Receipts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="exp in expenses" :key="exp.id">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ exp.expense_number }}</td>
                                <td class="px-4 py-3.5 text-xs">
                                    <Link v-if="exp.project" :href="`/projects/${exp.project.id}`" class="font-semibold text-slate-800 hover:underline">
                                        {{ exp.project.code }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <p class="font-medium text-slate-900">{{ exp.category }}</p>
                                    <p class="text-slate-500">{{ exp.vendor_name || '—' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600">{{ exp.expense_date || '—' }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-slate-900 tabular-nums">
                                    {{ formatCurrency(exp.amount, exp.project?.currency || currency) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <StatusBadge :status="exp.status" :label="exp.status_label" />
                                </td>
                                <td class="px-5 py-3.5">
                                    <div v-if="exp.attachments && exp.attachments.length > 0" class="flex flex-wrap gap-1.5">
                                        <a
                                            v-for="att in exp.attachments"
                                            :key="att.id"
                                            :href="att.download_url"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            <span>{{ att.original_name }}</span>
                                        </a>
                                    </div>
                                    <span v-else class="text-xs text-slate-400">None</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Stage 4 & 5: Additional Fund Requests & Fund Returns -->
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">4. Additional Fund Requests ({{ additionalFundRequests.length }})</h2>
                    </div>
                    <div v-if="additionalFundRequests.length === 0" class="p-6">
                        <EmptyState title="No additional fund requests" description="Supplemental funding requests will appear here." />
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Request</th>
                                    <th class="px-4 py-3">Project</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in additionalFundRequests" :key="item.id">
                                    <td class="px-5 py-3">
                                        <p class="font-mono text-xs font-semibold text-slate-900">{{ item.request_number }}</p>
                                        <p class="text-xs text-slate-500">{{ item.justification }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-semibold text-slate-800">{{ item.project?.code }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-900 tabular-nums">
                                        {{ formatCurrency(item.requested_amount, item.project?.currency || currency) }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <StatusBadge :status="item.status" :label="item.status_label" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">5. Fund Returns ({{ fundReturns.length }})</h2>
                    </div>
                    <div v-if="fundReturns.length === 0" class="p-6">
                        <EmptyState title="No fund returns" description="Returned project cash balances will appear here." />
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Return #</th>
                                    <th class="px-4 py-3">Project</th>
                                    <th class="px-4 py-3">Method</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="ret in fundReturns" :key="ret.id">
                                    <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-900">{{ ret.return_number }}</td>
                                    <td class="px-4 py-3 text-xs font-semibold text-slate-800">{{ ret.project?.code }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-700">{{ ret.return_method_label }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-900 tabular-nums">
                                        {{ formatCurrency(ret.amount, ret.project?.currency || currency) }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <StatusBadge :status="ret.status" :label="ret.status_label" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- Stage 6: Settlements -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">6. Final Project Settlements ({{ settlements.length }})</h2>
                </div>
                <div v-if="settlements.length === 0" class="p-6">
                    <EmptyState title="No settlements found" description="Project settlements will appear here once prepared." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Settlement #</th>
                                <th class="px-4 py-3">Project</th>
                                <th class="px-4 py-3 text-right">Disbursed</th>
                                <th class="px-4 py-3 text-right">Spent</th>
                                <th class="px-4 py-3 text-right">Returned</th>
                                <th class="px-4 py-3 text-right">Variance</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="settlement in settlements" :key="settlement.id">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    {{ settlement.settlement_number }}
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <Link v-if="settlement.project" :href="`/projects/${settlement.project.id}`" class="font-semibold text-slate-800 hover:underline">
                                        {{ settlement.project.code }}
                                    </Link>
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">
                                    {{ formatCurrency(settlement.total_disbursed, settlement.project?.currency || currency) }}
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">
                                    {{ formatCurrency(settlement.total_spent, settlement.project?.currency || currency) }}
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">
                                    {{ formatCurrency(settlement.total_returned, settlement.project?.currency || currency) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-700 tabular-nums">
                                    {{ formatCurrency(settlement.variance_amount, settlement.project?.currency || currency) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <StatusBadge :status="settlement.status" :label="settlement.status_label" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
