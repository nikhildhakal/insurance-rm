<template>
  <AppCard title="Target Management" subtitle="Manage fiscal-year targets for each field officer.">
    <div class="mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-12">
      <AppSelect
        v-model="selectedFiscalYear"
        class="xl:col-span-2"
        label="Fiscal Year"
        :options="fiscalYearOptions"
        placeholder="Select fiscal year"
        required
        :disabled="bulkSaving"
      />
      <AppSelect
        v-model="selectedDepartment"
        class="xl:col-span-4"
        label="Department"
        :options="departmentOptions"
        placeholder="All departments"
        clearable
        :disabled="bulkSaving"
      />
      <AppSelect
        v-model="selectedBranch"
        class="xl:col-span-3"
        label="Branch"
        :options="branchOptions"
        placeholder="All branches"
        clearable
        :disabled="bulkSaving"
      />
    </div>

    <div class="mb-3 flex justify-end">
      <AppButton
        variant="primary"
        :loading="bulkSaving"
        :disabled="loading || savingTarget !== null || !editableRows.length"
        @click="saveAll"
      >
        Save All ({{ editableRows.length }})
      </AppButton>
    </div>
    <p class="mb-2 text-right text-xs text-gray-500 dark:text-gray-400">
      Saves new targets and rows in edit mode for the selected branch. The department filter only changes visible columns.
    </p>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
      <table
        class="target-management-table w-full table-fixed border-collapse font-sans text-xs"
        :style="{ minWidth: `${tableMinWidth}px` }"
      >
        <colgroup>
          <col class="w-[150px]" />
          <col v-for="department in visibleDepartments" :key="department.key" class="w-[150px]" />
          <col class="w-[100px]" />
          <col class="w-[135px]" />
        </colgroup>
        <thead class="bg-gray-50 dark:bg-gray-900">
          <tr>
            <th class="target-head border border-gray-200 text-left text-gray-600 dark:border-gray-800 dark:!bg-gray-900 dark:!text-gray-400">Field Officer</th>
            <th v-for="department in visibleDepartments" :key="department.key" class="target-head border border-gray-200 text-left text-gray-600 dark:border-gray-800 dark:!bg-gray-900 dark:!text-gray-400">
              {{ department.label }}
            </th>
            <th class="target-head border border-gray-200 text-left text-gray-600 dark:border-gray-800 dark:!bg-gray-900 dark:!text-gray-400">Total Target</th>
            <th class="target-head border border-gray-200 text-left text-gray-600 dark:border-gray-800 dark:!bg-gray-900 dark:!text-gray-400">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td :colspan="visibleDepartments.length + 3" class="bg-white px-3 py-8 text-center dark:bg-gray-900 dark:text-gray-300">Loading...</td>
          </tr>
          <tr
            v-for="row in rows"
            v-else
            :key="row.field_officer_id"
            class="target-row transition-colors even:bg-gray-50/70 hover:bg-gray-50 dark:even:bg-gray-800/25 dark:hover:bg-gray-800/50"
          >
            <td class="target-cell border border-gray-200 font-medium dark:border-gray-800">{{ row.field_officer_name }}</td>
            <td v-for="department in visibleDepartments" :key="department.key" class="target-cell border border-gray-200 dark:border-gray-800">
              <input :value="$formatNepaliNumber(row.targets[department.key], { integer: true })" :disabled="!row.editing || bulkSaving" type="text" inputmode="numeric" min="0" class="target-input text-right dark:!border-gray-600 dark:!bg-gray-950 dark:!text-gray-100 dark:disabled:!bg-gray-800 dark:disabled:!text-gray-300" @input="updateTargetValue(row, department.key, $event)" />
            </td>
            <td class="target-cell border border-gray-200 text-right font-semibold dark:border-gray-800">{{ $formatNepaliNumber(totalTarget(row), { integer: true }) }}</td>
            <td class="target-cell whitespace-nowrap border border-gray-200 dark:border-gray-800">
              <div class="flex gap-1 whitespace-nowrap">
                <AppButton v-if="!row.editing" size="sm" variant="primary" :disabled="bulkSaving || savingTarget !== null" @click="row.editing = true">Edit</AppButton>
                <AppButton v-else size="sm" variant="success" :loading="savingTarget === row.field_officer_id" :disabled="bulkSaving || (savingTarget !== null && savingTarget !== row.field_officer_id)" @click="save(row)">Save</AppButton>
                <AppButton v-if="row.id" size="sm" variant="danger" :disabled="bulkSaving || savingTarget !== null" @click="remove(row)">Delete</AppButton>
              </div>
            </td>
          </tr>
          <tr v-if="!loading && !rows.length">
            <td :colspan="visibleDepartments.length + 3" class="bg-white px-3 py-8 text-center text-gray-500 dark:bg-gray-900 dark:text-gray-400">No targets match the selected filters.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </AppCard>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

