<template>
    <AppLayout>
        <div class="relative overflow-hidden">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -top-24 right-0 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl" />
                <div class="absolute top-40 left-0 h-80 w-80 rounded-full bg-slate-400/10 blur-3xl" />
            </div>

            <div class="relative space-y-6">
                <!-- Loading State -->
                <div v-if="loading" class="flex items-center justify-center py-12">
                    <div class="text-center">
                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-cyan-600"></div>
                        <p class="mt-4 text-slate-600 dark:text-slate-400">Loading dashboard...</p>
                    </div>
                </div>

                <!-- Error State -->
                <div v-else-if="error" class="rounded-3xl border border-rose-200 bg-rose-50 p-6 dark:border-rose-900 dark:bg-rose-950/30">
                    <p class="text-sm text-rose-700 dark:text-rose-300">
                        Failed to load dashboard data. Please try refreshing the page.
                    </p>
                </div>

                <!-- Dashboard Content -->
                <template v-else>
                    <section class="rounded-3xl border border-slate-200/80 bg-white/80 p-5 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-950/70 sm:p-6">
                        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                            <div class="max-w-2xl space-y-2">
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-cyan-600 dark:text-cyan-400">
                                    Surveyor Overview
                                </p>
                                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50 sm:text-3xl">
                                    Current work at a glance
                                </h1>
                                <p class="text-sm leading-6 text-slate-600 dark:text-slate-400">
                                    Live metrics showing your current workload and progress across all assigned cases.
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/60">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Status</p>
                                    <p class="mt-1 font-semibold text-slate-900 dark:text-slate-100">Active</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/60">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Assigned</p>
                                    <p class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ summary.totalClaims || 0 }} Cases</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/60 col-span-2 sm:col-span-1">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Completion</p>
                                    <p class="mt-1 font-semibold text-slate-900 dark:text-slate-100">{{ summary.totalClaims > 0 ? Math.round((summary.completedClaims / summary.totalClaims) * 100) : 0 }}%</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <article
                            v-for="(card, index) in cards"
                            :key="index"
                            class="group relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-transform duration-200 hover:-translate-y-1 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div :class="['absolute inset-x-0 top-0 h-1 bg-gradient-to-r', getCardAccent(index)]" />
                            <div class="flex items-start justify-between gap-4">
                                <div class="space-y-3">
                                    <div :class="['inline-flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-lg', getCardIconBg(index)]">
                                        <component :is="getCardIcon(index)" class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                                        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                                            {{ card.value }}
                                        </p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 dark:bg-slate-900 dark:text-slate-400">
                                    {{ card.delta }}
                                </span>
                            </div>

                            <div class="mt-5 space-y-2">
                                <p class="text-sm leading-6 text-slate-600 dark:text-slate-400">
                                    {{ card.description }}
                                </p>
                                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span>{{ card.subLeft }}</span>
                                    <span>{{ card.subRight }}</span>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-950 xl:col-span-2">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Work queue</p>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Live case status overview across all assigned claims.</p>
                                </div>
                                <div class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-medium text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-300">
                                    Live update
                                </div>
                            </div>

                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div
                                    v-for="(item, index) in queue"
                                    :key="index"
                                    class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/50"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-slate-900 dark:text-slate-100">{{ item.title }}</p>
                                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ item.note }}</p>
                                        </div>
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="item.badgeClass">
                                            {{ item.badge }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-950">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Quick stats</p>
                            <div class="mt-4 space-y-4">
                                <div v-for="(stat, index) in quickStats" :key="index" class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-900/50">
                                    <p class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ stat.label }}</p>
                                    <p class="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ stat.value }}</p>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ stat.note }}</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </template>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue'
import { Layers3, FileText, RotateCcw, ClipboardList } from 'lucide-vue-next'
import { useSurveyorDashboard } from '@/composables/useSurveyorDashboard'

const { cards, queue, quickStats, loading, error, summary } = useSurveyorDashboard()

// Helper functions to map card data to icons and colors
const getCardIcon = (index) => {
    const icons = [Layers3, FileText, RotateCcw, ClipboardList]
    return icons[index] || Layers3
}

const getCardAccent = (index) => {
    const accents = [
        'from-cyan-500 via-sky-500 to-blue-500',
        'from-emerald-500 via-teal-500 to-cyan-500',
        'from-amber-500 via-orange-500 to-rose-500',
        'from-slate-500 via-slate-600 to-slate-800',
    ]
    return accents[index] || accents[0]
}

const getCardIconBg = (index) => {
    const bgGradients = [
        'bg-gradient-to-br from-cyan-500 via-sky-500 to-blue-600',
        'bg-gradient-to-br from-emerald-500 via-teal-500 to-cyan-600',
        'bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600',
        'bg-gradient-to-br from-slate-500 via-slate-700 to-slate-900',
    ]
    return bgGradients[index] || bgGradients[0]
}
</script>
