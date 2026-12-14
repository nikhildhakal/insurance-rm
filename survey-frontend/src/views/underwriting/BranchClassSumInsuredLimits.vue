<template>
  <AppCard
    title="Sum Insured Limits"
    subtitle="Set the maximum sum insured allowed for each product class by branch and fiscal year."
    buttons
  >
    <template #buttons>
      <AppButton
        variant="secondary"
        size="sm"
        :disabled="!selectedBranchId || !selectedFiscalYearId || loading || saving"
        @click="openApplyDialog()"
      >
        Apply to Multiple Classes
      </AppButton>
      <AppButton
        variant="success"
        size="sm"
        :loading="saving"
        :disabled="!selectedBranchId || !selectedFiscalYearId || loading"
        @click="save"
      >
        Save Limits
      </AppButton>
    </template>

    <div class="mb-4 grid gap-3 md:grid-cols-2 xl:grid-cols-12">
      <AppSelect
        v-model="selectedBranchId"
        class="xl:col-span-3"
        label="Branch"
        :options="branchOptions"
        :loading="loading"
        required
        @update:model-value="loadBranchLimits"
      />
      <AppSelect
        v-model="selectedFiscalYearId"
        class="xl:col-span-2"
        label="Fiscal Year"
        :options="fiscalYearOptions"
        :disabled="!canSelectFiscalYear"
        :hint="canSelectFiscalYear ? '' : 'The default fiscal year is selected.'"
        required
        @update:model-value="loadFiscalYearLimits"
      />
      <AppSelect
        v-model="selectedDepartmentId"
        class="xl:col-span-4"
        label="Department"
        :options="departmentOptions"
        placeholder="All departments"
        clearable
      />
      <AppInput
        v-model="classSearch"
        class="xl:col-span-3"
        label="Search Class"
        placeholder="Class name or code"
      />
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
      <div class="max-h-[65vh] overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800">
            <tr class="border-b border-gray-200 dark:border-gray-700">
              <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 dark:text-gray-300">
                Department
              </th>
              <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 dark:text-gray-300">
                Class
              </th>
              <th class="w-72 px-4 py-2 text-right text-xs font-semibold text-gray-600 dark:text-gray-300">
                Sum Insured Limit
              </th>
              <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 dark:text-gray-300">
                Updated By
              </th>
              <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 dark:text-gray-300">
                Updated At
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                Loading class limits...
              </td>
            </tr>
            <template v-else>
            <tr
              v-for="product in filteredProducts"
              :key="product.id"
              class="border-b border-gray-100 last:border-0 dark:border-gray-800"
              :class="{ 'bg-amber-50 dark:bg-amber-900/20': isUnsaved(product.id) }"
            >
              <td class="px-4 py-2 text-xs text-gray-600 dark:text-gray-400">
                {{ departmentName(product) }}
              </td>
              <td class="px-4 py-2 text-gray-800 dark:text-gray-100">
                <div class="flex flex-wrap items-center gap-2">
                  <span>{{ product.product_name }}</span>
                  <span v-if="product.product_code" class="text-xs text-gray-500 dark:text-gray-400">
                    {{ product.product_code }}
                  </span>
                  <span
                    v-if="product.is_enabled === false || product.department?.is_enabled === false"
                    class="rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-700 dark:bg-red-900/30 dark:text-red-300"
                  >
                    Disabled
                  </span>
                </div>
              </td>
              <td class="px-4 py-2">
                <div class="flex items-center gap-1">
                  <AppInput
                    v-model="productLimits[product.id]"
                    type="number"
                    nepali-number
                    input-mode="decimal"
                    :decimals="2"
                    input-class="text-right font-mono"
                    placeholder="Not set"
                    :disabled="!selectedBranchId || !selectedFiscalYearId"
                    @blur="padLimit(product.id)"
                  />
                  <AppButton
                    variant="icon-primary"
                    :class="{ invisible: !(Number(productLimits[product.id]) > 0) }"
                    :disabled="!selectedBranchId || !selectedFiscalYearId"
                    title="Apply this limit to other classes"
                    aria-label="Apply this limit to other classes"
                    @click="openApplyDialog(product.id)"
                  >
                    <CopyPlus class="h-4 w-4" />
                  </AppButton>
                </div>
              </td>
              <td class="whitespace-nowrap px-4 py-2 text-xs text-gray-600 dark:text-gray-400">
                {{ productLimitMeta[product.id]?.updated_by_user?.name || '—' }}
              </td>
              <td class="whitespace-nowrap px-4 py-2 text-xs text-gray-600 dark:text-gray-400">
                {{ formatUpdatedAt(productLimitMeta[product.id]?.updated_at) }}
              </td>
            </tr>
            <tr v-if="!loading && !filteredProducts.length">
              <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                No classes match the selected filters.
              </td>
            </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>

    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
      Leave a value blank when the selected branch has no limit for that class.
      Highlighted rows are not saved yet.
    </p>

    <ApplySumInsuredLimitDialog
      v-model="applyDialogOpen"
      :products="enabledProducts"
      :limits="productLimits"
      :context="applyContext"
      :initial-amount="applySource.amount"
      :initial-product-id="applySource.productId"
      @apply="applyToClasses"
    />
  </AppCard>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import { CopyPlus } from 'lucide-vue-next'
import ApplySumInsuredLimitDialog from './ApplySumInsuredLimitDialog.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { padDecimals } from '@/lib/numberFormatter'

defineOptions({ name: '/underwriting/branch-class-sum-insured-limits' })

