<template>
  <article class="misc-all-risk-schedule engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>ALL RISK INSURANCE SCHEDULE</h1>
    <section class="details">
      <div class="details-left">
        <div class="detail-block">
          <strong>Name and Address of Insured:</strong>
          <p v-if="data.bankFinance">{{ englishPartyName(data.bankFinance) }}</p>
          <p v-if="data.bankFinanceAddress">{{ englishDisplayValue(data.bankFinanceAddress) }}</p>
          <p v-if="data.insuredName || data.clientName">
            {{ englishPartyName(data.insuredName || data.clientName) }}
          </p>
          <p v-if="data.insuredAddress">{{ englishDisplayValue(data.insuredAddress) }}</p>
          <p v-if="data.careOfName || data.careOf">
            <strong>C/O:</strong> {{ englishPartyName(data.careOfName || data.careOf) }}
          </p>
          <p v-if="data.careOfAddress">{{ englishDisplayValue(data.careOfAddress) }}</p>
        </div>
        <div class="detail-block"><strong>Risk Cover:</strong><p>{{ englishDisplayValue(data.riskCover || 'All Risk Insurance as per the policy.') }}</p></div>
        <div class="detail-block detail-block-last"><strong>Location Of Risk:</strong><p>{{ locationText }}</p></div>
      </div>
      <div class="details-right">
        <div class="meta meta-primary">
          <p v-for="row in primaryMeta" :key="row[0]"><span class="meta-label">{{ row[0] }}</span><i>:</i><span class="meta-value">{{ row[1] }}</span></p>
        </div>
        <div class="meta meta-financial">
          <p v-for="row in financialMeta" :key="row[0]" :class="{ 'sum-insured-meta': row[0] === 'Sum Insured' }"><span class="meta-label">{{ row[0] }}</span><i>:</i><span class="meta-value" :class="{ 'meta-value-emphasis': isEmphasizedFinancialRow(row[0]) }">{{ row[1] }}</span></p>
        </div>
      </div>
    </section>
    <h2 class="specification-heading">SPECIFICATION OF INSURED ITEMS</h2>
    <section v-for="table in dynamicTables" :key="table.key" class="dynamic-table-section">
      <div class="category">{{ table.title }}</div>
      <table class="insured-items-table">
        <thead><tr><th class="item-number-column">Item No.</th><th v-for="column in table.columns" :key="column.value" :class="columnClass(column)">{{ column.label }}</th></tr></thead>
        <tbody>
          <tr v-for="(row, index) in table.rows" :key="`${table.key}-${index}`">
            <td class="item-number-column">{{ formatNumber(index + 1) }}</td>
            <td
              v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
              :key="column.value"
              :rowspan="tableColumnCellRowspan(column, table.rows.length)"
              :class="[columnClass(column), { 'remarks-cell': isRemarksTableColumn(column) }]"
            >
              {{
                formatTableValue(
                  (isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value],
                  column,
                )
              }}
            </td>
          </tr>
        </tbody>
      </table>
    </section>
    <footer>
      IN WITNESS WHEREOF the Undersigned being duly authorized by Directions the Company and behalf of the Company has hereunto set his hand
      <div class="signature-block"><span>for&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ englishDisplayValue(data.companyName || '........................') }}</span><span>Authorised Signature</span><span>Name:</span><span>Designation</span></div>
    </footer>
  </article>
</template>

