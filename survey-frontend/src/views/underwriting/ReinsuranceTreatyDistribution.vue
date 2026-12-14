<script setup>
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import { Loader2 } from 'lucide-vue-next'
import api from '@/lib/axios'
import ReinsuranceDetailDistribution from './ReinsuranceDetailDistribution.vue'
import { buildDetail, buildDistribution, scopeTreaties } from '@/lib/treatyDistribution'

const props = defineProps({ policy: { type: Object, required: true }, fiscalYear: { type: String, default: '' }, viewOnly: { type: Boolean, default: false } })
const emit = defineEmits(['saved'])

const treaties = ref([]), extras = ref([]), loading = ref(false), saving = ref(false)
const year = computed(() => props.policy.fiscal_year || props.fiscalYear)
const result = computed(() => buildDistribution(treaties.value, props.policy.sum_insured, props.policy.premium))

const format = (v, digits = 2) => (v ? v.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits }) : '-')
const percentage = v => (v === undefined ? '' : `${v.toFixed(6)}%`)
const money = v => (v === undefined ? '' : format(v))

let request = 0
watch(() => [props.policy.id, props.policy.department_id, props.policy.product_id, year.value], async () => {
  const current = ++request
  loading.value = true
  treaties.value = []
  extras.value = []
  try {
    const { department_id, product_id, id: policy_id } = props.policy
    const [{ data }, saved] = await Promise.all([
      api.get('/api/treaties', { params: { year: year.value } }),
      year.value ? api.get('/api/reinsurance-distributions', { params: { department_id, product_id, policy_id, year: year.value } }) : null,
    ])
    if (current !== request) return
    treaties.value = scopeTreaties(data.data || data, department_id, product_id)
    extras.value = savedExtras(saved?.data?.rows || [])
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to load treaty setup')
  } finally {
    if (current === request) loading.value = false
  }
}, { immediate: true })

// Rebuild this policy's own shares from its saved rows.
function savedExtras(rows) {
  let section = ''
  return rows.flatMap((row, i) => {
    section = row.section || section
      const calculationType = row.calculation_type
      const placement = result.value.rows.find(p => p.sequence && p.name === section
        && (!calculationType || String(p.calculationType || 'Premium').toLowerCase() === String(calculationType).toLowerCase()))
    if (!row.ri_company || row.is_total || !placement?.value) return []
    return [{
        id: i + 1, local: true, treaty_type: section, type: calculationType || placement.calculationType,
        company: { company_name: row.ri_company },
      share_percent: Number((Number(row.sum_insured) / placement.value * 100).toFixed(6)), commission_percent: Number(row.ri_commission_rate) || 0,
    }]
  })
}

async function save() {
  if (!year.value) return toast.error('Fiscal year is missing for this policy.')
  if (extras.value.some(e => !e.company.company_name || e.share_percent === '')) return toast.error('Select a company and a share % for each added share.')
  const overPlaced = buildDetail(result.value.rows, extras.value, props.policy.sum_insured, props.policy.premium)
    .sections.some(s => s.total.share > 100.0001 && extras.value.some(e => e.treaty_type === s.name
      && (!e.type || String(e.type).toLowerCase() === String(s.calculationType || 'Premium').toLowerCase())))
  if (overPlaced) return toast.error('Shares cannot exceed 100%.')
  saving.value = true
  const detail = buildDetail(result.value.rows, extras.value, props.policy.sum_insured, props.policy.premium)
  const number = value => value === undefined || value === null ? null : Number(value).toFixed(4)
  const toRow = (section, row, extra = {}) => ({
    section: typeof section === 'string' ? section : section.name,
    calculation_type: typeof section === 'string' ? null : section.calculationType,
    ri_company: row.company || '', share_percentage: number(row.share), sum_insured: number(row.sumInsured),
    premium: number(row.premium), ri_commission_rate: number(row.rate), ri_commission: number(row.commission),
    tds_on_ri_commission: number(row.tds), net_ri_commission: number(row.net), ...extra,
  })
  const rows = detail.sections.flatMap(section => [
    ...section.rows.map(row => toRow(section, row)),
    toRow(section, section.total, { is_total: true }),
    ...(section.summary ? [
      toRow(section, section.summary, { is_total: true }),
      toRow(section, { sumInsured: section.summary.remainingSumInsured, premium: section.summary.remainingPremium }, { is_remaining: true }),
    ] : []),
  ])
  rows.push(toRow('Grand Total', detail.total, { is_total: true }))
  try {
    await api.post('/api/reinsurance-distributions', {
      department_id: props.policy.department_id,
      product_id: props.policy.product_id,
      policy_id: props.policy.id,
      year: year.value,
      total_sum_insured: Number(props.policy.sum_insured) || 0,
      total_premium: Number(props.policy.premium) || 0,
      rows,
    })
    toast.success('Distribution saved')
    emit('saved')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to save distribution')
  } finally {
    saving.value = false
  }
}
defineExpose({ save, saving })
</script>

<template>
  <div v-if="loading" class="flex min-h-40 items-center justify-center"><Loader2 class="h-7 w-7 animate-spin text-indigo-600" /></div>
  <p v-else-if="!treaties.length" class="py-8 text-center text-sm text-gray-500">No treaty setup found for this department, class and fiscal year.</p>
  <div v-else>
    <!-- Treaty summary table hidden as requested.
    <div class="overflow-x-auto">
      <table class="treaty-table min-w-full border-collapse text-xs">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th v-for="heading in ['Sequence', 'Treaty Limit', 'Amount Limit', '%', 'Percentage Basis', 'Distributable Value', 'Percentage', 'Premium']" :key="heading">{{ heading }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in result.rows" :key="row.key" :class="{ 'font-semibold': row.isTotal }">
            <td class="text-center">{{ row.sequence }}</td>
            <td>{{ row.name }}</td>
            <td class="text-right">{{ money(row.amount) }}</td>
            <td class="text-right">{{ row.percent ? row.percent.toFixed(2) : '' }}</td>
            <td class="text-right">{{ row.label || (row.basis ? format(row.basis) : '') }}</td>
            <td class="text-right">{{ money(row.value) }}</td>
            <td class="text-right">{{ percentage(row.percentage) }}</td>
            <td class="text-right">{{ money(row.premium) }}</td>
          </tr>
          <tr class="font-semibold">
            <td /><td />
            <td class="text-right">{{ format(result.total.amount) }}</td>
            <td /><td />
            <td class="text-right">{{ format(result.total.value) }}</td>
            <td class="text-right">{{ percentage(result.total.percentage) }}</td>
            <td class="text-right">{{ format(result.total.premium) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    -->
    <ReinsuranceDetailDistribution :policy="policy" :year="year" :placements="result.rows" :extras="extras" />
  </div>
</template>

<style scoped>
.treaty-table th, .treaty-table td { border: 1px solid #9ca3af; padding: 0.375rem 0.5rem; white-space: nowrap; }
</style>
