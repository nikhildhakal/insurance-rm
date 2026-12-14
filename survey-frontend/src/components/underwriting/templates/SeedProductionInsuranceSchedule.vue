<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="seed-production-insurance-schedule"
    fallback-title="अन्न बिउ बाली उत्पादन बीमालेख"
    show-dynamic-tables
    owner-name-label="धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="अन्न बिउ बाली लगाइएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    variety-value="संलग्न सूची बमोजिम"
    show-variety
    show-terms
    :use-default-terms-content="false"
    :variety-rows="varietyRows"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.seedLocation"
    :location-province="data.seedProvince"
    :location-district="data.seedDistrict"
    :location-municipality="data.seedMunicipality"
    :location-ward-number="data.seedWardNumber"
    :location-tole="data.seedTole"
    :location-tail-value="data.seedKittaNumber"
    :policy-extra-rows="policyExtraRows"
    :policy-extra-paragraphs="policyExtraParagraphs"
    :terms-footer="termsFooter"
  >
    <template #afterLowerGrid>
      <InfoRow
        label="समूह (बीउ भण्डार सम्बन्धी) संस्था भए / नभएको"
        :value="data.seedGroupStatus"
      />
    </template>
  </AgricultureInsuranceScheduleLayout>
</template>

<script setup>
import { computed } from 'vue'
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'
import InfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const varietyRows = computed(() => [
  { label: 'अन्न बालिको नाम', value: props.data.seedCropName || '(खुलाउनुपर्ने)' },
  { label: 'जात', value: 'संलग्न सूची बमोजिम' },
])

const policyExtraRows = computed(() => [
  { label: 'बिउ बाली लगाएको जम्मा क्षेत्रफल (हेक्टर)', value: props.data.cultivatedArea },
])

const policyExtraParagraphs = [
  'बीमाङ्क रकम = I + II',
  'I = क्षेत्रफलबाट उत्पादन हुने परिमाण',
  'II = प्रति टनको वास्तविक मूल्य',
]

const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
