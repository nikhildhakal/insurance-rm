<template>
  <article class="health-micro-schedule-en engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <h1>Hospitalisation and Domiciliary Treatment Benefit Policy</h1>

    <section class="policy-details">
      <div class="insured-summary">
        <div class="insured-name">
          <span>Insured :</span>
          <p v-if="display(data.bankFinance)">{{ display(data.bankFinance) }}</p>
          <p v-if="address(data.bankFinanceAddress)">{{ address(data.bankFinanceAddress) }}</p>
          <p>{{ display(data.insuredName) }}</p>
          <p v-if="address(data.insuredAddress)">{{ address(data.insuredAddress) }}</p>
          <p v-if="display(data.careOfName || data.careOf)">C/O: {{ display(data.careOfName || data.careOf) }}</p>
          <p v-if="address(data.careOfAddress)">{{ address(data.careOfAddress) }}</p>
        </div>
        <div class="premium-summary">
          <div
            v-for="(row, index) in premiumDisplayRows"
            :key="`${row.label}-${index}`"
            class="premium-row"
            :class="{
              'tax-row': isTaxRow(row.label),
              'premium-total': row.total || index === premiumDisplayRows.length - 1,
            }"
          >
            <span>{{ display(row.label) }}</span>
            <span>{{ display(row.rate) }}</span>
            <strong>{{ display(row.amount) }}</strong>
          </div>
        </div>
      </div>

      <div class="policy-meta">
        <InfoLine label="Policy No." :value="data.policyNumber" />
        <InfoLine label="Agent / D.O." :value="agentDo" />
        <InfoLine label="Place of Issue" :value="data.issuePlace" />
        <InfoLine label="Date of Issue" :value="data.issueDate" />
        <InfoLine label="Time of Issue" :value="data.issueTime" />
        <InfoLine label="(a) Sum Insured Rs." :value="data.totalSumInsured" />
        <InfoLine label="Period of Insurance" :value="policyPeriod" />
        <InfoLine label="Rate" :value="data.perPersonFamilyPremium" />
        <InfoLine label="Up to" :value="data.riskCoverage || data.insuranceCoverage" />
      </div>
    </section>

    <section class="insured-members">
      <div class="member-summary">
        <InfoLine label="Insurance Coverage" :value="data.insuranceCoverage" />
        <InfoLine label="Risk Coverage" :value="data.riskCoverage" />
        <InfoLine label="Total Number of Families" :value="data.totalNumberOfFamilies" />
        <InfoLine label="Total Medical Limit Rs." :value="data.totalMedicalLimit" />
        <InfoLine label="Total Critical Illness Limit Rs." :value="data.totalCriticalIllnessLimit" />
        <InfoLine label="Total Sum Insured Rs." :value="data.totalSumInsured" />
      </div>
      <ScheduleDynamicTables
        v-if="memberDisplayRows.length"
        :tables="[memberTable]"
        language="en"
        weighted-columns
        schedule-format
        :show-titles="false"
        table-gap="0"
      />
    </section>

    <footer>
      <p class="disclaimer">
        Claims for any epidemic disease, or for any medical treatment other than the benefits stated in the policy benefit table, are not covered under this policy.
      </p>
      <section class="signature">
        <p>For : {{ display(data.companyName || data.insurerName) }}</p>
        <p>Authorised Signatory</p>
        <p>Name : {{ display(data.authorizedName) }}</p>
        <p>Designation : {{ display(data.authorizedDesignation) }}</p>
      </section>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { computed, defineComponent, h } from 'vue'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { toEnglishDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.insuredAddress,
  props.data.bankFinanceAddress,
  props.data.careOfAddress,
])

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(value.label_en ?? value.name_en ?? value.value_en ?? value.label ?? value.name ?? value.value ?? '')
  }
  return String(value ?? '').trim()
}
const display = plainValue
const address = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))
const cellValue = (row, pattern) => {
  const column = (Array.isArray(props.data.memberColumns) ? props.data.memberColumns : []).find((item) =>
    pattern.test(
      [item?.label_en, item?.label, item?.label_np, item?.value]
        .filter(Boolean)
        .map(String)
        .join(' '),
    ),
  )
  return column ? row?.[column.value] : ''
}
const memberDisplayRows = computed(() =>
  (Array.isArray(props.data.memberRows) ? props.data.memberRows : []).map((row) => ({
    code: cellValue(row, /^code$/i),
    main: cellValue(row, /name of main person/i),
    mainAge: cellValue(row, /main person age/i),
    designation: cellValue(row, /^designation$/i),
    spouse: cellValue(row, /^spouse name$/i),
    spouseAge: cellValue(row, /^spouse age$/i),
    child1: cellValue(row, /^child_1 name$/i),
    child1Age: cellValue(row, /^child_1 age$/i),
    child2: cellValue(row, /^child_2 name$/i),
    child2Age: cellValue(row, /^child_2 age$/i),
    parent1: cellValue(row, /^parent_1 name$/i),
    parent1Age: cellValue(row, /^parent_1 age$/i),
    parent2: cellValue(row, /^parent_2 name$/i),
    parent2Age: cellValue(row, /^parent_2 age$/i),
    medicalLimit: cellValue(row, /^medical limit$/i),
    criticalLimit: cellValue(row, /^critical illness limit$/i),
    totalLimit: cellValue(row, /^total suminsured limit$/i),
  })),
)
const person = (name, age) => [display(name), age !== '' && age !== null && age !== undefined ? `(${display(age)})` : ''].filter(Boolean).join(' ')
const memberTable = computed(() => ({
  key: 'insured-members',
  columns: [
    { key: 'code', label: 'Code', width: 'small' },
    { key: 'main', label: 'Main Insured / Age', width: 'large' },
    { key: 'spouse', label: 'Spouse', width: 'medium' },
    { key: 'children', label: 'Children', width: 'medium' },
    { key: 'parents', label: 'Parents', width: 'medium' },
    { key: 'designation', label: 'Designation', width: 'medium' },
    { key: 'medicalLimit', label: 'Medical Limit', width: 'medium', numeric: true },
    { key: 'criticalLimit', label: 'Critical Illness Limit', width: 'medium', numeric: true },
    { key: 'totalLimit', label: 'Total Limit', width: 'medium', numeric: true },
  ],
  rows: memberDisplayRows.value.map((row) => ({
    ...row,
    main: person(row.main, row.mainAge),
    spouse: person(row.spouse, row.spouseAge),
    children: [person(row.child1, row.child1Age), person(row.child2, row.child2Age)].filter(Boolean).join(', '),
    parents: [person(row.parent1, row.parent1Age), person(row.parent2, row.parent2Age)].filter(Boolean).join(', '),
  })),
}))
const isTaxRow = (label) => /stamp\s*duty|\bvat\b|value\s*added\s*tax/i.test(display(label))
const premiumDisplayRows = computed(() => {
  const calculatedRows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (calculatedRows.length) {
    return calculatedRows.map((row, index) => ({
      ...row,
      label: index === calculatedRows.length - 1 ? 'Total Premium Rs.' : row.label,
      total: row.total || index === calculatedRows.length - 1,
    }))
  }
  return [
    { label: 'Basic Premium', rate: props.data.perPersonFamilyPremium, amount: props.data.grossPremium },
    { label: 'Add: Stamp Duty Rs.', amount: props.data.stampDuty },
    { label: `Add: ${display(props.data.vatRate || 13)}% VAT Rs.`, amount: props.data.vatAmount },
    {
      label: 'Total Premium Rs.',
      amount: props.data.totalPremium || props.data.totalPayablePremium,
      total: true,
    },
  ]
})
const agentDisplay = computed(() =>
  display(props.data.agentDo) ||
  [
    props.data.agencyName || props.data.agentName,
    props.data.agentLicenseNumber || props.data.agencyCode,
    props.data.developmentOfficerCode || props.data.doCode,
  ].map(display).filter(Boolean).join(' / '),
)
const policyPeriod = computed(() => [props.data.periodFrom, props.data.periodTo].map(display).filter(Boolean).join(' - '))

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object, Array] },
  setup(lineProps) {
    return () => h('div', { class: 'info-line' }, [
      h('span', { class: 'field-label' }, lineProps.label),
      h('i', ':'),
      h('span', { class: 'info-value' }, display(lineProps.value)),
    ])
  },
})
const agentDo = useScheduleAgentDo(() => agentDisplay.value)
</script>

