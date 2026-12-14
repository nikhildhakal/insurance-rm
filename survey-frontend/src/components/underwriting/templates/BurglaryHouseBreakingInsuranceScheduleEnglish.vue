<template>
  <article class="burglary-house-breaking-schedule-en engineering-schedule-page watermarked-schedule" lang="en">
    <section class="burglary-page primary-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
      <header class="title">Burglary and House Breaking Insurance Policy</header>

      <section class="schedule-frame">
        <div class="top-grid">
          <section class="insured-panel">
            <strong>Insured:</strong>
            <div class="insured-lines">
              <p v-if="data.bankName">{{ enParty(data.bankName) }}</p>
              <p v-if="data.bankBranch" class="indent">{{ en(data.bankBranch) }}</p>
              <p v-if="data.borrowerName">Borrower: {{ enParty(data.borrowerName) }}</p>
              <p v-if="data.borrowerAddress" class="indent">{{ borrowerAddressText }}</p>
              <p v-if="!data.bankName && !data.borrowerName">{{ enParty(data.insuredName) }}</p>
              <p v-if="!data.borrowerAddress">{{ insuredAddressText }}</p>
            </div>

            <div class="premium-table">
              <div
                v-for="(row, index) in premiumRows"
                :key="`${row.label}-${index}`"
                class="premium-row"
                :class="{ total: row.total, tax: isTaxRow(row) }"
              >
                <span>{{ en(row.label) }}</span><b>{{ row.rate }}</b><em>{{ row.amount }}</em>
              </div>
            </div>
          </section>

          <section class="meta-panel">
            <dl>
              <template v-for="row in metaRows" :key="row.label">
                <dt class="meta-label">{{ row.label }}</dt>
                <dd class="meta-separator">:</dd>
                <dd class="meta-value" :class="{ amount: row.amount }">{{ row.value }}</dd>
              </template>
            </dl>
            <strong class="period-title">Period of Insurance:</strong>
            <dl class="period">
              <dt class="meta-label">From</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ en(data.periodFrom) }}</dd>
              <dt class="meta-label">To</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ en(data.periodTo) }}</dd>
              <dt class="meta-label">Invoice / Receipt No.</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ en(data.receiptNumber) }}</dd>
            </dl>
          </section>
        </div>

        <p class="risk-location">
          Sheds, garages and other buildings outside the main building, whether open or enclosed, and any
          other building whether or not connected with the main premises, are not covered unless
          specifically insured.
          <span v-if="locationText"><strong>Location:</strong> {{ locationText }}</span>
        </p>

        <h2><strong>Description of Insured Property</strong></h2>
        <section class="property-details">
          <p>
            Up to a total sum insured of Rs. {{ en(data.totalSumInsured || '................') }},
            for loss or damage by burglary and house breaking to property at the said premises that
            belongs to the insured, or that is held in trust, on commission or in custody, or is jointly
            owned with others, for which the insured is liable.
          </p>
          <p v-if="data.propertyDescription" class="description">{{ propertyDescriptionText }}</p>
          <div class="coverage">
            <div v-if="data.generalTemplate" class="general-template-content">{{ data.generalTemplate }}</div>
            <template v-else>
              <p>Restrictions imposed for the period of this policy:</p>
              <ol>
                <li>
                  A security system must be maintained against dishonesty or ill intent of the persons
                  connected with the premises stated.
                </li>
                <li>A family member or a security guard must be present on the premises at night.</li>
                <li>
                  Accounts of the goods kept on the stated premises must be maintained according to bills
                  and invoices.
                </li>
                <li>All doors and windows must be securely closed.</li>
              </ol>
              <p>
                Compulsory excess: The insured shall bear 5 percent of the loss or damage amount of each
                claim, or a minimum of Rs. 2,500.00, whichever is higher.
              </p>
              <p>
                Riot, terrorism and malicious damage, and the risk of malicious damage, are not covered
                under this policy.
              </p>
            </template>
          </div>
        </section>
      </section>

      <footer class="primary-footer">
        <p class="footer-copy">
          IN WITNESS WHEREOF the Undersigned being duly authorized by Directions the Company and behalf of the Company has hereunto set his hand
        </p>
        <div class="signature">
          <p class="company-signature"><em>for</em>&nbsp;&nbsp;{{ en(data.companyName || '..................................') }}</p>
          <p class="signature-space">Authorised Signature</p>
          <p><strong>Name:</strong> {{ en(data.authorizedName || '') }}</p>
          <p><strong>Designation:</strong> {{ en(data.authorizedDesignation || '') }}</p>
        </div>
      </footer>
    </section>

    <DynamicScheduleAttachment
      :data="data"
      :numeric-decimals="2"
      language="en"
      class="burglary-attachment-page"
      title="Burglary and House Breaking Insurance Policy – Attached Schedule"
    />
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const en = (value) => {
  const plain = (input) => {
    if (Array.isArray(input)) return input.map(plain).filter(Boolean).join(', ')
    if (input && typeof input === 'object') {
      return plain(input.label_en ?? input.label ?? input.name ?? input.value ?? input.label_np ?? '')
    }
    return String(input ?? '').trim()
  }
  return toEnglishDigits(plain(value))
}
const enParty = (value) => en(value).replace(/^(?:श्री|श्रीमती|सुश्री)\s*/u, 'M/s ').trim()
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

