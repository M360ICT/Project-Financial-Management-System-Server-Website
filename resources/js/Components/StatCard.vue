<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'slate',
    },
});

const indicatorColor = computed(() => {
    switch (props.tone) {
        case 'emerald':
            return '#216B43';
        case 'amber':
            return '#805910';
        case 'rose':
            return '#A62D33';
        case 'sky':
            return '#24588B';
        default:
            return '#526176';
    }
});
</script>

<template>
    <div class="erp-panel px-4 py-3.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[12px] font-medium text-[var(--erp-text-secondary)]">
                {{ title }}
            </p>
            <span
                class="h-2 w-2 shrink-0 rounded-full"
                :style="{ backgroundColor: indicatorColor }"
                aria-hidden="true"
            ></span>
        </div>

        <p class="mt-1.5 whitespace-nowrap text-[17px] font-semibold tracking-tight text-[var(--erp-text-primary)] tabular-nums">
            {{ value }}
        </p>

        <p v-if="subtitle" class="mt-1 text-[11px] text-[var(--erp-text-muted)]">
            {{ subtitle }}
        </p>
    </div>
</template>
