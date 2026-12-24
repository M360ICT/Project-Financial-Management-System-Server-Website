<script setup>
defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="erp-panel grid grid-cols-2 divide-y divide-[var(--erp-divider)] sm:flex sm:flex-wrap sm:items-center sm:divide-x sm:divide-y-0">
        <div
            v-for="(item, idx) in items"
            :key="idx"
            class="flex flex-1 items-center justify-between gap-3 px-4 py-2.5"
        >
            <span class="text-[12px] font-medium text-[var(--erp-text-secondary)]">{{ item.label }}</span>
            <span class="text-[15px] font-semibold tabular-nums text-[var(--erp-text-primary)]">{{ item.value }}</span>
        </div>
    </div>
</template>
