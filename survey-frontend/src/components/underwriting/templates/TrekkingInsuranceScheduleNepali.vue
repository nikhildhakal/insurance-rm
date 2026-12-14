<template>
  <article
    class="trekking-insurance-schedule-ne engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>पदयात्रा तथा पर्वतारोहण बीमालेख तालिका</h1>
    <section class="schedule-frame">
      <div class="top-grid">
        <section class="insured-panel">
          <InfoLine label="बीमालेख नं." :value="data.policyNumber" english compact />
          <p class="institution-heading">बीमितको संस्था</p>
          <div class="insured-address">
            <p>{{ np(data.institutionOfPolicyHolder) }}</p>
            <p><strong>नाम:</strong> {{ np(data.insuredName) }}</p>
            <p>{{ addressText }}</p>
          </div>
          <div class="sum-insured">
            <p>जम्मा बीमाङ्क रकम: <strong>{{ money(data.totalSumInsured) }}</strong></p>
            <p>बीमितको विवरण सूची अनुसार</p>
          </div>
          <p class="benefits"><strong>रक्षावरण गरिएका सुविधाहरू:</strong> {{ np(benefitCoverSerialNumbers(data.benefitsCovered)) }}</p>
          <p class="insured-list-heading">यस बीमालेख अन्तर्गत बीमित व्यक्तिहरू</p>
          <p class="insured-list-text">
            {{
              np(data.insuredDetailStatement) ||
              'यस बीमालेख अन्तर्गत बीमित व्यक्तिहरूको नाम संलग्न तालिकामा उल्लेख गरिए बमोजिम ।'
            }}
          </p>
        </section>

        <section class="policy-panel">
          <div class="double-line">
            <InfoLine label="प्रस्ताव मिति" :value="data.proposedDate" />
            <InfoLine label="जारी भएको स्थान" :value="data.issuePlace" />
          </div>
          <InfoLine label="जारी मिति" :value="data.issueDate" />
          <div class="proposer-block">
            <span>प्रस्तावकको नाम र ठेगाना (बीमित भन्दा फरक भएमा) :</span>
            <p>{{ np(data.proposerNameAddress) }}</p>
          </div>
          <InfoLine label="कर बीजक नं." :value="data.taxInvoiceNumber" />
          <div class="double-line receipt-line">
            <InfoLine label="रसिद नं." :value="data.receiptNumber" />
            <InfoLine label="रकम प्राप्त मिति" :value="data.receivedDate" />
          </div>
          <div class="period-lines">
            <span>बीमा अवधि :</span>
            <div><strong>देखि:</strong><span>{{ np(data.periodFrom) }}</span></div>
            <div><strong>सम्म:</strong><span>{{ np(data.periodTo) }}</span></div>
          </div>
          <InfoLine label="अभिकर्ता / वि. अ." :value="agentDo" />

          <section class="premium-panel">
            <div class="premium-heading"><span></span><strong>दर</strong><strong>बीमाशुल्क रु:</strong></div>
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
        <p>विवरण:</p>
        <p v-if="data.coverageDescription" class="multiline">{{ np(data.coverageDescription) }}</p>
        <p>पदयात्रा क्षेत्र : {{ np(data.trekkingArea) }}</p>
        <p>
          दुर्घटनाजन्य औषधोपचार खर्च प्रत्येकलाई रु. {{ money(data.medicalExpensesLimit || 100000) }} सम्म
          रक्षावरण गरिएको छ ।
        </p>
        <p>
          खोज तथा उद्धार कार्य {{ usd(data.searchRescueUsdLimit || 4000) }} सम्म / रु.
          {{ money(data.searchRescueNprLimit || 611760) }} बराबर (विनिमय दर $१ = रु.
          {{ amount(data.exchangeRate || 152.94) }}) नामाङ्कित कर्मचारीका लागि मात्र रक्षावरण गरिएको छ ।
        </p>
        <p>
          पदयात्रा तथा पर्वतारोहणसँग सम्बन्धित जोखिम तथा उच्च पहाडी रोगका कारण हुने मृत्यु यस बीमालेख
          अन्तर्गत रक्षावरण गरिएको छ ।<br />यो बीमालेखले १६ वर्ष भन्दा कम र ६५ वर्ष भन्दा बढी उमेरका
          कर्मचारीको जोखिम रक्षावरण गर्दैन ।
        </p>
      </section>

      <section class="payment-clause">
        <h2>रकम प्राप्त गर्न सक्ने व्यक्ति :</h2>
        <p>
          बीमित जीवित भएमा बीमित स्वयम्, नभएमा मनोनीत व्यक्ति, मनोनीत व्यक्ति पनि नभएमा बीमा ऐन, २०४९
          को दफा ३८ बमोजिम यस बीमालेख अन्तर्गत बीमितको आश्रित व्यक्तिलाई भुक्तानी गरिनेछ ।
        </p>
      </section>
      <section class="payment-clause condition-clause">
        <h2>रकम प्राप्त गर्नको लागि शर्त :</h2>
        <p>
          बीमा अवधिभित्र यस बीमालेखमा उल्लेख भएको दुर्घटनाको एकमात्र प्रत्यक्ष कारणबाट बीमितलाई शारीरिक
          क्षति भएमा, बीमकले यस बीमालेखको लाभ तालिका बमोजिम भुक्तानी गर्नेछ ।
        </p>
      </section>
    </section>

    <footer>
      <div></div>
      <div class="signature">
        <p><em>निमित्त:</em><strong>{{ np(data.companyName) || '........................' }}</strong></p>
        <p>अधिकृत हस्ताक्षर</p>
        <p>नाम : {{ np(data.authorizedName) }}</p>
        <p>पद : {{ np(data.authorizedDesignation) }}</p>
      </div>
    </footer>

    <section v-if="dynamicTables.length" class="trekking-attachment-page">
      <section
        v-for="table in dynamicTables"
        :key="table.key"
        class="trekking-table-section"
      >
        <h2>{{ table.title || 'पदयात्रा तथा पर्वतारोहण बीमालेखको संलग्न सूची' }}</h2>
        <div class="attachment-meta">
          <span>बीमालेख नं</span>
          <strong>{{ toEnglishDigits(data.policyNumber) }}</strong>
          <span>जारी मिति</span>
          <strong>{{ nepali(data.issueDate) }}</strong>
        </div>
        <table>
          <thead>
            <tr>
              <th class="serial-column">क्र. सं</th>
              <th v-for="column in table.columns" :key="column.value">
                {{ column.label }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in table.rows" :key="`${table.key}-${index}`">
              <td class="serial-column">{{ nepali(index + 1) }}</td>
              <td
                v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
                :key="column.value"
                :rowspan="tableColumnCellRowspan(column, table.rows.length)"
                :class="{
                  'amount-column': column.value === table.totalColumn?.value,
                  'remarks-cell': isRemarksTableColumn(column),
                }"
              >
                {{
                  nepali(
                    formatTableValue(
                      (isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value],
                    ),
                  )
                }}
              </td>
            </tr>
          </tbody>
          <tfoot v-if="table.totalColumn">
            <tr>
              <th :colspan="table.columns.length">जम्मा बीमाङ्क रकम</th>
              <td class="amount-column">{{ nepali(formatTableValue(table.total)) }}</td>
            </tr>
          </tfoot>
        </table>
      </section>

      <footer class="attachment-footer">
        <p>निमित्त: {{ nepali(data.companyName || '..................................') }}</p>
        <p>अधिकार प्राप्त अधिकारीको दस्तखत</p>
      </footer>
    </section>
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
        value.label_en ??
        value.name_en ??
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
const nepali = (value) => toNepaliDigits(plainValue(value))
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
  return serials.size ? [...serials].sort((a, b) => a - b).join(', ') : plainValue(value)
}
const money = (value) => {
  const text = plainValue(value)
  if (!text) return ''
  const normalized = toEnglishDigits(text).replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : np(text)
}
const amount = money
const usd = (value) => `$${money(value)}`
const rate = (value) => {
  const normalized = toEnglishDigits(plainValue(value)).replace(/%$/, '').trim()
  if (!normalized) return ''
  const number = Number(normalized)
  return np(Number.isFinite(number) ? number.toFixed(2) : normalized)
}
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )
const isTotalRow = (label) => /^(?:total|grand\s*total|जम्मा|कुल\s*जम्मा)/i.test(plainValue(label).trim())

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object], compact: Boolean, english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: ['info-line', { compact: rowProps.compact }] }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('strong', rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
      ])
  },
})

