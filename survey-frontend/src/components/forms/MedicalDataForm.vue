<template>
    <form @submit.prevent="handleSubmit" class="space-y-6">
        <!-- <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Loss Type
            </label>
            <AppDatalistInput v-model="formData.loss_type_name" :list-id="`medical-loss-type-options`"
                :options="lossTypes" option-label="display_name" option-value="display_name"
                placeholder="Select Loss Type" @update:modelValue="handleLossTypeChange" />
        </div> -->

        <div v-if="formData.loss_type_name">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                Sub Loss Type
            </label>
            <div v-if="filteredSubLossTypes.length === 0" class="text-sm text-gray-500">
                No options available
            </div>
            <div v-else class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                <div v-for="sub in filteredSubLossTypes" :key="sub.id" class="flex items-center gap-2">
                    <input type="checkbox" :id="`sub-loss-${sub.id}`" :checked="isSubLossSelected(sub.id)"
                        class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                        @change="handleSubLossChecklistChange(sub)" />
                    <label :for="`sub-loss-${sub.id}`"
                        class="text-sm text-gray-700 dark:text-gray-200 cursor-pointer select-none">
                        {{ sub.display_name || sub.name }}
                    </label>
                </div>
            </div>
        </div>

        <div v-if="formData.loss_type_name">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                Main Loss
            </label>
            <div v-if="selectedSubLossTypes.length === 0" class="text-sm text-gray-400 italic">
                Choose sub loss type first to view main loss options.
            </div>
            <div v-else-if="filteredMainLosses.length === 0" class="text-sm text-gray-400 italic">
                No Main Loss options available for the selected Sub Loss Type.
            </div>
            <div v-else class="space-y-6">
                <div v-for="subId in selectedSubLossTypes" :key="`sub-${subId}`"
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                        {{ getSubLossLabelById(subId) }}
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div v-for="main in getMainLossesForSubLoss(subId)" :key="main.id"
                            class="flex items-center gap-3">
                            <input type="checkbox" :id="`main-loss-${main.id}`" :value="main.id"
                                v-model="selectedMainLosses"
                                class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                            <label :for="`main-loss-${main.id}`"
                                class="text-sm text-gray-700 dark:text-gray-200 cursor-pointer select-none">
                                {{ main.display_name || main.name }}
                            </label>
                            <input type="number" v-model.number="mainLossAmounts[main.id]" placeholder="Loss Amount"
                                class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                step="0.01" min="0" @input="handleMainAmountInput(main.id)" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hospital and Patient Name fields - half width each -->
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1 sm:w-1/2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Patient Name</label>
                <input v-model="formData.patient_name" type="text" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
            </div>
            <div class="flex-1 sm:w-1/2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Hospital Name</label>
                <input v-model="formData.hospital_name" type="text" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
            </div>
        </div>

        <!-- Medical Expenses Section - 2 columns on large screens -->
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Medical Expenses</label>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div v-for="(heading, idx) in breakdownHeadings" :key="idx" class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" :id="`break-${idx}`" v-model="breakdownSelected[heading]"
                            class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                            @change="handleBreakdownHeadingChange(heading)" />
                        <label :for="`break-${idx}`" class="text-sm font-medium text-gray-700 dark:text-gray-200 flex-1 cursor-pointer">
                            {{ heading }}
                        </label>
                    </div>
                    <div v-if="breakdownSelected[heading] && !hasBreakdownSubheadings(heading)" class="pl-7">
                        <input
                            type="number" min="0" step="0.01" v-model="breakdownAmounts[heading]"
                            placeholder="Amount"
                            class="w-full px-2 py-1 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                    </div>

                    <!-- Subheadings Section -->
                    <div v-if="breakdownSelected[heading] && hasBreakdownSubheadings(heading)" class="ml-6 mt-3">
                        <!-- <div class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-2">Subheadings:</div> -->
                        <div v-if="getBreakdownSubheadings(heading).length === 0" class="text-sm text-gray-500 italic">
                            No subheadings available
                        </div>
                        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div v-for="subheading in getBreakdownSubheadings(heading)" :key="subheading.id"
                                class="p-2 bg-gray-50 dark:bg-gray-800 rounded space-y-2">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" :id="`break-sub-${subheading.id}`"
                                        v-model="breakdownSubheadingsSelected[subheading.id]"
                                        class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                        @change="handleBreakdownSubheadingChange(heading, subheading)" />
                                    <label :for="`break-sub-${subheading.id}`"
                                        class="text-sm text-gray-700 dark:text-gray-200 flex-1 cursor-pointer">
                                        {{ subheading.display_name || subheading.name }}
                                    </label>
                                </div>
                                <div v-if="breakdownSubheadingsSelected[subheading.id]" class="pl-6">
                                    <input
                                        type="number" min="0" step="0.01" v-model="breakdownSubheadingAmounts[subheading.id]"
                                        placeholder="Amount"
                                        class="w-full px-2 py-1 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                        @input="updateBreakdownHeadingTotal(heading)" />
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 text-left text-sm font-medium text-gray-700 dark:text-gray-300">
                            Total for {{ heading }}: {{ formatAmount(getBreakdownHeadingTotal(heading)) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Records (inline, uses MedicalDataBulkForm as a repeater - same popup, no separate modal) -->
        <MedicalDataBulkForm
            ref="bulkFormRef"
            :medical-sub-loss-types="medicalSubLossTypes"
            :medical-main-losses="medicalMainLosses"
        />

        <div class="flex justify-between items-center gap-3 pt-4">
            <AppButton type="button" variant="outline" size="sm" @click="bulkFormRef?.addRow()">
                + Add Another Record
            </AppButton>
            <AppButton type="submit" variant="primary" :loading="loading">
                Save Medical Data
            </AppButton>
        </div>
    </form>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import AppButton from '../ui/AppButton.vue'
import MedicalDataBulkForm from './MedicalDataBulkForm.vue'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    claimId: {
        type: [String, Number],
        default: null
    },
    lossTypes: {
        type: Array,
        default: () => []
    },
    medicalSubLossTypes: {
        type: Array,
        default: () => []
    },
    medicalMainLosses: {
        type: Array,
        default: () => []
    },
    initialLossTypeName: {
        type: String,
        default: ''
    }
})

