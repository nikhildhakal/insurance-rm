<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="ostrich-insurance-schedule"
    fallback-title="अस्ट्रिच बीमालेख"
    show-dynamic-tables
    owner-name-label="अस्ट्रिच धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="अस्ट्रिच रहेको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    policy-total-count-label="कुल अस्ट्रिच संख्या"
    show-terms
    expanded-terms
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.ostrichLocation"
    :location-province="data.ostrichProvince"
    :location-district="data.ostrichDistrict"
    :location-municipality="data.ostrichMunicipality"
    :location-ward-number="data.ostrichWardNumber"
    :location-tole="data.ostrichTole"
    :policy-total-count-value="data.totalOstrichCount"
    :terms-footer="termsFooter"
    :note-text="noteText"
  />
</template>

<script setup>
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'

defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
const noteText =
  'कुल अस्ट्रिच संख्या, कुल बीमाङ्क रु र कुल बीमाशुल्क संलग्न “बीमित अस्ट्रिचको विवरण तालिका” मा उल्लेख भए बमोजिम कायम गरिएको ।'
</script>
