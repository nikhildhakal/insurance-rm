<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Copy, Edit, Plus, Search, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

const records = ref([]), companies = ref([]), products = ref([]), fiscalYears = ref([]), treatyTypes = ref([]), treaties = ref([])
const loading = ref(false), saving = ref(false)
const editingId = ref(null)
const tableVisible = ref(false)
const route = useRoute(), router = useRouter()
const showForm = computed(() => route.path.endsWith('/create'))
const listPath = '/underwriting/reinsurance-share-distribution'
const filters = reactive({ company_id: '', department_id: '', product_id: '', year: '', treaty_type: '', type: '', distribution_type: '' })
const form = reactive({ company_id: '', treaty_type: '', department_id: '', product_id: '', year: '', type: 'Premium', share_percent: '', commission_percent: '', broker_company_id: '', distribution_type: 'Reinsurance' })
const shareSetup = reactive({ department_id: '', product_id: '', year: '', treaty_type: '', type: 'All', distribution_type: 'Reinsurance' })
const copyDraft = ref(null), copyRecords = ref([]), copying = ref(false)

const types = ['All', 'Premium', 'Third Party', 'RSD/MD/ST', 'Personal Accident'].map(value => ({ value, label: value }))
const copyTypeOptions = [{ value: '', label: 'Keep source type' }, ...types.filter(option => option.value !== 'All')]
const distributionTypes = [
  { value: 'Reinsurance', label: 'Reinsurance' },
  { value: 'Claim', label: 'Claim' },
]
const companyPartyType = company => company.party_type || (
  String(company.company_type || '').includes('broker') || String(company.company_origin || '').includes('broker')
    ? 'broker'
    : 'reinsurer'
)
const reinsurerTypeLabel = type => ({
  reinsurer_facultative: 'Facultative',
  reinsurer_treaty: 'Treaty',
  static_label: 'Static Label',
}[type] || '')
const riCompanyOptions = computed(() => companies.value
  .filter(company => companyPartyType(company) === 'reinsurer')
  .map(company => ({
    value: company.id,
    label: [company.company_name, reinsurerTypeLabel(company.company_type)].filter(Boolean).join(' - '),
  })))
const brokerCompanyOptions = computed(() => companies.value
  .filter(company => companyPartyType(company) === 'broker')
  .map(company => ({ value: company.id, label: company.company_name })))
const departmentOptions = computed(() => [...new Map(products.value.map(p => [p.department_id, { value: p.department_id, label: p.department?.name || p.department_name }])).values()])
const productOptions = computed(() => {
  const department = showForm.value ? form.department_id : filters.department_id
  return products.value.filter(p => !department || department === 'ALL' || String(p.department_id) === String(department)).map(p => ({ value: p.id, label: p.product_name }))
})
const fiscalYearOptions = computed(() => fiscalYears.value.map(y => ({ value: y.fiscal_year || y, label: y.fiscal_year || y })))
const treatySequence = (name, year = filters.year) => {
  const matches = treaties.value.filter(treaty => treaty.treaty_type === name && (!year || treaty.year === year))
  return Math.min(...matches.map(treaty => Number(treaty.sequence)).filter(Number.isFinite))
}
const treatyTypeLabel = value => value || '-'
const treatyTypeOptions = computed(() => [{ value: 'ALL', label: 'ALL' }, ...[...treatyTypes.value]
  .sort((a, b) => (Number(a.sequence) || Number.MAX_SAFE_INTEGER) - (Number(b.sequence) || Number.MAX_SAFE_INTEGER))
  .map(type => ({ value: type.name, label: treatyTypeLabel(type.name) }))])
