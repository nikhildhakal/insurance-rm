<template>
  <article class="electronic-equipment-schedule engineering-schedule-page watermarked-schedule" lang="en">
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
        AND AGREES with Assured, Executors, Administrators and Assigns that the company will insure
        against the loss, damage, liability or loss expenses subject to the clauses, endorsements,
        conditions and warranties contained in the schedule.
      </p>
    </section>

    <h2 class="schedule-title">ELECTRONIC EQUIPMENTS INSURANCE SCHEDULE</h2>

    <section class="schedule-body">
      <table class="meta-table">
        <colgroup>
          <col style="width: 25%" />
          <col style="width: 35%" />
          <col style="width: 40%" />
        </colgroup>
        <tbody>
          <tr>
            <td>
              <strong>Date of Issue :</strong>
              <span class="entry">{{ value(data.issueDate) }}</span>
            </td>
            <td><strong>Issued At :</strong> {{ value(data.issuePlace) }}</td>
            <td>
              <strong>Date of Questionnaire :</strong>
              <span class="entry">{{ value(data.questionnaireDate) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="policy-agent-table">
        <tbody>
          <tr>
            <td>
              <strong>Policy No :</strong> <span class="entry">{{ value(data.policyNumber) }}</span>
            </td>
            <td>
              <strong>Agent / D.O. :</strong>&nbsp;
              <span class="entry">{{ value(agentDo) }}</span>
            </td>
          </tr>
        </tbody>
      </table>

      <table class="overview-table">
        <tbody>
          <tr>
            <td class="premium-panel">
              <p>Incorporated in this Policy is Questionnaire and Proposal</p>
              <p class="endorsement-heading">
                The following endorsement are attached to and from part of this policy
              </p>
              <div class="endorsements">{{ data.endorsements }}</div>

              <dl class="premium-list">
                <template
                  v-for="(premium, index) in data.premiumLines"
                  :key="`${premium.label}-${index}`"
                >
                  <dt>{{ premium.label }}</dt>
                  <dd>{{ value(premium.amount, '0.00') }}</dd>
                </template>
                <dt class="premium-total">Stamp Duty</dt>
                <dd class="premium-total">{{ value(data.stampDuty, '0.00') }}</dd>
                <dt class="premium-total">Vat {{ percentage(data.vatRate, '13.00') }}</dt>
                <dd class="premium-total">{{ value(data.vatAmount, '0.00') }}</dd>
                <dt class="grand-total">Grand Total</dt>
                <dd class="grand-total">{{ value(data.grandTotal, '0.00') }}</dd>
              </dl>

              <p class="annual-premium">
                <strong>Annual Premium</strong>
                <strong>{{ value(data.annualPremium, '') }}</strong>
              </p>
              <p>(Inclusive of extra premiums for the above-mentioned endorsements)</p>
            </td>
            <td class="insured-panel">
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
              <div class="ruled-block property-address">
                <strong>Property Address</strong>
                <p>{{ value(data.propertyAddress, '') }}</p>
              </div>
              <div class="ruled-block period-block">
                <strong>Period of Insurance</strong>
                <dl>
                  <dt>From</dt>
                  <dd>{{ value(data.periodFrom) }}</dd>
                  <dt>To:</dt>
                  <dd>{{ value(data.periodTo) }}</dd>
                  <dt>Issued</dt>
                  <dd>{{ value(data.issuedTime) }}</dd>
                </dl>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="dynamicTables"
        language="en"
        weighted-columns
        schedule-format
        preserve-numeric-display
        table-gap="3mm"
      />
    </section>

    <footer class="schedule-footer">
      <p>
        In witness whereof the Undersigned being duty authorized by the Company and behalf of the
        Company has hereunto set his hand
      </p>
      <div class="issue-line">
        <strong>Policy Issue Date</strong>
        <span>{{ value(data.policyIssueDate) }}</span>
        <em>for</em>
        <strong>{{
          value(data.witnessCompanyName, '........................ Insurance Limited')
        }}</strong>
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
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const defaultDeductible = '10% of claim amount subject to minimum of Rs.5,000/- per item'
const value = (input, fallback = '........................') =>
  String(input ?? '').trim() || fallback
const joined = (...parts) =>
  parts
    .map((part) => String(part ?? '').trim())
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, fallback).replace(/\s*%$/, '')}%`

const legacyEquipmentColumns = [
  { key: 'itemNumber', label: 'Item No.', width: 'small' },
  { key: 'quantity', label: 'Quantity', width: 'small' },
  { key: 'description', label: 'Description of Equipments/Systems', width: 'large' },
  { key: 'manufactureYear', label: 'Manufacture Year', width: 'medium' },
  { key: 'deductible', label: 'Deductibles', width: 'large' },
  { key: 'sumInsured', label: 'Sum Insured', numeric: true, width: 'medium' },
]

const equipmentColumns = computed(() =>
  Array.isArray(props.data.equipmentColumns) && props.data.equipmentColumns.length
    ? props.data.equipmentColumns
    : legacyEquipmentColumns,
)

const displayedItems = computed(() => {
  const items = Array.isArray(props.data.equipmentItems) ? props.data.equipmentItems : []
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

const deductibleText = computed(
  () => String(props.data.equipmentDeductible ?? '').trim() || defaultDeductible,
)

const dynamicTables = computed(() => {
  if (Array.isArray(props.data.dynamicTables) && props.data.dynamicTables.length) {
    return props.data.dynamicTables
  }

  const columns = equipmentColumns.value
  const totalColumn = [...columns]
    .reverse()
    .find((column) => /sum[_\s-]?(insured|assured)/i.test(`${column.key} ${column.label}`))
  const rows = displayedItems.value.map((item, index) => ({
    ...item,
    ...(index === Math.floor(displayedItems.value.length / 2) && !item.deductible
      ? { deductible: deductibleText.value }
      : {}),
  }))

  return [
    {
      key: 'electronic-equipment-specification',
      title: 'Specification of Electronics Equipments',
      columns,
      rows,
      totalKey: totalColumn?.key || '',
      total: props.data.totalSumInsured,
      totalLabel: 'Total Sum Insured',
    },
  ]
})
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.electronic-equipment-schedule {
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
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-introduction {
  margin-top: 8px;
  text-align: left;
}
.schedule-caption {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-title {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-body {
  margin: 0 auto;
  width: 100%;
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
p {
  margin: 0 0 4px;
}
.entry {
  color: #111;
  font-weight: 500;
}
.meta-table td {
  border-bottom: 0;
}
.policy-agent-table td {
  width: 50%;
}
.overview-table td {
  width: 50%;
  height: auto;
}
.premium-panel {
  position: relative;
  border-right: 2px solid var(--rule) !important;
}
.endorsement-heading {
  margin-top: 42px;
}
.endorsements {
  min-height: 24px;
  white-space: pre-line;
}
.premium-list {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 24px;
}
.premium-list dt,
.premium-list dd {
  margin: 0 0 5px;
  font-weight: 400;
}
.premium-total {
  font-weight: 700 !important;
}
.premium-list dd {
  text-align: right;
}
.grand-total {
  font-weight: 700 !important;
  border-bottom: 1px solid var(--rule);
}
.annual-premium {
  display: grid;
  grid-template-columns: 1fr auto;
  margin-top: 20px;
}
.insured-panel {
  padding: 3px 5px;
  border-left: 2px solid var(--rule) !important;
}
.insured-block {
  min-height: 72px;
}
.multiline {
  white-space: pre-line;
}
.ruled-block {
  min-height: 40px;
  padding: 4px 0;
  border-top: 1px solid var(--rule);
}
.property-address {
  min-height: 71px;
}
.period-block dl {
  display: grid;
  grid-template-columns: 42% 1fr;
  margin: 5px 0 0;
}
.period-block dt,
.period-block dd {
  margin: 0 0 5px;
  font-weight: 700;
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
  .electronic-equipment-schedule {
    max-width: none;
    padding: 4mm 6mm;
  }
}
</style>
