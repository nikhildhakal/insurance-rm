<template>
  <article class="cash-in-transit-schedule watermarked-schedule" lang="ne">
    <section class="cash-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
      <h1>नगद परिवहन बीमालेखको अनुसूची</h1>
      <section class="intro">
        <p>
          यस बीमालेखको अनुसूचीमा नाम उल्लेख भएको बीमितले अनुसूचीमा उल्लेखित मितिमा
          {{ np(data.companyName || '..................................') }} (यसपछि “कम्पनी” भनिने) लाई बीमाशुल्क भुक्तानी गरेको वा
          भुक्तानी गर्न सहमति जनाएको छ। यस करारको आधार मानिने बीमा प्रस्ताव तथा घोषणाका आधारमा,
          बीमाको सम्पूर्ण अवधिभित्र बीमालेखले समेटेको प्रकृतिको कुनै घटना, नोक्सानी वा क्षति भएमा
          कम्पनीले यस बीमालेखमा उल्लेखित सीमाभित्र रही बीमितलाई क्षतिपूर्ति प्रदान गर्नेछ।
        </p>
        <p>
          <strong>परिभाषा :</strong> “नगद” भन्नाले नगद रकम, बैंक ड्राफ्ट, बैंक नोट, चेक, हुलाक आदेश,
          धनादेश तथा प्रचलित हुलाक टिकटलाई जनाउँछ। “बैंक” भन्नाले सबै प्रकारका बैंक, हुलाक कार्यालय,
          सरकारी कोष वा “बैंक” भनी तोकिएको कुनै पनि संस्थालाई जनाउँछ।
        </p>
      </section>

      <section class="main-box">
        <div class="summary-grid">
          <div class="insured">
            <strong>बीमित :</strong>
            <p>{{ np(data.insuredName) }}</p>
            <p>{{ addressText }}</p>
          </div>
          <div class="metadata">
            <dl>
              <template v-for="row in metaRows" :key="row.label"
                ><dt>{{ row.label }}</dt>
                <dd>:</dd>
                <dd>{{ row.value }}</dd></template
              >
            </dl>
          </div>
        </div>
        <div class="detail-premium-grid">
          <div class="details">
            <div>
              <span>प्रस्ताव मिति :</span><b>{{ np(data.proposalDate) }}</b
              ><span>विजक नं :</span><b>{{ np(data.invoiceNumber) }}</b>
            </div>
            <p><strong>व्यवसाय :</strong> {{ np(data.business) }}</p>
            <p><strong>प्रयोग हुने ठाउँ :</strong> {{ np(data.placeOfUse) }}</p>
          </div>
          <div class="premium">
            <div v-for="row in premiumRows" :key="row.label">
              <span>{{ np(row.label) }}</span
              ><b>{{ row.rate }}</b
              ><em>{{ row.amount }}</em>
            </div>
          </div>
        </div>

        <DynamicScheduleAttachment :data="data" inline />

        <section class="notes">
          <p>कुनै एक हानी-नोक्सानी सम्बन्धमा कम्पनीको दायित्व तोकिएको हदभन्दा बढी हुने छैन ।</p>
          <p>अतिरिक्त प्रतिबन्ध (यदि कुनै छ भने): {{ np(data.generalTemplate || '-') }}</p>
          <strong
            >नगद दाखिला गरेको विवरण प्रत्येक महिनाको अन्त्यमा कम्पनीलाई जानकारी गराउनुपर्नेछ
            ।</strong
          >
        </section>
      </section>
      <footer>
        <div>
          <p>निमित्त: {{ np(data.companyName || '..................................') }}</p>
        </div>
        <div>
          <p>अधिकार प्राप्त हस्ताक्षर</p>
          <p>नाम : {{ np(data.authorizedName) }}</p>
          <p>पद: {{ np(data.authorizedDesignation) }}</p>
        </div>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const np = (value) => toNepaliDigits(value ?? '')