const addressText = computed(() => {
  let value = props.data.insuredAddress
  if (typeof value === 'string' && value.trim().startsWith('{')) {
    try {
      value = JSON.parse(value)
    } catch {
      return np(value)
    }
  }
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

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const tableLabel = (item) =>
  String(item?.label_np || item?.label || item?.value || '').trim()
const rawTableValue = (value) => {
  if (Array.isArray(value)) return value.map(rawTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return rawTableValue(
      value.label_np ??
        value.name_np ??
        value.label_en ??
        value.label ??
        value.nepali_name ??
        value.name ??
        value.value_np ??
        value.value_en ??
        value.value ??
        '',
    )
  }
  return String(value ?? '').trim()
}
const formatTableValue = (value) => {
  const raw = rawTableValue(value)
  const normalized = toEnglishDigits(raw).replace(/,/g, '')
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return raw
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
    label: 'आधारभूत बीमाशुल्क रु:',
    rate: rate(props.data.basicPremiumRate),
    amount: money(props.data.grossPremium),
  },
  { label: 'टिकट दस्तुर रु:', rate: '', amount: money(props.data.stampDuty) },
  { label: 'जम्मा रु:', rate: '', amount: money(props.data.premiumAfterDiscount) },
  {
    label: `मू.अ.कर ${rate(props.data.vatRate) || np('0.00')} % रु:`,
    rate: '',
    amount: money(props.data.vatAmount),
  },
  { label: 'कुल जम्मा रु:', rate: '', amount: money(props.data.totalPremium) },
])
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.trekking-insurance-schedule-ne{width:210mm;min-height:297mm;box-sizing:border-box;padding:3mm 10mm 7mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:500;line-height:1.2}.schedule-frame{border:2px solid #111}.trekking-insurance-schedule-ne h1{height:6mm;box-sizing:border-box;margin:0;border-bottom:1px solid #111;text-align:center;font-size:16px;line-height:6mm}.top-grid{display:grid;grid-template-columns:50% 50%;min-height:168mm;border-bottom:1px solid #111}.top-grid>section{min-width:0;border-right:1px solid #111}.top-grid>section:last-child{border-right:0}.info-line{display:grid;grid-template-columns:36mm 3mm 1fr;min-height:5mm;box-sizing:border-box;margin:0;padding:.5mm 1mm;border-bottom:1px solid #777;align-items:center}.info-line i{font-style:normal}.info-line strong{font-weight:400;overflow-wrap:anywhere}.insured-panel>.info-line{grid-template-columns:24mm 3mm 1fr}.institution-heading{height:5mm;margin:0;border-bottom:1px solid #777;text-align:center;line-height:5mm}.insured-address{min-height:50mm;padding:2mm 1mm;text-align:center}.insured-address p{margin:0 0 1mm}.insured-address strong{font-weight:400}.sum-insured{min-height:15mm;padding:1mm;border-top:1px solid #111;border-bottom:1px solid #111}.sum-insured p{margin:0 0 2mm}.sum-insured strong{font-weight:600}.benefits,.insured-list-heading,.insured-list-text{box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.benefits{min-height:6mm}.insured-list-heading{text-align:center}.insured-list-text{min-height:37mm;border-bottom:0}.double-line{display:grid;grid-template-columns:36% 64%}.double-line>.info-line{grid-template-columns:auto 3mm 1fr}.double-line>.info-line:first-child{border-right:1px solid #777}.proposer-block{min-height:18mm;padding:1mm;border-bottom:1px solid #777}.proposer-block p{margin:2mm 0 0;white-space:pre-line}.receipt-line{grid-template-columns:38% 62%}.period-lines{display:grid;grid-template-columns:50% 50%;min-height:15mm;border-bottom:1px solid #777}.period-lines>span{padding:2mm 1mm}.period-lines div{display:grid;grid-template-columns:13mm 1fr;padding:.5mm;border-bottom:1px solid #777}.period-lines div:last-child{grid-column:2;grid-row:2;border-bottom:0}.period-lines strong{font-weight:400}.premium-panel{padding:1mm}.premium-heading,.premium-row{display:grid;grid-template-columns:1fr 18mm 31mm;min-height:5mm;align-items:center}.premium-heading strong:nth-child(n+2),.premium-row span:nth-child(2),.premium-row strong{text-align:right}.premium-row strong{font-weight:400}.premium-row:last-child strong{font-weight:600}.description-block{min-height:68mm;padding:4mm 1mm 1mm;border-bottom:1px solid #111}.description-block p{margin:0 0 4mm}.description-block .multiline{white-space:pre-line}.payment-clause h2{height:5mm;margin:0;border-bottom:1px solid #111;text-align:center;font-size:11px;line-height:5mm}.payment-clause p{min-height:8mm;box-sizing:border-box;margin:0;padding:1mm}.condition-clause{border-top:1px solid #111}.trekking-insurance-schedule-ne>footer{display:grid;grid-template-columns:64% 36%;min-height:39mm;padding-top:4mm}.signature p{display:flex;gap:6mm;margin:0 0 5mm}.signature strong{font-weight:600}.trekking-attachment-page{width:210mm;min-height:297mm;box-sizing:border-box;margin-left:-10mm;padding:14mm 9mm 10mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:500;break-before:page;page-break-before:always}.trekking-table-section+ .trekking-table-section{margin-top:5mm}.trekking-table-section h2{margin:0;text-align:center;font-size:14px;font-weight:600}.attachment-meta{display:grid;grid-template-columns:24mm 1fr 24mm 1fr;min-height:6mm;align-items:center;border-bottom:1.5px solid #111}.attachment-meta strong{font-weight:600}.trekking-table-section table{width:100%;border-collapse:collapse;table-layout:fixed}.trekking-table-section th,.trekking-table-section td{height:6mm;padding:.5mm 1mm;border:0;border-bottom:1px solid #111;vertical-align:middle;overflow-wrap:anywhere}.trekking-table-section thead th{text-align:left;font-weight:600}.trekking-table-section .serial-column{width:8%;text-align:left}.trekking-table-section .amount-column,.trekking-table-section tfoot th{text-align:right;font-weight:600}.attachment-footer{width:40%;margin-left:auto;padding-top:2mm;text-align:center}.attachment-footer p{margin:0}.attachment-footer p+ p{margin-top:13mm}@media print{.trekking-insurance-schedule-ne{break-after:auto;page-break-after:auto}.trekking-attachment-page{break-before:page;page-break-before:always}}
.trekking-table-section td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.trekking-insurance-schedule-ne {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.trekking-insurance-schedule-ne .schedule-frame {
  border-width: 1px;
}
.trekking-insurance-schedule-ne .info-line > span:first-child,
.trekking-insurance-schedule-ne .field-label,
.trekking-insurance-schedule-ne .period-lines > span,
.trekking-insurance-schedule-ne .period-lines strong,
.trekking-insurance-schedule-ne .proposer-block > span,
.trekking-insurance-schedule-ne .benefits strong,
.trekking-insurance-schedule-ne .premium-heading strong,
.trekking-insurance-schedule-ne .premium-row > span:first-child,
.trekking-insurance-schedule-ne .premium-row > span:nth-child(2) {
  font-weight: 600;
}
.trekking-insurance-schedule-ne .info-line strong,
.trekking-insurance-schedule-ne .premium-row > strong {
  font-weight: 400;
}
.trekking-insurance-schedule-ne .premium-row.tax,
.trekking-insurance-schedule-ne .premium-row.total {
  font-weight: 600;
}
.trekking-insurance-schedule-ne .premium-row.tax > strong,
.trekking-insurance-schedule-ne .premium-row.total > strong {
  font-weight: 600;
}
.trekking-insurance-schedule-ne .trekking-attachment-page {
  width: 100%;
  min-height: 0;
  margin-left: 0;
  padding: 4mm;
}
.trekking-insurance-schedule-ne .attachment-meta {
  border-bottom-width: 1px;
}
.trekking-insurance-schedule-ne .trekking-table-section table {
  border: 1px solid #111;
}
.trekking-insurance-schedule-ne .trekking-table-section th,
.trekking-insurance-schedule-ne .trekking-table-section td {
  border: 1px solid #111;
}
.trekking-insurance-schedule-ne .trekking-table-section th {
  font-weight: 600;
}
.trekking-insurance-schedule-ne .trekking-table-section td {
  font-weight: 400;
}
.trekking-insurance-schedule-ne .trekking-table-section tfoot td {
  font-weight: 600;
}
.trekking-insurance-schedule-ne .signature strong {
  font-weight: 400;
}
@media print {
  .trekking-insurance-schedule-ne {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .trekking-insurance-schedule-ne .schedule-frame,
  .trekking-insurance-schedule-ne .top-grid,
  .trekking-insurance-schedule-ne .insured-address,
  .trekking-insurance-schedule-ne .insured-list-text,
  .trekking-insurance-schedule-ne .description-block,
  .trekking-insurance-schedule-ne .trekking-attachment-page,
  .trekking-insurance-schedule-ne > footer {
    min-height: 0;
  }
  .trekking-insurance-schedule-ne .trekking-attachment-page {
    break-before: page;
    page-break-before: always;
  }
}
.trekking-insurance-schedule-ne > h1 {
  height: auto;
  margin: 0 0 2mm;
  border: 0;
  text-align: center;
  font-size: 16px;
  font-weight: 700;
  line-height: 1.2;
}
</style>
