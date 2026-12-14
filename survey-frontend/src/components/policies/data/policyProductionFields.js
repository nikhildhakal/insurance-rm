export const governmentTypeOptions = [
  { value: 'government', label: 'Government' },
  { value: 'non_government', label: 'Non Government' },
]

export const yesNoOptions = [
  { value: 'Yes', label: 'Yes' },
  { value: 'No', label: 'No' },
]

export const policyProductionTemplateOptionKeys = [
  'motorcycle_insurance_type',
  'vehicle_registration_no',
  'type_of_vehicle',
  'manufacturing_company',
  'vehicle_model',
  'year_of_manufacture',
  'no_claim_year',
  'include_towing_charge',
  'voluntary_excess',
  'compulsory_excess',
]

export const policyProductionOptionValues = {
  government_type: governmentTypeOptions,
  rsd_terrorism_cover: yesNoOptions,
}

export const normalizePolicyOptionText = (value) =>
  String(value ?? '')
    .replace(/\s*\([^)]*\)\s*$/u, '')
    .replace(/[\u0080-\u{10FFFF}].*$/u, '') // Drop everything from the first non-ASCII character.
    .trim()
    .replace(/\s+/g, ' ')
    .toLowerCase()

const valueForOption = (option) => option?.value ?? option?.label ?? ''

export const isSamePolicyOption = (left, right) => {
  const a = String(left ?? '').trim()
  const b = String(right ?? '').trim()
  return a === b || (!!a && !!b && normalizePolicyOptionText(a) === normalizePolicyOptionText(b))
}

export const withPolicyOptionAliases = (options = [], currentValue = '') => {
  const value = String(currentValue ?? '').trim()
  if (!value || options.some(option => String(valueForOption(option)) === value)) return options

  const match = options.find(option => isSamePolicyOption(valueForOption(option), value))
  return match ? [...options, { ...match, value, label: match.label ?? match.value, hidden: true }] : options
}

export const resolvePolicyOptionValue = (options = [], currentValue = '') => {
  const value = String(currentValue ?? '').trim()
  if (!value) return currentValue

  const visibleOptions = options.filter(option => !option.hidden)
  const exact = visibleOptions.find(option => String(valueForOption(option)) === value)
  if (exact) return valueForOption(exact)

  const match = visibleOptions.find(option => isSamePolicyOption(valueForOption(option), value))
  return match ? valueForOption(match) : currentValue
}

