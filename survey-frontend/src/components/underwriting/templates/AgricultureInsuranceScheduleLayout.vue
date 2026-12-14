<template>
  <article
    :class="[
      'agriculture-insurance-schedule-layout',
      'watermarked-schedule',
      scheduleClass,
      {
        'compact-authorization': compactAuthorization,
        'inline-schedule-title': inlineScheduleTitle,
        'expanded-terms': expandedTerms,
        'has-dynamic-table-pages': showDynamicTables,
      },
    ]"
    lang="ne"
  >
    <section class="standard-schedule-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />
      <header class="schedule-heading">
        <h1>{{ headingTitle }}</h1>
        <h2 v-if="!inlineScheduleTitle">अनुसूची</h2>
      </header>

      <section class="top-grid">
        <div class="top-left">
          <OwnerInfoSection
            :data="data"
            :name-label="ownerNameLabel"
            :province-label="ownerProvinceLabel"
            :district-label="ownerDistrictLabel"
            :municipality-label="ownerMunicipalityLabel"
            :show-occupation="ownerShowOccupation"
            :show-email="ownerShowEmail"
          />

          <section v-if="showVariety && !varietyAfterPeriod" class="variety-section form-section">
            <template v-if="varietyRows.length">
              <InfoRow
                v-for="(row, index) in varietyRows"
                :key="`${row.label}-${index}`"
                :label="row.label"
                :value="row.value"
              />
            </template>
            <InfoRow v-else :label="varietyLabel" :value="varietyValue" />
          </section>

          <section class="period-section form-section">
            <h3>बीमा अवधि</h3>
            <InfoRow label="प्रारम्भ मिति" :value="data.periodFrom" />
            <InfoRow label="समाप्ति मिति" :value="data.periodTo" />
          </section>

          <section v-if="showVariety && varietyAfterPeriod" class="variety-section form-section">
            <template v-if="varietyRows.length">
              <InfoRow
                v-for="(row, index) in varietyRows"
                :key="`${row.label}-${index}`"
                :label="row.label"
                :value="row.value"
              />
            </template>
            <InfoRow v-else :label="varietyLabel" :value="varietyValue" />
          </section>

          <LocationInfoSection
            :title="locationTitle"
            :leading-label="locationLeadingLabel"
            :leading-value="locationLeadingValue"
            :province-label="locationProvinceLabel"
            :district-label="locationDistrictLabel"
            :municipality-label="locationMunicipalityLabel"
            :province="resolvedProvince"
            :district="resolvedDistrict"
            :municipality="resolvedMunicipality"
            :ward-number="resolvedWardNumber"
            :tole="resolvedTole"
            :area-value="data.totalArea"
            :tail-label="locationTailLabel"
            :tail-value="locationTailValue"
          />
        </div>

        <PolicyInfoSection
          :data="data"
          :agent-heading="policyAgentHeading"
          :agent-name-label="policyAgentNameLabel"
          :total-count-label="policyTotalCountLabel"
          :total-count-value="policyTotalCountValue"
        >
          <div v-if="policyExtraRows.length || policyExtraParagraphs.length" class="policy-extra">
            <InfoRow
              v-for="(row, index) in policyExtraRows"
              :key="`${row.label}-${index}`"
              :label="row.label"
              :value="row.value"
            />
            <p v-for="(paragraph, index) in policyExtraParagraphs" :key="index">
              {{ paragraph }}
            </p>
          </div>
        </PolicyInfoSection>
      </section>

      <section class="lower-grid">
        <BeneficiaryInstitutionSection :data="data" />

        <section class="premium-section">
          <PremiumRow
            v-for="(row, index) in premiumRows"
            :key="`${row.label}-${index}`"
            :label="row.label"
            :value="row.value"
            :marker="row.marker"
            :strong="row.strong"
          />
        </section>
      </section>

      <section v-if="$slots.afterLowerGrid" class="after-lower-grid">
        <div class="after-lower-grid-left">
          <slot name="afterLowerGrid" />
        </div>
        <div class="after-lower-grid-right" aria-hidden="true"></div>
      </section>

      <section v-if="showTerms" class="terms-section">
        <p v-if="resolvedTermsIntro">{{ resolvedTermsIntro }}</p>
        <p v-for="(notice, index) in termsNotices" :key="index" class="terms-notice">
          {{ notice }}
        </p>
        <ol v-if="resolvedTermsItems.length">
          <li v-for="(item, index) in resolvedTermsItems" :key="index">{{ item }}</li>
        </ol>
        <p v-if="resolvedTermsFooter" class="accident-cover-note">{{ resolvedTermsFooter }}</p>
      </section>

      <section class="authorization-section">
        <p class="authorization-heading">बीमालेख स्वीकार गर्ने अधिकार प्राप्त व्यक्तिको</p>
        <div class="authorization-fields">
          <InfoRow
            v-for="field in authorizationRows"
            :key="field.key"
            :label="field.label"
            :value="field.value"
          />
        </div>
      </section>

      <footer v-if="noteText" class="schedule-note">
        <strong>नोट :</strong>
        <span>{{ noteText }}</span>
      </footer>
    </section>

    <section v-if="showDynamicTables && dynamicTables.length" class="dynamic-schedule-page">
      <section
        v-for="table in dynamicTables"
        :key="table.key"
        class="simple-schedule-table-section"
      >
        <h2 class="table-header">{{ table.title }}</h2>
        <table class="simple-schedule-table">
          <thead>
            <tr>
              <th scope="col">क्र. सं</th>
              <th v-for="column in table.columns" :key="column.value" scope="col">
                {{ column.label }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in table.rows" :key="`${table.key}-${index}`">
              <td>{{ display(index + 1) }}</td>
              <td
                v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
                :key="column.value"
                :rowspan="tableColumnCellRowspan(column, table.rows.length)"
                :class="{ 'remarks-cell': isRemarksTableColumn(column) }"
              >
                {{
                  display(
                    formatTableValue(
                      (isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value],
                    ),
                  )
                }}
              </td>
            </tr>
          </tbody>
          <tfoot v-if="table.totalColumn">
            <tr>
              <th :colspan="table.columns.length" scope="row">कुल बीमांक रकम</th>
              <td>{{ display(formatTableValue(table.total)) }}</td>
            </tr>
          </tfoot>
        </table>
      </section>

      <footer class="simple-schedule-footer">
        <p>
          <em>निर्मित : {{ issuerName }}</em>
        </p>
        <p>अधिकृत हस्ताक्षर</p>
      </footer>
    </section>
  </article>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, ref, watch } from 'vue'
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { addressPartNames } from '@/lib/addressText'
import { toNepaliDigits } from '@/lib/nepaliNumbers'
import { isZeroScheduleAmount, withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'
import BeneficiaryInstitutionSection from '@/components/underwriting/templates/BeneficiaryInstitutionSection.vue'
import InfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'
import LocationInfoSection from '@/components/underwriting/templates/LocationInfoSection.vue'
import OwnerInfoSection from '@/components/underwriting/templates/OwnerInfoSection.vue'
import PolicyInfoSection from '@/components/underwriting/templates/PolicyInfoSection.vue'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
  scheduleClass: { type: String, required: true },
  fallbackTitle: { type: String, required: true },
  showDynamicTables: { type: Boolean, default: false },
  issuerName: { type: String, default: '....................' },
  inlineScheduleTitle: { type: Boolean, default: false },
  ownerNameLabel: { type: String, default: 'प्रस्तावकको नाम' },
  ownerProvinceLabel: { type: String, default: 'प्रदेश' },
  ownerDistrictLabel: { type: String, default: 'जिल्ला' },
  ownerMunicipalityLabel: { type: String, default: 'न.पा./गा.वि.स' },
  ownerShowOccupation: { type: Boolean, default: false },
  ownerShowEmail: { type: Boolean, default: false },
  showVariety: { type: Boolean, default: false },
  varietyLabel: { type: String, default: 'जात' },
  varietyAfterPeriod: { type: Boolean, default: false },
  varietyValue: { type: [String, Number], default: '' },
  varietyRows: { type: Array, default: () => [] },
  locationTitle: { type: String, required: true },
  locationLeadingLabel: { type: String, default: '' },
  locationLeadingValue: { type: [String, Number], default: '' },
  locationProvinceLabel: { type: String, default: 'प्रदेश' },
  locationDistrictLabel: { type: String, default: 'जिल्ला' },
  locationMunicipalityLabel: { type: String, default: 'न.पा./गा.वि.स' },
  locationAddress: { type: [Object, String], default: '' },
  locationProvince: { type: [String, Number], default: '' },
  locationDistrict: { type: [String, Number], default: '' },
  locationMunicipality: { type: [String, Number], default: '' },
  locationWardNumber: { type: [String, Number], default: '' },
  locationTole: { type: [String, Number], default: '' },
  locationTailLabel: { type: String, default: '' },
  locationTailValue: { type: [String, Number], default: '' },
  policyAgentHeading: { type: String, default: '' },
  policyAgentNameLabel: { type: String, default: 'अभिकर्ताको नाम' },
  policyTotalCountLabel: { type: String, default: '' },
  policyTotalCountValue: { type: [String, Number], default: '' },
  policyExtraRows: { type: Array, default: () => [] },
  policyExtraParagraphs: { type: Array, default: () => [] },
  premiumMode: { type: String, default: 'full' },
  totalSumInsuredLabel: { type: String, default: 'कुल बीमाङ्क' },
  showTerms: { type: Boolean, default: false },
  cropName: { type: String, default: '' },
  termsIntro: { type: String, default: '' },
  termsNotices: { type: Array, default: () => [] },
  termsItems: { type: Array, default: () => [] },
  termsFooter: { type: String, default: '' },
  useDefaultTermsContent: { type: Boolean, default: true },
  showAccidentCoverNote: { type: Boolean, default: false },
  expandedTerms: { type: Boolean, default: false },
  authorizationFieldOrder: {
    type: Array,
    default: () => ['signature', 'name', 'designation', 'date'],
  },
  compactAuthorization: { type: Boolean, default: false },
  noteText: { type: String, default: '' },
})

