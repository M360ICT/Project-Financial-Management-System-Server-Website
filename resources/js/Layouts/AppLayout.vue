<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import FlashBanner from '@/Components/FlashBanner.vue';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const mobileSidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const activeTheme = ref('light');

const themes = [
    { value: 'light', label: 'Slate Light' },
    { value: 'midnight', label: 'Midnight Dark' },
    { value: 'emerald', label: 'Emerald Forest' },
    { value: 'indigo', label: 'Ocean Indigo' },
];

const applyTheme = (theme) => {
    activeTheme.value = theme;
    if (typeof document !== 'undefined') {
        document.documentElement.dataset.theme = theme;
    }
    if (typeof localStorage !== 'undefined') {
        localStorage.setItem('pfms_theme', theme);
    }
};

const toggleSidebarCollapse = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    if (typeof localStorage !== 'undefined') {
        localStorage.setItem('pfms_sidebar_collapsed', sidebarCollapsed.value ? '1' : '0');
    }
};

const lastSyncState = ref({ unread_count: null, latest_notification_id: null, latest_audit_id: null });
let liveSyncTimer = null;

const pollLiveSync = async () => {
    try {
        const res = await fetch('/live-sync', { headers: { Accept: 'application/json' } });
        if (!res.ok) {
            return;
        }
        const data = await res.json();
        const prev = lastSyncState.value;

        if (
            prev.latest_audit_id !== null &&
            (prev.latest_audit_id !== data.latest_audit_id ||
                prev.latest_notification_id !== data.latest_notification_id ||
                prev.unread_count !== data.unread_count)
        ) {
            router.reload({ preserveState: true, preserveScroll: true });
        }

        lastSyncState.value = data;
    } catch {
        // Ignore transient network errors during background sync
    }
};

onMounted(() => {
    const saved = typeof localStorage !== 'undefined' ? localStorage.getItem('pfms_theme') : null;
    if (saved && themes.some((t) => t.value === saved)) {
        applyTheme(saved);
    }

    const collapsedSaved = typeof localStorage !== 'undefined' ? localStorage.getItem('pfms_sidebar_collapsed') : null;
    if (collapsedSaved === '1') {
        sidebarCollapsed.value = true;
    }

    pollLiveSync();
    liveSyncTimer = setInterval(pollLiveSync, 4000);
});

onUnmounted(() => {
    if (liveSyncTimer) {
        clearInterval(liveSyncTimer);
    }
});

const user = computed(() => page.props.auth?.user || null);
const portal = computed(() => page.props.portal || {});
const currentUrl = computed(() => page.url || '/');

const navigation = [
    {
        name: 'Dashboard',
        href: '/dashboard',
        section: 'Operations',
        match: (url) => url === '/dashboard' || url.startsWith('/dashboard?'),
        icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    },
    {
        name: 'Projects',
        href: '/projects',
        section: 'Operations',
        match: (url) => url.startsWith('/projects'),
        icon: 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
    },
    {
        name: 'Requisitions',
        href: '/requisitions',
        section: 'Operations',
        match: (url) => url.startsWith('/requisitions'),
        icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
    },
    {
        name: 'Financial Overview',
        href: '/financial-overview',
        section: 'Operations',
        match: (url) => url.startsWith('/financial-overview'),
        icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    },
    {
        name: 'Reports',
        href: '/reports',
        section: 'Operations',
        match: (url) => url.startsWith('/reports'),
        icon: 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    },
    {
        name: 'Audit Trail',
        href: '/audit-logs',
        section: 'Governance',
        match: (url) => url.startsWith('/audit-logs'),
        icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    },
    {
        name: 'Users',
        href: '/users',
        section: 'Governance',
        adminOnly: true,
        match: (url) => url.startsWith('/users'),
        icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    },
    {
        name: 'Documentation',
        href: '/documentation',
        section: 'Governance',
        match: (url) => url.startsWith('/documentation'),
        icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
    },
    {
        name: 'Changelog',
        href: '/changelog',
        section: 'Governance',
        match: (url) => url.startsWith('/changelog'),
        icon: 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
    },
    {
        name: 'Profile',
        href: '/profile',
        section: 'Account',
        match: (url) => url.startsWith('/profile'),
        icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    },
];

