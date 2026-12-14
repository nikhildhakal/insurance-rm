<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="pheasant-kalij-insurance-schedule"
    fallback-title="घर पालुवा कालिज बीमालेख"
    show-dynamic-tables
    owner-name-label="घर पालुवा कालिज धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="खोर रहेको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    policy-total-count-label="कुल कालिज संख्या"
    show-terms
    expanded-terms
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.kalijLocation"
    :location-province="data.kalijProvince"
    :location-district="data.kalijDistrict"
    :location-municipality="data.kalijMunicipality"
    :location-ward-number="data.kalijWardNumber"
    :location-tole="data.kalijTole"
    :policy-total-count-value="data.totalKalijCount"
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

const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
const noteText =
  'कुल कालिज संख्या, कुल बीमाङ्क रु. र कुल बीमाशुल्क संलग्न “बीमित कालिजको विवरण तालिका” मा उल्लेख भए बमोजिम कायम गरिएको ।'
</script>
