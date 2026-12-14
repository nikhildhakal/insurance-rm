<script setup>
import { computed, onMounted, watch } from 'vue'
import { isStampExempt, resolveStampDuty, vatRateFor } from '@/lib/policyPremiumSummary'
import {
    loadPropertyRates,
    propertyRateFor,
    propertyRateSignalFor,
} from '@/components/underwriting/templates/data/schedule7Relations'
import { useSiteSettingsStore } from '@/stores/siteSettings'

// Per-property premium breakdown for floating property policies, laid out like
// the "Total Premium Calculation" table on the property schedule.
const props = defineProps({
    policy: { type: Object, required: true },
    vatSetting: { type: Object, default: null },
})
const siteSettings = useSiteSettingsStore()

onMounted(() => {
    loadPropertyRates().catch(() => {})
})

const number = (value) => {
    const parsed = Number(String(value ?? '').replace(/,/g, ''))
    return Number.isFinite(parsed) ? parsed : 0
}
const hasValue = (value) => value !== '' && value !== null && value !== undefined
const keyValue = (record, test) => {
    const key = Object.keys(record || {}).find(test)
    return key ? record[key] : undefined
}

// The last calculated field row is the property's net premium (the "Total" row).
const calculatedPremium = (record) => {
    const rows = Array.isArray(record?.calculation_data) ? record.calculation_data : []
    const fieldRows = rows.filter((row) => row?.row_type === 'field' && !row.showif_hidden)
    const last = fieldRows[fieldRows.length - 1]
    return last && hasValue(last.premium_amount) ? number(last.premium_amount) : null
}

const rows = computed(() =>
    (Array.isArray(props.policy.properties) ? props.policy.properties : []).map((record, index) => {
        const risk = keyValue(record, (key) => /^nature_of_risk_\d+$/.test(key)) || {}
        const sumInsured = number(keyValue(record, (key) => key.startsWith('total_sum_insured_')))
        const savedRate = keyValue(record, (key) => key.startsWith('nature_of_risk_') && key.endsWith('_rate'))
        const rate = hasValue(savedRate) ? number(savedRate) : number(propertyRateFor(risk.property_rate_id))
        const premium = calculatedPremium(record) ?? (sumInsured * rate) / 1000
        return {
            key: `floating-property-summary-${index}`,
            label: `Property ${record.order || index + 1}`,
            rateCode: risk.risk_nature_id ?? '',
            riskCode: propertyRateSignalFor(risk.property_rate_id) || risk.property_rate_id || '',
            sumInsured,
            rate,
            premium,
        }
    }),
)

const totalPremium = computed(() => rows.value.reduce((sum, row) => sum + row.premium, 0))
const totalSumInsured = computed(() => rows.value.reduce((sum, row) => sum + row.sumInsured, 0))
const vatRate = computed(() => vatRateFor(props.vatSetting))
const vatAmount = computed(() => Number(((totalPremium.value * vatRate.value) / 100).toFixed(2)))
const stampDuty = computed(() =>
    isStampExempt(props.policy)
        ? 0
        : resolveStampDuty(props.policy.policy_summary, siteSettings.defaultStampDuty),
)
const grandTotal = computed(() => totalPremium.value + vatAmount.value + stampDuty.value)
const emit = defineEmits(['totals'])
watch(
    () => ({ premium: totalPremium.value, vat: vatAmount.value, stampDuty: stampDuty.value, total: grandTotal.value }),
    (totals) => emit('totals', totals),
    { immediate: true },
)

const amount = (value) =>
    Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const text = (value) => (hasValue(value) ? value : '—')
</script>

<template>
    <section
        v-if="rows.length"
        class="rounded-xl border border-sky-300 bg-sky-100/80 p-2 shadow-md shadow-sky-200/50 dark:border-sky-800 dark:bg-sky-950/40 dark:shadow-black/20"
    >
        <p class="mb-2 font-semibold text-slate-800 dark:text-slate-100">Property-wise Premium Summary</p>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-left uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <tr>
                        <th class="px-2 py-1.5 font-medium">S.N.</th>
                        <th class="px-2 py-1.5 font-medium">Description</th>
                        <th class="px-2 py-1.5 font-medium">Rate Code</th>
                        <th class="px-2 py-1.5 font-medium">Risk Code</th>
                        <th class="px-2 py-1.5 text-right font-medium">Sum Insured</th>
                        <th class="px-2 py-1.5 text-right font-medium">Premium Rate (per thousand)</th>
                        <th class="px-2 py-1.5 text-right font-medium">Premium</th>
                    </tr>
                </thead>
                <tbody class="text-slate-700 dark:text-slate-200">
                    <tr v-for="(row, index) in rows" :key="row.key" class="border-t border-slate-200 dark:border-slate-700">
                        <td class="px-2 py-1.5">{{ index + 1 }}.</td>
                        <td class="px-2 py-1.5 font-medium">{{ row.label }}</td>
                        <td class="px-2 py-1.5">{{ text(row.rateCode) }}</td>
                        <td class="px-2 py-1.5">{{ text(row.riskCode) }}</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(row.sumInsured) }}</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ row.rate || '—' }}</td>
                        <td class="px-2 py-1.5 text-right font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ amount(row.premium) }}</td>
                    </tr>
                </tbody>
                <tfoot class="font-semibold text-slate-800 dark:text-slate-100">
                    <tr class="border-t border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        <td class="px-2 py-1.5" colspan="4">Total Premium</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(totalSumInsured) }}</td>
                        <td class="px-2 py-1.5"></td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(totalPremium) }}</td>
                    </tr>
                    <tr class="border-t border-slate-200 dark:border-slate-700">
                        <td class="px-2 py-1.5" colspan="6">Value Added Tax ({{ vatRate }}%)</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(vatAmount) }}</td>
                    </tr>
                    <tr class="border-t border-slate-200 dark:border-slate-700">
                        <td class="px-2 py-1.5" colspan="6">Stamp Duty</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(stampDuty) }}</td>
                    </tr>
                    <tr class="border-t border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        <td class="px-2 py-1.5" colspan="6">Grand Total</td>
                        <td class="px-2 py-1.5 text-right tabular-nums">{{ amount(grandTotal) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</template>
