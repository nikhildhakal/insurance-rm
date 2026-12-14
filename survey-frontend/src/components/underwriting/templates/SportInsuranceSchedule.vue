<template>
  <article
    class="sport-insurance-schedule engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>{{ scheduleTitle }}</h1>
    <section class="intro">
      <p>
        अनुसूचीमा उल्लेख भएको प्रस्ताव तथा उद्घोषणालाई यस करारको आधार मानी {{ insurerName }} (यस पछि बीमक भनिएको) ले प्राप्त गरेको र यस अनुसूचीमा उल्लेख गरे बमोजिम बीमाशुल्क
        भुक्तानी पनि प्राप्त भएकोले;
      </p>
      <p>
        अनुसूची बमोजिम बीमाशुल्क भुक्तानी गरे वापत जुन दुर्घटना घटेमा भुक्तानी दिने भनिएको हो सो
        घटना र भुक्तानी पाउने व्यक्तिको कानुनी हकदार प्रमाणित भएको अवस्थामा यस करारको अधीनमा रही
        यस बीमालेख बमोजिमका रकमहरू बीमकले आफ्नै कार्यालयमा भुक्तानी दिनेछ ।
      </p>
      <p>
        यस बीमालेखको अनुसूची, लाभको तालिका, परिभाषा, अपवादहरू, शर्तहरू र बीमितको विवरण सूची यस
        करारनामाको अभिन्न अंग मानिनेछ ।
      </p>
    </section>

    <section class="schedule-box">
      <div class="top-grid">
        <section>
          <h3>{{ protectedPersonsHeading }}</h3>
          <p class="multiline">{{ np(data.protectedPersonsDescription) }}</p>
        </section>
        <section class="policy-meta">
          <InfoLine label="बीमा प्रस्ताव मिति" :value="data.proposalDate" />
          <h3>बीमालेखको:</h3>
          <InfoLine label="१. क्रमाङ्क" :value="data.policyNumber" english />
          <InfoLine label="२. जारी स्थान" :value="data.issuePlace" />
          <InfoLine label="३. जारी मिति" :value="data.issueDate" />
          <InfoLine label="४. जारी समय" :value="data.issueTime" />
        </section>
      </div>

      <div class="middle-grid">
        <section>
          <h3>बीमालेख धारकको तर्फबाट बीमा प्रस्ताव गर्ने प्रस्तावकको:</h3>
          <InfoLine label="१ नाम थर" :value="data.proposerName" />
          <InfoLine label="२ ठेगाना" :value="data.proposerAddress" />
          <InfoLine label="३ पेशा" :value="data.proposerOccupation" />
        </section>
        <section class="coverage-meta">
          <InfoLine label="बीमाङ्क रकम रु" :value="data.totalSumInsured" />
          <InfoLine label="अक्षरेपी" :value="data.sumInsuredInWords" />
          <div class="period-row">
            <strong>बीमा अवधि</strong>
            <span>{{ np(data.periodFrom) }} देखि {{ np(data.periodTo) }} सम्म</span>
          </div>
          <InfoLine label="बिल नं." :value="data.billNumber" />
          <div class="receipt-row">
            <InfoLine label="रसिद नं." :value="data.receiptNumber" />
            <InfoLine label="रसिद जारी भएको समय" :value="data.receiptIssuedTime" />
          </div>
        </section>
      </div>

      <div class="holder-premium-grid">
        <section class="holder-section">
          <h3>बीमालेख धारक (Policy Holder) संस्थाको</h3>
          <InfoLine label="१ नाम" :value="data.policyHolderName" />
          <InfoLine label="२ ठेगाना" :value="data.policyHolderAddress" />
          <div class="agent-block">
            <InfoLine label="अभिकर्ता / वि. अ." :value="agentDo" />
          </div>
        </section>
        <section class="premium-block">
          <h3>बीमाशुल्क गणना</h3>
          <div
            v-for="row in premiumRows"
            :key="row.label"
            class="premium-row"
            :class="{ tax: isTaxRow(row.label), total: isTotalRow(row.label) }"
          >
            <span>{{ nepaliPremiumLabel(row.label) }}</span><span>{{ row.rate }}</span><span>{{ row.amount }}</span>
          </div>
        </section>
      </div>

      <section class="clause">
        <h3>भुक्तानी पाउने व्यक्ति:</h3>
        <p>
          जीवित भए स्वयं बीमित, सो नभए बीमितले इच्छाएको व्यक्ति, सो नभए बीमा ऐन, २०७९ को दफा
          ३८ अनुसार बीमितको आश्रित व्यक्तिले यस बीमालेख अन्तर्गत भुक्तानी पाउनेछ ।
        </p>
      </section>
      <section class="clause">
        <h3>भुक्तानी पाउने अवस्था:</h3>
        <p>
          यो बीमालेख कायम रहेको अवधिमा यस बीमालेखमा परिभाषित दुर्घटनाको एक मात्र प्रत्यक्ष
          कारणबाट बीमितलाई भएको शारीरिक क्षतिमा यस बीमालेखको लाभको तालिकामा उल्लेख भए बमोजिमको
          रकम बीमकले भुक्तानी दिनेछ ।
        </p>
      </section>
      <section class="coverage-description">
        <p v-if="data.coverageDescription">{{ np(data.coverageDescription) }}</p>
        <p v-else-if="groupPolicy">संलग्न सूची बमोजिमका कर्मचारी तथा कामदारहरूको सामूहिक दुर्घटना जोखिम बीमा ।</p>
        <template v-if="groupPolicy">
          <p>नाम उल्लेख नभएका कामदारहरू बीमा गरिएको संख्या भन्दा बढी प्रयोग गरिएको अवस्थामा जोखिम वहन गरिने छैन र उनीहरूलाई ड्युटी अवधिभित्र भएको घटनाको मात्र जोखिम वहन गरिनेछ ।</p>
          <p>प्रत्येक कर्मचारीहरूको हाजिरी रेकर्ड अद्यावधिक राख्नु पर्दछ र दाबीको बखत कम्पनीमा बुझाउनु पर्दछ ।</p>
        </template>
        <p>यस बीमालेखमा हुलदंगा तथा हडताल, द्वेषपूर्णकार्य तथा आतंकवादको जोखिम समावेश गरिएको छ ।</p>
      </section>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div>
        <p>निमित्त: {{ np(data.companyName || '..................................') }}</p>
        <p>अधिकृत हस्ताक्षर</p>
        <p>नाम: {{ np(data.authorizedName) }}</p>
        <p>पद: {{ np(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>

  <article
    v-if="scheduleTables.length"
    class="sport-insurance-schedule sport-attachment-document engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <section class="sport-attachment-page">
      <section
        v-for="table in scheduleTables"
        :key="table.key"
        class="sport-table-section"
      >
        <h2 class="sport-table-title">{{ np(table.titleNp || table.title) }}</h2>
        <div class="attachment-meta">
          <span>बीमालेख नं</span>
          <strong>{{ toEnglishDigits(data.policyNumber ?? '') }}</strong>
          <span>जारी मिति</span>
          <strong>{{ np(data.issueDate) }}</strong>
        </div>
        <ScheduleDynamicTables
          :tables="[table]"
          language="ne"
          weighted-columns
          schedule-format
          :show-titles="false"
          table-gap="0"
        />
      </section>

      <footer class="attachment-footer">
        <p>निमित्त: {{ np(data.companyName || '..................................') }}</p>
        <p>अधिकृत हस्ताक्षर</p>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import { isRemarksTableColumn } from '@/lib/policyUtils'
import { attachmentLabel } from '@/components/underwriting/templates/data/dynamicAttachmentText'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  scheduleTitle: { type: String, default: 'खेलकुद बीमालेख' },
  protectedPersonsHeading: {
    type: String,
    default: 'यस बीमालेखले संरक्षण गरेका बीमितहरू',
  },
  groupPolicy: { type: Boolean, default: false },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const address = [
      value.house_no,
      value.tole,
      value.ward_no && `वडा नं. ${value.ward_no}`,
      value.local_level_name_np || value.local_level_name || value.municipality_np || value.municipality,
      value.district_name_np || value.district_name || value.district,
      value.province_name_np || value.province_name || value.province,
    ]
      .map(plainValue)
      .filter(Boolean)
      .join(', ')
    if (address) return address

    const optionValue =
      value.value_np ||
      value.label_np ||
      value.nepali_name ||
      value.label ||
      value.name ||
      value.value_en ||
      value.value ||
      ''
    return optionValue === value ? '' : plainValue(optionValue)
  }
  return String(value ?? '').trim()
}
const np = (value) => toNepaliDigits(plainValue(value))

const insurerName = computed(() =>
  np(props.data.companyNameNepali || props.data.companyName || props.data.insurerName || '..................................'),
)

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object], english: Boolean },
  setup(lineProps) {
    return () =>
      h('div', { class: 'info-line' }, [
        h('span', lineProps.label),
        h('i', ':'),
        h(
          'span',
          { class: 'info-value' },
          lineProps.english ? toEnglishDigits(plainValue(lineProps.value)) : np(lineProps.value),
        ),
      ])
  },
})

