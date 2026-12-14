<script setup>
import { reactive, ref, computed, watch, onMounted, onUnmounted } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import LookupSelect from '../atoms/LookupSelect.vue'
import DistrictSelect from '../atoms/DistrictSelect.vue'
import AddressFields from '../atoms/AddressFields.vue'
import { useClientKycStore } from '@/stores/clientKyc'
import { useRoute } from 'vue-router'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import NpDatePicker from '../../ui/NpDatePicker.vue'
import { validators } from '../../../lib/validators.js'
import { bsToAd } from '@/lib/bsToAd'
const props = defineProps({ reviewMode: { type: Boolean, default: false } })
const emit = defineEmits(['next', 'back', 'dirty-change'])
const route = useRoute()
const store = useClientKycStore(route.params.clientId)
import { ChevronDown } from 'lucide-vue-next'
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const riskFactorIds = ref([])
const isSaving = ref(false)
const errorMsg = ref('')
const validationAttempted = ref(false)
const hasSaved = ref(false)
const riskDropdownOpen = ref(false)
const riskDropdownRef = ref(null)
const dropdownStyle = ref({})
const documentFiles = reactive({ personal_photo: null, nid_document: null, citizenship_document: null, passport_document: null, pan_document: null })
const documentPreviews = reactive({ personal_photo: '', nid_document: '', citizenship_document: '', passport_document: '', pan_document: '' })
const existingDocuments = reactive({ personal_photo_path: '', nid_document_path: '', citizenship_document_path: '', passport_document_path: '', pan_document_path: '' })
const showDocumentPreview = ref(false)
const documentPreviewUrl = ref('')
const documentPreviewTitle = ref('')
const documentPreviewIsPdf = ref(false)

const form = reactive({
    kyc_no: '',
    customer_type_id: '',
    honour_id: '',
    name_en: '',
    name_np: '',
    id_type_id: '',
    citizenship_no: '',
    passport_no: '',
    passport_issue_date_bs: '',
    passport_issue_district_id: '',
    national_id_no: '',
    nid_issue_date_bs: '',
    nid_issue_district_id: '',
    id_issue_date_bs: '',
    id_issue_district_id: '',
    pan_vat_no: '',
    pan_vat_registration_date_bs: '',
    gender_id: '',
    province_id: '',
    district_id: '',
    local_level_id: '',
    ward_no: '',
    tole: '',
    tole_np: '',
    house_no: '',
    latitude: '',
    longitude: '',
    location_name: '',
    dob_bs: '',
    marital_status: '',
    marital_status_other: '',
    religion: '',
    religion_other: '',
    phone_no: '',
    mobile_number: '',
    email_id: '',
    occupation_id: '',
    payment_source_id: '',
    payment_source_other: '',
    is_politically_exposed_person: false,
    party_inspection_category_id: '',
})

const idTypeOptions = ref([])
const customerTypeOptions = ref([])
const entityTypeOptions = ref([])
onMounted(async () => {
    try {
        const [{ data }, { data: types }] = await Promise.all([
            api.get('/api/lookups/id_type'),
            api.get('/api/lookups/customer_type'),
        ])
        idTypeOptions.value = data.map(v => ({ value: v.id, label: v.value_en }))
        customerTypeOptions.value = types.map(v => ({ value: v.id, label: v.value_en }))
    } catch { /* ignore, LookupSelect will still work independently */ }
    try {
        const { data } = await api.get('/api/admin/lookup-types')
        const type = data.find(v => v.code === 'type_of_entity_code')
        entityTypeOptions.value = (type?.values || []).filter(v => v.is_active !== false).map(v => ({ value: v.value_en, label: v.value_en }))
    } catch { /* lookup values remain empty until configured */ }
    if (!entityTypeOptions.value.length) {
        try {
            const { data } = await api.get('/api/lookups/type_of_entity_code')
            entityTypeOptions.value = (data || []).map(v => ({ value: v.value_en, label: v.value_en }))
        } catch { /* lookup values remain empty until configured */ }
    }
})

