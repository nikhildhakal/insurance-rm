<template>
  <article
    class="public-liability-schedule-ne engineering-schedule-page watermarked-schedule"
    lang="ne"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <header>
      <h1>{{ title }}</h1>
      <p v-if="np(data.inLieuPolicyNumber)">
        बदलामा जारी बीमालेख नं.: {{ toEnglishDigits(plainValue(data.inLieuPolicyNumber)) }}
      </p>
    </header>

    <section class="schedule-frame">
      <div class="policy-strip">
        <InfoRow label="अभिकर्ता / वि. अ." :value="agentDo" />
        <InfoRow label="बिल नं." :value="data.billNumber" />
        <InfoRow label="बीमालेख नं." :value="data.policyNumber" english />
      </div>

      <section class="insured-block">
        <h3>बीमित:</h3>
        <p>{{ insuredName }}</p>
        <p>{{ address(data.insuredAddress) }}</p>
      </section>

      <p class="business-line"><span>{{ businessLabel }}</span><span>{{ np(data.business) }}</span></p>

      <div class="middle-grid">
        <section class="territorial-block">
          <h3>भौगोलिक सीमा</h3>
          <p>{{ np(data.territorialLimits) }}</p>
        </section>

        <section class="indemnity-block">
          <h3>क्षतिपूर्तिको सीमा:</h3>
          <div v-for="(row, index) in indemnityRows" :key="index" class="amount-row">
            <span>{{ np(translateLiabilityLabel(row.label)) }}</span><span>रु</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>

        <section class="period-block">
          <h3>क्षतिपूर्ति अवधि</h3>
          <div class="period-range">
            <InfoRow label="देखि" :value="data.periodFrom" />
            <InfoRow label="सम्म" :value="data.periodTo" />
          </div>
          <InfoRow label="जारी मिति" :value="data.issueDate" />
          <InfoRow label="जारी समय" :value="data.issueTime" />
          <p class="renewal-note">{{ subsequentPeriodNote }}</p>
        </section>

        <section class="premium-block">
          <h3>प्रथम बीमाशुल्क:</h3>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="amount-row"
            :class="{
              total: row.total || index === premiumRows.length - 1,
              tax: isTaxRow(row.label),
            }"
          >
            <span>{{ np(translateLiabilityLabel(row.label)) }}</span><span>रु</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>
      </div>

      <section class="description-block">
        <h3>जोखिमको विवरण:</h3>
        <p>{{ np(data.descriptionOfRisk) }}</p>
      </section>

      <section class="plant-block">
        <h3>संयन्त्र / मेसिनरी (Plant):</h3>
        <p>{{ np(data.plant) }}</p>
      </section>

      <section class="excess-block">
        <h3>अनिवार्य अधिक (Excess):</h3>
        <p>{{ np(data.compulsoryExcess) }}</p>
      </section>
    </section>

    <footer>
      <div class="signature">
        <p><em>निमित्त:</em><span>{{ np(data.companyName) || '........................' }}</span></p>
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

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  title: { type: String, default: 'सार्वजनिक दायित्व बीमा' },
  businessLabel: { type: String, default: 'व्यवसाय:' },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const title = computed(() => props.title)
const businessLabel = computed(() => props.businessLabel)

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
const insuredName = computed(() => np(props.data.insuredName))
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
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'field-value' }, rowProps.english ? toEnglishDigits(plainValue(rowProps.value)) : np(rowProps.value)),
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
      source.tole,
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

