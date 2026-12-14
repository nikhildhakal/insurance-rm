<template>
  <article class="schedule-seven watermarked-schedule" lang="ne">
    <section class="schedule-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
      <header class="schedule-header">
        <!-- <p>अनुसूची - ७</p> -->
        <h1>घर बीमालेख तालिका</h1>
        <!-- <p>(दफा ९ सँग सम्बन्धित)</p> -->
      </header>

      <Schedule7BasicDetails :invoice-data="invoiceData" />

      <section class="block">
        <h2>(ख) घरको विवरण</h2>

        <table class="detail-table house-table">
          <tbody>
            <tr>
              <td class="sn-cell">१.</td>
              <td class="label-cell" colspan="2">घरको पूरा ठेगाना</td>
              <td class="value-cell" colspan="3">{{ houseAddressText || '-' }}</td>
            </tr>
            <tr>
              <td class="sn-cell">२.</td>
              <td class="label-cell" colspan="2">घरको प्रकृति</td>
              <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.houseNature) }}</td>
            </tr>
            <tr>
              <td class="sn-cell">३.</td>
              <td class="label-cell" colspan="2">भवनको विवरण:</td>
              <td class="value-cell">
                <div class="inline-stack">
                    <div class="occupancy-details">
                        <span>भोगचलनको तरिका:</span>
                        <ul>
                            <li>{{ fieldValue(invoiceData.occupancyType) }}</li>
                        </ul>
                    </div>
                </div>
              </td>
              <td class="label-cell">भवनको तल्ला संख्या (अण्डरग्राउण्ड र भुईँतलासमेत):</td>
              <td class="value-cell">{{ fieldValue(invoiceData.floorCount) }}</td>
            </tr>
            <tr>
              <td class="sn-cell">४.</td>
              <td class="label-cell" colspan="2">घरधनीको नाम</td>
              <td class="value-cell">{{ fieldValue(invoiceData.ownerName) }}</td>
              <td class="label-cell">भवनको बनोट</td>
              <td class="value-cell">{{ fieldValue(invoiceData.constructionType) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="block">
        <h2>(ग) बीमा गरिएको सम्पत्तिको विवरण:</h2>

        <table class="detail-table intro-table property-split-table">
            <thead>
                <tr>
                    <th class="sn-cell">क्र.सं.</th>
                    <th class="description-head" colspan="2">विवरण</th>
                    <th class="usage-head">भोगचलनको तरिका</th>
                    <th class="amount-head">बीमांक रकम</th>
                    <th class="remark-head">कैफियत</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="sn-cell">१.</td>
                    <td class="label-cell" colspan="2">बीमा गरिने सम्पत्तिको जोखिमको प्रकृति:</td>
                    <td class="value-cell" colspan="3">
                        {{ fieldValue(invoiceData.riskNature, '...............') }}
                    </td>
                </tr>
                <tr>
                    <td class="sn-cell">२.</td>
                    <td class="label-cell" colspan="2">ठेगाना संकेत नं. (प्रदेश, जिल्ला, पालिका):</td>
                    <td class="value-cell" colspan="3">{{ addressSummaryText || '' }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">३.</td>
                    <td class="label-cell" colspan="2">दर संकेत नं. :</td>
                    <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.rateCode) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">४.</td>
                    <td class="label-cell" colspan="2">जोखिम संकेत :</td>
                    <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.riskCode) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">५.</td>
                    <td class="description-cell" colspan="2">भवन परिसर (कम्पाउण्ड वाल सहित)</td>
                    <td class="usage-cell">{{ fieldValue(invoiceData.buildingPremisesOccupancyMode) }}</td>
                    <td class="amount-cell text-right">{{ fieldValue(invoiceData.buildingPremisesInsuredAmount) }}</td>
                    <td class="remark-cell">{{ fieldValue(invoiceData.buildingPremisesRemarks) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">६.</td>
                    <td class="description-cell" colspan="5">भवन परिसर भित्र रहेका सम्पत्तिहरू:</td>
                </tr>
                <tr v-for="row in breakdownRows" :key="row.key">
                    <td class="sn-cell"></td>
                    <td class="description-cell" colspan="2">{{ row.no }} {{ row.label }}</td>
                    <td class="usage-cell">{{ row.usage }}</td>
                    <td class="amount-cell text-right">{{ row.amount }}</td>
                    <td class="remark-cell">{{ row.remark }}</td>
                </tr>
                <tr class="total-row">
                    <td class="total-label-cell" colspan="3">कुल</td>
                    <td class="amount-cell total-amount-cell text-right" colspan="2">{{ fieldValue(invoiceData.totalSumInsured) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
      </section>

      <section class="block">
        <h2>(घ) कूल बीमाशुल्क गणना तालिका:</h2>

        <table class="detail-table intro-table">
            <thead>
                <tr>
                    <th class="sn-cell">क्र.सं.</th>
                    <th class="description-head" colspan="2">विवरण</th>
                    <th class="rate-head">दर सङ्केत</th>
                    <th class="rate-head">जोखिम सङ्केत</th>
                    <th class="amount-head text-right">बीमाङ्क रकम</th>
                    <th class="remark-head">बीमादर (प्रति हजारमा)</th>
                    <th class="remark-head text-right">बीमाशुल्क</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="sn-cell">१.</td>
                    <td class="label-cell" colspan="2">बीमा गरिने घरको बीमाङ्क रकम:</td>
                    <th class="rate-head">{{ fieldValue(invoiceData.rateCode) }}</th>
                    <th class="rate-head">{{ fieldValue(invoiceData.riskCode) }}</th>
                    <th class="amount-head text-right">{{ fieldValue(invoiceData.totalSumInsured) }}</th>
                    <th class="remark-head">{{ fieldValue(invoiceData.insuredRate) }}</th>
                    <th class="remark-head text-right">{{ fieldValue(invoiceData.premium) }}</th>
                </tr>
            </tbody>
            <tfoot class="tfoot">
                <tr>
                    <th colspan="7">जम्मा बीमाशुल्क</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.premium) }}</th>
                </tr>
                <tr v-if="hasLessDiscount">
                    <th colspan="7">अभिकर्ता प्रयोग नगरी प्रत्यक्ष विवरण गरिएको बीमा बापतको छुट (बीमाशुल्कको ५ प्रतिशतका दरले वा अभिकर्ता कमिसन रकम)</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.lessDiscount) }}</th>
                </tr>
                <tr v-if="hasLessDiscount">
                    <th colspan="7">कूल रकम</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.totalAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">मूल्य अभिवृद्धि कर ({{ fieldValue(invoiceData.vatRate) }}%)</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.vatAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">टिकट दस्तुर</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.ticketFee) }}</th>
                </tr>
                <tr>
                    <th colspan="7">कूल जम्मा रकम</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.grandTotal) }}</th>
                </tr>
            </tfoot>
        </table>
      </section>

      <footer class="schedule-footer">
        <div class="authorization">
            <p><strong>अधिकार प्राप्त अधिकारीको हस्ताक्षर:</strong></p>
            <ScheduleField label="मिति" :value="invoiceData.authorizedSignature" bold />
            <ScheduleField label="नाम थर" :value="invoiceData.authorizedName" bold />
            <ScheduleField label="पद" :value="invoiceData.authorizedDesignation" bold />
            <ScheduleField label="शाखा" :value="invoiceData.authorizedBranch" bold />
            <ScheduleField label="बीमकको छाप" :value="invoiceData.authorizedStamp" bold />
        </div>

        <!-- <p class="note">
            (बीमकले आवश्यक ठानेमा यस अनुसूचीमा उल्लेख गरिएको बीमालेख तालिकालाई सहयोग पुग्ने अन्य कागजात तथा विवरण तयार गर्न सक्नेछ र यसरी तयार गरिएको कागजात तथा विवरण यसै तालिकासँग संलग्न गरी राख्नुपर्छ ।)
        </p>

        <p class="note">
            स्पष्टीकरण : बीमकले बीमितलाई बीमालेख तालिकासंगै बीमालेख तथा अन्य सम्बन्धित कागजात उपलब्ध गराउनुपर्छ ।
        </p> -->
      </footer>
    </section>

    <Schedule7PropertyItemList
      :properties="itemListProperties"
      :fields="data.policyFormFields || []"
      :policy-number="String(itemListHeader?.number ?? data.policyNumber ?? '')"
      :policy-date="String(itemListHeader?.date ?? data.issueDateText ?? '')"
      :company-name="String(data.companyName || '')"
    />
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { computed, onMounted, ref, watch } from 'vue'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { toNepaliDigits, numericValue } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { addressPartNames } from '@/lib/addressText'
import ScheduleField from '../helpers/ScheduleField.vue'
import Schedule7BasicDetails from './Schedule7BasicDetails.vue'
import Schedule7PropertyItemList from './Schedule7PropertyItemList.vue'
import { loadPropertyRates, loadRiskNatures } from './data/schedule7Relations'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  selectedProduct: {
    type: Object,
    default: () => ({}),
  },
  // Policy/endorsement number and date for the item-list annex page.
  itemListHeader: {
    type: Object,
    default: null,
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const invoiceData = computed(() => props.data)
const itemListProperties = computed(() => {
  const records = props.data.properties || props.data.policy?.properties
  return Array.isArray(records) ? records : []
})
// Hide the direct-business discount and the following total row when there is no discount.
const hasLessDiscount = computed(() => numericValue(invoiceData.value?.lessDiscount ?? '') !== 0)

const { districts, provinces, load: loadDistricts } = useDistricts()
const municipalities = ref([])
const municipalitiesLoading = ref(false)

const display = value => toNepaliDigits(value ?? '')
const hasText = value => String(value ?? '').trim().length > 0
const fieldValue = (value, fallback = '-') => (
  hasText(value) ? display(value) : fallback
)

const isAddressObject = (value) => value && typeof value === 'object' && !Array.isArray(value)

const findDynamicHouseAddress = (source) => {
  if (!source || typeof source !== 'object') return null

  for (const [key, value] of Object.entries(source)) {
    if (!key.startsWith('location_of_property_')) continue
    if (isAddressObject(value)) return value
  }

  return null
}

const rawHouseAddress = computed(() => {
  const direct = invoiceData.value.houseAddress
  if (isAddressObject(direct)) return direct

  return (
    findDynamicHouseAddress(props.data) ||
    findDynamicHouseAddress(props.data?.policy) ||
    null
  )
})

const loadMunicipalities = async (districtId) => {
  const key = String(districtId ?? '').trim()
  if (!key) {
    municipalities.value = []
    return
  }

  municipalitiesLoading.value = true
  try {
    const { data } = await api.get('/api/municipalities', { params: { district_id: key } })
    municipalities.value = Array.isArray(data) ? data : []
  } catch {
    municipalities.value = []
  } finally {
    municipalitiesLoading.value = false
  }
}

// Address line from the shared field formatter (lib/fieldValueFormatter.js), in Nepali digits.
const addressLookups = computed(() => ({
  provinces,
  districts: districts.value,
  municipalities: municipalities.value,
}))

const houseAddressText = computed(() => {
  const address = rawHouseAddress.value
  if (!address) return fieldValue(invoiceData.value.houseAddress)
  if (typeof address === 'string') return display(address)

  return display(formatFieldValue('address', address, { language: 'ne', lookups: addressLookups.value }))
})

// Labelled summary: the names of each part from the shared address module (lib/addressText.js).
const addressSummaryText = computed(() => {
  const address = rawHouseAddress.value
  if (!address) return fieldValue(invoiceData.value.addressCode)
  if (typeof address === 'string') return display(address)

  const names = addressPartNames(address, addressLookups.value, 'ne')
  return display([
    names.province && `प्रदेश: ${names.province}`,
    names.district && `जिल्ला: ${names.district}`,
    names.municipality && `पालिका: ${names.municipality}`,
  ].map((value) => String(value ?? '').trim()).filter(Boolean).join(', '))
})

watch(
  () => rawHouseAddress.value?.district_id,
  (districtId) => {
    loadMunicipalities(districtId)
  },
  { immediate: true },
)

onMounted(() => {
  loadDistricts().catch(() => {})
  loadRiskNatures().catch(() => {})
  loadPropertyRates().catch(() => {})
})

const breakdownRows = computed(() => {
  const customRows = invoiceData.value.breakdownRows
  const rows = (Array.isArray(customRows) && customRows.length > 0)
    ? customRows.map((row) => ({
        key: row.key,
        label: row.label,
        usage: fieldValue(row.usage),
        amount: fieldValue(row.amount),
        remark: fieldValue(row.remark),
        rawAmount: row.amount,
      }))
    : [
        {
          key: 'building',
          label: 'भवन',
          usage: fieldValue(invoiceData.value.buildingUsage),
          amount: fieldValue(invoiceData.value.buildingAmount),
          remark: fieldValue(invoiceData.value.buildingRemark),
          rawAmount: invoiceData.value.buildingAmount,
        },
        {
          key: 'machinery',
          label: 'यन्त्र तथा उपकरण (एक लाख रुपैयाँ भन्दा बढी रकमको यन्त्र तथा उपकरणको खरिद तथा जडान मिति सहितको विवरण खुलाउने)',
          usage: fieldValue(invoiceData.value.machineryUsage),
          amount: fieldValue(invoiceData.value.machineryAmount),
          remark: fieldValue(invoiceData.value.machineryRemark),
          rawAmount: invoiceData.value.machineryAmount,
        },
        {
          key: 'furniture',
          label: 'फर्निचर, फिक्स्चर तथा फिटिङ्स',
          usage: fieldValue(invoiceData.value.furnitureUsage),
          amount: fieldValue(invoiceData.value.furnitureAmount),
          remark: fieldValue(invoiceData.value.furnitureRemark),
          rawAmount: invoiceData.value.furnitureAmount,
        },
        {
          key: 'cash',
          label: 'नगद, सुनचाँदी, गरहना तथा हिरा जवाहरात',
          usage: fieldValue(invoiceData.value.cashUsage),
          amount: fieldValue(invoiceData.value.cashAmount),
          remark: fieldValue(invoiceData.value.cashRemark),
          rawAmount: invoiceData.value.cashAmount,
        },
        {
          key: 'documents',
          label: 'नक्सा, ढालिएको साँचा, पाण्डुलिपि, चित्रकला, कलात्मक वस्तु तथा दुर्लभ सामग्री',
          usage: fieldValue(invoiceData.value.documentsUsage),
          amount: fieldValue(invoiceData.value.documentsAmount),
          remark: fieldValue(invoiceData.value.documentsRemark),
          rawAmount: invoiceData.value.documentsAmount,
        },
        {
          key: 'other',
          label: 'अन्य सरसामान (प्रत्येक पाँच लाख रुपैयाँ भन्दा बढी रकमको सामानको विवरण खुलाउने)',
          usage: fieldValue(invoiceData.value.otherItemsUsage),
          amount: fieldValue(invoiceData.value.otherItemsAmount),
          remark: fieldValue(invoiceData.value.otherItemsRemark),
          rawAmount: invoiceData.value.otherItemsAmount,
        },
      ]

  return rows
    .filter((row) => numericValue(row.rawAmount) !== 0)
    .map((row, idx) => ({
      key: row.key,
      no: `${toNepaliDigits(idx + 1)}.`,
      label: row.label,
      usage: row.usage,
      amount: row.amount,
      remark: row.remark,
    }))
})
</script>

<style scoped>
@import '../../../assets/schedule7.css';
@import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap');

.schedule-seven {
  width: 100%;
  /* margin: 1em 1em 1em 2.5em; */
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.35;
}

.schedule-page {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  margin: 0 auto;
  padding: 6mm 6mm 6mm;
  background: #fff;
}

.schedule-footer {
  margin-top: 1em;
}

.schedule-header {
  text-align: center;
  font-weight: 600;
  margin-bottom: 3mm;
}

.schedule-header p,
.schedule-header h1,
.page-footer-band span,
.page-footer-band strong {
  margin: 0;
}

.schedule-header p,
.schedule-header h1 {
  line-height: 1.35;
}

.schedule-header h1 {
  font-size: 18px;
  font-weight: 700;
}

.property-split-table tr,
.house-table tr,
.intro-table tr {
  break-inside: avoid;
  page-break-inside: avoid;
}

.property-split-table thead,
.intro-table thead {
  display: table-header-group;
  break-after: avoid;
  page-break-after: avoid;
}

.schedule-footer,
.authorization {
  break-inside: avoid;
  page-break-inside: avoid;
}

.property-continuation-table {
  margin-top: 0;
}

.house-table .sn-cell,
.intro-table .sn-cell {
  width: 12mm;
  text-align: center;
  font-weight: 600;
}

.house-table .label-cell,
.intro-table .label-cell,
.rate-head {
  font-weight: 600;
}

.house-table .label-cell,
.intro-table .label-cell {
  width: 36mm;
}

.house-table .value-cell,
.intro-table .value-cell {
  min-height: 7.5mm;
  font-weight: 400;
}

.inline-stack {
  display: grid;
  gap: 1.4mm;
}

.occupancy-details {
  margin: 0;
}

.inline-stack span {
  font-weight: 600;
}

.house-table tr td:nth-child(4) {
  width: 58mm;
}

.house-table tr td:nth-child(5) {
  width: 34mm;
}

.house-table tr td:nth-child(6) {
  width: 40mm;
}

.intro-table tr td:nth-child(3) {
  width: auto;
}

.page-footer-band {
  display: grid;
  grid-template-columns: 1fr 18mm 1fr;
  align-items: center;
  margin-top: 4mm;
  padding: 1.2mm 4mm;
  background: #000;
  color: #fff;
  font-weight: 600;
}

.page-footer-band strong {
  text-align: center;
  font-size: 18px;
}

.page-two {
  padding-top: 18mm;
}

.rate-head {
  width: 11%;
}

.amount-head {
  width: 18%;
}

.description-cell {
  font-weight: 500;
}

.amount-cell {
  text-align: right;
}

.usage-cell,
.remark-cell {
  text-align: center;
}

.total-row td {
  font-weight: 700;
}

.total-label-cell {
  text-align: left;
}

.total-amount-cell {
  text-align: right;
}

.tfoot th {
  text-align: left;
}

.tfoot .result {
  text-align: right;
}

.note {
  font-weight: 600;
  margin-top: 1em;
}

@media print {
  @page {
    size: A4 portrait;
    margin: 0;
  }

  .schedule-seven {
    width: 210mm;
    max-width: none;
    font-size: 12px !important;
    line-height: 1.35;
    -webkit-text-size-adjust: 100%;
    text-size-adjust: 100%;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .schedule-header h1 {
    font-size: 18px !important;
  }

  .schedule-footer {
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }

  .schedule-page {
    width: 210mm;
    min-height: 297mm;
    padding: 7mm 10mm 7mm 15mm;
    -webkit-box-decoration-break: clone;
    box-decoration-break: clone;
    margin: 0 auto;
    box-sizing: border-box;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
}
</style>
