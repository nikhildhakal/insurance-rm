<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="goat-insurance-schedule"
    fallback-title="बाख्रा बीमालेख"
    show-dynamic-tables
    location-title="बाख्राको गोठ रहेको स्थान :"
    location-tail-label="कित्ता नं."
    owner-show-occupation
    policy-total-count-label="कुल पशुधन संख्या"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.goatLocation"
    :location-province="data.goatProvince"
    :location-district="data.goatDistrict"
    :location-municipality="data.goatMunicipality"
    :location-ward-number="data.goatWardNumber"
    :location-tole="data.goatTole"
    :location-tail-value="data.goatKittaNumber"
    :policy-total-count-value="data.totalGoatCount"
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
