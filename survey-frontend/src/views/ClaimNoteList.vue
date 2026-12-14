<template>
  <AppLayout>
    <AppCard :title="cardTitle" :subtitle="cardSubtitle" :buttons="true">
      <template v-if="canCreateClaim || canExportClaim" #buttons>
        <AppButton variant="primary" size="md" @click="goToSettled">
          {{ isFromApprovedReport ? 'Forwarded To Accountant' : 'Settled Cases' }}
        </AppButton>
        <AppButton v-if="canExportClaim" variant="secondary" size="md" @click="handleExport">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
            />
          </svg>
          Export
        </AppButton>
      </template>

      <div class="p-2 md:p-2 space-y-2">
        <div
          v-if="error"
          class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
          {{ error }}
        </div>
   <AppTable
    :columns="columns"
    :rows="formattedRows"
    :loading="loading"
    :scroll="false"
    :show-search="true"
    :search-button="true"
    :server-side="true"
    :total-rows="totalRows"
    :default-page-size="10"
    sort-field="__order"
    sort-direction="asc"
    :rowClass="getRowClass"
    @search="handleSearch"
    @page-change="handlePageChange"
  >
          <template #policy_no="{ row }">
            <span class="font-mono text-xs">{{ row.policy_no || '—' }}</span>
          </template>

          <template #claim_no="{ row }">
            <span class="font-mono text-xs">{{ row.claim_no || '—' }}</span>
          </template>

          <template #insured_name="{ row }">
            <div class="leading-tight">
              <span class="font-semibold">{{ row.insured_name }}</span>
              <!-- <button
                v-if="shouldShowFlaggedReportButton(row)"
                type="button"
                class="block text-left text-xs text-orange-600 underline mt-0.5"
                @click.stop="openFlaggedReport(row)"
              >
                Flagged Report
              </button> -->
            </div>
          </template>

          <template #reg_date="{ row }">
            <span class="text-xs">{{ formatDate(row.reg_date) }}</span>
          </template>

          <template #est_loss="{ row }">
            <span class="font-medium">{{ formatCurrency(row.est_loss) }}</span>
          </template>

          <template #damage="{ row }">
            <span class="text-xs">{{ row.damage }}</span>
          </template>

          <template #actions="{ row }">
            <AppButton
              v-if="canDownloadDv"
              variant="outline"
              size="xs"
              @click="openDvVoucher(row)"
              class="mr-2"
            >
              Download DV
            </AppButton>
            <AppButton
              v-if="canViewClaimNote"
              variant="outline"
              size="xs"
              @click="openClaimNote(row)"
              class="mr-2"
            >
              Claim Note
            </AppButton>
            <AppButton
              v-if="canViewSignedDv"
              variant="outline"
              color="green"
              size="xs"
              @click="openSignedDv(row)"
              class="mr-2"
            >
              Signed DV
            </AppButton>
            <AppButton
              v-if="isFromApprovedReport && canForwardToFinance"
              variant="outline"
              color="indigo"
              size="xs"
              @click="forwardToFinance(row)"
            >
              Forward to Finance
            </AppButton>
          </template>
        </AppTable>
      </div>
    </AppCard>

    <!-- Register Claim Modal -->
    <AppTeleport v-model="showRegistrationModal" title="Register a New Claim" size="lg">
      <div class="relative overflow-x-hidden">
        <RegistrationForm
          ref="registrationFormRef"
          :initial-data="registrationFormData"
          :insurer="registrationInsurer"
         
          :loading="registrationSaving"
          @submit="saveRegistration"
          @cancel="showRegistrationModal = false"
          @update:form-data="registrationFormData = $event"
        />
      </div>
    </AppTeleport>

    <AppTeleport v-model="showSignedDvModal" title="Signed DV Voucher" size="lg">
      <div class="space-y-4 sm:space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div class="min-w-0">
            <p class="truncate text-base font-semibold">{{ signedDvClientName || 'Customer' }}</p>
            <p class="truncate text-sm text-gray-500">
              {{ signedDvFileName || 'No PDF uploaded yet' }}
            </p>
          </div>
          <AppButton v-if="signedDvUrl" variant="outline" size="sm" @click="downloadSignedDv"
            >Download
          </AppButton>
        </div>
        <div v-if="signedDvLoading" class="py-12 text-center">
          <Loader2 class="mx-auto h-6 w-6 animate-spin text-purple-500" />
        </div>
        <div
          v-else-if="signedDvUrl"
          class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800"
        >
          <iframe :src="signedDvUrl" class="h-[72vh] w-full bg-white" />
        </div>
        <div v-else class="grid gap-4 lg:grid-cols-[0.9fr_1.1fr]">
          <div
            class="space-y-4 rounded-2xl border border-dashed border-blue-200 bg-blue-50/60 p-4 sm:p-5 dark:border-blue-900/50 dark:bg-blue-950/20"
          >
            <AppInput
              type="file"
              accept="application/pdf"
              label="Signed DV PDF"
              hint="PDF only, max 10MB."
              @change="onSignedDvFileChange"
            />
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
              <AppButton
                class="w-full sm:w-auto"
                :loading="signedDvSaving"
                :disabled="!signedDvFile"
                @click="uploadSignedDv"
              >
                Upload PDF
              </AppButton>
              <p
                v-if="signedDvFile"
                class="w-full rounded-xl bg-white px-3 py-2 text-sm text-gray-700 ring-1 ring-gray-200 dark:bg-gray-900 dark:text-gray-200 dark:ring-gray-800"
              >
                {{ signedDvFile.name }}
              </p>
            </div>
          </div>
          <div
            class="flex min-h-[280px] items-center justify-center rounded-2xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 sm:min-h-[420px]"
          >
            No PDF uploaded yet.
          </div>
        </div>
      </div>
    </AppTeleport>

    <AppTeleport
      v-model="showClaimNoteModal"
      title="Claim Note"
      size="lg"
      @close="closeClaimNoteModal"
    >
      <template #header-actions>
        <AppButton
          variant="primary"
          size="sm"
          :loading="claimNoteExporting"
          @click="downloadClaimNote"
        >
          Download
        </AppButton>
      </template>

      <div class="space-y-2">
        <ClaimNoteDocument
          ref="claimNoteRef"
          :claim-id="selectedClaimNote?.id"
          :claim-number="selectedClaimNote?.claim_no || 'CLM-000035'"
        />
      </div>
    </AppTeleport>

    <AppTeleport v-model="showFlaggedReport" title="Flagged Report" size="md">
      <div class="space-y-3">
        <div class="text-sm font-semibold text-gray-900 dark:text-white">
          {{ flaggedReportClientName || 'Customer' }}
        </div>
        <div v-if="flaggedReportReasons.length" class="space-y-2">
          <div
            v-for="reason in flaggedReportReasons"
            :key="reason.title"
            class="rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-800 dark:border-orange-900/60 dark:bg-orange-950/30 dark:text-orange-100"
          >
            <div class="font-semibold">{{ reason.title }}</div>
            <div class="mt-1 whitespace-pre-wrap">{{ reason.text }}</div>
          </div>
        </div>
        <div v-else class="text-sm text-gray-700 dark:text-gray-200">
          No flag reason found.
        </div>
        <div v-if="flaggedReportClaims.length" class="flex justify-start pt-1">
          <AppButton variant="outline" color="green" size="sm" @click="openFlaggedClaimsPopup">
            Check Claims
          </AppButton>
        </div>
        <div class="flex justify-end pt-2">
          <AppButton variant="secondary" @click="showFlaggedReport = false">Close</AppButton>
        </div>
      </div>
    </AppTeleport>

    <AppTeleport
      v-model="showFlaggedClaimsPopup"
      :title="flaggedClaimsPopupTitle"
      size="xl"
      @close="closeFlaggedClaimsPopup"
    >
      <div class="space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Claims</div>
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ selectedFlaggedClaims.length }}</div>
          </div>
          <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Claimed</div>
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedFlaggedClaimTotals.claimed) }}</div>
          </div>
          <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs uppercase text-slate-500 dark:text-slate-400">Total Assigned</div>
            <div class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">{{ formatAmount(selectedFlaggedClaimTotals.assigned) }}</div>
          </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
          <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-gray-800 dark:text-slate-300">
              <tr>
                <th class="px-4 py-3">Claim No</th>
                <th class="px-4 py-3">Policy No</th>
                <th class="px-4 py-3">Incident Date</th>
                <th class="px-4 py-3 text-right">Total Claimed</th>
                <th class="px-4 py-3 text-right">Total Assigned</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-900">
              <tr v-for="claim in selectedFlaggedClaims" :key="claim.claim_id || claim.id || claim.claim_no">
                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.claim_no }}</td>
                <td class="px-4 py-3 font-mono text-xs text-slate-900 dark:text-slate-100">{{ claim.policy_no || '-' }}</td>
                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ formatDate(claim.incident_date) }}</td>
                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmount(claim.claimed_amount) }}</td>
                <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">{{ formatAmount(claim.assigned_amount) }}</td>
              </tr>
              <tr v-if="!selectedFlaggedClaims.length">
                <td class="px-4 py-6 text-center text-slate-500 dark:text-slate-400" colspan="5">No claims found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </AppTeleport>
    <!-- Forward Modal -->
    <AppTeleport
      v-model="showForwardModal"
      title="Forward to Finance"
      size="md"
      @close="closeForwardModal"
    >
      <Forward
        ref="forwardFormRef"
        :claimId="selectedClaimForForward?.id"
        preSelectedRole="finance"
        @submit="submitForwardForm"
        @cancel="closeForwardModal"
      />
    </AppTeleport>

    <!-- ── Download DV Voucher Modal ── -->
    <AppTeleport v-model="showDvVoucher" title="Discharge Voucher" size="lg" @close="resetDvData">
      <div v-if="dvLoading" class="flex min-h-[320px] items-center justify-center">
        <div class="flex items-center gap-3 text-gray-600 dark:text-gray-300">
          <Loader2 class="h-5 w-5 animate-spin" />
          <span>Loading DV data...</span>
        </div>
      </div>
      <DvReport
        v-else-if="dvClaim && dvBank && dvAuthority"
        :claim="dvClaim"
        :bank="dvBank"
        :authority="dvAuthority"
        :clientId="dvClientId"
        @dv-sent="fetchClients"
      />
      <div v-else class="flex min-h-[320px] items-center justify-center text-sm text-gray-500">
        No DV data available.
      </div>
    </AppTeleport>
  </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted, watch } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import { hasRole } from '@/lib/permissions'
import { Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useRouter, useRoute } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import ClaimNoteDocument from '@/components/reports/ClaimNoteDocument.vue'
import DvReport from '@/components/reports/DvReport.vue'
import api from '@/lib/axios'
import RegistrationForm from '@/components/forms/RegistrationForm.vue'
import Forward from '@/components/forms/Forward.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const loading = ref(false)
const error = ref('')
const clients = ref([])
// When viewing Claim Note page, we may show processed reports data mapped into the same table format
const processedRows = ref([])


// ─── Permissions ──────────────────────────────────────────────────────────────
const isFinanceUser = computed(() => hasRole(auth.user, 'finance'))
const isAccountantUser = computed(() => hasRole(auth.user, 'accountant'))
// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const canCreateClaim = computed(
  () => auth.user?.permissions?.includes('create claim') || isSuperAdmin.value,
)
const canExportClaim = computed(
  () => auth.user?.permissions?.includes('export claim') || isSuperAdmin.value,
)

const canForwardToFinance = computed(
  () => auth.user?.permissions?.includes('forward to finance') || isSuperAdmin.value,
)
const canViewSignedDv = computed(
  () =>
    auth.user?.permissions?.includes('view signed dv') ||
    auth.user?.permissions?.includes('upload discharge voucher') ||
    isSuperAdmin.value,
)
const canViewClaimNote = computed(
  () => auth.user?.permissions?.includes('view claim note') || isSuperAdmin.value,
)
const canDownloadDv = computed(
  () => auth.user?.permissions?.includes('download discharge voucher') || isSuperAdmin.value,
)

