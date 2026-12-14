<template>
    <div v-if="showActions" class="pointer-events-none fixed bottom-20 sm:bottom-5 right-4 sm:right-5 z-50 flex flex-col items-end gap-2">
        <AppButton variant="primary" color="indigo" size="md" :loading="isGeneratingReport"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadPDF">
            <span class="report-action-label">{{ isGeneratingReport ? 'Downloading...' : 'Download PDF Report' }}</span>
            <Download class="report-action-icon w-4 h-4" />
        </AppButton>

        <AppButton v-if="!isAlreadySubmitted" variant="success" color="green" size="md" :loading="isSubmitting"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="showSubmitModal = true">
            <span class="report-action-label">{{ isSubmitting ? 'Submitting...' : 'Submit Report' }}</span>
            <span class="report-action-icon" aria-hidden="true">✓</span>
        </AppButton>
    </div>

    <div ref="mainReportContainer" class="report-document">
        <section class="report-page report-cover-page pt-0 px-0 pb-0 text-gray-900">
            <div class="report-cover-inner border-2 border-gray-700 relative"
                style="display: flex; flex-direction: column; justify-content: space-between; height: 100%; min-height: 270mm;">
                <div class="cover-top-group" style="text-align: center; padding-top: 1rem;">
                    <div class="cover-title-block">
                        <p class="cover-title-main">
                            FINAL SURVEY REPORT<br>
                            <span class="cover-title-of">OF</span><br>
                            VEHICLE LOSS
                        </p>
                    </div>
                    <p class="cover-confidential" style="margin-top: 1rem;">
                        PRIVATE <span class="cover-amp">&amp;</span> CONFIDENTIAL
                    </p>
                </div>

                <div class="cover-mid-group" style="text-align: center;">
                    <div class="cover-info-block" style="margin-bottom: 1.5rem;">
                        <div class="cover-section-label">INSURER</div>
                        <p class="cover-section-value">
                            <strong>{{ reportMeta.insurerName }}</strong><br>
                            {{ reportMeta.insurerAddress }}
                        </p>
                    </div>

                    <div class="cover-info-block" style="margin-bottom: 0.75rem;">
                        <div class="cover-section-label">INSURED</div>
                        <p class="cover-section-value">
                            <strong>{{ client?.c_name || '—' }}</strong>
                        </p>
                    </div>

                    <div class="cover-info-block" style="margin-bottom: 1.5rem;">
                        <div class="cover-section-label">AC</div>
                        <p class="cover-section-value">
                            <strong>{{ acValue || 'N/A' }}</strong>
                        </p>
                    </div>

                    <div class="cover-info-block">
                        <div class="cover-section-label">SUBMITTED BY</div>
                        <p class="cover-section-value">
                            <strong>{{ reportMeta.submittedBy }}</strong><br>
                            {{ reportMeta.submittedByOrg }}
                        </p>
                    </div>
                </div>

                <div class="cover-bottom-group" style="text-align: center; padding-bottom: 2rem;">
                    <p class="cover-date">{{ reportMeta.dateLabel }}</p>
                </div>
            </div>
        </section>

        <section class="report-page page-break-start text-gray-900 font-serif">
            <div class="flex justify-between mt-12">
                <div>
                    <h3 class="text-sm">To,</h3>
                    <p class="text-sm font-semibold whitespace-nowrap">{{ claim?.insurer || '—' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm whitespace-nowrap">Date: {{ formatDate(policy?.date_of_incident || new Date()) }}</p>
                </div>
            </div>

            <div class="mt-1 flex items-center justify-between w-full text-sm">
                <span class="font-semibold whitespace-nowrap">Subject: No Claim Report of Vehicle Survey</span>
            </div>
            <div class="mt-1 font-semibold text-sm">Dear Sir/Madam,</div>
            <p class="mt-1 text-sm">
                We reviewed the available policy records and completed the survey activities for this no-claim file.
                The following reduced report summarizes the current file contents.
            </p>

            <div class="table-section mt-4">
                <PolicyDetailsTable :client="client" :policy="policy" :claim="claim" :vehicle="vehicle"
                    :comments="comments['policy-details'] || []" :panel-mode="panelMode('policy-details')"
                    :current-user-id="auth.user?.id" :comment-count="commentCount('policy-details')"
                    :hide-buttons="false" :show-edit-button="true"
                    @openAdd="openAdd('policy-details')" @openView="openView('policy-details')"
                    @edit="openEditor('policy-details')" @closePanel="closePanel('policy-details')"
                    @saveComment="(txt) => saveComment('policy-details', txt)"
                    @updateComment="(d) => updateComment('policy-details', d)"
                    @deleteComment="(id) => deleteComment('policy-details', id)" />
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span>2. SURVEY VISITS</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="secondary" size="xs" @click="openEditor('survey-description')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="survey-description" :claim-id="claim.id"
                            :comment-count="commentCount('survey-description')" :hide-buttons="false"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('survey-description')" :comments="comments['survey-description'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('survey-description')"
                    @save="(txt) => saveComment('survey-description', txt)"
                    @update="(d) => updateComment('survey-description', d)"
                    @delete="(id) => deleteComment('survey-description', id)" />
                <div class="mt-1">
                    <ReportTable :headers="surveyVisitsData.singleTable.headers" :rows="surveyVisitsData.singleTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                </div>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span>3. ENCLOSURES</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="secondary" size="xs" @click="openEditor('enclosures')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="enclosures" :claim-id="claim.id"
                            :comment-count="commentCount('enclosures')" :hide-buttons="false"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('enclosures')" :comments="comments['enclosures'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('enclosures')"
                    @save="(txt) => saveComment('enclosures', txt)"
                    @update="(d) => updateComment('enclosures', d)"
                    @delete="(id) => deleteComment('enclosures', id)" />
                <div class="mt-1">
                    <p class="text-sm font-semibold">*Excluding Policy Excess Deduction*</p>
                    <div class="flex justify-around gap-2">
                        <div class="table-left">
                            <ReportTable :headers="enclosuresData.leftTable.headers"
                                :rows="enclosuresData.leftTable.rows" :column-widths="['40px', '1fr', '60px']" />
                        </div>
                        <div class="table-right">
                            <ReportTable :headers="enclosuresData.rightTable.headers"
                                :rows="enclosuresData.rightTable.rows" :column-widths="['40px', '1fr', '60px']" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline flex items-center justify-between w-full">
                    <span>4. EXECUTIVE SUMMARY</span>
                    <div class="flex items-center gap-2 no-print">
                        <AppButton variant="secondary" size="xs" @click="openEditor('executive-summary')">
                            <Pencil class="w-3.5 h-3.5 mr-1" />
                            Edit
                        </AppButton>
                        <ReportComment section-id="executive-summary" :claim-id="claim.id"
                            :comment-count="commentCount('executive-summary')" :hide-buttons="false"
                            @toggle-add="openAdd" @toggle-view="openView" />
                    </div>
                </div>
                <ReportCommentPanel :mode="panelMode('executive-summary')" :comments="comments['executive-summary'] || []"
                    :current-user-id="auth.user?.id" :claim-id="claim.id" @close="closePanel('executive-summary')"
                    @save="(txt) => saveComment('executive-summary', txt)"
                    @update="(d) => updateComment('executive-summary', d)"
                    @delete="(id) => deleteComment('executive-summary', id)" />
                <div class="mt-1 bg-gray-100 p-2 text-sm border border-gray-300">
                    {{ executiveSummaryText }}
                </div>
            </div>

            <div class="table-section mt-12">
                <div class="flex flex-col items-end">
                    <p>................................</p>
                    <p class="text-sm font-semibold whitespace-nowrap">With Best Regards,</p>
                    <p class="text-sm font-semibold whitespace-nowrap">{{ reportMeta.submittedBy }}</p>
                </div>
            </div>
        </section>
    </div>

    <AppTeleport v-model="showSubmitModal" title="Submit Report" size="md">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
            <p>After you submit this no-claim report, it will be marked as submitted for review.</p>
            <p>This action marks the report as submitted.</p>
        </div>
        <template #footer>
            <AppButton variant="secondary" @click="showSubmitModal = false">Cancel</AppButton>
            <AppButton variant="success" color="green" :loading="isSubmitting" @click="submitReport">Submit</AppButton>
        </template>
    </AppTeleport>

    <AppTeleport v-model="isEditorOpen" :title="currentEditor?.title || 'Edit Section'" :size="currentEditor?.size || 'xl'" @close="closeEditor">
        <component :is="currentEditor?.component" v-if="currentEditor?.component" v-bind="currentEditor.props" @saved="handleEditorSaved" />
        <template #footer>
            <AppButton variant="secondary" @click="closeEditor">Cancel</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, onMounted, ref } from 'vue'
import { Download, Pencil } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { usePdfBlobGenerator } from '@/composables/usePdfBlobGenerator'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import PolicyDetailsTable from '@/components/reports/PolicyDetailsTable.vue'
import ReportTable from '@/components/reports/ReportTable.vue'
import ReportComment from '@/components/reports/ReportComment.vue'
import ReportCommentPanel from '@/components/reports/ReportCommentPanel.vue'
import { getEnclosuresRows } from '@/components/reports/data/enclosures.js'
import { getSurveyVisitsRows } from '@/components/reports/data/surveyVisits.js'
import PolicyDetailsForm from '@/components/forms/PolicyDetails.vue'
import SurveyVisits from '@/components/forms/SurveyVisits.vue'
import Enclosure from '@/components/forms/Enclosure.vue'
import ExecuteSummary from '@/components/forms/ExecuteSummary.vue'

const props = defineProps({
    client: { type: Object, required: true },
    claim: { type: Object, required: true },
    policy: { type: Object, required: true },
    vehicle: { type: Object, default: () => ({}) },
    surveyVisits: { type: Array, default: () => [] },
    showActions: { type: Boolean, default: true },
    refreshData: { type: Function, default: null }
})

const emit = defineEmits(['report-submitted'])

const auth = useAuthStore()
const mainReportContainer = ref(null)
const showSubmitModal = ref(false)
const isGeneratingReport = ref(false)
const isSubmitting = ref(false)
const comments = ref({})
const panelState = ref({})
const activeEditor = ref(null)
const isEditorOpen = ref(false)
const { generatePDFBlob } = usePdfBlobGenerator()

const noClaimRecord = computed(() =>
    (props.client?.no_claims || []).find(item => String(item?.claim_id) === String(props.claim?.id))
    || props.client?.no_claims?.[0]
    || null
)

const acValue = computed(() => noClaimRecord.value?.ac || '')
const enclosuresData = computed(() => getEnclosuresRows(props.client, props.claim))
const surveyVisitsData = computed(() => getSurveyVisitsRows(props.claim, props.surveyVisits))
const isAlreadySubmitted = computed(() => props.claim?.report_submitted === 1 || props.claim?.report_submitted === true)
const executiveSummaryText = computed(() =>
    props.claim?.executive_summary?.remarks
    || props.claim?.executiveSummary?.remarks
    || 'No executive summary available'
)
const reportMeta = computed(() => ({
    insurerName: props.claim?.insurer || auth.user?.company_name || 'Insurance Company',
    insurerAddress: auth.user?.address || 'Shantinagar, Kathmandu',
    submittedBy: auth.user?.name || 'Surveyor',
    submittedByOrg: auth.user?.company_name || import.meta.env.VITE_APP_NAME || 'Generic Insurance',
    dateLabel: formatAdDate(),
}))

const commentCount = (sid) => (comments.value[sid] || []).length
const panelMode = (sid) => panelState.value[sid] || 'hidden'
const closePanel = (sid) => { panelState.value[sid] = 'hidden' }
const openAdd = (sid) => {
    Object.keys(panelState.value).forEach(key => { panelState.value[key] = 'hidden' })
    panelState.value[sid] = panelState.value[sid] === 'add' ? 'hidden' : 'add'
}
const openView = (sid) => {
    Object.keys(panelState.value).forEach(key => { panelState.value[key] = 'hidden' })
    panelState.value[sid] = panelState.value[sid] === 'view' ? 'hidden' : 'view'
}

const editorConfigs = computed(() => ({
    'policy-details': {
        title: 'Edit Policy Details',
        size: 'xl',
        component: PolicyDetailsForm,
        props: { clientId: props.client?.id },
    },
    'survey-description': {
        title: 'Edit Survey Visits',
        size: 'xl',
        component: SurveyVisits,
        props: { claimId: props.claim?.id, damageType: props.claim?.damage_type?.display_name || 'OD' },
    },
    'enclosures': {
        title: 'Edit Enclosures',
        size: 'xl',
        component: Enclosure,
        props: { clientId: props.client?.id, damageType: props.claim?.damage_type?.display_name || 'OD' },
    },
    'executive-summary': {
        title: 'Edit Executive Summary',
        size: 'lg',
        component: ExecuteSummary,
        props: { claimId: props.claim?.id },
    }
}))

const currentEditor = computed(() => activeEditor.value ? editorConfigs.value[activeEditor.value] : null)

const openEditor = (sectionId) => {
    activeEditor.value = sectionId
    isEditorOpen.value = true
}

const closeEditor = () => {
    isEditorOpen.value = false
    activeEditor.value = null
}

const handleEditorSaved = async () => {
    if (typeof props.refreshData === 'function') {
        await props.refreshData()
    }
    closeEditor()
}

const formatDate = (date) => {
    if (!date) return ''
    return formatAdDate(date)
}

const formatMySQLDate = (date) => {
    const d = new Date(date)
    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    const hours = String(d.getHours()).padStart(2, '0')
    const minutes = String(d.getMinutes()).padStart(2, '0')
    const seconds = String(d.getSeconds()).padStart(2, '0')
    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
}

const extractPdfStyles = () => {
    let styles = ''
    Array.from(document.styleSheets).forEach(sheet => {
        try {
            Array.from(sheet.cssRules).forEach(rule => {
                styles += rule.cssText + '\n'
            })
        } catch {
            // Cross-origin stylesheets cannot be read; skip them.
        }
    })
    return styles
}

const saveComment = async (sid, text) => {
    try {
        const response = await api.post(`/api/claims/${props.claim.id}/comments`, {
            section_id: sid,
            content: text
        })
        if (response.data.success) {
            if (!comments.value[sid]) comments.value[sid] = []
            comments.value[sid].push(response.data.comment)
            panelState.value[sid] = 'hidden'
            toast.success('Comment added successfully')
        }
    } catch (error) {
        console.error('Error saving comment:', error)
        toast.error('Failed to save comment: ' + (error.response?.data?.message || error.message))
    }
}

const updateComment = async (sid, { id, content }) => {
    try {
        const response = await api.put(`/api/claims/${props.claim.id}/comments/${id}`, {
            section_id: sid,
            content
        })
        if (response.data.success) {
            const comment = (comments.value[sid] || []).find(item => item.id === id)
            if (comment) {
                comment.content = content
                comment.updated_at = new Date().toISOString()
            }
            toast.success('Comment updated successfully')
        }
    } catch (error) {
        console.error('Error updating comment:', error)
        toast.error('Failed to update comment: ' + (error.response?.data?.message || error.message))
    }
}

const deleteComment = async (sid, id) => {
    try {
        const response = await api.delete(`/api/claims/${props.claim.id}/comments/${id}`, {
            data: { section_id: sid }
        })
        if (response.data.success) {
            comments.value[sid] = (comments.value[sid] || []).filter(item => item.id !== id)
            toast.success('Comment deleted successfully')
        }
    } catch (error) {
        console.error('Error deleting comment:', error)
        toast.error('Failed to delete comment: ' + (error.response?.data?.message || error.message))
    }
}

const loadComments = async () => {
    if (!props.claim?.id) return
    try {
        const response = await api.get(`/api/claims/${props.claim.id}/comments`)
        if (response.data.success && response.data.comments) {
            comments.value = response.data.comments
        }
    } catch (error) {
        console.error('Error loading comments:', error)
    }
}

const downloadPDF = async () => {
    if (!mainReportContainer.value) return

    isGeneratingReport.value = true
    const pdfWindow = window.open('', '_blank')

    if (pdfWindow) {
        pdfWindow.document.write(`
        <html>
        <body style="font-family:sans-serif;display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc;gap:16px;">
            <div style="width:48px;height:48px;border:5px solid #cbd5e1;border-top:5px solid #2563eb;border-radius:50%;animation:spin 1s linear infinite;"></div>
            <p style="color:#475569;font-size:16px;margin:0;animation:pulse 1.5s ease-in-out infinite;">Generating PDF, please wait...</p>
            <style>
                @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                @keyframes pulse { 0%, 100% { opacity: 0.5; } 50% { opacity: 1; } }
            </style>
        </body>
        </html>
    `)
    }

    try {
        const clientName = props.client?.c_name?.replace(/\s+/g, '_') || 'no_claim_report'
        const date = new Date().toISOString().split('T')[0]
        const response = await api.post('/api/reports/generate-pdf', {
            html: mainReportContainer.value.innerHTML,
            styles: extractPdfStyles(),
            filename: `${clientName}_${date}`,
        }, { responseType: 'blob' })

        const blobUrl = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
        if (pdfWindow) pdfWindow.location.href = blobUrl
    } catch (error) {
        pdfWindow?.close()
        toast.error('PDF generation failed: ' + (error.message || 'unknown error'))
    } finally {
        isGeneratingReport.value = false
    }
}

const submitReport = async () => {
    if (!props.claim?.id) {
        toast.error('Claim ID is missing. Cannot submit report.')
        return
    }
    if (isAlreadySubmitted.value) {
        toast.error('This report has already been submitted.')
        return
    }

    isSubmitting.value = true
    try {
        const now = new Date()
        const formattedDate = formatMySQLDate(now)
        const clientName = (props.client?.c_name || 'no_claim_report').replace(/\s+/g, '_')
        const date = now.toISOString().split('T')[0]
        const reportBlob = await generatePDFBlob(mainReportContainer.value, { allowEmpty: false })
        if (!reportBlob) return toast.error('Failed to generate report PDF for submission')

        const formData = new FormData()
        formData.append('_method', 'PUT')
        formData.append('report_submitted', '1')
        formData.append('report_submitted_at', formattedDate)
        formData.append('report_pdf', reportBlob, `${clientName}_No_Claim_Report_${date}.pdf`)

        const response = await api.post(`/api/claims/${props.claim.id}/submit`, formData)
        if (response.data.success) {
            showSubmitModal.value = false
            toast.success('Report submitted successfully')
            emit('report-submitted', response.data.claim)
        } else {
            toast.error(response.data.message || 'Failed to submit report')
        }
    } catch (error) {
        console.error('Error submitting no-claim report:', error)
        toast.error(error.response?.data?.message || 'An error occurred while submitting the report')
    } finally {
        isSubmitting.value = false
    }
}

onMounted(loadComments)

defineExpose({
    mainReportContainer
})
</script>

<style scoped>
.report-document {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    min-height: 100vh;
    padding: 20px;
}

.report-page {
    font-family: 'Aptos', Arial, sans-serif !important;
    width: min(210mm, calc(100vw - 40px));
    min-height: 297mm;
    margin: 0 0 20px;
    box-sizing: border-box;
    box-shadow: 0 14px 40px rgba(15, 23, 42, 0.08);
    overflow: hidden;
    background: #ffffff;
}

.report-page:not(.report-cover) {
    padding: 14mm 14mm 16mm;
}

.report-cover-inner {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: center;
    text-align: center;
    width: 100%;
    min-height: calc(297mm - 0.5in);
    height: calc(297mm - 0.5in);
    padding: 110px 20px 56px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 18px;
    font-weight: 500;
    box-sizing: border-box;
}
</style>
