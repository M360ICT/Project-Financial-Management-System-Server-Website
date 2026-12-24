<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const portal = computed(() => page.props.portal || {});
</script>

<template>
    <div class="flex min-h-screen flex-col justify-between bg-[var(--erp-bg)] px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-md pt-4 sm:pt-8">
            <div class="mb-6 flex flex-col items-center text-center">
                <div
                    class="mb-3 flex h-11 w-11 items-center justify-center rounded-[4px] bg-[var(--erp-primary)] text-xs font-bold tracking-wider text-white"
                >
                    {{ portal.short_name || 'PFMS' }}
                </div>
                <h1 class="text-[20px] font-semibold tracking-tight text-[var(--erp-text-primary)]">
                    {{ portal.name || 'Project Financial Management System' }}
                </h1>
                <p class="mt-1 text-[13px] text-[var(--erp-text-secondary)]">
                    Enterprise Financial Operations Portal
                </p>
            </div>

            <div class="erp-panel p-6 sm:p-7">
                <slot />
            </div>
        </div>

        <footer class="mx-auto mt-8 w-full max-w-md text-center text-[12px] text-[var(--erp-text-muted)]">
            <p>
                {{ portal.short_name || 'PFMS' }} v{{ portal.version || '1.0.0' }}
                <span class="mx-1.5">&middot;</span>
                {{ portal.phase || 'Enterprise V1' }}
            </p>
        </footer>
    </div>
</template>
