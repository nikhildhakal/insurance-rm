<template>
  <article class="erection-all-risk-schedule engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <section class="schedule-introduction">
      <p>
        WHEREAS the ASSURED named in the schedule hereto have, represented to
        {{ value(data.companyName, '........................ Insurance Limited') }} (hereinafter
        called the “company”) that they are interested or duly authorized to make the Insurance
        mentioned and described and have paid the premium hereinafter stated.
      </p>
      <p>
        {{ value(data.companyName, '........................ Insurance Limited') }} HEREBY PROMISES AND AGREES with Assured, Executors, Administrators and Assigns
        that the company will insure against the loss, damage, liability or loss expenses subject to
        the clauses, endorsements, conditions and warranties contained in the schedule.
      </p>
    </section>

    <h2 class="schedule-title">ERECTION ALL RISK INSURANCE SCHEDULE</h2>

    <section class="schedule-body">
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

      <table class="contract-table">
        <tbody>
          <tr>
            <td>
              <strong>Name and address of Insured</strong>
              <p v-if="data.bankFinance" class="entry multiline">
                {{ value(data.bankFinance) }}
              </p>
              <p v-if="data.bankFinanceAddress" class="entry multiline">
                {{ value(data.bankFinanceAddress) }}
              </p>
              <p class="entry multiline">{{ joined(data.insuredName, data.insuredAddress) }}</p>
              <p v-if="data.careOfName || data.careOf" class="entry multiline">
                C/O: {{ value(data.careOfName || data.careOf) }}
              </p>
              <p v-if="data.careOfAddress" class="entry multiline">
                {{ value(data.careOfAddress) }}
              </p>
            </td>
            <td>
              <strong>Title of Contract</strong>
              <p class="entry contract-title">{{ value(data.contractTitle) }}</p>
              <p>
                <strong>Contract No:</strong>
                <span class="entry">{{ value(data.contractNumber, '') }}</span>
              </p>
              <p class="site-label"><strong>Site of Construction</strong></p>
              <p class="entry">{{ value(data.constructionSite) }}</p>
              <p>
                <strong>Policy Bill :</strong>
                <span class="entry">{{ value(data.policyBill) }}</span>
              </p>
            </td>
          </tr>
        </tbody>
      </table>

      <ScheduleDynamicTables
        :tables="data.materialDamageTables || []"
        language="en"
        weighted-columns
        schedule-format
        table-gap="3mm"
      />

      <section class="period-box">
        <p><strong>Period of Insurance</strong></p>
        <p><strong>(Subject to the provisions concerning the Period of Cover)</strong></p>
        <div class="period-line">
          <span>from</span><strong>{{ value(data.periodFrom) }}</strong
          ><span>to</span><strong>{{ value(data.periodTo) }}</strong>
          <span
            >Plus {{ value(data.testingPeriod, '1 Month') }} Testing Period and
            {{ value(data.defectLiabilityPeriod, '12 months') }} Defect Liability Period.</span
          >
        </div>
      </section>

      <section class="endorsement-box">
        <p>Incorporated into this Policy is Questionnaire and Proposal.</p>
        <p>The following endorsements are attached to and from part of Policy.</p>
        <div class="endorsements">{{ value(data.endorsements, defaultEndorsements) }}</div>
      </section>

      <footer class="premium-footer">
        <table class="premium-table">
          <tbody>
            <tr v-for="(premium, index) in data.premiumLines" :key="`${premium.label}-${index}`">
              <td>{{ premium.label }}</td>
              <td>Rs</td>
              <td>{{ value(premium.amount, '0.00') }}</td>
            </tr>
            <tr>
              <td><strong>Stamp Duty</strong></td>
              <td><strong>Rs</strong></td>
              <td><strong>{{ value(data.stampDuty, '0.00') }}</strong></td>
            </tr>
            <tr>
              <td><strong>Vat&nbsp;&nbsp; {{ percentage(data.vatRate, '13.00') }}</strong></td>
              <td><strong>Rs</strong></td>
              <td><strong>{{ value(data.vatAmount, '0.00') }}</strong></td>
            </tr>
            <tr class="premium-total">
              <td><strong>Total Premium</strong></td>
              <td><strong>Rs</strong></td>
              <td>
                <strong>{{ value(data.totalPremium, '0.00') }}</strong>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="signature-copy">
          <p>
            In witness whereof the Undersigned being duty authorized by the Company and behalf of
            the Company has hereunto set his hand
          </p>
          <p class="company-signature">
            <em>for</em>&nbsp;&nbsp;&nbsp;&nbsp;
            {{ value(data.witnessCompanyName, '---------- Insurance Limited') }}
          </p>
          <p class="authorized">Authorised Signature</p>
          <p><strong>Name:</strong> {{ value(data.authorizedName, '') }}</p>
          <p><strong>Designation:</strong> {{ value(data.authorizedDesignation, '') }}</p>
        </div>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import ScheduleDynamicTables from './ScheduleDynamicTables.vue'
