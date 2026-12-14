<template>
  <article
    class="professional-indemnity-schedule engineering-schedule-page watermarked-schedule"
    lang="en"
  >
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
    <h1>Professional Indemnity Policy</h1>

    <section class="schedule-frame">
      <div class="policy-strip">
        <InfoRow label="Agent / D.O." :value="agentDo" />
        <InfoRow label="Bill No" :value="data.billNumber" />
        <InfoRow label="Policy No" :value="data.policyNumber" />
      </div>

      <section class="insured-block">
        <strong>The Insured</strong>
        <div>
          <p>{{ insuredName }}</p>
          <p>{{ address(data.insuredAddress) }}</p>
          <p v-if="text(data.accountInsured)">{{ text(data.accountInsured) }}</p>
          <p v-if="address(data.accountInsuredAddress)">{{ address(data.accountInsuredAddress) }}</p>
        </div>
      </section>

      <p class="business-line"><strong>The Business:</strong> {{ text(data.business) }}</p>

      <div class="middle-grid">
        <section class="territorial-block">
          <h2>The Territorial Limits</h2>
          <p>{{ text(data.territorialLimits) }}</p>
        </section>
        <section class="indemnity-block">
          <h2>Limits of Indemnity:</h2>
          <div v-for="(row, index) in indemnityRows" :key="index" class="premium-row">
            <span>{{ row.label }}</span><span>Rs</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>

        <section class="period-block">
          <h2>Period of Indemnity</h2>
          <div class="period-lines">
            <InfoRow label="From" :value="data.periodFrom" />
            <InfoRow label="To" :value="data.periodTo" />
            <InfoRow label="Issued Time" :value="data.issueTime" />
          </div>
        </section>
        <section class="premium-block">
          <h2>First Premium:</h2>
          <div
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            class="premium-row"
            :class="{
              'total-row': row.total || index === premiumRows.length - 1,
              tax: isTaxRow(row.label),
            }"
          >
            <span>{{ text(row.label) }}</span><span>Rs</span><span>{{ money(row.amount) }}</span>
          </div>
        </section>
      </div>

      <section class="description-block">
        <h2>Description Of Risk:</h2>
        <p>{{ text(data.descriptionOfRisk) }}</p>
      </section>
      <section class="excess-block">
        <h2>Compulsory Excess:</h2>
        <p>{{ text(data.compulsoryExcess) }}</p>
      </section>
      <p class="contract-line">{{ text(data.contractPeriod) }}</p>
    </section>

    <p v-if="text(data.warrantyDate)" class="warranty-line">{{ text(data.warrantyDate) }}</p>
    <div class="signed-line">
      <strong>SIGNED AT: {{ text(data.issuePlace) }}</strong>
      <strong>On the day of {{ text(data.issueDate) }}</strong>
    </div>

    <footer>
      <div class="qr-placeholder" aria-hidden="true"></div>
      <div class="signature">
        <p><em>For:</em><strong>{{ text(data.companyName) || '........................' }}</strong></p>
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

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')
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
  /stamp\s*duty|\bvat\b|value\s*added\s*tax|मू\.?\s*अ\.?\s*कर|मूल्य\s*अभिवृद्धि\s*कर/i.test(
    text(label),
  )
const money = (value) => {
  const displayed = text(value)
  if (!displayed) return ''
  const numeric = displayed.replace(/,/g, '').replace(/^rs\.?\s*/i, '').trim()
  return /^-?\d+(?:\.\d+)?$/.test(numeric) ? formatEnglishAmount(numeric) : displayed
}

const InfoRow = defineComponent({
  props: { label: String, value: null },
  setup(rowProps) {
    return () =>
      h('p', { class: 'info-row' }, [
        h('strong', rowProps.label),
        h('i', ':'),
        h('span', text(rowProps.value)),
      ])
  },
})

