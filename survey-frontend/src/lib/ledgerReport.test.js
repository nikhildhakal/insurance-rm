import test from 'node:test'
import assert from 'node:assert/strict'
import { LEDGER_REPORT_COLUMNS, accountScope, currentFiscalYear, ledgerLinesView, formatAmount, formatBalance, ledgerReportRows, summarizeByDate, treeColumns, treeRows, treeViewRows, headerGroupRows, asOfPeriod, balanceNote } from './ledgerReport.js'

test('formatBalance shows debit balances as Dr and credit balances as Cr', () => {
  assert.equal(formatBalance(1250), '1,250.00 Dr')
  assert.equal(formatBalance(-80.5), '80.50 Cr')
})

test('formatBalance shows zero and rounding dust without a side', () => {
  assert.equal(formatBalance(0), '0.00')
  assert.equal(formatBalance(-0.004), '0.00')
})

test('formatAmount leaves zero amounts blank', () => {
  assert.equal(formatAmount(4342), '4,342.00')
  assert.equal(formatAmount(0), '')
})

const report = {
  sub_types: [{
    code: 'C.1', name: 'Bank Account',
    ledgers: [{
      code: 'C1', account_name: 'Bank A/C', opening_balance: 100, total_debit: 50, total_credit: 20, closing_balance: 130,
      lines: [
        { date: '2026-06-01', voucher_no: 'JV-1', voucher_type: 'Journal Voucher', party: null, particulars: 'Cash',
          description: 'Float', cheque_number: null, narration: 'June', debit: 50, credit: 0, balance: 150 },
        { date: '2026-06-02', voucher_no: 'PV-1', voucher_type: 'Payment Voucher', party: 'Ram', particulars: null,
          description: null, cheque_number: 'CHQ-1', narration: null, debit: 0, credit: 20, balance: 130 },
      ],
    }],
  }],
}

test('ledgerReportRows puts opening, lines and closing per ledger in order', () => {
  const rows = ledgerReportRows(report)
  assert.deepEqual(rows.map(row => row.particulars ?? row.voucher_no), ['Opening balance', 'Cash', 'PV-1', 'Closing balance'])
  assert.ok(rows.every(row => row.ledger === 'C1 - Bank A/C' && row.sub_type === 'C.1 - Bank Account'))
})

test('ledgerReportRows carries balances and totals', () => {
  const [opening, , second, closing] = ledgerReportRows(report)
  assert.equal(opening.balance, '100.00 Dr')
  assert.deepEqual([second.party, second.cheque_number, second.credit, second.balance], ['Ram', 'CHQ-1', 20, '130.00 Dr'])
  assert.deepEqual([closing.debit, closing.credit, closing.balance], [50, 20, '130.00 Dr'])
})

test('export columns cover every line field once', () => {
  assert.deepEqual(LEDGER_REPORT_COLUMNS.map(column => column.key), [
    'sub_type', 'ledger', 'date', 'voucher_no', 'voucher_type', 'party', 'particulars', 'description',
    'cheque_number', 'narration', 'debit', 'credit', 'balance',
  ])
})

const amounts = n => ({ opening_debit: n, opening_credit: 0, period_debit: 0, period_credit: 0, closing_debit: n, closing_credit: 0 })
const tree = {
  types: [{
    id: 1, name: 'Assets', ...amounts(3),
    children: [{
      kind: 'group', id: 2, code: 'X.10', name: 'Cash and bank', ...amounts(3),
      children: [{ kind: 'ledger', chart_of_account_id: 5, code: 'X10.01', account_name: 'Bank', ...amounts(3) }],
    }],
  }],
  total: amounts(3),
}

test('treeRows flattens type, sub type and ledger in order', () => {
  const rows = treeRows(tree)
  assert.deepEqual(rows.map(r => [r.id, r.level, r.label, r.expandable, r.expanded, r.chart_of_account_id]), [
    ['t1', 0, 'Assets', true, true, null],
    ['s2', 1, 'Cash and bank', true, true, null],
    ['l5', 2, 'X10.01 - Bank', false, false, 5],
  ])
  assert.equal(rows[2].closing_debit, 3)
  assert.equal(rows[2].opening_credit, 0)
})

test('treeRows leaves out the children of collapsed rows', () => {
  assert.deepEqual(treeRows(tree, new Set(['t1'])).map(r => [r.id, r.expanded]), [['t1', false]])
  assert.deepEqual(treeRows(tree, new Set(['s2'])).map(r => r.id), ['t1', 's2'])
  assert.deepEqual(treeRows(null), [])
})

test('treeColumns groups DR / CR pairs and drops opening on request', () => {
  const columns = treeColumns(true)
  assert.deepEqual(columns.map(c => [c.key, c.label, c.group ?? null]), [
    ['label', 'Particulars', null],
    ['opening_debit', 'DR', 'Opening Balance'], ['opening_credit', 'CR', 'Opening Balance'],
    ['period_debit', 'DR', 'As of Period'], ['period_credit', 'CR', 'As of Period'],
    ['closing_debit', 'DR', 'Closing Balance'], ['closing_credit', 'CR', 'Closing Balance'],
  ])
  assert.ok(columns.every(c => c.sortable === false))
  assert.deepEqual(treeColumns(false).map(c => c.key), ['label', 'period_debit', 'period_credit', 'closing_debit', 'closing_credit'])
})

