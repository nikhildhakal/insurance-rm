<template>
    <article class="endorsement-schedule transfer-schedule" lang="ne">
        <div v-if="watermark" class="schedule-watermark" aria-hidden="true">SPECIMEN COPY</div>

        <header class="schedule-company">
            <h1>{{ display(companyNameText) }} {{ companySuffix }}</h1>
            <p>केन्द्रीय कार्यालय : {{ display(data.companyAddress) }}</p>
            <p class="contact-row">
                <span>फोन न : {{ display(data.companyPhone) }},</span>
                <span>फ्याक्स न. : {{ display(data.companyFax) }}</span>
                <span>इमेल : {{ data.companyEmail }}</span>
            </p>
        </header>

        <p class="schedule-heading">
            <strong>हस्तान्तरण सम्पुष्टि :</strong>
            बीमालेख न :
            <span class="dotted-value english-number">{{ toEnglishDigits(data.policyNumber || '') }}</span>
            <!-- Attached to the previous endorsement when one exists, else to the original policy. -->
            <template v-if="data.referenceEndorsementNumber">
                &nbsp; सम्पुष्टि न.
                <span class="dotted-value english-number">{{ toEnglishDigits(data.referenceEndorsementNumber) }}</span>
            </template>
            &nbsp; मिति
            <span class="dotted-value">{{ display(data.referenceDate) }}</span>
            संग संलग्न र सोको अभिन्न अंगको रुपमा रहेको छ ।
        </p>

        <div class="schedule-frame">
            <section class="top-grid">
                <div class="insured-details form-cell">
                    <p class="insured-heading">बीमितः-</p>
                    <p class="insured-value">{{ display(data.insuredName) }}</p>
                    <p class="insured-value">{{ display(data.insuredAddress) }}</p>
                    <template v-if="data.bankFinance">
                        <p class="insured-value">{{ display(data.bankFinance) }}</p>
                        <p v-if="data.bankFinanceAddress" class="insured-value">{{ display(data.bankFinanceAddress) }}</p>
                    </template>

                    <!-- Care-of block only when the policy has one, as on the endorsement schedule. -->
                    <template v-if="data.careOfName">
                        <p class="insured-heading owner-heading">(मार्फत)</p>
                        <p class="insured-value">{{ display(data.careOfName) }}</p>
                        <p v-if="data.careOfAddress" class="insured-value">{{ display(data.careOfAddress) }}</p>
                    </template>
                </div>

                <div class="endorsement-details form-cell">
                    <ScheduleField label="सम्पुष्टि न." :value="data.endorsementNumber" english-value />
                    <ScheduleField label="अभिकर्ता / वि. अ." :value="agentDo" />
                    <ScheduleField label="जारी स्थान" :value="data.issuePlace" />
                    <ScheduleField label="जारी मिति" :value="data.issueDate" />
                    <ScheduleField label="जारी समय" :value="data.issueTime" />
                    <ScheduleField label="जोखिम समाप्ति मिति" :value="data.riskExpiryDate ?? data.policyPeriodTo" />
                </div>
            </section>

            <section class="risk-grid">
                <div class="risk-cell form-cell">
                    <h2 class="section-label">जोखिम तथा विवरण</h2>
                    <!-- Engine, chassis, registration and make come from the policy's risk template. -->
                    <p v-if="data.riskDetails" class="risk-copy">{{ display(data.riskDetails) }}</p>
                </div>

                <div class="premium-cell form-cell">
                    <h2 class="premium-heading">
                        <span>समावेश गरिएको जोखिम दर</span>
                        <span>बीमाशुल्क रु</span>
                    </h2>
                    <PremiumLine
                        v-for="(line, index) in premiumLines"
                        :key="`${line.label}-${index}`"
                        :label="line.label"
                        :value="displayPremiumAmount(line.amount)"
                    />
                    <PremiumLine label="जम्मा रु." :value="displayPremiumAmount(data.subTotal)" bordered />
                    <PremiumLine label="टिकट दस्तुर रु." :value="displayPremiumAmount(data.ticketFee)" bordered />
                    <PremiumLine :label="`थप ${display(data.vatRate ?? 13)} % मू. अ. कर. रु.`" :value="displayPremiumAmount(data.vatAmount)" />
                    <PremiumLine label="जम्मा रु." :value="displayPremiumAmount(data.totalPremium)" strong bordered />
                </div>
            </section>

            <section class="sum-row">
                <strong>बीमांक रु.</strong>
                <span>{{ displayPremiumAmount(data.sumInsured) }}</span>
            </section>

            <section class="wording-head">
                <h2 class="section-label wording-label">सम्पुष्टि वाक्याश</h2>
                <div class="bill-details">
                    <ScheduleField label="बिल न." :value="data.billNumber" />
                    <ScheduleField label="रसिद नं." :value="data.receiptNumber" />
                    <ScheduleField label="समय" :value="data.receiptTime" />
                </div>
            </section>

            <section class="wording-body">
                <!-- Transfer wording comes from the policy's General Template (warranties step). -->
                <p v-if="data.endorsementWording" class="wording-copy">{{ display(data.endorsementWording) }}</p>
                <p v-if="hasPremium(data.totalPremium)" class="wording-copy fee-note">
                    माथि उल्लेख भए बमोजिम नामसारी दस्तुर वापत रु. {{ displayPremiumAmount(data.totalPremium) }} बीमितसंग लिइएको छ ।
                </p>
            </section>

            <p class="exceptions-note">अन्य अपवादहरु, शर्तहरु र सिमाहरु बीमालेखमा उल्लेख भए बमोजिम नै हुनेछ ।</p>
        </div>

        <footer class="schedule-footer">
            <p class="attach-note">कृपया यस सम्पुष्टि बीमालेखमा संलग्न गर्नुहोला ।</p>
            <div class="footer-sign">
                <p class="on-behalf">
                    <span>निमित</span> :
                    <span>{{ display(companyNameText) }}</span>
                    <span>{{ companySuffix }}</span>
                </p>
                <!-- Same officer block as the motorcycle schedule. -->
                <div class="authorization">
                    <p>बीमक तर्फबाट अधिकार प्राप्त अधिकारीको -</p>
                    <ScheduleField label="दस्तखत" :value="data.authorizedSignature" />
                    <ScheduleField label="नाम थर" :value="data.authorizedName" />
                    <ScheduleField label="छाप" :value="data.authorizedStamp" />
                </div>
            </div>
        </footer>
    </article>
