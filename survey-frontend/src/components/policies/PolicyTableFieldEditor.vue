<script setup>
import { computed, onMounted, watch, ref, nextTick } from 'vue'
import { Trash2, Upload, FileSpreadsheet } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'
import CurrencyExchangeFields from '@/components/kyc/atoms/CurrencyExchangeFields.vue'
import FormulaDefaultInput from '@/components/policies/FormulaDefaultInput.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import { evaluateFormula } from '@/lib/formulaEval'
import { useLookupAutocomplete } from '@/composables/useLookupAutocomplete'
import {
  currencyExchangeCurrencyKey,
  currencyExchangeCurrencyValue,
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  isPolicyTableColumnVisible,
  isRemarksTableColumn,
  normalizeCurrencyExchangeValue,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
  normalizeRemarksTableRows,
  ROW_ITEMS_KEY,
  isItemListActive,
  rowItemsOf,
  rowItemsTotal,
} from '@/lib/policyUtils'
import PolicyRowItemsModal from '@/components/policies/PolicyRowItemsModal.vue'
import ExcelJS from 'exceljs'
import { toast } from 'vue-sonner'

const props = defineProps({
  field: { type: Object, required: true },
  record: { type: Object, required: true },
  visibilityFields: { type: Array, default: () => [] },
  visibilityRecord: { type: Object, default: null },
  isMarineInsuranceClass: { type: Boolean, default: false },
  isPropertyInsuranceProduct: { type: Boolean, default: false },
  showHeading: { type: Boolean, default: true },
  rowsTotal: { type: [Number, String], default: 0 },

  // helpers (all generic: (record, field, column[, value][, rowIndex]) => ...)
  tableFieldRowValue: { type: Function, required: true },
  updateTableFieldRowValue: { type: Function, required: true },
  tableFieldRowExtraValue: { type: Function, required: true },
  updateTableFieldRowExtraValue: { type: Function, required: true },
  tableColumnOptionsFor: { type: Function, required: true },
  tableHasMarineMiddleColumn: { type: Function, required: true },
  ensureRows: { type: Function, required: true },
  addRow: { type: Function, required: true },
  removeRow: { type: Function, required: true },
  sumInsuredColumnFor: { type: Function, required: true },
  snOffset: { type: Number, default: 0 },
  buildGlobalContext: { type: Function, default: null },
  buildResolvedGlobalRows: { type: Function, default: null },
  allowAddRow: { type: Boolean, default: true },
  showAddRowSetting: { type: Boolean, default: false },
  hideAutoTotal: { type: Boolean, default: false },
  showNumericTotals: { type: Boolean, default: false },
  allowDeleteRow: { type: Boolean, default: true },
  formatBoldLabels: { type: Boolean, default: false },
  evaluateFormulas: { type: Boolean, default: false },
  authoringMode: { type: Boolean, default: false },
  formulaOptions: { type: Array, default: () => [] },
  formulaValues: { type: Object, default: () => ({}) },
  columnMessageFor: { type: Function, default: null },
})
const emit = defineEmits(['update:allowAddRow'])
const isNepaliNumberField = (column) =>
  !/phone|contact|mobile|telephone/i.test(`${column.value || ''} ${column.label || ''}`)
const columnIsReadonly = (column) => !props.authoringMode && Boolean(column?.readonly)

// ---- Per-row item list (Property tables with itemList enabled) ----
const itemListActive = computed(() => !props.authoringMode && isItemListActive(props.field))
const itemTargetColumn = computed(() =>
  itemListActive.value && props.field.itemList.targetColumn
    ? (props.field.columns || []).find(
        (column) => column.value === props.field.itemList.targetColumn,
      ) || null
    : null,
)
const rowItems = (rowIndex) => rowItemsOf(props.record?.[props.field.value]?.[rowIndex])
// The target cell is filled from the row's items, so it is locked while the row has any.
function isItemTargetLocked(column, rowIndex) {
  return (
    Boolean(itemTargetColumn.value) &&
    column?.value === itemTargetColumn.value.value &&
    rowItems(rowIndex).length > 0
  )
}
const cellIsReadonly = (column, rowIndex) =>
  columnIsReadonly(column) || isItemTargetLocked(column, rowIndex)

const itemsModal = ref({ open: false, rowIndex: 0 })
const itemsModalTitle = computed(() => {
  const rowIndex = itemsModal.value.rowIndex
  const first = (props.field.columns || [])[0]
  const rowLabel = first ? props.tableFieldRowValue(props.record, props.field, first, rowIndex) : ''
  const heading = props.field.itemList?.label || 'Items'
  return `${heading} – Row ${rowIndex + 1}${rowLabel ? `: ${rowLabel}` : ''}`
})
function openRowItems(rowIndex) {
  itemsModal.value = { open: true, rowIndex }
}
function saveRowItems(items) {
  const { rowIndex } = itemsModal.value
  props.updateTableFieldRowValue(props.record, props.field, { value: ROW_ITEMS_KEY }, items, rowIndex)
  if (itemTargetColumn.value && items.length) {
    props.updateTableFieldRowValue(
      props.record,
      props.field,
      itemTargetColumn.value,
      rowItemsTotal(props.field.itemList, items),
      rowIndex,
    )
  }
}

const importInputRef = ref(null)
const importing = ref(false)
const formatModalOpen = ref(false)

function triggerImportPicker() {
  importInputRef.value?.click()
}

async function handleImportFile(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return

  importing.value = true
  try {
    const buffer = await file.arrayBuffer()
    const workbook = new ExcelJS.Workbook()
    await workbook.xlsx.load(buffer)
    const sheet = workbook.worksheets[0]

    const headerRow = sheet.getRow(1)
    const headerMap = new Map()
    headerRow.eachCell((cell, colNumber) => {
      const headerValue = String(cell.value || '').trim()
      const column = props.field.columns?.find(
        (c) =>
          String(c.label || c.value || '')
            .trim()
            .toLowerCase() === headerValue.toLowerCase(),
      )
      if (column) {
        headerMap.set(colNumber, column)
      }
    })

    if (headerMap.size === 0) {
      toast.error(
        'No matching columns found. Please check the Excel headers match the table columns.',
      )
      return
    }

    const rows = []
    sheet.eachRow((row, rowNumber) => {
      if (rowNumber === 1) return
      const rowData = {}
      headerMap.forEach((column, colNumber) => {
        const cell = row.getCell(colNumber)
        let value = cell.value

        if (column.type === 'year') {
          value = String(value ?? '').replace(/\D/g, '').slice(0, 4)
        } else if (column.type === 'number' || column.numeric) {
          value = Number(value) || 0
        } else if (column.control === 'date' && value) {
          if (typeof value === 'number') {
            const date = new Date((value - 25569) * 86400 * 1000)
            value = date.toISOString().split('T')[0]
          }
        }

        rowData[column.value || column.label] = value
      })
      if (Object.keys(rowData).length > 0) {
        rows.push(rowData)
      }
    })

    const fieldKey = props.field.value
    let currentRows = [...tableRows.value]

    // If there's only one empty row, and we are importing, replace it
    if (currentRows.length === 1 && Object.values(currentRows[0]).every((val) => !val)) {
      currentRows = []
    }

    // Build the complete row data directly
    rows.forEach((rowData, idx) => {
      const newRow = {}
      props.field.columns?.forEach((column) => {
        const key = column.value || column.label
        newRow[key] =
          isRemarksTableColumn(column) && (currentRows.length > 0 || idx > 0)
            ? ''
            : (rowData[key] ?? '')
      })
      currentRows.push(newRow)
    })

    // Directly update the record with the complete data
    props.record[fieldKey] = normalizeRemarksTableRows(props.field, currentRows)

    await nextTick()

    toast.success(`Imported ${rows.length} row${rows.length !== 1 ? 's' : ''}.`)
  } catch (error) {
    console.error('Import error:', error)
    toast.error('Could not import the file. Check the format.')
  } finally {
    importing.value = false
  }
}

