<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="fish-insurance-schedule"
    fallback-title="माछा बीमालेख"
    show-dynamic-tables
    owner-name-label="माछा धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    location-title="पोखरी रहेको स्थान"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    policy-total-count-label="कुल पशुधन संख्या"
    inline-schedule-title
    show-terms
    expanded-terms
    :authorization-field-order="['name', 'designation', 'signature', 'date']"
    :data="data"
    :selected-product="selectedProduct"
    :location-address="data.fishLocation"
    :location-province="data.fishProvince"
    :location-district="data.fishDistrict"
    :location-municipality="data.fishMunicipality"
    :location-ward-number="data.fishWardNumber"
    :location-tole="data.fishTole"
    :policy-total-count-value="data.totalFishCount"
    :terms-intro="termsIntro"
    :terms-notices="termsNotices"
    :terms-items="termsItems"
    :terms-footer="termsFooter"
    :note-text="noteText"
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

const termsIntro = computed(() => {
  const description = toNepaliDigits(String(props.data.insuredFishDescription ?? '').trim())
  return `बीमितले उपलब्ध गराएको संलग्न सूची बमोजिमका${description ? ` ${description}` : ''} माछाको जोखिम बीमा ।`
})
const termsNotices = [
  '* कृषकको दुर्घटना बीमा अन्तर्गत रु. दुई लाखको परिमार्जित माछा बीमालेखको परिच्छेद-२ को अतिरिक्त सुविधाहरु समेत समावेश गरिएको छ ।',
]
const termsItems = [
  'यस बीमालेखमा हुलदङ्गा तथा हडताल, द्वेषपूर्ण कार्य तथा आतंकवादको जोखिम समावेश गरिएको छैन ।',
  'बीमा अवधिभर यो बन्देज लगाइएको छ कि, उल्लिखित बीमा गरिएको पशुधनको विवरणमा कुनै फेरबदल भएमा बीमकलाई अनिवार्य रूपमा लिखित जानकारी गराउनु पर्नेछ ।',
]
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
const noteText =
  'कुल पशुधन संख्या, कुल बीमाङ्क रु. र कुल बीमाशुल्क संलग्न “बीमित पशुधनको विवरण तालिका” मा उल्लेख भए बमोजिम कायम गरिएको ।'
</script>
