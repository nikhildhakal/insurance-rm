<script setup>
import { computed, onActivated, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { rememberPolicyStep, rememberedPolicyStep } from '@/lib/policyStepMemory'
import { Loader2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import WarrantiesManagement from '@/components/policies/WarrantiesManagement.vue'
import KycStepper from '../kyc/molecules/KycStepper.vue'
import { useRoute } from 'vue-router'
import { useTabsStore } from '@/stores/tabs'

// New step components (this refactor)
import PolicyCustomerStep from '@/components/policies/steps/PolicyCustomerStep.vue'
import PolicyProductionStep from '@/components/policies/steps/PolicyProductionStep.vue'
import FloatingPropertyProductionForm from '@/components/policies/steps/FloatingPropertyProductionForm.vue'
import PolicyRiskPremiumStep from '@/components/policies/steps/PolicyRiskPremiumStep.vue'
import PolicySummary from '@/components/policies/steps/PolicySummary.vue'
import FloatingPropertyPremiumSummary from '@/components/policies/steps/FloatingPropertyPremiumSummary.vue'
import { aggregatePropertyCalculationRows } from '@/lib/policyPremiumSummary'
import PolicyScheduleStep from '@/components/policies/steps/PolicyScheduleStep.vue'

import {
  loadRiskNatures,
  loadPropertyRates,
} from '@/components/underwriting/templates/data/schedule7Relations'
import { schedule4DefaultNotes } from '@/components/policies/data/schedule4PolicyFields'
import { schedule6DefaultNotes } from '@/components/policies/data/schedule6Notes'
import {
  normalizeBuilderField,
  currencyExchangeCurrencyKey,
  currencyExchangeCurrencyValue,
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  isPropertyParentField,
  isPropertyRepeatCountField,
  tableRowCountKey,
  isPolicyTableColumnVisible,
  isRemarksTableColumn,
  normalizeRemarksTableRows,
  removeTableRowPreservingRemarks,
  isPolicyFieldVisible,
} from '@/lib/policyUtils'
import { classFieldTarget } from '@/lib/classFieldTargets'
import {
  getPolicyProductionFieldOptions,
  getPolicyProductionFieldValue,
  getPolicyDefaultFieldsForProduct,
  getPolicyProductCode,
  policyDefaultPolicyValues,
  policyProductionFieldCatalog,
  resolvePolicyOptionValue,
} from '@/components/policies/data/policyProductionFields'
import {
  createPolicyFormFieldState,
} from '@/components/policies/data/policyFormFields'
import api from '@/lib/axios'
import { trackRequests, waitForSettled } from '@/lib/waitForSettled'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { usePolicyRateRows } from '@/composables/usePolicyRateRows'
import { useAuthStore } from '@/stores/auth'
import { usePolicyTableFields, applyTemplateFormulas } from '@/composables/usePolicyTableFields'
import { usePolicyPropertyTabs } from '@/composables/usePolicyPropertyTabs'
import { usePolicyProductionFields } from '@/composables/usePolicyProductionFields'
import { usePolicyCrud } from '@/composables/usePolicyCrud'
import { usePolicySchedulePdf } from '@/composables/usePolicySchedulePdf'
import {
  policyEffectiveFormulaOptions,
  policyEffectiveFormulaValues,
} from '@/lib/policyEffectiveDuration'
import { usePolicyTemplates } from '@/composables/usePolicyTemplates'
import { useFixedLookups } from '@/composables/useFixedLookups'
import { useSiteSettingsStore } from '@/stores/siteSettings'

let lastLoadedProductKey = null
let loadedCalculationDataKey = null
const props = defineProps({
  embedded: { type: Boolean, default: false },
  clientId: { type: [String, Number], default: null },
  productCode: { type: [String, Number], default: null },
  clientName: { type: String, default: '' },
  clientCode: { type: String, default: '' },
  products: { type: Array, default: null },
  createMode: { type: Boolean, default: false },
  initialDepartmentId: { type: [String, Number], default: null },
  initialProductId: { type: [String, Number], default: null },
  initialBranchId: { type: [String, Number], default: null },
  initialFiscalYearId: { type: [String, Number], default: null },
  initialPolicyNumber: { type: String, default: '' },
  initialPolicyId: { type: [String, Number], default: null },
  initialDocumentNo: { type: String, default: '' },
  showExpiryNotice: { type: Boolean, default: false },
})

const emit = defineEmits(['client-selected', 'created', 'processing', 'policy-loaded', 'open-expiry-notice'])
const selectedClientId = ref(props.clientId ?? '')
const selectedClientName = ref(props.clientName || '')
const policyContext = {
  get clientId() {
    return selectedClientId.value || null
  },
  get clientName() {
    return selectedClientName.value || props.clientName || ''
  },
  get initialPolicyId() {
    return props.initialPolicyId || null
  },
  get initialDocumentNo() {
    return props.initialDocumentNo || null
  },
}

const route = useRoute()
const UI_STATE_KEY = props.createMode
  ? `policyCreateState_${props.initialProductId ?? props.productCode ?? 'new'}`
  : `policyEmbeddedState_${props.clientId ?? 'na'}`
const savedUiState = JSON.parse(localStorage.getItem(UI_STATE_KEY) || '{}')
const activeTab = ref(props.embedded ? 'policy' : savedUiState.activeTab || 'product-form')
// A reloaded page opens on step 1; returning to this policy's workspace tab reopens the
// step it was left on (remembered in memory only, see lib/policyStepMemory.js).
const activeStep = ref(1)
// Clear the step that older versions saved per policy (policyStep_<document no>).
const stepDocumentNo = props.initialDocumentNo || route.query.document_no
if (stepDocumentNo) localStorage.removeItem(`policyStep_${stepDocumentNo}`)
const STEP_MEMORY_KEY = stepDocumentNo ? `${route.path}|${stepDocumentNo}` : null
const rememberedStep = rememberedPolicyStep(STEP_MEMORY_KEY)

const marineGoodsOptions = ref([])

let marineGoodsLoad = null

const dynamicLookupOptions = reactive({
  risk_natures: [],
})

function propertyTableFieldTotal(record, field) {
  const column = sumInsuredColumnFor(field)
  if (!column) return 0
  const rows = Array.isArray(record[field.value]) ? record[field.value] : []
  return rows.reduce((sum, row) => sum + (Number(row[column.value || column.label]) || 0), 0)
}

const {
  products: lookupProducts,
  agents,
  devOfficers,
  subDevOfficers,
  banks,
  templates,
  loadProducts,
  loadTemplates,
  loadAgents,
  loadDevOfficers,
  loadSubDevOfficers,
  loadBanks,
} = usePolicyLookups()
const policyReferenceOptionsLoading = ref(false)
let policyReferenceOptionsRequest = 0

async function loadPolicyReferenceOptions() {
  const requestId = ++policyReferenceOptionsRequest
  policyReferenceOptionsLoading.value = true
  try {
    await Promise.all([
      agents.value.length ? null : loadAgents(),
      devOfficers.value.length ? null : loadDevOfficers(),
      subDevOfficers.value.length ? null : loadSubDevOfficers(),
      banks.value.length ? null : loadBanks(),
    ])
  } finally {
    if (requestId === policyReferenceOptionsRequest) {
      policyReferenceOptionsLoading.value = false
    }
  }
}

async function loadMarineGoodsOptions() {
  if (marineGoodsOptions.value.length) return
  if (marineGoodsLoad) return marineGoodsLoad
  marineGoodsLoad = (async () => {
    const { data } = await api.get('/api/marine/rates?per_page=500')
    const rows = data.data?.data ?? data.data ?? data
    marineGoodsOptions.value = rows.map((row) => ({
      value: row.item_name,
      label: row.item_name,
      _rate: row,
    }))
  })()
  try {
    await marineGoodsLoad
  } finally {
    marineGoodsLoad = null
  }
}
const saving = ref(false)
const initialLoading = ref(true)
const riskPremiumLoading = ref(false)
const fetchingReferencePolicy = ref('')
const isFetchingReferencePolicy = (key) => fetchingReferencePolicy.value === key
const viewLoading = computed(
  () =>
    initialLoading.value ||
    (activeStep.value === 3 && riskPremiumLoading.value) ||
    (activeStep.value === 5 && scheduleLoading.value),
)
const openPropertyDrafts = ref([])
const rateScope = reactive({
  department_id: savedUiState.department_id || '',
  product_id: savedUiState.product_id || '',
})

const products = computed(() =>
  props.products && props.products.length ? props.products : lookupProducts.value,
)
const resolvedProduct = computed(() => {
  if (!props.productCode) return null
  return (
    products.value.find(
      (product) =>
        String(product.product_code ?? product.code ?? product.id) === String(props.productCode),
    ) || null
  )
})

const policy = reactive({ ...policyDefaultPolicyValues })
const policyExpired = computed(() => {
  const value = policy.policy_period_to
  if (!value) return false
  const end = new Date(String(value).length === 10 ? `${value}T23:59:59` : value)
  return !Number.isNaN(end.getTime()) && end < new Date()
})
const policyReadOnly = computed(() => policy.credit_note_locked || policy.is_approved || policyExpired.value)
const sumInsuredSourceSnapshot = ref('')
if (props.embedded) {
  if (props.initialDepartmentId || savedUiState.department_id) {
    policy.department_id = props.initialDepartmentId || savedUiState.department_id
  }
  if (props.initialProductId || savedUiState.product_id) {
    policy.product_id = props.initialProductId || savedUiState.product_id
  }
  if (props.initialBranchId) policy.branch_id = props.initialBranchId
  if (props.initialFiscalYearId) policy.fiscal_year_id = props.initialFiscalYearId
  if (props.initialPolicyNumber) policy.policy_number = props.initialPolicyNumber
}
if (!Array.isArray(policy.properties)) policy.properties = []

const departmentLookupSettings = ref([])
const {
  fixedLookupValues,
  fixedLookupOptions,
  fixedLookupsReady,
  fixedLookupsLoading,
  fixedLookupsError,
  loadFixedLookups,
} = useFixedLookups()
const departmentSettingValues = computed(() =>
  Object.fromEntries(
    departmentLookupSettings.value.map((setting) => [
      `settings_${setting.key}`,
      Number.isFinite(Number(setting.value)) ? Number(setting.value) : 0,
    ]),
  ),
)
const supplementalFormulaValues = computed(() => ({
  ...policyEffectiveFormulaValues(policy),
  ...departmentSettingValues.value,
  ...fixedLookupValues.value,
}))
const policyFormulaValues = computed(() => ({
  ...policy,
  ...supplementalFormulaValues.value,
}))
let departmentLookupSettingsRequest = 0

async function loadDepartmentLookupSettings(departmentId = policy.department_id) {
  const requestId = ++departmentLookupSettingsRequest
  const requestedDepartmentId = String(departmentId || '')
  if (!requestedDepartmentId) {
    departmentLookupSettings.value = []
    return
  }

  try {
    const { data } = await api.get('/api/policy/department-lookup-settings', {
      params: { department_id: requestedDepartmentId },
    })
    if (
      requestId !== departmentLookupSettingsRequest ||
      String(policy.department_id || '') !== requestedDepartmentId
    ) {
      return
    }
    departmentLookupSettings.value = data || []
  } catch (error) {
    if (requestId !== departmentLookupSettingsRequest) return
    departmentLookupSettings.value = []
    toast.error(error.response?.data?.message || 'Could not load department settings.')
  }
}

watch(
  () => props.clientId,
  (value) => {
    selectedClientId.value = value ?? ''
  },
)

watch(
  () => props.clientName,
  (value) => {
    if (value || !props.createMode) selectedClientName.value = value || ''
  },
)

const productScheduleSettings = reactive({
  schedule4_notes: [...schedule4DefaultNotes],
  schedule6_notes: [...schedule6DefaultNotes],
  allow_installment: false,
  installment_schedule: {
    row_count_field: '',
    premium_source_field: '',
    show_exchange_rate: false,
  },
})

const STEP1_FIELDS = [
  'development_officer',
  'sub_development_officer',
  'client_associators',
  'client_associators_value',
  'client_associators_code',
  'client_associators_name_english',
  'branch_name',
  'insured_branch_id',
  'honour_name_english',
  'honour',
  'name_english',
  'name_nepali',
  'agency',
  'agency_code',
  'agency_branch_name',
  'agency_honour',
  'agency_honour_np',
  'agency_name',
  'agency_nepali_name',
  'insurance_agent_details',
  'agent_license_no',
  'agent_registration_no',
  'agent_marketing_code',
  'bank_finance_id',
  'bank_finance_client_id',
  'bank_finance',
  'bank_finance_np',
  'bank_finance_address',
  'bank_finance_address_np',
  'bank_finance_branch_id',
  'bank_finance_branch_name',
  'proposer_branch_id',
  'proposer_branch_name',
  'bank_finance_phone',
  'account_insured',
  'account_insured_address',
  'issue_time',
  'care_of',
  'care_of_branch_id',
  'care_of_branch_name',
  'proposer_name',
  'proposer_address',
  'proposer_occupation',
  'issue_place',
  'issue_date',
  'covered_risks',
  'risk_start_date',
  'risk_start_time',
  'policy_period_days',
  'calculation_type',
  'registration_date',
  'registration_date_ad',
  'sum_insured_depreciation_note',
  'bodily_injury_limit',
  'property_damage_limit',
  'driver_employee_insured_amount',
  'per_passenger_insured_amount',
]

const step2FieldKeys = computed(() => {
  const keys = new Set(['properties', 'installment_rows'])
  productionFields.value.forEach((f) => f.value && keys.add(f.value))
  propertyParentFields.value.forEach((f) => keys.add(f.value))
  mainGridTableFields.value.forEach((f) => {
    const col = sumInsuredColumnFor(f)
    if (col) keys.add(`total_${col.value}`)
  })
  if (isTravelInsuranceProduct.value) keys.add('travel_exchange_rate')
  if (
    policy.policy_type === 'ownership_transfer' ||
    policy.endorsement_type === 'ownership_transfer_endorsement'
  ) {
    keys.add('ownership_transfer_fee')
  }
  return [...keys]
})

const riskPremium = ref([])
const motorRates = ref([])
const formulaRules = ref([])
const productFormFields = ref([])
const policyProductFormFields = ref([])
const schedule6Rows = ref([])
const parsedScheduleRows = ref([])
const calculatedRiskRows = ref([])
const summarySettings = ref(null)
const vatSetting = ref(null)
watch([schedule6Rows, parsedScheduleRows], () => {
  if (parsedScheduleRows.value.length && schedule6Rows.value !== parsedScheduleRows.value) {
    schedule6Rows.value = parsedScheduleRows.value
  }
})

const policyFormFieldRows = ref([])

// Template refs handed down to policy steps and on into usePolicySchedulePdf.
const rateFormRef = ref(null)
const productionStepRef = ref(null)
const motorcycleScheduleRef = ref(null)
const personalAccidentScheduleRef = ref(null)
const groupPersonalAccidentScheduleRef = ref(null)
const fidelityGuaranteeScheduleRef = ref(null)
const sportInsuranceScheduleRef = ref(null)
const trekkingInsuranceScheduleRef = ref(null)
const travelInsuranceScheduleRef = ref(null)
const professionalIndemnityScheduleRef = ref(null)
const bankersBlanketIndemnityScheduleRef = ref(null)
const depositorInsuranceScheduleRef = ref(null)
const publicLiabilityScheduleRef = ref(null)
const cashInTransitScheduleRef = ref(null)
const moneyInsuranceScheduleRef = ref(null)
const healthMicroInsuranceScheduleRef = ref(null)
const householdMicroInsuranceScheduleRef = ref(null)
const propertyMicroInsuranceScheduleRef = ref(null)
const personalAccidentMicroInsuranceScheduleRef = ref(null)
const burglaryHouseBreakingScheduleRef = ref(null)
const cattleScheduleRef = ref(null)
const goatScheduleRef = ref(null)
const horseScheduleRef = ref(null)
const bananaScheduleRef = ref(null)
const cardamomScheduleRef = ref(null)
const fishScheduleRef = ref(null)
const fruitsScheduleRef = ref(null)
const mangoScheduleRef = ref(null)
const lentilScheduleRef = ref(null)
const kiwiScheduleRef = ref(null)
const gingerScheduleRef = ref(null)
const teaScheduleRef = ref(null)
const sugarcaneScheduleRef = ref(null)
const turmericScheduleRef = ref(null)
const lemonScheduleRef = ref(null)
const grasslandScheduleRef = ref(null)
const timurScheduleRef = ref(null)
const menthaScheduleRef = ref(null)
const walnutScheduleRef = ref(null)
const orangeScheduleRef = ref(null)
const junarOrangeScheduleRef = ref(null)
const dragonFruitScheduleRef = ref(null)
const coffeeScheduleRef = ref(null)
const honeyBeeScheduleRef = ref(null)
const mushroomScheduleRef = ref(null)
const paddyScheduleRef = ref(null)
const pigScheduleRef = ref(null)
const potatoScheduleRef = ref(null)
const poultryScheduleRef = ref(null)
const ostrichScheduleRef = ref(null)
const pheasantKalijScheduleRef = ref(null)
const vegetablesScheduleRef = ref(null)
const seedProductionScheduleRef = ref(null)
const schedule4Ref = ref(null)
const schedule6Ref = ref(null)
const schedule7Ref = ref(null)
const marineScheduleRef = ref(null)
const contractorsAllRiskScheduleRef = ref(null)
const electronicEquipmentScheduleRef = ref(null)
const machineryLossOfProfitScheduleRef = ref(null)
const propertyLossOfProfitScheduleRef = ref(null)
const machineryInsuranceScheduleRef = ref(null)
const contractorsPlantMachineryScheduleRef = ref(null)
const erectionAllRiskScheduleRef = ref(null)
const taxInvoiceRef = ref(null)
const isProductLoading = ref(false)

const scheduleRefs = {
  personalAccident: personalAccidentScheduleRef,
  groupPersonalAccident: groupPersonalAccidentScheduleRef,
  fidelityGuarantee: fidelityGuaranteeScheduleRef,
  sportInsurance: sportInsuranceScheduleRef,
  trekkingInsurance: trekkingInsuranceScheduleRef,
  travelInsurance: travelInsuranceScheduleRef,
  professionalIndemnity: professionalIndemnityScheduleRef,
  bankersBlanketIndemnity: bankersBlanketIndemnityScheduleRef,
  depositorInsurance: depositorInsuranceScheduleRef,
  publicLiability: publicLiabilityScheduleRef,
  cashInTransit: cashInTransitScheduleRef,
  moneyInsurance: moneyInsuranceScheduleRef,
  healthMicroInsurance: healthMicroInsuranceScheduleRef,
  householdMicroInsurance: householdMicroInsuranceScheduleRef,
  propertyMicroInsurance: propertyMicroInsuranceScheduleRef,
  personalAccidentMicroInsurance: personalAccidentMicroInsuranceScheduleRef,
  burglaryHouseBreaking: burglaryHouseBreakingScheduleRef,
  cattle: cattleScheduleRef,
  goat: goatScheduleRef,
  horse: horseScheduleRef,
  banana: bananaScheduleRef,
  cardamom: cardamomScheduleRef,
  fish: fishScheduleRef,
  fruits: fruitsScheduleRef,
  mango: mangoScheduleRef,
  lentil: lentilScheduleRef,
  kiwi: kiwiScheduleRef,
  ginger: gingerScheduleRef,
  tea: teaScheduleRef,
  sugarcane: sugarcaneScheduleRef,
  turmeric: turmericScheduleRef,
  lemon: lemonScheduleRef,
  grassland: grasslandScheduleRef,
  timur: timurScheduleRef,
  mentha: menthaScheduleRef,
  walnut: walnutScheduleRef,
  orange: orangeScheduleRef,
  junarOrange: junarOrangeScheduleRef,
  dragonFruit: dragonFruitScheduleRef,
  coffee: coffeeScheduleRef,
  honeyBee: honeyBeeScheduleRef,
  mushroom: mushroomScheduleRef,
  paddy: paddyScheduleRef,
  pig: pigScheduleRef,
  potato: potatoScheduleRef,
  poultry: poultryScheduleRef,
  ostrich: ostrichScheduleRef,
  pheasantKalij: pheasantKalijScheduleRef,
  vegetables: vegetablesScheduleRef,
  seedProduction: seedProductionScheduleRef,
  marine: marineScheduleRef,
  contractorsAllRisk: contractorsAllRiskScheduleRef,
  electronicEquipment: electronicEquipmentScheduleRef,
  machineryLossOfProfit: machineryLossOfProfitScheduleRef,
  propertyLossOfProfit: propertyLossOfProfitScheduleRef,
  machineryInsurance: machineryInsuranceScheduleRef,
  contractorsPlantMachinery: contractorsPlantMachineryScheduleRef,
  erectionAllRisk: erectionAllRiskScheduleRef,
  schedule7: schedule7Ref,
  schedule6: schedule6Ref,
  motorcycle: motorcycleScheduleRef,
  schedule4: schedule4Ref,
}

function registerScheduleRef(key, element) {
  const target = scheduleRefs[key]
  if (target) target.value = element
}

const { generatePDF } = usePdfGenerator()
const auth = useAuthStore()

const {
  displayRateRow,
  hasCalculationRows,
  renumberRowsInCurrentOrder,
  displayRule,
} = usePolicyRateRows(riskPremium)

const selectedProduct = computed(() =>
  products.value.find((product) => String(product.id) === String(policy.product_id)),
)
const selectedRateProduct = computed(() =>
  products.value.find((product) => String(product.id) === String(rateScope.product_id)),
)
const isMarineInsuranceClass = computed(() => {
  const p = selectedProduct.value
  return (
    String(p?.department_id) === '3' || (p?.department?.name || '').toLowerCase().includes('marine')
  )
})
const siteSettingsStore = useSiteSettingsStore()
// Warranties step opens in the department's default schedule language (Company Settings).
const warrantiesDefaultLanguage = computed(() => siteSettingsStore.scheduleLanguageFor({
  id: selectedProduct.value?.department_id ?? selectedProduct.value?.department?.id,
  name: selectedProduct.value?.department?.name || (isMarineInsuranceClass.value ? 'marine' : ''),
}))
const isCattleInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'agriculture-insurance-cattle-insurance-policy' || name === 'cattle insurance policy'
  )
})
const isBurglaryHouseBreakingProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('burglary-house-breaking-insurance-policy') ||
    name === 'burglary & house breaking insurance policy' ||
    name === 'burglary and house breaking insurance policy'
  )
})
const isCashInTransitProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('cash-in-transit-insurance-policy') || name === 'cash in transit insurance policy'
  )
})
const isMoneyInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('money-insurance-policy')) ||
    names.some((value) => ['money insurance policy', 'money insurance'].includes(value))
  )
})
const isHouseholdMicroInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('house-hold-micro-insurance-policy')) ||
    names.some((value) =>
      ['house hold micro insurance policy', 'household micro insurance policy'].includes(value),
    )
  )
})
const isPropertyMicroInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('property-micro-insurance-policy')) ||
    names.includes('property micro insurance policy')
  )
})
const isHealthMicroInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) => String(value ?? '').trim().toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.some((value) => value.endsWith('health-micro-insurance-policy')) ||
    names.includes('health micro insurance policy')
  )
})
const isPersonalAccidentMicroInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('personal-accident-micro-insurance-policy')) ||
    names.includes('personal accident micro insurance policy')
  )
})
const isPersonalAccidentProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) =>
      [
        'miscellaneous-insurance-personal-accident-insurance-policy',
        'personal-accident-insurance-policy',
      ].includes(value),
    ) || names.includes('personal accident insurance policy')
  )
})
const isGroupPersonalAccidentProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('group-personal-accident-insurance-policy')) ||
    names.some((value) =>
      ['group personal accident insurance policy', 'group personal accident insurance'].includes(
        value,
      ),
    )
  )
})
const isFidelityGuaranteeProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) =>
      [
        'miscellaneous-insurance-fidelity-guarantee-insurance-policy',
        'fidelity-guarantee-insurance-policy',
      ].includes(value),
    ) || names.includes('fidelity guarantee insurance policy')
  )
})
const isSportInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) =>
      ['miscellaneous-insurance-sport-insurance-policy', 'sport-insurance-policy'].includes(value),
    ) ||
    names.some((value) => ['sport insurance policy', 'sports insurance policy'].includes(value))
  )
})
const isTrekkingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) =>
      ['miscellaneous-insurance-trekking-insurance-policy', 'trekking-insurance-policy'].includes(
        value,
      ),
    ) ||
    names.some((value) =>
      ['trekking insurance policy', 'trekking and expedition policy'].includes(value),
    )
  )
})
const isTravelInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.some((value) => /(^|-)travel-insurance-policy$/.test(value)) ||
    names.some((value) => /^travel insurance( policy)?$/.test(value))
  )
})
const isProfessionalIndemnityProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.some((value) => value.endsWith('professional-indemnity-insurance-policy')) ||
    names.some((name) =>
      ['professional indemnity insurance policy', 'professional indemnity policy'].includes(name),
    )
  )
})
const isBankersBlanketIndemnityProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.includes('bankers-blanket-indemnity-insurance-policy') ||
    names.some((name) =>
      [
        'bankers blanket indemnity insurance policy',
        "banker's blanket insurance policy",
        'bankers blanket insurance policy',
      ].includes(name),
    )
  )
})
const isDepositorInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('depositor-insurance-policy')) ||
    names.includes('depositor insurance policy')
  )
})
const isPublicLiabilityInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('public-liability-insurance-policy')) ||
    names.some((value) =>
      ['public liability insurance policy', 'public liability insurance'].includes(value),
    )
  )
})
const isProductLiabilityInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) => String(value ?? '').trim().toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)

  return (
    identifiers.some((value) => value.endsWith('product-liability-insurance-policy')) ||
    names.some((value) =>
      ['product liability insurance policy', 'product liability insurance'].includes(value),
    )
  )
})
const isGoatInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('goat-insurance-policy') || name === 'goat insurance policy'
})
const isHorseInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('horse-insurance-policy') ||
    code.endsWith('equine-insurance-policy') ||
    name === 'horse insurance policy' ||
    name === 'equine insurance policy'
  )
})
const isBananaInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('banana-insurance-policy') || name === 'banana insurance policy'
})
const isCardamomInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('cardamom-insurance-policy') || name === 'cardamom insurance policy'
})
const isFishInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('fish-insurance-policy') || name === 'fish insurance policy'
})
const isFruitsInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('fruits-insurance-policy') ||
    code.endsWith('fruit-insurance-policy') ||
    name === 'fruits insurance policy' ||
    name === 'fruit insurance policy'
  )
})
const isMangoFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('mango-farming-insurance-policy') || name === 'mango farming insurance policy'
  )
})
const isLentilInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('lentil-insurance-policy') || name === 'lentil insurance policy'
})
const isKiwiFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('kiwi-farming-insurance-policy') || name === 'kiwi farming insurance policy'
})
const isGingerFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('ginger-farming-insurance-policy') || name === 'ginger farming insurance policy'
  )
})
const isTeaInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('tea-insurance-policy') || name === 'tea insurance policy'
})
const isSugarcaneInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('sugarcane-insurance-policy') || name === 'sugarcane insurance policy'
})
const isTurmericFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('turmeric-farming-insurance-policy') ||
    name === 'turmeric farming insurance policy'
  )
})
const isLemonFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('lemon-farming-insurance-policy') || name === 'lemon farming insurance policy'
  )
})
const isGrasslandInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return code.endsWith('grassland-insurance-policy') || name === 'grassland insurance policy'
})
const isTimurFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('timur-farming-insurance-policy') || name === 'timur farming insurance policy'
  )
})
const isMenthaFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('mentha-farming-insurance-policy') ||
    name === 'mentha farming insurance policy' ||
    name === 'mint farming insurance policy'
  )
})
const isWalnutFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('walnut-farming-insurance-policy') || name === 'walnut farming insurance policy'
  )
})
const isOrangeFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    (code.endsWith('orange-farming-insurance-policy') &&
      !code.endsWith('junar-orange-farming-insurance-policy')) ||
    name === 'orange farming insurance policy'
  )
})
const isJunarOrangeFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('junar-orange-farming-insurance-policy') ||
    name === 'junar orange farming insurance policy'
  )
})
const isDragonFruitFarmingInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('dragon-fruit-farming-insurance-policy') ||
    code.endsWith('dragon-fruit-insurance-policy') ||
    name === 'dragon fruit farming insurance policy' ||
    name === 'dragon fruit insurance policy'
  )
})
const isCoffeeInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.some((value) =>
      ['agriculture-insurance-coffee-insurance-policy', 'coffee-insurance-policy'].includes(value),
    ) || names.includes('coffee insurance policy')
  )
})
const isHoneyBeeInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('honey-bee-insurance-policy') ||
    code.endsWith('honeybee-insurance-policy') ||
    name === 'honey bee insurance policy' ||
    name === 'honeybee insurance policy'
  )
})
const isMushroomInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('mushroom-insurance-policy') ||
    code.endsWith('mushroom-cultivation-insurance-policy') ||
    name === 'mushroom insurance policy' ||
    name === 'mushroom cultivation insurance policy'
  )
})
const isPaddyInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('paddy-insurance-policy') ||
    code.endsWith('paddy-crop-insurance-policy') ||
    name === 'paddy insurance policy' ||
    name === 'paddy crop insurance policy'
  )
})
const isPigInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('pig-insurance-policy') ||
    code.endsWith('pig-farming-insurance-policy') ||
    name === 'pig insurance policy' ||
    name === 'pig farming insurance policy'
  )
})
const isPotatoInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('potato-insurance-policy') ||
    code.endsWith('potato-crop-insurance-policy') ||
    name === 'potato insurance policy' ||
    name === 'potato crop insurance policy'
  )
})
const isVegetablesInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('vegetables-insurance-policy') ||
    code.endsWith('vegetable-insurance-policy') ||
    name === 'vegetables insurance policy' ||
    name === 'vegetable insurance policy'
  )
})
const isSeedProductionInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('seed-production-insurance-policy') ||
    code.endsWith('seed-production-policy') ||
    name === 'seed production insurance policy'
  )
})
const isPoultryInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('poultry-insurance-policy') ||
    code.endsWith('poultry-farming-insurance-policy') ||
    name === 'poultry insurance policy' ||
    name === 'poultry farming insurance policy'
  )
})
const isOstrichInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const normalize = (value) =>
    String(value ?? '')
      .trim()
      .toLowerCase()
  const identifiers = [
    product?.product_code,
    product?.code,
    product?.slug,
    product?.product_slug,
    props.productCode,
  ].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  return (
    identifiers.some((value) =>
      [
        'agriculture-insurance-ostrich-insurance-policy',
        'ostrich-insurance-policy',
        'agriculture-insurance-forostrich-insurance-policy',
        'forostrich-insurance-policy',
      ].includes(value),
    ) || names.includes('ostrich insurance policy')
  )
})
const isPheasantKalijInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code.endsWith('pheasant-kalij-insurance-policy') ||
    name === 'pheasant kalij insurance policy' ||
    name === 'pheasant (kalij) insurance policy' ||
    name === 'kalij insurance policy'
  )
})
const isContractorsAllRiskProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-contractors-all-risk-insurance-policy' ||
    name === 'contractors all risk insurance policy'
  )
})
const isMiscellaneousAllRiskProduct = computed(() => {
  const product = selectedProduct.value
  return (
    String(product?.department?.name || '')
      .toLowerCase()
      .includes('miscellaneous') &&
    String(product?.product_name ?? product?.name ?? '')
      .trim()
      .toLowerCase() === 'all risk insurance policy'
  )
})
const isElectronicEquipmentProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-electronic-equipments-insurance-policy' ||
    name === 'electronic equipments insurance policy' ||
    name === 'electronic equipment insurance policy'
  )
})
const isMachineryLossOfProfitProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-machinery-loss-of-profit-insurance-policy' ||
    name === 'machinery loss of profit insurance policy'
  )
})
const isPropertyLossOfProfitProduct = computed(() => {
  const product = selectedProduct.value
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return name === 'property loss of profit insurance policy'
})
const isMachineryInsuranceProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-machinery-insurance-policy' ||
    name === 'machinery insurance policy'
  )
})
const isContractorsPlantMachineryProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-contractors-plant-machinery-insurance-policy' ||
    name === 'contractors plant & machinery insurance policy' ||
    name === 'contractors plant and machinery insurance policy'
  )
})
const isErectionAllRiskProduct = computed(() => {
  const product = selectedProduct.value
  const code = String(product?.product_code ?? product?.code ?? props.productCode ?? '')
    .trim()
    .toLowerCase()
  const name = String(product?.product_name ?? product?.name ?? '')
    .trim()
    .toLowerCase()
  return (
    code === 'engineering-insurance-erection-all-risk-insurance-policy' ||
    name === 'erection all risk insurance policy'
  )
})

