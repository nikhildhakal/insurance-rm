<template>
  <article class="machinery-insurance-schedule engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <section class="schedule-introduction">
      <p>
        WHEREAS the ASSURED named in the schedule hereto have, represented to
        {{ value(data.companyName, '........................ Insurance Limited') }} (hereinafter
        called the “company”) that they are interested or duly authorized to make the Insurance
        mentioned and described and have paid the premium hereinafter stated.
      </p>
      <p>
        {{ value(data.companyName, '........................ Insurance Limited') }} HEREBY PROMISES
        AND AGREES with Assured, Executors, Administrators and Assigns
        that the company will insure against the loss, damage, liability or loss expenses subject to
        the clauses, endorsements, conditions and warranties contained in the schedule.
      </p>
    </section>

    <h2 class="schedule-title">MACHINERY INSURANCE SCHEDULE</h2>

    <section class="schedule-frame">
      <table class="meta-table">
        <tbody>
          <tr>
            <td>
              <strong>Date of Issue :</strong>
              <span class="entry">{{ value(data.issueDate) }}</span>
            </td>
            <td>
              <strong>Issued At :</strong> <span class="entry">{{ value(data.issuePlace) }}</span>
            </td>
            <td>
              <strong>Date of Questionnaire :</strong>
              <span class="entry">{{ value(data.questionnaireDate) }}</span>
            </td>
          </tr>
          <tr>
            <td colspan="2">
              <strong>Policy No :</strong> <span class="entry">{{ value(data.policyNumber) }}</span>
            </td>
            <td>
              <strong>Agent / D.O. :</strong>
              <span class="entry">{{ value(agentDo) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="overview-table">
        <tbody>
          <tr>
            <td class="overview-left">
              <p>Incorporated in this Policy is Questionnaire and Proposal</p>
              <p class="endorsement-heading">
                The following endorsement are attached to and from part of this policy
              </p>
              <div class="endorsements">{{ data.endorsements }}</div>
              <div class="period-block">
                <strong>Period of Insurance</strong>
                <dl>
                  <dt>From:</dt>
                  <dd>{{ value(data.periodFrom) }}</dd>
                  <dt>To:</dt>
                  <dd>{{ value(data.periodTo) }}</dd>
                  <dt>Issued Time:</dt>
                  <dd>{{ value(data.issuedTime) }}</dd>
                </dl>
              </div>
            </td>
            <td class="overview-right">
              <div class="insured-block">
                <strong>Name and address of Insured</strong>
                <p v-if="data.bankFinance" class="entry multiline">
                  {{ value(data.bankFinance) }}
                </p>
                <p v-if="data.bankFinanceAddress" class="entry multiline">
                  {{ value(data.bankFinanceAddress) }}
                </p>
                <p class="entry multiline">
                  {{
                    joined(
                      data.accountInsured,
                      data.accountInsuredAddress,
                      data.insuredName,
                      data.insuredAddress,
                    )
                  }}
                </p>
                <p v-if="data.careOfName || data.careOf" class="entry multiline">
                  C/O: {{ value(data.careOfName || data.careOf) }}
                </p>
                <p v-if="data.careOfAddress" class="entry multiline">
                  {{ value(data.careOfAddress) }}
                </p>
              </div>
              <div class="location-block">
                <p><strong>Location or Geographical area where this cover attaches</strong></p>
                <p>{{ value(data.riskLocation) }}</p>
                <p><strong>Property Location</strong></p>
                <p class="entry">{{ value(data.propertyLocation) }}</p>
              </div>
              <div class="premium-block">
                <p>
                  <strong>Annual Premium</strong> <span>{{ value(data.annualPremium, '') }}</span>
                </p>
                <p>(Inclusive of extra premiums for the above-mentioned endorsements)</p>
                <dl>
                  <template
                    v-for="(premium, index) in data.premiumLines"
                    :key="`${premium.label}-${index}`"
                  >
                    <dt class="premium-line">{{ premium.label }}</dt>
                    <dd class="premium-line">{{ value(premium.amount, '0.00') }}</dd>
                  </template>
                  <dt class="premium-total">Stamp Duty</dt>
                  <dd class="premium-total">{{ value(data.stampDuty, '0.00') }}</dd>
                  <dt class="premium-total">Vat {{ percentage(data.vatRate, '13.00') }}</dt>
                  <dd class="premium-total">{{ value(data.vatAmount, '0.00') }}</dd>
                  <dt class="grand-total">Grand Total</dt>
                  <dd class="grand-total">{{ value(data.grandTotal, '0.00') }}</dd>
                </dl>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="displayedTables"
        language="en"
        weighted-columns
        schedule-format
        preserve-numeric-display
        table-gap="3mm"
      />
    </section>

    <p class="exclusion">{{ value(data.exclusionStatement, defaultExclusion) }}</p>

    <footer class="schedule-footer">
      <p>
        In witness whereof the Undersigned being duty authorized by the Company and behalf of the
        Company has hereunto set his hand
      </p>
      <div class="issue-line">
        <strong>Policy Issue Date</strong><span>{{ value(data.policyIssueDate) }}</span
        ><em>for</em>
        <strong>{{ value(data.witnessCompanyName, '---------- Insurance Limited') }}</strong>
      </div>
      <p class="signature-title">Authorized Signature</p>
      <div class="signature-fields">
        <p><strong>Name :</strong> {{ value(data.authorizedName, '') }}</p>
        <p><strong>Designation :</strong> {{ value(data.authorizedDesignation, '') }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import ScheduleDynamicTables from './ScheduleDynamicTables.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const defaultDeductible =
  '2% of Sum Insured of each item or 10% of claim amount whichever is higher, subject to minimum of Rs.5,000.00 per item.'
const defaultExclusion =
  'It is hereby declared and agreed that the risk of RSD, MD and Terrorism risks are not covered under the above policy.'
const value = (input, fallback = '........................') =>
  String(input ?? '').trim() || fallback
const joined = (...parts) =>
  parts
    .map((part) => String(part ?? '').trim())
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, fallback).replace(/\s*%$/, '')}%`

const legacyItemColumns = [
  { key: 'itemNumber', label: 'Item No.', width: 'small' },
  { key: 'quantity', label: 'Quantity', width: 'small' },
  {
    key: 'description',
    label: 'Description of Items (type, manufacturer, capacity)',
    width: 'large',
  },
  { key: 'manufactureYear', label: 'Manufacture Year', width: 'medium' },
  { key: 'deductible', label: 'Deductibles', width: 'large' },
  { key: 'sumInsured', label: 'Sum Insured', numeric: true, width: 'medium' },
]

const itemColumns = computed(() =>
  Array.isArray(props.data.itemColumns) && props.data.itemColumns.length
    ? props.data.itemColumns
    : legacyItemColumns,
)

const displayedItems = computed(() => {
  const items = Array.isArray(props.data.insuredItems) ? props.data.insuredItems : []
  if (items.length) return items
  return [
    {
      itemNumber: 1,
      quantity: '',
      description: '',
      manufactureYear: '',
      deductible: '',
      sumInsured: '',
    },
  ]
})

const defaultDeductibleText = computed(
  () => String(props.data.itemDeductible ?? '').trim() || defaultDeductible,
)

const displayedTableRows = computed(() =>
  displayedItems.value.map((item) => ({
    ...item,
    deductible: item.deductible || defaultDeductibleText.value,
  })),
)

const displayedTables = computed(() => {
  if (Array.isArray(props.data.itemTables) && props.data.itemTables.length) {
    return props.data.itemTables
  }

  const sumInsuredColumn =
    [...itemColumns.value].reverse().find((column) =>
      /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`),
    ) || itemColumns.value[itemColumns.value.length - 1]

  return [
    {
      key: 'insured-items',
      title: 'Specification of Insured Items',
      columns: itemColumns.value,
      rows: displayedTableRows.value,
      totalKey: sumInsuredColumn?.key,
      total: props.data.totalSumInsured || '0.00',
      totalLabel: 'Total Sum Insured',
    },
  ]
})
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.machinery-insurance-schedule {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 8px 12px;
  color: #111;
  background: #fff;
  font-family: Inter, Roboto, Arial, sans-serif;
  font-size: 12px;
  line-height: 1.18;
}
.schedule-introduction {
  margin-top: 8px;
  text-align: left;
}
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-title {
  text-align: center;
  font-size: 13px;
}
.schedule-frame {
  border: 0;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td,
th {
  border: 1px solid var(--rule);
  padding: 2px 3px;
  vertical-align: top;
}
p,
dl,
dt,
dd {
  margin: 0;
}
.entry {
  color: #111;
}
.meta-table td {
  width: 33.333%;
}
.overview-table td {
  width: 50%;
  height: auto;
}
.overview-left {
  position: relative;
  border-right: 2px solid var(--rule) !important;
}
.overview-right {
  border-left: 2px solid var(--rule) !important;
}
.endorsement-heading {
  margin-top: 25px;
}
.endorsements {
  min-height: 100px;
  white-space: pre-line;
}
.period-block {
  margin-top: 70px;
}
.period-block dl {
  display: grid;
  grid-template-columns: 100px 1fr;
  margin: 6px 0 0 12px;
}
.period-block dt,
.period-block dd {
  margin-bottom: 6px;
  font-weight: 700;
}
.insured-block {
  min-height: 112px;
}
.multiline {
  margin-top: 4px;
  white-space: pre-line;
  line-height: 1.5;
}
.location-block {
  min-height: 100px;
}
.location-block p {
  margin-bottom: 5px;
}
.premium-block {
  margin-top: 5px;
}
.premium-block > p:first-child {
  display: grid;
  grid-template-columns: 1fr auto;
}
.premium-block dl {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 5px;
}
.premium-block dt,
.premium-block dd {
  margin-bottom: 5px;
  font-weight: 700;
}
.premium-block dd {
  text-align: right;
}
.premium-block dt.premium-line,
.premium-block dd.premium-line {
  font-weight: 400;
}
.premium-total,
.grand-total {
  font-weight: 700;
}
.grand-total {
  border-bottom: 1px solid var(--rule);
}
.exclusion {
  margin: 18px 4px 0;
}
.schedule-footer {
  min-height: 185px;
  padding: 30px 4px 0;
}
.issue-line {
  display: grid;
  grid-template-columns: 130px 1fr 50px 220px;
  gap: 4px;
  align-items: center;
}
.issue-line em {
  text-align: center;
}
.signature-title {
  margin: 38px 8% 12px 0;
  text-align: right;
}
.signature-fields {
  margin-left: 69%;
}
@media print {
  .machinery-insurance-schedule {
    max-width: none;
    padding: 4mm;
  }
}
</style>
