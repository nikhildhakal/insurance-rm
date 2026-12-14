<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="paddy-insurance-schedule"
    fallback-title="धानबाली बीमालेख"
    show-dynamic-tables
    owner-name-label="धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="धान खेती लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    variety-value="संलग्न सूची बमोजिम"
    show-variety
    owner-show-email
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.paddyLocation"
    :location-province="data.paddyProvince"
    :location-district="data.paddyDistrict"
    :location-municipality="data.paddyMunicipality"
    :location-ward-number="data.paddyWardNumber"
    :location-tole="data.paddyTole"
    :location-tail-value="data.paddyKittaNumber"
    :policy-extra-rows="policyExtraRows"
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
</script>
