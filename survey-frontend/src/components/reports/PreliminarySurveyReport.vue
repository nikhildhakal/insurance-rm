<template>
    <div class="max-w-6xl">
        <div v-if="loading" class="rounded border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">
            Loading preliminary report data...
        </div>

        <div v-else-if="error" class="rounded border border-red-200 bg-red-50 p-8 text-center text-sm text-red-700">
            Failed to load preliminary report data.
        </div>

        <PreliminaryReportDocument v-else :client="client" :claim="claim" :policy="policy" :vehicle="vehicle"
            :license="license" :police-report="policeReport" :incident="incident" :survey-visits="surveyVisits" />
    </div>
</template>

<script setup>
import { toRef } from 'vue'
import { useReportData } from '../../composables/useReportData'
import PreliminaryReportDocument from './PreliminaryReportDocument.vue'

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
    loading,
    error
} = useReportData(toRef(props, 'clientId'))
</script>