const isContractorsAllRiskEngineering = computed(() => {
  const product = selectedProduct.value
  const department = String(product?.department?.name || '').toLowerCase()
  const productName = String(product?.product_name || '').toLowerCase()
  return (
    department.includes('engineering') &&
    productName.includes('contractors all risk insurance policy')
  )
})

const productFormFieldsTableRef = computed(() => mainGridTableFields.value)

const {
  recalcTableFormulaColumns,
  ensureTableFieldValue,
  tableFieldRowValue,
  updateTableFieldRowValue,
  tableFieldRowExtraValue,
  updateTableFieldRowExtraValue,
  tableHasMarineMiddleColumn,
  tableColumnOptionsFor,
  snOffsetFor,
  buildGlobalContext,
  buildResolvedGlobalRows,
  tableColumnTotal,
} = usePolicyTableFields(
  isMarineInsuranceClass,
  false,
  productFormFieldsTableRef,
  policyFormulaValues,
)

const allProductionFields = computed(() => {
  if (policyProductFormFields.value.length) return policyProductFormFields.value
  return getPolicyDefaultFieldsForProduct(selectedProduct.value, [])
})
const productionFields = computed(() =>
  allProductionFields.value
    .filter((field) => field.control !== 'section')
    .map((field) =>
      /^property_risk_type_/.test(String(field.value || ''))
        ? { ...field, readonly: true }
        : field,
    )
    .sort((left, right) => Number(left.control === 'document') - Number(right.control === 'document')),
)
const isPropertyInsuranceProduct = computed(() => {
  const departmentName = String(selectedProduct.value?.department?.name || '')
    .trim()
    .toLowerCase()
  return (
    String(selectedProduct.value?.department_id) === '2' || departmentName === 'property insurance'
  )
})
const propertyParentFields = computed(() => productionFields.value.filter(isPropertyParentField))
const isFloatingPropertyProduct = computed(() =>
  propertyParentFields.value.some(isPropertyRepeatCountField),
)
const propertyCalculationFields = computed(() =>
  isFloatingPropertyProduct.value ? productionFields.value : propertyFormFields.value,
)

