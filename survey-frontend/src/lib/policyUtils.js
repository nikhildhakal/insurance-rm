import { getPolicyDefaultFieldsForProduct } from '@/components/policies/data/policyProductionFields'
export const defaultFormulaKeys = [
  'cc_of_motorcycle',
  'additional_premium_for_vehicle_years_old',
  'discount_on_voluntary_excess',
  'no_claim_discount_for_years',
]

export const amountTypeOptions = [
  { value: 'number', label: 'No.' },
  { value: 'percent', label: '%' },
]

export const tableRowCountKey = (field) => {
  const tableKey = typeof field === 'object' ? field?.value : field
  return tableKey ? `row_count_${tableKey}` : ''
}

export const isRemarksTableColumn = (column) => column?.control === 'remarks'

export const shouldRenderTableColumnCell = (column, rowIndex) =>
  !isRemarksTableColumn(column) || rowIndex === 0

export const tableColumnCellRowspan = (column, rowCount) =>
  isRemarksTableColumn(column) ? Math.max(1, Number(rowCount) || 0) : null

export const normalizeRemarksTableRows = (field, rows) => {
  if (!Array.isArray(rows)) return []
  const remarksColumns = (field?.columns || []).filter(isRemarksTableColumn)
  if (!remarksColumns.length) return rows

  return rows.map((row, rowIndex) => {
    const normalized = { ...row }
    remarksColumns.forEach((column) => {
      const key = column.value || column.label
      if (!key) return
      delete normalized[`__formula_${key}`]
      if (rowIndex === 0 && !Object.prototype.hasOwnProperty.call(normalized, key)) {
        normalized[key] = column.defaultValue ?? ''
      } else if (rowIndex > 0) {
        normalized[key] = ''
      }
    })
    return normalized
  })
}

export const removeTableRowPreservingRemarks = (field, rows, rowIndex) => {
  const normalized = normalizeRemarksTableRows(field, rows)
  if (rowIndex < 0 || rowIndex >= normalized.length) return normalized

  const firstRowValues = Object.fromEntries(
    (field?.columns || [])
      .filter(isRemarksTableColumn)
      .map((column) => {
        const key = column.value || column.label
        return [key, normalized[0]?.[key] ?? '']
      })
      .filter(([key]) => key),
  )

  const remaining = normalized.filter((_, index) => index !== rowIndex)
  if (rowIndex === 0 && remaining.length) {
    remaining[0] = { ...remaining[0], ...firstRowValues }
  }
  return normalizeRemarksTableRows(field, remaining)
}

export const readonlyOptions = [
  { value: 'false', label: 'False' },
  { value: 'true', label: 'True' },
]
export const getNumericFieldDefinitionsForProduct = (product) => {
  const fields = getPolicyDefaultFieldsForProduct(product)
  return fields
    .filter((field) => field.numeric)
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    .map((field) => ({ value: field.value, label: field.label, sort_order: field.sort_order }))
}
export const fieldTypeOptions = [
  { value: 'input:text', label: 'Text Input' },
  { value: 'input:textarea', label: 'Text Area' },
  { value: 'input:number', label: 'Numeric Input' },
  { value: 'input:year', label: 'Year (4 digits)' },
  { value: 'age', label: 'Age (Years / Months / Days)' },
  { value: 'select', label: 'Dropdown' },
  { value: 'radio', label: 'Radio' },
  { value: 'checkbox', label: 'Multiple Selection' },
  { value: 'nepaliDate', label: 'BS Date' },
  { value: 'date', label: 'AD Date' },
  { value: 'districts', label: 'Districts' },
  { value: 'address', label: 'Address (Province/District/Local Level/Ward/Tole/House No)' },
  { value: 'technician', label: 'Technician Details (Name / Contact No. / Code No.)' },
  { value: 'document', label: 'Document Upload (PDF / Image, max 10MB)' },
  { value: 'property_rates', label: 'Property Rates (Risk Nature / Rate)' },
  { value: 'currency_exchange', label: 'Currency & Exchange Rate' },
  { value: 'currency', label: 'Currency' },
  { value: 'exchange_rate', label: 'Exchange Rate (linked Currency)' },
  { value: 'marine_goods', label: 'Marine Goods (from Rate Table)' },
  { value: 'vehicle_registration', label: 'Vehicle Registration Number' },
]

