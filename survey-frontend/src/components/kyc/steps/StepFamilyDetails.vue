<script setup>
import { reactive, ref, computed, watch } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import DistrictSelect from '../atoms/DistrictSelect.vue'
import AddressFields from '../atoms/AddressFields.vue'
import { useClientKycStore, emptyAddress } from '@/stores/clientKyc'
import { useRoute } from 'vue-router'
import { toast } from 'vue-sonner'

const props = defineProps({ reviewMode: { type: Boolean, default: false } })
const emit = defineEmits(['next', 'back', 'dirty-change'])
const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const form = reactive({
    fathers_name: '',
    fathers_citizenship_no: '',
    father_citz_district_id: '',
    grandfathers_name: '',
    grandfathers_citizenship_no: '',
    grandfather_citz_district_id: '',
    mothers_name: '',
    mother_citizen_no: '',
    mother_citz_district_id: '',
    spouse_name: '',
    spouse_citizen_no: '',
    spouse_citz_district_id: '',
})

const fatherAddress = reactive(emptyAddress())
const grandfatherAddress = reactive(emptyAddress())
const motherAddress = reactive(emptyAddress())
const spouseAddress = reactive(emptyAddress())

function hydrateAddress(target, source) {
    if (!source) return
    target.province_id = source.province_id ?? ''
    target.district_id = source.district_id ?? ''
    target.local_level_id = source.local_level_id ?? ''
    target.ward_no = source.ward_no ?? ''
    target.tole = source.tole ?? ''
}

watch(
    () => store.family,
    (val) => {
        if (val && Object.keys(val).length) {
            Object.keys(form).forEach((key) => {
                if (val[key] !== undefined && val[key] !== null) form[key] = val[key]
            })
            const addresses = val.addresses || []
            hydrateAddress(fatherAddress, addresses.find(a => a.context === 'father'))
            hydrateAddress(grandfatherAddress, addresses.find(a => a.context === 'grandfather'))
            hydrateAddress(motherAddress, addresses.find(a => a.context === 'mother'))
            hydrateAddress(spouseAddress, addresses.find(a => a.context === 'spouse'))
        }
    },
    { immediate: true }
)

// --- Same as permanent address ---
const permanentAddress = computed(() => ({
    province_id: store.kyc?.province_id ?? '',
    district_id: store.kyc?.district_id ?? '',
    local_level_id: store.kyc?.local_level_id ?? '',
    ward_no: store.kyc?.ward_no ?? '',
    tole: store.kyc?.tole ?? '',
}))

function addressMatches(addr) {
    const p = permanentAddress.value
    const hasPermanentAddress = ['province_id', 'district_id', 'local_level_id', 'ward_no', 'tole']
        .every(key => String(p[key] ?? '').trim() !== '')
    return hasPermanentAddress &&
        addr.province_id === p.province_id &&
        addr.district_id === p.district_id &&
        addr.local_level_id === p.local_level_id &&
        addr.ward_no === p.ward_no &&
        addr.tole === p.tole
}

function copyPermanent(target) {
    Object.assign(target, permanentAddress.value)
}

function clearAddress(target) {
    Object.keys(target).forEach(key => { target[key] = '' })
}

const sameAsPermanentFather = computed({
    get: () => addressMatches(fatherAddress),
    set: (val) => { if (val) copyPermanent(fatherAddress); else clearAddress(fatherAddress) },
})
const sameAsPermanentGrandfather = computed({
    get: () => addressMatches(grandfatherAddress),
    set: (val) => { if (val) copyPermanent(grandfatherAddress); else clearAddress(grandfatherAddress) },
})
const sameAsPermanentMother = computed({
    get: () => addressMatches(motherAddress),
    set: (val) => { if (val) copyPermanent(motherAddress); else clearAddress(motherAddress) },
})
const sameAsPermanentSpouse = computed({
    get: () => addressMatches(spouseAddress),
    set: (val) => { if (val) copyPermanent(spouseAddress); else clearAddress(spouseAddress) },
})

const sameAsPermanentAll = computed({
    get: () => sameAsPermanentFather.value && sameAsPermanentGrandfather.value &&
        sameAsPermanentMother.value && sameAsPermanentSpouse.value,
    set: (val) => {
        const addresses = [fatherAddress, grandfatherAddress, motherAddress, spouseAddress]
        addresses.forEach(address => val ? copyPermanent(address) : clearAddress(address))
    },
})

const isSaving = ref(false)
const errorMsg = ref('')
const hasSaved = ref(false)

function buildAddressPayload(context, addr) {
    const hasValue = Object.values(addr).some(v => v !== '' && v !== null && v !== undefined)
    if (!hasValue) return null
    return { context, ...addr }
}

