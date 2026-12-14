<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Edit, Plus, RefreshCw, Save, Trash2, X } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

defineOptions({ name: '/products' })
const route = useRoute()
const router = useRouter()
const products = ref([])
const loading = ref(false)
const saving = ref(false)
const search = ref('')
const editingId = ref(null)
const deleteTarget = ref(null)
const departments = ref([])
const activeDepartment = ref('all')
const sectionClass =
  'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const selectedIds = ref(new Set())
const bulkDeleteOpen = ref(false)
const bulkDeleting = ref(false)

const departmentModalOpen = ref(false)
const departmentDeleteOpen = ref(false)
const savingDepartment = ref(false)
const deletingDepartment = ref(false)
const departmentForm = reactive({
  id: null,
  name: '',
  code: '',
  name_np: '',
  is_enabled: 'true',
  remarks: '',
})
const availabilityOptions = [
  { value: 'true', label: 'Enabled' },
  { value: 'false', label: 'Disabled' },
]

let productsRequestId = 0
let productsLoaded = false

const someSelected = computed(() => selectedIds.value.size > 0)



function clearSelection() {
  selectedIds.value = new Set()
}

const emptyForm = () => ({
  department_id: '',
  department_name: '',
  department_name_np: '',
  products: [
    { product_name: '', product_name_np: '', short_form: '', is_enabled: 'true', remarks: '' },
  ],
})
const form = reactive(emptyForm())
function addProductRow() {
  form.products.push({
    product_name: '',
    product_name_np: '',
    short_form: '',
    is_enabled: 'true',
    remarks: '',
  })
}
function removeProductRow(index) {
  if (form.products.length > 1) form.products.splice(index, 1)
}
const isFormPage = computed(() => route.path === '/add-products')
const title = computed(() => (editingId.value ? 'Edit Product' : 'Add Product'))
const deleteModalOpen = computed({
  get: () => Boolean(deleteTarget.value),
  set: (value) => {
    if (!value) deleteTarget.value = null
  },
})
const columns = [
  { key: 'department_name', label: 'Department', sortable: false },
  { key: 'department_code', label: 'Department Code', sortable: false },
  { key: 'product_name', label: 'Class', sortable: false },
  { key: 'product_name_np', label: 'Class Nepali', sortable: false },
  { key: 'availability', label: 'Status', sortable: false },
  { key: 'remarks', label: 'Remarks', sortable: false },
  { key: 'enabled_disabled_by', label: 'Enabled/Disabled By', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]
const departmentOptions = computed(() =>
  departments.value.map((department) => ({
    value: department.id,
    label: department.name,
  })),
)
const filteredProducts = computed(() => {
  if (activeDepartment.value === 'all') return products.value
  return products.value.filter(
    (product) => String(product.department_id) === String(activeDepartment.value),
  )
})

function resetForm() {
  Object.assign(form, emptyForm())
  editingId.value = null
}

function fillForm(product) {
  resetForm()
  form.department_id = product.department_id
  form.department_name = product.department_name
  form.department_name_np = product.department_name_np
  form.products = [
    {
      product_name: product.product_name,
      product_name_np: product.product_name_np,
      short_form: product.short_form,
      is_enabled: String(product.is_enabled !== false),
      remarks: product.remarks || '',
    },
  ]

  editingId.value = product.id
  router.push(`/add-products?id=${product.id}`)
}

function selectDepartment(id) {
  const department = departments.value.find((item) => String(item.id) === String(id))
  form.department_id = id
  form.department_name = department?.name || ''
  form.department_name_np = department?.name_np || ''
}
async function deleteSelected() {
  const ids = Array.from(selectedIds.value)
  if (!ids.length) return
  bulkDeleting.value = true
  try {
    await Promise.all(ids.map((id) => api.delete(`/api/products/${id}`)))
    toast.success(`${ids.length} product(s) deleted`)
    clearSelection()
    bulkDeleteOpen.value = false
    await loadProducts()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete selected products')
  } finally {
    bulkDeleting.value = false
  }
}

async function saveDepartment() {
  if (!departmentForm.name || !departmentForm.code) {
    toast.error('Department name and code are required.')
    return
  }
  savingDepartment.value = true
  try {
    const payload = {
      name: departmentForm.name,
      code: departmentForm.code,
      name_np: departmentForm.name_np,
      is_enabled: departmentForm.is_enabled === 'true',
      remarks: departmentForm.remarks.trim() || null,
    }
    if (departmentForm.id) {
      const { data } = await api.put(
        `/api/products/departments/${departmentForm.id}`,
        payload,
      )
      const index = departments.value.findIndex((d) => d.id === departmentForm.id)
      if (index !== -1) {
        departments.value[index] = { ...departments.value[index], ...data }
      }
      products.value = products.value.map((product) =>
        String(product.department_id) === String(departmentForm.id)
          ? {
              ...product,
              department_name: data.name,
              department_name_np: data.name_np,
              department: { ...product.department, ...data },
            }
          : product,
      )
      toast.success('Department updated')
    } else {
      await api.post('/api/products/departments', payload)
      await loadDepartments()
      toast.success('Department added')
    }
    closeDepartmentModal()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save department')
  } finally {
    savingDepartment.value = false
  }
}

function deleteDepartment() {
  if (!departmentForm.id || deletingDepartment.value) return
  departmentDeleteOpen.value = true
}

async function confirmDeleteDepartment() {
  if (!departmentForm.id || deletingDepartment.value) return
  deletingDepartment.value = true
  try {
    await api.delete(`/api/products/departments/${departmentForm.id}`)
    toast.success('Department deleted')
    departmentDeleteOpen.value = false
    closeDepartmentModal()
    activeDepartment.value = 'all'
    await Promise.all([loadDepartments(), loadProducts()])
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete department')
  } finally {
    deletingDepartment.value = false
  }
}
function openEditDepartment(department) {
  departmentForm.id = department.id
  departmentForm.name = department.name
  departmentForm.code = department.code || ''
  departmentForm.name_np = department.name_np
  departmentForm.is_enabled = String(department.is_enabled !== false)
  departmentForm.remarks = department.remarks || ''
  departmentModalOpen.value = true
}

function closeDepartmentModal() {
  departmentModalOpen.value = false
  Object.assign(departmentForm, {
    id: null,
    name: '',
    code: '',
    name_np: '',
    is_enabled: 'true',
    remarks: '',
  })
}

function openAddDepartmentModal() {
  closeDepartmentModal()
  departmentModalOpen.value = true
}

function productAvailability(product) {
  if (product.department?.is_enabled === false) {
    return {
      enabled: false,
      label: 'Disabled (Department)',
      remarks: product.department.remarks || 'The department is disabled.',
      changedBy: product.department.enabled_disabled_by_user?.name || '—',
    }
  }
  if (product.is_enabled === false) {
    return {
      enabled: false,
      label: 'Disabled',
      remarks: product.remarks || 'The class is disabled.',
      changedBy: product.enabled_disabled_by_user?.name || '—',
    }
  }
  return {
    enabled: true,
    label: 'Enabled',
    remarks: product.remarks || '',
    changedBy: product.enabled_disabled_by_user?.name || '—',
  }
}

async function loadProducts({ ignoreSearch = false } = {}) {
  const requestId = ++productsRequestId
  productsLoaded = false
  loading.value = true
  try {
    const { data } = await api.get('/api/products', {
      params: { search: ignoreSearch ? '' : search.value, per_page: 100 },
    })
    if (requestId !== productsRequestId) return // stale response, ignore
    products.value = data.data || data
    productsLoaded = true
  } catch (error) {
    if (requestId !== productsRequestId) return
    toast.error(error.response?.data?.message || 'Failed to load products')
  } finally {
    if (requestId === productsRequestId) loading.value = false
  }
}

function normalizeProductName(name) {
  return String(name ?? '').trim().toLowerCase()
}

function findDuplicateProduct(name) {
  const normalizedName = normalizeProductName(name)

  return products.value.find(
    (product) =>
      normalizeProductName(product.product_name) === normalizedName &&
      String(product.id) !== String(editingId.value),
  )
}

function getDuplicateScope(product) {
  return String(product?.department_id) === String(form.department_id) ? 'same' : 'another'
}

function validateDuplicateProducts() {
  const names = new Set()

  for (const product of form.products) {
    const name = normalizeProductName(product.product_name)

    if (names.has(name)) {
      return { product, scope: 'same' }
    }
    names.add(name)

    const existingProduct = findDuplicateProduct(name)
    if (existingProduct) {
      return { product, scope: getDuplicateScope(existingProduct) }
    }
  }

  return null
}

async function loadDepartments() {
  try {
    const { data } = await api.get('/api/products/departments')
    departments.value = data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load departments')
  }
}

async function loadProduct(id) {
  if (!id) return
  loading.value = true
  try {
    const { data } = await api.get(`/api/products/${id}`)
    form.department_id = data.department_id
    form.department_name = data.department_name
    form.department_name_np = data.department_name_np
    form.products = [
      {
        product_name: data.product_name,
        product_name_np: data.product_name_np,
        short_form: data.short_form,
        is_enabled: String(data.is_enabled !== false),
        remarks: data.remarks || '',
      },
    ]
    editingId.value = data.id
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load product')
  } finally {
    loading.value = false
  }
}
async function saveProduct() {
  if (!form.department_id || form.products.some((p) => !p.product_name)) {
    toast.error('Department and all product names are required.')
    return
  }
  if (!productsLoaded || search.value) await loadProducts({ ignoreSearch: true })

  const duplicate = validateDuplicateProducts()
  if (duplicate) {
    toast.error(
      `Product "${duplicate.product.product_name}" already exists in ${duplicate.scope === 'same' ? 'this department' : 'another department'}.`,
    )
    return
  }
  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`/api/products/${editingId.value}`, {
        department_id: form.department_id,
        department_name: form.department_name,
        department_name_np: form.department_name_np,
        ...form.products[0],
        is_enabled: form.products[0].is_enabled === 'true',
        remarks: form.products[0].remarks.trim() || null,
      })
      toast.success('Product updated')
    } else {
      await Promise.all(
        form.products.map((p) =>
          api.post('/api/products', {
            department_id: form.department_id,
            department_name: form.department_name,
            department_name_np: form.department_name_np,
            ...p,
            is_enabled: p.is_enabled === 'true',
            remarks: p.remarks.trim() || null,
          }),
        ),
      )
      toast.success('Product(s) created')
    }
    resetForm()
    await router.push('/products')
    await loadProducts()
  } catch (error) {
    const duplicateName = error.response?.data?.errors?.product_name?.[0]
    const serverDuplicate = duplicateName ? findDuplicateProduct(form.products[0]?.product_name) : null
    toast.error(
      duplicateName
        ? serverDuplicate
          ? `Product "${form.products[0]?.product_name}" already exists in ${getDuplicateScope(serverDuplicate) === 'same' ? 'this department' : 'another department'}.`
          : `Product "${form.products[0]?.product_name}" already exists.`
        : error.response?.data?.message || 'Failed to save product',
    )
  } finally {
    saving.value = false
  }
}

