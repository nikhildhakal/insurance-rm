// Agency commission payment: filter options, table columns and row maths.

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

// AD months of a fiscal year, each clipped to the year. Built from numbers and plain
// strings so the browser's time zone can't shift a day.
export function monthOptions(fiscalYear) {
  const start = String(fiscalYear?.start_date || '').slice(0, 10)
  const end = String(fiscalYear?.end_date || '').slice(0, 10)
  if (!start || !end) return []

  const options = []
  let [year, month] = start.split('-').map(Number)
  for (;;) {
    const value = `${year}-${String(month).padStart(2, '0')}`
    if (value > end.slice(0, 7)) return options
    const first = `${value}-01`
    const last = `${value}-${new Date(Date.UTC(year, month, 0)).getUTCDate()}`
    options.push({
      value,
      label: `${MONTHS[month - 1]} ${year}`,
      from: first < start ? start : first,
      to: last > end ? end : last,
    })
    month += 1
    if (month > 12) {
      month = 1
      year += 1
    }
  }
}

// A payable row as the Pay Commission table shows it. Payment is always in full.
export const payRow = row => ({
  ...row,
  policy_bill: row.vat_bill_no,
  vat_bill: row.vat_bill_no,
  paid_commission: 0,
  paid_tax: 0,
  payable_commission: row.net,
  payable_tax: row.tds,
  balance_commission: row.commission,
  balance_tax: row.tds,
})

// Totals of the ticked rows, added in paisa.
export function selectedTotals(rows, ids) {
  const ticked = rows.filter(row => ids.has(row.policy_id))
  const sum = key => ticked.reduce((paisa, row) => paisa + Math.round((Number(row[key]) || 0) * 100), 0) / 100
  return { commission: sum('commission'), tds: sum('tds'), net: sum('net'), count: ticked.length }
}

const SUBTOTAL_KEYS = ['premium', 'commission', 'tds', 'net']

// Sums of the money columns of some rows, added in paisa.
export function sumRows(rows) {
  const sum = key => rows.reduce((paisa, row) => paisa + Math.round((Number(row[key]) || 0) * 100), 0) / 100
  return Object.fromEntries(SUBTOTAL_KEYS.map(key => [key, sum(key)]))
}

// Rows grouped by product class, in the order each class first appears.
export function classGroups(rows) {
  const groups = new Map()
  for (const row of rows) {
    const name = row.class_name || 'Unassigned'
    if (!groups.has(name)) groups.set(name, [])
    groups.get(name).push(row)
  }
  return [...groups].map(([name, list]) => ({ name, rows: list, totals: sumRows(list) }))
}

// Policies grouped by department, then product class, preserving the input order within each group.
export function departmentGroups(rows) {
  const departments = new Map()
  for (const row of rows) {
    const departmentName = row.department_name || 'Unassigned'
    const departmentKey = String(row.department_id ?? `name:${departmentName}`)
    if (!departments.has(departmentKey)) departments.set(departmentKey, { id: departmentKey, name: departmentName, rows: [] })
    departments.get(departmentKey).rows.push(row)
  }
  return [...departments.values()].map(department => ({
    ...department,
    classes: classGroups(department.rows),
    totals: sumRows(department.rows),
  }))
}

// The rows ordered by department and class, so serial numbers follow the grouped table.
export const classOrder = rows => departmentGroups(rows).flatMap(department =>
  department.classes.flatMap(group => group.rows))

// The lines of a statement table, shared by the screen and print: policy rows grouped by
// department and class, with class and department subtotals, then the grand total. Without grouping (the
// summary report) it is the rows and the grand total. Label rows write into `labelKey`.
export function statementLines(rows, grandTotals, { grouped = true, labelKey = 'sno' } = {}) {
  const lines = []
  const addRows = list => lines.push(...list.map(row => ({ ...row, line: 'row', key: `row-${row[labelKey]}` })))
  if (grouped) {
    for (const department of departmentGroups(rows)) {
      lines.push({ line: 'departmentSubtotal', key: `department-subtotal-${department.id}`, [labelKey]: `Department: ${department.name}`, ...department.totals })
      for (const group of department.classes) {
        lines.push({ line: 'classSubtotal', key: `class-subtotal-${department.id}-${group.name}`, [labelKey]: `Class: ${group.name}`, ...group.totals })
        addRows(group.rows)
      }
    }
  } else {
    addRows(rows)
  }
  lines.push({ line: 'total', key: 'total', [labelKey]: 'Grand Total', ...grandTotals })
  return lines
}

const columns = pairs => pairs.map(([key, label]) => ({ key, label }))

export const PAY_COLUMNS = columns([
  ['policy_id', 'Commission Id'], ['issued_date', 'Issued Date'], ['insured_name', 'Insured/Party'],
  ['agent_code', 'Agent Code'], ['agent_name', 'Agent Name'], ['document_no', 'Document No'],
  ['policy_bill', 'Policy Bill'], ['vat_bill', 'Vat Bill'], ['vat_date', 'Vat Date'],
  ['actual_premium', 'Actual Premium'], ['premium', 'Premium'], ['commission', 'Commission'], ['tds', 'Tax'],
  ['paid_commission', 'Paid Commission'], ['paid_tax', 'Paid Tax'],
  ['payable_commission', 'Payable Commission'], ['payable_tax', 'Payable Tax'],
  ['balance_commission', 'Balance Commission'], ['balance_tax', 'Balance Tax'],
])

export const STATEMENT_COLUMNS = columns([
  ['sno', 'S.No'], ['document_no', 'Policy/Endt No'], ['payment_type', 'Payment Type'], ['voucher_no', 'Voucher No'],
  ['vat_bill_no', 'VAT Bill No.'], ['vat_date', 'Vat Bill Date'], ['receipt_no', 'Receipt No'],
  ['receipt_date', 'Receipt Date'], ['insured_name', 'Insured Name'], ['bank_finance', 'Bank/Finance'],
  ['premium', 'Premium'], ['commission', 'Commission Amount'], ['tds', 'TDS'], ['net', 'Net Paid'],
])

export const SUMMARY_COLUMNS = columns([
  ['sno', 'S.No'], ['voucher_no', 'Voucher No'], ['payment_date', 'Payment Date'], ['agent_code', 'Agent Code'],
  ['agent_name', 'Agent Name'], ['policy_count', 'Policies'], ['premium', 'Premium'],
  ['commission', 'Commission Amount'], ['tds', 'TDS'], ['net', 'Net Paid'],
])

export const ORDER_OPTIONS = [
  { value: 'vat_bill_no', label: 'Vat Bill Number' },
  { value: 'vat_date', label: 'Vat Bill Date' },
  { value: 'receipt_no', label: 'Receipt Number' },
  { value: 'receipt_date', label: 'Receipt Date' },
  { value: 'document_no', label: 'Document Number' },
  { value: 'insured_name', label: 'Insured Name' },
]