// Company heading: company settings first, then the schedule's own company details.
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const display = (value, fallback = '') =>
  toNepaliDigits(String(value ?? '').trim() || fallback)
    .replace(/\bAM\b/gi, 'पूर्वाह्न')
    .replace(/\bPM\b/gi, 'अपराह्न')

const formatPremiumValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const normalized = text
    .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
    .replace(/,/g, '')
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return display(text)

  const amount = Number(normalized)
  if (!Number.isFinite(amount)) return display(text)
  const fractionDigits = 2 // 7776 prints as 7,776.00 and 7776.6 as 7,776.60; float tails are cut to 2 decimals
  return toNepaliDigits(
    new Intl.NumberFormat('en-IN', {
      minimumFractionDigits: fractionDigits,
      maximumFractionDigits: fractionDigits,
    }).format(amount),
  )
}

const policyTitle = computed(() => {
  const title = String(props.selectedProduct?.product_name_np ?? '').trim()
  return /[\u0900-\u097f]/.test(title) ? title : props.fallbackTitle
})
const headingTitle = computed(() => {
  if (!props.inlineScheduleTitle || policyTitle.value.includes('अनुसूची')) return policyTitle.value
  return `${policyTitle.value} अनुसूची`
})

const isHidden = (value) => [true, 1, '1', 'true'].includes(value)
const tableColumnLabel = (column) =>
  String(column?.label_np || column?.label || column?.value || '').trim()
