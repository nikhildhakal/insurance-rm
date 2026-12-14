const isNumberedRow = (row) => row?.row_type !== 'group'
const rowKey = (row) => row?.field_id || row?.field_key

export function renumberCalculationRows(rows, previousRows = rows) {
  const previousNumberedRows = previousRows.filter(isNumberedRow)
  const oldSortByKey = new Map(
    previousNumberedRows.map((row, index) => [rowKey(row), Number(row.sort_order || index + 1)]),
  )
  const oldToNewSort = new Map()
  const oldSorts = new Set(oldSortByKey.values())
  let nextSort = 1

  rows.filter(isNumberedRow).forEach((row, index) => {
    const oldSort = oldSortByKey.get(rowKey(row))
    if (oldSort && !oldToNewSort.has(oldSort)) oldToNewSort.set(oldSort, index + 1)
  })

  const remap = (expression) => String(expression || '').replace(/\$(\d+)(\.[A-Za-z0-9_]+)?/g, (match, oldSort, column) => {
    const next = oldToNewSort.get(Number(oldSort))
    if (next) return `$${next}${column || ''}`
    return oldSorts.has(Number(oldSort)) ? '0' : match
  })

  return rows.map((row) => ({
    ...row,
    sort_order: isNumberedRow(row) ? nextSort++ : nextSort,
    custom_formula_expression: row.custom_formula_expression
      ? remap(row.custom_formula_expression)
      : row.custom_formula_expression,
  }))
}
