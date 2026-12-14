<template>
  <article
    class="fidelity-guarantee-schedule-ne engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>ज्ञापनपत्र</h1>

    <section class="memorandum">
      इमानदारी जमानत (Fidelity Guarantee) फ्लोटर बीमालेखको हकमा, दुवै पक्षबीच देहायबमोजिम सहमति तथा घोषणा
      गरिएको छ र यो बीमालेख यस शर्तमा जारी गरिएको छ कि, कम्पनी यस बीमालेखको कारण वा परिणामस्वरूप कुनै वा
      सबै कर्मचारीका सम्बन्धमा रोजगारदातालाई जमानत रकमभन्दा बढी रकम तिर्न वा क्षतिपूर्ति गर्न बाध्य हुने छैन ।
      रोजगारदाताबाट त्यस्तो नोक्सानीको सूचना कम्पनीले प्राप्त गर्नासाथ बाँकी कर्मचारीका सम्बन्धमा कम्पनीको
      दायित्व सो नोक्सानीको रकम बराबर घट्नेछ । तर त्यस्तो नोक्सानी पत्ता लागेपछि रोजगारदाताले उपयुक्त थप
      बीमाशुल्क तिरी नोक्सानीको रकम बराबरको जमानत रकम पुनर्स्थापित गर्न सक्नेछ; यसरी पुनर्स्थापित भएको
      रकम थप बीमाशुल्क तिरेपछि हुने नोक्सानीका दावीका लागि मात्र उपलब्ध हुनेछ भन्ने कुरा बुझिएको तथा
      सहमति भएको छ ।
    </section>

    <section class="schedule-frame">
      <div class="identity-grid">
        <section class="employer-block">
          <p><strong class="info-label">रोजगारदाता:</strong><span>{{ np(data.insuredName) }}</span></p>
          <p class="address">{{ addressText }}</p>
        </section>
        <section class="policy-block">
          <InfoRow label="बीमालेख नं." :value="data.policyNumber" english />
          <InfoRow label="बिल नं." :value="data.billNumber" />
          <InfoRow label="अभिकर्ता / वि. अ." :value="agentDo" />
          <InfoRow label="जारी भएको स्थान" :value="data.issuePlace" />
        </section>
      </div>

      <div class="premium-period-grid">
        <section class="premium-block">
          <div class="premium-heading">
            <strong>रक्षावरण गरिएको जोखिम</strong><strong>दर</strong><strong>बीमाशुल्क</strong>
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
          <InfoRow label="जारी मिति" :value="data.issueDate" />
          <InfoRow label="जारी समय" :value="data.issueTime" />
          <h2>बीमा अवधि</h2>
          <InfoRow label="देखि" :value="data.periodFrom" />
          <InfoRow label="सम्म" :value="data.periodTo" />
        </section>
      </div>

      <p class="guarantee-line">
        <span>जमानत रकम रु.</span><strong>{{ money(guaranteeAmount) }}</strong>
      </p>
      <p class="employees-line">कर्मचारीहरू : दोस्रो अनुसूचीमा नाम उल्लेख भएका व्यक्तिहरू</p>

      <section class="second-schedule">
        <h2>{{ employeeTable.title }}</h2>
        <table>
          <thead>
            <tr>
              <th class="serial-column">क्र.सं.</th>
              <th
                v-for="column in employeeTable.columns"
                :key="column.value"
                :class="columnClass(column)"
              >
                {{ np(column.label_np || column.label) }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in employeeTable.rows" :key="index">
              <td class="serial-column">{{ np(index + 1) }}</td>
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
              <td :colspan="totalLabelColspan" class="total-label">जम्मा बीमाङ्क रकम</td>
              <td class="total-value">{{ money(totalAmount) }}</td>
            </tr>
          </tfoot>
        </table>

        <div class="coverage-notes">
          <p>{{ coverageText }}</p>
          <p><strong>कटौती:</strong> {{ deductibleText }}</p>
        </div>
      </section>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>निमित्त:</em><span>{{ np(data.companyName) || '........................' }}</span></p>
        <p>अधिकृत हस्ताक्षर</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { computed, defineComponent, h } from 'vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(value.label_np ?? value.nepali_name ?? value.label ?? value.name ?? value.value ?? '')
  }
  return String(value ?? '').trim()
}
const np = (value) => toNepaliDigits(plainValue(value))
const money = (value) => {
  const text = toEnglishDigits(plainValue(value))
  if (!text) return ''
  const normalized = text.replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : toNepaliDigits(text)
}
const premiumRate = (value) => {
  const displayed = toEnglishDigits(plainValue(value))
  if (!displayed) return ''
  const normalized = displayed.replace(/,/g, '').replace(/%$/, '').trim()
  if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(normalized)) return np(displayed)
  return toNepaliDigits(Number(normalized).toFixed(2))
}