const displayTableValue = (value) => {
  if (Array.isArray(value)) return value.map(displayTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') return displayTableValue(value.label ?? value.value ?? '')
  return String(value ?? '').trim()
}
const formatTableValue = (value) => {
  const text = displayTableValue(value)
  const normalized = text
    .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
    .replace(/,/g, '')
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return text

  const amount = Number(normalized)
  if (!Number.isFinite(amount)) return text
  const fractionDigits = match[2]?.length || 0
  return new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: fractionDigits,
    maximumFractionDigits: fractionDigits,
  }).format(amount)
}
const numericTableValue = (value) => {
  const normalized = String(displayTableValue(value))
    .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
    .replace(/[^0-9.-]/g, '')
  const numeric = Number(normalized)
  return Number.isFinite(numeric) ? numeric : 0
}
const dynamicTables = computed(() => {
  const fields = Array.isArray(props.data?.tableFields) ? props.data.tableFields : []
  const rowsByField =
    props.data?.tableRows && typeof props.data.tableRows === 'object' ? props.data.tableRows : {}

  return fields
    .filter((field) => field?.control === 'table' && field?.value && !isHidden(field.hidden))
    .map((field) => {
      const columns = Array.isArray(field.columns)
        ? field.columns
            .filter((column) => column?.value && !isHidden(column.hidden))
            .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
            .map((column) => ({ ...column, label: tableColumnLabel(column) }))
        : []
      const rows = Array.isArray(rowsByField[field.value])
        ? rowsByField[field.value]
        : Array.isArray(field.default_rows)
          ? field.default_rows
          : []
      const totalColumn = columns.find(
        (column) =>
          !isRemarksTableColumn(column) &&
          /sum[_\s-]?(insured|assured)|बीमांक|बीमाङ्क/i.test(
            `${column.value} ${column.label}`,
          ),
      )

      return {
        key: field.value,
        title: tableColumnLabel(field),
        columns,
        rows,
        totalColumn,
        total: totalColumn
          ? rows.reduce((sum, row) => sum + numericTableValue(row?.[totalColumn.value]), 0)
          : 0,
      }
    })
    .filter((table) => table.columns.length)
})