const allOption = { value: 'ALL', label: 'All' }
const filterDepartmentOptions = departmentOptions
const filterProductOptions = computed(() => products.value.filter(p => String(p.department_id) === String(filters.department_id)).map(p => ({ value: p.id, label: p.product_name })))
const copySourceRows = computed(() => {
  const draft = copyDraft.value
  if (!draft) return []
  return copyRecords.value.filter(row => String(row.department_id) === String(draft.source_department_id)
    && (!draft.source_product_id || String(row.product_id) === String(draft.source_product_id)))
})
const copySourceClassOptions = computed(() => [
  { value: '', label: 'All classes' },
  ...(copyDraft.value?.source_department_id ? products.value.filter(p => String(p.department_id) === String(copyDraft.value.source_department_id)).map(p => ({ value: p.id, label: p.product_name })) : []),
])
const filterFiscalYearOptions = computed(() => [allOption, ...fiscalYearOptions.value])
const columns = [
  { key: 'company', label: 'Company' }, { key: 'treaty_type', label: 'Treaty Type' },
  { key: 'department', label: 'Department' }, { key: 'product', label: 'Class' },
  { key: 'year', label: 'Fiscal Year' }, { key: 'share_percent', label: 'Share %' },
  { key: 'commission_percent', label: 'Commission %' },
  { key: 'distribution_type', label: 'Distribution Type' },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
const displayRows = computed(() => records.value.map(r => ({
  ...r,
  treaty_type_name: r.treaty_type,
  treaty_type: treatyTypeLabel(r.treaty_type, r.year),
  company: r.company?.company_name || '-',
  department: r.department?.name || '-',
  product: r.product?.product_name || '-',
  share_percent: formatPercent(r.share_percent),
  commission_percent: formatPercent(r.commission_percent),
  distribution_type: distributionTypeLabel(r.distribution_type),
})))
const groupedRows = computed(() => {
  const groups = new Map()
  displayRows.value.forEach(row => {
    const key = row.treaty_type_name || 'Unspecified'
    if (!groups.has(key)) groups.set(key, [])
    groups.get(key).push(row)
  })
  return [...groups.entries()]
    .sort(([a], [b]) => {
      const aSequence = treatySequence(a, groups.get(a)?.[0]?.year)
      const bSequence = treatySequence(b, groups.get(b)?.[0]?.year)
      return (aSequence ?? Number.MAX_SAFE_INTEGER) - (bSequence ?? Number.MAX_SAFE_INTEGER)
    })
    .map(([treatyType, rows]) => ({
      treatyType: treatyTypeLabel(treatyType, rows[0]?.year),
      rows,
      totalShare: rows.reduce((sum, row) => sum + (Number(row.share_percent) || 0), 0),
    }))
})
const params = () => Object.fromEntries(['department_id', 'product_id', 'year', 'treaty_type', 'type', 'distribution_type'].map(key => [key, filters[key]]).filter(([, value]) => value && value !== 'ALL' && value !== 'All'))
const distributionTypeLabel = value => ({ RI: 'Reinsurance', 'Reinsurance Claim': 'Claim' }[value] || value || '-')
const formatPercent = value => value == null || value === '' ? '-' : Number(value).toFixed(2)

async function loadRecords() { loading.value = true; try { const { data } = await api.get('/api/reinsurance-share-distributions', { params: params() }); records.value = data.data || data; tableVisible.value = true } catch (e) { toast.error(e.response?.data?.message || 'Failed to load share distributions') } finally { loading.value = false } }
const copyModalOpen = computed({ get: () => Boolean(copyDraft.value), set: value => { if (!value) copyDraft.value = null } })
async function openCopy() {
  if (!filters.year || filters.year === 'ALL') return toast.error('Select fiscal year first.')
  copyDraft.value = { source_department_id: '', source_product_id: '', target_department_id: '', target_product_id: '', type: '' }
  try {
    const { data } = await api.get('/api/reinsurance-share-distributions', { params: { year: filters.year } })
    copyRecords.value = data.data || data
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to load share distributions') }
}
async function copyShareDistribution() {
  const draft = copyDraft.value
  if (!draft?.source_department_id || !draft.target_department_id || !draft.target_product_id) return toast.error('Select source and target department and class.')
  const rows = copySourceRows.value
  if (!rows.length) return toast.error('No share distribution found for the selected source.')
  const sameScope = String(draft.source_department_id) === String(draft.target_department_id)
    && (!draft.source_product_id || String(draft.source_product_id) === String(draft.target_product_id))
  if (sameScope && !draft.type) return toast.error('Select a different type when copying to the same class.')
  if (sameScope && rows.every(row => row.type === draft.type)) return toast.error('Select a different type when copying to the same class.')
  copying.value = true
  try {
    for (const row of rows) await api.post('/api/reinsurance-share-distributions', {
      company_id: row.company_id, treaty_type: row.treaty_type, department_id: draft.target_department_id,
      product_id: draft.target_product_id, year: filters.year, type: draft.type || row.type, share_percent: row.share_percent,
      commission_percent: row.commission_percent, broker_company_id: row.broker_company_id, distribution_type: row.distribution_type,
    })
    copyDraft.value = null
    await loadRecords()
    toast.success(`${rows.length} share distribution row(s) copied successfully`)
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to copy share distribution') } finally { copying.value = false }
}
async function loadLookups() {
  try {
    const [c, p, y, t, tr] = await Promise.all([
      api.get('/api/reinsurance-companies', { params: { per_page: 1000 } }),
      api.get('/api/products', { params: { per_page: 1000 } }), api.get('/api/fiscal-years', { params: { per_page: 1000 } }),
      api.get('/api/treaty-types'), api.get('/api/treaties'),
    ])
    companies.value = c.data.data || c.data; products.value = p.data.data || p.data; fiscalYears.value = y.data.data || y.data
    treatyTypes.value = t.data.data || t.data; treaties.value = tr.data.data || tr.data
    filters.year = fiscalYears.value.find(item => item.is_default)?.fiscal_year || fiscalYears.value[0]?.fiscal_year || fiscalYears.value[0] || ''
  } catch { toast.error('Failed to load share distribution options') }
}
function openForm() {
  editingId.value = null
  sessionStorage.removeItem('reinsurance-share-edit-id')
  Object.assign(form, {
    company_id: '', treaty_type: filters.treaty_type || '', department_id: filters.department_id || '',
    product_id: filters.product_id || '', year: filters.year || '', type: filters.type || '',
    distribution_type: filters.distribution_type || '', share_percent: '', commission_percent: '', broker_company_id: '',
  })
  sessionStorage.setItem('reinsurance-share-setup', JSON.stringify(form))
  router.push(`${listPath}/create`)
}
function openEdit(row) {
  editingId.value = row.id
  Object.assign(form, { ...row, distribution_type: distributionTypeLabel(row.distribution_type) })
  sessionStorage.setItem('reinsurance-share-edit-id', String(row.id))
  sessionStorage.setItem('reinsurance-share-setup', JSON.stringify(form))
  router.push(`${listPath}/create`)
}
function backToList() { router.push(listPath) }
function continueToAdd() {
  if (!shareSetup.department_id || !shareSetup.product_id || !shareSetup.year) return toast.error('Department, class and fiscal year are required.')
  Object.assign(form, { company_id: '', ...shareSetup, distribution_type: shareSetup.distribution_type === 'All' ? 'Reinsurance' : shareSetup.distribution_type, share_percent: '', commission_percent: '', broker_company_id: '' })
  sessionStorage.setItem('reinsurance-share-setup', JSON.stringify(form))
  setupOpen.value = false
  router.push(`${listPath}/create`)
}
function restoreSetup() {
  try { const saved = JSON.parse(sessionStorage.getItem('reinsurance-share-setup') || 'null'); if (saved) { Object.assign(form, saved); sessionStorage.removeItem('reinsurance-share-setup') }; editingId.value = sessionStorage.getItem('reinsurance-share-edit-id') || null; sessionStorage.removeItem('reinsurance-share-edit-id') } catch { /* ignore invalid temporary data */ }
}
function onDepartmentChange(value) { form.department_id = value; form.product_id = '' }
async function save() {
  if (!form.department_id || !form.product_id || !form.year) return toast.error('Department, class and fiscal year are required.')
  saving.value = true; try { if (editingId.value) await api.put(`/api/reinsurance-share-distributions/${editingId.value}`, form); else await api.post('/api/reinsurance-share-distributions', form); toast.success(editingId.value ? 'Share distribution updated' : 'Share distribution added'); editingId.value = null; await router.push(listPath); await loadRecords() } catch (e) { toast.error(e.response?.data?.message || 'Failed to save share distribution') } finally { saving.value = false }
}
useReloadOnReturn(() => tableVisible.value && !showForm.value && loadRecords())
onMounted(async () => { await loadLookups(); if (showForm.value) restoreSetup(); else await loadRecords() })
</script>

<template>
  <AppLayout>
    <AppCard v-if="!showForm" title="Share Distribution" subtitle="" buttons>
      <template #buttons><AppButton v-if="!showForm" variant="success" size="sm" @click="openForm"><Plus class="h-4 w-4" />Add</AppButton><AppButton v-if="!showForm" variant="secondary" size="sm" @click="openCopy"><Copy class="h-4 w-4" />Copy Setup</AppButton></template>
      <div class="grid grid-cols-1 gap-3 md:grid-cols-3 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1.2fr)_minmax(0,.65fr)_minmax(0,.85fr)_minmax(0,.65fr)_minmax(0,.65fr)_auto]">
        <AppSelect v-model="filters.department_id" label="Department" :options="filterDepartmentOptions" @update:model-value="filters.product_id = ''" />
        <AppSelect v-model="filters.product_id" label="Class" :options="filterProductOptions" :disabled="!filters.department_id" />
        <AppSelect v-model="filters.year" label="Fiscal Year" :options="filterFiscalYearOptions" :sort-options="false" />
        <AppSelect v-model="filters.treaty_type" label="Treaty Type" :options="treatyTypeOptions" :sort-options="false" />
        <AppSelect v-model="filters.type" label="Type" :options="types" :sort-options="false" />
        <AppSelect v-model="filters.distribution_type" label="Distribution Type" :options="distributionTypes" :sort-options="false" />
        <div class="flex items-end"><AppButton variant="primary" :loading="loading" @click="loadRecords"><Search v-if="!loading" class="h-4 w-4" />{{ loading ? 'Filtering...' : 'Filter' }}</AppButton></div>
      </div>
      <div v-if="tableVisible" class="mt-5 overflow-x-auto rounded-lg border border-gray-300 dark:border-gray-800">
        <table class="w-full min-w-[980px] border-collapse text-xs">
          <thead class="bg-gray-50 dark:bg-gray-900">
            <tr>
              <th v-for="column in columns" :key="column.key" class="border border-gray-300 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:border-gray-800 dark:text-gray-400">{{ column.label }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td :colspan="columns.length" class="py-8 text-center">Loading...</td></tr>
            <template v-else v-for="group in groupedRows" :key="group.treatyType">
              <tr class="bg-gray-100 font-semibold dark:bg-gray-800/50">
                <td :colspan="columns.length" class="border border-gray-300 px-2 py-1 dark:border-gray-800">{{ group.treatyType }}</td>
              </tr>
              <tr v-for="row in group.rows" :key="row.id" class="even:bg-gray-50/70 hover:bg-gray-50 dark:even:bg-gray-800/25 dark:hover:bg-gray-800/50">
                <td v-for="column in columns" :key="column.key" class="border border-gray-300 px-2 py-2 align-top text-gray-700 dark:border-gray-800 dark:text-gray-300">
                  <AppButton v-if="column.key === 'actions'" variant="icon-primary" title="Edit" aria-label="Edit" @click="openEdit(row)"><Edit class="h-4 w-4" /></AppButton>
                  <span v-else>{{ row[column.key] ?? '-' }}</span>
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold dark:bg-gray-900">
                <td :colspan="columns.length - 4" class="border border-gray-300 px-2 py-1 text-right font-semibold dark:border-gray-800">Total :</td>
                <td class="border border-gray-300 px-2 py-1 text-right font-semibold dark:border-gray-800">{{ formatPercent(group.totalShare) }}</td>
                <td colspan="3" class="border border-gray-300 dark:border-gray-800"></td>
              </tr>
            </template>
            <tr v-if="!loading && !groupedRows.length"><td :colspan="columns.length" class="py-8 text-center text-gray-400">No share distributions found.</td></tr>
          </tbody>
        </table>
      </div>
    </AppCard>

    <AppCard v-if="showForm" :title="editingId ? 'Edit Share Distribution' : 'Add Share Distribution'" subtitle="Enter reinsurance share details." back @back="backToList">
      <form class="grid grid-cols-1 gap-4 md:grid-cols-2" @submit.prevent="save">
        <AppSelect v-model="form.year" label="Fiscal Year" :options="fiscalYearOptions" required placeholder="Select fiscal year" />
        <AppSelect v-model="form.treaty_type" label="Treaty Type" :options="treatyTypeOptions.slice(1)" :sort-options="false" placeholder="Select treaty type" />
        <AppSelect v-model="form.department_id" label="Department" :options="departmentOptions" required placeholder="Select department" @update:model-value="onDepartmentChange" />
        <AppSelect v-model="form.product_id" label="Class" :options="productOptions" required placeholder="Select class" :disabled="!form.department_id" />
        <AppSelect v-model="form.company_id" label="RI Company" :options="riCompanyOptions" placeholder="Select company" />
        <AppSelect v-model="form.broker_company_id" label="Broker Company" :options="brokerCompanyOptions" clearable placeholder="Select broker company" />
        <AppSelect v-model="form.type" label="Type" :options="types" />
        <AppInput v-model="form.share_percent" label="Share Percent" type="number" min="0" max="100" step="0.01" />
        <AppInput v-model="form.commission_percent" label="Commission Percent" type="number" min="0" max="100" step="0.01" />
        <AppSelect v-model="form.distribution_type" label="Distribution Type" :options="distributionTypes" :sort-options="false" />
        <div class="flex gap-2 md:col-span-2"><AppButton type="submit" variant="primary" :loading="saving"><Save class="h-4 w-4" />{{ editingId ? 'Update' : 'Add' }}</AppButton><AppButton type="button" variant="ghost" @click="backToList"><ArrowLeft class="h-4 w-4" />Back</AppButton></div>
      </form>
    </AppCard>

    <AppTeleport v-model="copyModalOpen" title="Copy Share Distribution" size="lg" @close="copyDraft = null">
      <div v-if="copyDraft" class="grid gap-4 sm:grid-cols-2">
        <AppSelect v-model="copyDraft.source_department_id" label="From Department" :options="departmentOptions" placeholder="Select department" @update:modelValue="copyDraft.source_product_id = ''" />
        <AppSelect v-model="copyDraft.source_product_id" label="From Class" :options="copySourceClassOptions" :disabled="!copyDraft.source_department_id" />
        <AppSelect v-model="copyDraft.target_department_id" label="To Department" :options="departmentOptions" placeholder="Select department" @update:modelValue="copyDraft.target_product_id = ''" />
        <AppSelect v-model="copyDraft.target_product_id" label="To Class" :options="products.filter(p => String(p.department_id) === String(copyDraft.target_department_id)).map(p => ({ value: p.id, label: p.product_name }))" :disabled="!copyDraft.target_department_id" placeholder="Select class" />
        <AppSelect v-model="copyDraft.type" label="Type" :options="copyTypeOptions" :sort-options="false" />
      </div>
      <p v-if="copyDraft && copySourceRows.length" class="mt-3 text-sm text-gray-500">{{ copySourceRows.length }} share distribution row(s) will be copied for fiscal year {{ filters.year }}.</p>
      <template #footer><AppButton variant="secondary" @click="copyDraft = null">Cancel</AppButton><AppButton variant="primary" :loading="copying" @click="copyShareDistribution">Copy Setup</AppButton></template>
    </AppTeleport>

  </AppLayout>
</template>
