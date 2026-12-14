import test from 'node:test'
import assert from 'node:assert/strict'
import {
  ORDER_OPTIONS, PAY_COLUMNS, STATEMENT_COLUMNS, SUMMARY_COLUMNS, classGroups, classOrder, monthOptions, payRow, selectedTotals,
  statementLines, sumRows,
} from './commissionPayment.js'

test('statement rows group by class with subtotals that add up to the grand total', () => {
  const rows = [
    { class_name: 'Fire', premium: 100, commission: 10.1, tds: 1, net: 9.1 },
    { class_name: 'Motor', premium: 50, commission: 5, tds: 0.5, net: 4.5 },
    { class_name: 'Fire', premium: 200.2, commission: 20.2, tds: 2, net: 18.2 },
    { class_name: null, premium: 10, commission: 0, tds: 0, net: 0 },
  ]
  const groups = classGroups(rows)
  assert.deepEqual(groups.map(group => group.name), ['Fire', 'Motor', 'Unassigned'])
  assert.deepEqual(groups[0].rows.length, 2)
  assert.deepEqual(groups[0].totals, { premium: 300.2, commission: 30.3, tds: 3, net: 27.3 })
  assert.deepEqual(sumRows(groups.map(group => group.totals)), sumRows(rows))
})

test('classOrder puts each class together, keeping row order inside a class', () => {
  const rows = [{ id: 1, class_name: 'Fire' }, { id: 2, class_name: 'Motor' }, { id: 3, class_name: 'Fire' }, { id: 4 }]
  assert.deepEqual(classOrder(rows).map(row => row.id), [1, 3, 2, 4])
})

test('statementLines: class rows, a subtotal after each class, then the grand total last', () => {
  const rows = [
    { sno: 1, class_name: 'Fire', premium: 100, commission: 10, tds: 1, net: 9 },
    { sno: 2, class_name: 'Fire', premium: 50, commission: 5, tds: 0.5, net: 4.5 },
    { sno: 3, class_name: 'Motor', premium: 20, commission: 2, tds: 0.2, net: 1.8 },
  ]
  const grand = { premium: 170, commission: 17, tds: 1.7, net: 15.3 }
  const lines = statementLines(rows, grand)
  assert.deepEqual(lines.map(line => [line.line, line.sno]), [
    ['row', 1], ['row', 2], ['subtotal', 'Fire subtotal'], ['row', 3], ['subtotal', 'Motor subtotal'], ['total', 'Grand Total'],
  ])
  assert.deepEqual(lines[2], { line: 'subtotal', key: 'subtotal-Fire', sno: 'Fire subtotal', premium: 150, commission: 15, tds: 1.5, net: 13.5 })
  assert.deepEqual(lines.at(-1), { line: 'total', key: 'total', sno: 'Grand Total', ...grand })
  assert.deepEqual(new Set(lines.map(line => line.key)).size, lines.length)
})

test('statementLines without grouping: the rows, then the grand total', () => {
  const rows = [{ sno: 1, voucher_no: 'CV-1', net: 5 }, { sno: 2, voucher_no: 'CV-2', net: 7 }]
  const lines = statementLines(rows, { net: 12 }, { grouped: false })
  assert.deepEqual(lines.map(line => [line.line, line.sno]), [['row', 1], ['row', 2], ['total', 'Grand Total']])
  assert.equal(lines.at(-1).net, 12)
})

test('months are clipped to the fiscal year', () => {
  const months = monthOptions({ start_date: '2026-07-17', end_date: '2027-07-16' })
  assert.equal(months.length, 13)
  assert.deepEqual(months[0], { value: '2026-07', label: 'Jul 2026', from: '2026-07-17', to: '2026-07-31' })
  assert.deepEqual([months.at(-1).from, months.at(-1).to], ['2027-07-01', '2027-07-16'])
})

test('months cover leap February and accept datetime strings', () => {
  const months = monthOptions({ start_date: '2028-02-01T00:00:00Z', end_date: '2028-02-29T00:00:00Z' })
  assert.deepEqual(months, [{ value: '2028-02', label: 'Feb 2028', from: '2028-02-01', to: '2028-02-29' }])
})

test('no months without a dated fiscal year', () => {
  assert.deepEqual(monthOptions(undefined), [])
  assert.deepEqual(monthOptions({ start_date: null, end_date: null }), [])
})

test('payRow shows net as payable and gross as balance', () => {
  const row = payRow({ commission: 950, tds: 190, net: 760, vat_bill_no: 'TI-1' })
  assert.deepEqual([row.paid_commission, row.paid_tax], [0, 0])
  assert.deepEqual([row.payable_commission, row.payable_tax, row.balance_commission, row.balance_tax], [760, 190, 950, 190])
  assert.deepEqual([row.policy_bill, row.vat_bill], ['TI-1', 'TI-1'])
})

test('selectedTotals adds only ticked rows without float drift', () => {
  const rows = [
    { policy_id: 1, commission: 0.1, tds: 0, net: 0.1 },
    { policy_id: 2, commission: 0.2, tds: 0, net: 0.2 },
    { policy_id: 3, commission: 5, tds: 0, net: 5 },
  ]
  assert.deepEqual(selectedTotals(rows, new Set([1, 2])), { commission: 0.3, tds: 0, net: 0.3, count: 2 })
})

test('columns follow the sketch', () => {
  assert.deepEqual(STATEMENT_COLUMNS.map(column => column.label), [
    'S.No', 'Policy/Endt No', 'Payment Type', 'Voucher No', 'VAT Bill No.', 'Vat Bill Date', 'Receipt No', 'Receipt Date',
    'Insured Name', 'Bank/Finance', 'Premium', 'Commission Amount', 'TDS', 'Net Paid',
  ])
  assert.deepEqual(PAY_COLUMNS.map(column => column.label), [
    'Commission Id', 'Issued Date', 'Insured/Party', 'Agent Code', 'Agent Name', 'Document No', 'Policy Bill', 'Vat Bill',
    'Vat Date', 'Actual Premium', 'Premium', 'Commission', 'Tax', 'Paid Commission', 'Paid Tax', 'Payable Commission',
    'Payable Tax', 'Balance Commission', 'Balance Tax',
  ])
  assert.deepEqual(SUMMARY_COLUMNS.map(column => column.key), [
    'sno', 'voucher_no', 'payment_date', 'agent_code', 'agent_name', 'policy_count', 'premium', 'commission', 'tds', 'net',
  ])
})

test('order options match the API values', () => {
  assert.deepEqual(ORDER_OPTIONS.map(option => [option.value, option.label]), [
    ['vat_bill_no', 'Vat Bill Number'], ['vat_date', 'Vat Bill Date'], ['receipt_no', 'Receipt Number'],
    ['receipt_date', 'Receipt Date'], ['document_no', 'Document Number'], ['insured_name', 'Insured Name'],
  ])
})
