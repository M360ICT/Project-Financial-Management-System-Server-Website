<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    changelog: {
        type: Object,
        required: true,
    },
});

const sectionBadgeClasses = (category) => {
    const key = String(category || '').toLowerCase();
    if (key === 'added') {
        return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20';
    }
    if (key === 'changed') {
        return 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20';
    }
    if (key === 'security') {
        return 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20';
    }
    if (key === 'fixed') {
        return 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20';
    }
    if (key === 'removed' || key === 'deprecated') {
        return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20';
    }
    return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15';
};
</script>

<template>
    <AppLayout title="Changelog">
        <Head title="Changelog &amp; Version History" />

        <div class="space-y-6">
            <!-- Header -->
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            {{ changelog.standard || 'Keep a Changelog v1.1.0 · Semantic Versioning 2.0.0' }}
                        </p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                            Version History &amp; Release Notes
                        </h1>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ changelog.phase }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="rounded-xl border border-slate-200 bg-slate-900 px-3.5 py-1.5 font-mono text-xs font-semibold text-white">
                            Current: v{{ changelog.current_version }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Unreleased Roadmap -->
            <section
                v-if="changelog.unreleased"
                class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 shadow-xs"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-semibold text-slate-800">
                            [{{ changelog.unreleased.version }}]
                        </span>
                        <h2 class="text-base font-semibold text-slate-900">Upcoming Phase 2 &amp; 3 Roadmap</h2>
                    </div>
                    <span class="text-xs font-medium text-slate-500">Planned Enhancements</span>
                </div>

                <p v-if="changelog.unreleased.summary" class="mt-3 text-sm text-slate-600">
                    {{ changelog.unreleased.summary }}
                </p>

                <div class="mt-5 space-y-4">
                    <div
                        v-for="(items, category) in changelog.unreleased.sections || {}"
                        :key="category"
                    >
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="sectionBadgeClasses(category)"
                        >
                            {{ category }}
                        </span>
                        <ul class="mt-2.5 space-y-1.5 pl-4 text-sm text-slate-700">
                            <li
                                v-for="(item, idx) in items"
                                :key="idx"
                                class="relative pl-3 before:absolute before:left-0 before:top-2 before:h-1.5 before:w-1.5 before:rounded-full before:bg-slate-400"
                            >
                                {{ item }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Dated Release Cards -->
            <section
                v-for="release in changelog.releases || []"
                :key="release.version"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="rounded-full bg-slate-900 px-3 py-1 font-mono text-xs font-semibold text-white">
                            v{{ release.version }}
                        </span>
                        <h2 class="text-base font-semibold text-slate-900">
                            {{ release.phase }}
                        </h2>
                    </div>
                    <time class="font-mono text-xs font-medium text-slate-500">
                        {{ release.date }}
                    </time>
                </div>

                <p v-if="release.summary" class="mt-3 text-sm leading-relaxed text-slate-600">
                    {{ release.summary }}
                </p>

                <div class="mt-5 space-y-5">
                    <div
                        v-for="(items, category) in release.sections || {}"
                        :key="category"
                    >
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="sectionBadgeClasses(category)"
                        >
                            {{ category }}
                        </span>
                        <ul class="mt-2.5 space-y-1.5 pl-4 text-sm text-slate-700">
                            <li
                                v-for="(item, idx) in items"
                                :key="idx"
                                class="relative pl-3 before:absolute before:left-0 before:top-2 before:h-1.5 before:w-1.5 before:rounded-full before:bg-slate-400"
                            >
                                {{ item }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
