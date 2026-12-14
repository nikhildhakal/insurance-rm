<template>
  <AppLayout :sidebarCollapsed="true">
    <div class="h-screen flex flex-col">
      <!-- Top Action Buttons -->
      <div class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-4 py-3">
        <!-- Client Name & Claim ID Header -->
        <div class="flex items-center justify-center mb-2 gap-3 flex-wrap">
          <span v-if="client?.c_name" class="text-base font-medium text-gray-800 dark:text-gray-100">
            Client Name: {{ client.c_name }}
          </span>
          <span v-if="client?.c_name && claim?.id" class="text-gray-400 dark:text-gray-500">|</span>
          <span v-if="claim?.id" class="text-base font-medium text-gray-800 dark:text-gray-100">
            Claim ID: {{ claim.id }}
          </span>
        </div>
        
        <div class="flex flex-wrap items-center justify-center gap-2">
            <AppButton variant="secondary" size="sm" @click="goBack" custom-class="bg-gray-500 hover:bg-gray-600">
                <ChevronLeft class="w-4 h-4" />
                Back
            </AppButton>
          <div v-if="isSmallScreen || !showReport" class="z-50">
            <AppButton variant="secondary" size="sm" @click="toggleReportCheck"
              custom-class="bg-slate-800 text-white hover:bg-slate-700 shadow-lg rounded-full px-3">
              <Menu class="w-4 h-4" />
            </AppButton>
          </div>
          <AppButton variant="danger" size="sm" @click="openRevertPopup"
            custom-class="bg-red-500 hover:bg-red-600">
            Revert Back to Surveyor
          </AppButton>
          <AppButton variant="secondary" size="sm" @click="rateWorkshop"
            custom-class="bg-purple-500 hover:bg-purple-600 text-white">
            Rate Client/Workshop/Surveyor
          </AppButton>
          <AppButton variant="secondary" size="sm" @click="showingPreliminaryReport = !showingPreliminaryReport"
            custom-class="bg-indigo-500 hover:bg-indigo-600 text-white">
            {{ showingPreliminaryReport ? 'Final Report' : 'Preliminary Report' }}
          </AppButton>
          <AppButton variant="success" size="sm" @click="approveReport"
            custom-class="bg-emerald-500 hover:bg-emerald-600">
            Approve
          </AppButton>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="flex-1 overflow-hidden">
        <!-- Large Screen Layout: Side by side -->
        <div v-if="!isSmallScreen" class="flex h-full">
          <!-- Left Side - Report Check Form (2/5) — hidden when showReport is false -->
          <div v-show="showReport"
            class="relative w-2/5 border-r border-gray-200 dark:border-gray-800 overflow-y-auto bg-white dark:bg-gray-900">
            <div class="absolute top-3 right-3 z-20">
              <AppButton variant="secondary" size="sm" @click="toggleReportCheck"
                custom-class="bg-slate-800 text-white hover:bg-slate-700 shadow-lg rounded-full px-3">
                <X class="w-4 h-4" />
              </AppButton>
            </div>
            <ReportCheckForm :client="client" :claim="claim" :policy="policy" :incident="incident"
              :vehicle="vehicle" :license="license" :policeReport="policeReport"
              :surveyVisits="surveyVisits" :deputationQuotation="deputationQuotation" />
          </div>

          <!-- Right Side - Report Document — full width when form is hidden -->
          <div :class="showReport ? 'w-3/5' : 'w-full'"
            class="overflow-y-auto bg-white dark:bg-gray-950 transition-all duration-300">
            <template v-if="hasReportData">
              <div v-if="showingPreliminaryReport" class="p-4 bg-gray-50 dark:bg-gray-950">
                <PreliminaryReportDocument :client="client" :claim="claim" :policy="policy" :vehicle="vehicle"
                  :license="license" :police-report="policeReport" :incident="incident" :survey-visits="surveyVisits" />
              </div>
              <ReportDocument v-else ref="reportContainer" :client="client" :claim="claim"
                :policy="policy" :vehicle="vehicle" :license="license" :policeReport="policeReport"
                :incident="incident" :surveyVisits="surveyVisits" :isCheckReport="true"
                :isDownloading="isDownloading" :refresh-data="refresh"
                @report-submitted="onReportSubmitted" />
            </template>
            <div v-else class="flex items-center justify-center h-full">
              <div class="text-center">
                <Loader2 v-if="loading" class="w-8 h-8 animate-spin text-indigo-600 mx-auto mb-4" />
                <p class="text-gray-500">
                  {{ loading ? 'Loading report...' : (error ? 'Failed to load report.' : 'Report not available.') }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Small Screen Layout: Full width ReportDocument -->
        <div v-else class="h-full">
          <div class="h-full overflow-y-auto bg-white dark:bg-gray-950">
            <template v-if="hasReportData">
              <div v-if="showingPreliminaryReport" class="p-4 bg-gray-50 dark:bg-gray-950 h-full overflow-y-auto">
                <PreliminaryReportDocument :client="client" :claim="claim" :policy="policy" :vehicle="vehicle"
                  :license="license" :police-report="policeReport" :incident="incident" :survey-visits="surveyVisits" />
              </div>
              <ReportDocument v-else ref="reportContainer" :client="client" :claim="claim"
                :policy="policy" :vehicle="vehicle" :license="license" :policeReport="policeReport"
                :incident="incident" :surveyVisits="surveyVisits" :isCheckReport="true"
                :isDownloading="isDownloading" :refresh-data="refresh"
                @report-submitted="onReportSubmitted" />
            </template>
            <div v-else class="flex items-center justify-center h-full">
              <div class="text-center">
                <Loader2 v-if="loading" class="w-8 h-8 animate-spin text-indigo-600 mx-auto mb-4" />
                <p class="text-gray-500">
                  {{ loading ? 'Loading report...' : (error ? 'Failed to load report.' : 'Report not available.') }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="!showingPreliminaryReport" class="pointer-events-none fixed bottom-20 sm:bottom-5 right-4 sm:right-5 z-50 flex flex-col items-end gap-2">
        <AppButton variant="success" color="green" size="md"
          custom-class="report-action-btn pointer-events-auto shadow-lg" @click="openDocumentsModal">
          <span class="report-action-label">Check Documents</span>
          <FolderOpen class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton variant="primary" color="indigo" size="md" :loading="isDownloading"
          custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadPDF">
          <span class="report-action-label" v-if="!isDownloading">Download PDF</span>
          <span class="report-action-label" v-else>Downloading...</span>
          <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton variant="warning" color="yellow" size="md" :loading="isGeneratingAnnex"
          custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadAnnexPDF">
          <span class="report-action-label" v-if="!isGeneratingAnnex">Download Annex</span>
          <span class="report-action-label" v-else>Downloading...</span>
          <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton variant="success" color="green" size="md"
          custom-class="report-action-btn pointer-events-auto shadow-lg" @click="forwardReport">
          <span class="report-action-label">Forward</span>
          <Send class="report-action-icon w-4 h-4" />
        </AppButton>
      </div>

      <!-- Popup for ReportCheckForm on small screens -->
      <AppTeleport v-model="showCheckFormPopup" title="Report Check" size="xl" @close="handlePopupClose">
        <ReportCheckForm :client="client" :claim="claim" :policy="policy" :incident="incident"
          :vehicle="vehicle" :license="license" :policeReport="policeReport" :surveyVisits="surveyVisits"
          :deputationQuotation="deputationQuotation" />
      </AppTeleport>

      <CheckDocument :visible="documentsModalVisible" :client-id="client?.id" @close="documentsModalVisible = false" />

      <!-- Popup for Rate Workshop & Surveyor -->
      <AppTeleport v-model="showRateWorkshopPopup" title="Rate Workshop & Surveyor" size="md"
        @close="closeRateWorkshopPopup">
        <RateWorkshopSurveyor ref="rateWorkshopFormRef" :claimId="claim?.id" :surveyorId="client?.surveyor_id"
          :workshopId="client?.workshop_id" :claim="claim" :client="client"
          :deputationQuotation="deputationQuotation" @submit="submitRateWorkshopForm"
          @cancel="closeRateWorkshopPopup" />
      </AppTeleport>

      <!-- Popup for Revert to Surveyor - matching image design -->
      <AppTeleport v-model="showRevertPopup" title="Revert to Surveyor" size="md" @close="closeRevertPopup">
        <RevertToSurveyor ref="revertFormRef" :claimId="claim?.id" @submit="submitRevertForm"
          @cancel="closeRevertPopup" />
      </AppTeleport>

      <!-- Popup for Forward to User -->
      <AppTeleport v-model="showForwardPopup" title="Assign Report" size="md" @close="closeForwardPopup">
        <Forward ref="forwardFormRef" :claimId="claim?.id" :preSelectedRole="preSelectedForwardRole" @submit="submitForwardForm"
          @cancel="closeForwardPopup" />
      </AppTeleport>

      <!-- Popup for Approve Report -->
      <AppTeleport 
        v-model="showApprovePopup" 
        title="Approve Report" 
        size="md"
        @close="closeApprovePopup"
      >
        <Approve
          ref="approveFormRef"
          :claimId="claim?.id"
          @submit="submitApproveForm"
          @cancel="closeApprovePopup"
        />
      </AppTeleport>
      
      <!-- Alert Modal -->
      <AppTeleport v-model="showAlertModal" title="Alert" size="sm">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
            <p>{{ alertMessage }}</p>
        </div>
        <template #footer>
            <AppButton variant="primary" @click="showAlertModal = false">OK</AppButton>
        </template>
      </AppTeleport>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch, computed, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import ReportDocument from '@/components/reports/ReportDocument.vue'
import PreliminaryReportDocument from '@/components/reports/PreliminaryReportDocument.vue'
import ReportCheckForm from '@/components/reports/ReportCheckForm.vue'
import CheckDocument from '@/components/forms/CheckDocument.vue'
import RevertToSurveyor from '@/components/forms/RevertToSurveyor.vue'
import RateWorkshopSurveyor from '@/components/forms/RateWorkshopSurveyor.vue'
import Forward from '@/components/forms/Forward.vue'
import Approve from '@/components/forms/Approve.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { Loader2, Menu, Download, Send, FolderOpen, X, ChevronLeft } from 'lucide-vue-next'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { useReportData } from '@/composables/useReportData'

const showAlertModal = ref(false)
const alertMessage = ref('')
const showAlert = (message) => {
    alertMessage.value = message
    showAlertModal.value = true
}

const router = useRouter()
const route = useRoute()

const clientId = computed(() => route.params.id)
const {
    client,
    claim,
    policy,
    vehicle,
    license,
    policeReport,
    incident,
    surveyVisits,
    deputationQuotation,
    loading,
    error,
    refresh
} = useReportData(clientId)

const hasReportData = computed(() => Boolean(client.value?.id && claim.value?.id))
const showingPreliminaryReport = ref(false)
const showReport = ref(true)
const isSmallScreen = ref(false)
const showCheckFormPopup = ref(false)
const showRevertPopup = ref(false)
const showRateWorkshopPopup = ref(false)
const showForwardPopup = ref(false)
const showApprovePopup = ref(false)
const documentsModalVisible = ref(false)
const revertFormRef = ref(null)
const rateWorkshopFormRef = ref(null)
const forwardFormRef = ref(null)
const approveFormRef = ref(null)
const reportContainer = ref(null)
const isDownloading = ref(false)
const preSelectedForwardRole = ref('')
const { generatePDF } = usePdfGenerator()

const annexContainer = ref(null)
const isGeneratingAnnex = ref(false)
const goBack = () => {
    router.back()
}
const openDocumentsModal = () => {
    if (!client.value?.id) {
        toast.error('No customer selected')
        return
    }
    documentsModalVisible.value = true
}

// Responsive breakpoint detection
const checkScreenSize = () => {
    const wasSmallScreen = isSmallScreen.value
    isSmallScreen.value = window.innerWidth < 1024 // lg breakpoint

    // Handle transition between screen sizes
    if (!wasSmallScreen && isSmallScreen.value) {
        // Switched to small screen - close sidebar view and open popup if showReport is true
        if (showReport.value) {
            showCheckFormPopup.value = true
        }
    } else if (wasSmallScreen && !isSmallScreen.value) {
        // Switched to large screen - close popup
        showCheckFormPopup.value = false
    }
}

onMounted(() => {
    checkScreenSize()
    window.addEventListener('resize', checkScreenSize)

    if (!clientId.value) {
        toast.error('No customer ID provided')
    }
})

onUnmounted(() => {
    window.removeEventListener('resize', checkScreenSize)
})

watch(error, (newError) => {
    if (newError) {
        toast.error('Failed to load report data')
    }
})

const openRevertPopup = () => {
    showRevertPopup.value = true
}

const closeRevertPopup = () => {
    showRevertPopup.value = false
    if (revertFormRef.value) {
        revertFormRef.value.resetForm()
    }
}

const submitRevertForm = async (reason) => {
    try {
        const claimId = claim.value?.id
        if (!claimId) {
            toast.error('Claim ID is missing')
            return
        }

        // Make API call to revert the claim with the reason
        const response = await api.post(`/api/claims/${claimId}/revert`, { reason })

        if (response.data.success) {
            toast.success('Customer reverted to surveyor successfully')
            closeRevertPopup()

            // Optionally refresh the data
            await refresh()
        } else {
            toast.error(response.data.message || 'Failed to revert customer')
        }
    } catch (error) {
        console.error('Error reverting client:', error)
        toast.error(error.response?.data?.message || 'Failed to revert customer')
        if (revertFormRef.value) {
            revertFormRef.value.setSubmitError(error.response?.data?.message || 'An error occurred')
        }
    }
}

const rateWorkshop = () => {
    showRateWorkshopPopup.value = true
}

// ─── UPDATED: downloadPDF now uses the reportContainer ref exposed from
// ReportDocument.vue, which points to the exact inner report div — the
// same element used when clicking "Download PDF Report" inside the
// component itself. Falls back to $el if the expose is unavailable. ───
const downloadPDF = async () => {
    if (!reportContainer.value) {
        toast.error('Report container not found')
        return
    }

    isDownloading.value = true
    try {
        if (typeof reportContainer.value.downloadPDF !== 'function') {
            toast.error('Report download is not available')
            return
        }

        const downloaded = await reportContainer.value.downloadPDF({ openInNewTab: false })
        if (downloaded !== false) {
            toast.success('PDF downloaded successfully')
        }
    } catch (error) {
        console.error('Failed to generate PDF:', error)
        toast.error('Failed to generate PDF: ' + error.message)
    } finally {
        isDownloading.value = false
    }
}

const forwardReport = (role = '') => {
    preSelectedForwardRole.value = role
    showForwardPopup.value = true
}


const downloadAnnexPDF = async () => {
    if (isGeneratingAnnex.value) return

    const exposed = reportContainer.value

    const inner = exposed?.annexContainer
    const el =
        (inner && typeof inner.querySelectorAll === 'function' ? inner : inner?.value) ??
        annexContainer.value ??
        null

    if (!el) {
        toast.error('Annex container not found')
        return
    }

    isGeneratingAnnex.value = true
    await nextTick()
    try {
        const clientName = client.value?.c_name?.replace(/\s+/g, '_') || 'survey'
        const date = new Date().toISOString().split('T')[0];
        await generatePDF(el, `${clientName}_Annexes_${date}.pdf`, { openInNewTab: true });
    } catch (error) {
        showAlert('Failed to generate Annex PDF: ' + error.message);
    } finally {
        isGeneratingAnnex.value = false;
    }
}

const closeForwardPopup = () => {
    showForwardPopup.value = false
    preSelectedForwardRole.value = ''
    if (forwardFormRef.value) {
        forwardFormRef.value.resetForm()
    }
}

const submitForwardForm = async (forwardData) => {
    try {
        const claimId = claim.value?.id
        if (!claimId) {
            toast.error('Claim ID is missing')
            return
        }

        // Make API call to forward the report
        const response = await api.post(`/api/claims/${claimId}/forward`, forwardData)

        if (response.data.success) {
            toast.success('Report forwarded successfully')
            closeForwardPopup()

            // Navigate back to the list view after successful forward
            router.push('/claim-note?source=approved-report')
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

const approveReport = () => {
    showApprovePopup.value = true
}

const closeApprovePopup = () => {
    showApprovePopup.value = false
    if (approveFormRef.value) {
        approveFormRef.value.resetForm()
    }
}

const submitApproveForm = async (approveData) => {
    try {
        const claimId = claim.value?.id
        if (!claimId) {
            toast.error('Claim ID is missing')
            return
        }

        // Make API call to approve the report
        const response = await api.post(`/api/claims/${claimId}/approve`, approveData)
        
        if (response.data.success) {
            toast.success('Report approved successfully')
            closeApprovePopup()
            
            // Optionally refresh the data
            await refresh()
        } else {
            toast.error(response.data.message || 'Failed to approve report')
        }
    } catch (error) {
        console.error('Error approving report:', error)
        toast.error(error.response?.data?.message || 'Failed to approve report')
        if (approveFormRef.value) {
            approveFormRef.value.setSubmitError(error.response?.data?.message || 'An error occurred')
        }
    }
}

const toggleReportCheck = () => {
    if (isSmallScreen.value) {
        // On small screens, toggle the popup visibility
        if (showCheckFormPopup.value) {
            // If popup is open, close it and update showReport state
            showCheckFormPopup.value = false
            showReport.value = false
        } else {
            // If popup is closed, open it and update showReport state
            showCheckFormPopup.value = true
            showReport.value = true
        }
    } else {
        // On large screens, toggle the sidebar visibility
        showReport.value = !showReport.value
    }
}

const handlePopupClose = () => {
    // When popup is closed, update showReport to false
    showCheckFormPopup.value = false
    showReport.value = false
}

const closeRateWorkshopPopup = () => {
    showRateWorkshopPopup.value = false
    if (rateWorkshopFormRef.value) {
        rateWorkshopFormRef.value.resetForm()
    }
}

const submitRateWorkshopForm = (ratingData) => {
    // The API call is already handled in the RateWorkshopSurveyor component
    // Just handle the success/error response here
    if (ratingData.success) {
        toast.success('Ratings saved successfully')
        closeRateWorkshopPopup()
    } else {
        toast.error(ratingData.message || 'Failed to save ratings')
    }
}

const onReportSubmitted = (submittedClaim) => {
    if (claim.value?.id) {
        claim.value.report_submitted = submittedClaim.report_submitted
        claim.value.report_submitted_at = submittedClaim.report_submitted_at
    }
}

// Watch for changes in showCheckFormPopup to ensure button text stays in sync
watch(showCheckFormPopup, (newValue) => {
    if (isSmallScreen.value) {
        showReport.value = newValue
    }
})

// Watch for changes in showReport to handle popup state on small screens
watch(showReport, (newValue) => {
    if (isSmallScreen.value) {
        showCheckFormPopup.value = newValue
    }
})

defineExpose({
    annexContainer
})
</script>

<style scoped>
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>