function downloadSampleTemplate() {
  const workbook = new ExcelJS.Workbook()
  const sheet = workbook.addWorksheet('Template')

  const headers = visibleColumns.value.map((col) => col.label || col.value)
  sheet.addRow(headers)

  headers.forEach((header, index) => {
    const cell = sheet.getCell(1, index + 1)
    cell.font = { bold: true }
    cell.fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FFE0E0E0' },
    }
  })

  workbook.xlsx.writeBuffer().then((buffer) => {
    const blob = new Blob([buffer], {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `${props.field.label || 'table'}-template.xlsx`
    a.click()
    URL.revokeObjectURL(url)
  })
}

function sampleTemplateValue(column, rowIndex) {
  if (isRemarksTableColumn(column)) return rowIndex === 0 ? 'Overall remarks' : ''
  if (column.type === 'year') return ['2024', '2022', '2020'][rowIndex]
  if (column.control === 'date') return ['2024-01-15', '2024-02-20', '2024-03-10'][rowIndex]
  if (column.type === 'number') return ['1000', '2500', '5000'][rowIndex]
  return `Item 00${rowIndex + 1}`
}

function formatRowLabel(value) {
  const str = String(value ?? '')
  return str.startsWith('*') ? str.slice(1) : str
}
function isBoldRowLabel(value) {
  const bold = String(value ?? '').startsWith('*')
  return bold
}
// Add this function after the imports
function cellIsFormula(value) {
  return (
    (typeof value === 'string' && value.includes('@')) ||
    (typeof value === 'string' && /\$\d+/.test(value))
  )
}

function cellHasFormula(record, field, column, rowIndex) {
  if (isItemTargetLocked(column, rowIndex)) return false
  const key = column.value || column.label
  const row = record?.[field.value]?.[rowIndex]
  return (
    typeof row?.[`__formula_${key}`] === 'string' ||
    cellIsFormula(row?.[key]) ||
    cellIsFormula(column.defaultValue)
  )
}

function extraCellHasFormula(record, field, column, extra, rowIndex = 0) {
  const key = extra.value || `${column.value || column.label}_extra`
  const row = record?.[field.value]?.[rowIndex]
  return (
    typeof row?.[`__formula_${key}`] === 'string' ||
    cellIsFormula(row?.[key]) ||
    cellIsFormula(extra.defaultValue)
  )
}

const exactFieldReferenceKey = (value) =>
  String(value || '')
    .trim()
    .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1] || ''

const hasCurrencySnapshot = (value) =>
  Object.values(normalizeCurrencyExchangeValue(value)).some(
    (item) => item !== '' && item !== null && item !== undefined,
  )

// Separate currency fields fall back to their configured default currency so that
// `@currency_x` references and linked exchange rates show it before the user picks one.
function withCurrencyDefault(config, value) {
  if (config?.control !== 'currency' || hasCurrencySnapshot(value)) return value
  return hasCurrencySnapshot(config.defaultValue)
    ? normalizeCurrencyExchangeValue(config.defaultValue)
    : value
}

function marineRowContext(record, field, rowIndex = 0) {
  const row = record?.[field.value]?.[rowIndex] || {}
  const ctx = { ...props.formulaValues, ...record, ...row }
  ;(field.columns || []).forEach((col) => {
    //here the line starts with ( so the complier might contineu it with the previous line thus it s defensive semicolon
    const key = col.value || col.label
    ctx[key] = withCurrencyDefault(col, props.tableFieldRowValue(record, field, col, rowIndex))
    if (col.control === 'currency_exchange') {
      ctx[currencyExchangeCurrencyKey(col)] = currencyExchangeCurrencyValue(ctx[key])
      ctx[currencyExchangeRateKey(col)] = currencyExchangeRateValue(ctx[key])
    }
    ;(col.extraFields || (col.extraField ? [col.extraField] : [])).forEach((extra) => {
      const ekey = extra.value || `${col.value || col.label}_extra`
      ctx[ekey] = withCurrencyDefault(
        extra,
        props.tableFieldRowExtraValue(record, field, col, extra, rowIndex),
      )
      if (extra.control === 'currency_exchange') {
        ctx[currencyExchangeCurrencyKey(extra)] = currencyExchangeCurrencyValue(ctx[ekey])
        ctx[currencyExchangeRateKey(extra)] = currencyExchangeRateValue(ctx[ekey])
      }
    })
  })
  return ctx
}

