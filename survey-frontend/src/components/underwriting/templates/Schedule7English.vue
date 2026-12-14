<template>
  <article class="schedule-seven-en watermarked-schedule" lang="en">
    <section class="schedule-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
      <header class="schedule-header">
        <h1>House Insurance Policy Schedule</h1>
      </header>

      <Schedule7BasicDetailsEnglish :invoice-data="invoiceData" />

      <section class="block">
        <h2>(B) House Details</h2>

        <table class="detail-table house-table">
          <tbody>
            <tr>
              <td class="sn-cell">1.</td>
              <td class="label-cell" colspan="2">Full Address of the House</td>
              <td class="value-cell" colspan="3">{{ houseAddressText || '-' }}</td>
            </tr>
            <tr>
              <td class="sn-cell">2.</td>
              <td class="label-cell" colspan="2">Nature of the House</td>
              <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.houseNature) }}</td>
            </tr>
            <tr>
              <td class="sn-cell">3.</td>
              <td class="label-cell" colspan="2">Building Details:</td>
              <td class="value-cell">
                <div class="inline-stack">
                    <div class="occupancy-details">
                        <span>Mode of Occupancy:</span>
                        <ul>
                            <li>{{ fieldValue(invoiceData.occupancyType) }}</li>
                        </ul>
                    </div>
                </div>
              </td>
              <td class="label-cell">Number of Floors (including basement and ground floor):</td>
              <td class="value-cell">{{ fieldValue(invoiceData.floorCount) }}</td>
            </tr>
            <tr>
              <td class="sn-cell">4.</td>
              <td class="label-cell" colspan="2">House Owner's Name</td>
              <td class="value-cell">{{ fieldValue(invoiceData.ownerName) }}</td>
              <td class="label-cell">Building Construction</td>
              <td class="value-cell">{{ fieldValue(invoiceData.constructionType) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="block">
        <h2>(C) Details of Insured Property:</h2>

        <table class="detail-table intro-table property-split-table">
            <thead>
                <tr>
                    <th class="sn-cell">S.N.</th>
                    <th class="description-head" colspan="2">Description</th>
                    <th class="usage-head">Mode of Occupancy</th>
                    <th class="amount-head">Sum Insured</th>
                    <th class="remark-head">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="sn-cell">1.</td>
                    <td class="label-cell" colspan="2">Nature of Risk of the Property to be Insured:</td>
                    <td class="value-cell" colspan="3">
                        {{ fieldValue(invoiceData.riskNature, '...............') }}
                    </td>
                </tr>
                <tr>
                    <td class="sn-cell">2.</td>
                    <td class="label-cell" colspan="2">Address Code No. (Province, District, Municipality):</td>
                    <td class="value-cell" colspan="3">{{ addressSummaryText || '' }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">3.</td>
                    <td class="label-cell" colspan="2">Rate Code No. :</td>
                    <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.rateCode) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">4.</td>
                    <td class="label-cell" colspan="2">Risk Code :</td>
                    <td class="value-cell" colspan="3">{{ fieldValue(invoiceData.riskCode) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">5.</td>
                    <td class="description-cell" colspan="2">Building Premises (including compound wall)</td>
                    <td class="usage-cell">{{ fieldValue(invoiceData.buildingPremisesOccupancyMode) }}</td>
                    <td class="amount-cell text-right">{{ fieldValue(invoiceData.buildingPremisesInsuredAmount) }}</td>
                    <td class="remark-cell">{{ fieldValue(invoiceData.buildingPremisesRemarks) }}</td>
                </tr>
                <tr>
                    <td class="sn-cell">6.</td>
                    <td class="description-cell" colspan="5">Properties inside the Building Premises:</td>
                </tr>
                <tr v-for="row in breakdownRows" :key="row.key">
                    <td class="sn-cell"></td>
                    <td class="description-cell" colspan="2">{{ row.no }} {{ row.label }}</td>
                    <td class="usage-cell">{{ row.usage }}</td>
                    <td class="amount-cell text-right">{{ row.amount }}</td>
                    <td class="remark-cell">{{ row.remark }}</td>
                </tr>
                <tr class="total-row">
                    <td class="total-label-cell" colspan="3">Total</td>
                    <td class="amount-cell total-amount-cell text-right" colspan="2">{{ fieldValue(invoiceData.totalSumInsured) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
      </section>

      <section class="block">
        <h2>(D) Total Premium Calculation:</h2>

        <table class="detail-table intro-table">
            <thead>
                <tr>
                    <th class="sn-cell">S.N.</th>
                    <th class="description-head" colspan="2">Description</th>
                    <th class="rate-head">Rate Code</th>
                    <th class="rate-head">Risk Code</th>
                    <th class="amount-head text-right">Sum Insured</th>
                    <th class="remark-head">Premium Rate (per thousand)</th>
                    <th class="remark-head text-right">Premium</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="sn-cell">1.</td>
                    <td class="label-cell" colspan="2">Sum Insured of the House to be Insured:</td>
                    <th class="rate-head">{{ fieldValue(invoiceData.rateCode) }}</th>
                    <th class="rate-head">{{ fieldValue(invoiceData.riskCode) }}</th>
                    <th class="amount-head text-right">{{ fieldValue(invoiceData.totalSumInsured) }}</th>
                    <th class="remark-head">{{ fieldValue(invoiceData.insuredRate) }}</th>
                    <th class="remark-head text-right">{{ fieldValue(invoiceData.premium) }}</th>
                </tr>
            </tbody>
            <tfoot class="tfoot">
                <tr>
                    <th colspan="7">Total Premium</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.premium) }}</th>
                </tr>
                <tr v-if="hasLessDiscount">
                    <th colspan="7">Discount for insurance taken directly without an agent (5 percent of the premium, or the agent commission amount)</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.lessDiscount) }}</th>
                </tr>
                <tr v-if="hasLessDiscount">
                    <th colspan="7">Total Amount</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.totalAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">Value Added Tax ({{ fieldValue(invoiceData.vatRate) }}%)</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.vatAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">Stamp Duty</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.ticketFee) }}</th>
                </tr>
                <tr>
                    <th colspan="7">Grand Total</th>
                    <th class="remark-head result text-right">{{ fieldValue(invoiceData.grandTotal) }}</th>
                </tr>
            </tfoot>
        </table>
      </section>

      <footer class="schedule-footer">
        <div class="authorization">
            <p><strong>Signature of Authorised Officer:</strong></p>
            <ScheduleField label="Date" :value="invoiceData.authorizedSignature" bold />
            <ScheduleField label="Name" :value="invoiceData.authorizedName" bold />
            <ScheduleField label="Designation" :value="invoiceData.authorizedDesignation" bold />
            <ScheduleField label="Branch" :value="invoiceData.authorizedBranch" bold />
            <ScheduleField label="Insurer's Seal" :value="invoiceData.authorizedStamp" bold />
        </div>
      </footer>
    </section>

    <Schedule7PropertyItemList
      english-only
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
import { toEnglishDigits, numericValue } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { addressPartNames } from '@/lib/addressText'
import ScheduleField from '../helpers/ScheduleField.vue'
import Schedule7BasicDetailsEnglish from './Schedule7BasicDetailsEnglish.vue'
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

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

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