// ─── Source Detection ─────────────────────────────────────────────────────────────
const isFromApprovedReport = computed(() => route.query.source === 'approved-report')
const cardTitle = computed(() =>
  isFromApprovedReport.value ? 'Approved Cases' : 'Claimed note cases',
)
const cardSubtitle = computed(() =>
  isFromApprovedReport.value ? 'List of all approved cases' : 'List of all claimed note cases',
)

// ─── Register Claim ───────────────────────────────────────────────────────────
const showRegistrationModal = ref(false)
const showSignedDvModal = ref(false)
const showClaimNoteModal = ref(false)
const showForwardModal = ref(false)
const showDvVoucher = ref(false)
const showFlaggedReport = ref(false)
const showFlaggedClaimsPopup = ref(false)
const registrationFormRef = ref(null)
const claimNoteRef = ref(null)
const forwardFormRef = ref(null)
const registrationSaving = ref(false)
const signedDvLoading = ref(false)
const signedDvSaving = ref(false)
const claimNoteExporting = ref(false)
const signedDvClientId = ref('')
const signedDvClientName = ref('')
const signedDvUrl = ref('')
const signedDvFileName = ref('')
const signedDvFile = ref(null)
const selectedClaimNote = ref(null)
const flaggedReportClientName = ref('')
const flaggedReportReasons = ref([])
const flaggedReportClaims = ref([])
const selectedFlaggedClaims = ref([])
const selectedFlaggedClaimsTitle = ref('')
const registrationInsurer = ref('')
const registrationReasonOptions = ref([])
const registrationFormData = ref({
  client_name: '',
  address: '',
  phone: '',
  email: '',
  insurer: '',
  damage: '',
  estimated_loss: '',
  policy_number: '',
  remarks: '',
  select_reason: '',
  surveyor: '',
  files: [],
})
const selectedClaimForForward = ref(null)