const {
  opts,
  controlFor,
  productionControlFor,
  productionTypeFor,
  dynamicOptionsFor,
  productionOptionsFor,
  productionValueFor,
  productionModelValueFor,
  evaluateProductionFormula,
  applyProductionFieldDefaults,
  loadDynamicLookupOptions,
} = usePolicyProductionFields(
  policy,
  productionFields,
  agents,
  devOfficers,
  subDevOfficers,
  banks,
  templates,
  marineGoodsOptions,
  dynamicLookupOptions,
  AppSelect,
  AppInput,
  getPolicyProductionFieldValue,
  resolvePolicyOptionValue,
  policyFormulaValues,
  formulaRules,
)

watch(
  [() => policy.bank_finance_id, () => policy.bank_finance, () => policy.bank_finance_client_id, banks],
  ([selectedId, selectedName]) => {
    if (policy.bank_finance_client_id) return

    const selected = selectedId || selectedName
    const normalized = String(selected || '').trim()
    const bank = banks.value.find(
      (item) =>
        String(item.id) === normalized || String(item.bank_name || '').trim() === normalized,
    )

    if (bank) {
      policy.bank_finance_id = bank.id
      policy.bank_finance = bank.bank_name
      policy.bank_finance_np = bank.bank_name_np || ''
      policy.bank_finance_address = bank.address || ''
      policy.bank_finance_address_np = bank.address_np || ''
      policy.bank_finance_phone = bank.phone || ''
    } else if (!selected) {
      policy.bank_finance_id = ''
      policy.bank_finance = ''
      policy.bank_finance_np = ''
      policy.bank_finance_address = ''
      policy.bank_finance_address_np = ''
      policy.bank_finance_phone = ''
    }
  },
  { immediate: true },
)
const {
  activePropertyTab,
  propertyFormFields,
  commitPropertyDrafts,
  draftModelValueFor,
  draftOptionsFor,
} = usePolicyPropertyTabs(
  policy,
  productionFields,
  openPropertyDrafts,
  isPropertyInsuranceProduct,
  marineGoodsOptions,
  dynamicOptionsFor,
  opts,
  getPolicyProductionFieldOptions,
  resolvePolicyOptionValue,
  policyFormulaValues,
)
function setSaveState() {}
function saveErrorMessage(error, fallback) {
  return error.response?.data?.message || fallback
}

const mainGridProductionFields = computed(() =>
  isPropertyInsuranceProduct.value
    ? productionFields.value.filter(
        (field) => field.multi_view_fields !== 1 && !isPropertyParentField(field),
      )
    : productionFields.value.filter((field) => field.control !== 'section'),
)

const policySectionDefinitions = computed(() =>
  allProductionFields.value
    .filter((field) => field.control === 'section')
    .slice()
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
)

function groupFieldsByPolicySection(fields) {
  const regularFields = fields.filter((field) => field.control !== 'document')
  const documentFields = fields.filter((field) => field.control === 'document')
  const groups = policySectionDefinitions.value.map((section) => {
    const selected = new Set(section.section_fields || [])
    return {
      ...section,
      nonTableFields: regularFields.filter(
        (field) =>
          selected.has(field.value) && field.control !== 'table' && !isPropertyParentField(field),
      ),
      tableFields: regularFields.filter(
        (field) =>
          selected.has(field.value) && field.control === 'table' && !isPropertyParentField(field),
      ),
    }
  })

  if (documentFields.length) {
    groups.push({
      value: 'document-uploads',
      label: 'Documents',
      nonTableFields: documentFields,
      tableFields: [],
    })
  }

  return groups
}

const policySections = computed(() => groupFieldsByPolicySection(mainGridProductionFields.value))
const floatingPropertyTotals = ref(null)
const floatingPropertySummaryRows = computed(() =>
  (aggregatePropertyCalculationRows(policy.properties) || []).filter((row) => !row.showif_hidden),
)
const floatingPropertySections = computed(() =>
  groupFieldsByPolicySection(
    productionFields.value.filter((field) => !isPropertyParentField(field)),
  ),
)

const mainGridTableFields = computed(() =>
  mainGridProductionFields.value.filter((f) => f.control === 'table'),
)
const {
  warranties,
  opts: templateOpts,
} = usePolicyTemplates(rateScope, templates, loadTemplates, setSaveState, saveErrorMessage)

const {
  policyId,
  hydrating,
  calculatedReady,
  loadLatestPolicy: loadLatestPolicyCrud,
  saveDetailsAndCalculate,
  savePolicy,
  saveAndNext,
  saveStep2AndNext,
  saveWarranties,
  saveWarrantiesAndNext,
} = usePolicyCrud(
  policy,
  policyContext,
  commitPropertyDrafts,
  devOfficers,
  applyProductionFieldDefaults,
  policyProductionFieldCatalog,
  warranties,
  riskPremium,
  renumberRowsInCurrentOrder,
  hasCalculationRows,
  displayRateRow,
  loadPolicyProductFormFields,
  loadMotorRates,
  loadFormulaRules,
  loadProductScheduleSettings,
  saving,
  mainGridTableFields,
  ensureTableFieldValue,
  propertyCalculationFields,
  productionFields,
  rateFormRef,
  isMarineInsuranceClass,
  tableColumnTotal,
  recalcFormulaFields,
  summarySettings,
  calculatedRiskRows,
  vatSetting,
)

watch(
  () => [policy.department_id, policy.product_id],
  async ([deptId, prodId]) => {
    if (deptId && prodId && !hydrating.value && (!props.embedded || activeStep.value === 3)) {
      await loadTemplates(deptId, prodId)
    }
  },
  { immediate: false },
)

const activeBuilderFields = computed(() => {
  if (activeTab.value !== 'policy' && rateScope.product_id) {
    return productFormFields.value.length
      ? productFormFields.value
      : getPolicyDefaultFieldsForProduct(selectedRateProduct.value, [])
  }
  return getPolicyDefaultFieldsForProduct(selectedProduct.value, [])
})

const isMotorcycleProduct = computed(() => {
  const product = selectedProduct.value
  const department = (product?.department?.name || '').toLowerCase()
  const productName = (product?.product_name || '').toLowerCase().replace(/\s+/g, '')
  const hasMotorcycleRates = riskPremium.value.some(
    (row) => row.field_key === 'as_per_cc_of_motor_cycle_basic_premium',
  )
  return (
    department === 'motor insurance' && (productName.includes('motorcycle') || hasMotorcycleRates)
  )
})

const numericFieldDefinitions = computed(() => {
  const source = activeTab.value === 'policy' ? productionFields.value : activeBuilderFields.value
  return [
    ...(isTravelInsuranceProduct.value
      ? [{ value: 'travel_insurance_days', label: 'Travel Insurance Days', sort_order: -3 }]
      : []),
    { value: 'policy_period_days', label: 'Policy Period Days', sort_order: -2 },
    { value: 'calculation_type', label: 'Calculation Type', sort_order: -1 },
    ...source
      .filter((field) => field.numeric)
      .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
      .map((field) => ({ value: field.value, label: field.label, sort_order: field.sort_order })),
  ]
})

const numericFieldOptions = computed(() =>
  numericFieldDefinitions.value.map((field) => ({
    value: field.value,
    label: field.label,
  })),
)

const policyFieldOptions = computed(() => {
  const options = activeBuilderFields.value
    .filter((field) => !field.hidden)
    .flatMap((field) => {
      const fieldOption = { value: field.value, label: field.label, control: field.control, options: field.options, type: field.type }
      const countKey = field.control === 'table' ? tableRowCountKey(field) : ''
      const extras = []

      if (field.control === 'currency_exchange') {
        extras.push({
          value: currencyExchangeRateKey(field),
          label: `Exchange Rate (${field.label})`,
          control: 'input',
          type: 'number',
        })
      }

      if (field.control === 'table') {
        ;(field.columns || []).forEach((column) => {
          if (column.control === 'currency_exchange') {
            extras.push({
              value: currencyExchangeRateKey(column),
              label: `Exchange Rate (${column.label})`,
              control: 'input',
              type: 'number',
            })
          }
          ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach(
            (extra) => {
              if (extra.control !== 'currency_exchange') return
              extras.push({
                value: currencyExchangeRateKey(extra),
                label: `Exchange Rate (${extra.label})`,
                control: 'input',
                type: 'number',
              })
            },
          )
        })
      }

      return [
        fieldOption,
        ...(countKey
          ? [
              {
                value: countKey,
                label: `Row Count (${field.label})`,
                control: 'input',
                type: 'number',
              },
            ]
          : []),
        ...extras,
      ]
    })
  fixedLookupOptions.value.forEach((option) => {
    if (!options.some((field) => field.value === option.value)) options.push(option)
  })
  const withDuration = [
    ...options,
    ...(isTravelInsuranceProduct.value
      ? [{ value: 'travel_insurance_days', label: 'Travel Insurance Days', control: 'input', type: 'number' }]
      : []),
    { value: 'policy_period_days', label: 'Policy Period Days', control: 'input', type: 'number' },
    ...policyEffectiveFormulaOptions.filter(
      (option) => !options.some((field) => field.value === option.value),
    ),
    {
      value: 'calculation_type',
      label: 'Calculation Type',
      control: 'input',
      type: 'text',
      options: [
        { value: 'annual', label: 'Annual' },
        { value: 'pro_rata', label: 'Pro-rata' },
        { value: 'short_period', label: 'Short period' },
      ],
    },
  ]
  return withDuration.some((field) => field.value === 'agency')
    ? withDuration
    : [...withDuration, { value: 'agency', label: 'Agency (एजेन्सी)' }]
})

const numericSortOptions = computed(() =>
  numericFieldDefinitions.value.map((field) => ({
    value: field.sort_order,
    label: String(field.sort_order),
  })),
)

const productionTitle = computed(() => {
  const name = (selectedProduct.value?.product_name || '').replace(/insurance policy/gi, '').trim()
  return `Class Information${name ? ` (${name})` : ''}`
})

const formulaHeadingOptions = computed(() =>
  formulaRules.value
    .filter((rule) => rule.field_key && rule.particular)
    .map((rule) => ({
      ...rule,
      value: rule.field_key,
      token_key: normalizeFieldKey(rule.particular),
      label: rule.particular,
    })),
)

