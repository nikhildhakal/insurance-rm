<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import CalculationForm from '@/components/policies/CalculationForm.vue'
import InstallmentScheduleTable from '@/components/policies/InstallmentScheduleTable.vue'
import TravelRiskPremiumTable from '@/components/policies/TravelRiskPremiumTable.vue'
import api from '@/lib/axios'
import { calculatePolicyPeriodDuration } from '@/lib/policyEffectiveDuration'
const props = defineProps({
    embedded: { type: Boolean, default: false },
    activeStep: { type: Number, default: 1 },
    policy: { type: Object, required: true },
    departmentName: { type: String, default: '' },
    productName: { type: String, default: '' },
    isMotorcycleProduct: { type: Boolean, default: false },
    isTravelInsuranceProduct: { type: Boolean, default: false },
    riskPremiumLoading: { type: Boolean, default: false },
    riskPremium: { type: Array, required: true },
    classFields: { type: Array, default: () => [] },
    numericFieldOptions: { type: Array, required: true },
    numericFieldSortOptions: { type: Array, required: true },
    policyFieldOptions: { type: Array, required: true },
    formulaHeadingOptions: { type: Array, required: true },
    fixedLookupValues: { type: Object, default: () => ({}) },
    fixedLookupsReady: { type: Boolean, default: false },
    fixedLookupsLoading: { type: Boolean, default: false },
    fixedLookupsError: { type: String, default: '' },
    marineGoodsOptions: { type: Array, default: () => [] },
    saving: { type: Boolean, default: false },
    productScheduleSettings: { type: Object, default: () => ({}) },
    mainGridNonTableFields: { type: Array, default: () => [] },
})

const localRateFormRef = ref(null)
const departmentSettingValues = ref({})
const departmentSettingsLoading = ref(false)
const departmentSettingsError = ref('')
let departmentSettingsRequest = 0
const calculationScalarValues = computed(() => ({
  ...departmentSettingValues.value,
  ...props.fixedLookupValues,
}))
const lookupValuesLoading = computed(
  () => !props.fixedLookupsReady || props.fixedLookupsLoading,
)
const emit = defineEmits(['prev', 'next', 'schedule-rows', 'calculation-rows', 'goto-field'])
defineExpose({
  calculatedRows: () => localRateFormRef.value?.calculatedRows?.() || [],
})

