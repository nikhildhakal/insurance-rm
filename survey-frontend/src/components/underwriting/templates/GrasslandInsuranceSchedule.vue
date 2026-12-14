<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="grassland-insurance-schedule"
    fallback-title="घाँसेबाली बीमालेख"
    show-dynamic-tables
    owner-name-label="घाँसेबाली धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="बीमा गरिएको घाँसेबालीको स्थान"
    location-leading-label="घाँसेबाली बीमा"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    show-variety
    show-terms
    expanded-terms
    owner-show-email
    variety-value="संलग्न सूची बमोजिम"
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-leading-value="data.grasslandInsuranceType"
    :location-address="data.grasslandLocation"
    :location-province="data.grasslandProvince"
    :location-district="data.grasslandDistrict"
    :location-municipality="data.grasslandMunicipality"
    :location-ward-number="data.grasslandWardNumber"
    :location-tole="data.grasslandTole"
    :location-tail-value="data.grasslandKittaNumber"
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
  { label: 'बीमा गरिएको जम्मा क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