const defaultTermsItems = [
  'यस बीमालेखमा हुलदङ्गा तथा हडताल, द्वेषपूर्ण कार्य तथा आतंकवादको जोखिम समावेश गरिएको छैन ।',
  'बीमा अवधिभर यो बन्देज लगाइएको छ कि, उल्लिखित बीमा गरिएको सम्पत्तिको विवरणमा कुनै फेरबदल भएमा बीमकलाई अनिवार्य रूपमा लिखित जानकारी गराउनु पर्नेछ ।',
]
const resolvedTermsIntro = computed(
  () =>
    props.termsIntro ||
    (props.useDefaultTermsContent
      ? `बीमितले उपलब्ध गराएको प्रस्ताव फारम बमोजिमको ${display(props.data.insuredAreaDescription || props.data.cultivatedArea)} ${props.cropName} खेतीको जोखिम बीमा ।`
      : ''),
)
const resolvedTermsItems = computed(() =>
  props.termsItems.length
    ? props.termsItems
    : props.useDefaultTermsContent
      ? defaultTermsItems
      : [],
)
const resolvedTermsFooter = computed(
  () =>
    props.termsFooter ||
    (props.showAccidentCoverNote
      ? 'यस बीमालेख अन्तर्गत कृषकको दुर्घटना बीमा जोखिम समेत समावेश गरिएको छ ।'
      : ''),
)

const { districts, provinces, load: loadDistricts } = useDistricts()
const municipalities = ref([])
const isAddressObject = (value) => value && typeof value === 'object' && !Array.isArray(value)
const address = computed(() =>
  isAddressObject(props.locationAddress) ? props.locationAddress : null,
)
const loadMunicipalities = async (districtId) => {
  const key = String(districtId ?? '').trim()
  if (!key) {
    municipalities.value = []
    return
  }
  try {
    const { data } = await api.get('/api/municipalities', { params: { district_id: key } })
    municipalities.value = Array.isArray(data) ? data : []
  } catch {
    municipalities.value = []
  }
}

// Names of the address parts, from the shared address module (lib/addressText.js).
const addressNames = computed(() =>
  addressPartNames(address.value, {
    provinces,
    districts: districts.value,
    municipalities: municipalities.value,
  }, 'ne'),
)
const resolvedProvince = computed(() =>
  address.value ? addressNames.value.province : props.locationProvince,
)
const resolvedDistrict = computed(() =>
  address.value ? addressNames.value.district : props.locationDistrict,
)
const resolvedMunicipality = computed(() =>
  address.value ? addressNames.value.municipality : props.locationMunicipality,
)
const resolvedWardNumber = computed(() => address.value?.ward_no ?? props.locationWardNumber)
const resolvedTole = computed(() => address.value?.tole ?? props.locationTole)

