<template>
  <AppCard
    title="Currency & Exchange Rates"
    subtitle="Manage currencies, exchange rates and the default currency."
    buttons
  >
    <template #buttons>
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" size="sm" @click="openCurrencyModal">+ Add Currency</AppButton>
        <AppButton variant="success" size="sm" @click="openCreate">+ Create Exchange Rate</AppButton>
      </div>
    </template>

    <AppTable
      :columns="columns"
      :rows="rates"
      :loading="loading"
      :show-search="true"
      search-placeholder="Search currency or exchange rate..."
      :search-button="true"
      :paginate="true"
      :server-side="true"
      :total-rows="total"
      sort-field="id"
      sort-direction="asc"
      @search="onSearch"
      @page-change="onPageChange"
    >
      <template #currency="{ row }">{{ row.currency?.code || '—' }}</template>
      <template #exchange_rate="{ value }">{{ formatRate(value) }}</template>
      <template #updated_by="{ row }">{{ row.updated_by?.name || '—' }}</template>
      <template #updated_at="{ value }">{{ formatDate(value) }}</template>
      <template #is_default="{ value }">{{ value ? 1 : 0 }}</template>
      <template #actions="{ row }">
        <div class="flex justify-end gap-2">
          <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
          <AppButton variant="danger" size="sm" @click="remove(row)">Delete</AppButton>
        </div>
      </template>
    </AppTable>

    <AppTeleport
      v-model="rateModalOpen"
      :title="editingId ? 'Edit Exchange Rate' : 'Create Exchange Rate'"
      size="md"
    >
      <div class="grid gap-4 sm:grid-cols-2">
        <AppSelect
          v-model="form.currency_id"
          label="Currency"
          :options="currencyOptions"
          :sort-options="false"
          required
        />
        <AppInput
          v-model="form.exchange_rate"
          nepali-number
          label="Exchange Rate"
          type="text"
          input-mode="decimal"
          placeholder="0.000"
          input-class="text-right"
          required
        />
      </div>

      <label class="mt-4 flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
        <input
          v-model="form.is_default"
          type="checkbox"
          class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
        />
        Use as the default currency
      </label>
      <p v-if="editingDefault && !form.is_default" class="mt-1 text-xs text-amber-600 dark:text-amber-400">
        The current default stays selected until another currency is made default.
      </p>

      <template #footer>
        <AppButton variant="secondary" @click="rateModalOpen = false">Cancel</AppButton>
        <AppButton variant="success" :loading="saving" @click="saveRate">
          {{ editingId ? 'Update Rate' : 'Create Rate' }}
        </AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="currencyModalOpen" title="Manage Currencies" size="md">
      <AppInput
        v-model="currencyCode"
        :label="currencyEditingId ? 'Currency Code' : 'New Currency Code'"
        placeholder="e.g. EUR"
        :max-length="10"
        @enter="saveCurrency"
      />

      <div class="mt-4 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/50">
        <div class="border-b border-gray-200 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:text-gray-400">
          Existing currencies
        </div>
        <div
          v-for="currency in currencies"
          :key="currency.id"
          class="flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 last:border-0 dark:border-gray-700 dark:bg-gray-900"
        >
          <span class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ currency.code }}</span>
          <div class="flex gap-2">
            <AppButton variant="secondary" size="sm" @click="editCurrency(currency)">Edit</AppButton>
            <AppButton variant="danger" size="sm" @click="deleteCurrency(currency)">Delete</AppButton>
          </div>
        </div>
        <p v-if="!currencies.length" class="px-4 py-4 text-sm text-gray-500 dark:text-gray-400">
          No currencies found.
        </p>
      </div>

      <template #footer>
        <AppButton variant="secondary" @click="closeOrResetCurrencyForm">
          {{ currencyEditingId ? 'Cancel Edit' : 'Close' }}
        </AppButton>
        <AppButton variant="success" :loading="currencySaving" @click="saveCurrency">
          {{ currencyEditingId ? 'Update' : 'Save' }}
        </AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="deleteModalOpen" title="Delete Exchange Rate" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Are you sure you want to delete the exchange rate for
        <strong>{{ deleteTarget?.currency?.code || `rate #${deleteTarget?.id}` }}</strong>?
      </p>
      <template #footer>
        <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
        <AppButton
          variant="danger"
          :loading="deletingId === deleteTarget?.id"
          @click="confirmDelete"
        >
          Delete
        </AppButton>
      </template>
    </AppTeleport>
  </AppCard>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'

defineOptions({ name: '/underwriting/currency-exchanges' })

