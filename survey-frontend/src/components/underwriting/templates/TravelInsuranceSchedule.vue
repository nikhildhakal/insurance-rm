<template>
  <article class="travel-insurance-schedule watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>TRAVEL INSURANCE POLICY</h1>

    <section class="schedule-frame">
      <div class="main-grid">
        <section class="insured-panel">
          <div class="insured-heading">
            <strong>Name &amp; Address of Insured</strong><strong>Date of Birth</strong>
          </div>
          <div class="insured-main">
            <div>
              <p v-if="text(data.bankFinance)">{{ text(data.bankFinance) }}</p>
              <p v-if="address(data.bankFinanceAddress)">{{ address(data.bankFinanceAddress) }}</p>
              <p>{{ text(data.insuredName) }}</p>
              <p v-if="addressText">{{ addressText }}</p>
              <p v-if="text(data.careOfName || data.careOf)">C/O: {{ text(data.careOfName || data.careOf) }}</p>
              <p v-if="address(data.careOfAddress)">{{ address(data.careOfAddress) }}</p>
            </div>
            <p>{{ text(data.dateOfBirth) }}</p>
          </div>
          <div class="identity-lines">
            <InfoLine label="Passport No" :value="data.passportNumber" />
            <InfoLine label="Phone No" :value="data.phoneNumber" />
          </div>
          <div class="travel-details">
            <InfoLine label="Plan" :value="data.plan" />
            <InfoLine label="Package" :value="data.package" />
            <InfoLine label="Area" :value="data.area" />
            <InfoLine label="Country" :value="data.country" />
          </div>
        </section>

        <section class="policy-panel">
          <InfoLine label="Policy No." :value="data.policyNumber" />
          <InfoLine label="Agent / D.O." :value="agentDo" />
          <InfoLine label="Issued At" :value="data.issuePlace" />
          <InfoLine label="Issued Date" :value="data.issueDate" />
          <InfoLine label="Issued Time" :value="data.issueTime" />
          <InfoLine label="Bill No" :value="data.billNumber" />
          <section class="period-block">
            <h2>Period Of Insurance</h2>
            <InfoLine label="From" :value="data.periodFrom" />
            <InfoLine label="To" :value="data.periodTo" />
            <InfoLine label="No. of days" :value="data.numberOfDays" />
          </section>
          <section class="premium-block">
            <h2>Premium(Per Person/Family)</h2>
            <div class="premium-row"><span>Premium</span><span>{{ text(data.foreignCurrency) }}</span><strong>{{ money(data.foreignPremium) }}</strong></div>
            <div class="premium-row"><span>Exchange Rate</span><span></span><strong>{{ money(data.exchangeRate) }}</strong></div>
            <div class="premium-row premium-main"><span>Premium</span><span>Rs</span><strong>{{ money(premiumAmount) }}</strong></div>
            <div class="premium-row tax-row"><span>Stamp Duty</span><span>Rs</span><strong>{{ money(data.stampDuty) }}</strong></div>
            <div class="premium-row tax-row"><span>VAT</span><span>Rs</span><strong>{{ money(data.vatAmount) }}</strong></div>
            <div class="premium-row total-row"><span>Total Premium</span><span>Rs</span><strong>{{ money(data.totalPremium) }}</strong></div>
          </section>
        </section>
      </div>

      <section v-if="coverTables.length" class="cover-table-section">
        <ScheduleDynamicTables
          :tables="coverTables"
          language="en"
          weighted-columns
          schedule-format
          table-gap="0"
        />
      </section>
      <section v-else class="empty-cover-table"><h2>Schedule of Cover</h2></section>
      <p class="coverage-note">{{ text(data.coverageNote) }}</p>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>for</em><strong>{{ text(data.companyName) || '........................' }}</strong></p>
        <p>Authorised Signature</p>
        <p>Name: {{ text(data.authorizedName) }}</p>
        <p>Designation: {{ text(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { computed, defineComponent, h } from 'vue'
import {
  formatEnglishAmount,
  toEnglishDigits,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(value.label_en ?? value.name_en ?? value.value_en ?? value.label ?? value.name ?? value.value ?? value.label_np ?? '')
  }
  return String(value ?? '').trim()
}
const text = (value) => toEnglishDigits(plainValue(value)).trim()
const money = (value) => (text(value) ? formatEnglishAmount(value) : '')

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object, Array] },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-line' }, [
        h('span', rowProps.label),
        h('i', ':'),
        h('strong', text(rowProps.value)),
      ])
  },
})

