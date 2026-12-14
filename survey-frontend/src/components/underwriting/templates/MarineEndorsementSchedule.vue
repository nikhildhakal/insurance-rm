<template>
  <article class="marine-schedule marine-endorsement watermarked-schedule" :class="{ 'motor-compact-page': compactPageMargins }" lang="en">
<ScheduleCompanyHeading :data="companyHeadingData" language="en" />        <p class="endorsement-heading">
            ENDORSEMENT attached to and forming part of Policy No
            <span class="dotted-value">{{ data.policyNumber ?? "" }}</span>
            <!-- Attached to the previous endorsement when one exists, else to the original policy. -->
            <template v-if="data.referenceEndorsementNumber">
                &nbsp; Endorsement No:
                <span class="dotted-value">{{ data.referenceEndorsementNumber }}</span>
            </template>
            &nbsp; Dated :
            <span class="dotted-value">{{ data.referenceDate || "" }}</span>
        </p>

        <div class="endorsement-frame">
            <section class="split-row top-row">
                <div class="insured-cell">
                    <p class="cell-title">INSURED</p>
                    <p class="insured-line">{{ data.insuredName || "" }}</p>
                    <p class="insured-line"><span class="line-label">N.</span> {{ data.insuredAddress || "" }}</p>

                    <template v-if="data.bankFinance">
                        <p class="insured-line insured-group"><span class="line-label">A/c</span> {{ data.bankFinance }}</p>
                        <p v-if="data.bankFinanceAddress" class="insured-line">{{ data.bankFinanceAddress }}</p>
                    </template>

                    <template v-if="data.careOfName">
                        <p class="insured-line insured-group"><span class="line-label">C/O</span> {{ data.careOfName }}</p>
                        <p v-if="data.careOfAddress" class="insured-line">{{ data.careOfAddress }}</p>
                    </template>
                </div>

                <div class="endorsement-details-cell">
                    <FormField v-if="data.endorsementNumber" label="Endt.No" :value="data.endorsementNumber" />
                    <FormField label="Agent / D.O." :value="agentDo" />
                    <FormField label="Issued at" :value="data.issuePlace ?? ''" />
                    <FormField label="Issued Date" :value="data.issueDate ?? ''" />
                    <FormField label="Issued Time" :value="data.issueTime ?? ''" />
                </div>
            </section>

            <section class="split-row risk-row">
                <div class="risk-cell">
                    <p class="cell-title">Risk and Situation</p>
                    <p class="risk-copy">{{ data.riskAndSituation ?? '' }}</p>
                </div>

                <div class="premium-cell">
                    <div class="premium-title">{{ data.isRefund ? 'Refund' : 'Additional' }} Premium</div>
                    <div class="premium-heading"><span>Premium</span><span>Rate</span><span class="text-right">Amount</span></div>
                    <MarinePremiumField
                        v-for="(premium, index) in premiumRows"
                        :key="premium.key ?? index"
                        :label="premium.label"
                        :rate="premium.rate"
                        :value="premium.amount"
                    />
                    <MarinePremiumField label="Stamp Duty" :value="data.stampDuty ?? '0.00'" />
                    <MarinePremiumField :label="`${data.vatRate ?? 13} % VAT`" :value="data.vatAmount ?? ''" :has-border-bottom="true" />
                    <MarinePremiumField label="Total" bold :value="data.totalPremium ?? ''" />
                </div>
            </section>

            <section class="sum-voyage-row">
                <span class="inline-field"><strong>Sum Insured</strong> {{ sumInsuredText }}</span>
                <!-- Voyage is marine only; other classes print the policy period in its place. -->
                <template v-if="data.isMarine !== false">
                    <span class="inline-field"><strong>Voyage From</strong> {{ data.voyageFrom || "" }}</span>
                    <span class="inline-field"><strong>Voyage To</strong> {{ data.voyageTo || "" }}</span>
                </template>
                <template v-else>
                    <span class="inline-field"><strong>Policy Start Date</strong> {{ data.policyPeriodFrom || "" }}</span>
                    <span class="inline-field"><strong>Policy End Date</strong> {{ data.policyPeriodTo || "" }}</span>
                </template>
            </section>

            <section class="split-row bill-row">
                <div></div>
                <div class="bill-details">
                    <span>Policy Bill : {{ data.billNumber ?? "" }}</span>
                    <span>Receipt No. : {{ data.receiptNumber || "" }}</span>
                    <span>Time : {{ data.receiptTime || "" }}</span>
                </div>
            </section>

            <section class="wording-body">
                <p v-if="data.endorsementWording" class="wording-copy">{{ data.endorsementWording }}</p>
                <p v-if="premiumWording" class="wording-copy">{{ premiumWording }}</p>
            </section>

            <p class="subject-note">Subject otherwise to the terms, condition &amp; limitation of Policy.</p>
        </div>

        <footer class="endorsement-footer">
            <p>PLEASE ATTACH THIS ENDORSEMENT TO YOUR POLICY</p>
            <div class="footer-sign">
                <p class="on-behalf"><span>for</span> :<span>{{ companyFooter.name || "" }}</span><span>{{ companyFooter.suffix }}</span></p>
                <div class="authorization">
                    <p>Authorized Officer on behalf of the Insurer -</p>
                    <FormField label="Signature" :value="data.authorizedSignature" />
                    <FormField label="Name" :value="data.authorizedName" />
                    <FormField label="Stamp" :value="data.authorizedStamp" />
                </div>
            </div>
        </footer>
    </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { toWords } from 'to-words'
