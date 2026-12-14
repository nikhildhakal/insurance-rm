import { evaluateFormula } from '@/lib/formulaEval'
import { evaluateDateAwareFormula } from '@/lib/dateFormula'
import { analyze } from '@/lib/formulaEngine'
import {
  currencyExchangeCurrencyKey,
  currencyExchangeCurrencyValue,
  currencyExchangeRateKey,
  currencyExchangeRateValue,
  normalizeCurrencyExchangeValue,
  isPolicyTableColumnVisible,
  isRemarksTableColumn,
  normalizeRemarksTableRows,
  isItemListActive,
  rowItemsOf,
} from '@/lib/policyUtils'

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

// Track recalculation calls to prevent infinite loops
const recalculationCounts = new Map()
const MAX_RECALCULATIONS = 5 // Reduced to catch loops faster
let isRecalculating = false // Global lock to prevent nested recalculation
const stableRowNumberKey = '__underwriting_sort_no'
const hasFormulaRefs = (value) => typeof value === 'string' && analyze(value).refs.length > 0
function formulaKey(key) {
  return `__formula_${key}`
}

const exactFieldReferenceKey = (value) =>
  String(value || '')
    .trim()
    .match(/^@([a-zA-Z_][a-zA-Z0-9_]*)$/)?.[1] || ''

const managedScalarKeys = (value) => [
  ...new Set(
    [...String(value || '').matchAll(/@((?:settings_|lookup_)[a-zA-Z0-9_]+)/g)].map(
      (match) => match[1],
    ),
  ),
]

const isNumericInput = (field) => field?.type === 'number' || Boolean(field?.numeric)

function tableFieldItems(field) {
  return (field.columns || []).flatMap((column) => [
    { config: column, key: column.value || column.label },
    ...(column.extraFields || (column.extraField ? [column.extraField] : [])).map((extra) => ({
      config: extra,
      key: extra.value || `${column.value || column.label}_extra`,
    })),
  ])
}

function configuredRowCount(field) {
  return Math.max(Array.isArray(field?.default_rows) ? field.default_rows.length : 0, 1)
}

export function applyTemplateFormulas(field, row, templateRow = {}, rowIndex = 0) {
  const formulas = field.default_rows_formulas?.[rowIndex] || field.default_rows_formulas?.[0] || {}
  tableFieldItems(field).forEach(({ config, key }) => {
    const formula =
      formulas[key] ?? templateRow[formulaKey(key)] ?? templateRow[key] ?? config.defaultValue
    if (hasFormulaRefs(formula)) row[formulaKey(key)] = formula
  })
  return row
}

