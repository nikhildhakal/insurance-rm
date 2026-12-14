<script setup>
import { computed, reactive, ref } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import LookupSelect from '../atoms/LookupSelect.vue'
import DistrictSelect from '../atoms/DistrictSelect.vue'
import AddressFields from '../atoms/AddressFields.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import { useClientKycStore, emptyAddress } from '@/stores/clientKyc'
import { useRoute } from 'vue-router'
import { validators } from '@/lib/validators'
import { bsToAd } from '@/lib/bsToAd'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

defineProps({ reviewMode: { type: Boolean, default: false } })
const emit = defineEmits(['next', 'back', 'dirty-change'])
const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const kind = ref('directors') // which list the open form belongs to

function emptyForm() {
    return {
        name: '', role: '', gender_id: '', dob_bs: '',
        citizenship_no: '', citz_issue_date_bs: '', citz_issue_district_id: '', grandfathers_name: '', photo: null,
        pan_no: '', passport_no: '', passport_issue_country: '', passport_issue_date_bs: '',
        mobile_number: '', email: '', fathers_name: '', mothers_name: '', occupation_id: '',
    }
}

const showForm = ref(false)
const editingId = ref(null)
const form = reactive(emptyForm())
const address = reactive(emptyAddress())
const temporaryAddress = reactive(emptyAddress())
const sameAsPermanent = ref(false)
const isSaving = ref(false)
const errorMsg = ref('')

const backendOrigin = api.defaults.baseURL?.replace(/\/api\/?$/, '') || ''
const photoPreview = computed(() => {
    if (form.photo instanceof File) return URL.createObjectURL(form.photo)
    return form.photo_path ? `${backendOrigin}/storage/${form.photo_path}` : ''
})

function hydrateAddress(addresses) {
    const source = (addresses || []).find(a => a.context === 'primary')
    const temporary = (addresses || []).find(a => a.context === 'temporary')
        || (addresses || []).find(a => a.context === 'present')
    address.province_id = source?.province_id ?? ''
    address.district_id = source?.district_id ?? ''
    address.local_level_id = source?.local_level_id ?? ''
    address.ward_no = source?.ward_no ?? ''
    address.tole = source?.tole ?? ''
    temporaryAddress.province_id = temporary?.province_id ?? ''
    temporaryAddress.district_id = temporary?.district_id ?? ''
    temporaryAddress.local_level_id = temporary?.local_level_id ?? ''
    temporaryAddress.ward_no = temporary?.ward_no ?? ''
    temporaryAddress.tole = temporary?.tole ?? ''
    sameAsPermanent.value = ['province_id', 'district_id', 'local_level_id', 'ward_no', 'tole']
        .every(key => String(temporaryAddress[key] ?? '') === String(address[key] ?? '') && String(address[key] ?? '') !== '')
}

function addressLine(addresses) {
    const addr = (addresses || []).find(a => a.context === 'primary')
    if (!addr) return ''
    return [addr.tole, addr.ward_no ? `Ward ${addr.ward_no}` : ''].filter(Boolean).join(', ')
}

function updateAddress(target, next) { Object.assign(target, next) }

function copyPermanentAddress() { Object.assign(temporaryAddress, address) }
function clearTemporaryAddress() { Object.keys(temporaryAddress).forEach(key => { temporaryAddress[key] = '' }) }
function handleSameAsPermanentChange() {
    if (sameAsPermanent.value) copyPermanentAddress()
    else clearTemporaryAddress()
}

function openAdd(type) {
    if (type === 'signatories' && store.signatories.length) return
    kind.value = type
    Object.assign(form, emptyForm())
    hydrateAddress(null)
    sameAsPermanent.value = false
    editingId.value = null
    errorMsg.value = ''
    showForm.value = true
}

function openEdit(type, item) {
    kind.value = type
    Object.assign(form, emptyForm(), item)
    hydrateAddress(item.addresses)
    editingId.value = item.id
    errorMsg.value = ''
    showForm.value = true
}

