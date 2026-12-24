<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    project: {
        type: Object,
        required: true,
    },
    requisitions: {
        type: Array,
        default: () => [],
    },
    assignments: {
        type: Array,
        default: () => [],
    },
    paymentMethods: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close']);

const approvedRequisitions = computed(() =>
    props.requisitions.filter((r) => ['approved', 'disbursed'].includes(r.status))
);

const activeRecipients = computed(() =>
    props.assignments.filter((a) => a.is_active)
);

const form = useForm({
    fund_requisition_id: '',
    selected_item_ids: [],
    recipient_user_id: '',
    amount: '',
    payment_method: 'bank_transfer',
    reference_number: '',
    disbursed_at: '',
    notes: '',
    attachment: null,
});

const selectedRequisition = computed(() =>
    approvedRequisitions.value.find((r) => Number(r.id) === Number(form.fund_requisition_id)) || null
);

watch(
    () => form.fund_requisition_id,
    () => {
        form.selected_item_ids = [];
    }
);

const toggleItem = (item) => {
    if (item.is_disbursed) {
        return;
    }

    const idx = form.selected_item_ids.indexOf(item.id);
    if (idx === -1) {
        form.selected_item_ids.push(item.id);
    } else {
        form.selected_item_ids.splice(idx, 1);
    }

    if (selectedRequisition.value && form.selected_item_ids.length > 0) {
        const sum = selectedRequisition.value.items
            .filter((i) => form.selected_item_ids.includes(i.id))
            .reduce((acc, i) => acc + Number(i.total_amount || 0), 0);
        form.amount = sum.toFixed(2);
    }
};

watch(
    () => props.show,
    (opened) => {
        if (!opened) {
            return;
        }
        form.reset();
        form.clearErrors();
        form.payment_method = props.paymentMethods[0]?.value || 'bank_transfer';
        form.recipient_user_id = activeRecipients.value[0]?.user_id || '';
        form.disbursed_at = new Date().toISOString().slice(0, 10);
    }
);

const onFileChange = (event) => {
    form.attachment = event.target.files?.[0] || null;
};

const submit = () => {
    form.post(`/projects/${props.project.id}/disbursements`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        @click.self="emit('close')"
    >
        <div class="erp-modal max-h-[90vh] w-full max-w-xl overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Record Fund Disbursement</h2>
                    <p class="text-xs text-slate-500">Release approved funds via Cash, Bank Transfer, Cheque, or Mobile Banking.</p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form class="space-y-4 p-6" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Linked Requisition (Optional)</label>
                        <select
                            v-model="form.fund_requisition_id"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        >
                            <option value="">Direct / Unlinked Disbursement</option>
                            <option v-for="req in approvedRequisitions" :key="req.id" :value="req.id">
                                {{ req.requisition_number }} — {{ req.title }}
                            </option>
                        </select>
                        <p v-if="form.errors.fund_requisition_id" class="mt-1 text-xs text-rose-600">{{ form.errors.fund_requisition_id }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Recipient Accountant</label>
                        <select
                            v-model="form.recipient_user_id"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                            required
                        >
                            <option value="" disabled>Select recipient...</option>
                            <option v-for="acc in activeRecipients" :key="acc.user_id" :value="acc.user_id">
                                {{ acc.user_name }} ({{ acc.assignment_role_label }})
                            </option>
                        </select>
                        <p v-if="form.errors.recipient_user_id" class="mt-1 text-xs text-rose-600">{{ form.errors.recipient_user_id }}</p>
                    </div>
                </div>

                <!-- Breakdown Item Selection (when linked requisition has items) -->
                <div
                    v-if="selectedRequisition && selectedRequisition.items && selectedRequisition.items.length > 0"
                    class="rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                >
                    <p class="mb-2 text-xs font-semibold text-slate-700">
                        Select Breakdown Items to Disburse (Optional — auto-calculates amount)
                    </p>
                    <div class="space-y-1.5">
                        <label
                            v-for="item in selectedRequisition.items"
                            :key="item.id"
                            class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"
                            :class="item.is_disbursed ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer hover:bg-slate-50'"
                        >
                            <div class="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    :checked="form.selected_item_ids.includes(item.id) || item.is_disbursed"
                                    :disabled="item.is_disbursed"
                                    @change="toggleItem(item)"
                                    class="h-3.5 w-3.5 rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                                />
                                <span class="font-medium text-slate-900">{{ item.category }}</span>
                                <span v-if="item.description" class="text-slate-500">— {{ item.description }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold tabular-nums text-slate-900">
                                    {{ formatCurrency(item.total_amount, project.currency) }}
                                </span>
                                <span
                                    v-if="item.is_disbursed"
                                    class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700"
                                >
                                    Paid
                                </span>
                            </div>
                        </label>
                    </div>
                    <p v-if="form.errors.selected_item_ids" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.selected_item_ids }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">
                            Amount ({{ project.currency }})
                        </label>
                        <input
                            v-model="form.amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="0.00"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm tabular-nums focus:border-slate-900 focus:outline-none"
                            required
                        />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-rose-600">{{ form.errors.amount }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Payment Method</label>
                        <select
                            v-model="form.payment_method"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                            required
                        >
                            <option v-for="m in paymentMethods" :key="m.value" :value="m.value">
                                {{ m.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.payment_method" class="mt-1 text-xs text-rose-600">{{ form.errors.payment_method }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">
                            Reference / Cheque / Trx ID (Optional)
                        </label>
                        <input
                            v-model="form.reference_number"
                            type="text"
                            placeholder="e.g. CHQ-4491 or TRX-8821"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Disbursement Date</label>
                        <input
                            v-model="form.disbursed_at"
                            type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Payment Receipt / Bank Slip (Optional)</label>
                    <input
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        @change="onFileChange"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                    />
                    <p v-if="form.errors.attachment" class="mt-1 text-xs text-rose-600">{{ form.errors.attachment }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Notes (Optional)</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        placeholder="Handover details or bank notes..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="erp-btn-primary"
                    >
                        {{ form.processing ? 'Recording...' : 'Record Disbursement' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