const fallbackPremiumRows = computed(() => [
  { label: 'Gross Premium', rate: '', amount: en(props.data.grossPremium) },
  {
    label: 'Direct Discount',
    rate: percentage(props.data.discountRate),
    amount: `(${en(props.data.discountAmount)})`,
  },
  { label: 'Total', rate: '', amount: en(props.data.premiumAfterDiscount) },
  { label: 'Riot / Terrorism / Malicious Damage', rate: '', amount: en(props.data.riotPremium) },
  { label: 'Total', rate: '', amount: en(props.data.premiumSubtotal) },
  { label: 'Add: Stamp Duty Rs.', rate: '', amount: en(props.data.stampDuty) },
  {
    label: `Add: ${rateValue(props.data.vatRate || 13)}% VAT Rs.`,
    rate: '',
    amount: en(props.data.vatAmount),
  },
  { label: 'Grand Total Rs.', rate: '', amount: en(props.data.totalPremium), total: true },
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
const isTaxRow = (row) => /stamp\s*duty|\bvat\b|टिकट|मू\.\s*अ\.\s*कर/i.test(String(row?.label ?? ''))

const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.insuredAddress,
  props.data.borrowerAddress,
  props.data.riskLocation,
  props.data.propertyDescription,
])

// Address from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const formattedAddress = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))

const insuredAddressText = computed(() => formattedAddress(props.data.insuredAddress))
const borrowerAddressText = computed(() => formattedAddress(props.data.borrowerAddress))
const locationText = computed(() => formattedAddress(props.data.riskLocation))
const propertyDescriptionText = computed(() => formattedAddress(props.data.propertyDescription))
const metaRows = computed(() => [
  { label: 'Policy No.', value: en(props.data.policyNumber) },
  { label: 'Agent / D.O.', value: agentDo.value },
  { label: 'Place of Issue', value: en(props.data.issuePlace) },
  { label: 'Date of Issue', value: en(props.data.issueDate) },
  { label: 'Time of Issue', value: en(props.data.issueTime) },
  { label: '(a) Sum Insured Rs.', value: en(props.data.totalSumInsured), amount: true },
])
const agentDo = useScheduleAgentDo(() => en(props.data.agencyName))
</script>

