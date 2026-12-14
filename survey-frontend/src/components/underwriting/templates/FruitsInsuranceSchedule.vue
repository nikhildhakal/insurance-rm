<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="fruits-insurance-schedule"
    fallback-title="फलफूल खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="फलफूल खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="फलफूल खेती लगाइएको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    policy-total-count-label="जम्मा बोट संख्या"
    show-variety
    show-terms
    expanded-terms
    owner-show-email
    variety-value="संलग्न सूची बमोजिम"
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.fruitsLocation"
    :location-province="data.fruitsProvince"
    :location-district="data.fruitsDistrict"
    :location-municipality="data.fruitsMunicipality"
    :location-ward-number="data.fruitsWardNumber"
    :location-tole="data.fruitsTole"
    :location-tail-value="data.fruitsKittaNumber"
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
  { label: 'बाली लगाइएको जम्मा क्षेत्रफल', value: props.data.cultivatedArea },
])
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
