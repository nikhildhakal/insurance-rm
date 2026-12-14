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
import DistrictSelect from '@/components/kyc/atoms/DistrictSelect.vue'
import LocalLevelSelect from '@/components/kyc/atoms/LocalLevelSelect.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import api from '@/lib/axios'
import { validators } from '@/lib/validators'
import { useDistricts } from '@/composables/useDistricts'
import { bsToAd } from '@/lib/bsToAd'
import { isLicenceExpired, isUserActive, licenceExpiry } from '@/lib/licenceStatus'

defineOptions({ name: '/technicians' })

const route = useRoute()
const router = useRouter()
const technicians = ref([])
const honourOptions = ref([])
const loading = ref(false)
const saving = ref(false)
const search = ref('')
const editingId = ref(null)
const deleteTarget = ref(null)
const statusTarget = ref(null), statusExpiry = ref(''), statusSaving = ref(false)
const searchInput = ref('')

const emptyForm = () => ({
  honour: '',
  name: '',
  nepali_name: '',
  email: '',
  phone: '',
  company_name: '',
  contact_person: '',
  address: '',
  designation: '',
  license_no: '',
  agent_registration_no: '',
  code: '',
  vat_pan_no: '',
  password: '',
  password_confirmation: '',
  update_password: false,
  technician_profile: {
    technician_type: '', dob: '', citizenship_no: '', citizenship_issue_district: '', citizenship_issue_date: '',
    nid_no: '', nid_issue_district_id: '', nid_issue_date_bs: '', nid_issue_date_ad: '',
    pan_no: '', gender: '', licence_issue_date: '', licence_expiry_date: '', expertise: '', province: '', district: '',
    local_level: '', ward_no: '', tole: '', father_name: '', father_citizenship_no: '',
    father_citizenship_issue_district: '', father_province: '', father_district: '', father_local_level: '',
    father_ward_no: '', father_tole: '', grandfather_name: '', grandfather_province: '', grandfather_district: '',
    grandfather_local_level: '', grandfather_ward_no: '', grandfather_tole: '', mother_name: '', spouse_name: '',
    spouse_citizen_no: '', spouse_citizenship_issue_district: '', spouse_province: '', spouse_district: '',
    spouse_local_level: '', spouse_ward_no: '', spouse_tole: '', documents: {},
  },
})

const form = reactive(emptyForm())
const selectableHonourOptions = computed(() => {
  const selectedHonour = String(form.honour || '').trim()
  if (!selectedHonour || honourOptions.value.some((option) => option.value === selectedHonour)) {
    return honourOptions.value
  }

  return [{ value: selectedHonour, label: selectedHonour }, ...honourOptions.value]
})

