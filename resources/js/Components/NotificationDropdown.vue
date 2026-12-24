<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const isOpen = ref(false);
const containerRef = ref(null);

const notifications = computed(() => page.props.notifications || { unread_count: 0, recent: [] });
const unreadCount = computed(() => Number(notifications.value?.unread_count || 0));
const recent = computed(() => notifications.value?.recent || []);

const markAsRead = (id) => {
    router.post(
        `/notifications/${id}/read`,
        {},
        {
            preserveScroll: true,
        }
    );
};

const markAllAsRead = () => {
    router.post(
        '/notifications/read-all',
        {},
        {
            preserveScroll: true,
        }
    );
};

const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="containerRef" class="relative">
        <button
            type="button"
            @click="isOpen = !isOpen"
            class="relative inline-flex h-8 w-8 items-center justify-center rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface)] text-[var(--erp-text-secondary)] transition hover:bg-[var(--erp-hover)] hover:text-[var(--erp-text-primary)]"
            aria-label="Open notifications"
            :aria-expanded="isOpen"
        >
            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                />
            </svg>
            <span
                v-if="unreadCount > 0"
                class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-semibold text-white"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <div
            v-if="isOpen"
            class="erp-panel absolute right-0 z-50 mt-2 w-80 origin-top-right overflow-hidden shadow-lg sm:w-96"
        >
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Notifications</p>
                    <p class="text-xs text-slate-500">
                        {{ unreadCount }} unread
                    </p>
                </div>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    @click="markAllAsRead"
                    class="rounded-lg px-2 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900"
                >
                    Mark all read
                </button>
            </div>

            <div v-if="recent.length === 0" class="px-4 py-8 text-center">
                <p class="text-sm font-medium text-slate-700">No notifications yet</p>
                <p class="mt-1 text-xs text-slate-500">Project assignment and workflow alerts will appear here.</p>
            </div>

            <ul v-else class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                <li
                    v-for="item in recent"
                    :key="item.id"
                    class="px-4 py-3 transition"
                    :class="item.read_at ? 'bg-white' : 'bg-slate-50/90'"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-900">
                                {{ item.data?.message || 'System Notification' }}
                            </p>
                            <div class="mt-1.5 flex items-center gap-3 text-[11px] text-slate-500">
                                <span>{{ item.created_at }}</span>
                                <Link
                                    v-if="item.data?.url"
                                    :href="item.data.url"
                                    @click="isOpen = false"
                                    class="font-medium text-slate-700 hover:text-slate-900 hover:underline"
                                >
                                    View project
                                </Link>
                            </div>
                        </div>
                        <button
                            v-if="!item.read_at"
                            type="button"
                            @click="markAsRead(item.id)"
                            class="shrink-0 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-100"
                        >
                            Mark read
                        </button>
                        <span
                            v-else
                            class="shrink-0 text-[11px] text-slate-400"
                        >
                            Read
                        </span>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
