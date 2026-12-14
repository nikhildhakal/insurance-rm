<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="banana-insurance-schedule"
    fallback-title="केरा खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="केरा खेती धनीको नाम"
    owner-province-label="प्रदेश"
    location-title="केरा खेती लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-tail-label="कित्ता नं."
    crop-name="केरा"
    show-variety
    show-terms
    owner-show-email
    compact-authorization
    variety-value="संलग्न सूची बमोजिम"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.bananaLocation"
    :location-province="data.bananaProvince"
    :location-district="data.bananaDistrict"
    :location-municipality="data.bananaMunicipality"
    :location-ward-number="data.bananaWardNumber"
    :location-tole="data.bananaTole"
    :location-tail-value="data.bananaKittaNumber"
    :policy-extra-rows="policyExtraRows"
    :policy-extra-paragraphs="policyExtraParagraphs"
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
  { label: 'केरा बाली लगाइएको जम्मा क्षेत्रफल (हेक्टर)', value: props.data.cultivatedArea },
])
const policyExtraParagraphs = [
  'बीमाङ्क = I + II',
  '(बीमालेखको शर्तको बुँदा नं. १० “क” बमोजिम कायम गर्ने)',
]
</script>