</template>

<script setup>
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import PremiumLine from '../helpers/PremiumLine.vue'
import ScheduleField from '../helpers/ScheduleField.vue'

const props = defineProps({
    data: {
        type: Object,
        default: () => ({}),
    },
    selectedProduct: {
        type: Object,
        default: () => ({}),
    },
    watermark: {
        type: Boolean,
        default: true,
    },
})

const display = (value, fallback = '') => toNepaliDigits(
    value === null || value === undefined || value === '' ? fallback : value,
)

const hasPremium = value => value !== null && value !== undefined && String(value).trim() !== ''

// Nepali grouping with two decimals, e.g. ६,००,०००.००.
const displayPremiumAmount = (value, fallback = '') => {
    if (value === null || value === undefined || value === '') return display(fallback)
    const amount = Number(toEnglishDigits(value).replace(/,/g, '').trim())
    return Number.isFinite(amount) ? formatNepaliAmount(amount) : display(value)
}

// Default row mirrors the printed layout when no breakdown is supplied.
const premiumLines = computed(() => (
    Array.isArray(props.data.premiumLines) && props.data.premiumLines.length
        ? props.data.premiumLines
        : [{ label: 'हस्तान्तरण शुल्क', amount: props.data.transferFee ?? '' }]
))

// English (fallback) names take the English suffix.
const companySuffix = computed(() => (
    /[a-z]/i.test(companyNameText.value) ? 'Limited' : 'लिमिटेड'
))

// Strip a trailing "लिमिटेड" so it isn't printed twice next to the fixed label.
const companyNameText = computed(() => (
    String(props.data.companyName ?? '').replace(/\s*(लिमिटेड|limited|ltd\.?)\s*$/i, '').trim()
))
const agentDo = useScheduleAgentDo(() => props.data.agentDetails)
</script>

<style scoped>
.endorsement-schedule {
    --rule: #202020;
    width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
    color: #111;
    background: #fff;
    font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', 'Arial', 'Helvetica', sans-serif;
    font-size: 13px;
    line-height: 1.18;
    /* Same page margins as the English endorsement / transfer schedules. */
    padding: 0 1mm 3mm 3mm;
    position: relative;
    isolation: isolate;
}