// Field types available for the per-row item list of a Property table.
export const itemListFieldTypeOptions = [
  { value: 'input:text', label: 'Text Input' },
  { value: 'input:textarea', label: 'Text Area' },
  { value: 'input:number', label: 'Numeric Input' },
  { value: 'select', label: 'Dropdown' },
  { value: 'date', label: 'AD Date' },
  { value: 'nepaliDate', label: 'BS Date' },
]

const itemListControlTypes = new Set(['input', 'select', 'date', 'nepaliDate'])

export const itemListFieldTypeValue = (column) =>
  column?.control === 'input' ? `input:${column.type || 'text'}` : column?.control || 'input:text'

// Converts a field type option value into the column's control/type/numeric props.
export const itemListColumnTypePatch = (value) => {
  const [control, type = ''] = String(value || 'input:text').split(':')
  const numeric = control === 'input' && type === 'number'
  return {
    control: itemListControlTypes.has(control) ? control : 'input',
    type: control === 'input' ? type || 'text' : '',
    numeric,
  }
}

const isNumericItemColumn = (column) =>
  Boolean(column) && column.control === 'input' && column.type === 'number'

export const defaultItemListColumns = () => [
  { value: 'item_name', label: 'Item Name', control: 'input', type: 'text', numeric: false },
  { value: 'quantity', label: 'Quantity', control: 'input', type: 'number', numeric: true },
  { value: 'sum_insured', label: 'Sum Insured', control: 'input', type: 'number', numeric: true },
]

export const normalizeItemListColumn = (column, index = 0) => {
  const typePatch = itemListColumnTypePatch(itemListFieldTypeValue(column))
  return {
    ui_key: column.ui_key || `item_col_${column.value || index}_${index}_${Date.now()}`,
    value: column.value || `item_column_${index + 1}`,
    label: column.label || `Column ${index + 1}`,
    ...typePatch,
    options:
      typePatch.control === 'select' && Array.isArray(column.options)
        ? column.options.filter((option) => option && (option.value || option.label))
        : [],
    sort_order: Number(column.sort_order) || index + 1,
  }
}

// Normalizes a table field's `itemList` config. Returns null when the table never had one.
export const normalizeItemList = (field) => {
  const raw = field?.itemList
  if (!raw || typeof raw !== 'object') return null

  const columns = (Array.isArray(raw.columns) ? raw.columns : defaultItemListColumns())
    .map(normalizeItemListColumn)
    .sort((a, b) => a.sort_order - b.sort_order)
  const numericItemKeys = columns.filter(isNumericItemColumn).map((column) => column.value)
  const numericTableKeys = (field.columns || [])
    .filter((column) => !column.hidden && (column.type === 'number' || column.numeric))
    .map((column) => column.value)

  const totalColumn = numericItemKeys.includes(raw.totalColumn)
    ? raw.totalColumn
    : numericItemKeys.includes('sum_insured')
      ? 'sum_insured'
      : numericItemKeys.at(-1) || ''
  const targetColumn =
    totalColumn && numericTableKeys.includes(raw.targetColumn) ? raw.targetColumn : ''

  return {
    enabled: Boolean(raw.enabled),
    label: raw.label || 'Item Details',
    columns,
    totalColumn,
    targetColumn,
  }
}

// ---- Per-row item list values (stored on each table row under ROW_ITEMS_KEY) ----
export const ROW_ITEMS_KEY = '__items'

export const isItemListActive = (field) =>
  field?.control === 'table' &&
  Boolean(field.itemList?.enabled) &&
  Array.isArray(field.itemList.columns) &&
  field.itemList.columns.length > 0

export const rowItemsOf = (row) => (Array.isArray(row?.[ROW_ITEMS_KEY]) ? row[ROW_ITEMS_KEY] : [])

export const emptyRowItem = (itemList) =>
  Object.fromEntries((itemList?.columns || []).map((column) => [column.value, '']))

export const cleanRowItems = (itemList, items) => {
  const columns = itemList?.columns || []
  return (Array.isArray(items) ? items : [])
    .map((item) =>
      Object.fromEntries(
        columns.map((column) => {
          const raw = item?.[column.value]
          const blank = raw === undefined || raw === null || String(raw).trim() === ''
          if (blank) return [column.value, '']
          return [column.value, column.numeric ? Number(raw) || 0 : raw]
        }),
      ),
    )
    .filter((item) => Object.values(item).some((value) => value !== ''))
}

