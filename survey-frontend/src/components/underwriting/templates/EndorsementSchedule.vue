<template>
    <article class="endorsement-schedule" :class="{ 'motor-compact-page': compactPageMargins }" lang="ne">
        <div v-if="watermark" class="schedule-watermark" aria-hidden="true">SPECIMEN COPY</div>

<ScheduleCompanyHeading :data="companyHeadingData" language="ne" />        <header class="schedule-heading">
            सम्पुष्टि बीमालेख न :
            <span class="dotted-value english-number">{{ toEnglishDigits(data.policyNumber || '') }}</span>
            <!-- Attached to the previous endorsement when one exists, else to the original policy. -->
            <template v-if="data.referenceEndorsementNumber">
                &nbsp; सम्पुष्टि न.
                <span class="dotted-value english-number">{{ toEnglishDigits(data.referenceEndorsementNumber) }}</span>
            </template>
            मिति
            <span class="dotted-value">{{ display(data.referenceDate) }}</span>
            संग संलग्न र सोको अभिन्न अंगको रुपमा रहेको छ ।
        </header>

        <div class="schedule-frame">
            <section class="top-grid">
                <div class="insured-details form-cell">
                    <p class="insured-heading">बीमितको:-</p>
                    <p class="insured-value">{{ display(data.insuredName) }}</p>
                    <p class="insured-value">{{ display(data.insuredAddress) }}</p>

                    <!-- Motor prints the vehicle's real owner (the financing bank) always; other classes only name a bank when there is one. -->
                    <template v-if="data.isMotor !== false">
                        <p class="insured-heading owner-heading">सवारी साधनको बास्तविक मालिक :</p>
                        <p class="insured-value">{{ display(data.ownerName) }}</p>
                        <p class="insured-value">{{ display(data.ownerAddress) }}</p>
                    </template>
                    <template v-else-if="data.bankFinance">
                        <p class="insured-heading owner-heading">बैंक / वित्तीय संस्था :</p>
                        <p class="insured-value">{{ display(data.bankFinance) }}</p>
                        <p v-if="data.bankFinanceAddress" class="insured-value">{{ display(data.bankFinanceAddress) }}</p>
                    </template>

                    <!-- Care-of block only when the policy has one, as on the English schedule. -->
                    <template v-if="data.careOfName">
                        <p class="insured-heading owner-heading">(मार्फत)</p>
                        <p class="insured-value">{{ display(data.careOfName) }}</p>
                        <p v-if="data.careOfAddress" class="insured-value">{{ display(data.careOfAddress) }}</p>
                    </template>
                </div>

                <div class="endorsement-details form-cell">
                    <ScheduleField label="सम्पुष्टि न." :value="data.endorsementNumber" english-value />
                    <ScheduleField label="जारी स्थान" :value="data.issuePlace" />
                    <ScheduleField label="जारी मिति" :value="data.issueDate" />
                    <ScheduleField label="जारी समय" :value="data.issueTime" />
                </div>
            </section>

            <section class="risk-grid">
                <div class="risk-cell form-cell">
                    <h2 class="section-label">जोखिम तथा विवरण</h2>
                    <!-- Engine, chassis, registration and make come from the policy's risk template. -->
                    <ScheduleField v-if="data.isMotor !== false" label="बीमालेखको किसिम" :value="data.motorcycleInsuranceType" />
                    <p v-if="data.riskDetails" class="risk-copy">{{ display(data.riskDetails) }}</p>
                </div>

                <div class="premium-cell form-cell">
                    <h2 class="premium-title">{{ data.isRefund ? 'फिर्ता' : 'थप' }} बीमाशुल्क</h2>
                    <PremiumLine plain
                        v-for="(line, index) in premiumLines"
                        :key="`${line.label}-${index}`"
                        :label="line.label"
                        :value="display(line.amount)"
                    />
                    <PremiumLine plain :label="`${display(data.vatRate)} % मू.अ.कर`" :value="data.vatAmount" />
                    <PremiumLine plain label="टिकट" :value="display(data.ticketFee)" />
                    <PremiumLine plain label="जम्मा" :value="data.totalPremium" strong bordered />
                </div>
            </section>

            <section class="sum-period-row">
                <div class="sum-insured">
                    <strong>बीमांक रु</strong>
                    <span>{{ display(data.sumInsured) }}</span>
                </div>
                <div class="period">
                    <strong>बीमा अवधि</strong>
                    <span>{{ display(data.policyPeriodFrom) }}</span>
                    <span>देखि</span>
                    <span>{{ display(data.policyPeriodTo) }}</span>
                    <span>सम्म</span>
                </div>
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
                <p v-if="endorsementWording" class="wording-copy">{{ display(endorsementWording) }}</p>
                <p v-if="premiumWording" class="wording-copy">{{ premiumWording }}</p>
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
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { computed } from 'vue'
import { toCurrency } from 'to-words'
import { formatNepaliAmount, numericValue, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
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
    compactPageMargins: {
        type: Boolean,
        default: false,
    },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const display = (value, fallback = '') => toNepaliDigits(
    value === null || value === undefined || value === '' ? fallback : value,
)

const premiumLines = computed(() => (
    Array.isArray(props.data.premiumLines) && props.data.premiumLines.length
        ? props.data.premiumLines
        : []
))

const endorsementWording = computed(() => props.data.endorsementWording ?? '')

// Premium sentence under the wording, built from the schedule's total:
// collected from the insured, or returned to them on refund / cancellation endorsements.
const premiumWording = computed(() => {
    const raw = props.data.totalPremium
    if (raw === null || raw === undefined || String(raw).trim() === '') return ''
    const amount = Math.round(Math.abs(numericValue(raw)) * 100) / 100
    if (!(amount > 0)) return ''
    const figure = formatNepaliAmount(amount)
    const words = toCurrency(amount, { localeCode: 'ne-NP' })
    return props.data.isRefund
        ? `परिणामत बीमाशुल्क रु ${figure} (${words}) बीमितलाई फिर्ता दिइएको छ ।`
        : `परिणामत थप बीमाशुल्क रु ${figure} (${words}) बीमितसँग लिइएको छ ।`
})

// English (fallback) names take the English suffix.
const companySuffix = computed(() => (
    /[a-z]/i.test(companyNameText.value) ? 'Limited' : 'लिमिटेड'
))

// Strip a trailing "लिमिटेड" so it isn't printed twice next to the fixed label.
const companyNameText = computed(() => (
    String(props.data.companyName ?? '').replace(/\s*(लिमिटेड|limited|ltd\.?)\s*$/i, '').trim()
))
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
    padding: 10mm 12mm;
    position: relative;
    isolation: isolate;
}

