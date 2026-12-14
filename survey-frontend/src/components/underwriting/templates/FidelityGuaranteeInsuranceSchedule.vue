<template>
  <article
    class="fidelity-guarantee-schedule engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>MEMORANDUM</h1>

    <section class="memorandum">
      In case of Fidelity Guarantee Floater Policy, it is hereby agreed and declared between and by
      the parties hereto and this Policy is made on the condition that the Company shall not be
      liable by virtue or in the consequences of this Policy to pay or make good to the Employer in
      respect of all or any of the Employees any greater amount than the amount of guarantee and
      immediately after the receipt of notice by the Company of any such loss as aforesaid by the
      Employer the Company's liability in respect of the remaining Employees shall be reduced by
      the amount of such loss except and reserving that upon the discovery of such loss the Employer
      may be paying the appropriate additional premium elect to reinstate the sum guaranteed by the
      amount of such loss provided always and it is understood and agreed that the amount by which
      the sum guaranteed is reinstated shall only be available for claims in respect of losses
      occurring subsequently to the payment of the appropriate additional premium.
    </section>

    <section class="schedule-frame">
      <div class="identity-grid">
        <section class="employer-block">
          <p><strong class="info-label">Employer:</strong><span>{{ insuredName }}</span></p>
          <p class="address">{{ addressText }}</p>
        </section>
        <section class="policy-block">
          <InfoRow label="Policy No." :value="data.policyNumber" />
          <InfoRow label="Bill No." :value="data.billNumber" />
          <InfoRow label="Agent / D.O." :value="agentDo" />
          <InfoRow label="Issued At" :value="data.issuePlace" />
        </section>
      </div>

      <div class="premium-period-grid">
        <section class="premium-block">
          <div class="premium-heading">
            <strong>RISK COVERED</strong><strong>RATE</strong><strong>PREMIUM</strong>
          </div>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="premium-row"
            :class="{ tax: row.tax, total: row.total || index === premiumRows.length - 1 }"
          >
            <span>{{ row.label }}</span><span>{{ row.rate }}</span><span>{{ row.amount }}</span>
          </div>
        </section>
        <section class="period-block">
          <InfoRow label="Issued Date" :value="data.issueDate" />
          <InfoRow label="Issued Time" :value="data.issueTime" />
          <h2>Period Of Insurance</h2>
          <InfoRow label="From" :value="data.periodFrom" />
          <InfoRow label="To" :value="data.periodTo" />
        </section>
      </div>

      <p class="guarantee-line">
        <span>Amount Of Guarantee Rs</span><strong>{{ money(guaranteeAmount) }}</strong>
      </p>
      <p class="employees-line">Employees : The persons name in the Second Schedule</p>

      <section class="second-schedule">
        <h2>{{ employeeTable.title || 'Second Schedule' }}</h2>
        <table>
          <thead>
            <tr>
              <th class="serial-column">S.N</th>
              <th
                v-for="column in employeeTable.columns"
                :key="column.value"
                :class="columnClass(column)"
              >
                {{ column.label_en || column.label }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in employeeTable.rows" :key="index">
              <td class="serial-column">{{ index + 1 }}</td>
              <td
                v-for="column in employeeTable.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
                :key="column.value"
                :rowspan="tableColumnCellRowspan(column, employeeTable.rows.length)"
                :class="[columnClass(column), { 'remarks-cell': isRemarksTableColumn(column) }]"
              >
                {{
                  tableValue(
                    (isRemarksTableColumn(column) ? employeeTable.rows[0] : row)?.[column.value],
                    column,
                  )
                }}
              </td>
            </tr>
            <tr v-if="!employeeTable.rows.length">
              <td :colspan="employeeTable.columns.length + 1" class="empty-row"></td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <td :colspan="totalLabelColspan" class="total-label">Total Sum Insured</td>
              <td :colspan="totalValueColspan" class="total-value">{{ money(totalAmount) }}</td>
            </tr>
          </tfoot>
        </table>

        <div class="coverage-notes">
          <p>{{ coverageText }}</p>
          <p><strong>Deductible:</strong> {{ deductibleText }}</p>
        </div>
      </section>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>For:</em><span>{{ text(data.companyName) || '........................' }}</span></p>
        <p>Authorised Signature</p>
      </div>
    </footer>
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
    const selected = ['label_en', 'name_en', 'label', 'name', 'value', 'label_np', 'name_np']
      .map((key) => value[key])
      .find((item) => item !== '' && item != null)
    return selected == null ? '' : plainValue(selected)
  }
  return String(value ?? '').trim()
}
const text = (value) => toEnglishDigits(plainValue(value)).trim()
const insuredName = computed(() =>
  text(props.data.insuredName).replace(/^(?:श्री|Shri)\s*/i, 'M/s '),
)
const money = (value) => (text(value) ? formatEnglishAmount(plainValue(value)) : '')
const premiumRate = (value) => {
  const displayed = text(value)
  if (!displayed) return ''
  const normalized = displayed.replace(/,/g, '').replace(/%$/, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return displayed
  const number = Number(normalized)
  return Number.isFinite(number) ? number.toFixed(2) : displayed
}
const numberWithCommas = (value) => {
  const displayed = plainValue(value).replace(/,/g, '')
  const match = displayed.match(/^([-+]?)(\d+)(\.\d+)?$/)
  if (!match) return plainValue(value)
  return `${match[1]}${BigInt(match[2]).toLocaleString('en-IN')}${match[3] || ''}`
}

const InfoRow = defineComponent({
  props: { label: String, value: null },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'info-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'info-value' }, text(rowProps.value)),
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

const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(text).join('-'),
)

const premiumRows = computed(() =>
  [
    ...(Array.isArray(props.data.premiumLines) ? props.data.premiumLines : []).map((row) => ({
      label: text(row?.label),
      rate: premiumRate(row?.rate),
      amount: money(row?.amount),
      tax: /stamp\s*duty|\bvat\b|vat\s*amount/i.test(text(row?.label)),
    })),
    { label: 'Stamp Duty', rate: '', amount: money(props.data.stampDuty), tax: true },
    { label: 'Vat Amount', rate: '', amount: money(props.data.vatAmount), tax: true },
    { label: 'Total', rate: '', amount: money(props.data.totalPremium), total: true },
  ],
)

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const employeeTable = computed(() => {
  const fields = Array.isArray(props.data.tableFields) ? props.data.tableFields : []
  const table =
    fields.find(
      (field) =>
        field?.control === 'table' &&
        /employee|second\s*schedule|fidelity|कर्मचारी|अनुसूची/i.test(
          `${field?.label || ''} ${field?.label_np || ''} ${field?.value || ''}`,
        ),
    ) || fields.find((field) => field?.control === 'table')
  if (!table) return { title: 'Second Schedule', columns: [], rows: [] }
  const columns = (Array.isArray(table.columns) ? table.columns : []).filter(
    (column) =>
      column?.value &&
      !hidden(column.hidden) &&
      !/^(s\.?\s*n|serial|item\s*no|क्र\.?\s*सं)/i.test(
        String(column.label || column.label_en || column.label_np || '').trim(),
      ),
  )
  const rows = props.data.tableRows?.[table.value]
  return {
    title: text(table.label_en || table.label || table.value) || 'Second Schedule',
    columns,
    rows: Array.isArray(rows) ? rows : [],
  }
})

const amountColumn = computed(() =>
  employeeTable.value.columns.find((column) =>
    !isRemarksTableColumn(column) &&
    /maximum.*amount|sum.*insured|guarantee.*amount/i.test(
      String(column.label_en || column.label || ''),
    ),
  ),
)
const totalFromRows = computed(() =>
  employeeTable.value.rows.reduce((total, row) => {
    const raw = amountColumn.value ? row?.[amountColumn.value.value] : ''
    const number = Number(text(plainValue(raw)).replace(/,/g, '').replace(/[^\d.-]/g, ''))
    return total + (Number.isFinite(number) ? number : 0)
  }, 0),
)
const guaranteeAmount = computed(() => props.data.amountOfGuarantee || props.data.totalSumInsured)
const totalAmount = computed(() => guaranteeAmount.value || totalFromRows.value || '')
const totalLabelColspan = computed(() => Math.max(1, employeeTable.value.columns.length))
const totalValueColspan = computed(() => (employeeTable.value.columns.length ? 1 : 1))

const coverageText = computed(() => {
  if (props.data.coverageDescription) return text(props.data.coverageDescription)
  const count = employeeTable.value.rows.length
  return count
    ? `Fidelity Guarantee Insurance Coverage for only ${count} employee${count === 1 ? '' : 's'} of insured.`
    : 'Fidelity Guarantee Insurance Coverage as per the policy.'
})
const deductibleText = computed(
  () => text(props.data.deductible) || '5% of Claim Amount Subject to Minimum of 10,000.00.',
)

const columnClass = (column) => {
  const label = String(column?.label_en || column?.label || '')
  if (/name/i.test(label)) return 'name-column'
  if (/branch|office|location/i.test(label)) return 'branch-column'
  if (/maximum.*amount|sum.*insured/i.test(label)) return 'amount-column'
  if (/amount/i.test(label)) return 'carrying-column'
  if (column?.type === 'number' || column?.numeric) return 'numeric-column'
  return ''
}
const tableValue = (value, column) => {
  const displayed = plainValue(value)
  if (/maximum.*amount|sum.*insured/i.test(String(column?.label || ''))) {
    return money(displayed)
  }
  return column?.type === 'number' || column?.numeric ? numberWithCommas(displayed) : displayed
}
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.fidelity-guarantee-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 9mm 7mm;background:#fff;color:#111;font-family:Arial,sans-serif;font-size:12px;font-weight:400;line-height:1.2}.fidelity-guarantee-schedule h1{margin:0 0 3mm;text-align:center;font-size:15px;font-style:italic}.memorandum{padding:1.5mm;border:2px solid #111;text-align:justify}.schedule-frame{min-height:193mm;margin-top:3.5mm;border:2px solid #111}.identity-grid,.premium-period-grid{display:grid;grid-template-columns:44% 56%;border-bottom:1px solid #111}.identity-grid{min-height:21mm}.identity-grid>section,.premium-period-grid>section{padding:1mm;border-right:1px solid #111}.identity-grid>section:last-child,.premium-period-grid>section:last-child{border-right:0}.employer-block p{display:grid;grid-template-columns:19mm 1fr;margin:0}.employer-block .address{display:block;margin-left:19mm}.policy-block{padding:0!important}.info-row{display:grid;grid-template-columns:28mm 3mm 1fr;min-height:4.5mm;margin:0;padding:0 1mm;border-bottom:1px solid #777;align-items:center}.info-row:last-child{border-bottom:0}.info-row i{font-style:normal}.info-row strong{font-weight:600}.premium-period-grid{min-height:41mm}.premium-heading,.premium-row{display:grid;grid-template-columns:1fr 22mm 27mm;gap:1mm}.premium-heading{margin-bottom:1mm}.premium-heading strong:nth-child(n+2),.premium-row span:nth-child(n+2){text-align:right}.premium-row:last-child{font-weight:600}.period-block h2{margin:6mm 0 1mm 22mm;font-size:11px;font-weight:400}.guarantee-line{display:flex;gap:9mm;min-height:5.5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.guarantee-line strong{font-weight:600}.employees-line{min-height:5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.second-schedule{padding:1mm}.second-schedule h2{margin:0;font-size:11px}.second-schedule table{width:100%;border-collapse:collapse;table-layout:fixed}.second-schedule th,.second-schedule td{padding:1mm;border:0;text-align:left;vertical-align:top;overflow-wrap:anywhere}.second-schedule th{font-weight:600}.second-schedule .serial-column{width:8%;text-align:center}.name-column{width:24%}.branch-column{width:20%}.carrying-column{width:24%}.second-schedule .amount-column{text-align:right}.second-schedule tfoot td{padding-top:2mm}.second-schedule .total-label{text-align:right}.second-schedule .total-value{text-align:right;font-weight:600}.empty-row{height:7mm}.coverage-notes{margin-top:9mm}.coverage-notes p{margin:0 0 3mm}.fidelity-guarantee-schedule footer{display:grid;grid-template-columns:65% 35%;padding:3mm 4mm}.qr-placeholder{width:29mm;height:29mm}.signature p{display:flex;justify-content:center;gap:4mm;margin:0 0 4mm}.signature strong{font-weight:600}@media print{.fidelity-guarantee-schedule{break-after:auto;page-break-after:auto}}
.second-schedule {
  padding: 0;
}
.second-schedule h2 {
  padding: 1mm;
}
.second-schedule table {
  width: 100%;
  border: 0;
}
.second-schedule th,
.second-schedule td {
  border: 0;
  border-top: 1px solid #111;
  border-bottom: 1px solid #111;
}
.second-schedule th + th,
.second-schedule td + td {
  border-left: 1px solid #111;
}
.second-schedule td.remarks-cell {
  vertical-align: top;
  white-space: pre-wrap;
}
.second-schedule .numeric-column {
  text-align: right;
}
.second-schedule .coverage-notes {
  padding: 0 1mm 1mm;
}
.fidelity-guarantee-schedule {
  width: 100%;
  max-width: 900px;
}
.fidelity-guarantee-schedule .memorandum,
.fidelity-guarantee-schedule .schedule-frame {
  border-width: 1px;
}
.fidelity-guarantee-schedule .info-label,
.fidelity-guarantee-schedule .premium-heading,
.fidelity-guarantee-schedule .premium-heading strong,
.fidelity-guarantee-schedule .premium-row span:nth-child(2) {
  font-weight: 600;
}
.fidelity-guarantee-schedule .info-value {
  font-weight: 400;
}
.fidelity-guarantee-schedule .premium-row.tax {
  font-weight: 600;
}
.fidelity-guarantee-schedule .premium-row.total {
  font-weight: 600;
}
.fidelity-guarantee-schedule .second-schedule table {
  border: 1px solid #111;
}
.fidelity-guarantee-schedule .second-schedule th,
.fidelity-guarantee-schedule .second-schedule td {
  border: 1px solid #111;
}
.fidelity-guarantee-schedule .signature span {
  font-weight: 400;
}
@media print {
  .fidelity-guarantee-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .fidelity-guarantee-schedule .schedule-frame,
  .fidelity-guarantee-schedule .identity-grid,
  .fidelity-guarantee-schedule .premium-period-grid {
    min-height: 0;
  }
}
</style>
