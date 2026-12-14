<template>
  <article
    class="trekking-insurance-schedule engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Trekking And Expedition Policy Schedule</h1>
    <section class="schedule-frame">
      <div class="top-grid">
        <section class="insured-panel">
          <InfoLine label="Policy No" :value="data.policyNumber" compact />
          <p class="institution-heading">Institute of Policy Holder</p>
          <div class="insured-address">
            <p>{{ text(data.institutionOfPolicyHolder) }}</p>
            <p><strong>Name:</strong> {{ text(data.insuredName) }}</p>
            <p>{{ addressText }}</p>
          </div>
          <div class="sum-insured">
            <p>Total Sum Insured: <strong>{{ money(data.totalSumInsured) }}</strong></p>
            <p>According to Insured's Detail List</p>
          </div>
          <p class="benefits"><strong>Benefits Covered:</strong> {{ benefitCoverSerialNumbers(data.benefitsCovered) }}</p>
          <p class="insured-list-heading">Insured Covered by this Policy</p>
          <p class="insured-list-text">
            {{
              text(data.insuredDetailStatement) ||
              "Insurer’s name covered by this policy according to mention in the attached Schedule."
            }}
          </p>
        </section>

        <section class="policy-panel">
          <div class="double-line">
            <InfoLine label="Proposed Date" :value="data.proposedDate" />
            <InfoLine label="Issued At" :value="data.issuePlace" />
          </div>
          <InfoLine label="Issued Date" :value="data.issueDate" />
          <div class="proposer-block">
            <span>Proposer's Name and Address (If other than insured) :</span>
            <p>{{ text(data.proposerNameAddress) }}</p>
          </div>
          <InfoLine label="Tax Invoice no" :value="data.taxInvoiceNumber" />
          <div class="double-line receipt-line">
            <InfoLine label="Receipt No" :value="data.receiptNumber" />
            <InfoLine label="Received Date" :value="data.receivedDate" />
          </div>
          <div class="period-lines">
            <span>Period of Insurance :</span>
            <div><strong>From:</strong><span>{{ text(data.periodFrom) }}</span></div>
            <div><strong>To:</strong><span>{{ text(data.periodTo) }}</span></div>
          </div>
          <InfoLine label="Agent / D.O." :value="agentDo" />

          <section class="premium-panel">
            <div class="premium-heading"><span></span><strong>RATE</strong><strong>PREMIUM RS:</strong></div>
            <div
              v-for="(row, index) in premiumRows"
              :key="`${row.label}-${index}`"
              class="premium-row"
              :class="{
                tax: isTaxRow(row.label),
                total: isTotalRow(row.label) || index === premiumRows.length - 1,
              }"
            >
              <span>{{ row.label }}</span><span>{{ row.rate }}</span><strong>{{ row.amount }}</strong>
            </div>
          </section>
        </section>
      </div>

      <section class="description-block">
        <p>Description:</p>
        <p v-if="data.coverageDescription" class="multiline">{{ text(data.coverageDescription) }}</p>
        <p>Trekking Area : {{ text(data.trekkingArea) }}</p>
        <p>
          Accidental Medical Expenses upto Rs. {{ money(data.medicalExpensesLimit || 100000) }} each
          stands Covered.
        </p>
        <p>
          Search and Rescue Operation upto {{ usd(data.searchRescueUsdLimit || 4000) }} / equivalent
          to NRs. {{ money(data.searchRescueNprLimit || 611760) }} ( exchange rate $1=NRs.
          {{ amount(data.exchangeRate || 152.94) }} ) stand cover for named staff only .
        </p>
        <p>
          Risks related to trekking and mountaineering as well as death due to high altitude
          sickness are covered under this policy.<br />This Policy does not cover risk of staff
          whose age is below 16 and above 65 year.
        </p>
      </section>

      <section class="payment-clause">
        <h2>Person Who can get Payment :</h2>
        <p>
          If alive insured himself/herself, if not nominee person, if not according to Beema Act
          2049 Section 38 payment goes to insured’s dependent person under this policy
        </p>
      </section>
      <section class="payment-clause condition-clause">
        <h2>Condition for Receiving Payment :</h2>
        <p>
          During the policy period, Physical loss to the insured by only one direct cause of
          mentioned accident in this policy, Payment will be given by insurer according to the
          benefit schedule of this policy.
        </p>
      </section>
    </section>

    <footer>
      <div></div>
      <div class="signature">
        <p><em>For:</em><strong>{{ text(data.companyName) || '........................' }}</strong></p>
        <p>Authorised Signature</p>
        <p>Name : {{ text(data.authorizedName) }}</p>
        <p>Designation : {{ text(data.authorizedDesignation) }}</p>
      </div>
    </footer>

  </article>

  <article
    v-if="dynamicTables.length"
    class="trekking-insurance-schedule trekking-attachment-document engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <section class="trekking-attachment-page">
      <section
        v-for="table in dynamicTables"
        :key="table.key"
        class="trekking-table-section"
      >
        <h2>{{ table.title || 'Attached List for Trekking and Mountaineering Policy' }}</h2>
        <div class="attachment-meta">
          <span>Policy No.</span>
          <strong>{{ text(data.policyNumber) }}</strong>
          <span>Date of Issue</span>
          <strong>{{ text(data.issueDate) }}</strong>
        </div>
        <table>
          <thead>
            <tr>
              <th class="serial-column">S.N.</th>
              <th v-for="column in table.columns" :key="column.value">
                {{ column.label }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in table.rows" :key="`${table.key}-${index}`">
              <td class="serial-column">{{ text(index + 1) }}</td>
              <td
                v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
                :key="column.value"
                :rowspan="tableColumnCellRowspan(column, table.rows.length)"
                :class="{
                  'amount-column': column.value === table.totalColumn?.value,
                  'remarks-cell': isRemarksTableColumn(column),
                }"
              >
                {{ formatTableValue((isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value]) }}
              </td>
            </tr>
          </tbody>
          <tfoot v-if="table.totalColumn">
            <tr>
              <th :colspan="table.columns.length">Total Sum Insured</th>
              <td class="amount-column">{{ formatTableValue(table.total) }}</td>
            </tr>
          </tfoot>
        </table>
      </section>

      <footer class="attachment-footer">
        <p>For: {{ text(data.companyName || '..................................') }}</p>
        <p>Authorized Signatory</p>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import {
  formatEnglishAmount,
  toEnglishDigits,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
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
const text = (value) => toEnglishDigits(plainValue(value)).trim()
const benefitCoverSerialNumbers = (value) => {
  const items = Array.isArray(value)
    ? value
    : typeof value === 'string' && value.trim().startsWith('[')
      ? (() => {
          try {
            return JSON.parse(value)
          } catch {
            return [value]
          }
        })()
      : [value]
  const serials = new Set()
  for (const item of items) {
    const explicitSerial =
      item && typeof item === 'object'
        ? item.serial_no ?? item.serialNo ?? item.serialNumber ?? item.benefit_no ?? item.benefitNumber ?? item.sn ?? item.value
        : item
    const numericValue = toEnglishDigits(String(explicitSerial ?? '').trim())
    if (/^[1-5]$/.test(numericValue)) {
      serials.add(Number(numericValue))
      continue
    }
    const label = plainValue(item).toLowerCase()
    if (/personal\s+accident|व्यक्तिगत\s+दुर्घटना/.test(label)) serials.add(1)
    else if (/medical\s+expenses?|औषधोपचार|चिकित्सा\s+खर्च/.test(label)) serials.add(2)
    else if (/search|rescue|उद्धार|खोज/.test(label)) serials.add(3)
    else if (/altitude|high\s+altitude|उच्च\s+पहाड|हिमाल/.test(label)) serials.add(4)
    else if (/repatriation|प्रत्यावर्तन|फिर्ता/.test(label)) serials.add(5)
  }
  return serials.size ? [...serials].sort((a, b) => a - b).join(', ') : text(value)
}
const money = (value) => (text(value) ? formatEnglishAmount(plainValue(value)) : '')
const amount = (value) => {
  const normalized = text(value).replace(/,/g, '')
  const number = Number(normalized)
  return Number.isFinite(number)
    ? number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : text(value)
}
const usd = (value) => `$${money(value)}`
const rate = (value) => {
  const normalized = text(value).replace(/%$/, '').trim()
  if (!normalized) return ''
  const number = Number(normalized)
  return Number.isFinite(number) ? number.toFixed(2) : normalized
}
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर/i.test(
    plainValue(label),
  )
const isTotalRow = (label) => /^(?:total|grand\s*total)/i.test(plainValue(label).trim())

const InfoLine = defineComponent({
  props: { label: String, value: null, compact: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: ['info-line', { compact: rowProps.compact }] }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('strong', text(rowProps.value)),
      ])
  },
})