const columns = [
  { key: 'honour', label: 'Honour', sortable: false },
  { key: 'name', label: 'Name', sortable: false },
  { key: 'nepali_name', label: 'Nepali Name', sortable: false },
  { key: 'phone', label: 'Mobile', sortable: false },
  { key: 'email', label: 'Email', sortable: false },
  { key: 'license_no', label: 'Licence No.', sortable: false },
  { key: 'status', label: 'Status', sortable: false },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const rows = computed(() => {
  const query = search.value.trim().toLowerCase()
  if (!query) return technicians.value

  return technicians.value.filter((technician) =>
    [
      technician.honour,
      technician.name,
      technician.nepali_name,
      technician.phone,
      technician.email,
      technician.license_no,
    ].some((value) =>
      String(value ?? '')
        .toLowerCase()
        .includes(query),
    ),
  )
})

function applySearch() { search.value = searchInput.value.trim() }
function resetSearch() { searchInput.value = ''; search.value = '' }

const title = computed(() => (editingId.value ? 'Edit Technician' : 'Add Technician'))
const isFormPage = computed(() => route.path === '/add-technicians')
const deleteModalOpen = computed({
  get: () => Boolean(deleteTarget.value),
  set: (value) => {
    if (!value) deleteTarget.value = null
  },
})
const statusModalOpen = computed({ get: () => Boolean(statusTarget.value), set: (value) => { if (!value) statusTarget.value = null } })
const sectionClass =
  'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'
const { provinces } = useDistricts()
const provinceOptions = provinces.map(({ value, label }) => ({ value, label: label.replace(' Province', '') }))
const locationFields = (prefix = '') => [
  { key: `${prefix}province`, label: 'Province' },
  { key: `${prefix}district`, label: 'District' },
  { key: `${prefix}local_level`, label: 'Local Level' },
]
const locationPrefix = (key) => key.replace(/(province|district|local_level)$/, '')

function resetForm() {
  Object.assign(form, emptyForm())
  editingId.value = null
}

function populateForm(technician) {
  resetForm()
  Object.keys(form).forEach((key) => {
    if (key !== 'password' && key !== 'password_confirmation' && key !== 'update_password') {
      form[key] = technician[key] ?? ''
    }
  })
  form.technician_profile = { ...emptyForm().technician_profile, ...technician.technician_profile }
  editingId.value = technician.id
}

function fillForm(technician) {
  populateForm(technician)
  router.push(`/add-technicians?id=${technician.id}`)
}

function openStatus(technician) { statusTarget.value = technician; statusExpiry.value = licenceExpiry(technician) }
async function toggleStatus() {
  const user = statusTarget.value
  if (!user) return
  const activating = !isUserActive(user)
  if (activating && isLicenceExpired(user) && (!bsToAd(statusExpiry.value) || bsToAd(statusExpiry.value) <= new Date().toISOString().slice(0, 10))) return toast.error('Enter a future licence expiry date before activating.')
  statusSaving.value = true
  try {
    const payload = { disabled: activating ? false : true }
    if (activating && isLicenceExpired(user)) payload.technician_profile = { ...user.technician_profile, licence_expiry_date: statusExpiry.value }
    const { data } = await api.put(`/api/users/${user.id}`, payload)
    const index = technicians.value.findIndex((item) => item.id === user.id)
    if (index !== -1) technicians.value[index] = data.user || data
    toast.success(activating ? 'Technician activated' : 'Technician disabled'); statusTarget.value = null
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to update technician status') } finally { statusSaving.value = false }
}

function validateForm() {
  if (!form.name.trim()) return 'Technician name is required.'
  if (!form.email.trim()) return 'Technician email is required.'

  const emailResult = validators.email(form.email)
  if (emailResult !== true) return emailResult

  if (form.phone) {
    const phoneResult = validators.phone(form.phone)
    if (phoneResult !== true) return phoneResult
  }

  if (!editingId.value || form.update_password) {
    if (!form.password || form.password.length < 8) {
      return 'Password must contain at least 8 characters.'
    }
    if (form.password !== form.password_confirmation) return 'Passwords do not match.'
  }

  return null
}

async function loadTechnicians() {
  loading.value = true
  try {
    const { data } = await api.get('/api/users/by-role', {
      params: { role: 'technician', include_disabled: true },
    })
    const records = data.data || data
    technicians.value = (Array.isArray(records) ? records : []).filter(
      (technician) => technician.id !== '',
    )
  } catch (error) {
    technicians.value = []
    toast.error(error.response?.data?.message || 'Failed to load technicians')
  } finally {
    loading.value = false
  }
}

async function loadHonourOptions() {
  try {
    const { data } = await api.get('/api/lookups/honour')
    honourOptions.value = (Array.isArray(data) ? data : []).map((item) => ({
      value: item.value_en,
      label: item.value_en,
    }))
  } catch {
    honourOptions.value = []
  }
}

async function loadTechnician(id) {
  if (!id) {
    resetForm()
    return
  }

  await loadTechnicians()
  const technician = technicians.value.find((item) => String(item.id) === String(id))
  if (!technician) {
    toast.error('Technician user was not found.')
    await router.push('/technicians')
    return
  }
  populateForm(technician)
}

function userPayload() {
  const payload = {
    honour: form.honour,
    name: form.name,
    nepali_name: form.nepali_name,
    email: form.email,
    phone: form.phone,
    company_name: form.company_name,
    contact_person: form.contact_person,
    address: form.address,
    designation: form.designation,
    license_no: form.license_no,
    agent_registration_no: form.agent_registration_no,
    code: form.code,
    vat_pan_no: form.vat_pan_no,
    technician_profile: {
      ...form.technician_profile,
      nid_issue_date_ad: bsToAd(form.technician_profile.nid_issue_date_bs),
    },
    role: 'technician',
    roles: ['technician'],
  }

  if (!editingId.value || form.update_password) {
    payload.update_password = Boolean(editingId.value)
    payload.password = form.password
    payload.password_confirmation = form.password_confirmation
  }

  return payload
}

async function saveTechnician() {
  const error = validateForm()
  if (error) {
    toast.error(error)
    return
  }

  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`/api/users/${editingId.value}`, userPayload())
      toast.success('Technician updated')
    } else {
      await api.post('/api/users', userPayload())
      toast.success('Technician created')
    }
    resetForm()
    await router.push('/technicians')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save technician')
  } finally {
    saving.value = false
  }
}

