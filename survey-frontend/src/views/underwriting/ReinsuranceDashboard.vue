<template>
    <AppLayout>
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Reinsurance Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">A quick view of reinsurers, treaty configuration, and distribution activity.</p>
                </div>
                <button class="inline-flex items-center justify-center gap-2 rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700" @click="loadDashboard">
                    <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" /> Refresh
                </button>
            </div>

            <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-300">{{ error }}</div>

            <AppCard v-if="alerts.length" title="Limit alerts" subtitle="Saved calculations exceeding configured maximum limits">
                <div class="space-y-3">
                    <div v-for="(alert, index) in alerts" :key="`${alert.label}-${alert.department}-${alert.product}-${index}`" class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-900/50 dark:bg-amber-900/20">
                        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div class="min-w-0 text-sm"><p class="font-semibold text-amber-900 dark:text-amber-200">{{ alert.label }} limit exceeded</p><p class="mt-0.5 text-amber-800 dark:text-amber-300">{{ alert.department }} · {{ alert.product }} · {{ alert.year }}</p><p class="mt-1 text-amber-700 dark:text-amber-300">Value {{ formatAmount(alert.value) }} exceeds maximum {{ formatAmount(alert.limit) }}</p></div>
                    </div>
                </div>
            </AppCard>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Reinsurers" :value="kpis.companies" subtext="Registered companies" :icon="Building2" tone="indigo" />
                <KpiCard label="Treaty Setups" :value="kpis.treaty_setups" subtext="Department/product rules" :icon="Settings2" tone="sky" />
                <KpiCard label="Share Distributions" :value="kpis.share_distributions" subtext="Configured placements" :icon="Share2" tone="amber" />
                <KpiCard label="Calculation Scopes" :value="kpis.calculation_scopes" subtext="Saved calculation sets" :icon="Calculator" tone="emerald" />
            </div>

            <div class="grid grid-cols-1 gap-4">
                <AppCard title="Quick actions" subtitle="Open a reinsurance workspace">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <RouterLink v-for="action in actions" :key="action.to" :to="action.to" class="flex items-center gap-3 rounded-lg border border-gray-200 p-3 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-gray-700 dark:hover:border-indigo-700 dark:hover:bg-indigo-900/20">
                            <component :is="action.icon" class="h-5 w-5 text-indigo-600" />
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ action.label }}</span>
                            <ArrowUpRight class="ml-auto h-4 w-4 text-gray-400" />
                        </RouterLink>
                    </div>
                </AppCard>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <AppCard title="Recent share distributions" subtitle="Latest configured reinsurer placements">
                    <div v-if="loading" class="py-8 text-center text-sm text-gray-500">Loading...</div>
                    <div v-else-if="!recentDistributions.length" class="py-8 text-center text-sm text-gray-500">No share distributions yet.</div>
                    <div v-else class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead><tr class="border-b text-xs uppercase text-gray-500 dark:border-gray-700"><th class="px-2 py-2">Company</th><th class="px-2 py-2">Product</th><th class="px-2 py-2">Share</th><th class="px-2 py-2">Year</th></tr></thead><tbody><tr v-for="row in recentDistributions" :key="row.id" class="border-b last:border-0 dark:border-gray-800"><td class="px-2 py-3 font-medium text-gray-800 dark:text-gray-200">{{ row.company?.company_name || '—' }}</td><td class="px-2 py-3 text-gray-600 dark:text-gray-400">{{ row.product?.product_name || '—' }}</td><td class="px-2 py-3 text-gray-600 dark:text-gray-400">{{ row.share_percent ?? '—' }}%</td><td class="px-2 py-3 text-gray-600 dark:text-gray-400">{{ row.year || '—' }}</td></tr></tbody></table></div>
                </AppCard>
                <AppCard title="Recent treaty setups" subtitle="Latest department and product configuration">
                    <div v-if="loading" class="py-8 text-center text-sm text-gray-500">Loading...</div>
                    <div v-else-if="!recentSetups.length" class="py-8 text-center text-sm text-gray-500">No treaty setups yet.</div>
                    <div v-else class="space-y-3"><div v-for="row in recentSetups" :key="row.id" class="flex items-center justify-between border-b pb-3 last:border-0 last:pb-0 dark:border-gray-800"><div><p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ row.product?.product_name || 'Product' }}</p><p class="text-xs text-gray-500">{{ row.department?.name || 'Department' }} · {{ row.year || 'No year' }}</p></div><span class="rounded-full bg-indigo-50 px-2 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">{{ row.risk_type || 'Configured' }}</span></div></div>
                </AppCard>
            </div>

        </div>
    </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { AlertTriangle, ArrowUpRight, Building2, Calculator, RefreshCw, Settings2, Share2 } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import KpiCard from '@/components/ui/KpiCard.vue'
import api from '@/lib/axios'

const loading = ref(false)
const error = ref('')
const kpis = ref({ companies: 0, treaty_setups: 0, share_distributions: 0, calculation_scopes: 0 })
const alerts = ref([])
const recentDistributions = ref([])
const recentSetups = ref([])
const actions = [
    { label: 'Reinsurance & Broker Management', to: '/underwriting/reinsurance', icon: Building2 },
    { label: 'Treaty Setup', to: '/underwriting/reinsurance-settings', icon: Settings2 },
    { label: 'Share Distribution', to: '/underwriting/reinsurance-share-distribution', icon: Share2 },
    { label: 'Distribution', to: '/underwriting/reinsurance-distribution', icon: Share2 },
    { label: 'Reinsurance Calculation', to: '/underwriting/reinsurance-calculation', icon: Calculator },
]

const formatAmount = value => new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(Number(value) || 0)

const loadDashboard = async () => {
    loading.value = true
    error.value = ''
    try {
        const { data } = await api.get('/api/reinsurance-dashboard')
        kpis.value = { ...kpis.value, ...data.kpis }
        alerts.value = data.alerts || []
        recentDistributions.value = data.recent_distributions || []
        recentSetups.value = data.recent_setups || []
    } catch (err) {
        error.value = err.response?.data?.message || 'Unable to load the reinsurance dashboard.'
    } finally {
        loading.value = false
    }
}

useReloadOnReturn(() => loadDashboard())
onMounted(loadDashboard)
</script>