const branches = ref([])
const departments = ref([])
const fiscalYears = ref([])
const products = ref([])
const productLimits = ref({})
const productLimitMeta = ref({})
const selectedBranchId = ref('')
const selectedFiscalYearId = ref('')
const selectedDepartmentId = ref('')
const classSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const canSelectFiscalYear = ref(false)
const applyDialogOpen = ref(false)
const applySource = ref({ productId: null, amount: '' })
let requestSequence = 0

const branchOptions = computed(() => branches.value.map(branch => ({
  value: branch.id,
  label: [branch.branch_name_english || branch.branch_name_nepali || `Branch ${branch.id}`, branch.branch_code]
    .filter(Boolean)
    .join(' - '),
})))

const departmentOptions = computed(() => departments.value.map(department => ({
  value: department.id,
  label: department.name,
})))

const fiscalYearOptions = computed(() => fiscalYears.value.map(fiscalYear => ({
  value: fiscalYear.id,
  label: `${fiscalYear.fiscal_year}`,
})))

const filteredProducts = computed(() => {
  const departmentId = String(selectedDepartmentId.value || '')
  const search = classSearch.value.trim().toLowerCase()

  return products.value.filter(product => {
    const matchesDepartment = !departmentId || String(product.department_id || '') === departmentId
    const classText = `${product.product_name || ''} ${product.product_name_np || ''} ${product.product_code || ''}`.toLowerCase()
    return matchesDepartment && (!search || classText.includes(search))
  })
})

const enabledProducts = computed(() => products.value.filter(
  product => product.is_enabled !== false && product.department?.is_enabled !== false,
))

const applyContext = computed(() => {
  const labelOf = (options, value) => options.find(option => String(option.value) === String(value))?.label
  return [
    labelOf(branchOptions.value, selectedBranchId.value),
    labelOf(fiscalYearOptions.value, selectedFiscalYearId.value),
  ].filter(Boolean).join(' · ')
})

function openApplyDialog(productId = null) {
  applySource.value = { productId, amount: productId ? productLimits.value[productId] : '' }
  applyDialogOpen.value = true
}

function applyToClasses({ productIds, amount }) {
  productLimits.value = {
    ...productLimits.value,
    ...Object.fromEntries(productIds.map(id => [id, amount])),
  }
  toast.info(`Limit applied to ${productIds.length} class(es). Click Save Limits to store it.`)
}

function isUnsaved(productId) {
  const current = productLimits.value[productId] ?? ''
  const saved = productLimitMeta.value[productId]?.sum_insured_limit ?? ''
  if (current === '' || saved === '') return current !== saved
  return Number(current) !== Number(saved)
}

function departmentName(product) {
  return product.department?.name || product.department_name || '—'
}

function applyLimits(limits) {
  productLimits.value = Object.fromEntries(
    limits.map(limit => [limit.product_id, limit.sum_insured_limit]),
  )
  productLimitMeta.value = Object.fromEntries(
    limits.map(limit => [limit.product_id, limit]),
  )
}

function padLimit(productId) {
  const value = productLimits.value[productId]
  if (value) productLimits.value[productId] = padDecimals(value)
}

function formatUpdatedAt(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('en-CA', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

async function fetchSetup(branchId = '', fiscalYearId = selectedFiscalYearId.value) {
  const sequence = ++requestSequence
  loading.value = true

  try {
    const params = {}
    if (branchId) params.branch_id = branchId
    if (fiscalYearId) params.fiscal_year_id = fiscalYearId

    const { data } = await api.get('/api/branch-product-sum-insured-limits', { params })
    if (sequence !== requestSequence) return

    branches.value = data.branches || []
    departments.value = data.departments || []
    fiscalYears.value = data.fiscal_years || []
    products.value = data.products || []
    canSelectFiscalYear.value = Boolean(data.can_select_fiscal_year)
    selectedFiscalYearId.value = data.selected_fiscal_year_id
      ? String(data.selected_fiscal_year_id)
      : ''
    applyLimits(data.limits || [])
  } catch (error) {
    if (sequence === requestSequence) {
      toast.error(error.response?.data?.message || 'Failed to load branch class limits')
    }
  } finally {
    if (sequence === requestSequence) loading.value = false
  }
}

async function loadBranchLimits(branchId) {
  applyLimits([])
  if (!branchId) {
    requestSequence += 1
    loading.value = false
    return
  }
  await fetchSetup(branchId, selectedFiscalYearId.value)
}

async function loadFiscalYearLimits(fiscalYearId) {
  applyLimits([])
  if (!fiscalYearId || !selectedBranchId.value) {
    requestSequence += 1
    loading.value = false
    return
  }
  await fetchSetup(selectedBranchId.value, fiscalYearId)
}

function limitsPayload() {
  return Object.entries(productLimits.value)
    .filter(([, limit]) => limit !== '' && limit !== null && limit !== undefined)
    .map(([productId, limit]) => ({
      product_id: Number(productId),
      sum_insured_limit: String(limit).replace(/,/g, ''),
    }))
}

async function save() {
  if (!selectedBranchId.value) {
    toast.error('Select a branch before saving limits')
    return
  }
  if (!selectedFiscalYearId.value) {
    toast.error('A default fiscal year must be configured before saving limits')
    return
  }

  saving.value = true
  try {
    const { data } = await api.post('/api/branch-product-sum-insured-limits', {
      branch_id: Number(selectedBranchId.value),
      fiscal_year_id: Number(selectedFiscalYearId.value),
      product_limits: limitsPayload(),
    })
    applyLimits(data.limits || [])
    toast.success(data.message || 'Branch class limits updated')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save branch class limits')
  } finally {
    saving.value = false
  }
}

onMounted(fetchSetup)
</script>
