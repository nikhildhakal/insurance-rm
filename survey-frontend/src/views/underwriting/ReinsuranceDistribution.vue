<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import ReinsuranceTreatyDistribution from './ReinsuranceTreatyDistribution.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const products = ref([]), fiscalYears = ref([]), branches = ref([]), policies = ref([]), loading = ref(false)
const selectedPolicy = ref(null), detailOpen = ref(false), confirmUndistributeOpen = ref(false), undistributeTarget = ref(null)
const distributionForm = ref(null)
const filters = reactive({ year: '', underwriting_year: '', nepali_month: '', branch_id: '', department_id: '', product_id: '', date_from: '', date_to: '', document_type: '', policy_type: '', risk_type: '', motor_policy_type: '', status: '', policy_number: '', document_no: '', sum_insured_from: '', sum_insured_to: '' })
const departmentOptions = computed(() => [...new Map(products.value.map(p => [p.department_id, { value: p.department_id, label: p.department?.name || p.department_name }])).values()])
const productOptions = computed(() => products.value.filter(p => String(p.department_id) === String(filters.department_id)).map(p => ({ value: p.id, label: p.product_name })))
const yearOptions = computed(() => fiscalYears.value.map(y => ({ value: y.fiscal_year || y, label: y.fiscal_year || y })))
const branchOptions = computed(() => branches.value.map(branch => ({ value: branch.id, label: branch.branch_name_english || branch.branch_name_nepali || `Branch ${branch.id}` })))
const monthOptions = ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'].map(value => ({ value, label: value }))
const documentTypeOptions = [{ value: 'underwriting', label: 'Underwriting' }, { value: 'inward', label: 'Inward' }]
const policyTypeOptions = [
  ['fresh_policy', 'Fresh Policy'], ['renewal_policy', 'Renewal Policy'], ['additional_endorsement', 'Additional Endorsement'],
  ['nil_endorsement', 'Nill Endorsement'], ['refund_endorsement', 'Refund Endorsement'], ['cancellation_endorsement', 'Cancellation Endorsement'],
].map(([value, label]) => ({ value, label }))
const riskTypeOptions = ['Premium', 'Third Party', 'RSD/MD/ST', 'Personal Accident'].map(value => ({ value, label: value }))
const motorPolicyTypeOptions = ['Comprehensive', 'Third Party'].map(value => ({ value, label: value }))
const statusOptions = [{ value: 'distributed', label: 'Distributed' }, { value: 'not_distributed', label: 'Not Distributed' }]
const columns = [
  { key: 'sn', label: 'S.N', sortable: false }, { key: 'insured_name', label: 'Insured Name' },
  { key: 'document_type_label', label: 'Document Type' }, { key: 'fiscal_year', label: 'Fiscal Year' },
  { key: 'underwriting_year', label: 'Underwriting Fiscal Year' }, { key: 'policy_number', label: 'Policy No' },
  { key: 'document_no', label: 'Document Number' }, { key: 'total_sum_insured', label: 'Total Sum Insured', align: 'right' },
  { key: 'premium', label: 'Premium', align: 'right' }, { key: 'premium_distribution_status', label: 'Premium Distribution Status' },
  { key: 'rsd_premium', label: 'RSD/MD/ST Premium', align: 'right' }, { key: 'rsd_status', label: 'RSD/MD/ST Distribution Status' },
  { key: 'third_party_premium', label: 'Third Party Premium', align: 'right' }, { key: 'third_party_status', label: 'Third Party Distribution Status' },
  { key: 'actions', label: 'Action', sortable: false, align: 'center' },
]
const formatValue = value => {
  const number = Number(String(value ?? '').replace(/,/g, ''))
  return Number.isFinite(number) ? number.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }) : '-'
}
const rows = computed(() => policies.value.map((policy, index) => {
  const grandTotal = (policy.calculation_rows || []).find(row => row.section === 'Grand Total')
  const distributed = (policy.calculation_rows || []).length > 0 || (policy.distribution_rows || []).length > 0
  const riskType = String(policy.risk_type || '').toLowerCase()
  const premium = Number(policy.premium || grandTotal?.premium || 0)
  const status = distributed ? 'Distributed' : 'Not Distributed'
  return {
    ...policy,
    sn: index + 1,
    insured_name: policy.client_name || '-',
    document_type_label: policy.document_type === 'inward' ? 'Inward' : 'Underwriting',
    total_sum_insured: formatValue(policy.sum_insured),
    premium: formatValue(premium),
    premium_distribution_status: status,
    rsd_premium: formatValue(riskType.includes('rsd') || riskType.includes('md') || riskType.includes('st') ? premium : 0),
    rsd_status: riskType.includes('rsd') || riskType.includes('md') || riskType.includes('st') ? status : '-',
    third_party_premium: formatValue(riskType.includes('third') ? premium : 0),
    third_party_status: riskType.includes('third') ? status : '-',
  }
}))
function openDetails(row) { selectedPolicy.value = policies.value.find(policy => String(policy.id) === String(row.id)) || row; detailOpen.value = true }
const selectedPolicyIsDistributed = computed(() => Boolean(selectedPolicy.value
  && ((selectedPolicy.value.calculation_rows || []).length || (selectedPolicy.value.distribution_rows || []).length)))