function computedMarineValue(raw, record, field, targetField = null, rowIndex = 0) {
  if (!cellIsFormula(raw)) return raw
  const context = marineRowContext(record, field, rowIndex)
  const directKey = exactFieldReferenceKey(raw)
  if (targetField?.control === 'exchange_rate' && directKey) {
    const source = context[directKey]
    if (source && typeof source === 'object') return currencyExchangeRateValue(source)
    if (directKey.startsWith('currency_')) {
      const rateKey = `exchange_rate_${directKey.slice('currency_'.length)}`
      return context[rateKey] ?? record?.[rateKey] ?? ''
    }
  }
  if (targetField && targetField.type !== 'number' && !targetField.numeric && directKey) {
    const value = context[directKey]
    if (value && typeof value === 'object') return currencyExchangeCurrencyValue(value)
    if (directKey.startsWith('currency_')) return value ?? ''
  }
  const result = evaluateFormula(raw, context)
  return result !== null && result !== undefined ? result : raw
}
function linkedCurrencyValue(record, field, targetField, rowIndex = 0) {
  const directKey = exactFieldReferenceKey(targetField?.defaultValue)
  if (!directKey) return {}
  const context = marineRowContext(record, field, rowIndex)
  const value = context[directKey] ?? record?.[directKey]
  if (value && typeof value === 'object') return value
  if (directKey.startsWith('currency_')) {
    const rateKey = `exchange_rate_${directKey.slice('currency_'.length)}`
    return {
      currency_code: value ?? '',
      exchange_rate: context[rateKey] ?? record?.[rateKey] ?? '',
    }
  }
  return value ?? {}
}
function columnKey(column) {
  return column.value || column.label
}
function columnWidthClass(field, column) {
  if (field.columnWidthEnabled) {
    const map = { small: 'w-32', medium: 'w-56', large: 'w-96' }
    return map[column.width || 'medium']
  }
  if (visibleColumns.value.indexOf(column) === 0) return 'w-[28rem]'
  // Property tables without custom widths: keep numeric columns compact.
  if (props.isPropertyInsuranceProduct && isNumericColumn(column)) return 'w-44'
  return ''
}
function cellTypeFor(field, column, rowIndex) {
  if (isRemarksTableColumn(column)) return 'none'
  if ((field.columns || [])[0] === column) return 'none'
  const saved = field.cellTypes?.[rowIndex]?.[columnKey(column)]
  if (saved && saved !== 'none') return saved
  return ['select', 'radio'].includes(column.control) ? 'dropdown' : 'none'
}
function setCellType(field, column, rowIndex, type) {
  if (!field.cellTypes) field.cellTypes = {}
  if (!field.cellTypes[rowIndex]) field.cellTypes[rowIndex] = {}
  field.cellTypes[rowIndex][columnKey(column)] = type
}
function defaultTypeLabel(column) {
  if (['select', 'radio'].includes(column.control)) return 'Dropdown (default)'
  if (column.type === 'year') return 'Year (default)'
  if (column.control === 'date') return 'Date (default)'
  if (column.type === 'number' || column.numeric) return 'Number (default)'
  return 'String (default)'
}
function cellTypeOptionsFor(column) {
  const defaultType =
    column.control === 'date'
      ? 'date_ad'
      : ['select', 'radio'].includes(column.control)
        ? 'dropdown'
        : isNumericColumn(column)
          ? 'number'
          : 'string'
  return [
    { value: 'none', label: defaultTypeLabel(column) },
    { value: 'number', label: 'Number' },
    { value: 'percent', label: 'Percent (%)' },
    { value: 'string', label: 'String' },
    { value: 'dropdown', label: 'Dropdown' },
    { value: 'date_ad', label: 'Date (AD)' },
    { value: 'date_bs', label: 'Date (BS)' },
  ].filter((option) => option.value === 'none' || option.value !== defaultType)
}
function cellOptionsFor(field, column, rowIndex) {
  const custom = field.cellOptions?.[rowIndex]?.[columnKey(column)]
  return Array.isArray(custom) && custom.length ? custom : props.tableColumnOptionsFor(column)
}
// Dropdown columns already define their options on the column itself, so the
// per-cell options editor is only needed when a cell is overridden to a
// dropdown on a non-dropdown column (or already carries custom options).
function showCellOptionsEditor(field, column, rowIndex) {
  if (!['select', 'radio'].includes(column.control)) return true
  const custom = field.cellOptions?.[rowIndex]?.[columnKey(column)]
  return Array.isArray(custom) && custom.length > 0
}
function cellOptionsTextFor(field, column, rowIndex) {
  const custom = field.cellOptions?.[rowIndex]?.[columnKey(column)]
  return (custom || []).map((o) => o.label || o.value).join('\n')
}
function setCellOptions(field, column, rowIndex, text) {
  if (!field.cellOptions) field.cellOptions = {}
  if (!field.cellOptions[rowIndex]) field.cellOptions[rowIndex] = {}
  field.cellOptions[rowIndex][columnKey(column)] = text
    .split('\n')
    .map((v) => v.trim())
    .filter(Boolean)
    .map((v) => ({ value: v, label: v }))
}
const {
  loadLookupTypes,
  filterTypes,
  lookupLanguagesFor,
  matchTrigger,
  fetchLookupValues,
  applySelection,
} = useLookupAutocomplete()

const lookupMenu = ref(null) // { field, column, rowIndex, results }

function onOptionsTextInput(field, column, rowIndex, text) {
  setCellOptions(field, column, rowIndex, text)
  const trigger = matchTrigger(text)
  if (!trigger) {
    lookupMenu.value = null
    return
  }
  loadLookupTypes().then(() => {
    lookupMenu.value = { field, column, rowIndex, results: filterTypes(trigger.query) }
  })
}

async function pickLookupType(field, column, rowIndex, type, language = 'en') {
  const text = cellOptionsTextFor(field, column, rowIndex)
  const values = await fetchLookupValues(type.code, language)
  setCellOptions(field, column, rowIndex, applySelection(text, values))
  lookupMenu.value = null
}

function computedCellValue(target, field, column, rowIndex) {
  const raw = props.tableFieldRowValue(target, field, column, rowIndex)

  if (!cellHasFormula(target, field, column, rowIndex)) return raw
  const storedFormula =
    target?.[field.value]?.[rowIndex]?.[`__formula_${column.value || column.label}`]
  if (!cellIsFormula(raw) && storedFormula) return raw
  const formula = storedFormula || raw
  const directReference = exactFieldReferenceKey(formula)
  if (props.isMarineInsuranceClass && directReference) {
    const directValue = marineRowContext(target, field, rowIndex)[directReference]
    if (
      directReference.startsWith('currency_') ||
      (directValue && typeof directValue === 'object')
    ) {
      return computedMarineValue(formula, target, field, column, rowIndex)
    }
  }
  const key = column.value || column.label
  if (props.buildResolvedGlobalRows && props.snOffsetFor) {
    const resolvedRows = props.buildResolvedGlobalRows(target)
    const currentRow = props.ensureRows(target, field)[rowIndex]
    const stableRowNumber = currentRow?.__underwriting_sort_no
    const resolvedRow = stableRowNumber
      ? resolvedRows.find((row) => row?.__underwriting_sort_no === stableRowNumber)
      : resolvedRows[props.snOffsetFor(target, field) + rowIndex]
    const resolved = resolvedRow?.[key]
    if (resolved !== undefined && resolved !== null && !cellIsFormula(resolved)) return resolved
  }
  const globalRows = props.buildResolvedGlobalRows ? props.buildResolvedGlobalRows(target) : null
  const rows = props.ensureRows(target, field)
  const context = globalRows
    ? { rows: globalRows, primaryColumnKey: key, columns: field.columns }
    : { rows, primaryColumnKey: key, columns: field.columns }
  const result = evaluateFormula(formula, { ...props.formulaValues, ...rows[rowIndex] }, context)
  return result !== null ? result : raw
}

function computedExtraCellValue(target, field, column, extraField) {
  const raw = props.tableFieldRowExtraValue(target, field, column, extraField)
  const key = extraField.value || `${column.value || column.label}_extra`
  const storedFormula = target?.[field.value]?.[0]?.[`__formula_${key}`]
  const formula = storedFormula || (cellIsFormula(raw) ? raw : extraField.defaultValue)
  if (!cellIsFormula(formula)) return raw
  if (!cellIsFormula(raw) && storedFormula) return raw
  if (props.isMarineInsuranceClass) {
    return computedMarineValue(formula, target, field, extraField, 0)
  }
  const rows = props.ensureRows(target, field)
  const result = evaluateFormula(
    formula,
    { ...props.formulaValues, ...rows[0] },
    {
      rows,
      primaryColumnKey: key,
      columns: field.columns,
    },
  )
  return result !== null ? result : raw
}

