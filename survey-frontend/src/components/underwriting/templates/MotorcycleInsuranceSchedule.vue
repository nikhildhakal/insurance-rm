<template>
    <article class="motorcycle-schedule" lang="ne">
        <div v-if="watermark" class="schedule-watermark" aria-hidden="true">SPECIMEN COPY</div>
<ScheduleCompanyHeading :data="companyHeadingData" language="ne" />        <header class="schedule-title">{{ productNameNp }} बीमालेखको तालिका (सेड्युल)</header>

        <section class="top-grid ruled-section">
            <div class="insured-details form-cell">
                <p class="insured-heading">बीमितको नाम थर तथा ठेगाना:</p>
                <p v-if="data.bankFinance" class="insured-value">{{ display(data.bankFinance) }}</p>
                <p v-if="data.bankFinanceAddress" class="insured-value">{{ display(data.bankFinanceAddress) }}</p>
                <p class="insured-value">{{ display(data.insuredName) }}</p>
                <p class="insured-value">{{ display(data.insuredAddress) }}</p>
                <br />
                <ScheduleField v-if="data.insuredOccupation" label="पेशा" :value="data.insuredOccupation" />
                <ScheduleField v-if="data.insuredPhoneNumber" label="फोन नं." :value="data.insuredPhoneNumber" />
            </div>

            <div class="policy-details">
                <ScheduleRow class="policy-number-row" label="बीमालेख नं." :value="data.policyNumber" english />
                <ScheduleRow label="बीमालेखको किसिम" :value="policyTypeText" />
                <ScheduleRow label="प्रस्तावकको नाम" :value="data.proposerName" />
                <ScheduleRow label="बीमा प्रस्ताव भएको मिति" :value="formatFieldValue('date', data.proposalDate)" />
                <ScheduleRow label="बीमालेख जारी भएको स्थान" :value="data.issuePlace" />
                <ScheduleRow label="बीमालेख जारी भएको मिति" :value="formatFieldValue('date', data.issueDate)" />
                <ScheduleRow label="रक्षावरण गरिएका जोखिमहरु" :value="data.coveredRisks" />
                <ScheduleRow label="जोखिम वहन गर्न शुरु हुने मिति" :value="formatFieldValue('date', data.riskStartDate)" />
                <ScheduleRow label="समय" :value="data.riskStartTime" />
                <ScheduleRow label="अभिकर्ता / वि. अ." :value="agentDo || 'अ.प्र.'" />
                <ScheduleRow label="बीमा अवधि" :value="periodText" />
            </div>
        </section>

        <section class="premium-grid ruled-section">
            <div class="territory-cell form-cell">
                <p class="territory-copy">
                    <strong>लागू हुने भौगोलिक क्षेत्र:</strong> नेपाल, भारत, भुटान,<br />
                    बंगलादेश र चीनको स्वशासित क्षेत्र तिब्बत
                </p>
                <div class="receipt-details">
                    <ScheduleField label="रसिद नं." :value="data.receiptNumber" />
                    <div class="receipt-date-time">
                        <ScheduleField label="रसिदको मिति" :value="formatFieldValue('date', data.receiptDate)" />
                        <ScheduleField label="रसिदको समय" :value="data.receiptTime" />
                    </div>
                </div>
            </div>

            <div class="premium-cell form-cell">
                <h2 class="section-label">बीमाशुल्क</h2>
                <PremiumLine
                    v-for="(line, index) in premiumLines"
                    :key="`${line.label}-${index}`"
                    :label="line.label"
                    :value="display(line.amount)"
                />
                <PremiumLine label="टिकट" :value="money(data.ticketFee)" />
                <PremiumLine :label="`${display(data.vatRate, '......')} % मूल्य अभिवृद्धि कर`" :value="money(data.vatAmount)" />
                <PremiumLine label="कुल बीमाशुल्क" :value="money(data.totalPremium)" strong bordered />
            </div>
        </section>

        <section class="vehicle-section ruled-section">
            <h2 class="vehicle-title">बीमालेखले रक्षावरण गरेको सवारी साधनको</h2>
            <div class="vehicle-grid">
                <div class="form-cell vehicle-column">
                    <ScheduleField label="ईन्जिन नं." :value="data.engineNumber" />
                    <ScheduleField label="च्यासिस नं." :value="data.chassisNumber" />
                    <ScheduleField label="दर्ता नं." :value="registrationNumberText" />
                    <ScheduleField label="बनाउने कम्पनी" :value="data.manufacturer" />
                    <ScheduleField label="बनोट" :value="makeText" />
                    <ScheduleField label="मोडेल" :value="data.model" />
                </div>
                <div class="form-cell vehicle-column">
                    <ScheduleField label="बनेको वर्ष" :value="data.manufacturedYear" />
                    <ScheduleField label="घन क्षमता (क्यूविक क्यापासिटी)" :value="data.cubicCapacity" />
                    <ScheduleField label="दर्ता मिति" :value="formatFieldValue('date', data.registrationDate)" />
                    <PremiumLine label="सरसामान बाहेक सवारी साधनको घोषित मूल्य" :value="data.vehicleDeclaredValue" />
                    <PremiumLine label="सरसामानको घोषित मूल्य" :value="data.accessoriesDeclaredValue" />
                    <PremiumLine label="जम्मा घोषित मूल्य" :value="data.totalDeclaredValue" />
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
                <ScheduleField label="अनिवार्य अधिक" :value="data.compulsoryExcess" bold />
                <ScheduleField label="स्वेच्छिक अधिक" :value="data.voluntaryExcess" bold />
            </div>
            <ScheduleField
                v-if="attachedConfirmationField"
                :label="attachedConfirmationField.title"
                :value="attachedConfirmationContent"
                bold
            />
            <p v-if="warrantyTemplateText" class="warranty-template-text">{{ display(warrantyTemplateText) }}</p>
        </section>

        <footer class="schedule-footer">
            <p v-if="disclaimerField" class="disclaimer">
                <strong v-if="disclaimerField.title">{{ display(disclaimerField.title) }} </strong>{{ display(disclaimerField.content) }}
            </p>
            <div class="authorization">
                <p>बीमक तर्फबाट अधिकार प्राप्त अधिकारीको -</p>
                <ScheduleField label="दस्तखत" :value="data.authorizedSignature" />
                <ScheduleField label="नाम थर" :value="data.authorizedName" />
                <ScheduleField label="छाप" :value="data.authorizedStamp" />
                <ScheduleField label="दर्जा" :value="data.authorizedDesignation" />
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
import { formatNepaliAmount, toNepaliDigits } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import PremiumLine from '../helpers/PremiumLine.vue'
import ScheduleField from '../helpers/ScheduleField.vue'
import ScheduleRow from '../helpers/ScheduleRow.vue'
import { warrantyText } from '@/lib/warrantyTemplateText'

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

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const display = (value, fallback = '') => toNepaliDigits(value ?? fallback)
// Company name without a trailing "लिमिटेड" (printed once, after the name).
const companyNameText = computed(() => (
    String(props.data.companyName ?? '').replace(/\s*(लिमिटेड|limited|ltd\.?)\s*$/i, '').trim()
))
const companySuffix = computed(() => (
    /[a-z]/i.test(companyNameText.value) ? 'Limited' : 'लिमिटेड'
))
const money = (value) => (value === '' || value === null || value === undefined ? '' : formatNepaliAmount(value))
const makeText = computed(() => {
    const make = String(props.data.make ?? '').trim()
    const bracketedText = make.match(/\(([^()]*)\)\s*$/)
    return bracketedText?.[1]?.trim() || make
})
const policyTypeText = computed(() => display(props.data.motorcycleInsuranceType))
const productNameNp = computed(() => String(props.selectedProduct?.product_name_np ?? '').replace(/बीमालेख/g, '').trim())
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
// Warranty Template text from the policy's Warranties step (saved with @references filled in).
const warrantyTemplateText = computed(() => warrantyText(props.data.warranties, 'warranty_template', 'ne'))