const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.insuredAddress,
  props.data.bankFinanceAddress,
  props.data.careOfAddress,
])
const address = (value) => toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))
const addressText = computed(() => address(props.data.insuredAddress))
const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(text).join('-'),
)
const premiumAmount = computed(
  () => props.data.premiumPerPerson || props.data.premiumAfterDiscount || props.data.grossPremium,
)

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const label = (item) => String(item?.label || item?.label_np || item?.value || '').trim()
const dynamicTables = computed(() => {
  const fields = Array.isArray(props.data.tableFields) ? props.data.tableFields : []
  const rowsByField =
    props.data.tableRows && typeof props.data.tableRows === 'object' ? props.data.tableRows : {}
  return fields
    .filter((field) => field?.control === 'table' && field?.value && !hidden(field.hidden))
    .map((field) => ({
      key: field.value,
      title: label(field),
      columns: (Array.isArray(field.columns) ? field.columns : [])
        .filter((column) => column?.value && !hidden(column.hidden))
        .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
        .map((column) => ({
          key: column.value,
          label: label(column),
          control: column.control,
          width: /name|description|benefit|remark/i.test(`${column.value} ${label(column)}`) ? 'large' : 'medium',
          numeric: column?.type === 'number' || column?.numeric || /sum.*insured|maximum.*insured|excess/i.test(`${column.value} ${label(column)}`),
        })),
      rows: Array.isArray(rowsByField[field.value])
        ? rowsByField[field.value]
        : Array.isArray(field.default_rows)
          ? field.default_rows
          : [],
    }))
    .filter((table) => table.columns.length)
})
const coverTables = computed(() => {
  if (Array.isArray(props.data.travelCoverRows) && props.data.travelCoverRows.length) {
    return [{
      key: 'travel-cover',
      title: 'Schedule of Cover',
      columns: [
        { key: 'section', label: 'Section', width: 'small' },
        { key: 'benefit', label: 'Benefit / Risk', width: 'large' },
        { key: 'maxSumInsured', label: 'Max. Sum Insured', width: 'medium', numeric: true },
        { key: 'excess', label: 'Excess', width: 'medium', numeric: true },
      ],
      rows: props.data.travelCoverRows.map((row) => ({
        section: row.section,
        benefit: row.benefit,
        maxSumInsured: row.maxSumInsured,
        excess: row.excess,
      })),
    }]
  }
  return dynamicTables.value
})
const agentDo = useScheduleAgentDo(() => props.data.agentDo || agencyText.value)
</script>