.endorsement-schedule.report-page:not(.report-cover) {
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

.endorsement-schedule > :not(.schedule-watermark) {
    position: relative;
    z-index: 1;
}

.schedule-company {
    text-align: center;
    margin-bottom: 14px;
}

.schedule-company h1 {
    margin: 0;
    /* A little larger than the address and contact lines below it. */
    font-size: 15px;
    font-weight: 700;
}

.schedule-company p {
    margin: 0;
    font-weight: 600;
}

.schedule-company .contact-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 4px;
}

.schedule-heading {
    margin: 0 0 2px;
    padding: 0 2px;
    font-size: 14px;
}

.dotted-value {
    text-decoration: underline dotted;
    text-underline-offset: 3px;
}

.english-number {
    font-size: 0.9em;
}

.schedule-frame {
    border: 2px solid var(--rule);
}

.form-cell {
    padding: 3px 5px;
}

.top-grid,
.risk-grid,
.wording-head {
    display: grid;
    grid-template-columns: 56% 44%;
    border-bottom: 1px solid var(--rule);
}

.top-grid > :first-child,
.risk-grid > :first-child,
.wording-head > :first-child {
    border-right: 1px solid var(--rule);
}

.insured-details,
.endorsement-details {
    min-height: 160px;
}

/* Narrow left column so the bill, receipt and time fit on one line. */
.wording-head {
    grid-template-columns: 17% 83%;
}

.insured-heading {
    min-height: 21px;
    margin: 0;
    font-weight: 700;
}

.owner-heading {
    margin-top: 5px;
}

.insured-value {
    min-height: 21px;
    margin: 0;
    padding-left: 4px;
    overflow-wrap: anywhere;
}

.endorsement-details .schedule-field {
    min-height: 23px;
}

.risk-cell,
.premium-cell {
    min-height: 200px;
}

.section-label {
    margin: 0 0 2px;
    font-size: 14px;
    font-weight: 700;
}

.risk-copy {
    margin: 0;
    line-height: 1.25;
    white-space: pre-line;
}

.premium-heading {
    display: flex;
    justify-content: space-between;
    margin: 0 0 4px;
    font-size: 14px;
    font-weight: 700;
}

.premium-cell :deep(.premium-line) {
    min-height: 23px;
}

.sum-row {
    display: flex;
    gap: 6px;
    align-items: baseline;
    min-height: 22px;
    padding: 1px 3px;
    border-bottom: 1px solid var(--rule);
}

.wording-label {
    margin: 0;
    padding: 2px 3px;
}

.bill-details {
    display: grid;
    grid-template-columns: auto auto 1fr;
    gap: 14px;
    align-items: center;
    padding: 1px 10px;
}

.bill-details .schedule-field {
    min-height: 20px;
}

.wording-body {
    min-height: 340px;
    padding: 5px;
    border-bottom: 1px solid var(--rule);
}

.wording-copy {
    margin: 0 0 6px;
    line-height: 1.3;
    text-align: justify;
    white-space: pre-line;
}

/* Gap only when the fee line follows the General Template wording. */
.wording-copy + .fee-note {
    margin-top: 60px;
}

.exceptions-note {
    margin: 0;
    padding: 2px 3px;
}

.schedule-footer {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 6px 2px 0;
}

.schedule-footer p {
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

.authorization .schedule-field {
    min-height: 19px;
}

@media (max-width: 700px) {
    .endorsement-schedule {
        min-width: 680px;
        font-size: 14px;
    }
}

@media print {
    .endorsement-schedule {
        width: 100%;
        max-width: none;
        font-size: 12px;
        break-inside: avoid;
        print-color-adjust: exact;
    }

    .schedule-heading {
        font-size: 13px;
    }

    .insured-details,
    .endorsement-details {
        min-height: 165px;
    }

    .risk-cell,
    .premium-cell {
        min-height: 205px;
    }

    .wording-body {
        min-height: 345px;
    }

    .premium-line {
        min-height: 20px;
        font-size: 11px;
    }

    .schedule-field {
        min-height: 21px;
    }
}
</style>