const emit = defineEmits(['saved', 'loss-type-change'])

const loading = ref(false)

const formData = ref({
    loss_type_name: '',
    sub_loss_type_name: '',
    hospital_name: '',
    patient_name: '',
    breakdown: '',
})

const subLossTypes = ref([])
const mainLosses = ref([])
const selectedSubLossTypes = ref([])
const selectedMainLosses = ref([])
const mainLossAmounts = ref({})
const editGroup = ref(null)

const breakdownSelected = ref({})
const breakdownAmounts = ref({})
const breakdownSubheadingsSelected = ref({})
const breakdownSubheadingAmounts = ref({})
const breakdownSubheadingsData = ref({})
const breakdownMainSelected = ref({})
const breakdownMainAmounts = ref({})

// ref to the embedded MedicalDataBulkForm repeater
const bulkFormRef = ref(null)

// Watch for initialLossTypeName changes (e.g. auto-filled from parent)
watch(() => props.initialLossTypeName, async (val) => {
    if (val && val !== formData.value.loss_type_name) {
        formData.value.loss_type_name = val
        await handleLossTypeChange()
    }
}, { immediate: true })

const normalizeMedicalText = (value) => String(value || '')
    .toLowerCase()
    .replace(/&/g, 'and')
    .replace(/_/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

const selectedLossTypeId = computed(() => {
    if (!formData.value.loss_type_name) return null
    const selected = normalizeMedicalText(formData.value.loss_type_name)
    const found = props.lossTypes.find(t =>
        normalizeMedicalText(t.display_name) === selected ||
        normalizeMedicalText(t.name) === selected
    )
    return found?.id || null
})

const selectedSubLossTypeId = computed(() => {
    if (selectedSubLossTypes.value.length > 0) return selectedSubLossTypes.value[0]
    if (!formData.value.sub_loss_type_name) return null
    const selected = normalizeMedicalText(formData.value.sub_loss_type_name)
    const found = subLossTypes.value.find(s =>
        normalizeMedicalText(s.display_name) === selected ||
        normalizeMedicalText(s.name) === selected
    )
    return found?.id || null
})

const filteredSubLossTypes = computed(() => subLossTypes.value || [])

const filteredMainLosses = computed(() => {
    const selectedSubs = (selectedSubLossTypes.value && selectedSubLossTypes.value.length > 0)
        ? selectedSubLossTypes.value.map(id => subLossTypes.value.find(s => Number(s.id) === Number(id))).filter(Boolean)
        : []

    if (selectedSubs.length === 0 && formData.value.sub_loss_type_name) {
        const names = String(formData.value.sub_loss_type_name).split(',').map(n => normalizeMedicalText(n)).filter(Boolean)
        for (const name of names) {
            const found = subLossTypes.value.find(s => normalizeMedicalText(s.display_name || s.name) === name)
            if (found) selectedSubs.push(found)
        }
    }

    if (selectedSubs.length === 0) return []

    const tokens = selectedSubs.map(s => normalizeMedicalText(s.display_name || s.name))

    return (mainLosses.value || []).filter(m => {
        const name = normalizeMedicalText(m.display_name || m.name)
        return tokens.some(tok => name.includes(tok) || tok.includes(name) || name.includes(tok.split(' ')[0]))
    })
})

const breakdownHeadings = computed(() => {
    return (props.medicalSubLossTypes || [])
        .filter(s => String(s.name || '').startsWith('medical_heading_'))
        .sort((a, b) => {
            const numA = parseInt(a.name.split('_').pop() || '0')
            const numB = parseInt(b.name.split('_').pop() || '0')
            return numA - numB
        })
        .map(s => s.display_name || s.name)
})

const hasBreakdownSubheadings = (heading) => {
    return getBreakdownSubheadings(heading).length > 0
}

const getBreakdownSubheadings = (heading) => {
    if (!breakdownSubheadingsData.value[heading]) {
        const subType = (props.medicalSubLossTypes || []).find(s => (s.display_name || s.name) === heading && String(s.name).startsWith('medical_heading_'))
        if (subType) {
            const index = subType.name.split('_').pop()
            const suffix = `_${index}`
            breakdownSubheadingsData.value[heading] = (props.medicalMainLosses || []).filter(m => String(m.name || '').endsWith(suffix))
        } else {
            breakdownSubheadingsData.value[heading] = []
        }
    }
    return breakdownSubheadingsData.value[heading]
}

const handleBreakdownHeadingChange = (heading) => {
    if (!breakdownSelected.value[heading]) {
        const subheadings = getBreakdownSubheadings(heading)
        subheadings.forEach(sub => {
            if (breakdownSubheadingsSelected.value[sub.id]) {
                delete breakdownSubheadingsSelected.value[sub.id]
            }
            if (breakdownSubheadingAmounts.value[sub.id]) {
                delete breakdownSubheadingAmounts.value[sub.id]
            }
        })
        breakdownAmounts.value[heading] = null
    }
}

const handleBreakdownSubheadingChange = (heading, subheading) => {
    if (!breakdownSubheadingsSelected.value[subheading.id]) {
        if (breakdownSubheadingAmounts.value[subheading.id]) {
            delete breakdownSubheadingAmounts.value[subheading.id]
        }
    }
    updateBreakdownHeadingTotal(heading)
}

const getBreakdownHeadingTotal = (heading) => {
    const subheadings = getBreakdownSubheadings(heading)
    let total = 0
    subheadings.forEach(sub => {
        if (breakdownSubheadingsSelected.value[sub.id] && breakdownSubheadingAmounts.value[sub.id]) {
            total += Number(breakdownSubheadingAmounts.value[sub.id]) || 0
        }
    })
    return total
}

const updateBreakdownHeadingTotal = (heading) => {
    if (hasBreakdownSubheadings(heading)) {
        const total = getBreakdownHeadingTotal(heading)
        breakdownAmounts.value[heading] = total > 0 ? total : null
    }
}

const filteredBreakdownMainLosses = (heading) => {
    return getBreakdownSubheadings(heading)
}

const isSubLossSelected = (id) => {
    return selectedSubLossTypes.value.some(selectedId => Number(selectedId) === Number(id))
}

const handleSubLossChecklistChange = (subLossType) => {
    const id = subLossType?.id
    if (!id) return

    if (isSubLossSelected(id)) {
        selectedSubLossTypes.value = selectedSubLossTypes.value.filter(selectedId => Number(selectedId) !== Number(id))
    } else {
        selectedSubLossTypes.value = [...selectedSubLossTypes.value, id]
    }

    formData.value.sub_loss_type_name = selectedSubLossTypes.value
        .map(selectedId => {
            const found = subLossTypes.value.find(sub => Number(sub.id) === Number(selectedId))
            return found?.display_name || found?.name || ''
        })
        .filter(Boolean)
        .join(', ')
}

const getSubLossLabelById = (id) => {
    const found = subLossTypes.value.find(sub => Number(sub.id) === Number(id))
    return found?.display_name || found?.name || ''
}

const getMainLossesForSubLoss = (subId) => {
    const sub = subLossTypes.value.find(s => Number(s.id) === Number(subId))
    if (!sub) return []

    const subName = normalizeMedicalText(sub.display_name || sub.name)

    return (mainLosses.value || []).filter(m => {
        const mainName = normalizeMedicalText(m.display_name || m.name)
        return mainName.includes(subName) || subName.includes(mainName) || mainName.includes(subName.split(' ')[0])
    })
}

const handleLossTypeChange = async () => {
    formData.value.sub_loss_type_name = ''
    selectedSubLossTypes.value = []
    selectedMainLosses.value = []
    subLossTypes.value = []
    mainLosses.value = []
    if (!selectedLossTypeId.value) return

    const selectedId = selectedLossTypeId.value
    const od = props.lossTypes.find(t => t.name === 'od')
    const tp = props.lossTypes.find(t => t.name === 'tp')
    const odTp = props.lossTypes.find(t => (t.name === 'od_tp' || (t.display_name || '').toLowerCase().includes('od & tp') || (t.display_name || '').toLowerCase().includes('od and tp')))

    try {
        if (odTp && Number(selectedId) === Number(odTp.id)) {
            const odId = od?.id
            const tpId = tp?.id
            const promises = []
            if (odId) {
                promises.push(api.get('/api/medical-sub-loss-types', { params: { damage_id: odId } }))
                promises.push(api.get('/api/medical-main-losses', { params: { damage_id: odId } }))
            }
            if (tpId) {
                promises.push(api.get('/api/medical-sub-loss-types', { params: { damage_id: tpId } }))
                promises.push(api.get('/api/medical-main-losses', { params: { damage_id: tpId } }))
            }
            const results = await Promise.all(promises)
            const subs = []
            const mains = []
            for (const res of results) {
                if (!res || !res.data) continue
                if (res.config && res.config.params && res.config.params.damage_id && String(res.config.url).includes('sub-loss')) {
                    subs.push(...res.data)
                } else if (Array.isArray(res.data)) {
                    mains.push(...res.data)
                }
            }
            const byId = (arr) => {
                const map = new Map()
                arr.forEach(i => { if (i && i.id) map.set(i.id, i) })
                return Array.from(map.values())
            }
            subLossTypes.value = byId(subs)
            mainLosses.value = byId(mains)
            selectedMainLosses.value = []
            return
        }

        const [s, m] = await Promise.all([
            api.get('/api/medical-sub-loss-types', { params: { damage_id: selectedId } }),
            api.get('/api/medical-main-losses', { params: { damage_id: selectedId } })
        ])
        subLossTypes.value = s.data || []
        mainLosses.value = m.data || []
        selectedMainLosses.value = []
    } catch (err) {
        console.error('Error fetching sub/main loss options:', err)
    }

    emit('loss-type-change', { lossTypeName: formData.value.loss_type_name, subLossTypes: subLossTypes.value, mainLosses: mainLosses.value })
}


const handleMainAmountInput = (mainId) => {
    const val = mainLossAmounts.value ? mainLossAmounts.value[mainId] : undefined
    const hasValue = val !== undefined && val !== null && String(val).trim() !== '' && !isNaN(Number(val))
    const exists = selectedMainLosses.value.some(id => Number(id) === Number(mainId))
    if (hasValue && !exists) {
        selectedMainLosses.value = [...selectedMainLosses.value, mainId]
    } else if (!hasValue && exists) {
        selectedMainLosses.value = selectedMainLosses.value.filter(id => Number(id) !== Number(mainId))
    }
}

const formatAmount = (amount) => {
    if (amount === null || amount === undefined || amount === '') return '-'
    const num = Number(amount)
    if (isNaN(num)) return String(amount)
    return new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num)
}