const isIndividualCustomer = computed(() =>
    /individual/i.test(customerTypeOptions.value.find(o => String(o.value) === String(form.customer_type_id))?.label || ''),
)
const showCodeField = computed(() => !!form.customer_type_id && !isIndividualCustomer.value)
const businessTypeOptions = [
    { value: 'Manufacturing', label: 'Manufacturing (उत्पादनमूलक)' },
    { value: 'Service', label: 'Service (सेवामूलक)' },
    { value: 'Trading', label: 'Trading (व्यापारमूलक)' },
    { value: 'Other', label: 'Other (Specify) (अन्य उल्लेख गर्नुहोस्):' },
]
const businessTypeOther = ref('')
const businessTypeSelection = computed({
    get: () => businessTypeOptions.some(option => option.value === store.company.business_type)
        ? store.company.business_type
        : (store.company.business_type ? 'Other' : ''),
    set: value => {
        store.company.business_type = value
        if (value !== 'Other') businessTypeOther.value = ''
    },
})
watch(() => store.company.business_type, value => {
    if (value && !businessTypeOptions.some(option => option.value === value) && value !== 'Other') {
        businessTypeOther.value = value
    }
}, { immediate: true })
const selectedIdTypeLabel = computed(() => {
    const match = idTypeOptions.value.find(o => String(o.value) === String(form.id_type_id))
    return match?.label || ''
})

watch([() => form.customer_type_id, isIndividualCustomer], () => {
    if (form.customer_type_id) {
        store.kyc.customer_type_id = form.customer_type_id
        store.kyc.customer_type_label = customerTypeOptions.value.find(
            option => String(option.value) === String(form.customer_type_id),
        )?.label || ''
    }

    // Customer type options load asynchronously. Until the selected type is
    // resolved, isIndividualCustomer is false; don't clear individual-only
    // fields such as honour_id during that loading window.
    const customerTypeResolved = customerTypeOptions.value.some(
        option => String(option.value) === String(form.customer_type_id),
    )
    if (!form.customer_type_id || !customerTypeResolved) return

    if (!isIndividualCustomer.value) {
        const registration = idTypeOptions.value.find(o => /registration certificate/i.test(o.label))
        if (registration) form.id_type_id = registration.value
        form.gender_id = ''
        form.honour_id = ''
    } else {
        store.company.code = ''
        store.company.business_type = ''
    }
}, { immediate: true })

watch(
    () => store.client,
    (client) => {
        if (client && !form.name_en && client.c_name) form.name_en = client.c_name
        if (client && !form.mobile_number && client.c_phone) form.mobile_number = client.c_phone
    },
    { immediate: true }
)

watch(
    () => store.riskFactorIds,
    (val) => {
        if (val && val.length) riskFactorIds.value = [...val]
    },
    { immediate: true }
)
function toggleRiskFactor(id) {
    const i = riskFactorIds.value.indexOf(id)
    if (i === -1) riskFactorIds.value.push(id)
    else riskFactorIds.value.splice(i, 1)
}

const address = reactive({
    province_id: '',
    district_id: '',
    local_level_id: '',
    ward_no: '',
    tole: '',
    tole_np: '',
    house_no: '',
    latitude: '',
    longitude: '',
    location_name: '',
})
const temporaryAddress = reactive({
    province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', tole_np: '',
    house_no: '', latitude: '', longitude: '', location_name: '',
})
const sameAsPermanent = ref(false)

function syncAddressFromForm() {
    address.province_id = form.province_id
    address.district_id = form.district_id
    address.local_level_id = form.local_level_id
    address.ward_no = form.ward_no
    address.tole = form.tole
    address.tole_np = form.tole_np
    address.house_no = form.house_no
    address.latitude = form.latitude
    address.longitude = form.longitude
    address.location_name = form.location_name
}

