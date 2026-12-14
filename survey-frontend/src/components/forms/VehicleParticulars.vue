<template>
    <div class="space-y-6">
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
                Edit Particulars (OD)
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
                Edit Particulars (TP)
            </button>
        </div>

        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <form v-else @submit.prevent="saveDetails" class="space-y-6">
            <template v-if="isMultipleTpMode">
                <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/60 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">TP Vehicle Entries</p>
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
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">TP Entry {{ index + 1 }}</h3>
                                <p v-if="entry.vehicle_number" class="text-xs text-gray-500 dark:text-gray-400">Vehicle: {{ entry.vehicle_number }}</p>
                            </div>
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
                            <AppInput v-model="entry.vehicle_number" label="Vehicle Number" placeholder="Enter Vehicle Number" />
                            <AppInput v-model="entry.manufactured_year" label="Manufactured Year:" placeholder="Enter Year" />
                            <AppInput v-model="entry.registered_date" label="Registered Date:" type="date" />

                            <AppInput v-model="entry.owner_name" label="Owner of vehicle:" placeholder="Enter Owner Name" />
                            <AppInput v-model="entry.ac" label="A/C:" placeholder="Enter A/C" />
                            <AppDatalistInput
                                v-model="entry.manufacturing_company"
                                :list-id="`tp-company-options-${entry.localKey}`"
                                :options="companyOptions"
                                option-label="name"
                                option-value="name"
                                label="Manufacturing Company:"
                                placeholder="Search or enter company"
                            />

                            <AppDatalistInput
                                v-model="entry.make_model"
                                :list-id="`tp-model-options-${entry.localKey}`"
                                :options="modelOptionsForCompany(entry.manufacturing_company)"
                                option-label="name"
                                option-value="name"
                                label="Make/Model:"
                                placeholder="Search or enter model"
                            />
                            <AppInput v-model="entry.chassis_no" label="Chassis No.:" placeholder="Enter Chassis No." />
                            <AppInput v-model="entry.engine_no" label="Engine No.:" placeholder="Enter Engine No." />

                            <AppInput v-model="entry.no_of_cylinders" label="No. of cylinders:" placeholder="Enter No. of cylinders" />
                            <AppInput v-model="entry.loading_capacity" label="Loading capacity:" placeholder="Enter Loading capacity" />
                            <AppInput v-model="entry.horsepower" label="Horsepower/Cubic Capacity:" placeholder="Enter Horsepower" />

                            <AppDatalistInput
                                v-model="entry.use"
                                :list-id="`tp-use-options-${entry.localKey}`"
                                :options="useOptions"
                                option-label="name"
                                option-value="name"
                                label="Use:"
                                placeholder="Select Use"
                            />

                            <AppInput v-model="entry.condition" label="Condition:" placeholder="Enter Condition" />
                            <AppInput v-model="entry.regd_validity" label="Regd. Validity:" type="date" />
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
                    <AppInput v-model="form.vehicle_number" label="Vehicle Number" placeholder="Enter Vehicle Number" />
                    <AppInput v-model="form.manufactured_year" label="Manufactured Year:" placeholder="Enter Year" />
                    <AppInput v-model="form.registered_date" label="Registered Date:" type="date" />

                    <AppInput v-model="form.owner_name" label="Owner of vehicle:" placeholder="Enter Owner Name" />
                    <AppInput v-model="form.ac" label="A/C:" placeholder="Enter A/C" />
                    <AppDatalistInput
                        v-model="form.manufacturing_company"
                        list-id="vehicle-company-options"
                        :options="companyOptions"
                        option-label="name"
                        option-value="name"
                        label="Manufacturing Company:"
                        placeholder="Search or enter company"
                    />

                    <AppDatalistInput
                        v-model="form.make_model"
                        list-id="vehicle-model-options"
                        :options="modelOptionsForCompany(form.manufacturing_company)"
                        option-label="name"
                        option-value="name"
                        label="Make/Model:"
                        placeholder="Search or enter model"
                    />
                    <AppInput v-model="form.chassis_no" label="Chassis No.:" placeholder="Enter Chassis No." />
                    <AppInput v-model="form.engine_no" label="Engine No.:" placeholder="Enter Engine No." />

                    <AppInput v-model="form.no_of_cylinders" label="No. of cylinders:" placeholder="Enter No. of cylinders" />
                    <AppInput v-model="form.loading_capacity" label="Loading capacity:" placeholder="Enter Loading capacity" />
                    <AppInput v-model="form.horsepower" label="Horsepower/Cubic Capacity:" placeholder="Enter Horsepower" />

                    <AppDatalistInput
                        v-model="form.use"
                        list-id="vehicle-use-options"
                        :options="useOptions"
                        option-label="name"
                        option-value="name"
                        label="Use:"
                        placeholder="Select Use"
                    />

                    <AppInput v-model="form.condition" label="Condition:" placeholder="Enter Condition" />
                    <AppInput v-model="form.regd_validity" label="Regd. Validity:" type="date" />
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
import AppDatalistInput from '../ui/AppDatalistInput.vue'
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

// Static options for Use dropdown - same pattern as companyOptions
const useOptions = [
    { name: 'Commercial' },
    { name: 'Private' }
]

