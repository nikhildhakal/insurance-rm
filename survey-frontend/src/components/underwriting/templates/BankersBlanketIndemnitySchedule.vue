<template>
  <article class="bankers-blanket-schedule engineering-schedule-page watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <header>
      <h1><strong>बैंकरको क्षतिपूर्ति बीमालेख</strong></h1>
    </header>

    <section class="schedule-frame">
      <div class="metadata-grid">
        <InfoRow label="बीमालेख नं" :value="data.policyNumber" english />
        <InfoRow label="बीमालेख प्रस्ताव मिति" :value="data.proposalDate" />
        <InfoRow label="बीमालेख जारी मिति र समय" :value="issueDateTime" />
        <InfoRow label="बीमालेख जारी भएको स्थान" :value="data.issuePlace" />
      </div>

      <div class="full-row"><span>बीमितको नाम</span><span>{{ np(data.insuredName) }}</span></div>
      <div class="full-row"><span>बीमितको ठेगाना</span><span>{{ formattedAddress(data.insuredAddress) }}</span></div>
      <div class="contact-grid">
        <InfoRow label="फोन नं" :value="data.phoneNumber" />
        <InfoRow label="मोबाइल नं" :value="data.mobileNumber" />
        <InfoRow label="इमेल" :value="data.email" />
        <InfoRow label="पान नं." :value="data.panNumber" />
      </div>
      <div class="period-row">
        <span>बीमालेख अवधि मिति</span>
        <span>{{ np(data.periodFrom) }} देखि {{ np(data.periodTo) }} सम्म</span>
      </div>
      <div class="full-row"><span>अभिकर्ता / वि. अ.</span><span>{{ agentDo }}</span></div>

      <section class="dynamic-risk-tables">
        <section
          v-for="(table, tableIndex) in riskTables"
          :key="table.key"
          class="dynamic-risk-table"
        >
          <h2>{{ table.title || `रक्षावरण गरिएका अवस्था तथा जोखिमहरू ${tableIndex + 1}` }}</h2>
          <table v-if="table.columns.length">
            <thead>
              <tr><th v-for="column in table.columns" :key="column.value">{{ fieldLabel(column) }}</th></tr>
            </thead>
            <tbody>
              <tr v-for="(row, rowIndex) in table.rows" :key="rowIndex">
                <td
                  v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, rowIndex))"
                  :key="column.value"
                  :rowspan="tableColumnCellRowspan(column, table.rows.length)"
                  :class="[columnClass(column), { 'remarks-cell': isRemarksTableColumn(column) }]"
                >
                  {{
                    tableValue(
                      (isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value],
                      column,
                    )
                  }}
                </td>
              </tr>
              <tr v-if="!table.rows.length">
                <td :colspan="table.columns.length">&nbsp;</td>
              </tr>
            </tbody>
          </table>
          <p v-else>&nbsp;</p>
        </section>
        <section v-if="!riskTables.length" class="dynamic-risk-table">
          <h2>रक्षावरण गरिएका अवस्था तथा जोखिमहरू</h2>
        </section>
      </section>

      <section class="premium-section">
        <h2>बीमाशुल्क गणना</h2>
        <div
          v-for="(row, index) in premiumRows"
          :key="`${row.label}-${index}`"
          class="premium-row"
          :class="{ total: row.total, tax: isTaxRow(row) }"
        >
          <span>{{ np(row.label) }}</span>
          <b>{{ rate(row.rate) }}</b>
          <i>रु</i>
          <em>{{ np(row.amount) }}</em>
        </div>
      </section>

      <section class="excess-section">
        <h2>अधिक (एक्सेस)</h2>
        <p><span>साधारण दाबी</span><i>:</i><span>{{ np(data.ordinaryExcess) }}</span></p>
        <p><span>जोखिम दाबी</span><i>:</i><span>{{ np(data.riskExcess) }}</span></p>
      </section>

      <section class="endorsement-section">
        <h2>सम्पुष्टिहरू</h2>
        <p>{{ np(data.endorsements) }}</p>
      </section>
    </section>

    <footer>
      <p class="footer-copy">
        यसको साक्षी स्वरूप, कम्पनीको निर्देशक समितिबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
      </p>
      <div class="signature">
        <p class="company-signature"><em>निमित्त</em>&nbsp;&nbsp;{{ np(data.companyName || '..................................') }}</p>
        <p class="authorized">अधिकृत हस्ताक्षर</p>
        <p><strong>नाम:</strong> {{ np(data.authorizedName || '') }}</p>
        <p><strong>पद:</strong> {{ np(data.authorizedDesignation || '') }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { toEnglishDigits, toNepaliDigits, formatNepaliAmount } from '@/lib/nepaliNumbers'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const np = (value) => {
  const plain = (input) => {
    if (Array.isArray(input)) return input.map(plain).filter(Boolean).join(', ')
    if (input && typeof input === 'object') {
      return plain(input.label_np ?? input.nepali_name ?? input.label ?? input.name ?? input.value ?? '')
    }
    return String(input ?? '').trim()
  }
  return toNepaliDigits(plain(value))
}

const InfoRow = defineComponent({
  props: { label: String, value: [String, Number], english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'info-label' }, rowProps.label),
        h('i', ':'),
        h(
          'span',
          { class: 'info-value' },
          rowProps.english ? toEnglishDigits(rowProps.value ?? '') : np(rowProps.value),
        ),
      ])
  },
})

