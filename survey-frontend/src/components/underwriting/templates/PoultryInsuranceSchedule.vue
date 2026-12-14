<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="poultry-insurance-schedule"
    fallback-title="पन्छी बीमालेख"
    show-dynamic-tables
    owner-name-label="पन्छी धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="पन्छी रहेको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    policy-total-count-label="कुल पन्छी संख्या"
    show-terms
    expanded-terms
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.poultryLocation"
    :location-province="data.poultryProvince"
    :location-district="data.poultryDistrict"
    :location-municipality="data.poultryMunicipality"
    :location-ward-number="data.poultryWardNumber"
    :location-tole="data.poultryTole"
    :policy-total-count-value="data.totalPoultryCount"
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
  'कुल पशुधन संख्या, कुल बीमाङ्क रु र कुल बीमाशुल्क संलग्न “बीमित पशुधनको विवरण तालिका” मा उल्लेख भए बमोजिम कायम गरिएको ।'
</script>
