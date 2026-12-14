// Ledger report display and export helpers. Balances are debit minus credit (Dr positive).

const numberFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const round = value => Math.round((Number(value) || 0) * 100) / 100

// 1250 → "1,250.00 Dr", -80.5 → "80.50 Cr", 0 → "0.00".
export function formatBalance(value) {
  const amount = round(value)
  if (amount === 0) return '0.00'
  return `${numberFormat.format(Math.abs(amount))} ${amount > 0 ? 'Dr' : 'Cr'}`
}

// Debit / credit cells: blank when zero.
export function formatAmount(value) {
  const amount = round(value)
  return amount === 0 ? '' : numberFormat.format(amount)
}

// Columns for the Excel export and the printout, in display order.
export const LEDGER_REPORT_COLUMNS = [
  { key: 'sub_type', label: 'Sub Type' },
  { key: 'ledger', label: 'General Ledger' },
  { key: 'date', label: 'Date' },
  { key: 'voucher_no', label: 'Voucher No.' },
  { key: 'voucher_type', label: 'Voucher Type' },
  { key: 'party', label: 'Party' },
  { key: 'particulars', label: 'Particulars' },
  { key: 'description', label: 'Description' },
  { key: 'cheque_number', label: 'Cheque No.' },
  { key: 'narration', label: 'Narration' },
  { key: 'debit', label: 'Debit' },
  { key: 'credit', label: 'Credit' },
  { key: 'balance', label: 'Balance' },
]

const label = (code, name) => [code, name].filter(Boolean).join(' - ')

// One row per line, with an opening row before and a closing (totals) row after each ledger.
export function ledgerReportRows(report) {
  return (report?.sub_types || []).flatMap(subType => subType.ledgers.flatMap(ledger => {
    const base = { sub_type: label(subType.code, subType.name), ledger: label(ledger.code, ledger.account_name) }
    return [
      { ...base, particulars: 'Opening balance', balance: formatBalance(ledger.opening_balance) },
      ...ledger.lines.map(line => ({
        ...base,
        date: line.date,
        entry_id: line.entry_id,
        voucher_slug: line.voucher_slug,
        voucher_no: line.voucher_no,
        voucher_type: line.voucher_type,
        party: line.party,
        particulars: line.particulars,
        description: line.description,
        cheque_number: line.cheque_number,
        narration: line.narration,
        debit: line.debit,
        credit: line.credit,
        balance: formatBalance(line.balance),
      })),
      { ...base, particulars: 'Closing balance', debit: ledger.total_debit, credit: ledger.total_credit, balance: formatBalance(ledger.closing_balance) },
    ]
  }))
}

const AMOUNT_GROUPS = [
  { key: 'opening', label: 'Opening Balance' },
  { key: 'period', label: 'As of Period' },
  { key: 'closing', label: 'Closing Balance' },
]
const AMOUNT_KEYS = AMOUNT_GROUPS.flatMap(group => [`${group.key}_debit`, `${group.key}_credit`])

// Account tree columns: Particulars, then a DR / CR pair per group.
export function treeColumns(showOpening) {
  const groups = AMOUNT_GROUPS.filter(group => showOpening || group.key !== 'opening')
  return [
    { key: 'label', label: 'Particulars', sortable: false },
    ...groups.flatMap(group => [
      { key: `${group.key}_debit`, label: 'DR', group: group.label, align: 'right', sortable: false },
      { key: `${group.key}_credit`, label: 'CR', group: group.label, align: 'right', sortable: false },
    ]),
  ]
}

// Account type → ledger groups (any depth) → ledger; collapsed parents hide their descendants.
export function treeRows(report, collapsed = new Set()) {
  const rows = []
  const add = (node, id, level, text, expandable, ledgerId = null) => {
    const expanded = expandable && !collapsed.has(id)
    rows.push({
      id, level, label: text, expandable, expanded, chart_of_account_id: ledgerId,
      ...Object.fromEntries(AMOUNT_KEYS.map(key => [key, node[key]])),
    })
    return expanded
  }

  const walk = (node, level) => {
    if (node.kind === 'ledger') {
      add(node, `l${node.chart_of_account_id}`, level, label(node.code, node.account_name), false, node.chart_of_account_id)
    } else if (add(node, `s${node.id}`, level, node.name, true)) {
      node.children.forEach(child => walk(child, level + 1))
    }
  }
  for (const type of report?.types || []) {
    if (add(type, `t${type.id}`, 0, type.name, true)) type.children.forEach(child => walk(child, 1))
  }
  return rows
}

