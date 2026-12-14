import { computed, ref, reactive, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { usePolicyRateRows } from './usePolicyRateRows'
import {
  defaultFormulaKeys,
  normalizeFieldKey,
} from '@/lib/policyUtils'

function createFormulaDraft(sortOrder = 1) {
  return {
    field_key: '',
    particular: '',
    input_key: '',
    match_field: '',
    column_field: '',
    column_map: {},
    rule_type: 'tier',
    sort_order: sortOrder,
    formula_config: {
      dimensions: [],
      conditions: [],
      conditional_field: '',
      conditional_tables: {},
      tiers: [],
      direct_values: [],
      column_labels: {
        min: 'Min',
        max: 'Max',
        amount: 'Premium Amount',
      },
      direct_value_labels: {
        value: 'Value',
        amount: 'Premium Amount',
      },
    },
  }
}

export function usePolicyFormulaBuilder(
  rateScope,
  numericFieldOptions,
  policyFieldOptions,
  setSaveState,
) {
  const formulaRules = ref([])
  const formulaModalOpen = ref(false)
  const formulaBuilderHelpOpen = ref(false)
  const formulaDeleteConfirmOpen = ref(false)
  const formulaRulePendingDelete = ref(null)
  const travelAutoInitialized = ref(false)
  const customFormulaDraft = reactive(createFormulaDraft())

  const { displayRule, apiRule } = usePolicyRateRows(formulaRules)

  const formulaSections = computed(() =>
    [
      {
        key: 'cc_of_motorcycle',
        title: 'CC Wise Premium Calculation',
        note: 'Use cubic capacity tiers and keep the premium rate visible.',
      },
      {
        key: 'additional_premium_for_vehicle_years_old',
        title: 'Old Year Loading',
        note: 'Use vehicle age, not manufacturing year, for loading bands.',
      },
      {
        key: 'discount_on_voluntary_excess',
        title: 'Voluntary Excess',
        note: 'Keep the amount and discount rate together.',
      },
      {
        key: 'no_claim_discount_for_years',
        title: 'No Claim Year',
        note: 'Tier the discount by no-claim history.',
      },
    ]
      .map((section) => ({
        ...section,
        rule: formulaRules.value.find((rule) => rule.field_key === section.key),
      }))
      .filter((section) => section.rule),
  )

  const formulaDetailRows = computed(() =>
    formulaRules.value
      .filter((rule) => rule.field_key && rule.particular)
      .map((rule) => ({
        key: rule.field_key,
        heading: rule.particular,
        type: rule.rule_type === 'multi_condition' ? 'Advanced Conditions' : rule.rule_type === 'fixed' ? 'Direct Value' : 'Range',
        linked:
          formulaLinkFieldOptions.value.find((field) => field.value === rule.input_key)?.label ||
          rule.input_key ||
          '-',
      })),
  )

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
  const customFormulaRules = computed(() =>
    formulaRules.value.filter(
      (rule) => !defaultFormulaKeys.includes(rule.field_key) && rule.rule_type !== 'lookup',
    ),
  )
  const formulaLinkFieldOptions = computed(() =>
    policyFieldOptions.value
      .filter(
        (field) =>
          !field.fixed_lookup &&
          !['policy_period_from', 'policy_period_to'].includes(field.value),
      )
      .map((field) => ({
      value: field.value,
      label: field.label || field.name || field.value,
      control: field.control,
      options: field.options,
      type: field.type,
      })),
  )
  const formulaDefaultFieldOptions = (field) => {
    const numericTarget = field?.type === 'number' || Boolean(field?.numeric)
    return policyFieldOptions.value.filter(
      (option) =>
        option.value !== field.value &&
        (!option.fixed_lookup || Boolean(option.numeric) === numericTarget),
    )
  }

  function scrollToFormula(key) {
    document
      .getElementById(`formula-${key}`)
      ?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  function nextFormulaSortOrder() {
    return (
      formulaRules.value.reduce((max, rule) => Math.max(max, Number(rule.sort_order || 0)), 0) + 1
    )
  }

  function resetFormulaDraft() {
    Object.assign(customFormulaDraft, createFormulaDraft(nextFormulaSortOrder()))
  }

  function openFormulaModal() {
    console.error('[Travel formula add opened]', { fields: policyFieldOptions.value.filter((field) => /plan|area|age|period|day/i.test(String(field.label || field.value))) })
    resetFormulaDraft()
    const travelFields = policyFieldOptions.value
    const isTravelMatrix = ['plan', 'area', 'age'].every((label) => travelFields.some((field) => String(field.label || '').toLowerCase() === label)) && travelFields.some((field) => /no.?\s*of\s*days|policy.?period.?days/i.test(String(field.label || '')))
    if (isTravelMatrix) {
      customFormulaDraft.particular = 'Travel Premium Matrix'
      customFormulaDraft.input_key = '__manual__'
      customFormulaDraft.rule_type = 'multi_condition'
      customFormulaDraft.formula_config.travel_matrix = null
    }
    formulaModalOpen.value = true
  }

  function closeFormulaModal() {
    formulaModalOpen.value = false
  }

  function addFormulaDraftTier() {
    const tiers = customFormulaDraft.formula_config.tiers
    const prevMax = tiers.at(-1)?.max ?? ''
    tiers.push({ min: prevMax, max: '', amount: '', premium_rate: '', amount_type: 'number' })
  }

  function removeFormulaDraftTier(index) {
    customFormulaDraft.formula_config.tiers.splice(index, 1)
  }

  function addFormulaDraftDirectValueRow() {
    customFormulaDraft.formula_config.direct_values.push({
      value: '',
      amount: '',
      amount_type: 'number',
    })
  }

  function removeFormulaDraftDirectValueRow(index) {
    customFormulaDraft.formula_config.direct_values.splice(index, 1)
  }

  async function saveFormulaDraft() {
    const hasTravelMatrix = Boolean(customFormulaDraft.formula_config?.travel_matrix)
    if (!customFormulaDraft.particular ||
      (customFormulaDraft.rule_type !== 'multi_condition' && !customFormulaDraft.input_key) ||
      (customFormulaDraft.rule_type === 'multi_condition' &&
        !hasTravelMatrix && (!customFormulaDraft.formula_config.dimensions?.length || !customFormulaDraft.formula_config.conditions?.length))) {
      return toast.error(customFormulaDraft.rule_type === 'multi_condition'
        ? 'Add at least one linked field and one rate row.'
        : 'Formula heading and linked numeric field are required.')
    }

    const nextRule = displayRule({
      ...customFormulaDraft,
      field_key: customFormulaDraft.field_key
        ? customFormulaDraft.field_key
        : `${normalizeFieldKey(customFormulaDraft.particular)}_${Date.now()}`,
      formula_config: JSON.parse(JSON.stringify(customFormulaDraft.formula_config)),
    })

    formulaRules.value = [
      ...formulaRules.value.filter((rule) => rule.field_key !== nextRule.field_key),
      nextRule,
    ].sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    if (await saveFormulaRules('Formula section added')) closeFormulaModal()
  }

  function patchFormulaRule(rule, key, value) {
    formulaRules.value = formulaRules.value.map((item) =>
      item === rule ? { ...item, [key]: value } : item,
    )
  }

  function patchFormulaConfig(rule, key, value) {
    formulaRules.value = formulaRules.value.map((item) => {
      if (item !== rule) return item
      return {
        ...item,
        formula_config: {
          ...item.formula_config,
          [key]: value,
        },
      }
    })
  }

  function patchFormulaTier(rule, tierIndex, key, value) {
    formulaRules.value = formulaRules.value.map((item) => {
      if (item !== rule) return item
      const tiers = [...(item.formula_config?.tiers || [])]
      tiers[tierIndex] = { ...tiers[tierIndex], [key]: value }
      return {
        ...item,
        formula_config: {
          ...item.formula_config,
          tiers,
        },
      }
    })
  }

  function addFormulaRuleTier(rule) {
    const tiers = rule.formula_config?.tiers || []
    const prevMax = tiers.at(-1)?.max ?? ''
    patchFormulaConfig(rule, 'tiers', [
      ...tiers,
      { min: prevMax, max: '', amount: '', premium_rate: '', amount_type: 'number' },
    ])
  }

  function removeFormulaRuleTier(rule, tierIndex) {
    patchFormulaConfig(
      rule,
      'tiers',
      (rule.formula_config?.tiers || []).filter((_, index) => index !== tierIndex),
    )
  }

  function removeFormulaRule(rule) {
    formulaRulePendingDelete.value = rule
    formulaDeleteConfirmOpen.value = true
  }

  async function confirmRemoveFormulaRule() {
    if (!formulaRulePendingDelete.value) return
    formulaRules.value = formulaRules.value.filter(
      (item) => item !== formulaRulePendingDelete.value,
    )
    formulaRulePendingDelete.value = null
    formulaDeleteConfirmOpen.value = false
    await saveFormulaRules('Formula deleted')
  }

  async function loadFormulaRules() {
    if (!rateScope.department_id || !rateScope.product_id) {
      formulaRules.value = []
      return
    }
    const { data } = await api.get('/api/policy/formula-rules', { params: rateScope })
    console.error('[Travel formula rules loaded]', { count: data?.length, rules: data, fields: policyFieldOptions.value.filter((field) => /plan|area|age|period|day/i.test(String(field.label || field.value))) })
    const isTravel = (fields) => ['plan', 'area', 'age'].every((label) => fields.some((field) => String(field.label || '').toLowerCase() === label)) && fields.some((field) => /no.?\s*of\s*days/i.test(String(field.label || '')))
    if (!travelAutoInitialized.value && !data.length && isTravel(policyFieldOptions.value)) {
      const optionField = (label) => policyFieldOptions.value.find((field) => String(field.label || '').toLowerCase() === label)
      const options = (field) => (field?.options || []).map((item) => typeof item === 'string' ? { value: item, label: item } : item)
      const plans = options(optionField('plan'))
      const areaField = optionField('area')
      const areas = options(areaField)
      // Only generate areas that the Area field allows for this plan (Class Information dependency map).
      const areasFor = (plan) => {
        const src = areaField?.optionsSource
        if (!src?.map || (src.fields?.length || 0) !== 1) return areas
        const allowed = (src.map[plan.value] || src.map[plan.label] || []).map((item) => String(item.value))
        return areas.filter((area) => allowed.includes(String(area.value)))
      }
      const periods = [[1, 7, [20, 24, 30]], [8, 14, [24, 27, 36]], [15, 21, [26, 28, 38]], [22, 28, [28, 30, 42]], [29, 35, [33, 36, 50]], [36, 47, [37, 40, 56]], [48, 60, [40, 45, 63]], [61, 75, [49, 54, 78]], [76, 90, [56, 63, 91]], [91, 120, [90, 98, 145]], [121, 147, [110, 120, 173]], [148, 180, [135, 146, 220]]].map(([min, max, amounts]) => ({ min, max, amounts }))
      const ageBands = [{ min: 5, max: 40 }, { min: 41, max: 60 }, { min: 61, max: 70 }]
      formulaRules.value = plans.flatMap((plan) => areasFor(plan).map((area, index) => ({
        field_key: `travel_premium_${normalizeFieldKey(plan.value)}_${normalizeFieldKey(area.value)}`,
        particular: `${plan.label}_${area.label}`,
        input_key: '__manual__',
        rule_type: 'multi_condition',
        sort_order: index + 1,
        formula_config: {
          travel_matrix: {
            generated_rule: true,
            plan_field: optionField('plan')?.value,
            area_field: optionField('area')?.value,
            age_field: optionField('age')?.value,
            days_field: optionField('no of days')?.value,
            currency: 'USD',
            tables: { [plan.value]: { [area.value]: { age_bands: JSON.parse(JSON.stringify(ageBands)), periods: JSON.parse(JSON.stringify(periods)) } } },
          },
        },
      })))
      travelAutoInitialized.value = true
      return
    }
    travelAutoInitialized.value = true
    const rows = data.map(displayRule)
    formulaRules.value = rows.sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  }
  async function saveFormulaRules(message = 'Formula rules saved') {
    console.error('[Travel formula save entered]', { message, department: rateScope.department_id, product: rateScope.product_id, ruleCount: formulaRules.value.length })
    if (!rateScope.department_id || !rateScope.product_id)
      return toast.error('Select department and product first.')
    const targetDepartmentId = rateScope.department_id
    const targetProductId = rateScope.product_id
    let payload = null
    setSaveState('formula', 'saving')
    try {
      const travelFields = policyFieldOptions.value.filter((field) => /plan|area|age|period|day/i.test(String(field.label || field.value)))
      console.error('[Travel formula save input]', {
        rules: formulaRules.value.map((rule) => ({ field_key: rule.field_key, particular: rule.particular, rule_type: rule.rule_type, matrix: rule.formula_config?.travel_matrix })),
        travelFields: travelFields.map((field) => ({ value: field.value, label: field.label, options: field.options })),
      })
      const rulesToSave = formulaRules.value
        .flatMap((rule) => {
          const matrix = rule.formula_config?.travel_matrix
          let tables = matrix?.tables
          if (matrix?.generated_rule) return [rule]
          if (matrix && !tables) {
            const options = (label) => {
              const field = policyFieldOptions.value.find((item) => String(item.label || '').toLowerCase().includes(label))
              return (field?.options?.length ? field.options : [{ value: 'default', label: 'Default' }]).map((item) => typeof item === 'string' ? { value: item, label: item } : item)
            }
            const planOptions = options('plan')
            const areaOptions = options('area')
            const base = { age_bands: matrix.age_bands || [], periods: matrix.periods || [] }
            tables = Object.fromEntries(planOptions.map((plan) => [plan.value, Object.fromEntries(areaOptions.map((area) => [area.value, base]))]))
          }
          if (!tables) return [rule]
          const optionLabel = (needle, value) => {
            const field = policyFieldOptions.value.find((item) => String(item.label || '').toLowerCase().includes(needle))
            const option = field?.options?.find((item) => String(item.value) === String(value))
            return option?.label || value
          }
          return Object.entries(tables).flatMap(([plan, areas]) => Object.entries(areas).map(([area, table]) => ({
            ...rule,
            field_key: `${rule.field_key}_${normalizeFieldKey(optionLabel('plan', plan))}_${normalizeFieldKey(optionLabel('area', area))}`,
            particular: `${optionLabel('plan', plan)}_${optionLabel('area', area)}`,
            formula_config: {
              ...rule.formula_config,
              travel_matrix: { ...rule.formula_config.travel_matrix, tables: { [plan]: { [area]: table } } },
            },
          })))
        })
      payload = {
        department_id: targetDepartmentId,
        product_id: targetProductId,
        formula_rules: [...rulesToSave]
          .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
          .map(apiRule),
      }
      console.error('[Travel formula save output]', {
        ruleCount: payload.formula_rules.length,
        rules: payload.formula_rules.map((rule) => ({ field_key: rule.field_key, particular: rule.particular, tables: rule.formula_config?.travel_matrix?.tables })),
      })
      await api.post('/api/policy/formula-rules', payload)
      if (
        rateScope.department_id !== targetDepartmentId ||
        rateScope.product_id !== targetProductId
      ) {
        setSaveState('formula', 'idle')
        return false
      }
      await loadFormulaRules()
      setSaveState('formula', 'saved')
      toast.success(message)
      return true
    } catch (error) {
      console.error('[Formula rules save failed]', { status: error.response?.status, response: error.response?.data, payload })
      setSaveState('formula', 'idle')
      toast.error(error.response?.data?.message || 'Invalid formula JSON')
      return false
    }
  }
  watch(
    () => customFormulaDraft.input_key,
    (newVal) => {
      const field = policyFieldOptions.value.find((f) => f.value === newVal)
      if (field && ['select', 'radio'].includes(field.control)) {
        customFormulaDraft.rule_type = 'fixed'
        customFormulaDraft.formula_config.direct_values = (field.options || []).map((opt) => ({
          value: opt.label || opt.value,
          amount: '',
          amount_type: 'number',
        }))
      }
    },
  )
  return {
    formulaRules,
    formulaModalOpen,
    formulaBuilderHelpOpen,
    formulaDeleteConfirmOpen,
    formulaRulePendingDelete,
    customFormulaDraft,
    formulaSections,
    formulaDetailRows,
    formulaHeadingOptions,
    customFormulaRules,
    formulaDefaultFieldOptions,
    scrollToFormula,
    resetFormulaDraft,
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
    formulaLinkFieldOptions,
  }
}
