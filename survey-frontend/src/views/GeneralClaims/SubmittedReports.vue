<template>
    <AppLayout>
        <div class="space-y-6">
            <AppCard title="Submitted Reports" :buttons="true">
                <template #buttons>
                    <AppButton variant="primary" size="md" @click="goBack">
                        Back
                    </AppButton>
                </template>

                <template #default>
                    <AppTable :columns="columns" :rows="reports" :loading="loading" sortField="id" sortDirection="asc"
                        :onRowClick="(row) => handleRowClick(row)" rowClickExclude="c_name">

                        <template #c_name="{ value }">
                            <span class="text-indigo-500 text-sm font-semibold">{{ value }}</span>
                        </template>

                        <template #surveyor="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">{{ row.surveyor?.name || '—' }}</span>
                        </template>

                        <template #policy_no="{ row }">
                            <span class="font-mono text-xs">{{ row.policy_details?.[0]?.policy_no || '—' }}</span>
                        </template>

                        <template #claim_no="{ row }">
                            <span class="font-mono text-xs">{{ row.claims?.[0]?.claim_no || row.latestClaim?.claim_no ||
                                row.latest_claim?.claim_no || '—' }}</span>
                        </template>

                        <template #insurer="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">{{ row.claims?.[0]?.insurer ||
                                row.latestClaim?.insurer || row.latest_claim?.insurer || '—' }}</span>
                        </template>

                        <template #damage="{ row }">
                            <span class="text-gray-600 dark:text-gray-400">
                                {{ row.claims?.[0]?.damageType?.display_name ||
                                    row.claims?.[0]?.damage_type?.display_name || row.latestClaim?.damageType?.display_name
                                    || row.latest_claim?.damage_type?.display_name || '—' }}
                            </span>
                        </template>

                        <!-- Action column removed per request -->

                    </AppTable>
                </template>
            </AppCard>
        </div>

        <AppTeleport v-model="showRevertModal" title="Revert Claim" size="md">
            <div class="space-y-4 p-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Please provide a reason for reverting this claim. This will notify the surveyor and move the claim
                    back to
                    pending status.
                </p>
                <div>
                    <label class="block text-sm font-medium mb-1">Reason for Reversion</label>
                    <textarea v-model="revertReason" rows="4"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 p-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500"
                        placeholder="Explain why this claim is being reverted..."></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="showRevertModal = false">Cancel</AppButton>
                    <AppButton variant="primary" :loading="reverting" @click="confirmRevert">Confirm Revert</AppButton>
                </div>
            </div>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRouter, useRoute } from 'vue-router'
import AppLayout from '../../layouts/AppLayout.vue'
import AppButton from '../../components/ui/AppButton.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppTable from '../../components/ui/AppTable.vue'
import AppTeleport from '../../components/ui/AppTeleport.vue'
import api from '../../lib/axios'
import { useAuthStore } from '../../stores/auth'
import { toast } from 'vue-sonner'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const reports = ref([])
const loading = ref(true)
const showRevertModal = ref(false)
const revertReason = ref('')
const reverting = ref(false)
const selectedRow = ref(null)

const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isFromApprovedReport = computed(() => route.query.source === 'approved-report')
const reportType = computed(() => route.query.type || '')

const goBack = () => {
    if (isFromApprovedReport.value) {
        router.push('/claim-note?source=approved-report')
    } else {
        router.back()
    }
}

const columns = [
    { key: 'id', label: 'Customer Id', sortable: true },
    { key: 'c_name', label: 'Customer Name', sortable: false },
    { key: 'surveyor', label: 'Surveyor', sortable: false },
    { key: 'policy_no', label: 'Policy No', sortable: false },
    { key: 'claim_no', label: 'Claim No', sortable: false },
    { key: 'c_phone', label: 'Phone', sortable: false },
    { key: 'insurer', label: 'Insurer', sortable: false },
    { key: 'damage', label: 'Damage', sortable: false },
]


const handleRowClick = (row) => {
    // Prevent opening report if claim is marked submitted in status or via report_submitted flag
    const claim = row.claims?.[0] || row.latestClaim
    const status = claim?.status || {}
    const submittedFlag = status?.submitted === 1 || status?.report_submitted || row.report_submitted
    if (submittedFlag && !isSuperAdmin.value) {
        toast.error('This report is submitted and cannot be opened.')
        return
    }
    router.push('/report/' + row.id)
}

const fetchReports = async () => {
    loading.value = true
    try {
        // When coming from approved report tab, exclude forwarded claims
        const params = {
            ...(isFromApprovedReport.value ? { exclude_forwarded: true } : {}),
            ...(reportType.value ? { type: reportType.value } : {}),
        }
        const { data } = await api.get('/api/get-submitted-reports', { params })
        reports.value = data
    } catch (e) {
        console.error('Failed to fetch submitted reports:', e)
        toast.error('Failed to fetch submitted reports')
    } finally {
        loading.value = false
    }
}


const confirmRevert = async () => {
    if (!revertReason.value.trim()) {
        toast.warning('Please provide a reason for reversion')
        return
    }

    reverting.value = true
    try {
        const claimId = selectedRow.value.claims?.[0]?.id || selectedRow.value.latestClaim?.id || selectedRow.value.latest_claim?.id
        if (!claimId) throw new Error('No claim ID found')

        await api.post(`/api/claims/${claimId}/revert`, {
            reason: revertReason.value
        })

        toast.success('Claim reverted successfully')
        showRevertModal.value = false
        fetchReports()
    } catch (e) {
        console.error('Failed to revert claim:', e)
        toast.error('Failed to revert claim')
    } finally {
        reverting.value = false
    }
}

onMounted(fetchReports)

watch(
    () => [route.query.type, route.query.source],
    () => {
        fetchReports()
    }
)
</script>
