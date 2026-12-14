<template>
  <article
    class="depositor-insurance-schedule engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <header>
      <h1>निक्षेपकर्ता बीमालेख</h1>
      <h2>अनुसूची १</h2>
    </header>

    <section class="schedule-frame">
      <div class="identity-grid">
        <div class="insured-column">
          <section class="insured-details">
            <p><span class="field-label">बीमितको नाम:</span> {{ np(data.insuredName) }}</p>
            <!-- <p class="insured-note">(संलग्न सूची बमोजिम निक्षेपकर्ता/ सदस्य / ऋणीहरुको नाम)</p> -->
            <p><span class="field-label">ठेगाना:</span></p>
            <div class="address-grid">
              <LabelValue label="अञ्चल" :value="addressValue('zone')" />
              <LabelValue label="जिल्ला" :value="addressValue('district')" />
              <LabelValue label="न.पा./गा.वि.स." :value="addressValue('municipality')" />
              <LabelValue label="वडा नं" :value="addressValue('wardNumber')" />
              <LabelValue label="टोल" :value="addressValue('tole')" />
              <LabelValue label="फोन नं" :value="data.phoneNumber" />
            </div>
            <LabelValue label="इमेल" :value="data.email" />
          </section>

          <section class="risk-details">
            <p><span class="field-label">रक्षावरण गरिएको जोखिम:</span></p>
            <p>
              सामूहिक दुर्घटना बीमा (१) :
              <span class="checkbox">[{{ groupAccidentCovered ? '✓' : ' ' }}]</span>
            </p>
            <p v-if="data.coveredRisk" class="covered-risk">{{ np(data.coveredRisk) }}</p>
          </section>

          <section class="period-details">
            <p><span class="field-label">बीमा अवधि:</span></p>
            <LabelValue label="प्रारम्भ मिति" :value="data.periodFrom" />
            <LabelValue label="समाप्ति मिति" :value="data.periodTo" />
          </section>
        </div>

        <section class="policy-details">
          <LabelValue label="बीमालेख नं." :value="data.policyNumber" english />
          <LabelValue label="अभिकर्ता / वि. अ." :value="agentDo" />
          <LabelValue label="बीमालेख जारी भएको स्थान" :value="data.issuePlace" />
          <LabelValue label="बीमालेख जारी मिति" :value="data.issueDate" />
          <LabelValue label="बीमालेख जारी समय" :value="data.issueTime" />
          <LabelValue label="नगदी रसिद नं." :value="data.receiptNumber" />
          <LabelValue label="नगदी रसिद जारी मिति" :value="data.receiptIssueDate" />
          <LabelValue label="नगदी रसिद जारी समय" :value="data.receiptIssueTime" />
          <LabelValue label="बीमाङ्क" :value="data.sumInsured" />
          <p v-if="showAccidentSum" class="accident-sum">
            सामूहिक दुर्घटना बीमा = रु {{ money(data.accidentalInsuranceSumInsured) }}
          </p>
        </section>
      </div>

      <section class="premium-section">
        <h2>बीमाशुल्क गणना</h2>
        <div class="premium-heading">
          <span></span><span>बीमा दर</span><span>बीमाशुल्क</span>
        </div>
        <div
          v-for="(row, index) in premiumRows"
          :key="`${row.label}-${index}`"
          class="premium-row"
          :class="{ total: row.total || index === premiumRows.length - 1, tax: isTaxRow(row) }"
        >
          <span>{{ np(row.label) }}</span>
          <span>{{ rate(row.rate) }}</span>
          <span>{{ money(row.amount) }}</span>
        </div>
      </section>

      <section class="coverage-section">
        <p>{{ coverageDescription }}</p>
        <p>{{ benefitCoverage }}</p>
      </section>
    </section>

    <footer>
      <div class="signature">
        <p>निमित्त: <span>{{ np(data.companyName || '..................................') }}</span></p>
        <p>अधिकार प्राप्त हस्ताक्षर</p>
        <p>नाम थर: {{ np(data.authorizedName) }}</p>
        <p>पद: {{ np(data.authorizedDesignation) }}</p>
        <p>कार्यालयको छाप:</p>
      </div>
    </footer>

    <DynamicScheduleAttachment
      :data="data"
      language="ne"
      class="depositor-dynamic-attachment"
      title="निक्षेपकर्ता / सदस्यहरुको विवरण"
    />
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const scalar = (value, language = 'ne') => {
  if (Array.isArray(value)) {
    return value.map((item) => scalar(item, language)).filter(Boolean).join(', ')
  }
  if (value && typeof value === 'object') {
    const keys =
      language === 'en'
        ? ['label_en', 'name_en', 'label', 'name', 'value', 'label_np', 'name_np']
        : ['label_np', 'name_np', 'label', 'name', 'value', 'label_en', 'name_en']
    const selected = keys.map((key) => value[key]).find((item) => item !== '' && item != null)
    return selected == null ? '' : scalar(selected, language)
  }
  return value == null ? '' : String(value)
}
const np = (value) => toNepaliDigits(scalar(value))

