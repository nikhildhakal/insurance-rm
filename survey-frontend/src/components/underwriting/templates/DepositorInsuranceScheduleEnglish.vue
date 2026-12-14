<template>
  <article
    class="depositor-insurance-schedule-en engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <header>
      <h1>Depositor Insurance Policy</h1>
      <h2>Schedule 1</h2>
    </header>

    <section class="schedule-frame">
      <div class="identity-grid">
        <div class="insured-column">
          <section class="insured-details">
            <p><span class="field-label">Name of Insured:</span> {{ insuredName }}</p>
            <p><span class="field-label">Address:</span></p>
            <div class="address-grid">
              <LabelValue label="Zone" :value="addressValue('zone')" />
              <LabelValue label="District" :value="addressValue('district')" />
              <LabelValue label="Municipality / VDC" :value="addressValue('municipality')" />
              <LabelValue label="Ward No." :value="addressValue('wardNumber')" />
              <LabelValue label="Tole" :value="addressValue('tole')" />
              <LabelValue label="Phone No." :value="data.phoneNumber" />
            </div>
            <p v-if="plainAddress" class="full-address">{{ plainAddress }}</p>
            <LabelValue label="Email" :value="data.email" />
          </section>

          <section class="risk-details">
            <p><span class="field-label">Risk Covered:</span></p>
            <p>
              Group Accident Insurance (1):
              <span class="checkbox">[{{ groupAccidentCovered ? '✓' : ' ' }}]</span>
            </p>
            <p v-if="data.coveredRisk" class="covered-risk">{{ en(data.coveredRisk) }}</p>
          </section>

          <section class="period-details">
            <p><span class="field-label">Period of Insurance:</span></p>
            <LabelValue label="Start Date" :value="data.periodFrom" />
            <LabelValue label="End Date" :value="data.periodTo" />
          </section>
        </div>

        <section class="policy-details">
          <LabelValue label="Policy No." :value="data.policyNumber" />
          <LabelValue label="Agent / D.O." :value="agentDo" />
          <LabelValue label="Place of Issue" :value="data.issuePlace" />
          <LabelValue label="Date of Issue" :value="data.issueDate" />
          <LabelValue label="Time of Issue" :value="data.issueTime" />
          <LabelValue label="Cash Receipt No." :value="data.receiptNumber" />
          <LabelValue label="Cash Receipt Issue Date" :value="data.receiptIssueDate" />
          <LabelValue label="Cash Receipt Issue Time" :value="data.receiptIssueTime" />
          <LabelValue label="Sum Insured" :value="data.sumInsured" />
          <p v-if="showAccidentSum" class="accident-sum">
            Group Accident Insurance = Rs {{ money(data.accidentalInsuranceSumInsured) }}
          </p>
        </section>
      </div>

      <section class="premium-section">
        <h2>Premium Calculation</h2>
        <div class="premium-heading">
          <span></span><span>Rate</span><span>Premium</span>
        </div>
        <div
          v-for="(row, index) in premiumRows"
          :key="`${row.label}-${index}`"
          class="premium-row"
          :class="{ total: row.total || index === premiumRows.length - 1, tax: isTaxRow(row) }"
        >
          <span>{{ en(row.label) }}</span>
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
        <p>For: <span>{{ en(data.companyName || '..................................') }}</span></p>
        <p>Authorised Signatory</p>
        <p>Name: {{ en(data.authorizedName) }}</p>
        <p>Designation: {{ en(data.authorizedDesignation) }}</p>
        <p>Office Seal:</p>
      </div>
    </footer>

    <DynamicScheduleAttachment
      :data="data"
      language="en"
      class="depositor-dynamic-attachment"
      title="Depositor / Member Details"
    />
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { formatNepaliAmount, toEnglishDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const scalar = (value) => {
  if (Array.isArray(value)) return value.map(scalar).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const selected = ['label_en', 'name_en', 'label', 'name', 'value', 'label_np', 'name_np']
      .map((key) => value[key])
      .find((item) => item !== '' && item != null)
    return selected == null ? '' : scalar(selected)
  }
  return value == null ? '' : String(value)
}
const en = (value) => toEnglishDigits(scalar(value))
const insuredName = computed(() => en(props.data.insuredName).replace(/^श्री\s*/u, 'M/s '))

