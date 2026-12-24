<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    project: {
        type: Object,
        required: true,
    },
    disbursements: {
        type: Array,
        default: () => [],
    },
    expense: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);
const isResubmitting = computed(() => Boolean(props.expense));

const form = useForm({
    fund_disbursement_id: '',
    category: '',
    vendor_name: '',
    description: '',
    amount: '',
    expense_date: '',
    attachments: [],
});

watch(
    () => props.show,
    (opened) => {
        if (!opened) {
            return;
        }
        form.clearErrors();
        if (props.expense) {
            form.fund_disbursement_id = '';
            form.category = props.expense.category || '';
            form.vendor_name = props.expense.vendor_name || '';
            form.description = props.expense.description || '';
            form.amount = props.expense.amount || '';
            form.expense_date = props.expense.expense_date || new Date().toISOString().slice(0, 10);
            form.attachments = [];
        } else {
            form.reset();
            form.expense_date = new Date().toISOString().slice(0, 10);
        }
    }
);

const onFilesChange = (event) => {
    form.attachments = Array.from(event.target.files || []);
};

const submit = () => {
    const url = isResubmitting.value
        ? `/expenses/${props.expense.id}/resubmit`
        : `/projects/${props.project.id}/expenses`;

    form.post(url, {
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
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ isResubmitting ? `Edit & Resubmit ${expense.expense_number}` : 'Record Project Expense' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ isResubmitting ? 'Update details or add supporting receipts to resubmit for Admin verification.' : 'Log an expense and attach invoices or receipts securely.' }}
                    </p>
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
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Expense Category</label>
                        <input
                            v-model="form.category"
                            type="text"
                            placeholder="e.g. Materials, Transport, Labor"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                            required
                        />
                        <p v-if="form.errors.category" class="mt-1 text-xs text-rose-600">{{ form.errors.category }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Vendor / Payee (Optional)</label>
                        <input
                            v-model="form.vendor_name"
                            type="text"
                            placeholder="e.g. Seven Rings Traders"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Amount ({{ project.currency }})</label>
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
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Expense Date</label>
                        <input
                            v-model="form.expense_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                            required
                        />
                        <p v-if="form.errors.expense_date" class="mt-1 text-xs text-rose-600">{{ form.errors.expense_date }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Disbursement (Optional)</label>
                        <select
                            v-model="form.fund_disbursement_id"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        >
                            <option value="">General Project Funds</option>
                            <option v-for="dis in disbursements" :key="dis.id" :value="dis.id">
                                {{ dis.disbursement_number }} ({{ dis.payment_method_label }})
                            </option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Description</label>
                    <textarea
                        v-model="form.description"
                        rows="2"
                        placeholder="Details of the expense..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none"
                        required
                    ></textarea>
                    <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">
                        Invoices / Receipts (Optional, up to 5 files: PDF, JPG, PNG, WEBP)
                    </label>
                    <input
                        type="file"
                        multiple
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        @change="onFilesChange"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                    />
                    <p v-if="form.errors.attachments" class="mt-1 text-xs text-rose-600">{{ form.errors.attachments }}</p>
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
                        {{ form.processing ? 'Saving...' : isResubmitting ? 'Resubmit Expense' : 'Record Expense' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
