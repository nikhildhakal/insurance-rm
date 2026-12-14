<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="pig-insurance-schedule"
    fallback-title="बङ्गुर बीमालेख"
    show-dynamic-tables
    owner-name-label="पशु धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स"
    location-title="गोठ रहेको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स"
    policy-total-count-label="कुल पशुधन संख्या"
    show-terms
    expanded-terms
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.pigLocation"
    :location-province="data.pigProvince"
    :location-district="data.pigDistrict"
    :location-municipality="data.pigMunicipality"
    :location-ward-number="data.pigWardNumber"
    :location-tole="data.pigTole"
    :policy-total-count-value="data.totalPigCount"
    :policy-extra-rows="policyExtraRows"
    :terms-footer="termsFooter"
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
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