function syncFormFromAddress(next) {
    form.province_id = next?.province_id ?? ''
    form.district_id = next?.district_id ?? ''
    form.local_level_id = next?.local_level_id ?? ''
    form.ward_no = next?.ward_no ?? ''
    form.tole = next?.tole ?? ''
    form.tole_np = next?.tole_np ?? ''
    form.house_no = next?.house_no ?? ''
    form.latitude = next?.latitude ?? ''
    form.longitude = next?.longitude ?? ''
    form.location_name = next?.location_name ?? ''
}

function handleAddressUpdate(next) {
    syncFormFromAddress(next)
    syncAddressFromForm()
}

function copyPermanentAddress() {
    Object.assign(temporaryAddress, {
        province_id: address.province_id,
        district_id: address.district_id,
        local_level_id: address.local_level_id,
        ward_no: address.ward_no,
        tole: address.tole,
        tole_np: address.tole_np,
        house_no: address.house_no,
        latitude: address.latitude,
        longitude: address.longitude,
        location_name: address.location_name,
    })
}

function clearTemporaryAddress() {
    Object.keys(temporaryAddress).forEach(key => { temporaryAddress[key] = '' })
}

function handleSameAsPermanentChange() {
    if (sameAsPermanent.value) copyPermanentAddress()
    else clearTemporaryAddress()
}

function handleTemporaryAddressUpdate(next) {
    Object.assign(temporaryAddress, next)
}

watch(
    () => store.kyc,
    (val) => {
        if (val && Object.keys(val).length) {
            Object.keys(form).forEach((key) => {
                if (val[key] === undefined || val[key] === null) return
                if (key === 'is_politically_exposed_person') {
                    form[key] = val[key] ? '1' : '0'
                } else {
                    form[key] = val[key]
                }
            })
            syncAddressFromForm()
            temporaryAddress.province_id = val.temporary_province_id ?? ''
            temporaryAddress.district_id = val.temporary_district_id ?? ''
            temporaryAddress.local_level_id = val.temporary_local_level_id ?? ''
            temporaryAddress.ward_no = val.temporary_ward_no ?? ''
            temporaryAddress.tole = val.temporary_tole ?? ''
            temporaryAddress.tole_np = val.temporary_tole_np ?? ''
            temporaryAddress.house_no = val.temporary_house_no ?? ''
            temporaryAddress.latitude = val.temporary_latitude ?? ''
            temporaryAddress.longitude = val.temporary_longitude ?? ''
            temporaryAddress.location_name = val.temporary_location_name ?? ''
            sameAsPermanent.value = [
                'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'tole_np',
                'house_no', 'latitude', 'longitude', 'location_name',
            ].every(key => String(temporaryAddress[key] ?? '') === String(address[key] ?? '')
                && String(address[key] ?? '') !== '')
            validationAttempted.value = false
            errorMsg.value = ''
        }
    },
    { immediate: true }
)

const pepOptions = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
]
const maritalStatusOptions = ['Married', 'Unmarried', 'Other'].map(value => ({ value, label: value }))
const religionOptions = ['Hindu', 'Buddhist', 'Christian', 'Other'].map(value => ({ value, label: value }))
import { nextTick } from 'vue'
watch(riskDropdownOpen, async (open) => {
    if (open) {
        await nextTick()
        const rect = riskDropdownRef.value.getBoundingClientRect()
        const dropdownHeight = 260 // matches max-h-64 (16rem) + padding, approx
        const spaceBelow = window.innerHeight - rect.bottom
        const openUpward = spaceBelow < dropdownHeight && rect.top > dropdownHeight

        dropdownStyle.value = openUpward
            ? { bottom: `${window.innerHeight - rect.top + 4}px`, left: `${rect.left}px`, width: `${rect.width}px` }
            : { top: `${rect.bottom + 4}px`, left: `${rect.left}px`, width: `${rect.width}px` }
    }
})

function isBlank(value) {
    return String(value ?? '').trim() === ''
}