export const rowItemsTotal = (itemList, items) => {
  const key = itemList?.totalColumn
  if (!key) return 0
  return (Array.isArray(items) ? items : []).reduce(
    (sum, item) => sum + (Number(item?.[key]) || 0),
    0,
  )
}

// Minimal RFC 4180 CSV parser (quoted fields, escaped quotes, CRLF/LF, UTF-8 BOM).
export const parseCsvText = (text) => {
  const source = String(text || '').replace(/^﻿/, '')
  const rows = []
  let row = []
  let field = ''
  let inQuotes = false
  for (let i = 0; i < source.length; i++) {
    const char = source[i]
    if (inQuotes) {
      if (char === '"' && source[i + 1] === '"') {
        field += '"'
        i++
      } else if (char === '"') {
        inQuotes = false
      } else {
        field += char
      }
    } else if (char === '"') {
      inQuotes = true
    } else if (char === ',') {
      row.push(field)
      field = ''
    } else if (char === '\n' || char === '\r') {
      if (char === '\r' && source[i + 1] === '\n') i++
      row.push(field)
      rows.push(row)
      row = []
      field = ''
    } else {
      field += char
    }
  }
  if (field !== '' || row.length) {
    row.push(field)
    rows.push(row)
  }
  return rows.filter((cells) => cells.some((cell) => String(cell).trim() !== ''))
}

// Maps CSV text (first row = headers, matched to item column label or key) to row items.
export const rowItemsFromCsv = (itemList, text) => {
  const [headers = [], ...dataRows] = parseCsvText(text)
  const normalize = (value) => String(value || '').trim().toLowerCase()
  const columnsByHeader = new Map()
  ;(itemList?.columns || []).forEach((column) => {
    columnsByHeader.set(normalize(column.label), column)
    columnsByHeader.set(normalize(column.value), column)
  })
  const mapped = headers.map((header) => columnsByHeader.get(normalize(header)) || null)
  if (!mapped.some(Boolean)) {
    return { items: [], error: 'No CSV headers match the item columns. Use the downloaded format.' }
  }
  const items = dataRows.map((cells) => {
    const item = emptyRowItem(itemList)
    mapped.forEach((column, index) => {
      if (!column) return
      let value = String(cells[index] ?? '').trim()
      if (column.numeric) value = value.replace(/,/g, '')
      // Undo the formula-injection guard added on export ('=..., '-...).
      else if (/^'[=+\-@]/.test(value)) value = value.slice(1)
      item[column.value] = value
    })
    return item
  })
  return { items: cleanRowItems(itemList, items), error: '' }
}

export const productFormExcelHeaders = [
  'Field Label',
  'Field Key',
  'Field Type',
  'Default Value',
  'Options',
  'Numeric',
  'Sort Order',
  'Readonly',
]

export const normalPropertySampleRows = [
  [
    'Property Type',
    'property_type',
    'Dropdown',
    'Building',
    'Building\nBuilding and Contents\nStock Only\nPlant and Machinery',
    'No',
    1,
    'No',
  ],
  ['Risk Location Address', 'risk_location_address', 'Address', '', '', 'No', 2, 'No'],
  [
    'Occupancy / Business Description',
    'occupancy_business_description',
    'Text Input',
    'Residential Building',
    '',
    'No',
    3,
    'No',
  ],
  [
    'Construction Type',
    'construction_type',
    'Dropdown',
    'RCC Frame Structure',
    'RCC Frame Structure\nBrick Masonry\nSteel Structure\nMixed Construction',
    'No',
    4,
    'No',
  ],
  ['Building Age (Years)', 'building_age_years', 'Numeric Input', '0', '', 'Yes', 5, 'No'],
  ['Sum Insured - Building', 'sum_insured_building', 'Numeric Input', '0', '', 'Yes', 6, 'No'],
  ['Sum Insured - Contents', 'sum_insured_contents', 'Numeric Input', '0', '', 'Yes', 7, 'No'],
  ['Sum Insured - Stock', 'sum_insured_stock', 'Numeric Input', '0', '', 'Yes', 8, 'No'],
  [
    'Total Sum Insured',
    'total_sum_insured',
    'Numeric Input',
    '@sum_insured_building + @sum_insured_contents + @sum_insured_stock',
    '',
    'Yes',
    9,
    'Yes',
  ],
  [
    'Earthquake Cover Required?',
    'earthquake_cover_required',
    'Dropdown',
    'Yes',
    'Yes\nNo',
    'No',
    10,
    'No',
  ],
  [
    'RSD / Terrorism Cover Required?',
    'rsd_terrorism_cover_required',
    'Dropdown',
    'No',
    'Yes\nNo',
    'No',
    11,
    'No',
  ],
  [
    'Fire Fighting Appliances',
    'fire_fighting_appliances',
    'Text Input',
    'Fire extinguisher available',
    '',
    'No',
    12,
    'No',
  ],
  ['Previous Claim History', 'previous_claim_history', 'Dropdown', 'No', 'Yes\nNo', 'No', 13, 'No'],
]

export const blankPropertyRateValue = () => ({ risk_nature_id: '', property_rate_id: '' })

export const blankTechnicianValue = () => ({
  technician_id: '',
  technician_name: '',
  contact_no: '',
  code: '',
})

export const normalizeTechnicianValue = (value) => {
  if (!value || typeof value !== 'object' || Array.isArray(value)) return blankTechnicianValue()

  return {
    technician_id: value.technician_id ?? value.id ?? '',
    technician_name: value.technician_name ?? value.name ?? '',
    contact_no: value.contact_no ?? value.technician_contact_no ?? value.phone ?? '',
    code: value.code ?? value.technician_code ?? '',
  }
}

export const normalizePropertyRateValue = (value) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) {
    return {
      risk_nature_id: value.risk_nature_id ?? '',
      property_rate_id: value.property_rate_id ?? '',
    }
  }
  if (value === null || value === undefined || value === '') return blankPropertyRateValue()
  return { risk_nature_id: value, property_rate_id: '' }
}