const firstColumn = computed(() => (props.field.columns || [])[0] || null)

const marineExtraColumnCount = computed(() =>
  Math.max(
    0,
    ...visibleColumns.value.map(
      (column) => (column.extraFields || (column.extraField ? [column.extraField] : [])).length,
    ),
  ),
)

function extraFieldsForColumn(column) {
  return column.extraFields || (column.extraField ? [column.extraField] : [])
}

// Marine layout widths: wide label, narrow extra columns, moderate amount column.
const marineGridTemplate = computed(() =>
  [
    'minmax(0, 3fr)',
    ...Array(marineExtraColumnCount.value).fill('minmax(0, 1fr)'),
    'minmax(0, 1.5fr)',
  ].join(' '),
)

function currencyFieldHasLinkedRate(tableField, currencyField) {
  const currencyKey = currencyField?.value
  if (!currencyKey) return false

  return (tableField.columns || [])
    .flatMap((column) => [column, ...extraFieldsForColumn(column)])
    .some(
      (candidate) =>
        candidate.control === 'exchange_rate' &&
        exactFieldReferenceKey(candidate.defaultValue) === currencyKey,
    )
}

const autoRowsFromFirstColumn = computed(
  () => props.isPropertyInsuranceProduct && firstColumn.value?.control === 'select',
)

const firstColumnOptions = computed(() =>
  autoRowsFromFirstColumn.value ? props.tableColumnOptionsFor(firstColumn.value) : [],
)
const firstColumnOptionsKey = computed(() => firstColumnOptions.value.map((o) => o.value).join('|'))

const tableRows = computed(() => {
  return props.ensureRows(props.record, props.field)
})

function tableColumnIsVisible(column) {
  return isPolicyTableColumnVisible(
    column,
    props.visibilityRecord || props.record,
    props.field,
    props.visibilityFields,
    tableRows.value,
  )
}

const visibleColumns = computed(() => (props.field.columns || []).filter(tableColumnIsVisible))

const visibleSumInsuredColumn = computed(() => {
  const column = props.sumInsuredColumnFor(props.field)
  return !isYearColumn(column) && visibleColumns.value.includes(column) ? column : null
})

function firstColumnDisplayLabel(rowIndex) {
  const value = props.tableFieldRowValue(props.record, props.field, firstColumn.value, rowIndex)
  const match = firstColumnOptions.value.find((o) => String(o.value) === String(value))
  return match?.label ?? firstColumnOptions.value[rowIndex]?.label ?? ''
}

function isYearColumn(column) {
  return column?.type === 'year'
}

function updateYearColumnValue(record, field, column, value, rowIndex) {
  props.updateTableFieldRowValue(
    record,
    field,
    column,
    String(value ?? '').replace(/\D/g, '').slice(0, 4),
    rowIndex,
  )
}

function isNumericColumn(column) {
  return !isYearColumn(column) && (column?.type === 'number' || column?.numeric)
}

function hasNumericRows(column) {
  if (isRemarksTableColumn(column) || isYearColumn(column)) return false
  return tableRows.value.some((_, rowIndex) => {
    const rowType = cellTypeFor(props.field, column, rowIndex)
    if (rowType === 'percent') return false
    return rowType === 'none' ? isNumericColumn(column) : ['number', 'numeric'].includes(rowType)
  })
}

function columnTotal(column) {
  if (isYearColumn(column)) return 0
  return tableRows.value.reduce((sum, row, rowIndex) => {
    const value = props.tableFieldRowValue(props.record, props.field, column, rowIndex)
    const rowType = cellTypeFor(props.field, column, rowIndex)
    const numericRow =
      rowType === 'none' ? isNumericColumn(column) : ['number', 'numeric'].includes(rowType)
    if (!numericRow) return sum
    const number = Number(String(value ?? '').replace(/,/g, ''))
    return Number.isFinite(number) ? sum + number : sum
  }, 0)
}

function totalFormulaFor(column) {
  return String(props.field.totalFormulas?.[columnKey(column)] || '').trim()
}

function evaluatedColumnTotal(column, fallback = columnTotal(column)) {
  const formula = totalFormulaFor(column)
  if (!formula) return fallback

  const resolvedRows = props.buildResolvedGlobalRows?.(props.record)
  const globalContext = props.buildGlobalContext?.(props.record)
  const rows = Array.isArray(resolvedRows) ? resolvedRows : tableRows.value
  const context = {
    ...globalContext,
    rows,
    primaryColumnKey: columnKey(column),
    columns: props.field.columns,
  }
  const result = evaluateFormula(
    formula,
    { ...props.record, ...props.formulaValues, ...tableRows.value[0] },
    context,
  )
  if (result === null || result === undefined) return fallback
  const numeric = Number(result)
  return Number.isFinite(numeric) ? numeric : fallback
}

// The marine layout has a single row and no totals footer, so a numeric column's
// Total Formula is its value: show it read-only and keep the stored row value in sync.
function hasMarineTotalFormula(column) {
  return (
    props.isMarineInsuranceClass &&
    !props.authoringMode &&
    isNumericColumn(column) &&
    Boolean(totalFormulaFor(column))
  )
}

const marineTotalFormulaValues = computed(() =>
  visibleColumns.value
    .filter(hasMarineTotalFormula)
    .map((column) => [column, evaluatedColumnTotal(column)]),
)

watch(
  marineTotalFormulaValues,
  (entries) => {
    entries.forEach(([column, value]) => {
      const current = props.tableFieldRowValue(props.record, props.field, column, 0)
      if (Number(current) === Number(value) && current !== '') return
      props.updateTableFieldRowValue(props.record, props.field, column, value, 0)
    })
  },
  { immediate: true },
)

function displayedColumnTotal(column, fallback = null) {
  if (!totalFormulaFor(column)) return fallback ?? columnTotal(column)
  return evaluatedColumnTotal(column, fallback ?? columnTotal(column))
}

function columnMessage(column) {
  return props.columnMessageFor?.(props.field, column) || null
}

function formatTotal(value) {
  const numeric = Number(value)
  return Number.isFinite(numeric)
    ? numeric.toLocaleString('en-IN', { maximumFractionDigits: 20 })
    : String(value ?? '')
}