const subsequentPeriodNote = computed(
  () =>
    np(props.data.subsequentPeriodNote) ||
    'बीमितले नवीकरण बीमाशुल्क तिर्ने र बीमकले स्वीकार गर्न मञ्जुर गरेको कुनै पनि पछिल्लो अवधि',
)
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.public-liability-schedule-ne{width:210mm;min-height:297mm;box-sizing:border-box;padding:1mm 4mm 5mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari','Mangal',Arial,sans-serif;font-size:12px;font-weight:500;line-height:1.2}.public-liability-schedule-ne>header{position:relative;min-height:15mm;text-align:center}.public-liability-schedule-ne>header h1,.public-liability-schedule-ne>header h2{margin:0;font-size:13px;line-height:1.15}.public-liability-schedule-ne>header h1{font-weight:700}.public-liability-schedule-ne>header h2{font-weight:400}.public-liability-schedule-ne>header p{position:absolute;right:0;bottom:1mm;margin:0;font-weight:600}.schedule-frame{min-height:221mm;border:2px solid #111}.policy-strip{display:grid;grid-template-columns:32% 29% 39%;border-bottom:1px solid #111}.policy-strip .info-row{grid-template-columns:auto 3mm 1fr;min-height:6mm;padding:0 1mm}.policy-strip .info-row span:first-child{font-weight:700}.info-row{display:grid;grid-template-columns:32mm 3mm 1fr;min-height:4.5mm;margin:0;align-items:center}.info-row i{font-style:normal}.insured-block{min-height:24mm;box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.insured-block h3,.insured-block p{margin:0 0 1mm}.business-line{display:grid;grid-template-columns:36mm 1fr;min-height:6mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.middle-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.middle-grid>section{box-sizing:border-box;padding:1mm;border-right:1px solid #111;border-bottom:1px solid #111}.middle-grid>section:nth-child(2n){border-right:0}.middle-grid>section:nth-last-child(-n+2){border-bottom:0}.territorial-block,.indemnity-block{min-height:42mm}.period-block,.premium-block{min-height:45mm}.public-liability-schedule-ne h3{margin:0 0 1mm;font-size:12px;font-weight:700}.territorial-block p{margin:0}.amount-row{display:grid;grid-template-columns:minmax(0,1fr) 12mm 28mm;min-height:5mm;align-items:center}.amount-row span:nth-child(n+2){text-align:right}.amount-row.total span:last-child{font-weight:700;text-decoration:underline}.period-range{display:grid;grid-template-columns:1fr 1fr}.period-range .info-row{grid-template-columns:18mm 3mm 1fr}.period-block>.info-row{grid-template-columns:32mm 3mm 1fr}.period-block .info-row span:first-child{font-weight:700}.renewal-note{margin:7mm 0 0}.description-block,.plant-block,.excess-block{box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.description-block{min-height:31mm}.plant-block{min-height:16mm}.excess-block{min-height:31mm;border-bottom:0}.description-block p,.plant-block p,.excess-block p{margin:0;text-align:justify}.public-liability-schedule-ne>footer{display:flex;min-height:42mm;justify-content:flex-end;padding:8mm 20mm 0}.signature{width:65mm;text-align:center}.signature p{display:flex;justify-content:center;gap:5mm;margin:0 0 11mm}.signature p:last-child{display:block}.signature span{font-weight:600}@media print{.public-liability-schedule-ne{break-after:auto;page-break-after:auto}}
.public-liability-schedule-ne {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.public-liability-schedule-ne .schedule-frame {
  border-width: 1px;
}
.public-liability-schedule-ne .policy-strip .field-label,
.public-liability-schedule-ne .schedule-frame h3,
.public-liability-schedule-ne .policy-strip .info-row span:first-child,
.public-liability-schedule-ne .business-line span:first-child,
.public-liability-schedule-ne .amount-row span:first-child,
.public-liability-schedule-ne .amount-row span:nth-child(2),
.public-liability-schedule-ne .period-block .info-row span:first-child {
  font-weight: 600;
}
.public-liability-schedule-ne .field-value,
.public-liability-schedule-ne .info-row span:last-child,
.public-liability-schedule-ne .business-line span:last-child,
.public-liability-schedule-ne .amount-row span:last-child {
  font-weight: 400;
}
.public-liability-schedule-ne .amount-row.tax,
.public-liability-schedule-ne .amount-row.total {
  font-weight: 600;
}
.public-liability-schedule-ne .amount-row.tax span:last-child,
.public-liability-schedule-ne .amount-row.total span:last-child {
  font-weight: 600;
}
.public-liability-schedule-ne .signature span {
  font-weight: 400;
}
.public-liability-schedule-ne > header {
  min-height: 0;
  margin: 0 0 2mm;
  text-align: center;
}
.public-liability-schedule-ne > header h1 {
  height: auto;
  font-size: 16px;
  line-height: 1.15;
}
.public-liability-schedule-ne > header p {
  position: static;
  margin: 2mm 0 0;
}
.public-liability-schedule-ne .schedule-frame {
  min-height: 0;
}
@media print {
  .public-liability-schedule-ne {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .public-liability-schedule-ne > header,
  .public-liability-schedule-ne .schedule-frame,
  .public-liability-schedule-ne .insured-block,
  .public-liability-schedule-ne .middle-grid,
  .public-liability-schedule-ne .territorial-block,
  .public-liability-schedule-ne .indemnity-block,
  .public-liability-schedule-ne .period-block,
  .public-liability-schedule-ne .premium-block,
  .public-liability-schedule-ne .description-block,
  .public-liability-schedule-ne .plant-block,
  .public-liability-schedule-ne .excess-block,
  .public-liability-schedule-ne > footer {
    min-height: 0;
  }
  .public-liability-schedule-ne .renewal-note {
    margin-top: 1mm;
  }
}
</style>