const resetForm = async () => {
    // Store current initialLossTypeName to re-apply it after reset
    const initialLossTypeNameOnReset = props.initialLossTypeName;

    formData.value = {
        loss_type_name: initialLossTypeNameOnReset, // Reset to initial prop value
        sub_loss_type_name: '',
        hospital_name: '',
        patient_name: '',
        breakdown: '',
    }
    selectedSubLossTypes.value = []
    selectedMainLosses.value = []
    editGroup.value = null
    mainLossAmounts.value = {} // Clear amounts for main losses
    breakdownSelected.value = {}
    breakdownAmounts.value = {}
    breakdownMainSelected.value = {}
    breakdownMainAmounts.value = {}
    breakdownSubheadingsSelected.value = {}
    breakdownSubheadingAmounts.value = {}
    breakdownSubheadingsData.value = {}
    bulkFormRef.value?.resetRows() // Clear inline "Add Another Record" rows

    // Re-fetch sub-loss and main-loss types based on the reset loss_type_name
    // This will populate subLossTypes.value and mainLosses.value
    if (initialLossTypeNameOnReset) {
        await handleLossTypeChange();
    } else {
        // If no initialLossTypeName, ensure sub/main losses are cleared
        subLossTypes.value = [];
        mainLosses.value = [];
    }
}