<style scoped>
.burglary-house-breaking-schedule-en {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  color: #111;
  background: #fff;
  font-family: Arial, sans-serif;
  font-size: 12px;
  line-height: 1.32;
}
.burglary-page {
  width: 100%;
  min-height: 297mm;
  box-sizing: border-box;
  background: #fff;
}
.primary-page {
  padding: 0;
}
.title {
  margin-bottom: 5px;
  text-align: center;
  font-weight: 600;
  font-size: 14px;
  line-height: 1.18;
}
.schedule-frame {
  min-height: 218mm;
  box-sizing: border-box;
  border: 1px solid #111;
  font-weight: 400;
}
.top-grid {
  display: grid;
  grid-template-columns: 44% 56%;
  min-height: 82mm;
  border-bottom: 1px solid #111;
}
.insured-panel {
  position: relative;
  min-width: 0;
  padding: 2mm 1mm 0;
  border-right: 1px solid #111;
}
.insured-lines {
  min-height: 44mm;
  padding: 1mm 0;
}
.insured-lines p {
  margin: 0 0 1.5mm;
}
.insured-lines .indent {
  padding-left: 8mm;
}
.premium-table {
  margin: 0 -1mm;
  border-top: 1px solid #111;
  padding: 1mm;
}
.premium-row {
  display: grid;
  grid-template-columns: 1fr 12mm 23mm;
  min-height: 4.6mm;
  align-items: center;
}
.premium-row b {
  text-align: right;
  font-weight: 600;
}
.premium-row em {
  text-align: right;
  font-style: normal;
}
.premium-row.total {
  font-weight: 600;
  text-decoration: underline;
}
.premium-row.tax,
.premium-row.tax b {
  font-weight: 600;
}
.meta-panel {
  padding: 4mm 2mm;
}
.meta-panel dl {
  display: grid;
  grid-template-columns: 40mm 3mm 1fr;
  margin: 0;
  row-gap: 1.5mm;
}
.meta-panel dt,
.meta-panel dd {
  margin: 0;
}
.meta-panel dt {
  font-weight: 600;
}
.insured-panel > strong,
.period-title,
.risk-location span strong {
  font-weight: 600;
}
.meta-panel dd.meta-value {
  font-weight: 400;
}
.meta-panel dd.amount {
  text-align: left;
}
.period-title {
  display: block;
  margin-top: 2mm;
  padding-top: 2mm;
  border-top: 1px solid #111;
}
.period {
  margin-top: 1mm !important;
}
.meta-panel dl > dt:first-child {
  font-weight: 600;
}
:deep(.burglary-attachment-page .table-section > h3),
:deep(.burglary-attachment-page .table-section thead th),
:deep(.burglary-attachment-page .dynamic-attachment-page header .policy-number > span) {
  font-weight: 600;
}
:deep(.burglary-attachment-page .dynamic-attachment-page .serial) {
  width: 6%;
  text-align: center;
}
.risk-location {
  min-height: 10mm;
  box-sizing: border-box;
  margin: 0;
  padding: 1mm;
  border-bottom: 1px solid #111;
  font-size: 12px;
}
.risk-location span {
  margin-left: 3mm;
  font-weight: 400;
}
.risk-location span strong {
  font-weight: 600;
}
.schedule-frame h2 {
  height: 7mm;
  box-sizing: border-box;
  margin: 0;
  padding: 1mm;
  text-align: center;
  border-bottom: 1px solid #111;
  font-size: 13px;
}
.property-details {
  height: 118mm;
  box-sizing: border-box;
  padding: 2mm 1mm;
}
.property-details p {
  margin: 0 0 2mm;
  text-align: justify;
}
.property-details .description {
  font-weight: 400;
}
.coverage {
  margin-top: 2mm;
}
.general-template-content {
  white-space: pre-line;
}
.coverage ol {
  margin: 0 0 0 5mm;
  padding-left: 4mm;
}
.coverage li {
  margin-bottom: 0.7mm;
}
.primary-footer {
  display: block;
  min-height: 0;
  padding: 3mm 0;
}
.footer-copy {
  margin: 0 0 8mm;
  line-height: 1.3;
}
.signature {
  width: 38%;
  margin-left: auto;
  text-align: right;
}
.signature p {
  margin: 0 0 2mm;
}
.signature-space {
  margin-top: 10mm !important;
}
.company-signature {
  font-weight: 600;
}
:deep(.burglary-attachment-page) {
  width: 100%;
  box-sizing: border-box;
  padding: 4mm;
  font-weight: 400;
}
:deep(.burglary-attachment-page h3) {
  border: 1px solid #111;
  border-bottom: 0;
}
:deep(.burglary-attachment-page th),
:deep(.burglary-attachment-page td) {
  border: 1px solid #111;
  font-weight: 400;
}
:deep(.burglary-attachment-page th),
:deep(.burglary-attachment-page tfoot th) {
  font-weight: 600;
}
:deep(.burglary-attachment-page th:nth-child(2)),
:deep(.burglary-attachment-page td:nth-child(2)) {
  width: 35%;
}
@media print {
  .burglary-house-breaking-schedule-en {
    max-width: none;
    min-height: 0;
    padding: 4mm;
  }
  .burglary-page {
    min-height: 0;
  }
  .primary-page {
    padding: 0;
  }
  .schedule-frame {
    height: auto;
    min-height: 0;
  }
  .property-details {
    height: auto;
    min-height: 100mm;
  }
  .burglary-page {
    break-after: page;
    page-break-after: always;
  }
  .burglary-page:last-child {
    break-after: auto;
    page-break-after: auto;
  }
}
</style>