const LabelValue = defineComponent({
  props: { label: String, value: null },
  setup(rowProps) {
    return () =>
      h('p', { class: 'label-value' }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'field-value' }, en(rowProps.value)),
      ])
  },
})

const rawAddress = computed(() => props.data.insuredAddress)
const parsedAddress = computed(() => {
  let value = rawAddress.value
  if (typeof value === 'string' && value.trim().startsWith('{')) {
    try {
      value = JSON.parse(value)
    } catch {
      return {}
    }
  }
  return value && typeof value === 'object' ? value : {}
})

// English keys first; the Nepali value is only a fallback so a part never prints blank.
const addressKeys = {
  zone: ['zone_name', 'province_name', 'zone_name_np', 'province_name_np'],
  district: ['district_name', 'district', 'district_name_np'],
  municipality: [
    'local_level_name',
    'municipality',
    'local_level_name_np',
    'municipality_np',
  ],
  wardNumber: ['ward_no', 'ward_number'],
  tole: ['tole', 'street'],
}
const addressValue = (key) => {
  if (props.data[key] !== '' && props.data[key] != null) return props.data[key]
  const source = parsedAddress.value
  return addressKeys[key]?.map((item) => source[item]).find((value) => value !== '' && value != null) || ''
}

// A plain-text address (not a structured object) has no parts, so it prints on its own line.
const plainAddress = computed(() => {
  const value = rawAddress.value
  if (typeof value !== 'string' || !value.trim() || value.trim().startsWith('{')) return ''
  return en(value.trim())
})

const groupAccidentCovered = computed(() => {
  const value = props.data.groupAccidentCoverage
  const count = Number(en(value).replace(/,/g, '').trim())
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
  const numeric = Number(en(text).replace(/%/g, '').replace(/,/g, '').trim())
  return Number.isFinite(numeric) ? numeric.toFixed(2) : en(text)
}

const money = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const text = String(value).trim()
  const parenthesized = /^\(.*\)$/.test(text)
  const normalized = en(text)
    .replace(/[(),]/g, '')
    .trim()
  if (!/^-?\d+(?:\.\d+)?$/.test(normalized)) return en(text)
  const formatted = en(formatNepaliAmount(normalized))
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
  if (props.data.coverageDescription) return en(props.data.coverageDescription)
  const count = props.data.depositorCount ? `${en(props.data.depositorCount)} ` : ''
  return `Group accident insurance covering the ${count}depositors named in the list attached to the insured's schedule, with cover under Benefit Schedule items \u201CA\u201D to \u201CC\u201D of the Depositor Insurance Policy.`
})

const benefitCoverage = computed(() =>
  en(props.data.benefitCoverage || 'Benefit Schedule items \u201CA\u201D to \u201CC\u201D only.'),
)
const agentDo = useScheduleAgentDo(() => props.data.agencyCode)
</script>

<style scoped>
.depositor-insurance-schedule-en {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 2mm 9mm 6mm;
  background: #fff;
  color: #111;
  font-family: Arial, 'Noto Sans', sans-serif;
  font-size: 12px;
  font-weight: 400;
  line-height: 1.25;
}
.depositor-insurance-schedule-en > header {
  text-align: center;
}
.depositor-insurance-schedule-en > header h1,
.depositor-insurance-schedule-en > header h2 {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.2;
}
.depositor-insurance-schedule-en > header h2 {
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
.depositor-insurance-schedule-en > footer {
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
  .depositor-insurance-schedule-en {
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
  .depositor-insurance-schedule-en > footer {
    min-height: 0;
  }
}
.depositor-insurance-schedule-en :deep(.depositor-dynamic-attachment) {
  width: 100%;
  min-height: 0;
  padding: 4mm;
  font-weight: 400;
  break-before: page;
  page-break-before: always;
}
.depositor-insurance-schedule-en :deep(.depositor-dynamic-attachment h3) {
  border-width: 1px;
  font-weight: 600;
}
.depositor-insurance-schedule-en :deep(.depositor-dynamic-attachment th),
.depositor-insurance-schedule-en :deep(.depositor-dynamic-attachment td) {
  border-width: 1px;
  font-weight: 400;
}
.depositor-insurance-schedule-en :deep(.depositor-dynamic-attachment th) {
  font-weight: 600;
}
</style>
