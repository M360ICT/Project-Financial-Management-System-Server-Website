<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
    label: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'sm',
    },
});

const normalized = computed(() => String(props.status || '').toLowerCase().trim());

const displayLabel = computed(() => {
    if (props.label) {
        return props.label;
    }

    const raw = normalized.value;
    if (!raw) {
        return 'Unknown';
    }

    return raw
        .replace(/[._]+/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
});

const badgeStyle = computed(() => {
    const key = normalized.value;

    if (key === 'admin') {
        return { bg: '#24588B', text: '#FFFFFF', dot: '#93C5FD' };
    }

    if (key === 'lead_accountant') {
        return { bg: '#E7F0F9', text: '#24588B', dot: '#24588B' };
    }

    if (key === 'accountant') {
        return { bg: '#E8F5ED', text: '#216B43', dot: '#216B43' };
    }

    // Disbursed (distinct from Approved per ERP spec)
    if (key === 'disbursed' || key.endsWith('.disbursed')) {
        return { bg: '#E7F0F9', text: '#24588B', dot: '#24588B' };
    }

    // Approved / Verified / Acknowledged / Active / Closed
    if (
        ['active', 'approved', 'verified', 'acknowledged', 'closed', 'success', 'true'].includes(key) ||
        key.endsWith('.created') ||
        key.endsWith('.approved') ||
        key.endsWith('.uploaded') ||
        key.endsWith('.assigned') ||
        key.endsWith('.accountant_assigned') ||
        key.endsWith('.received_confirmed')
    ) {
        return { bg: '#E8F5ED', text: '#216B43', dot: '#216B43' };
    }

    // Submitted / Pending / Under Review / Initiated / Revision
    if (
        ['submitted', 'under_review', 'pending', 'initiated', 'settling', 'planning', 'returned_for_revision', 'on_hold', 'recorded'].includes(key) ||
        key.endsWith('.updated') ||
        key.endsWith('.downloaded') ||
        key.endsWith('.login')
    ) {
        return { bg: '#FFF4DE', text: '#805910', dot: '#B7791F' };
    }

    // Rejected / Flagged / Error / Blocked
    if (
        ['rejected', 'flagged', 'error', 'false'].includes(key) ||
        key.includes('blocked') ||
        key.includes('failed')
    ) {
        return { bg: '#FCEBEC', text: '#A62D33', dot: '#A62D33' };
    }

    // Draft / Cancelled / Revoked / Inactive
    return { bg: '#F1F3F5', text: '#526176', dot: '#657184' };
});

const sizeClasses = computed(() => {
    return props.size === 'xs' ? 'px-1.5 py-0.5 text-[11px]' : 'px-2 py-0.5 text-[12px]';
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-[4px] font-medium leading-tight"
        :class="sizeClasses"
        :style="{ backgroundColor: badgeStyle.bg, color: badgeStyle.text }"
    >
        <span
            class="h-1.5 w-1.5 shrink-0 rounded-full"
            :style="{ backgroundColor: badgeStyle.dot }"
            aria-hidden="true"
        ></span>
        <span>{{ displayLabel }}</span>
    </span>
</template>