export function usePolicyTableFields(
  isMarineInsuranceClass,
  authoringMode = false,
  allTableFieldsRef = null,
  formulaValuesRef = null,
) {
  const marineEnabled = () => Boolean(isMarineInsuranceClass?.value ?? isMarineInsuranceClass)

  function hasCurrencyExchangeSnapshot(value) {
    const normalized = normalizeCurrencyExchangeValue(value)
    return Object.values(normalized).some(
      (item) => item !== '' && item !== null && item !== undefined,
    )
  }

  function syncCurrencyExchangeValue(row, item, key) {
    const hasStoredValue = Object.prototype.hasOwnProperty.call(row, key)
    const sourceValue = hasStoredValue ? row[key] : item.defaultValue
    if (!hasStoredValue && !hasCurrencyExchangeSnapshot(sourceValue)) return

    row[currencyExchangeRateKey(item)] = currencyExchangeRateValue(sourceValue)
    if (marineEnabled()) {
      row[currencyExchangeCurrencyKey(item)] = currencyExchangeCurrencyValue(sourceValue)
    }
  }

  // A separate `currency` column only shows its configured default visually; seed it
  // into the row so formulas such as `@currency_x` and linked exchange rates resolve.
  function seedCurrencyDefault(row, item, key) {
    if (!marineEnabled() || item?.control !== 'currency') return
    if (hasCurrencyExchangeSnapshot(row[key])) return
    if (!hasCurrencyExchangeSnapshot(item.defaultValue)) return
    row[key] = normalizeCurrencyExchangeValue(item.defaultValue)
  }

  function syncCurrencyExchangeRates(field, row) {
    const localDerivedKeys = new Set()
    ;(field.columns || []).forEach((column) => {
      seedCurrencyDefault(row, column, column.value || column.label)
      ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach((extra) =>
        seedCurrencyDefault(row, extra, extra.value || `${column.value || column.label}_extra`),
      )
      if (column.control === 'currency_exchange') {
        localDerivedKeys.add(currencyExchangeRateKey(column))
        if (marineEnabled()) localDerivedKeys.add(currencyExchangeCurrencyKey(column))
        syncCurrencyExchangeValue(row, column, column.value || column.label)
      }
      ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach((extra) => {
        if (extra.control !== 'currency_exchange') return
        const key = extra.value || `${column.value || column.label}_extra`
        localDerivedKeys.add(currencyExchangeRateKey(extra))
        if (marineEnabled()) localDerivedKeys.add(currencyExchangeCurrencyKey(extra))
        syncCurrencyExchangeValue(row, extra, key)
      })
    })
    return localDerivedKeys
  }

  function maskHiddenColumnValues(field, values, visibilityRecord, rows = []) {
    if (!field) return values

    const maskedValues = { ...values }
    ;(field.columns || []).forEach((column) => {
      if (isPolicyTableColumnVisible(column, visibilityRecord, field, [], rows)) return

      const key = column.value || column.label
      if (key) maskedValues[key] = 0
      maskedValues[currencyExchangeCurrencyKey(column)] = 0
      maskedValues[currencyExchangeRateKey(column)] = 0
      ;(column.extraFields || (column.extraField ? [column.extraField] : [])).forEach((extra) => {
        const extraKey = extra.value || `${key}_extra`
        maskedValues[extraKey] = 0
        maskedValues[currencyExchangeCurrencyKey(extra)] = 0
        maskedValues[currencyExchangeRateKey(extra)] = 0
      })
    })
    return maskedValues
  }

  function formulaValuesForRow(
    row,
    localDerivedKeys = new Set(),
    field = null,
    visibilityRecord = null,
    rows = null,
  ) {
    const globalValues = formulaValuesRef?.value ?? formulaValuesRef ?? {}
    const values = { ...globalValues, ...visibilityRecord, ...row }
    Object.entries(globalValues).forEach(([key, value]) => {
      if (!localDerivedKeys.has(key) && /^(?:currency|exchange_rate)_/.test(key)) {
        values[key] = value
      }
    })
    if (!field) return values

    return maskHiddenColumnValues(
      field,
      values,
      { ...globalValues, ...visibilityRecord, ...row },
      rows || [row],
    )
  }

  function evaluateConfiguredInput(formula, config, values, tableContext) {
    const scalarKeys = managedScalarKeys(formula)
    if (
      scalarKeys.length &&
      !scalarKeys.every((key) => Object.prototype.hasOwnProperty.call(values, key))
    ) {
      return null
    }

    const directKey = exactFieldReferenceKey(formula)
    if (config.control === 'exchange_rate') {
      const source = values[directKey]
      // A separate currency field stores its own snapshot (with exchange_rate).
      if (source && typeof source === 'object') return currencyExchangeRateValue(source)
      // A currency derived from a combined currency_exchange field has a sibling rate key.
      if (directKey.startsWith('currency_')) {
        const linkedRateKey = `exchange_rate_${directKey.slice('currency_'.length)}`
        const rate = values[linkedRateKey]
        if (rate !== undefined && rate !== null && rate !== '') {
          const numeric = Number(String(rate).replace(/,/g, ''))
          return Number.isFinite(numeric) ? numeric : ''
        }
      }
      return currencyExchangeRateValue(source)
    }
    if (directKey.startsWith('exchange_rate_')) {
      return values[directKey] ?? ''
    }
    if (!isNumericInput(config) && directKey.startsWith('lookup_')) {
      return values[directKey] ?? ''
    }
    if (marineEnabled() && !isNumericInput(config) && directKey) {
      const value = values[directKey]
      if (value && typeof value === 'object') return currencyExchangeCurrencyValue(value)
      if (directKey.startsWith('currency_')) return value ?? ''
    }

    const refs = analyze(formula).refs
    return refs.some((ref) => ref.kind === 'field') && !refs.some((ref) => ref.kind === 'row')
      ? evaluateDateAwareFormula(formula, values)
      : evaluateFormula(formula, values, tableContext)
  }

  function buildGlobalContext(record) {
    ensureStableRowNumbers(record)
    const rows = []
    const rowColumns = []
    const rowFields = []
    const rowsByField = new Map()
    ;(allTableFieldsRef?.value || []).forEach((tf) => {
      // Avoid calling ensureTableFieldValue here to prevent recursion when
      // ensureTableFieldValue itself calls buildGlobalContext. Use already
      // saved rows on the record if present; otherwise fall back to
      // the field's default_rows or a single empty row shaped from
      // the field columns.
      let tfRows = Array.isArray(record?.[tf.value])
        ? record[tf.value].map((r, i) =>
            applyTemplateFormulas(tf, { ...r }, tf.default_rows?.[i], i),
          )
        : null
      if (!Array.isArray(tfRows)) {
        if (Array.isArray(tf.default_rows) && tf.default_rows.length) {
          tfRows = tf.default_rows.map((r, i) => applyTemplateFormulas(tf, { ...r }, r, i))
        } else {
          tfRows = [
            Object.fromEntries(
              (tf.columns || []).flatMap((column) => [
                [column.value || column.label, column.defaultValue ?? ''],
                ...(column.extraFields || (column.extraField ? [column.extraField] : [])).map(
                  (extra) => [extra.value || `${column.value}_extra`, extra.defaultValue ?? ''],
                ),
              ]),
            ),
          ]
        }
      }
      tfRows = normalizeRemarksTableRows(tf, tfRows)
      rowsByField.set(tf, tfRows)
      tfRows.forEach((r) => {
        rows.push(r)
        rowColumns.push(tf.columns || [])
        rowFields.push(tf)
      })
    })
    const visibilityRecord = { ...(formulaValuesRef?.value ?? formulaValuesRef), ...record }
    const visibleFormulaRows = rows.map((row, index) =>
      maskHiddenColumnValues(
        rowFields[index],
        row,
        { ...visibilityRecord, ...row },
        rowsByField.get(rowFields[index]) || [],
      ),
    )
    return { rows: visibleFormulaRows, rowColumns }
  }
  function recalcAllTables(target, editedField, editedRowIndex, editedKey) {
    const tables = allTableFieldsRef?.value?.length ? allTableFieldsRef.value : [editedField]
    tables.forEach((tf) => {
      const rows = ensureTableFieldValue(target, tf)
      rows.forEach((r, i) => {
        const skip = tf === editedField && i === editedRowIndex ? editedKey : null
        // Rebuild this copied context after every row so formulas see values
        // recalculated earlier in the same update.
        const globalContext = allTableFieldsRef ? buildGlobalContext(target) : null
        const recalculated = recalcTableFormulaColumns(tf, r, rows, skip, globalContext, target)
        if (!deepEqual(rows[i], recalculated)) rows[i] = recalculated
      })
      const newRows = [...rows]
      if (!deepEqual(target[tf.value], newRows)) target[tf.value] = newRows
    })
  }
  function snOffsetFor(record, field) {
    let offset = 0
    for (const tf of allTableFieldsRef?.value || []) {
      if (tf.value === field.value) break
      const len = ensureTableFieldValue(record, tf).length

      offset += len
    }
    return offset
  }

  // Formula row references ($3, $4, ...) represent the underwriting layout,
  // not the current visual position. Keep that number stable when a user adds
  // rows to an earlier table. Newly added rows receive numbers after the
  // configured underwriting layout.
  function ensureStableRowNumbers(record) {
    const tables = allTableFieldsRef?.value || []
    if (!record || !tables.length) return

    const configuredTotal = tables.reduce((total, field) => total + configuredRowCount(field), 0)
    const used = new Set()
    let nextExtraNumber = configuredTotal + 1
    let configuredOffset = 0

    tables.forEach((field) => {
      const rows = Array.isArray(record[field.value]) ? record[field.value] : []
      const configuredCount = configuredRowCount(field)
      rows.forEach((row, rowIndex) => {
        const existing = Number(row?.[stableRowNumberKey])
        if (Number.isInteger(existing) && existing > 0 && !used.has(existing)) {
          used.add(existing)
          return
        }

        const configuredNumber = configuredOffset + rowIndex + 1
        if (rowIndex < configuredCount && !used.has(configuredNumber)) {
          row[stableRowNumberKey] = configuredNumber
          used.add(configuredNumber)
          return
        }

        while (used.has(nextExtraNumber)) nextExtraNumber += 1
        row[stableRowNumberKey] = nextExtraNumber
        used.add(nextExtraNumber)
        nextExtraNumber += 1
      })
      configuredOffset += configuredCount
    })
  }

  function recalcTableFormulaColumns(
    field,
    row,
    allRows = null,
    skipKey = null,
    globalContext = null,
    visibilityRecord = null,
  ) {
    const localDerivedKeys = syncCurrencyExchangeRates(field, row)
    const columns = field.columns || []
    const items = tableFieldItems(field)
    const baseContext = globalContext
      ? { ...globalContext }
      : allRows
        ? { rows: allRows, columns }
        : null
    const maxPasses = items.length + 2
    // A row with items gets its item-list target cell from the item total, not a formula.
    const itemTargetKey =
      isItemListActive(field) && rowItemsOf(row).length ? field.itemList.targetColumn : ''

    for (let pass = 0; pass < maxPasses; pass++) {
      let changed = false
      items.forEach(({ config, key }) => {
        if (key === skipKey) return
        if (itemTargetKey && key === itemTargetKey) return
        const storedFormula =
          row[formulaKey(key)] ??
          (hasFormulaRefs(config.defaultValue) ? config.defaultValue : undefined)
        if (
          ['input', 'exchange_rate'].includes(config.control) &&
          typeof storedFormula === 'string'
        ) {
          const tableContext = baseContext ? { ...baseContext, primaryColumnKey: key } : null
          const values = formulaValuesForRow(
            row,
            localDerivedKeys,
            field,
            visibilityRecord,
            allRows,
          )
          const result = evaluateConfiguredInput(storedFormula, config, values, tableContext)
          const sameVal = row[key] === result || (Number.isNaN(result) && Number.isNaN(row[key]))
          if (result !== null && !sameVal) {
            row[key] = result
            changed = true
          }
        }
      })
      if (!changed) break
    }
    return row
  }
  function ensureTableFieldValue(target, field) {
    // Add null check for field to prevent "Cannot read properties of undefined" error
    if (!field) {
      console.error('[DEBUG] ensureTableFieldValue called with undefined field')
      return []
    }

    // Global lock to prevent infinite recalculation loops
    if (isRecalculating) {
      console.error('[DEBUG] ensureTableFieldValue BLOCKED - already recalculating', {
        field: field.value,
      })
      return target[field.value] || []
    }

    const fieldKey = `${field.value}_${field.control}`
    const currentCount = recalculationCounts.get(fieldKey) || 0

    if (currentCount > MAX_RECALCULATIONS) {
      console.error('[DEBUG] ensureTableFieldValue MAX RECALCULATIONS REACHED', {
        field: field.value,
        count: currentCount,
      })
      recalculationCounts.set(fieldKey, 0) // Reset count on successful completion
      return target[field.value] || []
    }

    recalculationCounts.set(fieldKey, currentCount + 1)
    isRecalculating = true

    try {
      if (!field || field.control !== 'table') {
        isRecalculating = false
        return []
      }
      const hasDefaultRows = Array.isArray(field.default_rows) && field.default_rows.length
      const current = target[field.value]

      if (!Array.isArray(current)) {
        const newRows = hasDefaultRows
          ? (() => {
              const rows = field.default_rows.map((row, i) =>
                applyTemplateFormulas(field, { ...row }, row, i),
              )
              const globalContext = allTableFieldsRef ? buildGlobalContext(target) : null

              return rows.map((row) =>
                recalcTableFormulaColumns(field, row, rows, null, globalContext, target),
              )
            })()
          : [
              recalcTableFormulaColumns(
                field,
                applyTemplateFormulas(
                  field,
                  Object.fromEntries(
                    (field.columns || []).flatMap((column) => [
                      [column.value || column.label, column.defaultValue ?? ''],
                      ...(column.extraFields || (column.extraField ? [column.extraField] : [])).map(
                        (extra) => [
                          extra.value || `${column.value}_extra`,
                          extra.defaultValue ?? '',
                        ],
                      ),
                    ]),
                  ),
                ),
                null,
                null,
                null,
                target,
              ),
            ]
        target[field.value] = normalizeRemarksTableRows(field, newRows)
        ensureStableRowNumbers(target)

        recalculationCounts.set(fieldKey, 0) // Reset count on successful completion
        isRecalculating = false // Release global lock
        return target[field.value]
      }

      ensureStableRowNumbers(target)

      // Re-sync labels/structure from default_rows on every load, keeping user-entered
      // values for other columns. Fixed tables must also shrink when a configured row
      // is removed; tables that allow manual rows retain their existing row count.
      if (hasDefaultRows && !authoringMode) {
        const firstColumn = field.columns?.[0]
        const labelKey = firstColumn?.value || firstColumn?.label
        // When allowAddRow is true, keep all existing rows (don't clamp count).
        // Otherwise never exceed what's defined in settings.
        const rowCount = field.allowAddRow ? current.length : field.default_rows.length
        const synced = Array.from({ length: rowCount }, (_, i) => {
          const defRow = field.default_rows[i] || {}
          const existingRow = current[i] || {}
          const merged = applyTemplateFormulas(field, { ...existingRow }, defRow, i)
          const defaultLabel = labelKey ? defRow[labelKey] : undefined
          const existingLabel = labelKey ? existingRow[labelKey] : undefined
          // Starred input values are configured display labels, not user-owned row data.
          const isManagedLabel =
            firstColumn?.readonly ||
            firstColumn?.control !== 'input' ||
            String(defaultLabel ?? '').startsWith('*') ||
            String(existingLabel ?? '').startsWith('*')
          if (
            labelKey &&
            isManagedLabel &&
            Object.prototype.hasOwnProperty.call(defRow, labelKey)
          ) {
            merged[labelKey] = defaultLabel
          }
          ;(field.columns || []).slice(1).forEach((column) => {
            const key = column.value || column.label
            if (column.readonly && key && Object.prototype.hasOwnProperty.call(defRow, key)) {
              merged[key] = defRow[key]
            }
          })
          return merged
        })

        const globalContext = allTableFieldsRef ? buildGlobalContext(target) : null

        const recalculated = normalizeRemarksTableRows(
          field,
          synced.map((row) =>
            recalcTableFormulaColumns(field, row, synced, null, globalContext, target),
          ),
        )

        // Use deep equality instead of JSON.stringify for more accurate comparison
        if (!deepEqual(recalculated, current)) {
          target[field.value] = recalculated
        }
      }

      const normalized = normalizeRemarksTableRows(field, target[field.value])
      if (!deepEqual(normalized, target[field.value])) target[field.value] = normalized

      recalculationCounts.set(fieldKey, 0) // Reset count on successful completion
      return target[field.value]
    } finally {
      isRecalculating = false // Always release global lock
    }
  }

  function tableFieldRowValue(target, field, column, rowIndex = 0) {
    if (isRemarksTableColumn(column)) rowIndex = 0
    const rows = Array.isArray(target[field.value])
      ? target[field.value]
      : ensureTableFieldValue(target, field)
    const row = rows[rowIndex] || {}
    return row[column.value || column.label] ?? column.defaultValue ?? ''
  }

  function updateTableFieldRowValue(target, field, column, value, rowIndex = 0) {
    if (isRemarksTableColumn(column)) rowIndex = 0
    const rows = ensureTableFieldValue(target, field)
    const currentRow = rows[rowIndex] || {}
    const key = column.value || column.label

    // Check if value actually changed
    if (currentRow[key] === value) return

    let nextRow = { ...currentRow }
    nextRow[key] = value
    rows[rowIndex] = nextRow

    if (!authoringMode) {
      recalcAllTables(target, field, rowIndex, key)
    } else {
      const newRows = [...rows]
      if (!deepEqual(target[field.value], newRows)) {
        target[field.value] = newRows
      }
    }
  }

  function extraFieldsFor(column) {
    return column.extraFields || (column.extraField ? [column.extraField] : [])
  }
  function extraKey(column, extra = extraFieldsFor(column)[0]) {
    return extra?.value || `${column.value}_extra`
  }

  function tableFieldRowExtraValue(target, field, column, extra, rowIndex = 0) {
    if (typeof extra === 'number') {
      rowIndex = extra
      extra = undefined
    }
    const row = ensureTableFieldValue(target, field)[rowIndex] || {}
    return row[extraKey(column, extra)] ?? extra?.defaultValue ?? ''
  }

  function updateTableFieldRowExtraValue(target, field, column, extra, value, rowIndex = 0) {
    const rows = ensureTableFieldValue(target, field)
    const currentRow = rows[rowIndex] || {}
    const key = extraKey(column, extra)

    // Check if value actually changed
    if (currentRow[key] === value) return

    let nextRow = { ...currentRow, [key]: value }
    if (extra?.control === 'select' && extra?.label) {
      const syncLabel = extra.label.trim().toLowerCase()
      ;(field.columns || []).forEach((col) => {
        extraFieldsFor(col).forEach((colExtra) => {
          if (
            col !== column &&
            colExtra.control === 'select' &&
            colExtra.label?.trim().toLowerCase() === syncLabel
          )
            nextRow[extraKey(col, colExtra)] = value
        })
      })
    }

    // Only update if row actually changed
    if (!deepEqual(rows[rowIndex], nextRow)) {
      rows[rowIndex] = nextRow
    }

    recalcAllTables(target, field, rowIndex, key)
  }

  function tableHasMarineMiddleColumn(field) {
    return (
      isMarineInsuranceClass.value &&
      (field.columns || []).some((column) => extraFieldsFor(column).length)
    )
  }

  function tableColumnOptionsFor(column) {
    return (column.options || []).map((option) => ({
      value: option.value ?? option.label ?? '',
      label: option.label ?? option.value ?? '',
    }))
  }
  function buildResolvedGlobalRows(record) {
    const rows = []
    const rowColumns = []
    const rowFields = []
    ;(allTableFieldsRef?.value || []).forEach((tf) => {
      const tfRows = ensureTableFieldValue(record, tf)
      tfRows.forEach((r) => {
        rows.push({ ...r })
        rowColumns.push(tf.columns || [])
        rowFields.push(tf)
      })
    })
    const rowsForField = (targetField) =>
      rows.filter((_, rowIndex) => rowFields[rowIndex] === targetField)
    const visibleFormulaRows = () =>
      rows.map((row, rowIndex) => {
        const tableField = rowFields[rowIndex]
        return maskHiddenColumnValues(
          tableField,
          row,
          { ...(formulaValuesRef?.value ?? formulaValuesRef), ...record, ...row },
          rowsForField(tableField),
        )
      })
    const maxPasses = rows.length + 5
    for (let pass = 0; pass < maxPasses; pass++) {
      let changed = false
      rows.forEach((row, idx) => {
        const field = rowFields[idx] || { columns: rowColumns[idx] || [] }
        const localDerivedKeys = syncCurrencyExchangeRates(field, row)
        tableFieldItems(field).forEach(({ config, key }) => {
          const formula = row[formulaKey(key)] ?? row[key]
          if (['input', 'exchange_rate'].includes(config.control) && hasFormulaRefs(formula)) {
            const context = { rows: visibleFormulaRows(), rowColumns, primaryColumnKey: key }
            const values = formulaValuesForRow(
              row,
              localDerivedKeys,
              field,
              record,
              rowsForField(field),
            )
            const result = evaluateConfiguredInput(formula, config, values, context)
            if (result !== null && row[key] !== result) {
              row[key] = result
              changed = true
            }
          }
        })
      })
      if (!changed) break
    }
    return visibleFormulaRows()
  }

  function tableColumnTotal(target, field, column) {
    const rows = ensureTableFieldValue(target, field)
    const key = column?.value || column?.label
    if (!key || column?.type === 'year') return 0
    if (
      !isPolicyTableColumnVisible(
        column,
        { ...(formulaValuesRef?.value ?? formulaValuesRef), ...target },
        field,
        [],
        rows,
      )
    ) {
      return 0
    }

    const automaticTotal = rows.reduce((sum, row, rowIndex) => {
      const rowType = field.cellTypes?.[rowIndex]?.[key] || 'none'
      const numericRow =
        rowType === 'none'
          ? column.type === 'number' || Boolean(column.numeric)
          : ['number', 'numeric'].includes(rowType)
      if (!numericRow) return sum

      const numeric = Number(String(row[key] ?? '').replace(/,/g, ''))
      return Number.isFinite(numeric) ? sum + numeric : sum
    }, 0)

    const formula = String(field.totalFormulas?.[key] || '').trim()
    if (!formula) return automaticTotal

    const configuredTables = allTableFieldsRef?.value || []
    const usesGlobalRows = configuredTables.some((table) => table.value === field.value)
    const resolvedRows = usesGlobalRows
      ? buildResolvedGlobalRows(target)
      : rows.map((row) => ({ ...row }))
    const context = usesGlobalRows
      ? {
          ...buildGlobalContext(target),
          rows: resolvedRows,
          primaryColumnKey: key,
          columns: field.columns,
        }
      : { rows: resolvedRows, primaryColumnKey: key, columns: field.columns }
    const result = evaluateFormula(
      formula,
      {
        ...target,
        ...formulaValuesForRow(resolvedRows[0] || {}, new Set(), field, target, rows),
      },
      context,
    )
    const numeric = Number(result)
    return result !== null && result !== undefined && Number.isFinite(numeric)
      ? numeric
      : automaticTotal
  }

  return {
    recalcTableFormulaColumns,
    snOffsetFor,
    buildGlobalContext,
    buildResolvedGlobalRows,
    tableColumnTotal,
    ensureTableFieldValue,
    tableFieldRowValue,
    updateTableFieldRowValue,
    extraKey,
    extraFieldsFor,
    tableFieldRowExtraValue,
    updateTableFieldRowExtraValue,
    tableHasMarineMiddleColumn,
    tableColumnOptionsFor,
  }
}