watch(
  () => address.value?.province_id,
  (provinceId) => loadDistricts(provinceId).catch(() => {}),
  { immediate: true },
)
watch(
  () => address.value?.district_id,
  (districtId) => loadMunicipalities(districtId),
  { immediate: true },
)
onMounted(() => {
  if (!address.value?.province_id) loadDistricts().catch(() => {})
})

// No discount: hide the discount (ख) and after-discount (ग) rows; later rows refer to (क).
const hasDiscount = computed(() => !isZeroScheduleAmount(props.data.discountAmount))
const afterDiscountRef = computed(() => (hasDiscount.value ? 'ग' : 'क'))

const fullPremiumRows = computed(() => [
  { label: props.totalSumInsuredLabel, value: props.data.totalSumInsured },
  { label: 'कुल बीमाशुल्क', value: props.data.grossPremium, marker: 'क' },
  {
    label: `छुट : “क” को ${display(props.data.discountRate, '....')} % (यदि भएमा)`,
    value: props.data.discountAmount,
    marker: 'ख',
    hidden: !hasDiscount.value,
  },
  {
    label: '(क-ख) छुट पछिको बीमाशुल्क',
    value: props.data.premiumAfterDiscount,
    marker: 'ग',
    hidden: !hasDiscount.value,
  },
  {
    label: `“${afterDiscountRef.value}” को ${display(props.data.subsidyRate, '....')} प्रतिशत हुन आउने अनुदान रकम`,
    value: props.data.subsidyAmount,
    marker: 'घ',
  },
  { label: `(${afterDiscountRef.value}-घ) जम्मा`, value: props.data.premiumAfterSubsidy, marker: 'ङ' },
  { label: 'टिकट दस्तुर', value: props.data.stampDuty, marker: 'च' },
  {
    label: 'बीमितले तिर्नुपर्ने बीमाशुल्क : (ङ + च)',
    value: props.data.payableBeforeAccident,
    marker: 'छ',
  },
  {
    label: 'बीमितले दुर्घटना बीमा बापत तिर्नुपर्ने बीमाशुल्क',
    value: props.data.accidentPremium,
    marker: 'ज',
  },
  {
    label: 'बीमितले तिर्नुपर्ने जम्मा बीमाशुल्क : (छ + ज)',
    value: props.data.totalPayablePremium,
    strong: true,
  },
])

const cattlePremiumRows = computed(() => [
  ...fullPremiumRows.value.slice(0, 5),
  { label: `(${afterDiscountRef.value}-घ) जम्मा`, value: props.data.premiumAfterSubsidy },
  { label: 'टिकट दस्तुर', value: props.data.stampDuty },
  {
    label: 'बीमितले तिर्नुपर्ने जम्मा बीमाशुल्क',
    value: props.data.totalPayablePremium,
    strong: true,
  },
])

const premiumLabelTranslations = [
  [/premium after government subsidy/gi, 'सरकारी अनुदानपछिको बीमाशुल्क'],
  [/premium after subsidy/gi, 'अनुदानपछिको बीमाशुल्क'],
  [/premium after discount/gi, 'छुटपछिको बीमाशुल्क'],
  [/government subsidy amount/gi, 'सरकारी अनुदान रकम'],
  [/government subsidy/gi, 'सरकारी अनुदान'],
  [/personal accident risk premium/gi, 'व्यक्तिगत दुर्घटना जोखिम बीमाशुल्क'],
  [/personal accident premium/gi, 'व्यक्तिगत दुर्घटना बीमाशुल्क'],
  [/personal accident risk/gi, 'व्यक्तिगत दुर्घटना जोखिम'],
  [/total sum insured/gi, 'कुल बीमाङ्क'],
  [/sum insured/gi, 'बीमाङ्क'],
  [/gross premium/gi, 'कुल बीमाशुल्क'],
  [/basic premium/gi, 'आधारभूत बीमाशुल्क'],
  [/net premium/gi, 'खुद बीमाशुल्क'],
  [/total premium/gi, 'जम्मा बीमाशुल्क'],
  [/direct discount amount/gi, 'प्रत्यक्ष छुट रकम'],
  [/direct discount/gi, 'प्रत्यक्ष छुट'],
  [/discount amount/gi, 'छुट रकम'],
  [/sub[\s-]*total/gi, 'उप-जम्मा'],
  [/stamp duty/gi, 'टिकट दस्तुर'],
  [/value added tax/gi, 'मूल्य अभिवृद्धि कर'],
  [/\bvat\b/gi, 'मू.अ.कर'],
  [/additional premium/gi, 'थप बीमाशुल्क'],
  [/accident premium/gi, 'दुर्घटना बीमाशुल्क'],
  [/premium amount/gi, 'बीमाशुल्क रकम'],
  [/premium/gi, 'बीमाशुल्क'],
  [/discount/gi, 'छुट'],
  [/subsidy/gi, 'अनुदान'],
  [/loading/gi, 'थप शुल्क'],
  [/\badd\b/gi, 'थप'],
  [/\bless\b/gi, 'घटाउने'],
  [/\btotal\b/gi, 'जम्मा'],
  [/\brate\b/gi, 'दर'],
]

