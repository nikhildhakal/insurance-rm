<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="walnut-farming-insurance-schedule"
    fallback-title="ओखर खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="ओखर खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="ओखर खेती लगाइएको स्थान"
    location-leading-label="खेतीको प्रकार"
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
    :location-leading-value="data.farmingType"
    :location-address="data.walnutLocation"
    :location-province="data.walnutProvince"
    :location-district="data.walnutDistrict"
    :location-municipality="data.walnutMunicipality"
    :location-ward-number="data.walnutWardNumber"
    :location-tole="data.walnutTole"
    :location-tail-value="data.walnutKittaNumber"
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
  { label: 'क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