.endorsement-schedule.motor-compact-page,
.endorsement-schedule.motor-compact-page.report-page:not(.report-cover) {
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

.schedule-heading {
    margin: 0 0 2px;
    padding: 0 2px;
    font-size: 14px;
    line-height: 20px;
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
    grid-template-columns: 51% 49%;
    border-bottom: 1px solid var(--rule);
}

.top-grid > :first-child,
.risk-grid > :first-child,
.wording-head > :first-child {
    border-right: 1px solid var(--rule);
}

/* Narrower left column so long bill and receipt numbers fit on the right. */
.wording-head {
    grid-template-columns: 17% 83%;
}

.insured-details,
.endorsement-details {
    min-height: 160px;
}

.insured-heading {
    min-height: 17px;
    margin: 0;
    font-weight: 700;
}

.owner-heading {
    margin-top: 5px;
}

.insured-value {
    margin: 0;
    font-size: 12px;
    line-height: 1.25;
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
    margin: 4px 0 0;
    line-height: 1.25;
    white-space: pre-line;
}

.premium-title {
    margin: 0 0 4px;
    text-align: left;
    font-size: 14px;
    font-weight: 700;
}

.premium-cell :deep(.premium-line) {
    min-height: 23px;
}

.sum-period-row {
    display: grid;
    /* Sum insured sizes to its value so large amounts don't run into the period. */
    grid-template-columns: auto 1fr;
    column-gap: 24px;
    align-items: center;
    min-height: 22px;
    padding: 1px 5px;
    border-bottom: 1px solid var(--rule);
}

.sum-insured,
.period {
    display: flex;
    gap: 12px;
    align-items: baseline;
}

.period {
    justify-content: space-between;
    padding-right: 50px;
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
    margin: 0;
    line-height: 1.3;
    text-align: justify;
    white-space: pre-line;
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
