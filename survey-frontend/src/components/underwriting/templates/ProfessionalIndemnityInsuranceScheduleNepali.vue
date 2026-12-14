<template>
  <article
    class="professional-indemnity-schedule-ne engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <h1>व्यावसायिक क्षतिपूर्ति बीमालेख</h1>

    <section class="schedule-frame">
      <div class="policy-strip">
        <InfoRow label="अभिकर्ता / वि. अ." :value="agentDo" />
        <InfoRow label="बिल नं." :value="data.billNumber" />
        <InfoRow label="बीमालेख नं." :value="data.policyNumber" english />
      </div>

      <section class="insured-block">
        <strong>बीमित</strong>
        <div>
          <p>{{ np(data.insuredName) }}</p>
          <p>{{ address(data.insuredAddress) }}</p>
          <p v-if="np(data.accountInsured)">{{ np(data.accountInsured) }}</p>
          <p v-if="address(data.accountInsuredAddress)">{{ address(data.accountInsuredAddress) }}</p>
        </div>
      </section>

      <p class="business-line"><strong>व्यवसाय:</strong> {{ np(data.business) }}</p>

      <div class="middle-grid">
        <section class="territorial-block">
          <h2>भौगोलिक सीमा</h2>
          <p>{{ np(data.territorialLimits) }}</p>
        </section>
        <section class="indemnity-block">
          <h2>क्षतिपूर्तिको सीमा:</h2>
          <div v-for="(row, index) in indemnityRows" :key="index" class="premium-row">
            <span>{{ np(translateLiabilityLabel(row.label)) }}</span><span>रु</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>

        <section class="period-block">
          <h2>क्षतिपूर्ति अवधि</h2>
          <div class="period-lines">
            <InfoRow label="देखि" :value="data.periodFrom" />
            <InfoRow label="सम्म" :value="data.periodTo" />
            <InfoRow label="जारी समय" :value="data.issueTime" />
          </div>
        </section>
        <section class="premium-block">
          <h2>प्रथम बीमाशुल्क:</h2>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="premium-row"
            :class="{
              'total-row': row.total || index === premiumRows.length - 1,
              tax: isTaxRow(row.label),
            }"
          >
            <span>{{ np(translateLiabilityLabel(row.label)) }}</span><span>रु</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>
      </div>

      <section class="description-block">
        <h2>जोखिमको विवरण:</h2>
        <p>{{ np(data.descriptionOfRisk) }}</p>
      </section>
      <section class="excess-block">
        <h2>अनिवार्य अधिक (Excess):</h2>
        <p>{{ np(data.compulsoryExcess) }}</p>
      </section>
      <p class="contract-line">{{ np(data.contractPeriod) }}</p>
    </section>

    <p v-if="np(data.warrantyDate)" class="warranty-line">{{ np(data.warrantyDate) }}</p>
    <div class="signed-line">
      <strong>हस्ताक्षर स्थान: {{ np(data.issuePlace) }}</strong>
      <strong>मिति: {{ np(data.issueDate) }}</strong>
    </div>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>निमित्त:</em><strong>{{ np(data.companyName) || '........................' }}</strong></p>
        <p>अधिकृत हस्ताक्षर</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { buildLiabilityIndemnityRows } from '@/components/underwriting/templates/data/publicLiabilityScheduleRelations'
import { translateLiabilityLabel } from '@/components/underwriting/templates/data/liabilityNepaliLabels'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(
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
        '',
    )
  }
  return String(value ?? '').trim()
}
const np = (value) => toNepaliDigits(plainValue(value))
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )
const money = (value) => {
  const displayed = plainValue(value)
  if (!displayed) return ''
  const numeric = toEnglishDigits(displayed).replace(/,/g, '').replace(/^rs\.?\s*/i, '').trim()
  return /^-?\d+(?:\.\d+)?$/.test(numeric) ? formatNepaliAmount(numeric) : np(displayed)
}

const InfoRow = defineComponent({
  props: { label: String, value: null, english: Boolean },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('strong', rowProps.label),
        h('i', ':'),
        h('span', rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
      ])
  },
})

const address = (value) => {
  let source = value
  if (typeof source === 'string' && source.trim().startsWith('{')) {
    try {
      source = JSON.parse(source)
    } catch {
      return np(source)
    }
  }
  if (!source || typeof source !== 'object') return np(source)
  return np(
    [
      source.house_no && `घर नं. ${plainValue(source.house_no)}`,
      plainValue(source.tole),
      source.ward_no && `वडा नं. ${plainValue(source.ward_no)}`,
      source.local_level_name_np || source.municipality_np || source.local_level_name || source.municipality || source.local_level,
      source.district_name_np || source.district_name || source.district,
      source.province_name_np || source.province_name || source.province,
    ]
      .map(plainValue)
      .filter(Boolean)
      .join(', '),
  )
}

