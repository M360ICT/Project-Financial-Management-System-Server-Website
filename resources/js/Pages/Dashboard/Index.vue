<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatCurrency } from '@/utils/formatters';

const props = defineProps({
    scope: {
        type: String,
        required: true,
    },
    metrics: {
        type: Object,
        required: true,
    },
    recentProjects: {
        type: Array,
        default: () => [],
    },
    recentAuditLogs: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isGlobalScope = computed(() => props.scope === 'global');
</script>

<template>
    <AppLayout title="Dashboard">
        <Head title="Dashboard" />

        <div class="space-y-5">
            <!-- Enterprise Page Header -->
            <PageHeader
                :title="`Welcome back, ${user.name || 'User'}`"
                :subtitle="
                    isGlobalScope
                        ? 'Portfolio-wide financial governance across all active and historical projects.'
                        : 'Isolated workspace displaying financial metrics and activity for your assigned active projects.'
                "
            >
                <template #actions>
                    <StatusBadge
                        :status="isGlobalScope ? 'disbursed' : 'approved'"
                        :label="isGlobalScope ? 'Global Oversight' : 'Assigned Projects Only'"
                    />
                    <Link href="/projects" class="erp-btn-secondary">
                        View Projects
                    </Link>
                    <Link href="/financial-overview" class="erp-btn-primary">
                        Financial Overview
                    </Link>
                </template>
            </PageHeader>

            <!-- 6 Compact KPI Panels -->
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <StatCard
                    title="Total Budget"
                    :value="formatCurrency(metrics.total_budget)"
                    :subtitle="`${metrics.project_count ?? 0} visible project(s)`"
                    tone="slate"
                />
                <StatCard
                    title="Disbursed"
                    :value="formatCurrency(metrics.total_disbursed)"
                    :subtitle="`Req: ${formatCurrency(metrics.total_requisitioned)}`"
                    tone="sky"
                />
                <StatCard
                    title="Expensed"
                    :value="formatCurrency(metrics.total_expensed)"
                    :subtitle="`${metrics.expense_count ?? 0} expense entries`"
                    tone="amber"
                />
                <StatCard
                    title="Remaining Balance"
                    :value="formatCurrency(metrics.remaining_balance)"
                    :subtitle="`Returned: ${formatCurrency(metrics.total_returned)}`"
                    tone="emerald"
                />
                <StatCard
                    title="Active Projects"
                    :value="metrics.active_project_count ?? 0"
                    :subtitle="`${metrics.project_count ?? 0} total visible`"
                    tone="sky"
                />
                <StatCard
                    title="Open Requisitions"
                    :value="metrics.open_requisitions_count ?? 0"
                    subtitle="Draft, submitted, or approved"
                    tone="slate"
                />
            </section>

            <!-- Recent Projects & Audit Feed -->
            <section class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <!-- Recent Projects Table -->
                <div class="erp-panel overflow-hidden lg:col-span-2">
                    <div class="flex items-center justify-between border-b border-[var(--erp-border)] px-4 py-3">
                        <div>
                            <h2 class="text-[15px] font-semibold text-[var(--erp-text-primary)]">Recent Projects</h2>
                            <p class="text-[12px] text-[var(--erp-text-muted)]">Latest projects within your access scope</p>
                        </div>
                        <Link
                            href="/projects"
                            class="text-[12px] font-semibold text-[var(--erp-primary)] hover:underline"
                        >
                            All projects &rarr;
                        </Link>
                    </div>

                    <div v-if="recentProjects.length === 0" class="p-4">
                        <EmptyState
                            title="No projects available"
                            description="Projects you create or are assigned to will appear here."
                        />
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="erp-table">
                            <thead>
                                <tr>
                                    <th class="erp-th">Project</th>
                                    <th class="erp-th">Status</th>
                                    <th class="erp-th !text-right">Budget</th>
                                    <th class="erp-th !text-right">Disbursed</th>
                                    <th class="erp-th !text-right">Remaining</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="project in recentProjects" :key="project.id">
                                    <td class="erp-td">
                                        <Link
                                            :href="`/projects/${project.id}`"
                                            class="font-semibold text-[var(--erp-primary)] hover:underline"
                                        >
                                            {{ project.code }}
                                        </Link>
                                        <p class="mt-0.5 text-[12px] text-[var(--erp-text-secondary)]">{{ project.name }}</p>
                                    </td>
                                    <td class="erp-td">
                                        <StatusBadge :status="project.status" :label="project.status_label" size="xs" />
                                    </td>
                                    <td class="erp-td text-right font-medium tabular-nums">
                                        {{ formatCurrency(project.allocated_budget, project.currency) }}
                                    </td>
                                    <td class="erp-td text-right tabular-nums text-[var(--erp-text-secondary)]">
                                        {{ formatCurrency(project.metrics?.total_disbursed, project.currency) }}
                                    </td>
                                    <td class="erp-td text-right font-semibold tabular-nums text-[#216B43]">
                                        {{ formatCurrency(project.metrics?.remaining_balance, project.currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Immutable Audit Activity -->
                <div class="erp-panel overflow-hidden">
                    <div class="flex items-center justify-between border-b border-[var(--erp-border)] px-4 py-3">
                        <div>
                            <h2 class="text-[15px] font-semibold text-[var(--erp-text-primary)]">Immutable Audit Feed</h2>
                            <p class="text-[12px] text-[var(--erp-text-muted)]">Append-only system &amp; project events</p>
                        </div>
                        <Link
                            href="/audit-logs"
                            class="text-[12px] font-semibold text-[var(--erp-primary)] hover:underline"
                        >
                            View all &rarr;
                        </Link>
                    </div>

                    <div v-if="recentAuditLogs.length === 0" class="p-4">
                        <EmptyState
                            title="No audit activity yet"
                            description="Recorded events within your project scope will appear here."
                        />
                    </div>

                    <ul v-else class="divide-y divide-[var(--erp-divider)]">
                        <li
                            v-for="log in recentAuditLogs"
                            :key="log.id"
                            class="px-4 py-3 transition-colors hover:bg-[var(--erp-hover)]"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <StatusBadge :status="log.action" size="xs" />
                                <span class="text-[11px] text-[var(--erp-text-muted)]">{{ log.created_at_human }}</span>
                            </div>
                            <p class="mt-1.5 text-[12px] text-[var(--erp-text-secondary)]">
                                <span class="font-medium text-[var(--erp-text-primary)]">{{ log.actor_name }}</span>
                                <span v-if="log.actor_role" class="text-[var(--erp-text-muted)]"> ({{ log.actor_role }})</span>
                            </p>
                            <p v-if="log.project" class="mt-0.5 text-[11px] text-[var(--erp-text-muted)]">
                                Project:
                                <Link
                                    :href="`/projects/${log.project.id}`"
                                    class="font-medium text-[var(--erp-primary)] hover:underline"
                                >
                                    {{ log.project.code }}
                                </Link>
                                — {{ log.project.name }}
                            </p>
                        </li>
                    </ul>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
