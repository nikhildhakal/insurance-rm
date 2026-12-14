<template>
  <article class="personal-accident-micro-insurance-schedule engineering-schedule-page watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>बीमालेखको तालिका</h1>

    <table class="details-table">
      <tbody>
        <tr>
          <td><InfoLine label="बीमकको कोड" :value="data.insurerCode" /></td>
          <td><InfoLine label="बीमालेख नम्बर" :value="data.policyNumber" english /></td>
        </tr>
        <tr>
          <td><InfoLine label="जारी भएको शाखाको कोड" :value="data.branchCode" /></td>
          <td><InfoLine label="बीमा प्रारम्भ मिति र समय" :value="startDateTime" /></td>
        </tr>
        <tr>
          <td class="detail-block">
            <strong>बीमा अभिकर्ताको</strong>
            <InfoLine label="नाम" :value="data.agencyName" />
            <InfoLine label="अभिकर्ता / वि. अ." :value="agentDo" />
          </td>
          <td class="detail-block">
            <InfoLine label="बीमा समाप्ति मिति" :value="data.periodTo" />
            <InfoLine label="बीमाशुल्क रसिदको नम्बर/ मिति र समय" :value="premiumPaymentDetails" />
          </td>
        </tr>
        <tr>
          <td class="detail-block">
            <strong>बीमितको</strong>
            <InfoLine label="नाम थर" :value="data.insuredName" />
            <InfoLine label="ठेगाना" :value="data.insuredAddress" />
            <InfoLine label="सम्पर्क नम्बर" :value="data.insuredContactNumber" />
          </td>
          <td class="detail-block">
            <InfoLine label="बीमालेख: व्यक्तिगत/सामूहिक" :value="data.policyType" />
            <InfoLine label="बीमित सदस्य संख्या" :value="data.insuredMemberCount" />
          </td>
        </tr>
        <tr>
          <td class="detail-block proposer-block">
            <strong>प्रस्तावकको <small>(बीमित र प्रस्तावक फरक भएमा)</small></strong>
            <InfoLine label="नाम थर" :value="data.proposerName" />
            <InfoLine label="ठेगाना" :value="data.proposerAddress" />
            <InfoLine label="सम्पर्क नम्बर" :value="data.proposerContactNumber" />
          </td>
          <td class="detail-block">
            <strong>बीमालेख धारकको</strong>
            <InfoLine label="नाम थर" :value="data.policyholderName" />
            <InfoLine label="ठेगाना" :value="data.policyholderAddress" />
            <InfoLine label="प्रस्ताव मिति" :value="data.proposalDate" />
          </td>
        </tr>
      </tbody>
    </table>

    <table class="premium-table">
      <tbody>
        <tr class="premium-heading"><th colspan="2">बीमाङ्क रकम</th></tr>
        <tr class="sum-insured-row">
          <td><strong>अंकमा:</strong> {{ display(data.totalSumInsured) }} <b>(क)</b></td>
          <td><strong>अक्षरमा:</strong> {{ display(data.sumInsuredInWords) }}</td>
        </tr>
        <tr><td>बीमादर:</td><td>{{ displayRate(data.premiumRate) }} <b>(ख)</b></td></tr>
        <tr><td>बीमाशुल्क:</td><td>(क) x (ख) = {{ display(data.grossPremium) }} <b>(ग)</b></td></tr>
        <tr v-if="hasDiscount">
          <td>प्रत्यक्ष छुट (यदि अभिकर्ता प्रयोग नगरी बीमा गरिएको भएमा)</td>
          <td>(ग) x {{ percentage(data.discountRate || 5) }} = {{ display(data.discountAmount) }} <b>(घ)</b></td>
        </tr>
        <tr v-if="hasDiscount"><td>छुट पश्चातको बीमाशुल्क:</td><td>(ग) - (घ) = {{ display(data.premiumAfterDiscount) }} <b>(ङ)</b></td></tr>
        <tr class="tax-row"><td>मूल्य अभिवृद्धि कर रकम:</td><td>{{ premiumRef }} x {{ percentage(data.vatRate) }} = {{ display(data.vatAmount) }} <b>(च)</b></td></tr>
        <tr class="tax-row"><td>टिकट दस्तुर:</td><td>{{ display(data.stampDuty) }} <b>(छ)</b></td></tr>
        <tr class="total-row"><td>कुल जम्मा बीमाशुल्क रकम:</td><td>{{ premiumRef }} + (च) + (छ) = {{ display(data.totalPremium) }} <b>(ज)</b></td></tr>
      </tbody>
    </table>

    <footer>
      <p>मिति: <span>{{ display(data.checkedDate) }}</span></p>
      <p>जाँच्ने: <span>{{ display(data.checkedBy) }}</span></p>
      <section>
        <p>(आधिकारिक हस्ताक्षर)</p>
        <p>नाम/पद: {{ authorizedPerson }}</p>
      </section>
    </footer>
  </article>
</template>

