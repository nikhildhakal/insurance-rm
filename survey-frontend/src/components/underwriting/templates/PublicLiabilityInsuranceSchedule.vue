<template>
  <article
    class="public-liability-schedule engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <header>
      <h1>{{ title }}</h1>
      <p v-if="text(data.inLieuPolicyNumber)">
        In lieu of Policy Number: {{ text(data.inLieuPolicyNumber) }}
      </p>
    </header>

    <section class="schedule-frame">
      <div class="policy-strip">
        <InfoRow label="Agent / D.O." :value="agentDo" />
        <InfoRow label="Bill No" :value="data.billNumber" />
        <InfoRow label="Policy No" :value="data.policyNumber" />
      </div>

      <section class="insured-block">
        <h3>The Insured:</h3>
        <p>{{ insuredName }}</p>
        <p>{{ address(data.insuredAddress) }}</p>
      </section>

      <p class="business-line"><span>{{ businessLabel }}</span><span>{{ text(data.business) }}</span></p>

      <div class="middle-grid">
        <section class="territorial-block">
          <h3>The Territorial Limits</h3>
          <p>{{ text(data.territorialLimits) }}</p>
        </section>

        <section class="indemnity-block">
          <h3>Limits of Indemnity:</h3>
          <div v-for="(row, index) in indemnityRows" :key="index" class="amount-row">
            <span>{{ row.label }}</span><span>Rs</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>

        <section class="period-block">
          <h3>Period of Indemnity</h3>
          <div class="period-range">
            <InfoRow label="From" :value="data.periodFrom" />
            <InfoRow label="To" :value="data.periodTo" />
          </div>
          <InfoRow label="Issued Date" :value="data.issueDate" />
          <InfoRow label="Issued Time" :value="data.issueTime" />
          <p class="renewal-note">{{ subsequentPeriodNote }}</p>
        </section>

        <section class="premium-block">
          <h3>First Premium:</h3>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="amount-row"
            :class="{
              total: row.total || index === premiumRows.length - 1,
              tax: isTaxRow(row.label),
            }"
          >
            <span>{{ text(row.label) }}</span><span>Rs</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>
      </div>

      <section class="description-block">
        <h3>Description Of Risk:</h3>
        <p>{{ text(data.descriptionOfRisk) }}</p>
      </section>

      <section class="plant-block">
        <h3>Plant:</h3>
        <p>{{ text(data.plant) }}</p>
      </section>

      <section class="excess-block">
        <h3>Compulsory Excess:</h3>
        <p>{{ text(data.compulsoryExcess) }}</p>
      </section>
    </section>

    <footer>
      <div class="signature">
        <p><em>For:</em><span>{{ text(data.companyName) || '........................' }}</span></p>
        <p>Authorised Signature</p>
      </div>
    </footer>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, defineComponent, h } from 'vue'
import {
  formatEnglishAmount,
  toEnglishDigits,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { buildLiabilityIndemnityRows } from '@/components/underwriting/templates/data/publicLiabilityScheduleRelations'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  title: { type: String, default: 'Public Liability Insurance' },
  businessLabel: { type: String, default: 'The Business:' },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
const title = computed(() => props.title)
const businessLabel = computed(() => props.businessLabel)
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    const selected =
      value.label_en ??
      value.name_en ??
      value.label ??
      value.name ??
      value.value_en ??
      value.value ??
      value.label_np ??
      ''
    return selected === value ? '' : plainValue(selected)
  }
  return String(value ?? '').trim()
}
const text = (value) => toEnglishDigits(plainValue(value)).trim()
const insuredName = computed(() => text(props.data.insuredName).replace(/^श्री\s*/u, 'M/s '))
const isTaxRow = (label) =>
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|टिकट\s*दस्तुर|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    plainValue(label),
  )
const numericText = (value) => {
  const normalized = text(value)
    .replace(/,/g, '')
    .replace(/^rs\.?\s*/i, '')
    .trim()
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? normalized : ''
}
const money = (value) => {
  const displayed = text(value)
  if (!displayed) return ''
  const numeric = numericText(displayed)
  return numeric ? formatEnglishAmount(numeric) : displayed
}

const InfoRow = defineComponent({
  props: { label: String, value: null },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('span', { class: 'field-label' }, rowProps.label),
        h('i', ':'),
        h('span', { class: 'field-value' }, text(rowProps.value)),
      ])
  },
})

const address = (value) => {
  let source = value
  if (typeof source === 'string' && source.trim().startsWith('{')) {
    try {
      source = JSON.parse(source)
    } catch {
      return text(source)
    }
  }
  if (!source || typeof source !== 'object') return text(source)
  return [
    source.house_no,
    source.tole,
    source.ward_no && `Ward ${text(source.ward_no)}`,
    source.local_level_name || source.municipality || source.local_level,
    source.district_name || source.district,
    source.province_name || source.province,
  ]
    .filter(Boolean)
    .map(text)
    .join(', ')
}

const agencyText = computed(() =>
  [props.data.agencyCode, props.data.agencyName].filter(Boolean).map(text).join('-'),
)

const indemnityRows = computed(() => buildLiabilityIndemnityRows(props.data))

const premiumRows = computed(() =>
  (Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []).filter((row) =>
    text(row?.amount),
  ),
)