export const blankCurrencyExchangeValue = () => ({
  currency_id: '',
  currency_code: '',
  exchange_rate_id: '',
  exchange_rate: '',
})

export const normalizeCurrencyExchangeValue = (value) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) {
    return {
      currency_id: value.currency_id ?? '',
      currency_code: value.currency_code ?? value.currency?.code ?? '',
      exchange_rate_id: value.exchange_rate_id ?? value.rate_id ?? '',
      exchange_rate: value.exchange_rate ?? value.rate ?? '',
    }
  }
  if (value === null || value === undefined || value === '') return blankCurrencyExchangeValue()
  return { ...blankCurrencyExchangeValue(), currency_id: value }
}

export const currencyExchangeRateValue = (value) => {
  const rate = normalizeCurrencyExchangeValue(value).exchange_rate
  if (rate === '' || rate === null || rate === undefined) return ''
  const numeric = Number(String(rate).replace(/,/g, ''))
  return Number.isFinite(numeric) ? numeric : ''
}

export const currencyExchangeCurrencyValue = (value) =>
  normalizeCurrencyExchangeValue(value).currency_code || ''

export const normalizeExtraField = (ef) =>
  ef
    ? {
        label: ef.label ?? '',
        value: ef.value ?? '',
        key_locked: Boolean(ef.key_locked),
        control: ef.control || 'select',
        type: ef.type || '',
        options: Array.isArray(ef.options) ? ef.options : [],
        defaultValue: ef.defaultValue ?? '',
      }
    : null

export const normalizeExtraFields = (field) => {
  const fields = Array.isArray(field?.extraFields)
    ? field.extraFields
    : field?.extraField
      ? [field.extraField]
      : []
  return fields.map(normalizeExtraField).filter(Boolean)
}

export function isFormulaField(field) {
  return (
    field?.control === 'input' &&
    field?.type === 'number' &&
    typeof field?.defaultValue === 'string' &&
    field.defaultValue.includes('@')
  )
}

export const isPropertyParentField = (field) =>
  field?.control !== 'section' && [1, true, '1', 'true'].includes(field?.property_parent_fields)

export const isPropertyRepeatCountField = (field) =>
  isPropertyParentField(field) &&
  ['input', 'select'].includes(field?.control) &&
  [1, true, '1', 'true'].includes(field?.property_repeat_count)

export const isEligibleSumInsuredLimitField = (field) =>
  field?.control === 'input' && field?.type === 'number' && !field?.hidden

const comparableConditionalValue = (value) => {
  if (!value || typeof value !== 'object') return String(value ?? '').trim()
  return String(value.value ?? value.id ?? value.label ?? value.name ?? '').trim()
}

const comparableConditionalValues = (value) =>
  (Array.isArray(value) ? value : [value]).map(comparableConditionalValue)

