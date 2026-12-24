<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    requisition: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close', 'edit']);

const reviewMode = ref('full'); // 'full' | 'partial' | 'return' | 'reject'
const allocationMode = ref('manual'); // 'manual' | 'fifo'

const reviewForm = useForm({
    decision: 'approved',
    approved_amount: '',
    remarks: '',
    allocation_mode: 'manual',
    item_decisions: [],
    send_payment_now: false,
    payment_method: 'cash',
    reference_number: '',
    payment_details: {
        bank_name: '',
        account_number: '',
        branch_name: '',
        routing_number: '',
        provider_name: '',
        cheque_number: '',
    },
    payment_proof: null,
});

const attachmentForm = useForm({
    file: null,
});

const hasItems = computed(() => Array.isArray(props.requisition?.items) && props.requisition.items.length > 0);

const manualSelectedTotal = computed(() => {
    return reviewForm.item_decisions
        .filter((d) => d.selected)
        .reduce((sum, d) => sum + (Number(d.approved_amount) || 0), 0);
});

watch(
    () => props.requisition,
    (req) => {
        if (!req) {
            return;
        }
        reviewMode.value = 'full';
        allocationMode.value = 'manual';
        reviewForm.decision = 'approved';
        reviewForm.approved_amount = req.requested_amount || '';
        reviewForm.remarks = '';
        reviewForm.allocation_mode = 'manual';
        reviewForm.item_decisions = (req.items || []).map((item) => ({
            id: item.id,
            category: item.category,
            description: item.description,
            total_amount: item.total_amount,
            selected: true,
            approved_amount: item.total_amount,
        }));
        reviewForm.send_payment_now = false;
        reviewForm.payment_method = 'cash';
        reviewForm.reference_number = '';
        reviewForm.payment_details = {
            bank_name: '',
            account_number: '',
            branch_name: '',
            routing_number: '',
            provider_name: '',
            cheque_number: '',
        };
        reviewForm.payment_proof = null;
        reviewForm.clearErrors();
    }
);

const selectMode = (mode) => {
    reviewMode.value = mode;
    reviewForm.clearErrors();

    if (mode === 'full') {
        reviewForm.decision = 'approved';
        reviewForm.approved_amount = props.requisition?.requested_amount || '';
        reviewForm.item_decisions.forEach((d) => {
            d.selected = true;
            d.approved_amount = d.total_amount;
        });
    } else if (mode === 'partial') {
        reviewForm.decision = 'approved';
        reviewForm.approved_amount = props.requisition?.requested_amount || '';
    } else if (mode === 'return') {
        reviewForm.decision = 'returned_for_revision';
        reviewForm.approved_amount = '';
        reviewForm.send_payment_now = false;
    } else {
        reviewForm.decision = 'rejected';
        reviewForm.approved_amount = '';
        reviewForm.send_payment_now = false;
    }
};

const submitReview = () => {
    if (!props.requisition) {
        return;
    }

    reviewForm.allocation_mode = allocationMode.value;
    if (reviewMode.value === 'partial' && hasItems.value && allocationMode.value === 'manual') {
        reviewForm.approved_amount = manualSelectedTotal.value.toFixed(2);
    }

    reviewForm
        .transform((data) => ({
            ...data,
            item_decisions:
                reviewForm.decision === 'approved' && hasItems.value && (reviewMode.value === 'full' || allocationMode.value === 'manual')
                    ? data.item_decisions.map((d) => ({
                          id: d.id,
                          selected: d.selected,
                          approved_amount: d.approved_amount,
                      }))
                    : [],
        }))
        .post(`/requisitions/${props.requisition.id}/review`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
};

const uploadAttachment = () => {
    if (!props.requisition || !attachmentForm.file) {
        return;
    }
    attachmentForm.post(`/requisitions/${props.requisition.id}/attachments`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            attachmentForm.reset();
            emit('close');
        },
    });
};

