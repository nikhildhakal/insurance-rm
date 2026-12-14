<script setup>
import { computed, onMounted, watch } from 'vue'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  policy: { type: Object, default: () => ({}) },
  formulaOptions: { type: Array, default: () => [] },
})
const emit = defineEmits(['calculation-rows'])

const valueOf = (value) => {
  if (value && typeof value === 'object') return value.value ?? value.code ?? value.name ?? value.label ?? ''
  return value ?? ''
}

const selectedPlan = computed(() => {
  const entry = Object.entries(props.policy || {}).find(([key]) => /(?:^|_)plan(?:$|_)/i.test(key))
  return String(valueOf(entry?.[1]) || '').trim()
})

const selectedArea = computed(() => {
  const entry = Object.entries(props.policy || {}).find(([key]) => /(?:^|_)area(?:$|_)/i.test(key))
  return String(valueOf(entry?.[1]) || '').trim()
})

const policyNumber = (patterns, fallback = 0) => {
  const entry = Object.entries(props.policy || {}).find(([key]) => patterns.some((pattern) => pattern.test(key)))
  const value = Number(valueOf(entry?.[1]))
  return Number.isFinite(value) ? value : fallback
}

const travelDays = computed(() => policyNumber([/travel.*days/i, /no.*days/i, /policy_period_days/i]))
const age = computed(() => policyNumber([/^age$/i, /(?:^|_)age(?:$|_)/i]))

const currency = computed(() => {
  const configured = props.formulaOptions.find((formula) => formula.formula_config?.travel_matrix?.currency)
  if (configured?.formula_config?.travel_matrix?.currency) return configured.formula_config.travel_matrix.currency
  const entry = Object.entries(props.policy || {}).find(([key]) => /currency/i.test(key) && !/exchange/i.test(key))
  const value = String(valueOf(entry?.[1]) || '').trim()
  return value || 'USD'
})

