<template>
  <article class="property-loss-profit-schedule watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <section class="policy-wording">
      <h2>LOSS OF PROFIT (PROPERTY) INSURANCE POLICY</h2>
      <p>
        IN CONSIDERATION OF the Insured named in the Schedule hereto having paid to THE
        {{ value(data.companyName) }}, (hereinafter called the
        Company), the premium mentioned in this Schedule, the Company agrees (subject to the Special
        Conditions and Exclusions contained herein or endorsed on or otherwise expressed hereon and
        also to the Conditions and Exclusions contained in the PROPERTY POLICY covering the interest
        of the Insured in the property at the premises (hereinafter called PROPERTY POLICY)
      </p>
      <p>
        THAT if any building or other property or any part thereof used by the Insured at the
        Premises for the purpose of the Business, be destroyed or damaged by the perils covered under
        the PROPERTY POLICY, (destruction or damage so caused being hereinafter termed Damage), and
        the Business carried on by the Insured at the Premises be in consequence thereof interrupted
        or interfered with, THEN THE COMPANY WILL PAY TO THE INSURED in respect of each item in the
        Schedule hereto the amount of loss resulting from such interruption or interference in
        accordance with the Provisions contained therein: PROVIDED THAT
      </p>
      <ol>
        <li>
          Such Damage is caused at any time after payment of the premium during the period of
          insurance named in the Schedule or of any subsequent period in respect of which the Insured
          shall have paid and the Company shall have accepted the premium required for the renewal of
          the policy,
        </li>
        <li>
          at the time of the happening of the Damage there shall be in force a PROPERTY POLICY
          covering the interest of the Insured in the property at the premises against such Damage and
          that payment shall have been made or liability admitted thereunder. However, this Proviso
          shall not apply where payment is not made under PROPERTY POLICY, solely due to operation of a
          proviso in PROPERTY POLICY excluding liability for losses below a specified amount,
        </li>
        <li>
          the liability of the Company shall in no case exceed in respect of each item the sum
          expressed in the said Schedule to be insured thereon in the whole the total sum insured
          hereby or such other sum or sums as may hereafter be substituted by memorandum duly signed by
          or on behalf of the Company,
        </li>
      </ol>
    </section>

    <h2 class="schedule-title">Schedule</h2>

    <section class="schedule-frame">
      <div class="top-grid">
        <div class="insured-cell">
          <p><strong>The Insured:</strong></p>
          <p class="entry">{{ value(data.insuredName) }}</p>
          <p class="entry">{{ value(data.insuredAddress) }}</p>
          <template v-if="data.accountInsured || data.accountInsuredAddress">
            <p class="entry">A/c. M/s. {{ value(data.accountInsured) }}</p>
            <p class="entry">{{ value(data.accountInsuredAddress) }}</p>
          </template>
          <p v-if="data.careOf" class="entry">C/o : {{ value(data.careOf) }}</p>
        </div>
        <div class="reference-cell">
          <p><strong>Policy No:</strong> <span class="entry">{{ value(data.policyNumber) }}</span></p>
          <p><strong>Agency:</strong> <span class="entry">{{ value(agencyName) }}</span></p>
          <p><strong>Issued At:</strong> <span class="entry">{{ value(data.issuePlace) }}</span></p>
          <p>
            <strong>Date &amp; Time:</strong>
            <span class="entry">{{ value(data.issueDateTime) }}</span>
          </p>
        </div>
      </div>

      <dl class="detail-lines">
        <dt>The Business:</dt>
        <dd class="entry">{{ value(data.business) }}</dd>
        <dt>The Premises:</dt>
        <dd class="entry">{{ value(data.premises) }}</dd>
        <dt>The Indemnity:</dt>
        <dd class="entry indemnity">{{ value(data.indemnity, defaultIndemnity) }}</dd>
        <dt>Deductible Excess:</dt>
        <dd class="entry">{{ value(data.deductibleExcess) }}</dd>
        <dt>Total Sum Insured: Rs.</dt>
        <dd class="entry">{{ amount(data.totalSumInsured) }}</dd>
        <dt>Period of Indemnity :</dt>
        <dd class="entry">{{ value(data.indemnityPeriod) }}</dd>
        <dt>Period of Insurance : From:</dt>
        <dd class="entry">
          {{ value(data.periodFrom) }}&nbsp;&nbsp; To: {{ value(data.periodTo) }}
        </dd>
      </dl>

      <section class="risk-premium-panel">
        <div class="perils">
          <strong>Perils Covered:</strong>
          <p class="entry perils-text">{{ value(data.perilsCovered) }}</p>
        </div>
        <div class="premium-block">
          <div class="premium-heading">
            <strong class="rate-head">Premium RATE</strong>
            <strong class="amount-head">PREMIUM RS:</strong>
          </div>
          <dl>
            <template v-for="row in premiumRows" :key="row.key">
              <dt :class="{ bold: row.bold }">{{ row.label }}</dt>
              <dd>{{ row.rate ? rateValue(row.rate) : '' }}</dd>
              <dd :class="{ bold: row.bold }">{{ amount(row.amount) }}</dd>
            </template>
          </dl>
        </div>
      </section>

      <section v-if="coverageText" class="coverage-box">
        {{ coverageText }}
      </section>
    </section>

    <footer class="schedule-footer">
      <p>
        In witness whereof the undersigned being duly authorised by and on the behalf of the Company
        has/have hereunder set his/their hands.
      </p>
      <div class="footer-company">
        <em>For:</em>
        <strong>{{ value(data.witnessCompanyName) }}</strong>
      </div>
      <div class="signature-block">
        <p>Authorised Signature</p>
        <p><strong>Name :</strong> {{ value(data.authorizedName) }}</p>
        <p><strong>Designation :</strong> {{ value(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const defaultIndemnity =
  'The amount which the insured is entitled to recover under the provisions of the attached specification which is declared to be incorporated in and to form part of this schedule but not exceeding sum insured hereby.'
const defaultCoverageStatement =
  'The Insured as mentioned above is insured for Loss of Gross Profit, which includes net profit and standing (fixed) charges.'

// Missing values print as blank space, not dotted placeholders.
const value = (input, fallback = '') => String(input ?? '').trim() || fallback

const amount = (input) => {
  const text = String(input ?? '').replace(/,/g, '').trim()
  if (!text) return ''
  return /^-?\d+(?:\.\d+)?$/.test(text)
    ? Number(text).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : String(input).trim()
}

const rateValue = (input) => {
  const rate = Number(input)
  if (!Number.isFinite(rate)) return `${String(input).replace(/\s*%$/, '')}%`
  return `${rate.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`
}

const coverageText = computed(() =>
  value(props.data.coverageStatement, defaultCoverageStatement),
)

const vatLabel = computed(() => {
  const rate = String(props.data.vatRate ?? '').replace(/\s*%$/, '').trim()
  return `Vat ${rate || '13.00'} % RS:`
})

const agencyName = computed(() => props.data.agencyName ?? props.data.agentDo ?? '')

// Premium rows: the calculation engine lines first, then the fixed stamp duty, total, VAT and grand total.
const premiumRows = computed(() => [
  ...(props.data.premiumLines ?? []).map((line, index) => ({
    key: `line-${index}`,
    label: line.label,
    rate: line.rate,
    amount: line.amount,
  })),
  { key: 'stamp', label: 'Stamp Duty Rs:', amount: props.data.stampDuty },
  { key: 'total', label: 'Total Rs:', amount: props.data.total },
  { key: 'vat', label: vatLabel.value, rate: '', amount: props.data.vatAmount },
  { key: 'grand', label: 'Grand Total RS:', amount: props.data.grandTotal, bold: true },
])
</script>

<style scoped>
.property-loss-profit-schedule {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 12mm 14mm 10px;
  color: #111;
  background: #fff;
  font-family: Inter, Roboto, Arial, sans-serif;
  font-size: 12px;
  line-height: 1.2;
}
.policy-wording {
  margin-top: 8px;
  padding: 6px 4px 4px;
  border: 2px solid #111;
  border-bottom: 0;
  font-size: 10px;
  line-height: 1.25;
  text-align: justify;
}
.policy-wording h2 {
  margin: 0 0 6px;
  text-align: left;
  font-size: 11px;
}
.policy-wording p {
  margin: 0 0 4px;
  font-size: 10.5px;
}
.policy-wording ol {
  margin: 4px 0 0;
  padding-left: 22px;
  font-size: 10px;
}
.policy-wording li {
  margin-bottom: 1px;
}
.schedule-title {
  margin: 0 auto;
  padding: 1px 4px;
  border-top: 2px solid var(--rule);
  border-right: 2px solid var(--rule);
  border-left: 2px solid var(--rule);
  text-align: center;
  font-size: 16px;
  line-height: 1.1;
}
.schedule-frame {
  border: 2px solid var(--rule);
}
.top-grid {
  display: grid;
  grid-template-columns: 50% 50%;
}
.insured-cell {
  padding: 4px 6px;
  border-right: 1px solid var(--rule);
  border-bottom: 1px solid var(--rule);
}
.reference-cell {
  padding: 4px 6px;
  border-bottom: 1px solid var(--rule);
}
.insured-cell p,
.reference-cell p {
  margin: 0 0 4px;
}
.entry {
  padding-left: 3px;
}
.detail-lines {
  display: grid;
  grid-template-columns: max-content 1fr;
  margin: 0;
}
.detail-lines dt,
.detail-lines dd {
  min-height: 16px;
  box-sizing: border-box;
  padding: 2px 4px;
  border-bottom: 1px solid var(--rule);
  margin: 0;
}
.detail-lines dt {
  font-weight: 700;
  white-space: nowrap;
}
.detail-lines .indemnity {
  min-height: 32px;
  line-height: 1.3;
}
.risk-premium-panel {
  display: grid;
  grid-template-columns: 50% 50%;
}
.perils {
  padding: 4px 6px;
  border-right: 1px solid var(--rule);
}
.perils-text {
  margin: 4px 0 0;
  white-space: pre-line;
}
.premium-block {
  padding: 4px 6px;
}
.premium-heading {
  display: grid;
  grid-template-columns: 1fr 90px 110px;
  text-align: right;
}
.premium-heading .rate-head {
  grid-column: 2;
}
.premium-block dl {
  display: grid;
  grid-template-columns: 1fr 90px 110px;
  margin: 4px 0 0;
}
.premium-block dt,
.premium-block dd {
  min-height: 15px;
  margin: 0;
}
.premium-block dd {
  text-align: right;
}
.premium-block .bold {
  font-weight: 700;
}
.coverage-box {
  padding: 4px;
  border-top: 1px solid var(--rule);
}
.schedule-footer {
  padding-top: 4px;
}
.footer-company {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin: 16px 13% 0 0;
}
.signature-block {
  margin: 16px 0 0 68%;
}
.signature-block p {
  margin-bottom: 6px;
}
@media print {
  .property-loss-profit-schedule {
    max-width: none;
    padding: 10mm 10mm 4mm;
  }
}
</style>
