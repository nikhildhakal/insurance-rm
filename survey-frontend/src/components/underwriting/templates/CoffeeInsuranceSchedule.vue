<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="coffee-insurance-schedule"
    fallback-title="कफी खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="कफी खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="कफी खेती लगाइएको स्थान"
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
    :location-address="data.coffeeLocation"
    :location-province="data.coffeeProvince"
    :location-district="data.coffeeDistrict"
    :location-municipality="data.coffeeMunicipality"
    :location-ward-number="data.coffeeWardNumber"
    :location-tole="data.coffeeTole"
    :location-tail-value="data.coffeeKittaNumber"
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
  { label: 'कफी लगाइएको जम्मा क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