const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(np).join(' / '),
)
const indemnityRows = computed(() => buildLiabilityIndemnityRows(props.data))
const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []).filter((row) =>
    plainValue(row?.amount),
  ),
)
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.professional-indemnity-schedule-ne{width:210mm;min-height:297mm;box-sizing:border-box;padding:1mm 4mm 5mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:10.5px;font-weight:500;line-height:1.2}.professional-indemnity-schedule-ne>h1{margin:0 0 3mm;text-align:center;font-size:12px;font-weight:700}.schedule-frame{min-height:221mm;border:2px solid #111}.policy-strip{display:grid;grid-template-columns:33% 30% 37%;border-bottom:1px solid #111}.policy-strip .info-row{grid-template-columns:auto 3mm 1fr;padding:1mm}.policy-strip .info-row>strong,.insured-block>strong,.business-line>strong{font-weight:700}.info-row{display:grid;grid-template-columns:34mm 3mm 1fr;min-height:4mm;margin:0;align-items:center}.info-row i{font-style:normal}.insured-block{display:grid;grid-template-columns:34mm 1fr;min-height:22mm;padding:1mm;border-bottom:1px solid #111}.insured-block p{margin:0 0 .8mm}.business-line{min-height:5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.middle-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.middle-grid>section{box-sizing:border-box;padding:1mm;border-right:1px solid #111;border-bottom:1px solid #111}.middle-grid>section:nth-child(2n){border-right:0}.middle-grid>section:nth-last-child(-n+2){border-bottom:0}.territorial-block,.indemnity-block{min-height:42mm}.period-block,.premium-block{min-height:45mm}.middle-grid h2,.description-block h2,.excess-block h2{margin:0 0 1mm;font-size:10.5px;font-weight:700}.middle-grid p,.description-block p,.excess-block p{margin:0}.period-lines .info-row>strong{font-weight:700}.indemnity-block table{width:100%;border-collapse:collapse;table-layout:fixed}.indemnity-block td{padding:.7mm 0;border:0;overflow-wrap:anywhere}.indemnity-block td:first-child{text-align:left}.indemnity-block td:last-child{padding-right:3mm;text-align:right}.indemnity-block .numeric-column{text-align:right}.period-lines{display:grid;grid-template-columns:1fr 1fr}.period-lines .info-row:nth-child(3){grid-column:1/-1}.period-lines .info-row{grid-template-columns:28mm 3mm 1fr}.premium-row{display:grid;grid-template-columns:1fr 11mm 29mm;min-height:5mm;align-items:center}.premium-row>span:last-child,.premium-row>strong{text-align:right}.total-row strong{font-weight:600;text-decoration:underline}.description-block,.excess-block{box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.description-block{min-height:39mm}.excess-block{min-height:35mm}.contract-line{display:flex;min-height:15mm;box-sizing:border-box;margin:0;padding:10mm 1mm 1mm;align-items:flex-end}.warranty-line{margin:1mm 2mm}.signed-line{display:grid;grid-template-columns:33% 67%;padding:0 6mm}.professional-indemnity-schedule-ne>footer{display:grid;grid-template-columns:65% 35%;min-height:35mm;padding:3mm 9mm}.qr-placeholder{width:29mm;height:29mm}.signature p{display:flex;justify-content:center;gap:4mm;margin:0 0 10mm}.signature strong{font-weight:600}@media print{.professional-indemnity-schedule-ne{break-after:auto;page-break-after:auto}}
.indemnity-block td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.total-row span:last-child{font-weight:600;text-decoration:underline}
.professional-indemnity-schedule-ne {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.professional-indemnity-schedule-ne .schedule-frame {
  border-width: 1px;
}
.professional-indemnity-schedule-ne .policy-strip .info-row > strong,
.professional-indemnity-schedule-ne .insured-block > strong,
.professional-indemnity-schedule-ne .business-line > strong,
.professional-indemnity-schedule-ne .middle-grid h2,
.professional-indemnity-schedule-ne .period-lines .info-row > strong,
.professional-indemnity-schedule-ne .premium-row > span:first-child,
.professional-indemnity-schedule-ne .premium-row > span:nth-child(2) {
  font-weight: 600;
}
.professional-indemnity-schedule-ne .info-row > span,
.professional-indemnity-schedule-ne .indemnity-block td:last-child,
.professional-indemnity-schedule-ne .premium-row > span:last-child {
  font-weight: 400;
}
.professional-indemnity-schedule-ne .premium-row.tax,
.professional-indemnity-schedule-ne .total-row {
  font-weight: 600;
}
.professional-indemnity-schedule-ne .premium-row.tax > span:last-child,
.professional-indemnity-schedule-ne .total-row > span:last-child {
  font-weight: 600;
}
.professional-indemnity-schedule-ne .signature strong {
  font-weight: 400;
}
@media print {
  .professional-indemnity-schedule-ne {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .professional-indemnity-schedule-ne .schedule-frame,
  .professional-indemnity-schedule-ne .insured-block,
  .professional-indemnity-schedule-ne .middle-grid,
  .professional-indemnity-schedule-ne .territorial-block,
  .professional-indemnity-schedule-ne .indemnity-block,
  .professional-indemnity-schedule-ne .period-block,
  .professional-indemnity-schedule-ne .premium-block,
  .professional-indemnity-schedule-ne .description-block,
  .professional-indemnity-schedule-ne .excess-block,
  .professional-indemnity-schedule-ne > footer {
    min-height: 0;
  }
  .professional-indemnity-schedule-ne .contract-line {
    min-height: 0;
    padding: 1mm;
  }
}
</style>
