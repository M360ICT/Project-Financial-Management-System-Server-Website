<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    sections: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <AppLayout title="Documentation">
        <Head title="Documentation" />

        <div class="space-y-6">
            <!-- Header Banner -->
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    In-Portal Technical &amp; Operational Reference
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    System Documentation
                </h1>
                <p class="mt-1.5 max-w-3xl text-sm text-slate-600">
                    Comprehensive English guide covering architecture, role-based access control, project isolation, Admin and Accountant workflows, financial lifecycle rules, and Laragon / phpMyAdmin Windows local setup.
                </p>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Sticky Table of Contents -->
                <aside class="lg:col-span-4 xl:col-span-3">
                    <div class="sticky top-22 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Contents
                        </p>
                        <nav class="mt-3 space-y-1" aria-label="Documentation Sections">
                            <a
                                v-for="section in sections"
                                :key="section.id"
                                :href="`#${section.id}`"
                                class="block rounded-xl px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900"
                            >
                                {{ section.title }}
                            </a>
                        </nav>
                    </div>
                </aside>

                <!-- Documentation Sections -->
                <div class="space-y-6 lg:col-span-8 xl:col-span-9">
                    <article
                        v-for="section in sections"
                        :id="section.id"
                        :key="section.id"
                        class="scroll-mt-22 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-7"
                    >
                        <header class="border-b border-slate-200 pb-4">
                            <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                                {{ section.title }}
                            </h2>
                            <p v-if="section.subtitle" class="mt-1 text-xs font-medium text-slate-500">
                                {{ section.subtitle }}
                            </p>
                            <p v-if="section.summary" class="mt-3 rounded-xl border border-slate-200/80 bg-slate-50/80 px-4 py-3 text-sm leading-relaxed text-slate-700">
                                {{ section.summary }}
                            </p>
                        </header>

                        <div class="mt-5 space-y-6">
                            <div
                                v-for="(block, idx) in section.blocks || []"
                                :key="idx"
                                class="space-y-2.5"
                            >
                                <h3 class="text-sm font-semibold text-slate-900">
                                    {{ block.heading }}
                                </h3>
                                <p v-if="block.body" class="text-sm leading-relaxed text-slate-600">
                                    {{ block.body }}
                                </p>
                                <ul v-if="block.items && block.items.length > 0" class="space-y-1.5 pl-4 text-sm text-slate-700">
                                    <li
                                        v-for="(item, itemIdx) in block.items"
                                        :key="itemIdx"
                                        class="relative pl-3 before:absolute before:left-0 before:top-2 before:h-1.5 before:w-1.5 before:rounded-full before:bg-slate-400"
                                    >
                                        {{ item }}
                                    </li>
                                </ul>
                                <pre
                                    v-if="block.code"
                                    class="mt-2 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900 px-4 py-3 font-mono text-xs leading-relaxed text-slate-100"
                                ><code>{{ block.code }}</code></pre>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
