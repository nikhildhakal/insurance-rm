<template>
  <article class="personal-accident-micro-insurance-schedule-en engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Schedule of Insurance Policy</h1>

    <table class="details-table">
      <tbody>
        <tr>
          <td><InfoLine label="Insurer Code" :value="data.insurerCode" /></td>
          <td><InfoLine label="Policy Number" :value="data.policyNumber" /></td>
        </tr>
        <tr>
          <td><InfoLine label="Issuing Branch Code" :value="data.branchCode" /></td>
          <td><InfoLine label="Insurance Commencement Date and Time" :value="startDateTime" /></td>
        </tr>
        <tr>
          <td class="detail-block">
            <strong>Insurance Agent</strong>
            <InfoLine label="Name" :value="data.agencyName" />
            <InfoLine label="Agent / D.O." :value="agentDo" />
          </td>
          <td class="detail-block">
            <InfoLine label="Insurance Expiry Date" :value="data.periodTo" />
            <InfoLine label="Premium Receipt Number / Date and Time" :value="premiumPaymentDetails" />
          </td>
        </tr>
        <tr>
          <td class="detail-block">
            <strong>Insured</strong>
            <InfoLine label="Full Name" :value="data.insuredName" />
            <InfoLine label="Address" :value="formatAddress(data.insuredAddress)" />
            <InfoLine label="Contact Number" :value="data.insuredContactNumber" />
          </td>
          <td class="detail-block">
            <InfoLine label="Policy Type: Individual / Group" :value="data.policyType" />
            <InfoLine label="Number of Insured Members" :value="data.insuredMemberCount" />
          </td>
        </tr>
        <tr>
          <td class="detail-block proposer-block">
            <strong>Proposer <small>(if different from the Insured)</small></strong>
            <InfoLine label="Full Name" :value="data.proposerName" />
            <InfoLine label="Address" :value="formatAddress(data.proposerAddress)" />
            <InfoLine label="Contact Number" :value="data.proposerContactNumber" />
          </td>
          <td class="detail-block">
            <strong>Policyholder</strong>
            <InfoLine label="Full Name" :value="data.policyholderName" />
            <InfoLine label="Address" :value="formatAddress(data.policyholderAddress)" />
            <InfoLine label="Proposal Date" :value="data.proposalDate" />
          </td>
        </tr>
      </tbody>
    </table>

    <table class="premium-table">
      <tbody>
        <tr class="premium-heading"><th colspan="2">Sum Insured</th></tr>
        <tr class="sum-insured-row">
          <td><strong>In Figures:</strong> {{ display(data.totalSumInsured) }} <b>(A)</b></td>
          <td><strong>In Words:</strong> {{ display(data.sumInsuredInWords) }}</td>
        </tr>
        <tr><td>Premium Rate:</td><td>{{ displayRate(data.premiumRate) }} <b>(B)</b></td></tr>
        <tr><td>Premium:</td><td>(A) × (B) = {{ display(data.grossPremium) }} <b>(C)</b></td></tr>
        <tr v-if="hasDiscount">
          <td>Direct Discount (if insured without an agent)</td>
          <td>(C) × {{ percentage(data.discountRate || 5) }} = {{ display(data.discountAmount) }} <b>(D)</b></td>
        </tr>
        <tr v-if="hasDiscount"><td>Premium after Discount:</td><td>(C) − (D) = {{ display(data.premiumAfterDiscount) }} <b>(E)</b></td></tr>
        <tr class="tax-row"><td>Value Added Tax:</td><td>{{ premiumRef }} × {{ percentage(data.vatRate) }} = {{ display(data.vatAmount) }} <b>(F)</b></td></tr>
        <tr class="tax-row"><td>Stamp Duty:</td><td>{{ display(data.stampDuty) }} <b>(G)</b></td></tr>
        <tr class="total-row"><td>Total Premium Payable:</td><td>{{ premiumRef }} + (F) + (G) = {{ display(data.totalPremium) }} <b>(H)</b></td></tr>
      </tbody>
    </table>

    <footer>
      <p>Date: <span>{{ display(data.checkedDate) }}</span></p>
      <p>Checked by: <span>{{ display(data.checkedBy) }}</span></p>
      <section>
        <p>(Authorised Signature)</p>
        <p>Name / Designation: {{ authorizedPerson }}</p>
      </section>
    </footer>
  </article>
</template>