const rateValue = (value) => {
  if (value === '' || value == null) return ''
  const text = toEnglishDigits(value).trim().replace(/%$/, '').replace(/,/g, '')
  const numericRate = Number(text)
  return Number.isFinite(numericRate) ? np(numericRate.toFixed(2)) : np(value)
}
const percentage = (value) => {
  const displayed = rateValue(value).trim().replace(/%$/, '')
  return displayed ? `${displayed}%` : ''
}
const amountValue = (value) => {
  if (value === '' || value == null) return ''
  const numeric = Number(toEnglishDigits(value).replace(/,/g, ''))
  return Number.isFinite(numeric) ? formatNepaliAmount(numeric) : np(value)
}
const bracketedAmount = (value) => {
  const displayed = amountValue(value).replace(/^[-−]\s*/, '')
  return displayed ? `(${displayed})` : ''
}
const nepaliPremiumLabel = (label) => {
  const text = String(label ?? '').trim()
  if (/^stamp duty$/i.test(text)) return 'थप टिकट दस्तुर रु.'
  if (/^total premium$/i.test(text)) return 'कुल जम्मा रु.'
  const vat = text.match(/^VAT\s+([\d.,]+)\s*%?$/i)
  if (vat) return `थप ${np(vat[1])}% मू. अ. कर. रु.`
  return np(text)
}

