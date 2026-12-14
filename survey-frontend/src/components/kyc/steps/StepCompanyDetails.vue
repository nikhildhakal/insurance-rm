<script setup>
import { reactive, ref, computed, watch, onMounted } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import LocationPicker from '../atoms/LocationPicker.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import { useClientKycStore } from '@/stores/clientKyc'
import { useRoute } from 'vue-router'
import { validators } from '@/lib/validators'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import NepaliDate from 'nepali-date-converter'
const props = defineProps({ reviewMode: { type: Boolean, default: false } })
const emit = defineEmits(['next', 'back', 'dirty-change'])
const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'
const customerTypes = ref([])
const isCompanyCustomer = computed(() => {
    const label = customerTypes.value.find(type => String(type.id) === String(store.kyc.customer_type_id))?.value_en
        || store.kyc.customer_type_label
        || ''

    return !!label && !/individual/i.test(label)
})

onMounted(async () => {
    const { data } = await api.get('/api/lookups/customer_type')
    customerTypes.value = data
})

const idTypeOptions = [
    { value: 'citizenship', label: 'Citizenship' },
    { value: 'nid', label: 'National ID' },
    { value: 'passport', label: 'Passport' },
]


const docFields = [
    { key: 'id_document', label: 'ID Document Upload' },
    { key: 'personal_photo', label: 'Personal Photo' },
    { key: 'registration_certificate', label: 'Registration Certificate' },
    { key: 'registration_photo', label: 'PAN/VAT Registration Document' },
]

// ---- Company form (client_company_details table) ----
const form = reactive({
    registration_no: '',
    registration_body: '',
    registration_date_bs: '',
    registration_address: '',
    license_no: '',
    license_issued_by: '',
    license_issue_date_bs: '',
    website: '',
    pan_vat_no: '',
    pan_vat_registration_date_bs: '',
})

const branchForm = reactive({
    branch_name_en: '', branch_name_np: '', branch_address: '', branch_address_np: '', phone: '', email: '',
    latitude: '', longitude: '', location_name: '',
})
const editingBranchId = ref(null)
const branchSaving = ref(false)

function resetBranchForm() {
    Object.keys(branchForm).forEach((key) => { branchForm[key] = '' })
    editingBranchId.value = null
}

function editBranch(branch) {
    Object.keys(branchForm).forEach((key) => { branchForm[key] = branch[key] ?? '' })
    editingBranchId.value = branch.id
}

async function saveBranch() {
    if (!branchForm.branch_name_en.trim()) {
        toast.error('Branch name in English is required')
        return
    }

    const payload = { ...branchForm }

    branchSaving.value = true
    try {
        if (editingBranchId.value) await store.updateBranch(editingBranchId.value, payload)
        else await store.addBranch(payload)
        toast.success(editingBranchId.value ? 'Branch updated' : 'Branch added')
        resetBranchForm()
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to save branch')
    } finally {
        branchSaving.value = false
    }
}

async function saveBranchLocation(branch) {
    try {
        await store.updateBranch(branch.id, branch)
        // Keep an open edit form from overwriting the new pin with the old one.
        if (editingBranchId.value === branch.id) {
            const { latitude, longitude, location_name } = branch
            Object.assign(branchForm, { latitude, longitude, location_name })
        }
        toast.success('Branch location updated')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to update branch location')
    }
}

async function deleteBranch(id) {
    try {
        await store.removeBranch(id)
        if (editingBranchId.value === id) resetBranchForm()
        toast.success('Branch removed')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to remove branch')
    }
}

watch(
    () => store.company,
    (val) => {
        if (val && Object.keys(val).length) {
            Object.keys(form).forEach((key) => {
                if (val[key] !== undefined && val[key] !== null) form[key] = val[key]
            })
        }
    },
    { immediate: true }
)

// ---- Documents form (client_kyc_documents table) ----
const docForm = reactive({ id_type: '', registration_type: '' })
const files = reactive({ id_document: null, personal_photo: null, registration_certificate: null, registration_photo: null })
const previews = reactive({ id_document: '', personal_photo: '', registration_certificate: '', registration_photo: '' })
const existing = reactive({ id_document_path: '', personal_photo_path: '', registration_certificate_path: '', registration_photo_path: '' })

const backendOrigin = api.defaults.baseURL?.replace(/\/api\/?$/, '') || ''
function fileUrl(path) {
    return path ? `${backendOrigin}/storage/${path}` : ''
}

async function loadDoc() {
    try {
        const { data } = await api.get(`/api/clients/${store.clientId}/documents`)
        docForm.id_type = data.id_type || ''
        docForm.registration_type = data.registration_type || ''
        existing.id_document_path = data.id_document_path || ''
        existing.personal_photo_path = data.personal_photo_path || ''
        existing.registration_certificate_path = data.registration_certificate_path || ''
        existing.registration_photo_path = data.registration_photo_path || ''
    } catch { /* no doc yet */ }
}
watch(() => store.clientId, (id) => { if (id) loadDoc() }, { immediate: true })

