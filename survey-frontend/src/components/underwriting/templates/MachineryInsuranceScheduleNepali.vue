<template>
  <article class="machinery-insurance-schedule-ne engineering-schedule-page watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />

    <section class="schedule-introduction">
      <p>
        यतः यस अनुसूचीमा उल्लेख भएका बीमित (ASSURED) ले
        {{ value(data.companyName, '........................ इन्स्योरेन्स लिमिटेड') }} (यसपछि
        “कम्पनी” भनिएको) समक्ष उल्लेखित तथा वर्णित बीमा गर्न आफ्नो हित रहेको वा विधिवत् अधिकार प्राप्त
        रहेको जनाएको छ र तल उल्लेख गरिएको बीमाशुल्क तिरेको छ ।
      </p>
      <p>
        {{ value(data.companyName, '........................ इन्स्योरेन्स लिमिटेड') }} ले बीमित, निजका
        कार्यकारी, प्रशासक तथा हक प्राप्त गर्ने व्यक्तिहरूसँग यो प्रतिज्ञा र सहमति गर्दछ कि, अनुसूचीमा
        उल्लेख गरिएका खण्ड, पृष्ठाङ्कन, शर्त तथा वारेन्टीको अधीनमा रही क्षति, नोक्सानी, दायित्व वा
        नोक्सानी खर्चविरुद्ध बीमा गर्नेछ ।
      </p>
    </section>

    <h2 class="schedule-title">मेशिनरी बीमालेख अनुसूची</h2>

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

      <table class="overview-table">
        <tbody>
          <tr>
            <td class="overview-left">
              <p>यस बीमालेखमा प्रश्नावली तथा प्रस्ताव फारम समावेश गरिएको छ</p>
              <p class="endorsement-heading">
                निम्न पृष्ठाङ्कनहरू यस बीमालेखसँग संलग्न छन् र यसको अङ्ग हुन्
              </p>
              <div class="endorsements">{{ np(data.endorsements) }}</div>
              <div class="period-block">
                <strong>बीमा अवधि</strong>
                <dl>
                  <dt>देखि:</dt>
                  <dd>{{ value(data.periodFrom) }}</dd>
                  <dt>सम्म:</dt>
                  <dd>{{ value(data.periodTo) }}</dd>
                  <dt>जारी समय:</dt>
                  <dd>{{ value(data.issuedTime) }}</dd>
                </dl>
              </div>
            </td>
            <td class="overview-right">
              <div class="insured-block">
                <strong>बीमितको नाम र ठेगाना</strong>
                <p v-if="data.bankFinance" class="entry multiline">
                  {{ value(data.bankFinance) }}
                </p>
                <p v-if="data.bankFinanceAddress" class="entry multiline">
                  {{ value(data.bankFinanceAddress) }}
                </p>
                <p class="entry multiline">
                  {{
                    joined(
                      data.accountInsured,
                      data.accountInsuredAddress,
                      data.insuredName,
                      data.insuredAddress,
                    )
                  }}
                </p>
                <p v-if="data.careOfName || data.careOf" class="entry multiline">
                  C/O: {{ value(data.careOfName || data.careOf) }}
                </p>
                <p v-if="data.careOfAddress" class="entry multiline">
                  {{ value(data.careOfAddress) }}
                </p>
              </div>
              <div class="location-block">
                <p><strong>यो रक्षावरण लागू हुने स्थान वा भौगोलिक क्षेत्र</strong></p>
                <p>{{ value(data.riskLocation) }}</p>
                <p><strong>सम्पत्तिको स्थान</strong></p>
                <p class="entry">{{ value(data.propertyLocation) }}</p>
              </div>
              <div class="premium-block">
                <p>
                  <strong>वार्षिक बीमाशुल्क</strong> <span>{{ amount(data.annualPremium, '') }}</span>
                </p>
                <p>(माथि उल्लेखित पृष्ठाङ्कनहरूको थप बीमाशुल्क समेत)</p>
                <dl>
                  <template
                    v-for="(premium, index) in data.premiumLines"
                    :key="`${premium.label}-${index}`"
                  >
                    <dt class="premium-line">{{ np(premium.label) }}</dt>
                    <dd class="premium-line">{{ amount(premium.amount, '0.00') }}</dd>
                  </template>
                  <dt class="premium-total">टिकट दस्तुर</dt>
                  <dd class="premium-total">{{ amount(data.stampDuty, '0.00') }}</dd>
                  <dt class="premium-total">मू.अ.कर {{ percentage(data.vatRate, '13.00') }}</dt>
                  <dd class="premium-total">{{ amount(data.vatAmount, '0.00') }}</dd>
                  <dt class="grand-total">कुल जम्मा</dt>
                  <dd class="grand-total">{{ amount(data.grandTotal, '0.00') }}</dd>
                </dl>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="displayedTables"
        language="ne"
        weighted-columns
        schedule-format
        preserve-numeric-display
        table-gap="3mm"
      />
    </section>

    <p class="exclusion">{{ np(data.exclusionStatement) || defaultExclusion }}</p>

    <footer class="schedule-footer">
      <p>
        यसको साक्षी स्वरूप, कम्पनीको तर्फबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको
        तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
      </p>
      <div class="issue-line">
        <strong>बीमालेख जारी मिति</strong><span>{{ value(data.policyIssueDate) }}</span
        ><em>निमित्त</em>
        <strong>{{ value(data.witnessCompanyName, '---------- इन्स्योरेन्स लिमिटेड') }}</strong>
      </div>
      <p class="signature-title">अधिकृत हस्ताक्षर</p>
      <div class="signature-fields">
        <p><strong>नाम :</strong> {{ value(data.authorizedName, '') }}</p>
        <p><strong>पद :</strong> {{ value(data.authorizedDesignation, '') }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import ScheduleDynamicTables from './ScheduleDynamicTables.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const defaultDeductible =
  'प्रत्येक वस्तुको बीमाङ्कको २% वा दावी रकमको १०% मध्ये जुन बढी हुन्छ त्यो, प्रति वस्तु न्यूनतम रु. ५,०००.०० को अधीनमा ।'
const defaultExclusion =
  'यो घोषणा तथा सहमति गरिएको छ कि, माथिको बीमालेख अन्तर्गत RSD, MD तथा आतंकवादको जोखिम रक्षावरण गरिएको छैन ।'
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

const legacyItemColumns = [
  { key: 'itemNumber', label: 'क्र.सं.', width: 'small' },
  { key: 'quantity', label: 'परिमाण', width: 'small' },
  {
    key: 'description',
    label: 'वस्तुको विवरण (प्रकार, उत्पादक, क्षमता)',
    width: 'large',
  },
  { key: 'manufactureYear', label: 'उत्पादन वर्ष', width: 'medium' },
  { key: 'deductible', label: 'कटौती (Deductibles)', width: 'large' },
  { key: 'sumInsured', label: 'बीमाङ्क रकम', numeric: true, width: 'medium' },
]

const itemColumns = computed(() =>
  Array.isArray(props.data.itemColumns) && props.data.itemColumns.length
    ? props.data.itemColumns
    : legacyItemColumns,
)

const displayedItems = computed(() => {
  const items = Array.isArray(props.data.insuredItems) ? props.data.insuredItems : []
  if (items.length) return items
  return [
    {
      itemNumber: 1,
      quantity: '',
      description: '',
      manufactureYear: '',
      deductible: '',
      sumInsured: '',
    },
  ]
})

const defaultDeductibleText = computed(() => np(props.data.itemDeductible) || defaultDeductible)

const displayedTableRows = computed(() =>
  displayedItems.value.map((item) => ({
    ...item,
    deductible: item.deductible || defaultDeductibleText.value,
  })),
)

const displayedTables = computed(() => {
  if (Array.isArray(props.data.itemTables) && props.data.itemTables.length) {
    return props.data.itemTables
  }

  const sumInsuredColumn =
    [...itemColumns.value].reverse().find((column) =>
      /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`),
    ) || itemColumns.value[itemColumns.value.length - 1]

  return [
    {
      key: 'insured-items',
      title: 'बीमित वस्तुहरूको विवरण',
      columns: itemColumns.value,
      rows: displayedTableRows.value,
      totalKey: sumInsuredColumn?.key,
      total: props.data.totalSumInsured || '0.00',
      totalLabel: 'जम्मा बीमाङ्क',
    },
  ]
})
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.machinery-insurance-schedule-ne {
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
.schedule-introduction {
  margin-top: 8px;
  text-align: left;
}
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-title {
  text-align: center;
  font-size: 13px;
}
.schedule-frame {
  border: 0;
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
p,
dl,
dt,
dd {
  margin: 0;
}
.entry {
  color: #111;
}
.meta-table td {
  width: 33.333%;
}
.overview-table td {
  width: 50%;
  height: auto;
}
.overview-left {
  position: relative;
  border-right: 2px solid #111 !important;
}
.overview-right {
  border-left: 2px solid #111 !important;
}
.endorsement-heading {
  margin-top: 25px;
}
.endorsements {
  min-height: 100px;
  white-space: pre-line;
}
.period-block {
  margin-top: 70px;
}
.period-block dl {
  display: grid;
  grid-template-columns: 100px 1fr;
  margin: 6px 0 0 12px;
}
.period-block dt,
.period-block dd {
  margin-bottom: 6px;
  font-weight: 700;
}
.insured-block {
  min-height: 112px;
}
.multiline {
  margin-top: 4px;
  white-space: pre-line;
  line-height: 1.5;
}
.location-block {
  min-height: 100px;
}
.location-block p {
  margin-bottom: 5px;
}
.premium-block {
  margin-top: 5px;
}
.premium-block > p:first-child {
  display: grid;
  grid-template-columns: 1fr auto;
}
.premium-block dl {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 5px;
}
.premium-block dt,
.premium-block dd {
  margin-bottom: 5px;
  font-weight: 700;
}
.premium-block dd {
  text-align: right;
}
.premium-block dt.premium-line,
.premium-block dd.premium-line {
  font-weight: 400;
}
.premium-total,
.grand-total {
  font-weight: 700;
}
.grand-total {
  border-bottom: 1px solid #111;
}
.exclusion {
  margin: 18px 4px 0;
}
.schedule-footer {
  min-height: 185px;
  padding: 30px 4px 0;
}
.issue-line {
  display: grid;
  grid-template-columns: 130px 1fr 50px 220px;
  gap: 4px;
  align-items: center;
}
.issue-line em {
  text-align: center;
}
.signature-title {
  margin: 38px 8% 12px 0;
  text-align: right;
}
.signature-fields {
  margin-left: 69%;
}
@media print {
  .machinery-insurance-schedule-ne {
    max-width: none;
    padding: 4mm;
  }
}
</style>