const addressText = computed(() => {
  const value = props.data.insuredAddress
  if (!value || typeof value !== 'object') return text(value)
  return [
    value.house_no,
    value.tole,
    value.ward_no && `Ward ${text(value.ward_no)}`,
    value.local_level_name || value.municipality,
    value.district_name || value.district,
    value.province_name || value.province,
  ]
    .filter(Boolean)
    .map(text)
    .join(', ')
})

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const tableLabel = (item) =>
  String(item?.label_en || item?.label || item?.value || item?.label_np || '').trim()
const rawTableValue = (value) => {
  if (Array.isArray(value)) return value.map(rawTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return rawTableValue(
      value.label_en ?? value.label ?? value.name_en ?? value.name ?? value.value_en ??
        value.value ?? value.label_np ?? value.nepali_name ?? '',
    )
  }
  return String(value ?? '').trim()
}
const formatTableValue = (value) => {
  const raw = rawTableValue(value)
  const normalized = toEnglishDigits(raw).replace(/,/g, '')
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return toEnglishDigits(raw)
  const number = Number(normalized)
  const fractionDigits = match[2]?.length || 0
  return Number.isFinite(number)
    ? new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: fractionDigits,
        maximumFractionDigits: fractionDigits,
      }).format(number)
    : raw
}
const numericTableValue = (value) => {
  const number = Number(toEnglishDigits(rawTableValue(value)).replace(/[^0-9.-]/g, ''))
  return Number.isFinite(number) ? number : 0
}
const dynamicTables = computed(() => {
  const fields = Array.isArray(props.data?.tableFields) ? props.data.tableFields : []
  const rowsByField =
    props.data?.tableRows && typeof props.data.tableRows === 'object'
      ? props.data.tableRows
      : {}

  return fields
    .filter((field) => field?.control === 'table' && field?.value && !hidden(field.hidden))
    .map((field) => {
      const columns = Array.isArray(field.columns)
        ? field.columns
            .filter((column) => column?.value && !hidden(column.hidden))
            .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
            .map((column) => ({ ...column, label: tableLabel(column) }))
        : []
      const rows = Array.isArray(rowsByField[field.value])
        ? rowsByField[field.value]
        : Array.isArray(field.default_rows)
          ? field.default_rows
          : []
      const totalColumn = columns.find(
        (column) =>
          !isRemarksTableColumn(column) &&
          /sum[_\s-]?(insured|assured)|insured[_\s-]?amount|बीमांक|बीमाङ्क|विमांक/i.test(
            `${column.value} ${column.label}`,
          ),
      )
      return {
        key: field.value,
        title: tableLabel(field),
        columns,
        rows,
        totalColumn,
        total: totalColumn
          ? rows.reduce((sum, row) => sum + numericTableValue(row?.[totalColumn.value]), 0)
          : 0,
      }
    })
    .filter((table) => table.columns.length)
})

