// AppTable header layout. A column may set `group: string`; adjacent columns with the same group
// share a top header cell, giving two header rows. Without any group there is a single row.
// Cells: { key, label, column (null for a group cell), colspan, rowspan }.

export function headerRows(columns) {
  const grouped = columns.some(column => column.group)
  const cell = (column, rowspan = 1) => ({ key: column.key, label: column.label, column, colspan: 1, rowspan })
  if (!grouped) return [columns.map(column => cell(column))]

  const top = []
  const bottom = []
  let open = null
  for (const column of columns) {
    if (!column.group) {
      top.push(cell(column, 2))
      open = null
      continue
    }
    if (open?.label === column.group) {
      open.colspan += 1
    } else {
      open = { key: `group-${column.key}`, label: column.group, column: null, colspan: 1, rowspan: 1 }
      top.push(open)
    }
    bottom.push(cell(column))
  }
  return [top, bottom]
}