export function isPolicyFieldVisible(field, record, fields = []) {
  const condition = field?.visibleIf
  if (!condition?.field) return true

  const requestedKey = String(condition.field)
  let sourceField = fields.find((candidate) => candidate?.value === requestedKey)

  if (!sourceField) {
    const stableSuffix = requestedKey.match(/_(\d+)$/)?.[1]
    if (stableSuffix) {
      const suffixMatches = fields.filter(
        (candidate) =>
          candidate?.control !== 'section' &&
          String(candidate?.value || '').match(/_(\d+)$/)?.[1] === stableSuffix,
      )
      if (suffixMatches.length === 1) sourceField = suffixMatches[0]
    }
  }

  const sourceKey = sourceField?.value || requestedKey
  const actualValues = comparableConditionalValues(record?.[sourceKey])
  const expectedValues = comparableConditionalValues(condition.value)
  const matchesExpectedValue = (value) => expectedValues.includes(value)

  return actualValues.some((actualValue) => {
    if (matchesExpectedValue(actualValue)) return true

    const selectedOption = (sourceField?.options || []).find((option) =>
      (option && typeof option === 'object' ? [option.value, option.label] : [option]).some(
        (value) => comparableConditionalValue(value) === actualValue,
      ),
    )
    if (!selectedOption) return false

    const optionValues =
      selectedOption && typeof selectedOption === 'object'
        ? [selectedOption.value, selectedOption.label]
        : [selectedOption]
    return optionValues.some((value) => matchesExpectedValue(comparableConditionalValue(value)))
  })
}

export function isPolicyTableColumnVisible(column, record, tableField, fields = [], rows = null) {
  if (!column?.visibleIf?.field) return true

  const columns = tableField?.columns || []
  const siblingSource = columns.find((candidate) => candidate?.value === column.visibleIf.field)
  if (siblingSource) {
    const tableRows = Array.isArray(rows)
      ? rows
      : Array.isArray(record?.[tableField?.value])
        ? record[tableField.value]
        : []
    return tableRows.some((row) => isPolicyFieldVisible(column, row, columns))
  }

  return isPolicyFieldVisible(column, record, fields)
}