const confirmReceipt = (disbursementId) => {
    router.post(`/disbursements/${disbursementId}/confirm-received`, {}, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};

const submitDraft = () => {
    if (!props.requisition) {
        return;
    }

    router.post(`/requisitions/${props.requisition.id}/submit`, {}, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};

const cancelRequisition = () => {
    if (!props.requisition) {
        return;
    }

    router.post(`/requisitions/${props.requisition.id}/cancel`, {}, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <div
        v-if="requisition"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        @click.self="emit('close')"
    >
        <div class="erp-modal max-h-[90vh] w-full max-w-3xl overflow-y-auto">
            <!-- Header -->
            <div class="flex items-start justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-slate-600">
                            {{ requisition.requisition_number }}
                        </span>
                        <StatusBadge :status="requisition.status" :label="requisition.status_label" />
                        <span
                            v-if="requisition.is_partial_approval"
                            class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20"
                        >
                            Partially Approved
                        </span>
                    </div>
                    <h2 class="mt-1 text-base font-semibold text-slate-900">{{ requisition.title }}</h2>
                    <p class="text-xs text-slate-500">
                        {{ requisition.project_code }} · {{ requisition.project_name }} · Requested by {{ requisition.requested_by_name }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Close modal"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-5 p-6">
                <!-- Amounts Summary -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Requested</p>
                        <p class="mt-1 text-base font-semibold text-slate-900 tabular-nums">
                            {{ formatCurrency(requisition.requested_amount, requisition.currency) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Approved</p>
                        <p class="mt-1 text-base font-semibold text-emerald-700 tabular-nums">
                            {{ requisition.approved_amount !== null ? formatCurrency(requisition.approved_amount, requisition.currency) : '—' }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Needed By</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ requisition.needed_by_date || 'Not specified' }}
                        </p>
                    </div>
                </div>

                <!-- Purpose -->
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Purpose</h3>
                    <p class="mt-1.5 whitespace-pre-line rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-700">
                        {{ requisition.purpose }}
                    </p>
                </div>

                <!-- Disbursements & Payment Channel Details (Visible to Accountant & Admin) -->
                <div v-if="requisition.disbursements && requisition.disbursements.length > 0" class="space-y-2.5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Payment &amp; Disbursement Details
                    </h3>
                    <div
                        v-for="dis in requisition.disbursements"
                        :key="dis.id"
                        class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 text-xs"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-semibold text-slate-900">{{ dis.disbursement_number }}</span>
                                <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-[11px] font-medium text-white">
                                    {{ dis.payment_method_label }}
                                </span>
                                <span class="font-semibold text-emerald-700 tabular-nums">
                                    {{ formatCurrency(dis.amount, requisition.currency) }}
                                </span>
                            </div>

                            <div v-if="dis.received_at" class="flex items-center gap-1.5 text-emerald-700">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold">
                                    Received by {{ dis.received_by_name }} ({{ dis.received_at }})
                                </span>
                            </div>
                            <button
                                v-else-if="dis.can_confirm_receipt"
                                type="button"
                                @click="confirmReceipt(dis.id)"
                                class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                Confirm Received
                            </button>
                            <span v-else class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-medium text-amber-800">
                                Awaiting Receipt Confirmation
                            </span>
                        </div>

                        <!-- Structured Payment Details -->
                        <div class="mt-2 grid grid-cols-2 gap-2 text-[11px] text-slate-700 sm:grid-cols-3">
                            <div v-if="dis.reference_number">
                                <span class="text-slate-500">Ref / Trx ID:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.reference_number }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.provider_name">
                                <span class="text-slate-500">Provider:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.provider_name }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.bank_name">
                                <span class="text-slate-500">Bank:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.bank_name }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.account_number">
                                <span class="text-slate-500">Account / Wallet:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.account_number }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.branch_name">
                                <span class="text-slate-500">Branch:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.branch_name }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.routing_number">
                                <span class="text-slate-500">Routing No:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.routing_number }}</strong>
                            </div>
                            <div v-if="dis.payment_details?.cheque_number">
                                <span class="text-slate-500">Cheque No:</span>
                                <strong class="ml-1 text-slate-900">{{ dis.payment_details.cheque_number }}</strong>
                            </div>
                        </div>

                        <div v-if="dis.attachments && dis.attachments.length > 0" class="mt-2.5 flex flex-wrap gap-2">
                            <a
                                v-for="att in dis.attachments"
                                :key="att.id"
                                :href="att.download_url"
                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-800 hover:bg-slate-50"
                            >
                                Proof: {{ att.original_name }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Supporting & Cheque Attachments -->
                <div v-if="(requisition.attachments && requisition.attachments.length > 0) || requisition.can?.uploadAttachment">
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Supporting &amp; Cheque Attachments
                    </h3>
                    <div v-if="requisition.attachments && requisition.attachments.length > 0" class="mb-2.5 flex flex-wrap gap-2">
                        <a
                            v-for="att in requisition.attachments"
                            :key="att.id"
                            :href="att.download_url"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                        >
                            <span>{{ att.original_name }}</span>
                        </a>
                    </div>
                    <form
                        v-if="requisition.can?.uploadAttachment"
                        @submit.prevent="uploadAttachment"
                        class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-2.5"
                    >
                        <input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            @change="(e) => (attachmentForm.file = e.target.files?.[0] || null)"
                            class="flex-1 text-xs text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-slate-900 file:px-2.5 file:py-1 file:text-xs file:font-medium file:text-white hover:file:bg-slate-800"
                            required
                        />
                        <button
                            type="submit"
                            :disabled="attachmentForm.processing || !attachmentForm.file"
                            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                        >
                            {{ attachmentForm.processing ? 'Uploading...' : 'Attach Cheque / Receipt' }}
                        </button>
                    </form>
                    <p v-if="attachmentForm.errors.file" class="mt-1 text-xs text-rose-600">
                        {{ attachmentForm.errors.file }}
                    </p>
                </div>

                <!-- Category Breakdown -->
                <div v-if="requisition.items && requisition.items.length > 0">
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Category-wise Breakdown
                    </h3>
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left font-semibold text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Category</th>
                                    <th class="px-3 py-2">Description</th>
                                    <th class="px-3 py-2 text-right">Qty</th>
                                    <th class="px-3 py-2 text-right">Requested</th>
                                    <th class="px-3 py-2 text-right">Approved</th>
                                    <th class="px-3 py-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="item in requisition.items" :key="item.id">
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ item.category }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ item.description || '—' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-slate-700">{{ item.quantity }}</td>
                                    <td class="px-3 py-2 text-right font-semibold tabular-nums text-slate-900">
                                        {{ formatCurrency(item.total_amount, requisition.currency) }}
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums text-emerald-700">
                                        {{ item.approved_amount !== null ? formatCurrency(item.approved_amount, requisition.currency) : '—' }}
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-medium"
                                            :class="
                                                item.is_disbursed
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : item.item_status === 'approved'
                                                    ? 'bg-sky-50 text-sky-700'
                                                    : 'bg-slate-100 text-slate-600'
                                            "
                                        >
                                            {{ item.is_disbursed ? 'Paid' : item.item_status === 'approved' ? 'Approved' : 'Pending' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Review History -->
                <div v-if="requisition.reviews && requisition.reviews.length > 0">
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Decision &amp; Review History
                    </h3>
                    <div class="space-y-2">
                        <div
                            v-for="rev in requisition.reviews"
                            :key="rev.id"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <StatusBadge :status="rev.decision" :label="rev.decision_label" size="xs" />
                                    <span class="font-medium text-slate-900">{{ rev.reviewer_name || 'Admin' }}</span>
                                </div>
                                <span class="text-[11px] text-slate-500">{{ rev.reviewed_at }}</span>
                            </div>
                            <p v-if="rev.approved_amount !== null" class="mt-1 font-medium text-emerald-700 tabular-nums">
                                Approved Amount: {{ formatCurrency(rev.approved_amount, requisition.currency) }}
                            </p>
                            <p v-if="rev.remarks" class="mt-1 text-slate-700">
                                {{ rev.remarks }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Admin Review & Payment Decision Panel -->
                <div v-if="requisition.can?.review" class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Admin Review &amp; Payment Decision
                    </h3>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="selectMode('full')"
                            class="rounded-xl px-3 py-1.5 text-xs font-medium transition"
                            :class="reviewMode === 'full' ? 'bg-emerald-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                        >
                            Full Approve
                        </button>
                        <button
                            type="button"
                            @click="selectMode('partial')"
                            class="rounded-xl px-3 py-1.5 text-xs font-medium transition"
                            :class="reviewMode === 'partial' ? 'bg-amber-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                        >
                            Partial Approve
                        </button>
                        <button
                            type="button"
                            @click="selectMode('return')"
                            class="rounded-xl px-3 py-1.5 text-xs font-medium transition"
                            :class="reviewMode === 'return' ? 'bg-sky-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                        >
                            Return for Revision
                        </button>
                        <button
                            type="button"
                            @click="selectMode('reject')"
                            class="rounded-xl px-3 py-1.5 text-xs font-medium transition"
                            :class="reviewMode === 'reject' ? 'bg-rose-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                        >
                            Reject
                        </button>
                    </div>

                    <form class="mt-3 space-y-3" @submit.prevent="submitReview">
                        <!-- Partial Approval Breakdown Selection or FIFO -->
                        <div v-if="reviewMode === 'partial'" class="space-y-3 rounded-xl border border-slate-200 bg-white p-3">
                            <div v-if="hasItems" class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700">Partial Allocation Mode</span>
                                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11px]">
                                    <button
                                        type="button"
                                        @click="allocationMode = 'manual'"
                                        class="rounded-md px-2.5 py-1 font-medium"
                                        :class="allocationMode === 'manual' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'"
                                    >
                                        Select Breakdown Items
                                    </button>
                                    <button
                                        type="button"
                                        @click="allocationMode = 'fifo'"
                                        class="rounded-md px-2.5 py-1 font-medium"
                                        :class="allocationMode === 'fifo' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'"
                                    >
                                        Overall Amount (FIFO)
                                    </button>
                                </div>
                            </div>

                            <div v-if="hasItems && allocationMode === 'manual'" class="space-y-2">
                                <div
                                    v-for="item in reviewForm.item_decisions"
                                    :key="item.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs"
                                >
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input
                                            v-model="item.selected"
                                            type="checkbox"
                                            class="h-3.5 w-3.5 rounded border-slate-300 text-slate-900"
                                        />
                                        <span class="font-medium text-slate-900">{{ item.category }}</span>
                                        <span class="text-slate-500">({{ formatCurrency(item.total_amount, requisition.currency) }})</span>
                                    </label>
                                    <div v-if="item.selected" class="flex items-center gap-1.5">
                                        <span class="text-[11px] text-slate-500">Approve:</span>
                                        <input
                                            v-model="item.approved_amount"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            :max="item.total_amount"
                                            class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs tabular-nums"
                                        />
                                    </div>
                                    <span v-else class="text-[11px] text-slate-400">Left Pending</span>
                                </div>
                                <div class="flex justify-between text-xs font-semibold text-slate-900">
                                    <span>Selected Total Approved:</span>
                                    <span class="tabular-nums">{{ formatCurrency(manualSelectedTotal, requisition.currency) }}</span>
                                </div>
                            </div>

                            <div v-else>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Overall Approved Amount (FIFO across items, Max: {{ formatCurrency(requisition.requested_amount, requisition.currency) }})
                                </label>
                                <input
                                    v-model="reviewForm.approved_amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    :max="requisition.requested_amount"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums focus:border-slate-900 focus:outline-none"
                                    required
                                />
                            </div>
                            <p v-if="reviewForm.errors.approved_amount" class="text-xs text-rose-600">
                                {{ reviewForm.errors.approved_amount }}
                            </p>
                        </div>

                        <!-- Send Payment Now (Channel + Details + Proof Screenshot) -->
                        <div
                            v-if="reviewMode === 'full' || reviewMode === 'partial'"
                            class="space-y-3 rounded-xl border border-slate-200 bg-white p-3.5"
                        >
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-800">
                                <input
                                    v-model="reviewForm.send_payment_now"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-slate-900"
                                />
                                <span>Send Payment Now (Cash / Bank / bKash / Cheque + Proof Attachment)</span>
                            </label>

                            <div v-if="reviewForm.send_payment_now" class="space-y-3 border-t border-slate-100 pt-3">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-[11px] font-medium text-slate-700">Payment Channel</label>
                                        <select
                                            v-model="reviewForm.payment_method"
                                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                        >
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="mobile_banking">Mobile Banking (bKash / Nagad / Online)</option>
                                            <option value="cheque">Cheque</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[11px] font-medium text-slate-700">Reference / Trx ID (Optional)</label>
                                        <input
                                            v-model="reviewForm.reference_number"
                                            type="text"
                                            placeholder="e.g. TRX-88219 or Slip #"
                                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                                        />
                                    </div>
                                </div>

                                <!-- Bank Details (Optional) -->
                                <div v-if="reviewForm.payment_method === 'bank_transfer'" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <input
                                        v-model="reviewForm.payment_details.bank_name"
                                        type="text"
                                        placeholder="Bank Name (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        v-model="reviewForm.payment_details.account_number"
                                        type="text"
                                        placeholder="Account No (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        v-model="reviewForm.payment_details.branch_name"
                                        type="text"
                                        placeholder="Branch Name (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        v-model="reviewForm.payment_details.routing_number"
                                        type="text"
                                        placeholder="Routing No (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                </div>

                                <!-- Mobile Banking Details (Optional) -->
                                <div v-if="reviewForm.payment_method === 'mobile_banking'" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <input
                                        v-model="reviewForm.payment_details.provider_name"
                                        type="text"
                                        placeholder="Provider: bKash / Nagad / Rocket (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        v-model="reviewForm.payment_details.account_number"
                                        type="text"
                                        placeholder="Wallet / Account No (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                </div>

                                <!-- Cheque Details (Optional) -->
                                <div v-if="reviewForm.payment_method === 'cheque'" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <input
                                        v-model="reviewForm.payment_details.bank_name"
                                        type="text"
                                        placeholder="Bank Name (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        v-model="reviewForm.payment_details.cheque_number"
                                        type="text"
                                        placeholder="Cheque No (optional)"
                                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs"
                                    />
                                </div>

                                <!-- Payment Proof Screenshot -->
                                <div>
                                    <label class="mb-1 block text-[11px] font-medium text-slate-700">
                                        Payment Proof Screenshot / Bank Slip (Optional)
                                    </label>
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        @change="(e) => (reviewForm.payment_proof = e.target.files?.[0] || null)"
                                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-xs file:font-medium file:text-slate-800"
                                    />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                Remarks {{ reviewMode === 'return' || reviewMode === 'reject' ? '(Required)' : '(Optional)' }}
                            </label>
                            <textarea
                                v-model="reviewForm.remarks"
                                rows="2"
                                :required="reviewMode === 'return' || reviewMode === 'reject'"
                                placeholder="Add review comments, adjustment notes, or rejection reason..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                            ></textarea>
                            <p v-if="reviewForm.errors.remarks" class="mt-1 text-xs text-rose-600">
                                {{ reviewForm.errors.remarks }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="reviewForm.processing"
                                class="erp-btn-primary"
                            >
                                {{ reviewForm.send_payment_now ? 'Approve & Send Payment' : 'Confirm Decision' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Requester Draft/Cancel Actions -->
                <div
                    v-if="requisition.can?.update || requisition.can?.submit || requisition.can?.cancel"
                    class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4"
                >
                    <button
                        v-if="requisition.can?.cancel"
                        type="button"
                        @click="cancelRequisition"
                        class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100"
                    >
                        Cancel Requisition
                    </button>
                    <button
                        v-if="requisition.can?.update"
                        type="button"
                        @click="emit('edit', requisition)"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Edit Draft
                    </button>
                    <button
                        v-if="requisition.can?.submit"
                        type="button"
                        @click="submitDraft"
                        class="rounded-xl bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                    >
                        Submit for Approval
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
