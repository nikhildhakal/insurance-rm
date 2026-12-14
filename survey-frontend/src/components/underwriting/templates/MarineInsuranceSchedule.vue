<template>
  <article class="marine-schedule watermarked-schedule" lang="en">
        <header class="schedule-header">
            <h1>{{ data.companyName ?? "........................ Insurance Company Limited"}}</h1>
            <div class="company-details">
                <p><strong>Address:</strong> {{data.companyAddress ?? "................................................................................................"}}</p>
                <div class="contact-row">
                    <span><strong>Phone:</strong> {{data.companyPhone ?? "........................"}}</span>
                    <span><strong>Fax:</strong> {{data.companyFax ?? "........................"}}</span>
                    <span><strong>Email:</strong> {{data.companyEmail ?? "......................."}}</span>
                </div>
            </div>
        </header>

        <section class="schedule-introduction">
            <p>WHEREAS the ASSURED named in the schedule hereto has represented to {{ data.companyName ?? "........................ Insurance Company Limited"}} (hereinafter called the "Company") that they are interested or duly authorized to make the insurance mentioned and described and have paid the premium hereinafter stated.</p>
            <p>{{ data.companyName ?? "........................ Insurance Company Limited"}}</p>
            <p>THE COMPANY HEREBY PROMISES AND AGREES with the Assured, Executors, Administrators and Assigns that the Company will insure against loss, damage, liability or loss expenses subject to the clauses, endorsements, conditions and warranties contained in this schedule.</p>
        </section>

        <div class="schedule-caption">MARINE INSURANCE SCHEDULE</div>

        <section class="schedule-grid ruled-section">
            <div class="schedule-main-column">
                <div class="two-field-row ruled-bottom">
                    <FormField label="Date of Issue" :value="data.issueDate" />
                    <FormField label="Issued At" :value="data.issuePlace" />
                </div>
                <div class="assured-panel ruled-bottom">
                    <FormField label="Policy Number" :value="data.policyNumber" :border-bottom="true" />
                    <FormField label="Name of the Assured" bold />
                    <template v-for="(line, index) in [data.bankFinance, data.bankFinanceAddress, data.insuredName, data.insuredAddress]" :key="index">
                        <p v-if="line" class="assured-line">{{ line }}</p>
                    </template>
                </div>
                <div class="insured-value-panel ruled-bottom">
                    <FormField label="Invoice Value" suffix="US$" :value="data.invoiceValue" numeric />
                    <FormField label="Incidental Cost" :rate="`${data.incidental_cost_percent}`" suffix="US$" :value="data.incidentalCost" numeric />
                    <FormField label="Tolerance" :rate="`${data.tolerance_percent}`" suffix="US$" :value="data.tolerance" numeric />
                    <FormField label="Duty" :rate="`${data.duty_percent}`" suffix="US$" :value="data.duty" numeric />
                    <FormField label="Sum Insured" suffix="US$" :value="data.total" numeric />
                    <div class="form-field exchange-rate-field">
                        <span class="field-label">Exchange Rate:</span>
                        <span class="field-value">US$ 1 = {{ data.exchangeRate }}</span>
                    </div>
                </div>
                <div class="total-panel ruled-bottom">
                    <FormField label="Total" suffix="NPR" bold :value="data.sumInsured" numeric />
                </div>
                <div class="words-panel">
                    <FormField label="In Words" multiline value-align="left" :value="data.inWords" />
                </div>
            </div>

            <div class="schedule-premium-column">
                <div class="questionnaire-panel">
                    <FormField label="Date of Questionnaire" :value="data.questionnaireDate" :border-bottom="true" />
                    <FormField label="Agent / D.O." :value="agentDo" :border-bottom="true" />
                </div>
                <div class="reference-panel ruled-bottom">
                    <FormField label="Debit Note No." :value="data.debitNoteNo" />
                    <FormField label="VAT Bill No." :value="data.vatBillNo" />
                    <FormField label="Receipt No." :value="data.receiptNumber" />
                </div>
                <div class="premium-panel ruled-bottom">
                    <div class="premium-panel-inner">
                        <div class="premium-heading"><span>Premium</span><span>Rate</span><span class="text-right">Amount</span></div>
                        <MarinePremiumField
                            v-for="(premium, index) in data.premiumRows"
                            :key="premium.key ?? index"
                            :label="premium.label"
                            :rate="premium.rate"
                            :value="premium.amount"
                            :has-border-bottom="index === data.premiumRows.length - 1"
                        />
                        <MarinePremiumField label="Stamp Duty" :value="data.stampDuty" />
                        <MarinePremiumField label="VAT Amount" :value="data.vatAmount" :has-border-bottom="true" />
                        <MarinePremiumField label="Total Premium" bold :value="data.totalPremium" />
                    </div>
                </div>
                <div class="authorization-panel">
                    <FormField label="Authorized Signature" multiline />
                </div>
            </div>
        </section>

        <section class="continuation-section ruled-section">
            <div class="subject-panel ruled-bottom no-top-border">
                <FormField label="Subject Matter Insured" multiline :value="data.subjectMatterInsured" />
                <FormField label="Packed In Standard" multiline :value="data.packedInStandard" />
            </div>
            <div class="voyage-panel ruled-bottom">
                <FormField label="Marks & Nos" :value="data.marksAndNos" :border-bottom="true" />
                <div class="two-field-row">
                    <FormField label="Voyage From" :value="data.voyageFrom" />
                    <FormField label="Voyage From Date" :value="data.voyageFromDate" />
                </div>
                <div class="two-field-row">
                    <FormField label="Voyage To" :value="data.voyageTo" :border-bottom="true" />
                    <FormField label="Voyage To Date" :value="data.voyageToDate" :border-bottom="true" />
                </div>
                <FormField label="Invoice/LC NO & Date" :value="data.invoiceLcNoAndDate" :border-bottom="true" />
                <FormField label="B/L, AWB, C/N, R/R NO & Date" :value="data.blAwbCnRrNoAndDate" :border-bottom="true" />
                <FormField label="Vessel & /or Conveyance" :value="data.vesselConveyanceAir" :border-bottom="true" />
                <FormField label="Estimated Date of Departure" :value="data.dispatchedOn" />
            </div>
            <div class="clauses-panel ruled-bottom">
                <p class="panel-label">Terms of Insurance: Subject to the following clauses listed and attached hereto and printed warranties below:</p>
                <div class="clause-list">
                    <div>
                        <p>1. Institute Cargo Clauses (A/B/C)</p>
                        <p>2. Institute Cargo Clauses (Air)</p>
                        <p>3. Institute Theft, Pilferage or Non-delivery Clauses</p>
                        <p>4. Institute War Clauses (Cargo)</p>
                        <p>5. Institute War Clauses (Air Cargo)</p>
                    </div>
                    <div>
                        <p>6. Institute War Cancellation Clauses</p>
                        <p>7. Institute Strikes Clauses (Cargo)</p>
                        <p>8. Institute Strikes Clauses (Air Cargo)</p>
                        <p>9. Inland Transit (Rail or Road) Clauses (A/B)</p>
                        <p>10. Strike, Riots & Civil-commotion Clauses</p>
                    </div>
                    <div>
                        <p>11. Institute Replacement Clauses</p>
                        <p>12. Institute Radioactive Contamination Exclusion Clauses</p>
                        <p>13. Institute Classification Clauses</p>
                        <p>14. Institute Standard Conditions for Cargo Contracts</p>
                        <p>15. Institute Frozen Meat Clauses (A)-24 hours breakdown</p>
                        <p>16. Termination of Transit Clause (Terrorism)</p>
                    </div>
                </div>
            </div>
            <div class="warranty-panel ruled-bottom">
                <FormField label="Warranties" :value="data.specialConditionWarranties" valueAlign="left" :border-bottom="true" />
                <FormField label="Deductible Excess" :value="data.deductibleExcess" :border-bottom="true" />
                <FormField label="Surveyor Name" :value="data.surveyorName" />
            </div>
            <div class="claim-panel ruled-bottom">
                <p>In the event of loss or damage which may involve a claim under the Insurance, immediate notice thereof and application for the survey should be given to:</p>
                <FormField label="Claims payable at" :value="data.claimsPayableAt" />
            </div>
            <p class="closing-statement">IN WITNESS WHEREOF the undersigned being duly authorised by the Directors of the Company and on the behalf of the Company has hereunto set his hand.</p>
        </section>
    </article>