const policySteps = [
  { label: 'Customer & Associated' },
  { label: 'Class Information' },
  { label: 'Risk & Premium Calculation' },
  { label: 'Warranties' },
  { label: 'Schedule Forms' },
]

const mainGridNonTableFields = computed(() =>
  mainGridProductionFields.value.filter((f) => f.control !== 'table'),
)

// Class fields the user types or selects; a premium formula waits until they are filled.
const classFieldTargets = computed(() => {
  const perProperty = isPropertyInsuranceProduct.value ? propertyFormFields.value : []
  const fields = [...propertyParentFields.value, ...mainGridNonTableFields.value, ...perProperty]
  const everyField = [...fields, ...mainGridTableFields.value]
  return fields
    .filter(
      (field) =>
        perProperty.includes(field) || isPolicyFieldVisible(field, policy, everyField),
    )
    .map((field) => classFieldTarget(field, perProperty.includes(field)))
    .filter(Boolean)
})

const HIGHLIGHT_CLASSES = ['rounded-md', 'ring-2', 'ring-amber-500', 'bg-amber-50', 'dark:bg-amber-950/40']

// Opens Class Information at the field a premium row is waiting for.
async function goToClassField(key) {
  const emptyProperty = (policy.properties || []).findIndex((item) => !item?.[key])
  const wanted = classFieldTargets.value.find((field) => field.value === key)
  if (wanted?.perProperty && emptyProperty >= 0)
    activePropertyTab.value = emptyProperty
  goStep(2)
  await nextTick()
  const target = [
    ...document.querySelectorAll(`[data-policy-field="${CSS.escape(String(wanted?.fieldKey || key))}"]`),
  ]
    .map((el) => (getComputedStyle(el).display === 'contents' ? el.firstElementChild : el))
    .find((el) => el?.getClientRects().length)
  if (!target) {
    toast.error('This field is not shown on Class Information.')
    return
  }
  target.scrollIntoView({ behavior: 'smooth', block: 'center' })
  target.querySelector('input, select, textarea, button')?.focus({ preventScroll: true })
  target.classList.add(...HIGHLIGHT_CLASSES)
  setTimeout(() => target.classList.remove(...HIGHLIGHT_CLASSES), 4000)
}

// Helper functions

function deepEqual(a, b) {
  if (a === b) return true
  if (a == null || b == null) return false
  if (typeof a !== typeof b) return false
  if (typeof a !== 'object') return false
  if (Array.isArray(a) !== Array.isArray(b)) return false
  if (Array.isArray(a)) {
    if (a.length !== b.length) return false
    for (let i = 0; i < a.length; i++) {
      if (!deepEqual(a[i], b[i])) return false
    }
    return true
  }
  const keysA = Object.keys(a)
  const keysB = Object.keys(b)
  if (keysA.length !== keysB.length) return false
  for (const key of keysA) {
    if (!keysB.includes(key) || !deepEqual(a[key], b[key])) return false
  }
  return true
}

function safeAssign(target, key, value) {
  const same = value === target[key] || (Number.isNaN(value) && Number.isNaN(target[key]))
  if (!same) target[key] = value
}

function exactFieldReferenceKey(value) {
  return (
    String(value || '')
      .trim()
      .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1] || ''
  )
}

function syncCurrencyExchangeFields(target, fields) {
  const syncField = (field, key) => {
    const hasStoredValue = Object.prototype.hasOwnProperty.call(target, key)
    const value = hasStoredValue ? target[key] : field.defaultValue
    const hasDefaultSnapshot =
      currencyExchangeCurrencyValue(value) !== '' || currencyExchangeRateValue(value) !== ''
    if (!hasStoredValue && !hasDefaultSnapshot) return

    safeAssign(target, currencyExchangeRateKey(field), currencyExchangeRateValue(value))
    if (isMarineInsuranceClass.value) {
      safeAssign(target, currencyExchangeCurrencyKey(field), currencyExchangeCurrencyValue(value))
    }
  }

  fields.forEach((field) => {
    if (field.control === 'exchange_rate') {
      const sourceKey = exactFieldReferenceKey(field.defaultValue)
      safeAssign(
        target,
        field.value,
        currencyExchangeRateValue(target[sourceKey] ?? policy[sourceKey]),
      )
      return
    }
    if (field.control === 'currency_exchange') {
      syncField(field, field.value)
      return
    }
    if (field.control !== 'table' || !Array.isArray(target[field.value])) return

    target[field.value].forEach((row) => {
      ;(field.columns || []).forEach((column) => {
        if (column.control === 'currency_exchange') {
          const hasStoredValue = Object.prototype.hasOwnProperty.call(row, column.value)
          const value = hasStoredValue ? row[column.value] : column.defaultValue
          const hasDefaultSnapshot =
            currencyExchangeCurrencyValue(value) !== '' || currencyExchangeRateValue(value) !== ''
          if (hasStoredValue || hasDefaultSnapshot) {
            safeAssign(row, currencyExchangeRateKey(column), currencyExchangeRateValue(value))
            if (isMarineInsuranceClass.value) {
              safeAssign(
                row,
                currencyExchangeCurrencyKey(column),
                currencyExchangeCurrencyValue(value),
              )
            }
          }
        }
        ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach((extra) => {
          if (extra.control !== 'currency_exchange') return
          const key = extra.value || `${column.value || column.label}_extra`
          const hasStoredValue = Object.prototype.hasOwnProperty.call(row, key)
          const value = hasStoredValue ? row[key] : extra.defaultValue
          const hasDefaultSnapshot =
            currencyExchangeCurrencyValue(value) !== '' || currencyExchangeRateValue(value) !== ''
          if (!hasStoredValue && !hasDefaultSnapshot) return
          safeAssign(row, currencyExchangeRateKey(extra), currencyExchangeRateValue(value))
          if (isMarineInsuranceClass.value) {
            safeAssign(
              row,
              currencyExchangeCurrencyKey(extra),
              currencyExchangeCurrencyValue(value),
            )
          }
        })
      })
    })
  })
}
function normalizeFieldKey(key) {
  return key?.toLowerCase().replace(/[^a-z0-9_]/g, '_') || ''
}

function syncTableTotals() {
  mainGridTableFields.value.forEach((field) => {
    const rows = ensureTableFieldValue(policy, field)
    const globalContext = buildGlobalContext(policy)
    rows.forEach((row, index) => {
      const nextRow = recalcTableFormulaColumns(field, row, rows, null, globalContext, policy)
      if (!deepEqual(row, nextRow)) rows[index] = nextRow
    })
    const countKey = tableRowCountKey(field)
    if (countKey) safeAssign(policy, countKey, rows.length)
    ;(field.columns || []).forEach((column) => {
      const key = column.value || column.label
      if (!key) return
      if (column.type === 'year') {
        delete policy[`total_${key}`]
      } else if (column.type === 'number' || column.numeric) {
        safeAssign(policy, `total_${key}`, tableColumnTotal(policy, field, column))
      }
      // Keep exposing each column's first-row value at the top level
      // so formulas referencing @<column_key> (non-total) can resolve it.
      const value = isPolicyTableColumnVisible(column, policy, field, productionFields.value, rows)
        ? tableFieldRowValue(policy, field, column)
        : 0
      safeAssign(policy, key, value)
    })
  })

  // Property-class tables are stored per property, but risk calculations use
  // policy-level totals. Keep those values reactive while editing rows.
  propertyFormFields.value.forEach((field) => {
    if (field.control !== 'table' || !Array.isArray(policy.properties)) return
    const countKey = tableRowCountKey(field)
    if (countKey) {
      const grandCount = policy.properties.reduce((count, record) => {
        const rows = ensureTableFieldValue(record, field)
        safeAssign(record, countKey, rows.length)
        return count + rows.length
      }, 0)
      safeAssign(policy, countKey, grandCount)
    }

    ;(field.columns || [])
      .filter((column) => column.type === 'year')
      .forEach((column) => {
        const key = `total_${column.value || column.label}`
        delete policy[key]
        policy.properties.forEach((record) => delete record[key])
      })

    ;(field.columns || [])
      .filter(
        (column) =>
          column.type !== 'year' && (column.type === 'number' || column.numeric),
      )
      .forEach((column) => {
        const key = `total_${column.value || column.label}`
        const total = policy.properties.reduce((sum, record) => {
          const recordTotal = tableColumnTotal(record, field, column)
          safeAssign(record, key, recordTotal)
          return sum + recordTotal
        }, 0)
        safeAssign(policy, key, total)
      })
  })
}

function sumInsuredColumnFor(field) {
  return (field.columns || []).find(
    (c) =>
      c.type !== 'year' &&
      !isRemarksTableColumn(c) &&
      /sum[_\s]?insured|sum[_\s]?assured/i.test(c.value || c.label || ''),
  )
}

function tableFieldTotalSumInsured(field, target = policy) {
  const column = sumInsuredColumnFor(field)
  if (!column) return 0
  return tableColumnTotal(target, field, column)
}

function emptyTableRow(field) {
  return Object.fromEntries(
    (field.columns || []).flatMap((column) => [
      [column.value || column.label, column.defaultValue ?? ''],
      ...(column.extraFields || (column.extraField ? [column.extraField] : [])).map((extra) => [
        extra.value || `${column.value}_extra`,
        extra.defaultValue ?? '',
      ]),
    ]),
  )
}

function addTableFieldRow(field, target = policy) {
  const rows = ensureTableFieldValue(target, field)
  const emptyRow = applyTemplateFormulas(field, emptyTableRow(field), {}, rows.length)
  rows.push(emptyRow)
  const globalContext = buildGlobalContext(target)
  rows[rows.length - 1] = recalcTableFormulaColumns(
    field,
    emptyRow,
    rows,
    null,
    globalContext,
    target,
  )
  target[field.value] = normalizeRemarksTableRows(field, rows)
}

function addTableFieldRowForEditor(target, field) {
  return addTableFieldRow(field, target)
}

function removeTableFieldRowForEditor(target, field, rowIndex) {
  return removeTableFieldRow(field, rowIndex, target)
}
function removeTableFieldRow(field, rowIndex, target = policy) {
  const rows = ensureTableFieldValue(target, field)
  const newRows = removeTableRowPreservingRemarks(field, rows, rowIndex)
  if (!deepEqual(newRows, target[field.value])) {
    target[field.value] = newRows
  }
}

function ensureDraftTableFieldValue(record, field) {
  if (!field || field.control !== 'table') return []
  if (!Array.isArray(record[field.value])) {
    const emptyRow = emptyTableRow(field)
    record[field.value] = [
      recalcTableFormulaColumns(field, emptyRow, [emptyRow], null, null, record),
    ]
  }
  const normalized = normalizeRemarksTableRows(field, record[field.value])
  if (!deepEqual(normalized, record[field.value])) record[field.value] = normalized
  return record[field.value]
}





function addDraftTableFieldRow(record, field) {
  const rows = ensureDraftTableFieldValue(record, field)
  const emptyRow = emptyTableRow(field)
  rows.push(emptyRow)
  rows[rows.length - 1] = recalcTableFormulaColumns(field, emptyRow, rows, null, null, record)
  // Only create new array reference if array length changed
  const newRows = normalizeRemarksTableRows(field, rows)
  if (!deepEqual(newRows, record[field.value])) {
    record[field.value] = newRows
  }
}

function removeDraftTableFieldRow(record, field, rowIndex) {
  const rows = ensureDraftTableFieldValue(record, field)
  const newRows = removeTableRowPreservingRemarks(field, rows, rowIndex)
  if (!deepEqual(newRows, record[field.value])) {
    record[field.value] = newRows
  }
}

// Navigation functions
const canOpenScheduleForms = () => {
  if (selectedClientId.value || props.clientId) return true
  toast.error('Select an insured name before opening Schedule Forms.')
  return false
}

const goStep = (step) => {
  if (step === 5 && !canOpenScheduleForms()) return
  if (props.createMode && step > 1 && !policyId.value) {
    toast.error('Save the draft first.')
    return
  }
  activeStep.value = Math.max(1, Math.min(step, policySteps.length))
}

const nextStep = () => {
  if (activeStep.value === 4 && !canOpenScheduleForms()) return
  if (activeStep.value < policySteps.length) activeStep.value++
}

const prevStep = () => {
  if (activeStep.value > 1) activeStep.value--
}

// API functions
async function loadRiskPremium(scope = rateScope) {
  if (!scope.department_id || !scope.product_id) {
    riskPremium.value = []
    return
  }
  const { data } = await api.get('/api/policy/risk-premium', { params: scope })
  const rows = data.data ?? []
  riskPremium.value = rows.map((row) => ({
    ...displayRateRow(row),
    premium_amount: row.premium_amount ?? '0',
  }))
}

async function loadMotorRates(scope = rateScope) {
  if (!scope.department_id || !scope.product_id) {
    motorRates.value = []
    return
  }
  const { data } = await api.get('/api/policy/risk-premium', { params: scope })
  motorRates.value = (data.data ?? []).map(displayRateRow)
}
async function loadFormulaRules(scope = rateScope) {
  if (!scope.department_id || !scope.product_id) {
    formulaRules.value = []
    return
  }
  const { data } = await api.get('/api/policy/formula-rules', { params: scope })
  const rows = data.map(displayRule)
  formulaRules.value = rows.sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
}

async function loadProductFormFields(scope = rateScope) {
  if (!scope.product_id) {
    productFormFields.value = []
    return
  }
  const { data } = await api.get('/api/policy/product-form-fields', {
    params: { product_id: scope.product_id },
  })
  const rows =
    Array.isArray(data) && data.length
      ? data
      : getPolicyDefaultFieldsForProduct(selectedRateProduct.value, [])
  productFormFields.value = rows.map(normalizeBuilderField)
}

let isLoadingProductFields = false

async function loadPolicyProductFormFields(scope = {}) {
  // Prevent recursive calls
  if (isLoadingProductFields) return

  const departmentId = scope.department_id || policy.department_id || ''
  const productId = scope.product_id || policy.product_id || ''
  if (!departmentId || !productId) {
    policyProductFormFields.value = []
    return
  }

  isLoadingProductFields = true
  try {
    const product = products.value.find((item) => String(item.id) === String(productId))
    const { data } = await api.get('/api/policy/product-form-fields', {
      params: { product_id: productId },
    })
    const rows =
      Array.isArray(data) && data.length ? data : getPolicyDefaultFieldsForProduct(product, [])

    policyProductFormFields.value = rows
      .map(normalizeBuilderField)
      .filter((field) => !field.hidden)
      .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  } finally {
    isLoadingProductFields = false
  }
}

async function loadProductScheduleSettings(scope = rateScope) {
  if (!scope.product_id) {
    applyProductScheduleSettings({})
    return
  }
  const product = products.value.find((item) => String(item.id) === String(scope.product_id))
  const { data } = await api.get('/api/policy/product-schedule-settings', {
    params: { product_id: scope.product_id },
  })
  applyProductScheduleSettings(data || {}, product)
}