function onFile(field, e) {
    const file = e.target.files[0] || null
    files[field] = file
    if (previews[field]) URL.revokeObjectURL(previews[field])
    previews[field] = file ? URL.createObjectURL(file) : ''
}

const showPreview = ref(false)
const previewUrl = ref('')
const previewTitle = ref('')
function openPreview(url, title) {
    if (!url) return
    previewUrl.value = url
    previewTitle.value = title
    showPreview.value = true
}

const showAll = ref(false)
const allDocsList = computed(() =>
    docFields.filter(f => !isCompanyCustomer.value || !['id_document', 'personal_photo'].includes(f.key)).map(f => ({
        label: f.label,
        url: previews[f.key] || fileUrl(existing[f.key + '_path']),
    })).filter(d => d.url)
)

function bsToAd(bsString) {
    if (!bsString || !/^\d{4}-\d{1,2}-\d{1,2}$/.test(bsString)) return null
    const [y, m, d] = bsString.split('-').map(Number)
    try {
        const nd = new NepaliDate(y, m - 1, d)
        const ad = nd.toJsDate()
        const pad = n => String(n).padStart(2, '0')
        return `${ad.getFullYear()}-${pad(ad.getMonth() + 1)}-${pad(ad.getDate())}`
    } catch {
        return null
    }
}

const isSaving = ref(false)
const errorMsg = ref('')

async function handleSave() {
    errorMsg.value = ''
    isSaving.value = true
    try {
        await store.saveCompany({
            ...form,
            registration_date_ad: bsToAd(form.registration_date_bs),
        })

        const fd = new FormData()
        if (docForm.id_type) fd.append('id_type', docForm.id_type)
        if (docForm.registration_type) fd.append('registration_type', docForm.registration_type)
        Object.entries(files).forEach(([k, v]) => { if (v) fd.append(k, v) })

        const { data } = await api.post(`/api/clients/${store.clientId}/documents`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })
        docFields.forEach(f => {
            if (data[f.key + '_path']) existing[f.key + '_path'] = data[f.key + '_path']
        })

        toast.success('Company & document details saved')
        emit('dirty-change', false)
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Failed to save. Please check the fields and try again.'
        toast.error(errorMsg.value)
    } finally {
        isSaving.value = false
    }
}

// emit dirty when company form or selected files change in review mode
if (props.reviewMode) {
    watch([() => form, () => docForm, () => files], () => {
        emit('dirty-change', true)
    }, { deep: true })
}

function saveFromParent() { return handleSave() }
defineExpose({ saveFromParent })

function handleNext() {
    emit('next')
}
</script>

