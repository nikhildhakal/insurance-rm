<template>
  <article
    class="money-insurance-schedule-en engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Money Insurance Policy Schedule</h1>

    <section class="schedule-frame">
      <div class="metadata-grid">
        <InfoRow label="Policy No." :value="data.policyNumber" />
        <InfoRow label="Date of Proposal" :value="data.proposalDate" />
        <InfoRow label="Date and Time of Issue" :value="issueDateTime" />
        <InfoRow label="Place of Issue" :value="data.issuePlace" />
      </div>

      <div class="full-row previous-policy-row">
        <span>Previous Policy No. (if renewed)</span>
        <span>{{ text(data.previousPolicyNumber) }}</span>
      </div>
      <div class="full-row"><span>Name of Insured</span><span>{{ insuredName }}</span></div>
      <div class="full-row"><span>Address</span><span>{{ address(data.insuredAddress) }}</span></div>
      <div class="metadata-grid contact-grid">
        <InfoRow label="Email" :value="data.email" />
        <InfoRow label="Phone No." :value="data.phoneNumber" />
        <InfoRow label="Type of Business" :value="data.businessType" />
        <InfoRow label="Agent / D.O." :value="agentDo" />
        <InfoRow label="Sum Insured Rs." :value="amount(data.totalSumInsured)" />
        <InfoRow label="Bill No. / Receipt No." :value="data.billReceiptNumber" />
      </div>
      <div class="period-row">
        <span>Period of Insurance</span>
        <span>From {{ text(data.periodFrom) }} to {{ text(data.periodTo) }}</span>
      </div>

      <table class="coverage-table">
        <thead>
          <tr>
            <th v-if="!riskTable.hasSerial" class="serial-column">S.N.</th>
            <th
              v-for="column in riskTable.columns"
              :key="column.value"
              :class="columnClass(column)"
            >
              {{ fieldLabel(column) }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in riskTable.rows" :key="index">
            <td v-if="!riskTable.hasSerial" class="serial-column">{{ index + 1 }}</td>
            <td
              v-for="column in riskTable.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
              :key="column.value"
              :rowspan="tableColumnCellRowspan(column, riskTable.rows.length)"
              :class="[columnClass(column), { 'remarks-cell': isRemarksTableColumn(column) }]"
            >
              {{
                riskValue(
                  (isRemarksTableColumn(column) ? riskTable.rows[0] : row)?.[column.value],
                  column,
                )
              }}
            </td>
          </tr>
          <tr v-if="!riskTable.rows.length">
            <td :colspan="Math.max(riskTable.columns.length + (riskTable.hasSerial ? 0 : 1), 1)">&nbsp;</td>
          </tr>
        </tbody>
      </table>

      <section class="excess-section">
        <h2>Excess :</h2>
        <p>{{ text(data.excess) }}</p>
      </section>

      <section class="premium-section">
        <h2>Premium Calculation</h2>
        <table>
          <thead>
            <tr>
              <th class="serial-column">S.N.</th>
              <th>Coverage</th>
              <th>Sum Insured</th>
              <th>Rate (per mille)</th>
              <th>Premium</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(row, index) in premiumRows"
              :key="`${row.label}-${index}`"
              :class="{
                total: row.total || index === premiumRows.length - 1,
                tax: isTaxRow(row.label),
              }"
            >
              <td class="serial-column">{{ row.appended ? '' : index + 1 }}</td>
              <td>{{ text(row.label) }}</td>
              <td class="amount-column">{{ amount(row.sumInsured) }}</td>
              <td class="rate-column">{{ rate(row.rate) }}</td>
              <td class="amount-column">{{ amount(row.amount) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="conditions">
        <p v-if="data.specialConditions" class="custom-conditions">{{ text(data.specialConditions) }}</p>
        <p>Under the stated policy, insurance cover is provided for cash held in counters, vaults and safes, including the risks of riot and strike, malicious damage and terrorism.</p>
        <p>In addition, for cash held in counters, vaults and safes only, further insurance protection is provided against the perils covered under property insurance, including earthquake, lightning, explosion, storm/tempest, flood and landslide.</p>
        <p>Proper care and security arrangements must be maintained for all cash.</p>
        <p>An up-to-date account of every cash transaction (Log Book) must be maintained.</p>
      </section>
    </section>

    <footer>
      <div class="checked-by">
        <p>Checked by <span>{{ text(data.checkedBy) }}</span></p>
        <p>Date: <span>{{ text(data.checkedDate) }}</span></p>
      </div>
      <div class="signature">
        <p>For: <b>{{ text(data.companyName) || '..................................' }}</b></p>
        <p>Authorised Signatory</p>
        <p>Name: {{ text(data.authorizedName) }}</p>
        <p>Designation: {{ text(data.authorizedDesignation) }}</p>
        <p>Office Seal:</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { formatNepaliAmount, toEnglishDigits } from '@/lib/nepaliNumbers'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(
      value.label_en ?? value.name_en ?? value.label ?? value.name ?? value.value ?? value.label_np ?? '',
    )
  }
  return String(value ?? '').trim()
}
const text = (value) => toEnglishDigits(plainValue(value))
const insuredName = computed(() => text(props.data.insuredName).replace(/^(?:श्री|Shri)\s*/i, 'M/s '))
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )

const amount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const normalized = toEnglishDigits(plainValue(value)).replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized)
    ? toEnglishDigits(formatNepaliAmount(normalized))
    : text(value)
}

const address = (value) => {
  let source = value
  if (typeof source === 'string' && source.trim().startsWith('{')) {
    try {
      source = JSON.parse(source)
    } catch {
      return text(source)
    }
  }
  if (!source || typeof source !== 'object') return text(source)
  return text(
    [
      source.house_no && `House No. ${text(source.house_no)}`,
      source.tole,
      source.ward_no && `Ward No. ${text(source.ward_no)}`,
      source.local_level_name || source.municipality || source.local_level_name_np || source.municipality_np,
      source.district_name || source.district_name_np,
      source.province_name || source.province_name_np,
    ]
      .map(plainValue)
      .filter(Boolean)
      .join(', '),
  )
}

const InfoRow = defineComponent({
  props: { label: String, value: null },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'field-value' }, text(rowProps.value)),
      ])
  },
})

const issueDateTime = computed(() =>
  [props.data.issueDate, props.data.issueTime].filter(Boolean).map(text).join(' '),
)
const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(text).join(' / '),
)

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const fieldLabel = (field) => String(field?.label || field?.label_np || field?.value || '').trim()
const isAmountColumn = (column) =>
  column?.type === 'number' ||
  column?.numeric ||
  /amount|limit|sum.*insured|\u092C\u0940\u092E\u093E\u0919\u094D\u0915|\u0930\u0915\u092E/i.test(`${column?.value || ''} ${fieldLabel(column)}`)
const isSerialColumn = (column) =>
  /^(?:serial|sn|s_n|\u0915\u094D\u0930\u092E|\u0915\u094D\u0930\.?\s*\u0938\u0902)/i.test(`${column?.value || ''} ${fieldLabel(column)}`)
const riskTable = computed(() => {
  const fields = Array.isArray(props.data.tableFields) ? props.data.tableFields : []
  const field = fields.find(
    (item) => item?.control === 'table' && item?.value && !hidden(item.hidden),
  )
  if (!field) return { columns: [], rows: [], hasSerial: false }
  const columns = (Array.isArray(field.columns) ? field.columns : [])
    .filter((column) => column?.value && !hidden(column.hidden))
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  return {
    columns,
    rows: Array.isArray(props.data.tableRows?.[field.value])
      ? props.data.tableRows[field.value]
      : [],
    hasSerial: columns.some(isSerialColumn),
  }
})
const columnClass = (column) => ({
  'amount-column': isAmountColumn(column),
  'serial-column': isSerialColumn(column),
})
const riskValue = (value, column) =>
  isAmountColumn(column) ? amount(plainValue(value)) : text(value)