async function deleteProduct() {
  if (!deleteTarget.value) return
  try {
    await api.delete(`/api/products/${deleteTarget.value.id}`)
    toast.success('Product deleted')
    deleteTarget.value = null
    await loadProducts()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete product')
  }
}

onMounted(() => {
  loadDepartments()
  if (isFormPage.value) {
    loadProducts()
    if (route.query.id) loadProduct(route.query.id)
    else if (route.query.department) selectDepartment(route.query.department)
  } else loadProducts()
})
watch(activeDepartment, clearSelection)
watch(products, clearSelection)
watch(
  () => route.path,
  (path) => {
    if (path === '/products') loadProducts()
    if (path === '/add-products') {
      if (route.query.id) loadProduct(route.query.id)
      else {
        resetForm()
        if (route.query.department) selectDepartment(route.query.department)
      }
    }
  },
)
</script>

<template>
  <div class="space-y-6">
    <AppCard
      v-if="!isFormPage"
      title="Product Management"
      subtitle="Create and manage insurance products."
      buttons
    >
    <template #buttons>
  <AppButton variant="ghost" size="md" @click="loadProducts">
    <RefreshCw class="w-4 h-4" />
    Refresh
  </AppButton>
  <AppButton variant="secondary" size="md" @click="openAddDepartmentModal">
    <Plus class="w-4 h-4" />
    Add Department
  </AppButton>
  <AppButton
    variant="success"
    size="md"
    @click="
      router.push(
        '/add-products' +
          (activeDepartment !== 'all' ? `?department=${activeDepartment}` : ''),
      )
    "
  >
    <Plus class="w-4 h-4" />
    New Product
  </AppButton>