async function loadProductSummarySettings(scope = {}) {
  const productId = scope.product_id || policy.product_id
  const departmentId = scope.department_id || policy.department_id
  if (!productId || !departmentId) {
    summarySettings.value = null
    vatSetting.value = null
    return
  }

  try {
    const [summaryResponse, vatResponse] = await Promise.all([
      api.get('/api/policy/product-summary-settings', { params: { product_id: productId } }),
      api.get('/api/policy/classwise-vat-default', {
        params: {
          department_id: departmentId,
          product_id: productId,
          fiscal_year_id: policy.fiscal_year_id || undefined,
        },
      }),
    ])
    summarySettings.value = summaryResponse.data || null
    vatSetting.value = vatResponse.data?.setting || null
  } catch (error) {
    summarySettings.value = null
    vatSetting.value = null
    toast.error(error.response?.data?.message || 'Could not load premium summary settings.')
  }
}

function applyProductScheduleSettings(
  settings = {},
  product = selectedRateProduct.value || selectedProduct.value,
) {
  productScheduleSettings.schedule4_notes = Array.isArray(settings.schedule4_notes)
    ? settings.schedule4_notes
    : [...schedule4DefaultNotes]
  productScheduleSettings.schedule6_notes = Array.isArray(settings.schedule6_notes)
    ? settings.schedule6_notes
    : [...schedule6DefaultNotes]
  productScheduleSettings.allow_installment = Boolean(settings.allow_installment)
  productScheduleSettings.allow_endorsement_manual_calculation =
      settings.allow_endorsement_manual_calculation !== false
  productScheduleSettings.installment_schedule =
    settings.installment_schedule && typeof settings.installment_schedule === 'object'
      ? {
          row_count_field: '',
          premium_source_field: '',
          show_exchange_rate: false,
          type_installment_field: '',
          ...settings.installment_schedule,
        }
      : { row_count_field: '', premium_source_field: '', show_exchange_rate: false }
  policyFormFieldRows.value = product
    ? createPolicyFormFieldState(product, settings.policy_form_fields)
    : []
}

async function applyProductFromCode() {
  if (!props.productCode) return false
  if (!products.value.length) await loadProducts()
  const product = resolvedProduct.value
  if (!product) {
    toast.error(`Could not find a product matching code "${props.productCode}".`)
    return false
  }
  policy.department_id = product.department_id
  policy.product_id = product.id
  return true
}

async function loadLatestPolicy(
  scope = {},
  includeCalculationData = true,
  includeScheduleData = includeCalculationData,
) {
  const loadedPolicy = await loadLatestPolicyCrud(
    scope,
    includeCalculationData,
    includeScheduleData,
  )
  if (loadedPolicy) {
    policy.__sum_insured_initial_zero =
      ['additional_policy', 'refund_policy'].includes(policy.policy_type) && Number(policy.sum_insured || 0) === 0
    sumInsuredSourceSnapshot.value = `${policy.declared_price_excluding_others_goods ?? ''}|${policy.declared_value_of_others_property ?? ''}`
  }

  emit(
    'policy-loaded',
    loadedPolicy
      ? {
          id: loadedPolicy.id,
          policyType: loadedPolicy.policy_type,
          parentPolicyId: loadedPolicy.parent_policy_id,
          branchId: loadedPolicy.branch_id,
          branchName:
            loadedPolicy.branch_name ||
            loadedPolicy.branch_name_nepali ||
            loadedPolicy.branch_code ||
            '',
          branchCode: loadedPolicy.branch_code || '',
          approved: Number(loadedPolicy.status) === 1 || !!loadedPolicy.verified_at,
        }
      : null,
  )

  return loadedPolicy
}


// Wrapper functions for step navigation
function handleClientSelected(payload) {
  selectedClientId.value = payload?.clientId ?? ''
  selectedClientName.value = payload?.clientName || ''
  emit('client-selected', payload)
}

function finishCreation(nextActiveStep) {
  emit('created', {
    documentNo: policy.document_no,
    clientId: selectedClientId.value,
    clientName: selectedClientName.value,
    departmentId: policy.department_id,
    productId: policy.product_id,
    branchId: policy.branch_id || null,
    productCode: props.productCode,
    activeStep: nextActiveStep,
  })
}

async function handleSaveAndNext() {
  if (policyReadOnly.value) return
  if (!props.createMode) {
    await saveAndNext(nextStep, STEP1_FIELDS)
    return
  }

  emit('processing', true)
  if (!(await savePolicy(STEP1_FIELDS))) return emit('processing', false)
  if (selectedClientId.value) return finishCreation(2)
  emit('processing', false)
  nextStep()
}

async function handleSaveDetails() {
  if (policyReadOnly.value) return
  if (props.createMode) emit('processing', true)
  if (!(await savePolicy(STEP1_FIELDS))) {
    if (props.createMode) emit('processing', false)
    return
  }
  if (props.createMode) finishCreation(2)
}

async function handleSaveStep2AndNext() {
  if (policyReadOnly.value) return
  recalcFormulaFields()
  await nextTick()
  calculatedReady.value = false
  return saveStep2AndNext(nextStep, step2FieldKeys.value)
}
async function saveClassInformation() {
  if (policyReadOnly.value) return
  const requiredFieldsValid = await productionStepRef.value?.validateRequiredFields?.()
  if (requiredFieldsValid === false) return
  recalcFormulaFields()
  await nextTick()
  calculatedReady.value = false
  return saveDetailsAndCalculate(step2FieldKeys.value)
}
const handleSaveWarrantiesAndNext = () => policyReadOnly.value ? undefined : saveWarrantiesAndNext(nextStep, [])

async function recalculateAndSave() {
  if (policyReadOnly.value) return
  recalcFormulaFields()
  await nextTick()
  calculatedReady.value = false
  await saveDetailsAndCalculate(step2FieldKeys.value)
}

// TODO: verify this exists in your composables — it was referenced by the
// Schedule4PolicyFieldsEditor in the original template (Step 1) but was not
// present in the script section captured for this refactor. If it lives
// elsewhere (e.g. inside usePolicyCrud), import/destructure it there instead
// of defining a stub here.
function updateSchedule4PolicyField(key, value) {
  policy[key] = value
}

const {
  scheduleLoading,
  scheduleError,
  downloadingSchedule,
  syncScheduleTemplateData,
  prefetchScheduleTemplateData,
  motorcycleScheduleData,
  cattleScheduleData,
  burglaryHouseBreakingScheduleData,
  cashInTransitScheduleData,
  moneyInsuranceScheduleData,
  healthMicroInsuranceScheduleData,
  householdMicroInsuranceScheduleData,
  propertyMicroInsuranceScheduleData,
  personalAccidentMicroInsuranceScheduleData,
  personalAccidentScheduleData,
  groupPersonalAccidentScheduleData,
  fidelityGuaranteeScheduleData,
  sportInsuranceScheduleData,
  trekkingInsuranceScheduleData,
  travelInsuranceScheduleData,
  professionalIndemnityScheduleData,
  bankersBlanketIndemnityScheduleData,
  depositorInsuranceScheduleData,
  publicLiabilityScheduleData,
  productLiabilityScheduleData,
  goatScheduleData,
  horseScheduleData,
  bananaScheduleData,
  cardamomScheduleData,
  fishScheduleData,
  fruitsScheduleData,
  mangoScheduleData,
  lentilScheduleData,
  kiwiScheduleData,
  gingerScheduleData,
  teaScheduleData,
  sugarcaneScheduleData,
  turmericScheduleData,
  lemonScheduleData,
  grasslandScheduleData,
  timurScheduleData,
  menthaScheduleData,
  walnutScheduleData,
  orangeScheduleData,
  junarOrangeScheduleData,
  dragonFruitScheduleData,
  coffeeScheduleData,
  honeyBeeScheduleData,
  mushroomScheduleData,
  paddyScheduleData,
  pigScheduleData,
  potatoScheduleData,
  poultryScheduleData,
  ostrichScheduleData,
  pheasantKalijScheduleData,
  vegetablesScheduleData,
  seedProductionScheduleData,
  schedule4Data,
  schedule7Data,
  marineScheduleData,
  contractorsAllRiskScheduleData,
  miscellaneousAllRiskScheduleData,
  electronicEquipmentScheduleData,
  machineryLossOfProfitScheduleData,
  propertyLossOfProfitScheduleData,
  machineryInsuranceScheduleData,
  contractorsPlantMachineryScheduleData,
  erectionAllRiskScheduleData,
  schedule6Notes,
  alternateScheduleData,
  scheduleAgentDoCodes,
  downloadSchedulePdf,
} = usePolicySchedulePdf(
  policy,
  policyContext,
  activeStep,
  hydrating,
  auth,
  generatePDF,
  motorcycleScheduleRef,
  schedule4Ref,
  schedule6Ref,
  schedule7Ref,
  marineScheduleRef,
  contractorsAllRiskScheduleRef,
  electronicEquipmentScheduleRef,
  machineryLossOfProfitScheduleRef,
  propertyLossOfProfitScheduleRef,
  machineryInsuranceScheduleRef,
  contractorsPlantMachineryScheduleRef,
  erectionAllRiskScheduleRef,
  personalAccidentScheduleRef,
  groupPersonalAccidentScheduleRef,
  fidelityGuaranteeScheduleRef,
  sportInsuranceScheduleRef,
  trekkingInsuranceScheduleRef,
  travelInsuranceScheduleRef,
  professionalIndemnityScheduleRef,
  bankersBlanketIndemnityScheduleRef,
  depositorInsuranceScheduleRef,
  publicLiabilityScheduleRef,
  cashInTransitScheduleRef,
  moneyInsuranceScheduleRef,
  healthMicroInsuranceScheduleRef,
  householdMicroInsuranceScheduleRef,
  propertyMicroInsuranceScheduleRef,
  personalAccidentMicroInsuranceScheduleRef,
  burglaryHouseBreakingScheduleRef,
  cattleScheduleRef,
  goatScheduleRef,
  horseScheduleRef,
  bananaScheduleRef,
  cardamomScheduleRef,
  fishScheduleRef,
  fruitsScheduleRef,
  mangoScheduleRef,
  lentilScheduleRef,
  kiwiScheduleRef,
  gingerScheduleRef,
  teaScheduleRef,
  sugarcaneScheduleRef,
  turmericScheduleRef,
  lemonScheduleRef,
  grasslandScheduleRef,
  timurScheduleRef,
  menthaScheduleRef,
  walnutScheduleRef,
  orangeScheduleRef,
  junarOrangeScheduleRef,
  dragonFruitScheduleRef,
  coffeeScheduleRef,
  honeyBeeScheduleRef,
  mushroomScheduleRef,
  paddyScheduleRef,
  pigScheduleRef,
  potatoScheduleRef,
  poultryScheduleRef,
  ostrichScheduleRef,
  pheasantKalijScheduleRef,
  vegetablesScheduleRef,
  seedProductionScheduleRef,
  taxInvoiceRef,
  selectedProduct,
  productScheduleSettings,
  schedule6Rows,
  policyContext.clientName,
  productionFields,
  agents,
  banks,
  isPersonalAccidentProduct,
  calculatedRiskRows,
  devOfficers,
)