// Tree rows plus the Grand Total. The total stays when every row is hidden but there are amounts.
export function treeViewRows(report, collapsed = new Set()) {
  const rows = treeRows(report, collapsed)
  if (rows.length || AMOUNT_KEYS.some(key => Number(report?.total?.[key]))) {
    rows.push({ id: 'total', level: 0, label: 'Grand Total', total: true, ...report.total })
  }
  return rows
}

// Ledger Report uses this flat view; other accounting summaries retain their account tree.
export function chartAccountViewRows(report) {
  const rows = []
  const walk = node => {
    if (node.kind === 'ledger') {
      rows.push({
        id: `l${node.chart_of_account_id}`,
        level: 0,
        label: label(node.code, node.account_name),
        expandable: false,
        expanded: false,
        chart_of_account_id: node.chart_of_account_id,
        ...Object.fromEntries(AMOUNT_KEYS.map(key => [key, node[key]])),
      })
    } else {
      node.children.forEach(walk)
    }
  }
  for (const type of report?.types || []) type.children.forEach(walk)
  if (rows.length || AMOUNT_KEYS.some(key => Number(report?.total?.[key]))) {
    rows.push({ id: 'total', level: 0, label: 'Grand Total', total: true, ...report.total })
  }
  return rows
}

// Date-wise summary of a ledger's lines (already in date order): totals per date, closing balance of that date.
export function summarizeByDate(lines) {
  const days = new Map()
  for (const line of lines) {
    const day = days.get(line.date) || { date: line.date, debit: 0, credit: 0, balance: 0 }
    day.debit = round(day.debit + line.debit)
    day.credit = round(day.credit + line.credit)
    day.balance = line.balance
    days.set(line.date, day)
  }
  return [...days.values()]
}

const SCOPE_PARAMS = { type: 'account_type_id', sub: 'account_sub_type_id', ledger: 'chart_of_account_id' }

// Account Name option value ("type:1", "sub:2", "ledger:3") → API scope params.
export function accountScope(value) {
  const [kind, id] = String(value || '').split(':')
  return SCOPE_PARAMS[kind] ? { [SCOPE_PARAMS[kind]]: Number(id) } : {}
}

const isoDate = value => String(value).slice(0, 10)

// The fiscal year covering `today` (YYYY-MM-DD), else the default one, else the first.
export function currentFiscalYear(years, today) {
  return years.find(year => isoDate(year.start_date) <= today && isoDate(year.end_date) >= today)
    || years.find(year => year.is_default) || years[0] || null
}

// One ledger's lines as table columns and rows: voucher-wise ('detail') or date-wise ('summary').
export function ledgerLinesView(data, mode = 'detail', showOpening = true) {
  let columns = LEDGER_REPORT_COLUMNS.filter(column => !['sub_type', 'ledger'].includes(column.key))
  const lines = data?.sub_types?.[0]?.ledgers?.[0]
  let rows = []
  if (lines) {
    const all = ledgerReportRows(data)
    const opening = { ...all[0], total: true }
    const closing = { ...all[all.length - 1], total: true }
    if (mode === 'summary') {
      columns = columns.filter(column => ['date', 'debit', 'credit', 'balance'].includes(column.key))
      opening.date = opening.particulars
      closing.date = closing.particulars
      rows = summarizeByDate(lines.lines).map(day => ({ ...day, balance: formatBalance(day.balance) }))
    } else {
      rows = all.slice(1, -1)
    }
    rows = [...(showOpening ? [opening] : []), ...rows, closing]
  }
  return { columns: columns.map(column => ({ ...column, sortable: false })), rows }
}

export const money = value => formatAmount(value) || '0.00'

// Ledger lines leave zero blank; totals show it. The opening row has no debit / credit at all.
export const lineAmount = (row, key) => row.total && row[key] !== undefined ? money(row[key]) : formatAmount(row[key])

// Trial balance "header group only": account types and the groups directly under them, with their
// full totals, then the Grand Total.
export function headerGroupRows(report) {
  return treeViewRows(report)
    .filter(row => row.total || (row.level < 2 && !row.chart_of_account_id))
    .map(row => row.total ? row : { ...row, expandable: false, expanded: false })
}

// "As of date" period: from the start of the fiscal year holding `date` (YYYY-MM-DD) up to it.
export function asOfPeriod(years, date) {
  const year = date && years.find(item => isoDate(item.start_date) <= date && isoDate(item.end_date) >= date)
  return year ? { date_from: isoDate(year.start_date), date_to: date } : null
}

// Whether the closing debits equal the closing credits.
export function balanceNote(total) {
  const difference = round(round(total?.closing_debit) - round(total?.closing_credit))
  if (difference === 0) return 'Balanced'
  return `Out of balance by ${numberFormat.format(Math.abs(difference))} (${difference > 0 ? 'DR' : 'CR'} higher)`
}
