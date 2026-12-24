<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const dismissedSuccess = ref(false);
const dismissedError = ref(false);

const successMessage = computed(() => page.props.flash?.success || null);
const errorMessage = computed(() => page.props.flash?.error || null);

watch(successMessage, () => {
    dismissedSuccess.value = false;
});

watch(errorMessage, () => {
    dismissedError.value = false;
});
</script>

<template>
    <div v-if="(successMessage && !dismissedSuccess) || (errorMessage && !dismissedError)" class="mb-4 space-y-2">
        <div
            v-if="successMessage && !dismissedSuccess"
            class="flex items-center justify-between gap-3 rounded-[4px] border border-[#b7dfc8] bg-[#E8F5ED] px-3.5 py-2.5 text-[13px] text-[#216B43]"
            role="status"
        >
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 shrink-0 rounded-full bg-[#216B43]" aria-hidden="true"></span>
                <span>{{ successMessage }}</span>
            </div>
            <button
                type="button"
                @click="dismissedSuccess = true"
                class="rounded-[4px] p-1 text-[#216B43] hover:bg-black/5"
                aria-label="Dismiss success message"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div
            v-if="errorMessage && !dismissedError"
            class="flex items-center justify-between gap-3 rounded-[4px] border border-[#f2c4c7] bg-[#FCEBEC] px-3.5 py-2.5 text-[13px] text-[#A62D33]"
            role="alert"
        >
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 shrink-0 rounded-full bg-[#A62D33]" aria-hidden="true"></span>
                <span>{{ errorMessage }}</span>
            </div>
            <button
                type="button"
                @click="dismissedError = true"
                class="rounded-[4px] p-1 text-[#A62D33] hover:bg-black/5"
                aria-label="Dismiss error message"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
</template>
