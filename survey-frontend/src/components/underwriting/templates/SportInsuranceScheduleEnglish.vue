<template>
  <article
    class="sport-insurance-schedule-en engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>{{ scheduleTitle }}</h1>
    <section class="intro">
      <p>
        Taking the proposal and declaration stated in the Schedule as the basis of this contract,
        {{ insurerName }} (hereinafter called the
        Insurer) has received them, and the premium has also been received as stated in this
        Schedule;
      </p>
      <p>
        In return for the premium paid as per the Schedule, upon the occurrence of the accident for
        which payment is stated to be made, and upon the legal entitlement of the person entitled to
        payment being established, the Insurer shall, subject to this contract, pay the amounts under
        this policy at its own office.
      </p>
      <p>
        The Schedule, Table of Benefits, definitions, exclusions, conditions and list of insured
        persons of this policy shall be deemed an integral part of this contract.
      </p>
    </section>

    <section class="schedule-box">
      <div class="top-grid">
        <section>
          <h3>{{ protectedPersonsHeading }}</h3>
          <p class="multiline">{{ display(data.protectedPersonsDescription) }}</p>
        </section>
        <section class="policy-meta">
          <InfoLine label="Date of Proposal" :value="data.proposalDate" />
          <h3>Of the Policy:</h3>
          <InfoLine label="1. Policy No." :value="data.policyNumber" />
          <InfoLine label="2. Place of Issue" :value="data.issuePlace" />
          <InfoLine label="3. Date of Issue" :value="data.issueDate" />
          <InfoLine label="4. Time of Issue" :value="data.issueTime" />
        </section>
      </div>

      <div class="middle-grid">
        <section>
          <h3>Of the Proposer, proposing the insurance on behalf of the Policy Holder:</h3>
          <InfoLine label="1. Full Name" :value="data.proposerName" />
          <InfoLine label="2. Address" :value="addressText(data.proposerAddress)" />
          <InfoLine label="3. Occupation" :value="data.proposerOccupation" />
        </section>
        <section class="coverage-meta">
          <InfoLine label="Sum Insured Rs." :value="data.totalSumInsured" />
          <InfoLine label="In Words" :value="data.sumInsuredInWords" />
          <div class="period-row">
            <strong>Period of Insurance</strong>
            <span>From {{ display(data.periodFrom) }} to {{ display(data.periodTo) }}</span>
          </div>
          <InfoLine label="Bill No." :value="data.billNumber" />
          <div class="receipt-row">
            <InfoLine label="Receipt No." :value="data.receiptNumber" />
            <InfoLine label="Receipt Issued Time" :value="data.receiptIssuedTime" />
          </div>
        </section>
      </div>

      <div class="holder-premium-grid">
        <section class="holder-section">
          <h3>Of the Policy Holder (Organisation)</h3>
          <InfoLine label="1. Name" :value="data.policyHolderName" />
          <InfoLine label="2. Address" :value="addressText(data.policyHolderAddress)" />
          <div class="agent-block">
            <InfoLine label="Agent / D.O." :value="agentDo" />
          </div>
        </section>
        <section class="premium-block">
          <h3>Premium Calculation</h3>
          <div
            v-for="row in premiumRows"
            :key="row.label"
            class="premium-row"
            :class="{ tax: isTaxRow(row.label), total: isTotalRow(row.label) }"
          >
            <span>{{ display(row.label) }}</span><span>{{ row.rate }}</span><span>{{ row.amount }}</span>
          </div>
        </section>
      </div>

      <section class="clause">
        <h3>Person entitled to payment:</h3>
        <p>
          If living, the Insured personally; failing that, the person nominated by the Insured;
          failing that, the dependants of the Insured in accordance with Section 38 of the Insurance
          Act, 2079, shall receive payment under this policy.
        </p>
      </section>
      <section class="clause">
        <h3>Circumstances in which payment is made:</h3>
        <p>
          For physical injury sustained by the Insured solely and directly as a result of an accident
          defined in this policy during the period this policy remains in force, the Insurer shall pay
          the amount stated in the Table of Benefits of this policy.
        </p>
      </section>
      <section class="coverage-description">
        <p v-if="data.coverageDescription">{{ display(data.coverageDescription) }}</p>
        <p v-else-if="groupPolicy">
          Group accident risk insurance of the employees and workers as per the attached list.
        </p>
        <template v-if="groupPolicy">
          <p>
            Risk shall not be borne for unnamed workers used in excess of the insured number, and for
            them only incidents occurring within duty hours shall be covered.
          </p>
          <p>
            The attendance record of every employee must be kept up to date and submitted to the
            Company at the time of a claim.
          </p>
        </template>
        <p>The risk of riot and strike, malicious acts and terrorism is included in this policy.</p>
      </section>
    </section>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div>
        <p>For: {{ display(data.companyName || '..................................') }}</p>
        <p>Authorised Signatory</p>
        <p>Name: {{ display(data.authorizedName) }}</p>
        <p>Designation: {{ display(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>

  <article
    v-if="scheduleTables.length"
    class="sport-insurance-schedule-en sport-attachment-document engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <section class="sport-attachment-page">
      <section
        v-for="table in scheduleTables"
        :key="table.key"
        class="sport-table-section"
      >
        <h2 class="sport-table-title">{{ table.title }}</h2>
        <div class="attachment-meta">
          <span>Policy No.</span>
          <strong>{{ display(data.policyNumber) }}</strong>
          <span>Date of Issue</span>
          <strong>{{ display(data.issueDate) }}</strong>
        </div>
        <ScheduleDynamicTables
          :tables="[table]"
          language="en"
          weighted-columns
          schedule-format
          :show-titles="false"
          table-gap="0"
        />
      </section>

      <footer class="attachment-footer">
        <p>For: {{ display(data.companyName || '..................................') }}</p>
        <p>Authorised Signatory</p>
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
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import { isRemarksTableColumn } from '@/lib/policyUtils'
import { useEnglishAddressFormatter } from '@/composables/useEnglishAddressFormatter'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import {
  attachmentLabel,
  attachmentRawValue,
} from '@/components/underwriting/templates/data/dynamicAttachmentText'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  scheduleTitle: { type: String, default: 'Sport Insurance Policy' },
  protectedPersonsHeading: {
    type: String,
    default: 'Insured Persons Covered under this Policy',
  },
  groupPolicy: { type: Boolean, default: false },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const { addressLookups } = useEnglishAddressFormatter(() => [
  props.data.proposerAddress,
  props.data.policyHolderAddress,
  props.data.insuredAddress,
])
// Address from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const addressText = (value) =>
  toEnglishDigits(formatFieldValue('address', value, { language: 'en', lookups: addressLookups.value }))

const display = (value) => {
  if (Array.isArray(value)) {
    return value.map(display).filter(Boolean).join(', ')
  }
  if (value && typeof value === 'object') {
    const selected =
      value.label_en ||
      value.name_en ||
      value.label ||
      value.name ||
      value.value_en ||
      value.value ||
      value.label_np ||
      value.nepali_name ||
      ''
    return selected === value ? '' : display(selected)
  }
  return toEnglishDigits(value == null ? '' : String(value))
}

const insurerName = computed(() =>
  display(props.data.companyName || props.data.insurerName || '..................................'),
)

const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object] },
  setup(lineProps) {
    return () =>
      h('div', { class: 'info-line' }, [
        h('span', lineProps.label),
        h('i', ':'),
        h('span', { class: 'info-value' }, display(lineProps.value)),
      ])
  },
})