<style scoped>
.travel-insurance-schedule{width:100%;max-width:900px;min-height:297mm;box-sizing:border-box;margin:0 auto;padding:0;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:11.5px;font-weight:400;line-height:1.25}
.travel-insurance-schedule>h1{margin:0 0 2mm;text-align:center;font-size:15px;font-weight:600;line-height:1.2}
.travel-insurance-schedule .schedule-frame{box-sizing:border-box;border:1px solid #111}
.travel-insurance-schedule .main-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}
.travel-insurance-schedule .main-grid>section{min-width:0;border-right:1px solid #111}
.travel-insurance-schedule .main-grid>section:last-child{border-right:0}
.travel-insurance-schedule .insured-heading,.travel-insurance-schedule .insured-main{display:grid;grid-template-columns:74% 26%;padding:1mm}
.travel-insurance-schedule .insured-heading{font-weight:600}
.travel-insurance-schedule .insured-main p{margin:0 0 1mm;overflow-wrap:anywhere}
.travel-insurance-schedule .identity-lines{padding:1mm}
.travel-insurance-schedule .identity-lines .info-line{border:0}
.travel-insurance-schedule .travel-details{padding:1mm;border-top:1px solid #111}
.travel-insurance-schedule .info-line{display:grid;grid-template-columns:minmax(25mm,36%) 3mm minmax(0,1fr);min-height:5mm;margin:0;padding:0 1mm;align-items:center}
.travel-insurance-schedule .info-line i{font-style:normal;text-align:center}
.travel-insurance-schedule .info-line>span{font-weight:600}
.travel-insurance-schedule .info-line strong{min-width:0;font-weight:400;overflow-wrap:anywhere}
.travel-insurance-schedule .period-block{margin-top:2mm;padding-top:1mm;border-top:1px solid #777;border-bottom:1px solid #777}
.travel-insurance-schedule .period-block h2,.travel-insurance-schedule .premium-block h2{margin:0 0 1mm;padding:0 1mm;font-size:10.5px;font-weight:600;text-decoration:underline}
.travel-insurance-schedule .premium-block{padding:1mm}
.travel-insurance-schedule .premium-row{display:grid;grid-template-columns:minmax(0,1fr) 12mm 25mm;min-height:6mm;align-items:center;gap:1mm}
.travel-insurance-schedule .premium-row>span:first-child{font-weight:600}
.travel-insurance-schedule .premium-row>span:nth-child(2){text-align:center}
.travel-insurance-schedule .premium-row strong{font-weight:400;text-align:right;overflow-wrap:anywhere}
.travel-insurance-schedule .premium-row.tax-row,.travel-insurance-schedule .premium-row.tax-row>*,.travel-insurance-schedule .premium-row.total-row,.travel-insurance-schedule .premium-row.total-row>*{font-weight:600}
.travel-insurance-schedule .cover-table-section{margin:0}
.travel-insurance-schedule .empty-cover-table h2{margin:0;padding:1mm;text-align:center;font-size:10.5px;font-weight:600}
.travel-insurance-schedule .coverage-note{min-height:15mm;margin:0;padding:4mm 1mm;border-top:1px solid #111}
.travel-insurance-schedule>footer{display:grid;grid-template-columns:68% 32%;min-height:30mm;padding:3mm 4mm}
.travel-insurance-schedule .qr-placeholder{width:29mm;height:29mm}
.travel-insurance-schedule .signature p{display:flex;justify-content:space-between;gap:3mm;margin:0 0 7mm}
.travel-insurance-schedule .signature strong{font-weight:600}
.travel-insurance-schedule :deep(.dynamic-tables){margin:0}
.travel-insurance-schedule :deep(.dynamic-table),.travel-insurance-schedule :deep(.dynamic-table table){break-inside:avoid;page-break-inside:avoid}
.travel-insurance-schedule :deep(.dynamic-table h3),.travel-insurance-schedule :deep(.dynamic-table th){font-weight:600}
.travel-insurance-schedule :deep(.dynamic-table h3),.travel-insurance-schedule :deep(.dynamic-table th:first-child),.travel-insurance-schedule :deep(.dynamic-table td:first-child){border-left:0}
.travel-insurance-schedule :deep(.dynamic-table h3),.travel-insurance-schedule :deep(.dynamic-table th:last-child),.travel-insurance-schedule :deep(.dynamic-table td:last-child){border-right:0}
@media print{.travel-insurance-schedule{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.travel-insurance-schedule :deep(.dynamic-table),.travel-insurance-schedule :deep(.dynamic-table table){break-inside:avoid!important;page-break-inside:avoid!important}}
</style>