const decode = (row) => {
  try {
    const value = JSON.parse(row.custom_formula_expression || '{}')
    return value && typeof value === 'object' ? value : {}
  } catch {
    return {}
  }
}
const rowPlan = (row, item) => {
  const key = String(row.field_key || row.field_id || '')
  return key.match(/^travel_benefit_(.+)_\d+$/)?.[1] ?? item.plan ?? row.plan
}
const normalizePlan = (value) => String(value ?? '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '')

const travelRows = computed(() => {
  const plan = normalizePlan(selectedPlan.value)
  const rows = props.rows
    .map((row, index) => ({ row, index, item: decode(row) }))
    .filter(({ row, item }) => {
      const rowPlanValue = normalizePlan(rowPlan(row, item))
      const key = normalizePlan(row.field_key || row.field_id)
      return !plan || rowPlanValue === plan || key.includes(`travelbenefit${plan}`)
    })
    .sort((a, b) => Number(a.row.sort_order || 0) - Number(b.row.sort_order || 0))
  const result = []
  for (let i = 0; i < rows.length; ) {
    let end = i + 1
    while (end < rows.length && !String(rows[end].item.section || '').trim()) end += 1
    rows.slice(i, end).forEach((entry, offset) => result.push({ ...entry, showSection: offset === 0, sectionRowspan: end - i }))
    i = end
  }
  return result
})

const matchingTable = computed(() => {
  const normalize = (value) => String(value ?? '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '')
  for (const formula of props.formulaOptions) {
    const matrix = formula.formula_config?.travel_matrix
    if (!matrix?.tables) continue
    const planKey = Object.keys(matrix.tables).find((key) => normalize(key) === normalize(selectedPlan.value))
    const planTable = matrix.tables[planKey]
    if (!planTable) continue
    const areaKey = Object.keys(planTable).find((key) => normalize(key) === normalize(selectedArea.value))
    if (planTable[areaKey]) return planTable[areaKey]
  }
  return null
})

const formulaPremium = computed(() => {
  const table = matchingTable.value
  if (!table) return null
  const ageIndex = (table.age_bands || []).findIndex((band) => age.value >= Number(band.min) && age.value <= Number(band.max))
  const period = (table.periods || []).find((item) => travelDays.value >= Number(item.min) && travelDays.value <= Number(item.max))
  if (!period) return null
  const amount = period.amounts?.[ageIndex >= 0 ? ageIndex : 0]
  return amount === undefined || amount === null || amount === '' ? null : number(amount)
})

const number = (value) => {
  const result = Number(String(value ?? '').replace(/,/g, ''))
  return Number.isFinite(result) ? result : 0
}
const total = (item) => number(item.premiumUsd) * number(item.exchangeRate)
const exchangeRateValue = computed(() => props.policy.travel_exchange_rate ?? travelRows.value[0]?.item.exchangeRate ?? '')
const exchangeRate = computed(() => number(exchangeRateValue.value))
const formulaTotal = computed(() => formulaPremium.value === null ? null : formulaPremium.value * exchangeRate.value)
const format = (value) => number(value).toFixed(2)

function update(index, key, value) {
  const source = props.rows[index]
  const item = { ...decode(source), [key]: value }
  const premium = number(item.premiumUsd)
  const exchangeRate = number(item.exchangeRate)
  const next = {
    ...source,
    rate: premium,
    premium_amount: premium * exchangeRate,
    custom_formula_expression: JSON.stringify({ ...item, totalNpr: premium * exchangeRate }),
  }
  if (key === 'exchangeRate') props.policy.travel_exchange_rate = value
  props.rows[index] = next
  emitCalculatedRows()
}

function emitCalculatedRows() {
  // Formula rules load asynchronously; calculating earlier would overwrite saved values with zeros.
  if (!props.formulaOptions.length || !travelRows.value.length) return
  const calculatedRows = travelRows.value.map(({ row, item }, rowIndex) => ({
    ...row,
    risk_description_resolved: item.benefit || row.risk_description,
    rate: rowIndex === 0 && formulaPremium.value !== null ? formulaPremium.value : number(item.premiumUsd),
    premium_amount: rowIndex === 0 && formulaTotal.value !== null ? formulaTotal.value : total(item),
  }))
  emit('calculation-rows', calculatedRows)
}

onMounted(emitCalculatedRows)
watch([travelRows, formulaPremium, () => props.formulaOptions.length, selectedPlan, selectedArea, travelDays, age], emitCalculatedRows, { deep: true })
</script>

<template>
  <section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">
        {{ selectedPlan || 'Travel Insurance Plan' }}
      </h3>
      <span class="text-sm text-gray-500 dark:text-gray-400">Premium currency: {{ currency }}</span>
    </div>

    <div v-if="travelRows.length" class="grid grid-cols-1 gap-2 rounded-lg border border-sky-200 bg-sky-50/40 p-2 dark:border-sky-900 dark:bg-sky-950/20 sm:grid-cols-3">
      <div class="rounded-md bg-white/60 px-3 py-2 text-center dark:bg-slate-900/40"><p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Total premium ({{ currency }})</p><p class="mt-0.5 text-base font-semibold tabular-nums">{{ format(formulaPremium ?? 0) }}</p></div>
      <label class="rounded-md bg-white/60 px-3 py-2 dark:bg-slate-900/40"><span class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Exchange rate</span><input :value="exchangeRateValue" type="number" step="any" class="mt-1 block h-8 w-full rounded border border-slate-300 bg-white px-2 text-right text-sm dark:border-slate-600 dark:bg-slate-800" @input="update(travelRows[0].index, 'exchangeRate', $event.target.value)" /></label>
      <div class="rounded-md bg-white/60 px-3 py-2 text-center dark:bg-slate-900/40"><p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Premium (NPR)</p><p class="mt-0.5 text-base font-semibold tabular-nums">{{ format(formulaTotal ?? 0) }}</p></div>
    </div>

    <div v-if="!travelRows.length" class="rounded border border-dashed border-slate-300 p-4 text-sm text-gray-500 dark:border-slate-700">
      No risk and premium rates are configured for the selected plan.
    </div>
    <div v-else class="overflow-x-auto">
      <table class="calc-sheet-table w-full min-w-[700px] table-fixed border-collapse bg-white text-sm dark:bg-gray-900">
        <thead class="bg-sky-50/60 text-gray-700 dark:bg-gray-800/60 dark:text-gray-200">
          <tr>
            <th class="sheet-head calc-dark-border text-left">Section</th>
            <th class="sheet-head calc-dark-border text-left">Benefit / Risk</th>
            <th class="sheet-head calc-dark-border text-left">Max. Sum Insured</th>
            <th class="sheet-head calc-dark-border text-left">Excess</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="entry in travelRows" :key="entry.row.field_key">
            <td v-if="entry.showSection" class="cell" :rowspan="entry.sectionRowspan">{{ entry.item.section || '' }}</td>
            <td class="cell break-words">{{ entry.item.benefit || entry.row.risk_description || '' }}</td>
            <td class="cell break-words">{{ entry.item.maxSumInsured || '' }}</td>
            <td class="cell break-words">{{ entry.item.excess || '' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.cell { border: 1px solid rgb(226 232 240); padding: 0.5rem 0.75rem; min-height: 36px; }
.sheet-head { border: 1px solid rgb(203 213 225); padding: 0.5rem 0.75rem; }
:global(.dark) .cell, :global(.dark) .sheet-head { border-color: rgb(15 23 42); }
</style>
