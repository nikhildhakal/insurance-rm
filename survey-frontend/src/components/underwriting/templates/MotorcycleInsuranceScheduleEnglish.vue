<template>
    <article class="motorcycle-schedule-en" lang="en">
        <div v-if="watermark" class="schedule-watermark" aria-hidden="true">SPECIMEN COPY</div>
<ScheduleCompanyHeading :data="companyHeadingData" language="en" />        <header class="schedule-title">{{ productTitle }} Schedule</header>

        <section class="top-grid ruled-section">
            <div class="insured-details form-cell">
                <p class="insured-heading">Name and address of the Insured:</p>
                <p v-if="data.bankFinance" class="insured-value">{{ display(data.bankFinance) }}</p>
                <p v-if="data.bankFinanceAddress" class="insured-value">{{ display(data.bankFinanceAddress) }}</p>
                <p class="insured-value">{{ display(data.insuredName) }}</p>
                <p class="insured-value">{{ display(data.insuredAddress) }}</p>
                <br />
                <ScheduleField v-if="data.insuredOccupation" english-value label="Occupation" :value="data.insuredOccupation" />
                <ScheduleField v-if="data.insuredPhoneNumber" english-value label="Phone No." :value="data.insuredPhoneNumber" />
            </div>

            <div class="policy-details">
                <ScheduleRow class="policy-number-row" label="Policy No." :value="data.policyNumber" english />
                <ScheduleRow english label="Type of Policy" :value="policyTypeText" />
                <ScheduleRow english label="Name of Proposer" :value="data.proposerName" />
                <ScheduleRow english label="Date of Proposal" :value="formatFieldValue('date', data.proposalDate)" />
                <ScheduleRow english label="Place of Issue" :value="data.issuePlace" />
                <ScheduleRow english label="Date of Issue" :value="formatFieldValue('date', data.issueDate)" />
                <ScheduleRow english label="Risks Covered" :value="data.coveredRisks" />
                <ScheduleRow english label="Risk Commencement Date" :value="formatFieldValue('date', data.riskStartDate)" />
                <ScheduleRow english label="Time" :value="data.riskStartTime" />
                <ScheduleRow english label="Agent / D.O." :value="agentDo" />
                <ScheduleRow english label="Period of Insurance" :value="periodText" />
            </div>
        </section>

        <section class="premium-grid ruled-section">
            <div class="territory-cell form-cell">
                <p class="territory-copy">
                    <strong>Geographical Area:</strong> Nepal, India, Bhutan,<br />
                    Bangladesh and the Tibet Autonomous Region of China
                </p>
                <div class="receipt-details">
                    <ScheduleField english-value label="Receipt No." :value="data.receiptNumber" />
                    <div class="receipt-date-time">
                        <ScheduleField english-value label="Receipt Date" :value="formatFieldValue('date', data.receiptDate)" />
                        <ScheduleField english-value label="Receipt Time" :value="data.receiptTime" />
                    </div>
                </div>
            </div>

            <div class="premium-cell form-cell">
                <h2 class="section-label">Premium</h2>
                <PremiumLine
                    v-for="(line, index) in premiumLines"
                    :key="`${line.label}-${index}`"
                    english
                    plain
                    :label="line.label"
                    :value="display(line.amount)"
                />
                <PremiumLine english plain label="Stamp Duty" :value="money(data.ticketFee)" />
                <PremiumLine english plain :label="`${display(data.vatRate, '......')} % VAT`" :value="money(data.vatAmount)" />
                <PremiumLine english plain label="Total Premium" :value="money(data.totalPremium)" strong bordered />
            </div>
        </section>

        <section class="vehicle-section ruled-section">
            <h2 class="vehicle-title">Particulars of the Vehicle Covered by the Policy</h2>
            <div class="vehicle-grid">
                <div class="form-cell vehicle-column">
                    <ScheduleField english-value label="Engine No." :value="data.engineNumber" />
                    <ScheduleField english-value label="Chassis No." :value="data.chassisNumber" />
                    <ScheduleField english-value label="Registration No." :value="registrationNumberText" />
                    <ScheduleField english-value label="Manufacturer" :value="data.manufacturer" />
                    <ScheduleField english-value label="Make" :value="data.make" />
                    <ScheduleField english-value label="Model" :value="data.model" />
                </div>
                <div class="form-cell vehicle-column">
                    <ScheduleField english-value label="Year of Manufacture" :value="data.manufacturedYear" />
                    <ScheduleField english-value label="Cubic Capacity (cc)" :value="data.cubicCapacity" />
                    <ScheduleField english-value label="Registration Date" :value="formatFieldValue('date', data.registrationDate)" />
                    <PremiumLine english plain label="Declared Value of Vehicle excluding Accessories" :value="data.vehicleDeclaredValue" />
                    <PremiumLine english plain label="Declared Value of Accessories" :value="data.accessoriesDeclaredValue" />
                    <PremiumLine english plain label="Total Declared Value" :value="data.totalDeclaredValue" />
                </div>
            </div>
            <div v-if="vehicleDetailFields.length" class="use-limit">
                <div v-for="field in vehicleDetailFields" :key="field.value" class="policy-form-section">
                    <h2 v-if="field.title" class="section-label">{{ display(field.title) }}</h2>
                    <p>{{ display(field.content) }}</p>
                </div>
            </div>
        </section>

        <section class="calculation-section ruled-section">
            <p v-if="premiumCalculationField">
                <strong v-if="premiumCalculationField.title" class="underlined">{{ display(premiumCalculationField.title) }}</strong>
                {{ display(premiumCalculationField.content) }}
            </p>
            <div class="excess-row">
                <ScheduleField english-value label="Compulsory Excess" :value="data.compulsoryExcess" bold />
                <ScheduleField english-value label="Voluntary Excess" :value="data.voluntaryExcess" bold />
            </div>
            <ScheduleField
                v-if="attachedConfirmationField"
                :label="attachedConfirmationField.title"
                :value="attachedConfirmationContent"
                english-value
                bold
            />
            <p v-if="warrantyTemplateText" class="warranty-template-text">{{ display(warrantyTemplateText) }}</p>
        </section>

        <footer class="schedule-footer">
            <p v-if="disclaimerField" class="disclaimer">
                <strong v-if="disclaimerField.title">{{ display(disclaimerField.title) }} </strong>{{ display(disclaimerField.content) }}
            </p>
            <div class="authorization">
                <p>Authorized Officer on behalf of the Insurer -</p>
                <ScheduleField english-value label="Signature" :value="data.authorizedSignature" />
                <ScheduleField english-value label="Name" :value="data.authorizedName" />
                <ScheduleField english-value label="Stamp" :value="data.authorizedStamp" />
                <ScheduleField english-value label="Designation" :value="data.authorizedDesignation" />
            </div>
        </footer>
    </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import {
    getPolicyFormFieldsByPlacement,
    resolvePolicyFormFieldsForSchedule,
} from '@/components/policies/data/policyFormFields'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { stripNepaliParenthetical } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import PremiumLine from '../helpers/PremiumLine.vue'
import ScheduleField from '../helpers/ScheduleField.vue'
import ScheduleRow from '../helpers/ScheduleRow.vue'
import { warrantyText } from '@/lib/warrantyTemplateText'