function requestUndistribute(row) {
  undistributeTarget.value = row
  confirmUndistributeOpen.value = true
}
async function undistribute() {
  const row = undistributeTarget.value
  if (!row) return
  try {
    await api.delete('/api/reinsurance-distributions', { data: {
      policy_id: row.id, department_id: row.department_id, product_id: row.product_id, year: row.fiscal_year,
    } })
    toast.success('Distribution removed')
    confirmUndistributeOpen.value = false
    detailOpen.value = false
    await reloadPolicies()
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to remove distribution') }
}
async function reloadPolicies() {
  try {
    const { data } = await api.get('/api/reinsurance-distribution/policies', { params: params() })
    policies.value = data.data || data
    if (selectedPolicy.value) {
      selectedPolicy.value = policies.value.find(policy => String(policy.id) === String(selectedPolicy.value.id)) || selectedPolicy.value
    }
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to refresh reinsurance distribution')
  }
}
async function handleDistributionSaved() {
  await reloadPolicies()
  detailOpen.value = false
}
const params = () => (Object.fromEntries(Object.entries(filters).map(([key, value]) => [key, value || undefined])))
watch(() => filters.department_id, () => { filters.product_id = '' })
async function load() {
  loading.value = true
  try {
    const policyResponse = await api.get('/api/reinsurance-distribution/policies', { params: params() })
    policies.value = policyResponse.data.data || policyResponse.data
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to load reinsurance distribution') } finally { loading.value = false }
}
function resetFilters() {
  Object.keys(filters).forEach(key => { filters[key] = '' })
  filters.year = fiscalYears.value.find(item => item.is_default)?.fiscal_year || fiscalYears.value[0]?.fiscal_year || fiscalYears.value[0] || ''
  load()
}
useReloadOnReturn(() => filters.year && load())
onMounted(async () => {
  try {
    const [p, y, b] = await Promise.all([api.get('/api/products', { params: { per_page: 1000 } }), api.get('/api/fiscal-years', { params: { per_page: 1000 } }), api.get('/api/branches', { params: { per_page: 1000 } })])
    products.value = p.data.data || p.data; fiscalYears.value = y.data.data || y.data; branches.value = b.data.data || b.data
    filters.year = fiscalYears.value.find(item => item.is_default)?.fiscal_year || fiscalYears.value[0]?.fiscal_year || fiscalYears.value[0] || ''
    await load()
  } catch { toast.error('Failed to load filters') }
})
</script>

<template>
  <AppLayout>
    <AppCard title="Distribution" subtitle="Policy-wise reinsurance calculation.">
      <AppTable class="distribution-table" :columns="columns" :rows="rows" :loading="loading" :show-search="false" :paginate="true" :scroll="true" :on-row-click="openDetails" sort-field="id" sort-direction="desc" row-class="cursor-pointer">
        <template #filters>
          <div class="distribution-filters w-full">
        <AppSelect v-model="filters.department_id" label="Department" :options="departmentOptions" />
        <AppSelect v-model="filters.product_id" label="Class" :options="productOptions" :disabled="!filters.department_id" />
        <AppSelect v-model="filters.year" label="Fiscal Year" :options="yearOptions" />
        <AppSelect v-model="filters.underwriting_year" label="Underwriting Year" :options="yearOptions" />
        <AppSelect v-model="filters.nepali_month" label="Nepali Month" :options="monthOptions" />
        <AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" />
        <AppInput v-model="filters.date_from" label="Date from" type="date" />
        <AppInput v-model="filters.date_to" label="Date to" type="date" />
        <AppSelect v-model="filters.document_type" label="Document Type" :options="documentTypeOptions" />
        <AppSelect v-model="filters.policy_type" label="Policy Type" :options="policyTypeOptions" />
        <AppSelect v-model="filters.risk_type" label="Risk Type" :options="riskTypeOptions" />
        <AppSelect v-model="filters.motor_policy_type" label="Motor Policy Type" :options="motorPolicyTypeOptions" />
        <AppSelect v-model="filters.status" label="Status" :options="statusOptions" />
        <AppInput v-model="filters.policy_number" label="Policy Number" placeholder="Enter value" />
        <AppInput v-model="filters.document_no" label="Document Number" placeholder="Enter value" />
        <AppInput v-model="filters.sum_insured_from" label="Minimum Sum Insured (From)" type="number" min="0" />
        <AppInput v-model="filters.sum_insured_to" label="Maximum Sum Insured (To)" type="number" min="0" />
        <div class="flex items-end gap-2"><AppButton variant="primary" type="button" @click="load">Filter</AppButton><AppButton variant="secondary" type="button" :disabled="loading" @click="resetFilters">Reset</AppButton></div>
          </div>
        </template>
        <template #premium_distribution_status="{ row }"><span :class="row.premium_distribution_status === 'Distributed' ? 'text-green-600' : 'text-amber-600'">{{ row.premium_distribution_status }}</span></template>
        <template #rsd_status="{ row }"><span :class="row.rsd_status === 'Distributed' ? 'text-green-600' : 'text-amber-600'">{{ row.rsd_status }}</span></template>
        <template #third_party_status="{ row }"><span :class="row.third_party_status === 'Distributed' ? 'text-green-600' : 'text-amber-600'">{{ row.third_party_status }}</span></template>
        <template #actions="{ row }"><AppButton size="sm" :variant="row.premium_distribution_status === 'Distributed' ? 'danger' : 'success'" @click.stop="openDetails(row)">{{ row.premium_distribution_status === 'Distributed' ? 'Un-Distribute' : 'Distribute' }}</AppButton></template>
      </AppTable>
    </AppCard>

    <AppTeleport v-model="detailOpen" :title="`Reinsurance Calculation - ${selectedPolicy?.policy_number || ''}`" size="xl">
      <div v-if="selectedPolicy" class="space-y-4">
        <div class="grid grid-cols-1 gap-2 rounded-lg bg-gray-50 p-3 text-sm sm:grid-cols-2 lg:grid-cols-4 dark:bg-gray-800/50">
          <div class="lg:col-span-2"><span class="text-gray-500">Insured Name:</span> <strong>{{ selectedPolicy.client_name || '-' }}</strong></div>
          <div><span class="text-gray-500">Policy From:</span> <strong>{{ selectedPolicy.policy_period_from || '-' }}</strong></div>
          <div><span class="text-gray-500">Policy To:</span> <strong>{{ selectedPolicy.policy_period_to || '-' }}</strong></div>
          <div><span class="text-gray-500">Total Sum Insured:</span> <strong>{{ formatValue(selectedPolicy.sum_insured) }}</strong></div>
          <div><span class="text-gray-500">Total Premium:</span> <strong>{{ formatValue(selectedPolicy.premium) }}</strong></div>
          <div><span class="text-gray-500">RSD/MD/ST:</span> <strong>{{ formatValue(selectedPolicy.premium_components?.rsd_md_st) }}</strong></div>
          <div><span class="text-gray-500">Third Party:</span> <strong>{{ formatValue(selectedPolicy.premium_components?.third_party) }}</strong></div>
        </div>
        <ReinsuranceTreatyDistribution ref="distributionForm" :policy="selectedPolicy" :fiscal-year="filters.year" :view-only="selectedPolicyIsDistributed" @saved="handleDistributionSaved" />
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="detailOpen = false">Close</AppButton>
        <AppButton v-if="!selectedPolicyIsDistributed" variant="primary" :loading="distributionForm?.saving" @click="distributionForm?.save()">Save to Distribution</AppButton>
        <AppButton v-if="selectedPolicyIsDistributed" variant="danger" @click="requestUndistribute(selectedPolicy)">Un-Distribute</AppButton>
      </template>
    </AppTeleport>
    <AppTeleport v-model="confirmUndistributeOpen" title="Confirm Un-Distribute" size="sm">
      <p class="text-sm text-gray-700 dark:text-gray-300">
        Remove all distributed values for this policy? This cannot be undone.
      </p>
      <template #footer>
        <AppButton variant="secondary" @click="confirmUndistributeOpen = false">Cancel</AppButton>
        <AppButton variant="danger" @click="undistribute">Un-Distribute</AppButton>
      </template>
    </AppTeleport>
  </AppLayout>
</template>

<style scoped>
.distribution-filters {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 0.75rem 0.5rem;
}

.distribution-filters > * {
  min-width: 9rem;
  min-height: 2.75rem;
  flex: 1 1 10rem;
}

.distribution-filters > :nth-child(1),
.distribution-filters > :nth-child(2) {
  flex: 1.4 1 14rem;
}

.distribution-filters > :nth-child(6) {
  flex: 1.1 1 12.5rem;
}

.distribution-filters > :nth-child(3),
.distribution-filters > :nth-child(4),
.distribution-filters > :nth-child(5),
.distribution-filters > :nth-child(7),
.distribution-filters > :nth-child(8) {
  min-width: 7rem;
  flex: 0 1 8rem;
}

.distribution-filters > :nth-child(3) {
  min-width: 7.5rem;
  flex-basis: 7.5rem;
}

.distribution-filters > :nth-child(4) {
  min-width: 8rem;
  flex-basis: 8rem;
}

.distribution-filters > :nth-child(5) {
  min-width: 7rem;
  flex-basis: 7rem;
}

.distribution-filters > :nth-child(9),
.distribution-filters > :nth-child(12) {
  min-width: 8.5rem;
  flex: 0 1 8.5rem;
}

.distribution-filters > :nth-child(13) {
  min-width: 9.5rem;
  flex: 0 1 9.5rem;
}

.distribution-filters > :nth-child(11) {
  min-width: 10rem;
  flex: 0 1 10rem;
}

.distribution-filters > :last-child {
  min-width: max-content;
  flex: 0 0 auto;
}

.distribution-filters > :nth-child(15),
.distribution-filters > :nth-child(16),
.distribution-filters > :nth-child(17),
.distribution-filters > :nth-child(18) {
  flex-grow: 0;
}

.distribution-filters > :nth-child(15),
.distribution-filters > :nth-child(16),
.distribution-filters > :nth-child(17) {
  min-width: 13rem;
  flex-basis: 13rem;
}

@media (max-width: 639px) {
  .distribution-filters > * {
    min-width: 100%;
    flex-basis: 100%;
  }
}

@media (min-width: 640px) {
  .distribution-table :deep(> div:first-child) {
    position: relative;
  }

  .distribution-table :deep(> div:first-child > div:first-child) {
    width: 100% !important;
    min-width: 0;
  }

  .distribution-table :deep(> div:first-child > div:last-child) {
    position: absolute;
    right: 0;
    bottom: 0;
    width: auto !important;
    justify-content: flex-end;
  }
}
</style>

