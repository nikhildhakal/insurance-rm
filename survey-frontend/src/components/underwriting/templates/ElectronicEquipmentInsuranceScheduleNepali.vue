<template>
  <article class="electronic-equipment-schedule-ne engineering-schedule-page watermarked-schedule" lang="ne">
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

    <h2 class="schedule-title">इलेक्ट्रोनिक उपकरण बीमालेख अनुसूची</h2>

    <section class="schedule-body">
      <table class="meta-table">
        <colgroup>
          <col style="width: 25%" />
          <col style="width: 35%" />
          <col style="width: 40%" />
        </colgroup>
        <tbody>
          <tr>
            <td>
              <strong>जारी मिति :</strong>
              <span class="entry">{{ value(data.issueDate) }}</span>
            </td>
            <td><strong>जारी भएको स्थान :</strong> {{ value(data.issuePlace) }}</td>
            <td>
              <strong>प्रश्नावली मिति :</strong>
              <span class="entry">{{ value(data.questionnaireDate) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="policy-agent-table">
        <tbody>
          <tr>
            <td>
              <strong>बीमालेख नं. :</strong> <span class="entry">{{ latin(data.policyNumber) }}</span>
            </td>
            <td>
              <strong>अभिकर्ता / वि. अ. :</strong>&nbsp;
              <span class="entry">{{ value(agentDo) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="overview-table">
        <tbody>
          <tr>
            <td class="premium-panel">
              <p>यस बीमालेखमा प्रश्नावली तथा प्रस्ताव फारम समावेश गरिएको छ</p>
              <p class="endorsement-heading">
                निम्न पृष्ठाङ्कनहरू यस बीमालेखसँग संलग्न छन् र यसको अङ्ग हुन्
              </p>
              <div class="endorsements">{{ np(data.endorsements) }}</div>

              <dl class="premium-list">
                <template
                  v-for="(premium, index) in data.premiumLines"
                  :key="`${premium.label}-${index}`"
                >
                  <dt>{{ np(premium.label) }}</dt>
                  <dd>{{ amount(premium.amount, '0.00') }}</dd>
                </template>
                <dt class="premium-total">टिकट दस्तुर</dt>
                <dd class="premium-total">{{ amount(data.stampDuty, '0.00') }}</dd>
                <dt class="premium-total">मू.अ.कर {{ percentage(data.vatRate, '13.00') }}</dt>
                <dd class="premium-total">{{ amount(data.vatAmount, '0.00') }}</dd>
                <dt class="grand-total">कुल जम्मा</dt>
                <dd class="grand-total">{{ amount(data.grandTotal, '0.00') }}</dd>
              </dl>

              <p class="annual-premium">
                <strong>वार्षिक बीमाशुल्क</strong>
                <strong>{{ amount(data.annualPremium, '') }}</strong>
              </p>
              <p>(माथि उल्लेखित पृष्ठाङ्कनहरूको थप बीमाशुल्क समेत)</p>
            </td>
            <td class="insured-panel">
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
              <div class="ruled-block property-address">
                <strong>सम्पत्तिको ठेगाना</strong>
                <p>{{ value(data.propertyAddress, '') }}</p>
              </div>
              <div class="ruled-block period-block">
                <strong>बीमा अवधि</strong>
                <dl>
                  <dt>देखि</dt>
                  <dd>{{ value(data.periodFrom) }}</dd>
                  <dt>सम्म:</dt>
                  <dd>{{ value(data.periodTo) }}</dd>
                  <dt>जारी समय</dt>
                  <dd>{{ value(data.issuedTime) }}</dd>
                </dl>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="dynamicTables"
        language="ne"
        weighted-columns
        schedule-format
        preserve-numeric-display
        table-gap="3mm"
      />
    </section>

    <footer class="schedule-footer">
      <p>
        यसको साक्षी स्वरूप, कम्पनीको तर्फबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको
        तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
      </p>
      <div class="issue-line">
        <strong>बीमालेख जारी मिति</strong>
        <span>{{ value(data.policyIssueDate) }}</span>
        <em>निमित्त</em>
        <strong>{{
          value(data.witnessCompanyName, '........................ इन्स्योरेन्स लिमिटेड')
        }}</strong>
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
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const defaultDeductible = 'दावी रकमको १०%, प्रति वस्तु न्यूनतम रु. ५,००० को अधीनमा'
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

const legacyEquipmentColumns = [
  { key: 'itemNumber', label: 'क्र.सं.', width: 'small' },
  { key: 'quantity', label: 'परिमाण', width: 'small' },
  { key: 'description', label: 'उपकरण/प्रणालीको विवरण', width: 'large' },
  { key: 'manufactureYear', label: 'उत्पादन वर्ष', width: 'medium' },
  { key: 'deductible', label: 'कटौती (Deductibles)', width: 'large' },
  { key: 'sumInsured', label: 'बीमाङ्क रकम', numeric: true, width: 'medium' },
]

const equipmentColumns = computed(() =>
  Array.isArray(props.data.equipmentColumns) && props.data.equipmentColumns.length
    ? props.data.equipmentColumns
    : legacyEquipmentColumns,
)

const displayedItems = computed(() => {
  const items = Array.isArray(props.data.equipmentItems) ? props.data.equipmentItems : []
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

const deductibleText = computed(
  () => np(props.data.equipmentDeductible) || defaultDeductible,
)

const dynamicTables = computed(() => {
  if (Array.isArray(props.data.dynamicTables) && props.data.dynamicTables.length) {
    return props.data.dynamicTables
  }

  const columns = equipmentColumns.value
  const totalColumn = [...columns]
    .reverse()
    .find((column) => /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`))
  const rows = displayedItems.value.map((item, index) => ({
    ...item,
    ...(index === Math.floor(displayedItems.value.length / 2) && !item.deductible
      ? { deductible: deductibleText.value }
      : {}),
  }))

  return [
    {
      key: 'electronic-equipment-specification',
      title: 'Specification of Electronics Equipments',
      titleNp: 'इलेक्ट्रोनिक उपकरणहरूको विवरण',
      columns,
      rows,
      totalKey: totalColumn?.key || '',
      total: props.data.totalSumInsured,
    },
  ]
})
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.electronic-equipment-schedule-ne {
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
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-introduction {
  margin-top: 8px;
  text-align: left;
}
.schedule-caption {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-body {
  margin: 0 auto;
  width: 100%;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td,
th {
  border: 1px solid var(--rule);
  padding: 2px 3px;
  vertical-align: top;
}
p {
  margin: 0 0 4px;
}
.entry {
  color: #111;
  font-weight: 500;
}
.meta-table td {
  border-bottom: 0;
}
.policy-agent-table td {
  width: 50%;
}
.overview-table td {
  width: 50%;
  height: auto;
}
.premium-panel {
  position: relative;
  border-right: 2px solid var(--rule) !important;
}
.endorsement-heading {
  margin-top: 42px;
}
.endorsements {
  min-height: 24px;
  white-space: pre-line;
}
.premium-list {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 24px;
}
.premium-list dt,
.premium-list dd {
  margin: 0 0 5px;
  font-weight: 400;
}
.premium-list dd {
  text-align: right;
}
.premium-total {
  font-weight: 700 !important;
}
.grand-total {
  font-weight: 700 !important;
  border-bottom: 1px solid var(--rule);
}
.annual-premium {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 20px;
}
.insured-panel {
  padding: 3px 5px;
  border-left: 2px solid var(--rule) !important;
}
.insured-block {
  min-height: 72px;
}
.multiline {
  white-space: pre-line;
}
.ruled-block {
  min-height: 40px;
  padding: 4px 0;
  border-top: 1px solid var(--rule);
}
.property-address {
  min-height: 71px;
}
.period-block dl {
  display: grid;
  grid-template-columns: 42% 1fr;
  margin: 5px 0 0;
}
.period-block dt,
.period-block dd {
  margin: 0 0 5px;
  font-weight: 700;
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
.schedule-title {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-body {
  margin: 0 auto;
  width: 100%;
  border: 0;
}
.signature-fields {
  margin-left: 69%;
}
@media print {
  .electronic-equipment-schedule-ne {
    max-width: none;
    padding: 4mm 6mm;
  }
}
</style>
