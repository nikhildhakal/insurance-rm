<template>
  <AgricultureInsuranceScheduleLayout
    schedule-class="honey-bee-insurance-schedule"
    fallback-title="मौरी बीमालेख"
    show-dynamic-tables
    owner-name-label="मौरी धनीको नाम"
    owner-province-label="प्रदेश"
    owner-municipality-label="न.पा./गा.वि.स."
    variety-label="मौरीको किसिम"
    location-title="मौरी पालन गरिएको स्थान :"
    location-province-label="प्रदेश"
    location-municipality-label="न.पा./गा.वि.स."
    total-sum-insured-label="कुल बीमाङ्क (I + II + III)"
    show-variety
    variety-after-period
    show-terms
    expanded-terms
    :data="data"
    :selected-product="selectedProduct"
    variety-value="संलग्न सूची बमोजिम"
    :location-address="data.beeLocation"
    :location-province="data.beeProvince"
    :location-district="data.beeDistrict"
    :location-municipality="data.beeMunicipality"
    :location-ward-number="data.beeWardNumber"
    :location-tole="data.beeTole"
    :policy-extra-paragraphs="policyExtraParagraphs"
    :terms-intro="termsIntro"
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
  `प्रति मौरी घारको दररेट सहितको वास्तविक खरिद मूल्य=${amountText(props.data.hivePurchasePrice)} (I)`,
  `प्रति मौरी गोलाको सहितको वास्तविक खरिद मूल्य=${amountText(props.data.colonyPurchasePrice)} (II)`,
  `औसत प्रति मौरी घार पालन तथा व्यवस्थापन खर्च=${amountText(props.data.managementCost)} (III)`,
])
const termsIntro = computed(() => {
  const description = String(props.data.insuredBeeDescription ?? '').trim()
  const hiveCount = display(props.data.totalHiveCount)
  const insuredDescription = description
    ? display(description)
    : hiveCount
      ? `${hiveCount} वटा मौरी/घार`
      : 'मौरी/घार'
  return `बीमितले उपलब्ध गराएको संलग्न सूची बमोजिमका ${insuredDescription}को जोखिम बीमा ।`
})
const termsItems = [
  'यस बीमालेखमा हुलदङ्गा तथा हडताल, द्वेषपूर्ण कार्य तथा आतंकवादको जोखिम समावेश गरिएको छैन ।',
  'बीमा अवधिभर यो बन्देज लगाइएको छ कि, उल्लिखित बीमा गरिएको पशुधनको विवरणमा कुनै फेरबदल भएमा बीमकलाई अनिवार्य रूपमा लिखित जानकारी गराउनु पर्नेछ ।',
  'प्रति मौरी/घार (घार स्टेन्ड) सहितको खरिद मूल्य रु. ३,३६०/–, प्रति मौरीको गोला खरिद मूल्य रु. ४,८००/– र औसत प्रति मौरी/घार पालन तथा व्यवस्थापन खर्च रु. ५००/– (प्रति मौरी/घार बीमाङ्क रकम जम्मा रु. ८,६६०/–) ।',
]
const termsFooter = 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
</script>
