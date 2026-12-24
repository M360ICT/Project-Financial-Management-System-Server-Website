<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

defineProps({
    projects: {
        type: Array,
        default: () => [],
    },
    recentDisbursements: {
        type: Array,
        default: () => [],
    },
});

const printReport = () => {
    window.print();
};
</script>

<template>
    <AppLayout title="Financial Reports">
        <Head title="Financial Reports" />

        <div class="space-y-5">
            <PageHeader
                title="Financial Reports & Exports"
                subtitle="Export Excel-compatible CSV ledgers or print structured PDF financial summaries."
                class="print:hidden"
            >
                <template #actions>
                    <a href="/reports/export?type=projects" class="erp-btn-secondary erp-btn-compact">
                        Projects CSV
                    </a>
                    <a href="/reports/export?type=requisitions" class="erp-btn-secondary erp-btn-compact">
                        Requisitions CSV
                    </a>
                    <a href="/reports/export?type=disbursements" class="erp-btn-secondary erp-btn-compact">
                        Disbursements CSV
                    </a>
                    <a href="/reports/export?type=expenses" class="erp-btn-secondary erp-btn-compact">
                        Expenses CSV
                    </a>
                    <a href="/reports/pdf" class="erp-btn-secondary erp-btn-compact">
                        Download PDF
                    </a>
                    <button type="button" @click="printReport" class="erp-btn-primary erp-btn-compact">
                        Print View
                    </button>
                </template>
            </PageHeader>

            <!-- Project-wise Financial Summary -->
            <div class="erp-panel overflow-hidden">
                <div class="border-b border-[var(--erp-border)] px-4 py-3">
                    <h2 class="text-[15px] font-semibold text-[var(--erp-text-primary)]">Project-wise Financial Summary</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th class="erp-th">Project</th>
                                <th class="erp-th">Status</th>
                                <th class="erp-th !text-right">Budget</th>
                                <th class="erp-th !text-right">Disbursed</th>
                                <th class="erp-th !text-right">Expensed</th>
                                <th class="erp-th !text-right">Returned</th>
                                <th class="erp-th !text-right">Remaining</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="proj in projects" :key="proj.id">
                                <td class="erp-td">
                                    <Link :href="`/projects/${proj.id}`" class="font-semibold text-[var(--erp-primary)] hover:underline">
                                        {{ proj.code }} — {{ proj.name }}
                                    </Link>
                                </td>
                                <td class="erp-td">
                                    <StatusBadge :status="proj.status" :label="proj.status_label" size="xs" />
                                </td>
                                <td class="erp-td text-right tabular-nums">{{ formatCurrency(proj.metrics.total_budget, proj.currency) }}</td>
                                <td class="erp-td text-right tabular-nums">{{ formatCurrency(proj.metrics.total_disbursed, proj.currency) }}</td>
                                <td class="erp-td text-right tabular-nums">{{ formatCurrency(proj.metrics.total_expensed, proj.currency) }}</td>
                                <td class="erp-td text-right tabular-nums">{{ formatCurrency(proj.metrics.total_returned, proj.currency) }}</td>
                                <td class="erp-td text-right font-semibold text-[#216B43] tabular-nums">
                                    {{ formatCurrency(proj.metrics.remaining_balance, proj.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Disbursements -->
            <div class="erp-panel overflow-hidden">
                <div class="border-b border-[var(--erp-border)] px-4 py-3">
                    <h2 class="text-[15px] font-semibold text-[var(--erp-text-primary)]">
                        Disbursement Register (Cash, Bank, Cheque &amp; Mobile)
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th class="erp-th">Disbursement #</th>
                                <th class="erp-th">Project</th>
                                <th class="erp-th">Method &amp; Ref</th>
                                <th class="erp-th">Recipient</th>
                                <th class="erp-th">Date</th>
                                <th class="erp-th !text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="d in recentDisbursements" :key="d.id">
                                <td class="erp-td font-mono text-[12px] font-semibold">{{ d.disbursement_number }}</td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-secondary)]">{{ d.project_code }}</td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-secondary)]">
                                    {{ d.payment_method_label }}
                                    <span v-if="d.reference_number" class="text-[var(--erp-text-muted)]">({{ d.reference_number }})</span>
                                </td>
                                <td class="erp-td text-[12px]">{{ d.recipient_name || '—' }}</td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-muted)]">{{ d.disbursed_at || '—' }}</td>
                                <td class="erp-td text-right font-semibold tabular-nums">
                                    {{ formatCurrency(d.amount, d.currency) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