</template>

      <div class="mb-4 flex flex-col gap-3 sm:flex-row">
        <AppInput
          v-model="search"
          label="Search"
          placeholder="Department or product name"
          @enter="loadProducts"
        />
        <div class="flex items-end">
          <AppButton variant="primary" @click="loadProducts">Search</AppButton>
        </div>
      </div>

    <div class="mb-4  flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-gray-50/60 p-2 dark:border-gray-800 dark:bg-gray-900/40">
  <button
    type="button"
class=" cursor-pointer whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition"
    :class="
      activeDepartment === 'all'
        ? 'bg-sky-600 text-white shadow-sm'
        : 'text-gray-600 hover:bg-white hover:shadow-sm dark:text-gray-300 dark:hover:bg-gray-800'
    "
    @click="activeDepartment = 'all'"
  >
    All
    <span
      class="ml-1 rounded-full px-1.5 text-[10px]"
      :class="activeDepartment === 'all' ? 'bg-white/20' : 'bg-gray-200 dark:bg-gray-700'"
    >
      {{ products.length }}
    </span>
  </button>
  <button
    v-for="department in departments"
    :key="department.id"
    type="button"
    class="group cursor-pointer whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition inline-flex items-center"
    :title="
      department.is_enabled === false
        ? `Disabled: ${department.remarks || 'No remarks provided'}`
        : 'Enabled'
    "
    :class="
      String(activeDepartment) === String(department.id)
        ? 'bg-sky-600 text-white shadow-sm'
        : 'text-gray-600 hover:bg-white hover:shadow-sm dark:text-gray-300 dark:hover:bg-gray-800'
    "
    @click="activeDepartment = department.id"
  >
    {{ department.name }}
    <span
      v-if="department.is_enabled === false"
      class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-bold text-red-700 dark:bg-red-950/60 dark:text-red-300"
    >
      Disabled
    </span>
    <span
      class="ml-1 rounded-full px-1.5 text-[10px]"
      :class="
        String(activeDepartment) === String(department.id)
          ? 'bg-white/20'
          : 'bg-gray-200 dark:bg-gray-700'
      "
    >
      {{ products.filter((p) => String(p.department_id) === String(department.id)).length }}
    </span>
    <Edit
      class="ml-1.5 h-3.5 w-3.5 transition-opacity hover:!opacity-100"
      :class="
        String(activeDepartment) === String(department.id)
          ? 'opacity-70'
          : 'opacity-0 group-hover:opacity-70'
      "
      @click.stop="openEditDepartment(department)"
    />
    <!-- commented the code with flexible pills of department filter acoording to edit button visiblilty -->
    <!-- <span class="ml-0 w-0 overflow-hidden group-hover:ml-1.5 group-hover:w-3.5 transition-all duration-150">
      <Edit
        class="h-3.5 w-3.5 shrink-0"
        @click.stop="openEditDepartment(department)"
      />
    </span> -->
  </button>
