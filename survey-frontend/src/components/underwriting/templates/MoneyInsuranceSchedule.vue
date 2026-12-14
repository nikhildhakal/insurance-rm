<template>
  <article
    class="money-insurance-schedule engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>नगद बीमालेख तालिका</h1>

    <section class="schedule-frame">
      <div class="metadata-grid">
        <InfoRow label="बीमालेख नं." :value="data.policyNumber" english />
        <InfoRow label="बीमालेख प्रस्ताव मिति" :value="data.proposalDate" />
        <InfoRow label="बीमालेख जारी मिति र समय" :value="issueDateTime" />
        <InfoRow label="बीमालेख जारी भएको स्थान" :value="data.issuePlace" />
      </div>

      <div class="full-row previous-policy-row">
        <span>पूर्व बीमालेख नं. (यदी नवीकरण भएको भए)</span>
        <span>{{ toEnglishDigits(plainValue(data.previousPolicyNumber)) }}</span>
      </div>
      <div class="full-row"><span>बीमितको नाम</span><span>{{ np(data.insuredName) }}</span></div>
      <div class="full-row"><span>ठेगाना</span><span>{{ address(data.insuredAddress) }}</span></div>
      <div class="metadata-grid contact-grid">
        <InfoRow label="ईमेल" :value="data.email" />
        <InfoRow label="फोन नं." :value="data.phoneNumber" />
        <InfoRow label="व्यवसाय/कारोबारको प्रकार" :value="data.businessType" />
        <InfoRow label="अभिकर्ता / वि. अ." :value="agentDo" />
        <InfoRow label="बीमाङ्क रकम रु" :value="amount(data.totalSumInsured)" />
        <InfoRow label="बिल नं./रसिद नं." :value="data.billReceiptNumber" />
      </div>
      <div class="period-row">
        <span>बीमालेख अवधि</span>
        <span>{{ np(data.periodFrom) }} देखि {{ np(data.periodTo) }} सम्म</span>
      </div>

      <table class="coverage-table">
        <thead>
          <tr>
            <th v-if="!riskTable.hasSerial" class="serial-column">क्र.सं.</th>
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
            <td v-if="!riskTable.hasSerial" class="serial-column">{{ np(index + 1) }}</td>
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
        <h2>अधिक :</h2>
        <p>{{ np(data.excess) }}</p>
      </section>

      <section class="premium-section">
        <h2>बीमाशुल्क गणना</h2>
        <table>
          <thead>
            <tr>
              <th class="serial-column">क्र.सं.</th>
              <th>रक्षावरण</th>
              <th>बीमाङ्क रकम</th>
              <th>बीमादर (प्रति हजारमा)</th>
              <th>बीमाशुल्क</th>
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
              <td class="serial-column">{{ row.appended ? '' : np(index + 1) }}</td>
              <td>{{ np(row.label) }}</td>
              <td class="amount-column">{{ amount(row.sumInsured) }}</td>
              <td class="rate-column">{{ rate(row.rate) }}</td>
              <td class="amount-column">{{ amount(row.amount) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="conditions">
        <p v-if="data.specialConditions" class="custom-conditions">{{ np(data.specialConditions) }}</p>
        <p>उल्लेखित बीमालेख अन्तर्गत काउन्टर, भल्ट तथा सेफमा रहने नगदको हुलदंगा तथा हडताल, द्वेषपूर्ण कार्य तथा आतंकवाद जोखिम सहितको बीमा रक्षावरण गरिएको छ ।</p>
        <p>साथै काउन्टर, भल्ट तथा सेफमा रहने नगदको लागि मात्र सम्पत्ति बीमा अन्तर्गतका भूकम्प, चट्याङ, विस्फोटन, हुरी/बतास/आँधीबेहरी, बाढी तथा पहिरो लगायतका जोखिमहरू विरुद्ध थप बीमा सुरक्षा प्रदान गरिएको छ ।</p>
        <p>प्रत्येक नगदको उचित रेखदेख तथा सुरक्षाको व्यवस्था गरिनुपर्दछ ।</p>
        <p>प्रत्येक नगद कारोबारको हिसाब किताब (Log Book) अद्यावधिक राख्नुपर्दछ ।</p>
      </section>
    </section>

    <footer>
      <div class="checked-by">
        <p>जाँच्ने <span>{{ np(data.checkedBy) }}</span></p>
        <p>मिति: <span>{{ np(data.checkedDate) }}</span></p>
      </div>
      <div class="signature">
        <p>निमित्त: <b>{{ np(data.companyName || '..................................') }}</b></p>
        <p>अधिकृत हस्ताक्षर</p>
        <p>नाम थर: {{ np(data.authorizedName) }}</p>
        <p>पद: {{ np(data.authorizedDesignation) }}</p>
        <p>कार्यालयको छाप:</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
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
    return plainValue(
      value.label_np ??
        value.name_np ??
        value.nepali_name ??
        value.label ??
        value.name ??
        value.value_np ??
        value.value_en ??
        value.value ??
        '',
    )
  }
  return String(value ?? '').trim()
}
const np = (value) => toNepaliDigits(plainValue(value))
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )

const amount = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const normalized = toEnglishDigits(plainValue(value)).replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : np(value)
}

const address = (value) => {
  let source = value
  if (typeof source === 'string' && source.trim().startsWith('{')) {
    try {
      source = JSON.parse(source)
    } catch {
      return np(source)
    }
  }
  if (!source || typeof source !== 'object') return np(source)
  return np(
    [
      source.house_no && `घर नं. ${plainValue(source.house_no)}`,
      source.tole,
      source.ward_no && `वडा नं. ${plainValue(source.ward_no)}`,
      source.local_level_name_np || source.municipality_np || source.local_level_name,
      source.district_name_np || source.district_name,
      source.province_name_np || source.province_name,
    ]
      .map(plainValue)
      .filter(Boolean)
      .join(', '),
  )
}

const InfoRow = defineComponent({
  props: { label: String, value: null, english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'field-value' }, rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
      ])
  },
})

const issueDateTime = computed(() =>
  [props.data.issueDate, props.data.issueTime].filter(Boolean).map(np).join(' '),
)
const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(np).join(' / '),
)

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const fieldLabel = (field) => String(field?.label_np || field?.label || field?.value || '').trim()
const isAmountColumn = (column) =>
  column?.type === 'number' ||
  column?.numeric ||
  /amount|limit|sum.*insured|बीमाङ्क|रकम/i.test(`${column?.value || ''} ${fieldLabel(column)}`)
const isSerialColumn = (column) =>
  /^(?:serial|sn|s_n|क्रम|क्र\.?\s*सं)/i.test(`${column?.value || ''} ${fieldLabel(column)}`)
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
  isAmountColumn(column) ? amount(plainValue(value)) : np(plainValue(value))

