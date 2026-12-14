<template>
  <article class="burglary-house-breaking-schedule engineering-schedule-page watermarked-schedule" lang="ne">
    <section class="burglary-page primary-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
      <header class="title">सेंधमारी तथा नकबजनी बीमालेखको</header>

      <section class="schedule-frame">
        <div class="top-grid">
          <section class="insured-panel">
            <strong>बीमित :</strong>
            <div class="insured-lines">
              <p v-if="data.bankName">{{ np(data.bankName) }}</p>
              <p v-if="data.bankBranch" class="indent">{{ np(data.bankBranch) }}</p>
              <p v-if="data.borrowerName">ऋणी श्री {{ np(data.borrowerName) }}</p>
              <p v-if="data.borrowerAddress" class="indent">{{ borrowerAddressText }}</p>
              <p v-if="!data.bankName && !data.borrowerName">{{ np(data.insuredName) }}</p>
              <p v-if="!data.borrowerAddress">{{ insuredAddressText }}</p>
            </div>

            <div class="premium-table">
              <div
                v-for="(row, index) in premiumRows"
                :key="`${row.label}-${index}`"
                class="premium-row"
                :class="{ total: row.total, tax: isTaxRow(row) }"
              >
                <span>{{ np(row.label) }}</span><b>{{ row.rate }}</b><em>{{ row.amount }}</em>
              </div>
            </div>
          </section>

          <section class="meta-panel">
            <dl>
              <template v-for="row in metaRows" :key="row.label">
                <dt class="meta-label">{{ row.label }}</dt>
                <dd class="meta-separator">:</dd>
                <dd class="meta-value" :class="{ amount: row.amount }">{{ row.value }}</dd>
              </template>
            </dl>
            <strong class="period-title">बीमा अवधि :</strong>
            <dl class="period">
              <dt class="meta-label">देखि</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ np(data.periodFrom) }}</dd>
              <dt class="meta-label">सम्म</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ np(data.periodTo) }}</dd>
              <dt class="meta-label">विजक/ रसिद नं.</dt>
              <dd class="meta-separator">:</dd>
              <dd class="meta-value">{{ np(data.receiptNumber) }}</dd>
            </dl>
          </section>
        </div>

        <p class="risk-location">
          कुनै कम्पनीयुक्त वा खुल्ला स्थान र भवन बाहिर रहेको टहरा, ग्यारेज वा विशेष रूपमा बीमा
          गरिएकोमा बाहेक मूल परिसरसँग जोडिएको वा नजोडिएको अन्य भवन यस अन्तर्गत नपर्ने ।
          <span v-if="locationText"><strong>स्थान:</strong> {{ locationText }}</span>
        </p>

        <h2><strong>बीमा गरिएको सम्पत्तिको विवरण</strong></h2>
        <section class="property-details">
          <p>
            कुल बीमाङ्क रु {{ np(data.totalSumInsured || '................') }}
            नबढ्ने गरी उक्त परिसरमा रहेको बीमितको आफ्नै सम्पत्ति वा नासोमा वा धरीटी वा कमिशन लिई
            जिम्मा लिइएको वा अरूसँग संयुक्त नाउँमा रहेको कारणबाट निजको जवाफदेही भएको सम्पत्ति
            सेंधमारी तथा नकबजनीबाट हुने नोक्सानी भएमा ।
          </p>
          <p v-if="data.propertyDescription" class="description">{{ propertyDescriptionText }}</p>
          <div class="coverage">
            <div v-if="data.generalTemplate" class="general-template-content">{{ data.generalTemplate }}</div>
            <template v-else>
              <p>यस बीमालेख अवधिभर लगाइएको बन्देज:</p>
              <ol>
                <li>
                  उल्लेखित भित्र या सम्बन्धित व्यक्तिहरूको वेइमानी वा बदनियतको विरुद्ध सुरक्षा प्रणाली
                  अपनाउनु पर्नेछ ।
                </li>
                <li>राति समयमा परिवारिक सदस्य वा सुरक्षा गार्ड अनिवार्य उपस्थित हुनुपर्नेछ ।</li>
                <li>
                  उल्लेखित भित्रमा राखिएका उपरोक्त सामानहरूको हिसाब किताबको विवरण बिल/बिजक अनुसार
                  अनिवार्य राख्नुपर्नेछ ।
                </li>
                <li>सबै ढोका तथा झ्यालहरू सुरक्षित ढंगले बन्द गरिनु पर्नेछ ।</li>
              </ol>
              <p>
                अनिवार्य अधिक : बीमितले प्रत्येक दाबीको पहिलो हानी नोक्सानी रकमको ५ प्रतिशत अथवा
                न्यूनतम रु. २,५००.०० मध्ये जुन बढी हुन्छ सो आफैंले व्यहोर्नु पर्नेछ ।
              </p>
              <p>
                यस बीमालेख अन्तर्गत हुलदंगा, आतंकवाद तथा द्वेषपूर्ण कार्य र द्वेषपूर्ण कार्यको जोखिम
                समावेश गरिएको छैन ।
              </p>
            </template>
          </div>
        </section>
      </section>

      <footer class="primary-footer">
        <p class="footer-copy">
          यसको साक्षी स्वरूप, कम्पनीको निर्देशक समितिबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
        </p>
        <div class="signature">
          <p class="company-signature"><em>निमित्त</em>&nbsp;&nbsp;{{ np(data.companyName || '..................................') }}</p>
          <p class="signature-space">अधिकृत हस्ताक्षर</p>
          <p><strong>नाम:</strong> {{ np(data.authorizedName || '') }}</p>
          <p><strong>पद:</strong> {{ np(data.authorizedDesignation || '') }}</p>
        </div>
      </footer>
    </section>

    <DynamicScheduleAttachment
      :data="data"
      :numeric-decimals="2"
      class="burglary-attachment-page"
      title="सेंधमारी तथा नकबजनी बीमालेखको संलग्न सूची"
    />
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed, onMounted, ref, watch } from 'vue'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import DynamicScheduleAttachment from '@/components/underwriting/templates/DynamicScheduleAttachment.vue'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')
const np = (value) => {
  const plain = (input) => {
    if (Array.isArray(input)) return input.map(plain).filter(Boolean).join(', ')
    if (input && typeof input === 'object') {
      return plain(input.label_np ?? input.nepali_name ?? input.label ?? input.name ?? input.value ?? '')
    }
    return String(input ?? '').trim()
  }
  return toNepaliDigits(plain(value))
}
const rateValue = (value) => {
  if (value === '' || value == null) return ''
  const text = toEnglishDigits(value).trim().replace(/%$/, '').replace(/,/g, '')
  const numericRate = Number(text)
  return Number.isFinite(numericRate) ? np(numericRate.toFixed(2)) : np(value)
}
const percentage = (value) => {
  const displayed = rateValue(value).trim().replace(/%$/, '')
  return displayed ? `${displayed}%` : ''
}