async function handleSave() {
    errorMsg.value = ''
    isSaving.value = true
    try {
        const addresses = [
            buildAddressPayload('father', fatherAddress),
            buildAddressPayload('grandfather', grandfatherAddress),
            buildAddressPayload('mother', motherAddress),
            buildAddressPayload('spouse', spouseAddress),
        ].filter(Boolean)

        await store.saveFamily({ ...form, addresses })
        hasSaved.value = true
        emit('dirty-change', false)
        toast.success('Family details saved')
    } catch (e) {
        errorMsg.value = e.response?.data?.message || 'Failed to save. Please check the fields and try again.'
        toast.error(errorMsg.value)
    } finally {
        isSaving.value = false
    }
}

function handleNext() {
    emit('next')
}

// emit dirty when local form or addresses change in review mode
if (props.reviewMode) {
    watch([() => form, () => fatherAddress, () => grandfatherAddress, () => motherAddress, () => spouseAddress], () => {
        emit('dirty-change', true)
    }, { deep: true })
}

function saveFromParent() { return handleSave() }
defineExpose({ saveFromParent })
</script>

<template>
    <div class="space-y-6">
        <div :class="[sectionClass, 'flex items-center gap-2']">
            <input type="checkbox" v-model="sameAsPermanentAll" class="h-4 w-4" />
            <label class="text-sm text-gray-700 dark:text-gray-300">
                All family members' location same as your permanent location
            </label>
        </div>

        <p v-if="errorMsg" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-300">
            {{ errorMsg }}
        </p>

        <div :class="sectionClass">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Father's Details</p>
                <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <input type="checkbox" v-model="sameAsPermanentFather" class="h-4 w-4" />
                    Same as permanent address
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.fathers_name" label="Father's Name" />
                <AppInput v-model="form.fathers_citizenship_no" label="Citizenship No." />
                <DistrictSelect v-model="form.father_citz_district_id" label="Citizenship Issue District" />
            </div>
            <AddressFields
                :model-value="fatherAddress"
                @update:model-value="(next) => hydrateAddress(fatherAddress, next)"
                class="mt-4"
            />
        </div>

        <div :class="sectionClass">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Grandfather's Details</p>
                <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <input type="checkbox" v-model="sameAsPermanentGrandfather" class="h-4 w-4" />
                    Same as permanent address
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.grandfathers_name" label="Grandfather's Name" />
                <AppInput v-model="form.grandfathers_citizenship_no" label="Citizenship No." />
                <DistrictSelect v-model="form.grandfather_citz_district_id" label="Citizenship Issue District" />
            </div>
            <AddressFields
                :model-value="grandfatherAddress"
                @update:model-value="(next) => hydrateAddress(grandfatherAddress, next)"
                class="mt-4"
            />
        </div>

        <div :class="sectionClass">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Mother's Details</p>
                <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <input type="checkbox" v-model="sameAsPermanentMother" class="h-4 w-4" />
                    Same as permanent address
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.mothers_name" label="Mother's Name" />
                <AppInput v-model="form.mother_citizen_no" label="Citizenship No." />
                <DistrictSelect v-model="form.mother_citz_district_id" label="Citizenship Issue District" />
            </div>
            <AddressFields
                :model-value="motherAddress"
                @update:model-value="(next) => hydrateAddress(motherAddress, next)"
                class="mt-4"
            />
        </div>

        <div :class="sectionClass">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Spouse's Details</p>
                <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <input type="checkbox" v-model="sameAsPermanentSpouse" class="h-4 w-4" />
                    Same as permanent address
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <AppInput v-model="form.spouse_name" label="Spouse's Name" />
                <AppInput v-model="form.spouse_citizen_no" label="Citizenship No." />
                <DistrictSelect v-model="form.spouse_citz_district_id" label="Citizenship Issue District" />
            </div>
            <AddressFields
                :model-value="spouseAddress"
                @update:model-value="(next) => hydrateAddress(spouseAddress, next)"
                class="mt-4"
            />
        </div>

        <div class="flex justify-between pt-4 border-t border-gray-200 dark:border-gray-800">
            <AppButton v-if="!reviewMode" variant="secondary" @click="emit('back')">Back</AppButton>
            <div class="flex gap-3">
                <AppButton v-if="!reviewMode" variant="secondary" @click="handleNext">
                    Next
                </AppButton>
                <AppButton v-if="!reviewMode" variant="primary" :loading="isSaving" @click="handleSave">
                    Save
                </AppButton>
            </div>
        </div>
    </div>
</template>
