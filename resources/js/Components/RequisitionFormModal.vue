<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    projects: {
        type: Array,
        default: () => [],
    },
    fixedProjectId: {
        type: Number,
        default: null,
    },
    requisition: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const isEditing = computed(() => Boolean(props.requisition));

const form = useForm({
    project_id: '',
    title: '',
    purpose: '',
    needed_by_date: '',
    request_type: 'total',
    requested_amount: '',
    items: [
        { category: '', description: '', quantity: 1, unit_cost: '' },
    ],
    save_as_draft: false,
    submit_now: false,
    attachment: null,
});

const selectedProject = computed(() => {
    const id = Number(props.fixedProjectId || form.project_id);
    return props.projects.find((p) => Number(p.id) === id) || null;
});

const activeCurrency = computed(() => {
    return props.requisition?.currency || selectedProject.value?.currency || 'BDT';
});

const computedCategoryTotal = computed(() => {
    return form.items.reduce((sum, item) => {
        const qty = Number(item.quantity) || 0;
        const cost = Number(item.unit_cost) || 0;
        return sum + qty * cost;
    }, 0);
});

watch(
    () => props.show,
    (opened) => {
        if (!opened) {
            return;
        }

        form.clearErrors();

        if (props.requisition) {
            const hasItems = Array.isArray(props.requisition.items) && props.requisition.items.length > 0;
            form.project_id = props.requisition.project_id;
            form.title = props.requisition.title || '';
            form.purpose = props.requisition.purpose || '';
            form.needed_by_date = props.requisition.needed_by_date || '';
            form.request_type = hasItems ? 'category' : 'total';
            form.requested_amount = hasItems ? '' : props.requisition.requested_amount || '';
            form.items = hasItems
                ? props.requisition.items.map((item) => ({
                      category: item.category,
                      description: item.description,
                      quantity: Number(item.quantity),
                      unit_cost: item.unit_cost,
                  }))
                : [{ category: '', description: '', quantity: 1, unit_cost: '' }];
            form.save_as_draft = false;
            form.submit_now = false;
        } else {
            form.reset();
            form.project_id = props.fixedProjectId || props.projects[0]?.id || '';
            form.request_type = 'total';
            form.items = [{ category: '', description: '', quantity: 1, unit_cost: '' }];
        }
    }
);

const addItem = () => {
    form.items.push({ category: '', description: '', quantity: 1, unit_cost: '' });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const submitForm = (asDraft = false) => {
    if (isEditing.value) {
        form.submit_now = !asDraft;
        form.transform((data) => ({ ...data, _method: 'patch' })).post(`/requisitions/${props.requisition.id}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
        return;
    }

    const targetProjectId = props.fixedProjectId || form.project_id;
    if (!targetProjectId) {
        form.setError('project_id', 'Please select a project.');
        return;
    }

    form.save_as_draft = asDraft;
    form.post(`/projects/${targetProjectId}/requisitions`, {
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
        <div class="erp-modal max-h-[90vh] w-full max-w-2xl overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ isEditing ? `Edit Requisition ${requisition.requisition_number}` : 'New Fund Requisition' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        Request project funds as a single total amount or a category-wise breakdown.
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

            <form class="space-y-4 p-6" @submit.prevent="submitForm(false)">
                <!-- Project selector -->
                <div v-if="!fixedProjectId && !isEditing">
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Project</label>
                    <select
                        v-model="form.project_id"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                    >
                        <option value="" disabled>Select an assigned project...</option>
                        <option v-for="proj in projects" :key="proj.id" :value="proj.id">
                            {{ proj.code }} — {{ proj.name }} ({{ proj.currency }})
                        </option>
                    </select>
                    <p v-if="form.errors.project_id" class="mt-1 text-xs text-rose-600">{{ form.errors.project_id }}</p>
                </div>

                <!-- Title & Needed By -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Requisition Title</label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="e.g. Site Foundation Materials & Labor"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            required
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-700">Needed By (Optional)</label>
                        <input
                            v-model="form.needed_by_date"
                            type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <p v-if="form.errors.needed_by_date" class="mt-1 text-xs text-rose-600">{{ form.errors.needed_by_date }}</p>
                    </div>
                </div>

                <!-- Purpose -->
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Purpose / Justification</label>
                    <textarea
                        v-model="form.purpose"
                        rows="3"
                        placeholder="Explain why these funds are needed and how they will be used..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        required
                    ></textarea>
                    <p v-if="form.errors.purpose" class="mt-1 text-xs text-rose-600">{{ form.errors.purpose }}</p>
                </div>

                <!-- Request Type Toggle -->
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">Request Mode</label>
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                        <button
                            type="button"
                            @click="form.request_type = 'total'"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                            :class="form.request_type === 'total' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            Total Amount
                        </button>
                        <button
                            type="button"
                            @click="form.request_type = 'category'"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                            :class="form.request_type === 'category' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        >
                            Category-wise Breakdown
                        </button>
                    </div>
                </div>

                <!-- Total Amount Mode -->
                <div v-if="form.request_type === 'total'">
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">
                        Requested Amount ({{ activeCurrency }})
                    </label>
                    <input
                        v-model="form.requested_amount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        placeholder="0.00"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm tabular-nums focus:border-slate-900 focus:outline-none"
                        required
                    />
                    <p v-if="form.errors.requested_amount" class="mt-1 text-xs text-rose-600">{{ form.errors.requested_amount }}</p>
                </div>

                <!-- Category-wise Mode -->
                <div v-else class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-700">Category Line Items</span>
                        <button
                            type="button"
                            @click="addItem"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                            + Add Item
                        </button>
                    </div>

                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-3"
                    >
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                            <div class="sm:col-span-4">
                                <input
                                    v-model="item.category"
                                    type="text"
                                    placeholder="Category (e.g. Materials)"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                                    required
                                />
                            </div>
                            <div class="sm:col-span-4">
                                <input
                                    v-model="item.description"
                                    type="text"
                                    placeholder="Description (optional)"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <input
                                    v-model="item.quantity"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="Qty"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums focus:border-slate-900 focus:outline-none"
                                    required
                                />
                            </div>
                            <div class="flex items-center gap-1.5 sm:col-span-2">
                                <input
                                    v-model="item.unit_cost"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="Cost"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums focus:border-slate-900 focus:outline-none"
                                    required
                                />
                                <button
                                    v-if="form.items.length > 1"
                                    type="button"
                                    @click="removeItem(index)"
                                    class="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                    title="Remove item"
                                >
                                    &times;
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs">
                        <span class="font-medium text-slate-600">Calculated Total</span>
                        <span class="text-sm font-semibold text-slate-900 tabular-nums">
                            {{ formatCurrency(computedCategoryTotal, activeCurrency) }}
                        </span>
                    </div>
                </div>

                <!-- Optional Supporting Attachment -->
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-slate-700">
                        Supporting Document / Quotation (Optional: PDF, JPG, PNG, WEBP)
                    </label>
                    <input
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        @change="(e) => (form.attachment = e.target.files?.[0] || null)"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                    />
                    <p v-if="form.errors.attachment" class="mt-1 text-xs text-rose-600">{{ form.errors.attachment }}</p>
                </div>

                <!-- Actions -->
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        @click="submitForm(true)"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-800 hover:bg-slate-50 disabled:opacity-50"
                    >
                        Save as Draft
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="erp-btn-primary"
                    >
                        {{ isEditing ? 'Save & Submit' : 'Submit Requisition' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