defineOptions({ name: 'TargetManagement' })

const loading = ref(false)
const savingTarget = ref(null)
const bulkSaving = ref(false)
const rows = ref([])
const fieldOfficers = ref([])
const savedTargets = ref([])
const fiscalYearOptions = ref([])
const selectedFiscalYear = ref('')
const selectedDepartment = ref('')
const selectedBranch = ref('')
const targetDepartments = ref([])
const branches = ref([])

const departmentOptions = computed(() => targetDepartments.value.map(department => ({
  value: department.key,
  label: department.label,
})))

const branchOptions = computed(() => branches.value.map(branch => ({
  value: branch.id,
  label: branch.branch_name_english || branch.branch_name_nepali || `Branch ${branch.id}`,
})))

const visibleDepartments = computed(() => selectedDepartment.value
  ? targetDepartments.value.filter(department => department.key === String(selectedDepartment.value))
  : targetDepartments.value)

const tableMinWidth = computed(() => Math.max(720, 385 + (visibleDepartments.value.length * 150)))
const editableRows = computed(() => rows.value.filter(row => row.editing))

function blankTargets() {
  return Object.fromEntries(targetDepartments.value.map(({ key }) => [key, 0]))
}

function departmentTargetKey(name) {
  return String(name || '')
    .toLowerCase()
    .replace(/\binsurance\b/g, '')
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

function totalTarget(row) {
  return Object.values(row.targets).reduce((sum, value) => sum + Number(value || 0), 0)
}

function updateTargetValue(row, key, event) {
  const value = event.target.value.replace(/,/g, '')
  row.targets[key] = value === '' ? '' : Number(value)
}

function rebuildRows() {
  const fiscalYear = String(selectedFiscalYear.value || '')
  const savedByOfficer = new Map(
    savedTargets.value
      .filter(item => String(item.fiscal_year || '') === fiscalYear)
      .map(item => [String(item.field_officer_id), item]),
  )

  rows.value = fieldOfficers.value
    .filter(officer => !selectedBranch.value || String(officer.branch_id) === String(selectedBranch.value))
    .map(officer => {
      const item = savedByOfficer.get(String(officer.id))
      return {
        id: item?.id || null,
        field_officer_id: officer.id,
        field_officer_name: officer.name_english,
        targets: { ...blankTargets(), ...item?.targets },
        editing: !item?.id,
      }
    })
}

async function load() {
  loading.value = true
  try {
    const [
      { data: officerData },
      { data: targetData },
      { data: fiscalYearData },
      { data: departmentData },
      { data: branchData },
    ] = await Promise.all([
      api.get('/api/field-officers', { params: { per_page: 1000 } }),
      api.get('/api/field-officer-targets', { params: { per_page: 1000 } }),
      api.get('/api/fiscal-years', { params: { per_page: 1000 } }),
      api.get('/api/products/departments'),
      api.get('/api/branches', { params: { per_page: 1000 } }),
    ])
    const fiscalYears = fiscalYearData.data || fiscalYearData
    const departments = departmentData.data || departmentData
    const branchRows = branchData.data || branchData
    fiscalYearOptions.value = fiscalYears
      .filter(item => item.fiscal_year)
      .map(item => ({
        value: item.fiscal_year,
        label: `${item.fiscal_year}`,
      }))
    const usedDepartmentKeys = new Set()
    targetDepartments.value = departments
      .filter(department => department.name)
      .map(department => {
        let key = departmentTargetKey(department.name) || `department-${department.id}`
        if (usedDepartmentKeys.has(key)) key = `${key}-${department.id}`
        usedDepartmentKeys.add(key)
        return { key, label: department.name }
      })
    branches.value = branchRows
    fieldOfficers.value = officerData.data || officerData
    savedTargets.value = targetData.data || targetData
    selectedFiscalYear.value = fiscalYears.find(item => item.is_default)?.fiscal_year
      || fiscalYears[0]?.fiscal_year
      || ''
    rebuildRows()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load target management data')
  } finally {
    loading.value = false
  }
}

async function save(row) {
  if (!selectedFiscalYear.value) return toast.error('Fiscal year is required')
  const fiscalYear = selectedFiscalYear.value
  savingTarget.value = row.field_officer_id
  try {
    const { data } = await api.post('/api/field-officer-targets', {
      field_officer_id: row.field_officer_id,
      fiscal_year: fiscalYear,
      targets: row.targets,
    })
    row.id = data.id
    row.targets = { ...blankTargets(), ...data.targets }
    row.editing = false
    savedTargets.value = savedTargets.value.filter(item => (
      item.id !== data.id
      && !(String(item.field_officer_id) === String(data.field_officer_id)
        && String(item.fiscal_year) === String(data.fiscal_year))
    ))
    savedTargets.value.push(data)
    toast.success('Target saved')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save target')
  } finally {
    savingTarget.value = null
  }
}

async function saveAll() {
  if (!selectedFiscalYear.value) return toast.error('Fiscal year is required')
  const rowsToSave = [...editableRows.value]
  if (!rowsToSave.length) return toast.error('There are no edited targets to save')
  const payload = rowsToSave.map(row => ({
    field_officer_id: row.field_officer_id,
    fiscal_year: selectedFiscalYear.value,
    targets: { ...row.targets },
  }))

  bulkSaving.value = true
  try {
    const { data } = await api.post('/api/field-officer-targets/bulk', { rows: payload })
    for (const saved of data) {
      const row = rowsToSave.find(item => String(item.field_officer_id) === String(saved.field_officer_id))
      if (!row) continue
      row.id = saved.id
      row.targets = { ...blankTargets(), ...saved.targets }
      row.editing = false
    }

    const savedOfficerIds = new Set(data.map(item => String(item.field_officer_id)))
    savedTargets.value = savedTargets.value.filter(item => (
      String(item.fiscal_year) !== String(selectedFiscalYear.value)
      || !savedOfficerIds.has(String(item.field_officer_id))
    ))
    savedTargets.value.push(...data)
    toast.success('Targets saved')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save targets')
  } finally {
    bulkSaving.value = false
  }
}

async function remove(row) {
  if (!row.id || !window.confirm('Delete this target?')) return
  try {
    await api.delete(`/api/field-officer-targets/${row.id}`)
    savedTargets.value = savedTargets.value.filter(item => item.id !== row.id)
    row.id = null
    row.targets = blankTargets()
    row.editing = true
    toast.success('Target deleted')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete target')
  }
}

watch(selectedFiscalYear, rebuildRows)
watch(selectedBranch, rebuildRows)
onMounted(load)
</script>

<style scoped>
.target-head { padding: 0.25rem 0.5rem; font-size: 0.6875rem; line-height: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; vertical-align: middle; background: rgb(249 250 251); }
.target-cell { padding: 0.25rem 0.5rem; min-height: 44px; vertical-align: top; color: rgb(55 65 81); }
.target-input { width: 100%; min-height: 32px; border: 1px solid rgb(203 213 225); border-radius: 0.25rem; padding: 0.35rem 0.5rem; background: white; font-size: 0.75rem; }
.target-management-table :deep(input) { font-size: 0.75rem !important; }
.target-head:nth-child(1), .target-cell:nth-child(1) { position: sticky; left: 0; z-index: 3; }
.target-head:first-child, .target-cell:first-child { box-shadow: 2px 0 3px rgb(15 23 42 / 0.08); }
.target-head:first-child { z-index: 4; }
.target-head:first-child, .target-cell:first-child { border-left-width: 0; }
.target-head:last-child, .target-cell:last-child { border-right-width: 0; }
.target-row:last-child .target-cell { border-bottom-width: 0; }
.target-cell:first-child { background: white; }
.target-row:nth-child(even) .target-cell:first-child, .target-row:hover .target-cell:first-child { background: rgb(249 250 251); }
:global(.dark .target-head) { background: rgb(17 24 39); }
:global(.dark .target-cell) { color: rgb(209 213 219); }
:global(.dark .target-cell:first-child) { background: rgb(17 24 39); }
:global(.dark .target-row:nth-child(even) .target-cell:first-child), :global(.dark .target-row:hover .target-cell:first-child) { background: rgb(31 41 55); }
:global(.dark .target-input) { border-color: rgb(71 85 105); background: rgb(17 24 39); color: rgb(226 232 240); }
</style>