const LabelValue = defineComponent({
  props: { label: String, value: null, english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'label-value' }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h(
          'span',
          { class: 'field-value' },
          rowProps.english ? toEnglishDigits(scalar(rowProps.value, 'en')) : np(rowProps.value),
        ),
      ])
  },
})

const parsedAddress = computed(() => {
  let value = props.data.insuredAddress
  if (typeof value === 'string' && value.trim().startsWith('{')) {
    try {
      value = JSON.parse(value)
    } catch {
      return {}
    }
  }
  return value && typeof value === 'object' ? value : {}
})


const addressKeys = {
  zone: ['zone_name_np', 'zone_name', 'province_name_np', 'province_name'],
  district: ['district_name_np', 'district_name', 'district'],
  municipality: [
    'local_level_name_np',
    'municipality_np',
    'local_level_name',
    'municipality',
  ],
  wardNumber: ['ward_no', 'ward_number'],
  tole: ['tole', 'street'],
}
const addressValue = (key) => {
  if (props.data[key] !== '' && props.data[key] != null) return props.data[key]
  const source = parsedAddress.value
  return addressKeys[key]?.map((item) => source[item]).find((value) => value !== '' && value != null) || ''
}

const groupAccidentCovered = computed(() => {
  const value = props.data.groupAccidentCoverage
  const count = Number(toEnglishDigits(value ?? '').replace(/,/g, '').trim())
  return Number.isFinite(count) && count > 1
})
const showAccidentSum = computed(
  () =>
    groupAccidentCovered.value &&
    props.data.accidentalInsuranceSumInsured !== '' &&
    props.data.accidentalInsuranceSumInsured !== null &&
    props.data.accidentalInsuranceSumInsured !== undefined,
)

const rate = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const text = String(value).trim()
  const numeric = Number(toEnglishDigits(text).replace(/%/g, '').replace(/,/g, '').trim())
  return Number.isFinite(numeric) ? np(numeric.toFixed(2)) : np(text)
}

const money = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const text = String(value).trim()
  const parenthesized = /^\(.*\)$/.test(text)
  const normalized = toEnglishDigits(text)
    .replace(/[(),]/g, '')
    .trim()
  if (!/^-?\d+(?:\.\d+)?$/.test(normalized)) return np(text)
  const formatted = formatNepaliAmount(normalized)
  return parenthesized ? `(${formatted})` : formatted
}

const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []).filter(
    (row) => row?.amount !== '' && row?.amount !== null && row?.amount !== undefined,
  ),
)
const isTaxRow = (row) =>
  /stamp\s*duty|\bvat\b|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर/i.test(scalar(row?.label))

const coverageDescription = computed(() => {
  if (props.data.coverageDescription) return np(props.data.coverageDescription)
  const count = props.data.depositorCount ? `${np(props.data.depositorCount)} जना ` : ''
  return `बीमितको संलग्न सूची बमोजिमका नाम उल्लेख भएका ${count}बचतकर्ताहरूको निक्षेपकर्ता बीमालेख बमोजिम सुविधा तालिकाको “क” देखि “ग” सम्म रक्षावरण हुने गरी सामूहिक दुर्घटना बीमा।`
})

const benefitCoverage = computed(() =>
  np(props.data.benefitCoverage || 'सुविधा प्रकरण तालिकाको “क” देखि “ग” सम्म मात्र।'),
)
const agentDo = useScheduleAgentDo(() => props.data.agencyCode)
</script>