export const normalizeBuilderField = (field, index = 0) => {
  const normalizedColumns = Array.isArray(field.columns)
    ? field.columns
        .map((column, columnIndex) =>
          normalizeBuilderField(
            {
              ...column,
              value: column.value || `column_${columnIndex + 1}`,
              label: column.label || `Column ${columnIndex + 1}`,
              label_np: column.label_np ?? '',
              control: column.control || 'input',
              type: column.type || '',
              defaultValue: column.defaultValue ?? '',
              numeric: Boolean(column.numeric || column.type === 'number'),
              readonly: Boolean(column.readonly),
              disabled: Boolean(column.disabled),
              required: Boolean(column.required),
              hidden: Boolean(column.hidden),
              is_custom: Boolean(column.is_custom),
              key_locked: Boolean(column.key_locked),
              sort_order: column.sort_order || columnIndex + 1,
              options: Array.isArray(column.options) ? column.options : [],
              derivedFrom: Array.isArray(column.derivedFrom) ? column.derivedFrom : [],
              extraFields: normalizeExtraFields(column),
              extraField: normalizeExtraFields(column)[0] || null,
              showFetchButton: Boolean(column.showFetchButton),
              fetchComparisonField: column.fetchComparisonField || '',
              width: column.width || 'medium',
            },
            columnIndex,
          ),
        )
        .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
    : []

  return {
    ui_key: field.ui_key || `${field.value || 'field'}_${index}_${Date.now()}`,
    value: field.value,
    label: field.label,
    label_np: field.label_np ?? '',
    control: field.control || 'input',
    section_fields: Array.isArray(field.section_fields) ? field.section_fields : [],
    col_span: [10, 12, 15, 20, 30, 60].includes(Number(field.col_span))
      ? Number(field.col_span)
      : 15,
    type: field.type || '',
    defaultValue: field.defaultValue ?? '',
    numeric: Boolean(field.numeric || field.type === 'number'),
    readonly: Boolean(field.readonly),
    disabled: Boolean(field.disabled),
    required: Boolean(field.required),
    hidden: Boolean(field.hidden),
    sum_insured_limit_field:
      isEligibleSumInsuredLimitField(field) &&
      [1, true, '1', 'true'].includes(field.sum_insured_limit_field)
        ? 1
        : 0,
    multi_view_fields: field.multi_view_fields ?? null,
    property_parent_fields:
      field.control === 'section' ? 0 : (field.property_parent_fields ?? null),
    property_repeat_count: isPropertyParentField(field) ? (field.property_repeat_count ?? null) : 0,
    is_custom: Boolean(field.is_custom),
    key_locked: Boolean(field.key_locked),
    sort_order: field.sort_order || index + 1,
    options: field.options || [],
    visibleIf:
      field.visibleIf && field.visibleIf.field
        ? { field: field.visibleIf.field, value: field.visibleIf.value ?? '' }
        : null,
    dynamicSource:
      field.dynamicSource ||
      field.dynamic_source ||
      (field.control === 'dynamic' ? 'risk_natures' : ''),
    lookup_type_id: field.lookup_type_id ?? null,
    lookup_type_label: field.lookup_type_label ?? null,
    lookup_language: field.lookup_language ?? null,
    derivedFrom: field.derivedFrom || [],
    optionsSource:
      field.optionsSource && (field.optionsSource.fields?.length || field.optionsSource.field)
        ? {
            fields:
              field.optionsSource.fields ||
              (field.optionsSource.field ? [field.optionsSource.field] : []),
            map: field.optionsSource.map || {},
          }
        : null,
    extraFields: normalizeExtraFields(field),
    extraField: normalizeExtraFields(field)[0] || null,
    showFetchButton: Boolean(field.showFetchButton),
    multiple: Boolean(field.multiple),
    fetchComparisonField: field.fetchComparisonField || '',
    columns: normalizedColumns,
    default_rows: Array.isArray(field.default_rows) ? field.default_rows : [],
    default_rows_formulas: Array.isArray(field.default_rows_formulas)
      ? field.default_rows_formulas
      : [],
    allowAddRow: Boolean(field.allowAddRow),
    totalLabel: field.totalLabel ?? field.total_label ?? 'Total',
    totalFormulas:
      (field.totalFormulas || field.total_formulas) &&
      typeof (field.totalFormulas || field.total_formulas) === 'object'
        ? field.totalFormulas || field.total_formulas
        : {},
    cellTypes: field.cellTypes && typeof field.cellTypes === 'object' ? field.cellTypes : {},
    cellOptions:
      field.cellOptions && typeof field.cellOptions === 'object' ? field.cellOptions : {},
    columnWidthEnabled: Boolean(field.columnWidthEnabled),
    nepaliLabelEnabled: Boolean(field.nepaliLabelEnabled),
    width: field.width || 'medium',
    ...(field.control === 'table'
      ? { itemList: normalizeItemList({ ...field, columns: normalizedColumns }) }
      : {}),
  }
}
export const sanitizeBuilderFieldForSave = (field) => {
  if (!field || typeof field !== 'object') return field

  const {
    key_locked: _keyLocked,
    ui_key: _uiKey,
    columns,
    default_rows,
    itemList,
    ...rest
  } = field
  const cleanItemList =
    itemList && typeof itemList === 'object'
      ? {
          ...itemList,
          columns: (itemList.columns || []).map(({ ui_key: _itemUiKey, ...column }) => column),
        }
      : undefined
  const cleanRows = Array.isArray(default_rows)
    ? default_rows.map((row) =>
        Object.fromEntries(
          Object.entries(row || {}).filter(([key]) => !key.startsWith('__formula_')),
        ),
      )
    : default_rows
  const formulas = Array.isArray(default_rows)
    ? default_rows.map((row, index) => ({
        ...field.default_rows_formulas?.[index],
        ...Object.fromEntries(
          Object.entries(row || {})
            .filter(([key]) => key.startsWith('__formula_'))
            .map(([key, value]) => [key.slice('__formula_'.length), value]),
        ),
      }))
    : undefined
  return {
    ...rest,
    ...(field.control === 'section'
      ? { property_parent_fields: 0, property_repeat_count: 0 }
      : !isPropertyParentField(field)
        ? { property_repeat_count: 0 }
        : {}),
    ...(Array.isArray(columns) ? { columns: columns.map(sanitizeBuilderFieldForSave) } : {}),
    ...(cleanItemList ? { itemList: cleanItemList } : {}),
    ...(Array.isArray(default_rows)
      ? { default_rows: cleanRows, default_rows_formulas: formulas }
      : {}),
  }
}

export const isCustomProductField = (field) =>
  field.is_custom || String(field.value || '').startsWith('custom_field_')

