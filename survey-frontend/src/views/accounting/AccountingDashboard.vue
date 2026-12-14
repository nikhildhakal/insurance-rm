<template>
    <AppLayout>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Accounting Dashboard</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ periodSubtitle }}</p>
            </div>
            <div class="w-full sm:w-48">
                <AppSelect v-model="fiscalYearId" label="Fiscal Year" :options="fiscalYearOptions"
                    placeholder="This month" :sort-options="false" :highlight-required="false" clearable />
            </div>
        </div>
        <template v-if="ready">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <KpiCard
                :label="`Vouchers · ${periodLabel}`"
                :value="kpis.vouchers.count"
                :trend-pct="kpis.vouchers.trend_pct"
                :icon="Receipt"
                tone="indigo"
            />

            <KpiCard
                label="Debit / Credit Volume"
                :value="formatCurrency(kpis.debit_credit.total_debit)"
                :subtext="`Credit: ${formatCurrency(kpis.debit_credit.total_credit)}`"
                :badge-text="kpis.debit_credit.is_balanced ? 'Balanced' : `Off by ${formatCurrency(kpis.debit_credit.difference)}`"
                :badge-tone="kpis.debit_credit.is_balanced ? 'success' : 'danger'"
                :icon="TrendingUp"
                tone="sky"
            />

            <KpiCard
                label="Net Financial Position"
                :value="formatCurrency(kpis.net_position.net_position)"
                :subtext="`Assets ${formatCurrency(kpis.net_position.assets)}`"
                :secondSubtext="`Liabilities ${formatCurrency(kpis.net_position.liabilities)}`"
                :icon="Landmark"
                :tone="kpis.net_position.net_position >= 0 ? 'emerald' : 'red'"
            />

            <KpiCard
                label="Account Coverage"
                :value="`${kpis.account_coverage.active} / ${kpis.account_coverage.total}`"
                subtext="Accounts with activity"
                :secondSubtext="periodLabel"
                :icon="BookOpen"
                tone="indigo"
            />
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mt-4">
            <div class="lg:col-span-2">
                <IncomeExpenseTrendChart v-bind="widgetProps" />
            </div>
            <div class="lg:col-span-2">
                <RecentVouchers v-bind="widgetProps" />
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mt-4">
            <div class="lg:col-span-2">
                <BalanceSheetSnapshot v-bind="widgetProps" />
            </div>
            <div class="lg:col-span-2">
                <CoaDonut v-bind="widgetProps" />
            </div>
        </div>
        </template>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Receipt, TrendingUp, Landmark, BookOpen } from 'lucide-vue-next'
import KpiCard from '@/components/ui/KpiCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { formatAdDate } from '@/lib/dateFormats'
import AppLayout from '@/layouts/AppLayout.vue'
import IncomeExpenseTrendChart from '@/components/accounting/IncomeExpenseTrendChart.vue'
import RecentVouchers from '@/components/accounting/RecentVouchers.vue'
import BalanceSheetSnapshot from '@/components/accounting/BalanceSheetSnapshot.vue'
import CoaDonut from '@/components/accounting/CoaDonut.vue'

const kpis = ref({
    vouchers: { count: 0, trend_pct: null },
    debit_credit: { total_debit: 0, total_credit: 0, difference: 0, is_balanced: true },
    net_position: { assets: 0, liabilities: 0, net_position: 0 },
    account_coverage: { active: 0, total: 0 },
})

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(value || 0)

// Fiscal year filter: starts on the default fiscal year; cleared = this month.
const fiscalYears = ref([])
const fiscalYearId = ref('')
const ready = ref(false)

const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const selectedFiscalYear = computed(() => fiscalYears.value.find(year => String(year.id) === String(fiscalYearId.value)))
const periodLabel = computed(() => (selectedFiscalYear.value ? `FY ${selectedFiscalYear.value.fiscal_year}` : 'This month'))
const periodSubtitle = computed(() => {
    const from = kpis.value.period?.from
    const to = kpis.value.period?.to
    return from && to ? `${periodLabel.value} · ${formatAdDate(from)} to ${formatAdDate(to)}` : periodLabel.value
})
const widgetProps = computed(() => ({ fiscalYearId: fiscalYearId.value ? String(fiscalYearId.value) : '', periodLabel: periodLabel.value }))

const loadKpis = async (range = 'this_month') => {
    const params = { range }
    if (fiscalYearId.value) params.fiscal_year_id = fiscalYearId.value
    const { data } = await api.get('/api/accounting/dashboard/kpis', { params })
    kpis.value = data
}

watch(fiscalYearId, () => { if (ready.value) loadKpis() })

onMounted(async () => {
    try {
        const { data } = await api.get('/api/transaction-entries/fiscal-years')
        fiscalYears.value = Array.isArray(data) ? data : []
        const current = fiscalYears.value.find(year => year.is_default)
        if (current) fiscalYearId.value = String(current.id)
    } catch {
        fiscalYears.value = []
    }
    ready.value = true
    await loadKpis()
})

defineExpose({ loadKpis })
</script>