function getRequiredError(value, label) {
    if (!validationAttempted.value) return ''
    return isBlank(value) ? `${label} is required` : ''
}

function getRuleError(value, rules = []) {
    if (!validationAttempted.value || isBlank(value)) return ''

    for (const rule of rules) {
        const result = rule(value)
        if (result !== true) return result
    }
    return ''
}

function validateForm() {
    validationAttempted.value = true

    const errors = [
        getRequiredError(form.customer_type_id, 'Customer Type'),
        getRequiredError(form.name_en, 'Name in English'),
        getRequiredError(form.name_np, 'Name in Nepali'),
        getRuleError(form.mobile_number, [validators.phone]),
        getRuleError(form.email_id, [validators.email]),
    ]

    if (selectedIdTypeLabel.value === 'Citizenship') {
        errors.push(getRuleError(form.citizenship_no, [validators.idNo]))
    }

    const firstError = errors.find(Boolean)
    if (firstError) {
        errorMsg.value = firstError
        toast.error(firstError)
        return false
    }

    return true
}
const riskFactorOptions = ref([])
onMounted(async () => {
    try {
        const { data } = await api.get('/api/lookups/risk_factor')
        riskFactorOptions.value = data.map(v => ({ value: v.id, label: v.value_en }))
    } catch { /* ignore */ }
})
async function loadDocuments() {
    if (!store.clientId || store.clientId === 'new') return
    try {
        const { data } = await api.get(`/api/clients/${store.clientId}/documents`)
        Object.keys(existingDocuments).forEach(key => { existingDocuments[key] = data[key] || '' })
    } catch { /* no documents yet */ }
}
watch(() => store.clientId, loadDocuments, { immediate: true })
function onDocumentFile(field, event) {
    if (documentPreviews[field]) URL.revokeObjectURL(documentPreviews[field])
    documentFiles[field] = event.target.files?.[0] || null
    documentPreviews[field] = documentFiles[field] ? URL.createObjectURL(documentFiles[field]) : ''
}
const backendOrigin = api.defaults.baseURL?.replace(/\/api\/?$/, '') || ''
function documentUrl(field) {
    const path = existingDocuments[field + '_path']
    return documentPreviews[field] || (path ? backendOrigin + '/storage/' + path : '')
}
function openDocument(field, label) {
    documentPreviewUrl.value = documentUrl(field)
    documentPreviewTitle.value = label
    documentPreviewIsPdf.value = /\.pdf(?:$|\?)/i.test(documentPreviewUrl.value)
    showDocumentPreview.value = true
}
async function handleSave() {
    errorMsg.value = ''
    if (!validateForm()) {
        return false
    }
    isSaving.value = true
    try {
        const { kyc_no, ...kycPayload } = form
        kycPayload.temporary_province_id = temporaryAddress.province_id
        kycPayload.temporary_district_id = temporaryAddress.district_id
        kycPayload.temporary_local_level_id = temporaryAddress.local_level_id
        kycPayload.temporary_ward_no = temporaryAddress.ward_no
        kycPayload.temporary_tole = temporaryAddress.tole
        kycPayload.temporary_tole_np = temporaryAddress.tole_np
        kycPayload.temporary_house_no = temporaryAddress.house_no
        kycPayload.temporary_latitude = temporaryAddress.latitude
        kycPayload.temporary_longitude = temporaryAddress.longitude
        kycPayload.temporary_location_name = temporaryAddress.location_name
        kycPayload.nid_issue_date_ad = bsToAd(form.nid_issue_date_bs)
        await store.saveKyc(kycPayload)
        await store.saveCompany({
            code: showCodeField.value ? store.company.code : '',
            business_type: showCodeField.value
                ? (businessTypeSelection.value === 'Other' ? businessTypeOther.value : store.company.business_type)
                : '',
        })
        await store.saveRiskFactors(riskFactorIds.value)
        const documentForm = new FormData()
        Object.entries(documentFiles).forEach(([field, file]) => { if (file) documentForm.append(field, file) })
        if ([...documentForm.keys()].length) {
            const { data } = await api.post(`/api/clients/${store.clientId}/documents`, documentForm, { headers: { 'Content-Type': 'multipart/form-data' } })
            Object.keys(existingDocuments).forEach(key => { existingDocuments[key] = data[key] || existingDocuments[key] })
            if (documentFiles.personal_photo) {
                URL.revokeObjectURL(documentPreviews.personal_photo)
                documentPreviews.personal_photo = ''
                documentFiles.personal_photo = null
            }
        }
        hasSaved.value = true
        emit('dirty-change', false)
        toast.success('Personal details saved')
        return true
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Failed to save. Please check the fields and try again.'
        toast.error(errorMsg.value)
        return false
    } finally {
        isSaving.value = false
    }
}
function handleClickOutside(e) {
    if (riskDropdownRef.value && !riskDropdownRef.value.contains(e.target)) {
        riskDropdownOpen.value = false
    }
}