<template>
    <div class="space-y-6 pb-20">
        <p v-if="errorMsg" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-300">
            {{ errorMsg }}
        </p>

        <div :class="[sectionClass, 'flex justify-end']">
            <AppButton variant="secondary" @click="showAll = true">See all documents</AppButton>
        </div>

        <div v-if="!isCompanyCustomer" :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Identity Document</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppSelect v-model="docForm.id_type" label="ID Type" :options="idTypeOptions" placeholder="Select ID Type" />

                <div>
                    <AppInput type="file" label="ID Document Upload" @change="onFile('id_document', $event)" />
                    <img v-if="previews.id_document || existing.id_document_path"
                        :src="previews.id_document || fileUrl(existing.id_document_path)"
                        class="mt-2 h-16 w-16 object-cover rounded-lg border cursor-pointer"
                        @click="openPreview(previews.id_document || fileUrl(existing.id_document_path), 'ID Document')" />
                </div>

                <div>
                    <AppInput type="file" label="Personal Photo" accept="image/*" @change="onFile('personal_photo', $event)" />
                    <img v-if="previews.personal_photo || existing.personal_photo_path"
                        :src="previews.personal_photo || fileUrl(existing.personal_photo_path)"
                        class="mt-2 h-16 w-16 object-cover rounded-lg border cursor-pointer"
                        @click="openPreview(previews.personal_photo || fileUrl(existing.personal_photo_path), 'Personal Photo')" />
                </div>
            </div>
        </div>

        <div :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Company Registration</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.registration_no" label="Registration No." :rules="[validators.idNo]" />
                <AppInput v-model="form.registration_body" label="Registration Body" type="text" />
                <NpDatePicker v-model="form.registration_date_bs" label="Registration Date (BS)" />
                <AppInput v-model="form.registration_address" label="Registration Address" />
                <AppInput v-model="form.license_no" label="License No." />
                <AppInput v-model="form.license_issued_by" label="License Issued By" />
                <NpDatePicker v-model="form.license_issue_date_bs" label="License Issue Date (BS)" />
                <AppInput v-model="form.website" label="Website" type="url" />
                <AppInput v-if="isCompanyCustomer" v-model="form.pan_vat_no" label="PAN/VAT No." />
                <NpDatePicker v-if="isCompanyCustomer" v-model="form.pan_vat_registration_date_bs" label="PAN/VAT Registration Date (BS)" placeholder="YYYY/MM/DD" />

                <div>
                    <AppInput type="file" label="Registration Certificate" @change="onFile('registration_certificate', $event)" />
                    <img v-if="previews.registration_certificate || existing.registration_certificate_path"
                        :src="previews.registration_certificate || fileUrl(existing.registration_certificate_path)"
                        class="mt-2 h-16 w-16 object-cover rounded-lg border cursor-pointer"
                        @click="openPreview(previews.registration_certificate || fileUrl(existing.registration_certificate_path), 'Registration Certificate')" />
                </div>

                <!-- <AppSelect v-model="docForm.registration_type" label="Registration Type" :options="registrationTypeOptions" placeholder="Select PAN/VAT" /> -->

                <div>
                    <AppInput type="file" label="PAN/VAT Registration Document" @change="onFile('registration_photo', $event)" />
                    <img v-if="previews.registration_photo || existing.registration_photo_path"
                        :src="previews.registration_photo || fileUrl(existing.registration_photo_path)"
                        class="mt-2 h-16 w-16 object-cover rounded-lg border cursor-pointer"
                        @click="openPreview(previews.registration_photo || fileUrl(existing.registration_photo_path), 'PAN/VAT Registration Photo')" />
                </div>
            </div>
        </div>

        <div :class="sectionClass">
            <div class="mb-3 flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Branch Registration</p>
                <AppButton v-if="editingBranchId" type="button" variant="ghost" size="xs" @click="resetBranchForm">Cancel Edit</AppButton>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <AppInput v-model="branchForm.branch_name_en" label="Branch Name (English)" required />
                <AppInput v-model="branchForm.branch_name_np" label="Branch Name (Nepali)" />
                <AppInput v-model="branchForm.branch_address" label="Address (English)" />
                <AppInput v-model="branchForm.branch_address_np" label="Address (Nepali)" />
                <AppInput v-model="branchForm.phone" label="Phone" type="tel" />
                <AppInput v-model="branchForm.email" label="Email" type="email" />
                <div class="flex items-end sm:col-span-2 lg:col-span-3">
                    <LocationPicker :model-value="branchForm" @update:model-value="Object.assign(branchForm, $event)" />
                </div>
                <div class="flex items-end justify-end sm:col-span-2 lg:col-span-3">
                    <AppButton type="button" :loading="branchSaving" @click="saveBranch">
                        {{ editingBranchId ? 'Update Branch' : 'Add Branch' }}
                    </AppButton>
                </div>
            </div>

            <div v-if="store.branches.length" class="mt-5 overflow-x-auto rounded-md border border-gray-200 dark:border-gray-700">
                <table class="min-w-[900px] w-full text-xs">
                    <thead class="bg-gray-100 text-left dark:bg-gray-800">
                        <tr>
                            <th class="p-2">Branch Name (English)</th>
                            <th class="p-2">Branch Name (Nepali)</th>
                            <th class="p-2">Address (English)</th>
                            <th class="p-2">Address (Nepali)</th>
                            <th class="p-2">Phone</th>
                            <th class="p-2">Email</th>
                            <th class="p-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="branch in store.branches" :key="branch.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="p-2">{{ branch.branch_name_en || '-' }}</td>
                            <td class="p-2">{{ branch.branch_name_np || '-' }}</td>
                            <td class="p-2">{{ branch.branch_address || '-' }}</td>
                            <td class="p-2">{{ branch.branch_address_np || '-' }}</td>
                            <td class="p-2">{{ branch.phone || '-' }}</td>
                            <td class="p-2">{{ branch.email || '-' }}</td>
                            <td class="p-2">
                                <div class="flex gap-2">
                                    <LocationPicker v-if="branch.latitude" class="!w-auto" saveable button-label="View on map" :model-value="branch" @save="saveBranchLocation" />
                                    <AppButton type="button" size="xs" variant="secondary" @click="editBranch(branch)">Edit</AppButton>
                                    <AppButton type="button" size="xs" variant="danger" @click="deleteBranch(branch.id)">Delete</AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sticky bottom-3 z-20 mt-6 ml-auto flex w-fit justify-end gap-2">
            <AppButton v-if="!reviewMode" variant="secondary" @click="emit('back')">Back</AppButton>
            <AppButton v-if="!reviewMode" variant="secondary" @click="handleNext">Next</AppButton>
            <AppButton v-if="!reviewMode" variant="primary" :loading="isSaving" @click="handleSave">Save</AppButton>
        </div>

        <AppTeleport v-model="showPreview" :title="previewTitle" size="lg">
            <img :src="previewUrl" class="w-full h-auto rounded-lg" />
        </AppTeleport>

        <AppTeleport v-model="showAll" title="All Documents" size="lg">
            <div class="space-y-8">
                <div v-for="doc in allDocsList" :key="doc.label">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ doc.label }}</p>
                    <img :src="doc.url" class="w-full h-auto rounded-lg border" />
                </div>
                <p v-if="!allDocsList.length" class="text-sm text-gray-400 text-center py-6">
                    No documents uploaded yet.
                </p>
            </div>
        </AppTeleport>
    </div>
</template>