async function deleteTechnician() {
  if (!deleteTarget.value) return
  try {
    await api.delete(`/api/users/${deleteTarget.value.id}`)
    toast.success('Technician deactivated')
    deleteTarget.value = null
    if (editingId.value) resetForm()
    await loadTechnicians()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to deactivate technician')
  }
}

onMounted(() => {
  loadHonourOptions()
  if (isFormPage.value) loadTechnician(route.query.id)
  else loadTechnicians()
})

watch(
  () => [route.path, route.query.id],
  ([path, id]) => {
    if (path === '/technicians') loadTechnicians()
    if (path === '/add-technicians') loadTechnician(id)
  },
)
</script>

<template>
  <div class="space-y-6">
    <AppCard
      v-if="!isFormPage"
      title="Technician Management"
      subtitle="Technicians are users assigned the technician role."
      buttons
    >
      <template #buttons>
        <AppButton variant="ghost" size="sm" @click="loadTechnicians">
          <RefreshCw class="h-4 w-4" />
          Refresh
        </AppButton>
        <AppButton variant="success" size="sm" @click="router.push('/add-technicians')">
          <Plus class="h-4 w-4" />
          Add New Technician
        </AppButton>
      </template>

      <div class="mb-4 flex flex-col gap-3 sm:flex-row">
        <AppInput
          v-model="searchInput"
          label="Search"
          placeholder="Name, mobile, email, licence no. or company"
          @enter="applySearch"
        />
        <div class="flex items-end gap-2">
          <AppButton variant="primary" size="sm" @click="applySearch">Search</AppButton>
          <AppButton variant="secondary" size="sm" :disabled="!searchInput && !search" @click="resetSearch">Reset</AppButton>
        </div>
      </div>

      <AppTable
        :columns="columns"
        :rows="rows"
        :loading="loading"
        :show-search="false"
        :paginate="true"
        :default-page-size="10"
      >
        <template #status="{ row }"><span :class="isUserActive(row) ? 'text-green-600' : 'text-red-600'">{{ isUserActive(row) ? 'Active' : (isLicenceExpired(row) ? 'Licence Expired' : 'Disabled') }}</span></template>
        <template #actions="{ row }">
          <div class="flex justify-end gap-2">
            <AppButton :variant="isUserActive(row) ? 'icon-danger' : 'icon-success'" :title="isUserActive(row) ? 'Disable' : 'Activate'" @click="openStatus(row)">{{ isUserActive(row) ? 'Disable' : 'Activate' }}</AppButton>
            <AppButton variant="icon-primary" title="Edit" @click="fillForm(row)">
              <Edit class="h-4 w-4" />
            </AppButton>
            <AppButton variant="icon-danger" title="Deactivate" @click="deleteTarget = row">
              <Trash2 class="h-4 w-4" />
            </AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>

    <AppCard
      v-if="isFormPage"
      :title="title"
      subtitle="Create or update a user with the technician role."
      back
      @back="router.push('/technicians')"
    >
      <form class="space-y-6" @submit.prevent="saveTechnician">
        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
            Type of Technician
          </p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <AppSelect v-model="form.technician_profile.technician_type" label="Type of Technician" :options="[
              { value: 'institutional', label: 'Institutional' },
              { value: 'natural_person', label: 'Natural Person' },
            ]" placeholder="Select technician type" />
          </div>
        </section>

        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Personal Information</p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <AppSelect
              v-model="form.honour"
              label="Honour"
              :options="selectableHonourOptions"
              placeholder="Select honour"
              clearable
            />
            <AppInput v-model="form.name" label="Name" required />
            <AppInput v-model="form.nepali_name" label="Nepali Name" />
            <AppInput
              v-model="form.email"
              label="Email"
              type="email"
              required
              :rules="[validators.email]"
            />
            <AppInput v-model="form.phone" label="Mobile No." :rules="[validators.phone]" />
            <AppInput v-model="form.license_no" label="Technician Licence No." />
            <AppInput v-model="form.technician_profile.dob" label="Date of Birth" type="date" />
            <template v-for="field in locationFields()" :key="field.key">
              <AppSelect v-if="field.key.endsWith('province')" v-model="form.technician_profile[field.key]" :label="field.label" :options="provinceOptions" searchable />
              <DistrictSelect v-else-if="field.key.endsWith('district')" v-model="form.technician_profile[field.key]" :label="field.label" :province-id="form.technician_profile[`${locationPrefix(field.key)}province`]" require-province />
              <LocalLevelSelect v-else v-model="form.technician_profile[field.key]" :label="field.label" :district-id="form.technician_profile[`${locationPrefix(field.key)}district`]" />
            </template>
            <AppInput v-model="form.technician_profile.ward_no" label="Ward No." type="number" />
            <AppInput v-model="form.technician_profile.tole" label="Tole" />
            <AppInput v-model="form.technician_profile.citizenship_no" label="Citizenship No." type="number" />
            <AppInput v-model="form.technician_profile.citizenship_issue_district" label="Citizenship Issue District" />
            <AppInput v-model="form.technician_profile.citizenship_issue_date" label="Citizenship Issue Date" type="date" />
            <AppSelect v-model="form.technician_profile.gender" label="Gender" :options="[
              { value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }, { value: 'other', label: 'Other' },
            ]" placeholder="Select gender" />
            <NpDatePicker v-model="form.technician_profile.licence_issue_date" label="Licence Issue Date (BS)" />
            <NpDatePicker v-model="form.technician_profile.licence_expiry_date" label="Licence Expiry Date (BS)" />
            <AppSelect v-model="form.technician_profile.expertise" label="Expertise" :options="[
              { value: 'agriculture', label: 'Agriculture' }, { value: 'livestock', label: 'Livestock' },
            ]" placeholder="Select expertise" clearable />
          </div>
        </section>

        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">NID Identification</p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <AppInput v-model="form.technician_profile.nid_no" label="NID No." />
            <DistrictSelect v-model="form.technician_profile.nid_issue_district_id" label="NID Issue District" />
            <NpDatePicker v-model="form.technician_profile.nid_issue_date_bs" label="NID Issue Date (BS)" />
          </div>
        </section>

        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Family Details</p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <AppInput v-model="form.technician_profile.father_name" label="Father's Name" />
            <AppInput v-model="form.technician_profile.father_citizenship_no" label="Father's Citizenship No." type="number" />
            <AppInput v-model="form.technician_profile.father_citizenship_issue_district" label="Father's Citizenship Issue District" />
            <template v-for="field in locationFields('father_')" :key="field.key">
              <AppSelect v-if="field.key.endsWith('province')" v-model="form.technician_profile[field.key]" :label="field.label" :options="provinceOptions" searchable />
              <DistrictSelect v-else-if="field.key.endsWith('district')" v-model="form.technician_profile[field.key]" :label="field.label" :province-id="form.technician_profile[`${locationPrefix(field.key)}province`]" require-province />
              <LocalLevelSelect v-else v-model="form.technician_profile[field.key]" :label="field.label" :district-id="form.technician_profile[`${locationPrefix(field.key)}district`]" />
            </template>
            <AppInput v-model="form.technician_profile.father_ward_no" label="Ward No." type="number" />
            <AppInput v-model="form.technician_profile.father_tole" label="Tole" />
            <AppInput v-model="form.technician_profile.grandfather_name" label="Grand Father's Name" />
            <template v-for="field in locationFields('grandfather_')" :key="field.key">
              <AppSelect v-if="field.key.endsWith('province')" v-model="form.technician_profile[field.key]" :label="field.label" :options="provinceOptions" searchable />
              <DistrictSelect v-else-if="field.key.endsWith('district')" v-model="form.technician_profile[field.key]" :label="field.label" :province-id="form.technician_profile[`${locationPrefix(field.key)}province`]" require-province />
              <LocalLevelSelect v-else v-model="form.technician_profile[field.key]" :label="field.label" :district-id="form.technician_profile[`${locationPrefix(field.key)}district`]" />
            </template>
            <AppInput v-model="form.technician_profile.grandfather_ward_no" label="Ward No." type="number" />
            <AppInput v-model="form.technician_profile.grandfather_tole" label="Tole" />
            <AppInput v-model="form.technician_profile.mother_name" label="Mother's Name" />
            <AppInput v-model="form.technician_profile.spouse_name" label="Spouse Name" />
            <AppInput v-model="form.technician_profile.spouse_citizen_no" label="Spouse's Citizen No." type="number" />
            <AppInput v-model="form.technician_profile.spouse_citizenship_issue_district" label="Spouse's Citizenship Issue District" />
            <template v-for="field in locationFields('spouse_')" :key="field.key">
              <AppSelect v-if="field.key.endsWith('province')" v-model="form.technician_profile[field.key]" :label="field.label" :options="provinceOptions" searchable />
              <DistrictSelect v-else-if="field.key.endsWith('district')" v-model="form.technician_profile[field.key]" :label="field.label" :province-id="form.technician_profile[`${locationPrefix(field.key)}province`]" require-province />
              <LocalLevelSelect v-else v-model="form.technician_profile[field.key]" :label="field.label" :district-id="form.technician_profile[`${locationPrefix(field.key)}district`]" />
            </template>
            <AppInput v-model="form.technician_profile.spouse_ward_no" label="Ward No." type="number" />
            <AppInput v-model="form.technician_profile.spouse_tole" label="Tole" />
          </div>
        </section>

        <section :class="sectionClass">
          <p class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Documents Upload</p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <AppInput v-for="document in ['Citizenship/NID/Passport', 'Photo', 'PAN Registration', 'NIA Technician Licence', 'Training Certificate', 'Academic Certificate', 'Company/Firm Registration Certificate']" :key="document" :label="document" type="file" @change="form.technician_profile.documents[document] = $event.target.files?.[0]?.name || ''" />
          </div>
        </section>

        <section :class="sectionClass">
          <div v-if="editingId" class="mb-4">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
              <input v-model="form.update_password" type="checkbox" class="h-4 w-4" />
              Change password
            </label>
          </div>
          <div
            v-if="!editingId || form.update_password"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2"
          >
            <AppInput v-model="form.password" type="password" label="Password" required />
            <AppInput
              v-model="form.password_confirmation"
              type="password"
              label="Confirm Password"
              required
            />
          </div>
        </section>

        <div class="flex justify-end gap-3">
          <AppButton type="button" variant="ghost" @click="router.push('/technicians')">
            <X class="h-4 w-4" />
            Cancel
          </AppButton>
          <AppButton type="submit" variant="primary" :loading="saving">
            <Save class="h-4 w-4" />
            Save Technician
          </AppButton>
        </div>
      </form>
    </AppCard>
  </div>

  <AppTeleport v-model="deleteModalOpen" title="Deactivate Technician" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">Deactivate {{ deleteTarget?.name }}?</p>
    <template #footer>
      <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
      <AppButton variant="danger" @click="deleteTechnician">Deactivate</AppButton>
    </template>
  </AppTeleport>
  <AppTeleport v-model="statusModalOpen" :title="isUserActive(statusTarget) ? 'Disable Technician' : 'Activate Technician'" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ isUserActive(statusTarget) ? 'Disable' : 'Activate' }} {{ statusTarget?.name }}?</p>
    <p v-if="isUserActive(statusTarget)" class="mt-2 text-sm text-amber-600">This licence has not expired. Do you still want to disable this technician?</p>
    <NpDatePicker v-if="isLicenceExpired(statusTarget)" v-model="statusExpiry" label="New Licence Expiry Date (BS)" class="mt-3" />
    <template #footer><AppButton variant="ghost" @click="statusTarget = null">Cancel</AppButton><AppButton :variant="isUserActive(statusTarget) ? 'danger' : 'success'" :loading="statusSaving" @click="toggleStatus">{{ isUserActive(statusTarget) ? 'Disable' : 'Activate' }}</AppButton></template>
  </AppTeleport>
</template>
