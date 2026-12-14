<template>
    <div class="max-w-6xl">
        <div v-if="loading" class="rounded border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">
            Loading report data...
        </div>

        <div v-else-if="error" class="rounded border border-red-200 bg-red-50 p-8 text-center text-sm text-red-700">
            Failed to load report data.
        </div>

        <NoClaimReportDocument
            v-else
            ref="documentRef"
            :client="client"
            :claim="noClaimClaim"
            :policy="policy"
            :vehicle="vehicle"
            :survey-visits="surveyVisits"
            :refresh-data="refresh"
            @report-submitted="emit('report-submitted', $event)"
        />
    </div>
</template>

<script setup>
import { computed, ref, toRef } from 'vue'
import { useReportData } from '@/composables/useReportData'
import NoClaimReportDocument from './NoClaimReportDocument.vue'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    }
})

const emit = defineEmits(['report-submitted'])
const documentRef = ref(null)

const {
    client,
    policy,
    vehicle,
    surveyVisits,
    loading,
    error
} = useReportData(toRef(props, 'clientId'))

const noClaimClaim = computed(() =>
    client.value?.no_claims?.[0]?.claim
    || client.value?.claims?.find(item => item?.sub_type === 'no_claim')
    || {}
)

defineExpose({
    mainReportContainer: computed(() => documentRef.value?.mainReportContainer ?? null)
})
</script>