export const policyProductionFieldCatalog = {
  motorcycle_insurance_type: {
    value: 'motorcycle_insurance_type',
    label: 'Type of Insurance',
    control: 'template',
    defaultValue: '',
  },
  government_type: {
    value: 'government_type',
    label: 'Government/Non Government',
    control: 'select',
    options: governmentTypeOptions,
    defaultValue: '',
  },
  vehicle_registration_no: {
    value: 'vehicle_registration_no',
    label: 'Vehicle Registration No.',
    control: 'template',
    defaultValue: '',
  },
  type_of_vehicle: {
    value: 'type_of_vehicle',
    label: 'Type of Vehicle',
    control: 'template',
    defaultValue: '',
  },
  manufacturing_company: {
    value: 'manufacturing_company',
    label: 'Manufacturing Company',
    control: 'template',
    defaultValue: '',
  },
  vehicle_model: {
    value: 'vehicle_model',
    label: 'Vehicle Model',
    control: 'template',
    defaultValue: '',
  },
  year_of_manufacture: {
    value: 'year_of_manufacture',
    label: 'Year of Manufacture',
    control: 'template',
    defaultValue: '',
    numeric: true,
    sort_order: 1,
  },
  registration_date: {
    value: 'registration_date',
    label: 'Registration Date',
    control: 'nepaliDate',
    defaultValue: '',
  },
  vehicle_age: {
    value: 'vehicle_age',
    label: 'Age of Vehicle',
    control: 'input',
    type: 'number',
    readonly: true,
    disabled: true,
    numeric: true,
    sort_order: 2,
  },
  chasis_no: {
    value: 'chasis_no',
    label: 'Chasis No.',
    control: 'input',
    defaultValue: '',
  },
  engine_no: {
    value: 'engine_no',
    label: 'Engine No.',
    control: 'input',
    defaultValue: '',
  },
  cubic_capacity_cc: {
    value: 'cubic_capacity_cc',
    label: 'Cubic Capacity (CC)',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 2,
  },
  total_number_of_seats: {
    value: 'total_number_of_seats',
    label: 'Total Number of Seats',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 3,
  },
  drivers: {
    value: 'drivers',
    label: 'Drivers',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 11,
  },
  conductor_helper: {
    value: 'conductor_helper',
    label: 'Conductor/Helper',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 12,
  },
  passengers: {
    value: 'passengers',
    label: 'Passengers',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 13,
  },
  no_claim_year: {
    value: 'no_claim_year',
    label: 'No Claim Year',
    control: 'template',
    defaultValue: '',
    numeric: true,
    sort_order: 4,
  },
  include_towing_charge: {
    value: 'include_towing_charge',
    label: 'Include Towing Charge?',
    control: 'select',
    options: yesNoOptions,
    defaultValue: 'No',
  },
  used_only_for_private_purposes: {
    value: 'used_only_for_private_purposes',
    label: 'Used Only for Private Purposes?',
    control: 'select',
    options: yesNoOptions,
    defaultValue: 'No',
  },
  declared_price_excluding_others_goods: {
    value: 'declared_price_excluding_others_goods',
    label: 'Declared Price Excluding Others Goods',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 5,
  },
  declared_value_of_others_property: {
    value: 'declared_value_of_others_property',
    label: 'Declared Value of Others Property',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 6,
  },
  details_of_others_goods_and_materials: {
    value: 'details_of_others_goods_and_materials',
    label: 'Details of Others Goods and Materials',
    control: 'input',
    defaultValue: '',
  },
  total_declared_value_sum_insured: {
    value: 'sum_insured',
    label: 'Total Declared Value (Sum Insured)',
    control: 'input',
    readonly: true,
    derivedFrom: ['declared_price_excluding_others_goods', 'declared_value_of_others_property'],
    defaultValue: '',
    numeric: true,
    sort_order: 7,
  },
  trailer_value: {
    value: 'trailer_value',
    label: 'Trailer Value',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 8,
  },
  voluntary_excess: {
    value: 'voluntary_excess',
    label: 'Voluntary Excess',
    control: 'template',
    defaultValue: '',
    numeric: true,
    sort_order: 8,
  },
  compulsory_excess: {
    value: 'compulsory_excess',
    label: 'Compulsory Excess',
    control: 'template',
    defaultValue: '',
    numeric: true,
    sort_order: 9,
  },
  ownership_transfer_charge: {
    value: 'ownership_transfer_charge',
    label: 'Ownership Transfer Charge',
    control: 'input',
    type: 'number',
    defaultValue: '',
    numeric: true,
    sort_order: 10,
  },
  rsd_terrorism_cover: {
    value: 'rsd_terrorism_cover',
    label: 'RSD/Terrorism cover (Y/N)',
    control: 'select',
    options: yesNoOptions,
    defaultValue: 'No',
  },
}