<script setup>
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { numericValue, toEnglishDigits } from '@/lib/nepaliNumbers'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { formatFieldValue } from '@/lib/fieldValueFormatter'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(value.label_en || value.name_en || value.value_en || value.label || value.name || value.value || '')
  }
  return String(value ?? '').trim()
}
const display = (value) => toEnglishDigits(plainValue(value))
const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.insuredAddress,
  props.data.proposerAddress,
  props.data.policyholderAddress,
])
// Address from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const formatAddress = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))
const hasDiscount = computed(() => numericValue(props.data?.discountAmount ?? '') !== 0)
const premiumRef = computed(() => (hasDiscount.value ? '(E)' : '(C)'))
const percentage = (value) => {
  const text = display(value)
  return text ? `${text.replace(/%/g, '').trim()}%` : ''
}
const displayRate = percentage
const startDateTime = computed(() => [props.data.periodFrom, props.data.riskStartTime].map(display).filter(Boolean).join(' '))
const premiumPaymentDetails = computed(() =>
  [props.data.premiumReceiptNumber || props.data.receiptNumber, props.data.premiumPaidDate, props.data.premiumPaidTime]
    .map(display)
    .filter(Boolean)
    .join(' '),
)
const authorizedPerson = computed(() => [display(props.data.authorizedName), display(props.data.authorizedDesignation)].filter(Boolean).join(', '))
const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object, Array] },
  setup(lineProps) {
    return () => h('div', { class: 'info-line' }, [
      h('span', lineProps.label),
      h('i', ':'),
      h('span', { class: 'info-value' }, display(lineProps.value)),
    ])
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const agentDo = useScheduleAgentDo(() => props.data.agentLicenseNumber || props.data.agencyCode)
</script>

<style scoped>
.personal-accident-micro-insurance-schedule-en{width:210mm;min-height:297mm;box-sizing:border-box;padding:7mm 7mm 10mm;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:11.5px;font-weight:600;line-height:1.3}.personal-accident-micro-insurance-schedule-en h1{margin:0 0 3mm;text-align:center;font-size:15px;text-decoration:underline}.details-table,.premium-table{width:100%;border-collapse:collapse;table-layout:fixed}.details-table td,.premium-table td,.premium-table th{box-sizing:border-box;border:1px solid #111;padding:.7mm 1.5mm;vertical-align:top}.details-table td{width:50%}.detail-block>strong{display:block;text-decoration:underline}.detail-block small{font-size:10px;font-weight:500;text-decoration:none}.info-line{display:grid;grid-template-columns:max-content 3mm 1fr;min-height:5.2mm;align-items:start}.info-line i{font-style:normal;text-align:center}.info-value{min-width:0;overflow-wrap:anywhere}.premium-table td{height:6mm;vertical-align:middle}.premium-heading th{height:7mm;background:#e7edf1;text-align:left;font-size:12px}.sum-insured-row td{height:8mm;background:#e7edf1}.premium-table td:first-child{width:57%}.premium-table b{float:right}.total-row{font-weight:700}.personal-accident-micro-insurance-schedule-en footer{display:grid;grid-template-columns:1fr 1fr 1.35fr;align-items:start;gap:8mm;padding:6mm 0 0}.personal-accident-micro-insurance-schedule-en footer p{margin:0}.personal-accident-micro-insurance-schedule-en footer>p span{display:inline-block;min-width:28mm;border-bottom:1px dotted #111}.personal-accident-micro-insurance-schedule-en footer section{text-align:center}.personal-accident-micro-insurance-schedule-en footer section p:first-child{margin-bottom:2mm}@media print{.personal-accident-micro-insurance-schedule-en{break-after:auto;page-break-after:auto}}
.personal-accident-micro-insurance-schedule-en{width:100%;max-width:900px;min-height:297mm;margin:0 auto;padding:8px 12px;font-weight:400}
.personal-accident-micro-insurance-schedule-en h1,.personal-accident-micro-insurance-schedule-en .info-line>span:first-child,.personal-accident-micro-insurance-schedule-en .detail-block>strong,.personal-accident-micro-insurance-schedule-en .premium-heading th,.personal-accident-micro-insurance-schedule-en .premium-table td:first-child,.personal-accident-micro-insurance-schedule-en .sum-insured-row strong{font-weight:600}
.personal-accident-micro-insurance-schedule-en .info-value,.personal-accident-micro-insurance-schedule-en .premium-table td:last-child{font-weight:400}
.personal-accident-micro-insurance-schedule-en .tax-row,.personal-accident-micro-insurance-schedule-en .tax-row td,.personal-accident-micro-insurance-schedule-en .tax-row b,.personal-accident-micro-insurance-schedule-en .total-row,.personal-accident-micro-insurance-schedule-en .total-row td{font-weight:600}
@media print{.personal-accident-micro-insurance-schedule-en{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.personal-accident-micro-insurance-schedule-en footer{padding-top:2mm}}
</style>
