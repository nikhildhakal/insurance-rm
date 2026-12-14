<template>
  <article class="machinery-loss-profit-schedule engineering-schedule-page watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <section class="policy-wording">
      <h2>LOSS OF PROFIT (MACHINERY BREAKDOWN) INSURANCE POLICY</h2>
      <p>
        IN CONSIDERATION OF the Insured named in the Schedule hereto having paid to THE
        {{ value(data.companyName, '---------- Insurance Limited') }}, (hereinafter called the
        Company), the premium mentioned in this Schedule, the Company agrees (subject to the Special
        Conditions and Exclusions contained herein or endorsed on or otherwise expressed hereon and
        also to the Conditions and Exclusions contained in the MACHINERY BREAKDOWN POLICY covering
        the interest of the Insured in the MACHINERY BREAKDOWN at the premises (hereinafter called
        MACHINERY BREAKDOWN POLICY)
      </p>
      <p>
        THAT if any building or other MACHINERY BREAKDOWN or any part thereof used by the Insured at
        the Premises for the purpose of the Business, be destroyed or damaged by the perils covered
        under the MACHINERY BREAKDOWN POLICY, (destruction or damage so caused being hereinafter
        termed Damage), and the Business carried on by the Insured at the Premises be in consequence
        thereof interrupted or interfered with, THEN THE COMPANY WILL PAY TO THE INSURED in respect
        of each item in the Schedule hereto the amount of loss resulting from such interruption or
        interference in accordance with the Provisions contained therein: PROVIDED THAT
      </p>
      <ol>
        <li>
          Such Damage is caused at any time after payment of the premium during the period of
          insurance named in the Schedule or of any subsequent period in respect of which the
          Insured shall have paid and the Company shall have accepted the premium required for the
          renewal of the policy,
        </li>
        <li>
          at the time of the happening of the Damage there shall be in force a MACHINERY BREAKDOWN
          POLICY covering the interest of the Insured in the MACHINERY BREAKDOWN at the premises
          against such Damage and that payment shall have been made or liability admitted
          thereunder. However, this MACHINERY BREAKDOWN shall not apply where payment is not made
          under MACHINERY BREAKDOWN POLICY, solely due to operation of a MACHINERY BREAKDOWN in
          MACHINERY BREAKDOWN POLICY excluding liability for losses below a specified amount,
        </li>
        <li>
          the liability of the Company shall in no case exceed in respect of each item the sum
          expressed in the said Schedule to be insured thereon in the whole the total sum insured
          hereby or such other sum or sums as may hereafter be substituted by memorandum duly signed
          by or on behalf of the Company.
        </li>
      </ol>
    </section>

    <h2 class="schedule-title">MACHINERY LOSS OF PROFIT INSURANCE SCHEDULE</h2>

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

      <table class="insured-table">
        <tbody>
          <tr>
            <td>
              <strong>The Insured:</strong>
              <p class="entry insured-address">
                {{
                  joined(
                    data.bankFinance,
                    data.bankFinanceAddress,
                    data.insuredName,
                    data.insuredAddress,
                    data.careOf,
                    data.accountInsured,
                    data.accountInsuredAddress,
                  )
                }}
              </p>
            </td>
            <td>
              <dl class="reference-list">
                <dt>Agent / D.O.:</dt>
                <dd class="entry">{{ value(data.referenceAgentCode) }}</dd>
                <dt>Policy No:</dt>
                <dd class="entry policy-number-value">{{ value(data.referencePolicyNumber) }}</dd>
                <dt>Issued At:</dt>
                <dd class="entry">{{ value(data.issuePlace) }}</dd>
                <dt>Date:</dt>
                <dd class="entry">{{ value(data.issueDate) }}</dd>
              </dl>
            </td>
          </tr>
        </tbody>
      </table>

      <dl class="detail-lines">
        <dt>The Business:</dt>
        <dd class="entry">{{ value(data.business) }}</dd>
        <dt>The Premises:</dt>
        <dd class="entry">{{ value(data.premises) }}</dd>
        <dt>The Indemnity:</dt>
        <dd class="entry">{{ value(data.indemnity, defaultIndemnity) }}</dd>
        <dt>Deductible Excess:</dt>
        <dd class="entry">{{ value(data.deductibleExcess) }}</dd>
        <dt>Total Sum Insured: Rs.</dt>
        <dd class="entry">{{ value(data.totalSumInsured, '0.00') }}</dd>
        <dt>Period of Indemnity:</dt>
        <dd class="entry">{{ value(data.indemnityPeriod) }}</dd>
        <dt>Period of Insurance :</dt>
        <dd class="entry">
          From: {{ value(data.periodFrom) }}&nbsp;&nbsp; To: {{ value(data.periodTo) }}
        </dd>
      </dl>

      <section class="risk-premium-panel">
        <div class="perils">
          <strong>Perils Covered:</strong>
          <span class="entry">{{ value(data.perilsCovered) }}</span>
        </div>
        <div class="premium-block">
          <div class="premium-heading"><strong>RATE</strong><strong>PREMIUM RS:</strong></div>
          <dl>
            <template
              v-for="(premium, index) in data.premiumLines"
              :key="`${premium.label}-${index}`"
            >
              <dt>{{ premium.label }}</dt>
              <dd>{{ rateValue(premium.rate) }}</dd>
              <dd>{{ value(premium.amount, '0.00') }}</dd>
            </template>
            <dt>Stamp Duty Rs:</dt>
            <dd></dd>
            <dd>{{ value(data.stampDuty, '0.00') }}</dd>
            <dt>Vat&nbsp; {{ percentage(data.vatRate, '13.00') }} Rs:</dt>
            <dd></dd>
            <dd>{{ value(data.vatAmount, '0.00') }}</dd>
            <dt><strong>Grand Total Rs:</strong></dt>
            <dd></dd>
            <dd>
              <strong>{{ value(data.grandTotal, '0.00') }}</strong>
            </dd>
          </dl>
        </div>
      </section>

      <section class="coverage-box">
        {{ value(data.coverageStatement, defaultCoverageStatement) }}
      </section>
    </section>

    <footer class="schedule-footer">
      <p>
        In witness whereof the undersigned being duly authorised by and on the behalf of the Company
        has/have hereunder set his/their hands.
      </p>
      <div class="footer-company">
        <em>For:</em
        ><strong>{{ value(data.witnessCompanyName, '---------- Insurance Limited') }}</strong>
      </div>
      <div class="signature-block">
        <p>Authorised Signature</p>
        <p><strong>Name :</strong> {{ value(data.authorizedName, '') }}</p>
        <p><strong>Designation :</strong> {{ value(data.authorizedDesignation, '') }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const defaultIndemnity =
  'The amount which the insured is entitled to recover under the provisions of the attached specification which is declared to be incorporated in and to form part of this schedule but not exceeding sum insured hereby.'
const defaultCoverageStatement =
  'The Insured as mentioned above is insured for Loss of Gross Profit, which includes net profit and standing (fixed) charges.'
const value = (input, fallback = '') =>
  String(input ?? '').trim() || fallback
const joined = (...parts) =>
  parts
    .map((part) => String(part ?? '').trim())
    .filter((part) => part && !/^[-–—]+$/.test(part))
    .join('\n')
const percentage = (input, fallback) => `${value(input, fallback).replace(/\s*%$/, '')}%`
const rateValue = (input) => {
  if (input === '' || input === null || input === undefined) return ''
  const rate = Number(input)
  if (!Number.isFinite(rate)) return String(input).replace(/\s*%$/, '') + '%'
  return `${rate.toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}%`
}
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.machinery-loss-profit-schedule {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 0 10px 10px;
  color: #111;
  background: #fff;
  font-family: Inter, Roboto, Arial, sans-serif;
  font-size: 12px;
  line-height: 1.2;
}
.policy-wording {
  margin-top: 10px;
  padding: 8px 4px 5px;
  border: 2px solid #111;
  border-bottom: 0;
  font-size: 10px;
  line-height: 1.28;
  text-align: justify;
}
.policy-wording h2 {
  margin: 0 0 14px;
  text-align: center;
  font-size: 15px;
}
.policy-wording p {
  margin: 0;
  font-weight: 500;
  font-size: 11px;
}
.policy-wording ol {
  margin: 5px 0 0;
  padding-left: 15px;
  font-size: 10.5px;
}
.policy-wording li {
  margin-bottom: 2px;
  padding-left: 3px;
}
.schedule-title {
  margin: 7px 0 11px;
  text-align: center;
  font-size: 13px;
}
.schedule-frame {
  border-top: 0;
}
.meta-table,
.insured-table {
  border: 0;
}
.meta-table tr > :first-child,
.insured-table tr > :first-child {
  border-left: 0;
}
.meta-table tr > :last-child,
.insured-table tr > :last-child {
  border-right: 0;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td {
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
  padding-left: 3px;
  border-bottom: 0;
  text-decoration: none;
  background-image: none;
}
.meta-table tr:first-child td:first-child {
  width: 25%;
}
.meta-table tr:first-child td:nth-child(2) {
  width: 32%;
}
.meta-table tr:first-child td:last-child {
  width: 43%;
}
.insured-table td:first-child {
  width: 50%;
  height: auto;
}
.insured-table tr:first-child td {
  border-top: 0;
}
.insured-address {
  margin-top: 5px;
  white-space: pre-line;
  overflow-wrap: anywhere;
  line-height: 1.55;
}
.reference-list {
  display: grid;
  grid-template-columns: 100px 1fr;
  gap: 6px 3px;
  padding-top: 4px;
}
.reference-list dt {
  font-weight: 700;
}
.reference-list .policy-number-value {
  margin-left: -3px;
  padding-left: 0;
}
.detail-lines {
  display: grid;
  grid-template-columns: max-content 1fr;
}
.detail-lines dt,
.detail-lines dd {
  min-height: 18px;
  box-sizing: border-box;
  padding: 2px 3px;
  border-top: 1px solid var(--rule);
}
.detail-lines > :nth-child(-n + 2) {
  border-top: 0;
}
.detail-lines dt {
  font-weight: 700;
}
.risk-premium-panel {
  display: grid;
  grid-template-columns: 45% 55%;
  min-height: 180px;
  border-top: 1px solid var(--rule);
}
.risk-premium-panel > *,
.premium-block,
.premium-block dl {
  min-width: 0;
}
.perils {
  padding: 10px 6px;
  border-right: 1px solid var(--rule);
}
.premium-block {
  padding: 8px 6px;
}
.premium-heading {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 22%) minmax(0, 32%);
  text-align: right;
}
.premium-heading strong:first-child {
  grid-column: 2;
}
.premium-block dl {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 22%) minmax(0, 32%);
  margin-top: 4px;
}
.premium-block dt,
.premium-block dd {
  min-width: 0;
  min-height: 19px;
  overflow-wrap: anywhere;
}
.premium-block dd {
  text-align: right;
}
.coverage-box {
  min-height: 185px;
  padding: 4px;
  border-top: 1px solid #202020;
}
.schedule-footer {
  min-height: 245px;
  padding-top: 5px;
}
.footer-company {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin: 25px 13% 0 0;
}
.signature-block {
  margin: 32px 0 0 68%;
}
.signature-block p {
  margin-bottom: 8px;
}
@media print {
  .machinery-loss-profit-schedule {
    max-width: none;
    padding: 0 4mm 4mm;
  }
}
</style>