const normalizeDamageType = (value) => String(value || '').trim().toLowerCase().replace(/\s+/g, '_')
const normalizedDamageType = computed(() => normalizeDamageType(props.damageType))
const activeSubTab = ref(normalizedDamageType.value === 'tp' ? 'TP' : 'OD')
const loading = ref(false)
const saving = ref(false)
const companyOptions = ref([])
const vehicleModelOptions = ref([])

const canAccessTP = computed(() => ['tp', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const showTypeTabs = computed(() => ['od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const isMultipleTpMode = computed(() => activeSubTab.value === 'TP' && canAccessTP.value)

const createLocalKey = () => `${Date.now()}-${Math.random().toString(36).slice(2)}`
const createEmptyTpEntry = () => ({
    id: null,
    localKey: createLocalKey(),
    vehicle_number: '',
    manufactured_year: '',
    registered_date: '',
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
    regd_validity: '',
    remarks: ''
})

const mapParticularToEntry = (data = {}) => ({
    ...createEmptyTpEntry(),
    id: data.id ?? null,
    vehicle_number: data.vehicle_number || '',
    manufactured_year: data.manufactured_year || '',
    registered_date: data.registered_date ? data.registered_date.split('T')[0] : '',
    owner_name: data.owner_name || '',
    ac: data.ac || '',
    manufacturing_company: data.manufacturing_company || '',
    make_model: data.make_model || '',
    chassis_no: data.chassis_no || '',
    engine_no: data.engine_no || '',
    no_of_cylinders: data.no_of_cylinders || '',
    loading_capacity: data.loading_capacity || '',
    horsepower: data.horsepower || '',
    use: data.use || '',
    condition: data.condition || '',
    regd_validity: data.regd_validity ? data.regd_validity.split('T')[0] : '',
    remarks: data.remarks || ''
})

const form = reactive({
    vehicle_number: '',
    manufactured_year: '',
    registered_date: '',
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
    regd_validity: '',
    remarks: ''
})

const tpEntries = ref([createEmptyTpEntry()])

const companyMap = computed(() => {
    const map = new Map()
    companyOptions.value.forEach(company => {
        map.set(String(company.name || '').trim().toLowerCase(), company.id)
    })
    return map
})

const modelOptionsForCompany = (companyName) => {
    const normalizedCompany = String(companyName || '').trim().toLowerCase()
    const companyId = companyMap.value.get(normalizedCompany)
    const filtered = companyId
        ? vehicleModelOptions.value.filter(model => model.company_id === companyId)
        : vehicleModelOptions.value

    const seen = new Set()
    return filtered.filter(model => {
        const key = String(model.name || '').trim().toLowerCase()
        if (!key || seen.has(key)) return false
        seen.add(key)
        return true
    })
}

const fetchLookupOptions = async () => {
    try {
        const [{ data: companies }, { data: models }] = await Promise.all([
            api.get('/api/market/companies'),
            api.get('/api/market/models')
        ])
        companyOptions.value = Array.isArray(companies) ? companies : []
        vehicleModelOptions.value = Array.isArray(models) ? models : []
    } catch (error) {
        console.error('Error fetching vehicle lookup options:', error)
    }
}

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
        const { data } = await api.get(`/api/vehicle-particulars/${props.clientId}/${activeSubTab.value}`)

        if (isMultipleTpMode.value) {
            tpEntries.value = Array.isArray(data) && data.length
                ? data.map(mapParticularToEntry)
                : [createEmptyTpEntry()]
            return
        }

        Object.keys(form).forEach(key => {
            form[key] = ''
        })

        Object.keys(form).forEach(key => {
            if (data[key] !== undefined) {
                if (['registered_date', 'regd_validity'].includes(key) && data[key]) {
                    form[key] = data[key].split('T')[0]
                } else {
                    form[key] = data[key] || ''
                }
            }
        })
    } catch (error) {
        console.error('Error fetching vehicle particulars:', error)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true
    try {
        if (isMultipleTpMode.value) {
            const payload = {
                entries: tpEntries.value.map(({
                    id,
                    vehicle_number,
                    manufactured_year,
                    registered_date,
                    owner_name,
                    ac,
                    manufacturing_company,
                    make_model,
                    chassis_no,
                    engine_no,
                    no_of_cylinders,
                    loading_capacity,
                    horsepower,
                    use,
                    condition,
                    regd_validity,
                    remarks
                }) => ({
                    id,
                    vehicle_number,
                    manufactured_year,
                    registered_date: registered_date || null,
                    owner_name,
                    ac,
                    manufacturing_company,
                    make_model,
                    chassis_no,
                    engine_no,
                    no_of_cylinders,
                    loading_capacity,
                    horsepower,
                    use,
                    condition,
                    regd_validity: regd_validity || null,
                    remarks
                }))
            }

            const { data } = await api.post(`/api/vehicle-particulars/${props.clientId}/${activeSubTab.value}`, payload)
            tpEntries.value = Array.isArray(data?.data) && data.data.length
                ? data.data.map(mapParticularToEntry)
                : [createEmptyTpEntry()]
            toast.success('TP vehicle particulars saved successfully')
        } else {
            await api.post(`/api/vehicle-particulars/${props.clientId}/${activeSubTab.value}`, form)
            toast.success(`Vehicle particulars for ${activeSubTab.value} saved successfully`)
        }

        await fetchLookupOptions()
        emit('saved')
    } catch (error) {
        console.error('Error saving vehicle particulars:', error)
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

onMounted(async () => {
    await fetchLookupOptions()
    fetchDetails()
})
</script>