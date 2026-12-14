<template>
    <div class="max-w-6xl">
        <div v-if="loading" class="rounded border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">
            Loading report data...
        </div>

        <div v-else-if="error" class="rounded border border-red-200 bg-red-50 p-8 text-center text-sm text-red-700">
            Failed to load report data.
        </div>

        <ReportDocument v-else :client="filteredClient" :claim="selectedClaim" :policy="policy" :vehicle="vehicle" :license="license"
            :police-report="policeReport" :incident="incident" :survey-visits="surveyVisits" :refresh-data="refresh" />
    </div>
</template>

<script setup>
import { computed, toRef } from 'vue'
import { useReportData } from '../../composables/useReportData'
import ReportDocument from './ReportDocument.vue'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    }
})

const {
    client,
    claim,
    policy,
    vehicle,
    license,
    policeReport,
    incident,
    surveyVisits,
    refresh,
    loading,
    error
} = useReportData(toRef(props, 'clientId'))

const selectedClaim = computed(() => {
    return claim.value
})

const buildLossAssessmentSummary = (items) => {
    const grouped = (Array.isArray(items) ? items : []).reduce((acc, item) => {
        const type = String(item?.type || 'OD').toUpperCase()
        if (!acc[type]) {
            acc[type] = { type, total_claimed: 0, total_assessed: 0 }
        }

        acc[type].total_claimed += Number(item?.claimed_amount ?? 0) || 0
        acc[type].total_assessed += Number(item?.assessed_amount ?? 0) || 0
        return acc
    }, {})

    return Object.values(grouped)
}

const filteredClient = computed(() => {
    const selectedClaimId = selectedClaim.value?.id ? Number(selectedClaim.value.id) : null
    const lossAssessmentItems = Array.isArray(client.value?.loss_assessment_items)
        ? client.value.loss_assessment_items.filter((item) => {
            if (!selectedClaimId) return true
            if (item?.claim_id == null) return true
            return Number(item.claim_id) === selectedClaimId
        })
        : []
    const lossAssessmentSummary = buildLossAssessmentSummary(lossAssessmentItems)

    return {
        ...client.value,
        claims: Array.isArray(client.value?.claims)
            ? client.value.claims.filter((item) => !selectedClaimId || Number(item?.id) === selectedClaimId)
            : [],
        loss_assessment_items: lossAssessmentItems,
        lossAssessmentItems,
        loss_assessment_summary: lossAssessmentSummary,
        lossAssessmentSummary: lossAssessmentSummary
    }
})
</script>
