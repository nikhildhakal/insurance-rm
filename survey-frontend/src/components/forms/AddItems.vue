<template>
    <div class="space-y-8">
        <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div>

        <template v-else>
            <div v-if="showTypeTabs" class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl w-fit">
                <button
                    type="button"
                    @click="activeSubTab = 'OD'"
                    :class="[
                        'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                        activeSubTab === 'OD'
                            ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm'
                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    ]"
                >
                    Add Items (OD)
                </button>
                <button
                    type="button"
                    @click="activeSubTab = 'TP'"
                    :class="[
                        'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                        activeSubTab === 'TP'
                            ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm'
                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                    ]"
                >
                    Add Items (TP)
                </button>
            </div>

            <div v-if="showOD && activeSubTab === 'OD'" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">For OD</h3>
                    <div v-if="showOdDiscount" class="flex items-center gap-2">
                        <input id="applyDiscountOD" v-model="applyDiscountOD" type="checkbox" class="w-4 h-4 text-indigo-600 border-gray-300 dark:border-gray-700 rounded focus:ring-indigo-500 bg-white dark:bg-gray-800">
                        <label for="applyDiscountOD" class="text-sm font-medium text-gray-700 dark:text-gray-300">Apply Discount</label>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 uppercase font-bold border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="px-3 py-2 w-12 text-center">S.No.</th>
                                <th class="px-3 py-2 w-32">Bill No</th>
                                <th class="px-3 py-2">Item Name</th>
                                <th class="px-3 py-2 w-32">Item Type</th>
                                <th class="px-3 py-2 w-28">Quantity</th>
                                <th class="px-3 py-2 w-32">Rate</th>
                                <th v-if="showOdDiscount && applyDiscountOD" class="px-3 py-2 w-28">Discount (%)</th>
                                <th class="px-3 py-2 w-32 text-right">Claimed Amount</th>
                                <th class="px-3 py-2 w-16 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(item, index) in odItems" :key="item.id || index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-3 py-2 text-center text-gray-500 dark:text-gray-400">{{ index + 1 }}</td>
                                <td class="px-3 py-2">
                                    <AppInput v-model="item.bill_no" placeholder="Bill No" size="sm" class="!mb-0" />
                                </td>
                                <td class="px-3 py-2">
                                    <AppInput v-model="item.item_name" placeholder="Item Name" size="sm" class="!mb-0" />
                                </td>
                                <td class="px-3 py-2">
                                    <AppSelect v-model="item.item_type" :options="itemTypeOptions" size="sm" class="!mb-0" />
                                </td>
                                <td class="px-3 py-2 w-28">
                                    <AppInput
                                        :model-value="item.quantity"
                                        type="number"
                                        step="0.01"
                                        size="sm"
                                        class="!mb-0"
                                        @update:modelValue="(value) => handleQuantityInput(item, value, 'OD')"
                                    />
                                </td>
                                <td class="px-3 py-2">
                                    <AppInput
                                        :model-value="item.rate"
                                        type="number"
                                        step="0.01"
                                        size="sm"
                                        class="!mb-0"
                                        @update:modelValue="(value) => handleRateInput(item, value, 'OD')"
                                    />
                                </td>
                                <td v-if="showOdDiscount && applyDiscountOD" class="px-3 py-2">
                                    <AppInput v-model="item.discount_percentage" type="number" step="0.1" size="sm" class="!mb-0" @input="calculateAmount(item, 'OD')" />
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <div class="px-3 py-1.5 bg-gray-50 dark:bg-gray-800 rounded-lg font-mono text-gray-700 dark:text-gray-300">
                                        {{ formatCurrency(item.claimed_amount) }}
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <button type="button" @click="removeItem(index, 'OD')" class="p-1.5 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <AppButton @click="saveItems('OD')" variant="primary" :loading="savingOD" size="sm">Submit OD Items</AppButton>
                    <AppButton @click="addItem('OD')" variant="success" size="sm" custom-class="bg-emerald-500 hover:bg-emerald-600">
                        <Plus class="w-3.5 h-3.5" /> Add More OD Items
                    </AppButton>
                </div>
            </div>

            <div v-if="showTP && activeSubTab === 'TP'" :class="['space-y-4', showOD ? 'pt-8 border-t border-gray-100 dark:border-gray-800' : '']">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">TP Item Entries</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Each TP section follows a TP vehicle entry.</p>
                    </div>
                    <AppButton type="button" @click="createTpVehicleEntry" variant="success" size="sm" custom-class="bg-emerald-500 hover:bg-emerald-600">
                        <Plus class="w-3.5 h-3.5" /> TP Entry
                    </AppButton>
                </div>

                <div v-if="!tpVehicleEntries.length" class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-6 text-sm text-gray-500 dark:text-gray-400">
                    No TP vehicle entries yet. Use <span class="font-semibold">+ TP</span> to add one.
                </div>

                <div v-for="(entry, index) in displayTpVehicleEntries" :key="entry.id" class="space-y-4 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                                For TP ({{ tpEntryLabel(entry, index) }})
                            </h4>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Vehicle entry #{{ index + 1 }}</span>
                        </div>
                        <AppButton
                            v-if="displayTpVehicleEntries.length > 1"
                            type="button"
                            @click="removeTpVehicleEntry(entry.id)"
                            variant="danger"
                            size="sm"
                        >
                            <Trash2 class="h-4 w-4" />
                            Remove
                        </AppButton>
                    </div>

                    <div class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 uppercase font-bold border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-3 py-2 w-12 text-center">S.No.</th>
                                    <th class="px-3 py-2 w-32">Bill No</th>
                                    <th class="px-3 py-2">Item Name</th>
                                    <th class="px-3 py-2 w-32">Item Type</th>
                                    <th class="px-3 py-2 w-28">Quantity</th>
                                    <th class="px-3 py-2 w-32">Rate</th>
                                    <th class="px-3 py-2 w-32 text-right">Claimed Amount</th>
                                    <th class="px-3 py-2 w-16 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, itemIndex) in tpItemsForEntry(entry.id)" :key="item.id || `${entry.id}-${itemIndex}`" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-3 py-2 text-center text-gray-500 dark:text-gray-400">{{ itemIndex + 1 }}</td>
                                    <td class="px-3 py-2">
                                        <AppInput v-model="item.bill_no" placeholder="Bill No" size="sm" class="!mb-0" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <AppInput v-model="item.item_name" placeholder="Item Name" size="sm" class="!mb-0" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <AppSelect v-model="item.item_type" :options="itemTypeOptions" size="sm" class="!mb-0" />
                                    </td>
                                    <td class="px-3 py-2 w-28">
                                        <AppInput
                                            :model-value="item.quantity"
                                            type="number"
                                            step="0.01"
                                            size="sm"
                                            class="!mb-0"
                                            @update:modelValue="(value) => handleQuantityInput(item, value, 'TP')"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <AppInput
                                            :model-value="item.rate"
                                            type="number"
                                            step="0.01"
                                            size="sm"
                                            class="!mb-0"
                                            @update:modelValue="(value) => handleRateInput(item, value, 'TP')"
                                        />
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <div class="px-3 py-1.5 bg-gray-50 dark:bg-gray-800 rounded-lg font-mono text-gray-700 dark:text-gray-300">
                                            {{ formatCurrency(item.claimed_amount) }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="removeItem(itemIndex, 'TP', entry.id)" class="p-1.5 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <AppButton @click="saveItems('TP', entry.id)" variant="primary" :loading="savingTpEntryId === entry.id" size="sm">
                            Submit TP Items
                        </AppButton>
                        <AppButton @click="addItem('TP', entry.id)" variant="success" size="sm" custom-class="bg-emerald-500 hover:bg-emerald-600">
                            <Plus class="w-3.5 h-3.5" /> Add More TP Items
                        </AppButton>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppSelect from '../ui/AppSelect.vue'
import AppButton from '../ui/AppButton.vue'
import { Loader2, Plus, Trash2 } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    },
    claimId: {
        type: [String, Number],
        default: null
    },
    damageType: {
        type: String,
        default: 'OD'
    }
})
const emit = defineEmits(['saved'])