</template>

<script setup>
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import FormField from '../helpers/MarineFormField.vue'
import MarinePremiumField from '../helpers/MarinePremiumField.vue'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
})

const agentDo = useScheduleAgentDo(() => props.data.agentNo)
</script>

<style scoped>
@import '../../../assets/marineSchedule.css';

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child)) {
  display: grid;
  grid-template-columns: 150px 130px 36px;
  justify-content: start;
  column-gap: 8px;
}

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-label) {
  grid-column: 1;
}

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-space),
.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-value) {
  grid-column: 2;
  grid-row: 1;
}

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-space) {
  align-self: stretch;
  order: initial;
}

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-value) {
  z-index: 1;
  align-self: end;
  justify-self: end;
  order: initial;
  min-width: 0;
  background: #fff;
}

.marine-schedule .insured-value-panel :deep(.form-field:not(:last-child) .field-suffix) {
  grid-column: 3;
  grid-row: 1;
  order: initial;
  margin-left: 0;
}

.marine-schedule .total-panel :deep(.form-field) {
  display: grid;
  grid-template-columns: 150px 130px 36px;
  justify-content: start;
  column-gap: 8px;
}

.marine-schedule .total-panel :deep(.field-label) {
  grid-column: 1;
}

.marine-schedule .total-panel :deep(.field-space),
.marine-schedule .total-panel :deep(.field-value) {
  grid-column: 2;
  grid-row: 1;
}

