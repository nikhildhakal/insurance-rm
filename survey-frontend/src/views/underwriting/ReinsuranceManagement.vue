<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { Edit, Plus, RefreshCw, Save, Trash2, X } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import api from '@/lib/axios'

const records = ref([])
const countries = ref([])
const loading = ref(false)
const saving = ref(false)
const showForm = ref(false)
const editingId = ref(null)
const deleteTarget = ref(null)
const searches = reactive({ reinsurer: '', broker: '' })
const activeTab = ref('reinsurer')
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const emptyForm = () => ({
  party_type: 'reinsurer',
  company_type: '',
  company_origin: '',
  company_name: '',
  province_id: '',
  district_id: '',
  local_level_id: '',
  ward_no: '',
  tole: '',
  house_no: '',
  district_name: '',
  local_level_name: '',
  province_name: '',
  latitude: '',
  longitude: '',
  location_name: '',
  vat_pan_registration_number: '',
  phone_number: '',
  email: '',
  rating: '',
  account_code: '',
  bank_account_details: '',
  foreign_country: '',
  foreign_city: '',
  foreign_full_address: '',
  foreign_registration_number: '',
  foreign_phone_number: '',
  foreign_email: '',
  foreign_account_code: '',
  foreign_bank_account_details: '',
})

const form = reactive(emptyForm())
const temporaryAddress = reactive({ province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', house_no: '', latitude: '', longitude: '', location_name: '' })
const sameAsPermanent = ref(false)

const columns = [
  { key: 'company_name', label: 'Company', sortable: false },
  { key: 'company_type', label: 'Type', sortable: false },
  { key: 'company_origin', label: 'Origin', sortable: false },
  { key: 'contact', label: 'Contact', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const reinsurerTypeOptions = [
  { value: 'reinsurer_facultative', label: 'Reinsurer(Facultative)' },
  { value: 'reinsurer_treaty', label: 'Reinsurer(Treaty)' },
  { value: 'static_label', label: 'Static Label' },
]
const brokerTypeOptions = [
  { value: 'broker', label: 'Broker' },
]
const reinsurerOriginOptions = [
  { value: 'foreign_reinsurance', label: 'Foreign Reinsurance' },
  { value: 'nepali_general', label: 'Nepali General' },
  { value: 'nepali_reinsurance', label: 'Nepali Reinsurance' },
]
const brokerOriginOptions = [
  { value: 'foreign_broker', label: 'Foreign Broker' },
  { value: 'nepali_broker', label: 'Nepali Broker' },
]
const countryOptions = computed(() => countries.value.map(country => ({ value: country.name, label: country.name })))

const partyLabel = computed(() => activeTab.value === 'broker' ? 'Broker' : 'Reinsurer')
const companyTypeOptions = computed(() => activeTab.value === 'broker' ? brokerTypeOptions : reinsurerTypeOptions)
const originOptions = computed(() => activeTab.value === 'broker' ? brokerOriginOptions : reinsurerOriginOptions)
const title = computed(() => (editingId.value ? 'Edit ' : 'Add ') + partyLabel.value)
const search = computed({
  get: () => searches[activeTab.value],
  set: value => { searches[activeTab.value] = value },
})
const isLocalCompany = computed(() => String(form.company_origin || '').toLowerCase().includes('nepali'))
const isForeignCompany = computed(() => String(form.company_origin || '').toLowerCase().includes('foreign'))
const deleteModalOpen = computed({ get: () => Boolean(deleteTarget.value), set: v => { if (!v) deleteTarget.value = null } })
const partyType = row => row.party_type || (String(row.company_type || '').includes('broker') || String(row.company_origin || '').includes('broker') ? 'broker' : 'reinsurer')
const rows = computed(() => records.value.filter(row => partyType(row) === activeTab.value).map(row => ({
  ...row,
  contact: row.foreign_phone_number || row.foreign_email || row.phone_number || row.email || '',
})))

function selectTab(tab) {
  activeTab.value = tab
  loadRecords()
}

function resetForm() {
  Object.assign(form, emptyForm())
  Object.assign(temporaryAddress, { province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', house_no: '', latitude: '', longitude: '', location_name: '' })
  sameAsPermanent.value = false
  editingId.value = null
  form.party_type = activeTab.value
}

function openForm(row = null, type = activeTab.value) {
  activeTab.value = type
  resetForm()
  if (row) {
    Object.keys(form).forEach(key => { form[key] = row[key] ?? '' })
    Object.keys(temporaryAddress).forEach(key => { temporaryAddress[key] = row['temporary_' + key] ?? '' })
    const addressKeys = ['province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'house_no', 'latitude', 'longitude', 'location_name']
    const hasTemporaryAddress = addressKeys.some(key => row['temporary_' + key] !== null && row['temporary_' + key] !== undefined && row['temporary_' + key] !== '')
    sameAsPermanent.value = hasTemporaryAddress && addressKeys.every(key => String(row['temporary_' + key] ?? '') === String(row[key] ?? ''))
    editingId.value = row.id
    form.party_type = partyType(row)
  }
  showForm.value = true
}

function updateTemporaryAddress(next) {
  Object.assign(temporaryAddress, next)
}

function copyPermanentAddress() {
  Object.assign(temporaryAddress, {
    province_id: form.province_id, district_id: form.district_id, local_level_id: form.local_level_id,
    ward_no: form.ward_no, tole: form.tole, house_no: form.house_no,
    latitude: form.latitude, longitude: form.longitude, location_name: form.location_name,
  })
}

function closeForm() {
  showForm.value = false
  resetForm()
}

async function loadRecords() {
  loading.value = true
  try {
    const { data } = await api.get('/api/reinsurance-companies', { params: { search: search.value, per_page: 100 } })
    records.value = data.data || data
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load reinsurance records')
  } finally {
    loading.value = false
  }
}

async function loadCountries() {
  try {
    const { data } = await api.get('/api/countries')
    countries.value = data
  } catch {
    countries.value = []
  }
}

async function saveRecord() {
  if (!form.company_name) return toast.error('Company name is required.')
  Object.keys(temporaryAddress).forEach(key => { form['temporary_' + key] = temporaryAddress[key] })
  form.party_type = activeTab.value
  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`/api/reinsurance-companies/${editingId.value}`, form)
      toast.success('Reinsurance updated')
    } else {
      await api.post('/api/reinsurance-companies', form)
      toast.success('Reinsurance created')
    }
    closeForm()
    await loadRecords()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save reinsurance')
  } finally {
    saving.value = false
  }
}

async function deleteRecord() {
  if (!deleteTarget.value) return
  try {
    await api.delete(`/api/reinsurance-companies/${deleteTarget.value.id}`)
    toast.success('Reinsurance deleted')
    deleteTarget.value = null
    await loadRecords()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to delete reinsurance')
  }
}

useReloadOnReturn(() => loadRecords())
onMounted(() => {
  loadCountries()
  loadRecords()
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <AppCard v-if="!showForm" title="Reinsurance & Broker Management" buttons>
        <template #buttons>
          <AppButton variant="ghost" size="sm" @click="loadRecords"><RefreshCw class="h-4 w-4" />Refresh</AppButton>
          <AppButton v-if="activeTab === 'reinsurer'" variant="success" size="sm" @click="openForm(null, 'reinsurer')"><Plus class="h-4 w-4" />Add Reinsurer</AppButton>
          <AppButton v-else variant="success" size="sm" @click="openForm(null, 'broker')"><Plus class="h-4 w-4" />Add Broker</AppButton>
        </template>
        <div class="mb-4">
          <div class="flex gap-2 border-b border-gray-200 dark:border-gray-700">
            <button v-for="tab in [{ value: 'reinsurer', label: 'Reinsurer' }, { value: 'broker', label: 'Broker' }]" :key="tab.value" type="button" class="border-b-2 px-3 py-2 text-sm font-medium" :class="activeTab === tab.value ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500'" @click="selectTab(tab.value)">{{ tab.label }}</button>
          </div>
          <div class="mt-4 flex flex-col gap-3 sm:flex-row">
            <AppInput v-model="search" :label="'Search ' + (activeTab === 'broker' ? 'Broker' : 'Reinsurer')" placeholder="Company, type or email" @enter="loadRecords" />
            <div class="flex items-end"><AppButton variant="primary" @click="loadRecords">Search</AppButton></div>
          </div>
        </div>
        <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="false" :paginate="true">
          <template #actions="{ row }">
            <div class="flex justify-end gap-2">
              <AppButton variant="icon-primary" title="Edit" @click="openForm(row)"><Edit class="h-4 w-4" /></AppButton>
              <AppButton variant="icon-danger" title="Delete" @click="deleteTarget = row"><Trash2 class="h-4 w-4" /></AppButton>
            </div>
          </template>
        </AppTable>
      </AppCard>

      <AppCard v-else :title="title" subtitle="Reinsurance & Broker Management details." back @back="closeForm">
        <form class="space-y-6" @submit.prevent="saveRecord">
          <section :class="sectionClass">
            <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Company Details</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <AppSelect v-model="form.company_type" :label="partyLabel + ' Type'" :options="companyTypeOptions" :placeholder="'Select ' + partyLabel.toLowerCase() + ' type'" />
              <AppSelect v-model="form.company_origin" label="Nepali/Foreign Company" :options="originOptions" :placeholder="'Select ' + partyLabel.toLowerCase() + ' origin'" />
              <AppInput v-model="form.company_name" label="Company Name" required />
            </div>
          </section>

          <section v-if="isLocalCompany" :class="sectionClass">
            <AddressFields
              :model-value="form"
              title="Permanent Address"
              @update:model-value="Object.assign(form, $event)"
            />
          </section>

          <section v-if="isLocalCompany" :class="sectionClass">
            <div class="mb-3 flex items-center justify-between gap-3">
              <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Temporary Address</p>
              <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                <input v-model="sameAsPermanent" type="checkbox" @change="sameAsPermanent && copyPermanentAddress()" />
                Same as permanent address
              </label>
            </div>
            <AddressFields
              :model-value="temporaryAddress"
              :disabled="sameAsPermanent"
              title="Temporary Address"
              @update:model-value="updateTemporaryAddress"
            />
          </section>

          <section v-if="isLocalCompany" :class="sectionClass">
            <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Other Company Details</p>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <AppInput v-model="form.vat_pan_registration_number" label="VAT/PAN Registration Number" type="number" />
              <AppInput v-model="form.phone_number" label="Phone Number" type="number" />
              <AppInput v-model="form.email" label="Email" type="email" />
              <AppInput v-model="form.rating" label="Rating" type="number" />
              <AppInput v-model="form.account_code" label="Account Code" type="number" />
              <AppInput v-model="form.bank_account_details" label="Bank Account Details" type="textarea" class="sm:col-span-2 lg:col-span-3" />
            </div>
          </section>

          <section v-if="isForeignCompany" :class="sectionClass">
            <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Address (if Foreign Company)</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <AppSelect v-model="form.foreign_country" label="Country" :options="countryOptions" placeholder="Select country" />
              <AppInput v-model="form.foreign_city" label="City" />
              <AppInput v-model="form.foreign_full_address" label="Full Address" />
              <AppInput v-model="form.foreign_registration_number" label="Registration Number" />
              <AppInput v-model="form.foreign_phone_number" label="Phone Number" />
              <AppInput v-model="form.foreign_email" label="Email" type="email" />
              <AppInput v-model="form.foreign_account_code" label="Account Code" type="number" />
              <AppInput v-model="form.foreign_bank_account_details" label="Bank Account Details" type="textarea" class="sm:col-span-2 lg:col-span-3" />
            </div>
          </section>

          <div class="flex justify-end gap-3">
            <AppButton type="button" variant="ghost" @click="closeForm"><X class="h-4 w-4" />Cancel</AppButton>
            <AppButton type="submit" variant="primary" :loading="saving"><Save class="h-4 w-4" />Save {{ partyLabel }}</AppButton>
          </div>
        </form>
      </AppCard>
    </div>

    <AppTeleport v-model="deleteModalOpen" title="Delete Reinsurance" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">Delete {{ deleteTarget?.company_name }}?</p>
      <template #footer>
        <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
        <AppButton variant="danger" @click="deleteRecord">Delete</AppButton>
      </template>
    </AppTeleport>
  </AppLayout>
</template>