export const policyProductionFieldGroups = {
  motorcycle: [
    'motorcycle_insurance_type',
    'government_type',
    'vehicle_registration_no',
    'type_of_vehicle',
    'manufacturing_company',
    'vehicle_model',
    'year_of_manufacture',
    'registration_date',
    'vehicle_age',
    'chasis_no',
    'engine_no',
    'cubic_capacity_cc',
    'total_number_of_seats',
    'no_claim_year',
    'include_towing_charge',
    'declared_price_excluding_others_goods',
    'declared_value_of_others_property',
    'details_of_others_goods_and_materials',
    'total_declared_value_sum_insured',
    'voluntary_excess',
    'compulsory_excess',
    'ownership_transfer_charge',
    'rsd_terrorism_cover',
  ],
  'private-vehicle': [
    'motorcycle_insurance_type',
    'government_type',
    'vehicle_registration_no',
    'type_of_vehicle',
    'manufacturing_company',
    'vehicle_model',
    'year_of_manufacture',
    'registration_date',
    'chasis_no',
    'engine_no',
    'cubic_capacity_cc',
    'total_number_of_seats',
    'no_claim_year',
    'include_towing_charge',
    'declared_price_excluding_others_goods',
    'declared_value_of_others_property',
    'details_of_others_goods_and_materials',
    'total_declared_value_sum_insured',
    'voluntary_excess',
    'compulsory_excess',
    'ownership_transfer_charge',
  ],
  bus: [
    'motorcycle_insurance_type',
    'government_type',
    'vehicle_registration_no',
    'type_of_vehicle',
    'manufacturing_company',
    'vehicle_model',
    'year_of_manufacture',
    'registration_date',
    'chasis_no',
    'engine_no',
    'cubic_capacity_cc',
    'trailer_value',
    'total_number_of_seats',
    'drivers',
    'conductor_helper',
    'passengers',
    'no_claim_year',
    'include_towing_charge',
    'used_only_for_private_purposes',
    'declared_price_excluding_others_goods',
    'declared_value_of_others_property',
    'details_of_others_goods_and_materials',
    'total_declared_value_sum_insured',
    'voluntary_excess',
    'compulsory_excess',
    'ownership_transfer_charge',
  ],
  'normal-goods-carrying': [
    'motorcycle_insurance_type',
    'government_type',
    'vehicle_registration_no',
    'type_of_vehicle',
    'manufacturing_company',
    'vehicle_model',
    'year_of_manufacture',
    'registration_date',
    'chasis_no',
    'engine_no',
    'cubic_capacity_cc',
    'total_number_of_seats',
    'drivers',
    'conductor_helper',
    'passengers',
    'no_claim_year',
    'include_towing_charge',
    'used_only_for_private_purposes',
    'declared_price_excluding_others_goods',
    'declared_value_of_others_property',
    'details_of_others_goods_and_materials',
    'total_declared_value_sum_insured',
    'voluntary_excess',
    'compulsory_excess',
    'ownership_transfer_charge',
  ],
  taxi: [
    'motorcycle_insurance_type',
    'government_type',
    'vehicle_registration_no',
    'type_of_vehicle',
    'manufacturing_company',
    'vehicle_model',
    'year_of_manufacture',
    'registration_date',
    'chasis_no',
    'engine_no',
    'cubic_capacity_cc',
    'total_number_of_seats',
    'drivers',
    'conductor_helper',
    'passengers',
    'no_claim_year',
    'include_towing_charge',
    'used_only_for_private_purposes',
    'declared_price_excluding_others_goods',
    'declared_value_of_others_property',
    'details_of_others_goods_and_materials',
    'total_declared_value_sum_insured',
    'voluntary_excess',
    'compulsory_excess',
    'ownership_transfer_charge',
  ],
}

export const policyProductionFieldsByProductCode = {
  'motor-insurance-motorcycle-insurancepolicy': 'motorcycle',
  'motor-insurance-private-vehicle-insurance-policy': 'private-vehicle',
  'motor-insurance-commercial-vehicle-passenger-carrying-insurance-policy': 'bus',
  'motor-insurance-commercial-vehicle-normal-good-carrying-insurance-policy':
    'normal-goods-carrying',
  'motor-insurance-taxi-insurance-policy': 'taxi',
}

const normalizeProductCode = (value) =>
  String(value || '')
    .trim()
    .toLowerCase()
    .replace(/&/g, 'and')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')

export const getPolicyProductCode = (product) => {
  if (!product) return ''
  if (product.product_code) return normalizeProductCode(product.product_code)

  const departmentName = product.department?.name || product.department_name || ''
  const productName = product.product_name || ''
  return normalizeProductCode(`${departmentName}-${productName}`)
}

export const resolvePolicyProductionFieldGroup = (product) =>
  policyProductionFieldsByProductCode[getPolicyProductCode(product)] || null

export const getPolicyProductionFieldsByGroup = (group) =>
  (policyProductionFieldGroups[group] || [])
    .map((key) => policyProductionFieldCatalog[key])
    .filter(Boolean)

export const getProductionFieldsForProduct = (product) =>
  Array.isArray(product?.policy_form_fields) && product.policy_form_fields.length
    ? product.policy_form_fields
        .filter((field) => !field.hidden)
        .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    : getPolicyProductionFieldsByGroup(resolvePolicyProductionFieldGroup(product))

export const getDefaultProductionFieldsForProduct = (product) =>
  getPolicyProductionFieldsByGroup(resolvePolicyProductionFieldGroup(product))

// Field resolution priority:
//   1. saved product form fields (policy_form_fields on the product)
//   2. department default form fields ("Make these fields default for this department class")
//   3. built-in catalog group for the product's class (only mapped motor classes have one)
export const getPolicyDefaultFieldsForProduct = (product, departmentDefaults = null) => {
  if (Array.isArray(departmentDefaults) && departmentDefaults.length) {
    return departmentDefaults
      .filter((field) => !field.hidden)
      .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  }
  return getDefaultProductionFieldsForProduct(product)
}

