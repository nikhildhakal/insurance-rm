<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="horse-insurance-schedule"
    fallback-title="घोडा बीमालेख"
    show-dynamic-tables
    location-title="घोडाको तबेला रहेको स्थान :"
    location-tail-label="कित्ता नं."
    owner-show-occupation
    policy-total-count-label="कुल पशुधन संख्या"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.horseLocation"
    :location-province="data.horseProvince"
    :location-district="data.horseDistrict"
    :location-municipality="data.horseMunicipality"
    :location-ward-number="data.horseWardNumber"
    :location-tole="data.horseTole"
    :location-tail-value="data.horseKittaNumber"
    :policy-total-count-value="data.totalHorseCount"
    :policy-extra-rows="policyExtraRows"
  />
</template>

<script setup>
import { computed } from 'vue'
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const policyExtraRows = computed(() => [
  { label: 'कुल बीमाङ्क रु', value: props.data.totalSumInsured },
])
</script>
