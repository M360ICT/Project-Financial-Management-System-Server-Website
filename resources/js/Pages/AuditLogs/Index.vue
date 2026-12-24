<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateTime } from '@/utils/formatters';

const props = defineProps({
    auditLogs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ action: '', project_id: null }),
    },
    availableActions: {
        type: Array,
        default: () => [],
    },
    projects: {
        type: Array,
        default: () => [],
    },
});

const actionFilter = ref(props.filters?.action || '');
const projectFilter = ref(props.filters?.project_id ? String(props.filters.project_id) : '');
const expandedLogIds = ref(new Set());

const applyFilters = () => {
    router.get(
        '/audit-logs',
        {
            action: actionFilter.value || undefined,
            project_id: projectFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const resetFilters = () => {
    actionFilter.value = '';
    projectFilter.value = '';
    applyFilters();
};

const toggleDetails = (id) => {
    const next = new Set(expandedLogIds.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    expandedLogIds.value = next;
};

const hasPayload = (log) => {
    return (
        (log.old_values && Object.keys(log.old_values).length > 0) ||
        (log.new_values && Object.keys(log.new_values).length > 0)
    );
};
</script>

<template>
    <AppLayout title="Audit Trail">
        <Head title="Audit Trail" />

        <div class="space-y-6">
            <!-- Immutable Notice & Filters -->
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Immutable Audit Trail</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Append-only chronological record of security, assignment, and financial actions.
                        </p>
                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        <svg class="h-3.5 w-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Read-Only &middot; Append-Only
                    </span>
                </div>

                <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-xs text-sky-900">
                    <strong class="font-semibold">Audit Integrity Guarantee:</strong>
                    Audit log entries contain no <code class="font-mono">updated_at</code> column and cannot be modified or deleted at the application layer.
                </div>

                <form @submit.prevent="applyFilters" class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label for="audit-action-filter" class="sr-only">Filter by action</label>
                        <select
                            id="audit-action-filter"
                            v-model="actionFilter"
                            @change="applyFilters"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        >
                            <option value="">All Actions</option>
                            <option v-for="act in availableActions" :key="act" :value="act">
                                {{ act }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-5">
                        <label for="audit-project-filter" class="sr-only">Filter by project</label>
                        <select
                            id="audit-project-filter"
                            v-model="projectFilter"
                            @change="applyFilters"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
                        >
                            <option value="">All Accessible Projects</option>
                            <option v-for="proj in projects" :key="proj.id" :value="String(proj.id)">
                                {{ proj.code }} — {{ proj.name }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <button
                            type="button"
                            @click="resetFilters"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </section>

            <!-- Audit Table -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div v-if="!auditLogs.data || auditLogs.data.length === 0" class="p-6">
                    <EmptyState
                        title="No audit log entries found"
                        description="Adjust your action or project filter to see recorded events."
                    />
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Timestamp</th>
                                <th class="px-4 py-3.5">Actor</th>
                                <th class="px-4 py-3.5">Action</th>
                                <th class="px-4 py-3.5">Project</th>
                                <th class="px-4 py-3.5">Entity</th>
                                <th class="px-4 py-3.5">IP Address</th>
                                <th class="px-5 py-3.5 text-right">Payload</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <template v-for="log in auditLogs.data" :key="log.id">
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-700">
                                        <p class="font-medium text-slate-900">{{ formatDateTime(log.created_at) }}</p>
                                        <p class="text-[11px] text-slate-400">{{ log.created_at_human }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="text-xs font-medium text-slate-900">{{ log.actor_name }}</p>
                                        <div class="mt-1 flex items-center gap-1.5">
                                            <StatusBadge v-if="log.actor_role" :status="log.actor_role" size="xs" />
                                            <span v-if="log.actor_email" class="text-[11px] text-slate-400">{{ log.actor_email }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <StatusBadge :status="log.action" :label="log.action" size="xs" />
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <Link
                                            v-if="log.project"
                                            :href="`/projects/${log.project.id}`"
                                            class="font-semibold text-slate-800 hover:underline"
                                        >
                                            {{ log.project.code }}
                                        </Link>
                                        <span v-else class="text-slate-400">Global / System</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-slate-600">
                                        <span v-if="log.auditable_type" class="font-mono">
                                            {{ log.auditable_type }}#{{ log.auditable_id }}
                                        </span>
                                        <span v-else class="text-slate-400">—</span>
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-xs text-slate-500">
                                        {{ log.ip_address || '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button
                                            v-if="hasPayload(log)"
                                            type="button"
                                            @click="toggleDetails(log.id)"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                        >
                                            {{ expandedLogIds.has(log.id) ? 'Hide JSON' : 'Inspect' }}
                                        </button>
                                        <span v-else class="text-xs text-slate-400">—</span>
                                    </td>
                                </tr>
                                <tr v-if="expandedLogIds.has(log.id)" class="bg-slate-50/80">
                                    <td colspan="7" class="px-5 py-4">
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                                    Old Values
                                                </p>
                                                <pre class="mt-1.5 overflow-x-auto rounded-xl border border-slate-200 bg-white p-3 font-mono text-xs text-slate-700">{{ log.old_values ? JSON.stringify(log.old_values, null, 2) : 'null' }}</pre>
                                            </div>
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                                    New Values
                                                </p>
                                                <pre class="mt-1.5 overflow-x-auto rounded-xl border border-slate-200 bg-white p-3 font-mono text-xs text-slate-700">{{ log.new_values ? JSON.stringify(log.new_values, null, 2) : 'null' }}</pre>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="auditLogs" />
            </section>
        </div>
    </AppLayout>
</template>
