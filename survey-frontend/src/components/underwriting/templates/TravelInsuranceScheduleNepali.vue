<template>
  <article class="travel-insurance-schedule-ne watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>यात्रा बीमालेख तालिका</h1>

    <section class="schedule-frame">
      <div class="main-grid">
        <section class="insured-panel">
          <div class="insured-heading">
            <strong>बीमितको नाम र ठेगाना</strong><strong>जन्म मिति</strong>
          </div>
          <div class="insured-main">
            <div>
              <p v-if="np(data.bankFinance)">{{ np(data.bankFinance) }}</p>
              <p v-if="address(data.bankFinanceAddress)">{{ address(data.bankFinanceAddress) }}</p>
              <p>{{ np(data.insuredName) }}</p>
              <p v-if="addressText">{{ addressText }}</p>
              <p v-if="np(data.careOfName || data.careOf)">C/O: {{ np(data.careOfName || data.careOf) }}</p>
              <p v-if="address(data.careOfAddress)">{{ address(data.careOfAddress) }}</p>
            </div>
            <p>{{ np(data.dateOfBirth) }}</p>
          </div>
          <div class="identity-lines">
            <InfoLine label="राहदानी नं." :value="data.passportNumber" />
            <InfoLine label="फोन नं." :value="data.phoneNumber" />
          </div>
          <div class="travel-details">
            <InfoLine label="योजना" :value="data.plan" />
            <InfoLine label="प्याकेज" :value="data.package" />
            <InfoLine label="क्षेत्र" :value="data.area" />
            <InfoLine label="देश" :value="data.country" />
          </div>
        </section>

        <section class="policy-panel">
          <InfoLine label="बीमालेख नं." :value="data.policyNumber" english />
          <InfoLine label="अभिकर्ता / वि. अ." :value="agentDo" />
          <InfoLine label="जारी भएको स्थान" :value="data.issuePlace" />
          <InfoLine label="जारी मिति" :value="data.issueDate" />
          <InfoLine label="जारी समय" :value="data.issueTime" />
          <InfoLine label="बिल नं." :value="data.billNumber" />
          <section class="period-block">
            <h2>बीमा अवधि</h2>
            <InfoLine label="देखि" :value="data.periodFrom" />
            <InfoLine label="सम्म" :value="data.periodTo" />
            <InfoLine label="दिन संख्या" :value="data.numberOfDays" />
          </section>
          <section class="premium-block">
            <h2>बीमाशुल्क (प्रति व्यक्ति/परिवार)</h2>
            <div class="premium-row"><span>बीमाशुल्क</span><span>{{ np(data.foreignCurrency) }}</span><strong>{{ money(data.foreignPremium) }}</strong></div>
            <div class="premium-row"><span>विनिमय दर</span><span></span><strong>{{ money(data.exchangeRate) }}</strong></div>
            <div class="premium-row premium-main"><span>बीमाशुल्क</span><span>रु</span><strong>{{ money(premiumAmount) }}</strong></div>
            <div class="premium-row tax-row"><span>टिकट दस्तुर</span><span>रु</span><strong>{{ money(data.stampDuty) }}</strong></div>
            <div class="premium-row tax-row"><span>मूल्य अभिवृद्धि कर</span><span>रु</span><strong>{{ money(data.vatAmount) }}</strong></div>
            <div class="premium-row total-row"><span>कुल बीमाशुल्क</span><span>रु</span><strong>{{ money(data.totalPremium) }}</strong></div>
          </section>
        </section>
      </div>

      <section v-if="coverTables.length" class="cover-table-section">
        <ScheduleDynamicTables :tables="coverTables" language="ne" weighted-columns schedule-format table-gap="0" />
      </section>
      <section v-else class="empty-cover-table"><h2>रक्षावरणको तालिका</h2></section>
      <p class="coverage-note">{{ np(data.coverageNote) }}</p>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>निमित्त</em><strong>{{ np(data.companyName) || '........................' }}</strong></p>
        <p>अधिकृत हस्ताक्षर</p>
        <p>नाम थर: {{ np(data.authorizedName) }}</p>
        <p>पद: {{ np(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { computed, defineComponent, h } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(
      value.label_np ?? value.nepali_name ?? value.label ?? value.name ?? value.value ?? '',
    )
  }
  return String(value ?? '').trim()
}
const np = (value) => toNepaliDigits(plainValue(value))
const money = (value) => {
  const text = plainValue(value)
  if (!text) return ''
  const normalized = toEnglishDigits(text).replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : np(text)
}

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object, Array], english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-line' }, [
        h('span', rowProps.label),
        h('i', ':'),
        h('strong', rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
      ])
  },
})

const address = (value) => toNepaliDigits(formatFieldValue('address', value, { language: 'ne' }))
const addressText = computed(() => address(props.data.insuredAddress))
const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(np).join(' / '),
)
const premiumAmount = computed(
  () => props.data.premiumPerPerson || props.data.premiumAfterDiscount || props.data.grossPremium,
)

