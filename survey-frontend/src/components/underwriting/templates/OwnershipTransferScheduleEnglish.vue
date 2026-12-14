<template>
  <!-- English version of the motor ownership transfer schedule; same layout as the English endorsement schedule. -->
  <article class="marine-schedule transfer-endorsement-en watermarked-schedule" lang="en">
        <header class="endorsement-company">
            <h1>{{ data.companyName ?? "" }}</h1>
            <p><strong>Head Office:</strong> {{ data.companyAddress ?? "" }}</p>
            <p class="contact-row">
                <span><strong>Tel:</strong> {{ data.companyPhone ?? "" }}</span>
                <span><strong>Fax no.:</strong> {{ data.companyFax ?? "" }}</span>
                <span><strong>Email:</strong> {{ data.companyEmail ?? "" }}</span>
            </p>
        </header>

        <p class="endorsement-heading">
            <strong>TRANSFER ENDORSEMENT</strong> attached to and forming part of Policy No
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
                    <FormField label="Risk Expiry Date" :value="data.riskExpiryDate ?? ''" />
                </div>
            </section>

            <section class="split-row risk-row">
                <div class="risk-cell">
                    <p class="cell-title">Risk and Situation</p>
                    <p class="risk-copy">{{ data.riskAndSituation ?? '' }}</p>
                </div>

                <div class="premium-cell">
                    <div class="premium-heading"><span>Risks Covered</span><span class="text-right">Premium Rs.</span></div>
                    <MarinePremiumField
                        v-for="(premium, index) in premiumRows"
                        :key="premium.key ?? index"
                        :label="premium.label"
                        :value="amountText(premium.amount)"
                    />
                    <MarinePremiumField label="Sub Total" :value="amountText(data.subTotal)" :has-border-bottom="true" />
                    <MarinePremiumField label="Stamp Duty" :value="amountText(data.stampDuty)" />
                    <MarinePremiumField :label="`${data.vatRate ?? 13} % VAT`" :value="amountText(data.vatAmount)" :has-border-bottom="true" />
                    <MarinePremiumField label="Total" bold :value="amountText(data.totalPremium)" />
                </div>
            </section>

            <section class="sum-row">
                <span class="inline-field"><strong>Sum Insured</strong> {{ sumInsuredText }}</span>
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
                <!-- Transfer wording comes from the policy's General Template (warranties step). -->
                <p v-if="data.endorsementWording" class="wording-copy">{{ data.endorsementWording }}</p>
                <p v-if="feeText" class="wording-copy fee-note">
                    As stated above, a transfer fee of Rs. {{ feeText }} has been collected from the Insured.
                </p>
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
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import FormField from '../helpers/MarineFormField.vue'
import MarinePremiumField from '../helpers/MarinePremiumField.vue'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
})

const amountText = (value) => {
  if (value === null || value === undefined || value === '') return ''
  const number = Number(String(value).replace(/,/g, ''))
  return Number.isFinite(number)
    ? number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : String(value)
}

// A single transfer fee row when no breakdown is supplied.
const premiumRows = computed(() => (
  Array.isArray(props.data.premiumRows) && props.data.premiumRows.length
    ? props.data.premiumRows
    : [{ key: 'transferFee', label: 'Transfer Fee', amount: props.data.transferFee ?? '' }]
))

const sumInsuredText = computed(() => amountText(props.data.sumInsured))
const feeText = computed(() => amountText(props.data.totalPremium))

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

.transfer-endorsement-en {
  --rule: #111;
  padding: 0 1mm 3mm 3mm;
  font-size: 12.5px;
  line-height: 1.25;
}

.transfer-endorsement-en.report-page:not(.report-cover) {
  padding: 0 1mm 3mm 3mm !important;
}

/* Centred like the Nepali schedules. */
.endorsement-company {
  text-align: center;
  margin-bottom: 14px;
}

.endorsement-company h1 {
  margin: 0;
  /* A little larger than the address and contact lines below it. */
  font-size: 14.5px;
  font-weight: 700;
}

.endorsement-company p {
  margin: 0;
  font-weight: 600;
}

.endorsement-company .contact-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  /* No commas between the English items, so a wider gap. */
  gap: 14px;
  padding-left: 0;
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

.premium-heading {
  display: flex;
  justify-content: space-between;
  margin: 0 0 4px;
  padding: 3px 0;
  border-top: 2px solid #999;
  border-bottom: 2px solid #999;
  font-weight: 700;
}

.sum-row {
  padding: 2px 6px;
  border-bottom: 1px solid var(--rule);
}

.inline-field strong {
  font-weight: 600;
  margin-right: 12px;
}

.bill-row {
  /* Narrow left column so long bill and receipt numbers fit on the right. */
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
  margin: 0 0 6px;
  line-height: 1.35;
  text-align: justify;
  white-space: pre-line;
}

/* Gap only when the fee line follows the General Template wording. */
.wording-copy + .fee-note {
  margin-top: 40px;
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
  .transfer-endorsement-en {
    break-inside: avoid;
    print-color-adjust: exact;
  }
}
</style>
