<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="dragon-fruit-farming-insurance-schedule"
    fallback-title="ड्रागन फ्रुट खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="ड्रागन फ्रुट खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="ड्रागन फ्रुट खेती लगाइएको स्थान"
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
    :location-address="data.dragonFruitLocation"
    :location-province="data.dragonFruitProvince"
    :location-district="data.dragonFruitDistrict"
    :location-municipality="data.dragonFruitMunicipality"
    :location-ward-number="data.dragonFruitWardNumber"
    :location-tole="data.dragonFruitTole"
    :location-tail-value="data.dragonFruitKittaNumber"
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
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