const InfoRow = defineComponent({
  props: { label: String, value: null, english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'info-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'info-value' }, rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
      ])
  },
})

const addressText = computed(() => {
  const value = props.data.insuredAddress
  if (!value || typeof value !== 'object') return np(value)
  return np(
    [
      value.house_no && `घर नं. ${value.house_no}`,
      value.tole,
      value.ward_no && `वडा नं. ${value.ward_no}`,
      value.local_level_name_np || value.municipality_np || value.local_level_name || value.municipality,
      value.district_name_np || value.district_name || value.district,
      value.province_name_np || value.province_name || value.province,
    ]
      .filter(Boolean)
      .join(', '),
  )
})

const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(np).join(' / '),
)
const agentDo = useScheduleAgentDo(() => agencyText.value)

// Rows from the calculation setup print as stored; only the three fixed rows are translated.
const premiumRows = computed(() => [
  ...(Array.isArray(props.data.premiumLines) ? props.data.premiumLines : []).map((row) => ({
    label: np(row?.label),
    rate: premiumRate(row?.rate),
    amount: money(row?.amount),
  })),
  { label: 'टिकट दस्तुर', rate: '', amount: money(props.data.stampDuty), tax: true },
  { label: 'मूल्य अभिवृद्धि कर', rate: '', amount: money(props.data.vatAmount), tax: true },
  { label: 'जम्मा', rate: '', amount: money(props.data.totalPremium), total: true },
])

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const defaultTitle = 'दोस्रो अनुसूची'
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
  if (!table) return { title: defaultTitle, columns: [], rows: [] }
  const columns = (Array.isArray(table.columns) ? table.columns : []).filter(
    (column) =>
      column?.value &&
      !hidden(column.hidden) &&
      !/^(s\.?\s*n|serial|item\s*no|क्र\.?\s*सं)/i.test(
        String(column.label || column.label_np || '').trim(),
      ),
  )
  const rows = props.data.tableRows?.[table.value]
  return {
    title: np(table.label_np || table.label || table.value) || defaultTitle,
    columns,
    rows: Array.isArray(rows) ? rows : [],
  }
})

const amountColumn = computed(() =>
  employeeTable.value.columns.find(
    (column) =>
      !isRemarksTableColumn(column) &&
      /maximum.*amount|sum.*insured|guarantee.*amount|बीमाङ्क|जमानत.*रकम/i.test(
        String(column.label || column.label_np || ''),
      ),
  ),
)
const totalFromRows = computed(() =>
  employeeTable.value.rows.reduce((total, row) => {
    const raw = amountColumn.value ? row?.[amountColumn.value.value] : ''
    const number = Number(toEnglishDigits(plainValue(raw)).replace(/,/g, '').replace(/[^\d.-]/g, ''))
    return total + (Number.isFinite(number) ? number : 0)
  }, 0),
)
const guaranteeAmount = computed(() => props.data.amountOfGuarantee || props.data.totalSumInsured)
const totalAmount = computed(() => guaranteeAmount.value || totalFromRows.value || '')
const totalLabelColspan = computed(() => Math.max(1, employeeTable.value.columns.length))

const coverageText = computed(() => {
  if (props.data.coverageDescription) return np(props.data.coverageDescription)
  const count = employeeTable.value.rows.length
  return count
    ? `बीमितका ${toNepaliDigits(count)} जना कर्मचारीका लागि मात्र इमानदारी जमानत बीमा रक्षावरण ।`
    : 'बीमालेख बमोजिम इमानदारी जमानत बीमा रक्षावरण ।'
})
const deductibleText = computed(
  () => np(props.data.deductible) || 'दावी रकमको ५%, न्यूनतम रु. १०,०००.०० को अधीनमा ।',
)

const columnClass = (column) => {
  const label = String(column?.label || column?.label_np || '')
  if (/name/i.test(label)) return 'name-column'
  if (/branch|office|location/i.test(label)) return 'branch-column'
  if (/maximum.*amount|sum.*insured|बीमाङ्क|जमानत.*रकम/i.test(label)) return 'amount-column'
  if (/amount/i.test(label)) return 'carrying-column'
  if (column?.type === 'number' || column?.numeric) return 'numeric-column'
  return ''
}
const tableValue = (value, column) =>
  column?.type === 'number' ||
  column?.numeric ||
  /maximum.*amount|sum.*insured|बीमाङ्क|जमानत.*रकम/i.test(
    String(column?.label || column?.label_np || ''),
  )
    ? money(value)
    : np(value)