const subsequentPeriodNote = computed(
  () =>
    text(props.data.subsequentPeriodNote) ||
    'Any subsequent period for which the insured shall pay and the company shall agree to accept a renewal premium',
)
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.public-liability-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:1mm 4mm 5mm;background:#fff;color:#111;font-family:Arial,sans-serif;font-size:12px;font-weight:400;line-height:1.2}.public-liability-schedule>header{position:relative;min-height:15mm;text-align:center}.public-liability-schedule>header h1,.public-liability-schedule>header h2{margin:0;font-size:13px;line-height:1.15}.public-liability-schedule>header h1{font-weight:700}.public-liability-schedule>header h2{font-weight:400}.public-liability-schedule>header p{position:absolute;right:0;bottom:1mm;margin:0;font-weight:600}.schedule-frame{min-height:221mm;border:2px solid #111}.policy-strip{display:grid;grid-template-columns:32% 29% 39%;border-bottom:1px solid #111}.policy-strip .info-row{grid-template-columns:auto 3mm 1fr;min-height:6mm;padding:0 1mm}.policy-strip .info-row span:first-child{font-weight:700}.info-row{display:grid;grid-template-columns:27mm 3mm 1fr;min-height:4.5mm;margin:0;align-items:center}.info-row i{font-style:normal}.insured-block{min-height:24mm;box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.insured-block h3,.insured-block p{margin:0 0 1mm}.business-line{display:grid;grid-template-columns:28mm 1fr;min-height:6mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.middle-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.middle-grid>section{box-sizing:border-box;padding:1mm;border-right:1px solid #111;border-bottom:1px solid #111}.middle-grid>section:nth-child(2n){border-right:0}.middle-grid>section:nth-last-child(-n+2){border-bottom:0}.territorial-block,.indemnity-block{min-height:42mm}.period-block,.premium-block{min-height:45mm}.public-liability-schedule h3{margin:0 0 1mm;font-size:12px;font-weight:700}.territorial-block p{margin:0}.amount-row{display:grid;grid-template-columns:minmax(0,1fr) 12mm 28mm;min-height:5mm;align-items:center}.amount-row span:nth-child(n+2){text-align:right}.amount-row.total span:last-child{font-weight:700;text-decoration:underline}.period-range{display:grid;grid-template-columns:1fr 1fr}.period-range .info-row{grid-template-columns:16mm 3mm 1fr}.period-block>.info-row{grid-template-columns:27mm 3mm 1fr}.period-block .info-row span:first-child{font-weight:700}.renewal-note{margin:7mm 0 0}.description-block,.plant-block,.excess-block{box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.description-block{min-height:31mm}.plant-block{min-height:16mm}.excess-block{min-height:31mm;border-bottom:0}.description-block p,.plant-block p,.excess-block p{margin:0;text-align:justify}.public-liability-schedule>footer{display:flex;min-height:42mm;justify-content:flex-end;padding:8mm 20mm 0}.signature{width:65mm;text-align:center}.signature p{display:flex;justify-content:center;gap:5mm;margin:0 0 11mm}.signature p:last-child{display:block}.signature span{font-weight:600}@media print{.public-liability-schedule{break-after:auto;page-break-after:auto}}
.public-liability-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.public-liability-schedule .schedule-frame {
  border-width: 1px;
}
.public-liability-schedule .policy-strip .field-label,
.public-liability-schedule .schedule-frame h3,
.public-liability-schedule .policy-strip .info-row span:first-child,
.public-liability-schedule .business-line span:first-child,
.public-liability-schedule .amount-row span:first-child,
.public-liability-schedule .amount-row span:nth-child(2),
.public-liability-schedule .period-block .info-row span:first-child {
  font-weight: 600;
}
.public-liability-schedule .field-value,
.public-liability-schedule .info-row span:last-child,
.public-liability-schedule .business-line span:last-child,
.public-liability-schedule .amount-row span:last-child {
  font-weight: 400;
}
.public-liability-schedule .amount-row.tax,
.public-liability-schedule .amount-row.total {
  font-weight: 600;
}
.public-liability-schedule .amount-row.tax span:last-child,
.public-liability-schedule .amount-row.total span:last-child {
  font-weight: 600;
}
.public-liability-schedule .signature span {
  font-weight: 400;
}
.public-liability-schedule > header {
  min-height: 0;
  margin: 0 0 2mm;
  text-align: center;
}
.public-liability-schedule > header h1 {
  height: auto;
  font-size: 16px;
  line-height: 1.15;
}
.public-liability-schedule > header p {
  position: static;
  margin: 2mm 0 0;
}
.public-liability-schedule .schedule-frame {
  min-height: 0;
}
@media print {
  .public-liability-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .public-liability-schedule > header,
  .public-liability-schedule .schedule-frame,
  .public-liability-schedule .insured-block,
  .public-liability-schedule .middle-grid,
  .public-liability-schedule .territorial-block,
  .public-liability-schedule .indemnity-block,
  .public-liability-schedule .period-block,
  .public-liability-schedule .premium-block,
  .public-liability-schedule .description-block,
  .public-liability-schedule .plant-block,
  .public-liability-schedule .excess-block,
  .public-liability-schedule > footer {
    min-height: 0;
  }
  .public-liability-schedule .renewal-note {
    margin-top: 1mm;
  }
}
</style>