const fallbackPremiumRows = computed(() => [
  { label: 'शुरु बीमाशुल्क', rate: '', amount: np(props.data.grossPremium) },
  {
    label: 'प्रत्यक्ष छुट',
    rate: percentage(props.data.discountRate),
    amount: `(${np(props.data.discountAmount)})`,
  },
  { label: 'जम्मा', rate: '', amount: np(props.data.premiumAfterDiscount) },
  { label: 'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य', rate: '', amount: np(props.data.riotPremium) },
  { label: 'जम्मा', rate: '', amount: np(props.data.premiumSubtotal) },
  { label: 'थप टिकट दस्तुर रु.', rate: '', amount: np(props.data.stampDuty) },
  {
    label: `थप ${rateValue(props.data.vatRate || 13)}% मू. अ. कर. रु.`,
    rate: '',
    amount: np(props.data.vatAmount),
  },
  { label: 'कुल जम्मा रु.', rate: '', amount: np(props.data.totalPremium), total: true },
])
const rawPremiumRows = computed(() => {
  const rows = Array.isArray(props.data.premiumRows) ? props.data.premiumRows : []
  if (!rows.length) return fallbackPremiumRows.value

  return rows.map((row) => ({
    ...row,
    rate: percentage(row?.rate),
    amount: np(row?.amount),
  }))
})
// Hide zero-amount rows and a subtotal right after one that repeats the amount above.
const premiumRows = computed(() => withoutZeroAmountRows(rawPremiumRows.value))
const isTaxRow = (row) => /stamp\s*duty|\bvat\b|टिकट|मू\.\s*अ\.\s*कर/i.test(String(row?.label ?? ''))