function handleNext() {
    errorMsg.value = ''
    if (!validateForm()) return
    emit('next')
}
onMounted(() => document.addEventListener('click', handleClickOutside))
onUnmounted(() => document.removeEventListener('click', handleClickOutside))

// emit dirty when local form changes in review mode
if (props.reviewMode) {
    watch([() => form, () => address], () => {
        emit('dirty-change', true)
    }, { deep: true })
}

function saveFromParent() { return handleSave() }
defineExpose({ saveFromParent })
</script>

<template>
    <div class="space-y-6 pb-20">
        <p v-if="errorMsg" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-300">
            {{ errorMsg }}
        </p>

        <div :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Basic Information</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.kyc_no" label="KYC No." placeholder="Auto Generated" readonly hint="Auto generated" />
                <LookupSelect
                    v-model="form.customer_type_id"
                    type="customer_type"
                    label="Customer Type"
                    required
                    :error="getRequiredError(form.customer_type_id, 'Customer Type')"
                />
                <AppSelect
                    v-if="showCodeField"
                    v-model="businessTypeSelection"
                    label="Type of Business"
                    :options="businessTypeOptions"
                    placeholder="Select business type"
                />
                <AppInput
                    v-if="showCodeField && businessTypeSelection === 'Other'"
                    v-model="businessTypeOther"
                    label="Specify Type of Business"
                    placeholder="Enter type of business"
                />
                <AppSelect
                    v-if="showCodeField"
                    v-model="store.company.code"
                    label="Type of Entity"
                    :options="entityTypeOptions"
                    placeholder="Select type of entity"
                />
                <LookupSelect v-if="isIndividualCustomer" v-model="form.honour_id" type="honour" label="Honour" />
                <AppInput
                    v-model="form.name_en"
                    label="Name in English"
                    required
                    :error="getRequiredError(form.name_en, 'Name in English')"
                />
                <AppInput
                    v-model="form.name_np"
                    label="Name in Nepali"
                    required
                    :error="getRequiredError(form.name_np, 'Name in Nepali')"
                />
                <LookupSelect v-if="isIndividualCustomer" v-model="form.gender_id" type="gender" label="Gender" />
            </div>
        </div>

        <div :class="sectionClass">
            <AddressFields
                :model-value="address"
                @update:model-value="handleAddressUpdate"
                show-tole-nepali
                title="Permanent Address"
            />
        </div>

        <div :class="sectionClass">
            <div class="mb-3 flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Temporary Address</p>
                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input v-model="sameAsPermanent" type="checkbox" @change="handleSameAsPermanentChange" />
                    Same as permanent address
                </label>
            </div>
            <AddressFields
                :model-value="temporaryAddress"
                :disabled="sameAsPermanent"
                @update:model-value="handleTemporaryAddressUpdate"
                show-tole-nepali
                title="Temporary Address"
            />
        </div>

        <div v-if="isIndividualCustomer" :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Contact & Other Details</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <NpDatePicker v-model="form.dob_bs" label="Date of Birth (BS)" placeholder="YYYY/MM/DD" />
                <AppSelect v-model="form.marital_status" label="Marital Status" :options="maritalStatusOptions" placeholder="Select" />
                <AppInput v-if="form.marital_status === 'Other'" v-model="form.marital_status_other" label="Marital Status (Other)" />
                <AppSelect v-model="form.religion" label="Religion" :options="religionOptions" placeholder="Select" />
                <AppInput v-if="form.religion === 'Other'" v-model="form.religion_other" label="Religion (Other)" />
                <AppInput v-model="form.phone_no" label="Phone No." />
                <AppInput
                    v-model="form.mobile_number"
                    label="Mobile Number"
                    :rules="[validators.phone]"
                    :error="getRuleError(form.mobile_number, [validators.phone])"
                />
                <AppInput
                    v-model="form.email_id"
                    label="Email Id"
                    type="email"
                    :rules="[validators.email]"
                    :error="getRuleError(form.email_id, [validators.email])"
                />
                <LookupSelect v-model="form.occupation_id" type="occupation" label="Occupation" />
                <LookupSelect v-model="form.payment_source_id" type="payment_source" label="Source of Insurance Premium Payment" />
                <AppInput v-if="form.payment_source_id" v-model="form.payment_source_other" label="Payment Source (Other detail)" />
                <AppSelect v-model="form.is_politically_exposed_person" label="Is Politically Exposed Person?" :options="pepOptions" placeholder="Select" />
            </div>
        </div>
