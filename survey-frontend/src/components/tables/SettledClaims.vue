<template>
    <AppLayout>
        <AppCard title="Settled Claims" subtitle="Only claims with settlement completed">
          <AppTable :columns="columns" :rows="settledRows" :loading="loading" :show-date-filter="false"
    :default-page-size="20" :show-search="true" :search-button="true" :server-side="true" :total-rows="totalRows"
    :onRowClick="selectClient" rowClickExclude="actions" @search="handleSearch" @page-change="handlePageChange">
                <template #actions="{ row }">
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="outline" size="xs" @click.stop="openClaimNote(row)">
                            Claim Note
                        </AppButton>
                        <AppButton variant="outline" color="green" size="xs" @click.stop="openUpload(row)">
                            Signed DV Voucher
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <!-- Claim Note Modal -->
        <AppTeleport v-model="showClaimNoteModal" title="Claim Note" size="lg" @close="closeClaimNoteModal">
            <div class="space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold">{{ selectedClaimNote?.client_name || 'Customer' }}</p>
                        <p class="truncate text-sm text-gray-500">{{ selectedClaimNote?.claim_no || 'No claim number' }}
                        </p>
                    </div>
                    <AppButton variant="outline" size="sm" :loading="claimNoteExporting" @click="downloadClaimNote">
                        Download
                    </AppButton>
                </div>
                <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
                    <ClaimNoteDocument ref="claimNoteRef" :claim-number="selectedClaimNote?.claim_no" />
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { useRoute } from 'vue-router'
import { useRouter } from 'vue-router'
import api from '@/lib/axios'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import ClaimNoteDocument from '@/components/reports/ClaimNoteDocument.vue'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()
const rows = ref([])
const loading = ref(true)
const currentPage = ref(1)
const pageSize = ref(20)
const totalRows = ref(0)
const searchTerm = ref('')

const handleSearch = (query) => {
    searchTerm.value = query
    currentPage.value = 1
    void fetchSettled({ page: 1, perPage: pageSize.value, search: query })
}

const handlePageChange = ({ page, pageSize: newPageSize }) => {
    currentPage.value = page
    pageSize.value = newPageSize
    void fetchSettled({ page, perPage: newPageSize, search: searchTerm.value })
}
const selectedClient = ref(null)

// Claim Note States
const showClaimNoteModal = ref(false)
const selectedClaimNote = ref(null)
const claimNoteRef = ref(null)
const claimNoteExporting = ref(false)

const columns = [
    { key: 'client_id', label: 'Customer ID', align: 'center', width: '80px' },
    { key: 'client_name', label: 'Customer Name', align: 'left' },
    { key: 'surveyor', label: 'Surveyor', align: 'left' },
    { key: 'phone', label: 'Phone', align: 'left' },
    { key: 'insurer', label: 'Insurer', align: 'left' },
    { key: 'damage', label: 'Damage', align: 'left' },
    { key: 'actions', label: 'Actions', align: 'center', sortable: false, width: '260px' },
]

const settledRows = computed(() => rows.value)

const selectClient = row => {
    selectedClient.value = row
}

const openUpload = (row) => {
    const client = row || selectedClient.value
    if (!client) return toast.error('Select a customer first')
    router.push({ path: '/dv-upload', query: { client_id: client.client_id, client_name: client.client_name } })
}

// Claim Note Methods
const openClaimNote = (row) => {
    selectedClaimNote.value = row
    showClaimNoteModal.value = true
}

const closeClaimNoteModal = () => {
    showClaimNoteModal.value = false
    selectedClaimNote.value = null
}

const downloadClaimNote = async () => {
    if (claimNoteExporting.value) return
    claimNoteExporting.value = true
    try {
        await claimNoteRef.value?.exportToPDF?.()
    } finally {
        claimNoteExporting.value = false
    }
}

const fetchSettled = async ({ page = currentPage.value, perPage = pageSize.value, search = searchTerm.value } = {}) => {
    loading.value = true
    try {
        const params = { page, per_page: perPage }
        if (search !== '') params.search = search
        const { data } = await api.get('/api/settled-claims', { params })

        const payload = data || {}
        const clients = Array.isArray(payload.data) ? payload.data : Array.isArray(payload) ? payload : []

        rows.value = clients.flatMap(client =>
            (client.claims || [])
                .filter(claim => claim.status?.claim_settlement === true)
                .map(claim => ({
                    id: claim.id,
                    claim_no: claim.claim_no || 'N/A',
                    client_id: client.id,
                    client_name: client.c_name,
                    surveyor: client.surveyor?.name || 'Not Assigned',
                    phone: client.c_phone,
                    insurer: claim.insurer || '-',
                    damage: claim.damage_type?.display_name
                        || claim.damage_type?.name
                        || ({ 1: 'OD', 2: 'TP', 3: 'OD & TP' }[claim.damage_id] ?? '—'),
                    claim_status: Number(claim.status?.claim_settlement || 0),
                }))
        )

        totalRows.value = Number(payload.total ?? rows.value.length)
        currentPage.value = Number(payload.current_page ?? page)
        pageSize.value = Number(payload.per_page ?? perPage)
        selectedClient.value = rows.value[0] || null
    } catch (e) {
        console.error('Failed to fetch settled claims:', e)
    } finally {
        loading.value = false
    }
}

useReloadOnReturn(() => fetchSettled())
onMounted(fetchSettled)

watch(
    () => route.fullPath,
    () => {
        if (route.path === '/settled-claims') fetchSettled().catch(() => { })
    }
)
</script>
<!-- C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld --console --log-error-verbosity=3 -->