// ── DV Voucher refs ──
const dvClaim = ref(null)
const dvBank = ref(null)
const dvAuthority = ref(null)
const dvClientId = ref(null)
const dvLoading = ref(false)
const dvRequestId = ref(0)
const policyFlagDetailsByClaimId = ref(new Map())
const policyFlagDetailsByPolicyNo = ref(new Map())
const multipleFlagDetailsByClaimId = ref(new Map())
const multipleFlagDetailsByClientId = ref(new Map())
const multipleFlagDetailsByPolicyNo = ref(new Map())

const resetDvData = () => {
  dvRequestId.value += 1
  dvLoading.value = false
  dvClientId.value = null
  dvClaim.value = null
  dvBank.value = null
  dvAuthority.value = null
}

const fetchDvData = async (clientId) => {
  const { data } = await api.get(`/api/dv-voucher/${clientId}`)
  return data
}

const openDvVoucher = async (row) => {
  if (!row?.id) {
    toast.error('Claim ID not found')
    return
  }

  dvClientId.value = row.id
  dvClaim.value = null
  dvBank.value = null
  dvAuthority.value = null
  showDvVoucher.value = true
  dvLoading.value = true
  const requestId = ++dvRequestId.value

  try {
    const data = await fetchDvData(row.id)
    if (requestId !== dvRequestId.value) return
    dvClaim.value = data.claim || null
    dvBank.value = data.bank || null
    dvAuthority.value = data.authority || null
  } catch (error) {
    if (requestId !== dvRequestId.value) return
    const errorMsg = error.response?.status === 404
      ? 'DV data not found'
      : error.response?.data?.message || 'Failed to load DV data'
    toast.error(errorMsg)
    showDvVoucher.value = false
    resetDvData()
  } finally {
    if (requestId === dvRequestId.value) {
      dvLoading.value = false
    }
  }
}


