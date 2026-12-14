import { evaluate } from '@/lib/formulaEngine'
function normalizeKey(str) {
  return String(str || '')
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9_]+/g, '_')
    .replace(/^_+|_+$/g, '')
}

function resolveColumnKey(columns, colKey) {
  if (!columns) return colKey
  const norm = normalizeKey(colKey)
  const match = columns.find(
    (c) =>
      c.value === colKey ||
      normalizeKey(c.label) === norm ||
      normalizeKey(c.value).startsWith(norm + '_') ||
      normalizeKey(c.value) === norm,
  )
  return match ? match.value : colKey
}

function colsForRow(tableContext, idx) {
  return tableContext.rowColumns?.[idx] || tableContext.columns
}

function numericValue(value) {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  const cleaned = String(value ?? '')
    .replace(/,/g, '')
    .replace(/[^0-9.+-]/g, '')
  if (!cleaned) return null
  const number = Number(cleaned)
  return Number.isFinite(number) ? number : null
}

function fallbackNumericValue(row) {
  const entries = Object.entries(row || {})
  const preferred = entries.find(
    ([key, value]) =>
      /sum|insured|amount|limit|value|premium/i.test(key) && numericValue(value) !== null,
  )
  const match = preferred || entries.find(([, value]) => numericValue(value) !== null)
  return match ? { key: match[0], value: numericValue(match[1]) } : null
}

const stableRowNumberKey = '__underwriting_sort_no'

function rowForNumber(tableContext, rowNumber) {
  if (!tableContext?.rows) return null
  const stableIndex = tableContext.rows.findIndex(
    (row) => Number(row?.[stableRowNumberKey]) === Number(rowNumber),
  )
  return stableIndex >= 0 ? { row: tableContext.rows[stableIndex], index: stableIndex } : null
}



export function evaluateFormula(expression, valuesMap, tableContext = null) {
  if (!expression) return null
  let expr = String(expression)

  if (tableContext?.rows) {
    expr = expr.replace(
      /sum\(\s*\$(\d+)(?:\.([a-zA-Z0-9_]+))?\s*:\s*\$(\d+)(?:\.([a-zA-Z0-9_]+))?\s*\)/gi,
      (_, startStr, startCol, endStr, endCol) => {
        const start = Number(startStr)
        const end = Number(endStr)
        const rawKey = startCol || endCol
        let total = 0
        for (let i = start; i <= end; i++) {
          const resolved = rowForNumber(tableContext, i)
          const row = resolved?.row || tableContext.rows[i - 1]
          if (!row) continue
          const key = rawKey
            ? resolveColumnKey(colsForRow(tableContext, resolved?.index ?? i - 1), rawKey)
            : tableContext.primaryColumnKey
          const num = numericValue(row[key])
          if (num !== null) total += num
        }
        return `(${total})`
      },
    )

    expr = expr.replace(
      /\$(\d+)(?:\.([a-zA-Z0-9_]+(?:\s+[a-zA-Z0-9_]+)*))?/g,
      (_, rowNumStr, colKey) => {
        const resolved = rowForNumber(tableContext, Number(rowNumStr))
        const idx = resolved?.index ?? Number(rowNumStr) - 1
        const row = resolved?.row || tableContext.rows[idx]
        if (!row) return '0'
        const rowCols = colsForRow(tableContext, idx) || []
        const inferredPrimary = rowCols[0]
          ? rowCols[0].value || rowCols[0].label
          : tableContext.primaryColumnKey
        const key = colKey
          ? resolveColumnKey(rowCols, colKey)
          : resolveColumnKey(rowCols, inferredPrimary)
        const raw = row[key]
        const fallback = !colKey && numericValue(raw) === null ? fallbackNumericValue(row) : null
        const value = fallback?.value ?? numericValue(raw)
        return value === null || value === undefined ? '0' : `(${value})`
      },
    )
  }

  const unsupported = () => {
    throw new Error('unsupported reference')
  }
  return evaluate(
    expr,
    {
      resolveRow: unsupported,
      resolveFormula: unsupported,
      resolveField: (key) => {
        const num = Number(valuesMap[key])
        return Number.isFinite(num) ? num : 0
      },
    },
    null,
  )
}