const groupedAmount = (value) => {
  const numeric = Number(display(value).replace(/,/g, ''))
  return Number.isFinite(numeric)
    ? numeric.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : display(value)
}
const rateValue = (value) => {
  if (value === '' || value == null) return ''
  const text = display(value).trim().replace(/%$/, '').replace(/,/g, '')
  const numericRate = Number(text)
  return Number.isFinite(numericRate) ? numericRate.toFixed(2) : display(value)
}
const percentage = (value) => {
  const displayed = rateValue(value).trim().replace(/%$/, '')
  return displayed ? `${displayed}%` : ''
}
const amountValue = (value) => {
  if (value === '' || value == null) return ''
  return groupedAmount(value)
}
const bracketedAmount = (value) => {
  const displayed = amountValue(value).replace(/^[-\u2212]\s*/, '')
  return displayed ? `(${displayed})` : ''
}

const isHidden = (value) => [true, 1, '1', 'true'].includes(value)
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    String(label ?? ''),
  )
const isTotalRow = (label) => /^(?:total(?:\s+premium)?|जम्मा|कुल\s+जम्मा)/i.test(String(label ?? '').trim())
const rawTableValue = (value) => toEnglishDigits(attachmentRawValue(value, 'en'))
const numericTableValue = (value) => {
  const number = Number(rawTableValue(value).replace(/[^0-9.-]/g, ''))
  return Number.isFinite(number) ? number : 0
}
// The sum-insured column is found by its key and by either language's label.
const sumInsuredPattern =
  /sum[_\s-]?(insured|assured)|insured[_\s-]?amount|\u092C\u0940\u092E\u093E\u0902\u0915|\u092C\u0940\u092E\u093E\u0919\u094D\u0915|\u0935\u093F\u092E\u093E\u0902\u0915/i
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
          sumInsuredPattern.test(`${column.value} ${column.label} ${column.label_np || ''}`),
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
        totalLabel: 'Total Sum Insured',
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
  { label: 'Gross Premium', rate: rateValue(props.data.grossPremiumRate || '0.00'), amount: amountValue(props.data.grossPremium) },
  { label: 'Direct Discount', rate: percentage(props.data.discountRate), amount: bracketedAmount(props.data.discountAmount) },
  { label: 'Riot / Terrorism / Malicious Damage', rate: rateValue(props.data.riotRate || '0.00'), amount: amountValue(props.data.riotPremium) },
  { label: 'Total', rate: '', amount: amountValue(props.data.premiumSubtotal) },
  { label: 'Stamp Duty', rate: '', amount: amountValue(props.data.stampDuty) },
  { label: `VAT ${rateValue(props.data.vatRate || 13)}%`, rate: '', amount: amountValue(props.data.vatAmount) },
  { label: 'Total Premium', rate: '', amount: amountValue(props.data.totalPremium) },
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
.sport-insurance-schedule-en{width:210mm;min-height:297mm;box-sizing:border-box;padding:2mm 9mm 7mm;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:500;line-height:1.25}.sport-insurance-schedule-en h1{margin:0 0 2mm;text-align:center;font-size:14px;font-weight:600}.intro p{margin:0;text-align:justify}.schedule-box{margin-top:2mm;border:2px solid #111}.schedule-box>h2{height:5.5mm;box-sizing:border-box;margin:0;border-bottom:1px solid #111;text-align:center;font-size:12px;font-weight:600}.top-grid,.middle-grid,.holder-premium-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.top-grid{min-height:38mm}.middle-grid{min-height:45mm}.holder-premium-grid{min-height:49mm}.top-grid>section,.middle-grid>section,.holder-premium-grid>section{min-width:0;padding:1mm;border-right:1px solid #111}.top-grid>section:last-child,.middle-grid>section:last-child,.holder-premium-grid>section:last-child{border-right:0}.schedule-box h3{margin:0 0 1mm;font-size:11px;font-weight:600;text-decoration:underline}.multiline{margin:0;white-space:pre-line;overflow-wrap:anywhere}.info-line{display:grid;grid-template-columns:39mm 3mm 1fr;min-height:5mm;align-items:start;padding: 1mm 0;}.info-line i{font-style:normal}.info-value{font-weight:600;overflow-wrap:anywhere}.policy-meta .info-line,.coverage-meta>.info-line{grid-template-columns:32mm 3mm 1fr}.period-row{display:grid;grid-template-columns:36mm 1fr;min-height:7mm;margin:1mm -1mm 0;padding:1mm;border-top:1px solid #111;border-bottom:1px solid #111}.period-row strong{font-weight:600}.receipt-row{display:grid;grid-template-columns:50% 50%;margin:0 -1mm -1mm;border-top:1px solid #111;border-bottom: 1px solid #111;}.receipt-row>.info-line{padding:1mm;border-right:1px solid #111;grid-template-columns:24mm 3mm 1fr}.receipt-row>.info-line:last-child{border-right:0;grid-template-columns:38mm 3mm 1fr}.agent-block{margin:10mm -1mm -1mm;padding:1mm;border-top:1px solid #111}.premium-block h3{text-align:center;text-decoration:none}.premium-row{display:grid;grid-template-columns:1fr 13mm 25mm;min-height:5.5mm;align-items:center}.premium-row span:nth-child(n+2){text-align:right;font-weight:600}.premium-row:last-child{font-weight:600;text-decoration:underline}.clause{min-height:13mm;padding:1mm;border-bottom:1px solid #111}.clause h3,.clause p,.coverage-description p{margin:0}.coverage-description{min-height:38mm;padding:2mm 1mm}.coverage-description p{margin-bottom:4mm}.sport-insurance-schedule-en>footer{display:grid;grid-template-columns:68% 32%;min-height:34mm;padding:3mm 4mm}.sport-insurance-schedule-en>footer p{margin:0 0 2mm}.qr-placeholder{width:29mm;height:29mm}.sport-attachment-page{width:210mm;min-height:297mm;box-sizing:border-box;margin-left:-9mm;padding:8mm 9mm 10mm}.sport-table-section+ .sport-table-section{margin-top:5mm}.sport-table-section h2{margin:0;text-align:center;font-size:14px;font-weight:600}.attachment-meta{display:grid;grid-template-columns:26mm 1fr 26mm 1fr;min-height:6mm;align-items:center;border-bottom:1.5px solid #111}.attachment-meta strong{font-weight:600}.sport-table-section table{width:100%;border-collapse:collapse;table-layout:fixed}.sport-table-section th,.sport-table-section td{height:6mm;padding:.5mm 1mm;border:1px solid #111;vertical-align:middle;overflow-wrap:anywhere;font-weight:600}.sport-table-section thead th{text-align:left}.sport-table-section .serial-column{width:8%;text-align:center}.sport-table-section .amount-column,.sport-table-section tfoot th{text-align:right}.attachment-footer{width:40%;margin-left:auto;padding-top:2mm}.attachment-footer p{margin:0}.attachment-footer p+ p{margin-top:13mm}@media print{.sport-insurance-schedule-en{break-after:auto;page-break-after:auto}.sport-attachment-document{break-before:page;page-break-before:always}}/* Print: a 297mm min-height plus the schedule padding overflows A4 and pushes the signatory onto an extra page. */
.sport-table-section td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.sport-insurance-schedule-en {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.sport-insurance-schedule-en .schedule-box {
  border-width: 1px;
}
.sport-insurance-schedule-en .info-line > span:first-child,
.sport-insurance-schedule-en .period-row strong,
.sport-insurance-schedule-en .premium-heading strong,
.sport-insurance-schedule-en .premium-row span:first-child,
.sport-insurance-schedule-en .premium-row span:nth-child(2) {
  font-weight: 600;
}
.sport-insurance-schedule-en .info-value,
.sport-insurance-schedule-en .premium-row span:nth-child(3),
.sport-insurance-schedule-en .sport-table-section td {
  font-weight: 400;
}
.sport-insurance-schedule-en .premium-row.tax,
.sport-insurance-schedule-en .premium-row.total {
  font-weight: 600;
}
.sport-insurance-schedule-en .premium-row.tax span:nth-child(3),
.sport-insurance-schedule-en .premium-row.total span:nth-child(3) {
  font-weight: 600;
}
.sport-insurance-schedule-en .attachment-meta {
  border-bottom-width: 1px;
}
.sport-insurance-schedule-en .sport-table-title {
  margin: 0 0 2mm;
  text-align: center;
  font-size: 14px;
  font-weight: 600;
}
.sport-insurance-schedule-en .sport-attachment-page {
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
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-tables) {
  margin: 0;
}
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-table h3),
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-table th) {
  font-weight: 600;
}
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-table td) {
  font-weight: 400;
}
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-table .amount) {
  text-align: right;
}
.sport-insurance-schedule-en .sport-attachment-page :deep(.dynamic-table .remarks) {
  white-space: pre-wrap;
}
@media print {
  .sport-insurance-schedule-en {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .sport-insurance-schedule-en .schedule-box,
  .sport-insurance-schedule-en .top-grid,
  .sport-insurance-schedule-en .middle-grid,
  .sport-insurance-schedule-en .holder-premium-grid,
  .sport-insurance-schedule-en .coverage-description,
  .sport-insurance-schedule-en > footer {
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