<style scoped>
.health-micro-schedule-en{width:210mm;min-height:297mm;box-sizing:border-box;padding:7mm 9mm 8mm;background:#fff;color:#111;font-family:Arial,sans-serif;font-size:11px;font-weight:500;line-height:1.2}.health-micro-schedule-en h1{margin:0 0 7mm;text-align:center;font-size:12px;font-weight:600}.policy-details{display:grid;grid-template-columns:44% 56%;min-height:82mm;border:1.2px solid #111}.insured-summary{display:grid;grid-template-rows:1.45fr 1fr;border-right:1px solid #111;min-width:0}.insured-name{padding:2mm;border-bottom:1px solid #111;min-height:42mm}.insured-name p{margin:1.5mm 0 0}.premium-summary{padding:1.5mm}.premium-row{display:grid;grid-template-columns:1fr 20mm 31mm;gap:1mm;min-height:6mm;align-items:center}.premium-row>span:last-of-type,.premium-row strong{text-align:right}.premium-row strong{font-weight:600}.premium-total{font-weight:600}.policy-meta{padding:1.5mm 2mm}.info-line{display:grid;grid-template-columns:38% 3mm minmax(0,1fr);min-height:7mm;align-items:start}.info-line i{font-style:normal;text-align:center}.info-value{min-width:0;overflow-wrap:anywhere}.insured-members{min-height:133mm;border:1.2px solid #111;border-top:0;padding:2mm;box-sizing:border-box}.member-summary{display:grid;grid-template-columns:1fr 1fr;column-gap:5mm;margin-bottom:2mm}.members-table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:8px}.members-table th,.members-table td{border:1px solid #444;padding:.8mm;vertical-align:top;overflow-wrap:anywhere}.members-table th{font-weight:600;text-align:center}.health-micro-schedule-en footer{display:grid;grid-template-columns:1fr 75mm;gap:5mm;padding-top:3mm;font-size:10px;line-height:1.25}.health-micro-schedule-en footer p{margin:0 0 2mm}.disclaimer{font-weight:400}.signature{font-weight:400}.signature p:first-child{font-size:11px}.signature p:nth-child(2){margin:5mm 0 2mm}@media print{.health-micro-schedule-en{break-after:auto;page-break-after:auto}}
.health-micro-schedule-en{padding:13mm 12mm 14mm;font-size:13px;line-height:1.18}.health-micro-schedule-en h1{font-size:16px}.premium-row{min-height:5.5mm}.info-line{min-height:5.5mm;line-height:1.12}.members-table{font-size:10px}.health-micro-schedule-en footer{font-size:11px}@media print{.health-micro-schedule-en{font-size:12px}}
.health-micro-schedule-en{width:100%;max-width:900px;min-height:297mm;margin:0 auto;padding:8px 12px;font-weight:400}
.health-micro-schedule-en h1,.health-micro-schedule-en .insured-name>span,.health-micro-schedule-en .premium-row>span:first-child,.health-micro-schedule-en .premium-head,.health-micro-schedule-en .premium-total,.health-micro-schedule-en .info-line>span:first-child,.health-micro-schedule-en .members-table th{font-weight:600}
.health-micro-schedule-en .info-value,.health-micro-schedule-en .premium-row>span:not(:first-child),.health-micro-schedule-en .premium-row>strong,.health-micro-schedule-en .members-table td{font-weight:400}
.health-micro-schedule-en .premium-row.tax-row,.health-micro-schedule-en .premium-row.tax-row>span,.health-micro-schedule-en .premium-row.tax-row>strong{font-weight:600}
.health-micro-schedule-en .policy-details,.health-micro-schedule-en .insured-members{border-width:1px}
@media print{.health-micro-schedule-en{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.health-micro-schedule-en .policy-details,.health-micro-schedule-en .insured-members{min-height:0}.health-micro-schedule-en footer{padding-top:2mm}}
.health-micro-schedule-en h1 {
  margin-bottom: 2mm;
}
.health-micro-schedule-en .policy-details,
.health-micro-schedule-en .insured-members {
  min-height: 0;
}
.health-micro-schedule-en .insured-summary {
  grid-template-rows: minmax(0, auto) auto;
}
.health-micro-schedule-en .insured-name {
  min-height: 0;
}
.health-micro-schedule-en .policy-meta .field-label {
  font-weight: 600;
}
.health-micro-schedule-en .insured-members {
  padding: 0;
}
.health-micro-schedule-en .member-summary {
  padding: 2mm;
  margin-bottom: 0;
}
.health-micro-schedule-en :deep(.insured-members .dynamic-tables) {
  margin: 0;
}
.health-micro-schedule-en :deep(.insured-members .dynamic-table),
.health-micro-schedule-en :deep(.insured-members .dynamic-table table) {
  break-inside: avoid;
  page-break-inside: avoid;
}
@media print {
  .health-micro-schedule-en :deep(.insured-members .dynamic-table),
  .health-micro-schedule-en :deep(.insured-members .dynamic-table table) {
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }
}
</style>