function recalcInputFormulaField(field, record, fields, values) {
  const formula = String(field.defaultValue || '')
  if (field.control !== 'input' || !/[@#]/.test(formula)) return
  const numericField = field.type === 'number' || Boolean(field.numeric)

  const scalarKeys = [...formula.matchAll(/@((?:settings_|lookup_)[a-zA-Z0-9_]+)/g)].map(
    (match) => match[1],
  )
  if (!numericField && !scalarKeys.length) return
  if (
    scalarKeys.some((key) => !Object.prototype.hasOwnProperty.call(values, key))
  ) {
    return
  }

  const directScalarKey = formula.trim().match(/^@((?:settings_|lookup_)[a-zA-Z0-9_]+)$/)?.[1]
  if (!numericField && !directScalarKey?.startsWith('lookup_')) return
  const result = directScalarKey
    ? values[directScalarKey]
    : evaluateProductionFormula(formula, record, fields)
  if (result !== null && result !== undefined) {
    if (numericField && !Number.isFinite(Number(result))) return
    safeAssign(record, field.value, result)
  }
}

function recalcConfiguredInputFields() {
  const policyValues = policyFormulaValues.value
  productionFields.value.forEach((field) => {
    recalcInputFormulaField(field, policy, productionFields.value, policyValues)
  })
  policy.properties.forEach((record) => {
    syncCurrencyExchangeFields(record, propertyCalculationFields.value)
    propertyFormFields.value.forEach((field) => {
      recalcInputFormulaField(field, record, propertyFormFields.value, {
        ...policyValues,
        ...record,
      })
    })
  })
}

function recalcFormulaFields() {
  // An approved policy is shown exactly as saved.
  if (policy.is_approved) return
  syncCurrencyExchangeFields(policy, productionFields.value)
  recalcConfiguredInputFields()
  syncTableTotals()
  // Table totals are formula values too. Re-run configured inputs so direct
  // references such as @total_<column> receive the resolved manual total.
  recalcConfiguredInputFields()
}

// Watchers
watch(
  () => policy.department_id,
  async () => {
    if (hydrating.value) return
    policy.product_id = ''
    motorRates.value = []
    policyProductFormFields.value = []
    loadedCalculationDataKey = null
    if (props.embedded) return
    await loadDepartmentSpecificLookups(policy.department_id)
  },
)
watch(
  () => policy.department_id,
  (departmentId) => {
    if (activeStep.value === 2) loadDepartmentLookupSettings(departmentId)
  },
  { immediate: true },
)
watch(
  [departmentSettingValues, fixedLookupValues],
  () => {
    applyProductionFieldDefaults(productionFields.value)
    recalcFormulaFields()
  },
  { deep: true },
)
watch(
  formulaRules,
  () => {
    applyProductionFieldDefaults(productionFields.value)
    recalcFormulaFields()
  },
  { deep: true },
)
watch(marineGoodsOptions, () => {}, { immediate: true })

watch(
  () => rateScope.department_id,
  async () => {
    rateScope.product_id = ''
    riskPremium.value = []
    formulaRules.value = []
    productFormFields.value = []
    applyProductScheduleSettings({})
    await loadDepartmentSpecificLookups(rateScope.department_id)
  },
)

watch(activeStep, async (step) => {
  if (!autoPrinting.value) rememberPolicyStep(STEP_MEMORY_KEY, step)
  const tasks = []

  if (step === 1) {
    tasks.push(loadPolicyReferenceOptions())
  }

  if (policy.department_id && policy.product_id) {
    if (step === 2) {
      tasks.push(
        loadDepartmentLookupSettings(policy.department_id),
        loadDynamicLookupOptions(),
        loadDepartmentSpecificLookups(policy.department_id),
      )
      tasks.push(loadPolicyProductFormFields({
        department_id: policy.department_id,
        product_id: policy.product_id,
      }))
    }
    if (step === 3) {
      // Fixed lookups are live tokens. Refresh them before exposing a
      // calculation so a kept-alive policy tab cannot use a previous value.
      riskPremiumLoading.value = true
      tasks.push(
        Promise.all([loadFixedLookups(true), loadProductCalculationData()]).finally(() => {
          riskPremiumLoading.value = false
        }),
      )
    }

    if (step === 4) {
      tasks.push(loadTemplates(policy.department_id, policy.product_id))
    }

    if (step === 5) {
      tasks.push(
        loadProductScheduleSettings({ product_id: policy.product_id }),
        syncScheduleTemplateData(true),
      )
    }
  }

  await Promise.all(tasks)
})

watch(
  () => rateScope.product_id,
  async () => {
    if (props.embedded) return
    await loadProductFormFields()
    await loadProductScheduleSettings()
    await loadProductSummarySettings({ department_id: policy.department_id, product_id: policy.product_id })
    await loadRiskPremium({ department_id: policy.department_id, product_id: policy.product_id })
    await loadFormulaRules()
  },
)
watch(
  () => policy.product_id,
  async () => {
    // Prevent recursive loops
    if (hydrating.value || isProductLoading.value) return

    const key = `${policy.department_id}:${policy.product_id}`
    if (key === lastLoadedProductKey) return
    lastLoadedProductKey = key
    loadedCalculationDataKey = null

    if (props.embedded && activeStep.value !== 3) return

    calculatedReady.value = false
    riskPremiumLoading.value = true

    try {
      await loadProductCalculationData()
      calculatedReady.value = hasCalculationRows(riskPremium.value)
    } catch (error) {
      console.error('Error loading product data:', error)
    } finally {
      riskPremiumLoading.value = false
      isProductLoading.value = false
    }
  },
)
watch(
  () => [policy.department_id, policy.product_id],
  () => {
    if (!props.embedded) return
    localStorage.setItem(
      UI_STATE_KEY,
      JSON.stringify({
        department_id: policy.department_id,
        product_id: policy.product_id,
      }),
    )
  },
)

let recalcFormulaTimeout = null
let recalcBurstCount = 0
let recalcBurstResetAt = 0
function debouncedRecalcFormulaFields() {
  clearTimeout(recalcFormulaTimeout)
  const now = Date.now()
  if (now > recalcBurstResetAt) {
    recalcBurstCount = 0
    recalcBurstResetAt = now + 2000
  }
  recalcBurstCount++
  if (recalcBurstCount > 30) {
    console.error('recalcFormulaFields loop detected, stopping')
    return
  }
  recalcFormulaTimeout = setTimeout(recalcFormulaFields, 150)
}

watch(policy, () => debouncedRecalcFormulaFields(), { deep: true })
watch(
  policyProductFormFields,
  (fields) => {
    if (
      !['additional_policy', 'refund_policy'].includes(policy.policy_type) ||
      !policy.__sum_insured_initial_zero ||
      !Array.isArray(fields)
    ) return
    const totalField = fields.find(
      (field) => field.value === 'sum_insured' || field.label === 'Total Declared Value (Sum Insured)',
    )
    ;(totalField?.derivedFrom || []).forEach((field) => {
      if (typeof field === 'string') policy[field] = 0
    })
    fields.forEach((field) => {
      const label = String(field.label || '').toLowerCase().replace(/\s+/g, '')
      if (
        ['drivers', 'conductor_helper', 'passengers'].includes(field.value) ||
        /^(driver|drivers|conductor\/helper|passenger|passengers)$/.test(label)
      ) {
        if (policy[field.value] === null || policy[field.value] === '' || policy[field.value] === undefined) {
          policy[field.value] = 0
        }
      }
    })
  },
  { deep: true, immediate: true },
)
watch(
  [
    () => policy.declared_price_excluding_others_goods,
    () => policy.declared_value_of_others_property,
  ],
  ([first, second]) => {
    if (hydrating.value || !policy.__sum_insured_initial_zero) return
    if (`${first ?? ''}|${second ?? ''}` !== sumInsuredSourceSnapshot.value) {
      policy.__sum_insured_initial_zero = false
    }
  },
)
watch(
  productionFields,
  (fields) => {
    applyProductionFieldDefaults(fields)
    recalcFormulaFields()
  },
  { immediate: true },
)

watch(
  () => [rateScope.department_id, rateScope.product_id, activeTab.value],
  () => {
    localStorage.setItem(
      UI_STATE_KEY,
      JSON.stringify({
        department_id: rateScope.department_id,
        product_id: rateScope.product_id,
        activeTab: activeTab.value,
      }),
    )
  },
)

watch([() => policy.department_id, () => policy.product_id], syncScheduleTemplateData, {
  immediate: true,
})
watch(
  () => activeTab.value,
  async (newTab) => {
    if (props.embedded) return
    if (newTab === 'policy' && policy.department_id && policy.product_id) {
      await loadFormulaRules({
        department_id: policy.department_id,
        product_id: policy.product_id,
      })
    }
  },
  { immediate: true },
)

// Helper to load department-specific lookup data
async function loadDepartmentSpecificLookups(departmentId) {
  if (!departmentId) return

  const deptId = String(departmentId)

  // Property Insurance (department_id = 2)
  if (deptId === '2') {
    await Promise.all([loadRiskNatures(), loadPropertyRates()])
  }
  // Marine Insurance (department_id = 3)
  else if (deptId === '3') {
    await loadMarineGoodsOptions()
  }
}

async function fetchPolicyByReference(
  policyNumber,
  targetRecord = policy,
  referenceField = '',
  comparisonField = '',
  fetchKey = referenceField,
) {
  if (!policyNumber) {
    toast.error('Please enter a policy number')
    return
  }

  fetchingReferencePolicy.value = fetchKey
  try {
    const { data } = await api.get('/api/policy/fetch-by-number', {
      params: { policy_number: policyNumber, comparison_field: comparisonField },
    })

    if (data && data.policy_data) {
      const fetchedPolicy = data.policy_data
      await loadRiskNatures()

      if (String(referenceField).startsWith('reference_property_policy_')) {
        const referenceAgentCodeKeys = [
          'agent_code',
          'agency_code',
          'agent_marketing_code',
          'agent_registration_no',
          'agent_license_no',
          'agent_no',
          'agent_number',
        ]
        targetRecord.fetched_reference_agent_code =
          referenceAgentCodeKeys
            .map((key) => fetchedPolicy[key])
            .find((value) => value !== undefined && value !== null && String(value).trim()) || ''
      }

      // A property's risk type is the risk nature selected in the first
      // dropdown of its property_rates field.
      const firstRiskNatureId = (record) => {
        if (!record || typeof record !== 'object') return ''
        const propertyRateField = Object.entries(record).find(
          ([key, value]) =>
            /^nature_of_risk_/.test(key) &&
            !key.endsWith('_rate') &&
            value &&
            typeof value === 'object' &&
            !Array.isArray(value),
        )
        const propertyRateValue = propertyRateField?.[1]
        if (propertyRateValue && typeof propertyRateValue === 'object') {
          return propertyRateValue.risk_nature_id ?? ''
        }
        return propertyRateValue ?? ''
      }
      const copyPropertyRiskType = (sourceRecord, destinationRecord) => {
        if (!sourceRecord || !destinationRecord) return
        const riskNatureId = firstRiskNatureId(sourceRecord)
        if (riskNatureId === '' || riskNatureId === null || riskNatureId === undefined) return

        Object.keys(destinationRecord)
          .filter((key) => /^property_risk_type_/.test(key))
          .forEach((key) => {
            destinationRecord[key] = riskNatureId
          })
      }

      copyPropertyRiskType(fetchedPolicy, targetRecord)
      const fetchedProperties = Array.isArray(fetchedPolicy.properties)
        ? fetchedPolicy.properties
        : fetchedPolicy.properties && typeof fetchedPolicy.properties === 'object'
          ? Object.values(fetchedPolicy.properties)
          : []
      const targetProperties = Array.isArray(targetRecord.properties)
        ? targetRecord.properties
        : targetRecord.properties && typeof targetRecord.properties === 'object'
          ? Object.values(targetRecord.properties)
          : []
      // Property risk type is a policy-level field in some products. In that
      // case use the first fetched property's risk nature as its source.
      if (fetchedProperties.length) {
        copyPropertyRiskType(fetchedProperties[0], targetRecord)
      }
      fetchedProperties.forEach((sourceProperty, index) => {
        copyPropertyRiskType(sourceProperty, targetProperties[index])
      })

      const addressFields = [
        'province_id',
        'district_id',
        'local_level_id',
        'ward_no',
        'tole',
        'house_no',
      ]
      const isAddress = (value) =>
        value &&
        typeof value === 'object' &&
        addressFields.some((field) => Object.prototype.hasOwnProperty.call(value, field))
      const findAddress = (value) => {
        if (!value || typeof value !== 'object') return null
        if (isAddress(value)) return value
        for (const child of Object.values(value)) {
          const address = findAddress(child)
          if (address) return address
        }
        return null
      }
      const flatAddress = Object.fromEntries(
        addressFields
          .filter((field) => fetchedPolicy[field] !== undefined && fetchedPolicy[field] !== null)
          .map((field) => [field, fetchedPolicy[field]]),
      )
      const sourceAddress =
        findAddress(fetchedPolicy) || (Object.keys(flatAddress).length ? flatAddress : null)
      const addressField = [...productionFields.value, ...propertyFormFields.value].find(
        (field) => field.control === 'address' && field.value !== referenceField,
      )

      if (sourceAddress && addressField) {
        targetRecord[addressField.value] = { ...sourceAddress }
      } else if (sourceAddress && targetRecord.address !== undefined) {
        targetRecord.address = { ...sourceAddress }
      }

      // House owner name: dynamic keys differ per product, so match by key/label.
      const findOwner = (value) => {
        if (!value || typeof value !== 'object') return ''
        for (const [key, child] of Object.entries(value)) {
          if (/house_?owner/i.test(key) && typeof child === 'string' && child.trim()) return child
        }
        for (const child of Object.values(value)) {
          const found = findOwner(child)
          if (found) return found
        }
        return ''
      }
      const ownerName = findOwner(fetchedPolicy)
      const ownerField = [...productionFields.value, ...propertyFormFields.value].find(
        (field) => field.value !== referenceField && /house\s*owner/i.test(field.label || ''),
      )
      if (ownerName && ownerField) targetRecord[ownerField.value] = ownerName

      // Fetch other common dynamic fields
      const otherFields = [
        'owner_name',
        'floor_count',
        'rate_code',
        'risk_code',
        'construction_type',
        'building_usage',
        'sum_insured',
        'location',
        'occupancy',
        'year_of_construction',
        'number_of_floors',
        'building_area',
        'property_type',
        'risk_nature_id',
        'property_rate_id',
      ]

      otherFields.forEach((key) => {
        if (
          fetchedPolicy[key] !== undefined &&
          fetchedPolicy[key] !== null &&
          fetchedPolicy[key] !== ''
        ) {
          if (key !== referenceField && Object.prototype.hasOwnProperty.call(targetRecord, key)) {
            targetRecord[key] = fetchedPolicy[key]
          }
        }
      })

      toast.success('Policy details fetched successfully')
    }
  } catch (error) {
    console.error('Error fetching policy:', error)
    toast.error(error.response?.data?.message || 'Failed to fetch policy details')
  } finally {
    fetchingReferencePolicy.value = ''
  }
}

async function loadProductCalculationData(force = false) {
  if (!policy.department_id || !policy.product_id) return
  const key = `${policy.department_id}:${policy.product_id}`
  if (!force && loadedCalculationDataKey === key) return

  loadedCalculationDataKey = key
  await loadProductSummarySettings({
    department_id: policy.department_id,
    product_id: policy.product_id,
  })
  if (String(selectedProduct.value?.department_id) === '3') await loadMarineGoodsOptions()
  await loadProductScheduleSettings({ product_id: policy.product_id })
  await loadLatestPolicy(
    {
      department_id: policy.department_id,
      product_id: policy.product_id,
    },
    true,
    false,
  )
  calculatedReady.value = hasCalculationRows(riskPremium.value)
}

// Lifecycle
onMounted(async () => {
  const fixedLookupsLoad = loadFixedLookups(true)
  // Print only inside the policy list's hidden frame, never from a direct or restored URL.
  const isPrintFrame = props.embedded && route.query.auto_print === '1' && window.self !== window.top
  const referenceLoad = !props.embedded || [1, 2, 3, 5].includes(activeStep.value)
    ? loadPolicyReferenceOptions()
    : null
  // The print frame loads these in parallel to open the dialog sooner.
  if (!isPrintFrame) await referenceLoad

  hydrating.value = true
  const resolved = await applyProductFromCode()
  hydrating.value = false
  if (isPrintFrame && resolved && props.clientId) prefetchScheduleTemplateData(route.query.document_no)

  const policyScope = resolved
    ? { department_id: policy.department_id, product_id: policy.product_id }
    : {}

  const mainPolicyLoad = (async () => {
    try {
      if (activeStep.value === 3 && policy.product_id) {
        riskPremiumLoading.value = true
        await loadProductCalculationData()
      } else if (activeStep.value === 2 && policy.product_id) {
        await loadLatestPolicy(policyScope, false, false)
        await Promise.all([
          loadDynamicLookupOptions(),
          loadDepartmentSpecificLookups(policy.department_id),
          loadPolicyProductFormFields(policyScope),
        ])
      } else {
        await loadLatestPolicy(policyScope, false, false)
      }
      if (policy.department_id && policy.product_id) {
        await loadProductSummarySettings({
          department_id: policy.department_id,
          product_id: policy.product_id,
        })
      }
      if (activeStep.value === 4 && policy.department_id && policy.product_id) {
        await loadTemplates(policy.department_id, policy.product_id)
      }
      if (activeStep.value === 5 && policy.product_id) {
        const tasks = [syncScheduleTemplateData(true)]
        tasks.push(loadProductScheduleSettings({ product_id: policy.product_id }))
        await Promise.all(tasks)
      }
    } finally {
      riskPremiumLoading.value = false
    }
  })()

  const scheduleTemplateLoad = Promise.resolve()

  const rateScopeLoad = (async () => {
    if (!props.embedded && rateScope.department_id) {
      await loadDepartmentSpecificLookups(rateScope.department_id)
    }
    if (!props.embedded && rateScope.product_id) {
      const tasks = [
        loadProductFormFields(),
        loadProductScheduleSettings(),
        loadFormulaRules(),
      ]

      // Step 3 loads the saved policy snapshot and its calculation rows through
      // loadProductCalculationData(). Loading the configured master rows here
      // as well races that request and can briefly render a saved premium amount
      // as the percentage rate (for example, 33,600.00% before 0.62%).
      if (activeStep.value !== 3) tasks.push(loadRiskPremium())

      await Promise.all(tasks)
    }
  })()

  await Promise.all([mainPolicyLoad, scheduleTemplateLoad, rateScopeLoad, fixedLookupsLoad])
  if (isPrintFrame) {
    await referenceLoad
    // Switches to the schedule before the view renders, so step 1 never mounts or loads its lists.
    runAutoPrint()
  }
  initialLoading.value = false
  // Restored after loading so the step watcher fetches its data as on a click.
  if (!isPrintFrame && rememberedStep > 1 && activeStep.value === 1) goStep(rememberedStep)
})

// Policy list "Print": cover the form, load the schedule, then let the user pick which pages to print.
const autoPrinting = ref(false)
const printDialog = ref(false)
const printPages = ref([])
const PAGE_SEL = '[class*="w-[210mm]"]'
// Runs inside the policy list's hidden frame; only the teleported dialog stays visible.
const notifyPrintHost = (status, message) => window.parent.postMessage({ type: 'policy-print', status, message }, window.location.origin)
async function runAutoPrint() {
  autoPrinting.value = true
  document.body.classList.add('print-frame')
  // Wait for the actual requests instead of fixed delays; schedules also fetch names after mounting.
  const requests = trackRequests(api)
  goStep(5)
  await waitForSettled(() => activeStep.value === 5 && !scheduleLoading.value && !requests.pending(), { interval: 50, quiet: 150 })
  requests.stop()
  if (activeStep.value !== 5) {
    return notifyPrintHost('error', 'Schedule is not available for printing.')
  }
  await nextTick()
  if (document.fonts?.ready) await document.fonts.ready
  const root = document.querySelector('.schedule-print-root')
  // Schedule images/logos must be loaded before printing; a broken one must not block it.
  const images = [...(root?.querySelectorAll('img') || [])].map(img => img.decode().catch(() => {}))
  await Promise.race([Promise.all(images), new Promise(resolve => setTimeout(resolve, 5000))])
  const blocks = [...(root?.querySelectorAll('.space-y-2') || [])].filter(el => el.querySelector(PAGE_SEL))
  const top = blocks.filter(el => !blocks.some(other => other !== el && other.contains(el)))
  if (!top.length) {
    return notifyPrintHost('error', 'No schedule pages found to print.')
  }
  top.forEach(el => el.classList.add('print-block'))
  printPages.value = top.map((el, i) => {
    const heading = el.querySelector('h1,h2,h3,.schedule-title')?.textContent?.trim().replace(/\s+/g, ' ')
    return { el, label: `Page ${i + 1}${heading ? ` — ${heading.slice(0, 50)}` : ''}`, selected: true }
  })
  printDialog.value = true
  notifyPrintHost('ready')
}
// Thumbnail = a scaled clone of the schedule block.
function mountThumb(container, page) {
  if (!container || container.firstChild) return
  const source = page.el.querySelector(PAGE_SEL)
  if (!source) return
  const clone = source.cloneNode(true)
  clone.style.cssText = 'width:210mm;transform:scale(.2);transform-origin:top left;pointer-events:none;margin:0;box-shadow:none'
  container.appendChild(clone)
  container.style.height = `${Math.min(source.offsetHeight, 1123) * 0.2}px`
}
const previewIndex = ref(-1)
// Full-size, readable clone of one schedule page for the preview.
function mountFull(container, page) {
  if (!container || !page || container.firstChild) return
  const source = page.el.querySelector(PAGE_SEL)
  if (!source) return
  const clone = source.cloneNode(true)
  clone.style.cssText = 'width:210mm;margin:0;box-shadow:none;pointer-events:none;background:#fff'
  container.appendChild(clone)
}
function printSelectedPages() {
  const chosen = printPages.value.filter(p => p.selected)
  if (!chosen.length) return toast.error('Select at least one page to print.')
  printPages.value.forEach(p => p.el.classList.toggle('print-skip', !p.selected))
  document.body.classList.add('auto-print-mode')
  window.addEventListener('afterprint', () => document.body.classList.remove('auto-print-mode'), { once: true })
  window.print()
}
function closePrintDialog() {
  printDialog.value = false
  notifyPrintHost('close')
}
onActivated(async () => {
  // A lookup may have been edited while this policy tab was inactive.
  // Always obtain the current values before recalculating formulas/defaults.
  if (activeStep.value === 3 && policy.department_id && policy.product_id) {
    riskPremiumLoading.value = true
    // Re-read the policy and latest underwriting rules whenever this kept-
    // alive tab becomes active. The key guard is for normal loading only;
    // activation must be allowed to detect a newer formula version.
    try {
      await Promise.all([loadFixedLookups(true), loadProductCalculationData(true)])
      calculatedReady.value = hasCalculationRows(riskPremium.value)
    } finally {
      riskPremiumLoading.value = false
    }
  } else {
    await loadFixedLookups(true)
  }
  if (activeStep.value === 5) {
    await syncScheduleTemplateData(true)
  }
})
const tabsStore = useTabsStore()
const tabId = route.path
let policyBaseline = null
const policySnap = () => JSON.stringify(policy)

watch(hydrating, (v) => {
  if (!v) policyBaseline = policySnap()
})
watch(
  () => policySnap(),
  (snap) => {
    if (policyBaseline === null) return
    const dirty = !policyReadOnly.value && snap !== policyBaseline
    tabsStore.setDirty(tabId, dirty)
  },
)
tabsStore.registerSave(tabId, async () => {
  if (policyReadOnly.value) return false
  const ok = await savePolicy()
  if (ok === true) {
    policyBaseline = policySnap()
    tabsStore.setDirty(tabId, false)
  }
  return ok === true
})
</script>

<template>
  <form
    v-if="props.embedded"
    class="min-w-0 max-w-full space-y-3"
    @submit.prevent="handleSaveDetails"
  >
    <AppTeleport v-model="printDialog" title="Print Policy Schedule" size="lg" @close="closePrintDialog">
      <div class="mb-3 flex items-center justify-between text-sm">
        <span class="text-slate-500">Choose the pages to print.</span>
        <div class="flex gap-2">
          <AppButton size="sm" variant="ghost" @click="printPages.forEach(p => (p.selected = true))">Select all</AppButton>
          <AppButton size="sm" variant="ghost" @click="printPages.forEach(p => (p.selected = false))">Clear</AppButton>
        </div>
      </div>
      <div class="grid gap-3 sm:grid-cols-2">
        <label v-for="(p, i) in printPages" :key="i" class="flex cursor-pointer gap-3 rounded-lg border p-3 dark:border-slate-700" :class="p.selected ? 'border-sky-500 bg-sky-50/50 dark:bg-sky-950/20' : 'border-slate-200 opacity-70'">
          <input v-model="p.selected" type="checkbox" class="mt-1 h-4 w-4" />
          <div class="min-w-0 flex-1">
            <div class="mb-2 flex items-center justify-between gap-2">
              <p class="truncate text-sm font-medium">{{ p.label }}</p>
              <AppButton size="sm" variant="secondary" type="button" @click.prevent.stop="previewIndex = i">Preview</AppButton>
            </div>
            <div :ref="el => mountThumb(el, p)" class="w-[42mm] max-w-full overflow-hidden rounded border border-slate-200 bg-white"></div>
          </div>
        </label>
      </div>
      <AppTeleport :model-value="previewIndex >= 0" :title="printPages[previewIndex]?.label || 'Preview'" size="xl" @update:model-value="previewIndex = -1">
        <div class="overflow-auto rounded bg-slate-200 p-4 dark:bg-slate-950" style="max-height:70vh">
          <div :key="previewIndex" :ref="el => mountFull(el, printPages[previewIndex])" class="mx-auto w-fit"></div>
        </div>
        <template #footer>
          <AppButton variant="ghost" :disabled="previewIndex <= 0" @click="previewIndex--">Previous</AppButton>
          <AppButton variant="ghost" :disabled="previewIndex >= printPages.length - 1" @click="previewIndex++">Next</AppButton>
          <label class="mr-auto flex items-center gap-2 text-sm"><input v-if="printPages[previewIndex]" v-model="printPages[previewIndex].selected" type="checkbox" class="h-4 w-4" /> Include in print</label>
          <AppButton variant="primary" @click="previewIndex = -1">Close preview</AppButton>
        </template>
      </AppTeleport>
      <template #footer>
        <AppButton variant="ghost" @click="closePrintDialog">Cancel</AppButton>
        <AppButton variant="primary" :disabled="!printPages.some(p => p.selected)" @click="printSelectedPages">Print selected ({{ printPages.filter(p => p.selected).length }})</AppButton>
      </template>
    </AppTeleport>
    <div
      v-if="props.embedded"
      class="sticky top-[42px] z-40 mb-2 bg-white/95 backdrop-blur dark:bg-slate-950/95"
    >
      <KycStepper :steps="policySteps" :current-step="activeStep" @go="goStep" />
    </div>
    <p v-if="policy.credit_note_locked" class="rounded bg-amber-50 px-3 py-2 text-xs text-amber-700">Credit note generated — this policy is locked and view only.</p>
    <p v-else-if="policyExpired" class="rounded bg-amber-50 px-3 py-2 text-xs text-amber-700">Expired policy — it cannot be edited.</p>
    <p v-else-if="policy.is_approved" class="rounded bg-amber-50 px-3 py-2 text-xs text-amber-700">Approved policy — view only. Use the tabs above to open each section.</p>
    <!-- The Schedule tab only previews and downloads, so approved policies keep it usable. -->
    <fieldset :disabled="policyReadOnly" class="min-w-0 max-w-full space-y-3 border-0 p-0 m-0">

    <div v-if="viewLoading" class="flex min-h-64 items-center justify-center">
      <Loader2 class="h-7 w-7 animate-spin text-indigo-600" />
    </div>
    <template v-else>
      <PolicyCustomerStep
        :embedded="props.embedded"
        :active-step="activeStep"
        :policy="policy"
        :is-renewal="policy.policy_type === 'renewal_policy'"
        :is-property-insurance-product="isPropertyInsuranceProduct"
        :control-for="controlFor"
        :opts="opts"
        :agents="agents"
        :development-officers="devOfficers"
        :sub-development-officers="subDevOfficers"
        :banks="banks"
        :remote-options-loading="policyReferenceOptionsLoading"
        :client-name="policyContext.clientName"
        :client-code="props.clientCode"
        :client-id="policyContext.clientId"
        :client-selectable="true"
        :is-marine-insurance-class="isMarineInsuranceClass"
        :update-schedule4-policy-field="updateSchedule4PolicyField"
        @client-selected="handleClientSelected"
        @next="handleSaveAndNext"
      />

      <p
        v-if="(!props.embedded || activeStep === 2) && policy.policy_type === 'renewal_policy' && policy.sum_insured_depreciation_note"
        class="mb-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-700"
      >
        {{ policy.sum_insured_depreciation_note }}
      </p>

      <PolicyProductionStep
        v-if="!isFloatingPropertyProduct"
        ref="productionStepRef"
        :embedded="props.embedded"
        :active-step="activeStep"
        :production-title="productionTitle"
        :policy="policy"
        :loading="riskPremiumLoading"
        :main-grid-non-table-fields="mainGridNonTableFields"
        :main-grid-table-fields="mainGridTableFields"
        :policy-sections="policySections"
        :is-marine-insurance-class="isMarineInsuranceClass"
        :hide-house-no="isContractorsAllRiskEngineering || String(policy.product_id) === '137'"
        :product-code="getPolicyProductCode(selectedProduct)"
        :production-control-for="productionControlFor"
        :production-options-for="productionOptionsFor"
        :production-type-for="productionTypeFor"
        :production-value-for="productionValueFor"
        :production-model-value-for="productionModelValueFor"
        :is-property-insurance-product="isPropertyInsuranceProduct"
        :property-parent-fields="propertyParentFields"
        v-model:active-property-tab="activePropertyTab"
        :property-form-fields="propertyFormFields"
        :draft-options-for="draftOptionsFor"
        :draft-model-value-for="draftModelValueFor"
        :property-table-field-total="propertyTableFieldTotal"
        :table-field-row-value="tableFieldRowValue"
        :update-table-field-row-value="updateTableFieldRowValue"
        :table-field-row-extra-value="tableFieldRowExtraValue"
        :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
        :table-column-options-for="tableColumnOptionsFor"
        :table-has-marine-middle-column="tableHasMarineMiddleColumn"
        :ensure-table-field-value="ensureTableFieldValue"
        :add-table-field-row="addTableFieldRowForEditor"
        :remove-table-field-row="removeTableFieldRowForEditor"
        :sum-insured-column-for="sumInsuredColumnFor"
        :table-field-total-sum-insured="tableFieldTotalSumInsured"
        :sn-offset-for="snOffsetFor"
        :ensure-draft-table-field-value="ensureDraftTableFieldValue"
        :add-draft-table-field-row="addDraftTableFieldRow"
        :remove-draft-table-field-row="removeDraftTableFieldRow"
        :allow-add-row="false"
        :format-bold-labels="true"
        :saving="saving"
        @prev="prevStep"
        @next="handleSaveStep2AndNext"
        @save-and-calculate="recalculateAndSave"
        :evaluate-formulas="true"
        :build-global-context="buildGlobalContext"
        :build-resolved-global-rows="buildResolvedGlobalRows"
        :department-setting-values="supplementalFormulaValues"
        :fetch-policy-by-reference="fetchPolicyByReference"
        :fetching-reference-policy="isFetchingReferencePolicy"
        @fetch-reference-policy="fetchPolicyByReference"
      />

      <FloatingPropertyProductionForm
        v-else
        ref="productionStepRef"
        :embedded="props.embedded"
        :active-step="activeStep"
        :production-title="productionTitle"
        :policy="policy"
        :fields="productionFields"
        :policy-sections="floatingPropertySections"
        :is-marine-insurance-class="isMarineInsuranceClass"
        :active-property-tab="activePropertyTab"
        :production-control-for="productionControlFor"
        :production-options-for="productionOptionsFor"
        :production-type-for="productionTypeFor"
        :production-value-for="productionValueFor"
        :production-model-value-for="productionModelValueFor"
        :table-field-row-value="tableFieldRowValue"
        :update-table-field-row-value="updateTableFieldRowValue"
        :table-field-row-extra-value="tableFieldRowExtraValue"
        :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
        :table-column-options-for="tableColumnOptionsFor"
        :table-has-marine-middle-column="tableHasMarineMiddleColumn"
        :ensure-table-field-value="ensureTableFieldValue"
        :add-table-field-row="addTableFieldRow"
        :remove-table-field-row="removeTableFieldRow"
        :sum-insured-column-for="sumInsuredColumnFor"
        :table-field-total-sum-insured="tableFieldTotalSumInsured"
        :risk-premium="riskPremium"
        :numeric-field-options="numericFieldOptions"
        :numeric-field-sort-options="numericSortOptions"
        :policy-field-options="policyFieldOptions"
        :formula-heading-options="formulaHeadingOptions"
        :fixed-lookup-values="fixedLookupValues"
        :marine-goods-options="marineGoodsOptions"
        :saving="saving"
        :loading="riskPremiumLoading"
        :build-global-context="buildGlobalContext"
        :build-resolved-global-rows="buildResolvedGlobalRows"
        :fetch-policy-by-reference="fetchPolicyByReference"
        :fetching-reference-policy="isFetchingReferencePolicy"
        @prev="prevStep"
        @next="handleSaveStep2AndNext"
        @save-and-calculate="saveDetailsAndCalculate"
        @update:active-property-tab="activePropertyTab = $event"
        @fetch-reference-policy="fetchPolicyByReference"
      />

      <PolicyRiskPremiumStep
        v-if="!isFloatingPropertyProduct"
        ref="rateFormRef"
        :embedded="props.embedded"
        :active-step="activeStep"
        :policy="policy"
        :department-name="selectedProduct?.department?.name || ''"
        :product-name="selectedProduct?.product_name || ''"
        :is-motorcycle-product="isMotorcycleProduct"
        :is-travel-insurance-product="isTravelInsuranceProduct"
        :risk-premium-loading="riskPremiumLoading"
        :risk-premium="riskPremium"
        :class-fields="classFieldTargets"
        @goto-field="goToClassField"
        :numeric-field-options="numericFieldOptions"
        :numeric-field-sort-options="numericSortOptions"
        :policy-field-options="policyFieldOptions"
        :formula-heading-options="formulaHeadingOptions"
        :fixed-lookup-values="fixedLookupValues"
        :fixed-lookups-ready="fixedLookupsReady"
        :fixed-lookups-loading="fixedLookupsLoading"
        :fixed-lookups-error="fixedLookupsError"
        :marine-goods-options="marineGoodsOptions"
        :saving="saving"
        :product-schedule-settings="productScheduleSettings"
        :main-grid-non-table-fields="mainGridNonTableFields"
        @schedule-rows="parsedScheduleRows = $event"
        @calculation-rows="calculatedRiskRows = $event.filter((row) => !row.showif_hidden)"
        @prev="prevStep"
        @next="handleSaveStep2AndNext"
      />
      <section
        v-if="!props.embedded || activeStep === 4"
        class="rounded-lg border border-sky-200 bg-sky-50/30 p-3 dark:border-sky-900/50 dark:bg-sky-950/10"
      >
        <div
          class="mb-2 flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
            Warranties and Endorsement
          </p>
          <div class="flex w-full flex-wrap gap-2 sm:w-auto">
            <AppButton v-if="activeStep > 1" type="button" variant="secondary" @click="prevStep"
              >Back</AppButton
            >
            <AppButton type="button" @click="handleSaveWarrantiesAndNext">Next</AppButton>
          </div>
        </div>
        <WarrantiesManagement
          :department-id="policy.department_id"
          :product-id="policy.product_id"
          :warranties="warranties"
          :opts="templateOpts"
          :fields="productionFields"
          :policy="policy"
          :default-language="warrantiesDefaultLanguage"
        />
      </section>

      <PolicyScheduleStep
        v-if="props.embedded && activeStep === 5"
        :policy="policy"
        :policy-id="policyId"
        :product-code="props.productCode"
        :is-property-insurance-product="isPropertyInsuranceProduct"
        :is-floating-insurance-product="isFloatingPropertyProduct"
        :is-marine-insurance-class="isMarineInsuranceClass"
        :is-cattle-insurance-product="isCattleInsuranceProduct"
        :is-burglary-house-breaking-product="isBurglaryHouseBreakingProduct"
        :is-cash-in-transit-product="isCashInTransitProduct"
        :is-money-insurance-product="isMoneyInsuranceProduct"
        :is-health-micro-insurance-product="isHealthMicroInsuranceProduct"
        :is-household-micro-insurance-product="isHouseholdMicroInsuranceProduct"
        :is-property-micro-insurance-product="isPropertyMicroInsuranceProduct"
        :is-personal-accident-micro-insurance-product="isPersonalAccidentMicroInsuranceProduct"
        :is-personal-accident-product="isPersonalAccidentProduct"
        :is-group-personal-accident-product="isGroupPersonalAccidentProduct"
        :is-fidelity-guarantee-product="isFidelityGuaranteeProduct"
        :is-sport-insurance-product="isSportInsuranceProduct"
        :is-trekking-insurance-product="isTrekkingInsuranceProduct"
        :is-travel-insurance-product="isTravelInsuranceProduct"
        :is-professional-indemnity-product="isProfessionalIndemnityProduct"
        :is-bankers-blanket-indemnity-product="isBankersBlanketIndemnityProduct"
        :is-depositor-insurance-product="isDepositorInsuranceProduct"
        :is-public-liability-insurance-product="isPublicLiabilityInsuranceProduct"
        :is-product-liability-insurance-product="isProductLiabilityInsuranceProduct"
        :is-goat-insurance-product="isGoatInsuranceProduct"
        :is-horse-insurance-product="isHorseInsuranceProduct"
        :is-banana-insurance-product="isBananaInsuranceProduct"
        :is-cardamom-insurance-product="isCardamomInsuranceProduct"
        :is-fish-insurance-product="isFishInsuranceProduct"
        :is-fruits-insurance-product="isFruitsInsuranceProduct"
        :is-mango-farming-insurance-product="isMangoFarmingInsuranceProduct"
        :is-lentil-insurance-product="isLentilInsuranceProduct"
        :is-kiwi-farming-insurance-product="isKiwiFarmingInsuranceProduct"
        :is-ginger-farming-insurance-product="isGingerFarmingInsuranceProduct"
        :is-tea-insurance-product="isTeaInsuranceProduct"
        :is-sugarcane-insurance-product="isSugarcaneInsuranceProduct"
        :is-turmeric-farming-insurance-product="isTurmericFarmingInsuranceProduct"
        :is-lemon-farming-insurance-product="isLemonFarmingInsuranceProduct"
        :is-grassland-insurance-product="isGrasslandInsuranceProduct"
        :is-timur-farming-insurance-product="isTimurFarmingInsuranceProduct"
        :is-mentha-farming-insurance-product="isMenthaFarmingInsuranceProduct"
        :is-walnut-farming-insurance-product="isWalnutFarmingInsuranceProduct"
        :is-orange-farming-insurance-product="isOrangeFarmingInsuranceProduct"
        :is-junar-orange-farming-insurance-product="isJunarOrangeFarmingInsuranceProduct"
        :is-dragon-fruit-farming-insurance-product="isDragonFruitFarmingInsuranceProduct"
        :is-coffee-insurance-product="isCoffeeInsuranceProduct"
        :is-honey-bee-insurance-product="isHoneyBeeInsuranceProduct"
        :is-mushroom-insurance-product="isMushroomInsuranceProduct"
        :is-paddy-insurance-product="isPaddyInsuranceProduct"
        :is-pig-insurance-product="isPigInsuranceProduct"
        :is-potato-insurance-product="isPotatoInsuranceProduct"
        :is-poultry-insurance-product="isPoultryInsuranceProduct"
        :is-ostrich-insurance-product="isOstrichInsuranceProduct"
        :is-pheasant-kalij-insurance-product="isPheasantKalijInsuranceProduct"
        :is-vegetables-insurance-product="isVegetablesInsuranceProduct"
        :is-seed-production-insurance-product="isSeedProductionInsuranceProduct"
        :is-contractors-all-risk-product="isContractorsAllRiskProduct"
        :is-miscellaneous-all-risk-product="isMiscellaneousAllRiskProduct"
        :is-electronic-equipment-product="isElectronicEquipmentProduct"
        :is-machinery-loss-of-profit-product="isMachineryLossOfProfitProduct"
        :is-property-loss-of-profit-product="isPropertyLossOfProfitProduct"
        :is-machinery-insurance-product="isMachineryInsuranceProduct"
        :is-contractors-plant-machinery-product="isContractorsPlantMachineryProduct"
        :is-erection-all-risk-product="isErectionAllRiskProduct"
        :schedule-loading="scheduleLoading"
        :schedule-error="scheduleError"
        :downloading-schedule="downloadingSchedule"
        :schedule7-data="schedule7Data"
        :cattle-schedule-data="cattleScheduleData"
        :burglary-house-breaking-schedule-data="burglaryHouseBreakingScheduleData"
        :cash-in-transit-schedule-data="cashInTransitScheduleData"
        :money-insurance-schedule-data="moneyInsuranceScheduleData"
        :health-micro-insurance-schedule-data="healthMicroInsuranceScheduleData"
        :household-micro-insurance-schedule-data="householdMicroInsuranceScheduleData"
        :property-micro-insurance-schedule-data="propertyMicroInsuranceScheduleData"
        :personal-accident-micro-insurance-schedule-data="
          personalAccidentMicroInsuranceScheduleData
        "
        :personal-accident-schedule-data="personalAccidentScheduleData"
        :group-personal-accident-schedule-data="groupPersonalAccidentScheduleData"
        :fidelity-guarantee-schedule-data="fidelityGuaranteeScheduleData"
        :sport-insurance-schedule-data="sportInsuranceScheduleData"
        :trekking-insurance-schedule-data="trekkingInsuranceScheduleData"
        :travel-insurance-schedule-data="travelInsuranceScheduleData"
        :professional-indemnity-schedule-data="professionalIndemnityScheduleData"
        :bankers-blanket-indemnity-schedule-data="bankersBlanketIndemnityScheduleData"
        :depositor-insurance-schedule-data="depositorInsuranceScheduleData"
        :public-liability-schedule-data="publicLiabilityScheduleData"
        :product-liability-schedule-data="productLiabilityScheduleData"
        :goat-schedule-data="goatScheduleData"
        :horse-schedule-data="horseScheduleData"
        :banana-schedule-data="bananaScheduleData"
        :cardamom-schedule-data="cardamomScheduleData"
        :fish-schedule-data="fishScheduleData"
        :fruits-schedule-data="fruitsScheduleData"
        :mango-schedule-data="mangoScheduleData"
        :lentil-schedule-data="lentilScheduleData"
        :kiwi-schedule-data="kiwiScheduleData"
        :ginger-schedule-data="gingerScheduleData"
        :tea-schedule-data="teaScheduleData"
        :sugarcane-schedule-data="sugarcaneScheduleData"
        :turmeric-schedule-data="turmericScheduleData"
        :lemon-schedule-data="lemonScheduleData"
        :grassland-schedule-data="grasslandScheduleData"
        :timur-schedule-data="timurScheduleData"
        :mentha-schedule-data="menthaScheduleData"
        :walnut-schedule-data="walnutScheduleData"
        :orange-schedule-data="orangeScheduleData"
        :junar-orange-schedule-data="junarOrangeScheduleData"
        :dragon-fruit-schedule-data="dragonFruitScheduleData"
        :coffee-schedule-data="coffeeScheduleData"
        :honey-bee-schedule-data="honeyBeeScheduleData"
        :mushroom-schedule-data="mushroomScheduleData"
        :paddy-schedule-data="paddyScheduleData"
        :pig-schedule-data="pigScheduleData"
        :potato-schedule-data="potatoScheduleData"
        :poultry-schedule-data="poultryScheduleData"
        :ostrich-schedule-data="ostrichScheduleData"
        :pheasant-kalij-schedule-data="pheasantKalijScheduleData"
        :vegetables-schedule-data="vegetablesScheduleData"
        :seed-production-schedule-data="seedProductionScheduleData"
        :marine-schedule-data="marineScheduleData"
        :contractors-all-risk-schedule-data="contractorsAllRiskScheduleData"
        :miscellaneous-all-risk-schedule-data="miscellaneousAllRiskScheduleData"
        :electronic-equipment-schedule-data="electronicEquipmentScheduleData"
        :machinery-loss-of-profit-schedule-data="machineryLossOfProfitScheduleData"
        :property-loss-of-profit-schedule-data="propertyLossOfProfitScheduleData"
        :machinery-insurance-schedule-data="machineryInsuranceScheduleData"
        :contractors-plant-machinery-schedule-data="contractorsPlantMachineryScheduleData"
        :erection-all-risk-schedule-data="erectionAllRiskScheduleData"
        :motorcycle-schedule-data="motorcycleScheduleData"
        :schedule4-data="schedule4Data"
        :schedule6-rows="schedule6Rows"
        :schedule6-notes="schedule6Notes"
        :selected-product="selectedProduct"
        @prev="prevStep"
        @next="nextStep"
        :alternate-schedule-data="alternateScheduleData"
        :schedule-agent-do-codes="scheduleAgentDoCodes"
        @download="downloadSchedulePdf"
        @register-ref="registerScheduleRef"
      />

      <PolicySummary
        class="mt-3"
        :policy="policy"
        :risk-rows="isFloatingPropertyProduct ? floatingPropertySummaryRows : calculatedRiskRows"
        :summary-settings="summarySettings"
        :vat-setting="vatSetting"
        :is-travel-insurance-product="isTravelInsuranceProduct"
        :is-marine-insurance-class="isMarineInsuranceClass"
        :formula-options="formulaHeadingOptions"
        :field-definitions="productionFields"
        :totals-override="isFloatingPropertyProduct ? floatingPropertyTotals : null"
      />
      <FloatingPropertyPremiumSummary
        v-if="isFloatingPropertyProduct"
        class="mt-3"
        :policy="policy"
        :vat-setting="vatSetting"
        @totals="floatingPropertyTotals = $event"
      />

      <div
        v-if="props.embedded && activeStep === 1 && !policyReadOnly"
        class="fixed inset-x-3 bottom-3 z-40 flex gap-2 sm:inset-x-auto sm:bottom-6 sm:right-6"
      >
        <AppButton
          v-if="props.showExpiryNotice"
          type="button"
          variant="info"
          class="shadow-lg"
          @click="emit('open-expiry-notice')"
        >View Renewal Notice</AppButton>
        <AppButton
          type="button"
          variant="primary"
          :loading="saving"
          class="shadow-lg"
          @click="handleSaveDetails"
          >Save Details</AppButton
        >
      </div>
      <div v-if="props.embedded && activeStep === 2 && !policyReadOnly" class="fixed bottom-6 right-6 z-40 flex gap-2">
        <AppButton v-if="props.showExpiryNotice" type="button" variant="info" class="shadow-lg" @click="emit('open-expiry-notice')">View Renewal Notice</AppButton>
        <AppButton
          type="button"
          variant="primary"
          :loading="saving"
          class="shadow-lg"
          @click="saveClassInformation"
        >
          Save Details
        </AppButton>
      </div>
      <div v-if="props.embedded && activeStep === 3 && !policyReadOnly" class="fixed bottom-6 right-6 z-40 flex gap-2">
        <AppButton v-if="props.showExpiryNotice" type="button" variant="info" class="shadow-lg" @click="emit('open-expiry-notice')">View Renewal Notice</AppButton>
        <AppButton
          type="button"
          variant="primary"
          :loading="saving"
          class="shadow-lg"
          @click="recalculateAndSave"
        >
          Save Details & Calculate
        </AppButton>
      </div>
      <div v-if="props.embedded && activeStep === 4 && !policyReadOnly" class="fixed bottom-6 right-6 z-40 flex gap-2">
        <AppButton v-if="props.showExpiryNotice" type="button" variant="info" class="shadow-lg" @click="emit('open-expiry-notice')">View Renewal Notice</AppButton>
        <AppButton
          type="button"
          variant="primary"
          :loading="saving"
          class="shadow-lg"
          @click="() => saveWarranties([])"
          >Save Details</AppButton
        >
      </div>
      <div v-if="props.embedded && activeStep === 5 && props.showExpiryNotice && !policyReadOnly" class="fixed bottom-6 right-6 z-40">
        <AppButton type="button" variant="info" class="shadow-lg" @click="emit('open-expiry-notice')">View Renewal Notice</AppButton>
      </div>
    </template>
    </fieldset>
  </form>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Noto+Sans+Devanagari:wdth,wght@62.5..100,100..900&display=swap');
</style>
