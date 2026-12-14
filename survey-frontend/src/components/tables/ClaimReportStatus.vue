<template>
    <AppLayout>
        <AppCard title="Report Status" subtitle="Pending claims only">
            <AppTable :columns="columns" :rows="rows" :show-search="true" :show-date-filter="false" :paginate="true"
                :default-page-size="20" :scroll="false">
                <template #action="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <AppButton variant="outline" size="sm" color="green" title="Status" @click="openDetail(row)">
                            Status
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <AppTeleport v-model="showDetail" title="Claim Status Detail" size="lg">
            <div v-if="detail" class="space-y-6 p-2">
               

                <div v-for="report in detail.reports" :key="report.id" class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                    <p class="mb-3 text-sm font-semibold">{{ formatDate(report.report_date) }}</p>
                    <div class="grid gap-4 md:grid-cols-[1fr_220px]">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-xs text-gray-500">Report Title</p>
                                <p class="font-medium">{{ report.title || '—' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Report Date</p>
                                <p class="font-medium">{{ formatDate(report.report_date) }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <p class="text-xs text-gray-500">Remarks</p>
                                <p class="font-medium whitespace-pre-line">{{ report.remarks || '—' }}</p>
                            </div>
                        </div>
                        <div v-if="report.photos?.length" class="grid gap-2">
                            <button v-for="(photo, i) in report.photos" :key="i" type="button"
                                @click="openPhoto(photo)"
                                class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                                <img :src="photo"
                                    class="h-24 w-full object-cover transition-transform hover:scale-105" />
                            </button>
                        </div>
                    </div>
                </div>
                <p v-if="!detail.reports?.length" class="text-sm text-gray-500">No status report found.</p>
            </div>
        </AppTeleport>

        <AppTeleport v-model="showPhoto" title="Photo Preview" size="lg">
            <img v-if="photoUrl" :src="photoUrl" class="w-full rounded-xl object-contain" />
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const rows = ref([])
const showDetail = ref(false)
const showPhoto = ref(false)
const photoUrl = ref('')
const detail = ref(null)
const route = useRoute()
const columns = [
    { key: 'sn', label: 'S.N', align: 'center', sortable: false, width: '70px' },
    { key: 'client_name', label: 'Customer Name' },
    { key: 'phone', label: 'Phone' },
    { key: 'policy_no', label: 'Policy No.' },
    { key: 'vehicle_no', label: 'Vehicle No.' },
    { key: 'damage', label: 'Damage' },
    { key: 'action', label: 'Action', align: 'center', sortable: false, width: '180px' },
]

const formatDate = v => v ? new Date(v).toISOString().split('T')[0] : '—'

const autoOpenFromQuery = async () => {
    const claimId = route.query.claim_id
    if (!claimId) return
    const row = rows.value.find(r => String(r.claim_id) === String(claimId))
    if (row) await openDetail(row)
}

const fetchRows = async () => {
    const { data } = await api.get('/api/claim-report-status')
    rows.value = data
    await autoOpenFromQuery()
}

const openDetail = async (row) => {
    if (!row?.claim_id) return
    const { data } = await api.get(`/api/claim-report-status/${row.claim_id}`)
    detail.value = data
    showDetail.value = true
}

const openPhoto = (url) => {
    photoUrl.value = url
    showPhoto.value = true
}

onMounted(fetchRows)

watch(() => route.query.claim_id, () => {
    if (rows.value.length) autoOpenFromQuery()
})
</script>
