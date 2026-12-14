<template>
  <article
    :class="[
      'agriculture-insurance-schedule-layout-en',
      'watermarked-schedule',
      `${scheduleClass}-en`,
      {
        'compact-authorization': compactAuthorization,
        'inline-schedule-title': inlineScheduleTitle,
        'expanded-terms': expandedTerms,
        'has-dynamic-table-pages': showDynamicTables,
      },
    ]"
    lang="en"
  >
    <section class="standard-schedule-page">
      <ScheduleCompanyHeading :data="companyHeadingData" language="en" />
      <header class="schedule-heading">
        <h1>{{ headingTitle }}</h1>
        <h2 v-if="!inlineScheduleTitle">Schedule</h2>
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
            language="en"
          />

          <section v-if="showVariety && !varietyAfterPeriod" class="variety-section form-section">
            <template v-if="varietyRows.length">
              <InfoRow
                language="en"
                v-for="(row, index) in varietyRows"
                :key="`${row.label}-${index}`"
                :label="row.label"
                :value="row.value"
              />
            </template>
            <InfoRow v-else language="en" :label="varietyLabel" :value="varietyValue" />
          </section>

          <section class="period-section form-section">
            <h3>Period of Insurance</h3>
            <InfoRow language="en" label="Commencement Date" :value="data.periodFrom" />
            <InfoRow language="en" label="Expiry Date" :value="data.periodTo" />
          </section>

          <section v-if="showVariety && varietyAfterPeriod" class="variety-section form-section">
            <template v-if="varietyRows.length">
              <InfoRow
                language="en"
                v-for="(row, index) in varietyRows"
                :key="`${row.label}-${index}`"
                :label="row.label"
                :value="row.value"
              />
            </template>
            <InfoRow v-else language="en" :label="varietyLabel" :value="varietyValue" />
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
            language="en"
          />
        </div>

        <PolicyInfoSection
          :data="data"
          :agent-heading="policyAgentHeading"
          :agent-name-label="policyAgentNameLabel"
          :total-count-label="policyTotalCountLabel"
          :total-count-value="policyTotalCountValue"
          language="en"
        >
          <div v-if="policyExtraRows.length || policyExtraParagraphs.length" class="policy-extra">
            <InfoRow
                language="en"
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
        <BeneficiaryInstitutionSection :data="data" language="en" />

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
        <p class="authorization-heading">Authorised Person Accepting the Policy</p>
        <div class="authorization-fields">
          <InfoRow
                language="en"
            v-for="field in authorizationRows"
            :key="field.key"
            :label="field.label"
            :value="field.value"
          />
        </div>
      </section>

      <footer v-if="noteText" class="schedule-note">
        <strong>Note :</strong>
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
              <th scope="col">S.N.</th>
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
              <th :colspan="table.columns.length" scope="row">Total Sum Insured</th>
              <td>{{ display(formatTableValue(table.total)) }}</td>
            </tr>
          </tfoot>
        </table>
      </section>

      <footer class="simple-schedule-footer">
        <p>
          <em>Issued by : {{ issuerName }}</em>
        </p>
        <p>Authorised Signature</p>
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
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { stripNepaliParenthetical } from '@/components/underwriting/templates/data/scheduleLanguageData'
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
  ownerNameLabel: { type: String, default: "Proposer's Name" },
  ownerProvinceLabel: { type: String, default: 'Province' },
  ownerDistrictLabel: { type: String, default: 'District' },
  ownerMunicipalityLabel: { type: String, default: 'Municipality' },
  ownerShowOccupation: { type: Boolean, default: false },
  ownerShowEmail: { type: Boolean, default: false },
  showVariety: { type: Boolean, default: false },
  varietyLabel: { type: String, default: 'Variety' },
  varietyAfterPeriod: { type: Boolean, default: false },
  varietyValue: { type: [String, Number], default: '' },
  varietyRows: { type: Array, default: () => [] },
  locationTitle: { type: String, required: true },
  locationLeadingLabel: { type: String, default: '' },
  locationLeadingValue: { type: [String, Number], default: '' },
  locationProvinceLabel: { type: String, default: 'Province' },
  locationDistrictLabel: { type: String, default: 'District' },
  locationMunicipalityLabel: { type: String, default: 'Municipality' },
  locationAddress: { type: [Object, String], default: '' },
  locationProvince: { type: [String, Number], default: '' },
  locationDistrict: { type: [String, Number], default: '' },
  locationMunicipality: { type: [String, Number], default: '' },
  locationWardNumber: { type: [String, Number], default: '' },
  locationTole: { type: [String, Number], default: '' },
  locationTailLabel: { type: String, default: '' },
  locationTailValue: { type: [String, Number], default: '' },
  policyAgentHeading: { type: String, default: '' },
  policyAgentNameLabel: { type: String, default: "Agent's Name" },
  policyTotalCountLabel: { type: String, default: '' },
  policyTotalCountValue: { type: [String, Number], default: '' },
  policyExtraRows: { type: Array, default: () => [] },
  policyExtraParagraphs: { type: Array, default: () => [] },
  premiumMode: { type: String, default: 'full' },
  totalSumInsuredLabel: { type: String, default: 'Total Sum Insured' },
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
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const display = (value, fallback = '') => toEnglishDigits(String(value ?? '').trim() || fallback)