function syncAutoRows() {
  if (!autoRowsFromFirstColumn.value) return
  const column = firstColumn.value
  const options = firstColumnOptions.value
  if (!options.length) return

  let rows = props.ensureRows(props.record, props.field)

  // Don't auto-remove rows if allowAddRow is enabled (allows manual row management)
  if (!props.allowAddRow) {
    while (rows.length > options.length) {
      props.removeRow(props.record, props.field, rows.length - 1)
      rows = props.ensureRows(props.record, props.field)
    }
  }

  while (rows.length < options.length) {
    props.addRow(props.record, props.field)
    rows = props.ensureRows(props.record, props.field)
  }

  options.forEach((option, index) => {
    const currentValue = props.tableFieldRowValue(props.record, props.field, column, index)
    if (String(currentValue ?? '') !== String(option.value ?? '')) {
      props.updateTableFieldRowValue(props.record, props.field, column, option.value, index)
    }
  })
}

onMounted(syncAutoRows)
onMounted(() => {
  const col = (props.field.columns || []).find((c) => String(c.value).startsWith('lookuptest'))
  console.log(
    'TABLE-EDITOR-JSON',
    props.authoringMode,
    JSON.stringify({
      control: col?.control,
      optionCount: col?.options?.length,
      cellTypesRow0: props.field.cellTypes?.[0],
    }),
  )
})

watch(() => [autoRowsFromFirstColumn.value, firstColumnOptionsKey.value], syncAutoRows)

onMounted(() => {
  try {
    props.ensureRows(props.record, props.field)
  } catch (e) {
    console.log('[PolicyTableFieldEditor] mounted error', e)
  }
})
</script>

