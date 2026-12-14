<template>
  <article
    class="personal-accident-schedule-en engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Personal Accident Insurance Policy</h1>
    <section class="intro">
      Taking the proposal and declaration stated in the Schedule as the basis of this contract,
      {{ display(data.companyName || data.insurerName || '.....................................') }}
      (hereinafter called the Insurer) has received the premium
      payable as stated in this Schedule. Accordingly, the Insurer shall pay at its office, as per the Schedule, the
      amount of loss arising from the death of the Insured or from an accident. The period, table of
      benefits, definitions, exclusions and conditions of this policy shall be deemed an integral
      part of this contract.
    </section>

    <section class="schedule-box">
      <div class="identity-grid" :class="{ 'merged-insured': !showSeparateProposer }">
        <section v-if="showSeparateProposer" class="proposer-details">
          <h3>Of the Proposer, where the Proposer differs from the Insured</h3>
          <InfoLine label="1. Full Name" :value="data.proposerName" />
          <InfoLine label="2. Address" :value="addressText(data.proposerAddress)" />
          <InfoLine label="3. Occupation" :value="data.proposerOccupation" />
        </section>
        <section class="policy-details">
          <InfoLine label="Date of Proposal" :value="data.proposalDate" />
          <h3>Of the Policy:</h3>
          <InfoLine label="1. Policy No." :value="data.policyNumber" />
          <InfoLine label="2. Place of Issue" :value="data.issuePlace" />
          <InfoLine label="3. Date of Issue" :value="data.issueDate" />
          <InfoLine label="4. Time of Issue" :value="data.issueTime" />
        </section>
        <section class="insured-person">
          <h3>Of the Insured</h3>
          <InfoLine label="1. Full Name" :value="data.insuredPersonName || data.insuredName" />
          <InfoLine label="2. Address" :value="addressText(data.insuredPersonAddress || data.insuredAddress)" />
          <InfoLine label="3. Occupation" :value="data.insuredPersonOccupation" />
          <InfoLine label="4. Age" :value="data.insuredPersonAge" />
        </section>
        <section class="cover-details">
          <InfoLine label="Sum Insured Rs." :value="data.totalSumInsured" />
          <InfoLine label="In Words" :value="data.sumInsuredInWords" />
          <InfoLine label="Receipt No." :value="data.receiptNumber" />
          <div class="period-line">
            <strong>Period of Insurance</strong
            ><span class="field-value">From {{ display(data.periodFrom) }} to {{ display(data.periodTo) }}</span>
          </div>
        </section>
      </div>

      <div class="nominee-premium-grid">
        <section>
          <h3>Of the Nominee:</h3>
          <InfoLine label="1. Full Name" :value="data.beneficiaryName" />
          <InfoLine label="2. Mother's Full Name" :value="data.beneficiaryMotherName" />
          <InfoLine label="3. Father's Full Name" :value="data.beneficiaryFatherName" />
          <InfoLine
            class="beneficiary-relationship-line"
            label="4. Relationship between the Insured and the Nominee"
            :value="data.beneficiaryRelationship"
          />
          <div class="agent-block">
            <InfoLine label="Agent / D.O." :value="agentDo" />
          </div>
        </section>
        <section class="premium-section">
          <h3>Premium Calculation</h3>
          <div
            v-for="(row, index) in premiumRows"
            :key="index"
            class="premium-row"
            :class="{
              tax: isTaxRow(row.label),
              total: row.total || index === premiumRows.length - 1,
            }"
          >
            <span>{{ display(row.label) }}</span
            ><span class="premium-value">{{ row.rate }}</span
            ><em>{{ row.amount }}</em>
          </div>
        </section>
      </div>

      <section class="payment-clause">
        <h3>Person entitled to payment:</h3>
        <p>
          If living, the Insured personally; failing that, the person nominated by the Insured;
          failing that, the dependants of the Insured in accordance with the Insurance Act and
          prevailing law, shall receive payment under this policy.
        </p>
      </section>
      <section class="payment-clause">
        <h3>Circumstances in which payment is made:</h3>
        <p>
          For physical injury sustained by the Insured solely and directly as a result of an accident
          defined in this policy during the period this policy remains in force, the Insurer shall pay
          the amount stated in the Table of Benefits of this policy.
        </p>
      </section>
      <div class="blank-space"></div>
    </section>

    <footer>
      <div class="qr-placeholder"></div>
      <div>
        <p>For: {{ display(data.companyName || '..................................') }}</p>
        <p>Authorised Signatory</p>
        <p>Name: {{ display(data.authorizedName) }}</p>
        <p>Designation: {{ display(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { formatFieldValue } from '@/lib/fieldValueFormatter'

const props = defineProps({ data: { type: Object, default: () => ({}) } })

const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.proposerAddress,
  props.data.insuredPersonAddress,
  props.data.insuredAddress,
])
// Address from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const addressText = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const selected =
      value.label_en ??
      value.name_en ??
      value.label ??
      value.name ??
      value.value_en ??
      value.value ??
      value.label_np ??
      value.nepali_name ??
      ''
    return selected === value ? '' : plainValue(selected)
  }
  return String(value ?? '').trim()
}
const display = (value) => toEnglishDigits(plainValue(value))
const selectionValue = (value) => plainValue(value)
const showSeparateProposer = computed(
  () => String(selectionValue(props.data.separateProposerFromInsured) ?? '').trim().toLowerCase() === 'yes',
)
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )
const displayRate = (value) => {
  if (value === '' || value == null) return ''
  const numericRate = Number(
    toEnglishDigits(plainValue(value)).replace(/%/g, '').replace(/,/g, '').trim(),
  )
  return Number.isFinite(numericRate) ? display(numericRate.toFixed(2)) : display(value)
}
const InfoLine = defineComponent({
  props: { label: String, value: null },
  setup(lineProps) {
    return () =>
      h('div', { class: 'info-line' }, [
        h('span', { class: 'field-label' }, lineProps.label),
        h('i', ':'),
        h('span', { class: 'info-value' }, display(lineProps.value)),
      ])
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const fallbackPremiumRows = computed(() => [
  { label: 'Gross Premium', rate: '', amount: display(props.data.grossPremium) },
  {
    label: 'Direct Discount',
    rate: props.data.discountRate === '' ? '' : `${displayRate(props.data.discountRate)}%`,
    amount: `(${display(props.data.discountAmount)})`,
  },
  { label: 'Total', rate: '', amount: display(props.data.premiumAfterDiscount) },
  { label: 'Riot / Terrorism / Malicious Damage', rate: '', amount: display(props.data.riotPremium) },
  { label: 'Total', rate: '', amount: display(props.data.premiumSubtotal) },
  { label: 'Stamp Duty', rate: '', amount: display(props.data.stampDuty) },
  {
    label: `VAT ${displayRate(props.data.vatRate || 13)}%`,
    rate: '',
    amount: display(props.data.vatAmount),
  },
  { label: 'Total Premium', rate: '', amount: display(props.data.totalPremium) },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: row?.rate === '' || row?.rate == null ? '' : `${displayRate(row.rate)}%`,
    amount: display(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above.
const premiumRows = computed(() => withoutZeroAmountRows(rawPremiumRows.value))
const agentDo = useScheduleAgentDo(() => props.data.agencyCode)
</script>

<style scoped>
.personal-accident-schedule-en {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 6mm 9mm 7mm;
  background: #fff;
  color: #111;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.28;
}
.personal-accident-schedule-en h1 {
  margin: 0 0 3mm;
  text-align: center;
  font-size: 14px;
  font-weight: 700;
}
.intro {
  min-height: 20mm;
  text-align: justify;
}
.schedule-box {
  border: 2px solid #111;
}
.schedule-box > h2 {
  height: 6mm;
  box-sizing: border-box;
  margin: 0;
  text-align: center;
  border-bottom: 1px solid #111;
  font-size: 13px;
}
.identity-grid,
.nominee-premium-grid {
  display: grid;
  grid-template-columns: 50% 50%;
  border-bottom: 1px solid #111;
}
.identity-grid {
  grid-template-rows: minmax(34mm, auto) minmax(34mm, auto);
}
.identity-grid > section,
.nominee-premium-grid > section {
  min-width: 0;
  padding: 1mm;
}
.proposer-details {
  grid-column: 1;
  grid-row: 1;
  border-right: 1px solid #111;
  border-bottom: 1px solid #111;
}
.policy-details {
  grid-column: 2;
  grid-row: 1;
  border-bottom: 1px solid #111;
}
.insured-person {
  grid-column: 1;
  grid-row: 2;
  border-right: 1px solid #111;
}
.cover-details {
  grid-column: 2;
  grid-row: 2;
}
.identity-grid.merged-insured .insured-person {
  grid-row: 1 / 3;
}
.nominee-premium-grid > section {
  border-right: 1px solid #111;
}
.nominee-premium-grid > section:last-child {
  border-right: 0;
}
.nominee-premium-grid {
  min-height: 58mm;
}
.schedule-box h3 {
  margin: 0 0 1mm;
  text-decoration: underline;
  font-size: 12px;
}
.info-line {
  display: grid;
  grid-template-columns: 30mm 3mm 1fr;
  min-height: 6mm;
  align-items: start;
}
.beneficiary-relationship-line {
  grid-template-columns: 50mm 3mm 1fr;
}
.nominee-premium-grid > section:first-child .info-line:not(.beneficiary-relationship-line) {
  grid-template-columns: 38mm 3mm 1fr;
}
.info-line i {
  font-style: normal;
}
.info-value {
  font-weight: 600;
  overflow-wrap: anywhere;
}
.cover-details .period-line {
  display: grid;
  grid-template-columns: 24mm 1fr;
  min-height: 10mm;
  margin: 2mm -1mm 0;
  padding: 2mm 1mm;
  border-top: 1px solid #111;
}
.agent-block {
  margin: 3mm -1mm -1mm;
  padding: 1mm;
  border-top: 1px solid #111;
}
.premium-row {
  display: grid;
  grid-template-columns: 1fr 13mm 25mm;
  min-height: 5.5mm;
  align-items: center;
}
.premium-row .premium-value,
.premium-row em {
  text-align: right;
  font-style: normal;
  font-weight: 600;
}
.premium-row:last-child {
  font-weight: 600;
  text-decoration: underline;
}
.payment-clause {
  min-height: 15mm;
  padding: 1mm;
  border-bottom: 1px solid #111;
}
.payment-clause h3,
.payment-clause p {
  margin: 0;
}
.blank-space {
  height: 39mm;
}
.personal-accident-schedule-en > footer {
  display: grid;
  grid-template-columns: 68% 32%;
  min-height: 37mm;
  padding: 3mm 4mm;
}
.personal-accident-schedule-en > footer p {
  margin: 0 0 2mm;
}
.personal-accident-schedule-en > footer > div:last-child p:nth-child(2) {
  margin-top: 6mm;
}
.qr-placeholder {
  width: 28mm;
  height: 28mm;
}
@media print {
  .personal-accident-schedule-en {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .personal-accident-schedule-en .intro,
  .personal-accident-schedule-en .schedule-box,
  .personal-accident-schedule-en .identity-grid,
  .personal-accident-schedule-en .nominee-premium-grid,
  .personal-accident-schedule-en > footer {
    min-height: 0;
  }
  .personal-accident-schedule-en .identity-grid {
    grid-template-rows: minmax(0, auto) minmax(0, auto);
  }
  .personal-accident-schedule-en .blank-space {
    height: 0;
  }
}
.personal-accident-schedule-en {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.personal-accident-schedule-en .schedule-box {
  border-width: 1px;
}
.personal-accident-schedule-en h3,
.personal-accident-schedule-en .field-label,
.personal-accident-schedule-en .info-line > span:first-child,
.personal-accident-schedule-en .period-line strong,
.personal-accident-schedule-en .premium-row > span:first-child,
.personal-accident-schedule-en .premium-value {
  font-weight: 600;
}
.personal-accident-schedule-en .info-value,
.personal-accident-schedule-en .field-value,
.personal-accident-schedule-en .premium-row em {
  font-weight: 400;
}
.personal-accident-schedule-en .premium-row.tax,
.personal-accident-schedule-en .premium-row.total {
  font-weight: 600;
}
.personal-accident-schedule-en .premium-row.tax em,
.personal-accident-schedule-en .premium-row.total em {
  font-weight: 600;
}
</style>