const rate = (value) => {
  if (value === '' || value === null || value === undefined) return ''
  const normalized = toEnglishDigits(plainValue(value)).replace(/%/g, '').replace(/,/g, '').trim()
  const numeric = Number(normalized)
  return Number.isFinite(numeric) ? np(numeric.toFixed(2)) : np(value)
}
const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : [])
    .filter((row) => row?.amount !== '' && row?.amount !== null && row?.amount !== undefined)
    .map((row) => ({ ...row, appended: Boolean(row.appended) })),
)
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.money-insurance-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 10mm 6mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:600;line-height:1.2}.money-insurance-schedule>h1{margin:0 0 4mm;text-align:center;font-size:15px;font-weight:700;text-decoration:underline}.schedule-frame{border:1px solid #111}.metadata-grid{display:grid;grid-template-columns:1fr 1fr}.info-row{display:grid;grid-template-columns:46mm 3mm 1fr;min-height:5mm;box-sizing:border-box;margin:0;padding:.4mm;border-right:1px solid #111;border-bottom:1px solid #111;align-items:center}.metadata-grid>.info-row:nth-child(2n){border-right:0}.info-row i{font-style:normal}.contact-grid .info-row{grid-template-columns:48mm 3mm 1fr}.full-row{display:grid;grid-template-columns:48mm 1fr;min-height:5mm;box-sizing:border-box;padding:.4mm;border-bottom:1px solid #111;align-items:center}.previous-policy-row{grid-template-columns:48mm 1fr;min-height:9mm}.period-row{display:grid;grid-template-columns:48mm 1fr;min-height:5mm;padding:.4mm;align-items:center}.coverage-table,.premium-section table{width:100%;border-collapse:collapse;table-layout:fixed}.coverage-table th,.coverage-table td,.premium-section th,.premium-section td{height:5mm;padding:.4mm 1mm;border-right:1px solid #111;border-bottom:1px solid #111;text-align:left;overflow-wrap:anywhere}.coverage-table th:last-child,.coverage-table td:last-child,.premium-section th:last-child,.premium-section td:last-child{border-right:0}.coverage-table thead th,.premium-section thead th{font-weight:700}.serial-column{width:9mm;text-align:center!important}.amount-column,.rate-column{text-align:right!important}.excess-section{display:grid;grid-template-columns:48mm 1fr;min-height:29mm;border-bottom:1px solid #111}.excess-section h2{display:flex;align-items:center;margin:0;padding:1mm;font-size:10.5px;font-weight:600;border-right:1px solid #111}.excess-section p{margin:0;padding:3mm 1mm;white-space:pre-line}.premium-section>h2{height:5mm;box-sizing:border-box;margin:0;padding:.5mm;text-align:center;font-size:10.5px;font-weight:700}.premium-section th:nth-child(2){width:70mm}.premium-section th:nth-child(3){width:32mm}.premium-section th:nth-child(4){width:44mm}.premium-section th:nth-child(5){width:30mm}.premium-section tr.total{font-weight:700;text-decoration:underline}.conditions{min-height:25mm;padding:2mm 3mm}.conditions p{margin:0 0 1mm;text-align:justify}.conditions .custom-conditions{white-space:pre-line}.money-insurance-schedule>footer{display:grid;grid-template-columns:70% 30%;min-height:41mm;padding:2mm 1mm}.money-insurance-schedule>footer p{margin:0 0 1mm}.checked-by p{display:grid;grid-template-columns:20mm 1fr}.signature p:first-child{margin-bottom:7mm}.signature b{font-weight:700}@media print{.money-insurance-schedule{break-after:auto;page-break-after:auto}}
.coverage-table td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.money-insurance-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.money-insurance-schedule .schedule-frame {
  border-width: 1px;
}
.money-insurance-schedule .info-row .field-label,
.money-insurance-schedule .full-row span:first-child,
.money-insurance-schedule .period-row span:first-child,
.money-insurance-schedule .coverage-table th,
.money-insurance-schedule .premium-section th {
  font-weight: 600;
}
.money-insurance-schedule .info-row .field-value,
.money-insurance-schedule .info-row span:last-child,
.money-insurance-schedule .full-row span:last-child,
.money-insurance-schedule .period-row span:last-child,
.money-insurance-schedule .coverage-table td,
.money-insurance-schedule .premium-section td {
  font-weight: 400;
}
.money-insurance-schedule .coverage-table th,
.money-insurance-schedule .coverage-table td,
.money-insurance-schedule .premium-section th,
.money-insurance-schedule .premium-section td {
  border: 1px solid #111;
}
.money-insurance-schedule .premium-section th,
.money-insurance-schedule .premium-section tr.tax,
.money-insurance-schedule .premium-section tr.total,
.money-insurance-schedule .premium-section .rate-column {
  font-weight: 600;
}
.money-insurance-schedule .signature b {
  font-weight: 400;
}
@media print {
  .money-insurance-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .money-insurance-schedule .schedule-frame {
    min-height: 0;
  }
}
.money-insurance-schedule .schedule-frame {
  border: 1px solid #111;
}
.money-insurance-schedule .previous-policy-row {
  grid-template-columns: 75mm minmax(0, 1fr);
}
.money-insurance-schedule .previous-policy-row > span:first-child {
  white-space: nowrap;
}
.money-insurance-schedule .excess-section {
  min-height: 10mm;
}
.money-insurance-schedule .excess-section p {
  padding: 1mm;
}
.money-insurance-schedule :deep(.schedule-company) {
  margin-bottom: 2px;
}
.money-insurance-schedule > h1 {
  margin-bottom: 1.5mm;
}
@media print {
  .money-insurance-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .money-insurance-schedule :deep(.schedule-company) {
    margin-bottom: 1mm;
  }
  .money-insurance-schedule > h1 {
    margin-bottom: 1mm;
    font-size: 15px;
  }
  .money-insurance-schedule .schedule-frame {
    min-height: 0;
    break-inside: avoid;
    page-break-inside: avoid;
  }
  .money-insurance-schedule .info-row,
  .money-insurance-schedule .full-row,
  .money-insurance-schedule .period-row {
    min-height: 4mm;
  }
  .money-insurance-schedule .previous-policy-row {
    min-height: 5mm;
    grid-template-columns: 75mm minmax(0, 1fr);
  }
  .money-insurance-schedule .coverage-table th,
  .money-insurance-schedule .coverage-table td,
  .money-insurance-schedule .premium-section th,
  .money-insurance-schedule .premium-section td {
    height: auto;
    padding: 0.35mm 0.8mm;
  }
  .money-insurance-schedule .excess-section {
    min-height: 10mm;
  }
  .money-insurance-schedule .excess-section p {
    padding: 1mm;
  }
  .money-insurance-schedule .conditions {
    min-height: 0;
    padding: 1mm 2mm;
    font-size: 10px;
    line-height: 1.12;
  }
  .money-insurance-schedule .conditions p {
    margin-bottom: 0.5mm;
  }
  .money-insurance-schedule > footer {
    min-height: 0;
    padding-top: 1mm;
  }
  .money-insurance-schedule .signature p:first-child {
    margin-bottom: 2mm;
  }
  .money-insurance-schedule tr {
    break-inside: avoid;
    page-break-inside: avoid;
  }
}
.money-insurance-schedule .schedule-frame {
  box-sizing: border-box;
}
.money-insurance-schedule .coverage-table,
.money-insurance-schedule .premium-section table {
  box-sizing: border-box;
  width: 100%;
  max-width: 100%;
  border-collapse: collapse;
}
.money-insurance-schedule .coverage-table tr > :first-child,
.money-insurance-schedule .premium-section tr > :first-child {
  border-left: 0 !important;
}
.money-insurance-schedule .coverage-table tr > :last-child,
.money-insurance-schedule .premium-section tr > :last-child {
  border-right: 0 !important;
}
</style>