const { districts, provinces, load: loadDistricts } = useDistricts()
const municipalities = ref([])
const loadedMunicipalityDistricts = new Set()

const parseAddress = (value) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) return value
  if (typeof value !== 'string') return null
  const text = value.trim()
  if (!text.startsWith('{')) return null
  try {
    const parsed = JSON.parse(text)
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
  } catch {
    return null
  }
}

const addressObjects = computed(() =>
  [
    props.data.insuredAddress,
    props.data.borrowerAddress,
    props.data.riskLocation,
    props.data.propertyDescription,
  ]
    .map(parseAddress)
    .filter(Boolean),
)

const districtIds = computed(() => [
  ...new Set(addressObjects.value.map((address) => address.district_id).filter(Boolean)),
])

const loadMunicipalities = async (districtId) => {
  const key = String(districtId ?? '').trim()
  if (!key || loadedMunicipalityDistricts.has(key)) return
  loadedMunicipalityDistricts.add(key)
  try {
    const { data } = await api.get('/api/municipalities', { params: { district_id: key } })
    const rows = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : []
    const knownIds = new Set(municipalities.value.map((item) => String(item.id)))
    municipalities.value.push(...rows.filter((item) => !knownIds.has(String(item.id))))
  } catch {
    loadedMunicipalityDistricts.delete(key)
  }
}

watch(districtIds, (ids) => ids.forEach(loadMunicipalities), { immediate: true })

// Address from the shared field formatter (lib/fieldValueFormatter.js), in Nepali digits.
const formattedAddress = (value) =>
  np(formatFieldValue('address', value, {
    language: 'ne',
    lookups: { provinces, districts: districts.value, municipalities: municipalities.value },
  }))

const insuredAddressText = computed(() => formattedAddress(props.data.insuredAddress))
const borrowerAddressText = computed(() => formattedAddress(props.data.borrowerAddress))
const locationText = computed(() => formattedAddress(props.data.riskLocation))
const propertyDescriptionText = computed(() => formattedAddress(props.data.propertyDescription))

onMounted(() => {
  loadDistricts().catch(() => {})
})
const metaRows = computed(() => [
  { label: 'बीमालेख नं.', value: toEnglishDigits(props.data.policyNumber ?? '') },
  { label: 'अभिकर्ता / वि. अ.', value: agentDo.value },
  { label: 'जारी स्थान', value: np(props.data.issuePlace) },
  { label: 'जारी मिति', value: np(props.data.issueDate) },
  { label: 'जारी समय', value: np(props.data.issueTime) },
  { label: '(क) बीमाङ्क रकम रु', value: np(props.data.totalSumInsured), amount: true },
])
const agentDo = useScheduleAgentDo(() => np(props.data.agencyName))
</script>