.marine-schedule .total-panel :deep(.field-space) {
  align-self: stretch;
  order: initial;
}

.marine-schedule .total-panel :deep(.field-value) {
  z-index: 1;
  align-self: end;
  justify-self: end;
  order: initial;
  min-width: 0;
  background: #fff;
}

.marine-schedule .total-panel :deep(.field-suffix) {
  grid-column: 3;
  grid-row: 1;
  order: initial;
  margin-left: 0;
}

/* Compact sizing so the whole schedule fits on one A4 page. */
.marine-schedule {
  font-size: 12.5px;
  line-height: 1.2;
}

.marine-schedule .schedule-header h1 {
  margin-bottom: 3px;
  font-size: 19px;
}

.marine-schedule .company-details p,
.marine-schedule .schedule-introduction p {
  margin-bottom: 1px;
}

.marine-schedule .schedule-introduction {
  margin-top: 4px;
  font-size: 11px;
}

.marine-schedule .schedule-caption {
  margin: 4px 0;
}

.marine-schedule :deep(.form-field),
.marine-schedule :deep(.premium-field),
.marine-schedule :deep(.premium-heading) {
  min-height: 17px;
}

.marine-schedule :deep(.form-field) {
  padding-top: 1px;
  padding-bottom: 1px;
}

.marine-schedule :deep(.assured-panel),
.marine-schedule :deep(.reference-panel) {
  min-height: 0;
}

.marine-schedule .reference-panel {
  padding: 6px 0 4px;
}

.marine-schedule .insured-value-panel,
.marine-schedule .total-panel {
  padding: 2px 0;
  line-height: 16px;
}

.marine-schedule .words-panel {
  min-height: 0;
}

.marine-schedule .words-panel :deep(.form-field.is-multiline),
.marine-schedule .subject-panel :deep(.form-field.is-multiline) {
  min-height: 30px;
}

.marine-schedule .warranty-panel :deep(.form-field:first-child) {
  min-height: 17px;
}

.marine-schedule .premium-panel {
  padding: 2px 0;
}

.marine-schedule .authorization-panel,
.marine-schedule .authorization-panel :deep(.form-field.is-multiline) {
  min-height: 50px;
}

.marine-schedule .continuation-section {
  font-size: 11.5px;
}

.marine-schedule .clause-list p {
  margin-bottom: 0;
}

/* Grow with the content so long names and addresses are never cut off. */
.marine-schedule .assured-panel,
.marine-schedule .reference-panel {
  height: auto;
}

.marine-schedule .assured-line {
  margin: 0;
  padding: 2px 5px;
  overflow-wrap: anywhere;
}

.marine-schedule .exchange-rate-field {
  gap: 6px;
}

.marine-schedule .exchange-rate-field .field-label,
.marine-schedule .exchange-rate-field .field-value {
  flex: 0 0 auto;
  order: initial;
}
</style>
