<template>
  <article class="household-micro-insurance-schedule-en engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Insurance Policy Schedule</h1>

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
            <InfoLine label="Address" :value="insuredAddressText" />
            <InfoLine label="Contact Number" :value="data.insuredContactNumber" />
          </td>
          <td class="detail-block">
            <InfoLine label="Policy Type (Individual / Group)" :value="data.policyType" />
            <InfoLine :label="subjectDescriptionLabel" :value="data.houseDescription" />
            <InfoLine :label="subjectLocationLabel" :value="houseLocationText" />
          </td>
        </tr>
        <tr>
          <td><InfoLine label="Proposer's Name (if different from the Insured)" :value="data.proposerName" /></td>
          <td><InfoLine :label="subjectTypeLabel" :value="data.houseType" /></td>
        </tr>
        <tr>
          <td class="detail-block">
            <strong>Policyholder</strong>
            <InfoLine label="Full Name" :value="data.policyholderName" />
            <InfoLine label="Address" :value="policyholderAddressText" />
          </td>
          <td class="detail-block">
            <InfoLine :label="contentsLabel" :value="data.propertyDescription" />
            <InfoLine :label="mortgageLabel" :value="data.mortgageInstitutionName" />
          </td>
        </tr>
        <tr>
          <td><InfoLine label="Proposal Date" :value="data.proposalDate" /></td>
          <td><InfoLine :label="otherDetailsLabel" :value="data.otherHouseDetails" /></td>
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
import { stripNepaliParenthetical } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { formatFieldValue } from '@/lib/fieldValueFormatter'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  variant: { type: String, default: 'household' },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const isProperty = computed(() => props.variant === 'property')
const subjectDescriptionLabel = computed(() => isProperty.value ? 'Property Description' : 'House Description')
const subjectLocationLabel = computed(() => isProperty.value ? 'Property Location' : 'House Location')
const subjectTypeLabel = computed(() => isProperty.value ? 'Property Type: Kacchi / Pakki' : 'House Type: Kacchi / Pakki')
const contentsLabel = computed(() => isProperty.value ? 'Description of Property Contents' : 'Description of Household Contents')
const mortgageLabel = computed(() => isProperty.value ? 'Name of Mortgagee Institution (if any)' : 'Name of Mortgagee (if any)')
const otherDetailsLabel = computed(() => isProperty.value ? 'Other Property Details' : 'Other House Details')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(
      value.label_en || value.name_en || value.value_en || value.label || value.name || value.value || value.label_np || value.nepali_name || '',
    )
  }
  return stripNepaliParenthetical(String(value ?? '').trim())
}
const display = (value) => toEnglishDigits(plainValue(value))
const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.insuredAddress,
  props.data.policyholderAddress,
])
// House location saved as address parts: named from the shared address lookups, in English digits.
const { addressLookups: houseLocationLookups } = useEnglishAddressFormatter(() => [props.data.houseLocation])
const houseLocationText = computed(() =>
  toEnglishDigits(formatFieldValue('address', props.data.houseLocation, { language: 'en', lookups: houseLocationLookups.value })),
)
// Addresses from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const formattedAddress = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))

const insuredAddressText = computed(() => formattedAddress(props.data.insuredAddress))
const policyholderAddressText = computed(() => formattedAddress(props.data.policyholderAddress))
const hasDiscount = computed(() => numericValue(props.data?.discountAmount ?? '') !== 0)
const premiumRef = computed(() => (hasDiscount.value ? '(E)' : '(C)'))
const percentage = (value) => {
  const text = display(value)
  return text ? `${text.replace(/%/g, '').trim()}%` : ''
}
const displayRate = percentage
const joined = (...values) => values.map(display).filter(Boolean).join(' ')
const startDateTime = computed(() => joined(props.data.periodFrom, props.data.riskStartTime))
const premiumPaymentDetails = computed(() =>
  joined(props.data.premiumReceiptNumber || props.data.receiptNumber, props.data.premiumPaidDate, props.data.premiumPaidTime),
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
const agentDo = useScheduleAgentDo(() => props.data.agentDo || props.data.agentLicenseNumber || props.data.agencyCode)
</script>

<style scoped>
.household-micro-insurance-schedule-en{width:100%;max-width:900px;min-height:297mm;box-sizing:border-box;margin:0 auto;padding:8px 12px;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:11.5px;font-weight:400;line-height:1.3}
.household-micro-insurance-schedule-en h1{margin:0 0 3mm;text-align:center;font-size:15px}
.household-micro-insurance-schedule-en .details-table,.household-micro-insurance-schedule-en .premium-table{width:100%;border-collapse:collapse;table-layout:fixed}
.household-micro-insurance-schedule-en .details-table td,.household-micro-insurance-schedule-en .premium-table td,.household-micro-insurance-schedule-en .premium-table th{box-sizing:border-box;border:1px solid #111;padding:.7mm 1.5mm;vertical-align:top}
.household-micro-insurance-schedule-en .details-table td{width:50%}
.household-micro-insurance-schedule-en .detail-block>strong{display:block}
.household-micro-insurance-schedule-en .info-line{display:grid;grid-template-columns:minmax(0,1fr) 3mm minmax(0,1.15fr);min-height:5.2mm;align-items:start}
.household-micro-insurance-schedule-en .info-line i{font-style:normal;text-align:center}
.household-micro-insurance-schedule-en .info-value{min-width:0;overflow-wrap:anywhere}
.household-micro-insurance-schedule-en .premium-table td{height:6mm;vertical-align:middle}
.household-micro-insurance-schedule-en .premium-heading th{height:7mm;background:#e7edf1;text-align:left;font-size:12px}
.household-micro-insurance-schedule-en .sum-insured-row td{height:8mm;background:#e7edf1}
.household-micro-insurance-schedule-en .premium-table td:first-child{width:57%}
.household-micro-insurance-schedule-en .premium-table b{float:right}
.household-micro-insurance-schedule-en footer{display:grid;grid-template-columns:1fr 1fr 1.35fr;align-items:start;gap:8mm;padding:6mm 0 0}
.household-micro-insurance-schedule-en footer p{margin:0}
.household-micro-insurance-schedule-en footer>p span{display:inline-block;min-width:28mm;border-bottom:1px dotted #111}
.household-micro-insurance-schedule-en footer section{text-align:center}
.household-micro-insurance-schedule-en footer section p:first-child{margin-bottom:2mm}
.household-micro-insurance-schedule-en h1,.household-micro-insurance-schedule-en .info-line>span:first-child,.household-micro-insurance-schedule-en .detail-block>strong,.household-micro-insurance-schedule-en .premium-heading th,.household-micro-insurance-schedule-en .premium-table td:first-child,.household-micro-insurance-schedule-en .sum-insured-row strong{font-weight:600}
.household-micro-insurance-schedule-en .info-value,.household-micro-insurance-schedule-en .premium-table td:last-child{font-weight:400}
.household-micro-insurance-schedule-en .tax-row,.household-micro-insurance-schedule-en .tax-row td,.household-micro-insurance-schedule-en .tax-row b,.household-micro-insurance-schedule-en .total-row,.household-micro-insurance-schedule-en .total-row td{font-weight:600}
@media print{.household-micro-insurance-schedule-en{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.household-micro-insurance-schedule-en footer{padding-top:2mm}}
</style>