const emptyForm = () => ({ currency_id: '', exchange_rate: '', is_default: false })
const columns = [
  { key: 'id', label: 'Rate ID', sortable: false, align: 'right' },
  { key: 'currency', label: 'Currency', sortable: false },
  { key: 'exchange_rate', label: 'Exchange Rate', sortable: false, align: 'right' },
  { key: 'updated_by', label: 'Updated By', sortable: false },
  { key: 'updated_at', label: 'Update Date', sortable: false },
  { key: 'is_default', label: 'Is Default', sortable: false, align: 'right' },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const rates = ref([])
const currencies = ref([])
const form = ref(emptyForm())
const loading = ref(false)
const saving = ref(false)
const rateModalOpen = ref(false)
const editingId = ref(null)
const editingDefault = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(10)
const search = ref('')
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const deletingId = ref(null)
const currencyModalOpen = ref(false)
const currencyCode = ref('')
const currencyEditingId = ref(null)
const currencySaving = ref(false)

const currencyOptions = computed(() => {
  return currencies.value.map((currency) => ({
    value: currency.id,
    label: currency.code,
    disabled:
      Boolean(currency.has_exchange_rate) &&
      String(currency.id) !== String(form.value.currency_id),
  }))
})

function formatRate(value) {
  const number = Number(value)
  if (!Number.isFinite(number)) return '—'
  return number.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 6 })
}

function formatDate(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return `${formatAdDate(value)} ${date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

async function loadRates() {
  loading.value = true
  try {
    const { data } = await api.get('/api/currency-exchange-rates', {
      params: {
        page: page.value,
        per_page: pageSize.value,
        search: search.value || undefined,
      },
    })
    rates.value = data.data || data
    total.value = data.total ?? rates.value.length
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load exchange rates')
  } finally {
    loading.value = false
  }
}

async function loadCurrencies() {
  try {
    const { data } = await api.get('/api/currencies')
    currencies.value = data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load currencies')
  }
}

function onPageChange({ page: nextPage, pageSize: nextPageSize }) {
  page.value = nextPage
  pageSize.value = nextPageSize
  loadRates()
}

function onSearch(query) {
  search.value = query
  page.value = 1
  loadRates()
}

function openCreate() {
  form.value = emptyForm()
  editingId.value = null
  editingDefault.value = false
  rateModalOpen.value = true
}

function openEdit(rate) {
  form.value = {
    currency_id: String(rate.currency_id),
    exchange_rate: rate.exchange_rate,
    is_default: Boolean(rate.is_default),
  }
  editingId.value = rate.id
  editingDefault.value = Boolean(rate.is_default)
  rateModalOpen.value = true
}

async function saveRate() {
  if (!form.value.currency_id || !String(form.value.exchange_rate).trim()) {
    toast.error('Currency and exchange rate are required')
    return
  }

  saving.value = true
  try {
    const payload = {
      currency_id: Number(form.value.currency_id),
      exchange_rate: String(form.value.exchange_rate).replaceAll(',', ''),
      is_default: Boolean(form.value.is_default),
    }
    const wasEditing = Boolean(editingId.value)

    if (editingId.value) {
      await api.put(`/api/currency-exchange-rates/${editingId.value}`, payload)
    } else {
      await api.post('/api/currency-exchange-rates', payload)
    }

    rateModalOpen.value = false
    await Promise.all([loadRates(), loadCurrencies()])
    toast.success(wasEditing ? 'Exchange rate updated' : 'Exchange rate created')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save exchange rate')
  } finally {
    saving.value = false
  }
}

function remove(rate) {
  deleteTarget.value = rate
  deleteModalOpen.value = true
}

async function confirmDelete() {
  if (!deleteTarget.value) return
  deletingId.value = deleteTarget.value.id
  try {
    await api.delete(`/api/currency-exchange-rates/${deleteTarget.value.id}`)
    await Promise.all([loadRates(), loadCurrencies()])
    toast.success('Exchange rate deleted')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete exchange rate')
  } finally {
    deletingId.value = null
    deleteTarget.value = null
    deleteModalOpen.value = false
  }
}

function openCurrencyModal() {
  resetCurrencyForm()
  currencyModalOpen.value = true
}

function resetCurrencyForm() {
  currencyCode.value = ''
  currencyEditingId.value = null
}

function closeOrResetCurrencyForm() {
  if (currencyEditingId.value) {
    resetCurrencyForm()
  } else {
    currencyModalOpen.value = false
  }
}

function editCurrency(currency) {
  currencyEditingId.value = currency.id
  currencyCode.value = currency.code
}

async function saveCurrency() {
  const code = currencyCode.value.trim().toUpperCase()
  if (!code) {
    toast.error('Currency code is required')
    return
  }

  currencySaving.value = true
  try {
    const wasEditing = Boolean(currencyEditingId.value)
    if (currencyEditingId.value) {
      await api.put(`/api/currencies/${currencyEditingId.value}`, { code })
    } else {
      await api.post('/api/currencies', { code })
    }

    await loadCurrencies()
    await loadRates()
    resetCurrencyForm()
    toast.success(wasEditing ? 'Currency updated' : 'Currency added')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save currency')
  } finally {
    currencySaving.value = false
  }
}

async function deleteCurrency(currency) {
  if (!window.confirm(`Delete currency "${currency.code}"?`)) return

  try {
    await api.delete(`/api/currencies/${currency.id}`)
    currencies.value = currencies.value.filter((item) => item.id !== currency.id)
    if (currencyEditingId.value === currency.id) resetCurrencyForm()
    toast.success('Currency deleted')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete currency')
  }
}

onMounted(() => {
  loadCurrencies()
  loadRates()
})
</script>