const premiumRows = computed(() => [
  {
    label: 'Basic Premium Rs:',
    rate: rate(props.data.basicPremiumRate),
    amount: money(props.data.grossPremium),
  },
  { label: 'Stamp Duty Rs:', rate: '', amount: money(props.data.stampDuty) },
  { label: 'Total Rs:', rate: '', amount: money(props.data.premiumAfterDiscount) },
  {
    label: `Vat ${rate(props.data.vatRate) || '0.00'} % RS:`,
    rate: '',
    amount: money(props.data.vatAmount),
  },
  { label: 'Grand Total Rs:', rate: '', amount: money(props.data.totalPremium) },
])
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.trekking-insurance-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:3mm 10mm 7mm;background:#fff;color:#111;font-family:Arial,sans-serif;font-size:12px;font-weight:400;line-height:1.2}.schedule-frame{border:2px solid #111}.trekking-insurance-schedule h1{height:6mm;box-sizing:border-box;margin:0;border-bottom:1px solid #111;text-align:center;font-size:16px;line-height:6mm}.top-grid{display:grid;grid-template-columns:50% 50%;min-height:168mm;border-bottom:1px solid #111}.top-grid>section{min-width:0;border-right:1px solid #111}.top-grid>section:last-child{border-right:0}.info-line{display:grid;grid-template-columns:32mm 3mm 1fr;min-height:5mm;box-sizing:border-box;margin:0;padding:.5mm 1mm;border-bottom:1px solid #777;align-items:center}.info-line i{font-style:normal}.info-line strong{font-weight:400;overflow-wrap:anywhere}.insured-panel>.info-line{grid-template-columns:18mm 3mm 1fr}.institution-heading{height:5mm;margin:0;border-bottom:1px solid #777;text-align:center;line-height:5mm}.insured-address{min-height:50mm;padding:2mm 1mm;text-align:center}.insured-address p{margin:0 0 1mm}.insured-address strong{font-weight:400}.sum-insured{min-height:15mm;padding:1mm;border-top:1px solid #111;border-bottom:1px solid #111}.sum-insured p{margin:0 0 2mm}.sum-insured strong{font-weight:600}.benefits,.insured-list-heading,.insured-list-text{box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.benefits{min-height:6mm}.insured-list-heading{text-align:center}.insured-list-text{min-height:37mm;border-bottom:0}.double-line{display:grid;grid-template-columns:36% 64%}.double-line>.info-line{grid-template-columns:auto 3mm 1fr}.double-line>.info-line:first-child{border-right:1px solid #777}.proposer-block{min-height:18mm;padding:1mm;border-bottom:1px solid #777}.proposer-block p{margin:2mm 0 0;white-space:pre-line}.receipt-line{grid-template-columns:38% 62%}.period-lines{display:grid;grid-template-columns:50% 50%;min-height:15mm;border-bottom:1px solid #777}.period-lines>span{padding:2mm 1mm}.period-lines div{display:grid;grid-template-columns:13mm 1fr;padding:.5mm;border-bottom:1px solid #777}.period-lines div:last-child{grid-column:2;grid-row:2;border-bottom:0}.period-lines strong{font-weight:400}.premium-panel{padding:1mm}.premium-heading,.premium-row{display:grid;grid-template-columns:1fr 18mm 31mm;min-height:5mm;align-items:center}.premium-heading strong:nth-child(n+2),.premium-row span:nth-child(2),.premium-row strong{text-align:right}.premium-row strong{font-weight:400}.premium-row:last-child strong{font-weight:600}.description-block{min-height:68mm;padding:4mm 1mm 1mm;border-bottom:1px solid #111}.description-block p{margin:0 0 4mm}.description-block .multiline{white-space:pre-line}.payment-clause h2{height:5mm;margin:0;border-bottom:1px solid #111;text-align:center;font-size:11px;line-height:5mm}.payment-clause p{min-height:8mm;box-sizing:border-box;margin:0;padding:1mm}.condition-clause{border-top:1px solid #111}.trekking-insurance-schedule>footer{display:grid;grid-template-columns:64% 36%;min-height:39mm;padding-top:4mm}.signature p{display:flex;gap:6mm;margin:0 0 5mm}.signature strong{font-weight:600}.trekking-attachment-page{width:210mm;min-height:297mm;box-sizing:border-box;margin-left:-10mm;padding:14mm 9mm 10mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:500;}.trekking-table-section+ .trekking-table-section{margin-top:5mm}.trekking-table-section h2{margin:0;text-align:center;font-size:14px;font-weight:600}.attachment-meta{display:grid;grid-template-columns:24mm 1fr 24mm 1fr;min-height:6mm;align-items:center;border-bottom:1.5px solid #111}.attachment-meta strong{font-weight:600}.trekking-table-section table{width:100%;border-collapse:collapse;table-layout:fixed}.trekking-table-section th,.trekking-table-section td{height:6mm;padding:.5mm 1mm;border:0;border-bottom:1px solid #111;vertical-align:middle;overflow-wrap:anywhere}.trekking-table-section thead th{text-align:left;font-weight:600}.trekking-table-section .serial-column{width:8%;text-align:left}.trekking-table-section .amount-column,.trekking-table-section tfoot th{text-align:right;font-weight:600}.attachment-footer{width:40%;margin-left:auto;padding-top:2mm;text-align:center}.attachment-footer p{margin:0}.attachment-footer p+ p{margin-top:13mm}@media print{.trekking-insurance-schedule{break-after:auto;page-break-after:auto}.trekking-attachment-page{}}
.trekking-table-section td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.trekking-insurance-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.trekking-insurance-schedule .schedule-frame {
  border-width: 1px;
}
.trekking-insurance-schedule .info-line > span:first-child,
.trekking-insurance-schedule .field-label,
.trekking-insurance-schedule .period-lines > span,
.trekking-insurance-schedule .period-lines strong,
.trekking-insurance-schedule .proposer-block > span,
.trekking-insurance-schedule .premium-heading strong,
.trekking-insurance-schedule .premium-row > span:first-child,
.trekking-insurance-schedule .premium-row > span:nth-child(2) {
  font-weight: 600;
}
.trekking-insurance-schedule .info-line strong,
.trekking-insurance-schedule .premium-row > strong {
  font-weight: 400;
}
.trekking-insurance-schedule .premium-row.tax,
.trekking-insurance-schedule .premium-row.total {
  font-weight: 600;
}
.trekking-insurance-schedule .premium-row.tax > strong,
.trekking-insurance-schedule .premium-row.total > strong {
  font-weight: 600;
}
.trekking-insurance-schedule .trekking-attachment-page {
  width: 100%;
  min-height: 0;
  margin-left: 0;
  padding: 4mm;
  font-family: Arial, sans-serif;
  font-weight: 400;
}
.trekking-attachment-document {
  width: 210mm;
  max-width: none;
  min-height: 297mm;
  padding: 0;
}
.trekking-insurance-schedule .attachment-meta {
  border-bottom-width: 1px;
}
.trekking-insurance-schedule .trekking-table-section table {
  border: 1px solid #111;
}
.trekking-insurance-schedule .trekking-table-section th,
.trekking-insurance-schedule .trekking-table-section td {
  border: 1px solid #111;
}
.trekking-insurance-schedule .trekking-table-section th {
  font-weight: 600;
}
.trekking-insurance-schedule .trekking-table-section td {
  font-weight: 400;
}
.trekking-insurance-schedule .trekking-table-section tfoot td {
  font-weight: 600;
}
.trekking-insurance-schedule .signature strong {
  font-weight: 400;
}
@media print {
  .trekking-insurance-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .trekking-insurance-schedule .schedule-frame,
  .trekking-insurance-schedule .top-grid,
  .trekking-insurance-schedule .insured-address,
  .trekking-insurance-schedule .insured-list-text,
  .trekking-insurance-schedule .description-block,
  .trekking-insurance-schedule .trekking-attachment-page,
  .trekking-insurance-schedule > footer {
    min-height: 0;
  }
  .trekking-attachment-document {
    break-before: page !important;
    page-break-before: always !important;
  }
  .trekking-attachment-document .trekking-attachment-page {
    min-height: 0;
    break-before: auto !important;
    page-break-before: auto !important;
  }
}
.trekking-insurance-schedule > h1 {
  height: auto;
  margin: 0 0 2mm;
  border: 0;
  text-align: center;
  font-size: 16px;
  font-weight: 700;
  line-height: 1.2;
}
</style>