export const policyProductionFields = getPolicyProductionFieldsByGroup('motorcycle')

export const policyProductionDefaultValues = Object.values(policyProductionFieldCatalog).reduce(
  (defaults, field) => {
    if (!field.readonly) defaults[field.value] = field.defaultValue ?? ''
    return defaults
  },
  {},
)

export const policyDefaultPolicyValues = {
  department_id: '',
  product_id: '',
  branch_id: '',
  fiscal_year_id: '',
  development_officer: '',
  sub_development_officer: '',
  client_associators: '',
  client_associators_value: '',
  client_associators_code: '',
  client_associators_name_english: '',
  branch_name: '',
  insured_branch_id: null,
  honour_name_english: '',
  honour: '',
  name_english: '',
  name_nepali: '',
  agency: '',
  agency_code: '',
  agency_branch_name: '',
  agency_honour: '',
  agency_honour_np: '',
  agency_name: '',
  agency_nepali_name: '',
  insured_code: '',
  bank_finance_id: '',
  bank_finance_client_id: null,
  bank_finance: '',
  bank_finance_np: '',
  bank_finance_address: '',
  bank_finance_address_np: '',
  bank_finance_branch_id: null,
  bank_finance_branch_name: '',
  account_insured: '',
  account_insured_address: '',
  issue_date_ad: '',
  issue_time: '',
  care_of: null,
  care_of_branch_id: null,
  care_of_branch_name: '',
  branch_code: '',
  customer_code: '',
  previous_policy_number: '',
  associated_institution_name: '',
  beneficiary_institution_name: '',
  type_of_insurance: '',
  co_insured_company: '',
  co_insured_percentage: '',
  policy_number: '',
  proposer_name: '',
  proposer_client_id: null,
  proposer_branch_id: null,
  proposer_branch_name: '',
  proposal_date: '',
  issue_place: '',
  issue_date: '',
  covered_risks: '',
  risk_start_date: '',
  risk_start_time: '',
  insurance_agent_details: '',
  agent_license_no: '',
  agent_registration_no: '',
  agent_marketing_code: '',
  policy_period_from: '',
  policy_period_to: '',
  policy_period_from_bs: '',
  policy_period_to_bs: '',
  policy_period_days: '',
  calculation_type: 'annual',
  calculation_mode: 'automatic',
  owner_name: '',
  floor_count: '',
  rate_code: '',
  risk_code: '',
  tax_bill_no_date: '',
  receipt_no_date_time: '',
  invoice_number: '',
  insurer_pan: '',
  insured_pan: '',
  hs_code: '',
  guarantee_no: '',
  guarantee_bank: '',
  by_cash: '',
  by_cheque: '',
  cheque_no: '',
  cheque_bank: '',
  footer_text: 'निर्मित, ...................',
  remarks: '',
  ...policyProductionDefaultValues,
}

export const policyNumericFieldDefinitions = Object.values(policyProductionFieldCatalog)
  .filter((field) => field.numeric)
  .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
  .map((field) => ({
    value: field.value,
    label: field.label,
    sort_order: field.sort_order,
  }))

export const getNumericFieldDefinitionsForProduct = (product) =>
  (Array.isArray(product?.policy_form_fields) && product.policy_form_fields.length
    ? product.policy_form_fields
    : getProductionFieldsForProduct(product)
  )
    .filter((field) => field.numeric)
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    .map((field) => ({
      value: field.value,
      label: field.label,
      sort_order: field.sort_order,
    }))

export const getPolicyProductionFieldOptions = (field, templateOptions = () => [], currentValue = '') =>
  withPolicyOptionAliases(
    field.options && field.options.length ? field.options : templateOptions(field.value),
    currentValue,
  )

export const getPolicyProductionFieldValue = (field, policy) => {
  if (/^property_risk_type_/.test(String(field.value || ''))) {
    return policy[field.value] ?? ''
  }

  if (!field.readonly) return policy[field.value]

  if (field.value === 'sum_insured') {
    if (['additional_policy', 'refund_policy'].includes(policy.policy_type) && policy.__sum_insured_initial_zero) {
      return 0
    }
    return (
      Number(policy.declared_price_excluding_others_goods || 0) +
      Number(policy.declared_value_of_others_property || 0)
    )
  }

  return ''
}