const display = value => toEnglishDigits(value ?? '')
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

// Address from the shared field formatter (lib/fieldValueFormatter.js), in English digits.
const addressLookups = computed(() => ({
  provinces,
  districts: districts.value,
  municipalities: municipalities.value,
}))

const houseAddressText = computed(() => {
  const address = rawHouseAddress.value
  if (!address) return fieldValue(invoiceData.value.houseAddress)
  if (typeof address === 'string') return display(address)

  return display(formatFieldValue('address', address, { language: 'en', lookups: addressLookups.value }))
})

// Labelled summary: the names of each part from the shared address module (lib/addressText.js).
const addressSummaryText = computed(() => {
  const address = rawHouseAddress.value
  if (!address) return fieldValue(invoiceData.value.addressCode)
  if (typeof address === 'string') return display(address)

  const names = addressPartNames(address, addressLookups.value, 'en')
  return display([
    names.province && `Province: ${names.province}`,
    names.district && `District: ${names.district}`,
    names.municipality && `Municipality: ${names.municipality}`,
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
          label: 'Building',
          usage: fieldValue(invoiceData.value.buildingUsage),
          amount: fieldValue(invoiceData.value.buildingAmount),
          remark: fieldValue(invoiceData.value.buildingRemark),
          rawAmount: invoiceData.value.buildingAmount,
        },
        {
          key: 'machinery',
          label: 'Machinery and Equipment (give purchase and installation details for items above Rs. 1,00,000)',
          usage: fieldValue(invoiceData.value.machineryUsage),
          amount: fieldValue(invoiceData.value.machineryAmount),
          remark: fieldValue(invoiceData.value.machineryRemark),
          rawAmount: invoiceData.value.machineryAmount,
        },
        {
          key: 'furniture',
          label: 'Furniture, Fixtures and Fittings',
          usage: fieldValue(invoiceData.value.furnitureUsage),
          amount: fieldValue(invoiceData.value.furnitureAmount),
          remark: fieldValue(invoiceData.value.furnitureRemark),
          rawAmount: invoiceData.value.furnitureAmount,
        },
        {
          key: 'cash',
          label: 'Cash, Gold/Silver Jewellery and Precious Stones',
          usage: fieldValue(invoiceData.value.cashUsage),
          amount: fieldValue(invoiceData.value.cashAmount),
          remark: fieldValue(invoiceData.value.cashRemark),
          rawAmount: invoiceData.value.cashAmount,
        },
        {
          key: 'documents',
          label: 'Maps, Moulds, Manuscripts, Paintings, Artistic Objects and Rare Items',
          usage: fieldValue(invoiceData.value.documentsUsage),
          amount: fieldValue(invoiceData.value.documentsAmount),
          remark: fieldValue(invoiceData.value.documentsRemark),
          rawAmount: invoiceData.value.documentsAmount,
        },
        {
          key: 'other',
          label: 'Other Goods (give details of items above Rs. 5,00,000 each)',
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
      no: `${idx + 1}.`,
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

.schedule-seven-en {
  width: 100%;
  /* margin: 1em 1em 1em 2.5em; */
  color: #111;
  background: #fff;
  font-family: Arial, Helvetica, sans-serif;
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

  .schedule-seven-en {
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