const nepaliCalculationLabel = (row, index) => {
  const providedNepaliLabel = String(
    row?.risk_description_np ||
      row?.description_np ||
      row?.label_np ||
      row?.group_label_np ||
      '',
  ).trim()
  const sourceLabel = String(
    row?.risk_description_resolved ||
      row?.risk_description ||
      row?.description ||
      row?.label ||
      row?.group_label ||
      '',
  ).trim()
  const label = providedNepaliLabel || sourceLabel
  if (!label) return ''

  const bracketedNepali = [...label.matchAll(/[（(]([^()（）]+)[)）]/g)]
    .map((match) => match[1].trim())
    .find((value) => /[\u0900-\u097f]/.test(value))
  if (bracketedNepali) return toNepaliDigits(bracketedNepali)

  let translated = label.replace(/@[A-Za-z0-9_]+/g, '').trim()
  premiumLabelTranslations.forEach(([pattern, replacement]) => {
    translated = translated.replace(pattern, replacement)
  })
  translated = translated
    .replace(/[A-Za-z][A-Za-z0-9_./-]*/g, '')
    .replace(/\s{2,}/g, ' ')
    .replace(/\s+([:;,])/g, '$1')
    .trim()

  return toNepaliDigits(
    translated && /[\u0900-\u097f]/.test(translated)
      ? translated
      : `बीमाशुल्क गणना ${index + 1}`,
  )
}

const calculationPremiumRows = computed(() =>
  (Array.isArray(props.data.premiumCalculationRows) ? props.data.premiumCalculationRows : [])
    .filter((row) => row?.row_type !== 'group')
    .map((row, index) => ({
      label: nepaliCalculationLabel(row, index),
      value: row?.premium_amount ?? row?.amount ?? row?.value ?? '',
      strong: row?.row_type === 'subtotal',
    }))
    .filter((row) => row.label),
)

const calculationBasedPremiumRows = computed(() => {
  if (!calculationPremiumRows.value.length) return []

  return [
    ...calculationPremiumRows.value,
    { label: 'टिकट दस्तुर', value: props.data.stampDuty },
    {
      label: `मूल्य अभिवृद्धि कर ${toNepaliDigits(props.data.vatRate || 13)}%`,
      value: props.data.vatAmount,
    },
    { label: 'जम्मा बीमाशुल्क', value: props.data.totalPremium, strong: true },
  ]
})

const premiumRows = computed(() => {
  if (calculationBasedPremiumRows.value.length) {
    return withoutZeroAmountRows(calculationBasedPremiumRows.value, {
      amountOf: (row) => row?.value,
    })
  }
  const rows = props.premiumMode === 'cattle' ? cattlePremiumRows.value : fullPremiumRows.value
  return rows.filter((row) => !row.hidden)
})

const authorizationMap = computed(() => ({
  signature: { key: 'signature', label: 'हस्ताक्षर', value: props.data.authorizedSignature },
  name: { key: 'name', label: 'नाम', value: props.data.authorizedName },
  designation: { key: 'designation', label: 'पद', value: props.data.authorizedDesignation },
  date: { key: 'date', label: 'मिति', value: props.data.authorizedDate },
}))
const authorizationRows = computed(() =>
  props.authorizationFieldOrder.map((key) => authorizationMap.value[key]).filter(Boolean),
)

