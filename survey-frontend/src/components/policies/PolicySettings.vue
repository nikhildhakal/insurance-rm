<script setup>
import { computed, onActivated, onMounted, onUnmounted, reactive, ref, watch, nextTick, unref } from 'vue'
import { Loader2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import CurrencyExchangeFields from '@/components/kyc/atoms/CurrencyExchangeFields.vue'
import FormulaDefaultInput from '@/components/policies/FormulaDefaultInput.vue'
import api from '@/lib/axios'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { usePolicyFormBuilder } from '@/composables/usePolicyFormBuilder'
import { usePolicyRiskRates } from '@/composables/usePolicyRiskRates'
import { usePolicyFormulaBuilder } from '@/composables/usePolicyFormulaBuilder'
import { usePolicyScheduleSettings } from '@/composables/usePolicyScheduleSettings'
import { usePolicyTemplates } from '@/composables/usePolicyTemplates'
import { getPolicyDefaultFieldsForProduct } from '@/components/policies/data/policyProductionFields'
import CalculationForm from '@/components/policies/CalculationForm.vue'
import PolicyPremiumSummarySettings from '@/components/policies/PolicyPremiumSummarySettings.vue'
import PolicyAgeGroupRateSettings from '@/components/policies/PolicyAgeGroupRateSettings.vue'
import PolicyFormFieldsEditor from '@/components/policies/PolicyFormFieldsEditor.vue'
import Schedule4PolicyFieldsEditor from '@/components/policies/Schedule4PolicyFieldsEditor.vue'
import Schedule6NotesEditor from '@/components/policies/Schedule6NotesEditor.vue'
import { schedule4PolicyFields } from '@/components/policies/data/schedule4PolicyFields'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import TechnicianFields from '@/components/kyc/atoms/TechnicianFields.vue'
import FormulaBuilder from './FormulaBuilder.vue'
import TravelBenefitRateTable from './TravelBenefitRateTable.vue'
import WarrantiesSetting from '@/components/policies/WarrantiesSetting.vue'
import { useFormulaValidation } from '@/composables/useFormulaValidation'
import {
  policyEffectiveFormulaOptions,
  policyEffectiveFormulaValues,
} from '@/lib/policyEffectiveDuration'
import { lookupLanguagesFor, lookupValueForLanguage } from '@/composables/useLookupAutocomplete'
import { useFixedLookups } from '@/composables/useFixedLookups'
import {
  readonlyOptions,
  fieldTypeOptions,
  currencyExchangeCurrencyKey,
  currencyExchangeRateKey,
  normalizeCurrencyExchangeValue,
  normalizePropertyRateValue,
  normalizeTechnicianValue,
  isCustomProductField,
  normalizeBuilderField,
  tableRowCountKey,
  isRemarksTableColumn,
  normalizeRemarksTableRows,
  removeTableRowPreservingRemarks,
} from '@/lib/policyUtils'

const props = defineProps({
  embedded: { type: Boolean, default: false },
})
import PolicyTableFieldEditor from '@/components/policies/PolicyTableFieldEditor.vue'
import PolicyItemListSettings from '@/components/policies/PolicyItemListSettings.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'
import InstallmentScheduleBuilder from '@/components/policies/InstallmentScheduleBuilder.vue'
import { usePolicyTableFields } from '@/composables/usePolicyTableFields'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const showHelp = ref(false)
function howItWorks() {
  showHelp.value = true
}
const tableSectionRef = ref(null)
const sectionModalOpen = ref(false)
const editingSectionValue = ref('')
const showSectionFieldPicker = ref(false)
const sectionDraft = reactive({ name: '', fields: [], sort_order: 1 })
const policySections = computed(() =>
  productFormFields.value
    .filter((field) => field.control === 'section')
    .slice()
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
)
const availableSectionFields = computed(() =>
  productFormFields.value
    .filter((field) => field.control !== 'section' && !field.hidden)
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
)
function editSection(section) {
  commitSectionDraft()
  editingSectionValue.value = section.value
  sectionDraft.name = section.label || ''
  sectionDraft.fields = [...(section.section_fields || [])]
  sectionDraft.sort_order = Number(section.sort_order || 1)
  showSectionFieldPicker.value = false
  sectionModalOpen.value = true
}
function commitSectionDraft() {
  if (!editingSectionValue.value) return
  const existing = productFormFields.value.find(
    (field) => field.value === editingSectionValue.value,
  )
  if (!existing) return
  existing.label = sectionDraft.name
  existing.section_fields = [...sectionDraft.fields]
  existing.sort_order = Number(sectionDraft.sort_order) || 1
}
function openSectionModal() {
  const firstSection = policySections.value[0]
  if (firstSection) return editSection(firstSection)
  editingSectionValue.value = ''
  sectionDraft.name = ''
  sectionDraft.fields = []
  sectionDraft.sort_order = policySections.value.length + 1
  showSectionFieldPicker.value = false
  sectionModalOpen.value = true
}
function startNewSection() {
  commitSectionDraft()
  editingSectionValue.value = ''
  sectionDraft.name = ''
  sectionDraft.fields = []
  sectionDraft.sort_order = policySections.value.length + 1
  showSectionFieldPicker.value = false
}
function toggleSectionField(field, selected) {
  if (selected) {
    sectionDraft.fields = [...new Set([...sectionDraft.fields, field.value])]
    productFormFields.value.forEach((section) => {
      if (section.control === 'section' && section.value !== editingSectionValue.value) {
        section.section_fields = (section.section_fields || []).filter(
          (value) => value !== field.value,
        )
      }
    })
  } else {
    sectionDraft.fields = sectionDraft.fields.filter((value) => value !== field.value)
  }
}
async function deleteSection() {
  if (!editingSectionValue.value) return
  if (!window.confirm(`Delete section "${sectionDraft.name}"?`)) return
  productFormFields.value = productFormFields.value.filter(
    (field) => field.value !== editingSectionValue.value,
  )
  editingSectionValue.value = ''
  sectionDraft.name = ''
  sectionDraft.fields = []
  sectionDraft.sort_order = policySections.value.length + 1
  await saveProductFormFieldsWithDefaults()
}
async function saveSection() {
  const name = sectionDraft.name.trim()
  if (!name) return toast.error('Enter a section name.')
  if (!sectionDraft.fields.length) return toast.error('Select at least one field.')
  const sortOrder = Number(sectionDraft.sort_order) || 1
  productFormFields.value.forEach((section) => {
    if (section.control === 'section' && section.value !== editingSectionValue.value) {
      section.section_fields = (section.section_fields || []).filter(
        (value) => !sectionDraft.fields.includes(value),
      )
    }
  })
  if (editingSectionValue.value) {
    const existing = productFormFields.value.find(
      (field) => field.value === editingSectionValue.value,
    )
    if (existing) {
      existing.label = name
      existing.section_fields = [...sectionDraft.fields]
      existing.sort_order = sortOrder
    }
  } else {
    productFormFields.value.push({
      value: `section_${Date.now()}`,
      label: name,
      control: 'section',
      section_fields: [...sectionDraft.fields],
      sort_order: sortOrder,
    })
  }
  sectionModalOpen.value = false
  await saveProductFormFieldsWithDefaults()
}

const previewRecord = reactive({})
function sumInsuredColumnFor(field) {
  return (field.columns || []).find(
    (c) =>
      !isRemarksTableColumn(c) &&
      /sum[_\s]?insured|sum[_\s]?assured/i.test(c.value || c.label || ''),
  )
}

function tableFieldTotalSumInsured(field) {
  const column = sumInsuredColumnFor(field)
  if (!column) return 0
  return tableColumnTotal(previewRecord, field, column)
}
function syncDefaultRowsIntoFields() {
  tableFormFields.value.forEach((field) => {
    field.default_rows = ensureTableFieldValue(previewRecord, field)
  })
}
function marineCurrencyReferencesAreValid() {
  if (!isMarineInsuranceClass.value) return true

  for (const field of nonTableFormFields.value) {
    if (field.control !== 'exchange_rate') continue
    const value = String(field.defaultValue || '').trim()
    const allowedReferences = new Set(
      currencyFieldReferenceOptions(field).map((option) => `@${option.value}`),
    )
    if (allowedReferences.has(value)) continue
    toast.error(`${field.label || 'Exchange Rate'} must reference one Currency field.`)
    return false
  }

  for (const tableField of tableFormFields.value) {
    for (const column of tableField.columns || []) {
      const inputs = [
        column,
        ...(column.extraFields || (column.extraField ? [column.extraField] : [])),
      ]
      for (const input of inputs) {
        if (input.control === 'exchange_rate') {
          const value = String(input.defaultValue || '').trim()
          const allowedReferences = new Set(
            tableFormulaFieldOptions(tableField, input).map((option) => `@${option.value}`),
          )
          if (allowedReferences.has(value)) continue
          toast.error(`${input.label || 'Exchange Rate'} must reference one Currency field.`)
          return false
        }
        if (input.control !== 'input' || input.type === 'number' || input.numeric) continue
        const value = String(input.defaultValue || '').trim()
        if (!value.includes('@')) continue
        const allowedReferences = new Set(
          tableFormulaFieldOptions(tableField, input).map((option) => `@${option.value}`),
        )
        if (allowedReferences.has(value)) continue
        toast.error(
          `${input.label || input.value || 'Marine table field'} must use one direct currency reference, for example @currency_1788335898254.`,
        )
        return false
      }
    }
  }
  return true
}

async function saveProductFormFieldsWithDefaults() {
  if (!marineCurrencyReferencesAreValid()) return
  syncDefaultRowsIntoFields()
  await saveProductFormFields()
}

function addPreviewRow(target, field) {
  const rows = ensureTableFieldValue(target, field)
  const emptyRow = Object.fromEntries((field.columns || []).map((c) => [c.value || c.label, '']))
  rows.push(emptyRow)
  rows[rows.length - 1] = recalcTableFormulaColumns(
    field,
    emptyRow,
    rows,
    null,
    buildGlobalContext(target),
    target,
  )
  target[field.value] = rows
}
function removePreviewRow(target, field, rowIndex) {
  const rows = ensureTableFieldValue(target, field)
  target[field.value] = removeTableRowPreservingRemarks(field, rows, rowIndex)
}

const UI_STATE_KEY = 'policyUiState'
const savedUiState = JSON.parse(localStorage.getItem(UI_STATE_KEY) || '{}')
const lookupFormulaRules = computed(() =>
  formulaRules.value.filter((r) => r.rule_type === 'lookup'),
)
function addLookupFormulaRule(payload) {
  formulaRules.value = [
    ...formulaRules.value,
    {
      field_key: `goods_rate_${Date.now()}`,
      particular: payload.particular,
      input_key: '__manual__',
      rule_type: 'lookup',
      sort_order: formulaRules.value.length + 1,
      formula_config: {
        match_field: payload.match_field,
        column_field: payload.column_field,
        column_map: payload.column_map,
        rows: payload.rows || [],
      },
    },
  ]
  saveFormulaRules('Lookup formula added')
}
function optionsForFieldGivenPrefix(fieldValue, prefixCombo) {
  const target = nonTableFormFields.value.find((f) => f.value === fieldValue)
  if (!target) return []
  if (target.optionsSource?.fields?.length) {
    const key = target.optionsSource.fields
      .map((depField) => prefixCombo.find((c) => c.field === depField)?.value ?? '')
      .join('||')
    return (target.optionsSource.map?.[key] || []).map((opt) => ({
      field: fieldValue,
      value: opt.value,
      label: opt.label || opt.value,
    }))
  }
  return getFieldOptions(fieldValue).map((opt) => ({ field: fieldValue, ...opt }))
}

function sortFieldsByDependency(fieldValues) {
  const sorted = []
  const visit = (fv, seen = new Set()) => {
    if (sorted.includes(fv) || seen.has(fv)) return
    seen.add(fv)
    const target = nonTableFormFields.value.find((f) => f.value === fv)
    ;(target?.optionsSource?.fields || []).forEach((dep) => {
      if (fieldValues.includes(dep)) visit(dep, seen)
    })
    sorted.push(fv)
  }
  fieldValues.forEach((fv) => visit(fv))
  return sorted
}

function fieldCombinations(fieldValues) {
  if (!fieldValues.length) return []
  const ordered = sortFieldsByDependency(fieldValues)
  return ordered.reduce((acc, fieldValue) => {
    if (!acc.length) return optionsForFieldGivenPrefix(fieldValue, []).map((opt) => [opt])
    return acc.flatMap((combo) =>
      optionsForFieldGivenPrefix(fieldValue, combo).map((opt) => [...combo, opt]),
    )
  }, [])
}
function getFieldOptions(fieldValue, fields = nonTableFormFields.value) {
  const target = fields.find((field) => field.value === fieldValue)
  if (!target) return []
  return (target.options || []).map((opt) => ({
    value: typeof opt === 'string' ? opt : opt.value,
    label: typeof opt === 'string' ? opt : (opt.label ?? opt.value),
  }))
}

function tableColumnVisibilityFields(tableField, column) {
  return [
    ...nonTableFormFields.value,
    ...(tableField.columns || []).filter(
      (candidate) => candidate !== column && candidate.control !== 'age',
    ),
  ]
}

function tableColumnVisibilityOptions(tableField, column) {
  const siblingColumns = new Set(
    (tableField.columns || [])
      .filter((candidate) => candidate !== column)
      .map((candidate) => candidate.value),
  )

  return tableColumnVisibilityFields(tableField, column).map((candidate) => ({
    value: candidate.value,
    label: siblingColumns.has(candidate.value)
      ? `${tableField.label || 'Table'}: ${candidate.label}`
      : candidate.label,
  }))
}

function visibilityComparisonLabel(fields, fieldValue) {
  return fields.find((field) => field.value === fieldValue)?.control === 'checkbox'
    ? 'Contains value'
    : 'Equals value'
}
function patchLookupConfig(rule, config) {
  formulaRules.value = formulaRules.value.map((r) =>
    r === rule ? { ...r, formula_config: config } : r,
  )
}
function renameLookupRule(rule, value) {
  formulaRules.value = formulaRules.value.map((r) => (r === rule ? { ...r, particular: value } : r))
}
function removeLookupRule(rule) {
  formulaRules.value = formulaRules.value.filter((r) => r !== rule)
  saveFormulaRules('Lookup formula removed')
}
const activeTab = ref(savedUiState.activeTab || 'product-form')
const rateScope = reactive({
  department_id: savedUiState.department_id || '',
  product_id: savedUiState.product_id || '',
})
const sectionClass =
  'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

const { products, templates, loadProducts, loadTemplates, loadAgents, loadDevOfficers } =
  usePolicyLookups()

// Per-tab save state for button loading indicator
const tabSaveState = reactive({
  'product-form': { status: 'idle' },
  schedule: { status: 'idle' },
  risk: { status: 'idle' },
  formula: { status: 'idle' },
  templates: { status: 'idle' },
})
function setSaveState(tab, status) {
  tabSaveState[tab].status = status
}
const saveErrorMessage = (error, fallback) =>
  error.response?.data?.message ||
  error.response?.data?.errors?.[Object.keys(error.response?.data?.errors || {})[0]]?.[0] ||
  fallback

const selectedRateProduct = computed(() =>
  products.value.find((product) => String(product.id) === String(rateScope.product_id)),
)
const isMotorDepartment = computed(() =>
  String(selectedRateProduct.value?.department_code || '')
    .toLowerCase()
    .includes('motor'),
)

// The Class Schedule Settings tab is hidden for now; its code stays for when it comes back.
const showScheduleTab = false

function ensureActiveTabIsAvailable() {
  if (activeTab.value === 'schedule' && !(showScheduleTab && isMotorDepartment.value)) {
    activeTab.value = 'product-form'
  }
}

const isPropertyInsuranceProduct = computed(() => {
  const departmentName = String(selectedRateProduct.value?.department?.name || '')
    .trim()
    .toLowerCase()
  return (
    String(selectedRateProduct.value?.department_id) === '2' ||
    departmentName === 'property insurance'
  )
})

const isMarineInsuranceClass = computed(() => {
  const product = selectedRateProduct.value
  const departmentName = (product?.department?.name || '').toLowerCase()
  const productName = (product?.product_name || '').toLowerCase()
  return departmentName.includes('marine') && productName.includes('marine')
})
const siteSettingsStore = useSiteSettingsStore()
// Warranty templates open in the department's default schedule language (Company Settings).
const defaultTemplateLanguage = computed(() => siteSettingsStore.scheduleLanguageFor({
  id: selectedRateProduct.value?.department_id ?? selectedRateProduct.value?.department?.id,
  name: selectedRateProduct.value?.department?.name,
}))
const isTravelInsuranceProduct = computed(() => {
  const product = selectedRateProduct.value
  const normalize = (value) => String(value ?? '').trim().toLowerCase()
  const identifiers = [product?.product_code, product?.code, product?.slug, product?.product_slug].map(normalize)
  const names = [product?.product_name, product?.name].map(normalize)
  // Match by class name/slug only, so it works under any department.
  return identifiers.some((value) => /(^|-)travel-insurance-policy$/.test(value)) || names.some((value) => /^travel insurance( policy)?$/.test(value))
})
const marineOnlyFieldTypes = new Set(['currency', 'exchange_rate'])
const availableFieldTypeOptions = computed(() =>
  isMarineInsuranceClass.value
    ? fieldTypeOptions
    : fieldTypeOptions.filter((option) => !marineOnlyFieldTypes.has(option.value)),
)
const tableColumnFieldTypeOptions = computed(() => [
  ...availableFieldTypeOptions.value.filter(
    (option) => !['table', 'technician', 'vehicle_registration'].includes(option.value),
  ),
  ...(!isMarineInsuranceClass.value ? [{ value: 'remarks', label: 'Remarks' }] : []),
])

function updateTableColumnType(tableField, column, value) {
  if (value === 'remarks') {
    const columns = (tableField.columns || []).map((item) =>
      item === column ? { ...item, control: 'remarks', type: 'textarea', numeric: false } : item,
    )
    previewRecord[tableField.value] = normalizeRemarksTableRows(
      { ...tableField, columns },
      ensureTableFieldValue(previewRecord, tableField),
    )
  }
  setTableColumnType(tableField, column, value)
}

const isContractorsAllRiskEngineering = computed(() => {
  const product = selectedRateProduct.value
  const department = String(product?.department?.name || '').toLowerCase()
  const productName = String(product?.product_name || '').toLowerCase()
  return (
    department.includes('engineering') &&
    productName.includes('contractors all risk insurance policy')
  )
})

const departmentLookupSettings = ref([])
const { fixedLookupValues, fixedLookupOptions, loadFixedLookups } = useFixedLookups()
const departmentSettingValues = computed(() =>
  Object.fromEntries(
    departmentLookupSettings.value.map((setting) => [
      `settings_${setting.key}`,
      Number(setting.value),
    ]),
  ),
)
const calculationScalarValues = computed(() => ({
  ...departmentSettingValues.value,
  ...fixedLookupValues.value,
}))
const previewFormulaValues = computed(() => ({
  ...previewRecord,
  ...policyEffectiveFormulaValues(previewRecord),
  ...departmentSettingValues.value,
  ...fixedLookupValues.value,
}))

const {
  recalcTableFormulaColumns,
  ensureTableFieldValue,
  tableFieldRowValue,
  updateTableFieldRowValue,
  tableFieldRowExtraValue,
  updateTableFieldRowExtraValue,
  tableHasMarineMiddleColumn,
  tableColumnOptionsFor,
  buildGlobalContext,
  buildResolvedGlobalRows,
  tableColumnTotal,
} = usePolicyTableFields(
  isMarineInsuranceClass,
  true,
  computed(() => tableFormFields.value),
  previewFormulaValues,
)

function recalculatePreviewTables() {
  tableFormFields.value.forEach((field) => {
    const currentRows = ensureTableFieldValue(previewRecord, field)
    const rows = currentRows.map((row) => ({ ...row }))
    const globalContext = buildGlobalContext(previewRecord)
    previewRecord[field.value] = rows.map((row) =>
      recalcTableFormulaColumns(field, row, rows, null, globalContext, previewRecord),
    )
  })
}

watch([departmentSettingValues, fixedLookupValues], recalculatePreviewTables, { deep: true })

const isPropertyInsuranceClass = computed(() => {
  const product = selectedRateProduct.value
  const departmentName = (product?.department?.name || '').toLowerCase()
  const productName = (product?.product_name || '').toLowerCase()
  return departmentName.includes('property') && productName.includes('property')
})

// const { ensureTableFieldValue } = usePolicyTableFields(isMarineInsuranceClass)

// Show table default-values preview for all non-marine products (including Property)
const showTableValuesPreview = computed(() => !isMarineInsuranceClass.value)

const departmentOptions = computed(() => {
  const seen = new Set()
  return products.value
    .filter((product) => {
      if (seen.has(product.department_id)) return false
      seen.add(product.department_id)
      return true
    })
    .map((product) => ({
      value: product.department_id,
      label: product.department?.name || product.department_name,
    }))
})
// Own department's classes by default; searching also offers other departments' (listed after).
const classSearch = ref('')
const rateProductOptions = computed(() => {
  const isOwn = (p) => String(p.department_id) === String(rateScope.department_id)
  const toOptions = (list) =>
    list
      .map((p) => ({ value: p.id, label: p.product_name }))
      .sort((a, b) => String(a.label).localeCompare(String(b.label)))
  const own = toOptions(products.value.filter(isOwn))
  if (rateScope.department_id && !classSearch.value) return own
  return [...own, ...toOptions(products.value.filter((p) => !isOwn(p)))]
})
function selectRateProduct(productId) {
  classSearch.value = ''
  const product = products.value.find((p) => String(p.id) === String(productId))
  // Department first, so its watcher runs before the product watcher.
  if (product) rateScope.department_id = String(product.department_id)
  rateScope.product_id = productId
}
const numericFieldDefinitions = computed(() => {
  const sourceFields = productFormFields.value.length
    ? productFormFields.value
    : getPolicyDefaultFieldsForProduct(selectedRateProduct.value, [])

  return [
    { value: 'policy_period_days', label: 'Policy Period Days', sort_order: -2 },
    { value: 'calculation_type', label: 'Calculation Type', sort_order: -1 },
    ...sourceFields
      .flatMap((field) => {
        if (field.control === 'table') {
          return (field.columns || [])
            .filter((column) => column.numeric && !column.hidden)
            .map((column) => ({
              value: column.value,
              label: column.label,
              sort_order: Number(column.sort_order || field.sort_order || 0),
            }))
        }

        if (field.numeric && !field.hidden) {
          return [
            {
              value: field.value,
              label: field.label,
              sort_order: Number(field.sort_order || 0),
            },
          ]
        }

        return []
      })
      .sort((a, b) => a.sort_order - b.sort_order),
  ]
})
const numericFieldOptions = computed(() =>
  numericFieldDefinitions.value.map((field) => ({
    value: field.value,
    label: field.label,
  })),
)

const travelPlanOptions = computed(() => {
  const field = policyFieldOptions.value.find((item) => String(item.label || '').toLowerCase() === 'plan')
  return (field?.options || []).map((item) => typeof item === 'string' ? { value: item, label: item } : item)
})
const numericSortOptions = computed(() =>
  numericFieldDefinitions.value.map((field) => ({
    value: field.sort_order,
    label: String(field.sort_order),
  })),
)

const marineGoodsOptions = ref([])
const lookupTypes = ref([])
const lookupPickerKey = ref(null)
const atText = reactive({})

async function loadLookupTypes() {
  if (lookupTypes.value.length) return
  try {
    const { data } = await api.get('/api/admin/lookup-types')
    lookupTypes.value = (data.data || data)
      .filter((t) => (t.value_type || 'select') === 'select')
      .map((t) => ({
      id: t.id,
      label: t.label,
      code: t.code,
      use_nepali: Boolean(t.use_nepali),
      }))
  } catch {
    lookupTypes.value = []
  }
}

async function loadDepartmentLookupSettings(departmentId = rateScope.department_id) {
  const requestedDepartmentId = String(departmentId || '')
  if (!requestedDepartmentId) {
    departmentLookupSettings.value = []
    return
  }

  try {
    const { data } = await api.get('/api/policy/department-lookup-settings', {
      params: { department_id: requestedDepartmentId },
    })
    if (String(rateScope.department_id || '') !== requestedDepartmentId) return
    departmentLookupSettings.value = data || []
  } catch (error) {
    if (String(rateScope.department_id || '') !== requestedDepartmentId) return
    departmentLookupSettings.value = []
    toast.error(error.response?.data?.message || 'Could not load department settings.')
  }
}
function lookupMatches(key) {
  const q = (atText[key] || '').slice(1).trim().toLowerCase()
  return lookupTypes.value.filter((t) => t.label.toLowerCase().includes(q))
}
function onOptionsInput(field, text) {
  if (text.startsWith('@') && !/^@goods\b/i.test(text)) {
    atText[field.ui_key] = text
    lookupPickerKey.value = field.ui_key
    loadLookupTypes()
    return
  }
  delete atText[field.ui_key]
  lookupPickerKey.value = null
  patchFieldOptions(field, text)
}
const lookupLanguageLabel = (language) =>
  ({ en: 'English', np: 'Nepali', both: 'English (Nepali)' })[language] || 'English'

const lookupOptionsFor = (rows, language) =>
  (Array.isArray(rows) ? rows : [])
    .map((value) => lookupValueForLanguage(value, language))
    .filter(Boolean)
    .map((value) => ({ value, label: value }))

async function pickLookup(field, t, language = 'en') {
  delete atText[field.ui_key]
  lookupPickerKey.value = null
  try {
    const { data } = await api.get(`/api/lookups/${t.code}`)
    const rows = data.data || data
    patchProductField(field, {
      options: lookupOptionsFor(rows, language),
      lookup_type_id: t.id,
      lookup_type_label: t.label,
      lookup_language: language,
    })
  } catch {
    toast.error('Could not load lookup values.')
  }
}
function onColumnOptionsInput(tableField, column, text) {
  if (text.startsWith('@') && !/^@goods\b/i.test(text)) {
    atText[column.ui_key] = text
    lookupPickerKey.value = column.ui_key
    loadLookupTypes()
    return
  }
  delete atText[column.ui_key]
  lookupPickerKey.value = null
  patchTableColumnOptions(tableField, column, text)
}
async function pickColumnLookup(tableField, column, t, language = 'en') {
  delete atText[column.ui_key]
  lookupPickerKey.value = null
  try {
    const { data } = await api.get(`/api/lookups/${t.code}`)
    const rows = data.data || data
    patchTableColumn(tableField, column, {
      options: lookupOptionsFor(rows, language),
      lookup_type_id: t.id,
      lookup_type_label: t.label,
      lookup_language: language,
    })
  } catch {
    toast.error('Could not load lookup values.')
  }
}
function clearLookup(field) {
  patchProductField(field, {
    lookup_type_id: null,
    lookup_type_label: null,
    lookup_language: null,
  })
}
function clearColumnLookup(tableField, column) {
  patchTableColumn(tableField, column, {
    lookup_type_id: null,
    lookup_type_label: null,
    lookup_language: null,
  })
}
const tableCardRefs = ref([])

// Composables
const {
  productFormFields,
  nonTableFormFields,
  tableFormFields,
  activeBuilderFields,
  filteredMultiViewFields,
  filteredPropertyParentFields,
  filteredSumInsuredLimitFields,
  multiViewModalOpen,
  propertyParentModalOpen,
  propertyParentSearch,
  sumInsuredLimitModalOpen,
  sumInsuredLimitSearch,
  multiViewSearch,
  removeAllFieldsConfirmOpen,
  fieldTypeValue,
  setFieldType,
  patchProductField,
  toggleFieldExtra,
  patchFieldExtra,
  updateProductFieldLabel,
  updateProductFieldKey,
  patchFieldOptions,
  addTableColumnField,
  patchTableColumn,
  updateTableColumnLabel,
  updateTableColumnKey,
  setTableColumnType,
  extraFieldTypeValue,
  setColumnExtraFieldTypeAtIndex,
  updateColumnExtraFieldLabelAtIndex,
  updateColumnExtraFieldKeyAtIndex,
  addColumnExtraField,
  removeColumnExtraField,
  patchColumnExtraField,
  patchTableColumnOptions,
  removeTableColumnField,
  toggleMultiViewField,
  togglePropertyParentField,
  togglePropertyRepeatCountField,
  selectSumInsuredLimitField,
  addProductField,
  addTableField,
  removeTableField,
  removeProductField,
  hideProductField,
  confirmRemoveAllProductFields,
  resetProductFields,
  saveProductFormFields,
  saveMultiViewFields,
  savePropertyParentFields,
  saveSumInsuredLimitField,
  confirmResetDepartmentDefaults,
  toggleColumnWidthMode,
  setColumnWidth,
  toggleNepaliColumnLabelMode,
  toggleItemList,
  patchItemList,
  addItemListColumn,
  removeItemListColumn,
  patchItemListColumn,
  updateItemListColumnKey,
  setItemListColumnType,
  patchItemListColumnOptions,
} = usePolicyFormBuilder(
  rateScope,
  selectedRateProduct,
  marineGoodsOptions,
  tabSaveState,
  tableSectionRef,
  tableCardRefs,
)

const itemListActions = {
  patchItemList,
  addItemListColumn,
  removeItemListColumn,
  patchItemListColumn,
  updateItemListColumnKey,
  setItemListColumnType,
  patchItemListColumnOptions,
}

const {
  riskPremium,
  rateFormRef,
  isEditingMarineRates,
  loadRiskPremium,
  addRateRow,
  addRateGroup,
  saveRiskPremium,
  reorderRiskPremium,
} = usePolicyRiskRates(rateScope, setSaveState, saveErrorMessage)

const summarySettings = ref(null)
const summaryLoading = ref(false)
const summarySaving = ref(false)

async function loadProductSummarySettings() {
  if (!rateScope.product_id) {
    summarySettings.value = null
    return
  }
  summaryLoading.value = true
  try {
    const { data } = await api.get('/api/policy/product-summary-settings', {
      params: { product_id: rateScope.product_id },
    })
    summarySettings.value = data
  } catch (error) {
    toast.error(saveErrorMessage(error, 'Could not load premium summary settings.'))
  } finally {
    summaryLoading.value = false
  }
}

async function saveProductSummarySettings(ageGroupRate = null) {
  if (!rateScope.product_id || !summarySettings.value) return
  summarySaving.value = true
  try {
    const settingsToSave = ageGroupRate
      ? { ...summarySettings.value, age_group_rate: ageGroupRate }
      : summarySettings.value
    const { data } = await api.post('/api/policy/product-summary-settings', {
      product_id: rateScope.product_id,
      summary_settings: settingsToSave,
    })
    summarySettings.value = data.summary_settings
    toast.success(ageGroupRate ? 'Age-wise premium settings saved' : 'Premium summary settings saved')
  } catch (error) {
    toast.error(saveErrorMessage(error, 'Could not save premium summary settings.'))
  } finally {
    summarySaving.value = false
  }
}

const { issuesFor: formulaIssuesFor } = useFormulaValidation({
  fieldOptions: () => unref(policyFieldOptions),
  formulaOptions: () => unref(formulaHeadingOptions),
  maxRow: () => (riskPremium.value || []).filter((r) => r.row_type !== 'group').length,
})

function riskFormulasAreValid() {
  const problems = (riskPremium.value || [])
    .filter((r) => r.rate_formula_type === 'custom_formula')
    .flatMap((r) =>
      formulaIssuesFor(r.custom_formula_expression).map(
        (issue) => `Row ${r.sort_order} (${r.risk_description || 'untitled'}): ${issue}`,
      ),
    )
  if (problems.length) {
    toast.error(`Fix formulas before saving:\n${problems.join('\n')}`)
    return false
  }
  return true
}

async function saveRatesAndSchedule() {
  if (!riskFormulasAreValid()) return
  const [riskSaved, scheduleSaved] = await Promise.all([
    saveRiskPremium(false),
    saveProductScheduleSettings(false),
  ])
  // Saved rows can add or drop summary rows: reload summary settings next time that tab opens.
  if (riskSaved) loadedTabData.delete(`${rateScope.department_id}:${rateScope.product_id}:summary`)
  if (riskSaved && scheduleSaved) toast.success('Risk and premium settings saved')
}
const policyFieldOptions = computed(() => {
  const options = activeBuilderFields.value
    .filter((field) => !field.hidden)
    .flatMap((field) => {
      if (field.control === 'table') {
        const columnOptions = (field.columns || [])
          .filter((column) => !column.hidden && column.control !== 'age')
          .flatMap((column) => {
            const columnOption = {
              value: column.value,
              label: column.label,
              control: column.control,
              options: column.options,
              type: column.type,
              table_column: true,
            }
            const extras = []

            if (column.control === 'input' && column.numeric) {
              extras.push({
                value: `total_${column.value}`,
                label: `Total ${column.label}`,
                control: column.control,
              })
            }

            if (column.control === 'property_rates') {
              extras.push({
                value: `${column.value}_rate`,
                label: `property_rates (${column.label})`,
                control: column.control,
              })
            }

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

            return [columnOption, ...extras]
          })
        const countKey = tableRowCountKey(field)
        return [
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
          ...columnOptions,
        ]
      }
      const fieldOption =
        field.control === 'age'
          ? null
          : {
              value: field.value,
              label: field.label,
              control: field.control,
              optionsSource: field.optionsSource,
              options: field.options?.length
                ? field.options
                : Object.values(field.optionsSource?.map || {})
                    .flat()
                    .filter((option, index, options) => options.findIndex((item) => String(item.value) === String(option.value)) === index),
              type: field.type,
            }
      const extras = []

      if (field.control === 'property_rates') {
        extras.push({
          value: `${field.value}_rate`,
          label: `Property Rates (${field.label})`,
          control: field.control,
        })
      }

      if (field.control === 'currency_exchange') {
        extras.push({
          value: currencyExchangeRateKey(field),
          label: `Exchange Rate (${field.label})`,
          control: 'input',
          type: 'number',
        })
      }

      return [...(fieldOption ? [fieldOption] : []), ...extras]
    })
  options.push(
    { value: 'proposal_date', label: 'Date of Proposal' },
    { value: 'issue_date_ad', label: 'Date of Issue (A.D.)' },
    // { value: 'questionnaire_date_ad', label: 'Date of Questionnaire (A.D.)' },
    { value: 'issue_date', label: 'Date of Issue' },
    { value: 'risk_start_date', label: 'Risk Commencement Date' },
    { value: 'policy_period_from', label: 'Policy Period From' },
    { value: 'policy_period_to', label: 'Policy Period To' },
    { value: 'policy_period_from_bs', label: 'Policy Period From (B.S.)' },
    { value: 'policy_period_to_bs', label: 'Policy Period To (B.S.)' },
    { value: 'policy_period_days', label: 'Policy Period Days', control: 'input', type: 'number' },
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
    ...(isMotorDepartment.value
      ? schedule4PolicyFields.map((field) => ({ value: field.policyKey, label: field.label }))
      : []),
  )
  policyEffectiveFormulaOptions.forEach((option) => {
    if (!options.some((field) => field.value === option.value)) options.push(option)
  })
  departmentLookupSettings.value.forEach((setting) => {
    const fieldKey = `settings_${setting.key}`
    if (!setting.key || options.some((field) => field.value === fieldKey)) return
    options.push({
      value: fieldKey,
      label: `Settings: ${setting.label}`,
      control: 'input',
      type: 'number',
      numeric: true,
      readonly: true,
      department_setting: true,
      setting_value: setting.value,
    })
  })
  fixedLookupOptions.value.forEach((option) => {
    if (!options.some((field) => field.value === option.value)) options.push(option)
  })

  return options.some((field) => field.value === 'agency')
    ? options
    : [...options, { value: 'agency', label: 'Agency (एजेन्सी)' }]
})

const installmentRowCountFieldOptions = computed(() => [
  ...nonTableFormFields.value.map((field) => ({ value: field.value, label: field.label })),
  ...tableFormFields.value
    .map((field) => ({
      value: tableRowCountKey(field),
      label: `Row Count (${field.label})`,
    }))
    .filter((field) => field.value),
])

const {
  formulaRules,
  formulaModalOpen,
  formulaBuilderHelpOpen,
  formulaDeleteConfirmOpen,
  customFormulaDraft,
  formulaSections,
  formulaDetailRows,
  formulaHeadingOptions,
  customFormulaRules,
  formulaDefaultFieldOptions,
  formulaLinkFieldOptions,
  scrollToFormula,
  openFormulaModal,
  closeFormulaModal,
  addFormulaDraftTier,
  removeFormulaDraftTier,
  addFormulaDraftDirectValueRow,
  removeFormulaDraftDirectValueRow,
  saveFormulaDraft,
  patchFormulaRule,
  patchFormulaConfig,
  patchFormulaTier,
  addFormulaRuleTier,
  removeFormulaRuleTier,
  removeFormulaRule,
  confirmRemoveFormulaRule,
  loadFormulaRules,
  saveFormulaRules,
} = usePolicyFormulaBuilder(
  rateScope,
  numericFieldOptions,
  policyFieldOptions,
  setSaveState,
  saveErrorMessage,
)

async function handleOpenFormulaModal() {
  activeTab.value = 'formula'
  await nextTick()
  openFormulaModal()
  await nextTick()
  const el = document.getElementById('formula-add-section')
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
}


const tableFormulaFieldOptions = (tableField, currentField = null) => {
  const separateCurrencyOptions = [
    ...activeBuilderFields.value.filter((field) => field.control === 'currency'),
    ...(tableField.columns || []).flatMap((column) => [
      ...(column.control === 'currency' ? [column] : []),
      ...(column.extraFields || (column.extraField ? [column.extraField] : [])).filter(
        (extra) => extra.control === 'currency',
      ),
    ]),
  ]
    .filter((source) => source.value && source.value !== currentField?.value)
    .map((source) => ({
      value: source.value,
      label: `Currency (${source.label})`,
      control: 'currency',
      type: '',
      separateCurrencyField: true,
    }))
    .filter(
      (option, index, options) =>
        options.findIndex((item) => item.value === option.value) === index,
    )

  if (currentField?.control === 'exchange_rate') return separateCurrencyOptions

  const combinedSources = [
    ...activeBuilderFields.value.filter((field) => field.control === 'currency_exchange'),
    ...(tableField.columns || []).flatMap((column) => [
      ...(column.control === 'currency_exchange' ? [column] : []),
      ...(column.extraFields || (column.extraField ? [column.extraField] : [])).filter(
        (extra) => extra.control === 'currency_exchange',
      ),
    ]),
  ]
  const currencyExchangeOptions = combinedSources.flatMap((source) => [
    ...(isMarineInsuranceClass.value
      ? [
          {
            value: currencyExchangeCurrencyKey(source),
            label: `Currency Code (${source.label})`,
            control: 'input',
            type: 'text',
            currencyExchangeDerived: true,
          },
        ]
      : []),
    {
      value: currencyExchangeRateKey(source),
      label: `Exchange Rate (${source.label})`,
      control: 'input',
      type: 'number',
      currencyExchangeDerived: true,
    },
  ])
  const options = [
    ...separateCurrencyOptions,
    ...currencyExchangeOptions,
    ...(tableField.columns || [])
      .filter((column) => column.control !== 'age')
      .flatMap((column) => {
        const options = []
        if (!column.hidden && column.value && column.value !== currentField?.value) {
          options.push({ value: column.value, label: column.label })
        }
        ;(column.extraFields || []).forEach((extra) => {
          if (extra.value && extra.value !== currentField?.value)
            options.push({ value: extra.value, label: extra.label || `${column.label} Extra` })
        })
        return options
      }),
    ...policyFieldOptions.value,
    { value: 'policy_period_days', label: 'Policy Period Days', control: 'input', type: 'number' },
  ].filter(
    (option, index, options) =>
      (option.value !== currentField?.value || option.currencyExchangeDerived) &&
      options.findIndex((item) => item.value === option.value) === index,
  )

  if (
    currentField?.control === 'input' &&
    currentField.type !== 'number' &&
    !currentField.numeric
  ) {
    return options.filter(
      (option) =>
        option.department_setting ||
        (option.fixed_lookup && !option.numeric) ||
        option.separateCurrencyField ||
        String(option.value || '').startsWith('currency_'),
    )
  }
  return options.filter(
    (option) =>
      !option.separateCurrencyField &&
      !String(option.value || '').startsWith('currency_') &&
      (!option.fixed_lookup || option.numeric),
  )
}

const tableColumnKey = (column) => column?.value || column?.label || ''

function tableColumnHasNumericTotal(tableField, column) {
  if (isRemarksTableColumn(column)) return false
  const key = tableColumnKey(column)
  const isNumeric = column?.type === 'number' || Boolean(column?.numeric)
  if ((tableField.columns || [])[0] === column) return isNumeric

  const cellTypes = tableField.cellTypes || {}
  const configuredIndexes = Object.keys(cellTypes).map(Number).filter(Number.isInteger)
  const rowCount = Math.max(
    tableField.default_rows?.length || 0,
    configuredIndexes.length ? Math.max(...configuredIndexes) + 1 : 0,
  )
  if (!rowCount) return isNumeric

  for (let rowIndex = 0; rowIndex < rowCount; rowIndex += 1) {
    const savedType = cellTypes[rowIndex]?.[key]
    if (savedType === 'percent') continue
    if (['number', 'numeric'].includes(savedType)) return true
    if (savedType && savedType !== 'none') continue
    if (!['select', 'radio'].includes(column.control) && isNumeric) return true
  }

  return Boolean(tableField.allowAddRow && isNumeric)
}

function updateTableTotalFormula(tableField, column, value) {
  const key = tableColumnKey(column)
  const totalFormulas = { ...tableField.totalFormulas }
  if (String(value || '').trim()) totalFormulas[key] = value
  else delete totalFormulas[key]
  patchProductField(tableField, { totalFormulas })
}

function totalFormulaMaxRow() {
  return Math.max(1, buildGlobalContext(previewRecord)?.rows?.length || 0)
}

const currencyFieldReferenceOptions = (currentField = null) =>
  activeBuilderFields.value
    .filter(
      (field) => field.control === 'currency' && field.value && field.value !== currentField?.value,
    )
    .map((field) => ({ value: field.value, label: `Currency (${field.label})` }))

const {
  productScheduleSettings,
  policyFormFieldRows,
  activeProductScheduleTab,
  applyProductScheduleSettings,
  updateProductScheduleSetting,
  loadProductScheduleSettings,
  saveProductScheduleSettings,
} = usePolicyScheduleSettings(rateScope, selectedRateProduct, setSaveState, saveErrorMessage)

const scheduleSubTabLoading = ref(false)

const {
  templateForm,

  templateFieldOptions,
  templateColumns,
  saveTemplate,
  editTemplate,
  deleteOption,
} = usePolicyTemplates(rateScope, templates, loadTemplates, setSaveState, saveErrorMessage)
async function loadMarineGoodsOptions() {
  if (marineGoodsOptions.value.length) return
  const { data } = await api.get('/api/marine/rates?per_page=500')
  const rows = data.data?.data ?? data.data ?? data
  marineGoodsOptions.value = rows.map((row) => ({
    value: row.item_name,
    label: row.item_name,
    _rate: row,
  }))
}

const loadedTabData = new Set()
const loadingTabData = new Map()
const tabLoading = ref(false)
const subTabLoading = ref(false)
let productFormFieldsRequest = 0
let productScopeGeneration = 0

function clearProductFormPreview() {
  Object.keys(previewRecord).forEach((key) => delete previewRecord[key])
}

async function loadActiveTabData() {
  if (!rateScope.department_id || !rateScope.product_id) return

  const requestedDepartmentId = String(rateScope.department_id)
  const requestedProductId = String(rateScope.product_id)
  const requestedTab = activeTab.value
  const requestedGeneration = productScopeGeneration
  const key = `${requestedDepartmentId}:${requestedProductId}:${requestedTab}`
  if (loadedTabData.has(key)) return
  if (loadingTabData.has(key)) return loadingTabData.get(key)

  tabLoading.value = true
  const request = (async () => {
    // Templates need the fields too: template text references them with @.
    const needsProductFields = ['product-form', 'formula', 'risk', 'summary', 'templates'].includes(
      requestedTab,
    )

    if (needsProductFields) {
      if (requestedTab === 'product-form' || requestedTab === 'formula')
        await loadMarineGoodsOptions()
      await loadProductFormFields({ product_id: requestedProductId })
      if (requestedTab === 'formula') await loadFormulaRules()
    }
    if (requestedTab === 'risk') {
      await Promise.all([
        loadRiskPremium(),
        loadFormulaRules(),
        loadProductScheduleSettings(),
        loadProductSummarySettings(),
      ])
    } else if (requestedTab === 'summary') {
      // Rows come from the risk tab: reuse them (unsaved edits included) once that tab has loaded.
      const riskLoaded = loadedTabData.has(`${requestedDepartmentId}:${requestedProductId}:risk`)
      await Promise.all([
        riskLoaded ? null : loadRiskPremium(),
        loadFormulaRules(),
        loadProductSummarySettings(),
      ])
    } else if (requestedTab === 'templates') {
      await loadTemplates(requestedDepartmentId, requestedProductId)
    } else if (requestedTab === 'schedule') {
      await loadProductScheduleSettings()
    }

    const currentKey = `${rateScope.department_id}:${rateScope.product_id}:${activeTab.value}`
    if (requestedGeneration === productScopeGeneration && currentKey === key) {
      loadedTabData.add(key)
    }
  })()

  loadingTabData.set(key, request)
  try {
    await request
  } finally {
    if (loadingTabData.get(key) === request) loadingTabData.delete(key)
    const currentKey = `${rateScope.department_id}:${rateScope.product_id}:${activeTab.value}`
    if (requestedGeneration === productScopeGeneration && currentKey === key) {
      tabLoading.value = false
    }
  }
}

async function loadProductFormFields(scope = rateScope) {
  const requestId = ++productFormFieldsRequest
  const requestedProductId = String(scope.product_id || '')
  if (!requestedProductId) {
    productFormFields.value = []
    clearProductFormPreview()
    return
  }
  try {
    const { data } = await api.get('/api/policy/product-form-fields', {
      params: { product_id: requestedProductId },
    })
    if (
      requestId !== productFormFieldsRequest ||
      String(rateScope.product_id || '') !== requestedProductId
    ) {
      return
    }
    const requestedProduct = products.value.find(
      (product) => String(product.id) === requestedProductId,
    )
    const rows =
      Array.isArray(data) && data.length
        ? data
        : getPolicyDefaultFieldsForProduct(requestedProduct, [])
    clearProductFormPreview()
    productFormFields.value = rows.map(normalizeBuilderField)

    productFormFields.value
      .filter((f) => f.control === 'table')
      .forEach((field) => {
        if (Array.isArray(field.default_rows) && field.default_rows.length) {
          previewRecord[field.value] = field.default_rows
        }
      })
    recalculatePreviewTables()
  } catch (error) {
    if (
      requestId !== productFormFieldsRequest ||
      String(rateScope.product_id || '') !== requestedProductId
    ) {
      return
    }
    console.error('Error loading product fields:', error)
    const requestedProduct = products.value.find(
      (product) => String(product.id) === requestedProductId,
    )
    clearProductFormPreview()
    productFormFields.value = getPolicyDefaultFieldsForProduct(requestedProduct, []).map(
      normalizeBuilderField,
    )
  }
}

watch(
  () => rateScope.department_id,
  async () => {
    const departmentId = rateScope.department_id
    const matches = products.value.filter((p) => String(p.department_id) === String(departmentId))
    if (!matches.some((p) => String(p.id) === String(rateScope.product_id))) {
      rateScope.product_id = ''
    }
    riskPremium.value = []
    formulaRules.value = []
    productFormFields.value = []
    departmentLookupSettings.value = []
    summarySettings.value = null
    applyProductScheduleSettings({})
    loadedTabData.clear()
    await loadDepartmentLookupSettings(departmentId)
    if (String(rateScope.department_id) !== String(departmentId)) return
    if (matches.length === 1) rateScope.product_id = matches[0].id
  },
)
//to watch if we are in the add table section so we don't show the floating add feild button
const isTableSectionVisible = ref(false)
let tableSectionObserver = null

watch(tableSectionRef, (el) => {
  tableSectionObserver?.disconnect()
  if (!el) return
  tableSectionObserver = new IntersectionObserver(
    ([entry]) => {
      isTableSectionVisible.value = entry.isIntersecting
    },
    { threshold: 0.1 },
  )
  tableSectionObserver.observe(el)
})
watch(
  () => rateScope.product_id,
  async () => {
    productScopeGeneration += 1
    productFormFieldsRequest += 1
    tabLoading.value = false
    productFormFields.value = []
    formulaRules.value = []
    riskPremium.value = []
    summarySettings.value = null
    clearProductFormPreview()
    loadedTabData.clear()
    loadingTabData.clear()
    ensureActiveTabIsAvailable()
    await loadActiveTabData()
  },
)
watch(activeTab, async () => {
  if (!rateScope.department_id || !rateScope.product_id) return
  subTabLoading.value = true
  try {
    await loadActiveTabData()
  } finally {
    subTabLoading.value = false
  }
})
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
watch(activeProductScheduleTab, async () => {
  if (activeTab.value === 'schedule' && rateScope.department_id && rateScope.product_id) {
    scheduleSubTabLoading.value = true
    await new Promise((resolve) => setTimeout(resolve, 200))
    scheduleSubTabLoading.value = false
  }
})

const importFileInput = ref(null)
const importConfirmOpen = ref(false)
const importPayload = ref(null)
const importSaving = ref(false)

// Modal controls
const resetDepartmentDefaultsConfirmOpen = ref(false)

function triggerImportFile() {
  importFileInput.value?.click()
}

async function exportProductSettings() {
  const { data } = await api.get('/api/policy/export-settings', {
    params: { department_id: rateScope.department_id, product_id: rateScope.product_id },
  })
  const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  const safeName = (selectedRateProduct.value?.product_name || 'product')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
  a.download = `${safeName}-policy.json`
  a.click()
  URL.revokeObjectURL(url)
}

async function onImportFileSelected(e) {
  const file = e.target.files?.[0]
  e.target.value = ''
  if (!file) return

  const text = await file.text()
  try {
    importPayload.value = JSON.parse(text)
  } catch {
    toast.error('Invalid JSON file.')
    return
  }
  importConfirmOpen.value = true
}

const importAllFileInput = ref(null)
const importAllConfirmOpen = ref(false)
const importAllPayload = ref(null)
const importAllSaving = ref(false)
const importMode = ref('merge')
const importConfirmText = ref('')
const importReport = ref(null)
const importPreviewing = ref(false)

let previewSeq = 0
async function previewImportAll() {
  const seq = ++previewSeq
  importPreviewing.value = true
  importReport.value = null
  try {
    const { data } = await api.post('/api/policy/import-all-settings', {
      payload: importAllPayload.value,
      mode: importMode.value,
      dry_run: true,
    })
    if (seq === previewSeq) importReport.value = data.report
  } catch (error) {
    if (seq === previewSeq) toast.error(saveErrorMessage(error, 'Could not preview import.'))
  } finally {
    if (seq === previewSeq) importPreviewing.value = false
  }
}
watch(importMode, () => {
  importConfirmText.value = ''
  if (importAllConfirmOpen.value) previewImportAll()
})

const exportingAll = ref(false)
async function exportAllSettings() {
  if (exportingAll.value) return
  exportingAll.value = true
  try {
    await downloadAllSettings()
    toast.success('Backup downloaded.')
  } catch (error) {
    toast.error(saveErrorMessage(error, 'Could not export settings.'))
  } finally {
    exportingAll.value = false
  }
}
async function downloadAllSettings() {
  const { data } = await api.get('/api/policy/export-all-settings')
  const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  const dateStr = new Date().toISOString().slice(0, 10)
  a.download = `all-products-policy-backup-${dateStr}.json`
  a.click()
  URL.revokeObjectURL(url)
}

function onImportAllClick() {
  importAllFileInput.value?.click()
}

async function onImportAllFileSelected(e) {
  const file = e.target.files?.[0]
  e.target.value = ''
  if (!file) return

  const text = await file.text()
  try {
    importAllPayload.value = JSON.parse(text)
  } catch {
    toast.error('Invalid JSON file.')
    return
  }
  importMode.value = 'merge'
  importConfirmText.value = ''
  importAllConfirmOpen.value = true
  previewImportAll()
}

async function confirmImportAllSettings() {
  importAllSaving.value = true
  try {
    await api.post('/api/policy/import-all-settings', {
      payload: importAllPayload.value,
      mode: importMode.value,
      confirm: importConfirmText.value,
    })
    loadedTabData.clear()
    lookupTypes.value = []
    await loadProducts(true)
    dropStaleScope()
    await Promise.all([
      loadLookupTypes(),
      loadDepartmentLookupSettings(rateScope.department_id),
    ])
    await loadActiveTabData()
    toast.success('Settings imported.')
    importAllConfirmOpen.value = false
    importAllPayload.value = null
  } catch (error) {
    toast.error(saveErrorMessage(error, 'Could not import all settings.'))
  } finally {
    importAllSaving.value = false
  }
}

async function confirmImportSettings() {
  importSaving.value = true
  try {
    await api.post('/api/policy/import-settings', {
      department_id: rateScope.department_id,
      product_id: rateScope.product_id,
      policy_form_fields: importPayload.value.policy_form_fields,
      summary_settings: importPayload.value.summary_settings,
      risk_premium: importPayload.value.risk_premium,
      formula_rules: importPayload.value.formula_rules,
      templates: importPayload.value.templates,
    })
    loadedTabData.clear()
    await loadActiveTabData()
    toast.success('Settings imported successfully.')
    importConfirmOpen.value = false
  } catch (error) {
    toast.error(saveErrorMessage(error, 'Could not import settings.'))
  } finally {
    importSaving.value = false
    importPayload.value = null
  }
}
// Saved selection (localStorage) can point at rows that no longer exist after a settings replace/reset.
function dropStaleScope() {
  const depts = new Set(products.value.map((p) => String(p.department_id)))
  if (rateScope.department_id && !depts.has(String(rateScope.department_id))) {
    rateScope.department_id = ''
    rateScope.product_id = ''
  } else if (
    rateScope.product_id &&
    !products.value.some((p) => String(p.id) === String(rateScope.product_id))
  ) {
    rateScope.product_id = ''
  }
}
onMounted(async () => {
  await loadProducts()
  dropStaleScope()
  await Promise.all([
    loadAgents(),
    loadDevOfficers(),
    loadDepartmentLookupSettings(),
    loadFixedLookups(true),
  ])
  ensureActiveTabIsAvailable()
  await loadActiveTabData()
})
onActivated(() => {
  // Refresh the live lookup-token values after returning from lookup management.
  loadFixedLookups(true)
})
console.log('[PolicySettings] MOUNTED')
onUnmounted(() => console.log('[PolicySettings] UNMOUNTED'))
</script>

<template>
  <AppCard title="Underwriting Management" buttons>
    <template #buttons>
      <AppButton variant="success" size="sm" :loading="exportingAll" @click="exportAllSettings"
        >Backup All Settings</AppButton
      >
      <AppButton variant="primary" size="sm" @click="onImportAllClick"
        >Import All Settings</AppButton
      >
      <input
        ref="importAllFileInput"
        type="file"
        accept="application/json"
        class="hidden"
        @change="onImportAllFileSelected"
      />
    </template>
    <div v-if="!props.embedded" class="space-y-4 pb-8">
      <section :class="sectionClass">
        <div
          class="mb-3 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
            Select Product Rate Scope
          </p>
          <div
            v-if="rateScope.department_id && rateScope.product_id"
            class="flex w-full flex-wrap gap-2 sm:w-auto"
          >
            <AppButton variant="secondary" size="sm" @click="exportProductSettings"
              >Export Settings</AppButton
            >
            <AppButton variant="secondary" size="sm" @click="triggerImportFile"
              >Import Settings</AppButton
            >
            <input
              ref="importFileInput"
              type="file"
              accept="application/json"
              class="hidden"
              @change="onImportFileSelected"
            />
          </div>
        </div>
        <AppTeleport v-model="importAllConfirmOpen" title="Import Settings" size="md">
          <div class="space-y-4 text-sm text-gray-600 dark:text-gray-300">
            <label class="flex items-start gap-2">
              <input v-model="importMode" type="radio" value="merge" class="mt-1" :disabled="importPreviewing || importAllSaving" />
              <span><b>Merge (recommended)</b> — add new and update matching departments, products,
                rates, formulas, templates and lookups. Nothing existing is deleted.</span>
            </label>
            <label class="flex items-start gap-2">
              <input v-model="importMode" type="radio" value="replace" class="mt-1" :disabled="importPreviewing || importAllSaving" />
              <span><b>Replace</b> — same as merge, then delete settings that are not in the file
                (rows still used by policies or clients are kept and listed). Cannot be undone.</span>
            </label>
            <div v-if="importPreviewing" class="flex items-center gap-2">
              <Loader2 class="h-4 w-4 animate-spin" /> Checking file…
            </div>
            <table v-else-if="importReport" class="w-full text-xs">
              <thead>
                <tr class="text-left"><th>Section</th><th>New</th><th>Updated</th><th>Same</th><th>Removed</th><th>Blocked</th></tr>
              </thead>
              <tbody>
                <tr v-for="(c, name) in importReport" :key="name">
                  <td>{{ name.replace('_', ' ') }}</td><td>{{ c.created }}</td><td>{{ c.updated }}</td>
                  <td>{{ c.unchanged }}</td><td>{{ c.pruned }}</td><td>{{ c.blocked.length }}</td>
                </tr>
              </tbody>
            </table>
            <ul v-if="importReport" class="max-h-28 list-disc overflow-auto pl-5 text-xs text-amber-600">
              <template v-for="(c, name) in importReport" :key="name">
                <li v-for="b in c.blocked" :key="name + b">{{ name }}: {{ b }}</li>
              </template>
            </ul>
            <AppInput
              v-if="importMode === 'replace'"
              v-model="importConfirmText"
              placeholder="Type REPLACE to confirm"
            />
            <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row">
              <AppButton variant="ghost" @click="importAllConfirmOpen = false">Cancel</AppButton>
              <AppButton
                variant="primary"
                :loading="importAllSaving"
                :disabled="importPreviewing || !importReport || (importMode === 'replace' && importConfirmText !== 'REPLACE')"
                @click="confirmImportAllSettings"
              >
                {{ importMode === 'replace' ? 'Replace settings' : 'Merge settings' }}
              </AppButton>
            </div>
          </div>
        </AppTeleport>

        <AppTeleport v-model="importConfirmOpen" title="Import Product Settings" size="sm">
          <div class="space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-300">
              This will erase current Class Information Form, Risk &amp; Premium Rate, Formula
              Builder, and Templates settings for this product, then import from the file. Continue?
            </p>
            <div class="flex flex-col-reverse justify-end gap-2 sm:flex-row">
              <AppButton variant="ghost" @click="importConfirmOpen = false">Cancel</AppButton>
              <AppButton variant="primary" :loading="importSaving" @click="confirmImportSettings">
                Import
              </AppButton>
            </div>
          </div>
        </AppTeleport>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <AppSelect
            v-model="rateScope.department_id"
            label="Department"
            :options="departmentOptions"
            placeholder="Select Department"
          />
          <AppSelect
            :model-value="rateScope.product_id"
            label="Class"
            :options="rateProductOptions"
            :sort-options="false"
            @update:model-value="selectRateProduct"
            @search="classSearch = $event"
            @blur="classSearch = ''"
            placeholder="Select Class"
          />
        </div>
      </section>
      <div
        v-if="rateScope.department_id && rateScope.product_id"
        class="sticky top-[42px] z-20 -mt-2 flex max-w-full flex-nowrap gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-gray-50 p-1 dark:border-gray-800 dark:bg-gray-950"
      >
        <button
          type="button"
          class="shrink-0 cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold transition sm:px-4"
          :class="
            activeTab === 'product-form'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'product-form'"
        >
          Class Information Form Builder
        </button>
        <button
          type="button"
          class="cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition"
          :class="
            activeTab === 'risk'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'risk'"
        >
          Risk & Premium Rate Setup
        </button>
        <button
          type="button"
          class="cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition"
          :class="
            activeTab === 'formula'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'formula'"
        >
          Formula Builder
        </button>
        <button
          type="button"
          class="cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition"
          :class="
            activeTab === 'summary'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'summary'"
        >
          Premium Summary
        </button>
        <button
          type="button"
          class="cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition"
          :class="
            activeTab === 'templates'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'templates'"
        >
          Templates
        </button>
        <button
          v-if="showScheduleTab && isMotorDepartment"
          type="button"
          class="cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition"
          :class="
            activeTab === 'schedule'
              ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
              : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
          "
          @click="activeTab = 'schedule'"
        >
          Class Schedule Settings
        </button>
      </div>
      <template
        v-if="(tabLoading || subTabLoading) && rateScope.department_id && rateScope.product_id"
      >
        <div class="flex min-h-40 items-center justify-center">
          <Loader2 class="h-7 w-7 animate-spin text-indigo-600" />
        </div>
      </template>
      <template v-else>
        <section
          v-if="
            !tabLoading &&
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'product-form'
          "
          class="space-y-6"
        >
          <AppCard title="Form Builder" buttons>
            <template #buttons>
              <div class="flex flex-wrap items-center gap-1.5">
                <AppButton size="sm" variant="secondary" title="Add Table" @click="addTableField"
                  >+ Table</AppButton
                >
                <AppButton
                  size="sm"
                  variant="secondary"
                  title="Create Section"
                  @click="openSectionModal"
                  >+ Section</AppButton
                >
                <AppButton
                  v-if="isPropertyInsuranceClass"
                  size="sm"
                  variant="info"
                  title="Property Parent Fields"
                  @click="propertyParentModalOpen = true"
                  >Parent Fields</AppButton
                >
                <AppButton
                  size="sm"
                  variant="secondary"
                  title="Multiple View Fields"
                  @click="multiViewModalOpen = true"
                  >Multi-View</AppButton
                >
                <AppButton
                  size="sm"
                  variant="info"
                  title="Sum Insured Limit Field"
                  @click="sumInsuredLimitModalOpen = true"
                  >Sum Insured Limit</AppButton
                >
                <AppButton
                  size="sm"
                  variant="ghost"
                  title="Reset Defaults"
                  @click="resetProductFields"
                  >Reset</AppButton
                >
                <AppButton
                  size="sm"
                  variant="danger"
                  title="Remove All Fields"
                  @click="removeAllFieldsConfirmOpen = true"
                  >Remove All</AppButton
                >
              </div>
            </template>
            <div v-if="policySections.length" class="mb-3 flex flex-wrap gap-1.5">
              <span
                v-for="section in policySections"
                :key="section.value"
                :title="`${section.label} (${section.section_fields?.length || 0} fields)`"
                class="inline-flex items-center gap-1 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] text-sky-700 dark:bg-sky-900/40 dark:text-sky-200"
              >
                {{ section.label }}
                <span
                  class="rounded-full bg-sky-200/80 px-1.5 text-[10px] font-semibold dark:bg-sky-800/60"
                  >{{ section.section_fields?.length || 0 }}</span
                >
              </span>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
              <div
                v-for="field in nonTableFormFields"
                :key="field.ui_key"
                v-show="!field.hidden"
                class="rounded-lg border border-gray-200 bg-white/70 p-3 dark:border-gray-800 dark:bg-gray-950/40"
              >
                <div class="space-y-2">
                  <span
                    v-if="field.sum_insured_limit_field === 1"
                    class="inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200"
                  >
                    Sum insured limit source
                  </span>
                  <AppInput
                    :model-value="field.label"
                    label="Field Label"
                    @update:model-value="updateProductFieldLabel(field, $event)"
                  />
                  <AppInput
                    :model-value="field.value"
                    label="Field Key"
                    :disabled="!isCustomProductField(field)"
                    @update:model-value="updateProductFieldKey(field, $event)"
                  />
                  <div class="grid grid-cols-[minmax(0,1fr)_5rem] items-end gap-2">
                    <AppSelect
                      :model-value="fieldTypeValue(field)"
                      label="Field Type"
                      :options="availableFieldTypeOptions"
                      @update:model-value="setFieldType(field, $event)"
                    />
                    <AppInput
                      :model-value="field.sort_order"
                      type="number"
                      label="Sort order"
                      input-class="!px-2"
                      @update:model-value="patchProductField(field, { sort_order: Number($event) })"
                    />
                  </div>
                  <AppSelect
                    :model-value="String(field.col_span || 15)"
                    label="Field Width"
                    :options="[
                      { value: '10', label: 'Extra Small (6 per row)' },
                      { value: '12', label: 'Small (5 per row)' },
                      { value: '15', label: 'Medium (4 per row)' },
                      { value: '20', label: 'Large (3 per row)' },
                      { value: '30', label: 'Extra Large (2 per row)' },
                      { value: '60', label: 'Full Width (1 per row)' },
                    ]"
                    @update:model-value="patchProductField(field, { col_span: Number($event) })"
                  />
                  <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-400">
                      <input
                        type="checkbox"
                        :checked="Boolean(field.disabled)"
                        @change="patchProductField(field, { disabled: $event.target.checked })"
                      />
                      Disable field (view only)
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-400">
                      <input
                        type="checkbox"
                        :checked="Boolean(field.required)"
                        @change="patchProductField(field, { required: $event.target.checked })"
                      />
                      Required
                    </label>
                  </div>
                  <div v-if="field.control === 'input' && field.type === 'number'">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                      >Default Value / Formula (type @ for form fields, # for formulas)</label
                    >
                    <FormulaDefaultInput
                      :model-value="field.defaultValue"
                      :options="formulaDefaultFieldOptions(field)"
                      :formula-options="formulaHeadingOptions"
                      :customer-options="[{ value: 'agency', label: 'Agency' }]"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                      AD date duration: months(@end - @start) counts completed 30-day periods;
                      ceilmonths(@end - @start) rounds a partial 30-day period up.
                    </p>
                  </div>
                  <div v-if="field.control === 'property_rates'" class="space-y-2">
                    <PolicyRiskRateFields
                      :model-value="normalizePropertyRateValue(field.defaultValue)"
                      title="Default Value"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                    <AppSelect
                      :model-value="String(Boolean(field.readonly))"
                      label="Readonly"
                      :options="readonlyOptions"
                      @update:model-value="
                        patchProductField(field, { readonly: $event === 'true' })
                      "
                    />
                  </div>
                  <div v-else-if="field.control === 'currency_exchange'" class="space-y-2">
                    <CurrencyExchangeFields
                      :model-value="normalizeCurrencyExchangeValue(field.defaultValue)"
                      title="Default Value"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                    <AppSelect
                      :model-value="String(Boolean(field.readonly))"
                      label="Readonly"
                      :options="readonlyOptions"
                      @update:model-value="
                        patchProductField(field, { readonly: $event === 'true' })
                      "
                    />
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      Formula token: @{{ currencyExchangeRateKey(field) }}
                    </p>
                  </div>
                  <div v-else-if="field.control === 'currency'" class="space-y-2">
                    <CurrencyExchangeFields
                      mode="currency"
                      :model-value="normalizeCurrencyExchangeValue(field.defaultValue)"
                      title="Default Currency"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                    <AppSelect
                      :model-value="String(Boolean(field.readonly))"
                      label="Readonly"
                      :options="readonlyOptions"
                      @update:model-value="
                        patchProductField(field, { readonly: $event === 'true' })
                      "
                    />
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      Reference token: @{{ field.value }}
                    </p>
                  </div>
                  <div v-else-if="field.control === 'exchange_rate'" class="space-y-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                      Linked Currency Field
                    </label>
                    <FormulaDefaultInput
                      :model-value="field.defaultValue"
                      :options="currencyFieldReferenceOptions(field)"
                      placeholder="Select a Currency field"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      The exchange rate is readonly and follows the selected currency snapshot.
                    </p>
                  </div>
                  <PolicyAgeInput
                    v-else-if="field.control === 'age'"
                    :model-value="field.defaultValue"
                    @update:model-value="patchProductField(field, { defaultValue: $event })"
                  />
                  <div v-else-if="field.control === 'input' && field.type !== 'number'">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                      Default Value / Department Setting
                    </label>
                    <FormulaDefaultInput
                      :model-value="field.defaultValue"
                      :options="
                        formulaDefaultFieldOptions(field).filter(
                          (option) => option.department_setting,
                        )
                      "
                      placeholder="Enter a value or type @"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                  </div>
                  <AppInput
                    v-else-if="
                      field.control !== 'address' &&
                      field.control !== 'technician' &&
                      field.control !== 'vehicle_registration' &&
                      field.control !== 'currency_exchange' &&
                      field.control !== 'currency' &&
                      field.control !== 'exchange_rate' &&
                      !(field.control === 'input' && field.type === 'number')
                    "
                    :model-value="field.defaultValue"
                    label="Default Value"
                    @update:model-value="patchProductField(field, { defaultValue: $event })"
                  />
                  <div
                    v-if="isMarineInsuranceClass"
                    class="mt-2 rounded-md border border-dashed border-sky-300 p-2 space-y-2"
                  >
                    <label class="flex items-center gap-2 text-xs">
                      <input
                        type="checkbox"
                        :checked="!!field.extraField"
                        @change="toggleFieldExtra(field, $event.target.checked)"
                      />
                      Add paired column (currency / % / computed)
                    </label>
                    <template v-if="field.extraField">
                      <AppSelect
                        :model-value="field.extraField.control"
                        :options="[
                          { value: 'select', label: 'Dropdown' },
                          { value: 'input', label: 'Number Input' },
                        ]"
                        @update:model-value="
                          patchFieldExtra(field, {
                            control: $event,
                            type: $event === 'input' ? 'number' : '',
                          })
                        "
                      />
                      <AppInput
                        v-if="field.extraField.control === 'select'"
                        :model-value="
                          (field.extraField.options || []).map((o) => o.label || o.value).join('\n')
                        "
                        type="textarea"
                        placeholder="One option per line (e.g. NPR / USD)"
                        @update:model-value="
                          patchFieldExtra(field, {
                            options: $event
                              .split('\n')
                              .map((v) => v.trim())
                              .filter(Boolean)
                              .map((v) => ({ value: v, label: v })),
                          })
                        "
                      />
                      <FormulaDefaultInput
                        v-else
                        :model-value="field.extraField.defaultValue"
                        :options="formulaDefaultFieldOptions(field)"
                        :customer-options="[{ value: 'agency', label: 'Agency' }]"
                        placeholder="Static value or formula, e.g. @invoice_value * @tolerance / 100"
                        @update:model-value="patchFieldExtra(field, { defaultValue: $event })"
                      />
                    </template>
                  </div>
                </div>
                <div class="mt-3 space-y-3">
                  <div v-if="['select', 'radio', 'checkbox'].includes(field.control)">
                    <label class="mb-2 flex items-center gap-2 text-xs">
                      <input
                        type="checkbox"
                        :checked="!!field.optionsSource"
                        @change="
                          patchProductField(field, {
                            optionsSource: $event.target.checked ? { field: '', map: {} } : null,
                          })
                        "
                      />
                      Options depend on another field's value
                    </label>

                    <template v-if="field.optionsSource">
                      <AppSelect
                        :model-value="field.optionsSource.fields || []"
                        label="Controlling Field(s)"
                        multiple
                        :options="
                          nonTableFormFields
                            .filter((f) => f !== field && ['select', 'radio'].includes(f.control))
                            .map((f) => ({ value: f.value, label: f.label }))
                        "
                        placeholder="Select field(s)"
                        @update:model-value="
                          patchProductField(field, {
                            optionsSource: { ...field.optionsSource, fields: $event },
                          })
                        "
                      />
                      <div v-if="field.optionsSource.fields?.length" class="mt-2">
                        <div class="flex items-center justify-between">
                          <button
                            type="button"
                            class="text-sm underline cursor-pointer font-medium text-sky-600 hover:text-sky-500"
                            @click="
                              patchProductField(field, {
                                optionsSourceExpanded: !field.optionsSourceExpanded,
                              })
                            "
                          >
                            {{ field.optionsSourceExpanded ? 'Hide' : 'View all' }} dropdowns ({{
                              fieldCombinations(field.optionsSource.fields || []).length
                            }})
                          </button>
                          <a
                            class="underline text-sm cursor-pointer font-medium text-red-600 hover:text-red-500"
                            href="#"
                            @click="hideProductField(field)"
                            >remove this field</a
                          >
                        </div>
                        <div
                          v-if="field.optionsSourceExpanded"
                          class="mt-2 space-y-2 rounded-md border border-dashed border-sky-300 p-2"
                        >
                          <div
                            v-for="combo in fieldCombinations(field.optionsSource.fields)"
                            :key="combo.map((c) => c.value).join('||')"
                          >
                            <label
                              class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                            >
                              Options when {{ combo.map((c) => `"${c.label}"`).join(' + ') }} is
                              selected
                            </label>
                            <AppInput
                              :model-value="
                                (
                                  field.optionsSource.map?.[combo.map((c) => c.value).join('||')] ||
                                  []
                                )
                                  .map((o) => o.label || o.value)
                                  .join('\n')
                              "
                              type="textarea"
                              @update:model-value="
                                patchProductField(field, {
                                  optionsSource: {
                                    ...field.optionsSource,
                                    map: {
                                      ...field.optionsSource.map,
                                      [combo.map((c) => c.value).join('||')]: $event
                                        .split('\n')
                                        .map((v) => v.trim())
                                        .filter(Boolean)
                                        .map((v) => ({ value: v, label: v })),
                                    },
                                  },
                                })
                              "
                            />
                          </div>
                        </div>
                      </div>
                    </template>

                    <template v-else>
                      <div class="mb-1 flex items-center justify-between">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400"
                          >Options</label
                        >
                        <button
                          v-if="!field.lookup_type_id"
                          type="button"
                          class="text-xs font-medium text-sky-600 hover:text-sky-500"
                          @click="patchFieldOptions(field, 'Yes\nNo')"
                        >
                          Yes/No preset
                        </button>
                      </div>
                      <div
                        v-if="field.lookup_type_id"
                        class="flex items-center justify-between rounded-md bg-sky-100 px-3 py-2 text-xs text-sky-700 dark:bg-sky-900/40 dark:text-sky-200"
                      >
                        <span>
                          Lookup: {{ field.lookup_type_label }} ({{
                            lookupLanguageLabel(field.lookup_language)
                          }})
                        </span>
                        <button type="button" class="underline" @click="clearLookup(field)">
                          clear
                        </button>
                      </div>
                      <div v-else class="relative">
                        <AppInput
                          :model-value="
                            atText[field.ui_key] ??
                            (field.options || []).map((o) => o.label || o.value).join('\n')
                          "
                          type="textarea"
                          placeholder="One option per line, or type @ to use a lookup"
                          @update:model-value="onOptionsInput(field, $event)"
                        />
                        <ul
                          v-if="lookupPickerKey === field.ui_key"
                          class="absolute z-30 mt-1 max-h-48 w-full overflow-y-auto rounded-md border border-sky-300 bg-white text-sm shadow-lg dark:border-sky-800 dark:bg-gray-900"
                        >
                          <li
                            v-for="t in lookupMatches(field.ui_key)"
                            :key="t.id"
                            class="flex items-center justify-between gap-3 px-3 py-2 hover:bg-sky-100 dark:hover:bg-sky-900/40"
                          >
                            <span class="min-w-0 flex-1 truncate">{{ t.label }}</span>
                            <span class="flex shrink-0 gap-1">
                              <button
                                v-for="language in lookupLanguagesFor(t)"
                                :key="language.value"
                                type="button"
                                class="rounded border border-sky-300 px-1.5 py-0.5 text-[11px] font-medium text-sky-700 hover:bg-sky-200 dark:border-sky-700 dark:text-sky-200 dark:hover:bg-sky-800"
                                :title="`Use ${language.label} values`"
                                @click="pickLookup(field, t, language.value)"
                              >
                                {{ language.shortLabel }}
                              </button>
                            </span>
                          </li>
                          <li
                            v-if="!lookupMatches(field.ui_key).length"
                            class="px-3 py-2 text-gray-500"
                          >
                            No match
                          </li>
                        </ul>
                      </div>
                    </template>
                  </div>
                  <div
                    v-if="field.control === 'address'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                  >
                    <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                      Preview (Province / District / Local Level / Ward / Tole<span
                        v-if="!isContractorsAllRiskEngineering"
                      >
                        / House No.</span
                      >)
                    </p>
                    <AddressFields
                      :model-value="
                        field.defaultValue ?? {
                          province_id: '',
                          district_id: '',
                          local_level_id: '',
                          ward_no: '',
                          tole: '',
                          house_no: '',
                          show_house_no: true,
                        }
                      "
                      disabled
                      :hide-house-no="isContractorsAllRiskEngineering"
                      :allow-toggle="true"
                      @update:model-value="patchProductField(field, { defaultValue: $event })"
                    />
                  </div>
                  <TechnicianFields
                    v-if="field.control === 'technician'"
                    :model-value="normalizeTechnicianValue(field.defaultValue)"
                    :load-options="false"
                    disabled
                  />
                  <div
                    v-if="field.control === 'vehicle_registration'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 text-xs text-gray-500 dark:border-sky-800 dark:bg-sky-950/20 dark:text-gray-400"
                  >
                    Users will select registration status and plate details when filling out the
                    policy. No manual entry needed here.
                  </div>
                  <div
                    v-if="field.control === 'property_rates'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                  >
                    <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                      Preview (Risk Nature / Property Rate)
                    </p>
                    <PolicyRiskRateFields
                      :model-value="normalizePropertyRateValue(field.defaultValue)"
                      :readonly="field.readonly"
                    />
                  </div>
                  <div
                    v-if="field.control === 'currency_exchange'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                  >
                    <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                      Preview (Currency / Exchange Rate)
                    </p>
                    <CurrencyExchangeFields
                      :model-value="normalizeCurrencyExchangeValue(field.defaultValue)"
                      :readonly="field.readonly"
                    />
                  </div>
                  <div
                    v-if="field.control === 'marine_goods'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 text-xs text-gray-500 dark:border-sky-800 dark:bg-sky-950/20 dark:text-gray-400"
                  >
                    Options load automatically from the Marine Rates table ({{
                      marineGoodsOptions.length
                    }}
                    items). No manual entry needed.
                  </div>
                  <div class="flex justify-end"></div>
                  <div class="rounded-md border border-dashed border-sky-300 p-2 space-y-2">
                    <label
                      class="flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-400"
                    >
                      <input
                        type="checkbox"
                        :checked="Boolean(field.showFetchButton)"
                        @change="
                          patchProductField(field, { showFetchButton: $event.target.checked })
                        "
                      />
                      Show Fetch Button
                    </label>
                    <div v-if="field.showFetchButton">
                      <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                        >Comparison Field (type @ for form fields)</label
                      >
                      <FormulaDefaultInput
                        :model-value="field.fetchComparisonField || ''"
                        :options="[
                          { value: 'policy_number', label: 'Policy No. (बीमालेख नं.)' },
                          ...formulaDefaultFieldOptions(field),
                        ]"
                        :customer-options="[{ value: 'agency', label: 'Agency' }]"
                        @update:model-value="
                          patchProductField(field, { fetchComparisonField: $event })
                        "
                      />
                    </div>
                  </div>
                  <div class="rounded-md border border-dashed border-sky-300 p-2 space-y-2">
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-400">Show only if</p>
                    <AppSelect
                      :model-value="field.visibleIf?.field || ''"
                      :options="
                        nonTableFormFields
                          .filter((f) => f !== field && f.control !== 'age')
                          .map((f) => ({ value: f.value, label: f.label }))
                      "
                      clearable
                      placeholder="Always show"
                      @update:model-value="
                        patchProductField(field, {
                          visibleIf: $event
                            ? { field: $event, value: field.visibleIf?.value || '' }
                            : null,
                        })
                      "
                    />
                    <div v-if="field.visibleIf?.field" class="space-y-2">
                      <AppSelect
                        v-if="getFieldOptions(field.visibleIf.field).length"
                        :model-value="field.visibleIf?.value || ''"
                        :options="getFieldOptions(field.visibleIf.field)"
                        :label="
                          visibilityComparisonLabel(nonTableFormFields, field.visibleIf.field)
                        "
                        placeholder="Select value"
                        @update:model-value="
                          patchProductField(field, {
                            visibleIf: { field: field.visibleIf.field, value: $event },
                          })
                        "
                      />
                      <AppInput
                        v-else
                        :model-value="field.visibleIf?.value || ''"
                        :label="
                          visibilityComparisonLabel(nonTableFormFields, field.visibleIf.field)
                        "
                        @update:model-value="
                          patchProductField(field, {
                            visibleIf: { field: field.visibleIf.field, value: $event },
                          })
                        "
                      />
                    </div>
                  </div>
                  <div class="flex justify-end">
                    <button
                      type="button"
                      class="text-sm font-medium text-red-600 underline hover:text-red-500"
                      @click="removeProductField(field)"
                    >
                      remove
                    </button>
                  </div>
                </div>
              </div>
              <div
                v-if="!productFormFields.some((field) => !field.hidden)"
                class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500 dark:border-gray-700 lg:col-span-3"
              >
                No visible fields. Add a field or reset defaults.
              </div>
              <div ref="productFieldEndRef" class="h-1 lg:col-span-3"></div>
            </div>
          </AppCard>

          <!-- Table section with ref for scrolling -->
          <section
            ref="tableSectionRef"
            v-if="
              rateScope.department_id &&
              rateScope.product_id &&
              activeTab === 'product-form' &&
              tableFormFields.length
            "
            class="space-y-4"
          >
            <div
              id="table-section"
              ref="tableSectionRef"
              class="flex flex-wrap items-center justify-between gap-3 px-1"
            >
              <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                Table/Section Fields
              </p>
              <!-- Add Field button at the end - aligned to the right -->
              <div
                v-if="productFormFields.some((field) => !field.hidden)"
                class="lg:col-span-3 flex justify-end mt-2"
              >
                <AppButton variant="primary" @click="addProductField"
                  >+ Add Section/Table</AppButton
                >
              </div>
            </div>
            <AppCard
              v-for="tableField in tableFormFields"
              :key="tableField.ui_key"
              ref="tableCardRefs"
              class="mb-6"
            >
              <div
                class="flex items-center justify-between gap-2 pb-3 mb-3 border-b border-gray-100 dark:border-gray-800"
              >
                <AppInput
                  :model-value="tableField.label"
                  label="Table/Section Label"
                  @update:model-value="updateProductFieldLabel(tableField, $event)"
                />
                <AppInput
                  v-if="tableField.nepaliLabelEnabled"
                  :model-value="tableField.label_np || ''"
                  label="Nepali Table/Section Label"
                  @update:model-value="patchProductField(tableField, { label_np: $event })"
                />
                <label class="flex items-center gap-2 text-xs shrink-0">
                  <input
                    type="checkbox"
                    :checked="tableField.columnWidthEnabled"
                    @change="toggleColumnWidthMode(tableField, $event.target.checked)"
                  />
                  Custom Column Width
                </label>
                <label class="flex items-center gap-2 text-xs shrink-0">
                  <input
                    type="checkbox"
                    :checked="tableField.nepaliLabelEnabled"
                    @change="toggleNepaliColumnLabelMode(tableField, $event.target.checked)"
                  />
                  Nepali Labels
                </label>
                <label
                  v-if="isPropertyInsuranceProduct"
                  class="flex items-center gap-2 text-xs shrink-0"
                  title="Let each row of this table carry its own list of items (e.g. Item Name, Quantity, Sum Insured)"
                >
                  <input
                    type="checkbox"
                    :checked="Boolean(tableField.itemList?.enabled)"
                    @change="toggleItemList(tableField, $event.target.checked)"
                  />
                  Item List per row
                </label>
                <AppButton variant="danger" size="sm" @click="removeTableField(tableField)"
                  >Remove Table
                </AppButton>
              </div>
              <div class="mb-3 max-w-sm">
                <AppInput
                  :model-value="tableField.totalLabel || 'Total'"
                  label="Total Row Label"
                  placeholder="Total"
                  @update:model-value="patchProductField(tableField, { totalLabel: $event })"
                />
              </div>
              <PolicyItemListSettings
                v-if="isPropertyInsuranceProduct && tableField.itemList?.enabled"
                :table-field="tableField"
                :actions="itemListActions"
              />
              <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                <div
                  v-for="column in tableField.columns || []"
                  :key="column.ui_key"
                  class="min-w-0 rounded-lg border border-gray-200 bg-white/70 p-3 dark:border-gray-800 dark:bg-gray-950/40"
                >
                  <div class="space-y-2">
                    <span
                      v-if="column.sum_insured_limit_field === 1"
                      class="inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200"
                    >
                      Sum insured limit source
                    </span>
                    <AppInput
                      :model-value="column.label"
                      label="Field Label"
                      @update:model-value="updateTableColumnLabel(tableField, column, $event)"
                    />
                    <AppInput
                      v-if="tableField.nepaliLabelEnabled"
                      :model-value="column.label_np || ''"
                      label="Nepali Field Label"
                      @update:model-value="
                        patchTableColumn(tableField, column, { label_np: $event })
                      "
                    />
                    <AppInput
                      :model-value="column.value"
                      label="Field Key"
                      :disabled="!isCustomProductField(column)"
                      @update:model-value="updateTableColumnKey(tableField, column, $event)"
                    />
                    <div class="grid grid-cols-[minmax(0,1fr)_5rem] items-end gap-2">
                      <AppSelect
                        :model-value="fieldTypeValue(column)"
                        label="Field Type"
                        :options="tableColumnFieldTypeOptions"
                        @update:model-value="updateTableColumnType(tableField, column, $event)"
                      />
                      <AppInput
                        :model-value="column.sort_order"
                        type="number"
                        label="Sort order"
                        input-class="!px-2"
                        @update:model-value="
                          patchTableColumn(tableField, column, { sort_order: Number($event) })
                        "
                      />
                    </div>
                    <div v-if="tableColumnHasNumericTotal(tableField, column)">
                      <label
                        class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                      >
                        Total Formula (optional)
                      </label>
                      <FormulaDefaultInput
                        :model-value="tableField.totalFormulas?.[tableColumnKey(column)] || ''"
                        :options="tableFormulaFieldOptions(tableField, column)"
                        :max-row="totalFormulaMaxRow()"
                        :placeholder="`Example: sum($1.${tableColumnKey(column)}:$${totalFormulaMaxRow()}.${tableColumnKey(column)})`"
                        @update:model-value="updateTableTotalFormula(tableField, column, $event)"
                      />
                      <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Leave blank to use the automatic sum. Row references use the displayed S.N.
                        across all tables and support $1.column_key syntax.
                      </p>
                    </div>
                    <div
                      v-if="
                        column.control === 'input' &&
                        (column.type === 'number' || isMarineInsuranceClass)
                      "
                    >
                      <label
                        class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                        >{{
                          column.type === 'number'
                            ? 'Default Value / Formula (type @ for other columns in this row)'
                            : 'Default Value / Currency Reference'
                        }}</label
                      >
                      <FormulaDefaultInput
                        :model-value="column.defaultValue"
                        :options="tableFormulaFieldOptions(tableField, column)"
                        @update:model-value="
                          patchTableColumn(tableField, column, { defaultValue: $event })
                        "
                      />
                    </div>
                    <CurrencyExchangeFields
                      v-else-if="column.control === 'currency'"
                      mode="currency"
                      :model-value="normalizeCurrencyExchangeValue(column.defaultValue)"
                      title="Default Currency"
                      @update:model-value="
                        patchTableColumn(tableField, column, { defaultValue: $event })
                      "
                    />
                    <div v-else-if="column.control === 'exchange_rate'">
                      <label
                        class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                      >
                        Linked Currency Field
                      </label>
                      <FormulaDefaultInput
                        :model-value="column.defaultValue"
                        :options="tableFormulaFieldOptions(tableField, column)"
                        placeholder="Select a Currency field"
                        @update:model-value="
                          patchTableColumn(tableField, column, { defaultValue: $event })
                        "
                      />
                    </div>
                    <FormulaDefaultInput
                      v-else-if="column.control === 'input'"
                      :model-value="column.defaultValue"
                      :options="tableFormulaFieldOptions(tableField, column)"
                      placeholder="Enter a value or type @"
                      @update:model-value="
                        patchTableColumn(tableField, column, { defaultValue: $event })
                      "
                    />
                    <PolicyAgeInput
                      v-else-if="column.control === 'age'"
                      :model-value="column.defaultValue"
                      @update:model-value="
                        patchTableColumn(tableField, column, { defaultValue: $event })
                      "
                    />
                    <AppInput
                      v-else-if="
                        ![
                          'address',
                          'age',
                          'property_rates',
                          'currency_exchange',
                          'currency',
                          'exchange_rate',
                        ].includes(column.control)
                      "
                      :model-value="column.defaultValue"
                      label="Default Value"
                      @update:model-value="
                        patchTableColumn(tableField, column, { defaultValue: $event })
                      "
                    />
                    <AppSelect
                      v-if="tableField.columnWidthEnabled"
                      :model-value="column.width || 'medium'"
                      label="Field Width"
                      :options="[
                        { value: 'small', label: 'Small' },
                        { value: 'medium', label: 'Medium' },
                        { value: 'large', label: 'Large' },
                      ]"
                      @update:model-value="setColumnWidth(tableField, column, $event)"
                    />
                    <label
                      class="flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-400"
                    >
                      <input
                        type="checkbox"
                        :checked="Boolean(column.readonly)"
                        @change="
                          patchTableColumn(tableField, column, {
                            readonly: $event.target.checked,
                          })
                        "
                      />
                      Readonly column cells
                    </label>
                    <div
                      v-if="isMarineInsuranceClass"
                      class="mt-2 rounded-md border border-dashed border-sky-300 p-2 space-y-2"
                    >
                      <label class="flex items-center gap-2 text-xs">
                        <input
                          type="checkbox"
                          :checked="(column.extraFields || []).length > 0"
                          @change="
                            $event.target.checked
                              ? addColumnExtraField(tableField, column)
                              : patchTableColumn(tableField, column, { extraFields: [] })
                          "
                        />
                        Add middle column (currency / %)
                      </label>
                      <div
                        v-for="(extraField, extraIndex) in column.extraFields || []"
                        :key="`${column.ui_key}-middle-${extraIndex}`"
                        class="border-t border-blue-300 pt-3 mt-3"
                      >
                        <AppInput
                          :model-value="extraField.label"
                          label="Field Label"
                          @update:model-value="
                            updateColumnExtraFieldLabelAtIndex(
                              tableField,
                              column,
                              extraIndex,
                              $event,
                            )
                          "
                        />
                        <AppInput
                          :model-value="extraField.value"
                          label="Field Key"
                          @update:model-value="
                            updateColumnExtraFieldKeyAtIndex(tableField, column, extraIndex, $event)
                          "
                        />
                        <AppSelect
                          :model-value="extraFieldTypeValue(extraField)"
                          label="Field Type"
                          :options="
                            availableFieldTypeOptions.filter(
                              (o) =>
                                !['table', 'technician', 'vehicle_registration'].includes(o.value),
                            )
                          "
                          @update:model-value="
                            setColumnExtraFieldTypeAtIndex(tableField, column, extraIndex, $event)
                          "
                        />

                        <div
                          v-if="
                            extraField.control === 'input' &&
                            (extraField.type === 'number' || isMarineInsuranceClass)
                          "
                        >
                          <label
                            class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                            >{{
                              extraField.type === 'number'
                                ? 'Default Value / Formula'
                                : 'Default Value / Currency Reference'
                            }}</label
                          >
                          <FormulaDefaultInput
                            :model-value="extraField.defaultValue"
                            :options="tableFormulaFieldOptions(tableField, extraField)"
                            @update:model-value="
                              patchColumnExtraField(tableField, column, extraIndex, {
                                defaultValue: $event,
                              })
                            "
                          />
                        </div>

                        <div
                          v-else-if="['select', 'radio', 'checkbox'].includes(extraField.control)"
                        >
                          <label
                            class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                            >Options</label
                          >
                          <AppInput
                            :model-value="
                              (extraField.options || []).map((o) => o.label || o.value).join('\n')
                            "
                            type="textarea"
                            placeholder="One option per line (e.g. USD / NPR)"
                            @update:model-value="
                              patchColumnExtraField(tableField, column, extraIndex, {
                                options: $event
                                  .split('\n')
                                  .map((v) => v.trim())
                                  .filter(Boolean)
                                  .map((v) => ({ value: v, label: v })),
                              })
                            "
                          />
                        </div>

                        <div
                          v-else-if="extraField.control === 'address'"
                          class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                        >
                          <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                            Preview (Province / District / Local Level / Ward / Tole / House No.)
                          </p>
                          <AddressFields
                            :model-value="{
                              province_id: '',
                              district_id: '',
                              local_level_id: '',
                              ward_no: '',
                              tole: '',
                              house_no: '',
                            }"
                            disabled
                            :hide-house-no="isContractorsAllRiskEngineering"
                          />
                        </div>

                        <div
                          v-else-if="extraField.control === 'property_rates'"
                          class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                        >
                          <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                            Preview (Risk Nature / Property Rate)
                          </p>
                          <PolicyRiskRateFields
                            :model-value="normalizePropertyRateValue(extraField.defaultValue)"
                            @update:model-value="
                              patchColumnExtraField(tableField, column, extraIndex, {
                                defaultValue: $event,
                              })
                            "
                          />
                        </div>

                        <div
                          v-else-if="extraField.control === 'currency_exchange'"
                          class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                        >
                          <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                            Preview (Currency / Exchange Rate)
                          </p>
                          <CurrencyExchangeFields
                            :model-value="normalizeCurrencyExchangeValue(extraField.defaultValue)"
                            @update:model-value="
                              patchColumnExtraField(tableField, column, extraIndex, {
                                defaultValue: $event,
                              })
                            "
                          />
                        </div>

                        <CurrencyExchangeFields
                          v-else-if="extraField.control === 'currency'"
                          mode="currency"
                          :model-value="normalizeCurrencyExchangeValue(extraField.defaultValue)"
                          title="Default Currency"
                          @update:model-value="
                            patchColumnExtraField(tableField, column, extraIndex, {
                              defaultValue: $event,
                            })
                          "
                        />

                        <div v-else-if="extraField.control === 'exchange_rate'">
                          <label
                            class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                          >
                            Linked Currency Field
                          </label>
                          <FormulaDefaultInput
                            :model-value="extraField.defaultValue"
                            :options="tableFormulaFieldOptions(tableField, extraField)"
                            placeholder="Select a Currency field"
                            @update:model-value="
                              patchColumnExtraField(tableField, column, extraIndex, {
                                defaultValue: $event,
                              })
                            "
                          />
                        </div>

                        <FormulaDefaultInput
                          v-else-if="extraField.control === 'input'"
                          :model-value="extraField.defaultValue"
                          :options="tableFormulaFieldOptions(tableField, extraField)"
                          placeholder="Enter a value or type @"
                          @update:model-value="
                            patchColumnExtraField(tableField, column, extraIndex, {
                              defaultValue: $event,
                            })
                          "
                        />
                        <AppInput
                          v-else
                          :model-value="extraField.defaultValue"
                          label="Default Value"
                          @update:model-value="
                            patchColumnExtraField(tableField, column, extraIndex, {
                              defaultValue: $event,
                            })
                          "
                        />
                      </div>
                      <div class="flex justify-between">
                        <AppButton
                          v-if="(column.extraFields || []).length"
                          type="button"
                          variant="secondary"
                          size="sm"
                          @click="addColumnExtraField(tableField, column)"
                          >+ Add column</AppButton
                        >
                        <AppButton
                          v-if="(column.extraFields || []).length"
                          type="button"
                          variant="danger"
                          size="sm"
                          @click="
                            removeColumnExtraField(
                              tableField,
                              column,
                              column.extraFields.length - 1,
                            )
                          "
                          >- Remove column</AppButton
                        >
                      </div>
                    </div>
                  </div>
                  <div class="mt-3 space-y-3">
                    <div v-if="['select', 'radio', 'checkbox'].includes(column.control)">
                      <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"
                        >Options</label
                      >
                      <div
                        v-if="column.lookup_type_id"
                        class="flex items-center justify-between rounded-md bg-sky-100 px-3 py-2 text-xs text-sky-700 dark:bg-sky-900/40 dark:text-sky-200"
                      >
                        <span>
                          Lookup: {{ column.lookup_type_label }} ({{
                            lookupLanguageLabel(column.lookup_language)
                          }})
                        </span>
                        <button
                          type="button"
                          class="underline"
                          @click="clearColumnLookup(tableField, column)"
                        >
                          clear
                        </button>
                      </div>
                      <div v-else class="relative">
                        <AppInput
                          :model-value="
                            atText[column.ui_key] ??
                            (column.options || []).map((o) => o.label || o.value).join('\n')
                          "
                          type="textarea"
                          placeholder="One option per line, or type @ to use a lookup"
                          @update:model-value="onColumnOptionsInput(tableField, column, $event)"
                        />
                        <ul
                          v-if="lookupPickerKey === column.ui_key"
                          class="absolute z-30 mt-1 max-h-48 w-full overflow-y-auto rounded-md border border-sky-300 bg-white text-sm shadow-lg dark:border-sky-800 dark:bg-gray-900"
                        >
                          <li
                            v-for="t in lookupMatches(column.ui_key)"
                            :key="t.id"
                            class="flex items-center justify-between gap-3 px-3 py-2 hover:bg-sky-100 dark:hover:bg-sky-900/40"
                          >
                            <span class="min-w-0 flex-1 truncate">{{ t.label }}</span>
                            <span class="flex shrink-0 gap-1">
                              <button
                                v-for="language in lookupLanguagesFor(t)"
                                :key="language.value"
                                type="button"
                                class="rounded border border-sky-300 px-1.5 py-0.5 text-[11px] font-medium text-sky-700 hover:bg-sky-200 dark:border-sky-700 dark:text-sky-200 dark:hover:bg-sky-800"
                                :title="`Use ${language.label} values`"
                                @click="pickColumnLookup(tableField, column, t, language.value)"
                              >
                                {{ language.shortLabel }}
                              </button>
                            </span>
                          </li>
                          <li
                            v-if="!lookupMatches(column.ui_key).length"
                            class="px-3 py-2 text-gray-500"
                          >
                            No match
                          </li>
                        </ul>
                      </div>
                    </div>
                    <div class="rounded-md border border-dashed border-sky-300 p-2 space-y-2">
                      <p class="text-xs font-medium text-gray-600 dark:text-gray-400">
                        Show column only if
                      </p>
                      <AppSelect
                        :model-value="column.visibleIf?.field || ''"
                        :options="tableColumnVisibilityOptions(tableField, column)"
                        clearable
                        placeholder="Always show"
                        @update:model-value="
                          patchTableColumn(tableField, column, {
                            visibleIf: $event
                              ? { field: $event, value: column.visibleIf?.value ?? '' }
                              : null,
                          })
                        "
                      />
                      <div v-if="column.visibleIf?.field" class="space-y-2">
                        <AppSelect
                          v-if="
                            getFieldOptions(
                              column.visibleIf.field,
                              tableColumnVisibilityFields(tableField, column),
                            ).length
                          "
                          :model-value="column.visibleIf?.value ?? ''"
                          :options="
                            getFieldOptions(
                              column.visibleIf.field,
                              tableColumnVisibilityFields(tableField, column),
                            )
                          "
                          :label="
                            visibilityComparisonLabel(
                              tableColumnVisibilityFields(tableField, column),
                              column.visibleIf.field,
                            )
                          "
                          placeholder="Select value"
                          @update:model-value="
                            patchTableColumn(tableField, column, {
                              visibleIf: { field: column.visibleIf.field, value: $event },
                            })
                          "
                        />
                        <AppInput
                          v-else
                          :model-value="column.visibleIf?.value ?? ''"
                          :label="
                            visibilityComparisonLabel(
                              tableColumnVisibilityFields(tableField, column),
                              column.visibleIf.field,
                            )
                          "
                          @update:model-value="
                            patchTableColumn(tableField, column, {
                              visibleIf: { field: column.visibleIf.field, value: $event },
                            })
                          "
                        />
                      </div>
                    </div>
                    <div
                      v-if="column.control === 'address'"
                      class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                    >
                      <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        Preview (Province / District / Local Level / Ward / Tole / House No.)
                      </p>
                      <AddressFields
                        :model-value="{
                          province_id: '',
                          district_id: '',
                          local_level_id: '',
                          ward_no: '',
                          tole: '',
                          house_no: '',
                        }"
                        disabled
                        :hide-house-no="isContractorsAllRiskEngineering"
                      />
                    </div>
                    <div
                      v-if="column.control === 'property_rates'"
                      class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                    >
                      <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        Preview (Risk Nature / Property Rate)
                      </p>
                      <PolicyRiskRateFields
                        :model-value="{ risk_nature_id: '', property_rate_id: '' }"
                      />
                    </div>
                    <div
                      v-if="column.control === 'currency_exchange'"
                      class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                    >
                      <p class="mb-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        Preview (Currency / Exchange Rate)
                      </p>
                      <CurrencyExchangeFields
                        :model-value="normalizeCurrencyExchangeValue(column.defaultValue)"
                        @update:model-value="
                          patchTableColumn(tableField, column, { defaultValue: $event })
                        "
                      />
                    </div>
                    <div class="flex justify-end">
                      <button
                        type="button"
                        class="text-sm font-medium text-red-600 underline hover:text-red-500"
                        @click="removeTableColumnField(tableField, column)"
                      >
                        remove
                      </button>
                    </div>
                  </div>
                </div>
                <div
                  v-if="!(tableField.columns || []).length"
                  class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500 dark:border-gray-700 lg:col-span-3"
                >
                  No fields yet. Click "Add Field" below.
                </div>
              </div>

              <div class="flex justify-end mt-2">
                <AppButton variant="secondary" @click="addTableColumnField(tableField)"
                  >Add Field/Column
                </AppButton>
              </div>
              <div
                v-if="showTableValuesPreview"
                class="mt-4 space-y-3 pt-4 border-t border-gray-100 dark:border-gray-800"
              >
                <div class="flex items-center justify-between gap-3">
                  <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                    Set Default Values
                  </p>
                  <AppButton variant="secondary" @click="howItWorks"
                    >How Table and Formula Works ?</AppButton
                  >
                </div>
                <PolicyTableFieldEditor
                  :field="tableField"
                  :record="previewRecord"
                  :visibility-fields="nonTableFormFields"
                  :is-property-insurance-product="isPropertyInsuranceProduct"
                  :hide-auto-total="false"
                  :show-numeric-totals="true"
                  :authoring-mode="true"
                  :formula-options="policyFieldOptions"
                  :formula-values="previewFormulaValues"
                  :sn-offset="0"
                  :build-global-context="buildGlobalContext"
                  :build-resolved-global-rows="buildResolvedGlobalRows"
                  :is-marine-insurance-class="isMarineInsuranceClass"
                  :rows-total="tableFieldTotalSumInsured(tableField)"
                  :table-field-row-value="tableFieldRowValue"
                  :update-table-field-row-value="updateTableFieldRowValue"
                  :table-field-row-extra-value="tableFieldRowExtraValue"
                  :update-table-field-row-extra-value="updateTableFieldRowExtraValue"
                  :table-column-options-for="tableColumnOptionsFor"
                  :table-has-marine-middle-column="tableHasMarineMiddleColumn"
                  :ensure-rows="ensureTableFieldValue"
                  :add-row="addPreviewRow"
                  :remove-row="removePreviewRow"
                  :sum-insured-column-for="sumInsuredColumnFor"
                  :show-add-row-setting="true"
                  @update:allow-add-row="patchProductField(tableField, { allowAddRow: $event })"
                />
              </div>
            </AppCard>
          </section>

          <div
            v-if="rateScope.department_id && rateScope.product_id && activeTab === 'product-form'"
            class="fixed bottom-6 right-6 z-50 flex flex-col gap-3"
          >
            <AppButton v-if="!isTableSectionVisible" variant="secondary" @click="addProductField"
              >Add Field</AppButton
            >
            <AppButton
              variant="primary"
              class="shadow-lg"
              :loading="tabSaveState['product-form'].status === 'saving'"
              @click="saveProductFormFieldsWithDefaults"
            >
              Save Form Builder
            </AppButton>
          </div>
        </section>

        <AppTeleport
          v-model="resetDepartmentDefaultsConfirmOpen"
          title="Reset Department Defaults"
          size="sm"
        >
          <div class="space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-300">
              Clear the department default form fields for
              <strong>{{ selectedRateProduct?.department?.name || 'this department' }}</strong
              >? Products here will then fall back to their product/class built-in defaults (or no
              fields until ones are set).
            </p>
            <div class="flex justify-end gap-2">
              <AppButton variant="ghost" @click="resetDepartmentDefaultsConfirmOpen = false"
                >Cancel
              </AppButton>
              <AppButton variant="danger" @click="confirmResetDepartmentDefaults"
                >Reset Department Defaults
              </AppButton>
            </div>
          </div>
        </AppTeleport>

        <!-- how it works -->
        <AppTeleport v-model="showHelp" title="How Table and Formula Works" size="md">
          <div class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
            <div>
              <p class="font-semibold mb-1">Referencing a row</p>
              <p>
                <code>$1</code>, <code>$2</code>, <code>$3</code>... refers to the row's
                <strong>SN number</strong>.
              </p>
            </div>

            <div>
              <p class="font-semibold mb-1">First column (Sum Insured)</p>
              <p>
                Just use <code>$1</code>, <code>$2</code> etc. — it picks up that row's first column
                value automatically.
              </p>
              <p class="text-xs text-gray-500">Example: <code>$1+$2</code></p>
            </div>

            <div>
              <p class="font-semibold mb-1">Other columns (e.g. Deductible)</p>
              <p>Specify the column name after a dot: <code>$1.sum_insured</code></p>
              <p class="text-xs text-gray-500">
                Example: <code>($1.sum_insured+$2.sum_insured)*$3.sum_insured%</code>
              </p>
            </div>

            <div>
              <p class="font-semibold mb-1">Arithmetic</p>
              <p>
                Supports <code>+ - * /</code> and <code>()</code> for grouping, just like normal
                math.
              </p>
            </div>

            <div>
              <p class="font-semibold mb-1">Sum a range of rows</p>
              <p>Use <code>sum($5:$11)</code> to add up SN 5 through SN 11.</p>
            </div>
          </div>
        </AppTeleport>
        <section
          v-if="rateScope.department_id && rateScope.product_id && activeTab === 'schedule'"
          :class="sectionClass"
          class="space-y-4"
        >
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                Product Schedule Settings
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                Saved per product and used for every client policy schedule.
              </p>
            </div>
            <div class="flex items-center gap-3">
              <AppButton
                variant="primary"
                :loading="tabSaveState['schedule'].status === 'saving'"
                @click="saveProductScheduleSettings"
              >
                Save Schedule Settings
              </AppButton>
            </div>
          </div>

          <div class="flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-900">
            <button
              type="button"
              class="cursor-pointer rounded-md px-4 py-2 text-sm font-semibold transition"
              :class="
                activeProductScheduleTab === 'schedule-settings'
                  ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                  : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
              "
              @click="activeProductScheduleTab = 'schedule-settings'"
            >
              Schedule Form Settings
            </button>
            <button
              type="button"
              class="cursor-pointer rounded-md px-4 py-2 text-sm font-semibold transition"
              :class="
                activeProductScheduleTab === 'schedule-4-notes'
                  ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                  : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
              "
              @click="activeProductScheduleTab = 'schedule-4-notes'"
            >
              Schedule 4 Notes
            </button>
            <button
              type="button"
              class="cursor-pointer rounded-md px-4 py-2 text-sm font-semibold transition"
              :class="
                activeProductScheduleTab === 'schedule-6-notes'
                  ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                  : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
              "
              @click="activeProductScheduleTab = 'schedule-6-notes'"
            >
              Schedule 6 Notes
            </button>
          </div>

          <PolicyFormFieldsEditor
            v-if="activeProductScheduleTab === 'schedule-settings'"
            v-model="policyFormFieldRows"
          />
          <Schedule4PolicyFieldsEditor
            v-else-if="activeProductScheduleTab === 'schedule-4-notes'"
            :values="productScheduleSettings"
            :show-limits="false"
            @update-field="updateProductScheduleSetting"
          />
          <Schedule6NotesEditor
            v-else-if="activeProductScheduleTab === 'schedule-6-notes'"
            v-model="productScheduleSettings.schedule6_notes"
          />
        </section>
        <TravelBenefitRateTable
          v-if="rateScope.department_id && rateScope.product_id && activeTab === 'risk' && isTravelInsuranceProduct"
          v-model:rows="riskPremium"
          :plans="travelPlanOptions"
        />
        <CalculationForm
          ref="rateFormRef"
          v-if="rateScope.department_id && rateScope.product_id && activeTab === 'risk' && !isTravelInsuranceProduct"
          v-model:rows="riskPremium"
          mode="setting"
          :linked-field-options="numericFieldOptions"
          :linked-field-sort-options="numericSortOptions"
          :formula-field-options="policyFieldOptions"
          :formula-options="formulaHeadingOptions"
          :department-setting-values="calculationScalarValues"
          :marine-goods-options="marineGoodsOptions"
          :can-manage-marine-rates="isMarineInsuranceClass"
          @reorder:rows="reorderRiskPremium"
          @editing-rates="isEditingMarineRates = $event"
        />
        <PolicyAgeGroupRateSettings
          v-if="
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'risk' &&
            !isEditingMarineRates &&
            summarySettings
          "
          :model-value="summarySettings.age_group_rate"
          :table-fields="tableFormFields"
          :saving="summarySaving"
          @update:model-value="summarySettings.age_group_rate = $event"
          @save="saveProductSummarySettings($event)"
        />
        <div
          v-if="
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'risk' &&
            !isEditingMarineRates
          "
          class="flex items-center justify-between gap-3 pb-4"
        >
          <label class="flex items-center gap-2 text-xs font-medium">
            <input type="checkbox" v-model="productScheduleSettings.allow_installment" />
            Allow Installment
          </label>
          <label class="mr-auto flex items-center gap-2 text-xs font-medium">
            <input
              type="checkbox"
              v-model="productScheduleSettings.allow_endorsement_manual_calculation"
            />
            Allow manual calculation for endorsement policies
          </label>
          <div class="flex items-center gap-3">
            <AppButton variant="secondary" @click="addRateGroup">Add Group</AppButton>
            <AppButton variant="success" @click="addRateRow">Add Field</AppButton>
          </div>
        </div>
        <InstallmentScheduleBuilder
          v-if="
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'risk' &&
            productScheduleSettings.allow_installment
          "
          v-model="productScheduleSettings.installment_schedule"
          :field-options="installmentRowCountFieldOptions"
          :key="JSON.stringify(installmentRowCountFieldOptions.map((f) => f.value))"
          :premium-field-options="
            riskPremium
              .filter((r) => r.row_type === 'field')
              .map((r) => ({ value: r.field_key, label: r.risk_description }))
          "
          class="mb-20"
        />
        <div
          v-if="
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'risk' &&
            !isEditingMarineRates
          "
          class="fixed inset-x-3 bottom-3 z-50 sm:inset-x-auto sm:bottom-6 sm:right-6"
        >
          <AppButton
            variant="primary"
            class="shadow-lg"
            :loading="
              tabSaveState['risk'].status === 'saving' ||
              tabSaveState['schedule'].status === 'saving'
            "
            @click="saveRatesAndSchedule"
          >
            Save Rates
          </AppButton>
        </div>
        <PolicyPremiumSummarySettings
          v-if="
            rateScope.department_id &&
            rateScope.product_id &&
            activeTab === 'summary' &&
            summarySettings
          "
          v-model="summarySettings"
          :rows="riskPremium"
          :formula-field-options="numericFieldOptions"
          :formula-options="formulaHeadingOptions"
          :loading="summaryLoading"
          :saving="summarySaving"
          @save="saveProductSummarySettings"
        />
        <section
          v-if="rateScope.department_id && rateScope.product_id && activeTab === 'formula'"
          :class="sectionClass"
        >
          <FormulaBuilder
            :is-marine-insurance-class="isMarineInsuranceClass"
            :is-travel-insurance-product="isTravelInsuranceProduct"
            :lookup-formula-rules="lookupFormulaRules"
            :policy-field-options="policyFieldOptions"
            :marine-goods-options="marineGoodsOptions"
            :formula-sections="formulaSections"
            :formula-detail-rows="formulaDetailRows"
            :custom-formula-rules="customFormulaRules"
            :formula-link-field-options="formulaLinkFieldOptions"
            :save-loading="tabSaveState['formula'].status === 'saving'"
            v-model:formula-modal-open="formulaModalOpen"
            :custom-formula-draft="customFormulaDraft"
            @add-lookup-rule="addLookupFormulaRule"
            @patch-lookup-config="patchLookupConfig"
            @rename-lookup-rule="renameLookupRule"
            @remove-lookup-rule="removeLookupRule"
            @open-modal="handleOpenFormulaModal"
            :formula-builder-help-open="formulaBuilderHelpOpen"
            :formula-delete-confirm-open="formulaDeleteConfirmOpen"
            @update:formula-builder-help-open="formulaBuilderHelpOpen = $event"
            @update:formula-delete-confirm-open="formulaDeleteConfirmOpen = $event"
            @help="formulaBuilderHelpOpen = true"
            @confirm-remove-rule="confirmRemoveFormulaRule"
            @scroll-to="scrollToFormula"
            @remove-rule="removeFormulaRule"
            @add-tier="addFormulaRuleTier"
            @remove-tier="removeFormulaRuleTier"
            @patch-rule="patchFormulaRule"
            @patch-config="patchFormulaConfig"
            @patch-tier="patchFormulaTier"
            @save="saveFormulaRules"
            @close-modal="closeFormulaModal"
            @add-draft-tier="addFormulaDraftTier"
            @remove-draft-tier="removeFormulaDraftTier"
            @add-draft-direct-value-row="addFormulaDraftDirectValueRow"
            @remove-draft-direct-value-row="removeFormulaDraftDirectValueRow"
            @save-draft="saveFormulaDraft"
          />
        </section>
      </template>

      <AppTeleport v-model="removeAllFieldsConfirmOpen" title="Remove All Fields" size="md">
        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
          <p>This removes all fields from this product information form only.</p>
          <p>
            Existing policies, saved values, and formulas that reference these field keys will
            continue to work as before.
          </p>
        </div>
        <template #footer>
          <AppButton type="button" variant="secondary" @click="removeAllFieldsConfirmOpen = false"
            >Cancel</AppButton
          >
          <AppButton type="button" variant="danger" @click="confirmRemoveAllProductFields"
            >Remove All</AppButton
          >
        </template>
      </AppTeleport>
      <AppTeleport v-model="multiViewModalOpen" title="Select Fields For Property Form" size="md">
        <AppInput v-model="multiViewSearch" placeholder="Search fields..." class="mb-3" />
        <div class="max-h-96 space-y-2 overflow-y-auto">
          <label
            v-for="field in filteredMultiViewFields"
            :key="field.ui_key"
            class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-700"
          >
            <input
              type="checkbox"
              :checked="field.multi_view_fields === 1"
              @change="toggleMultiViewField(field, $event.target.checked)"
            />
            {{ field.label }}
          </label>
        </div>
        <template #footer>
          <AppButton
            variant="primary"
            :loading="tabSaveState['product-form'].status === 'saving'"
            @click="saveMultiViewFields"
            >Done</AppButton
          >
        </template>
      </AppTeleport>
      <AppTeleport
        v-model="sumInsuredLimitModalOpen"
        title="Select Sum Insured Limit Field"
        size="md"
      >
        <AppInput
          v-model="sumInsuredLimitSearch"
          placeholder="Search numeric fields..."
          class="mb-3"
        />
        <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
          Select the numeric field or table column that represents this class's total sum insured.
          This setting is optional.
        </p>
        <div class="max-h-96 space-y-2 overflow-y-auto">
          <label
            v-for="candidate in filteredSumInsuredLimitFields"
            :key="candidate.key"
            class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-700"
          >
            <input
              type="radio"
              name="sum-insured-limit-field"
              :checked="candidate.field.sum_insured_limit_field === 1"
              @change="selectSumInsuredLimitField(candidate)"
            />
            <span class="min-w-0">
              <span class="block truncate">{{ candidate.label }}</span>
              <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{
                candidate.tableField ? `Table column - ${candidate.value}` : candidate.value
              }}</span>
            </span>
          </label>
          <p
            v-if="!filteredSumInsuredLimitFields.length"
            class="rounded-md border border-dashed border-gray-300 px-3 py-4 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
          >
            No eligible numeric input fields or table columns found.
          </p>
        </div>
        <template #footer>
          <AppButton type="button" variant="secondary" @click="selectSumInsuredLimitField()"
            >Clear Selection</AppButton
          >
          <AppButton
            variant="primary"
            :loading="tabSaveState['product-form'].status === 'saving'"
            @click="saveSumInsuredLimitField"
            >Done</AppButton
          >
        </template>
      </AppTeleport>
      <AppTeleport
        v-model="propertyParentModalOpen"
        title="Select Property Parent Fields"
        size="md"
      >
        <AppInput v-model="propertyParentSearch" placeholder="Search fields..." class="mb-3" />
        <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
          Select parent fields and mark one input as the property tab count.
        </p>
        <div class="max-h-96 space-y-2 overflow-y-auto">
          <div
            v-for="field in filteredPropertyParentFields"
            :key="field.ui_key"
            class="flex items-center justify-between gap-3 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-700"
          >
            <label class="flex min-w-0 flex-1 items-center gap-2">
              <input
                type="checkbox"
                :checked="field.property_parent_fields === 1"
                @change="togglePropertyParentField(field, $event.target.checked)"
              />
              <span class="truncate">{{ field.label }}</span>
            </label>
            <label
              v-if="['input', 'select'].includes(field.control)"
              class="flex shrink-0 items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400"
              title="Use this field's value to create Property 1, Property 2, and subsequent tabs"
            >
              <input
                type="checkbox"
                :checked="field.property_repeat_count === 1"
                @change="togglePropertyRepeatCountField(field, $event.target.checked)"
              />
              Tab count
            </label>
          </div>
        </div>
        <template #footer>
          <AppButton
            variant="primary"
            :loading="tabSaveState['product-form'].status === 'saving'"
            @click="savePropertyParentFields"
            >Done</AppButton
          >
        </template>
      </AppTeleport>
      <AppTeleport v-model="sectionModalOpen" title="Create Section" size="md">
        <div class="space-y-4">
          <div
            v-if="policySections.length"
            class="flex flex-wrap gap-2 border-b pb-3 dark:border-gray-700"
          >
            <AppButton
              v-for="section in policySections"
              :key="section.value"
              type="button"
              size="sm"
              :variant="editingSectionValue === section.value ? 'primary' : 'secondary'"
              @click="editSection(section)"
            >
              {{ section.label }}
            </AppButton>
            <AppButton type="button" size="sm" variant="ghost" @click="startNewSection">
              New Section
            </AppButton>
          </div>
          <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-3">
            <AppInput
              v-model="sectionDraft.name"
              label="Section Name"
              placeholder="e.g. Vehicle Details"
            />
            <AppInput v-model="sectionDraft.sort_order" type="number" label="Sort order" />
          </div>
          <div
            class="rounded-md border border-sky-200 bg-sky-50/40 p-3 dark:border-sky-800 dark:bg-sky-950/20"
          >
            <p class="mb-2 text-xs font-semibold text-gray-600 dark:text-gray-300">
              Fields in this section
            </p>
            <div v-if="sectionDraft.fields.length" class="mb-3 flex flex-wrap gap-2">
              <span
                v-for="field in availableSectionFields.filter((item) =>
                  sectionDraft.fields.includes(item.value),
                )"
                :key="field.value"
                class="rounded-full bg-sky-100 px-2 py-1 text-xs text-sky-700 dark:bg-sky-900/50 dark:text-sky-200"
                >{{ field.label }}</span
              >
            </div>
            <p v-else class="mb-3 text-xs text-gray-500">No fields selected.</p>
            <AppButton
              type="button"
              size="sm"
              variant="secondary"
              @click="showSectionFieldPicker = !showSectionFieldPicker"
            >
              {{ showSectionFieldPicker ? 'Hide Fields' : 'Add Field' }}
            </AppButton>
          </div>
          <div v-if="showSectionFieldPicker" class="max-h-80 space-y-2 overflow-y-auto">
            <label
              v-for="field in availableSectionFields"
              :key="field.ui_key || field.value"
              class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-700"
            >
              <input
                type="checkbox"
                :checked="sectionDraft.fields.includes(field.value)"
                @change="toggleSectionField(field, $event.target.checked)"
              />
              <span>{{ field.label }}</span>
            </label>
          </div>
        </div>
        <template #footer>
          <AppButton variant="ghost" @click="sectionModalOpen = false">Cancel</AppButton>
          <AppButton v-if="editingSectionValue" variant="danger" @click="deleteSection"
            >Delete Section</AppButton
          >
          <AppButton variant="primary" @click="saveSection">Save Section</AppButton>
        </template>
      </AppTeleport>
    </div>

    <div
      v-if="
        !props.embedded &&
        rateScope.department_id &&
        rateScope.product_id &&
        activeTab === 'templates' &&
        !tabLoading &&
        !subTabLoading
      "
    >
      <WarrantiesSetting
        :template-form="templateForm"
        :template-field-options="templateFieldOptions"
        :templates="templates"
        :template-columns="templateColumns"
        :field-options="policyFieldOptions"
        :default-language="defaultTemplateLanguage"
        :saving="tabSaveState['templates'].status === 'saving'"
        :section-class="sectionClass"
        @save="saveTemplate"
        @edit="editTemplate"
        @delete="deleteOption"
      />
    </div>
  </AppCard>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;700&display=swap');
</style>
