import { computed, reactive, watch } from 'vue'
import { normalizePolicyOptionText } from '@/components/policies/data/policyProductionFields'
import { analyze, evaluate } from '@/lib/formulaEngine'
import { formatNepaliNumber } from '@/lib/numberFormatter'
import { passesShowIf, stripShowIf } from '@/lib/showIf'
import { stripPeriodMultiplier } from '@/lib/periodMultiplier'
import { policyEffectiveFormulaValues } from '@/lib/policyEffectiveDuration'
import { vehicleAgeDisplayValue } from '@/lib/vehicleAge'
import { matchDirectValueRow } from '@/lib/directValueMatch'

export function useCalculationSheet(props) {
  const shortPeriodFormulaLogs = new Set()
  const isMemberRow = (row) => row.row_type !== 'group'
  const isNumberedRow = (row) => row.row_type !== 'group'
  const rowKey = (row) => row.field_id || row.field_key
  const effectiveFormulaValues = computed(() => policyEffectiveFormulaValues(props.policy))

  const linkedFieldLookup = computed(() =>
    Object.fromEntries(
      (props.linkedFieldOptions || []).map((option) => [option.value, option.label]),
    ),
  )

  const escapeRegExp = (value) => String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  const tokenAlias = (value) =>
    String(value || '')
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '_')
      .replace(/^_+|_+$/g, '')

  const availableFormulaFieldOptions = computed(() => {
    const source =
      props.formulaFieldOptions && props.formulaFieldOptions.length
        ? props.formulaFieldOptions
        : props.linkedFieldOptions || []
    const seen = new Map()
    return source.map((field) => {
      const base = tokenAlias(field.label) || field.value
      const count = (seen.get(base) || 0) + 1
      seen.set(base, count)
      const alias = count === 1 ? base : `${base}${count}`
      return { ...field, value: field.value, label: field.label, alias, token: `@${alias}` }
    })
  })

  const savedFormulaOptions = computed(() => {
    const options = (props.formulaOptions || [])
      .map((formula) => ({
        ...formula,
        token: `#${formula.field_key || formula.value || ''}`,
      }))
      .filter((opt) => opt.token && opt.token !== '#')
    return options
  })
  const formulaTokenAliases = computed(() => {
    const aliases = [
      ...availableFormulaFieldOptions.value.map((option) => ({
        symbol: '@',
        alias: option.alias,
        value: option.value,
      })),
      ...savedFormulaOptions.value.map((option) => ({
        symbol: '#',
        alias: tokenAlias(option.label || option.particular || ''),
        value: option.field_key || option.value,
      })),
    ]
      .filter((item) => item.alias && item.alias !== item.value && item.alias !== '')
      .sort((a, b) => b.alias.length - a.alias.length)

    return aliases
  })

  const normalizeFormulaReferences = (value) => {
    const result = formulaTokenAliases.value.reduce(
      (expr, item) =>
        expr.replace(
          new RegExp(
            `${escapeRegExp(item.symbol)}${escapeRegExp(item.alias)}(?=$|[+\\-*/%()<>=!?:\\s])`,
            'gi',
          ),
          `${item.symbol}${item.value}`,
        ),
      String(value || '').replace(/@age_of_vehicle\b/gi, '@vehicle_age'),
    )
    return result
  }

  const labelToken = (key) => {
    const opt =
      availableFormulaFieldOptions.value.find((o) => o.value === key) ||
      savedFormulaOptions.value.find((o) => o.value === key)
    return opt ? opt.alias || tokenAlias(opt.label) : key
  }
  const toDisplayFormula = (expr) => {
    const displayed = String(expr || '').replace(
      /([@#])([A-Za-z_][A-Za-z0-9_]*)/g,
      (_, sym, key) => sym + labelToken(key),
    )
    const result = displayed.replace(
      /(@[A-Za-z_][A-Za-z0-9_]*)\s*==\s*"([^"]*)"/g,
      (m, token, value) => {
        const field = availableFormulaFieldOptions.value.find(
          (o) => o.alias === token.slice(1) || o.value === token.slice(1),
        )
        const option = field?.options?.find(
          (o) => String(o.value) === value || String(o.label) === value,
        )
        return option ? `${token}==${JSON.stringify(option.label)}` : m
      },
    )
    return result
  }
  const toRealFormula = (expr) =>
    normalizeFormulaReferences(expr)
      .replace(/(@[A-Za-z_][A-Za-z0-9_]*)\s*==\s*"([^"]*)"/g, (m, token, value) => {
        const field = availableFormulaFieldOptions.value.find((o) => o.value === token.slice(1))
        const option = field?.options?.find(
          (o) => String(o.label) === value || String(o.value) === value,
        )
        return option ? `${token}==${JSON.stringify(option.value)}` : m
      })
      .replace(/([@#])([A-Za-z0-9_]+)/g, (_, sym, token) => {
        const options = sym === '#' ? savedFormulaOptions.value : availableFormulaFieldOptions.value
        const match = options.find((o) => tokenAlias(o.label) === token)
        return sym + (match ? match.value : token)
      })

  const normalizeFormulaText = (value) =>
    String(value || '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '')
  const formulaTail = (value) =>
    String(value || '').match(/(?:^|[+\-*/%(<>=!?:])\s*([^+\-*/%()<>=!?:]*)$/u)?.[1] ?? ''
  const formulaFieldTail = (value, caretPos = String(value || '').length) =>
    String(value || '')
      .slice(0, caretPos)
      .match(/@([^+\-*/%()<>=!?:\s]*)$/u)?.[0] ?? ''
  const savedFormulaTail = (value, caretPos = String(value || '').length) =>
    String(value || '')
      .slice(0, caretPos)
      .match(/#([^+\-*/%()<>=!?:\s]*)$/u)?.[0] ?? ''
  const activeFormulaTail = (value, caretPos = String(value || '').length) =>
    formulaFieldTail(value, caretPos) || savedFormulaTail(value, caretPos) || formulaTail(value)
  const hasFormulaMentionTail = (value, caretPos = String(value || '').length) =>
    ['@', '#'].includes(String(activeFormulaTail(value, caretPos) || '')[0])
  const replaceFormulaTail = (value, replacement, caretPos = String(value || '').length) => {
    const str = String(value || '')
    const tail = activeFormulaTail(str, caretPos)
    const start = caretPos - tail.length
    return {
      text: str.slice(0, start) + replacement + str.slice(caretPos),
      caret: start + replacement.length,
    }
  }

  const values = reactive({
    cc: 125,
    motorcycle_value: 174900,
    age: 0,
    voluntary_excess: 1000,
    no_claim_year: 0,
    rsd: 'Yes',
    direct_discount: 'Yes',
    third_party_cc: 1500,
    rsd_rider: 'Yes',
    ownership_transfer_charge: 0,
  })

  const rateMap = computed(() =>
    Object.fromEntries(
      (props.rows || []).filter(isMemberRow).map((row) => [row.field_key, Number(row.rate || 0)]),
    ),
  )
  const calcMap = computed(() =>
    Object.fromEntries((props.rows || []).map((row) => [row.field_key, row])),
  )
  const setupRows = computed(() =>
    props.rateRows && props.rateRows.length ? props.rateRows : props.rows || [],
  )
  const setupRateMap = computed(() =>
    Object.fromEntries(
      setupRows.value.filter(isMemberRow).map((row) => [row.field_key, Number(row.rate || 0)]),
    ),
  )
  const basicRate = computed(() => rateMap.value.as_per_cc_of_motor_cycle_basic_premium || 0)
  const ageRate = computed(() => rateMap.value.additional_premium_for_vehicle_years_old || 0)
  const voluntaryRate = computed(() => rateMap.value.discount_on_voluntary_excess || 0)
  const ncdRate = computed(() => rateMap.value.no_claim_discount_for_years || 0)
  const rsdRate = computed(
    () =>
      (rateMap.value.rsd_of_sum_insured || 0) + (rateMap.value.sabotage_terrorism_sum_insured || 0),
  )
  const directRate = computed(() => rateMap.value.direct_discount || 0)

  const policyNumber = (key) => {
    const raw = props.policy?.[key]
    const value =
      raw && typeof raw === 'object'
        ? (raw.value ?? raw.amount ?? raw.total ?? raw.sum_insured ?? raw.display ?? '')
        : raw
    const number = Number(String(value ?? '').replace(/,/g, ''))
    return Number.isFinite(number) ? number : 0
  }
  const isVehicleAgeKey = (key) =>
    ['vehicle_age', 'age_of_vehicle'].includes(String(key || '').toLowerCase())
  // The one value all properties agree on, for fields the policy itself does not hold.
  const sharedPropertyValue = (key) => {
    if (
      !checksClassFields() ||
      !props.classFields.some((item) => item.value === key && item.sharedAcrossProperties)
    )
      return null
    const [first, ...rest] = (props.policy?.properties || []).map((item) => item?.[key])
    if (first === null || first === undefined || first === '') return null
    return rest.every((value) => String(value) === String(first)) ? first : null
  }
  const referenceRawValue = (key) => {
    if (/^(?:settings_|lookup_)/.test(String(key || '')))
      return props.departmentSettingValues?.[key] ?? null
    const value = effectiveFormulaValues.value[key] ?? props.policy?.[key] ?? null
    return value === null || value === '' ? (sharedPropertyValue(key) ?? value) : value
  }
  const formulaFieldNumber = (key) => {
    if (key === 'sum_insured') return sumInsuredSheet.value
    if (key === 'travel_insurance_days') return travelInsurancePeriodDays()
    if (isVehicleAgeKey(key)) {
      return vehicleAgeSheet.value
    }
    const raw = referenceRawValue(key)
    const num = policyNumber(key)
    return raw && typeof raw === 'object' ? num : num || raw // fall back to raw string if not numeric
  }
  const conditionRuleMatches = (condition, value) => {
    if (!condition) return true
    const actual =
      value && typeof value === 'object' ? (value.value ?? value.id ?? value.key ?? '') : value
    if (condition.value !== '' && condition.value !== null && condition.value !== undefined) {
      return String(actual).trim().toLowerCase() === String(condition.value).trim().toLowerCase()
    }
    const numeric = Number(actual)
    if (!Number.isFinite(numeric)) return false
    return (
      (condition.min === '' ||
        condition.min === null ||
        condition.min === undefined ||
        numeric >= Number(condition.min)) &&
      (condition.max === '' ||
        condition.max === null ||
        condition.max === undefined ||
        numeric <= Number(condition.max))
    )
  }
  const savedFormulaValue = (key) => {
    const formula = (props.formulaOptions || []).find(
      (item) =>
        item.value === key ||
        item.field_key === key ||
        item.token_key === key ||
        item.field_key === `#${key}` ||
        item.value === `#${key}`,
    )
    if (!formula) return 0
    const travelMatrix = formula.formula_config?.travel_matrix
    if (travelMatrix) {
      const age = Number(formulaFieldNumber(travelMatrix.age_field))
      const days = Number(formulaFieldNumber(travelMatrix.days_field))
      const plan = String(formulaFieldNumber(travelMatrix.plan_field || 'plan'))
      const area = String(formulaFieldNumber(travelMatrix.area_field || 'area'))
      const tables = travelMatrix.tables || { default: { default: travelMatrix } }
      const table =
        tables[plan] ||
        tables[Object.keys(tables).find((key) => key.toLowerCase() === plan.toLowerCase())] ||
        tables.default ||
        Object.values(tables)[0]
      const selected =
        table?.[area] ||
        table?.[Object.keys(table || {}).find((key) => key.toLowerCase() === area.toLowerCase())] ||
        table?.default ||
        Object.values(table || {})[0]
      const ageIndex = (selected?.age_bands || []).findIndex(
        (band) => age >= Number(band.min) && age <= Number(band.max),
      )
      const period = (selected?.periods || []).find(
        (item) => days >= Number(item.min) && days <= Number(item.max),
      )
      return ageIndex >= 0 && period ? Number(period.amounts?.[ageIndex] || 0) : 0
    }
    if (formula.rule_type === 'multi_condition') {
      const rawValue = (field) => {
        const value = field === 'sum_insured' ? sumInsuredSheet.value : formulaFieldNumber(field)
        return value && typeof value === 'object'
          ? (value.value ?? value.id ?? value.key ?? '')
          : value
      }
      const matched = (formula.formula_config?.conditions || []).find((row) =>
        Object.entries(row.conditions || {}).every(([field, condition]) =>
          conditionRuleMatches(condition, rawValue(field)),
        ),
      )
      return matched
        ? Number(matched.amount || 0) * (matched.amount_type === 'percent' ? 0.01 : 1)
        : 0
    }
    if (formula.rule_type === 'lookup') {
      const result = lookupFormulaValue(formula)
      return result
    }
    const formulaUsesPremiumRate = /(?:^|_)(?:premium_)?rate$/i.test(
      String(formula.field_key || formula.value || key),
    )
    const typedAmount = (row) => {
      const rawValue =
        formulaUsesPremiumRate && row?.premium_rate !== undefined ? row.premium_rate : row?.amount
      return Number(rawValue || 0) * (row?.amount_type === 'percent' ? 0.01 : 1)
    }
    const rawValue = isVehicleAgeKey(formula.input_key)
      ? vehicleAgeSheet.value
      : formulaFieldNumber(formula.input_key)
    const value =
      rawValue && typeof rawValue === 'object'
        ? (rawValue.value ?? rawValue.id ?? rawValue.key ?? '')
        : rawValue
    if (formula.rule_type === 'fixed') {
      return typedAmount(matchDirectValueRow(formula.formula_config?.direct_values, value))
    }
    const configuredConditionalField = formula.formula_config?.conditional_field
    const conditionalTables = formula.formula_config?.conditional_tables || {}
    const conditionalFieldOption =
      availableFormulaFieldOptions.value.find(
        (field) => field.value === configuredConditionalField,
      ) ||
      availableFormulaFieldOptions.value.find(
        (field) =>
          field.options?.length &&
          Object.keys(conditionalTables).length &&
          Object.keys(conditionalTables).every((key) =>
            field.options.some((option) =>
              [option.value, option.label].some(
                (candidate) =>
                  String(candidate).trim().toLowerCase() === String(key).trim().toLowerCase(),
              ),
            ),
          ),
      )
    const conditionalField = conditionalFieldOption?.value || configuredConditionalField
    const conditionalRaw =
      conditionalField === 'sum_insured'
        ? sumInsuredSheet.value
        : formulaFieldNumber(conditionalField)
    const rawConditionalValue =
      conditionalRaw && typeof conditionalRaw === 'object'
        ? (conditionalRaw.value ?? conditionalRaw.id ?? conditionalRaw.key ?? '')
        : conditionalRaw
    const matchedConditionalOption = (conditionalFieldOption?.options || []).find((option) =>
      [option.value, option.label].some(
        (candidate) =>
          String(candidate ?? '')
            .trim()
            .toLowerCase() ===
          String(rawConditionalValue ?? '')
            .trim()
            .toLowerCase(),
      ),
    )
    const conditionalValue = matchedConditionalOption?.value ?? rawConditionalValue
    const tiers = conditionalField
      ? formula.formula_config?.conditional_tables?.[conditionalValue] ||
        formula.formula_config?.tiers ||
        []
      : formula.formula_config?.tiers || []
    const tier = tiers.find((item) => {
      const min =
        item.min === '' || item.min === null || item.min === undefined ? null : Number(item.min)
      const max =
        item.max === '' || item.max === null || item.max === undefined ? null : Number(item.max)
      return (min === null || Number(value) >= min) && (max === null || Number(value) <= max)
    })
    return typedAmount(tier)
  }
  const lookupFormulaValue = (formula) => {
    const config = formula.formula_config || {}
    const matchValue = referenceRawValue(config.match_field) ?? ''
    const columnValue = referenceRawValue(config.column_field) ?? ''
    const item = (props.marineGoodsOptions || []).find((o) => o.value === matchValue)
    const columnKey = config.column_map?.[columnValue]

    if (!item?._rate || !columnKey) return 0
    return Number(item._rate[columnKey] || 0)
  }

  const sumInsuredSheet = computed(() =>
    props.policy?.__sum_insured_initial_zero
      ? 0
      : policyNumber('declared_price_excluding_others_goods') +
        policyNumber('declared_value_of_others_property'),
  )
  const vehicleAgeSheet = computed(() => {
    const [years] = vehicleAgeDisplayValue(props.policy).split(':')
    const calculatedYears = Number.isFinite(Number(years)) ? Number(years) : 0
    return calculatedYears
  })
  watch(
    vehicleAgeSheet,
    (years) => {
      const hasRegistrationDate =
        props.policy?.registration_date || props.policy?.registration_date_ad
      const hasPolicyStartDate =
        props.policy?.policy_period_from_bs || props.policy?.policy_period_from
      if (hasRegistrationDate && hasPolicyStartDate && Number(props.policy.vehicle_age) !== years) {
        props.policy.vehicle_age = years
      }
    },
    { immediate: true },
  )
  const ccBaseRate = computed(() => setupRateMap.value.as_per_cc_of_motor_cycle_basic_premium || 0)
  const directDiscountRateSheet = computed(() => Math.abs(setupRateMap.value.direct_discount || 0))
  const rsdPercentSheet = computed(() => setupRateMap.value.rsd_of_sum_insured || 0)
  const sabotagePercentSheet = computed(
    () => setupRateMap.value.sabotage_terrorism_sum_insured || 0,
  )
  const basicPremiumSheet = computed(() => sumInsuredSheet.value * pct(ccBaseRate.value))
  const ageLoadingPercentSheet = computed(() => {
    const row = calcMap.value.additional_premium_for_vehicle_years_old
    if (!row) return 0
    const descriptionValue = formulaValueFromDescription(row)
    if (descriptionValue !== null) return Number(descriptionValue || 0)
    if (row.rate_formula_type === 'select_formula') return selectedFormulaAmount(row)
    return Number(row.rate || 0)
  })
  const voluntaryDiscountPercentSheet = computed(() =>
    Number(calcMap.value.discount_on_voluntary_excess?.premium_amount || 0),
  )
  const ncdPercentSheet = computed(() =>
    Number(calcMap.value.no_claim_discount_for_years?.premium_amount || 0),
  )
  const ccPartyBaseSheet = computed(() =>
    Number(calcMap.value.cc_of_motorcycle?.premium_amount || 0),
  )
  const agePremiumSheet = computed(
    () => basicPremiumSheet.value * pct(ageLoadingPercentSheet.value),
  )
  const subtotal1Sheet = computed(() => basicPremiumSheet.value + agePremiumSheet.value)
  const voluntaryDiscountSheet = computed(
    () => -(subtotal1Sheet.value * discountPct(voluntaryDiscountPercentSheet.value)),
  )
  const subtotal2Sheet = computed(() => subtotal1Sheet.value + voluntaryDiscountSheet.value)
  const ncdDiscountSheet = computed(
    () => -(subtotal2Sheet.value * discountPct(ncdPercentSheet.value)),
  )
  const subtotal3Sheet = computed(() => subtotal2Sheet.value + ncdDiscountSheet.value)
  const directDiscountSheet = computed(() => {
    if (props.policy?.type_of_insurance === 'co_insurance') return 0
    return -(subtotal3Sheet.value * discountPct(directDiscountRateSheet.value))
  })
  const tpDiscountSheet = computed(
    () => -(ccPartyBaseSheet.value * discountPct(ncdPercentSheet.value)),
  )
  const rsdPremiumSheet = computed(() =>
    props.policy?.rsd_terrorism_cover === 'Yes'
      ? sumInsuredSheet.value * pct(rsdPercentSheet.value)
      : 0,
  )
  const sabotagePremiumSheet = computed(() =>
    props.policy?.rsd_terrorism_cover === 'Yes'
      ? sumInsuredSheet.value * pct(sabotagePercentSheet.value)
      : 0,
  )
  const riderPremiumSheet = computed(() => (props.policy?.rsd_terrorism_cover === 'Yes' ? 250 : 0))
  const ownershipTransferChargeSheet = computed(() => Number(values.ownership_transfer_charge || 0))

  const money = formatNepaliNumber
  const pct = (value) => Number(value || 0) / 100
  const discountPct = (value) => Math.abs(Number(value || 0)) / 100

  const valuePremium = computed(() => values.motorcycle_value * pct(basicRate.value))
  const agePremium = computed(
    () => valuePremium.value * pct(ageRate.value) * Number(values.age || 0),
  )
  const voluntaryDiscount = computed(() =>
    values.voluntary_excess ? -(valuePremium.value * pct(voluntaryRate.value)) : 0,
  )
  const ncdDiscount = computed(() =>
    values.no_claim_year ? -(valuePremium.value * pct(ncdRate.value)) : 0,
  )
  const rsdPremium = computed(() =>
    values.rsd === 'Yes' ? values.motorcycle_value * pct(rsdRate.value) : 0,
  )
  const directDiscount = computed(() =>
    values.direct_discount === 'Yes' ? -(valuePremium.value * discountPct(directRate.value)) : 0,
  )
  const comprehensiveSubtotal = computed(
    () =>
      valuePremium.value +
      agePremium.value +
      voluntaryDiscount.value +
      ncdDiscount.value +
      rsdPremium.value +
      directDiscount.value,
  )
  const comprehensiveVat = computed(() => (comprehensiveSubtotal.value + 20) * 0.13)
  const comprehensiveTotal = computed(
    () => comprehensiveSubtotal.value + 20 + comprehensiveVat.value,
  )
  const tpSubtotal = computed(
    () => Number(values.third_party_cc || 0) + (values.rsd_rider === 'Yes' ? 250 : 0),
  )
  const tpVat = computed(() => (tpSubtotal.value + 10) * 0.13)
  const tpTotal = computed(() => tpSubtotal.value + 10 + tpVat.value)

  const calculatedGroups = computed(() => ({
    comprehensive: (props.rows || []).filter(
      (row) => (row.section || 'comprehensive') === 'comprehensive',
    ),
    third_party: (props.rows || []).filter((row) => row.section === 'third_party'),
  }))

  const groupRows = computed(() => (props.rows || []).filter((row) => row.row_type === 'group'))
  const fieldRows = computed(() => (props.rows || []).filter(isMemberRow))

  const fieldNumber = (row) => {
    const index = (props.rows || [])
      .filter(isMemberRow)
      .findIndex((item) => rowKey(item) === rowKey(row))
    return index >= 0 ? index + 1 : Number(row.sort_order || 0)
  }
  const groupLabel = (row) =>
    stripShowIf(row.group_label || row.risk_description)
      .replace(/@[A-Za-z_][A-Za-z0-9_]*\s*(?:>=|<=|==|!=|>|<)\s*[^+\-*/%()<>=!?:\s]+/gu, '')
      .replace(/\s{2,}/gu, ' ')
      .trim()
  const travelPackageValue = () => {
    const packageField = availableFormulaFieldOptions.value.find((option) =>
      /(?:^|[_\s-])package(?:[_\s-]|$)/i.test(`${option.value} ${option.label}`),
    )
    const fieldValue = packageField ? referenceRawValue(packageField.value) : null
    if (fieldValue !== null && fieldValue !== undefined && fieldValue !== '') {
      return fieldValue && typeof fieldValue === 'object'
        ? (fieldValue.value ?? fieldValue.id ?? fieldValue.key ?? fieldValue.label ?? '')
        : fieldValue
    }
    const policyKey = Object.keys(props.policy || {}).find((key) =>
      /(?:^|[_\s-])package(?:[_\s-]|$)/i.test(key),
    )
    return policyKey ? props.policy?.[policyKey] : ''
  }
  const groupIsVisible = (row) => {
    const source = String(row.group_label || row.risk_description || '')
    if (!passesShowIf(source, conditionMatches)) return false
    const expression = stripShowIf(source)
    // Ternary expressions and conditional text (@a>1?text) are not row-visibility rules.
    if (/\?.*:|(?:>=|<=|==|!=|>|<)\s*[^\s?@#()]+\s*\?/s.test(expression)) return true
    const packageMatch = expression.match(/\bpackage(?:\s+type)?\s*[:-]?\s*([abc])\b/i)
    if (packageMatch) {
      const selectedPackage = travelPackageValue()
      if (selectedPackage !== null && selectedPackage !== undefined && selectedPackage !== '') {
        const normalizedPackage = normalizePolicyOptionText(selectedPackage)
        const selectedCode = normalizedPackage.match(/\b(?:package(?:\s+type)?\s*)?([abc])\b/i)?.[1]
        return selectedCode?.toLowerCase() === packageMatch[1].toLowerCase()
      }
    }
    const match = expression.match(
      /@([A-Za-z_][A-Za-z0-9_]*)\s*(>=|<=|==|!=|>|<)\s*([^\s]+)/u,
    )
    return !match || conditionMatches(match[1], match[2], match[3])
  }
  const conditionMatches = (key, operator, expected) => {
    const field = availableFormulaFieldOptions.value.find(
      (option) => option.alias === key || option.value === key,
    )
    const name = field?.value || key
    const raw = name === 'sum_insured' ? sumInsuredSheet.value : referenceRawValue(name)
    const value = raw && typeof raw === 'object' ? (raw.value ?? raw.id ?? raw.key ?? '') : raw
    const normalize = (input) =>
      name === 'calculation_type'
        ? normalizedCalculationType(input).replace(/[^a-z0-9]/g, '')
        : normalizePolicyOptionText(String(input ?? '').replace(/^\s*"(.*)"\s*$/, '$1'))
    if (operator === '==') return normalize(value) === normalize(expected)
    if (operator === '!=') return normalize(value) !== normalize(expected)
    const toNumber = (input) => {
      const text = String(input ?? '').replace(/[,"\s]/g, '')
      return text ? Number(text) : NaN
    }
    const left = toNumber(value)
    const right = toNumber(expected)
    if (operator === '>') return left > right
    if (operator === '<') return left < right
    return operator === '>=' ? left >= right : left <= right
  }

  const rowIsVisible = (row) => {
    if (!groupIsVisible(row)) return false
    const group = setupRows.value.find(
      (item) => item.row_type === 'group' && item.group_key === row.group_key,
    )
    return !group || groupIsVisible(group)
  }

  const calculationGroups = computed(() => {
    const groups = []
    const byKey = new Map()
    const rows = [...setupRows.value]

    const ensureGroup = (key, label = 'Ungrouped') => {
      if (!byKey.has(key)) {
        const group = { key, label, fields: [], row: null }
        byKey.set(key, group)
        groups.push(group)
      }
      return byKey.get(key)
    }

    rows.forEach((row) => {
      const key = row.group_key || '__ungrouped'
      if (row.row_type === 'group') {
        if (!groupIsVisible(row)) return
        const group = ensureGroup(key, groupLabel(row))
        group.label = groupLabel(row)
        group.row = row
      } else if (isMemberRow(row) && groupIsVisible(row)) {
        const group = groups.find((item) => item.key === key)
        if (group) group.fields.push(row)
      }
    })

    const letters = ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ए', 'ऐ', 'ओ', 'औ']
    groups
      .filter((group) => group.row)
      .forEach((group, i) => {
        group.suffix = letters[i] ? `${letters[i]})` : ''
      })
    return groups
  })

  const calculationFieldRows = computed(() =>
    calculationGroups.value.flatMap((group) => group.fields),
  )
  // Rows switched off by showif(): saved as zero so no old amount is left behind.
  const showIfHiddenRows = computed(() =>
    setupRows.value.filter(
      (row) =>
        isMemberRow(row) &&
        !passesShowIf(row.group_label || row.risk_description, conditionMatches),
    ),
  )

  const displayNumberMap = computed(
    () =>
      new Map(
        calculationGroups.value
          .flatMap((group) => group.fields)
          .map((row, index) => [rowKey(row), index + 1]),
      ),
  )
  const displayNo = (row) => displayNumberMap.value.get(rowKey(row)) ?? ''
  const calculationNumberedRows = computed(() => setupRows.value.filter(isNumberedRow))
  const calculationFieldNumber = (row) => {
    const index = calculationNumberedRows.value.findIndex((item) => rowKey(item) === rowKey(row))
    return Number(row.sort_order || 0) || (index >= 0 ? index + 1 : 0)
  }
  const calculationAmountMap = computed(() => ({
    as_per_cc_of_motor_cycle_basic_premium: basicPremiumSheet.value,
    additional_premium_for_vehicle_years_old: agePremiumSheet.value,
    discount_on_voluntary_excess: voluntaryDiscountSheet.value,
    no_claim_discount_for_years: ncdDiscountSheet.value,
    direct_discount: directDiscountSheet.value,
    cc_of_motorcycle: ccPartyBaseSheet.value,
    third_party_no_claim_discount: tpDiscountSheet.value,
    rsd_of_sum_insured: rsdPremiumSheet.value,
    sabotage_terrorism_sum_insured: sabotagePremiumSheet.value,
    rsd_terrorism_driver_passenger: riderPremiumSheet.value,
    ownership_transfer_charge: ownershipTransferChargeSheet.value,
  }))
  const calculationRateMap = computed(() => ({
    as_per_cc_of_motor_cycle_basic_premium: ccBaseRate.value,
    additional_premium_for_vehicle_years_old: ageLoadingPercentSheet.value,
    discount_on_voluntary_excess: -Math.abs(voluntaryDiscountPercentSheet.value),
    no_claim_discount_for_years: -Math.abs(ncdPercentSheet.value),
    direct_discount: directDiscountSheet.value ? -Math.abs(directDiscountRateSheet.value) : 0,
    third_party_no_claim_discount: -Math.abs(ncdPercentSheet.value),
    rsd_of_sum_insured: rsdPercentSheet.value,
    sabotage_terrorism_sum_insured: sabotagePercentSheet.value,
  }))

  const findRow = (n) =>
    calculationNumberedRows.value.find((item) => Number(item.sort_order || 0) === Number(n)) ||
    calculationNumberedRows.value[Number(n) - 1]
  // The row's own formula chooses the amount by period type, so it applies the short period rate itself.
  const hasPeriodFormula = (row) =>
    /@calculation_type\s*==/i.test(
      `${row.risk_description || ''} ${row.custom_formula_expression || ''}`,
    )
  // "($7-$8)<1000?(1000-($7-$8)):0": the minimum premium is a flat amount, so it compares the period-scaled rows.
  const hasMinimumPremiumFormula = (row) =>
    row?.rate_formula_type === 'custom_formula' &&
    /<\s*[\d,.]+\s*\?\s*\(\s*[\d,.]+\s*-/.test(String(row.custom_formula_expression || ''))
  const isMinimumPremiumRow = (row) =>
    ['pro_rata', 'short_period'].includes(props.policy?.calculation_type) && hasMinimumPremiumFormula(row)
  // "$14+$15+$16" is a plain total: it adds the amounts shown, whatever the row's Percent / Fixed type.
  const isRowTotal = (row) =>
    row?.rate_formula_type === 'custom_formula' &&
    /^[\s()+-]*(?:\$\d+[\s()+-]*)+$/.test(String(row.custom_formula_expression || ''))
  // True when a short period rate is already inside the row: its own formula, or a row it is built from.
  const includesShortPeriod = (row, seen = new Set()) => {
    if (props.policy?.calculation_type !== 'short_period' || !row) return false
    if (hasPeriodFormula(row)) return true
    if (row.rate_formula_type !== 'custom_formula' || seen.has(rowKey(row))) return false
    seen.add(rowKey(row))
    return analyze(normalizeFormulaReferences(row.custom_formula_expression || '')).refs.some(
      (ref) => ref.kind === 'row' && includesShortPeriod(findRow(ref.rowNumber), seen),
    )
  }

  // Referenced row amounts, shared only within one outermost formula evaluation.
  // Without it, chains like $14 -> $12 -> $10 recalculate exponentially.
  let rowAmountCache = null
  const safeFormulaValue = (expression, row, depth = 0, stack = new Set(), onUsedRef) => {
    if (rowAmountCache) return evaluateRowFormula(expression, row, depth, stack, onUsedRef)
    rowAmountCache = new Map()
    try {
      return evaluateRowFormula(expression, row, depth, stack, onUsedRef)
    } finally {
      rowAmountCache = null
    }
  }
  const evaluateRowFormula = (expression, row, depth, stack, onUsedRef) => {
    if (!expression || depth > 20) return 0
    const currentKey = rowKey(row)
    if (stack.has(currentKey)) return 0
    const nextStack = new Set(stack).add(currentKey)

    // A row built on short period amounts must read every referenced row on that same basis.
    const carriesPeriod =
      !hasPeriodFormula(row) && (includesShortPeriod(row) || isMinimumPremiumRow(row))
    // Only for the total's own shown value; a row that multiplies a total still reads it as before.
    const addsShown = depth === 0 && isRowTotal(row)
    const rowAmount = (target) => {
      if (!groupIsVisible(target)) return 0
      if (rowKey(target) === currentKey || nextStack.has(rowKey(target))) return 0
      const key = addsShown ? `shown:${rowKey(target)}` : rowKey(target)
      if (!rowAmountCache.has(key)) {
        rowAmountCache.set(
          key,
          Math.abs(Number(calculationAmount(target, addsShown ? 0 : depth + 1, nextStack) || 0)),
        )
      }
      const amount = rowAmountCache.get(key)
      return !addsShown && carriesPeriod && target.rate_type !== 'fixed' && !includesShortPeriod(target)
        ? amount * periodFactor.value
        : amount
    }

    const normalizedExpression = normalizeFormulaReferences(expression)
    const result = evaluate(normalizedExpression, {
      normalizeString: (value) => normalizePolicyOptionText(value).replace(/[\s_-]+/g, ''),
      resolveRow: (n) => {
        const target = findRow(n)
        return target ? rowAmount(target) : 0
      },
      resolveRange: (a, b) => {
        let total = 0
        for (let n = a; n <= b; n++) {
          const target = findRow(n)
          if (target) total += rowAmount(target)
        }
        return total
      },
      resolveBareRow: (n) => {
        const target = findRow(n)
        return target ? rowAmount(target) : undefined
      },
      resolveField: (key) => {
        const raw =
          key === 'sum_insured'
            ? sumInsuredSheet.value
            : isVehicleAgeKey(key)
              ? vehicleAgeSheet.value
              : key === 'ownership_transfer_charge'
                ? values.ownership_transfer_charge
                : referenceRawValue(key)
        const value =
          raw && typeof raw === 'object'
            ? (raw.value ?? raw.id ?? raw.key ?? raw.display ?? '')
            : raw
        if (value === null || value === undefined || value === '') {
          const knownField = availableFormulaFieldOptions.value.some((item) => item.value === key)
          if (knownField) return ''
          return null
        }
        const num = Number(String(value).replace(/,/g, ''))
        return Number.isFinite(num)
          ? num
          : key === 'calculation_type'
            ? normalizedCalculationType(value).replace(/-/g, '')
            : normalizePolicyOptionText(value)
      },
      resolveFormula: (key) => Number(savedFormulaValue(key) || 0),
    }, 0, undefined, onUsedRef)
    if (
      import.meta.env.DEV &&
      props.policy?.calculation_type === 'short_period' &&
      /@calculation_type\b/i.test(expression)
    ) {
      const logKey = `${normalizedExpression}|${result}`

      shortPeriodFormulaLogs.add(logKey)
    }
    return result
  }

  const selectedSavedFormula = (row) =>
    (props.formulaOptions || []).find((item) =>
      [item.value, item.field_key, item.token_key].includes(row.selected_formula_key),
    )
  const selectedFormulaAmount = (row) => {
    const savedFormula = selectedSavedFormula(row)
    if (savedFormula) {
      const value = Number(savedFormulaValue(row.selected_formula_key) || 0)
      return isFormulaPercentType(savedFormula) ? value * 100 : value
    }
    const selectedRow = calcMap.value[row.selected_formula_key]
    if (selectedRow) {
      // A blocked row must not fall back to its setup rate.
      if (missingClassFields(selectedRow, 0, new Set([rowKey(row)])).length) return 0
      return Number(selectedRow.premium_amount || selectedRow.rate || 0)
    }
    return savedFormulaValue(row.selected_formula_key)
  }
  const normalizedCalculationType = (value) => {
    const normalized = normalizePolicyOptionText(value).replace(/[\s_]+/g, '-')
    return normalized === 'annual' ? 'pro-rata' : normalized
  }
  // "@field>10?text" or "@field==x?yes:no": the condition is logic only, never shown.
  // Conditional text ends at ":", a bracket, the next condition or the end.
  const conditionalTextPattern =
    /@([A-Za-z_]\w*)\s*(>=|<=|==|!=|>|<)\s*([^?@#()]+?)\s*\?((?:(?!@[A-Za-z_]\w*\s*(?:>=|<=|==|!=|>|<))[^:()])*)(?::([^()]*?)(?=\)|$|@[A-Za-z_]\w*\s*(?:>=|<=|==|!=|>|<)))?/g
  const resolveDynamicDescription = (value, replacement = null) =>
    String(value || '').replace(
      conditionalTextPattern,
      (_, key, operator, expected, whenTrue, whenFalse) => {
        const matches = conditionMatches(key, operator, expected)
        if (replacement !== null && key === 'calculation_type' && whenFalse !== undefined)
          return replacement
        const text = matches ? whenTrue : (whenFalse ?? '')
        // Keep the spacing before whatever follows.
        return text.trim() + (/\s$/.test(whenFalse ?? whenTrue) ? ' ' : '')
      },
    )
  const stripConditions = (value) =>
    value.replace(/@[A-Za-z_][A-Za-z0-9_]*\s*(?:>=|<=|==|!=|>|<)\s*[^\s?]+/gu, '')
  const descriptionFormula = (row) => {
    const originalDescription = stripShowIf(row.risk_description)
    const description = stripConditions(resolveDynamicDescription(originalDescription))
    const rawKey = firstFormulaKey(description)
    if (!rawKey) return null
    const normalizedKey = firstFormulaKey(normalizeFormulaReferences(description))
    const formula =
      findFormula(normalizedKey) ||
      (props.formulaOptions || []).find((item) =>
        [
          item.field_key,
          item.value,
          item.token_key,
          tokenAlias(item.particular || item.label),
        ].includes(rawKey),
      )
    return formula || null
  }
  const formulaValueFromDescription = (row) => {
    const formula = descriptionFormula(row)
    if (!formula) return null
    const formulaKey = formula.field_key || formula.value
    const value = Number(savedFormulaValue(formulaKey) || 0)
    return isFormulaPercentType(formula) ? value * 100 : value
  }

  const corruptedRateFromResolvedDescription = (row) => {
    // Custom formulas recompute their rate; repairing it from the stored one loops forever.
    if (row?.rate_formula_type === 'custom_formula') return null
    if (Math.abs(Number(row?.rate)) <= 1000) return null
    const descriptions = [row?.risk_description_resolved, row?.risk_description]
    for (const description of descriptions) {
      const match = String(description || '').match(
        /([+-]?(?:\d+(?:\.\d+)?|\.\d+))\s*(?:%|प्रतिशत)/u,
      )
      if (match && Number.isFinite(Number(match[1]))) return Number(match[1])
    }
    return null
  }

  const formulaRateValue = (row, depth = 0, stack = new Set()) => {
    const correctedRate = corruptedRateFromResolvedDescription(row)
    if (correctedRate !== null) return correctedRate

    const descriptionValue = formulaValueFromDescription(row)
    if (
      descriptionValue !== null &&
      !['custom_formula', 'select_formula'].includes(row.rate_formula_type)
    ) {
      return descriptionValue
    }
    if (row.rate_formula_type === 'default_value') return Number(row.default_value || 0)
    if (row.rate_formula_type === 'select_formula') return selectedFormulaAmount(row)
    if (row.rate_formula_type === 'custom_formula')
      return safeFormulaValue(row.custom_formula_expression, row, depth, stack)
    return calculationRateMap.value[row.field_key] ?? Number(row.rate || 0)
  }
  const calculationRate = (row) => formulaRateValue(row)
  const calculationBaseValue = (row) => {
    const linkedField = String(row?.linked_field || '').trim()
    return linkedField ? formulaFieldNumber(linkedField) : sumInsuredSheet.value
  }
  const annualCalculationAmount = (row, depth = 0, stack = new Set()) => {
    if (!rowIsVisible(row)) return 0
    const descriptionValue = formulaValueFromDescription(row)
    if (
      descriptionValue !== null &&
      !['custom_formula', 'select_formula'].includes(row.rate_formula_type)
    ) {
      return isAmountRate(row)
        ? descriptionValue
        : calculationBaseValue(row) * pct(descriptionValue)
    }
    if (row.rate_formula_type === 'default_value') return Number(row.default_value || 0)
    if (row.rate_formula_type === 'select_formula') {
      const selectedRate = selectedFormulaAmount(row)
      return selectedSavedFormula(row) && !isAmountRate(row)
        ? calculationBaseValue(row) * pct(selectedRate)
        : selectedRate
    }
    if (row.rate_formula_type === 'custom_formula')
      return safeFormulaValue(row.custom_formula_expression, row, depth, stack)
    if (Object.prototype.hasOwnProperty.call(calculationAmountMap.value, row.field_key)) {
      return calculationAmountMap.value[row.field_key]
    }
    const rate = formulaRateValue(row, depth, stack)
    return isAmountRate(row) ? rate : calculationBaseValue(row) * pct(rate)
  }

  const periodFactor = computed(() => {
    const type = props.policy?.calculation_type
    if (type === 'pro_rata') {
      const days = policyPeriodDays()
      return days > 0 ? days / 365 : 1
    }
    if (type === 'short_period') {
      const days = policyPeriodDays()
      if (days <= 0) return 1
      // The product's own short period table wins over the built-in one below.
      const tiers = configuredShortPeriodTiers()
      if (tiers.length) {
        const tier = tiers.find(
          (t) => days >= Number(t.min ?? -Infinity) && days <= Number(t.max ?? Infinity),
        )
        if (tier) return Number(tier.amount || 0) / 100
      }
      if (days <= 30) return 0.2
      if (days <= 60) return 0.3
      if (days <= 90) return 0.4
      if (days <= 120) return 0.5
      if (days <= 150) return 0.6
      if (days <= 180) return 0.7
      if (days <= 210) return 0.75
      if (days <= 240) return 0.8
      if (days <= 270) return 0.85
      if (days <= 300) return 0.9
      if (days <= 330) return 0.95
    }
    return 1
  })
  // A tier rule named "short period" (or the common misspelling "short peirod"), keyed on the period's days.
  const configuredShortPeriodTiers = () => {
    const rule = (props.formulaOptions || []).find(
      (item) =>
        item.rule_type === 'tier' &&
        /short[\s_-]*pe(ri|ir)od/i.test(`${item.field_key || ''} ${item.particular || ''}`) &&
        (item.formula_config?.tiers || []).length,
    )
    return rule ? rule.formula_config.tiers : []
  }
  const policyPeriodDays = () => {
    const from = String(props.policy?.policy_period_from || '')
    const to = String(props.policy?.policy_period_to || '')
    const start = Date.parse(`${from}T00:00:00Z`)
    const end = Date.parse(`${to}T00:00:00Z`)
    if (Number.isFinite(start) && Number.isFinite(end) && end > start) {
      return Math.floor((end - start) / 86400000)
    }
    return Number(props.policy?.policy_period_days || 0)
  }
  const travelInsurancePeriodDays = () => {
    const from = String(props.policy?.policy_period_from || '')
    const to = String(props.policy?.policy_period_to || '')
    const start = Date.parse(`${from}T00:00:00Z`)
    const end = Date.parse(`${to}T00:00:00Z`)
    if (Number.isFinite(start) && Number.isFinite(end) && end >= start) {
      return Math.floor((end - start) / 86400000) + 1
    }
    return Number(props.policy?.policy_period_days || 0)
  }
  const isEmptyValue = (value) => value === null || value === undefined || value === ''
  // Only unapproved, formula-calculated policies ask for the class fields to be filled.
  const checksClassFields = () =>
    Boolean(props.classFields?.length) &&
    !props.policy?.is_approved &&
    !props.policy?.credit_note_locked &&
    props.policy?.calculation_mode !== 'manual'
  // The field to ask for, or null when it is filled or is not the user's to fill.
  const emptyClassField = (key) => {
    if (!key || key === 'sum_insured' || isVehicleAgeKey(key)) return null
    if (/^(?:settings_|lookup_)/.test(key)) {
      if (!isEmptyValue(referenceRawValue(key))) return null
      const label = availableFormulaFieldOptions.value.find((item) => item.value === key)?.label
      return { key, label: label || key, linkable: false }
    }
    const field = props.classFields.find((item) => item.value === key)
    if (!field || !isEmptyValue(referenceRawValue(key))) return null
    if (
      field.perProperty &&
      !field.sharedAcrossProperties &&
      props.policy?.properties?.some((item) => !isEmptyValue(item?.[key]))
    )
      return null
    return { key, label: field.label || key, linkable: true }
  }
  const savedFormulaInputs = (formula) => {
    if (!formula) return []
    const config = formula.formula_config || {}
    if (config.travel_matrix)
      return [config.travel_matrix.age_field, config.travel_matrix.days_field]
    if (formula.rule_type === 'lookup') return [config.match_field, config.column_field]
    if (formula.rule_type === 'multi_condition') {
      // Walk the rules as the calculation does, stopping where an empty field decides.
      for (const rule of config.conditions || []) {
        const limits = Object.entries(rule.conditions || {}).filter(([, limit]) =>
          [limit?.value, limit?.min, limit?.max].some((item) => !isEmptyValue(item)),
        )
        const empty = limits.filter(([key]) => emptyClassField(key))
        const ruledOut = limits.some(
          ([key, limit]) =>
            !emptyClassField(key) && !conditionRuleMatches(limit, formulaFieldNumber(key)),
        )
        if (ruledOut) continue
        return empty.map(([key]) => key)
      }
      return []
    }
    if (formula.rule_type === 'fixed')
      return (config.direct_values || []).some((item) => item.value === '')
        ? []
        : [formula.input_key]
    const needsTable =
      Object.keys(config.conditional_tables || {}).length && !config.tiers?.length
    return [formula.input_key, needsTable ? config.conditional_field : null]
  }
  // Empty class fields that this row's premium depends on.
  const missingClassFields = (row, depth = 0, stack = new Set()) => {
    if (!checksClassFields() || !row || !rowIsVisible(row)) return []
    if (row.rate_formula_type === 'default_value') return []
    const keys = []
    const addFormula = (key) => keys.push(...savedFormulaInputs(findFormula(key)))
    if (row.rate_formula_type === 'custom_formula') {
      safeFormulaValue(row.custom_formula_expression, row, depth, stack, (ref) =>
        ref.kind === 'field' ? keys.push(ref.key) : addFormula(ref.key),
      )
    } else if (row.rate_formula_type === 'select_formula') {
      keys.push(...savedFormulaInputs(selectedSavedFormula(row)))
    } else {
      const description = stripConditions(
        resolveDynamicDescription(stripShowIf(row.risk_description)),
      )
      const formulaKey = firstFormulaKey(normalizeFormulaReferences(description))
      if (formulaKey) addFormula(formulaKey)
    }
    const usesLinkedField =
      !isAmountRate(row) &&
      (row.rate_formula_type === 'select_formula'
        ? Boolean(selectedSavedFormula(row))
        : row.rate_formula_type !== 'custom_formula' &&
          !Object.prototype.hasOwnProperty.call(calculationAmountMap.value, row.field_key))
    if (usesLinkedField) keys.push(String(row.linked_field || '').trim())
    return [...new Set(keys)].map(emptyClassField).filter(Boolean)
  }
  // Additional / refund endorsements: a charge that does not come from the sum insured or from
  // other rows was already paid on the original policy, so only its difference is charged.
  const paidOnOriginal = (row) =>
    ['additional_policy', 'refund_policy'].includes(props.policy?.policy_type) &&
    Boolean(props.policy?.parent_policy_data) &&
    row?.rate_formula_type === 'custom_formula' &&
    !/\$\d|sum_insured/i.test(String(row.custom_formula_expression || ''))
  // The same sheet worked out with the original policy's class field values.
  const originalSheet = computed(() => {
    const original = props.policy.parent_policy_data
    const fieldValues = (props.formulaFieldOptions || [])
      .map((field) => field.value)
      .filter((key) => key !== 'sum_insured' && original[key] !== undefined)
      .map((key) => [key, original[key]])
    return useCalculationSheet({
      ...props,
      policy: {
        ...props.policy,
        ...Object.fromEntries(fieldValues),
        policy_type: 'fresh_policy',
        parent_policy_data: null,
        calculation_mode: 'auto',
      },
    })
  })
  const calculationAmount = (row, depth = 0, stack = new Set()) => {
    if (depth <= 20 && !stack.has(rowKey(row)) && missingClassFields(row, depth, stack).length)
      return 0
    // Ownership transfers keep the copied figures (rows flagged by usePolicyCrud), as manual edits do.
    const ownershipTransfer =
      props.policy?.policy_type === 'ownership_transfer' ||
      props.policy?.endorsement_type === 'ownership_transfer_endorsement'
    const edited = (props.policy?.calculation_mode === 'manual' || ownershipTransfer) && row.amount_edited
    // The minimum premium belongs to fresh and renewal policies; these endorsements charge the exact amount.
    if (!edited && ['additional_policy', 'refund_policy'].includes(props.policy?.policy_type) && hasMinimumPremiumFormula(row))
      return 0
    const amount = annualCalculationAmount(row, depth, stack)
    // Never apply the short period rate a second time; a total's rows already carry it.
    const factor = includesShortPeriod(row) || isMinimumPremiumRow(row) || (depth === 0 && isRowTotal(row)) ? 1 : periodFactor.value
    if (edited) {
      // A typed amount is final; referencing rows apply the period factor themselves.
      const typed = Number(row.premium_amount || 0)
      return depth > 0 && row.rate_type !== 'fixed' ? typed / factor : typed
    }
    const result = depth === 0 && row.rate_type !== 'fixed' ? amount * factor : amount
    if (!paidOnOriginal(row)) return result
    const sign = props.policy.policy_type === 'refund_policy' ? -1 : 1
    const before = originalSheet.value.calculationAmount(row, depth, new Set(stack))
    return Math.max(0, sign * (Math.abs(result) - Math.abs(before))) * (result < 0 ? -1 : 1)
  }

  const isFormulaPercentType = (formula) =>
    formula?.rule_type === 'multi_condition'
      ? (formula.formula_config?.conditions || []).some((row) => row.amount_type === 'percent')
      : formula?.rule_type === 'tier'
        ? [
            ...(formula.formula_config?.tiers || []),
            ...Object.values(formula.formula_config?.conditional_tables || {}).flat(),
          ].some((tier) => tier.amount_type === 'percent')
        : formula?.rule_type === 'fixed'
          ? (formula.formula_config?.direct_values || []).some(
              (item) => item.amount_type === 'percent',
            )
          : false

  // The unit the formula builder gives a formula; null when it declares none (lookup).
  const formulaKind = (formula) => {
    if (!['multi_condition', 'tier', 'fixed'].includes(formula?.rule_type)) return null
    return isFormulaPercentType(formula) ? 'percent' : 'amount'
  }
  const formulaUnitText = (row, value, formula) => {
    const kind = formulaKind(formula)
    const isPercent = kind ? kind === 'percent' : row.rate_type !== 'fixed'
    return isPercent ? `${money(value)}%` : money(value)
  }
  // A selected or description formula decides the unit; rate_type is only the fallback.
  const rowFormulaKind = (row) => {
    if (row.rate_formula_type === 'custom_formula') return null
    return formulaKind(
      row.rate_formula_type === 'select_formula'
        ? selectedSavedFormula(row)
        : descriptionFormula(row),
    )
  }
  const isAmountRate = (row) => {
    const kind = rowFormulaKind(row)
    return kind ? kind === 'amount' : row.rate_type === 'fixed'
  }

  const findFormula = (key) =>
    (props.formulaOptions || []).find(
      (item) => item.value === key || item.field_key === key || item.token_key === key,
    )
  const firstFormulaKey = (text) => analyze(text).refs.find((r) => r.kind === 'formula')?.key

  const percentFieldRateText = (expression) => {
    const fieldRef = analyze(expression).refs.find((ref) => ref.kind === 'field' && ref.isPercent)
    if (!fieldRef) return null
    const raw = referenceRawValue(fieldRef.key)
    const value = raw && typeof raw === 'object' ? (raw.value ?? raw.id ?? raw.key ?? '') : raw
    const rate = Number(String(value ?? '').replace(/,/g, ''))
    return Number.isFinite(rate) ? `${money(rate)}%` : null
  }

  const customFormulaRateText = (row) => {
    const expression = stripPeriodMultiplier(row.custom_formula_expression)

    const info = analyze(expression)
    const normalizedInfo = analyze(normalizeFormulaReferences(expression))

    if (info.refs.some((r) => r.kind === 'formula' && r.isPercent)) {
      const formulaKey = firstFormulaKey(expression)
      const formula = formulaKey ? findFormula(formulaKey) : null
      if (formula) {
        const value = savedFormulaValue(formulaKey)
        const displayValue = isFormulaPercentType(formula) ? value * 100 : value
        return row.rate_type === 'fixed' ? money(displayValue) : `${money(displayValue)}%`
      }
    }

    const hasConditional = info.hasTernary
    const hasPercentLiteral = info.percentLiterals.length > 0
    const value = safeFormulaValue(expression, row)

    const hasFormulaPercent = info.refs.some((r) => r.kind !== 'row' && r.isPercent)

    const referencedFormulas = normalizedInfo.refs
      .filter((r) => r.kind === 'formula')
      .map((r) => findFormula(r.key))
      .filter(Boolean)

    const hasPercentFormula = referencedFormulas.some(isFormulaPercentType)

    const hasPercentSign = info.tokens.some((t) => t.type === 'PERCENT_SIGN')
    const hasPercentAnywhere =
      hasPercentLiteral || hasFormulaPercent || hasPercentFormula || hasPercentSign
    if (!hasPercentAnywhere && !info.refs.some((r) => r.kind === 'formula')) return ''

    const percentLiteralMatches = [...expression.matchAll(/[+-]?(?:\d+(?:\.\d+)?|\.\d+)\s*%/g)]
    const literal = !hasConditional
      ? percentLiteralMatches[0]?.[0]?.replace(/\s+/g, '')
      : percentLiteralMatches.length === 1
        ? percentLiteralMatches[0][0].replace(/\s+/g, '')
        : ''
    if (literal) return literal

    const normalizedExpression = normalizeFormulaReferences(expression)
    const questionIndex = normalizedExpression.indexOf('?')
    const colonIndex = normalizedExpression.lastIndexOf(':')
    if (questionIndex >= 0 && colonIndex > questionIndex) {
      const trueKey = firstFormulaKey(normalizedExpression.slice(questionIndex + 1, colonIndex))
      const falseKey = firstFormulaKey(normalizedExpression.slice(colonIndex + 1))
      if (trueKey && falseKey) {
        const selectedKey = safeFormulaValue(
          `${normalizedExpression.slice(0, questionIndex)}?1:0`,
          row,
        )
          ? trueKey
          : falseKey
        const formula = findFormula(selectedKey)
        const selectedValue = formula ? savedFormulaValue(selectedKey) : 0
        const isPercent = isFormulaPercentType(formula)
        const displayValue = isPercent ? selectedValue * 100 : selectedValue
        return formulaUnitText(row, displayValue, formula)
      }
      const selectedBranch = safeFormulaValue(
        `${normalizedExpression.slice(0, questionIndex)}?1:0`,
        row,
      )
        ? normalizedExpression.slice(questionIndex + 1, colonIndex)
        : normalizedExpression.slice(colonIndex + 1)
      const fieldRateText = percentFieldRateText(selectedBranch)
      if (fieldRateText !== null) return fieldRateText
      const selectedBranchFormulaKey = firstFormulaKey(selectedBranch)
      const selectedBranchFormula = selectedBranchFormulaKey
        ? findFormula(selectedBranchFormulaKey)
        : null
      if (selectedBranchFormula) {
        const selectedBranchValue = savedFormulaValue(selectedBranchFormulaKey)
        const displayValue = isFormulaPercentType(selectedBranchFormula)
          ? selectedBranchValue * 100
          : selectedBranchValue
        return formulaUnitText(row, displayValue, selectedBranchFormula)
      }
      const branchPercent = selectedBranch
        .match(/[+-]?(?:\d+(?:\.\d+)?|\.\d+)\s*%/)?.[0]
        ?.replace(/\s+/g, '')
      if (branchPercent) return branchPercent
    }
    const fieldRateText = percentFieldRateText(expression)
    if (fieldRateText !== null) return fieldRateText
    if (hasConditional) {
      const displayValue = hasPercentLiteral || hasPercentFormula ? value * 100 : value
      return row.rate_type === 'fixed' ? money(displayValue) : `${money(displayValue)}%`
    }

    const formulaKey = firstFormulaKey(expression)
    if (!formulaKey) {
      const displayValue = hasPercentLiteral ? value * 100 : value
      return row.rate_type === 'fixed' ? money(displayValue) : `${money(displayValue)}%`
    }

    const formula = findFormula(formulaKey)
    const savedValue = formula ? savedFormulaValue(formulaKey) : 0

    if (hasFormulaPercent || hasPercentSign) {
      return row.rate_type === 'fixed' ? money(savedValue * 100) : `${money(savedValue * 100)}%`
    }

    const displayValue = isFormulaPercentType(formula) ? savedValue * 100 : savedValue
    return formulaUnitText(row, displayValue, formula)
  }

  // Custom formulas: no % sign and only amount formulas means a plain number.
  const returnsPlainAmount = (row) => {
    const expression = stripPeriodMultiplier(row.custom_formula_expression)
    const info = analyze(normalizeFormulaReferences(expression))
    if (info.tokens.some((t) => t.type === 'PERCENT_SIGN')) return false
    const formulas = info.refs.filter((r) => r.kind === 'formula')
    return (
      formulas.length > 0 && formulas.every((r) => formulaKind(findFormula(r.key)) === 'amount')
    )
  }

  const calculationRateText = (row) => {
    const correctedRate = corruptedRateFromResolvedDescription(row)
    if (correctedRate !== null) return `${money(correctedRate)}%`

    if (row.rate_formula_type === 'custom_formula') {
      const text = customFormulaRateText(row)
      return returnsPlainAmount(row) ? text.replace(/%$/, '') : text
    }
    const kind = rowFormulaKind(row)
    if (row.rate_formula_type === 'select_formula') {
      const rate = calculationRate(row)
      return isAmountRate(row) ? money(rate) : `${money(rate)}%`
    }
    if (kind) {
      const rate = calculationRate(row)
      return kind === 'percent' ? `${money(rate)}%` : money(rate)
    }
    if (row.rate_formula_type === 'default_value') {
      return money(calculationRate(row))
    }
    if (row.rate_type === 'fixed') {
      return `${money(calculationRate(row))} No.`
    }
    const rate = calculationRate(row)
    if (!rate) return ''
    return `${money(rate)}%`
  }
  const calculationDescription = (row) => {
    const replacements = {
      1: money(Math.abs(calculationRate(row))),
      2: calcMap.value.cc_of_motorcycle?.value || props.policy?.cubic_capacity_cc || 0,
      3: money(props.policy?.voluntary_excess || 0),
      4: vehicleAgeSheet.value,
      5: props.policy?.no_claim_year || 0,
      6: money(ccPartyBaseSheet.value),
      9: props.policy?.total_number_of_seats || 0,
      11: money(sumInsuredSheet.value),
    }
    const withNumbers = stripConditions(
      resolveDynamicDescription(
        stripShowIf(row.risk_description),
        row.rate_formula_type === 'custom_formula' ? calculationRateText(row) : null,
      ),
    )
      .trim()
      .replace(/\{(\d+)\}/g, (match, key) => replacements[key] ?? match)
      .replace(/[+-]?\d+\s*(?=वर्ष\s+पुरानो|years?\s+old)/giu, String(vehicleAgeSheet.value))
    const normalizedDescription = normalizeFormulaReferences(withNumbers)
    const resolvedDescription = normalizedDescription
      .replace(/@([A-Za-z_][A-Za-z0-9_]*)/g, (_, key) => {
        if (isVehicleAgeKey(key)) return String(vehicleAgeSheet.value)
        const raw = referenceRawValue(key)
        const numeric = Number(String(raw ?? String()).replace(/,/g, String()))
        return raw !== null && raw !== undefined && raw !== String() && Number.isFinite(numeric)
          ? String(Number(numeric))
          : (raw ?? String())
      })
      .replace(/#([A-Za-z_][A-Za-z0-9_]*)/g, (_, key) => {
        const formula = findFormula(key)
        if (!formula) return key
        const value = savedFormulaValue(key)
        const displayValue = isFormulaPercentType(formula) ? value * 100 : value
        return Number.isFinite(Number(displayValue))
          ? formatNepaliNumber(displayValue)
          : String(displayValue)
      })

    return resolvedDescription.replace(/ {2,}/g, ' ').trim()
  }

  const calculationGroupSubtotal = (group) =>
    group.fields.reduce((total, row) => total + calculationAmount(row), 0)

  const scheduleRows = computed(() =>
    calculationGroups.value.flatMap((group) => [
      {
        id: `group-${group.key}`,
        type: 'group',
        suffix: group.row?.suffix || '',
        description: group.label,
      },
      ...group.fields.map((row) => ({
        id: rowKey(row),
        type: 'field',
        description: calculationDescription(row),
        amount: money(calculationAmount(row)),
        no: displayNo(row),
        suffix: row.suffix || '',
      })),
    ]),
  )

  watch(
    () => props.policy,
    (p) => {
      if (!p) return
      values.voluntary_excess = Number(p.voluntary_excess || 0)
      values.no_claim_year = Number(p.no_claim_year || 0)
      values.cc = Number(p.cubic_capacity_cc || 0)
      values.ownership_transfer_charge = Number(p.ownership_transfer_charge || 0)
      const declaredA = Number(p.declared_price_excluding_others_goods || 0)
      const declaredB = Number(p.declared_value_of_others_property || 0)
      values.motorcycle_value = declaredA + declaredB || Number(p.motorcycle_value || 0)
      values.age = Number(p.vehicle_age || 0)
      values.rsd = p.rsd_terrorism_cover ?? values.rsd
      values.direct_discount = p.direct_discount ?? values.direct_discount
      values.rsd_rider = p.rsd_rider ?? values.rsd_rider
    },
    { immediate: true, deep: true },
  )

  return {
    isMemberRow,
    isNumberedRow,
    rowKey,
    money,
    pct,
    discountPct,
    linkedFieldLookup,
    tokenAlias,
    escapeRegExp,
    availableFormulaFieldOptions,
    savedFormulaOptions,
    formulaTokenAliases,
    normalizeFormulaReferences,
    labelToken,
    toDisplayFormula,
    toRealFormula,
    normalizeFormulaText,
    formulaTail,
    formulaFieldTail,
    savedFormulaTail,
    activeFormulaTail,
    hasFormulaMentionTail,
    replaceFormulaTail,
    values,
    rateMap,
    calcMap,
    setupRows,
    setupRateMap,
    basicRate,
    ageRate,
    voluntaryRate,
    ncdRate,
    rsdRate,
    directRate,
    policyNumber,
    formulaFieldNumber,
    savedFormulaValue,
    sumInsuredSheet,
    vehicleAgeSheet,
    calculatedGroups,
    groupRows,
    fieldRows,
    fieldNumber,
    groupLabel,
    calculationGroups,
    showIfHiddenRows,
    calculationFieldRows,
    calculationNumberedRows,
    calculationFieldNumber,
    calculationAmountMap,
    calculationRateMap,
    safeFormulaValue,
    selectedFormulaAmount,
    formulaRateValue,
    calculationRate,
    calculationBaseValue,
    calculationAmount,
    missingClassFields,
    displayNo,
    customFormulaRateText,
    calculationRateText,
    calculationDescription,
    calculationGroupSubtotal,
    scheduleRows,
    valuePremium,
    agePremium,
    voluntaryDiscount,
    ncdDiscount,
    rsdPremium,
    directDiscount,
    comprehensiveSubtotal,
    comprehensiveVat,
    comprehensiveTotal,
    tpSubtotal,
    tpVat,
    tpTotal,
  }
}