const isHidden = (value) => [true, 1, '1', 'true'].includes(value)
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    String(label ?? ''),
  )
const isTotalRow = (label) => /^(?:total(?:\s+premium)?|जम्मा|कुल\s+जम्मा)/i.test(String(label ?? '').trim())
const rawTableValue = (value) => {
  if (Array.isArray(value)) return value.map(rawTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return rawTableValue(
      value.label_np ?? value.label ?? value.nepali_name ?? value.name ?? value.value ?? '',
    )
  }
  return String(value ?? '').trim()
}
const numericTableValue = (value) => {
  const normalized = rawTableValue(value)
    .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
    .replace(/[^0-9.-]/g, '')
  const number = Number(normalized)
  return Number.isFinite(number) ? number : 0
}
const sumInsuredPattern =
  /sum[_\s-]?(insured|assured)|insured[_\s-]?amount|बीमांक|बीमाङ्क|विमांक/i
const dynamicTables = computed(() => {
  const fields = Array.isArray(props.data?.tableFields) ? props.data.tableFields : []
  const rowsByField =
    props.data?.tableRows && typeof props.data.tableRows === 'object'
      ? props.data.tableRows
      : {}

  return fields
    .filter((field) => field?.control === 'table' && field?.value && !isHidden(field.hidden))
    .map((field) => {
      const columns = Array.isArray(field.columns)
        ? field.columns
            .filter((column) => column?.value && !isHidden(column.hidden))
            .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
            .map((column) => {
              const label = attachmentLabel(column, 'en')
              const labelNp = attachmentLabel(column, 'ne')
              const isNomineeMotherName =
                /mother(?:'s)?\s+(?:full\s+)?name|माताको.*नाम/i.test(
                  `${label} ${labelNp} ${column.value}`,
                )
              return {
                ...column,
                key: column.value,
                label,
                labelNp,
                width: isNomineeMotherName ? 'large' : column.width,
                numeric:
                  Boolean(column.numeric) ||
                  String(column.type ?? '').toLowerCase() === 'number' ||
                  String(column.input_type ?? '').toLowerCase() === 'number' ||
                  sumInsuredPattern.test(`${column.value} ${label}`),
              }
            })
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
        title: attachmentLabel(field, 'en'),
        titleNp: attachmentLabel(field, 'ne'),
        columns: [
          { key: '__serial', label: 'S.N.', labelNp: 'क्र. सं.', width: 'small', serial: true },
          ...columns,
        ],
        rows: rows.map((row, index) => ({ ...row, __serial: index + 1 })),
        totalColumn,
        totalKey: totalColumn?.value,
        totalLabel: 'कुल बीमाङ्क रकम',
        total: totalColumn
          ? rows.reduce((sum, row) => sum + numericTableValue(row?.[totalColumn.value]), 0)
          : 0,
      }
    })
    .filter((table) => table.columns.length)
})
const scheduleTables = computed(() => dynamicTables.value.map((table) => ({
  ...table,
  showTotal: Boolean(table.totalKey),
})))