<template>
  <div>
    <div v-if="showHeading" class="mb-2">
      <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ field.label }}</p>
    </div>

    <div
      v-if="visibleColumns.length"
      class="overflow-x-auto rounded-xl border border-gray-200 bg-white/80 dark:border-gray-700 dark:bg-gray-900/40"
    >
      <!-- MARINE: row-per-field layout -->
      <table
        v-if="isMarineInsuranceClass"
        class="min-w-full table-fixed border-collapse text-left text-sm"
      >
        <tbody>
          <tr
            v-for="column in visibleColumns"
            :key="`${column.ui_key}-row`"
            class="grid"
            :style="{ gridTemplateColumns: marineGridTemplate }"
          >
            <th
              class="border border-gray-200 bg-gray-100 px-3 py-2 font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
            >
              {{ column.label || column.value || 'Column' }}
            </th>
            <template
              v-for="extraIndex in marineExtraColumnCount"
              :key="`${column.value}-extra-column-${extraIndex}`"
            >
              <td class="min-w-0 border border-gray-200 px-2 py-2 dark:border-gray-700">
                <template v-if="extraFieldsForColumn(column)[extraIndex - 1]">
                  <CurrencyExchangeFields
                    v-if="extraFieldsForColumn(column)[extraIndex - 1].control === 'currency'"
                    mode="currency"
                    :currency-label="currencyFieldHasLinkedRate(field, extraFieldsForColumn(column)[extraIndex - 1]) ? '' : extraFieldsForColumn(column)[extraIndex - 1].label"
                    :model-value="
                      tableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    :default-value="extraFieldsForColumn(column)[extraIndex - 1].defaultValue"
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                  <CurrencyExchangeFields
                    v-else-if="
                      extraFieldsForColumn(column)[extraIndex - 1].control === 'exchange_rate'
                    "
                    mode="exchange-rate"
                    exchange-rate-label=""
                    class="w-full min-w-0"
                    :model-value="
                      tableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    :currency-value="
                      linkedCurrencyValue(
                        record,
                        field,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                  <CurrencyExchangeFields
                    v-else-if="
                      extraFieldsForColumn(column)[extraIndex - 1].control === 'currency_exchange'
                    "
                    currency-label=""
                    exchange-rate-label=""
                    class="w-full min-w-0"
                    stacked
                    :model-value="
                      tableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    :default-value="extraFieldsForColumn(column)[extraIndex - 1].defaultValue"
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                  <AppSelect
                    v-else-if="extraFieldsForColumn(column)[extraIndex - 1].control === 'select'"
                    :model-value="
                      tableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    :options="
                      (extraFieldsForColumn(column)[extraIndex - 1].options || []).map((o) => ({
                        value: o.value,
                        label: o.label,
                      }))
                    "
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                  <AppInput
                    v-else-if="extraFieldsForColumn(column)[extraIndex - 1].control === 'date'"
                    type="date"
                    :model-value="
                      tableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                  <AppInput
                    v-else
                    :model-value="
                      evaluateFormulas &&
                      extraCellHasFormula(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                        ? computedExtraCellValue(
                            record,
                            field,
                            column,
                            extraFieldsForColumn(column)[extraIndex - 1],
                          )
                        : tableFieldRowExtraValue(
                            record,
                            field,
                            column,
                            extraFieldsForColumn(column)[extraIndex - 1],
                          )
                    "
                    :readonly="
                      evaluateFormulas &&
                      extraCellHasFormula(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                      )
                    "
                    :type="
                      isNumericColumn(extraFieldsForColumn(column)[extraIndex - 1])
                        ? 'number'
                        : 'text'
                    "
                    :nepali-number="
                      isNumericColumn(extraFieldsForColumn(column)[extraIndex - 1]) &&
                      isNepaliNumberField(extraFieldsForColumn(column)[extraIndex - 1])
                    "
                    :input-class="
                      isNumericColumn(extraFieldsForColumn(column)[extraIndex - 1]) &&
                      isNepaliNumberField(extraFieldsForColumn(column)[extraIndex - 1])
                        ? 'text-right'
                        : ''
                    "
                    @update:model-value="
                      updateTableFieldRowExtraValue(
                        record,
                        field,
                        column,
                        extraFieldsForColumn(column)[extraIndex - 1],
                        $event,
                      )
                    "
                  />
                </template>
              </td>
            </template>
            <td
              class="min-w-0 border border-gray-200 px-2 py-2 align-top text-gray-600 dark:border-gray-700 dark:text-gray-300"
            >
              <AppInput
                v-if="hasMarineTotalFormula(column)"
                :model-value="evaluatedColumnTotal(column)"
                readonly
                :nepali-number="isNepaliNumberField(column)"
                input-class="text-right"
              />
              <AddressFields
                v-else-if="column.control === 'address'"
                :model-value="
                  tableFieldRowValue(record, field, column) || {
                    province_id: '',
                    district_id: '',
                    local_level_id: '',
                    ward_no: '',
                    tole: '',
                    house_no: '',
                  }
                "
                :disabled="columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <PolicyRiskRateFields
                v-else-if="column.control === 'property_rates'"
                :model-value="
                  tableFieldRowValue(record, field, column) || {
                    risk_nature_id: '',
                    property_rate_id: '',
                  }
                "
                :readonly="columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <CurrencyExchangeFields
                v-else-if="column.control === 'currency_exchange'"
                currency-label=""
                exchange-rate-label=""
                class="w-full min-w-0"
                stacked
                :model-value="tableFieldRowValue(record, field, column)"
                :default-value="column.defaultValue"
                :readonly="columnIsReadonly(column)"
                :disabled="column.disabled"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <CurrencyExchangeFields
                v-else-if="column.control === 'currency'"
                mode="currency"
                :currency-label="currencyFieldHasLinkedRate(field, column) ? '' : column.label"
                :model-value="computedCellValue(record, field, column, 0)"
                :default-value="column.defaultValue"
                :readonly="columnIsReadonly(column)"
                :disabled="column.disabled"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <CurrencyExchangeFields
                v-else-if="column.control === 'exchange_rate'"
                mode="exchange-rate"
                exchange-rate-label=""
                class="w-full min-w-0"
                :model-value="computedCellValue(record, field, column, 0)"
                :currency-value="linkedCurrencyValue(record, field, column)"
                :disabled="column.disabled || columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <AppInput
                v-else-if="
                  column.control === 'input' &&
                  column.type === 'number' &&
                  String(column.defaultValue || '').includes('@')
                "
                :model-value="
                  evaluateFormulas
                    ? computedCellValue(record, field, column, 0)
                    : tableFieldRowValue(record, field, column)
                "
                readonly
                :nepali-number="isNepaliNumberField(column)"
                :input-class="isNepaliNumberField(column) ? 'text-right' : ''"
              />
              <AppInput
                v-else-if="column.control === 'input' && cellHasFormula(record, field, column, 0)"
                :model-value="
                  evaluateFormulas
                    ? computedCellValue(record, field, column, 0)
                    : tableFieldRowValue(record, field, column)
                "
                readonly
                :nepali-number="isNumericColumn(column) && isNepaliNumberField(column)"
              />
              <AppSelect
                v-else-if="['select', 'radio'].includes(column.control)"
                :model-value="tableFieldRowValue(record, field, column)"
                :options="tableColumnOptionsFor(column)"
                :disabled="columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <AppInput
                v-else-if="column.control === 'date'"
                :model-value="tableFieldRowValue(record, field, column)"
                type="date"
                :readonly="columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <AppInput
                v-else-if="isYearColumn(column)"
                :model-value="tableFieldRowValue(record, field, column)"
                type="text"
                input-mode="numeric"
                pattern="[0-9]{4}"
                :max-length="4"
                placeholder="YYYY"
                :readonly="columnIsReadonly(column)"
                @update:model-value="updateYearColumnValue(record, field, column, $event, 0)"
              />
              <AppInput
                v-else-if="column.type === 'number' || column.numeric"
                :model-value="tableFieldRowValue(record, field, column)"
                :readonly="columnIsReadonly(column) || cellIsFormula(column.defaultValue)"
                type="number"
                :nepali-number="isNepaliNumberField(column)"
                :input-class="isNepaliNumberField(column) ? 'text-right' : ''"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <AppInput
                v-else
                :model-value="tableFieldRowValue(record, field, column)"
                :readonly="columnIsReadonly(column)"
                @update:model-value="updateTableFieldRowValue(record, field, column, $event)"
              />
              <p
                v-if="columnMessage(column)"
                class="mt-1 text-xs"
                :class="
                  columnMessage(column).exceeded
                    ? 'text-red-600 dark:text-red-400'
                    : 'text-sky-700 dark:text-sky-300'
                "
              >
                {{ columnMessage(column).text }}
              </p>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- NON-MARINE: columns-as-columns, with Add/Remove Row -->
      <template v-else>
        <table class="w-max min-w-full table-fixed border-collapse text-left text-sm">
          <thead>
            <tr>
              <th
                class="w-12 border border-gray-200 bg-gray-100 px-0.5 py-2 text-center font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
              >
                SN
              </th>
              <th
                v-for="column in visibleColumns"
                :key="`${column.ui_key}-th`"
                class="border border-gray-200 bg-gray-100 px-3 py-2 font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                :class="columnWidthClass(field, column)"
              >
                {{ column.label || column.value || 'Column' }}
                <p
                  v-if="columnMessage(column)"
                  class="mt-1 text-xs normal-case"
                  :class="
                    columnMessage(column).exceeded
                      ? 'text-red-600 dark:text-red-400'
                      : 'text-sky-700 dark:text-sky-300'
                  "
                >
                  {{ columnMessage(column).text }}
                </p>
              </th>
              <th
                v-if="itemListActive"
                class="w-24 border border-gray-200 bg-gray-100 px-2 py-2 text-center font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
              >
                Actions
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, rowIndex) in tableRows" :key="rowIndex">
              <td
                class="relative w-12 border border-gray-200 px-0.5 py-2 text-center dark:border-gray-700"
              >
                <span class="text-sm text-gray-500 dark:text-gray-400">{{
                  rowIndex + 1
                }}</span>
                <button
                  v-if="!isPropertyInsuranceProduct && (allowDeleteRow || allowAddRow)"
                  type="button"
                  class="absolute right-0.5 bottom-0.5 p-0.5 text-red-600 hover:text-red-500 cursor-pointer"
                  title="Delete"
                  @click="removeRow(record, field, rowIndex)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </td>

              <template v-for="column in visibleColumns" :key="`${column.ui_key}-td-${rowIndex}`">
                <td
                  v-if="shouldRenderTableColumnCell(column, rowIndex)"
                  :rowspan="tableColumnCellRowspan(column, tableRows.length)"
                  class="border border-gray-200 px-2 py-2 align-top text-gray-600 dark:border-gray-700 dark:text-gray-300"
                  :class="columnWidthClass(field, column)"
                >
                  <AppInput
                    v-if="isRemarksTableColumn(column)"
                    type="textarea"
                    :model-value="tableFieldRowValue(record, field, column, 0)"
                    :readonly="cellIsReadonly(column, rowIndex)"
                    @update:model-value="updateTableFieldRowValue(record, field, column, $event, 0)"
                  />
                  <template v-else>
                    <AppSelect
                      v-if="authoringMode && visibleColumns.indexOf(column) !== 0"
                      :model-value="cellTypeFor(field, column, rowIndex)"
                      :options="cellTypeOptionsFor(column)"
                      class="mb-1"
                      @update:model-value="setCellType(field, column, rowIndex, $event)"
                    />
                    <AppInput
                      v-if="cellTypeFor(field, column, rowIndex) === 'string'"
                      :model-value="
                        formatBoldLabels
                          ? formatRowLabel(tableFieldRowValue(record, field, column, rowIndex))
                          : tableFieldRowValue(record, field, column, rowIndex)
                      "
                      :readonly="
                        cellIsReadonly(column, rowIndex) ||
                        (formatBoldLabels &&
                          isBoldRowLabel(tableFieldRowValue(record, field, column, rowIndex)))
                      "
                      :input-class="
                        formatBoldLabels &&
                        isBoldRowLabel(tableFieldRowValue(record, field, column, rowIndex))
                          ? 'font-bold'
                          : ''
                      "
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <div
                      v-else-if="cellTypeFor(field, column, rowIndex) === 'percent'"
                      class="relative"
                    >
                      <AppInput
                        :model-value="
                          evaluateFormulas && cellHasFormula(record, field, column, rowIndex)
                            ? computedCellValue(record, field, column, rowIndex)
                            : tableFieldRowValue(record, field, column, rowIndex)
                        "
                        type="number"
                        input-mode="decimal"
                        input-class="pr-8 text-right"
                        :readonly="
                          cellIsReadonly(column, rowIndex) ||
                          (evaluateFormulas && cellHasFormula(record, field, column, rowIndex))
                        "
                        @update:model-value="
                          updateTableFieldRowValue(record, field, column, $event, rowIndex)
                        "
                      />
                      <span
                        class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400"
                        >%</span
                      >
                    </div>
                    <div
                      v-else-if="cellTypeFor(field, column, rowIndex) === 'dropdown'"
                      class="space-y-1"
                    >
                      <AppSelect
                        :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                        :options="cellOptionsFor(field, column, rowIndex)"
                        :disabled="cellIsReadonly(column, rowIndex)"
                        @update:model-value="
                          updateTableFieldRowValue(record, field, column, $event, rowIndex)
                        "
                      />
                      <div
                        v-if="authoringMode && showCellOptionsEditor(field, column, rowIndex)"
                        class="relative"
                      >
                        <AppInput
                          type="textarea"
                          placeholder="One option per line, or type @ to pull a lookup"
                          :model-value="cellOptionsTextFor(field, column, rowIndex)"
                          @update:model-value="onOptionsTextInput(field, column, rowIndex, $event)"
                        />
                        <ul
                          v-if="
                            lookupMenu &&
                            lookupMenu.field === field &&
                            lookupMenu.column === column &&
                            lookupMenu.rowIndex === rowIndex &&
                            lookupMenu.results.length
                          "
                          class="absolute z-10 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                        >
                          <li
                            v-for="type in lookupMenu.results"
                            :key="type.code"
                            class="flex items-center justify-between gap-3 px-3 py-1.5 text-sm hover:bg-sky-50 dark:hover:bg-sky-900/30"
                          >
                            <span class="min-w-0 flex-1 truncate">{{ type.label }}</span>
                            <span class="flex shrink-0 gap-1">
                              <button
                                v-for="language in lookupLanguagesFor(type)"
                                :key="language.value"
                                type="button"
                                class="rounded border border-sky-300 px-1.5 py-0.5 text-[11px] font-medium text-sky-700 hover:bg-sky-100 dark:border-sky-700 dark:text-sky-200 dark:hover:bg-sky-800"
                                :title="`Use ${language.label} values`"
                                @click="
                                  pickLookupType(field, column, rowIndex, type, language.value)
                                "
                              >
                                {{ language.shortLabel }}
                              </button>
                            </span>
                          </li>
                        </ul>
                      </div>
                    </div>
                    <AppInput
                      v-else-if="cellTypeFor(field, column, rowIndex) === 'date_ad'"
                      type="date"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <PolicyAgeInput
                      v-else-if="column.control === 'age'"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <NpDatePicker
                      v-else-if="cellTypeFor(field, column, rowIndex) === 'date_bs'"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :disabled="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <FormulaDefaultInput
                      v-else-if="cellTypeFor(field, column, rowIndex) === 'formula'"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :options="formulaOptions"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else-if="autoRowsFromFirstColumn && field.columns.indexOf(column) === 0"
                      :model-value="firstColumnDisplayLabel(rowIndex)"
                      readonly
                    />
                    <AddressFields
                      v-else-if="column.control === 'address'"
                      :model-value="
                        tableFieldRowValue(record, field, column, rowIndex) || {
                          province_id: '',
                          district_id: '',
                          local_level_id: '',
                          ward_no: '',
                          tole: '',
                          house_no: '',
                        }
                      "
                      :disabled="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <PolicyRiskRateFields
                      v-else-if="column.control === 'property_rates'"
                      :model-value="
                        tableFieldRowValue(record, field, column, rowIndex) || {
                          risk_nature_id: '',
                          property_rate_id: '',
                        }
                      "
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <CurrencyExchangeFields
                      v-else-if="column.control === 'currency_exchange'"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :default-value="column.defaultValue"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      :disabled="column.disabled"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <CurrencyExchangeFields
                      v-else-if="column.control === 'currency'"
                      mode="currency"
                      :currency-label="column.label"
                      :model-value="computedCellValue(record, field, column, rowIndex)"
                      :default-value="column.defaultValue"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      :disabled="column.disabled"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <CurrencyExchangeFields
                      v-else-if="column.control === 'exchange_rate'"
                      mode="exchange-rate"
                      :exchange-rate-label="column.label"
                      :model-value="computedCellValue(record, field, column, rowIndex)"
                      :currency-value="linkedCurrencyValue(record, field, column, rowIndex)"
                      :disabled="column.disabled || cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else-if="
                        column.control === 'input' &&
                        column.type === 'number' &&
                        String(column.defaultValue || '').includes('@')
                      "
                      :model-value="
                        evaluateFormulas
                          ? computedCellValue(record, field, column, rowIndex)
                          : tableFieldRowValue(record, field, column, rowIndex)
                      "
                      readonly
                      :nepali-number="isNepaliNumberField(column)"
                      :input-class="isNepaliNumberField(column) ? 'text-right' : ''"
                    />
                    <AppSelect
                      v-else-if="['select', 'radio'].includes(column.control)"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :options="tableColumnOptionsFor(column)"
                      :disabled="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else-if="column.control === 'date'"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      type="date"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else-if="isYearColumn(column)"
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      type="text"
                      input-mode="numeric"
                      pattern="[0-9]{4}"
                      :max-length="4"
                      placeholder="YYYY"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      @update:model-value="
                        updateYearColumnValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <FormulaDefaultInput
                      v-else-if="
                        !evaluateFormulas &&
                        (column.type === 'number' ||
                          column.numeric ||
                          cellTypeFor(field, column, rowIndex) === 'number')
                      "
                      :model-value="tableFieldRowValue(record, field, column, rowIndex)"
                      :options="formulaOptions"
                      :readonly="cellIsReadonly(column, rowIndex)"
                      placeholder="Number or formula, e.g. $3%*($1+$2)"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else-if="
                        evaluateFormulas &&
                        (column.type === 'number' ||
                          column.numeric ||
                          cellTypeFor(field, column, rowIndex) === 'number' ||
                          cellHasFormula(record, field, column, rowIndex))
                      "
                      :input-class="
                        isNepaliNumberField(column)
                          ? 'text-right w-full px-3 py-2 border border-gray-300 rounded-md'
                          : 'w-full px-3 py-2 border border-gray-300 rounded-md'
                      "
                      :model-value="computedCellValue(record, field, column, rowIndex)"
                      :readonly="
                        cellIsReadonly(column, rowIndex) || cellHasFormula(record, field, column, rowIndex)
                      "
                      type="number"
                      :nepali-number="isNepaliNumberField(column)"
                      step="any"
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                    <AppInput
                      v-else
                      :model-value="
                        evaluateFormulas && cellHasFormula(record, field, column, rowIndex)
                          ? computedCellValue(record, field, column, rowIndex)
                          : formatBoldLabels
                            ? formatRowLabel(tableFieldRowValue(record, field, column, rowIndex))
                            : tableFieldRowValue(record, field, column, rowIndex)
                      "
                      :readonly="
                        (evaluateFormulas && cellHasFormula(record, field, column, rowIndex)) ||
                        cellIsReadonly(column, rowIndex) ||
                        (formatBoldLabels &&
                          isBoldRowLabel(tableFieldRowValue(record, field, column, rowIndex)))
                      "
                      :input-class="
                        formatBoldLabels &&
                        isBoldRowLabel(tableFieldRowValue(record, field, column, rowIndex))
                          ? 'font-bold'
                          : ''
                      "
                      @update:model-value="
                        updateTableFieldRowValue(record, field, column, $event, rowIndex)
                      "
                    />
                  </template>
                  <p
                    v-if="isItemTargetLocked(column, rowIndex)"
                    class="mt-0.5 text-[10px] text-teal-700 dark:text-teal-300"
                  >
                    From items
                  </p>
                </td>
              </template>
              <td
                v-if="itemListActive"
                class="w-24 border border-gray-200 px-2 py-2 text-center align-top dark:border-gray-700"
              >
                <button
                  type="button"
                  class="whitespace-nowrap rounded-md px-2 py-1 text-xs font-medium"
                  :class="
                    rowItems(rowIndex).length
                      ? 'bg-teal-600 text-white hover:bg-teal-700'
                      : 'border border-teal-500 text-teal-700 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-900/30'
                  "
                  :title="field.itemList.label || 'Items'"
                  @click="openRowItems(rowIndex)"
                >
                  Items ({{ rowItems(rowIndex).length }})
                </button>
              </td>
            </tr>
          </tbody>
          <tfoot
            v-if="
              (showNumericTotals && visibleColumns.some(hasNumericRows) && !hideAutoTotal) ||
              (visibleSumInsuredColumn && !hideAutoTotal)
            "
          >
            <tr>
              <td
                class="w-12 border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/60"
              ></td>
              <td
                v-for="column in visibleColumns"
                :key="`${column.ui_key}-tf`"
                class="border border-gray-200 bg-gray-50 px-3 py-2 font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-200"
                :class="[
                  columnWidthClass(field, column),
                  hasNumericRows(column) || column === visibleSumInsuredColumn ? 'text-right' : '',
                ]"
              >
                <template v-if="showNumericTotals && hasNumericRows(column)">{{
                  formatTotal(evaluatedColumnTotal(column))
                }}</template>
                <template v-else-if="column === visibleSumInsuredColumn">{{
                  formatTotal(displayedColumnTotal(column, rowsTotal))
                }}</template>
                <template v-else-if="visibleColumns.indexOf(column) === 0">{{
                  field.totalLabel || 'Total'
                }}</template>
              </td>
              <td
                v-if="itemListActive"
                class="w-24 border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/60"
              ></td>
            </tr>
          </tfoot>
        </table>
        <div
          v-if="!isPropertyInsuranceProduct && (allowAddRow || showAddRowSetting)"
          class="mt-2 flex items-center justify-between p-2"
        >
          <label v-if="showAddRowSetting" class="flex items-center gap-2 text-sm">
            <input
              :checked="field && field.allowAddRow"
              type="checkbox"
              @change="emit('update:allowAddRow', $event.target.checked)"
            />
            Make Add Row available for normal users
          </label>
          <div class="flex items-center gap-2">
            <AppButton
              v-if="allowAddRow && !authoringMode"
              type="button"
              variant="ghost"
              size="sm"
              @click.stop="formatModalOpen = true"
            >
              <FileSpreadsheet class="h-4 w-4" />
              View Excel Format
            </AppButton>
            <AppButton
              v-if="allowAddRow && !authoringMode"
              type="button"
              variant="secondary"
              size="sm"
              :loading="importing"
              @click.stop="triggerImportPicker"
            >
              <Upload class="h-4 w-4" />
              Import from Excel
            </AppButton>
            <input
              ref="importInputRef"
              type="file"
              accept=".xlsx,.xls"
              class="hidden"
              @change="handleImportFile"
              clear
            />
            <AppButton
              v-if="allowAddRow"
              type="button"
              variant="success"
              size="sm"
              @click.stop="
                () => {
                  addRow(record, field)
                }
              "
              >+ Add Row</AppButton
            >
          </div>
        </div>
      </template>
    </div>
    <div
      v-else
      class="rounded-lg border border-dashed border-gray-300 p-3 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
    >
      {{
        (field.columns || []).length
          ? 'No columns match the current visibility conditions.'
          : 'No columns added yet.'
      }}
    </div>

    <AppTeleport
      v-if="!authoringMode && !isPropertyInsuranceProduct"
      v-model="formatModalOpen"
      title="Expected Excel Format"
      size="md"
    >
      <div class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
        <p>The first row must be the header with column names matching the table columns.</p>
        <div
          class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
        >
          <table class="min-w-full border-collapse text-left">
            <thead>
              <tr>
                <th
                  v-for="column in visibleColumns"
                  :key="column.ui_key"
                  class="border border-gray-200 bg-gray-100 px-3 py-2 font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                >
                  {{ column.label || column.value }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td
                  v-for="column in visibleColumns"
                  :key="`${column.ui_key}-1`"
                  class="border border-gray-200 px-3 py-2 text-gray-500 dark:border-gray-700 dark:text-gray-400"
                >
                  {{ sampleTemplateValue(column, 0) }}
                </td>
              </tr>
              <tr>
                <td
                  v-for="column in visibleColumns"
                  :key="`${column.ui_key}-2`"
                  class="border border-gray-200 px-3 py-2 text-gray-500 dark:border-gray-700 dark:text-gray-400"
                >
                  {{ sampleTemplateValue(column, 1) }}
                </td>
              </tr>
              <tr>
                <td
                  v-for="column in visibleColumns"
                  :key="`${column.ui_key}-3`"
                  class="border border-gray-200 px-3 py-2 text-gray-500 dark:border-gray-700 dark:text-gray-400"
                >
                  {{ sampleTemplateValue(column, 2) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end gap-2">
          <AppButton variant="ghost" @click="formatModalOpen = false">Close</AppButton>
          <AppButton variant="primary" @click="downloadSampleTemplate">Download Template</AppButton>
        </div>
      </div>
    </AppTeleport>

    <PolicyRowItemsModal
      v-if="itemListActive"
      v-model="itemsModal.open"
      :item-list="field.itemList"
      :items="rowItems(itemsModal.rowIndex)"
      :title="itemsModalTitle"
      :target-label="itemTargetColumn?.label || ''"
      @save="saveRowItems"
    />
  </div>
</template>