const rateValue = (value) => {
  if (value === '' || value == null) return ''
  const text = toEnglishDigits(value).trim().replace(/%$/, '').replace(/,/g, '')
  const numericRate = Number(text)
  return Number.isFinite(numericRate) ? np(numericRate.toFixed(2)) : np(value)
}
const percentage = (value) => {
  const displayed = rateValue(value).trim().replace(/%$/, '')
  return displayed ? `${displayed}%` : ''
}
const addressText = computed(() => np(props.data.insuredAddress))
const metaRows = computed(() => [
  { label: 'बीमालेख नं.', value: toEnglishDigits(props.data.policyNumber ?? '') },
  { label: 'अभिकर्ता / वि. अ.', value: agentDo.value },
  { label: 'जारी स्थान', value: np(props.data.issuePlace) },
  { label: 'जारी मिति', value: np(props.data.issueDate) },
  { label: 'जारी समय', value: np(props.data.issueTime) },
  {
    label: 'बीमा अवधि',
    value: `${np(props.data.periodFrom)} देखि ${np(props.data.periodTo)} सम्म`,
  },
])
const fallbackPremiumRows = computed(() => [
  { label: 'शुरु बीमाशुल्क', rate: '', amount: np(props.data.grossPremium) },
  {
    label: 'प्रत्यक्ष छुट',
    rate: percentage(props.data.discountRate),
    amount: `(${np(props.data.discountAmount)})`,
  },
  { label: 'जम्मा', rate: '', amount: np(props.data.premiumAfterDiscount) },
  { label: 'थप टिकट दस्तुर रु.', rate: '', amount: np(props.data.stampDuty) },
  {
    label: `थप ${rateValue(props.data.vatRate || 13)}% मू. अ. कर. रु.`,
    rate: '',
    amount: np(props.data.vatAmount),
  },
  { label: 'कुल जम्मा रु.', rate: '', amount: np(props.data.totalPremium) },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: percentage(row?.rate),
    amount: np(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above.
const premiumRows = computed(() => withoutZeroAmountRows(rawPremiumRows.value))
const agentDo = useScheduleAgentDo(() => np(props.data.agencyName))
</script>

<style scoped>
.cash-in-transit-schedule {
  width: 210mm;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.3;
}
.cash-page {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 6mm 9mm 7mm;
  background: #fff;
}
.cash-page h1 {
  margin: 0 0 2mm;
  text-align: center;
  font-size: 14px;
}
.intro {
  border: 2px solid #111;
  padding: 1mm;
  font-weight: 600;
  text-align: justify;
}
.intro p {
  margin: 0 0 1mm;
}
.main-box {
  border: 2px solid #111;
  border-top: 0;
  font-weight: 600;
}
.summary-grid {
  display: grid;
  grid-template-columns: 45% 55%;
  min-height: 34mm;
  border-bottom: 1px solid #111;
}
.insured {
  padding: 2mm;
  border-right: 1px solid #111;
}
.insured p {
  margin: 2mm 0 0;
}
.metadata {
  padding: 2mm;
}
.metadata dl {
  display: grid;
  grid-template-columns: 31mm 3mm 1fr;
  margin: 0;
  row-gap: 1mm;
}
.metadata dt,
.metadata dd {
  margin: 0;
}
.detail-premium-grid {
  display: grid;
  grid-template-columns: 45% 55%;
  min-height: 43mm;
  border-bottom: 1px solid #111;
}
.details {
  border-right: 1px solid #111;
}
.details > div {
  display: grid;
  grid-template-columns: auto 1fr auto 1fr;
  padding: 2mm;
  border-bottom: 1px solid #111;
}
.details p {
  min-height: 10mm;
  margin: 0;
  padding: 2mm;
  border-bottom: 1px solid #111;
}
.details p:last-child {
  border-bottom: 0;
}
.premium {
  padding: 1mm;
}
.premium > div {
  display: grid;
  grid-template-columns: 1fr 14mm 26mm;
  min-height: 5.5mm;
  align-items: center;
}
.premium b,
.premium em {
  text-align: right;
  font-style: normal;
}
.premium > div:last-child {
  font-weight: 700;
  text-decoration: underline;
}
.notes {
  padding: 1mm;
}
.notes p {
  margin: 0 0 1mm;
}
.cash-page > footer {
  display: grid;
  grid-template-columns: 65% 35%;
  padding: 3mm 6mm;
}
.cash-page > footer p {
  margin: 0 0 2mm;
}
.cash-page > footer > div:last-child > p:first-child {
  margin-top: 8mm;
  margin-bottom: 5mm;
}
@media print {
  .cash-page {
    break-after: auto;
    page-break-after: auto;
  }
}
</style>
