<template>
    <div
        class="pointer-events-none fixed bottom-20 sm:bottom-5 right-4 sm:right-5 z-50 flex flex-col items-end gap-2">
        <AppButton variant="primary" color="indigo" size="md" :loading="isGeneratingReport"
            custom-class="report-action-btn pointer-events-auto shadow-lg" @click="downloadPDF">
            <span class="report-action-label" v-if="!isGeneratingReport">Download Preliminary PDF</span>
            <span class="report-action-label" v-else>Downloading...</span>
            <Download class="report-action-icon w-4 h-4" />
        </AppButton>
    </div>

    <div ref="reportContainer" class="report-document">
        <section class="report-page bg-white text-gray-900 pt-8 px-8 pb-16">
            <div class="report-cover-inner border-2 border-gray-700 relative">
                <div class="cover-title-block">
                    <p class="cover-title-main">PRELIMINARY SURVEY REPORT<br>
                        <span class="cover-title-of">OF</span><br>
                        VEHICLE LOSS
                    </p>
                </div>
                <div class="cover-spacer"></div>

                <p class="cover-confidential">PRIVATE <span class="cover-amp">&amp;</span> CONFIDENTIAL</p>
                <div class="cover-spacer"></div>
                <div class="cover-spacer"></div>

                <div class="cover-info-block">
                    <div class="cover-section-label">INSURER</div>
                    <p class="cover-section-value">
                        <strong>{{ reportMeta.insurerName }}</strong><br>
                        {{ reportMeta.insurerAddress }}
                    </p>
                </div>
                <div class="cover-spacer"></div>
                <div class="cover-spacer"></div>

                <div class="cover-info-block">
                    <div class="cover-section-label">INSURED</div>
                    <p class="cover-section-value">
                        <strong>{{ client?.c_name || '—' }}</strong>
                    </p>
                </div>
                <div class="cover-spacer"></div>

                <div class="cover-info-block">
                    <div class="cover-section-label">AC</div>
                    <p class="cover-section-value">
                        <strong>{{ displayAcValue(vehicle?.ac) }}</strong>
                    </p>
                </div>
                <div class="cover-spacer"></div>
                <div class="cover-spacer"></div>

                <div class="cover-info-block">
                    <div class="cover-section-label">SUBMITTED BY</div>
                    <p class="cover-section-value">
                        <strong>{{ reportMeta.submittedBy }}</strong><br>
                        {{ reportMeta.submittedByOrg }}<br>
                        {{ reportMeta.surveyorLine }}
                    </p>
                </div>

                <div class="cover-spacer"></div>
                <p class="cover-date">{{ reportMeta.dateLabel }}</p>

                <div class="report-cover-brand">
                    <img v-if="brandLogo" :src="brandLogo" alt="logo" class="report-cover-logo" />
                    <div v-else class="report-cover-mark">{{ brandInitials }}</div>
                </div>
            </div>
        </section>

        <section class="report-page bg-white text-gray-900 font-serif">
            <div class="flex justify-between mt-12">
                <div>
                    <h3 class="text-sm">To,</h3>
                    <p class="text-sm font-semibold whitespace-nowrap">{{ claim.insurer }}</p>
                    <p class="text-sm whitespace-nowrap">{{ claim?.address ?? '' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm whitespace-nowrap">Date: {{ formatDate(client?.deputation_quotation?.deputation_date) }}</p>
                </div>
            </div>
            <div class="mt-1 flex items-center justify-between w-full text-sm">
                <span class="font-semibold whitespace-nowrap ">Subject: Preliminary Survey Report of Vehicle Loss</span>
            </div>
            <div class="mt-1 font-semibold text-sm">Dear Sir/Madam,</div>
            <p class="mt-1 text-sm">With reference to your instruction, I carried out the preliminary survey of the
                vehicle and submit the following initial findings for your kind perusal.</p>

            <PolicyDetailsTable :client="client" :policy="policy" :claim="claim" :vehicle="vehicle"
                :hide-buttons="true" />

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline whitespace-nowrap">1. VEHICLE PARTICULARS</div>
                <div class="mt-1">
                    <ReportTable :headers="vehicleParticularsData.headers" :rows="vehicleParticularsData.rows"
                        :column-widths="['185px', '1fr', '1fr']" />
                </div>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline whitespace-nowrap">2. DRIVER AND DRIVING LICENSE</div>
                <div class="mt-1">
                    <ReportTable :headers="driverLicenseData.headers" :rows="driverLicenseData.rows"
                        :column-widths="['185px', '1fr', '1fr']" />
                </div>
            </div>
        </section>

        <section class="report-page bg-white text-gray-900 font-serif">
            <div class="table-section">
                <div class="text-sm font-semibold underline">3. SURVEY</div>
                <div class="mt-1">
                    <ReportTable :rows="incidentData.topDetail" />
                </div>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline whitespace-nowrap">4. INCIDENT DETAILS</div>
                <div class="mt-1">
                    <ReportTable :rows="incidentData.bottomDetail" />
                </div>
                <div class="mt-1">
                    <p class="text-sm">The preliminary cause of loss has been considered based on the insured's
                        statement, spot observations, and available supporting details at the time of survey.</p>
                </div>
            </div>

            <div class="table-section mt-4">
                <template v-if="isBoth">
                    <div class="text-sm font-semibold underline">5. SURVEY DESCRIPTION (OD)</div>
                    <ReportTable :headers="surveyVisitsData.odTable.headers" :rows="surveyVisitsData.odTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                    <div class="text-sm font-semibold underline mt-2">SURVEY DESCRIPTION (TP)</div>
                    <ReportTable :headers="surveyVisitsData.tpTable.headers" :rows="surveyVisitsData.tpTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                </template>
                <template v-else>
                    <div class="text-sm font-semibold underline">5. SURVEY DESCRIPTION</div>
                    <ReportTable :headers="surveyVisitsData.singleTable.headers"
                        :rows="surveyVisitsData.singleTable.rows"
                        :column-widths="['140px', '1fr', '1fr', '1fr', '1fr', '1fr', '1fr']" />
                </template>
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline whitespace-nowrap">6. LAST DATE OF DOCUMENTS RECEIVED</div>
                <ReportTable :rows="deputationDataRows" />
            </div>

            <div class="table-section mt-4">
                <div class="text-sm font-semibold underline">7. PRELIMINARY OBSERVATION</div>
                <div class="mt-1 text-sm border border-gray-300 bg-gray-50 p-2">
                    Based on the documents and survey details currently available, this preliminary report is issued
                    to record the initial status of the claim. Final assessment remains subject to receipt and review
                    of full repair documents, bills, and any additional clarifications required.
                </div>
            </div>

            <div class="mt-16 flex flex-col items-end text-sm font-semibold">
                <p>..........................................</p>
                <p class="whitespace-nowrap">Professionally Yours,</p>
                <p class="whitespace-nowrap">{{ reportMeta.submittedBy }}</p>
                <p class="whitespace-nowrap">{{ new Date().toISOString().slice(0, 10) }}</p>
            </div>
        </section>
    </div>
    <AppTeleport v-model="showAlertModal" title="Alert" size="sm">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-200">
            <p>{{ alertMessage }}</p>
        </div>
        <template #footer>
            <AppButton variant="primary" @click="showAlertModal = false">OK</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { computed, ref } from 'vue'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { useAuthStore } from '@/stores/auth'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import ReportTable from '@/components/reports/ReportTable.vue'
import PolicyDetailsTable from '@/components/reports/PolicyDetailsTable.vue'
import { getVehicleParticularsRows } from './data/vehicleParticulars.js'
import { getDriverLicenseRows } from './data/driverLicense.js'
import { getIncidentDetailRows } from './data/incidentDetails.js'
import { getSurveyVisitsRows } from './data/surveyVisits.js'
import { Download } from 'lucide-vue-next'

const props = defineProps({
    client: {
        type: Object,
        required: true
    },
    claim: {
        type: Object,
        required: true
    },
    policy: {
        type: Object,
        required: true
    },
    vehicle: {
        type: Object,
        required: true
    },
    license: {
        type: Object,
        required: true
    },
    policeReport: {
        type: Object,
        required: true
    },
    incident: {
        type: Object,
        required: true
    },
    surveyVisits: {
        type: Array,
        default: () => []
    }
})

const auth = useAuthStore()
const reportContainer = ref(null)
const { generatePDF } = usePdfGenerator()
const isGeneratingReport = ref(false)

const displayAcValue = (value) => {
    if (value === null || value === undefined) return 'N/A'

    const normalized = String(value).trim().toLowerCase()
    if (!normalized || ['0', '1', 'true', 'false', 'yes', 'no', 'y', 'n', 'ac', 'n/a', 'na', 'none'].includes(normalized)) {
        return 'N/A'
    }

    return String(value).trim()
}

const vehicleParticularsData = computed(() => getVehicleParticularsRows(props.client, props.claim))
const driverLicenseData = computed(() => getDriverLicenseRows(props.client, props.claim))
const incidentData = computed(() => getIncidentDetailRows(props.incident))
const isBoth = computed(() => props.claim?.damage_type?.display_name === 'OD & TP')
const surveyVisitsData = computed(() => getSurveyVisitsRows(props.claim, props.surveyVisits))

const deputationDataRows = computed(() => [
    {
        cells: [
            { text: '1.', width: '30px' },
            { text: 'Deputation Date' },
            { text: props.client?.deputation_quotation?.deputation_date ?? '' }
        ]
    },
    {
        cells: [
            { text: '2.', width: '30px' },
            { text: 'Last Day of Document Received from Insurer' },
            { text: props.client?.deputation_quotation?.document_received_date ?? '' }
        ]
    },
])

const formatDate = (date) => {
    if (!date) return ''
    return formatAdDate(date)
}

const brandLogo = computed(() => import.meta.env.VITE_APP_LOGO || 'https://dummyimage.com/64x64/4f46e5/ffffff&text=GI')
const brandInitials = computed(() => {
    const source = (auth.user?.company_name || auth.user?.name || 'GI').trim()
    return source.split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
})
const reportMeta = computed(() => ({
    insurerName: props.claim?.insurer || auth.user?.company_name || 'Insurance Company',
    insurerAddress: auth.user?.address || 'Shantinagar, Kathmandu',
    submittedBy: auth.user?.name || 'Surveyor',
    submittedByOrg: auth.user?.company_name || import.meta.env.VITE_APP_NAME || 'Generic Insurance',
    surveyorLine: auth.user?.surveyor_no ? `Surveyor No.: ${auth.user.surveyor_no}` : '',
    dateLabel: formatAdDate(),
}))

const showAlertModal = ref(false)
const alertMessage = ref('')
const showAlert = (message) => {
    alertMessage.value = message
    showAlertModal.value = true
}

const downloadPDF = async () => {
    if (!reportContainer.value) return
    isGeneratingReport.value = true
    try {
        const clientName = props.client?.c_name?.replace(/\s+/g, '_') || 'survey'
        const date = new Date().toISOString().split('T')[0]
        await generatePDF(reportContainer.value, `${clientName}_Preliminary_Report_${date}.pdf`, { openInNewTab: true })
    } catch (error) {
        showAlert('Failed to generate PDF: ' + error.message)
    } finally {
        isGeneratingReport.value = false
    }
}

defineExpose({
    reportContainer
})
</script>