const PremiumRow = defineComponent({
  props: {
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    marker: { type: String, default: '' },
    strong: { type: Boolean, default: false },
  },
  setup(rowProps) {
    return () =>
      h('div', { class: ['premium-row', { 'premium-row-strong': rowProps.strong }] }, [
        h('span', { class: 'premium-label' }, `${rowProps.label} :`),
        h('span', { class: 'currency' }, 'रु.'),
        h('span', { class: 'premium-value' }, formatPremiumValue(rowProps.value)),
        h('span', { class: 'premium-marker' }, rowProps.marker ? `“${rowProps.marker}”` : ''),
      ])
  },
})
</script>

<style scoped>
.agriculture-insurance-schedule-layout {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  box-sizing: border-box;
  margin: 0 auto;
  padding: 10px 34px 16px;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.25;
}

.simple-schedule-table-section h2,
.simple-schedule-footer p {
  margin: 0;
}

.simple-schedule-table-section + .simple-schedule-table-section {
  margin-top: 18px;
}

.simple-schedule-table-section h2 {
  margin-bottom: 7px;
  text-align: center;
  font-size: 14px;
}

.simple-schedule-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 13px;
}

.simple-schedule-table th,
.simple-schedule-table td {
  border: 1px solid var(--rule);
  padding: 3px 5px;
  vertical-align: middle;
  overflow-wrap: anywhere;
}

.simple-schedule-table thead th {
  text-align: center;
  font-weight: 600;
}

.simple-schedule-table tbody td {
  font-weight: 600;
}

.simple-schedule-table tbody td.remarks-cell {
  vertical-align: top;
  white-space: pre-wrap;
}

.simple-schedule-table th:first-child,
.simple-schedule-table td:first-child {
  width: 8%;
  text-align: center;
}

.simple-schedule-table tbody td:last-child {
  text-align: right;
}

.simple-schedule-table tfoot th,
.simple-schedule-table tfoot td {
  font-weight: 700;
  text-align: right;
}

.simple-schedule-footer {
  min-height: 125px;
  padding-top: 22px;
  text-align: right;
  font-size: 14px;
}

.simple-schedule-footer p + p {
  margin-top: 65px;
}

.has-dynamic-table-pages {
  min-height: 0;
  padding: 0;
}

.has-dynamic-table-pages .standard-schedule-page,
.has-dynamic-table-pages .dynamic-schedule-page {
  min-height: 297mm;
  box-sizing: border-box;
  padding: 10px 34px 16px;
}

.dynamic-schedule-page {
  padding-top: 18mm !important;
}

.table-header {
  font-weight: 600;
  font-size: 16px;
}

@media screen {
  .dynamic-schedule-page {
    margin-top: 16px;
    box-shadow: 0 0 0 1px #d1d5db;
  }
}

.schedule-heading {
  min-height: 52px;
  text-align: center;
}

.schedule-heading h1,
.schedule-heading h2 {
  margin: 0;
  font-size: 20px;
  line-height: 1.2;
  font-weight: 700;
}

.inline-schedule-title .schedule-heading {
  min-height: 44px;
}

.schedule-heading h2 {
  margin-top: 5px;
  font-size: 15px;
}

.top-grid,
.lower-grid,
.after-lower-grid {
  display: grid;
  grid-template-columns: 50% 50%;
  border: 1px solid var(--rule);
  font-size: 12px;
  line-height: 1.15;
  font-weight: 600;
}

.top-grid {
  border-bottom: 0;
}

.top-left,
.lower-left,
.after-lower-grid-left {
  border-right: 1px solid var(--rule);
}

.after-lower-grid {
  border-top: 0;
  min-height: 24px;
}

.after-lower-grid-left {
  box-sizing: border-box;
  padding: 3px 5px;
}

.form-section {
  box-sizing: border-box;
  padding: 2px 5px;
}

.top-left > .form-section:not(:last-child) {
  border-bottom: 1px solid var(--rule);
}

