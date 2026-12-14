<template>
  <article class="schedule-four watermarked-schedule" :class="{ 'motor-compact-page': compactMotorMargins }" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
    <section class="certificate document-section">
      <header class="certificate-header">
        <p>अनुसूची - ४</p>
        <p>(दफा २.९ सँग सम्बन्धित)</p>
        <h1>सवारी साधन बीमाको प्रमाणपत्र</h1>
      </header>

      <div class="certificate-details">
        <ScheduleLine label="प्रमाण-पत्र जारी गर्ने बीमकको नाम र ठेगाना" :value="data.insurerNameAndAddress" suffix=":-" />
        <ScheduleLine label="प्रमाण-पत्र नं." :value="data.certificateNumber" suffix=":-" />
        <ScheduleLine label="प्रमाण-पत्र जारी मिति" :value="formatFieldValue('date', data.certificateIssueDate)" suffix=":-" />

        <NumberedLine number="१." label="बीमितको नाम:" :value="data.insuredName" />
        <NumberedLine number="२." label="ठेगाना:" :value="data.insuredAddress" />
        <NumberedLine number="३." label="टेलिफोन नं." :value="data.telephoneNumber" />
        <NumberedLine number="४." label="बीमालेख नं." :value="data.policyNumber" english />

        <div class="numbered-block">
          <span class="line-number">५.</span>
          <div>
            <p>तेस्रो पक्ष प्रतिको दायित्व बीमाको सीमा</p>
            <LimitLine marker="(क)" label="मानिसको शारीरिक क्षति वापत रु." :value="data.bodilyInjuryLimit" />
            <LimitLine marker="(ख)" label="सम्पत्तिको क्षति वापत रु." :value="data.propertyDamageLimit" />
          </div>
        </div>

        <NumberedLine number="६." label="प्रति यात्री बीमाङ्क रु." :value="data.perPassengerInsuredAmount" dotted />
        <NumberedLine
          number="७."
          label="चालक तथा अन्य बीमित कर्मचारीहरुको प्रति व्यक्ति बीमाङ्क रु."
          :value="data.driverEmployeeInsuredAmount"
          dotted
        />
      </div>

      <table class="vehicle-table">
        <caption>सवारी साधनको विवरण</caption>
        <thead>
          <tr>
            <th>किसिम</th>
            <th>बनोट</th>
            <th>दर्ता नं.<br />/मिति</th>
            <th>चेसीस नं.</th>
            <th>इन्जिन नं.</th>
            <th>भारवहन क्षमता/<br />सिट संख्या</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>{{ displayValue(data.vehicleType) }}</td>
            <td>{{ displayValue(data.vehicleMake) }}</td>
            <td>{{ displayValue(registrationText) }}</td>
            <td>{{ displayValue(data.chassisNumber) }}</td>
            <td>{{ displayValue(data.engineNumber) }}</td>
            <td>{{ displayValue(data.carryingCapacity) }}</td>
          </tr>
        </tbody>
      </table>

      <table class="validity-table">
        <caption>बीमालेख बहाल रहने अवधि</caption>
        <thead>
          <tr>
            <th>देखि</th>
            <th>सम्म</th>
            <th>प्रमाणित गर्ने अधिकारीको<br />हस्ताक्षर र मिति</th>
            <th>छाप</th>
            <th>कैफियत</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(period, index) in validityPeriods" :key="index">
            <td>{{ displayValue(period.from) }}</td>
            <td>{{ displayValue(period.to) }}</td>
            <td>{{ displayValue(period.certifyingOfficer) }}</td>
            <td>{{ displayValue(period.stamp) }}</td>
            <td>{{ displayValue(period.remarks) }}</td>
          </tr>
        </tbody>
      </table>

      <section class="notes">
        <h2>द्रष्टव्य:</h2>
        <div v-for="(note, index) in scheduleNotes" :key="index" class="note-line">
          <span>{{ displayValue(index + 1) }}.</span>
          <p>{{ displayValue(note) }}</p>
        </div>
      </section>
    </section>

    <section class="sticker-section document-section appended-page">
      <header class="certificate-header sticker-heading">
        <p>अनुसूची - ४.१</p>
        <p>(दफा २.९ सँग सम्बन्धित)</p>
        <h1>सवारी साधन बीमाको प्रमाण (स्टिकर)</h1>
      </header>

      <div class="sticker-card">
        <div class="sticker-brand-row">
          <div class="sticker-logo">
            <img v-if="data.stickerLogoUrl" :src="data.stickerLogoUrl" alt="लोगो" />
            <span v-else>लोगो</span>
          </div>
          <div class="sticker-brand-copy">
            <p>{{ displayValue(data.stickerCompanyName || '................ कम्पनी लि.') }}</p>
            <h2>सवारी साधन बीमाको प्रमाण (स्टिकर)</h2>
          </div>
        </div>

        <div class="sticker-columns">
          <div class="sticker-column">
            <p class="sticker-line">प्रमाण नं.: <span>{{ dottedValue(data.stickerCertificateNumber) }}</span></p>
            <p class="sticker-line">१. बीमितको नाम: <span>{{ dottedValue(stickerValue('insuredName')) }}</span></p>
            <p class="sticker-line">२. ठेगाना: <span>{{ dottedValue(stickerValue('insuredAddress')) }}</span></p>
            <p class="sticker-line">३. टेलिफोन नं.: <span>{{ dottedValue(stickerValue('telephoneNumber')) }}</span></p>
            <p class="sticker-line">४. बीमालेख नं.: <span>{{ toEnglishDigits(stickerValue('policyNumber') || '................') }}</span></p>

            <div class="sticker-validity">
              <p>बीमालेख बहाल रहने अवधि:</p>
              <div>
                <span>देखि: {{ dottedValue(formatFieldValue('date', data.stickerValidityFrom)) }}</span>
                <span>सम्म: {{ dottedValue(formatFieldValue('date', data.stickerValidityTo)) }}</span>
              </div>
            </div>
          </div>

          <div class="sticker-column sticker-limits">
            <p class="sticker-line">प्रमाण जारी मिति: <span>{{ dottedValue(formatFieldValue('date', data.stickerIssueDate)) }}</span></p>
            <div class="sticker-numbered-copy">
              <span>५.</span>
              <div>
                <p>तेस्रो पक्ष दायित्व बीमाको कुल सीमा</p>
                <p>(क) मानिसको शारीरिक क्षति वापत<br />रु. {{ stickerAmountValue('stickerBodilyInjuryLimit', 'bodilyInjuryLimit') }}</p>
                <p>(ख) सम्पत्तिको क्षति वापत रु. {{ dottedValue(stickerLimitValue('stickerPropertyDamageLimit', 'propertyDamageLimit')) }}</p>
              </div>
            </div>
            <p>६. प्रति यात्रु बीमाङ्क रु. {{ stickerAmountValue('stickerPassengerAmount', 'perPassengerInsuredAmount') }}</p>
            <p>
              ७. चालक/यात्रु/अन्य बीमित कर्मचारी प्रति व्यक्ति बीमा रु.
              {{ stickerAmountValue('stickerDriverEmployeeAmount', 'driverEmployeeInsuredAmount') }}
            </p>
          </div>
        </div>

        <div class="sticker-vehicle-details">
          <h2>सवारी साधनको विवरण:</h2>
          <div class="sticker-vehicle-grid">
            <p>किसिम: <span>{{ dottedValue(stickerValue('vehicleType')) }}</span></p>
            <p>चेसिस नं.: <span>{{ dottedValue(stickerValue('chassisNumber')) }}</span></p>
            <p>दर्ता नं.: <span>{{ dottedValue(stickerRegistrationText) }}</span></p>
            <p>बनोट: <span>{{ dottedValue(stickerValue('vehicleMake')) }}</span></p>
            <p>इन्जिन नं.: <span>{{ dottedValue(stickerValue('engineNumber')) }}</span></p>
            <p>भार वहन /सिट संख्या: <span>{{ dottedValue(stickerValue('carryingCapacity')) }}</span></p>
          </div>
        </div>
      </div>
    </section>

    <!-- <section class="endorsement-section document-section appended-page">
      <header class="certificate-header endorsement-heading">
        <p>अनुसूची - ४.२</p>
        <p>(दफा ५.९ सँग सम्बन्धित)</p>
        <h1>बीमालेख नामसारी सम्बन्धी सम्पुष्टि</h1>
      </header>

      <div class="endorsement-copy">
        <div class="endorsement-item">
          <span>(१)</span>
          <p>
            यो स्वीकार तथा मन्जुर गरिन्छ की यो सम्पुष्टि सम्बन्धित बीमालेखसँग संलग्न भई सोको
            अभिन्न अंग हुनेछ ।
          </p>
        </div>
        <div class="endorsement-item">
          <span>(२)</span>
          <p>
            प्राप्त प्रस्ताव फारामको आधारमा बीमालेखको तालिकामा उल्लेखित बीमितको सट्टामा
            <span class="fill-space">{{ dottedValue(data.transfereeName) }}</span> व्यवसाय वा पेशामा संलग्न
            <span class="fill-space">{{ dottedValue(data.transfereeOccupation) }}</span> लाई बीमित कायम गरिएको छ ।
          </p>
        </div>
        <div class="endorsement-item">
          <span>(३)</span>
          <p>
            अघिल्लो बीमितको बीमायोग्यहित कायम भएको अवधिको दावी नगरे वापतको छुट नयाँ बीमितलाई
            प्रदान गरिने छैन ।
          </p>
        </div>
        <div class="endorsement-item">
          <span>(४)</span>
          <p>बीमालेखमा उल्लेखित अपवाद, शर्त र सीमाहरु यथावत रहने छन् ।</p>
        </div>
      </div>
    </section> -->
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { computed, defineComponent, h } from 'vue'
import { schedule4DefaultNotes } from '@/components/policies/data/schedule4PolicyFields'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  compactMotorMargins: {
    type: Boolean,
    default: false,
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const displayValue = value => toNepaliDigits(value)
const dottedValue = (value) => displayValue(value || '................')
const defaultLimitAmount = formatNepaliAmount(500000, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const stickerValue = (key) => props.data[`sticker${key.charAt(0).toUpperCase()}${key.slice(1)}`] || props.data[key]
const stickerLimitValue = (stickerKey, certificateKey) => props.data[stickerKey] || props.data[certificateKey]
const stickerAmountValue = (stickerKey, certificateKey) => displayValue(stickerLimitValue(stickerKey, certificateKey) || defaultLimitAmount)

const stickerRegistrationText = computed(() => {
  const registration = stickerValue('registrationNumber')
  return registration && typeof registration === 'object' ? registration.display || '' : registration
})

const registrationText = computed(() => {
  const registration = props.data.registration ?? props.data.registrationNumber
  if (registration && typeof registration === 'object') return registration.display || ''
  if (props.data.registration) return props.data.registration
  return [registration, formatFieldValue('date', props.data.registrationDate)].filter(Boolean).join(' / ')
})

const scheduleNotes = computed(() => {
  if (Array.isArray(props.data.notes)) return props.data.notes.filter(note => note !== undefined && note !== null && note !== '')
  if (typeof props.data.notes === 'string' && props.data.notes.trim()) return props.data.notes.split(/\r?\n/).filter(Boolean)
  return schedule4DefaultNotes
})

const validityPeriods = computed(() => {
  const periods = Array.isArray(props.data.validityPeriods) ? props.data.validityPeriods.slice(0, 4) : []

  return Array.from({ length: 4 }, (_, index) => ({
    from: formatFieldValue('date', periods[index]?.from),
    to: formatFieldValue('date', periods[index]?.to),
    certifyingOfficer: periods[index]?.certifyingOfficer || '',
    stamp: periods[index]?.stamp || '',
    remarks: periods[index]?.remarks || '',
  }))
})

const ScheduleLine = defineComponent({
  props: {
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    suffix: { type: String, default: ':' },
  },
  setup(componentProps) {
    return () => h('div', { class: 'schedule-line' }, [
      h('span', `${displayValue(componentProps.label)}${componentProps.suffix}`),
      h('span', { class: 'line-value' }, displayValue(componentProps.value)),
    ])
  },
})

const NumberedLine = defineComponent({
  props: {
    number: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    dotted: { type: Boolean, default: false },
    // Keep digits in English (policy, endorsement numbers).
    english: { type: Boolean, default: false },
  },
  setup(componentProps) {
    return () => h('div', { class: 'numbered-line' }, [
      h('span', { class: 'line-number' }, displayValue(componentProps.number)),
      h('span', displayValue(componentProps.label)),
      h('span', { class: 'line-value' }, componentProps.english ? toEnglishDigits(componentProps.value ?? '') : componentProps.dotted ? dottedValue(componentProps.value) : displayValue(componentProps.value)),
    ])
  },
})

const LimitLine = defineComponent({
  props: {
    marker: { type: String, required: true },
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
  },
  setup(componentProps) {
    return () => h('div', { class: 'limit-line' }, [
      h('span', displayValue(componentProps.marker)),
      h('span', displayValue(componentProps.label)),
      h('span', { class: 'line-value' }, dottedValue(componentProps.value)),
    ])
  },
})
</script>

<style scoped>
.schedule-four {
  width: 100%;
  margin: 0 auto;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', 'Arial', 'Helvetica', sans-serif;
  font-size: 16px;
  line-height: 1.55;
}

.document-section {
  box-sizing: border-box;
  background: #fff;
}

.driver-clause {
  padding: 8px 10px;
  border: 1.5px solid #222;
}

.driver-clause h2,
.notes h2 {
  margin: 0 0 4px;
  font-size: inherit;
  font-weight: 700;
  text-decoration: underline;
  text-underline-offset: 3px;
}

.driver-clause p {
  margin: 0;
  line-height: 2;
  text-align: justify;
}

.certificate {
  min-height: 297mm;
  margin-top: 20px;
  padding: 13mm 16mm 14mm;
}

.schedule-four.motor-compact-page .certificate,
.schedule-four.motor-compact-page .appended-page {
  padding: 0 1mm 3mm 3mm !important;
}

.certificate-header {
  margin-bottom: 10px;
  text-align: center;
  font-weight: 700;
}

.certificate-header p,
.certificate-header h1 {
  margin: 0;
  font-size: 18px;
  line-height: 1.4;
}

.certificate-details {
  margin-top: 8px;
}

.schedule-line,
.numbered-line,
.numbered-block,
.limit-line {
  display: flex;
  min-width: 0;
  gap: 9px;
}

.schedule-line,
.numbered-line {
  min-height: 30px;
  align-items: baseline;
}

.line-number {
  width: 34px;
  flex: 0 0 34px;
}

.line-value {
  min-width: 0;
  flex: 1;
  overflow-wrap: anywhere;
}

.numbered-block > div {
  flex: 1;
}

.numbered-block p {
  margin: 0;
}

.limit-line {
  min-height: 30px;
  margin-left: 6px;
}

.limit-line > :first-child {
  width: 36px;
  flex: 0 0 36px;
}

table {
  width: 92%;
  margin-right: auto;
  margin-left: auto;
  border-collapse: collapse;
  table-layout: fixed;
}

caption {
  padding: 2px 6px;
  border: 1.3px solid #222;
  border-bottom: 0;
  font-weight: 700;
}

th,
td {
  height: 34px;
  padding: 3px 5px;
  border: 1.3px solid #222;
  text-align: center;
  vertical-align: middle;
  overflow-wrap: anywhere;
}

th {
  font-weight: 400;
}

.vehicle-table {
  margin-top: 8px;
}

.vehicle-table th:nth-child(1),
.vehicle-table th:nth-child(2) {
  width: 11%;
}

.vehicle-table th:nth-child(3) {
  width: 17%;
}

.vehicle-table th:nth-child(4),
.vehicle-table th:nth-child(5) {
  width: 16%;
}

.vehicle-table th:nth-child(6) {
  width: 29%;
}

.validity-table {
  margin-top: 10px;
}

.validity-table th:nth-child(1),
.validity-table th:nth-child(2) {
  width: 13%;
}

.validity-table th:nth-child(3) {
  width: 34%;
}

.validity-table th:nth-child(4) {
  width: 22%;
}

.validity-table th:nth-child(5) {
  width: 18%;
}

.validity-table tbody td {
  height: 25px;
}

.notes {
  margin-top: 14px;
}

.note-line {
  display: grid;
  grid-template-columns: 28px 1fr;
  gap: 4px;
}

.note-line p {
  margin: 0 0 6px;
  text-align: justify;
}

.appended-page {
  min-height: 297mm;
  margin-top: 20px;
  padding: 13mm 14mm 14mm;
}

.sticker-heading {
  margin-bottom: 12px;
}

.sticker-card {
  border: 1.4px solid #222;
}

.sticker-brand-row {
  position: relative;
  display: flex;
  min-height: 90px;
  align-items: center;
  justify-content: center;
  padding: 8px 16px;
}

.sticker-logo {
  position: absolute;
  top: 12px;
  left: 16px;
  display: grid;
  width: 68px;
  height: 68px;
  place-items: center;
  overflow: hidden;
  border: 1.3px solid #222;
  border-radius: 50%;
  font-size: 14px;
}

.sticker-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.sticker-brand-copy {
  text-align: center;
}

.sticker-brand-copy p,
.sticker-brand-copy h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
}

.sticker-brand-copy h2 {
  margin-top: 5px;
}

.sticker-columns {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 20px;
  padding: 4px 12px 8px;
}

.sticker-column {
  min-width: 0;
}

.sticker-column p {
  margin: 0 0 7px;
}

.sticker-line {
  display: flex;
  gap: 5px;
}

.sticker-line span {
  min-width: 0;
  flex: 1;
  overflow-wrap: anywhere;
}

.sticker-validity {
  margin-top: 16px;
}

.sticker-validity p {
  margin-bottom: 3px;
  font-weight: 700;
}

.sticker-validity > div {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 14px;
}

.sticker-numbered-copy {
  display: grid;
  grid-template-columns: 22px 1fr;
  gap: 3px;
}

.sticker-numbered-copy p {
  margin-bottom: 6px;
}

.sticker-vehicle-details {
  padding: 4px 12px 8px;
}

.sticker-vehicle-details h2 {
  margin: 0 0 7px;
  text-align: center;
  font-size: inherit;
  font-weight: 700;
  text-decoration: underline;
  text-underline-offset: 3px;
}

.sticker-vehicle-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  column-gap: 20px;
  row-gap: 5px;
}

.sticker-vehicle-grid p {
  display: flex;
  min-width: 0;
  gap: 4px;
  margin: 0;
}

.sticker-vehicle-grid span {
  min-width: 0;
  flex: 1;
  overflow-wrap: anywhere;
}

.endorsement-heading {
  margin-bottom: 8px;
}

.endorsement-copy {
  max-width: 172mm;
  margin: 0 auto;
}

.endorsement-item {
  display: grid;
  grid-template-columns: 34px 1fr;
  gap: 9px;
  margin-bottom: 6px;
}

.endorsement-item p {
  margin: 0;
  line-height: 1.9;
  text-align: justify;
}

.fill-space {
  display: inline-block;
  min-width: 110px;
  text-align: center;
}

@media (max-width: 700px) {
  .schedule-four {
    min-width: 680px;
    font-size: 14px;
  }
}

@media print {
  .schedule-four {
    width: 100%;
    max-width: none;
    font-size: 14px;
    print-color-adjust: exact;
  }

  .driver-clause {
    break-after: page;
  }

  .certificate {
    min-height: 297mm;
    margin-top: 0;
    break-before: page;
  }

  .appended-page {
    min-height: 297mm;
    margin-top: 0;
    break-before: page;
    break-after: page;
  }
}
</style>