// Exposed so parent can call editGroupRecord
const loadEditGroup = async (record, allRecords) => {
    const damageId = record.damage_id || record.damage_type?.id || record.damageType?.id
    const subId = record.sub_loss_type_id || record.sub_loss_type?.id || record.subLossType?.id
    const hName = record.hospital_name || ''
    const pName = record.patient_name || ''

    const damageType = props.lossTypes.find(t => Number(t.id) === Number(damageId))
    formData.value.loss_type_name = damageType?.display_name || damageType?.name || ''

    await handleLossTypeChange()

    formData.value.hospital_name = hName
    formData.value.patient_name = pName

    const subType = subLossTypes.value.find(s => Number(s.id) === Number(subId))
    formData.value.sub_loss_type_name = subType?.display_name || subType?.name || ''
    selectedSubLossTypes.value = subId ? [Number(subId)] : []

    const ids = allRecords
        .filter(r => {
            const rDamage = r.damage_id || r.damage_type?.id || r.damageType?.id
            const rSub = r.sub_loss_type_id || r.sub_loss_type?.id || r.subLossType?.id
            const matchH = (r.hospital_name || '') === hName
            const matchP = (r.patient_name || '') === pName
            return String(rDamage) === String(damageId) && String(rSub) === String(subId) && matchH && matchP
        })
        .map(r => r.main_loss_id || r.main_loss?.id || r.mainLoss?.id || r.main_loss)
        .filter(Boolean)

    selectedMainLosses.value = ids.map(i => Number(i))

    mainLossAmounts.value = {}
    allRecords
        .filter(r => {
            const rDamage = r.damage_id || r.damage_type?.id || r.damageType?.id
            const rSub = r.sub_loss_type_id || r.sub_loss_type?.id || r.subLossType?.id
            const matchH = (r.hospital_name || '') === hName
            const matchP = (r.patient_name || '') === pName
            return String(rDamage) === String(damageId) && String(rSub) === String(subId) && matchH && matchP
        })
        .forEach(r => {
            const mainLossId = r.main_loss_id || r.main_loss?.id || r.mainLoss?.id || r.main_loss
            if (mainLossId && r.amount) {
                mainLossAmounts.value[mainLossId] = r.amount
            }
        })

    editGroup.value = { damageId, subId }
}

