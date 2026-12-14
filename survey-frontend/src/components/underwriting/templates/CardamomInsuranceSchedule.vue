<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="cardamom-insurance-schedule"
    fallback-title="अलैंची खेती बीमालेख"
    show-dynamic-tables
    owner-name-label="अलैंची खेती धनीको नाम"
    owner-province-label="प्रदेश"
    location-title="अलैंची खेती लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-tail-label="कित्ता नं."
    crop-name="अलैंची"
    show-variety
    show-terms
    show-accident-cover-note
    owner-show-email
    compact-authorization
    variety-value="संलग्न सूची बमोजिम"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.cardamomLocation"
    :location-province="data.cardamomProvince"
    :location-district="data.cardamomDistrict"
    :location-municipality="data.cardamomMunicipality"
    :location-ward-number="data.cardamomWardNumber"
    :location-tole="data.cardamomTole"
    :location-tail-value="data.cardamomKittaNumber"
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
  { label: 'अलैंची बाली लगाइएको जम्मा क्षेत्रफल (हेक्टर)', value: props.data.cultivatedArea },
  { label: 'प्रति बोट (गाज) बीमाङ्क रकम रु.', value: props.data.perPlantSumInsured },
  { label: 'जम्मा बोट (गाज) संख्या', value: props.data.totalPlantCount },
])
</script>
