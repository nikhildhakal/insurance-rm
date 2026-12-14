<template>
  <article class="cash-in-transit-schedule-en watermarked-schedule" lang="en">
    <section class="cash-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
      <h1>Cash in Transit Insurance Policy Schedule</h1>
      <section class="intro">
        <p>
          The insured named in the schedule of this policy has paid, or agreed to pay, the premium to
          {{ en(data.companyName || '..................................') }} (hereinafter the "Company") on the stated date. On the basis of the
          proposal and declaration, which form the basis of this contract, the Company shall indemnify the
          insured, up to the limits stated in this policy, for any event, loss or damage of the insured
          kind occurring within the full period of insurance.
        </p>
        <p>
          <strong>Definition:</strong> "Cash" means cash, bank drafts, bank notes, cheques, postal orders,
          money orders and current postage stamps. "Bank" means every kind of bank, post office,
          government treasury or any institution designated as a "Bank".
        </p>
      </section>

      <section class="main-box">
        <div class="summary-grid">
          <div class="insured">
            <strong>Insured:</strong>
            <p>{{ en(data.insuredName) }}</p>
            <p>{{ en(data.insuredAddress) }}</p>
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
              <span>Date of Proposal:</span><b>{{ en(data.proposalDate) }}</b
              ><span>Invoice No.:</span><b>{{ en(data.invoiceNumber) }}</b>
            </div>
            <p><strong>Business:</strong> {{ en(data.business) }}</p>
            <p><strong>Place of Use:</strong> {{ en(data.placeOfUse) }}</p>
          </div>
          <div class="premium">
            <div v-for="row in premiumRows" :key="row.label">
              <span>{{ en(row.label) }}</span
              ><b>{{ row.rate }}</b
              ><em>{{ row.amount }}</em>
            </div>
          </div>
        </div>

        <DynamicScheduleAttachment :data="data" inline language="en" />

        <section class="notes">
          <p>The Company's liability for any one loss or damage shall not exceed the stated limit.</p>
          <p>Additional restrictions (if any): {{ en(data.generalTemplate || '-') }}</p>
          <strong
            >Details of cash deposited must be reported to the Company at the end of each month.</strong
          >
        </section>
      </section>
      <footer>
        <div>
          <p>For: {{ en(data.companyName || '..................................') }}</p>
        </div>
        <div>
          <p>Authorised Signatory</p>
          <p>Name: {{ en(data.authorizedName) }}</p>
          <p>Designation: {{ en(data.authorizedDesignation) }}</p>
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
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const en = (value) => toEnglishDigits(value ?? '')
const rateValue = (value) => {
  if (value === '' || value == null) return ''
  const text = toEnglishDigits(value).trim().replace(/%$/, '').replace(/,/g, '')
  const numericRate = Number(text)
  return Number.isFinite(numericRate) ? numericRate.toFixed(2) : en(value)
}
const percentage = (value) => {
  const displayed = rateValue(value).trim().replace(/%$/, '')
  return displayed ? `${displayed}%` : ''
}
const metaRows = computed(() => [
  { label: 'Policy No.', value: en(props.data.policyNumber) },
  { label: 'Agent / D.O.', value: agentDo.value },
  { label: 'Place of Issue', value: en(props.data.issuePlace) },
  { label: 'Date of Issue', value: en(props.data.issueDate) },
  { label: 'Time of Issue', value: en(props.data.issueTime) },
  {
    label: 'Period of Insurance',
    value: `From ${en(props.data.periodFrom)} to ${en(props.data.periodTo)}`,
  },
])
const fallbackPremiumRows = computed(() => [
  { label: 'Gross Premium', rate: '', amount: en(props.data.grossPremium) },
  {
    label: 'Direct Discount',
    rate: percentage(props.data.discountRate),
    amount: `(${en(props.data.discountAmount)})`,
  },
  { label: 'Total', rate: '', amount: en(props.data.premiumAfterDiscount) },
  { label: 'Add: Stamp Duty Rs.', rate: '', amount: en(props.data.stampDuty) },
  {
    label: `Add: ${rateValue(props.data.vatRate || 13)}% VAT Rs.`,
    rate: '',
    amount: en(props.data.vatAmount),
  },
  { label: 'Grand Total Rs.', rate: '', amount: en(props.data.totalPremium) },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: percentage(row?.rate),
    amount: en(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above.
const premiumRows = computed(() => withoutZeroAmountRows(rawPremiumRows.value))
const agentDo = useScheduleAgentDo(() => en(props.data.agencyName))
</script>

<style scoped>
.cash-in-transit-schedule-en {
  width: 210mm;
  color: #111;
  background: #fff;
  font-family: Arial, sans-serif;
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
