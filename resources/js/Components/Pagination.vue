<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    paginator: {
        type: Object,
        required: true,
    },
});

const links = computed(() => props.paginator?.links || []);
const showPagination = computed(() => {
    return (props.paginator?.last_page || 1) > 1 || Boolean(props.paginator?.prev_page_url || props.paginator?.next_page_url);
});

const cleanLabel = (label) => {
    return String(label || '')
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&amp;/g, '&');
};
</script>

<template>
    <div
        v-if="showPagination"
        class="flex flex-col items-center justify-between gap-3 border-t border-[var(--erp-border)] bg-[var(--erp-surface)] px-4 py-3 sm:flex-row"
    >
        <p class="text-[12px] text-[var(--erp-text-muted)]">
            Showing
            <span class="font-medium text-[var(--erp-text-primary)]">{{ paginator.from ?? 0 }}</span>
            to
            <span class="font-medium text-[var(--erp-text-primary)]">{{ paginator.to ?? 0 }}</span>
            of
            <span class="font-medium text-[var(--erp-text-primary)]">{{ paginator.total ?? 0 }}</span>
            results
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            <template v-for="(item, index) in links" :key="index">
                <span
                    v-if="!item.url"
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-disabled)] px-2.5 text-[12px] font-medium text-[var(--erp-text-muted)]"
                >
                    {{ cleanLabel(item.label) }}
                </span>
                <Link
                    v-else
                    :href="item.url"
                    preserve-scroll
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-[4px] border px-2.5 text-[12px] font-medium transition-colors"
                    :class="
                        item.active
                            ? 'border-[var(--erp-primary)] bg-[var(--erp-primary)] text-white'
                            : 'border-[var(--erp-border)] bg-[var(--erp-surface)] text-[var(--erp-text-secondary)] hover:bg-[var(--erp-hover)]'
                    "
                >
                    {{ cleanLabel(item.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>