const PASSTHROUGH_FIELD_KEYS = new Set(['ownership_transfer_charge'])
const POLICY_SELECTION_KEYS = new Set(['department_id', 'product_id'])
const referencedSettingKeys = computed(() => {
  const keys = new Set()
  const usedFormulaKeys = new Set()
  props.riskPremium.forEach((row) => {
    const source = `${row.risk_description || ''} ${row.custom_formula_expression || ''}`
    for (const match of source.matchAll(/@((?:settings_|lookup_)[A-Za-z0-9_]+)/g)) {
      keys.add(match[1])
    }
    for (const match of source.matchAll(/#([A-Za-z_][A-Za-z0-9_]*)/g)) {
      usedFormulaKeys.add(match[1])
    }
    if (row.selected_formula_key) usedFormulaKeys.add(row.selected_formula_key)
  })
  props.formulaHeadingOptions
    .filter((formula) =>
      [formula.value, formula.field_key, formula.token_key].some((key) =>
        usedFormulaKeys.has(key),
      ),
    )
    .forEach((formula) => {
      const candidates = [
        formula.input_key,
        formula.formula_config?.match_field,
        formula.formula_config?.column_field,
      ]
      candidates.forEach((key) => {
        if (/^(?:settings_|lookup_)/.test(String(key || ''))) keys.add(String(key))
      })
    })
  return [...keys]
})
const missingSettingKeys = computed(() =>
  referencedSettingKeys.value.filter(
    (key) => !Object.prototype.hasOwnProperty.call(calculationScalarValues.value, key),
  ),
)
const departmentSettingsBlockingMessage = computed(() => {
  if (departmentSettingsError.value) return departmentSettingsError.value
  if (props.fixedLookupsError) return props.fixedLookupsError
  if (!missingSettingKeys.value.length) return ''
  return `Configure these lookup/settings values before calculating: ${missingSettingKeys.value.join(', ')}`
})

async function loadDepartmentSettingValues() {
  const departmentId = props.policy.department_id
  const requestId = ++departmentSettingsRequest
  departmentSettingsError.value = ''
  if (!departmentId) {
    if (Object.keys(departmentSettingValues.value).length) departmentSettingValues.value = {}
    return
  }

  departmentSettingsLoading.value = true
  try {
    const { data } = await api.get('/api/policy/department-lookup-settings', {
      params: { department_id: departmentId },
    })
    if (requestId !== departmentSettingsRequest) return
    departmentSettingValues.value = Object.fromEntries(
      (data || []).map((setting) => [
        `settings_${setting.key}`,
        Number.isFinite(Number(setting.value)) ? Number(setting.value) : 0,
      ]),
    )
  } catch (error) {
    if (requestId !== departmentSettingsRequest) return
    departmentSettingsError.value =
      error.response?.data?.message || 'Could not load department settings.'
  } finally {
    if (requestId === departmentSettingsRequest) departmentSettingsLoading.value = false
  }
}

watch(() => props.policy.department_id, loadDepartmentSettingValues, { immediate: true })
const calculationTypeOptions = [
    { value: 'annual', label: 'Annual' },
    { value: 'pro_rata', label: 'Pro-rata' },
    { value: 'short_period', label: 'Short period' },
]
const annualOnlyProduct = computed(() => {
    const name = String(props.productName).toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim()
    return [
        'all marine insurance policy',
        'aviation hull liability spare parts insurance policy',
    ].includes(name)
})
// Motorcycle Third Party: fresh and renewal policies are annual only; endorsements keep every period type.
const annualOnlyCover = computed(() => {
    const policy = props.policy
    if (policy.is_approved || !/motor ?cycle/i.test(props.productName)) return false
    if (policy.endorsement_type || !['', 'fresh_policy', 'renewal_policy'].includes(policy.policy_type || '')) return false
    const key = Object.keys(policy).find((k) => /^motorcycle_insurance_type(_\d+)?$/.test(k) && policy[k])
    return /^third[\s_-]*party$/i.test(String(policy[key] || ''))
})
const annualOnly = computed(() => annualOnlyProduct.value || annualOnlyCover.value)
const policyPeriodDays = computed(() => {
    const fromDates = calculatePolicyPeriodDuration(
        props.policy.policy_period_from,
        props.policy.policy_period_to,
    ).elapsedDays
    if (fromDates > 0) return fromDates
    const stored = Number(props.policy.policy_period_days)
    return Number.isFinite(stored) && stored > 0 ? stored : 0
})
const underOneYear = computed(() => policyPeriodDays.value > 0 && policyPeriodDays.value < 365)
const visibleCalculationTypeOptions = computed(() => {
    if (annualOnly.value) return calculationTypeOptions.slice(0, 1)
    return underOneYear.value ? calculationTypeOptions.slice(1) : calculationTypeOptions
})
watch(() => props.policy.calculation_type, (value) => {
    if (!value) props.policy.calculation_type = 'annual'
}, { immediate: true })
watch(policyPeriodDays, (days) => {
    props.policy.policy_period_days = days || ''
    if (days === 365) props.policy.calculation_type = 'annual'
}, { immediate: true })
watch(annualOnly, (only) => {
    if (only) props.policy.calculation_type = 'annual'
}, { immediate: true })
// Under a year there is no annual premium: default to pro-rata (annual x days / 365).
watch([underOneYear, () => props.policy.calculation_type, annualOnly], () => {
    if (underOneYear.value && !annualOnly.value && props.policy.calculation_type === 'annual') {
        props.policy.calculation_type = 'pro_rata'
    }
}, { immediate: true })
const calculationModeOptions = [
    { value: 'automatic', label: 'Automatic' },
    { value: 'manual', label: 'Manual' },
]
const ENDORSEMENT_POLICY_TYPES = [
  'endorsement',
  'additional_policy',
  'refund_policy',
  'cancellation_policy',
  'ownership_transfer',
  'nil_endorsement',
]
const isEndorsement = computed(
  () =>
    Boolean(props.policy.endorsement_type) ||
    ENDORSEMENT_POLICY_TYPES.includes(props.policy.policy_type),
)
const calculationModeDisabled = computed(
  () =>
    !(isEndorsement.value && props.productScheduleSettings.allow_endorsement_manual_calculation !== false) &&
    ['motor', 'property', 'agriculture'].some((name) =>
      String(props.departmentName).toLowerCase().includes(name),
    ),
)
// Endorsements are not forced back: their setting may still be loading over a saved manual mode.
watch(calculationModeDisabled, (disabled) => {
  if (disabled && !isEndorsement.value) props.policy.calculation_mode = 'automatic'
}, { immediate: true })

onMounted(() => {

})

function onCalculationRows(rows) {

  const riskPremiumByKey = new Map(props.riskPremium.map((row) => [row.field_key, row]))
  rows.forEach((row) => {
    if (
      row.field_key &&
      !PASSTHROUGH_FIELD_KEYS.has(row.field_key) &&
      !POLICY_SELECTION_KEYS.has(row.field_key)
    ) {
      const next = Number(row.premium_amount || 0)
      if (props.policy[row.field_key] !== next) {
        props.policy[row.field_key] = next
      }
    }
    const target = riskPremiumByKey.get(row.field_key)
    if (target) {
      // A hidden row drops its typed amount, so it recalculates when shown again.
      if (row.showif_hidden && target.amount_edited) target.amount_edited = false
      if (target.premium_amount !== row.premium_amount) target.premium_amount = row.premium_amount
      const nextRate = row.rate_formula_type === 'custom_formula' ? (row.rate ?? target.rate) : row.rate
      if (target.rate !== nextRate) target.rate = nextRate
      if (target.risk_description_resolved !== row.risk_description_resolved) {
        target.risk_description_resolved = row.risk_description_resolved
      }
    }
  })
  emit('calculation-rows', rows)
}
</script>

<template>
    <section v-show="!embedded || activeStep === 3" class="rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <p class="min-w-0 flex-1 text-sm font-semibold text-gray-700 dark:text-gray-300">Risk & Premium Calculation</p>
            <div class="flex shrink-0 flex-wrap items-end justify-end gap-2">
                <div v-if="!isTravelInsuranceProduct" class="w-40 shrink-0">
                    <AppSelect
                        v-model="policy.calculation_mode"
                        label="Calculation Type"
                        :options="calculationModeOptions"
                        :disabled="calculationModeDisabled"
                        :searchable="false"
                        :sort-options="false"
                    />
                </div>
                <div v-if="!isTravelInsuranceProduct" class="w-44 shrink-0">
                    <AppSelect
                        v-model="policy.calculation_type"
                        label="Policy Period Type"
                        :options="visibleCalculationTypeOptions"
                        :searchable="false"
                        :sort-options="false"
                    />
                </div>
                <AppButton type="button" variant="secondary" @click="emit('prev')">Back</AppButton>
                <AppButton
                    type="button"
                    :disabled="riskPremiumLoading || departmentSettingsLoading || lookupValuesLoading || Boolean(departmentSettingsBlockingMessage)"
                    @click="emit('next')"
                >Next</AppButton>
            </div>
        </div>

        <div v-if="policy.department_id && policy.product_id">
            <div v-if="riskPremiumLoading || departmentSettingsLoading || lookupValuesLoading" class="flex justify-center items-center py-8">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-sky-600"></div>
            </div>
            <div
                v-else-if="departmentSettingsBlockingMessage"
                class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>{{ departmentSettingsBlockingMessage }}</span>
                    <AppButton v-if="departmentSettingsError" type="button" variant="secondary" size="sm" @click="loadDepartmentSettingValues">
                        Retry
                    </AppButton>
                </div>
            </div>
            <TravelRiskPremiumTable
                v-if="isTravelInsuranceProduct"
                :rows="riskPremium"
                :policy="policy"
                :formula-options="formulaHeadingOptions"
                @calculation-rows="onCalculationRows"
            />
            <CalculationForm
                v-else
                ref="localRateFormRef"
                :rows="riskPremium"
                :policy="policy"
                mode="management"
                :linked-field-options="numericFieldOptions"
                :linked-field-sort-options="numericFieldSortOptions"
                :formula-field-options="policyFieldOptions"
                :formula-options="formulaHeadingOptions"
                :department-setting-values="calculationScalarValues"
                :marine-goods-options="marineGoodsOptions"
                :class-fields="classFields"
                @goto-field="emit('goto-field', $event)"
                @calculation-rows="onCalculationRows"
                @schedule-rows="emit('schedule-rows', $event)"
            />
           <InstallmentScheduleTable
                v-if="!riskPremiumLoading && !departmentSettingsLoading && !lookupValuesLoading && !departmentSettingsBlockingMessage && productScheduleSettings.allow_installment"
                :policy="policy"
                :config="productScheduleSettings.installment_schedule"
                :fields="mainGridNonTableFields"
                class="mt-4"
            />
        </div>
        <p v-else class="text-sm text-gray-500">No formula rules found for this product.</p>
    </section>
</template>
