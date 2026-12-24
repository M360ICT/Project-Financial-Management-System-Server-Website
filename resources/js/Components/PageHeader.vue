<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--erp-border)] pb-4">
        <div class="min-w-0">
            <h1 class="text-[24px] font-semibold leading-tight tracking-tight text-[var(--erp-text-primary)]">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-0.5 text-[13px] text-[var(--erp-text-secondary)]">
                {{ subtitle }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
