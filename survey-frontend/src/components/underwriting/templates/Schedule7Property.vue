<template>
  <article class="schedule-seven watermarked-schedule" lang="ne">
    <section class="schedule-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
      <header class="schedule-header">
        <!-- <p>अनुसूची - ७</p> -->
        <h1>सम्पत्ति बीमालेख तालिका</h1>
        <!-- <p>(दफा ९ सँग सम्बन्धित)</p> -->
      </header>

      <Schedule7BasicDetails :invoice-data="invoiceData" />

      <template v-for="property in propertySections" :key="property.key">
        <section class="block">
          <h2>(ख) बीमा गरिएको सम्पत्ति रहने स्थानको विवरण{{ property.label ? ` - ${property.label}` : '' }}</h2>

          <table class="detail-table house-table">
            <tbody>
              <tr>
                <td class="sn-cell">१.</td>
                <td class="label-cell" colspan="2">बीमा गरिएको सम्पत्ति रहेको स्थानको पूरा ठेगाना</td>
                <td class="value-cell" colspan="3">{{ property.houseAddress || '-' }}</td>
              </tr>
              <tr>
                <td class="sn-cell">२.</td>
                <td class="label-cell" colspan="2">बीमा गरिएको सम्पत्ति रहेको स्थानको प्रकृति</td>
                <td class="value-cell" colspan="3">{{ fieldValue(property.houseNature) }}</td>
              </tr>
              <tr>
                <td class="sn-cell">३.</td>
                <td class="label-cell" colspan="2">भवनको विवरण:</td>
                <td class="value-cell">
                  <div class="inline-stack">
                      <div class="occupancy-details">
                          <span>भोगचलनको तरिका:</span>
                          <ul>
                              <li>{{ fieldValue(property.occupancyType) }}</li>
                          </ul>
                      </div>
                  </div>
                </td>
                <td class="label-cell">भवनको तल्ला संख्या (अण्डरग्राउण्ड र भुईँतलासमेत):</td>
                <td class="value-cell">{{ fieldValue(property.floorCount) }}</td>
              </tr>
              <tr>
                <td class="sn-cell">४.</td>
                <td class="label-cell" colspan="2">घरधनीको नाम</td>
                <td class="value-cell">{{ fieldValue(property.ownerName) }}</td>
                <td class="label-cell">भवनको बनोट</td>
                <td class="value-cell">{{ fieldValue(property.constructionType) }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <section class="block">
          <h2>(ग) बीमा गरिएको सम्पत्तिको विवरण{{ property.label ? ` - ${property.label}` : '' }}:</h2>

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
                        {{ fieldValue(property.riskNature, '...............') }}
                      </td>
                  </tr>
                  <tr>
                      <td class="sn-cell">२.</td>
                      <td class="label-cell" colspan="2">ठेगाना संकेत नं. (प्रदेश, जिल्ला, पालिका):</td>
                      <td class="value-cell" colspan="3">{{ property.addressSummary || '' }}</td>
                  </tr>
                  <tr>
                      <td class="sn-cell">३.</td>
                      <td class="label-cell" colspan="2">दर संकेत नं. :</td>
                      <td class="value-cell" colspan="3">{{ fieldValue(property.rateCode) }}</td>
                  </tr>
                  <tr>
                      <td class="sn-cell">४.</td>
                      <td class="label-cell" colspan="2">जोखिम संकेत :</td>
                      <td class="value-cell" colspan="3">{{ fieldValue(property.riskCode) }}</td>
                  </tr>
                  <tr>
                      <td class="sn-cell">५.</td>
                      <td class="description-cell" colspan="2">भवन परिसर (कम्पाउण्ड वाल सहित)</td>
                      <td class="usage-cell">{{ fieldValue(property.buildingPremisesOccupancyMode) }}</td>
                      <td class="amount-cell">{{ formatNepaliAmount(property.buildingPremisesInsuredAmount) }}</td>
                      <td class="remark-cell">{{ fieldValue(property.buildingPremisesRemarks) }}</td>
                  </tr>
                  <tr>
                      <td class="sn-cell">६.</td>
                      <td class="description-cell" colspan="5">भवन परिसर भित्र रहेका सम्पत्तिहरू:</td>
                  </tr>
                  <tr v-for="row in property.breakdownRows" :key="row.key">
                      <td class="sn-cell"></td>
                      <td class="description-cell" colspan="2">{{ row.no }} {{ row.label }}</td>
                      <td class="usage-cell">{{ row.usage }}</td>
                      <td class="amount-cell">{{ formatNepaliAmount(row.amount) }}</td>
                      <td class="remark-cell">{{ row.remark }}</td>
                  </tr>
                  <tr class="total-row">
                      <td class="total-label-cell text-right" colspan="3">कुल</td>
                      <td class="amount-cell total-amount-cell" colspan="2">{{ formatNepaliAmount(fieldValue(property.totalSumInsured)) }}</td>
                      <td></td>
                  </tr>
              </tbody>
          </table>
        </section>
      </template>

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
              <tr v-for="(property, index) in propertySections" :key="`premium-${property.key}`">
                <td class="sn-cell">{{ toNepaliDigits(index + 1) }}.</td>
                <td class="label-cell" colspan="2">
                  बीमा गरिने सम्पत्तिको बीमाङ्क रकम{{ property.label ? ` - ${property.label}` : '' }}:
                </td>
                <th class="usage-head">{{ fieldValue(property.rateCode) }}</th>
                <th class="amount-head">{{ fieldValue(property.riskCode) }}</th>
                <th class="remark-head text-right">{{ formatNepaliAmount(property.totalSumInsured) }}</th>
                <th class="remark-head">{{ fieldValue(property.insuredRate) }}</th>
                <th class="remark-head text-right">{{ fieldValue(property.premium) }}</th>
              </tr>
            </tbody>
            <tfoot class="tfoot">
              <!-- <tr>
                <th colspan="7">कुल बीमाङ्क रकम</th>
                <th class="remark-head result">{{ formatNepaliAmount(propertyTotalSumInsured) }}</th>
              </tr> -->
                <tr>
                    <th colspan="7">जम्मा बीमाशुल्क</th>
                    <th class="remark-head result text-right">{{ fieldValue(propertyTotalPremium) }}</th>
                </tr>
                <tr v-if="hasPropertyLessDiscount">
                    <th colspan="7">अभिकर्ता प्रयोग नगरी प्रत्यक्ष विवरण गरिएको बीमा बापतको छुट (बीमाशुल्कको ५ प्रतिशतका दरले वा अभिकर्ता कमिसन रकम)</th>
                    <th class="remark-head result">{{ fieldValue(propertyLessDiscount) }}</th>
                </tr>
                <tr v-if="hasPropertyLessDiscount">
                    <th colspan="7">कूल रकम</th>
                    <th class="remark-head result">{{ fieldValue(propertyTotalAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">मूल्य अभिवृद्धि कर ({{ fieldValue(invoiceData.vatRate) }}%)</th>
                    <th class="remark-head result">{{ fieldValue(propertyVatAmount) }}</th>
                </tr>
                <tr>
                    <th colspan="7">टिकट दस्तुर</th>
                    <th class="remark-head result">{{ fieldValue(invoiceData.ticketFee) }}</th>
                </tr>
                <tr>
                    <th colspan="7">कूल जम्मा रकम</th>
                    <th class="remark-head result">{{ fieldValue(propertyGrandTotal) }}</th>
                </tr>
            </tfoot>
        </table>
      </section>

      <footer class="schedule-footer">
        <div class="authorization">
            <p><strong>अधिकार प्राप्त अधिकारीको हस्ताक्षर:</strong></p>
            <ScheduleField label="मिति" :value="data.authorizedSignature" bold />
            <ScheduleField label="नाम थर" :value="data.authorizedName" bold />
            <ScheduleField label="पद" :value="data.authorizedDesignation" bold />
            <ScheduleField label="शाखा" :value="data.authorizedBranch" bold />
            <ScheduleField label="बीमकको छाप" :value="data.authorizedStamp" bold />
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
      :properties="propertyRecords"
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
import { toNepaliDigits, formatNepaliAmount, numericValue } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import { addressPartNames } from '@/lib/addressText'
import {
  riskNatureLabelFor,
  propertyRateFor,
  propertyRateSignalFor,
  loadRiskNatures,
  loadPropertyRates,
  houseOwnerFieldPrefixes,
  firstBracketText,
} from './data/schedule7Relations'
import ScheduleField from '../helpers/ScheduleField.vue'
import Schedule7BasicDetails from './Schedule7BasicDetails.vue'
import Schedule7PropertyItemList from './Schedule7PropertyItemList.vue'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  selectedProduct: {
    type: Object,
    default: () => ({}),
  },
  isFloatingProperty: {
    type: Boolean,
    default: false,
  },
  // Policy/endorsement number and date for the item-list annex page.
  itemListHeader: {
    type: Object,
    default: null,
  },
})

const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const invoiceData = computed(() => props.data)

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

const propertyRecords = computed(() => {
  const records = props.data.properties || props.data.policy?.properties
  return Array.isArray(records) && records.length ? records : [{}]
})

const rawHouseAddress = computed(() => {
  const direct = invoiceData.value.houseAddress
  if (isAddressObject(direct)) return direct

  return (
    findDynamicHouseAddress(props.data) ||
    findDynamicHouseAddress(props.data?.policy) ||
    null
  )
})

// Address lookups shared by the address lines below (lib/fieldValueFormatter.js, lib/addressText.js).
const addressLookups = computed(() => ({
  provinces,
  districts: districts.value,
  municipalities: municipalities.value,
}))

const loadedDistrictIds = ref(new Set())

const loadMunicipalities = async (districtId) => {
  const key = String(districtId ?? '').trim()
  if (!key || loadedDistrictIds.value.has(key)) return
  loadedDistrictIds.value.add(key)

  municipalitiesLoading.value = true
  try {
    const { data } = await api.get('/api/municipalities', { params: { district_id: key } })
    const rows = Array.isArray(data) ? data : []
    const existingIds = new Set(municipalities.value.map((m) => String(m.id)))
    const newRows = rows.filter((m) => !existingIds.has(String(m.id)))
    if (newRows.length) municipalities.value = [...municipalities.value, ...newRows]
  } catch {
    loadedDistrictIds.value.delete(key) // allow retry later
  } finally {
    municipalitiesLoading.value = false
  }
}

const propertyValue = (record, prefix, fallback = '') => {
  const prefixes = [prefix].flat()
  const entry = Object.entries(record || {}).find(([key]) =>
    prefixes.some((item) => key.startsWith(item)) && (prefix !== 'nature_of_risk_' || !key.endsWith('_rate')),
  )
  return entry ? entry[1] : fallback
}

// Collect every district id referenced by any property's address, plus the single
// "house address" fallback used elsewhere in this file.
const propertyDistrictIds = computed(() => {
  const ids = new Set()
  propertyRecords.value.forEach((record) => {
    const address = propertyValue(record, 'location_of_property_', {}) || {}
    if (address.district_id) ids.add(String(address.district_id))
  })
  if (rawHouseAddress.value?.district_id) ids.add(String(rawHouseAddress.value.district_id))
  return [...ids]
})

watch(
  propertyDistrictIds,
  (ids) => {
    ids.forEach((id) => loadMunicipalities(id))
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
  if (Array.isArray(customRows) && customRows.length > 0) {
    return customRows.map((row) => ({
      key: row.key,
      no: row.no,
      label: row.label,
      usage: fieldValue(row.usage),
      amount: fieldValue(row.amount),
      remark: fieldValue(row.remark),
    }))
  }

  return [
    {
      key: 'building',
      no: '१.',
      label: 'भवन',
      usage: fieldValue(invoiceData.value.buildingUsage),
      amount: fieldValue(invoiceData.value.buildingAmount),
      remark: fieldValue(invoiceData.value.buildingRemark),
    },
    {
      key: 'machinery',
      no: '२.',
      label: 'यन्त्र तथा उपकरण (एक लाख रुपैयाँ भन्दा बढी रकमको यन्त्र तथा उपकरणको खरिद तथा जडान मिति सहितको विवरण खुलाउने)',
      usage: fieldValue(invoiceData.value.machineryUsage),
      amount: fieldValue(invoiceData.value.machineryAmount),
      remark: fieldValue(invoiceData.value.machineryRemark),
    },
    {
      key: 'furniture',
      no: '३.',
      label: 'फर्निचर, फिक्स्चर तथा फिटिङ्स',
      usage: fieldValue(invoiceData.value.furnitureUsage),
      amount: fieldValue(invoiceData.value.furnitureAmount),
      remark: fieldValue(invoiceData.value.furnitureRemark),
    },
    {
      key: 'cash',
      no: '४.',
      label: 'नगद, सुनचाँदी, गरहना तथा हिरा जवाहरात',
      usage: fieldValue(invoiceData.value.cashUsage),
      amount: fieldValue(invoiceData.value.cashAmount),
      remark: fieldValue(invoiceData.value.cashRemark),
    },
    {
      key: 'documents',
      no: '५.',
      label: 'नक्सा, ढालिएको साँचा, पाण्डुलिपि, चित्रकला, कलात्मक वस्तु तथा दुर्लभ सामग्री',
      usage: fieldValue(invoiceData.value.documentsUsage),
      amount: fieldValue(invoiceData.value.documentsAmount),
      remark: fieldValue(invoiceData.value.documentsRemark),
    },
    {
      key: 'other',
      no: '६.',
      label: 'अन्य सरसामान (प्रत्येक पाँच लाख रुपैयाँ भन्दा बढी रकमको सामानको विवरण खुलाउने)',
      usage: fieldValue(invoiceData.value.otherItemsUsage),
      amount: fieldValue(invoiceData.value.otherItemsAmount),
      remark: fieldValue(invoiceData.value.otherItemsRemark),
    },
  ]
})

const formatParenthesizedValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const groups = []
  let depth = 0
  let start = -1

  for (let index = 0; index < text.length; index += 1) {
    const char = text[index]

    if (char === '(') {
      if (depth === 0) start = index + 1
      depth += 1
      continue
    }

    if (char === ')' && depth > 0) {
      depth -= 1
      if (depth === 0 && start >= 0) {
        const group = text.slice(start, index).trim()
        if (group) groups.push(group)
        start = -1
      }
    }
  }

  if (groups.length > 1) return groups[1]
  if (groups.length === 1) return groups[0]
  return text
}

const propertyTable = (record) => {
  const table = propertyValue(record, 'properties_within_the_building_premises_', [])
  return Array.isArray(table) ? table : []
}

const propertyTableItem = (item, prefix, fallback = '') => {
  const value = propertyValue(item, prefix, fallback)
  return value === null || value === undefined ? fallback : value
}

const propertySections = computed(() => propertyRecords.value.map((record, index) => {
  const address = propertyValue(record, 'location_of_property_', {}) || {}
  const risk = propertyValue(record, 'nature_of_risk_', {}) || {}
  const table = propertyTable(record)
  const rows = table.map((item, itemIndex) => {
    const base = breakdownRows.value[itemIndex] || {}
    const rawAmount = propertyTableItem(item, 'sum_insured_', base.amount || '')
      return {
        key: `${index}-${itemIndex}`,
        label: firstBracketText(propertyTableItem(item, 'properties_', '')) || base.label || '',
        usage: fieldValue(propertyTableItem(item, 'mode_of_occupancy_', base.usage || '')),
        amount: fieldValue(rawAmount),
        rawAmount,
        remark: fieldValue(propertyTableItem(item, 'remarks_', base.remark || '')),
      }
  })
  const totalKey = Object.keys(record).find(key => key.startsWith('total_sum_insured_'))
  const calculatedTotal = table.reduce(
    (sum, item) => sum + (Number(propertyTableItem(item, 'sum_insured_', 0)) || 0),
    0,
  )
  const propTotalSumInsured = totalKey ? record[totalKey] || calculatedTotal : calculatedTotal || invoiceData.value.totalSumInsured

  const rateEntry = Object.entries(record || {}).find(
    ([k, v]) => (k.startsWith('nature_of_risk_') || k.includes('risk')) && k.endsWith('_rate') && v !== '' && v !== null && v !== undefined
  )
  const savedRate = rateEntry ? String(rateEntry[1]).trim() : ''
  const directRate = record?.insuredRate || record?.insured_rate || record?.premium_rate || record?.rate
  const rateId = risk?.property_rate_id || record?.property_rate_id
  const lookedUpRate = propertyRateFor(rateId)
  const primitiveRate = (typeof risk === 'number' || (typeof risk === 'string' && !isNaN(Number(risk)) && Number(risk) > 0)) ? String(risk) : ''
  const resolvedRate = savedRate || (directRate ? String(directRate).trim() : '') || (lookedUpRate ? String(lookedUpRate).trim() : '') || primitiveRate || (invoiceData.value.insuredRate ? String(invoiceData.value.insuredRate).trim() : '')

  const directPrem = record?.premium || record?.premium_amount || record?.basic_premium
  const numSum = numericValue(propTotalSumInsured)
  const numRate = numericValue(resolvedRate)
  let resolvedPremium = ''
  if (directPrem !== undefined && directPrem !== null && directPrem !== '') {
    resolvedPremium = formatNepaliAmount(directPrem)
  } else if (numSum > 0 && numRate > 0) {
    resolvedPremium = formatNepaliAmount((numSum * numRate) / 1000)
  } else if (propertyRecords.value.length === 1 && hasText(invoiceData.value.premium)) {
    resolvedPremium = invoiceData.value.premium
  }

  return {
    key: `property-${record.order || index + 1}`,
    label: propertyRecords.value.length > 1
      ? `स्थान ${toNepaliDigits(record.order || index + 1)}`
      : '',
    houseAddress: display(formatFieldValue('address', address, { language: 'ne', lookups: addressLookups.value })),
    addressSummary: (() => {
      const names = addressPartNames(address, addressLookups.value, 'ne')
      return display([
        names.province && `प्रदेश: ${names.province}`,
        names.district && `जिल्ला: ${names.district}`,
        names.municipality && `पालिका: ${names.municipality}`,
      ].filter(Boolean).join(', '))
    })(),
    houseNature: riskNatureLabelFor(risk.risk_nature_id) || propertyValue(record, 'house_nature_', invoiceData.value.houseNature),
    occupancyType: propertyTableItem(table[0], 'mode_of_occupancy_', invoiceData.value.occupancyType),
    floorCount: propertyValue(
      record,
      'number_of_floors_in_the_building_',
      propertyValue(record, 'floor_count_', invoiceData.value.floorCount),
    ),
    ownerName: propertyValue(
      record,
      [...houseOwnerFieldPrefixes, 'owner_name_'],
      invoiceData.value.ownerName || invoiceData.value.insuredFullName,
    ),
    constructionType: formatParenthesizedValue(propertyValue(record, 'type_of_construction_', invoiceData.value.constructionType)),
    riskNature: riskNatureLabelFor(risk.risk_nature_id) || invoiceData.value.riskNature,
    rateCode: risk.risk_nature_id || propertyValue(record, 'rate_code_', invoiceData.value.rateCode),
    riskCode: propertyRateSignalFor(risk.property_rate_id) || risk.property_rate_id || propertyValue(record, 'risk_code_', invoiceData.value.riskCode),
    buildingPremisesOccupancyMode: propertyTableItem(table[0], 'mode_of_occupancy_', invoiceData.value.buildingPremisesOccupancyMode),
    buildingPremisesInsuredAmount: propertyTableItem(table[0], 'sum_insured_', invoiceData.value.buildingPremisesInsuredAmount),
    buildingPremisesRemarks: propertyTableItem(table[0], 'remarks_', invoiceData.value.buildingPremisesRemarks),
    breakdownRows: rows
    .slice(1)
    .filter((row) => numericValue(row.rawAmount) !== 0)
    .map((row, idx) => ({
      ...row,
      no: `${toNepaliDigits(idx + 1)}.`,
    })),
    totalSumInsured: propTotalSumInsured,
    insuredRate: resolvedRate,
    premium: resolvedPremium,
  }
}))


const propertyTotalPremiumAmount = computed(() =>
  propertySections.value.reduce(
    (total, property) => total + numericValue(property.premium),
    0,
  ),
)

const propertyTotalPremium = computed(() => {
  const amount = propertyTotalPremiumAmount.value
  return amount !== 0 ? formatNepaliAmount(amount) : ''
})

const secondLastCalculationPremium = (record) => {
  const calculationRows = Array.isArray(record?.calculation_result)
    ? record.calculation_result
    : Array.isArray(record?.calculation_data)
      ? record.calculation_data
      : []
  const fieldRows = calculationRows.filter(
    (row) => row?.row_type === 'field' && row?.group_key,
  )
  const lastGroupKey = fieldRows[fieldRows.length - 1]?.group_key
  if (!lastGroupKey) return null

  const lastGroupRows = fieldRows.filter((row) => row.group_key === lastGroupKey)
  if (lastGroupRows.length < 2) return null

  const premiumAmount = lastGroupRows[lastGroupRows.length - 2]?.premium_amount
  if (premiumAmount === '' || premiumAmount === null || premiumAmount === undefined) return null

  return numericValue(premiumAmount)
}

const propertyLessDiscountAmount = computed(() => {
  const propertyDiscounts = propertyRecords.value
    .map(secondLastCalculationPremium)
    .filter((value) => value !== null)

  if (propertyDiscounts.length) {
    return propertyDiscounts.reduce((total, amount) => total + amount, 0)
  }

  return hasText(invoiceData.value.lessDiscount)
    ? numericValue(invoiceData.value.lessDiscount)
    : 0
})

const propertyLessDiscount = computed(() => {
  const hasPropertyDiscount = propertyRecords.value.some(
    (record) => secondLastCalculationPremium(record) !== null,
  )
  if (!hasPropertyDiscount && !hasText(invoiceData.value.lessDiscount)) return ''
  return formatNepaliAmount(propertyLessDiscountAmount.value)
})

// Hide the direct-business discount and the following total row when there is no discount.
const hasPropertyLessDiscount = computed(() => propertyLessDiscountAmount.value !== 0)

const propertyTotalAmountValue = computed(
  () => propertyTotalPremiumAmount.value + propertyLessDiscountAmount.value,
)

const propertyTotalAmount = computed(() => formatNepaliAmount(propertyTotalAmountValue.value))

const propertyVatAmountValue = computed(
  () => (propertyTotalAmountValue.value * numericValue(invoiceData.value.vatRate)) / 100,
)

const propertyVatAmount = computed(() => formatNepaliAmount(propertyVatAmountValue.value))

const propertyGrandTotal = computed(() => {
  const amount =
    propertyTotalAmountValue.value +
    propertyVatAmountValue.value +
    numericValue(invoiceData.value.ticketFee)

  return formatNepaliAmount(amount)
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
  padding: 4mm 4mm 4mm;
  background: #fff;
}

.detail-table td {
  font-weight: 500;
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