const fetchFlagData = async () => {
  try {
    const pResp = await api.get('/api/fraud/policy-level', { params: { per_page: 1000 } })
    const pData = pResp?.data?.data || pResp?.data || []
    const pByClaimId = new Map()
    const pByPolicyNo = new Map()

    if (Array.isArray(pData)) {
      pData.forEach((item) => {
        const claimId = item.claim_id || item.id || item.claim?.id || null
        if (claimId) pByClaimId.set(String(claimId), item)
        if (item.policy_no) pByPolicyNo.set(String(item.policy_no), item)
      })
    }

    policyFlagDetailsByClaimId.value = pByClaimId
    policyFlagDetailsByPolicyNo.value = pByPolicyNo

    const mResp = await api.get('/api/fraud/multiple-claims', { params: { per_page: 1000 } })
    const mData = mResp?.data?.data || mResp?.data || []
    const mByClaimId = new Map()
    const mByClientId = new Map()
    const mByPolicyNo = new Map()

    if (Array.isArray(mData)) {
      mData.forEach((item) => {
        if (item.client_id) mByClientId.set(String(item.client_id), item)
        if (item.policy_no) mByPolicyNo.set(String(item.policy_no), item)
        if (Array.isArray(item.claims)) {
          item.claims.forEach((claim) => {
            const claimId = claim.claim_id || claim.id || null
            if (claimId) mByClaimId.set(String(claimId), item)
            if (claim.policy_no) mByPolicyNo.set(String(claim.policy_no), item)
          })
        }
      })
    }

    multipleFlagDetailsByClaimId.value = mByClaimId
    multipleFlagDetailsByClientId.value = mByClientId
    multipleFlagDetailsByPolicyNo.value = mByPolicyNo
  } catch (e) {
    console.warn('Failed to load fraud flag data', e)
  }
}





const getRowClass = (row) => {
  if (row?.__unviewed_approved_report) {
    return 'bg-amber-100 dark:bg-amber-900/30 hover:bg-amber-200/60 dark:hover:bg-amber-900/50'
  }
  if (row?.__unviewed_forwarded_report) {
    return 'bg-emerald-100 dark:bg-emerald-900/30 hover:bg-emerald-200/60 dark:hover:bg-emerald-900/50'
  }
  return ''
}



const flaggedClaimsPopupTitle = computed(() => selectedFlaggedClaimsTitle.value || 'Claim Details')
const selectedFlaggedClaimTotals = computed(() => ({
  claimed: selectedFlaggedClaims.value.reduce((sum, item) => sum + Number(item.claimed_amount || 0), 0),
  assigned: selectedFlaggedClaims.value.reduce((sum, item) => sum + Number(item.assigned_amount || 0), 0),
}))


const openFlaggedClaimsPopup = () => {
  selectedFlaggedClaims.value = flaggedReportClaims.value
  showFlaggedClaimsPopup.value = true
}

const closeFlaggedClaimsPopup = () => {
  showFlaggedClaimsPopup.value = false
  selectedFlaggedClaims.value = []
}

const goToSettled = () => {
  if (isFromApprovedReport.value) {
    router.push('/forwarded-cases')
  } else {
    router.push('/settled-claims')
  }
}

