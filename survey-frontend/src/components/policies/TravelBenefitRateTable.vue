<script setup>
import { computed, reactive, watch } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'

const props = defineProps({
  plans: { type: Array, default: () => [] },
  rows: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:rows'])

const defaults = [
  ['A', 'Personal Accident', 'USD 10,000', 'Nil'],
  ['B', 'Emergency Medical Expenses and Emergency Medical Evacuation and Air Ambulance Expenses', 'USD 50,000', '$100'],
  ['', 'Emergency Dental Care', 'USD 50', 'Nil'],
  ['', 'Repatriation of Mortal Remains', 'Covered', '$100'],
  ['C', 'Hospital Benefits: USD 10 per each 24 hours of Hospitalisation up to max of USD 100', 'USD 250', '24 Hours'],
  ['D', 'Loss of Passport', 'USD 100', 'Nil'],
  ['E', 'Personal Liability', 'USD 25,000', '$250 in respect of Property Damaged only'],
  ['F', 'Travel Delay', 'USD 10 per hour, up to a max. of USD 50', '12 hours'],
  ['G', 'Hi-Jack', 'USD 50 per day up to maximum USD 500', '24 hours'],
]
const tables = reactive({})
let hydrated = false
const normalizedPlans = computed(() => (props.plans.length ? props.plans : [{ value: 'default', label: 'Travel Plan' }]))
const makeRows = () => defaults.map(([section, benefit, maxSumInsured, excess]) => ({ section, benefit, maxSumInsured, excess, premiumUsd: '', exchangeRate: '', totalNpr: 0 }))
const encodeRows = () => Object.entries(tables).flatMap(([plan, items]) => items.map((item, index) => ({
  field_id: `travel_benefit_${plan}_${index}`,
  field_key: `travel_benefit_${plan}_${index}`,
  risk_description: item.benefit || `Travel benefit ${index + 1}`,
  row_type: 'field',
  rate: Number(item.premiumUsd || 0),
  rate_type: 'fixed',
  custom_formula_expression: JSON.stringify({ ...item, plan }),
  sort_order: Object.keys(tables).indexOf(plan) * defaults.length + index + 1,
})))
watch(() => [props.plans, props.rows], () => {
  if (hydrated) return
  const stored = props.rows.filter((row) => String(row.field_key || '').startsWith('travel_benefit_'))
  normalizedPlans.value.forEach((plan) => {
    if (tables[plan.value]) return
    const saved = stored.filter((row) => String(row.field_key).startsWith(`travel_benefit_${plan.value}_`)).map((row) => {
      try { return JSON.parse(row.custom_formula_expression) } catch { return null }
    }).filter(Boolean)
    tables[plan.value] = saved.length ? saved : makeRows()
  })
  emit('update:rows', encodeRows())
  hydrated = true
}, { immediate: true, deep: true })
const patch = (plan, index, key, value) => {
  tables[plan][index][key] = value
  if (key === 'premiumUsd' || key === 'exchangeRate') tables[plan][index].totalNpr = Number(tables[plan][index].premiumUsd || 0) * Number(tables[plan][index].exchangeRate || 0)
  emit('update:rows', encodeRows())
}
const sectionRows = (plan) => {
  const rows = tables[plan] || []
  return rows.map((item, index) => {
    let rowspan = 1
    if (item.section) while (rows[index + rowspan] && !rows[index + rowspan].section) rowspan += 1
    return { item, index, showSection: Boolean(item.section), sectionRowspan: rowspan }
  })
}
</script>

<template>
  <div class="space-y-6">
    <section v-for="plan in normalizedPlans" :key="plan.value" class="rounded-xl border border-sky-200 p-4 dark:border-sky-900">
      <h3 class="mb-3 text-base font-bold">{{ plan.label }}</h3>
      <div class="overflow-x-auto"><table class="min-w-[800px] w-full border-collapse text-sm"><thead><tr class="bg-gray-100 dark:bg-gray-800"><th class="border p-2">Section</th><th class="border p-2 text-left">Benefit</th><th class="border p-2">Max. Sum Insured</th><th class="border p-2">Excess</th></tr></thead><tbody><tr v-for="entry in sectionRows(plan.value)" :key="entry.index"><td v-if="entry.showSection" class="border p-1" :rowspan="entry.sectionRowspan"><AppInput :model-value="entry.item.section" @update:model-value="patch(plan.value, entry.index, 'section', $event)" /></td><td class="border p-1"><AppInput :model-value="entry.item.benefit" @update:model-value="patch(plan.value, entry.index, 'benefit', $event)" /></td><td class="border p-1"><AppInput :model-value="entry.item.maxSumInsured" @update:model-value="patch(plan.value, entry.index, 'maxSumInsured', $event)" /></td><td class="border p-1"><AppInput :model-value="entry.item.excess" @update:model-value="patch(plan.value, entry.index, 'excess', $event)" /></td></tr></tbody></table></div>
    </section>
  </div>
</template>