<script setup>
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { numericValue, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const address = [
      value.house_no && `घर नं. ${plainValue(value.house_no)}`,
      plainValue(value.tole),
      value.ward_no && `वडा नं. ${plainValue(value.ward_no)}`,
      plainValue(value.local_level_name_np || value.municipality_np || value.local_level_name),
      plainValue(value.district_name_np || value.district_name),
      plainValue(value.province_name_np || value.province_name),
    ]
      .filter(Boolean)
      .join(', ')
    return plainValue(
      address ||
        value.label_np ||
        value.name_np ||
        value.nepali_name ||
        value.label_en ||
        value.name_en ||
        value.label ||
        value.name ||
        value.value_np ||
        value.value_en ||
        value.value ||
        '',
    )
  }
  return String(value ?? '').trim()
}
const display = (value) => toNepaliDigits(plainValue(value))

// No direct-business discount: hide the discount (घ) and after-discount (ङ) rows; later rows use (ग).
const hasDiscount = computed(() => numericValue(props.data?.discountAmount ?? '') !== 0)
const premiumRef = computed(() => (hasDiscount.value ? '(ङ)' : '(ग)'))
const joined = (...values) => values.map(display).filter(Boolean).join(' ')
const percentage = (value) => {
  const text = display(value)
  return text ? `${text.replace(/%/g, '').trim()}%` : ''
}
const displayRate = (value) => percentage(value)
const startDateTime = computed(() => joined(props.data.periodFrom, props.data.riskStartTime))
const premiumPaymentDetails = computed(() =>
  joined(props.data.premiumReceiptNumber || props.data.receiptNumber, props.data.premiumPaidDate, props.data.premiumPaidTime),
)
const authorizedPerson = computed(() =>
  [display(props.data.authorizedName), display(props.data.authorizedDesignation)].filter(Boolean).join(', '),
)
const InfoLine = defineComponent({
  props: { label: String, value: [String, Number, Object, Array], english: Boolean },
  setup(lineProps) {
    return () => h('div', { class: 'info-line' }, [
      h('span', lineProps.label),
      h('i', ':'),
      h('span', { class: 'info-value' }, lineProps.english ? toEnglishDigits(plainValue(lineProps.value)) : display(lineProps.value)),
    ])
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const agentDo = useScheduleAgentDo(() => props.data.agentLicenseNumber || props.data.agencyCode)
</script>

<style scoped>
.personal-accident-micro-insurance-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:7mm 7mm 10mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:11.5px;font-weight:500;line-height:1.3}.personal-accident-micro-insurance-schedule h1{margin:0 0 3mm;text-align:center;font-size:15px;text-decoration:underline}.details-table,.premium-table{width:100%;border-collapse:collapse;table-layout:fixed}.details-table td,.premium-table td,.premium-table th{box-sizing:border-box;border:1px solid #111;padding:.7mm 1.5mm;vertical-align:top}.details-table td{width:50%}.detail-block>strong{display:block;text-decoration:underline}.detail-block small{font-size:10px;font-weight:500;text-decoration:none}.info-line{display:grid;grid-template-columns:max-content 3mm 1fr;min-height:5.2mm;align-items:start}.info-line i{font-style:normal;text-align:center}.info-value{min-width:0;overflow-wrap:anywhere}.premium-table td{height:6mm;vertical-align:middle}.premium-heading th{height:7mm;background:#e7edf1;text-align:left;font-size:12px}.sum-insured-row td{height:8mm;background:#e7edf1}.premium-table td:first-child{width:57%}.premium-table b{float:right}.total-row{font-weight:700}.personal-accident-micro-insurance-schedule footer{display:grid;grid-template-columns:1fr 1fr 1.35fr;align-items:start;gap:8mm;padding:6mm 0 0}.personal-accident-micro-insurance-schedule footer p{margin:0}.personal-accident-micro-insurance-schedule footer>p span{display:inline-block;min-width:28mm;border-bottom:1px dotted #111}.personal-accident-micro-insurance-schedule footer section{text-align:center}.personal-accident-micro-insurance-schedule footer section p:first-child{margin-bottom:2mm}@media print{.personal-accident-micro-insurance-schedule{break-after:auto;page-break-after:auto}}
.personal-accident-micro-insurance-schedule{width:100%;max-width:900px;min-height:297mm;margin:0 auto;padding:8px 12px;font-weight:400}
.personal-accident-micro-insurance-schedule h1,.personal-accident-micro-insurance-schedule .info-line>span:first-child,.personal-accident-micro-insurance-schedule .detail-block>strong,.personal-accident-micro-insurance-schedule .premium-heading th,.personal-accident-micro-insurance-schedule .premium-table td:first-child,.personal-accident-micro-insurance-schedule .sum-insured-row strong{font-weight:600}
.personal-accident-micro-insurance-schedule .info-value,.personal-accident-micro-insurance-schedule .premium-table td:last-child{font-weight:400}
.personal-accident-micro-insurance-schedule .tax-row,.personal-accident-micro-insurance-schedule .tax-row td,.personal-accident-micro-insurance-schedule .tax-row b,.personal-accident-micro-insurance-schedule .total-row,.personal-accident-micro-insurance-schedule .total-row td{font-weight:600}
@media print{.personal-accident-micro-insurance-schedule{width:100%;max-width:none;min-height:0;margin:0;padding:0;break-after:auto;page-break-after:auto}.personal-accident-micro-insurance-schedule footer{padding-top:2mm}}
</style>