const saveRegistration = async () => {
  if (registrationSaving.value) return
  registrationSaving.value = true
  try {
    const form = new FormData()
    const data = registrationFormRef.value.localForm
    Object.entries(data).forEach(([key, val]) => {
      if (key !== 'files') form.append(key, val ?? '')
    })
    data.files?.forEach((file) => form.append('files[]', file))

    await api.post('/api/registration', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    toast.success('Registration created successfully.')
    showRegistrationModal.value = false
    await fetchClients()
  } catch (e) {
    if (e.response?.data?.errors) {
      registrationFormRef.value?.setErrors(e.response.data.errors)
    } else {
      toast.error(e.response?.data?.message ?? 'Something went wrong.')
    }
  } finally {
    registrationSaving.value = false
  }
}

// ─── Table columns ────────────────────────────────────────────────────────────
const columns = [
  { key: 'policy_no', label: 'Policy No', align: 'left', width: '150px' },
  { key: 'claim_no', label: 'Claim No', align: 'left', width: '150px' },
  { key: 'insured_name', label: 'Insured Name', align: 'left', width: '200px' },
  { key: 'reg_date', label: 'Reg Date', align: 'left', width: '130px' },
  { key: 'est_loss', label: 'Est Loss', align: 'right', width: '120px' },
  { key: 'c_address', label: 'Address', align: 'left', width: '180px' },
  { key: 'c_phone', label: 'Phone', align: 'left', width: '130px' },
  { key: 'damage', label: 'Damage', align: 'center', width: '100px' },
  { key: 'actions', label: 'Actions', align: 'center', width: '180px', sortable: false },
]

// ─── Formatted rows ───────────────────────────────────────────────────────────
const useProcessedReports = computed(() => route.path === '/claim-note' && !isFromApprovedReport.value)

const formattedRows = computed(() => {
  // If viewing Claim Note tab and we fetched processed report rows, map them into the same format
  if (useProcessedReports.value && processedRows.value && processedRows.value.length) {
    return (Array.isArray(processedRows.value) ? processedRows.value : []).map((e, idx) => ({
      __order: idx,
      __unviewed_forwarded_report: !!e.__unviewed_forwarded_report,
      id: e.claim_id || e.id || null,
      client_id: e.client_id || e.clientId || null,
      client_data: {
        id: e.client_id || e.clientId || null,
        c_name: e.client_name || e.clientName || '',
        c_address: e.c_address || e.address || '',
        c_phone: e.phone || e.c_phone || '',
      },
      claim_data: {
        id: e.claim_id || e.id || null,
        claim_no: e.claim_no || e.claimNo || '',
        status: e.claim_status_detail || e.status || {},
      },
      policy_no: e.policy_no || 'N/A',
      claim_no: e.claim_no || e.claimNo || 'N/A',
      insured_name: e.client_name || e.insured_name || 'N/A',
      reg_date: e.reg_date || e.created_at || null,
      est_loss: e.total_assessed || e.estimated_loss || null,
      c_address: e.c_address || e.address || '',
      c_phone: e.phone || e.c_phone || '',
      damage: e.damage || '—',
      withdraw: false,
    }))
  }

  const rows = []
  let order = 0
  clients.value.forEach((client) => {
    if (!client.claims?.length) return
    client.claims.forEach((claim) => {
      if (
        isFromApprovedReport.value &&
        !(claim?.status?.claim_approved === 1 || claim?.status?.claim_approved === true)
      ) {
        return
      }
      const matchedPolicy = claim.policy_detail_id
        ? (client.policy_details ?? []).find((p) => p.id === claim.policy_detail_id)
        : (client.policy_details ?? [])[0]

      rows.push({
        __order: order++,
        __unviewed_approved_report: !!claim.__unviewed_approved_report,
        __unviewed_forwarded_report: !!claim.__unviewed_forwarded_report,
        id: claim.id,
        client_id: client.id,
        client_data: client,
        claim_data: claim,
        policy_no: matchedPolicy?.policy_no || 'N/A',
        claim_no: claim.claim_no || 'N/A',
        insured_name: client.c_name,
        reg_date: claim.created_at,
        est_loss: claim.estimated_loss,
        c_address: client.c_address,
        c_phone: client.c_phone,
        damage:
          claim.damageType?.display_name ||
          claim.damage_type?.display_name ||
          claim.damage_type?.name ||
          ({ 1: 'OD', 2: 'TP', 3: 'OD & TP' }[claim.damage_id] ?? '—'),
        withdraw: claim.withdraw ?? false,
      })
    })
  })
  return rows
})

// ─── Navigation ───────────────────────────────────────────────────────────────
const openClaimNote = async (row) => {
  // Mark approved report as viewed when opening claim note
  if (isFromApprovedReport.value && row?.__unviewed_approved_report) {
    row.__unviewed_approved_report = false
    try {
      await api.post(`/api/notifications/reports/${row.id}/viewed`)
    } catch {
      // Silently fail - the local flag is already cleared
    }
  }
  // Mark forwarded report as viewed when opening claim note
  if (!isFromApprovedReport.value && row?.__unviewed_forwarded_report) {
    row.__unviewed_forwarded_report = false
    try {
      await api.post(`/api/notifications/reports/${row.id}/viewed`)
    } catch {
      // Silently fail - the local flag is already cleared
    }
  }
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

const forwardToFinance = async (row) => {
  if (!row?.id) {
    toast.error('Claim ID not found')
    return
  }

  try {
    const { data } = await api.get(`/api/dv-voucher/${row.id}`)
    const signedDvUploaded = data.document?.file_url
    const dvSentToClient = row.claim_data?.status?.dv_sent_to_client === true

    if (signedDvUploaded && dvSentToClient) {
      selectedClaimForForward.value = row
      showForwardModal.value = true
    } else if (!signedDvUploaded && !dvSentToClient) {
      toast.error('Download DV and upload signed DV before forwarding to finance')
    } else if (!signedDvUploaded) {
      toast.error('Upload signed DV first before forwarding to finance')
    } else if (!dvSentToClient) {
      toast.error('Download DV and send to customer before forwarding to finance')
    }
  } catch {
    toast.error('Failed to verify DV status')
  }
}


const closeForwardModal = () => {
  showForwardModal.value = false
  if (forwardFormRef.value) {
    forwardFormRef.value.resetForm()
  }
  selectedClaimForForward.value = null
}

const submitForwardForm = async (forwardData) => {
  try {
    const claimId = selectedClaimForForward.value?.id
    const clientId = selectedClaimForForward.value?.client_id
    if (!claimId) {
      toast.error('Claim ID is missing')
      return
    }

    const response = await api.post(`/api/claims/${claimId}/forward`, forwardData)

    if (response.data.success) {
      toast.success('Report forwarded to finance successfully')

      if (clientId) {
        const clientIndex = clients.value.findIndex((c) => String(c.id) === String(clientId))
        if (clientIndex !== -1) {
          const claimIndex = (clients.value[clientIndex].claims ?? []).findIndex(
            (c) => String(c.id) === String(claimId),
          )
          if (claimIndex !== -1) {
            clients.value[clientIndex].claims.splice(claimIndex, 1)
          }
          if (!(clients.value[clientIndex].claims ?? []).length) {
            clients.value.splice(clientIndex, 1)
          }
        }
      }
      closeForwardModal()
    } else {
      toast.error(response.data.message || 'Failed to forward report')
    }
  } catch (error) {
    console.error('Error forwarding report:', error)
    toast.error(error.response?.data?.message || 'Failed to forward report')
    if (forwardFormRef.value) {
      forwardFormRef.value.setSubmitError(error.response?.data?.message || 'An error occurred')
    }
  }
}

const openSignedDv = async (row) => {
  if (!row?.id) {
    toast.error('Claim ID not found')
    return
  }

  signedDvClientId.value = row.id
  signedDvClientName.value = row.insured_name
  signedDvUrl.value = ''
  signedDvFileName.value = ''
  signedDvFile.value = null
  showSignedDvModal.value = true
  signedDvLoading.value = true
  
  try {
    const { data } = await api.get(`/api/dv-voucher/${row.id}`)
    signedDvUrl.value = data.document?.file_url || ''
    signedDvFileName.value = data.document?.original_name || ''
  } catch (e) {
    const errorMsg = e.response?.status === 404
      ? 'No signed DV uploaded yet'
      : e.response?.data?.message || 'Failed to load signed DV'
    toast.error(errorMsg)
  } finally {
    signedDvLoading.value = false
  }
}
const onSignedDvFileChange = (e) => {
  signedDvFile.value = e.target.files?.[0] || null
}

const uploadSignedDv = async () => {
  if (!signedDvFile.value) return
  if (!signedDvClientId.value) {
    toast.error('Claim ID not found')
    return
  }

  signedDvSaving.value = true
  try {
    const form = new FormData()
    form.append('pdf', signedDvFile.value)
    const { data } = await api.post(`/api/dv-voucher/${signedDvClientId.value}`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    signedDvUrl.value = data.document?.file_url || ''
    signedDvFileName.value = data.document?.original_name || ''
    signedDvFile.value = null
    toast.success('PDF uploaded')
  } catch (e) {
    const errorMsg = e.response?.data?.message || 'Upload failed'
    toast.error(errorMsg)
  } finally {
    signedDvSaving.value = false
  }
}

const downloadSignedDv = () => {
  if (!signedDvUrl.value) return
  window.open(signedDvUrl.value, '_blank')
}

// ─── Formatters ───────────────────────────────────────────────────────────────
const formatDate = (date) => {
  if (!date) return '—'
  return formatAdDate(date)
}

const formatCurrency = (amount) => {
  if (!amount) return '—'
  return new Intl.NumberFormat('en-NP', { style: 'currency', currency: 'NPR' }).format(amount)
}

const formatAmount = (value) =>
  Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

// ─── Data fetching ────────────────────────────────────────────────────────────
const currentPage = ref(1)
const pageSize = ref(10)
const totalRows = ref(0)
const searchTerm = ref('')

const fetchClients = async ({ page = currentPage.value, perPage = pageSize.value, search = searchTerm.value } = {}) => {
    loading.value = true
    error.value = ''
    try {
        if (route.path === '/claim-note' && !isFromApprovedReport.value) {
            const { data } = await api.get('/api/doc/forwarded-reports', { params: { per_page: 500 } })
            processedRows.value = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : []
            clients.value = []
        } else {
            const url = isFromApprovedReport.value ? '/api/approved-claims' : '/api/claims'
            const params = {
                ...(isFromApprovedReport.value && { exclude_finance_forwarded: true }),
                page,
                per_page: perPage,
            }
            if (search !== '') params.search = search
            const { data } = await api.get(url, { params })
            
            const payload = data || {}
            clients.value = Array.isArray(payload.data) ? payload.data : Array.isArray(payload) ? payload : []
            totalRows.value = Number(payload.total ?? clients.value.length)
            currentPage.value = Number(payload.current_page ?? page)
            pageSize.value = Number(payload.per_page ?? perPage)
            processedRows.value = []
        }
        await fetchFlagData()
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to load registered cases'
        toast.error(error.value)
    } finally {
        loading.value = false
    }
}

const handleSearch = (query) => {
    searchTerm.value = query
    currentPage.value = 1
    void fetchClients({ page: 1, perPage: pageSize.value, search: query })
}

const handlePageChange = ({ page, pageSize: newPageSize }) => {
    currentPage.value = page
    pageSize.value = newPageSize
    void fetchClients({ page, perPage: newPageSize, search: searchTerm.value })
}

// ─── Export ───────────────────────────────────────────────────────────────────
const handleExport = async () => {
      const { default: ExcelJS } = await import('exceljs')

  const workbook = new ExcelJS.Workbook()
  const ws = workbook.addWorksheet('Registered Cases')

  ws.columns = [
    { header: 'Policy No', key: 'policy_no', width: 20 },
    { header: 'Claim No', key: 'claim_no', width: 20 },
    { header: 'Insured Name', key: 'insured_name', width: 25 },
    { header: 'Reg Date', key: 'reg_date', width: 15 },
    { header: 'Est Loss', key: 'est_loss', width: 15 },
    { header: 'Address', key: 'c_address', width: 25 },
    { header: 'Phone', key: 'c_phone', width: 15 },
    { header: 'Damage', key: 'damage', width: 15 },
  ]
  ws.getRow(1).font = { bold: true }

  formattedRows.value.forEach((row) => {
    ws.addRow({
      policy_no: row.policy_no,
      claim_no: row.claim_no,
      insured_name: row.insured_name,
      reg_date: formatDate(row.reg_date),
      est_loss: row.est_loss,
      c_address: row.c_address,
      c_phone: row.c_phone,
      damage: row.damage,
    })
  })

  const buffer = await workbook.xlsx.writeBuffer()
  const blob = new Blob([buffer], {
    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `registered_cases_${new Date().toISOString().split('T')[0]}.xlsx`
  a.click()
  URL.revokeObjectURL(url)
  toast.success('Export successful')
}

// ─── Lifecycle ────────────────────────────────────────────────────────────────
useReloadOnReturn(() => fetchClients())
onMounted(async () => {
  // Finance users use the dedicated forwarded-cases inbox.
  // Accountants should still be able to view Claim Note list from the sidebar.
  // But when coming from "Approved Reports" flow, accountants should land on forwarded cases.
  if (isFinanceUser.value || (isAccountantUser.value && isFromApprovedReport.value)) {
    await router.replace('/forwarded-cases')
    return
  }
  await fetchClients()
})

// If user navigates between `/claim-note` and `/claim-note?source=approved-report` without remounting,
// ensure accountant redirect still happens.
watch(
  () => route.query.source,
  async () => {
    if (isFinanceUser.value || (isAccountantUser.value && isFromApprovedReport.value)) {
      await router.replace('/forwarded-cases')
    }
  },
)
</script>