</script>

<style scoped>
.fidelity-guarantee-schedule-ne{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 9mm 7mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:400;line-height:1.2}.fidelity-guarantee-schedule-ne h1{margin:0 0 3mm;text-align:center;font-size:15px;font-style:italic}.memorandum{padding:1.5mm;border:2px solid #111;text-align:justify}.schedule-frame{min-height:193mm;margin-top:3.5mm;border:2px solid #111}.identity-grid,.premium-period-grid{display:grid;grid-template-columns:44% 56%;border-bottom:1px solid #111}.identity-grid{min-height:21mm}.identity-grid>section,.premium-period-grid>section{padding:1mm;border-right:1px solid #111}.identity-grid>section:last-child,.premium-period-grid>section:last-child{border-right:0}.employer-block p{display:grid;grid-template-columns:19mm 1fr;margin:0}.employer-block .address{display:block;margin-left:19mm}.policy-block{padding:0!important}.info-row{display:grid;grid-template-columns:32mm 3mm 1fr;min-height:4.5mm;margin:0;padding:0 1mm;border-bottom:1px solid #777;align-items:center}.info-row:last-child{border-bottom:0}.info-row i{font-style:normal}.info-row strong{font-weight:600}.premium-period-grid{min-height:41mm}.premium-heading,.premium-row{display:grid;grid-template-columns:1fr 22mm 27mm;gap:1mm}.premium-heading{margin-bottom:1mm}.premium-heading strong:nth-child(n+2),.premium-row span:nth-child(n+2){text-align:right}.premium-row:last-child{font-weight:600}.period-block h2{margin:6mm 0 1mm 22mm;font-size:11px;font-weight:400}.guarantee-line{display:flex;gap:9mm;min-height:5.5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.guarantee-line strong{font-weight:600}.employees-line{min-height:5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.second-schedule{padding:1mm}.second-schedule h2{margin:0;font-size:11px}.second-schedule table{width:100%;border-collapse:collapse;table-layout:fixed}.second-schedule th,.second-schedule td{padding:1mm;border:0;text-align:left;vertical-align:top;overflow-wrap:anywhere}.second-schedule th{font-weight:600}.second-schedule .serial-column{width:8%;text-align:center}.name-column{width:24%}.branch-column{width:20%}.carrying-column{width:24%}.second-schedule .amount-column{text-align:right}.second-schedule tfoot td{padding-top:2mm}.second-schedule .total-label{text-align:right}.second-schedule .total-value{text-align:right;font-weight:600}.empty-row{height:7mm}.coverage-notes{margin-top:9mm}.coverage-notes p{margin:0 0 3mm}.fidelity-guarantee-schedule-ne footer{display:grid;grid-template-columns:65% 35%;padding:3mm 4mm}.qr-placeholder{width:29mm;height:29mm}.signature p{display:flex;justify-content:center;gap:4mm;margin:0 0 4mm}.signature strong{font-weight:600}@media print{.fidelity-guarantee-schedule-ne{break-after:auto;page-break-after:auto}}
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
.fidelity-guarantee-schedule-ne {
  width: 100%;
  max-width: 900px;
}
.fidelity-guarantee-schedule-ne .memorandum,
.fidelity-guarantee-schedule-ne .schedule-frame {
  border-width: 1px;
}
.fidelity-guarantee-schedule-ne .info-label,
.fidelity-guarantee-schedule-ne .premium-heading,
.fidelity-guarantee-schedule-ne .premium-heading strong,
.fidelity-guarantee-schedule-ne .premium-row span:nth-child(2) {
  font-weight: 600;
}
.fidelity-guarantee-schedule-ne .info-value {
  font-weight: 400;
}
.fidelity-guarantee-schedule-ne .premium-row.tax,
.fidelity-guarantee-schedule-ne .premium-row.total {
  font-weight: 600;
}
.fidelity-guarantee-schedule-ne .second-schedule table {
  border: 1px solid #111;
}
.fidelity-guarantee-schedule-ne .second-schedule th,
.fidelity-guarantee-schedule-ne .second-schedule td {
  border: 1px solid #111;
}
.fidelity-guarantee-schedule-ne .signature span {
  font-weight: 400;
}
@media print {
  .fidelity-guarantee-schedule-ne {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .fidelity-guarantee-schedule-ne .schedule-frame,
  .fidelity-guarantee-schedule-ne .identity-grid,
  .fidelity-guarantee-schedule-ne .premium-period-grid {
    min-height: 0;
  }
}
</style>