export const normalizeFieldKey = (value) =>
  String(value || '')
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9_]+/g, '_')
    .replace(/^_+|_+$/g, '')

export const fieldKeySuffix = (field) =>
  String(field.value || '').match(/_(\d+)$/)?.[1] || Date.now()

const currencyExchangeKeySuffix = (field) => {
  const value = String(typeof field === 'object' ? field?.value || '' : field || '')
  const timestamp = [...value.matchAll(/(?:^|_)(\d{10,})(?=_|$)/g)].at(-1)?.[1]
  return timestamp || value.match(/_(\d+)$/)?.[1] || ''
}

export const currencyExchangeCurrencyKey = (field) => {
  const value = String(typeof field === 'object' ? field?.value || '' : field || '')
  const suffix = currencyExchangeKeySuffix(field)
  return suffix ? `currency_${suffix}` : `${normalizeFieldKey(value || 'currency')}_currency`
}

export const currencyExchangeRateKey = (field) => {
  const value = String(typeof field === 'object' ? field?.value || '' : field || '')
  const suffix = currencyExchangeKeySuffix(field)
  return suffix
    ? `exchange_rate_${suffix}`
    : `${normalizeFieldKey(value || 'currency')}_exchange_rate`
}

export const fieldKeyFromLabel = (label, suffix) =>
  `${normalizeFieldKey(label) || 'field'}_${suffix}`

export const excelCellText = (cell) => {
  const value = cell?.value ?? cell ?? ''
  if (value?.richText) return value.richText.map((item) => item.text).join('')
  if (value?.text) return value.text
  if (value?.result !== undefined) return String(value.result)
  return String(value ?? '').trim()
}

export const excelFieldType = (value) => {
  const key = String(value || '')
    .trim()
    .toLowerCase()
  if (['numeric input', 'number', 'input:number'].includes(key))
    return { control: 'input', type: 'number' }
  if (['dropdown', 'select'].includes(key)) return { control: 'select', type: '' }
  if (['radio'].includes(key)) return { control: 'radio', type: '' }
  if (['bs date', 'nepali date', 'nepalidate'].includes(key))
    return { control: 'nepaliDate', type: '' }
  if (['ad date', 'date'].includes(key)) return { control: 'date', type: '' }
  if (['district', 'districts'].includes(key)) return { control: 'districts', type: '' }
  if (['address'].includes(key)) return { control: 'address', type: '' }
  if (['technician', 'technician details', 'technician_details'].includes(key))
    return { control: 'technician', type: '' }
  if (['property rates', 'property_rates'].includes(key))
    return { control: 'property_rates', type: '' }
  if (['currency exchange', 'currency_exchange', 'currency & exchange rate'].includes(key))
    return { control: 'currency_exchange', type: '' }
  if (['currency', 'currency field', 'currency_field'].includes(key))
    return { control: 'currency', type: '' }
  if (
    ['exchange rate', 'exchange_rate', 'exchange rate field', 'exchange_rate_field'].includes(key)
  )
    return { control: 'exchange_rate', type: 'number' }
  return { control: 'input', type: 'text' }
}

export const excelOptions = (value) =>
  String(value || '')
    .split(/\r?\n|,|\|/)
    .map((item) => item.trim())
    .filter(Boolean)
    .map((item) => ({ value: item, label: item }))

export const downloadWorkbook = async (workbook, fileName) => {
  const buffer = await workbook.xlsx.writeBuffer()
  const url = URL.createObjectURL(
    new Blob([buffer], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    }),
  )
  const link = document.createElement('a')
  link.href = url
  link.download = fileName
  link.click()
  URL.revokeObjectURL(url)
}

export function tierRangeLabel(tiers, index) {
  const tier = tiers[index]
  const min = tier.min === '' || tier.min === null ? null : Number(tier.min)
  const max = tier.max === '' || tier.max === null ? null : Number(tier.max)
  const isFirst = index === 0

  if (min === null && max !== null) return `Up to ${max}`
  if (min !== null && max === null) return `Above ${min}`
  if (min !== null && max !== null)
    return isFirst ? `${min} to ${max}` : `Above ${min} up to ${max}`
  return '—'
}

export const sanitizeFilenamePart = (value, fallback) => {
  const clean = String(value || '')
    .replace(/[\\/*?:"<>|]/g, '')
    .replace(/\s+/g, '_')
    .trim()
  return clean || fallback
}