</div>
      <div
        v-if="someSelected"
        class="mb-3 flex items-center justify-between rounded-lg border border-red-200 bg-red-50 px-3 py-2 dark:border-red-900/40 dark:bg-red-950/20"
      >
        <span class="text-sm text-red-700 dark:text-red-300">
          {{ selectedIds.size }} selected
        </span>
        <div class="flex gap-2">
          <AppButton variant="ghost" size="sm" @click="clearSelection">Clear</AppButton>
          <AppButton variant="danger" size="sm" @click="bulkDeleteOpen = true">
            <Trash2 class="h-4 w-4" />
            Delete Selected
          </AppButton>
        </div>
      </div>

      <AppTable
        :columns="columns"
        :rows="filteredProducts"
        :loading="loading"
        :show-search="false"
        :paginate="true"
        :default-page-size="10"
      >
        <template #department_name="{ row }">
          {{ row.department_name }}
        </template>
        <template #department_code="{ row }">
          {{ row.department?.code || row.department_code || '—' }}
        </template>
        <template #availability="{ row }">
          <span
            class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
            :class="
              productAvailability(row).enabled
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'
            "
          >
            {{ productAvailability(row).label }}
          </span>
        </template>
        <template #remarks="{ row }">
          <span class="block max-w-xs whitespace-normal text-xs text-gray-600 dark:text-gray-300">
            {{ productAvailability(row).remarks || '—' }}
          </span>
        </template>
        <template #enabled_disabled_by="{ row }">
          <span class="text-xs text-gray-600 dark:text-gray-300">
            {{ productAvailability(row).changedBy }}
          </span>
        </template>
        <template #actions="{ row }">
          <div class="flex justify-end gap-2">
            <AppButton variant="icon-primary" title="Edit" @click="fillForm(row)">
              <Edit class="h-4 w-4" />
            </AppButton>
            <AppButton variant="icon-danger" title="Delete" @click="deleteTarget = row">
              <Trash2 class="h-4 w-4" />
            </AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>

    <AppCard
      v-if="isFormPage"
      :title="title"
      subtitle="Department and product details."
      back
      @back="router.push('/products')"
    >
      <form class="space-y-6" @submit.prevent="saveProduct">
        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Product Details</p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <AppSelect
              v-model="form.department_id"
              label="Department"
              :options="departmentOptions"
              placeholder="Select Department"
              @update:model-value="selectDepartment"
            />
            <AppInput v-model="form.department_name_np" label="Department Name Nepali" readonly />
          </div>

          <div class="mt-4 space-y-3">
            <div
              v-for="(p, i) in form.products"
              :key="i"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 items-end rounded-md border border-sky-100 p-3 dark:border-sky-900/40"
            >
              <AppInput v-model="p.product_name" label="Product Name" required />
              <AppInput v-model="p.short_form" label="Short Form" />
              <div class="flex gap-2">
                <AppInput v-model="p.product_name_np" label="Product Name Nepali" class="flex-1" />
                <AppButton
                  v-if="!editingId"
                  type="button"
                  variant="icon-danger"
                  title="Remove"
                  @click="removeProductRow(i)"
                >
                  <Trash2 class="h-4 w-4" />
                </AppButton>
              </div>
              <AppSelect
                v-model="p.is_enabled"
                label="Policy Creation"
                :options="availabilityOptions"
                :sort-options="false"
                required
              />
              <AppInput
                v-model="p.remarks"
                type="textarea"
                :rows="2"
                label="Remarks"
                placeholder="Why is this class disabled?"
              />
            </div>

            <AppButton
              v-if="!editingId"
              type="button"
              variant="ghost"
              size="sm"
              @click="addProductRow"
            >
              <Plus class="h-4 w-4" />
              Add Another Product
            </AppButton>
          </div>
        </section>

        <div class="flex justify-end gap-3">
          <AppButton type="button" variant="ghost" @click="router.push('/products')">
            <X class="h-4 w-4" />
            Cancel
          </AppButton>
          <AppButton type="submit" variant="primary" :loading="saving">
            <Save class="h-4 w-4" />
            Save Product
          </AppButton>
        </div>
      </form>
    </AppCard>
  </div>

  <AppTeleport v-model="deleteModalOpen" title="Delete Product" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">Delete {{ deleteTarget?.product_name }}?</p>
    <template #footer>
      <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
      <AppButton variant="danger" @click="deleteProduct">Delete</AppButton>
    </template>
  </AppTeleport>

  <AppTeleport v-model="bulkDeleteOpen" title="Delete Selected Products" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Delete {{ selectedIds.size }} selected product(s)? This cannot be undone.
    </p>
    <template #footer>
      <AppButton variant="ghost" @click="bulkDeleteOpen = false">Cancel</AppButton>
      <AppButton variant="danger" :loading="bulkDeleting" @click="deleteSelected">Delete</AppButton>
    </template>
  </AppTeleport>

  <AppTeleport v-model="departmentModalOpen" :title="departmentForm.id ? 'Edit Department' : 'Add Department'" size="sm">
  <div class="space-y-4">
    <AppInput v-model="departmentForm.name" label="Department Name" required />
    <AppInput v-model="departmentForm.code" label="Department Code" required />
    <AppInput v-model="departmentForm.name_np" label="Department Name Nepali" />
    <AppSelect
      v-model="departmentForm.is_enabled"
      label="Department Status"
      :options="availabilityOptions"
      :sort-options="false"
      required
    />
    <AppInput
      v-model="departmentForm.remarks"
      type="textarea"
      :rows="3"
      label="Remarks"
      placeholder="Why is this department disabled?"
    />
  </div>
  <template #footer>
    <AppButton variant="ghost" @click="closeDepartmentModal">Cancel</AppButton>
    <AppButton
      v-if="departmentForm.id"
      variant="danger"
      :loading="deletingDepartment"
      @click="deleteDepartment"
    >
      <Trash2 class="h-4 w-4" />
      Delete Department
    </AppButton>
    <AppButton variant="primary" :loading="savingDepartment" @click="saveDepartment">Save</AppButton>
  </template>
</AppTeleport>

  <AppTeleport v-model="departmentDeleteOpen" title="Delete Department" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">
      Delete {{ departmentForm.name }}? This cannot be undone.
    </p>
    <template #footer>
      <AppButton variant="ghost" @click="departmentDeleteOpen = false">Cancel</AppButton>
      <AppButton variant="danger" :loading="deletingDepartment" @click="confirmDeleteDepartment">
        Delete
      </AppButton>
    </template>
  </AppTeleport>
</template>
