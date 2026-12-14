<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="mentha-farming-insurance-schedule"
    fallback-title="पुदिना खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="पुदिना खेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="पुदिना खेती लगाइएको स्थान"
    location-leading-label="बीमाको प्रकार"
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
    :location-leading-value="data.insuranceType"
    :location-address="data.menthaLocation"
    :location-province="data.menthaProvince"
    :location-district="data.menthaDistrict"
    :location-municipality="data.menthaMunicipality"
    :location-ward-number="data.menthaWardNumber"
    :location-tole="data.menthaTole"
    :location-tail-value="data.menthaKittaNumber"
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
const termsFooter =
  'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