.owner-section,
.variety-section,
.period-section,
.location-section,
.policy-section {
  min-height: 0;
}

.variety-section {
  padding-block: 7px;
}

.info-row {
  display: flex;
  min-width: 0;
  min-height: 19px;
  gap: 5px;
}

.info-row :deep(.info-label) {
  flex: 0 0 auto;
  white-space: nowrap;
  font-weight: 600;
}

.info-row :deep(.info-value) {
  min-width: 0;
  min-height: 17px;
  flex: 1;
  overflow-wrap: anywhere;
  font-weight: 600;
}

.form-section h3 {
  min-height: 18px;
  margin: 0 0 1px;
  text-align: center;
  font-size: inherit;
  font-weight: 600;
}

.policy-extra {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding-top: 6px;
}

.policy-extra :deep(.info-label) {
  min-width: 0;
  white-space: normal;
  overflow-wrap: anywhere;
}

.policy-extra p {
  min-height: 19px;
  margin: 0;
}

.premium-section {
  width: 100%;
  min-width: 0;
}

.premium-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 23px minmax(64px, 28%) 30px;
  width: 100%;
  min-height: 20px;
  box-sizing: border-box;
  border-bottom: 1px solid var(--rule);
}

.premium-row :deep(> span) {
  display: flex;
  box-sizing: border-box;
  align-items: center;
  padding: 3px 5px;
}

.premium-row :deep(.premium-label) {
  min-width: 0;
  overflow-wrap: anywhere;
  font-weight: 600;
}

.premium-row :deep(.currency),
.premium-row :deep(.premium-value) {
  border-left: 1px solid var(--rule);
}

.premium-row :deep(.currency),
.premium-row :deep(.premium-marker) {
  justify-content: center;
}

.premium-row :deep(.premium-marker) {
  padding: 3px 2px;
  white-space: nowrap;
}

.premium-row :deep(.premium-value) {
  min-width: 0;
  justify-content: flex-end;
  overflow-wrap: anywhere;
  text-align: right;
}

.premium-row-strong {
  font-weight: 700;
}

.terms-section {
  border: 1px solid #111;
  border-top: 0;
  padding: 5px;
  font-size: 12px;
  line-height: 1.45;
  font-weight: 600;
}

.terms-section p,
.terms-section ol {
  margin: 0;
}

.terms-section ol {
  padding: 4px 0 0 20px;
}

.terms-section li + li {
  margin-top: 5px;
}

.terms-notice {
  padding-top: 8px;
}

.expanded-terms .terms-section {
  min-height: 140px;
  box-sizing: border-box;
}

.accident-cover-note {
  padding-top: 8px;
}

.authorization-section {
  min-height: 150px;
  padding: 20px 13% 4px;
}

.compact-authorization .authorization-section {
  min-height: 120px;
  padding-top: 16px;
}

.authorization-heading {
  margin: 0 0 4px;
  font-weight: 600;
}

.compact-authorization .authorization-heading {
  margin-bottom: 0;
}

.authorization-fields {
  width: 52%;
  margin-left: auto;
}

.schedule-note {
  padding: 3px 0;
  text-align: justify;
  line-height: 1.45;
  font-weight: 600;
}

.schedule-note strong {
  text-decoration: underline;
  text-underline-offset: 3px;
}

@media (max-width: 700px) {
  .agriculture-insurance-schedule-layout {
    min-width: 760px;
  }
}

@media print {
  /* Two full-height pages of exactly 297mm spill a sliver onto a blank third page. */
  .has-dynamic-table-pages .standard-schedule-page,
  .has-dynamic-table-pages .dynamic-schedule-page {
    min-height: 295mm;
  }

  .has-dynamic-table-pages .dynamic-schedule-page {
    break-before: page;
  }

  /* The print padding above would add height around the page blocks and push a blank page. */
  .agriculture-insurance-schedule-layout.has-dynamic-table-pages {
    padding: 0;
    break-inside: auto;
  }

  .agriculture-insurance-schedule-layout {
    width: 100%;
    max-width: none;
    padding: 10px 28px 8px;
    break-inside: avoid;
    print-color-adjust: exact;
  }
}
</style>