const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const defaultEndorsements = `E014 - terrorism exclusion, E206 - fire fighting facilities, E225 - safety measure, Watchmen warranty, Theft clause,

011 No works should be carried out during the rainy time subject to the monsoon clause.

Excluding manufactures risk

Excluding works handed over and put in use.

Deletion of Marine/Transit Insurance Coverage.

50:50 Clause

Exclusion of work completed till date.

This policy does not cover risk of RSD/MD/ST.`
const value = (input, fallback = '........................') =>
  String(input ?? '').trim() || fallback
const joined = (...parts) =>
  parts
    .map((part) => String(part ?? '').trim())
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, fallback).replace(/\s*%$/, '')}%`
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.erection-all-risk-schedule {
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
.schedule-header {
  position: relative;
  padding-top: 28px;
  text-align: center;
}
.policy-name {
  position: absolute;
  top: 0;
  right: 0;
  border: 1px solid #bbb;
  border-radius: 3px;
  padding: 3px 5px;
  font-size: 12px;
  text-align: left;
}
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-introduction {
  margin-top: 8px;
}
.schedule-title {
  margin-top: 5px;
  text-align: center;
  font-size: 13px;
  font-weight: 600;
  padding: 1px 0;
}
.schedule-body {
  width: 100%;
  margin: 0 auto;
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
}
.meta-table {
  border: 2px solid var(--rule);
}
.meta-table td:first-child {
  width: 27%;
}
.meta-table td:nth-child(2) {
  width: 33%;
}
.meta-table td:nth-child(3) {
  width: 40%;
}
.contract-table {
  border: 2px solid #111;
  border-top: 0;
}
.contract-table td {
  width: 50%;
  height: auto;
}
.contract-table td:first-child {
  border-right: 2px solid var(--rule);
}
.multiline {
  margin-top: 5px;
  white-space: pre-line;
  line-height: 1.5;
}
.contract-title {
  min-height: 37px;
  margin-top: 5px;
}
.site-label {
  margin-top: 13px;
}
.period-box {
  width: 100%;
  margin: 0 auto;
  box-sizing: border-box;
  border: 1px solid #111;
  border-top-width: 0px;
  padding: 4px;
}
.period-line {
  display: grid;
  grid-template-columns: 35px 95px 22px 95px 1fr;
  gap: 4px;
  align-items: end;
  margin-top: 18px;
}
.endorsement-box {
  width: 100%;
  min-height: 340px;
  margin: 0 auto;
  box-sizing: border-box;
  border: 1px solid #111;
  border-top: 0;
  padding: 5px;
}
.endorsement-box .endorsements {
  margin-top: 62px;
  white-space: pre-line;
}
.premium-footer {
  display: grid;
  grid-template-columns: 50% 50%;
  width: 100%;
  margin: 0 auto;
}
.premium-table td {
  padding: 1px 3px;
}
.premium-table td:first-child {
  width: 58%;
}
.premium-table td:nth-child(2) {
  width: 8%;
}
.premium-table td:last-child {
  text-align: right;
}
.signature-copy {
  padding: 7px 8px;
}
.company-signature {
  text-align: right;
  font-weight: 700;
}
.authorized {
  margin: 34px 0 8px;
  text-align: right;
}
.signature-copy > p:last-child,
.signature-copy > p:nth-last-child(2) {
  margin-left: 58%;
}
@media print {
  .erection-all-risk-schedule {
    max-width: none;
    padding: 4mm;
  }
}
</style>
