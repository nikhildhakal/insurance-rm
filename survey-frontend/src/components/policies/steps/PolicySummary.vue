<script setup>
import { computed, ref, watch } from 'vue'
import api from '@/lib/axios'
import AppInput from '@/components/ui/AppInput.vue'
import {
    addDaysToAdDate,
    calculatePolicyPeriodDuration,
} from '@/lib/policyEffectiveDuration'
import { buildPolicyPremiumSummary, isStampExempt, resolveStampDuty } from '@/lib/policyPremiumSummary'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const props = defineProps({
    policy: { type: Object, required: true },
    riskRows: { type: Array, default: () => [] },
    summarySettings: { type: Object, default: null },
    vatSetting: { type: Object, default: null },
    isTravelInsuranceProduct: { type: Boolean, default: false },
    isMarineInsuranceClass: { type: Boolean, default: false },
    formulaOptions: { type: Array, default: () => [] },
    fieldDefinitions: { type: Array, default: () => [] },
    // Live totals from the property-wise summary (floating property products).
    totalsOverride: { type: Object, default: null },
})
const siteSettings = useSiteSettingsStore()

const lastRiskRows = computed(() => props.riskRows.slice(-4))
const savedAgeGroupRows = computed(() =>
    (props.policy.policy_summary?.age_group_rows || []).map((row) => ({
        description: row.description,
        sumInsured: row.sum_insured,
        goatCount: row.goat_count ?? 0,
        rate: row.rate,
        premium: row.premium_amount,
    })),
)
// VAT label with its rate in brackets, e.g. "VAT (13%)".
const vatLabel = (label, rate) => (rate === undefined || rate === null || rate === '' ? label : `${label} (${Number(rate)}%)`)

