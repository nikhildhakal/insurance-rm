<template>
    <div class="space-y-6">
        <div v-if="loading" class="flex flex-col items-center justify-center py-20 space-y-4">
            <div class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
            <p class="text-sm text-gray-500 animate-pulse font-medium">Loading assessment data...</p>
        </div>

        <div v-else class="space-y-8">
            <div class="flex flex-wrap items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl w-full sm:w-fit">
                <button
                    v-if="showOD"
                    @click="setTab('OD')"
                    :class="[
                        'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                        activeSubTab === 'OD'
                            ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm'
                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    ]"
                >
                    Edit Loss Assessments (OD)
                </button>
                <button
                    v-if="showTP"
                    @click="setTab('TP')"
                    :class="[
                        'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                        activeSubTab === 'TP'
                            ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm'
                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    ]"
                >
                    Edit Loss Assessments (TP)
                </button>
            </div>

            <div v-if="hasEmptySection" class="flex items-center gap-2.5 px-4 py-3 text-xs sm:text-sm text-indigo-700 dark:text-indigo-400 bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100/80 dark:border-indigo-900/40 rounded-xl transition-all duration-300">
                <Info class="w-4 h-4 flex-shrink-0 text-indigo-600 dark:text-indigo-400" />
                <span>Please add new items from 'Add Items' tab when any section is empty.</span>
            </div>

            <div v-if="activeSubTab === 'OD'" class="space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
                <div class="space-y-10">
                    <LossAssessmentTable
                        title="Rubber, Tire, Tube, Lights, Battery and Other Allied Items (OD)"
                        :items="sections.od_allied"
                        :has-depreciation="true"
                        :initial-depreciation="typeof sectionSettings.od_allied?.depreciation_percentage === 'number' ? sectionSettings.od_allied.depreciation_percentage : 50"
                        :initial-tax-type="sectionSettings.od_allied?.tax_type ?? 'PAN'"
                        section-suffix="B"
                        :client-id="clientId"
                        :loading="saving"
                        @save="(data) => handleOdSave('od_allied', data)"
                    />

                    <LossAssessmentTable
                        title="Metallic Items, Plastic and Allied (OD)"
                        :items="sections.od_metallic"
                        :has-depreciation="true"
                        :has-salvage="true"
                        :initial-depreciation="typeof sectionSettings.od_metallic?.depreciation_percentage === 'number' ? sectionSettings.od_metallic.depreciation_percentage : 40"
                        :initial-salvage="typeof sectionSettings.od_metallic?.salvage_percentage === 'number' ? sectionSettings.od_metallic.salvage_percentage : 0"
                        :initial-tax-type="sectionSettings.od_metallic?.tax_type ?? 'VAT (13%)'"
                        section-suffix="B"
                        :client-id="clientId"
                        :loading="saving"
                        @save="(data) => handleOdSave('od_metallic', data)"
                    />

                    <LossAssessmentTable
                        title="Service Items (OD)"
                        :items="sections.od_service"
                        :initial-tax-type="sectionSettings.od_service?.tax_type ?? 'PAN'"
                        section-suffix="A"
                        :client-id="clientId"
                        :loading="saving"
                        @save="(data) => handleOdSave('od_service', data)"
                    />
                </div>
            </div>

            <div v-if="activeSubTab === 'TP'" class="space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-300">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">TP Assessment Entries</h3>
                    </div>
                    <button type="button" @click="createTpVehicleEntry" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-emerald-600">
                        <Plus class="w-3.5 h-3.5" />
                        TP Entry
                    </button>
                </div>

                <div v-if="!tpVehicleEntries.length" class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-6 text-sm text-gray-500 dark:text-gray-400">
                    No TP vehicle entries yet. Use <span class="font-semibold">+ TP</span> to add one.
                </div>

                <div v-for="(entry, index) in tpAssessmentEntries" :key="entry.id" class="space-y-10 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">For TP ({{ tpEntryLabel(entry, index) }})</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Vehicle-specific TP loss assessment section.</p>
                        </div>
                        <button
                            v-if="tpAssessmentEntries.length > 1"
                            type="button"
                            @click="removeTpVehicleEntry(entry.id)"
                            class="inline-flex items-center gap-2 rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600 transition-colors hover:bg-red-50 dark:border-red-900/40 dark:text-red-400 dark:hover:bg-red-950/40"
                        >
                            <Trash2 class="h-4 w-4" />
                            Remove
                        </button>
                    </div>

                    <LossAssessmentTable
                        title="Metallic Items, Plastic and Allied (TP)"
                        :items="entry.tp_metallic"
                        :has-salvage="true"
                        :initial-salvage="typeof entry.settings.tp_metallic?.salvage_percentage === 'number' ? entry.settings.tp_metallic.salvage_percentage : 10"
                        :initial-tax-type="entry.settings.tp_metallic?.tax_type ?? 'VAT (13%)'"
                        section-suffix="B"
                        :client-id="clientId"
                        :loading="saving"
                        @save="(data) => handleTpSave(entry.id, 'tp_metallic', data)"
                    />

                    <LossAssessmentTable
                        title="Service Items (TP)"
                        :items="entry.tp_service"
                        :initial-tax-type="entry.settings.tp_service?.tax_type ?? 'VAT (13%)'"
                        section-suffix="A"
                        :client-id="clientId"
                        :loading="saving"
                        @save="(data) => handleTpSave(entry.id, 'tp_service', data)"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, reactive, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Plus, Trash2, Info } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'