const fallbackPremiumRows = computed(() => [
  { label: 'शुरु बीमाशुल्क', rate: rateValue(props.data.grossPremiumRate || '0.00'), amount: amountValue(props.data.grossPremium) },
  { label: 'प्रत्यक्ष छुट', rate: percentage(props.data.discountRate), amount: bracketedAmount(props.data.discountAmount) },
  { label: 'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य', rate: rateValue(props.data.riotRate || '0.00'), amount: amountValue(props.data.riotPremium) },
  { label: 'जम्मा', rate: '', amount: amountValue(props.data.premiumSubtotal) },
  { label: 'थप टिकट दस्तुर रु.', rate: '', amount: amountValue(props.data.stampDuty) },
  { label: `थप ${rateValue(props.data.vatRate || 13)}% मू. अ. कर. रु.`, rate: '', amount: amountValue(props.data.vatAmount) },
  { label: 'कुल जम्मा रु.', rate: '', amount: amountValue(props.data.totalPremium) },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: percentage(row?.rate),
    amount: amountValue(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above. These rows
// have no group headings, so a row without an amount (e.g. no riot cover) counts as zero.
const premiumRows = computed(() =>
  withoutZeroAmountRows(rawPremiumRows.value, { amountOf: (row) => (row?.amount === '' ? 0 : row?.amount) }),
)
const agentDo = useScheduleAgentDo(() => props.data.agencyCode)
</script>

<style scoped>
.sport-insurance-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 9mm 7mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:500;line-height:1.25}.sport-insurance-schedule h1{margin:0 0 2mm;text-align:center;font-size:14px;font-weight:600}.intro p{margin:0;text-align:justify}.schedule-box{margin-top:2mm;border:2px solid #111}.schedule-box>h2{height:5.5mm;box-sizing:border-box;margin:0;border-bottom:1px solid #111;text-align:center;font-size:12px;font-weight:600}.top-grid,.middle-grid,.holder-premium-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.top-grid{min-height:38mm}.middle-grid{min-height:45mm}.holder-premium-grid{min-height:49mm}.top-grid>section,.middle-grid>section,.holder-premium-grid>section{min-width:0;padding:1mm;border-right:1px solid #111}.top-grid>section:last-child,.middle-grid>section:last-child,.holder-premium-grid>section:last-child{border-right:0}.schedule-box h3{margin:0 0 1mm;font-size:11px;font-weight:600;text-decoration:underline}.multiline{margin:0;white-space:pre-line;overflow-wrap:anywhere}.info-line{display:grid;grid-template-columns:39mm 3mm 1fr;min-height:5mm;align-items:start;padding: 1mm 0;}.info-line i{font-style:normal}.info-value{font-weight:600;overflow-wrap:anywhere}.policy-meta .info-line,.coverage-meta>.info-line{grid-template-columns:27mm 3mm 1fr}.period-row{display:grid;grid-template-columns:27mm 1fr;min-height:7mm;margin:1mm -1mm 0;padding:1mm;border-top:1px solid #111;border-bottom:1px solid #111}.period-row strong{font-weight:600}.receipt-row{display:grid;grid-template-columns:50% 50%;margin:0 -1mm -1mm;border-top:1px solid #111;border-bottom: 1px solid #111;}.receipt-row>.info-line{padding:1mm;border-right:1px solid #111;grid-template-columns:18mm 3mm 1fr}.receipt-row>.info-line:last-child{border-right:0;grid-template-columns:31mm 3mm 1fr}.agent-block{margin:10mm -1mm -1mm;padding:1mm;border-top:1px solid #111}.premium-block h3{text-align:center;text-decoration:none}.premium-row{display:grid;grid-template-columns:1fr 13mm 25mm;min-height:5.5mm;align-items:center}.premium-row span:nth-child(n+2){text-align:right;font-weight:600}.premium-row:last-child{font-weight:600;text-decoration:underline}.clause{min-height:13mm;padding:1mm;border-bottom:1px solid #111}.clause h3,.clause p,.coverage-description p{margin:0}.coverage-description{min-height:38mm;padding:2mm 1mm}.coverage-description p{margin-bottom:4mm}.sport-insurance-schedule>footer{display:grid;grid-template-columns:68% 32%;min-height:34mm;padding:3mm 4mm}.sport-insurance-schedule>footer p{margin:0 0 2mm}.qr-placeholder{width:29mm;height:29mm}.sport-attachment-page{width:210mm;min-height:297mm;box-sizing:border-box;margin-left:-9mm;padding:8mm 9mm 10mm}.sport-table-section+ .sport-table-section{margin-top:5mm}.sport-table-section h2{margin:0;text-align:center;font-size:14px;font-weight:600}.attachment-meta{display:grid;grid-template-columns:25mm 1fr 24mm 1fr;min-height:6mm;align-items:center;border-bottom:1.5px solid #111}.attachment-meta strong{font-weight:600}.sport-table-section table{width:100%;border-collapse:collapse;table-layout:fixed}.sport-table-section th,.sport-table-section td{height:6mm;padding:.5mm 1mm;border:1px solid #111;vertical-align:middle;overflow-wrap:anywhere;font-weight:600}.sport-table-section thead th{text-align:left}.sport-table-section .serial-column{width:8%;text-align:center}.sport-table-section .amount-column,.sport-table-section tfoot th{text-align:right}.attachment-footer{width:40%;margin-left:auto;padding-top:2mm}.attachment-footer p{margin:0}.attachment-footer p+ p{margin-top:13mm}@media print{.sport-insurance-schedule{break-after:auto;page-break-after:auto}.sport-attachment-document{break-before:page;page-break-before:always}}/* Print: a 297mm min-height plus the schedule padding overflows A4 and pushes the signatory onto an extra page. */
.sport-table-section td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.sport-insurance-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.sport-insurance-schedule .schedule-box {
  border-width: 1px;
}
.sport-insurance-schedule .info-line > span:first-child,
.sport-insurance-schedule .period-row strong,
.sport-insurance-schedule .premium-heading strong,
.sport-insurance-schedule .premium-row span:first-child,
.sport-insurance-schedule .premium-row span:nth-child(2) {
  font-weight: 600;
}
.sport-insurance-schedule .info-value,
.sport-insurance-schedule .premium-row span:nth-child(3),
.sport-insurance-schedule .sport-table-section td {
  font-weight: 400;
}
.sport-insurance-schedule .premium-row.tax,
.sport-insurance-schedule .premium-row.total {
  font-weight: 600;
}
.sport-insurance-schedule .premium-row.tax span:nth-child(3),
.sport-insurance-schedule .premium-row.total span:nth-child(3) {
  font-weight: 600;
}
.sport-insurance-schedule .attachment-meta {
  border-bottom-width: 1px;
}
.sport-insurance-schedule .sport-table-title {
  margin: 0 0 2mm;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
}
.sport-insurance-schedule .sport-attachment-page {
  width: 100%;
  min-height: 0;
  margin-left: 0;
  padding: 4mm;
}
.sport-attachment-document {
  width: 210mm;
  max-width: none;
  min-height: 297mm;
  padding: 0;
}
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-tables) {
  margin: 0;
}
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-table h3),
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-table th) {
  font-weight: 600;
}
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-table td) {
  font-weight: 400;
}
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-table .amount) {
  text-align: right;
}
.sport-insurance-schedule .sport-attachment-page :deep(.dynamic-table .remarks) {
  white-space: pre-wrap;
}
@media print {
  .sport-insurance-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .sport-insurance-schedule .schedule-box,
  .sport-insurance-schedule .top-grid,
  .sport-insurance-schedule .middle-grid,
  .sport-insurance-schedule .holder-premium-grid,
  .sport-insurance-schedule .coverage-description,
  .sport-insurance-schedule > footer {
    min-height: 0;
  }
  .sport-attachment-document {
    break-before: page !important;
    page-break-before: always !important;
  }
  .sport-attachment-document .sport-attachment-page {
    min-height: 0;
    break-before: auto !important;
    page-break-before: auto !important;
  }
}
</style>
