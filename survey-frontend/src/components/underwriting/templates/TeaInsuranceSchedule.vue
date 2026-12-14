<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="tea-insurance-schedule"
    fallback-title="चिया खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="चिया खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="चिया खेती लगाइएको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    policy-total-count-label="जम्मा बोट (गाँज) संख्या"
    show-variety
    show-terms
    expanded-terms
    owner-show-email
    variety-value="संलग्न सूची बमोजिम"
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.teaLocation"
    :location-province="data.teaProvince"
    :location-district="data.teaDistrict"
    :location-municipality="data.teaMunicipality"
    :location-ward-number="data.teaWardNumber"
    :location-tole="data.teaTole"
    :location-tail-value="data.teaKittaNumber"
    :policy-total-count-value="data.totalPlantCount"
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
  { label: 'चिया खेती गरिएको जम्मा क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
