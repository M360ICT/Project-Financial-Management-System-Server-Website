<script setup>
defineProps({
    title: {
        type: String,
        default: 'No records found',
    },
    description: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-[6px] border border-dashed border-[var(--erp-border)] bg-[var(--erp-surface-subtle)] px-6 py-8 text-center">
        <div class="flex h-9 w-9 items-center justify-center rounded-[4px] border border-[var(--erp-border)] bg-[var(--erp-surface)] text-[var(--erp-text-muted)]">
            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0h-4.586a1 1 0 00-.707.293l-1.414 1.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293L9.293 13.293A1 1 0 008.586 13H4" />
            </svg>
        </div>
        <h3 class="mt-2.5 text-[13px] font-semibold text-[var(--erp-text-primary)]">{{ title }}</h3>
        <p v-if="description" class="mt-1 max-w-md text-[12px] text-[var(--erp-text-muted)]">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="mt-3">
            <slot name="action" />
        </div>
    </div>
</template>
