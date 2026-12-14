<template>
    <div class="space-y-6">
        <div v-for="(row, idx) in rows" :key="row._uid"
            class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-4 relative">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Additional Record #{{ idx + 1 }}</h4>
                <button type="button" @click="removeRow(idx)"
                    class="p-1 text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 rounded transition-colors"
                    title="Remove this record">
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Hospital and Patient Name fields -->
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1 sm:w-1/2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Patient Name</label>
                    <input v-model="row.patient_name" type="text"
                        class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                </div>
                <div class="flex-1 sm:w-1/2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Hospital Name</label>
                    <input v-model="row.hospital_name" type="text"
                        class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                </div>
            </div>

            <!-- Medical Expenses Section -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Medical Expenses</label>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div v-for="(heading, hIdx) in breakdownHeadings" :key="hIdx"
                        class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" :id="`bulk-break-${row._uid}-${hIdx}`"
                                v-model="row.breakdownSelected[heading]"
                                class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                @change="handleBreakdownHeadingChange(row, heading)" />
                            <label :for="`bulk-break-${row._uid}-${hIdx}`"
                                class="text-sm font-medium text-gray-700 dark:text-gray-200 flex-1 cursor-pointer">
                                {{ heading }}
                            </label>
                        </div>
                        <div v-if="row.breakdownSelected[heading] && !hasBreakdownSubheadings(heading)" class="pl-7">
                            <input type="number" min="0" step="0.01" v-model="row.breakdownAmounts[heading]"
                                placeholder="Amount"
                                class="w-full px-2 py-1 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>

                        <div v-if="row.breakdownSelected[heading] && hasBreakdownSubheadings(heading)" class="ml-6 mt-3">
                            <div v-if="getBreakdownSubheadings(heading).length === 0" class="text-sm text-gray-500 italic">
                                No subheadings available
                            </div>
                            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                <div v-for="subheading in getBreakdownSubheadings(heading)" :key="subheading.id"
                                    class="p-2 bg-gray-50 dark:bg-gray-800 rounded space-y-2">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" :id="`bulk-break-sub-${row._uid}-${subheading.id}`"
                                            v-model="row.breakdownSubheadingsSelected[subheading.id]"
                                            class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                            @change="handleBreakdownSubheadingChange(row, heading, subheading)" />
                                        <label :for="`bulk-break-sub-${row._uid}-${subheading.id}`"
                                            class="text-sm text-gray-700 dark:text-gray-200 flex-1 cursor-pointer">
                                            {{ subheading.display_name || subheading.name }}
                                        </label>
                                    </div>
                                    <div v-if="row.breakdownSubheadingsSelected[subheading.id]" class="pl-6">
                                        <input type="number" min="0" step="0.01"
                                            v-model="row.breakdownSubheadingAmounts[subheading.id]"
                                            placeholder="Amount"
                                            class="w-full px-2 py-1 text-sm border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                            @input="updateBreakdownHeadingTotal(row, heading)" />
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 text-left text-sm font-medium text-gray-700 dark:text-gray-300">
                                Total for {{ heading }}: {{ formatAmount(getBreakdownHeadingTotal(row, heading)) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
    medicalSubLossTypes: {
        type: Array,
        default: () => []
    },
    medicalMainLosses: {
        type: Array,
        default: () => []
    }
})

const breakdownSubheadingsData = ref({})

const makeEmptyRow = () => ({
    _uid: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
    hospital_name: '',
    patient_name: '',
    breakdownSelected: {},
    breakdownAmounts: {},
    breakdownSubheadingsSelected: {},
    breakdownSubheadingAmounts: {}
})

const rows = ref([])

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

const hasBreakdownSubheadings = (heading) => getBreakdownSubheadings(heading).length > 0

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

const handleBreakdownHeadingChange = (row, heading) => {
    if (!row.breakdownSelected[heading]) {
        const subheadings = getBreakdownSubheadings(heading)
        subheadings.forEach(sub => {
            delete row.breakdownSubheadingsSelected[sub.id]
            delete row.breakdownSubheadingAmounts[sub.id]
        })
        row.breakdownAmounts[heading] = null
    }
}

