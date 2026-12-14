<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="cattle-insurance-schedule"
    fallback-title="........... बीमालेख"
    show-dynamic-tables
    owner-name-label="पशुधनीको नाम"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="पशुधन रहेको स्थान :"
    location-municipality-label="न.पा./गा.वि.स."
    policy-agent-heading="अभिकर्ता :"
    policy-agent-name-label="नाम"
    policy-total-count-label="कुल पशुधन संख्या"
    premium-mode="cattle"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.cattleLocation"
    :location-province="data.cattleZone"
    :location-district="data.cattleDistrict"
    :location-municipality="data.cattleMunicipality"
    :location-ward-number="data.cattleWardNumber"
    :location-tole="data.cattleTole"
    :policy-total-count-value="data.totalCattleCount"
    :note-text="noteText"
  />
</template>

<script setup>
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'

defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const noteText =
  'कुल पशुधन संख्या, कुल बीमाङ्क रु. र कुल बीमाशुल्क संलग्न “बीमित पशुधनको विवरण तालिका” मा उल्लेख भए बमोजिम कायम गरिएको।'
</script>