import LossAssessmentTable from './LossAssessmentTable.vue'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    },
    claimId: {
        type: [String, Number],
        required: true
    },
    damageType: {
        type: String,
        default: 'OD'
    }
})
const emit = defineEmits(['saved'])

const route = useRoute()
const router = useRouter()

const normalizeDamageType = (value) => String(value || '').trim().toLowerCase().replace(/\s+/g, '_')
const normalizedDamageType = computed(() => normalizeDamageType(props.damageType))
const showOD = computed(() => ['od', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const showTP = computed(() => ['tp', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))

const hasEmptySection = computed(() => {
    if (activeSubTab.value === 'OD' && showOD.value) {
        return (
            (sections.od_allied || []).length === 0 ||
            (sections.od_metallic || []).length === 0 ||
            (sections.od_service || []).length === 0
        )
    }
    if (activeSubTab.value === 'TP' && showTP.value) {
        if ((tpAssessmentEntries.value || []).length === 0) {
            return true
        }
        return tpAssessmentEntries.value.some(entry => 
            (entry.tp_metallic || []).length === 0 ||
            (entry.tp_service || []).length === 0
        )
    }
    return false
})

const activeSubTab = ref('OD')
const loading = ref(false)
const saving = ref(false)
const tpVehicleEntries = ref([])

const sections = reactive({
    od_allied: [],
    od_metallic: [],
    od_service: []
})

const sectionSettings = reactive({
    od_allied: null,
    od_metallic: null,
    od_service: null
})

const tpAssessmentEntries = ref([])

const getFirstItemSettings = (itemList) => {
    if (!itemList || itemList.length === 0) return null
    const first = itemList[0]
    return {
        depreciation_percentage: first.depreciation_percentage,
        salvage_percentage: first.salvage_percentage,
        tax_type: first.tax_type || 'PAN'
    }
}

const tpEntryLabel = (entry, index) => entry?.vehicle_number || `Vehicle ${index + 1}`

const setTab = (tab) => {
    activeSubTab.value = tab
    router.push({ path: `/loss-assessment-${tab}/${props.clientId}` })
}

const updateTabFromPath = () => {
    if (route.path.includes('loss-assessment-TP')) {
        activeSubTab.value = 'TP'
    } else if (route.path.includes('loss-assessment-OD')) {
        activeSubTab.value = 'OD'
    } else {
        activeSubTab.value = normalizedDamageType.value === 'tp' ? 'TP' : 'OD'
    }
}

watch(() => route.path, updateTabFromPath)

const buildTpAssessmentEntries = (items) => {
    return [...tpVehicleEntries.value].reverse().map(entry => {
        const tpItems = items.filter(item => item.type === 'TP' && Number(item.tp_vehicle_particular_id) === Number(entry.id))
        const tpService = tpItems.filter(item => item.item_type === 'Service')
        const tpMetallic = tpItems.filter(item => item.item_type !== 'Service')

        return {
            ...entry,
            tp_service: tpService,
            tp_metallic: tpMetallic,
            settings: {
                tp_service: getFirstItemSettings(tpService),
                tp_metallic: getFirstItemSettings(tpMetallic)
            }
        }
    })
}

const fetchItems = async () => {
    loading.value = true
    try {
        const [{ data: items }, { data: vehicles }] = await Promise.all([
            api.get(`/api/loss-assessment-items/${props.clientId}`, {
                params: {
                    claim_id: props.claimId
                }
            }),
            showTP.value ? api.get(`/api/vehicle-particulars/${props.clientId}/TP`) : Promise.resolve({ data: [] })
        ])

        tpVehicleEntries.value = Array.isArray(vehicles) ? vehicles : []

        sections.od_allied = []
        sections.od_metallic = []
        sections.od_service = []

        items.forEach(item => {
            if (item.type === 'OD') {
                if (item.item_type === 'Service') {
                    sections.od_service.push(item)
                } else if (['Rubber', 'Glass', 'Allied'].includes(item.item_type)) {
                    sections.od_allied.push(item)
                } else {
                    sections.od_metallic.push(item)
                }
            }
        })

        sectionSettings.od_allied = getFirstItemSettings(sections.od_allied)
        sectionSettings.od_metallic = getFirstItemSettings(sections.od_metallic)
        sectionSettings.od_service = getFirstItemSettings(sections.od_service)
        tpAssessmentEntries.value = buildTpAssessmentEntries(items)
    } catch (error) {
        console.error('Error fetching items:', error)
        toast.error('Failed to load assessment data')
    } finally {
        loading.value = false
    }
}

const buildItemsToSave = (data, type, tpVehicleParticularId = null) => {
    return data.items.map(item => ({
        ...item,
        tp_vehicle_particular_id: type === 'TP' ? tpVehicleParticularId : null,
        depreciation_percentage: data.settings.depreciation_percentage || 0,
        depreciation_amount: (data.calculations.depreciationAmount || 0) / (data.items.length || 1),
        salvage_percentage: data.settings.salvage_percentage || 0,
        salvage_amount: (data.calculations.salvageAmount || 0) / (data.items.length || 1),
        tax_type: data.settings.tax_type,
        tax_amount: (data.calculations.taxAmount || 0) / (data.items.length || 1),
        total_amount: (data.calculations.totalFinal || 0) / (data.items.length || 1)
    }))
}

const syncOdSection = (sectionKey, itemsToSave) => {
    if (sectionKey && Object.prototype.hasOwnProperty.call(sections, sectionKey)) {
        sections[sectionKey] = itemsToSave
    }
}

const syncTpSection = (tpVehicleParticularId, sectionKey, itemsToSave, settingsData) => {
    tpAssessmentEntries.value = tpAssessmentEntries.value.map((entry) => {
        if (Number(entry.id) !== Number(tpVehicleParticularId)) return entry

        return {
            ...entry,
            [sectionKey]: itemsToSave,
            settings: {
                ...entry.settings,
                [sectionKey]: {
                    ...entry.settings?.[sectionKey],
                    depreciation_percentage: settingsData?.depreciation_percentage ?? entry.settings?.[sectionKey]?.depreciation_percentage ?? 0,
                    salvage_percentage: settingsData?.salvage_percentage ?? entry.settings?.[sectionKey]?.salvage_percentage ?? 0,
                    tax_type: settingsData?.tax_type ?? entry.settings?.[sectionKey]?.tax_type ?? 'PAN'
                }
            }
        }
    })
}

const persistItems = async (type, itemsToSave, options = {}) => {
    saving.value = true
    try {
        await api.post(`/api/loss-assessment-items/${props.clientId}`, {
            type,
            items: itemsToSave,
            claim_id: props.claimId
        })

        if (type === 'OD') {
            syncOdSection(options.sectionKey, itemsToSave)
        } else if (type === 'TP') {
            syncTpSection(options.tpVehicleParticularId, options.sectionKey, itemsToSave, options.settingsData)
        }

        toast.success('Section saved successfully')
        emit('saved')
    } catch (error) {
        console.error('Error saving section:', error)
        toast.error('Failed to save section')
    } finally {
        saving.value = false
    }
}

const handleOdSave = async (sectionKey, data) => {
    const itemsToSave = buildItemsToSave(data, 'OD')
    await persistItems('OD', itemsToSave, { sectionKey, settingsData: data.settings })
}

const handleTpSave = async (tpVehicleParticularId, sectionKey, data) => {
    const itemsToSave = buildItemsToSave(data, 'TP', tpVehicleParticularId)
    await persistItems('TP', itemsToSave, {
        tpVehicleParticularId,
        sectionKey,
        settingsData: data.settings
    })
}

const createTpVehicleEntry = async () => {
    try {
        const payload = {
            entries: [
                {
                    vehicle_number: '',
                    manufactured_year: '',
                    registered_date: null,
                    owner_name: '',
                    ac: '',
                    manufacturing_company: '',
                    make_model: '',
                    chassis_no: '',
                    engine_no: '',
                    no_of_cylinders: '',
                    loading_capacity: '',
                    horsepower: '',
                    use: '',
                    condition: '',
                    regd_validity: null,
                    remarks: ''
                },
                ...tpVehicleEntries.value.map(entry => ({
                    id: entry.id,
                    vehicle_number: entry.vehicle_number || '',
                    manufactured_year: entry.manufactured_year || '',
                    registered_date: entry.registered_date ? entry.registered_date.split('T')[0] : null,
                    owner_name: entry.owner_name || '',
                    ac: entry.ac || '',
                    manufacturing_company: entry.manufacturing_company || '',
                    make_model: entry.make_model || '',
                    chassis_no: entry.chassis_no || '',
                    engine_no: entry.engine_no || '',
                    no_of_cylinders: entry.no_of_cylinders || '',
                    loading_capacity: entry.loading_capacity || '',
                    horsepower: entry.horsepower || '',
                    use: entry.use || '',
                    condition: entry.condition || '',
                    regd_validity: entry.regd_validity ? entry.regd_validity.split('T')[0] : null,
                    remarks: entry.remarks || ''
                }))
            ]
        }

        await api.post(`/api/vehicle-particulars/${props.clientId}/TP`, payload)
        toast.success('New TP entry added. You can update its vehicle particulars later.')
        await fetchItems()
        emit('saved')
    } catch (error) {
        console.error('Error creating TP entry:', error)
        toast.error(error.response?.data?.message || 'Failed to add TP entry')
    }
}

const removeTpVehicleEntry = async (entryId) => {
    const remainingEntries = tpVehicleEntries.value.filter(entry => Number(entry.id) !== Number(entryId))

    if (!remainingEntries.length) {
        toast.error('At least one TP entry is required.')
        return
    }

    try {
        await api.post(`/api/vehicle-particulars/${props.clientId}/TP`, {
            entries: remainingEntries.map(entry => ({
                id: entry.id,
                vehicle_number: entry.vehicle_number || '',
                manufactured_year: entry.manufactured_year || '',
                registered_date: entry.registered_date ? entry.registered_date.split('T')[0] : null,
                owner_name: entry.owner_name || '',
                ac: entry.ac || '',
                manufacturing_company: entry.manufacturing_company || '',
                make_model: entry.make_model || '',
                chassis_no: entry.chassis_no || '',
                engine_no: entry.engine_no || '',
                no_of_cylinders: entry.no_of_cylinders || '',
                loading_capacity: entry.loading_capacity || '',
                horsepower: entry.horsepower || '',
                use: entry.use || '',
                condition: entry.condition || '',
                regd_validity: entry.regd_validity ? entry.regd_validity.split('T')[0] : null,
                remarks: entry.remarks || ''
            }))
        })

        toast.success('TP entry removed.')
        await fetchItems()
        emit('saved')
    } catch (error) {
        console.error('Error removing TP entry:', error)
        toast.error(error.response?.data?.message || 'Failed to remove TP entry')
    }
}

onMounted(() => {
    fetchItems()
    updateTabFromPath()
})

watch(() => props.clientId, () => {
    fetchItems()
})

watch(normalizedDamageType, (newVal) => {
    if (newVal === 'tp' && activeSubTab.value !== 'TP') {
        activeSubTab.value = 'TP'
    } else if (newVal === 'od' && activeSubTab.value !== 'OD') {
        activeSubTab.value = 'OD'
    }
    fetchItems()
})
</script>
