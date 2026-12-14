<template>
    <div class="space-y-6">
        <!-- OD / TP Tabs -->
        <div v-if="showTypeTabs" class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl w-fit">
            <button 
                @click="activeSubTab = 'OD'"
                :class="[
                    'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                    activeSubTab === 'OD' 
                        ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm' 
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                ]"
            >
                Edit License (OD)
            </button>
            <button 
                v-if="canAccessTP"
                @click="activeSubTab = 'TP'"
                :class="[
                    'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                    activeSubTab === 'TP' 
                        ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' 
                        : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                ]"
            >
                Edit License (TP)
            </button>
        </div>

        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <form v-else @submit.prevent="saveDetails" class="space-y-6">
            <template v-if="isMultipleTpMode">
                <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/60 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">TP License Entries</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Add one form per TP record.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="addTpEntry"
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-3 py-2 text-xs font-bold text-white transition-colors hover:bg-emerald-600"
                        >
                            <Plus class="h-4 w-4" />
                            Add TP Entry
                        </button>
                    </div>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="(entry, index) in tpEntries"
                        :key="entry.localKey"
                        class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5 space-y-6"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">TP Entry {{ index + 1 }}</h3>
                            <div class="flex items-center gap-2">
                                <AppButton
                                    type="submit"
                                    variant="primary"
                                    :loading="saving"
                                    size="sm"
                                    custom-class="text-xs"
                                >
                                    Save
                                </AppButton>
                                <button
                                    v-if="tpEntries.length > 1"
                                    type="button"
                                    @click="removeTpEntry(index)"
                                    class="inline-flex items-center gap-2 rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600 transition-colors hover:bg-red-50 dark:border-red-900/40 dark:text-red-400 dark:hover:bg-red-950/40"
                                >
                                    <Trash2 class="h-4 w-4" />
                                    Remove
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <AppInput v-model="entry.name" label="Name:" placeholder="Enter Name" />
                            <AppInput v-model="entry.license_no" label="L.No:" placeholder="Enter License No" />
                            <AppInput v-model="entry.category" label="Category:" placeholder="Enter Category" />
                            
                            <AppInput v-model="entry.date_of_issue" label="Date of Issue:" type="date" />
                            <AppInput v-model="entry.validity" label="Validity:" type="date" />
                            <AppInput v-model="entry.issued_by" label="Issued By:" placeholder="Enter Issued By" />
                        </div>

                        <AppInput
                            v-model="entry.remarks"
                            label="Remarks"
                            type="textarea"
                            :rows="4"
                            placeholder="Enter any remarks here..."
                        />
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <AppInput v-model="form.name" label="Name:" placeholder="Enter Name" />
                    <AppInput v-model="form.license_no" label="L.No:" placeholder="Enter License No" />
                    <AppInput v-model="form.category" label="Category:" placeholder="Enter Category" />
                    
                    <AppInput v-model="form.date_of_issue" label="Date of Issue:" type="date" />
                    <AppInput v-model="form.validity" label="Validity:" type="date" />
                    <AppInput v-model="form.issued_by" label="Issued By:" placeholder="Enter Issued By" />
                </div>

                <AppInput
                    v-model="form.remarks"
                    label="Remarks"
                    type="textarea"
                    :rows="4"
                    placeholder="Enter any remarks here..."
                />
            </template>

            <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
                <AppButton
                    type="submit"
                    variant="primary"
                    :loading="saving"
                    custom-class="px-8"
                >
                    {{ isMultipleTpMode ? 'Save TP Entries' : 'Update Details' }}
                </AppButton>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch, computed } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppButton from '../ui/AppButton.vue'
import { Loader2, Plus, Trash2 } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    },
    damageType: {
        type: String,
        default: 'OD'
    }
})
const emit = defineEmits(['saved'])

const normalizeDamageType = (value) => String(value || '').trim().toLowerCase().replace(/\s+/g, '_')
const normalizedDamageType = computed(() => normalizeDamageType(props.damageType))
const activeSubTab = ref(normalizedDamageType.value === 'tp' ? 'TP' : 'OD')
const loading = ref(false)
const saving = ref(false)

