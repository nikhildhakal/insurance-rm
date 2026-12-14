<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import ReinsuranceCalculationTab from './ReinsuranceCalculationTab.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const products = ref([])
const fiscalYears = ref([])
const filters = reactive({ department_id: '', product_id: '', year: '' })

const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const departmentOptions = computed(() => {
  const seen = new Set()
  return products.value
    .filter(p => { if (seen.has(p.department_id)) return false; seen.add(p.department_id); return true })
    .map(p => ({ value: p.department_id, label: p.department?.name || p.department_name }))
})

const productOptions = computed(() =>
  products.value
    .filter(p => String(p.department_id) === String(filters.department_id))
    .map(p => ({ value: p.id, label: p.product_name }))
)
const fiscalYearOptions = computed(() => fiscalYears.value.map(y => ({ value: y.fiscal_year || y, label: y.fiscal_year || y })))

watch(() => filters.department_id, () => { filters.product_id = '' })

onMounted(async () => {
  try {
    const [productsResponse, yearsResponse] = await Promise.all([
      api.get('/api/products', { params: { per_page: 100 } }),
      api.get('/api/fiscal-years', { params: { per_page: 1000 } }),
    ])
    products.value = productsResponse.data.data || productsResponse.data
    fiscalYears.value = yearsResponse.data.data || yearsResponse.data
    filters.year = fiscalYears.value.find(item => item.is_default)?.fiscal_year || fiscalYears.value[0]?.fiscal_year || fiscalYears.value[0] || ''
  } catch {
    toast.error('Failed to load products')
  }
})
</script>

<template>
  <AppLayout>
    <AppCard title="Reinsurance Calculation">
      <section :class="sectionClass">
        <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Select Product Rate Scope</p>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <AppSelect v-model="filters.department_id" label="Department" :options="departmentOptions" placeholder="Select Department" />
          <AppSelect v-model="filters.product_id" label="Product" :options="productOptions" placeholder="Select Product" :disabled="!filters.department_id" />
          <AppSelect v-model="filters.year" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select Fiscal Year" />
        </div>
      </section>

      <template v-if="filters.department_id && filters.product_id && filters.year">
        <div class="mt-6">
          <ReinsuranceCalculationTab :department-id="filters.department_id" :product-id="filters.product_id" :fiscal-year="filters.year" />
        </div>
      </template>
    </AppCard>
  </AppLayout>
</template>