<div :class="sectionClass">
    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Risk Factors</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="relative w-full" ref="riskDropdownRef">
        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Risk Factors</label>
        <button type="button" @click="riskDropdownOpen = !riskDropdownOpen"
            class="w-full flex items-center justify-between rounded-xl border border-gray-300 dark:border-gray-700 bg-white-50 dark:bg-gray-800 px-3 py-2 text-sm text-left">
            <span class="text-gray-700 dark:text-gray-200">
                {{ riskFactorIds.length ? `${riskFactorIds.length} selected` : 'Select risk factors' }}
            </span>
            <ChevronDown class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="riskDropdownOpen ? 'rotate-180' : ''" />
        </button>

<div v-if="riskDropdownOpen"
    class="fixed z-50 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-lg max-h-64 overflow-y-auto p-2"
    :style="dropdownStyle">
            <label v-for="opt in riskFactorOptions" :key="opt.value"
                class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-300 cursor-pointer px-2 py-1.5 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800">
                <input type="checkbox" class="mt-0.5 h-4 w-4 shrink-0"
                    :checked="riskFactorIds.includes(opt.value)"
                    @change="toggleRiskFactor(opt.value)" />
                <span>{{ opt.label }}</span>
            </label>
        </div>
    </div>
    <LookupSelect v-model="form.party_inspection_category_id" type="party_inspection_category" label="Risk Category" />
    </div>