const canAccessTP = computed(() => {
    return ['tp', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value)
})

const showTypeTabs = computed(() => ['od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const isMultipleTpMode = computed(() => {
    return activeSubTab.value === 'TP' && canAccessTP.value
})

const createEmptyTpEntry = () => ({
    id: null,
    localKey: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
    name: '',
    license_no: '',
    category: '',
    date_of_issue: '',
    validity: '',
    issued_by: '',
    remarks: ''
})

const mapLicenseToEntry = (data = {}) => ({
    ...createEmptyTpEntry(),
    id: data.id ?? null,
    name: data.name || '',
    license_no: data.license_no || '',
    category: data.category || '',
    date_of_issue: data.date_of_issue ? data.date_of_issue.split('T')[0] : '',
    validity: data.validity ? data.validity.split('T')[0] : '',
    issued_by: data.issued_by || '',
    remarks: data.remarks || ''
})

const form = reactive({
    name: '',
    license_no: '',
    category: '',
    date_of_issue: '',
    validity: '',
    issued_by: '',
    remarks: ''
})

const tpEntries = ref([createEmptyTpEntry()])

const addTpEntry = () => {
    tpEntries.value.unshift(createEmptyTpEntry())
    toast.success('New TP entry added.')
}

const removeTpEntry = async (index) => {
    if (tpEntries.value.length === 1) {
        tpEntries.value = [createEmptyTpEntry()]
        toast.success('TP entry reset')
    } else {
        tpEntries.value.splice(index, 1)
        toast.success('TP entry removed.')
    }
    // Auto-save after removing so it persists immediately
    await saveDetails()
}

const fetchDetails = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/driver-license/${props.clientId}/${activeSubTab.value}`)

        if (isMultipleTpMode.value) {
            tpEntries.value = Array.isArray(data) && data.length
                ? data.map(mapLicenseToEntry)
                : [createEmptyTpEntry()]
            return
        }

        Object.keys(form).forEach(key => form[key] = '')

        Object.keys(form).forEach(key => {
            if (data[key] !== undefined) {
                if (['date_of_issue', 'validity'].includes(key) && data[key]) {
                    form[key] = data[key].split('T')[0]
                } else {
                    form[key] = data[key] || ''
                }
            }
        })
    } catch (error) {
        console.error('Error fetching driver license:', error)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true
    try {
        if (isMultipleTpMode.value) {
            const payload = {
                entries: tpEntries.value.map(({ id, name, license_no, category, date_of_issue, validity, issued_by, remarks }) => ({
                    id,
                    name,
                    license_no,
                    category,
                    date_of_issue: date_of_issue || null,
                    validity: validity || null,
                    issued_by,
                    remarks
                }))
            }

            const { data } = await api.post(`/api/driver-license/${props.clientId}/${activeSubTab.value}`, payload)
            tpEntries.value = Array.isArray(data?.data) && data.data.length
                ? data.data.map(mapLicenseToEntry)
                : [createEmptyTpEntry()]
            toast.success('TP driver license entries saved successfully')
        } else {
            await api.post(`/api/driver-license/${props.clientId}/${activeSubTab.value}`, form)
            toast.success(`Driver license for ${activeSubTab.value} saved successfully`)
        }
        emit('saved')
    } catch (error) {
        console.error('Error saving driver license:', error)
        toast.error(error.response?.data?.message || 'Failed to save particulars')
    } finally {
        saving.value = false
    }
}

watch(activeSubTab, () => {
    fetchDetails()
})

watch(normalizedDamageType, (newVal) => {
    const targetTab = newVal === 'tp' ? 'TP' : 'OD'
    if (activeSubTab.value !== targetTab) {
        activeSubTab.value = targetTab
    } else {
        fetchDetails()
    }
})

watch(() => props.clientId, () => {
    activeSubTab.value = normalizedDamageType.value === 'tp' ? 'TP' : 'OD'
    fetchDetails()
})

onMounted(() => {
    fetchDetails()
})
</script>