<style scoped>
.burglary-house-breaking-schedule {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  margin: 0 auto;
  box-sizing: border-box;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.32;
}
.burglary-page {
  width: 100%;
  min-height: 297mm;
  box-sizing: border-box;
  background: #fff;
}
.primary-page {
  padding: 0;
}
.title {
  margin-bottom: 5px;
  text-align: center;
  font-weight: 600;
  font-size: 14px;
  line-height: 1.18;
}
.schedule-frame {
  min-height: 218mm;
  box-sizing: border-box;
  border: 1px solid #111;
  font-weight: 400;
}
.top-grid {
  display: grid;
  grid-template-columns: 44% 56%;
  min-height: 82mm;
  border-bottom: 1px solid #111;
}
.insured-panel {
  position: relative;
  min-width: 0;
  padding: 2mm 1mm 0;
  border-right: 1px solid #111;
}
.insured-lines {
  min-height: 44mm;
  padding: 1mm 0;
}
.insured-lines p {
  margin: 0 0 1.5mm;
}
.insured-lines .indent {
  padding-left: 8mm;
}
.premium-table {
  margin: 0 -1mm;
  border-top: 1px solid #111;
  padding: 1mm;
}
.premium-row {
  display: grid;
  grid-template-columns: 1fr 12mm 23mm;
  min-height: 4.6mm;
  align-items: center;
}
.premium-row b {
  text-align: right;
  font-weight: 600;
}
.premium-row em {
  text-align: right;
  font-style: normal;
}
.premium-row.total {
  font-weight: 600;
  text-decoration: underline;
}
.premium-row.tax,
.premium-row.tax b {
  font-weight: 600;
}
.meta-panel {
  padding: 4mm 2mm;
}
.meta-panel dl {
  display: grid;
  grid-template-columns: 34mm 3mm 1fr;
  margin: 0;
  row-gap: 1.5mm;
}
.meta-panel dt,
.meta-panel dd {
  margin: 0;
}
.meta-panel dt {
  font-weight: 600;
}
.insured-panel > strong,
.period-title,
.risk-location span strong {
  font-weight: 600;
}
.meta-panel dd.meta-value {
  font-weight: 400;
}
.meta-panel dd.amount {
  text-align: left;
}
.period-title {
  display: block;
  margin-top: 2mm;
  padding-top: 2mm;
  border-top: 1px solid #111;
}
.period {
  margin-top: 1mm !important;
}
.meta-panel dl > dt:first-child {
  font-weight: 600;
}
:deep(.burglary-attachment-page .table-section > h3),
:deep(.burglary-attachment-page .table-section thead th),
:deep(.burglary-attachment-page .dynamic-attachment-page header .policy-number > span) {
  font-weight: 600;
}
:deep(.burglary-attachment-page .dynamic-attachment-page .serial) {
  width: 6%;
  text-align: center;
}
.risk-location {
  min-height: 10mm;
  box-sizing: border-box;
  margin: 0;
  padding: 1mm;
  border-bottom: 1px solid #111;
  font-size: 12px;
}
.risk-location span {
  margin-left: 3mm;
  font-weight: 400;
}
.risk-location span strong {
  font-weight: 600;
}
.schedule-frame h2 {
  height: 7mm;
  box-sizing: border-box;
  margin: 0;
  padding: 1mm;
  text-align: center;
  border-bottom: 1px solid #111;
  font-size: 13px;
}
.property-details {
  height: 118mm;
  box-sizing: border-box;
  padding: 2mm 1mm;
}
.property-details p {
  margin: 0 0 2mm;
  text-align: justify;
}
.property-details .description {
  font-weight: 400;
}
.coverage {
  margin-top: 2mm;
}
.general-template-content {
  white-space: pre-line;
}
.coverage ol {
  margin: 0 0 0 5mm;
  padding-left: 4mm;
}
.coverage li {
  margin-bottom: 0.7mm;
}
.primary-footer {
  display: block;
  min-height: 0;
  padding: 3mm 0;
}
.footer-copy {
  margin: 0 0 8mm;
  line-height: 1.3;
}
.signature {
  width: 38%;
  margin-left: auto;
  text-align: right;
}
.signature p {
  margin: 0 0 2mm;
}
.signature-space {
  margin-top: 10mm !important;
}
.company-signature {
  font-weight: 600;
}
:deep(.burglary-attachment-page) {
  width: 100%;
  box-sizing: border-box;
  padding: 4mm;
  font-weight: 400;
}
:deep(.burglary-attachment-page h3) {
  border: 1px solid #111;
  border-bottom: 0;
}
:deep(.burglary-attachment-page th),
:deep(.burglary-attachment-page td) {
  border: 1px solid #111;
  font-weight: 400;
}
:deep(.burglary-attachment-page th),
:deep(.burglary-attachment-page tfoot th) {
  font-weight: 600;
}
:deep(.burglary-attachment-page th:nth-child(2)),
:deep(.burglary-attachment-page td:nth-child(2)) {
  width: 35%;
}
@media print {
  .burglary-house-breaking-schedule {
    max-width: none;
    min-height: 0;
    padding: 4mm;
  }
  .primary-page {
    padding: 0;
  }
  .burglary-page {
    min-height: 0;
  }
  .schedule-frame {
    height: auto;
    min-height: 0;
  }
  .property-details {
    height: auto;
    min-height: 100mm;
  }
  :deep(.burglary-attachment-page) {
    width: 100%;
    min-height: 0;
    padding: 4mm;
    font-weight: 400;
  }
  .burglary-page {
    break-after: page;
    page-break-after: always;
  }
  .burglary-page:last-child {
    break-after: auto;
    page-break-after: auto;
  }
}
</style>
