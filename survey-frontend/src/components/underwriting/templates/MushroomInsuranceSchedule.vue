<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="mushroom-insurance-schedule"
    fallback-title="च्याउखेती बीमालेखको"
    show-dynamic-tables
    owner-name-label="च्याउखेती धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    variety-label="च्याउको जात"
    location-title="च्याउखेती गरिएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    location-tail-label="कित्ता नं."
    total-sum-insured-label="कुल बीमाङ्क (I + II + III)"
    show-variety
    show-terms
    expanded-terms
    :data="data"
    :selected-product="selectedProduct"
    variety-value="संलग्न सूची बमोजिम"
    :location-address="data.mushroomLocation"
    :location-province="data.mushroomProvince"
    :location-district="data.mushroomDistrict"
    :location-municipality="data.mushroomMunicipality"
    :location-ward-number="data.mushroomWardNumber"
    :location-tole="data.mushroomTole"
    :location-tail-value="data.mushroomKittaNumber"
    :policy-extra-paragraphs="policyExtraParagraphs"
    :terms-intro="termsIntro"
    :terms-notices="termsNotices"
    :terms-items="termsItems"
    :terms-footer="termsFooter"
  />
</template>

<script setup>
import { computed } from 'vue'
import { toNepaliDigits } from '@/lib/nepaliNumbers'
import AgricultureInsuranceScheduleLayout from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayout.vue'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const display = (value) => toNepaliDigits(String(value ?? '').trim())
const amountText = (value) =>
  `रु.${value === '' || value === null || value === undefined ? '' : ` ${display(value)}`}`

const policyExtraParagraphs = computed(() => [
  `उत्पादन सामग्रीको वास्तविक मूल्य = ${amountText(props.data.productionMaterialValue)} (I)`,
  `मेशिनरी औजारको वास्तविक मूल्य = ${amountText(props.data.machineryToolsValue)} (II)`,
  `टहरा खर्च तथा व्यवस्थापन खर्च = ${amountText(props.data.shedManagementCost)} (III)`,
])
const termsIntro = 'बीमितले उपलब्ध गराएको प्रस्ताव फारम बमोजिमका च्याउ खेतीको जोखिम बीमा ।'
const termsNotices = [
  '* यस बीमालेख अन्तर्गत कृषकको रु. २,००,०००/– को दुर्घटना बीमा (मृत्यु सुरक्षा मात्र) समावेश गरिएको छ ।',
]
const termsItems = [
  'यस बीमालेखमा हुलदङ्गा तथा हडताल, द्वेषपूर्ण कार्य तथा आतंकवादको जोखिम समावेश गरिएको छैन ।',
  'बीमा अवधिभर यो बन्देज लगाइएको छ कि, उल्लिखित बीमा गरिएको सम्पत्तिको विवरणमा कुनै फेरबदल भएमा बीमकलाई अनिवार्य रूपमा लिखित जानकारी गराउनु पर्नेछ ।',
]
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
