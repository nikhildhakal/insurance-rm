<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="potato-insurance-schedule"
    fallback-title="आलुखेती बीमालेख"
    show-dynamic-tables
    owner-name-label="धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="आलु खेती लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    variety-value="संलग्न सूची बमोजिम"
    show-variety
    show-terms
    expanded-terms
    owner-show-email
    :use-default-terms-content="false"
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.potatoLocation"
    :location-province="data.potatoProvince"
    :location-district="data.potatoDistrict"
    :location-municipality="data.potatoMunicipality"
    :location-ward-number="data.potatoWardNumber"
    :location-tole="data.potatoTole"
    :location-tail-value="data.potatoKittaNumber"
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