// Address from the shared field formatter (lib/fieldValueFormatter.js), in Nepali digits.
const formattedAddress = (value) => np(formatFieldValue('address', value, { language: 'ne' }))

const issueDateTime = computed(() =>
  [props.data.issueDate, props.data.issueTime].filter(Boolean).map(np).join('  '),
)
const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(np).join('-'),
)
const rate = (value) => {
  if (value === '' || value == null) return ''
  const text = String(value).trim()
  const numericRate = Number(toEnglishDigits(text).replace(/%/g, '').replace(/,/g, '').trim())
  return Number.isFinite(numericRate)
    ? np(`${numericRate.toFixed(2)}%`)
    : np(text.endsWith('%') ? text : `${text}%`)
}

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const fieldLabel = (field) => String(field?.label_np || field?.label || field?.value || '').trim()
const riskTables = computed(() => {
  const fields = Array.isArray(props.data.tableFields) ? props.data.tableFields : []
  return fields
    .filter((field) => String(field?.control ?? '').toLowerCase() === 'table' && field?.value && !hidden(field.hidden))
    .map((table) => ({
      key: table.value,
      title: fieldLabel(table),
      columns: (Array.isArray(table.columns) ? table.columns : [])
        .filter((column) => column?.value && !hidden(column.hidden))
        .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
      rows: Array.isArray(props.data.tableRows?.[table.value])
        ? props.data.tableRows[table.value]
        : [],
    }))
    .filter((table) => table.columns.length)
})

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(value.label_np ?? value.label ?? value.name ?? value.value ?? '')
  }
  return np(value)
}
const columnClass = (column) => ({
  amount: column?.type === 'number' || column?.numeric || /amount|limit|रकम/i.test(fieldLabel(column)),
})
const tableValue = (value, column) => {
  const displayed = plainValue(value)
  return columnClass(column).amount ? formatNepaliAmount(displayed) : displayed
}
const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []).filter(
    (row) => row?.amount !== '' && row?.amount != null,
  ),
)
const isTaxRow = (row) => /stamp\s*duty|\bvat\b|टिकट|मू\.\s*अ\.\s*कर/i.test(String(row?.label ?? ''))
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.bankers-blanket-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:3mm 10mm 5mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:600;line-height:1.23}.bankers-blanket-schedule>header{text-align:center}.bankers-blanket-schedule>header h1,.bankers-blanket-schedule>header h2,.bankers-blanket-schedule>header h3{margin:0;font-size:12px;line-height:1.15}.schedule-frame{min-height:231mm;margin-top:3mm;border:1.5px solid #111}.metadata-grid,.contact-grid{display:grid;grid-template-columns:1fr 1fr}.info-row{display:grid;grid-template-columns:42mm 3mm 1fr;min-height:5mm;box-sizing:border-box;margin:0;padding:.5mm;border-right:1px solid #555;border-bottom:1px solid #555;align-items:center}.metadata-grid .info-row:nth-child(2n),.contact-grid .info-row:nth-child(2n){border-right:0}.info-row i{font-style:normal}.full-row,.period-row{display:grid;grid-template-columns:48mm 1fr;min-height:5mm;box-sizing:border-box;padding:.5mm;border-bottom:1px solid #555;align-items:center}.dynamic-risk-table{min-height:43mm;border-bottom:1px solid #111}.dynamic-risk-table h2,.premium-section h2,.excess-section h2,.endorsement-section h2{margin:0;padding:.6mm;font-size:12px;font-weight:700}.dynamic-risk-table table{width:100%;border-collapse:collapse;table-layout:fixed}.dynamic-risk-table td{padding:.8mm;border:0;overflow-wrap:anywhere}.dynamic-risk-table td:first-child{text-align:left}.dynamic-risk-table td:last-child{padding-right:4mm;text-align:right}.dynamic-risk-table .amount{text-align:right}.premium-section{min-height:74mm;padding:.5mm;border-bottom:1px solid #111}.premium-row{display:grid;grid-template-columns:1fr 22mm 8mm 34mm;min-height:4.3mm;align-items:center}.premium-row b,.premium-row i,.premium-row em{text-align:right;font-style:normal}.premium-row b{font-weight:600}.premium-row.total{font-weight:700}.premium-row.total span{text-align:right}.premium-row:last-child em{border-top:1px solid #555;text-decoration:underline}.excess-section{min-height:28mm;padding:.5mm;border-bottom:1px solid #111}.excess-section p{display:grid;grid-template-columns:25mm 5mm 1fr;margin:0 0 1mm}.excess-section i{font-style:normal}.endorsement-section{min-height:61mm;padding:.5mm}.endorsement-section h2{text-decoration:underline}.endorsement-section p{margin:3mm 0;white-space:pre-line}.bankers-blanket-schedule>footer{display:grid;grid-template-columns:65% 35%;min-height:34mm;padding:3mm}.qr-placeholder{width:29mm;height:29mm}.signature p{margin:0 0 10mm}.signature strong{font-weight:700}@media print{.bankers-blanket-schedule{break-after:auto;page-break-after:auto}}
.dynamic-risk-table td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.bankers-blanket-schedule {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  padding: 8px 12px;
  font-weight: 400;
}
.info-label,
.full-row > span:first-child,
.period-row > span:first-child {
  font-weight: 700;
}
.info-value,
.full-row > span:last-child,
.period-row > span:last-child {
  font-weight: 400;
}
.dynamic-risk-tables {
  min-height: 43mm;
  border-bottom: 0;
}
.dynamic-risk-table {
  min-height: 0;
  border-bottom: 0;
}
.dynamic-risk-tables .dynamic-risk-table table {
  border-collapse: collapse;
}
.dynamic-risk-tables .dynamic-risk-table th,
.dynamic-risk-tables .dynamic-risk-table td {
  padding: 0.8mm;
  border-bottom: 1px solid #555;
  text-align: left;
  vertical-align: top;
  overflow-wrap: anywhere;
}
.dynamic-risk-tables .dynamic-risk-table th {
  font-weight: 700;
}
.dynamic-risk-tables .dynamic-risk-table th:first-child {
  width: 35%;
}
.premium-row.total span:first-child {
  text-align: left;
}
.premium-row.tax,
.premium-row.tax b {
  font-weight: 700;
}
.premium-section,
.excess-section {
  border-bottom-width: 1px;
}
.bankers-blanket-schedule > footer {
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
.signature .authorized {
  margin: 10mm 0 2mm;
}
.signature .company-signature {
  font-weight: 700;
}
@media print {
  .bankers-blanket-schedule {
    max-width: none;
    min-height: 0;
    padding: 4mm;
  }
  .schedule-frame,
  .dynamic-risk-tables,
  .premium-section,
  .excess-section,
  .endorsement-section {
    min-height: 0;
  }
  .bankers-blanket-schedule > footer {
    padding: 3mm 0 0;
  }
}
</style>