const handleBreakdownSubheadingChange = (row, heading, subheading) => {
    if (!row.breakdownSubheadingsSelected[subheading.id]) {
        delete row.breakdownSubheadingAmounts[subheading.id]
    }
    updateBreakdownHeadingTotal(row, heading)
}

const getBreakdownHeadingTotal = (row, heading) => {
    const subheadings = getBreakdownSubheadings(heading)
    let total = 0
    subheadings.forEach(sub => {
        if (row.breakdownSubheadingsSelected[sub.id] && row.breakdownSubheadingAmounts[sub.id]) {
            total += Number(row.breakdownSubheadingAmounts[sub.id]) || 0
        }
    })
    return total
}

const updateBreakdownHeadingTotal = (row, heading) => {
    if (hasBreakdownSubheadings(heading)) {
        const total = getBreakdownHeadingTotal(row, heading)
        row.breakdownAmounts[heading] = total > 0 ? total : null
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

const addRow = () => {
    rows.value.push(makeEmptyRow())
}

const removeRow = (idx) => {
    rows.value.splice(idx, 1)
}

// Builds the same breakdownItemsPayload structure used by MedicalDataForm.vue's handleSubmit
const buildBreakdownItemsPayload = (row) => {
    const breakdownItemsPayload = {}
    for (const h of breakdownHeadings.value) {
        if (row.breakdownSelected[h]) {
            if (hasBreakdownSubheadings(h) && getBreakdownSubheadings(h).length > 0) {
                const subheadings = getBreakdownSubheadings(h)
                let hasSelectedSub = false
                subheadings.forEach(sub => {
                    if (row.breakdownSubheadingsSelected[sub.id]) {
                        hasSelectedSub = true
                        const amount = row.breakdownSubheadingAmounts[sub.id] || 0
                        if (!breakdownItemsPayload[h]) breakdownItemsPayload[h] = {}
                        breakdownItemsPayload[h][sub.display_name || sub.name] = amount
                    }
                })
                if (!hasSelectedSub && row.breakdownAmounts[h]) {
                    breakdownItemsPayload[h] = row.breakdownAmounts[h] || 0
                }
            } else {
                breakdownItemsPayload[h] = row.breakdownAmounts[h] || 0
            }
        }
    }
    return breakdownItemsPayload
}

const rowHasData = (row) => {
    return !!(row.hospital_name || row.patient_name || Object.keys(buildBreakdownItemsPayload(row)).length > 0)
}

// Builds an array of payload objects (not API calls) for all rows that have data, using the base
// (claim_id/damage_id) supplied by the parent form. The parent is responsible for posting these.
const buildPayloads = (base, normalizeMedicalText) => {
    const payloads = []

    for (const row of rows.value) {
        if (!rowHasData(row)) continue

        const breakdownItemsPayload = buildBreakdownItemsPayload(row)

        if (Object.keys(breakdownItemsPayload).length > 0) {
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
                        payload.hospital_name = row.hospital_name || null
                        payload.patient_name = row.patient_name || null
                        if (foundSub) payload.sub_loss_type_id = foundSub.id
                        if (mainLoss) payload.main_loss_id = mainLoss.id
                        payload.amount = amount || null
                        payloads.push(payload)
                    }
                } else {
                    const payload = { ...base }
                    payload.hospital_name = row.hospital_name || null
                    payload.patient_name = row.patient_name || null
                    if (foundSub) payload.sub_loss_type_id = foundSub.id
                    payload.amount = value || null
                    payloads.push(payload)
                }
            }
        } else {
            // no breakdown selected, but hospital/patient provided -> plain record
            const payload = { ...base }
            payload.hospital_name = row.hospital_name || null
            payload.patient_name = row.patient_name || null
            payloads.push(payload)
        }
    }

    return payloads
}

const resetRows = () => {
    rows.value = []
}

defineExpose({ rows, buildPayloads, resetRows, addRow })
</script>