import FormField from '../helpers/MarineFormField.vue'
import MarinePremiumField from '../helpers/MarinePremiumField.vue'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  compactPageMargins: {
    type: Boolean,
    default: false,
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

// Default rows mirror the printed marine layout when no premium breakdown is supplied;
// other classes print only the rows their calculation has.
const premiumRows = computed(() => (
  Array.isArray(props.data.premiumRows) && props.data.premiumRows.length
    ? props.data.premiumRows
    : props.data.isMarine === false ? [] : [
        { key: 'marine', label: 'Marine', amount: '' },
        { key: 'otherExtras', label: 'Other Extras', amount: '' },
        { key: 'subTotal', label: 'Sub Total', amount: '' },
        { key: 'directDiscount', label: 'Direct Discount Amount', amount: '' },
        { key: 'warSrcc', label: 'WAR/SRCC Amount', amount: '' },
        { key: 'netPremium', label: 'Net Premium', amount: '' },
      ]
))

// Same amount format as the marine schedule (e.g. 250,000.00).
const sumInsuredText = computed(() => {
  const value = props.data.sumInsured
  if (value === null || value === undefined) return ''
  const number = Number(String(value).replace(/,/g, ''))
  return value === '' || !Number.isFinite(number)
    ? value
    : number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
})

// Premium sentence under the wording, built from the schedule's total:
// collected from the insured, or returned to them on refund / cancellation endorsements.
const premiumWording = computed(() => {
  const raw = props.data.totalPremium
  if (raw === null || raw === undefined || String(raw).trim() === '') return ''
  const number = Number(String(raw).replace(/,/g, ''))
  if (!Number.isFinite(number)) return ''
  const amount = Math.round(Math.abs(number) * 100) / 100
  if (!(amount > 0)) return ''
  const figure = amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  const words = toWords(amount, { localeCode: 'en-IN', currency: true, ignoreDecimal: false })
    .replaceAll('Arab', 'Arba')
    .replaceAll('Kharab', 'Kharba')
  return props.data.isRefund
    ? `Consequently, a premium of Rs. ${figure} (${words}) has been refunded to the insured.`
    : `Consequently, an additional premium of Rs. ${figure} (${words}) has been collected from the insured.`
})

// Split the registered ending (e.g. "Insurance Company Limited") off the name so
// the footer prints it once, as written; "Insurance Limited" is the blank-form default.
const companyFooter = computed(() => {
  const fullName = String(props.data.companyName ?? '').trim()
  const match = fullName.match(
    /(^|\s+)((?:insurance\s+)?(?:company\s+)?(?:limited|ltd\.?)|insurance(?:\s+company)?)$/i,
  )
  if (!match) return { name: fullName, suffix: fullName ? '' : 'Insurance Limited' }
  return { name: fullName.slice(0, match.index), suffix: match[2] }
})
const agentDo = useScheduleAgentDo(() => props.data.agentNo ?? '')
</script>

<style scoped>
@import '../../../assets/marineSchedule.css';

.marine-endorsement {
  --rule: #111;
  padding: 10mm 12mm;
  font-size: 12.5px;
  line-height: 1.25;
}

.marine-endorsement.motor-compact-page.report-page:not(.report-cover) {
  padding: 0 1mm 3mm 3mm !important;
}
.marine-endorsement.motor-compact-page:not(.report-page) {
  padding: 0 1mm 3mm 3mm;
}


.endorsement-heading {
  margin: 0 0 6px;
}

.dotted-value {
  text-decoration: underline dotted;
  text-underline-offset: 3px;
}

.endorsement-frame {
  border: 2px solid var(--rule);
}

.split-row {
  display: grid;
  grid-template-columns: 52% 48%;
  border-bottom: 1px solid var(--rule);
}

.split-row > :first-child {
  border-right: 1px solid var(--rule);
}

.top-row > div,
.risk-row > div {
  padding: 4px 6px;
}

.top-row > div {
  min-height: 130px;
}

.risk-row > div {
  min-height: 230px;
}

.cell-title {
  margin: 0 0 4px;
  font-weight: 700;
}

.insured-line {
  margin: 0;
  min-height: 20px;
  padding-left: 6px;
  overflow-wrap: anywhere;
}

.line-label {
  display: inline-block;
  min-width: 26px;
}

.insured-group {
  margin-top: 8px;
}


.endorsement-details-cell :deep(.form-field) {
  min-height: 20px;
}

.risk-copy {
  margin: 4px 0 0;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.premium-cell {
  padding-right: 8px !important;
}

.premium-title {
  margin: 0 0 4px;
  padding: 3px 0;
  border-top: 2px solid #999;
  border-bottom: 2px solid #999;
  font-weight: 700;
  text-align: left;
}

.premium-heading {
  display: grid;
  grid-template-columns: 1fr 70px 100px;
  font-weight: 700;
}

.premium-heading .text-right {
  text-align: right;
}

.sum-voyage-row {
  display: grid;
  grid-template-columns: 34% 33% 33%;
  padding: 2px 20px;
  border-bottom: 1px solid var(--rule);
}

.inline-field strong {
  font-weight: 600;
  margin-right: 12px;
}

.bill-row {
  /* Narrower left column so long bill and receipt numbers fit on the right. */
  grid-template-columns: 10% 90%;
  border-bottom: 2px solid var(--rule);
}

.bill-details {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 2px 12px;
}

/* Keep each label with its value on one line (bill numbers are long). */
.bill-details span {
  white-space: nowrap;
}

.wording-body {
  min-height: 360px;
  padding: 6px;
  border-bottom: 1px solid var(--rule);
}

.wording-copy {
  margin: 0;
  line-height: 1.35;
  text-align: justify;
  white-space: pre-line;
}

.subject-note {
  margin: 0;
  padding: 2px 4px;
}

.endorsement-footer {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  padding: 6px 4px 0;
}

.endorsement-footer p {
  margin: 0;
}

.footer-sign {
  width: 48%;
}

.on-behalf {
  display: flex;
  gap: 6px;
  align-items: baseline;
}

.authorization {
  min-height: 78px;
  margin-top: 10px;
}

.authorization p {
  margin: 0 0 2px;
}

.authorization :deep(.form-field) {
  min-height: 19px;
}

@media print {
  .marine-endorsement {
    break-inside: avoid;
    print-color-adjust: exact;
  }
}
</style>
