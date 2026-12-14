<template>
  <article class="erection-all-risk-schedule-ne engineering-schedule-page watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />

    <section class="schedule-introduction">
      <p>
        यतः यस अनुसूचीमा उल्लेख भएका बीमित (ASSURED) ले
        {{ value(data.companyName, '........................ इन्स्योरेन्स लिमिटेड') }} (यसपछि
        “कम्पनी” भनिएको) समक्ष उल्लेखित तथा वर्णित बीमा गर्न आफ्नो हित रहेको वा विधिवत् अधिकार प्राप्त
        रहेको जनाएको छ र तल उल्लेख गरिएको बीमाशुल्क तिरेको छ ।
      </p>
      <p>{{ value(data.companyName, '........................ इन्स्योरेन्स लिमिटेड') }}</p>
      <p>
        कम्पनीले बीमित, निजका कार्यकारी, प्रशासक तथा हक प्राप्त गर्ने व्यक्तिहरूसँग यो प्रतिज्ञा र सहमति
        गर्दछ कि, अनुसूचीमा उल्लेख गरिएका खण्ड, पृष्ठाङ्कन, शर्त तथा वारेन्टीको अधीनमा रही क्षति, नोक्सानी,
        दायित्व वा नोक्सानी खर्चविरुद्ध बीमा गर्नेछ ।
      </p>
    </section>

    <h2 class="schedule-title">निर्माण/जडान सम्पूर्ण जोखिम बीमालेख अनुसूची</h2>

    <section class="schedule-body">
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

      <table class="contract-table">
        <tbody>
          <tr>
            <td>
              <strong>बीमितको नाम र ठेगाना</strong>
              <p v-if="data.bankFinance" class="entry multiline">
                {{ value(data.bankFinance) }}
              </p>
              <p v-if="data.bankFinanceAddress" class="entry multiline">
                {{ value(data.bankFinanceAddress) }}
              </p>
              <p class="entry multiline">{{ joined(data.insuredName, data.insuredAddress) }}</p>
              <p v-if="data.careOfName || data.careOf" class="entry multiline">
                C/O: {{ value(data.careOfName || data.careOf) }}
              </p>
              <p v-if="data.careOfAddress" class="entry multiline">
                {{ value(data.careOfAddress) }}
              </p>
            </td>
            <td>
              <strong>ठेक्काको शीर्षक</strong>
              <p class="entry contract-title">{{ value(data.contractTitle) }}</p>
              <p>
                <strong>ठेक्का नं.:</strong>
                <span class="entry">{{ value(data.contractNumber, '') }}</span>
              </p>
              <p class="site-label"><strong>निर्माण स्थल</strong></p>
              <p class="entry">{{ value(data.constructionSite) }}</p>
              <p>
                <strong>बीमालेख बिल :</strong>
                <span class="entry">{{ value(data.policyBill) }}</span>
              </p>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="data.materialDamageTables || []"
        language="ne"
        weighted-columns
        schedule-format
        table-gap="3mm"
      />

      <section class="period-box">
        <p><strong>बीमा अवधि</strong></p>
        <p><strong>(रक्षावरण अवधिसम्बन्धी व्यवस्थाको अधीनमा रही)</strong></p>
        <div class="period-line">
          <span>देखि</span><strong>{{ value(data.periodFrom) }}</strong
          ><span>सम्म</span><strong>{{ value(data.periodTo) }}</strong>
          <span
            >साथै {{ value(data.testingPeriod, '१ महिना') }} परीक्षण अवधि र
            {{ value(data.defectLiabilityPeriod, '१२ महिना') }} त्रुटि दायित्व अवधि ।</span
          >
        </div>
      </section>

      <section class="endorsement-box">
        <p>यस बीमालेखमा प्रश्नावली तथा प्रस्ताव फारम समावेश गरिएको छ ।</p>
        <p>निम्न पृष्ठाङ्कनहरू यस बीमालेखसँग संलग्न छन् र यसको अङ्ग हुन् ।</p>
        <div class="endorsements">{{ np(data.endorsements) || defaultEndorsements }}</div>
      </section>

      <footer class="premium-footer">
        <table class="premium-table">
          <tbody>
            <tr v-for="(premium, index) in data.premiumLines" :key="`${premium.label}-${index}`">
              <td>{{ np(premium.label) }}</td>
              <td>रु</td>
              <td>{{ amount(premium.amount, '0.00') }}</td>
            </tr>
            <tr>
              <td><strong>टिकट दस्तुर</strong></td>
              <td><strong>रु</strong></td>
              <td><strong>{{ amount(data.stampDuty, '0.00') }}</strong></td>
            </tr>
            <tr>
              <td><strong>मू.अ.कर&nbsp;&nbsp; {{ percentage(data.vatRate, '13.00') }}</strong></td>
              <td><strong>रु</strong></td>
              <td><strong>{{ amount(data.vatAmount, '0.00') }}</strong></td>
            </tr>
            <tr class="premium-total">
              <td><strong>जम्मा बीमाशुल्क</strong></td>
              <td><strong>रु</strong></td>
              <td>
                <strong>{{ amount(data.totalPremium, '0.00') }}</strong>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="signature-copy">
          <p>
            यसको साक्षी स्वरूप, कम्पनीको तर्फबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको
            तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
          </p>
          <p class="company-signature">
            <em>निमित्त</em>&nbsp;&nbsp;&nbsp;&nbsp;
            {{ value(data.witnessCompanyName, '---------- इन्स्योरेन्स लिमिटेड') }}
          </p>
          <p class="authorized">अधिकृत हस्ताक्षर</p>
          <p><strong>नाम:</strong> {{ value(data.authorizedName, '') }}</p>
          <p><strong>पद:</strong> {{ value(data.authorizedDesignation, '') }}</p>
        </div>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import ScheduleDynamicTables from './ScheduleDynamicTables.vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const defaultEndorsements = `E014 - आतंकवाद बहिष्करण, E206 - अग्नि नियन्त्रण सुविधा, E225 - सुरक्षा उपाय, चौकीदार वारेन्टी, चोरी खण्ड,

