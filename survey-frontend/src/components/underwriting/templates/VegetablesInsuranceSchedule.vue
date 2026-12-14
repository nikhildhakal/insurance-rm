<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="vegetables-insurance-schedule"
    fallback-title="तरकारी खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="तरकारी खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="तरकारी खेती लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    variety-value="संलग्न सूची बमोजिम"
    show-variety
    show-terms
    owner-show-email
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.vegetablesLocation"
    :location-province="data.vegetablesProvince"
    :location-district="data.vegetablesDistrict"
    :location-municipality="data.vegetablesMunicipality"
    :location-ward-number="data.vegetablesWardNumber"
    :location-tole="data.vegetablesTole"
    :location-tail-value="data.vegetablesKittaNumber"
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
  { label: 'बाली लगाइएको जम्मा क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