<script setup>
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, ref, watch } from 'vue'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const fields = computed(() => (Array.isArray(props.data.productionFields) ? props.data.productionFields : []))
const { districts, provinces, load: loadDistricts } = useDistricts()
const municipalities = ref([])
const address = computed(() => props.data.riskLocation && typeof props.data.riskLocation === 'object' ? props.data.riskLocation : null)
watch(() => address.value?.province_id, (id) => id && loadDistricts(id), { immediate: true })
watch(() => address.value?.district_id, async (id) => { municipalities.value = id ? (await api.get('/api/municipalities', { params: { district_id: id } })).data : [] }, { immediate: true })
// Risk location from the shared field formatter (lib/fieldValueFormatter.js), in English.
const locationText = computed(() =>
  formatFieldValue('address', props.data.riskLocation, {
    language: 'en',
    lookups: { provinces, districts: districts.value, municipalities: municipalities.value },
  }),
)
const numericPattern = /^[-+]?\d[\d,]*(?:\.\d+)?$/
const formatNumber = (value) => {
  const text = String(value ?? '').trim()
  if (!text || !numericPattern.test(text)) return value ?? ''
  const number = Number(text.replace(/,/g, ''))
  return Number.isFinite(number) ? number.toLocaleString('en-IN') : value
}
const formatMoney = (value) => {
  const text = String(value ?? '').trim()
  if (!text || !numericPattern.test(text)) return value ?? ''
  const number = Number(text.replace(/,/g, ''))
  return Number.isFinite(number) ? number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : value
}
const numericMetaValue = (value) => {
  const text = englishDisplayValue(value).replace(/,/g, '').trim()
  if (!/^[-+]?\d+(?:\.\d+)?$/.test(text)) return null
  const number = Number(text)
  return Number.isFinite(number) ? number : null
}
const collapseMatchingZeroRows = (rows) => {
  const hiddenRows = new Set()
  rows.forEach((row, index) => {
    if (numericMetaValue(row[1]) !== 0) return

    let previousIndex = index - 1
    while (previousIndex >= 0 && numericMetaValue(rows[previousIndex][1]) === 0) previousIndex -= 1
    let nextIndex = index + 1
    while (nextIndex < rows.length && numericMetaValue(rows[nextIndex][1]) === 0) nextIndex += 1

    if (
      previousIndex >= 0 &&
      nextIndex < rows.length &&
      numericMetaValue(rows[previousIndex][1]) !== null &&
      numericMetaValue(rows[nextIndex][1]) !== null &&
      numericMetaValue(rows[previousIndex][1]) === numericMetaValue(rows[nextIndex][1])
    ) {
      hiddenRows.add(index)
      hiddenRows.add(nextIndex)
    }
  })
  return rows.filter((_, index) => !hiddenRows.has(index))
}
const displayTableValue = (value) => {
  if (Array.isArray(value)) return value.map(displayTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') return displayTableValue(value.label ?? value.value ?? '')
  return String(value ?? '').trim()
}
const formatTableValue = (value, column) => {
  const label = String(column?.label || '').toLowerCase()
  const numeric = column?.numeric || /item\s*no|quantity|qty|year|sum\s*insured|suminsured/i.test(label)
  return numeric ? formatNumber(displayTableValue(value)) : displayTableValue(value)
}
const englishDisplayValue = (value) => {
  const plainValue = (input) => {
    if (Array.isArray(input)) return input.map(plainValue).filter(Boolean).join(', ')
    if (input && typeof input === 'object') {
      return plainValue(input.label ?? input.label_en ?? input.name ?? input.value ?? '')
    }
    return String(input ?? '').trim()
  }
  return toEnglishDigits(plainValue(value))
}
const englishPartyName = (value) =>
  englishDisplayValue(value)
    .replace(/^(?:श्री|श्रीमती|सुश्री)\s*/u, 'M/s ')
    .trim()
// Date in the company's date format (Company Settings), in English digits.
const formatEnglishDate = (value) => englishDisplayValue(formatFieldValue('date', value))
const issuePlace = computed(() => {
  const policy = props.data.policyData && typeof props.data.policyData === 'object'
    ? props.data.policyData
    : {}
  return englishDisplayValue(
    policy.branch_name_english || policy.branch_name_en || policy.issue_place_en || props.data.issuePlace,
  )
})
const isHidden = (value) => [true, 1, '1', 'true'].includes(value)
const dynamicTables = computed(() => {
  const tableFields = Array.isArray(props.data.tableFields) ? props.data.tableFields : fields.value
  const rowsByField = props.data.tableRows && typeof props.data.tableRows === 'object' ? props.data.tableRows : {}
  return tableFields
    .filter((field) => field?.control === 'table' && field?.value && !isHidden(field.hidden))
    .map((field) => ({
      key: field.value,
      title: String(field.label || field.value).trim(),
      columns: Array.isArray(field.columns)
        ? field.columns.filter((column) => column?.value && !isHidden(column.hidden) && !/item\s*no/i.test(String(column.label || '')))
        : [],
      rows: Array.isArray(rowsByField[field.value]) ? rowsByField[field.value] : [],
    }))
    .filter((table) => table.columns.length)
})
const columnClass = (column) => {
  const label = String(column?.label || '').toLowerCase()
  if (/item\s*no/.test(label)) return 'item-number-column'
  if (/quantity|qty/.test(label)) return 'quantity-column'
  if (/year/.test(label)) return 'year-column'
  if (/sum\s*insured|suminsured/.test(label)) return 'sum-insured-column'
  if (/deduct|excess/.test(label)) return 'excess-column'
  return ''
}
const primaryMeta = computed(() => [['Policy No', props.data.policyNumber], ['Agent / D.O.', agentDo.value], ['Cover Note No', props.data.coverNoteNumber], ['Issued At', issuePlace.value], ['Issued Date', formatEnglishDate(props.data.issueDate)], ['Bill No', props.data.billNumber], ['Receipt', props.data.receiptNumber]])
const financialMeta = computed(() => collapseMatchingZeroRows([
  ['Policy Period', `${formatEnglishDate(props.data.periodFrom)} TO ${formatEnglishDate(props.data.periodTo)}`],
  ['Sum Insured', formatMoney(props.data.totalSumInsured)],
  ...withoutZeroAmountRows(props.data.premiumLines || []).map((row) => [row.label, formatMoney(row.amount)]),
  ['Stamp Duty', formatMoney(props.data.stampDuty)],
  [`${props.data.vatRate || 13} % VAT`, formatMoney(props.data.vatAmount)],
  ['Total Premium', formatMoney(props.data.totalPremium ?? props.data.totalPayablePremium)],
]))
const isEmphasizedFinancialRow = (label) => /^(?:stamp\s*duty|\d+(?:\.\d+)?\s*%?\s*vat|total\s*premium)$/i.test(String(label ?? '').trim())
const agentDo = useScheduleAgentDo(() => englishDisplayValue(props.data.agencyLicenseNo))
</script>

<style scoped>
.misc-all-risk-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:8mm 9mm;color:#111;font-family:Arial,sans-serif;font-size:12px;font-weight:500;line-height:1.2}.misc-all-risk-schedule h1,.misc-all-risk-schedule h2{margin:0;text-align:center;font-size:13px;font-weight:700}.misc-all-risk-schedule h1{margin-bottom:9px}.details{display:grid;grid-template-columns:47% 53%;min-height:190px;border:1px solid #111}.details-left{border-right:1px solid #111}.details-left,.details-right{min-width:0}.detail-block{min-height:104px;box-sizing:border-box;padding:7px 6px;border-bottom:1px solid #111}.detail-block p{margin:8px 0 0;overflow-wrap:anywhere;line-height:1.35}.detail-block-last{min-height:104px;border-bottom:0}.meta{box-sizing:border-box;padding:9px 8px;display:flex;flex-direction:column;gap:0}.meta-primary,.meta-financial{min-height:208px}.meta-primary{border-bottom:1px solid #111}.meta p{display:grid;grid-template-columns:44% 8% minmax(0,1fr);min-height:18px;margin:0;line-height:1.1;padding-right:0}.meta i{font-style:normal;text-align:center}.misc-all-risk-schedule h2{margin-top:0;padding:3px;border:1px solid #111;border-top:0}.category{box-sizing:border-box;margin:0;padding:3px 4px;border:1px solid #111;border-top:0;font-weight:700}.insured-items-table{width:100%;border-collapse:collapse;table-layout:fixed}.insured-items-table th,.insured-items-table td{padding:4px;border:1px solid #111;vertical-align:top;overflow-wrap:anywhere;line-height:1.15}.insured-items-table th{height:31px;text-align:center;font-weight:700}.insured-items-table td{min-height:30px;font-weight:500}.item-number-column{width:7%;text-align:center}.quantity-column{width:5%;text-align:center}.year-column{width:9%;text-align:center}.sum-insured-column{width:19%;text-align:right}.excess-column{width:18%}footer{margin-top:7px;font-size:11px;line-height:1.25}.signature-block{display:grid;width:38%;margin:13px 0 0 67%;gap:10px;line-height:1.1}@media print{.misc-all-risk-schedule{padding:8mm 9mm}}
.details {
  min-height: 416px;
}
.misc-all-risk-schedule h1 {
  margin-bottom: 8px;
}
.details-left {
  display: grid;
  grid-template-rows: 2fr 1fr 1fr;
}
.details-right {
  display: grid;
  grid-template-rows: repeat(2, minmax(208px, 1fr));
}
.detail-block {
  padding: 7px 8px;
}
.detail-block p {
  margin-top: 7px;
  line-height: 1.3;
}
.meta {
  padding: 8px;
}
footer {
  margin-top: 8px;
}
.signature-block {
  margin: 12px 0 0 62%;
  gap: 8px;
}
.meta-label {
  font-weight: 700;
}
.meta-value {
  font-weight: 400;
  text-align: right;
  overflow-wrap: anywhere;
}
.meta-value-emphasis {
  font-weight: 600;
}
.meta-financial p.sum-insured-meta {
  padding-bottom: 5px;
  margin-bottom: 5px;
  border-bottom: 1px solid #111;
}
.insured-items-table td.remarks-cell { vertical-align: top; white-space: pre-wrap; }
.misc-all-risk-schedule {
  width: 100%;
  max-width: 900px;
  margin: 0 auto;
  padding: 8px 12px;
  background: #fff;
}
@media print {
  .misc-all-risk-schedule {
    max-width: none;
    min-height: 0;
    padding: 4mm;
  }
}
</style>