const address = (value) => {
  if (!value || typeof value !== 'object') return text(value)
  return [
    value.house_no,
    value.tole,
    value.ward_no && `Ward ${text(value.ward_no)}`,
    value.local_level_name || value.municipality || value.local_level,
    value.district_name || value.district,
    value.province_name || value.province,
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
const agentDo = useScheduleAgentDo(() => agencyText.value)
</script>

<style scoped>
.professional-indemnity-schedule{width:210mm;min-height:297mm;box-sizing:border-box;padding:1mm 4mm 5mm;background:#fff;color:#111;font-family:Arial,sans-serif;font-size:10.5px;font-weight:400;line-height:1.2}.professional-indemnity-schedule>h1{margin:0 0 3mm;text-align:center;font-size:12px;font-weight:700}.schedule-frame{min-height:221mm;border:2px solid #111}.policy-strip{display:grid;grid-template-columns:33% 30% 37%;border-bottom:1px solid #111}.policy-strip .info-row{grid-template-columns:auto 3mm 1fr;padding:1mm}.policy-strip .info-row>strong,.insured-block>strong,.business-line>strong{font-weight:700}.info-row{display:grid;grid-template-columns:29mm 3mm 1fr;min-height:4mm;margin:0;align-items:center}.info-row i{font-style:normal}.insured-block{display:grid;grid-template-columns:29mm 1fr;min-height:22mm;padding:1mm;border-bottom:1px solid #111}.insured-block p{margin:0 0 .8mm}.business-line{min-height:5mm;box-sizing:border-box;margin:0;padding:1mm;border-bottom:1px solid #111}.middle-grid{display:grid;grid-template-columns:50% 50%;border-bottom:1px solid #111}.middle-grid>section{box-sizing:border-box;padding:1mm;border-right:1px solid #111;border-bottom:1px solid #111}.middle-grid>section:nth-child(2n){border-right:0}.middle-grid>section:nth-last-child(-n+2){border-bottom:0}.territorial-block,.indemnity-block{min-height:42mm}.period-block,.premium-block{min-height:45mm}.middle-grid h2,.description-block h2,.excess-block h2{margin:0 0 1mm;font-size:10.5px;font-weight:700}.middle-grid p,.description-block p,.excess-block p{margin:0}.period-lines .info-row>strong{font-weight:700}.indemnity-block table{width:100%;border-collapse:collapse;table-layout:fixed}.indemnity-block td{padding:.7mm 0;border:0;overflow-wrap:anywhere}.indemnity-block td:first-child{text-align:left}.indemnity-block td:last-child{padding-right:3mm;text-align:right}.indemnity-block .numeric-column{text-align:right}.period-lines{display:grid;grid-template-columns:1fr 1fr}.period-lines .info-row:nth-child(3){grid-column:1/-1}.period-lines .info-row{grid-template-columns:25mm 3mm 1fr}.premium-row{display:grid;grid-template-columns:1fr 11mm 29mm;min-height:5mm;align-items:center}.premium-row>span:last-child,.premium-row>strong{text-align:right}.total-row strong{font-weight:600;text-decoration:underline}.description-block,.excess-block{box-sizing:border-box;padding:1mm;border-bottom:1px solid #111}.description-block{min-height:39mm}.excess-block{min-height:35mm}.contract-line{display:flex;min-height:15mm;box-sizing:border-box;margin:0;padding:10mm 1mm 1mm;align-items:flex-end}.warranty-line{margin:1mm 2mm}.signed-line{display:grid;grid-template-columns:33% 67%;padding:0 6mm}.professional-indemnity-schedule>footer{display:grid;grid-template-columns:65% 35%;min-height:35mm;padding:3mm 9mm}.qr-placeholder{width:29mm;height:29mm}.signature p{display:flex;justify-content:center;gap:4mm;margin:0 0 10mm}.signature strong{font-weight:600}@media print{.professional-indemnity-schedule{break-after:auto;page-break-after:auto}}
.indemnity-block td.remarks-cell{vertical-align:top;white-space:pre-wrap}
.total-row span:last-child{font-weight:600;text-decoration:underline}
.professional-indemnity-schedule {
  width: 100%;
  max-width: 900px;
  font-weight: 400;
}
.professional-indemnity-schedule .schedule-frame {
  border-width: 1px;
}
.professional-indemnity-schedule .policy-strip .info-row > strong,
.professional-indemnity-schedule .insured-block > strong,
.professional-indemnity-schedule .business-line > strong,
.professional-indemnity-schedule .middle-grid h2,
.professional-indemnity-schedule .period-lines .info-row > strong,
.professional-indemnity-schedule .premium-row > span:first-child,
.professional-indemnity-schedule .premium-row > span:nth-child(2) {
  font-weight: 600;
}
.professional-indemnity-schedule .info-row > span,
.professional-indemnity-schedule .indemnity-block td:last-child,
.professional-indemnity-schedule .premium-row > span:last-child {
  font-weight: 400;
}
.professional-indemnity-schedule .premium-row.tax,
.professional-indemnity-schedule .total-row {
  font-weight: 600;
}
.professional-indemnity-schedule .premium-row.tax > span:last-child,
.professional-indemnity-schedule .total-row > span:last-child {
  font-weight: 600;
}
.professional-indemnity-schedule .signature strong {
  font-weight: 400;
}
@media print {
  .professional-indemnity-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .professional-indemnity-schedule .schedule-frame,
  .professional-indemnity-schedule .insured-block,
  .professional-indemnity-schedule .middle-grid,
  .professional-indemnity-schedule .territorial-block,
  .professional-indemnity-schedule .indemnity-block,
  .professional-indemnity-schedule .period-block,
  .professional-indemnity-schedule .premium-block,
  .professional-indemnity-schedule .description-block,
  .professional-indemnity-schedule .excess-block,
  .professional-indemnity-schedule > footer {
    min-height: 0;
  }
  .professional-indemnity-schedule .contract-line {
    min-height: 0;
    padding: 1mm;
  }
}
</style>