test('summarizeByDate sums each date and keeps its last balance', () => {
  assert.deepEqual(summarizeByDate([
    { date: '2026-04-01', debit: 10, credit: 0, balance: 10 },
    { date: '2026-04-01', debit: 0, credit: 4, balance: 6 },
    { date: '2026-04-02', debit: 0.1, credit: 0, balance: 6.1 },
    { date: '2026-04-02', debit: 0.2, credit: 0, balance: 6.3 },
  ]), [
    { date: '2026-04-01', debit: 10, credit: 4, balance: 6 },
    { date: '2026-04-02', debit: 0.3, credit: 0, balance: 6.3 },
  ])
})

test('accountScope maps an Account Name value to API params', () => {
  assert.deepEqual(accountScope('type:1'), { account_type_id: 1 })
  assert.deepEqual(accountScope('sub:2'), { account_sub_type_id: 2 })
  assert.deepEqual(accountScope('ledger:3'), { chart_of_account_id: 3 })
  assert.deepEqual(accountScope(''), {})
})

test('treeRows follows any depth and collapsing hides the whole subtree', () => {
  const group = (id, children) => ({ kind: 'group', id, code: `G${id}`, name: `Group ${id}`, ...amounts(1), children })
  const leaf = id => ({ kind: 'ledger', chart_of_account_id: id, code: `L${id}`, account_name: 'x', ...amounts(1) })
  const deep = { types: [{ id: 1, name: 'Income', ...amounts(1), children: [group(2, [group(3, [group(4, [leaf(9)])]), leaf(8)])] }] }

  assert.deepEqual(treeRows(deep).map(r => [r.id, r.level]), [['t1', 0], ['s2', 1], ['s3', 2], ['s4', 3], ['l9', 4], ['l8', 2]])
  assert.deepEqual(treeRows(deep, new Set(['s3'])).map(r => r.id), ['t1', 's2', 's3', 'l8'])
})

test('currentFiscalYear prefers the year covering today, then the default', () => {
  const years = [
    { id: 1, start_date: '2025-07-17T00:00:00', end_date: '2026-07-16' },
    { id: 2, start_date: '2026-07-17', end_date: '2027-07-16', is_default: true },
  ]
  assert.equal(currentFiscalYear(years, '2026-07-16').id, 1)
  assert.equal(currentFiscalYear(years, '2030-01-01').id, 2)
  assert.equal(currentFiscalYear([], '2030-01-01'), null)
})

test('ledgerLinesView builds voucher-wise or date-wise rows with opening and closing', () => {
  const data = { sub_types: [{ code: 'X', name: 'G', ledgers: [{ code: 'L', account_name: 'Bank',
    opening_balance: 1, total_debit: 5, total_credit: 0, closing_balance: 6,
    lines: [{ date: '2026-04-01', debit: 5, credit: 0, balance: 6, entry_id: 7 }] }] }] }

  assert.deepEqual(ledgerLinesView(data).rows.map(r => r.entry_id ?? r.particulars), ['Opening balance', 7, 'Closing balance'])
  assert.deepEqual(ledgerLinesView(data, 'summary', false).rows.map(r => r.date), ['2026-04-01', 'Closing balance'])
  assert.deepEqual(ledgerLinesView(data, 'summary').columns.map(c => c.key), ['date', 'debit', 'credit', 'balance'])
  assert.deepEqual(ledgerLinesView({ sub_types: [] }).rows, [])
})

test('treeViewRows keeps the Grand Total when every row is hidden but there was activity', () => {
  const total = { opening_debit: 0, opening_credit: 0, period_debit: 16, period_credit: 16, closing_debit: 0, closing_credit: 0 }
  assert.deepEqual(treeViewRows({ types: [], total }).map(r => r.label), ['Grand Total'])
  assert.deepEqual(treeViewRows({ types: [], total: { ...total, period_debit: 0, period_credit: 0 } }), [])
})

test('headerGroupRows keeps account types and top groups with their full totals', () => {
  const group = (id, children) => ({ kind: 'group', id, code: `G${id}`, name: `Group ${id}`, ...amounts(4), children })
  const nested = { types: [{ id: 1, name: 'Income', ...amounts(4), children: [group(2, [group(3, [])]), group(5, [])] }], total: amounts(4) }

  const rows = headerGroupRows(nested)

  assert.deepEqual(rows.map(r => [r.label, r.level, r.expandable, r.closing_debit]), [
    ['Income', 0, false, 4], ['Group 2', 1, false, 4], ['Group 5', 1, false, 4], ['Grand Total', 0, undefined, 4],
  ])
  assert.deepEqual(headerGroupRows({ types: [], total: amounts(0) }), [])
})

test('asOfPeriod runs from the start of the fiscal year holding the date', () => {
  const years = [{ start_date: '2025-07-17T00:00:00', end_date: '2026-07-16' }, { start_date: '2026-07-17', end_date: '2027-07-16' }]

  assert.deepEqual(asOfPeriod(years, '2026-01-05'), { date_from: '2025-07-17', date_to: '2026-01-05' })
  assert.deepEqual(asOfPeriod(years, '2026-07-17'), { date_from: '2026-07-17', date_to: '2026-07-17' })
  assert.equal(asOfPeriod(years, '2030-01-01'), null)
  assert.equal(asOfPeriod(years, ''), null)
})

test('balanceNote compares closing DR and CR to the paisa', () => {
  const total = (dr, cr) => ({ closing_debit: dr, closing_credit: cr })

  assert.equal(balanceNote(total(10, 10)), 'Balanced')
  assert.equal(balanceNote(total(0.1 + 0.2, 0.3)), 'Balanced')
  assert.equal(balanceNote(total(1012, 1000)), 'Out of balance by 12.00 (DR higher)')
  assert.equal(balanceNote(total(5, 1205.5)), 'Out of balance by 1,200.50 (CR higher)')
})