const handleSubmit = async () => {
    loading.value = true
    try {
        if (!props.claimId) {
            toast.error('Claim id not found for this medical data')
            return
        }
        const base = {
            claim_id: props.claimId,
            damage_id: selectedLossTypeId.value || null,
        }

        const getMainById = (id) => (mainLosses.value || []).find(m => Number(m.id) === Number(id))
        const getSubById = (id) => (subLossTypes.value || []).find(s => Number(s.id) === Number(id))

        const mainMatchesSub = (main, sub) => {
            if (!main || !sub) return false
            const mName = normalizeMedicalText(main.display_name || main.name)
            const sName = normalizeMedicalText(sub.display_name || sub.name)
            if (!mName || !sName) return false
            return mName.includes(sName) || sName.includes(mName) || mName.includes(sName.split(' ')[0])
        }

        // compute breakdown items and total
        const breakdownItemsPayload = {}
        for (const h of breakdownHeadings.value) {
            if (breakdownSelected.value[h]) {
                if (hasBreakdownSubheadings(h) && getBreakdownSubheadings(h).length > 0) {
                    const subheadings = getBreakdownSubheadings(h)
                    let hasSelectedSub = false
                    subheadings.forEach(sub => {
                        if (breakdownSubheadingsSelected.value[sub.id]) {
                            hasSelectedSub = true
                            const amount = breakdownSubheadingAmounts.value[sub.id] || 0
                            if (!breakdownItemsPayload[h]) breakdownItemsPayload[h] = {}
                            breakdownItemsPayload[h][sub.display_name || sub.name] = amount
                        }
                    })
                    if (!hasSelectedSub && breakdownAmounts.value[h]) {
                        breakdownItemsPayload[h] = breakdownAmounts.value[h] || 0
                    }
                } else {
                    breakdownItemsPayload[h] = breakdownAmounts.value[h] || 0
                }
            }
        }
        const totalMedicalExpenses = Object.values(breakdownItemsPayload).reduce((s, v) => {
            if (typeof v === 'object') {
                return s + Object.values(v).reduce((sum, val) => sum + (Number(val) || 0), 0)
            }
            return s + (Number(v) || 0)
        }, 0)

        const flatBreakdownSummary = {}
        for (const [h, v] of Object.entries(breakdownItemsPayload)) {
            if (typeof v === 'object') {
                flatBreakdownSummary[h] = Object.values(v).reduce((sum, val) => sum + (Number(val) || 0), 0)
            } else {
                flatBreakdownSummary[h] = Number(v) || 0
            }
        }
        for (const key of Object.keys(flatBreakdownSummary)) {
            flatBreakdownSummary[key] = Number(flatBreakdownSummary[key]) || 0
        }

        if (Object.keys(breakdownItemsPayload).length > 0) {
            const posts = []
            for (const [heading, value] of Object.entries(breakdownItemsPayload)) {
                const foundSub = (props.medicalSubLossTypes || []).find(s => (s.display_name || s.name) === heading)

                if (typeof value === 'object') {
                    for (const [subheadingName, amount] of Object.entries(value)) {
                        const mainLoss = (props.medicalMainLosses || []).find(m => {
                            const mName = normalizeMedicalText(m.display_name || m.name)
                            const subheadingNorm = normalizeMedicalText(subheadingName)
                            return mName.includes(subheadingNorm) || subheadingNorm.includes(mName)
                        })

                        const payload = { ...base }
                        payload.hospital_name = formData.value.hospital_name || null
                        payload.patient_name = formData.value.patient_name || null
                        if (foundSub) payload.sub_loss_type_id = foundSub.id
                        if (mainLoss) payload.main_loss_id = mainLoss.id
                        payload.amount = amount || null
                        posts.push(api.post('/api/medical-data', payload))
                    }
                } else {
                    const mains = filteredBreakdownMainLosses(heading)
                    const selectedMains = (mains || []).filter(m => breakdownMainSelected.value && breakdownMainSelected.value[m.id])
                    if (selectedMains.length > 0) {
                        for (const m of selectedMains) {
                            const payload = { ...base }
                            payload.hospital_name = formData.value.hospital_name || null
                            payload.patient_name = formData.value.patient_name || null
                            if (foundSub) payload.sub_loss_type_id = foundSub.id
                            payload.main_loss_id = m.id
                            payload.amount = breakdownMainAmounts.value && breakdownMainAmounts.value[m.id] ? breakdownMainAmounts.value[m.id] : (value || null)
                            posts.push(api.post('/api/medical-data', payload))
                        }
                    } else {
                        const payload = { ...base }
                        payload.hospital_name = formData.value.hospital_name || null
                        payload.patient_name = formData.value.patient_name || null
                        if (foundSub) payload.sub_loss_type_id = foundSub.id
                        payload.amount = value || null
                        posts.push(api.post('/api/medical-data', payload))
                    }
                }
            }
            await Promise.all(posts)
        }

        if (selectedSubLossTypes.value && selectedSubLossTypes.value.length > 0) {
            const posts = []
            for (const subId of selectedSubLossTypes.value) {
                const subObj = getSubById(subId)
                const relatedMainIds = (Array.isArray(selectedMainLosses.value) ? selectedMainLosses.value : [])
                    .filter(mid => {
                        const mainObj = getMainById(mid)
                        return mainMatchesSub(mainObj, subObj)
                    })

                if (relatedMainIds.length > 0) {
                    for (const mid of relatedMainIds) {
                        const payload = { ...base, sub_loss_type_id: subId }
                        payload.hospital_name = formData.value.hospital_name || null
                        payload.patient_name = formData.value.patient_name || null
                        payload.main_loss_id = mid
                        const amt = mainLossAmounts.value ? mainLossAmounts.value[mid] : undefined
                        if (amt !== undefined && amt !== null && String(amt).trim() !== '') {
                            payload.amount = Number(amt)
                        } else {
                            payload.amount = null
                        }
                        posts.push(api.post('/api/medical-data', payload))
                    }
                } else {
                    const payload = { ...base, sub_loss_type_id: subId }
                    payload.hospital_name = formData.value.hospital_name || null
                    payload.patient_name = formData.value.patient_name || null
                    posts.push(api.post('/api/medical-data', payload))
                }
            }

            await Promise.all(posts)
        } else {
            const payload = { ...base }
            payload.hospital_name = formData.value.hospital_name || null
            payload.patient_name = formData.value.patient_name || null
            payload.breakdown_items = flatBreakdownSummary
            payload.breakdown = Object.keys(breakdownItemsPayload).length > 0 ? JSON.stringify(breakdownItemsPayload) : (formData.value.breakdown || null)
            payload.medical_expenses = totalMedicalExpenses || null
            if (selectedSubLossTypes.value && selectedSubLossTypes.value.length > 0) {
                payload.sub_loss_type_id = selectedSubLossTypes.value[0]
            } else {
                payload.sub_loss_type_id = selectedSubLossTypeId.value || null
            }

            if (Array.isArray(selectedMainLosses.value) && selectedMainLosses.value.length > 0) {
                const posts = []
                for (const mid of selectedMainLosses.value) {
                    const p = { ...payload }
                    p.main_loss_id = mid
                    const amt = mainLossAmounts.value[mid]
                    p.amount = (typeof amt !== 'undefined' && amt !== null) ? amt : null
                    posts.push(api.post('/api/medical-data', p))
                }
                await Promise.all(posts)
            } else {
                await api.post('/api/medical-data', payload)
            }
        }

        // Save any additional records entered via the embedded MedicalDataBulkForm repeater,
        // using the same claim_id/damage_id base as the main record above.
        if (bulkFormRef.value) {
            const additionalPayloads = bulkFormRef.value.buildPayloads(base, normalizeMedicalText)
            if (additionalPayloads.length > 0) {
                await Promise.all(additionalPayloads.map(p => api.post('/api/medical-data', p)))
            }
        }

        toast.success('Medical data saved successfully')
        resetForm()
        emit('saved')
    } catch (error) {
        console.error('Error saving medical data:', error)
        toast.error('Failed to save medical data')
    } finally {
        loading.value = false
    }
}

defineExpose({ resetForm, loadEditGroup, handleLossTypeChange, formData })
</script>