const premiumLines = computed(() => (
    Array.isArray(props.data.premiumLines) && props.data.premiumLines.length
        ? props.data.premiumLines
        : []
))

const periodText = computed(() => {
    if (props.data.policyPeriod) return formatFieldValue('date', props.data.policyPeriod)

    const from = display(formatFieldValue('date', props.data.policyPeriodFrom), '................')
    const to = display(formatFieldValue('date', props.data.policyPeriodTo), '................')
    return `${from} देखि ${to} सम्म`
})

const agentDo = useScheduleAgentDo(() => props.data.agentDetails)
</script>

<style scoped>
.motorcycle-schedule {
    --rule: #202020;
    width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
    color: #111;
    background: #fff;
    font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', 'Arial', 'Helvetica', sans-serif;
    font-size: 13px;
    line-height: 1.18;
    padding: 0 1mm 3mm 3mm;
    position: relative;
    isolation: isolate;
}

/* The PDF exporter adds .report-page, whose global padding otherwise compounds this page inset. */
.motorcycle-schedule.report-page:not(.report-cover) {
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

.motorcycle-schedule > :not(.schedule-watermark) {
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
    .motorcycle-schedule {
        min-width: 680px;
        font-size: 14px;
    }

    .schedule-title {
        font-size: 21px;
    }
}

@media print {
    .motorcycle-schedule {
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