const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const label = (item) => String(item?.label_np || item?.label || item?.value || '').trim()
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
          numeric: column?.type === 'number' || column?.numeric || /sum.*insured|maximum.*insured|excess|बीमाङ्क|अधिक/i.test(`${column.value} ${label(column)}`),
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
      title: 'रक्षावरणको तालिका',
      columns: [
        { key: 'section', label: 'खण्ड', width: 'small' },
        { key: 'benefit', label: 'सुविधा / जोखिम', width: 'large' },
        { key: 'maxSumInsured', label: 'अधिकतम बीमाङ्क', width: 'medium', numeric: true },
        { key: 'excess', label: 'अधिक', width: 'medium', numeric: true },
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
.travel-insurance-schedule-ne{width:100%;max-width:900px;min-height:297mm;box-sizing:border-box;margin:0 auto;padding:0;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:11.5px;font-weight:400;line-height:1.25}
.travel-insurance-schedule-ne>h1{margin:0 0 2mm;text-align:center;font-size:15px;font-weight:600;line-height:1.2}
.travel-insurance-schedule-ne .schedule-frame{box-sizing:border-box;border:1px solid #111}
.travel-insurance-schedule-ne .main-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}
.travel-insurance-schedule-ne .main-grid>section{min-width:0;border-right:1px solid #111}
.travel-insurance-schedule-ne .main-grid>section:last-child{border-right:0}
.travel-insurance-schedule-ne .insured-heading,.travel-insurance-schedule-ne .insured-main{display:grid;grid-template-columns:74% 26%;padding:1mm}
.travel-insurance-schedule-ne .insured-heading{font-weight:600}
.travel-insurance-schedule-ne .insured-main p{margin:0 0 1mm;overflow-wrap:anywhere}
.travel-insurance-schedule-ne .identity-lines{padding:1mm}
.travel-insurance-schedule-ne .identity-lines .info-line{border:0}
.travel-insurance-schedule-ne .travel-details{padding:1mm;border-top:1px solid #111}
.travel-insurance-schedule-ne .info-line{display:grid;grid-template-columns:minmax(25mm,36%) 3mm minmax(0,1fr);min-height:5mm;margin:0;padding:0 1mm;align-items:center}
.travel-insurance-schedule-ne .info-line i{font-style:normal;text-align:center}
.travel-insurance-schedule-ne .info-line>span{font-weight:600}
.travel-insurance-schedule-ne .info-line strong{min-width:0;font-weight:400;overflow-wrap:anywhere}
.travel-insurance-schedule-ne .period-block{margin-top:2mm;padding-top:1mm;border-top:1px solid #777;border-bottom:1px solid #777}
.travel-insurance-schedule-ne .period-block h2,.travel-insurance-schedule-ne .premium-block h2{margin:0 0 1mm;padding:0 1mm;font-size:10.5px;font-weight:600;text-decoration:underline}
.travel-insurance-schedule-ne .premium-block{padding:1mm}
.travel-insurance-schedule-ne .premium-row{display:grid;grid-template-columns:minmax(0,1fr) 12mm 25mm;min-height:6mm;align-items:center;gap:1mm}
.travel-insurance-schedule-ne .premium-row>span:first-child{font-weight:600}
.travel-insurance-schedule-ne .premium-row>span:nth-child(2){text-align:center}
.travel-insurance-schedule-ne .premium-row strong{font-weight:400;text-align:right;overflow-wrap:anywhere}
.travel-insurance-schedule-ne .premium-row.tax-row,.travel-insurance-schedule-ne .premium-row.tax-row>*,.travel-insurance-schedule-ne .premium-row.total-row,.travel-insurance-schedule-ne .premium-row.total-row>*{font-weight:600}
.travel-insurance-schedule-ne .cover-table-section{margin:0}
.travel-insurance-schedule-ne .empty-cover-table h2{margin:0;padding:1mm;text-align:center;font-size:10.5px;font-weight:600}
.travel-insurance-schedule-ne .coverage-note{min-height:15mm;margin:0;padding:4mm 1mm;border-top:1px solid #111}
.travel-insurance-schedule-ne>footer{display:grid;grid-template-columns:68% 32%;min-height:30mm;padding:3mm 4mm}
.travel-insurance-schedule-ne .qr-placeholder{width:29mm;height:29mm}
.travel-insurance-schedule-ne .signature p{display:flex;justify-content:space-between;gap:3mm;margin:0 0 7mm}
.travel-insurance-schedule-ne .signature strong{font-weight:600}
.travel-insurance-schedule-ne :deep(.dynamic-tables){margin:0}
.travel-insurance-schedule-ne :deep(.dynamic-table),.travel-insurance-schedule-ne :deep(.dynamic-table table){break-inside:avoid;page-break-inside:avoid}
.travel-insurance-schedule-ne :deep(.dynamic-table h3),.travel-insurance-schedule-ne :deep(.dynamic-table th){font-weight:600}
.travel-insurance-schedule-ne :deep(.dynamic-table h3),.travel-insurance-schedule-ne :deep(.dynamic-table th:first-child),.travel-insurance-schedule-ne :deep(.dynamic-table td:first-child){border-left:0}
.travel-insurance-schedule-ne :deep(.dynamic-table h3),.travel-insurance-schedule-ne :deep(.dynamic-table th:last-child),.travel-insurance-schedule-ne :deep(.dynamic-table td:last-child){border-right:0}
@media print{.travel-insurance-schedule-ne{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.travel-insurance-schedule-ne :deep(.dynamic-table),.travel-insurance-schedule-ne :deep(.dynamic-table table){break-inside:avoid!important;page-break-inside:avoid!important}}
</style>