</div>

        <div v-if="isIndividualCustomer" :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">NID Identification</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.national_id_no" label="NID No." />
                <NpDatePicker v-model="form.nid_issue_date_bs" label="NID Issue Date (BS)" placeholder="YYYY/MM/DD" />
                <DistrictSelect v-model="form.nid_issue_district_id" label="NID Issue District" />
            </div>
        </div>

        <div v-if="isIndividualCustomer" :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Identification</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <LookupSelect v-model="form.id_type_id" type="id_type" label="ID Type" :exclude-labels="['National ID']" />
                <AppInput v-if="selectedIdTypeLabel === 'Citizenship'" v-model="form.citizenship_no" label="Citizenship No." :rules="[validators.idNo]" :error="getRuleError(form.citizenship_no, [validators.idNo])" />
                <AppInput v-else-if="selectedIdTypeLabel === 'Passport'" v-model="form.passport_no" label="Passport No." />
                <p v-else class="flex items-center text-xs text-gray-400 sm:col-span-1">Select an ID Type to enter the number</p>
                <template v-if="selectedIdTypeLabel === 'Passport'">
                    <NpDatePicker v-model="form.passport_issue_date_bs" label="ID Issue Date (BS)" placeholder="YYYY/MM/DD" />
                    <DistrictSelect v-model="form.passport_issue_district_id" label="ID Issue District" />
                </template>
                <template v-else-if="selectedIdTypeLabel === 'Citizenship'">
                    <NpDatePicker v-model="form.id_issue_date_bs" label="ID Issue Date (BS)" placeholder="YYYY/MM/DD" />
                    <DistrictSelect v-model="form.id_issue_district_id" label="ID Issue District" />
                </template>
            </div>
        </div>

        <div v-if="isIndividualCustomer" :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">PAN/VAT Registration</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <AppInput
                    v-model="form.pan_vat_no"
                    label="PAN/VAT No."
                />
                <NpDatePicker
                    v-model="form.pan_vat_registration_date_bs"
                    label="PAN/VAT Registration Date (BS)"
                    placeholder="YYYY/MM/DD"
                />
            </div>
        </div>

        <div :class="sectionClass">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Documents</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <AppInput type="file" label="Upload Photo" accept="image/*" @change="onDocumentFile('personal_photo', $event)" />
                    <img
                        v-if="documentUrl('personal_photo')"
                        :src="documentUrl('personal_photo')"
                        alt="Personal photo"
                        class="mt-2 h-24 w-20 cursor-pointer rounded border object-cover"
                        @click="openDocument('personal_photo', 'Personal Photo')"
                    />
                    <button v-if="documentUrl('personal_photo')" type="button" class="mt-1 text-xs text-sky-600 hover:underline" @click="openDocument('personal_photo', 'Personal Photo')">View uploaded photo</button>
                </div>
                <div>
                    <AppInput type="file" label="Upload NID" @change="onDocumentFile('nid_document', $event)" />
                    <button v-if="documentUrl('nid_document')" type="button" class="mt-1 text-xs text-sky-600 hover:underline" @click="openDocument('nid_document', 'NID Document')">View uploaded document</button>
                </div>
                <div>
                    <AppInput type="file" label="Upload Citizenship" @change="onDocumentFile('citizenship_document', $event)" />
                    <button v-if="documentUrl('citizenship_document')" type="button" class="mt-1 text-xs text-sky-600 hover:underline" @click="openDocument('citizenship_document', 'Citizenship Document')">View uploaded document</button>
                </div>
                <div>
                    <AppInput type="file" label="Upload Passport" @change="onDocumentFile('passport_document', $event)" />
                    <button v-if="documentUrl('passport_document')" type="button" class="mt-1 text-xs text-sky-600 hover:underline" @click="openDocument('passport_document', 'Passport Document')">View uploaded document</button>
                </div>
                <div>
                    <AppInput type="file" label="Upload PAN" @change="onDocumentFile('pan_document', $event)" />
                    <button v-if="documentUrl('pan_document')" type="button" class="mt-1 text-xs text-sky-600 hover:underline" @click="openDocument('pan_document', 'PAN Document')">View uploaded document</button>
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">All document uploads are optional.</p>
        </div>

        <div class="sticky bottom-3 z-20 mt-6 ml-auto flex w-fit justify-end gap-2">
            <AppButton v-if="!reviewMode" variant="secondary" @click="handleNext">
                Next
            </AppButton>
            <AppButton v-if="!reviewMode" variant="primary" :loading="isSaving" @click="handleSave">
                Save
            </AppButton>
        </div>

        <AppTeleport v-model="showDocumentPreview" :title="documentPreviewTitle" size="lg">
            <iframe v-if="documentPreviewIsPdf" :src="documentPreviewUrl" class="h-[70vh] w-full rounded-lg border" />
            <img v-else :src="documentPreviewUrl" class="max-h-[70vh] w-full object-contain rounded-lg" />
        </AppTeleport>
    </div>
</template>
