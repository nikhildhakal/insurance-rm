<template>
  <AppTeleport v-model="open" title="Add New Policy" size="md">
    <form class="space-y-6" @submit.prevent="saveDraft">
      <section class="rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <AppSelect
            v-model="form.department_id"
            label="Department"
            :options="departmentOptions"
            placeholder="Select Department"
            required
          />
          <div v-if="departmentCodeMissing" class="sm:col-span-2 -mt-2 flex items-center justify-between gap-3 rounded-md border border-amber-300/60 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-700/60 dark:bg-amber-950/20 dark:text-amber-200">
            <span>This department has no short code.</span>
            <AppButton type="button" size="sm" variant="secondary" @click="updateDepartmentCode">Update Department Code</AppButton>
          </div>
          <AppSelect
            v-model="form.product_id"
            label="Class"
            :options="productOptions"
            placeholder="Select Class"
            required
          />

          <AppSelect
            v-model="form.branch_id"
            label="Branch"
            :options="branchOptions"
            placeholder="Select Branch"
            :disabled="!branches.length"
            required
          />
          <AppSelect
            v-model="form.fiscal_year_id"
            label="Fiscal Year"
            :options="fiscalYearOptions"
            :disabled="!canSelectFiscalYear"
            :hint="canSelectFiscalYear ? '' : 'The default fiscal year is selected.'"
            required
          />
        </div>
      </section>

      <div class="flex justify-end gap-2">
        <AppButton type="button" variant="secondary" @click="close">
          Cancel
        </AppButton>
        <AppButton type="submit" variant="primary">
          Next
        </AppButton>
      </div>
    </form>
  </AppTeleport>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  products: { type: Array, default: () => [] },
  branches: { type: Array, default: () => [] },
  fiscalYears: { type: Array, default: () => [] },
  defaultFiscalYearId: { type: [String, Number], default: null },
  canSelectFiscalYear: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'continue'])
const router = useRouter()
const branchOptions = computed(() => props.branches.map(branch => ({
  value: branch.id,
  label: branch.code ? `${branch.name} (${branch.code})` : branch.name,
})))
const fiscalYearOptions = computed(() => props.fiscalYears.map(fiscalYear => ({
  value: fiscalYear.id,
  label: `${fiscalYear.fiscal_year}${fiscalYear.is_default ? ' (Default)' : ''}`,
})))
const open = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const form = reactive({
  department_id: '',
  product_id: '',
  branch_id: '',
  fiscal_year_id: '',
})
const documentNo = ref('')
const selectedDepartment = computed(() => props.products.find(product => String(product.department_id) === String(form.department_id))?.department)
const departmentCodeMissing = computed(() => Boolean(form.department_id && !selectedDepartment.value?.code))

function disabledReason(product) {
  if (product?.department?.is_enabled === false) {
    return product.department.remarks || 'Department disabled.'
  }
  if (product?.is_enabled === false) {
    return product.remarks || 'Class disabled.'
  }
  return ''
}

function isAvailable(product) {
  return product?.department?.is_enabled !== false && product?.is_enabled !== false
}

const departmentOptions = computed(() => {
  const seen = new Set()
  return props.products
    .filter(product => {
      if (seen.has(product.department_id)) return false
      seen.add(product.department_id)
      return true
    })
    .map(product => ({
      value: product.department_id,
      label: product.department?.is_enabled === false
        ? `${product.department?.name || product.department_name || 'Department'} (Disabled — ${disabledReason(product)})`
        : product.department?.name || product.department_name || 'Department',
      disabled: product.department?.is_enabled === false,
    }))
})

const productOptions = computed(() => props.products
  .filter(product => !form.department_id || String(product.department_id) === String(form.department_id))
  .map(product => ({
    value: product.id,
    label: (isAvailable(product)
      ? product.product_name
      : `${product.product_name} (Disabled — ${disabledReason(product)})`) + (form.department_id ? '' : ` — ${product.department?.name || product.department_name || ''}`),
    disabled: !isAvailable(product),
  })))

watch(() => form.department_id, (id) => {
  const product = props.products.find(item => String(item.id) === String(form.product_id))
  if (product && String(product.department_id) !== String(id)) form.product_id = ''
})
watch(() => form.product_id, (id) => {
  const product = props.products.find(item => String(item.id) === String(id))
  if (product && String(form.department_id) !== String(product.department_id)) form.department_id = product.department_id
})

watch(() => [form.department_id, form.product_id, form.branch_id, form.fiscal_year_id, open.value], async ([department_id, product_id, branch_id, fiscal_year_id, isOpen]) => {
  documentNo.value = selectedDepartment.value?.code || ''
  if (!isOpen || !department_id) return
  try {
    const { data } = await api.get('/api/numbering-settings/preview', { params: { type: 'document', department_id, product_id: product_id || undefined, branch_id: branch_id || undefined, fiscal_year_id: fiscal_year_id || undefined } })
    documentNo.value = data.document_no || ''
  } catch { /* final number is generated by the API on save */ }
}, { immediate: true })

watch(open, (isOpen) => {
  if (isOpen) {
    form.fiscal_year_id = props.defaultFiscalYearId
      ? String(props.defaultFiscalYearId)
      : ''
    if (props.branches.length === 1) form.branch_id = props.branches[0].id
  } else {
    form.department_id = ''
    form.product_id = ''
    form.branch_id = ''
    form.fiscal_year_id = ''
    documentNo.value = ''
  }
})

watch(() => props.defaultFiscalYearId, (value) => {
  if (open.value && !form.fiscal_year_id && value) {
    form.fiscal_year_id = String(value)
  }
})

function close() {
  open.value = false
}

function updateDepartmentCode() {
  router.push({ path: '/products', query: { department: form.department_id } })
  close()
}

function saveDraft() {
  if (departmentCodeMissing.value) {
    toast.error('Update the department code before creating a policy.')
    return
  }
  if (!form.department_id || !form.product_id || !form.branch_id || !form.fiscal_year_id) {
    toast.error('Select department, class, branch, and fiscal year first.')
    return
  }

  const product = props.products.find(item => String(item.id) === String(form.product_id))
  if (!isAvailable(product)) {
    toast.error(`Policy creation is disabled. ${disabledReason(product)}`)
    return
  }
  emit('continue', {
    department_id: Number(form.department_id),
    product_id: Number(form.product_id),
    branch_id: Number(form.branch_id),
    fiscal_year_id: Number(form.fiscal_year_id),
    document_no: documentNo.value,
    product_code: product?.product_code || product?.code || product?.id,
  })
  close()
}
</script>
