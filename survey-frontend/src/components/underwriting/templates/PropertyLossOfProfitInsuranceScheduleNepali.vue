<template>
  <article class="property-loss-profit-schedule-ne watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />

    <section class="policy-wording">
      <h2>नाफा नोक्सानी (सम्पत्ति) बीमालेख</h2>
      <p>
        अनुसूचीमा उल्लेख गरिएका बीमितले यस अनुसूचीमा उल्लेख भएको बीमाशुल्क
        {{ value(data.companyName, '---------- इन्स्योरेन्स लिमिटेड') }} (यसपछि “कम्पनी” भनिएको) लाई
        तिरेको प्रतिफलमा, कम्पनीले (यसमा उल्लेख गरिएका वा पृष्ठाङ्कन गरिएका वा अन्यथा व्यक्त गरिएका विशेष
        शर्त तथा बहिष्करण, साथै परिसरमा सम्पत्तिमा बीमितको हित रक्षा गर्ने सम्पत्ति बीमालेख (यसपछि “सम्पत्ति
        बीमालेख” भनिएको) मा उल्लेख भएका शर्त तथा बहिष्करणको अधीनमा रही) सहमति जनाउँछ
      </p>
      <p>
        कि, परिसरमा बीमितले व्यवसायको प्रयोजनका लागि प्रयोग गरेको कुनै भवन वा अन्य सम्पत्ति वा त्यसको कुनै
        अंश सम्पत्ति बीमालेख अन्तर्गत रक्षावरण गरिएका जोखिमबाट नष्ट वा क्षति भएमा (यसरी भएको विनाश वा क्षतिलाई
        यसपछि “क्षति” भनिएको), र त्यसको परिणामस्वरूप परिसरमा बीमितले सञ्चालन गरेको व्यवसाय अवरुद्ध वा प्रभावित
        भएमा, कम्पनीले यस अनुसूचीको प्रत्येक वस्तुका सम्बन्धमा त्यस्तो अवरोध वा प्रभावबाट भएको नोक्सानीको
        रकम त्यसमा उल्लिखित व्यवस्था बमोजिम बीमितलाई भुक्तानी गर्नेछ, तर यस शर्तमा कि
      </p>
      <ol>
        <li>
          त्यस्तो क्षति बीमाशुल्क तिरेपछि अनुसूचीमा उल्लिखित बीमा अवधिभित्र वा बीमितले बीमालेख नवीकरणका
          लागि आवश्यक बीमाशुल्क तिरी कम्पनीले स्वीकार गरेको कुनै पछिल्लो अवधिभित्र जुनसुकै समयमा भएको
          हुनुपर्छ,
        </li>
        <li>
          क्षति भएको समयमा परिसरमा सम्पत्तिमा बीमितको हित रक्षा गर्ने सम्पत्ति बीमालेख त्यस्तो क्षतिविरुद्ध
          लागू रहेको हुनुपर्छ र त्यस अन्तर्गत भुक्तानी भइसकेको वा दायित्व स्वीकार गरिसकेको हुनुपर्छ । तर,
          तोकिएको रकमभन्दा कम नोक्सानीको दायित्व बहिष्करण गर्ने सम्पत्ति बीमालेखको व्यवस्थाका कारण मात्र त्यस
          बीमालेख अन्तर्गत भुक्तानी नभएको अवस्थामा यो व्यवस्था लागू हुने छैन,
        </li>
        <li>
          कम्पनीको दायित्व कुनै पनि अवस्थामा प्रत्येक वस्तुका सम्बन्धमा उक्त अनुसूचीमा बीमा गरिएको भनी
          उल्लेख भएको रकम, यसद्वारा बीमा गरिएको जम्मा बीमाङ्क रकम वा कम्पनीको तर्फबाट विधिवत् हस्ताक्षर
          गरिएको ज्ञापनपत्रद्वारा पछि प्रतिस्थापन गरिएको अन्य रकमभन्दा बढी हुने छैन ।
        </li>
      </ol>
    </section>

    <h2 class="schedule-title">अनुसूची</h2>

    <section class="schedule-frame">
      <div class="top-grid">
        <div class="insured-cell">
          <p><strong>बीमित:</strong></p>
          <p class="entry">{{ value(data.insuredName) }}</p>
          <p class="entry">{{ value(data.insuredAddress) }}</p>
          <template v-if="data.accountInsured || data.accountInsuredAddress">
            <p class="entry">खाता श्री/मे.स. {{ value(data.accountInsured) }}</p>
            <p class="entry">{{ value(data.accountInsuredAddress) }}</p>
          </template>
          <p v-if="data.careOf" class="entry">C/o : {{ value(data.careOf) }}</p>
        </div>
        <div class="reference-cell">
          <p><strong>बीमालेख नं:</strong> <span class="entry">{{ latin(data.policyNumber) }}</span></p>
          <p><strong>अभिकर्ता:</strong> <span class="entry">{{ value(agencyName) }}</span></p>
          <p><strong>जारी भएको स्थान:</strong> <span class="entry">{{ value(data.issuePlace) }}</span></p>
          <p>
            <strong>मिति र समय:</strong>
            <span class="entry">{{ value(data.issueDateTime) }}</span>
          </p>
        </div>
      </div>

      <dl class="detail-lines">
        <dt>व्यवसाय:</dt>
        <dd class="entry">{{ value(data.business) }}</dd>
        <dt>परिसर:</dt>
        <dd class="entry">{{ value(data.premises) }}</dd>
        <dt>क्षतिपूर्ति:</dt>
        <dd class="entry indemnity">{{ value(data.indemnity, defaultIndemnity) }}</dd>
        <dt>कटौती (Deductible Excess):</dt>
        <dd class="entry">{{ value(data.deductibleExcess) }}</dd>
        <dt>जम्मा बीमाङ्क: रु.</dt>
        <dd class="entry">{{ amount(data.totalSumInsured) }}</dd>
        <dt>क्षतिपूर्ति अवधि :</dt>
        <dd class="entry">{{ value(data.indemnityPeriod) }}</dd>
        <dt>बीमा अवधि : देखि:</dt>
        <dd class="entry">
          {{ value(data.periodFrom) }}&nbsp;&nbsp; सम्म: {{ value(data.periodTo) }}
        </dd>
      </dl>

      <section class="risk-premium-panel">
        <div class="perils">
          <strong>रक्षावरण गरिएका जोखिम:</strong>
          <p class="entry perils-text">{{ value(data.perilsCovered) }}</p>
        </div>
        <div class="premium-block">
          <div class="premium-heading">
            <strong class="rate-head">दर</strong>
            <strong class="amount-head">बीमाशुल्क रु:</strong>
          </div>
          <dl>
            <template v-for="row in premiumRows" :key="row.key">
              <dt :class="{ bold: row.bold }">{{ row.label }}</dt>
              <dd>{{ row.rate ? rateValue(row.rate) : '' }}</dd>
              <dd :class="{ bold: row.bold }">{{ amount(row.amount) }}</dd>
            </template>
          </dl>
        </div>
      </section>

      <section class="coverage-box">
        {{ np(data.coverageStatement) || defaultCoverageStatement }}
      </section>
    </section>

    <footer class="schedule-footer">
      <p>
        यसको साक्षी स्वरूप, कम्पनीको तर्फबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्ति(हरू) ले यहाँ
        आफ्नो/आफ्नो हस्ताक्षर गरेको छ ।
      </p>
      <div class="footer-company">
        <em>निमित्त:</em>
        <strong>{{ value(data.witnessCompanyName) }}</strong>
      </div>
      <div class="signature-block">
        <p>अधिकृत हस्ताक्षर</p>
        <p><strong>नाम :</strong> {{ value(data.authorizedName, '') }}</p>
        <p><strong>पद :</strong> {{ value(data.authorizedDesignation, '') }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const defaultIndemnity =
  'संलग्न विशिष्टीकरण (जुन यस अनुसूचीमा समावेश भई यसको अङ्ग मानिन्छ) को व्यवस्था बमोजिम बीमितले प्राप्त गर्न पाउने रकम, तर यसद्वारा बीमा गरिएको बीमाङ्कभन्दा बढी हुने छैन ।'
const defaultCoverageStatement =
  'माथि उल्लेख गरिएका बीमित कुल नाफा (Gross Profit) को क्षतिविरुद्ध बीमित छन्, जसमा खुद नाफा तथा स्थायी (Standing) खर्च समावेश हुन्छ ।'

const plainValue = (input) => {
  if (Array.isArray(input)) return input.map(plainValue).filter(Boolean).join(', ')
  if (input && typeof input === 'object') {
    return plainValue(input.label_np ?? input.nepali_name ?? input.label ?? input.name ?? input.value ?? '')
  }
  return String(input ?? '').trim()
}
const np = (input) => toNepaliDigits(plainValue(input))
const latin = (input) => toEnglishDigits(plainValue(input)) || ''
const value = (input, fallback = '') => np(input) || fallback
const amount = (input, fallback = '') => {
  const text = toEnglishDigits(plainValue(input))
  if (!text) return fallback
  const normalized = text.replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : toNepaliDigits(text)
}
const rateValue = (input) => {
  const rate = Number(toEnglishDigits(input))
  if (!Number.isFinite(rate)) return `${np(String(input).replace(/\s*%$/, ''))}%`
  return `${toNepaliDigits(rate.toFixed(2))}%`
}

const agencyName = computed(() => props.data.agencyName ?? props.data.agentDo ?? '')
const vatLabel = computed(() => {
  const rate = toEnglishDigits(String(props.data.vatRate ?? '')).replace(/\s*%$/, '').trim()
  return `मू.अ.कर ${toNepaliDigits(rate || '13.00')} % रु:`
})

// Premium rows: the calculation engine lines first, then the fixed stamp duty, total, VAT and grand total.
const premiumRows = computed(() => [
  ...(props.data.premiumLines ?? []).map((line, index) => ({
    key: `line-${index}`,
    label: np(line.label),
    rate: line.rate,
    amount: line.amount,
  })),
  { key: 'stamp', label: 'टिकट दस्तुर रु:', amount: props.data.stampDuty },
  { key: 'total', label: 'जम्मा रु:', amount: props.data.total },
  { key: 'vat', label: vatLabel.value, rate: '', amount: props.data.vatAmount },
  { key: 'grand', label: 'कुल जम्मा रु:', amount: props.data.grandTotal, bold: true },
])
</script>

<style scoped>
.property-loss-profit-schedule-ne {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 12mm 14mm 10px;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.2;
}
.policy-wording {
  margin-top: 10px;
  padding: 8px 4px 5px;
  border: 2px solid #111;
  border-bottom: 0;
  font-size: 10px;
  line-height: 1.4;
  text-align: justify;
}
.policy-wording h2 {
  margin: 0 0 10px;
  text-align: left;
  font-size: 13px;
}
.policy-wording p {
  margin: 0 0 6px;
  font-size: 10.5px;
}
.policy-wording ol {
  margin: 6px 0 0;
  padding-left: 22px;
  font-size: 10px;
}
.policy-wording li {
  margin-bottom: 2px;
}
.schedule-title {
  margin: 0 auto;
  padding: 1px 4px;
  border-top: 2px solid var(--rule);
  border-right: 2px solid var(--rule);
  border-left: 2px solid var(--rule);
  text-align: center;
  font-size: 16px;
  line-height: 1.05;
}
.schedule-frame {
  border: 2px solid var(--rule);
}
.top-grid {
  display: grid;
  grid-template-columns: 50% 50%;
}
.insured-cell {
  padding: 4px 6px;
  border-right: 1px solid var(--rule);
  border-bottom: 1px solid var(--rule);
  min-height: 110px;
}
.reference-cell {
  padding: 4px 6px;
  border-bottom: 1px solid var(--rule);
}
.insured-cell p,
.reference-cell p {
  margin: 0 0 6px;
}
.entry {
  padding-left: 3px;
}
.detail-lines {
  display: grid;
  grid-template-columns: max-content 1fr;
  margin: 0;
}
.detail-lines dt,
.detail-lines dd {
  min-height: 16px;
  box-sizing: border-box;
  padding: 2px 4px;
  border-bottom: 1px solid var(--rule);
  margin: 0;
}
.detail-lines dt {
  font-weight: 700;
  white-space: nowrap;
}
.detail-lines .indemnity {
  min-height: 32px;
  line-height: 1.35;
}
.risk-premium-panel {
  display: grid;
  grid-template-columns: 50% 50%;
}
.perils {
  padding: 6px;
  border-right: 1px solid var(--rule);
}
.perils-text {
  margin: 6px 0 0;
  white-space: pre-line;
}
.premium-block {
  padding: 6px;
}
.premium-heading {
  display: grid;
  grid-template-columns: 1fr 90px 110px;
  text-align: right;
}
.premium-heading .rate-head {
  grid-column: 2;
}
.premium-block dl {
  display: grid;
  grid-template-columns: 1fr 90px 110px;
  margin: 6px 0 0;
}
.premium-block dt,
.premium-block dd {
  min-height: 15px;
  margin: 0;
}
.premium-block dd {
  text-align: right;
}
.premium-block .bold {
  font-weight: 700;
}
.coverage-box {
  padding: 4px;
  border-top: 1px solid var(--rule);
}
.schedule-footer {
  min-height: 170px;
  padding-top: 5px;
}
.footer-company {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin: 16px 13% 0 0;
}
.signature-block {
  margin: 16px 0 0 68%;
}
.signature-block p {
  margin-bottom: 8px;
}
@media print {
  .property-loss-profit-schedule-ne {
    max-width: none;
    padding: 10mm 10mm 4mm;
  }
}
</style>
