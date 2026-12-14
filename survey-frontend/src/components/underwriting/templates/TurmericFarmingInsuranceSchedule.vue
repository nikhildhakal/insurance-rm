<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="turmeric-farming-insurance-schedule"
    fallback-title="बेसार खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="बेसार खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="बेसार खेती लगाइएको स्थान"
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
    :location-address="data.turmericLocation"
    :location-province="data.turmericProvince"
    :location-district="data.turmericDistrict"
    :location-municipality="data.turmericMunicipality"
    :location-ward-number="data.turmericWardNumber"
    :location-tole="data.turmericTole"
    :location-tail-value="data.turmericKittaNumber"
    :terms-footer="termsFooter"
  />
</template>

<script setup>
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'

defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
