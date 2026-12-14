<template>
  <article
    class="personal-accident-schedule engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>व्यक्तिगत दुर्घटना बीमालेख</h1>
    <section class="intro">
      यस अनुसूचीमा उल्लेखित बीमा प्रस्ताव तथा घोषणालाई यस करारको आधार मानी,
      {{ display(data.companyNameNepali || data.companyName || data.insurerName || '.....................................') }}
      (यसपछि “बीमक” भनिने) ले यस अनुसूचीमा तोकिएको बीमाशुल्क
      प्राप्त गरेको छ। त्यसअनुसार, अनुसूचीमा उल्लेख भएबमोजिम बीमितको मृत्यु वा दुर्घटनाबाट भएको
      क्षतिबापतको रकम बीमकले आफ्नो कार्यालयमा भुक्तानी गर्नेछ। यस बीमालेखको अवधि, लाभ तालिका,
      परिभाषा, अपवाद र शर्तहरू यस करारको अभिन्न अङ्ग मानिनेछन्।
    </section>

    <section class="schedule-box">
      <div class="identity-grid" :class="{ 'merged-insured': !showSeparateProposer }">
        <section v-if="showSeparateProposer" class="proposer-details">
          <h3>बीमित र प्रस्तावक फरक भएमा प्रस्तावकको</h3>
          <InfoLine label="१ नाम थर" :value="data.proposerName" />
          <InfoLine label="२ ठेगाना" :value="data.proposerAddress" />
          <InfoLine label="३ पेशा" :value="data.proposerOccupation" />
        </section>
        <section class="policy-details">
          <InfoLine label="बीमा प्रस्ताव मिति" :value="data.proposalDate" />
          <h3>बीमालेखको:</h3>
          <InfoLine label="१. क्रमाङ्क" :value="data.policyNumber" english />
          <InfoLine label="२. जारी स्थान" :value="data.issuePlace" />
          <InfoLine label="३. जारी मिति" :value="data.issueDate" />
          <InfoLine label="४. जारी समय" :value="data.issueTime" />
        </section>
        <section class="insured-person">
          <h3>बीमितको</h3>
          <InfoLine label="१ नाम थर" :value="data.insuredPersonName || data.insuredName" />
          <InfoLine label="२ ठेगाना" :value="data.insuredPersonAddress || data.insuredAddress" />
          <InfoLine label="३ पेशा" :value="data.insuredPersonOccupation" />
          <InfoLine label="४ उमेर" :value="data.insuredPersonAge" />
        </section>
        <section class="cover-details">
          <InfoLine label="बीमाङ्क रकम रु" :value="data.totalSumInsured" />
          <InfoLine label="अक्षरेपी" :value="data.sumInsuredInWords" />
          <InfoLine label="रसिद नं." :value="data.receiptNumber" />
          <div class="period-line">
            <strong>बीमा अवधि</strong
            ><span class="field-value">{{ display(data.periodFrom) }} देखि {{ display(data.periodTo) }} सम्म</span>
          </div>
        </section>
      </div>

      <div class="nominee-premium-grid">
        <section>
          <h3>इच्छाइएको व्यक्तिको:</h3>
          <InfoLine label="१ नाम थर" :value="data.beneficiaryName" />
          <InfoLine label="२ माताको नाम थर" :value="data.beneficiaryMotherName" />
          <InfoLine label="३ पिताको नाम थर" :value="data.beneficiaryFatherName" />
          <InfoLine
            class="beneficiary-relationship-line"
            label="४ बीमित र इच्छाइएको व्यक्तिको नाता"
            :value="data.beneficiaryRelationship"
          />
          <div class="agent-block">
            <InfoLine label="अभिकर्ता / वि. अ." :value="agentDo" />
          </div>
        </section>
        <section class="premium-section">
          <h3>बीमाशुल्क गणना</h3>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="premium-row"
            :class="{
              tax: isTaxRow(row.label),
              total: row.total || index === premiumRows.length - 1,
            }"
          >
            <span>{{ display(row.label) }}</span
            ><span class="premium-value">{{ row.rate }}</span
            ><em>{{ row.amount }}</em>
          </div>
        </section>
      </div>

      <section class="payment-clause">
        <h3>भुक्तानी पाउने व्यक्ति:</h3>
        <p>
          जीवित भए स्वयं बीमित, सो नभए बीमितले इच्छाएको व्यक्ति, सो नभए बीमा ऐन तथा प्रचलित कानून
          अनुसार बीमितको आश्रित व्यक्तिले यस बीमालेख अन्तर्गत भुक्तानी पाउनेछ ।
        </p>
      </section>
      <section class="payment-clause">
        <h3>भुक्तानी पाउने अवस्था:</h3>
        <p>
          यो बीमालेख कायम रहेको अवधिमा यस बीमालेखमा परिभाषित दुर्घटनाको एक मात्र प्रत्यक्ष कारणबाट
          बीमितलाई भएको शारीरिक क्षतिमा यस बीमालेखको लाभको तालिकामा उल्लेख भए बमोजिमको रकम बीमकले
          भुक्तानी दिनेछ ।
        </p>
      </section>
      <div class="blank-space"></div>
    </section>

    <footer>
      <div class="qr-placeholder"></div>
      <div>
        <p>निमित्त: {{ display(data.companyName || '..................................') }}</p>
        <p>अधिकार प्राप्त हस्ताक्षर</p>
        <p>नाम थर: {{ display(data.authorizedName) }}</p>
        <p>पद: {{ display(data.authorizedDesignation) }}</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const selected =
      value.label_np ??
      value.name_np ??
      value.nepali_name ??
      value.label_en ??
      value.name_en ??
      value.label ??
      value.name ??
      value.value_np ??
      value.value_en ??
      value.value ??
      ''
    return selected === value ? '' : plainValue(selected)
  }
  return String(value ?? '').trim()
}
const display = (value) => {
  if (Array.isArray(value)) return value.map(display).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const address = [
      plainValue(value.house_no),
      plainValue(value.tole),
      plainValue(value.ward_no),
      value.local_level_name_np || value.municipality_np || value.municipality,
      value.district_name_np || value.district,
      value.province_name_np || value.province,
    ]
      .map(plainValue)
      .filter(Boolean)
      .join(', ')
    if (address) return toNepaliDigits(address)
  }
  return toNepaliDigits(plainValue(value))
}
const selectionValue = (value) => plainValue(value)
const showSeparateProposer = computed(
  () => String(selectionValue(props.data.separateProposerFromInsured) ?? '').trim().toLowerCase() === 'yes',
)
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )
const displayRate = (value) => {
  if (value === '' || value == null) return ''
  const numericRate = Number(
    toEnglishDigits(plainValue(value)).replace(/%/g, '').replace(/,/g, '').trim(),
  )
  return Number.isFinite(numericRate) ? display(numericRate.toFixed(2)) : display(value)
}
const InfoLine = defineComponent({
  props: { label: String, value: null, english: Boolean },
  setup(lineProps) {
    return () =>
      h('div', { class: 'info-line' }, [
        h('span', { class: 'field-label' }, lineProps.label),
        h('i', ':'),
        h(
          'span',
          { class: 'info-value' },
          lineProps.english ? toEnglishDigits(plainValue(lineProps.value)) : display(lineProps.value),
        ),
      ])
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const fallbackPremiumRows = computed(() => [
  { label: 'शुरु बीमाशुल्क', rate: '', amount: display(props.data.grossPremium) },
  {
    label: 'प्रत्यक्ष छुट',
    rate: props.data.discountRate === '' ? '' : `${displayRate(props.data.discountRate)}%`,
    amount: `(${display(props.data.discountAmount)})`,
  },
  { label: 'जम्मा', rate: '', amount: display(props.data.premiumAfterDiscount) },
  { label: 'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य', rate: '', amount: display(props.data.riotPremium) },
  { label: 'जम्मा', rate: '', amount: display(props.data.premiumSubtotal) },
  { label: 'थप टिकट दस्तुर रु.', rate: '', amount: display(props.data.stampDuty) },
  {
    label: `थप ${displayRate(props.data.vatRate || 13)}% मू. अ. कर. रु.`,
    rate: '',
    amount: display(props.data.vatAmount),
  },
  { label: 'कुल जम्मा रु.', rate: '', amount: display(props.data.totalPremium) },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: row?.rate === '' || row?.rate == null ? '' : `${displayRate(row.rate)}%`,
    amount: display(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above.
const premiumRows = computed(() => withoutZeroAmountRows(rawPremiumRows.value))
const agentDo = useScheduleAgentDo(() => props.data.agencyCode)
</script>

<style scoped>
.personal-accident-schedule {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 6mm 9mm 7mm;
  background: #fff;
  color: #111;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.28;
}
.personal-accident-schedule h1 {
  margin: 0 0 3mm;
  text-align: center;
  font-size: 14px;
  font-weight: 700;
}
.intro {
  min-height: 20mm;
  text-align: justify;
}
.schedule-box {
  border: 2px solid #111;
}
.schedule-box > h2 {
  height: 6mm;
  box-sizing: border-box;
  margin: 0;
  text-align: center;
  border-bottom: 1px solid #111;
  font-size: 13px;
}
.identity-grid,
.nominee-premium-grid {
  display: grid;
  grid-template-columns: 50% 50%;
  border-bottom: 1px solid #111;
}
.identity-grid {
  grid-template-rows: minmax(34mm, auto) minmax(34mm, auto);
}
.identity-grid > section,
.nominee-premium-grid > section {
  min-width: 0;
  padding: 1mm;
}
.proposer-details {
  grid-column: 1;
  grid-row: 1;
  border-right: 1px solid #111;
  border-bottom: 1px solid #111;
}
.policy-details {
  grid-column: 2;
  grid-row: 1;
  border-bottom: 1px solid #111;
}
.insured-person {
  grid-column: 1;
  grid-row: 2;
  border-right: 1px solid #111;
}
.cover-details {
  grid-column: 2;
  grid-row: 2;
}
.identity-grid.merged-insured .insured-person {
  grid-row: 1 / 3;
}
.nominee-premium-grid > section {
  border-right: 1px solid #111;
}
.nominee-premium-grid > section:last-child {
  border-right: 0;
}
.nominee-premium-grid {
  min-height: 58mm;
}
.schedule-box h3 {
  margin: 0 0 1mm;
  text-decoration: underline;
  font-size: 12px;
}
.info-line {
  display: grid;
  grid-template-columns: 30mm 3mm 1fr;
  min-height: 6mm;
  align-items: start;
}
.beneficiary-relationship-line {
  grid-template-columns: 50mm 3mm 1fr;
}
.info-line i {
  font-style: normal;
}
.info-value {
  font-weight: 600;
  overflow-wrap: anywhere;
}
.cover-details .period-line {
  display: grid;
  grid-template-columns: 24mm 1fr;
  min-height: 10mm;
  margin: 2mm -1mm 0;
  padding: 2mm 1mm;
  border-top: 1px solid #111;
}
.agent-block {
  margin: 3mm -1mm -1mm;
  padding: 1mm;
  border-top: 1px solid #111;
}
.premium-row {
  display: grid;
  grid-template-columns: 1fr 13mm 25mm;
  min-height: 5.5mm;
  align-items: center;
}
.premium-row .premium-value,
.premium-row em {
  text-align: right;
  font-style: normal;
  font-weight: 600;
}
.premium-row:last-child {
  font-weight: 600;
  text-decoration: underline;
}
.payment-clause {
  min-height: 15mm;
  padding: 1mm;
  border-bottom: 1px solid #111;
}
.payment-clause h3,
.payment-clause p {
  margin: 0;
}
.blank-space {
  height: 39mm;
}
.personal-accident-schedule > footer {
  display: grid;
  grid-template-columns: 68% 32%;
  min-height: 37mm;
  padding: 3mm 4mm;
}
.personal-accident-schedule > footer p {
  margin: 0 0 2mm;
}
.personal-accident-schedule > footer > div:last-child p:nth-child(2) {
  margin-top: 6mm;
}
.qr-placeholder {
  width: 28mm;
  height: 28mm;
}
@media print {
  .personal-accident-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .personal-accident-schedule .intro,
  .personal-accident-schedule .schedule-box,
  .personal-accident-schedule .identity-grid,
  .personal-accident-schedule .nominee-premium-grid,
  .personal-accident-schedule > footer {
    min-height: 0;
  }
  .personal-accident-schedule .identity-grid {
    grid-template-rows: minmax(0, auto) minmax(0, auto);
  }
  .personal-accident-schedule .blank-space {
    height: 0;
  }
}
.personal-accident-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.personal-accident-schedule .schedule-box {
  border-width: 1px;
}
.personal-accident-schedule h3,
.personal-accident-schedule .field-label,
.personal-accident-schedule .info-line > span:first-child,
.personal-accident-schedule .period-line strong,
.personal-accident-schedule .premium-row > span:first-child,
.personal-accident-schedule .premium-value {
  font-weight: 600;
}
.personal-accident-schedule .info-value,
.personal-accident-schedule .field-value,
.personal-accident-schedule .premium-row em {
  font-weight: 400;
}
.personal-accident-schedule .premium-row.tax,
.personal-accident-schedule .premium-row.total {
  font-weight: 600;
}
.personal-accident-schedule .premium-row.tax em,
.personal-accident-schedule .premium-row.total em {
  font-weight: 600;
}
</style>
