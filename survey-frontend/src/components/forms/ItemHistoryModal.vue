<template>
    <AppTeleport :model-value="isOpen" @update:model-value="close" title="Price History" size="xl">
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm animate-in fade-in duration-200">
            <div 
                class="bg-white dark:bg-gray-900 w-full max-w-4xl rounded-2xl shadow-2xl overflow-hidden animate-in zoom-in-95 duration-200 border border-gray-200 dark:border-gray-800"
                @click.stop
            >
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-800/50">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Price History</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Historical quotation and assessment data for <span class="text-indigo-600 dark:text-indigo-400 font-bold">"{{ itemName }}"</span>
                        </p>
                    </div>
                    <button 
                        @click="close"
                        class="p-2 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-full transition-colors text-gray-500 dark:text-gray-400"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 max-h-[70vh] overflow-y-auto">
                    <div v-if="loading" class="flex flex-col items-center justify-center py-12 space-y-4">
                        <div class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                        <p class="text-sm text-gray-500 animate-pulse font-medium">Fetching historical data...</p>
                    </div>

                    <div v-else-if="records.length === 0" class="py-12 text-center">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
                            <History class="w-8 h-8 text-gray-400" />
                        </div>
                        <h4 class="text-gray-900 dark:text-gray-100 font-bold">No Records Found</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">We couldn't find any previous assessments for this item.</p>
                    </div>

                    <div v-else class="overflow-x-auto border border-gray-100 dark:border-gray-800 rounded-xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider">
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-center w-12">S.N</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 min-w-[10rem]">Workshop</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 min-w-[16rem]">Item Name</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-right">Rate</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-right">Quotation Amount</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-right">Assessed Amount</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-center min-w-[10rem]">Date</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-center uppercase">Bill Type</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-center">Workshop Type</th>
                                    <th class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-center">Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(record, index) in sortedRecords" :key="record.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-300 font-medium">{{ index + 1 }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ record.workshop_name || 'N/A' }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-gray-100">{{ record.name }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-indigo-600 dark:text-indigo-400">{{ formatCurrency(record.latest_rate) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-indigo-600 dark:text-indigo-400">{{ formatCurrency(record.quotation_amount) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-indigo-600 dark:text-indigo-400">{{ formatCurrency(record.assessed_amount) }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic">{{ formatDate(record.latest_date) }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic uppercase">{{ record.bill_type }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic">{{ record.workshop_type }}</td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic">{{ record.remarks }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex justify-end bg-gray-50/50 dark:bg-gray-800/50">
                    <button 
                        @click="close"
                        class="px-6 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 font-bold rounded-xl transition-all duration-200 text-xs uppercase tracking-wider"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </AppTeleport>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, watch, computed } from 'vue'
import AppTeleport from '../ui/AppTeleport.vue'
import { X, History } from 'lucide-vue-next'
import api from '../../lib/axios'

const props = defineProps({
    isOpen: Boolean,
    itemName: String,
    clientId: [String, Number]
})

const emit = defineEmits(['close'])

const loading = ref(false)
const records = ref([])

const close = () => emit('close')

// const fetchHistory = async () => {
//     if (!props.itemName || !props.clientId) return
    
//     loading.value = true
//     try {
//         // Fetch deputation quotations for this client
//         const { data: deputationData } = await api.get(`/api/deputation-quotation/${props.clientId}`)
        
//         if (!deputationData) {
//             records.value = []
//             return
//         }
        
//         // Check if quotations exist and is an array
//         const quotations = Array.isArray(deputationData.quotations) ? deputationData.quotations : []
        
//         if (quotations.length === 0) {
//             records.value = []
//             return
//         }
        
//         // Also fetch loss assessment items to match with quotations
//         try {
//             const { data: assessmentItems } = await api.get(`/api/loss-assessment-items/${props.clientId}`)
            
//             // Filter assessment items by item name
//             const matchingItems = assessmentItems.filter(item => 
//                 item.item_name && item.item_name.toLowerCase().includes(props.itemName.toLowerCase())
//             )
            
//             // Construct records from quotations and matching assessment items
//             const constructedRecords = quotations.map((quotation, index) => ({
//                 id: index,
//                 date: deputationData.deputation_date,
//                 workshop: { name: quotation.workshop_name || 'N/A' },
//                 quotation_amount: quotation.quotation_amount || 0,
//                 assessed_amount: matchingItems[0]?.assessed_amount || 0,
//                 remarks: deputationData.remarks || 'Assessment'
//             }))
            
//             records.value = constructedRecords
//         } catch (assessmentError) {
//             console.error('Error fetching assessment items:', assessmentError)
//             // Still show quotations even if assessment items fail
//             const constructedRecords = quotations.map((quotation, index) => ({
//                 id: index,
//                 date: deputationData.deputation_date,
//                 workshop: { name: quotation.workshop_name || 'N/A' },
//                 quotation_amount: quotation.quotation_amount || 0,
//                 assessed_amount: 0,
//                 remarks: 'Quotation'
//             }))
//             records.value = constructedRecords
//         }
//     } catch (error) {
//         console.error('Error fetching deputation quotation:', error)
//         records.value = []
//     } finally {
//         loading.value = false
//     }
// }

const fetchHistory = async () => {
    if (!props.itemName) return

    loading.value = true
    try {
        const { data } = await api.get('/api/market/fullTextSearch', {
            params: { query: props.itemName }
        })
        records.value = data
    } catch (error) {
        console.error('Error fetching item history:', error)
        records.value = []
    } finally {
        loading.value = false
    }
}

const sortedRecords = computed(() => {
    return [...records.value].sort((a, b) => new Date(b.latest_date) - new Date(a.latest_date))
})

const formatDate = (date) => {
    if (!date) return '-'
    return formatAdDate(date)
}

const formatCurrency = (val) => {
    const num = parseFloat(val) || 0
    return num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

watch(() => props.isOpen, (newIsOpen) => {
    if (newIsOpen) {
        fetchHistory()
    }
})
</script>
