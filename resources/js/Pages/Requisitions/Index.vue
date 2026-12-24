<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import RequisitionDetailModal from '@/Components/RequisitionDetailModal.vue';
import RequisitionFormModal from '@/Components/RequisitionFormModal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SummaryStrip from '@/Components/SummaryStrip.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    requisitions: {
        type: Object,
        required: true,
    },
    availableProjects: {
        type: Array,
        default: () => [],
    },
    selectedRequisition: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '', project_id: null }),
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({ pending_review: 0, approved: 0, draft: 0 }),
    },
    canCreateRequisition: {
        type: Boolean,
        default: false,
    },
});

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');
const projectFilter = ref(props.filters.project_id || '');

const showFormModal = ref(false);
const editingRequisition = ref(null);
const activeRequisition = ref(props.selectedRequisition || null);

const summaryItems = computed(() => [
    { label: 'Pending Review', value: String(props.summary.pending_review ?? 0) },
    { label: 'Approved', value: String(props.summary.approved ?? 0) },
    { label: 'Drafts', value: String(props.summary.draft ?? 0) },
]);

watch(
    () => props.selectedRequisition,
    (val) => {
        if (val) {
            activeRequisition.value = val;
        }
    }
);

const applyFilters = () => {
    router.get(
        '/requisitions',
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            project_id: projectFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const clearFilters = () => {
    search.value = '';
    statusFilter.value = '';
    projectFilter.value = '';
    applyFilters();
};

const openNewRequisition = () => {
    editingRequisition.value = null;
    showFormModal.value = true;
};

const openEditRequisition = (req) => {
    activeRequisition.value = null;
    editingRequisition.value = req;
    showFormModal.value = true;
};
</script>

<template>
    <AppLayout title="Fund Requisitions">
        <Head title="Fund Requisitions" />

        <div class="space-y-4">
            <PageHeader title="Fund Requisitions">
                <template #actions>
                    <button
                        v-if="canCreateRequisition"
                        type="button"
                        @click="openNewRequisition"
                        class="erp-btn-primary"
                    >
                        + New Requisition
                    </button>
                </template>
            </PageHeader>

            <!-- Compact Horizontal Summary Strip -->
            <SummaryStrip :items="summaryItems" />

            <!-- Search & Filter Toolbar -->
            <div class="erp-panel flex flex-wrap items-center gap-2.5 p-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search requisition #, title, or purpose..."
                    class="erp-input min-w-[220px] flex-1"
                    @keyup.enter="applyFilters"
                />

                <select
                    v-model="projectFilter"
                    class="erp-select"
                    @change="applyFilters"
                >
                    <option value="">All Projects</option>
                    <option v-for="proj in availableProjects" :key="proj.id" :value="proj.id">
                        {{ proj.code }} — {{ proj.name }}
                    </option>
                </select>

                <select
                    v-model="statusFilter"
                    class="erp-select"
                    @change="applyFilters"
                >
                    <option value="">All Statuses</option>
                    <option v-for="st in statuses" :key="st.value" :value="st.value">
                        {{ st.label }}
                    </option>
                </select>

                <button
                    type="button"
                    @click="applyFilters"
                    class="erp-btn-primary"
                >
                    Apply
                </button>
                <button
                    v-if="search || statusFilter || projectFilter"
                    type="button"
                    @click="clearFilters"
                    class="erp-btn-secondary"
                >
                    Reset
                </button>
            </div>

            <!-- Requisitions Worklist Table -->
            <div class="erp-panel overflow-hidden">
                <EmptyState
                    v-if="requisitions.data.length === 0"
                    title="No fund requisitions found"
                    description="Create a new fund requisition for an assigned project to get started."
                />

                <div v-else class="overflow-x-auto">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th class="erp-th">Requisition</th>
                                <th class="erp-th">Project</th>
                                <th class="erp-th">Requested By</th>
                                <th class="erp-th !text-right">Requested</th>
                                <th class="erp-th !text-right">Approved</th>
                                <th class="erp-th">Status</th>
                                <th class="erp-th !text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="req in requisitions.data" :key="req.id">
                                <td class="erp-td">
                                    <p class="font-mono text-[12px] font-semibold text-[var(--erp-text-primary)]">
                                        {{ req.requisition_number }}
                                    </p>
                                    <p class="font-medium text-[var(--erp-text-primary)]">{{ req.title }}</p>
                                    <p class="text-[11px] text-[var(--erp-text-muted)]">
                                        {{ req.items_count > 0 ? `${req.items_count} category item(s)` : 'Total amount request' }}
                                        &middot; {{ req.reviews_count }} review(s)
                                    </p>
                                </td>
                                <td class="erp-td text-[12px]">
                                    <Link
                                        :href="`/projects/${req.project_id}`"
                                        class="font-semibold text-[var(--erp-primary)] hover:underline"
                                    >
                                        {{ req.project_code }}
                                    </Link>
                                    <p class="text-[var(--erp-text-muted)]">{{ req.project_name }}</p>
                                </td>
                                <td class="erp-td text-[12px] text-[var(--erp-text-secondary)]">
                                    {{ req.requested_by_name || '—' }}
                                </td>
                                <td class="erp-td text-right font-medium tabular-nums">
                                    {{ formatCurrency(req.requested_amount, req.currency) }}
                                </td>
                                <td class="erp-td text-right tabular-nums text-[var(--erp-text-secondary)]">
                                    {{ req.approved_amount !== null ? formatCurrency(req.approved_amount, req.currency) : '—' }}
                                </td>
                                <td class="erp-td">
                                    <StatusBadge :status="req.status" :label="req.status_label" size="xs" />
                                </td>
                                <td class="erp-td text-right">
                                    <button
                                        type="button"
                                        @click="activeRequisition = req"
                                        class="erp-btn-secondary erp-btn-compact"
                                    >
                                        {{ req.can?.review ? 'Review' : 'View' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="requisitions" />
            </div>
        </div>

        <RequisitionFormModal
            :show="showFormModal"
            :projects="availableProjects"
            :requisition="editingRequisition"
            @close="showFormModal = false"
        />

        <RequisitionDetailModal
            :requisition="activeRequisition"
            @close="activeRequisition = null"
            @edit="openEditRequisition"
        />
    </AppLayout>
</template>