async function handleSubmit() {
    errorMsg.value = ''
    isSaving.value = true
    try {
        const payload = new FormData()
        Object.entries(form).forEach(([key, value]) => { if (value !== null && value !== '') payload.append(key, value) })
        payload.append('dob_ad', bsToAd(form.dob_bs) || '')
        payload.append('citz_issue_date_ad', bsToAd(form.citz_issue_date_bs) || '')
        payload.append('address', JSON.stringify({ primary: address, temporary: temporaryAddress }))
        if (kind.value === 'directors') {
            if (editingId.value) await store.updateDirector(editingId.value, payload)
            else await store.addDirector(payload)
        } else {
            if (editingId.value) await store.updateSignatory(editingId.value, payload)
            else await store.addSignatory(payload)
        }
        toast.success(`${kind.value === 'directors' ? 'Director' : 'Signatory'} saved`)
        showForm.value = false
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Failed to save. Please check the fields.'
        toast.error(errorMsg.value)
    } finally {
        isSaving.value = false
    }
}

async function handleRemove(type, item) {
    if (!confirm(`Remove ${item.name}?`)) return
    if (type === 'directors') await store.removeDirector(item.id)
    else await store.removeSignatory(item.id)
    toast.success('Removed')
}

function handleNext() { emit('next') }
// directors/signatories operate directly on store (modal saves), but expose a noop save
function saveFromParent() { return Promise.resolve() }
defineExpose({ saveFromParent })
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-6">
            <div :class="sectionClass">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Authorized Signatory</p>
                        <p class="text-xs text-gray-500">Only one signatory is permitted.</p>
                    </div>
                    <AppButton v-if="!store.signatories.length" variant="success" size="sm" @click="openAdd('signatories')">
                        <Plus class="w-4 h-4 mr-1" /> Add Signatory
                    </AppButton>
                </div>
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 divide-y divide-gray-200 dark:divide-gray-800">
                    <div v-for="item in store.signatories" :key="item.id" class="flex items-center justify-between px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ item.name }}</p>
                            <p class="text-xs text-gray-400">{{ item.role }} &middot; {{ item.mobile_number }}</p>
                            <p v-if="addressLine(item.addresses)" class="text-xs text-gray-400">{{ addressLine(item.addresses) }}</p>
                        </div>
                        <div class="flex gap-2">
                            <AppButton variant="icon-secondary" @click="openEdit('signatories', item)"><Pencil class="w-4 h-4" /></AppButton>
                            <AppButton variant="icon-secondary" @click="handleRemove('signatories', item)"><Trash2 class="w-4 h-4" /></AppButton>
                        </div>
                    </div>
                    <p v-if="!store.signatories.length" class="px-4 py-6 text-sm text-gray-400 text-center">No signatory added yet.</p>
                </div>
            </div>

            <div :class="sectionClass">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Directors</p>
                    <AppButton variant="success" size="sm" @click="openAdd('directors')">
                        <Plus class="w-4 h-4 mr-1" /> Add Director
                    </AppButton>
                </div>
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 divide-y divide-gray-200 dark:divide-gray-800">
                    <div v-for="item in store.directors" :key="item.id" class="flex items-center justify-between px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ item.name }}</p>
                            <p class="text-xs text-gray-400">{{ item.role }} &middot; {{ item.mobile_number }}</p>
                            <p v-if="addressLine(item.addresses)" class="text-xs text-gray-400">{{ addressLine(item.addresses) }}</p>
                        </div>
                        <div class="flex gap-2">
                            <AppButton variant="icon-secondary" @click="openEdit('directors', item)"><Pencil class="w-4 h-4" /></AppButton>
                            <AppButton variant="icon-secondary" @click="handleRemove('directors', item)"><Trash2 class="w-4 h-4" /></AppButton>
                        </div>
                    </div>
                    <p v-if="!store.directors.length" class="px-4 py-6 text-sm text-gray-400 text-center">
                        No directors added yet.
                    </p>
                </div>
            </div>

        </div>

        <div v-if="!reviewMode" class="flex justify-between pt-4 border-t border-gray-200 dark:border-gray-800">
            <AppButton variant="secondary" @click="emit('back')">Back</AppButton>
            <AppButton variant="secondary" @click="handleNext">Next</AppButton>
        </div>

        <AppTeleport v-model="showForm" :title="editingId ? 'Edit' : `Add ${kind === 'directors' ? 'Director' : 'Signatory'}`" size="lg">
            <p v-if="errorMsg" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-300">
                {{ errorMsg }}
            </p>
            <div :class="[sectionClass, 'grid grid-cols-1 sm:grid-cols-2 gap-4']">
                <p class="sm:col-span-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Identity Details</p>
                <AppInput v-model="form.name" label="Name" required />
                <AppInput v-model="form.role" label="Role" />
                <LookupSelect v-model="form.gender_id" type="gender" label="Gender" />
                <NpDatePicker v-model="form.dob_bs" label="Date of Birth (BS)" />
                <AppInput v-model="form.fathers_name" label="Father's Name" />
                <AppInput v-model="form.mothers_name" label="Mother's Name" />
                <AppInput v-model="form.grandfathers_name" label="Grandfather's Name" />
                <div>
                    <AppInput type="file" label="Photo" accept="image/*" @change="form.photo = $event.target.files[0] || null" />
                    <img v-if="photoPreview" :src="photoPreview" alt="Representative photo" class="mt-2 h-24 w-20 cursor-pointer rounded border object-cover" />
                    <p v-if="photoPreview" class="mt-1 text-xs text-gray-500">Existing photo</p>
                </div>
                <p class="sm:col-span-2 mt-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Identity Documents</p>
                <AppInput v-model="form.citizenship_no" label="Citizenship No." :rules="[validators.idNo]" />
                <NpDatePicker v-model="form.citz_issue_date_bs" label="Citizenship Issue Date (BS)" />
                <DistrictSelect v-model="form.citz_issue_district_id" label="Citizenship Issue District" />
                <AppInput v-if="kind === 'signatories'" v-model="form.pan_no" label="PAN No." />
                <AppInput v-if="kind === 'signatories'" v-model="form.passport_no" label="Passport No." />
                <AppInput v-if="kind === 'signatories'" v-model="form.passport_issue_country" label="Passport Issue Country" />
                <NpDatePicker v-if="kind === 'signatories'" v-model="form.passport_issue_date_bs" label="Passport Issue Date (BS)" />
                <p class="sm:col-span-2 mt-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Contact &amp; Occupation</p>
                <AppInput v-model="form.mobile_number" label="Mobile Number" :rules="[validators.phone]" />
                <AppInput v-model="form.email" label="Email" type="email" :rules="[validators.email]" />
                <LookupSelect v-model="form.occupation_id" type="occupation" label="Occupation" />
            </div>
            <div :class="[sectionClass, 'mt-4']">
                <p class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Permanent Address</p>
                <AddressFields
                    :model-value="address"
                    @update:model-value="(next) => updateAddress(address, next)"
                />
            </div>
            <div :class="[sectionClass, 'mt-4']">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Temporary Address</p>
                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                        <input v-model="sameAsPermanent" type="checkbox" @change="handleSameAsPermanentChange" />
                        Same as permanent address
                    </label>
                </div>
                <AddressFields
                    :model-value="temporaryAddress"
                    :disabled="sameAsPermanent"
                    @update:model-value="(next) => updateAddress(temporaryAddress, next)"
                />
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="showForm = false">Cancel</AppButton>
                <AppButton variant="primary" :loading="isSaving" @click="handleSubmit">Save</AppButton>
            </template>
        </AppTeleport>
    </div>
</template>