const rate = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const normalized = toEnglishDigits(plainValue(value)).replace(/%/g, '').replace(/,/g, '').trim()
  const numeric = Number(normalized)
  return Number.isFinite(numeric) ? numeric.toFixed(2) : text(value)
}
const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : [])
    .filter((row) => row?.amount !== '' && row?.amount !== null && row?.amount !== undefined)
    .map((row) => ({ ...row, appended: Boolean(row.appended) })),
)
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.money-insurance-schedule-en{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 10mm 6mm;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:600;line-height:1.2}.money-insurance-schedule-en>h1{margin:0 0 4mm;text-align:center;font-size:15px;font-weight:700;text-decoration:underline}.schedule-frame{border:1px solid #111}.metadata-grid{display:grid;grid-template-columns:1fr 1fr}.info-row{display:grid;grid-template-columns:46mm 3mm 1fr;min-height:5mm;box-sizing:border-box;margin:0;padding:.4mm;border-right:1px solid #111;border-bottom:1px solid #111;align-items:center}.metadata-grid>.info-row:nth-child(2n){border-right:0}.info-row i{font-style:normal}.contact-grid .info-row{grid-template-columns:48mm 3mm 1fr}.full-row{display:grid;grid-template-columns:48mm 1fr;min-height:5mm;box-sizing:border-box;padding:.4mm;border-bottom:1px solid #111;align-items:center}.previous-policy-row{grid-template-columns:48mm 1fr;min-height:9mm}.period-row{display:grid;grid-template-columns:48mm 1fr;min-height:5mm;padding:.4mm;align-items:center}.coverage-table,.premium-section table{width:100%;border-collapse:collapse;table-layout:fixed}.coverage-table th,.coverage-table td,.premium-section th,.premium-section td{height:5mm;padding:.4mm 1mm;border-right:1px solid #111;border-bottom:1px solid #111;text-align:left;overflow-wrap:anywhere}.coverage-table th:last-child,.coverage-table td:last-child,.premium-section th:last-child,.premium-section td:last-child{border-right:0}.coverage-table thead th,.premium-section thead th{font-weight:700}.serial-column{width:9mm;text-align:center!important}.amount-column,.rate-column{text-align:right!important}.excess-section{display:grid;grid-template-columns:48mm 1fr;min-height:29mm;border-bottom:1px solid #111}.excess-section h2{display:flex;align-items:center;margin:0;padding:1mm;font-size:10.5px;font-weight:600;border-right:1px solid #111}.excess-section p{margin:0;padding:3mm 1mm;white-space:pre-line}.premium-section>h2{height:5mm;box-sizing:border-box;margin:0;padding:.5mm;text-align:center;font-size:10.5px;font-weight:700}.premium-section th:nth-child(2){width:70mm}.premium-section th:nth-child(3){width:32mm}.premium-section th:nth-child(4){width:44mm}.premium-section th:nth-child(5){width:30mm}.premium-section tr.total{font-weight:700;text-decoration:underline}.conditions{min-height:25mm;padding:2mm 3mm}.conditions p{margin:0 0 1mm;text-align:justify}.conditions .custom-conditions{white-space:pre-line}.money-insurance-schedule-en>footer{display:grid;grid-template-columns:70% 30%;min-height:41mm;padding:2mm 1mm}.money-insurance-schedule-en>footer p{margin:0 0 1mm}.checked-by p{display:grid;grid-template-columns:20mm 1fr}.signature p:first-child{margin-bottom:7mm}.signature b{font-weight:700}@media print{.money-insurance-schedule-en{break-after:auto;page-break-after:auto}}
.coverage-table td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.money-insurance-schedule-en {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.money-insurance-schedule-en .schedule-frame {
  border-width: 1px;
}
.money-insurance-schedule-en .info-row .field-label,
.money-insurance-schedule-en .full-row span:first-child,
.money-insurance-schedule-en .period-row span:first-child,
.money-insurance-schedule-en .coverage-table th,
.money-insurance-schedule-en .premium-section th {
  font-weight: 600;
}
.money-insurance-schedule-en .info-row .field-value,
.money-insurance-schedule-en .info-row span:last-child,
.money-insurance-schedule-en .full-row span:last-child,
.money-insurance-schedule-en .period-row span:last-child,
.money-insurance-schedule-en .coverage-table td,
.money-insurance-schedule-en .premium-section td {
  font-weight: 400;
}
.money-insurance-schedule-en .coverage-table th,
.money-insurance-schedule-en .coverage-table td,
.money-insurance-schedule-en .premium-section th,
.money-insurance-schedule-en .premium-section td {
  border: 1px solid #111;
}
.money-insurance-schedule-en .premium-section th,
.money-insurance-schedule-en .premium-section tr.tax,
.money-insurance-schedule-en .premium-section tr.total,
.money-insurance-schedule-en .premium-section .rate-column {
  font-weight: 600;
}
.money-insurance-schedule-en .signature b {
  font-weight: 400;
}
@media print {
  .money-insurance-schedule-en {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .money-insurance-schedule-en .schedule-frame {
    min-height: 0;
  }
}
.money-insurance-schedule-en .schedule-frame {
  border: 1px solid #111;
}
.money-insurance-schedule-en .previous-policy-row {
  grid-template-columns: 75mm minmax(0, 1fr);
}
.money-insurance-schedule-en .previous-policy-row > span:first-child {
  white-space: nowrap;
}
.money-insurance-schedule-en .excess-section {
  min-height: 10mm;
}
.money-insurance-schedule-en .excess-section p {
  padding: 1mm;
}
.money-insurance-schedule-en :deep(.schedule-company) {
  margin-bottom: 2px;
}
.money-insurance-schedule-en > h1 {
  margin-bottom: 1.5mm;
}
@media print {
  .money-insurance-schedule-en {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .money-insurance-schedule-en :deep(.schedule-company) {
    margin-bottom: 1mm;
  }
  .money-insurance-schedule-en > h1 {
    margin-bottom: 1mm;
    font-size: 15px;
  }
  .money-insurance-schedule-en .schedule-frame {
    min-height: 0;
    break-inside: avoid;
    page-break-inside: avoid;
  }
  .money-insurance-schedule-en .info-row,
  .money-insurance-schedule-en .full-row,
  .money-insurance-schedule-en .period-row {
    min-height: 4mm;
  }
  .money-insurance-schedule-en .previous-policy-row {
    min-height: 5mm;
    grid-template-columns: 58mm minmax(0, 1fr);
  }
  .money-insurance-schedule-en .coverage-table th,
  .money-insurance-schedule-en .coverage-table td,
  .money-insurance-schedule-en .premium-section th,
  .money-insurance-schedule-en .premium-section td {
    height: auto;
    padding: 0.35mm 0.8mm;
  }
  .money-insurance-schedule-en .excess-section {
    min-height: 10mm;
  }
  .money-insurance-schedule-en .excess-section p {
    padding: 1mm;
  }
  .money-insurance-schedule-en .conditions {
    min-height: 0;
    padding: 1mm 2mm;
    font-size: 10px;
    line-height: 1.12;
  }
  .money-insurance-schedule-en .conditions p {
    margin-bottom: 0.5mm;
  }
  .money-insurance-schedule-en > footer {
    min-height: 0;
    padding-top: 1mm;
  }
  .money-insurance-schedule-en .signature p:first-child {
    margin-bottom: 2mm;
  }
  .money-insurance-schedule-en tr {
    break-inside: avoid;
    page-break-inside: avoid;
  }
}
.money-insurance-schedule-en .schedule-frame {
  box-sizing: border-box;
}
.money-insurance-schedule-en .coverage-table,
.money-insurance-schedule-en .premium-section table {
  box-sizing: border-box;
  width: 100%;
  max-width: 100%;
  border-collapse: collapse;
}
.money-insurance-schedule-en .coverage-table tr > :first-child,
.money-insurance-schedule-en .premium-section tr > :first-child {
  border-left: 0 !important;
}
.money-insurance-schedule-en .coverage-table tr > :last-child,
.money-insurance-schedule-en .premium-section tr > :last-child {
  border-right: 0 !important;
}
</style>