// English twin of MotorcycleInsuranceSchedule.vue: same layout, English labels and Latin digits.
const props = defineProps({
    data: {
        type: Object,
        default: () => ({}),
    },
    selectedProduct: {
        type: Object,
        default: () => ({})
    },
    watermark: {
        type: Boolean,
        default: true,
    },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const display = (value, fallback = '') => toEnglishDigits(value ?? fallback)
const money = (value) => (value === '' || value === null || value === undefined ? '' : toEnglishDigits(value))
const policyTypeText = computed(() => display(props.data.motorcycleInsuranceType))
const productTitle = computed(() => {
    const name = stripNepaliParenthetical(String(props.selectedProduct?.product_name ?? ''))
        .replace(/\s*policy\s*$/i, '')
        .trim()
    return `${name || 'Motorcycle Insurance'} Policy`
})
const registrationNumberText = computed(() => {
    const registration = props.data.registrationNumber
    return registration && typeof registration === 'object' ? registration.display || '' : registration
})

const policyFormFields = computed(() => (
    props.data.policyFormFields ?? resolvePolicyFormFieldsForSchedule(undefined)
))
const vehicleDetailFields = computed(() => (
    getPolicyFormFieldsByPlacement(policyFormFields.value, 'vehicle_details')
))
const premiumCalculationField = computed(() => policyFormFields.value.premium_calculation)
const attachedConfirmationField = computed(() => policyFormFields.value.attached_confirmation_numbers)
const attachedConfirmationContent = computed(() => {
    const warranties = props.data.warranties
    const endorsementCodes = warranties?.warranty_template_endorsement_codes
    if (warranties?.warranty_template_id && Array.isArray(endorsementCodes) && endorsementCodes.length) {
        return endorsementCodes.join(', ')
    }

    return attachedConfirmationField.value?.content
})
const disclaimerField = computed(() => policyFormFields.value.disclaimer)
// Warranty Template text from the policy's Warranties step; falls back to the Nepali text when no English one is saved.
const warrantyTemplateText = computed(() => warrantyText(props.data.warranties, 'warranty_template', 'en'))

const premiumLines = computed(() => (
    Array.isArray(props.data.premiumLines) && props.data.premiumLines.length
        ? props.data.premiumLines
        : []
))

const periodText = computed(() => {
    if (props.data.policyPeriod) return formatFieldValue('date', props.data.policyPeriod)

    const from = display(formatFieldValue('date', props.data.policyPeriodFrom), '................')
    const to = display(formatFieldValue('date', props.data.policyPeriodTo), '................')
    return `From ${from} to ${to}`
})

const agentDo = useScheduleAgentDo(() => props.data.agentDetails)
</script>

<style scoped>
.motorcycle-schedule-en {
    --rule: #202020;
    width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
    color: #111;
    background: #fff;
    font-family: 'Arial', 'Helvetica', sans-serif;
    font-size: 13px;
    line-height: 1.18;
    padding: 0 1mm 3mm 3mm;
    position: relative;
    isolation: isolate;
}

/* The PDF exporter adds .report-page, whose global padding otherwise compounds this page inset. */
.motorcycle-schedule-en.report-page:not(.report-cover) {
    padding: 0 1mm 3mm 3mm !important;
}

.schedule-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    z-index: 0;
    color: #555;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 46px;
    font-weight: 700;
    letter-spacing: 2px;
    opacity: 0.15;
    pointer-events: none;
    transform: translate(-50%, -50%) rotate(-45deg);
    white-space: nowrap;
}

.motorcycle-schedule-en > :not(.schedule-watermark) {
    position: relative;
    z-index: 1;
}

.schedule-title {
    padding: 2px 6px 1px;
    text-align: center;
    font-size: 20px;
    font-weight: 700;
}

.policy-number-row :deep(.field-label) {
    flex: 0 0 auto;
}

.policy-number-row :deep(.field-separator) {
    margin-left: 4px;
}

.policy-number-row :deep(.field-value) {
    padding-left: 0;
}

.ruled-section {
    border: 1px solid var(--rule);
}

.top-grid,
.premium-grid,
.vehicle-grid {
    display: grid;
    grid-template-columns: 38% 62%;
}

.top-grid,
.premium-grid,
.vehicle-section,
.calculation-section {
    border-bottom: 0;
}

.form-cell {
    padding: 2px 5px;
}

.top-grid > :first-child,
.premium-grid > :first-child,
.vehicle-grid > :first-child {
    border-right: 1px solid var(--rule);
}

.insured-details {
    min-height: 170px;
}

.insured-heading {
    min-height: 21px;
    margin: 0;
    font-weight: 700;
}

.insured-value {
    min-height: 21px;
    margin: 0;
    overflow-wrap: anywhere;
}

.territory-cell {
    min-height: 165px;
    display: flex;
    flex-direction: column;
}

.territory-copy {
    margin: 0 -5px 2px;
    padding: 2px 5px 2px;
    border-bottom: 1px solid var(--rule);
    line-height: 1.35;
}

.receipt-details {
    margin-top: 5px;
}

.receipt-date-time {
    display: block;
}

.premium-cell {
    padding-top: 3px;
}

.section-label {
    margin: 0 0 2px;
    font-size: inherit;
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 3px;
}

.vehicle-title {
    margin: 0;
    padding: 0 5px;
    border-bottom: 1px solid var(--rule);
    text-align: center;
    font-size: 15px;
    font-weight: 700;
    padding: 5px 5px 0px 5px;
}

.vehicle-column {
    min-height: 116px;
    padding: 5px 5px;
}

.vehicle-column .schedule-field {
    min-height: 19px;
}

.use-limit {
    padding: 5px 5px 2px;
    border-top: 1px solid var(--rule);
}

.use-limit p {
    margin: 0;
    line-height: 1.22;
    text-align: justify;
    white-space: pre-line;
}

.policy-form-section + .policy-form-section {
    margin-top: 1px;
}

.calculation-section {
    min-height: 58px;
    padding: 5px 5px;
}

.calculation-section > p {
    margin: 0 0 2px;
}

.underlined {
    text-decoration: underline;
    text-underline-offset: 3px;
}

.excess-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.calculation-section .schedule-field {
    min-height: 20px;
}

.calculation-section > .warranty-template-text {
    margin: 2px 0 0;
    line-height: 1.3;
    text-align: justify;
    white-space: pre-line;
}

.schedule-footer {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 48%;
    align-items: start;
    border-top: 1px solid var(--rule);
    padding: 5px 0px;
}

.disclaimer {
    margin: 0;
    padding: 2px 5px 1px;
    text-align: left;
    line-height: 1.25;
}

.authorization {
    min-height: 78px;
    padding: 0 5px;
}

.authorization p {
    margin: 0 0 2px;
}

.authorization .schedule-field {
    min-height: 19px;
}

@media (max-width: 700px) {
    .motorcycle-schedule-en {
        min-width: 680px;
        font-size: 14px;
    }

    .schedule-title {
        font-size: 21px;
    }
}

@media print {
    .motorcycle-schedule-en {
        width: 100%;
        max-width: none;
        font-size: 12px;
        break-inside: avoid;
        print-color-adjust: exact;
    }

    .schedule-title {
        padding-top: 0;
        font-size: 18px;
    }

    .insured-details {
        min-height: 178px;
    }

    .territory-cell {
        min-height: 176px;
    }

    .vehicle-column {
        min-height: 122px;
    }

    .premium-line {
        min-height: 20px;
        font-size: 11px;
    }

    .schedule-row,
    .schedule-field {
        min-height: 21px;
    }
}
</style>