const savedSummaryRows = computed(() => {
    const summary = props.policy.policy_summary
    if (!summary) return []
    const dynamicRows = (summary.dynamic_rows || []).map((row) => ({
        description: row.description,
        amount: row.premium_amount,
    }))
    const legacyPremiumAmount = summary.vat?.base_amount !== undefined
        ? Number(summary.vat.base_amount || 0)
        : dynamicRows.reduce((sum, row) => sum + Number(row.amount || 0), 0)
    const hasSinglePremiumSource = summary.premium_total && !Array.isArray(summary.premium_total.source_field_ids)
    const premiumTotalRow = {
        description: summary.premium_total?.description || 'Total Premium',
        amount: hasSinglePremiumSource ? (summary.premium_total.amount ?? legacyPremiumAmount) : legacyPremiumAmount,
    }
    const vatRow = summary.vat ? { description: vatLabel(summary.vat.description, summary.vat.rate), amount: summary.vat.amount } : null
    const stampDutyRow = summary.stamp_duty ? { description: summary.stamp_duty.description, amount: summary.stamp_duty.amount } : null
    const totalAmount = Number(premiumTotalRow.amount || 0) +
        Number(vatRow?.amount || 0) + Number(stampDutyRow?.amount || 0)
    return [
        ...dynamicRows,
        ...(summary.premium_total || summary.vat || summary.stamp_duty ? [premiumTotalRow] : []),
        ...(vatRow ? [vatRow] : []),
        ...(stampDutyRow ? [stampDutyRow] : []),
        ...(summary.total || stampDutyRow ? [{
            description: summary.total?.description || 'Total',
            amount: hasSinglePremiumSource ? (summary.total?.amount ?? totalAmount) : totalAmount,
        }] : []),
    ]
})
const summaryRows = computed(() => {
    const o = props.totalsOverride
    if (o) return [
        { description: 'Total Premium', amount: o.premium },
        { description: 'VAT', amount: o.vat },
        { description: 'Stamp Duty', amount: o.stampDuty },
        { description: 'Total', amount: o.total },
    ]
    const isTravel = props.isTravelInsuranceProduct || Object.values(props.policy || {}).some((value) => /travel insurance/i.test(String(value)))
    if (isTravel) {
        const valueOf = (value) => value && typeof value === 'object' ? value.value ?? value.code ?? value.name ?? value.label ?? '' : value ?? ''
        const normalize = (value) => String(value ?? '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '')
        const policyEntry = (patterns) => Object.entries(props.policy || {}).find(([key]) => patterns.some((pattern) => pattern.test(key)))?.[1]
        const plan = valueOf(props.policy.plan || Object.entries(props.policy).find(([key]) => /(?:^|_)plan(?:$|_)/i.test(key))?.[1])
        const selectedRows = props.riskRows.filter((row) => normalize(row.field_key).includes(`travelbenefit${normalize(plan)}`))
        const first = selectedRows[0]
        let item
        try { item = JSON.parse(first?.custom_formula_expression || '{}') } catch { item = {} }
        const currency = item.currency || props.formulaOptions.find((formula) => formula.formula_config?.travel_matrix?.currency)?.formula_config?.travel_matrix?.currency || 'USD'
        const exchangeRate = Number(props.policy.travel_exchange_rate ?? item.exchangeRate ?? 0)
        const area = valueOf(props.policy.area || Object.entries(props.policy).find(([key]) => /(?:^|_)area(?:$|_)/i.test(key))?.[1])
        const days = Number(valueOf(props.policy.number_of_days || props.policy.no_of_days || props.policy.travel_days || props.policy.policy_period_days || policyEntry([/travel.*days/i, /no.*days/i, /policy_period_days/i])) || 0)
        const age = Number(valueOf(props.policy.age || policyEntry([/^age$/i, /(?:^|_)age(?:$|_)/i, /insured.*age/i])) || 0)
        const matrix = props.formulaOptions.map((formula) => formula.formula_config?.travel_matrix).find((value) => value?.tables)
        const planTable = matrix?.tables?.[plan] || Object.entries(matrix?.tables || {}).find(([key]) => normalize(key) === normalize(plan))?.[1]
        const areaTable = planTable?.[area] || Object.entries(planTable || {}).find(([key]) => normalize(key) === normalize(area))?.[1]
        const ageIndex = (areaTable?.age_bands || []).findIndex((band) => age >= Number(band.min) && age <= Number(band.max))
        const period = (areaTable?.periods || []).find((entry) => days >= Number(entry.min) && days <= Number(entry.max))
        const matrixPremium = period?.amounts?.[ageIndex >= 0 ? ageIndex : 0]
        const premium = Number(matrixPremium ?? first?.rate ?? item.premiumUsd ?? 0)
        // Rows/formulas may not be loaded on this step (refresh): use the persisted travel summary.
        const saved = props.policy.policy_summary
        const useSaved = !premium && Number(saved?.premium_total?.amount) > 0
        const premiumNpr = useSaved ? Number(saved.premium_total.amount) : premium * exchangeRate
        const premiumUsd = useSaved ? (exchangeRate ? premiumNpr / exchangeRate : 0) : premium
        const vat = Math.round(premiumNpr * 13) / 100
        const calculatedStampDuty = isStampExempt(props.policy)
            ? 0
            : props.summarySettings?.stamp_duty?.formula?.trim()
            ? buildPolicyPremiumSummary({
                settings: props.summarySettings,
                rows: props.riskRows,
                policy: props.policy,
                vatSetting: props.vatSetting,
            defaultStampDuty: siteSettings.defaultStampDuty,
            })?.stamp_duty?.amount
            : undefined
        const stampDuty = Number(
            calculatedStampDuty ?? resolveStampDuty(props.policy.policy_summary, siteSettings.defaultStampDuty),
        )
        return [
            { description: `Premium (${currency})`, amount: premiumUsd },
            { description: 'Exchange Rate', amount: exchangeRate },
            { description: 'Premium (NPR)', amount: premiumNpr },
            { description: 'VAT (13%)', amount: vat },
            { description: 'Stamp Duty', amount: stampDuty },
            { description: 'Total', amount: premiumNpr + vat + stampDuty },
        ]
    }
    const hasAgeGroupCalculation = props.summarySettings?.age_group_rate?.enabled
    const live = props.riskRows.length || hasAgeGroupCalculation
        ? buildPolicyPremiumSummary({
            settings: props.summarySettings,
            rows: props.riskRows,
            policy: props.policy,
            vatSetting: props.vatSetting,
            defaultStampDuty: siteSettings.defaultStampDuty,
        })
        : null
    if (live) {
        return [
            ...live.dynamic_rows.map((row) => ({ description: row.description, amount: row.premium_amount })),
            { description: live.premium_total.description, amount: live.premium_total.amount },
            { description: vatLabel(live.vat.description, live.vat.rate), amount: live.vat.amount },
            { description: live.stamp_duty.description, amount: live.stamp_duty.amount },
            { description: live.total.description, amount: live.total.amount },
        ]
    }
    return savedSummaryRows.value
})
const isTravelSummary = computed(() => summaryRows.value.length === 6 && summaryRows.value[1]?.description === 'Exchange Rate')
const premiumCalculationRows = computed(() =>
    !isTravelSummary.value && summaryRows.value.length > 4 ? summaryRows.value.slice(-4) : summaryRows.value,
)
const ageGroupRows = computed(() => {
    if (props.riskRows.length || props.summarySettings?.age_group_rate?.enabled) {
        const live = buildPolicyPremiumSummary({
            settings: props.summarySettings,
            rows: props.riskRows,
            policy: props.policy,
            vatSetting: props.vatSetting,
            defaultStampDuty: siteSettings.defaultStampDuty,
        })
        if (live) {
            return (live.age_group_rows || []).map((row) => ({
                description: row.description,
                sumInsured: row.sum_insured,
                goatCount: row.goat_count,
                rate: row.rate,
                premium: row.premium_amount,
            }))
        }
    }
    return savedAgeGroupRows.value
})
const ageGroupPremiumTotal = computed(() =>
    ageGroupRows.value.reduce((sum, row) => sum + Number(row.premium || 0), 0),
)
const ageGroupGoatTotal = computed(() =>
    ageGroupRows.value.reduce((sum, row) => sum + Number(row.goatCount || 0), 0),
)
const ageGroupSumInsuredTotal = computed(() =>
    ageGroupRows.value.reduce((sum, row) => sum + Number(row.sumInsured || 0), 0),
)
let generatedPeriodTo = ''
const defaultPeriodTo = (value) => addDaysToAdDate(value, 365)
watch(
    () => props.policy.policy_period_from,
    (from) => {
        const next = defaultPeriodTo(from)
        if (!next) return
        if (!props.policy.policy_period_to || props.policy.policy_period_to === generatedPeriodTo) {
            props.policy.policy_period_to = next
            generatedPeriodTo = next
        } else {
            generatedPeriodTo = props.policy.policy_period_to
        }
    },
    { immediate: true },
)
const travelFromKey = computed(() => {
    const field = props.fieldDefinitions.find((item) => /travel\s*period\s*from/i.test(String(item.label || '')))
    return field?.value || Object.keys(props.policy || {}).find((key) => /travel.*period.*from|travel.*from/i.test(key))
})
const travelToKey = computed(() => {
    const field = props.fieldDefinitions.find((item) => /travel\s*period\s*to/i.test(String(item.label || '')))
    return field?.value || Object.keys(props.policy || {}).find((key) => /travel.*period.*to|travel.*to/i.test(key))
})
watch(
    () => [props.isTravelInsuranceProduct, travelFromKey.value, travelToKey.value, props.policy[travelFromKey.value], props.policy[travelToKey.value]],
    () => {
        if (!props.isTravelInsuranceProduct) return
        const from = props.policy[travelFromKey.value]
        const to = props.policy[travelToKey.value]
        if (from) props.policy.policy_period_from = from
        if (to) props.policy.policy_period_to = to
    },
    { immediate: true },
)
const periodDays = computed(() => {
    const from = props.policy.policy_period_from
    const to = props.policy.policy_period_to
    if (!from || !to) return null
    return calculatePolicyPeriodDuration(from, to).elapsedDays
})
watch(periodDays, (days) => {
    props.policy.policy_period_days = days ?? ''
}, { immediate: true })
// Agent commission % comes from the server (fiscal year, class and the agent's agency type).
const commissionInfo = ref({ commission_percentage: null, tds_percentage: null, problem: null })
let commissionRequest = 0
watch(
    () => [props.policy.fiscal_year_id, props.policy.department_id, props.policy.agency],
    async ([fiscalYearId, departmentId, agency]) => {
        const current = ++commissionRequest
        if (!agency) {
            commissionInfo.value = { commission_percentage: null, tds_percentage: null, problem: null }
            return
        }
        try {
            const { data } = await api.get('/api/policy/agent-commission-rates', {
                params: { fiscal_year_id: fiscalYearId || undefined, department_id: departmentId || undefined, agency },
            })
            if (current === commissionRequest) commissionInfo.value = data
        } catch {
            if (current === commissionRequest) commissionInfo.value = { commission_percentage: null, tds_percentage: null, problem: 'Could not load the agent commission rate.' }
        }
    },
    { immediate: true },
)

// Premium the commission is charged on: the commissionable summary rows plus age-wise premium.
// Without tagged rows the commission is on the total premium, as the premium voucher does.
const commissionBase = computed(() => {
    const live = props.summarySettings && (props.riskRows.length || props.summarySettings?.age_group_rate?.enabled)
        ? buildPolicyPremiumSummary({
            settings: props.summarySettings,
            rows: props.riskRows,
            policy: props.policy,
            vatSetting: props.vatSetting,
            defaultStampDuty: siteSettings.defaultStampDuty,
        })
        : null
    if (!live) return null
    const tagged = live.dynamic_rows.filter((row) => row.category)
    if (!tagged.length) return live.premium_total.amount
    const ageGroup = (live.age_group_rows || []).reduce((sum, row) => sum + Number(row.premium_amount || 0), 0)
    return tagged.filter((row) => row.commissionable).reduce((sum, row) => sum + Number(row.premium_amount || 0), 0) + ageGroup
})
const commissionValue = computed(() => {
    const rate = Number(commissionInfo.value.commission_percentage)
    if (commissionBase.value === null || !Number.isFinite(rate) || !commissionInfo.value.commission_percentage) return null
    return Math.round(commissionBase.value * rate) / 100
})
const percentText = (value) => (value === null || value === undefined || value === '' ? '—' : `${amount(value)}%`)

const amount = (value) => {
    const number = Number(value)
    return Number.isFinite(number)
        ? number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : value || '—'
}
</script>

<template>
    <section class="rounded-xl border border-sky-300 bg-sky-100/80 p-2 shadow-md shadow-sky-200/50 dark:border-sky-800 dark:bg-sky-950/40 dark:shadow-black/20">
        <div class="mb-2 flex items-center justify-between gap-3">
            <p class=" font-semibold text-slate-800 dark:text-slate-100">Policy Summary</p>
            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Calculated</span>
        </div>

        <div class="grid grid-cols-1 gap-2 lg:grid-cols-[minmax(240px,0.8fr)_minmax(0,1.4fr)]">
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-1 dark:border-slate-700 dark:bg-slate-800/40">
                <div class="grid grid-cols-2 gap-2">
                    <AppInput v-model="policy.policy_period_from" :label="isMarineInsuranceClass ? 'Voyage From' : 'Policy Period From'" type="date" />
                    <AppInput v-model="policy.policy_period_to" :label="isMarineInsuranceClass ? 'Voyage To' : 'Policy Period To'" type="date" />
                </div>
                <div class="mt-2 flex items-center justify-between rounded-lg bg-white px-2 py-1 shadow-sm dark:bg-slate-900">
                    <span class="text-xs text-slate-500 dark:text-slate-400">Duration</span>
                    <span class="text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ periodDays === null ? '—' : `${periodDays} days` }}</span>
                </div>
            </div>

            <div v-if="ageGroupRows.length || summaryRows.length || lastRiskRows.length" class="min-w-0 space-y-2">
                <div v-if="ageGroupRows.length" class="min-w-0">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Age-wise Premium Summary</p>
                    <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                <tr>
                                    <th class="px-2 py-1.5 font-medium">Age range</th>
                                    <th class="px-2 py-1.5 text-right font-medium">No. of Goats</th>
                                    <th class="px-2 py-1.5 text-right font-medium">Sum Insured</th>
                                    <th class="px-2 py-1.5 text-right font-medium">Rate</th>
                                    <th class="px-2 py-1.5 text-right font-medium">Premium</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in ageGroupRows" :key="`${row.description}-${index}`">
                                    <td class="border-t border-slate-200 px-2 py-1.5 font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200">{{ row.description }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-700 dark:text-slate-200">{{ row.goatCount }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-700 dark:text-slate-200">{{ amount(row.sumInsured) }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-700 dark:border-slate-700 dark:text-slate-200">{{ row.rate === null ? '—' : `${amount(row.rate)}%` }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right font-semibold tabular-nums text-slate-900 dark:border-slate-700 dark:text-slate-100">{{ amount(row.premium) }}</td>
                                </tr>
                                <tr class="bg-slate-50 font-semibold dark:bg-slate-800">
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-slate-800 dark:border-slate-700 dark:text-slate-100">Total Premium</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-800 dark:border-slate-700 dark:text-slate-100">{{ ageGroupGoatTotal }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-800 dark:border-slate-700 dark:text-slate-100">{{ amount(ageGroupSumInsuredTotal) }}</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right text-slate-800 dark:border-slate-700 dark:text-slate-100">—</td>
                                    <td class="border-t border-slate-200 px-2 py-1.5 text-right tabular-nums text-slate-900 dark:border-slate-700 dark:text-slate-100">{{ amount(ageGroupPremiumTotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Premium Calculation</p>
                <table v-if="isTravelSummary" class="w-full overflow-hidden rounded-lg border border-slate-200 text-sm dark:border-slate-700">
                    <thead class="text-left text-xs uppercase text-slate-500"><tr><th class="px-3 py-2">SN.</th><th class="px-3 py-2">Calculation</th><th class="px-3 py-2 text-right">Amount</th></tr></thead>
                    <tbody>
                        <tr v-for="(row, index) in summaryRows" :key="row.description" class="border-t border-slate-200 dark:border-slate-700">
                            <td class="px-3 py-2 text-slate-500">{{ index + 1 }}.</td>
                            <td class="px-3 py-2 font-medium">{{ row.description }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ amount(row.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div v-else class="grid grid-cols-4 gap-1">
                    <div v-if="premiumCalculationRows.length" class="contents">
                        <div v-for="(row, index) in premiumCalculationRows" :key="row.description" class="flex min-w-0 flex-col justify-between gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-1.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <span class="truncate text-[10px] font-medium text-slate-600 dark:text-slate-300">{{ index === 0 ? 'Total Premium' : row.description }}</span>
                            <span class="truncate text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ amount(row.amount) }}</span>
                        </div>
                    </div>
                    <div v-else class="contents">
                        <div v-for="(row, index) in lastRiskRows" :key="row.field_key || row.risk_description_resolved" class="flex min-w-0 flex-col justify-between gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-1.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <span class="truncate text-[12px] font-medium text-slate-600 dark:text-slate-300">{{ index === 0 ? 'Total Premium' : row.risk_description_resolved || row.risk_description || row.particular || row.field_key }}</span>
                            <span class="truncate text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ amount(row.field_key ? policy[row.field_key] : row.premium_amount) }}</span>
                        </div>
                    </div>
                </div>
                <div class="rounded-md border border-slate-200 bg-white px-2 py-1.5 dark:border-slate-700 dark:bg-slate-900">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Agent Commission</p>
                    <div class="grid grid-cols-2 gap-1">
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <span class="truncate text-[10px] font-medium text-slate-600 dark:text-slate-300">Agent Commission %</span>
                            <span class="text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ percentText(commissionInfo.commission_percentage) }}</span>
                        </div>
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <span class="truncate text-[10px] font-medium text-slate-600 dark:text-slate-300">Commission Value</span>
                            <span class="text-xs font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ commissionValue === null ? '—' : amount(commissionValue) }}</span>
                        </div>
                    </div>
                    <p v-if="commissionInfo.problem" class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">{{ commissionInfo.problem }}</p>
                </div>
            </div>
        </div>
    </section>
</template>
