<template>
    <div v-if="clientId" class="space-y-6">
        <MedicalDataForm
            ref="medicalFormRef"
            :claim-id="activeMedicalClaimId"
            :loss-types="lossTypes"
            :medical-sub-loss-types="medicalSubLossTypes"
            :medical-main-losses="medicalMainLosses"
            :initial-loss-type-name="autoLossTypeName"
            @saved="onFormSaved"
        />

        <div v-if="existingRecords.length > 0" class="mt-8">
            <h3 class="text-base font-semibold text-gray-800 dark:text-gray-200 mb-4 flex items-center gap-2 uppercase tracking-wide">
                Existing Medical Data Records
            </h3>
            <div class="overflow-hidden border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm bg-white dark:bg-gray-900">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Hospital</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Patient</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Loss Type</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sub Loss Type</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Main Loss</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Created At</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="record in existingRecords" :key="record.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="px-4 py-2.5 whitespace-nowrap text-sm font-medium text-gray-700 dark:text-gray-300">{{ record.hospital_name || '-' }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-sm font-semibold text-gray-900 dark:text-gray-100">{{ record.patient_name || '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">{{ getDamageLabel(record) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">{{ getSubLossLabel(record) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">{{ getMainLossLabel(record) }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-sm font-mono text-right font-semibold text-gray-900 dark:text-gray-100">{{ record.amount ? formatAmount(record.amount) : '-' }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ formatDate(record.created_at) }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-sm">
                                <div class="flex items-center justify-center gap-2">
                                    <button @click.prevent="editGroupRecord(record)"
                                        class="px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded transition-colors">
                                        Edit
                                    </button>
                                    <button @click="deleteRecord(record.id)"
                                        class="px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 rounded transition-colors">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <AppLayout v-else>
        <AppCard title="Medical Data" subtitle="Processed reports with saved medical details" :buttons="true">
            <template #buttons>
                <AppButton variant="secondary" size="md" :loading="pageLoading" @click="fetchProcessedReports">
                    <RefreshCw class="h-4 w-4" />
                    Refresh
                </AppButton>
            </template>

   <AppTable :columns="processedColumns" :rows="processedRows" :loading="pageLoading" :show-date-filter="false"
    :default-page-size="10" rowClickExclude="actions" :server-side="true" :total-rows="totalRows"
    :paginate="true" :show-page-size="true" :show-search="true" :search-button="true" @page-change="handlePageChange" @search="handleSearch">
                <template #client_name="{ row }">
                    <span class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ row.client_name || '-' }}</span>
                </template>

                <template #actions="{ row }">
                    <div class="flex items-center justify-center">
                        <AppButton type="button" variant="outline" size="sm" @click.stop="openMedicalData(row)">
                            <HeartPulse class="h-4 w-4" />
                            View Medical Data
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <AppTeleport v-model="showMedicalModal" :title="medicalModalTitle" size="xl">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                    <div>
                        <span class="text-gray-500">Claim Id:</span>
                        <span class="ml-1 font-semibold">{{ selectedRow?.claim_id || '-' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Damage:</span>
                        <span class="ml-1 font-semibold">{{ selectedRow?.damage || '-' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Surveyor:</span>
                        <span class="ml-1 font-semibold">{{ selectedRow?.surveyor || '-' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Insurer:</span>
                        <span class="ml-1 font-semibold">{{ selectedRow?.insurer || '-' }}</span>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 dark:border-gray-800 p-4">
                    <MedicalDataForm
                        ref="modalFormRef"
                        :claim-id="activeMedicalClaimId"
                        :loss-types="lossTypes"
                        :medical-sub-loss-types="medicalSubLossTypes"
                        :medical-main-losses="medicalMainLosses"
                        :initial-loss-type-name="autoLossTypeName"
                        @saved="onModalFormSaved"
                    />
                </div>

                <div v-if="medicalLoading" class="py-8 text-center text-sm text-gray-500">
                    Loading medical data...
                </div>

                <div v-else-if="selectedMedicalRecords.length === 0" class="py-8 text-center text-sm text-gray-500">
                    No medical data found for this claim.
                </div>

                <div v-else class="space-y-6">
                    <div v-if="groupedByPatient && groupedByPatient.length > 0" class="space-y-8">
                        <div v-for="patientGroup in groupedByPatient" :key="patientGroup.key" class="space-y-4">
                            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                                <div class="flex flex-wrap gap-x-24 gap-y-1">
                                    <div class="flex items-baseline gap-1">
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400 uppercase font-bold tracking-wider">Hospital Name:</div>
                                        <div class="font-bold text-gray-900 dark:text-white text-sm leading-tight">{{ patientGroup.hospital_name || '-' }}</div>
                                    </div>
                                    <div class="flex items-baseline gap-1">
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400 uppercase font-bold tracking-wider">Patient Name:</div>
                                        <div class="font-bold text-gray-900 dark:text-white text-sm leading-tight">{{ patientGroup.patient_name || '-' }}</div>
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-2 pl-4 border-l border-gray-200 dark:border-gray-700">
                                    <div class="text-[10px] text-gray-500 dark:text-gray-400 uppercase font-bold tracking-wider">Grand Total:</div>
                                    <div class="font-bold text-gray-900 dark:text-white text-sm leading-tight">{{ formatAmount(patientGroup.grandTotal) }}</div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div v-for="group in patientGroup.headings" :key="group.heading" 
                                    class="p-3 bg-white dark:bg-gray-900/40 rounded-lg border border-gray-100 dark:border-gray-800 shadow-sm hover:shadow-md transition-shadow">
                                    <div class="flex items-center justify-between pb-2 border-b border-gray-50 dark:border-gray-800 mb-3">
                                        <div class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-tight">{{ group.heading }}</div>
                                        <div class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ formatAmount(group.total || 0) }}</div>
                                    </div>
                                    <div class="space-y-2">
                                        <div v-for="item in group.items" :key="item.main + (item.amount || 0)" class="flex justify-between items-center text-[11px] leading-tight">
                                            <div class="text-gray-500 dark:text-gray-400 font-medium">{{ item.main }}</div>
                                            <div class="font-bold text-gray-700 dark:text-gray-200">{{ item.amount ? formatAmount(item.amount) : '-' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-sm text-gray-500">No medical breakdown records found.</div>
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { RefreshCw, HeartPulse } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '../ui/AppButton.vue'
import AppCard from '../ui/AppCard.vue'
import AppTable from '../ui/AppTable.vue'
import AppTeleport from '../ui/AppTeleport.vue'
import MedicalDataForm from '../forms/MedicalDataForm.vue'
import api from '../../lib/axios.js'
import { toast } from 'vue-sonner'

const props = defineProps({
    clientId: {
        type: [String, Number],
        default: null
    }
})

const pageLoading = ref(false)
const processedRows = ref([])
const selectedRow = ref(null)
const selectedClaimId = ref(null)
const selectedMedicalRecords = ref([])
const showMedicalModal = ref(false)
const medicalLoading = ref(false)
const currentPage = ref(1)
const pageSize = ref(10)
const totalRows = ref(0)
const searchTerm = ref('')


const medicalSubLossTypes = ref([])
const medicalMainLosses = ref([])

const lossTypes = ref([])
const existingRecords = ref([])

// auto-filled loss type name to pass down into form
const autoLossTypeName = ref('')

// form refs
const medicalFormRef = ref(null)
const modalFormRef = ref(null)

const processedColumns = [
    { key: 'claim_id', label: 'Claim Id', align: 'center', width: '80px' },
    { key: 'client_name', label: 'Customer Name', align: 'left' },
    { key: 'surveyor', label: 'Surveyor', align: 'left' },
    { key: 'phone', label: 'Phone', align: 'left' },
    { key: 'insurer', label: 'Insurer', align: 'left' },
    { key: 'damage', label: 'Damage', align: 'left' },
    { key: 'forwarded_to', label: 'Forwarded To', align: 'left' },
    { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '180px' },
]

const medicalModalTitle = computed(() => {
    const name = selectedRow.value?.client_name || 'Claim'
    return `${name} - Medical Data`
})

const activeMedicalClaimId = computed(() => props.clientId || selectedClaimId.value)

const normalizeMedicalText = (value) => String(value || '')
    .toLowerCase()
    .replace(/&/g, 'and')
    .replace(/_/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

const breakdownHeadings = computed(() => {
    return (medicalSubLossTypes.value || [])
        .filter(s => String(s.name || '').startsWith('medical_heading_'))
        .sort((a, b) => {
            const numA = parseInt(a.name.split('_').pop() || '0')
            const numB = parseInt(b.name.split('_').pop() || '0')
            return numA - numB
        })
        .map(s => s.display_name || s.name)
})

const ensureLossTypesLoaded = async () => {
    if (lossTypes.value.length) return

    try {
        const { data } = await api.get('/api/damage-types')
        lossTypes.value = data || []
    } catch (err) {
        console.error('Error loading damage types:', err)
    }
}

const ensureMedicalSubsLoaded = async () => {
    if (medicalSubLossTypes.value.length && medicalMainLosses.value.length) return
    try {
        const [s, m] = await Promise.all([
            api.get('/api/medical-sub-loss-types'),
            api.get('/api/medical-main-losses')
        ])
        medicalSubLossTypes.value = s.data || []
        medicalMainLosses.value = m.data || []
    } catch (err) {
        console.error('Error loading medical sub/main losses:', err)
    }
}

const findLossTypeFromDamage = (damageValue) => {
    const normalizedDamage = normalizeMedicalText(damageValue)
    if (!normalizedDamage) return null

    return lossTypes.value.find(type => {
        const display = normalizeMedicalText(type.display_name)
        const name = normalizeMedicalText(type.name)

        if (display === normalizedDamage || name === normalizedDamage) return true
        if (normalizedDamage === 'od and tp') {
            return display === 'od and tp' || name === 'od tp'
        }

        return false
    }) || null
}

const autoFillLossTypeFromRow = async (row) => {
    await ensureLossTypesLoaded()

    const damageValue =
        row?.damage ||
        row?.damage_type?.display_name ||
        row?.damageType?.display_name ||
        row?.damage_type?.name ||
        row?.damageType?.name

    const lossType = findLossTypeFromDamage(damageValue)
    if (!lossType) return

    autoLossTypeName.value = lossType.display_name || lossType.name || ''
}

const getDamageValueFromClientData = (clientData) => {
    const claim = clientData?.claims?.[0] || clientData?.latestClaim || clientData?.latest_claim || null
    return claim?.damage_type?.display_name ||
        claim?.damageType?.display_name ||
        claim?.damage_type?.name ||
        claim?.damageType?.name ||
        claim?.damage ||
        clientData?.damage ||
        null
}

const fetchProcessedReports = async ({ page = currentPage.value, perPage = pageSize.value, search = searchTerm.value } = {}) => {
    pageLoading.value = true
    try {
        const params = { page, per_page: perPage }
        if (search) params.search = search
        const { data } = await api.get('/api/doc/forwarded-reports', { params })

        const payload = data || {}
        processedRows.value = Array.isArray(payload.data) ? payload.data : Array.isArray(payload) ? payload : []
        totalRows.value = Number(payload.total ?? processedRows.value.length)
        currentPage.value = Number(payload.current_page ?? page)
        pageSize.value = Number(payload.per_page ?? perPage)
    } catch (error) {
        console.error('Failed to fetch processed reports:', error)
        toast.error('Failed to fetch processed reports')
    } finally {
        pageLoading.value = false
    }
}

const handlePageChange = ({ page, pageSize: newPageSize }) => {
    currentPage.value = page
    pageSize.value = newPageSize
    void fetchProcessedReports({ page, perPage: newPageSize })
}
const handleSearch = (query) => {
    searchTerm.value = query
    currentPage.value = 1
    void fetchProcessedReports({ page: 1, perPage: pageSize.value, search: query })
}


const resolveClaimId = async (row) => {
    const direct = row?.claim_id || row?.claimId || row?.latest_claim_id
    if (direct) return direct

    const clientId = row?.client_id || row?.id
    if (!clientId) return null

    const { data } = await api.get(`/api/claims/${clientId}`)
    return data?.claims?.[0]?.id || data?.latestClaim?.id || data?.latest_claim?.id || null
}

const openMedicalData = async (row) => {
    selectedRow.value = row
    selectedClaimId.value = null
    selectedMedicalRecords.value = []
    existingRecords.value = []
    autoLossTypeName.value = ''
    showMedicalModal.value = true
    medicalLoading.value = true

    try {
        const claimId = await resolveClaimId(row)
        if (!claimId) {
            toast.error('Claim id not found for this row')
            return
        }

        selectedClaimId.value = claimId
        await ensureMedicalSubsLoaded()
        await autoFillLossTypeFromRow(row)

        if (!autoLossTypeName.value && row?.client_id) {
            const { data: clientData } = await api.get(`/api/claims/${row.client_id}`)
            await autoFillLossTypeFromRow({
                ...row,
                damage: getDamageValueFromClientData(clientData),
            })
        }

        await fetchExistingRecords()
    } catch (error) {
        console.error('Failed to fetch medical data:', error)
        toast.error('Failed to fetch medical data')
    } finally {
        medicalLoading.value = false
    }
}

const fetchExistingRecords = async () => {
    if (!activeMedicalClaimId.value) return

    try {
        const { data } = await api.get(`/api/medical-data/${activeMedicalClaimId.value}`)
        existingRecords.value = data || []
        selectedMedicalRecords.value = data || []
    } catch (error) {
        console.error('Error fetching medical data:', error)
    }
}

const editGroupRecord = async (record) => {
    const formRef = props.clientId ? medicalFormRef.value : modalFormRef.value
    if (formRef) {
        await formRef.loadEditGroup(record, existingRecords.value)
    }
}

const deleteRecord = async (id) => {
    if (!confirm('Are you sure you want to delete this record?')) return
    try {
        await api.delete(`/api/medical-data/${id}`)
        toast.success('Record deleted successfully')
        await fetchExistingRecords()
    } catch (error) {
        console.error('Error deleting record:', error)
        toast.error('Failed to delete record')
    }
}

const onFormSaved = async () => {
    if (!props.clientId && selectedRow.value) {
        await autoFillLossTypeFromRow(selectedRow.value)
    }
    await fetchExistingRecords()
}

const onModalFormSaved = async () => {
    if (selectedRow.value) {
        await autoFillLossTypeFromRow(selectedRow.value)
    }
    await fetchExistingRecords()
}

const parseBreakdown = (bd) => {
    if (!bd) return null
    if (typeof bd === 'object') return bd
    try {
        return JSON.parse(bd)
    } catch {
        return null
    }
}

const groupedByPatient = computed(() => {
    const rows = (selectedMedicalRecords.value && selectedMedicalRecords.value.length > 0) ? selectedMedicalRecords.value : existingRecords.value || []
    const patientMap = new Map()

    const idxOf = (h) => {
        const i = breakdownHeadings.value.findIndex(b => normalizeMedicalText(b) === normalizeMedicalText(h))
        return i >= 0 ? i + 1 : 999
    }

    rows.forEach(r => {
        const hName = r.hospital_name || 'N/A'
        const pName = r.patient_name || 'N/A'
        const pKey = `${hName}|${pName}`

        if (!patientMap.has(pKey)) {
            patientMap.set(pKey, {
                hospital_name: hName,
                patient_name: pName,
                headings: new Map(),
                key: pKey
            })
        }

        const pGroup = patientMap.get(pKey)
        const heading = r.sub_loss_type?.display_name || r.sub_loss_type?.name || null
        if (heading) {
            if (!pGroup.headings.has(heading)) {
                pGroup.headings.set(heading, { heading, index: idxOf(heading), items: [], total: 0 })
            }
            const hGroup = pGroup.headings.get(heading)
            const main = r.main_loss?.display_name || r.main_loss?.name || r.main_loss || '-'
            const amount = (r.amount !== undefined && r.amount !== null) ? Number(r.amount) : null
            hGroup.items.push({ main, amount })
            hGroup.total += (amount || 0)
        }

        const parsed = parseBreakdown(r.breakdown)
        if (parsed) {
            Object.entries(parsed).forEach(([h, amt]) => {
                if (!pGroup.headings.has(h)) {
                    pGroup.headings.set(h, { heading: h, index: idxOf(h), items: [], total: Number(amt || 0) })
                }
            })
        }
    })

    return Array.from(patientMap.values()).map(pg => {
        const headingsArray = Array.from(pg.headings.values()).sort((a, b) => a.index - b.index)
        const grandTotal = headingsArray.reduce((acc, curr) => acc + (curr.total || 0), 0)
        return {
            ...pg,
            headings: headingsArray,
            grandTotal: grandTotal
        }
    })
})

const getDamageLabel = (record) => record.damage_type?.display_name || record.damage_type?.name || record.damageType?.display_name || record.damageType?.name || '-'
const getSubLossLabel = (record) => record.sub_loss_type?.display_name || record.sub_loss_type?.name || record.subLossType?.display_name || record.subLossType?.name || '-'
const getMainLossLabel = (record) => record.main_loss?.display_name || record.main_loss?.name || record.mainLoss?.display_name || record.mainLoss?.name || '-'

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return formatAdDate(dateString)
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

useReloadOnReturn(() => props.clientId || fetchProcessedReports())
onMounted(() => {
    ensureLossTypesLoaded()
    ensureMedicalSubsLoaded()

    if (props.clientId) {
        fetchExistingRecords()
    } else {
        fetchProcessedReports({ page: 1, perPage: 10 })
    }
})
</script>