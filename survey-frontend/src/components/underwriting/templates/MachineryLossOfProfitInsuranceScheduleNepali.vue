<template>
  <article class="machinery-loss-profit-schedule-ne engineering-schedule-page watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />

    <section class="policy-wording">
      <h2>नाफा नोक्सानी (मेशिनरी ब्रेकडाउन) बीमालेख</h2>
      <p>
        अनुसूचीमा उल्लेख गरिएका बीमितले यस अनुसूचीमा उल्लेख भएको बीमाशुल्क
        {{ value(data.companyName, '---------- इन्स्योरेन्स लिमिटेड') }} (यसपछि “कम्पनी” भनिएको) लाई
        तिरेको प्रतिफलमा, कम्पनीले (यसमा उल्लेख गरिएका वा पृष्ठाङ्कन गरिएका वा अन्यथा व्यक्त गरिएका विशेष
        शर्त तथा बहिष्करण, साथै परिसरमा रहेको मेशिनरी ब्रेकडाउनमा बीमितको हित रक्षा गर्ने मेशिनरी
        ब्रेकडाउन बीमालेख (यसपछि “मेशिनरी ब्रेकडाउन बीमालेख” भनिएको) मा उल्लेख भएका शर्त तथा बहिष्करणको
        अधीनमा रही) सहमति जनाउँछ
      </p>
      <p>
        कि, परिसरमा बीमितले व्यवसायको प्रयोजनका लागि प्रयोग गरेको कुनै भवन वा अन्य मेशिनरी ब्रेकडाउन वा
        त्यसको कुनै अंश मेशिनरी ब्रेकडाउन बीमालेख अन्तर्गत रक्षावरण गरिएका जोखिमबाट नष्ट वा क्षति भएमा
        (यसरी भएको विनाश वा क्षतिलाई यसपछि “क्षति” भनिएको), र त्यसको परिणामस्वरूप परिसरमा बीमितले
        सञ्चालन गरेको व्यवसाय अवरुद्ध वा प्रभावित भएमा, कम्पनीले यस अनुसूचीको प्रत्येक वस्तुका सम्बन्धमा त्यस्तो
        अवरोध वा प्रभावबाट भएको नोक्सानीको रकम त्यसमा उल्लिखित व्यवस्था बमोजिम बीमितलाई भुक्तानी
        गर्नेछ, तर यस शर्तमा कि
      </p>
      <ol>
        <li>
          त्यस्तो क्षति बीमाशुल्क तिरेपछि अनुसूचीमा उल्लिखित बीमा अवधिभित्र वा बीमितले बीमालेख नवीकरणका
          लागि आवश्यक बीमाशुल्क तिरी कम्पनीले स्वीकार गरेको कुनै पछिल्लो अवधिभित्र जुनसुकै समयमा भएको
          हुनुपर्छ,
        </li>
        <li>
          क्षति भएको समयमा त्यस्तो क्षतिविरुद्ध परिसरमा रहेको मेशिनरी ब्रेकडाउनमा बीमितको हित रक्षा गर्ने
          मेशिनरी ब्रेकडाउन बीमालेख लागू रहेको हुनुपर्छ र त्यस अन्तर्गत भुक्तानी भइसकेको वा दायित्व स्वीकार
          गरिसकेको हुनुपर्छ । तर, तोकिएको रकमभन्दा कम नोक्सानीको दायित्व बहिष्करण गर्ने मेशिनरी
          ब्रेकडाउन बीमालेखको व्यवस्थाका कारण मात्र त्यस बीमालेख अन्तर्गत भुक्तानी नभएको अवस्थामा यो
          व्यवस्था लागू हुने छैन,
        </li>
        <li>
          कम्पनीको दायित्व कुनै पनि अवस्थामा प्रत्येक वस्तुका सम्बन्धमा उक्त अनुसूचीमा बीमा गरिएको भनी
          उल्लेख भएको रकम, यसद्वारा बीमा गरिएको जम्मा बीमाङ्क रकम वा कम्पनीको तर्फबाट विधिवत् हस्ताक्षर
          गरिएको ज्ञापनपत्रद्वारा पछि प्रतिस्थापन गरिएको अन्य रकमभन्दा बढी हुने छैन ।
        </li>
      </ol>
    </section>

    <h2 class="schedule-title">मेशिनरी नाफा नोक्सानी बीमालेख अनुसूची</h2>

    <section class="schedule-frame">
      <table class="meta-table">
        <tbody>
          <tr>
            <td>
              <strong>जारी मिति :</strong>
              <span class="entry">{{ value(data.issueDate) }}</span>
            </td>
            <td>
              <strong>जारी भएको स्थान :</strong> <span class="entry">{{ value(data.issuePlace) }}</span>
            </td>
            <td>
              <strong>प्रश्नावली मिति :</strong>
              <span class="entry">{{ value(data.questionnaireDate) }}</span>
            </td>
          </tr>
          <tr>
            <td colspan="2">
              <strong>बीमालेख नं. :</strong> <span class="entry">{{ latin(data.policyNumber) }}</span>
            </td>
            <td>
              <strong>अभिकर्ता / वि. अ. :</strong>
              <span class="entry">{{ value(agentDo) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="insured-table">
        <tbody>
          <tr>
            <td>
              <strong>बीमित:</strong>
              <p class="entry insured-address">
                {{
                  joined(
                    data.bankFinance,
                    data.bankFinanceAddress,
                    data.insuredName,
                    data.insuredAddress,
                    data.careOf,
                    data.accountInsured,
                    data.accountInsuredAddress,
                  )
                }}
              </p>
            </td>
            <td>
              <dl class="reference-list">
                <dt>अभिकर्ता / वि. अ.:</dt>
                <dd class="entry">{{ value(data.referenceAgentCode) }}</dd>
                <dt>बीमालेख नं.:</dt>
                <dd class="entry policy-number-value">{{ latin(data.referencePolicyNumber) }}</dd>
                <dt>जारी भएको स्थान:</dt>
                <dd class="entry">{{ value(data.issuePlace) }}</dd>
                <dt>मिति:</dt>
                <dd class="entry">{{ value(data.issueDate) }}</dd>
              </dl>
            </td>
          </tr>
        </tbody>
      </table>

      <dl class="detail-lines">
        <dt>व्यवसाय:</dt>
        <dd class="entry">{{ value(data.business) }}</dd>
        <dt>परिसर:</dt>
        <dd class="entry">{{ value(data.premises) }}</dd>
        <dt>क्षतिपूर्ति:</dt>
        <dd class="entry">{{ value(data.indemnity, defaultIndemnity) }}</dd>
        <dt>कटौती (Deductible Excess):</dt>
        <dd class="entry">{{ value(data.deductibleExcess) }}</dd>
        <dt>जम्मा बीमाङ्क: रु.</dt>
        <dd class="entry">{{ amount(data.totalSumInsured, '0.00') }}</dd>
        <dt>क्षतिपूर्ति अवधि:</dt>
        <dd class="entry">{{ value(data.indemnityPeriod) }}</dd>
        <dt>बीमा अवधि :</dt>
        <dd class="entry">
          देखि: {{ value(data.periodFrom) }}&nbsp;&nbsp; सम्म: {{ value(data.periodTo) }}
        </dd>
      </dl>

      <section class="risk-premium-panel">
        <div class="perils">
          <strong>रक्षावरण गरिएका जोखिम:</strong>
          <span class="entry">{{ value(data.perilsCovered) }}</span>
        </div>
        <div class="premium-block">
          <div class="premium-heading"><strong>दर</strong><strong>बीमाशुल्क रु:</strong></div>
          <dl>
            <template
              v-for="(premium, index) in data.premiumLines"
              :key="`${premium.label}-${index}`"
            >
              <dt>{{ np(premium.label) }}</dt>
              <dd>{{ rateValue(premium.rate) }}</dd>
              <dd>{{ amount(premium.amount, '0.00') }}</dd>
            </template>
            <dt>टिकट दस्तुर रु:</dt>
            <dd></dd>
            <dd>{{ amount(data.stampDuty, '0.00') }}</dd>
            <dt>मू.अ.कर&nbsp; {{ percentage(data.vatRate, '13.00') }} रु:</dt>
            <dd></dd>
            <dd>{{ amount(data.vatAmount, '0.00') }}</dd>
            <dt><strong>कुल जम्मा रु:</strong></dt>
            <dd></dd>
            <dd>
              <strong>{{ amount(data.grandTotal, '0.00') }}</strong>
            </dd>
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
        <em>निमित्त:</em
        ><strong>{{ value(data.witnessCompanyName, '---------- इन्स्योरेन्स लिमिटेड') }}</strong>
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
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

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
const latin = (input) => toEnglishDigits(plainValue(input))
const value = (input, fallback = '') => np(input) || fallback
const amount = (input, fallback = '') => {
  const text = toEnglishDigits(plainValue(input))
  if (!text) return fallback
  const normalized = text.replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : toNepaliDigits(text)
}
const joined = (...parts) =>
  parts
    .map((part) => np(part))
    .filter((part) => part && !/^[-–—]+$/.test(part))
    .join('\n')
const percentage = (input, fallback) => `${value(input, np(fallback)).replace(/\s*%$/, '')}%`
const rateValue = (input) => {
  if (input === '' || input === null || input === undefined) return ''
  const rate = Number(toEnglishDigits(input))
  if (!Number.isFinite(rate)) return np(String(input).replace(/\s*%$/, '')) + '%'
  return `${toNepaliDigits(rate.toFixed(2))}%`
}
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.machinery-loss-profit-schedule-ne {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 0 10px 10px;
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
  line-height: 1.28;
  text-align: justify;
}
.policy-wording h2 {
  margin: 0 0 14px;
  text-align: center;
  font-size: 15px;
}
.policy-wording p {
  margin: 0;
  font-weight: 500;
  font-size: 11px;
}
.policy-wording ol {
  margin: 5px 0 0;
  padding-left: 15px;
  font-size: 10.5px;
}
.policy-wording li {
  margin-bottom: 2px;
  padding-left: 3px;
}
.schedule-title {
  margin: 0 auto;
  padding: 1px 4px;
  padding-top: 4px;
  border-top: 2px solid #111;
  border-right: 2px solid #111;
  border-left: 2px solid #111;
  text-align: center;
  font-size: 18px;
  line-height: 1.05;
}
.schedule-frame {
  border: 1px solid #202020;
  border-top: 0;
}
.meta-table,
.insured-table {
  border: 0;
}
.meta-table tr > :first-child,
.insured-table tr > :first-child {
  border-left: 0;
}
.meta-table tr > :last-child,
.insured-table tr > :last-child {
  border-right: 0;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td {
  border: 1px solid #111;
  padding: 2px 3px;
  vertical-align: top;
}
p,
dl,
dt,
dd {
  margin: 0;
}
.entry {
  color: #111;
  padding-left: 3px;
  border-bottom: 0;
  text-decoration: none;
  background-image: none;
}
.meta-table tr:first-child td:first-child {
  width: 25%;
}
.meta-table tr:first-child td:nth-child(2) {
  width: 32%;
}
.meta-table tr:first-child td:last-child {
  width: 43%;
}
.insured-table td:first-child {
  width: 50%;
  height: auto;
}
.insured-table tr:first-child td {
  border-top: 0;
}
.insured-address {
  margin-top: 5px;
  white-space: pre-line;
  overflow-wrap: anywhere;
  line-height: 1.55;
}
.reference-list {
  display: grid;
  grid-template-columns: 100px 1fr;
  gap: 6px 3px;
  padding-top: 4px;
}
.reference-list dt {
  font-weight: 700;
}
.reference-list .policy-number-value {
  margin-left: -3px;
  padding-left: 0;
}
.detail-lines {
  display: grid;
  grid-template-columns: max-content 1fr;
}
.detail-lines dt,
.detail-lines dd {
  min-height: 18px;
  box-sizing: border-box;
  padding: 2px 3px;
  border-top: 1px solid #111;
}
.detail-lines > :nth-child(-n + 2) {
  border-top: 0;
}
.detail-lines dt {
  font-weight: 700;
}
.risk-premium-panel {
  display: grid;
  grid-template-columns: 51% 49%;
  min-height: 180px;
  border-top: 1px solid #111;
}
.risk-premium-panel > *,
.premium-block,
.premium-block dl {
  min-width: 0;
}
.perils {
  padding: 10px 6px;
  border-right: 1px solid #111;
}
.premium-block {
  padding: 8px 6px;
}
.premium-heading {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 22%) minmax(0, 32%);
  text-align: right;
}
.premium-heading strong:first-child {
  grid-column: 2;
}
.premium-block dl {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 22%) minmax(0, 32%);
  margin-top: 4px;
}
.premium-block dt,
.premium-block dd {
  min-width: 0;
  min-height: 19px;
  overflow-wrap: anywhere;
}
.premium-block dd {
  text-align: right;
}
.coverage-box {
  min-height: 185px;
  padding: 4px;
  border-top: 1px solid #202020;
}
.schedule-footer {
  min-height: 245px;
  padding-top: 5px;
}
.footer-company {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin: 25px 13% 0 0;
}
.signature-block {
  margin: 32px 0 0 68%;
}
.signature-block p {
  margin-bottom: 8px;
}
@media print {
  .machinery-loss-profit-schedule-ne {
    max-width: none;
    padding: 0 4mm 4mm;
  }
}
</style>