const operationsNav = navigation.filter((item) => item.section === 'Operations');
const governanceNav = computed(() =>
    navigation.filter((item) => item.section !== 'Operations' && (!item.adminOnly || user.value?.role === 'admin'))
);

const activeSectionTitle = computed(() => {
    const matched = navigation.find((item) => item.match(currentUrl.value));
    return matched ? matched.name : 'Portal';
});

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-[var(--erp-bg)] text-[var(--erp-text-primary)]">
        <!-- Mobile Sidebar Backdrop -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
            @click="mobileSidebarOpen = false"
            aria-hidden="true"
        ></div>

        <!-- Enterprise Left Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex flex-col overflow-hidden border-r border-[var(--erp-border)] bg-[var(--erp-surface)] transition-all duration-200 lg:translate-x-0"
            :class="[
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full',
                sidebarCollapsed ? 'lg:w-16' : 'w-56',
            ]"
        >
            <!-- Brand Header (56px) -->
            <div class="flex h-14 shrink-0 items-center justify-between border-b border-[var(--erp-border)] px-3.5">
                <Link
                    href="/dashboard"
                    class="flex min-w-0 items-center gap-2.5"
                    @click="mobileSidebarOpen = false"
                >
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[4px] bg-[var(--erp-primary)] text-[11px] font-semibold tracking-wider text-white"
                    >
                        {{ portal.short_name || 'PFMS' }}
                    </span>
                    <div v-show="!sidebarCollapsed" class="min-w-0">
                        <p class="truncate text-[13px] font-semibold leading-tight text-[var(--erp-text-primary)]">
                            {{ portal.short_name || 'PFMS' }} Enterprise
                        </p>
                        <p class="truncate text-[11px] text-[var(--erp-text-muted)]">
                            Financial Governance
                        </p>
                    </div>
                </Link>

                <button
                    type="button"
                    @click="mobileSidebarOpen = false"
                    class="rounded-[4px] p-1 text-[var(--erp-text-muted)] hover:bg-[var(--erp-hover)] lg:hidden"
                    aria-label="Close navigation menu"
                >
                    <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 py-3" aria-label="Main navigation">
                <p
                    v-show="!sidebarCollapsed"
                    class="px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[var(--erp-text-muted)]"
                >
                    Financial Operations
                </p>

                <Link
                    v-for="item in operationsNav"
                    :key="item.href"
                    :href="item.href"
                    :title="sidebarCollapsed ? item.name : ''"
                    @click="mobileSidebarOpen = false"
                    class="group flex h-[38px] items-center gap-2.5 rounded-[4px] px-2.5 text-[13px] font-medium transition-colors"
                    :class="
                        item.match(currentUrl)
                            ? 'border-l-[3px] border-[var(--erp-primary)] bg-[var(--erp-primary-subtle)] text-[var(--erp-primary)]'
                            : 'border-l-[3px] border-transparent text-[var(--erp-text-secondary)] hover:bg-[var(--erp-hover)] hover:text-[var(--erp-text-primary)]'
                    "
                >
                    <svg
                        class="h-[17px] w-[17px] shrink-0"
                        :class="item.match(currentUrl) ? 'text-[var(--erp-primary)]' : 'text-[var(--erp-text-muted)] group-hover:text-[var(--erp-text-primary)]'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                    </svg>
                    <span v-show="!sidebarCollapsed" class="truncate">{{ item.name }}</span>
                </Link>

                <div class="my-2.5 border-t border-[var(--erp-divider)]"></div>

                <p
                    v-show="!sidebarCollapsed"
                    class="px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[var(--erp-text-muted)]"
                >
                    Governance &amp; System
                </p>

                <Link
                    v-for="item in governanceNav"
                    :key="item.href"
                    :href="item.href"
                    :title="sidebarCollapsed ? item.name : ''"
                    @click="mobileSidebarOpen = false"
                    class="group flex h-[38px] items-center gap-2.5 rounded-[4px] px-2.5 text-[13px] font-medium transition-colors"
                    :class="
                        item.match(currentUrl)
                            ? 'border-l-[3px] border-[var(--erp-primary)] bg-[var(--erp-primary-subtle)] text-[var(--erp-primary)]'
                            : 'border-l-[3px] border-transparent text-[var(--erp-text-secondary)] hover:bg-[var(--erp-hover)] hover:text-[var(--erp-text-primary)]'
                    "
                >
                    <svg
                        class="h-[17px] w-[17px] shrink-0"
                        :class="item.match(currentUrl) ? 'text-[var(--erp-primary)]' : 'text-[var(--erp-text-muted)] group-hover:text-[var(--erp-text-primary)]'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                    </svg>
                    <span v-show="!sidebarCollapsed" class="truncate">{{ item.name }}</span>
                </Link>
            </nav>

            <!-- Sidebar Footer & Collapse Toggle -->
            <div class="shrink-0 border-t border-[var(--erp-border)] bg-[var(--erp-surface-subtle)] p-3">
                <div v-show="!sidebarCollapsed" class="mb-2">
                    <p class="truncate text-[12px] font-semibold text-[var(--erp-text-primary)]">
                        {{ portal.name || 'Project Financial Management System' }}
                    </p>
                    <div class="mt-0.5 flex items-center justify-between text-[11px] text-[var(--erp-text-muted)]">
                        <span class="font-mono font-medium">v{{ portal.version || '1.0.0' }}</span>
                        <span class="truncate">{{ portal.phase || 'Enterprise V1' }}</span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="toggleSidebarCollapse"
                    class="hidden h-7 w-full items-center justify-center gap-1.5 rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface)] text-[11px] font-medium text-[var(--erp-text-secondary)] hover:bg-[var(--erp-hover)] lg:flex"
                    :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path
                            v-if="sidebarCollapsed"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M13 5l7 7-7 7M5 5l7 7-7 7"
                        />
                        <path
                            v-else
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M11 19l-7-7 7-7m8 14l-7-7 7-7"
                        />
                    </svg>
                    <span v-show="!sidebarCollapsed">Collapse Menu</span>
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div
            class="flex min-h-screen flex-col transition-all duration-200"
            :class="sidebarCollapsed ? 'lg:pl-16' : 'lg:pl-56'"
        >
            <!-- Compact Top Header (56px) -->
            <header class="sticky top-0 z-30 border-b border-[var(--erp-border)] bg-[var(--erp-surface)]">
                <div class="flex h-14 w-full items-center justify-between gap-4 px-4 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            @click="mobileSidebarOpen = true"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface)] text-[var(--erp-text-secondary)] hover:bg-[var(--erp-hover)] lg:hidden"
                            aria-label="Open navigation menu"
                        >
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <slot name="header">
                                <nav class="flex items-center gap-1.5 text-[12px] text-[var(--erp-text-muted)]" aria-label="Breadcrumb">
                                    <span class="font-medium">{{ portal.short_name || 'PFMS' }}</span>
                                    <span>/</span>
                                    <span class="truncate font-semibold text-[var(--erp-text-primary)]">{{ title || activeSectionTitle }}</span>
                                </nav>
                            </slot>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2.5">
                        <span
                            class="hidden items-center gap-1.5 rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface-subtle)] px-2 py-1 text-[11px] font-medium text-[var(--erp-text-secondary)] sm:inline-flex"
                            title="Real-time live sync active"
                        >
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-600"></span>
                            Live
                        </span>

                        <select
                            :value="activeTheme"
                            @change="applyTheme($event.target.value)"
                            aria-label="Theme selector"
                            class="erp-select !h-8 !px-2.5 !text-[12px]"
                        >
                            <option v-for="t in themes" :key="t.value" :value="t.value">
                                {{ t.label }}
                            </option>
                        </select>

                        <NotificationDropdown />

                        <div v-if="user" class="flex items-center gap-2.5 border-l border-[var(--erp-border)] pl-2.5">
                            <div class="hidden text-right sm:block">
                                <Link
                                    href="/profile"
                                    class="block text-[13px] font-medium leading-tight text-[var(--erp-text-primary)] hover:underline"
                                >
                                    {{ user.name }}
                                </Link>
                                <p class="text-[11px] text-[var(--erp-text-muted)]">
                                    {{ user.designation || user.email }}
                                </p>
                            </div>

                            <StatusBadge
                                :status="user.role || 'accountant'"
                                :label="user.role_label || user.role"
                                size="xs"
                            />

                            <button
                                type="button"
                                @click="logout"
                                class="erp-btn-secondary erp-btn-compact"
                            >
                                Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Full-Width Enterprise Workspace -->
            <main class="flex-1">
                <div class="w-full px-4 py-5 sm:px-6">
                    <FlashBanner />
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