const formatPremiumValue = (value) => {
  const text = String(value ?? '').trim()
  if (!text) return ''

  const normalized = toEnglishDigits(text).replace(/,/g, '')
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return display(text)

  const amount = Number(normalized)
  if (!Number.isFinite(amount)) return display(text)
  const fractionDigits = 2 // 7776 prints as 7,776.00 and 7776.6 as 7,776.60; float tails are cut to 2 decimals
  return new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: fractionDigits,
    maximumFractionDigits: fractionDigits,
  }).format(amount)
}

const policyTitle = computed(() => {
  const title = String(props.selectedProduct?.product_name ?? '').trim()
  return title && !/[\u0900-\u097f]/.test(title) ? title : props.fallbackTitle
})
const headingTitle = computed(() => {
  if (!props.inlineScheduleTitle || /schedule/i.test(policyTitle.value)) return policyTitle.value
  return `${policyTitle.value} Schedule`
})

const isHidden = (value) => [true, 1, '1', 'true'].includes(value)
const tableColumnLabel = (column) =>
  stripNepaliParenthetical(String(column?.label || column?.label_np || column?.value || '').trim())
const displayTableValue = (value) => {
  if (Array.isArray(value)) return value.map(displayTableValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') return displayTableValue(value.label ?? value.label_np ?? value.value ?? '')
  return String(value ?? '').trim()
}
const formatTableValue = (value) => {
  const text = displayTableValue(value)
  const normalized = toEnglishDigits(text).replace(/,/g, '')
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
  const normalized = toEnglishDigits(String(displayTableValue(value))).replace(/[^0-9.-]/g, '')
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
  'Riot and strike, malicious damage and terrorism risks are not covered under this policy.',
  'It is a condition throughout the period of insurance that the insurer must be informed in writing of any change in the description of the insured property stated above.',
]
const introArea = computed(() => {
  const area = display(props.data.insuredAreaDescription || props.data.cultivatedArea)
  return area ? ` (area: ${area})` : ''
})
const resolvedTermsIntro = computed(
  () =>
    props.termsIntro ||
    (props.useDefaultTermsContent
      ? `Risk insurance of ${props.cropName} farming${introArea.value} as per the proposal form submitted by the insured.`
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
      ? "Farmer's accident insurance risk is also included under this policy."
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
  }, 'en'),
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
const afterDiscountRef = computed(() => (hasDiscount.value ? 'C' : 'A'))

const fullPremiumRows = computed(() => [
  { label: props.totalSumInsuredLabel, value: props.data.totalSumInsured },
  { label: 'Total Premium', value: props.data.grossPremium, marker: 'A' },
  {
    label: `Discount: ${display(props.data.discountRate, '....')} % of "A" (if any)`,
    value: props.data.discountAmount,
    marker: 'B',
    hidden: !hasDiscount.value,
  },
  {
    label: '(A-B) Premium after Discount',
    value: props.data.premiumAfterDiscount,
    marker: 'C',
    hidden: !hasDiscount.value,
  },
  {
    label: `Subsidy amount: ${display(props.data.subsidyRate, '....')} percent of "${afterDiscountRef.value}"`,
    value: props.data.subsidyAmount,
    marker: 'D',
  },
  { label: `(${afterDiscountRef.value}-D) Total`, value: props.data.premiumAfterSubsidy, marker: 'E' },
  { label: 'Stamp Duty', value: props.data.stampDuty, marker: 'F' },
  {
    label: 'Premium payable by the Insured: (E + F)',
    value: props.data.payableBeforeAccident,
    marker: 'G',
  },
  {
    label: 'Premium payable by the Insured for Accident Insurance',
    value: props.data.accidentPremium,
    marker: 'H',
  },
  {
    label: 'Total Premium payable by the Insured: (G + H)',
    value: props.data.totalPayablePremium,
    strong: true,
  },
])

const cattlePremiumRows = computed(() => [
  ...fullPremiumRows.value.slice(0, 5),
  { label: `(${afterDiscountRef.value}-D) Total`, value: props.data.premiumAfterSubsidy },
  { label: 'Stamp Duty', value: props.data.stampDuty },
  {
    label: 'Total Premium payable by the Insured',
    value: props.data.totalPayablePremium,
    strong: true,
  },
])

// Rows from the product's calculation setup print as stored (owner decision).
const calculationLabel = (row, index) => {
  const label = String(
    row?.risk_description_resolved ||
      row?.risk_description ||
      row?.description ||
      row?.label ||
      row?.group_label ||
      '',
  )
    .replace(/@[A-Za-z0-9_]+/g, '')
    .replace(/\s{2,}/g, ' ')
    .trim()
  return display(label || `Premium calculation ${index + 1}`)
}

const calculationPremiumRows = computed(() =>
  (Array.isArray(props.data.premiumCalculationRows) ? props.data.premiumCalculationRows : [])
    .filter((row) => row?.row_type !== 'group')
    .map((row, index) => ({
      label: calculationLabel(row, index),
      value: row?.premium_amount ?? row?.amount ?? row?.value ?? '',
      strong: row?.row_type === 'subtotal',
    }))
    .filter((row) => row.label),
)

const calculationBasedPremiumRows = computed(() => {
  if (!calculationPremiumRows.value.length) return []

  return [
    ...calculationPremiumRows.value,
    { label: 'Stamp Duty', value: props.data.stampDuty },
    {
      label: `VAT ${display(props.data.vatRate || 13)}%`,
      value: props.data.vatAmount,
    },
    { label: 'Total Premium', value: props.data.totalPremium, strong: true },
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
  signature: { key: 'signature', label: 'Signature', value: props.data.authorizedSignature },
  name: { key: 'name', label: 'Name', value: props.data.authorizedName },
  designation: { key: 'designation', label: 'Designation', value: props.data.authorizedDesignation },
  date: { key: 'date', label: 'Date', value: props.data.authorizedDate },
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
        h('span', { class: 'currency' }, 'Rs.'),
        h('span', { class: 'premium-value' }, formatPremiumValue(rowProps.value)),
        h('span', { class: 'premium-marker' }, rowProps.marker ? `(${rowProps.marker})` : ''),
      ])
  },
})
</script>

<style scoped>
.agriculture-insurance-schedule-layout-en {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  box-sizing: border-box;
  margin: 0 auto;
  padding: 10px 34px 16px;
  color: #111;
  background: #fff;
  font-family: Arial, Helvetica, sans-serif;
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
  .agriculture-insurance-schedule-layout-en {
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
  .agriculture-insurance-schedule-layout-en.has-dynamic-table-pages {
    padding: 0;
    break-inside: auto;
  }

  .agriculture-insurance-schedule-layout-en {
    width: 100%;
    max-width: none;
    padding: 10px 28px 8px;
    break-inside: avoid;
    print-color-adjust: exact;
  }
}
</style>