const normalizedDamageType = computed(() => String(props.damageType || '').trim().toLowerCase().replace(/\s+/g, '_'))
const showOD = computed(() => ['od', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const showTP = computed(() => ['tp', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const showTypeTabs = computed(() => showOD.value && showTP.value)
const activeSubTab = ref(showOD.value ? 'OD' : 'TP')

watch([showOD, showTP], ([od, tp]) => {
    if (od && !tp) activeSubTab.value = 'OD'
    else if (!od && tp) activeSubTab.value = 'TP'
})

const loading = ref(false)
const savingOD = ref(false)
const savingTpEntryId = ref(null)
const applyDiscountOD = ref(false)
const odItems = ref([])
const tpVehicleEntries = ref([])
const tpItemsMap = ref({})
const displayTpVehicleEntries = computed(() => [...tpVehicleEntries.value].reverse())

const itemTypeOptions = [
    { label: 'Metal', value: 'Metal' },
    { label: 'Rubber', value: 'Rubber' },
    { label: 'Glass', value: 'Glass' },
    { label: 'Service', value: 'Service' },
    { label: 'Others', value: 'Others' }
]

const normalizeNumericValue = (value) => {
    if (value === null || value === undefined || value === '') return ''

    const stringValue = String(value).trim()
    if (stringValue === '') return ''

    const parsed = Number(stringValue)
    if (!Number.isFinite(parsed)) return stringValue

    const normalized = parsed.toString()
    if (!normalized.includes('.')) return normalized

    return normalized.replace(/(\.\d*?[1-9])0+$/, '$1').replace(/\.0+$/, '')
}

// const normalizedDamageType = computed(() => String(props.damageType || '').trim().toLowerCase().replace(/\s+/g, '_'))
// const showOD = computed(() => ['od', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
// const showTP = computed(() => ['tp', 'od_tp', 'od_&_tp'].includes(normalizedDamageType.value))
const showOdDiscount = computed(() => normalizedDamageType.value === 'od')

const createNewItem = (type, tpVehicleParticularId = null) => ({
    id: null,
    tp_vehicle_particular_id: tpVehicleParticularId,
    bill_no: '',
    item_name: '',
    item_type: 'Metal',
    quantity: normalizeNumericValue(1),
    rate: 0,
    discount_percentage: 0,
    claimed_amount: 0
})

const tpItemsForEntry = (entryId) => tpItemsMap.value[entryId] || []

const tpEntryLabel = (entry, index) => entry?.vehicle_number || `Vehicle ${index + 1}`

const formatCurrency = (val) => {
    const num = parseFloat(val) || 0
    return num % 1 === 0 ? num.toString() : num.toFixed(2)
}

const calculateAmount = (item, type) => {
    const qty = parseFloat(item.quantity) || 0
    const rate = parseFloat(item.rate) || 0
    let amount = qty * rate

    if (type === 'OD' && applyDiscountOD.value) {
        const discount = parseFloat(item.discount_percentage) || 0
        amount = amount - (amount * (discount / 100))
    }

    item.claimed_amount = amount.toFixed(2)
}

const handleQuantityInput = (item, value, type) => {
    item.quantity = normalizeNumericValue(value)
    calculateAmount(item, type)
}

const handleRateInput = (item, value, type) => {
    item.rate = normalizeNumericValue(value)
    calculateAmount(item, type)
}

watch(applyDiscountOD, () => {
    odItems.value.forEach(item => calculateAmount(item, 'OD'))
})

watch(showOdDiscount, (value) => {
    if (!value) {
        applyDiscountOD.value = false
    }
})

const addItem = (type, entryId = null) => {
    if (type === 'OD') {
        odItems.value.push(createNewItem('OD'))
        return
    }

    const current = tpItemsForEntry(entryId)
    tpItemsMap.value = {
        ...tpItemsMap.value,
        [entryId]: [...current, createNewItem('TP', entryId)]
    }
}

const removeItem = (index, type, entryId = null) => {
    if (type === 'OD') {
        odItems.value.splice(index, 1)
        if (odItems.value.length === 0) addItem('OD')
        return
    }

    const next = [...tpItemsForEntry(entryId)]
    next.splice(index, 1)
    tpItemsMap.value = {
        ...tpItemsMap.value,
        [entryId]: next.length ? next : [createNewItem('TP', entryId)]
    }
}

const fetchTpVehicleEntries = async () => {
    const { data } = await api.get(`/api/vehicle-particulars/${props.clientId}/TP`)
    tpVehicleEntries.value = Array.isArray(data) ? data : []
}

const fetchItems = async () => {
    if (!props.claimId) {
        loading.value = false
        return
    }

    loading.value = true
    try {
        const [itemsResponse] = await Promise.all([
            api.get(`/api/loss-assessment-items/${props.clientId}`, {
                params: {
                    claim_id: props.claimId
                }
            }),
            showTP.value ? fetchTpVehicleEntries() : Promise.resolve()
        ])
        const { data: items } = itemsResponse

        odItems.value = items.filter(item => item.type === 'OD').map(item => ({
            ...item,
            quantity: normalizeNumericValue(item.quantity)
        }))
        if (showOD.value && odItems.value.length === 0) addItem('OD')

        const nextTpMap = {}
        tpVehicleEntries.value.forEach(entry => {
            const groupedItems = items
                .filter(item => item.type === 'TP' && Number(item.tp_vehicle_particular_id) === Number(entry.id))
                .map(item => ({
                    ...item,
                    quantity: normalizeNumericValue(item.quantity),
                    tp_vehicle_particular_id: entry.id
                }))
            nextTpMap[entry.id] = groupedItems.length ? groupedItems : [createNewItem('TP', entry.id)]
        })
        tpItemsMap.value = nextTpMap

        if (odItems.value.some(item => parseFloat(item.discount_percentage) > 0)) {
            applyDiscountOD.value = true
        }
    } catch (error) {
        console.error('Error fetching items:', error)
    } finally {
        loading.value = false
    }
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
        toast.success('New TP entry added. Fill the vehicle details from Vehicle Particulars if needed.')
        await fetchItems()
        emit('saved')
    } catch (error) {
        console.error('Error creating TP vehicle entry:', error)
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
        console.error('Error removing TP vehicle entry:', error)
        toast.error(error.response?.data?.message || 'Failed to remove TP entry')
    }
}

const saveItems = async (type, entryId = null) => {
    if (type === 'OD') savingOD.value = true
    else savingTpEntryId.value = entryId

    try {
        if (!props.claimId) {
            toast.error('Claim ID is missing. Please reload the page and try again.')
            return
        }

        const itemsToSave = type === 'OD' ? odItems.value : tpItemsForEntry(entryId)
        const validItems = itemsToSave.filter(item => item.item_name || item.bill_no)

        if (validItems.length === 0) {
            toast.error('Please add at least one item with a name or bill number')
            return
        }

        const billNos = validItems.map(i => i.bill_no).filter(Boolean)
        if (new Set(billNos).size !== billNos.length) {
            toast.error('Bill numbers must be unique')
            return
        }

        const processedItems = validItems.map(item => ({
            id: item.id || null,
            tp_vehicle_particular_id: type === 'TP' ? entryId : null,
            bill_no: item.bill_no,
            item_name: item.item_name,
            item_type: item.item_type,
            quantity: normalizeNumericValue(item.quantity),
            rate: item.rate,
            discount_percentage: (type === 'OD' && applyDiscountOD.value) ? (parseFloat(item.discount_percentage) || 0) : 0
        }))

        const { data } = await api.post(`/api/loss-assessment-items/${props.clientId}`, {
            type,
            items: processedItems,
            claim_id: props.claimId
        })

        toast.success(`${type} items saved successfully`)
        emit('saved')

        if (type === 'OD') {
            odItems.value = data.data
        } else {
            tpItemsMap.value = {
                ...tpItemsMap.value,
                [entryId]: data.data.map(item => ({ ...item, tp_vehicle_particular_id: entryId }))
            }
        }
    } catch (error) {
        console.error('Error saving items:', error)
        toast.error(error.response?.data?.message || 'Failed to save items')
    } finally {
        if (type === 'OD') savingOD.value = false
        else savingTpEntryId.value = null
    }
}

watch([() => props.clientId, normalizedDamageType], () => {
    fetchItems()
})

watch(() => props.claimId, (value) => {
    if (value) {
        fetchItems()
    }
})

onMounted(() => {
    fetchItems()
})
</script>