<style scoped>
.depositor-insurance-schedule {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 2mm 9mm 6mm;
  background: #fff;
  color: #111;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  font-weight: 400;
  line-height: 1.25;
}
.depositor-insurance-schedule > header {
  text-align: center;
}
.depositor-insurance-schedule > header h1,
.depositor-insurance-schedule > header h2 {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.2;
}
.depositor-insurance-schedule > header h2 {
  margin-bottom: 1mm;
}
.schedule-frame {
  min-height: 232mm;
  border: 1px solid #111;
}
.identity-grid {
  display: grid;
  grid-template-columns: 50% 50%;
  min-height: 96mm;
  border-bottom: 1px solid #111;
}
.insured-column {
  border-right: 1px solid #111;
}
.insured-details,
.risk-details,
.period-details,
.policy-details {
  box-sizing: border-box;
  padding: 1mm;
}
.insured-details {
  min-height: 48mm;
  border-bottom: 1px solid #777;
  line-height: 1.5;
}
.insured-details p,
.risk-details p,
.period-details p,
.policy-details p {
  margin: 0 0 0.7mm;
}
.insured-note,
.full-address {
  font-size: 13px;
}
.address-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 3mm;
}
.full-address {
  padding-left: 1mm;
}
.label-value {
  display: grid;
  grid-template-columns: auto 3mm 1fr;
  align-items: start;
}
.label-value i {
  font-style: normal;
}
.field-label,
.label-value .field-label {
  font-weight: 600;
}
.field-value {
  font-weight: 400;
}
.risk-details {
  min-height: 19mm;
  border-bottom: 1px solid #777;
  line-height: 1.5;
}
.checkbox {
  font-family: Arial, sans-serif;
  font-size: 13px;
}
.covered-risk {
  margin-left: 4mm !important;
}
.period-details {
  min-height: 28mm;
  line-height: 1.5;
}
.period-details .label-value {
  grid-template-columns: 25mm 3mm 1fr;
}
.policy-details .label-value {
  grid-template-columns: 39mm 3mm 1fr;
  min-height: 5.2mm;
  margin-bottom: 0.8mm;
  line-height: 2;
}
.sum-heading {
  margin-top: 1mm !important;
}
.premium-section {
  min-height: 61mm;
  box-sizing: border-box;
  padding: 0 1mm 1mm;
  border-bottom: 1px solid #111;
}
.premium-section > h2 {
  margin: 0;
  padding: 0.7mm 0 0;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
}
.premium-heading,
.premium-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 25mm 37mm;
  column-gap: 2mm;
  min-height: 4.5mm;
  align-items: center;
}
.premium-heading {
  font-weight: 600;
}
.premium-row span:nth-child(2) {
  font-weight: 600;
}
.premium-heading span:nth-child(n + 2),
.premium-row span:nth-child(n + 2) {
  text-align: right;
}
.premium-row.total {
  font-weight: 600;
}
.premium-row.tax {
  font-weight: 600;
}
.premium-row:last-child span:last-child {
  border-top: 1px solid #111;
  text-decoration: underline;
}
.coverage-section {
  min-height: 65mm;
  box-sizing: border-box;
  padding: 2mm 1mm;
}
.coverage-section p {
  margin: 0 0 7mm;
  text-align: justify;
}
.depositor-insurance-schedule > footer {
  display: flex;
  min-height: 43mm;
  justify-content: flex-end;
  padding: 3mm 11mm;
}
.signature {
  width: 61mm;
}
.signature p {
  margin: 0 0 1mm;
}
.signature p:nth-child(2) {
  margin-bottom: 2mm;
}
@media print {
  .depositor-insurance-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 4mm;
    break-after: auto;
    page-break-after: auto;
  }
  .schedule-frame,
  .identity-grid,
  .insured-details,
  .risk-details,
  .period-details,
  .premium-section,
  .coverage-section,
  .depositor-insurance-schedule > footer {
    min-height: 0;
  }
}
.depositor-insurance-schedule :deep(.depositor-dynamic-attachment) {
  width: 100%;
  min-height: 0;
  padding: 4mm;
  font-weight: 400;
  break-before: page;
  page-break-before: always;
}
.depositor-insurance-schedule :deep(.depositor-dynamic-attachment h3) {
  border-width: 1px;
  font-weight: 600;
}
.depositor-insurance-schedule :deep(.depositor-dynamic-attachment th),
.depositor-insurance-schedule :deep(.depositor-dynamic-attachment td) {
  border-width: 1px;
  font-weight: 400;
}
.depositor-insurance-schedule :deep(.depositor-dynamic-attachment th) {
  font-weight: 600;
}
</style>