011 वर्षा याममा मनसुन खण्डको अधीनमा रही कुनै काम गर्न नहुने ।

उत्पादकको जोखिम बहिष्करण

हस्तान्तरण गरी प्रयोगमा ल्याइसकेको कार्य बहिष्करण ।

समुद्री/ढुवानी बीमा रक्षावरण हटाइएको ।

५०:५० खण्ड

हालसम्म सम्पन्न कार्यको बहिष्करण ।

यस बीमालेखले RSD/MD/ST को जोखिम रक्षावरण गर्दैन ।`
const plainValue = (input) => {
  if (Array.isArray(input)) return input.map(plainValue).filter(Boolean).join(', ')
  if (input && typeof input === 'object') {
    return plainValue(input.label_np ?? input.nepali_name ?? input.label ?? input.name ?? input.value ?? '')
  }
  return String(input ?? '').trim()
}
const np = (input) => toNepaliDigits(plainValue(input))
const latin = (input) => toEnglishDigits(plainValue(input)) || '........................'
const value = (input, fallback = '........................') => np(input) || fallback
const amount = (input, fallback = '........................') => {
  const text = toEnglishDigits(plainValue(input))
  if (!text) return fallback
  const normalized = text.replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : toNepaliDigits(text)
}
const joined = (...parts) =>
  parts
    .map((part) => np(part))
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, np(fallback)).replace(/\s*%$/, '')}%`
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.erection-all-risk-schedule-ne {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 8px 12px;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.18;
}
.schedule-header {
  position: relative;
  padding-top: 28px;
  text-align: center;
}
.policy-name {
  position: absolute;
  top: 0;
  right: 0;
  border: 1px solid #bbb;
  border-radius: 3px;
  padding: 3px 5px;
  font-size: 12px;
  text-align: left;
}
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-introduction {
  margin-top: 8px;
}
.schedule-title {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-body {
  width: 100%;
  margin: 0 auto;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td,
th {
  border: 1px solid #111;
  padding: 2px 3px;
  vertical-align: top;
}
p {
  margin: 0 0 4px;
}
.entry {
  color: #111;
}
.meta-table {
  border: 2px solid #111;
}
.meta-table td:first-child {
  width: 27%;
}
.meta-table td:nth-child(2) {
  width: 33%;
}
.meta-table td:nth-child(3) {
  width: 40%;
}
.contract-table {
  border: 2px solid #111;
  border-top: 0;
}
.contract-table td {
  width: 50%;
  height: auto;
}
.contract-table td:first-child {
  border-right: 2px solid #111;
}
.multiline {
  margin-top: 5px;
  white-space: pre-line;
  line-height: 1.5;
}
.contract-title {
  min-height: 37px;
  margin-top: 5px;
}
.site-label {
  margin-top: 13px;
}
.period-box {
  width: 100%;
  margin: 0 auto;
  box-sizing: border-box;
  border: 1px solid #111;
  border-top-width: 0px;
  padding: 4px;
}
.period-line {
  display: grid;
  grid-template-columns: 35px 95px 22px 95px 1fr;
  gap: 4px;
  align-items: end;
  margin-top: 18px;
}
.endorsement-box {
  width: 100%;
  min-height: 340px;
  margin: 0 auto;
  box-sizing: border-box;
  border: 1px solid #111;
  border-top: 0;
  padding: 5px;
}
.endorsement-box .endorsements {
  margin-top: 62px;
  white-space: pre-line;
}
.premium-footer {
  display: grid;
  grid-template-columns: 50% 50%;
  width: 100%;
  margin: 0 auto;
}
.premium-table td {
  padding: 1px 3px;
}
.premium-table td:first-child {
  width: 58%;
}
.premium-table td:nth-child(2) {
  width: 8%;
}
.premium-table td:last-child {
  text-align: right;
}
.signature-copy {
  padding: 7px 8px;
}
.company-signature {
  text-align: right;
  font-weight: 700;
}
.authorized {
  margin: 34px 0 8px;
  text-align: right;
}
.signature-copy > p:last-child,
.signature-copy > p:nth-last-child(2) {
  margin-left: 58%;
}
@media print {
  .erection-all-risk-schedule-ne {
    max-width: none;
    padding: 4mm;
  }
}
</style>
