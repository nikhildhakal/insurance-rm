import test from 'node:test'
import assert from 'node:assert/strict'
import { addLedgerOption, filterLedgerOption, ledgerOption, ledgerPath, newLedgerName, suggestLedgerCode, parentGroupOptions, parseOrder, groupPathOptions } from './ledgers.js'

const chart = {
  id: 12, code: 'D11.01', account_name: 'TDS on Motor Agency Commission',
  account_sub_type: { name: 'TDS on Agency Commission', account_type: { name: 'Liabilities' } },
}

test('ledgerOption labels a ledger by code and name', () => {
  assert.deepEqual(ledgerOption(chart), { value: '12', label: 'D11.01 - TDS on Motor Agency Commission' })
})

test('ledgerOption leaves out a missing code', () => {
  assert.equal(ledgerOption({ id: 3, code: '', account_name: 'Office Rent' }).label, 'Office Rent')
})

test('ledgerPath shows type and sub type of a ledger', () => {
  assert.equal(ledgerPath(chart), 'Liabilities › TDS on Agency Commission')
  assert.equal(ledgerPath({ accountSubType: { name: 'Petty Cash' } }), 'Petty Cash')
  assert.equal(ledgerPath(null), '')
})

test('suggestLedgerCode continues the sub type serial', () => {
  assert.equal(suggestLedgerCode('D.11', ['D11.01', 'D11.09', 'D11.10', 'D12.01']), 'D11.11')
})

test('suggestLedgerCode starts at 01 and pads to two digits', () => {
  assert.equal(suggestLedgerCode('B.2', ['A1.3']), 'B2.01')
  assert.equal(suggestLedgerCode('C.1', ['C1.3', 'C1.x']), 'C1.04')
})

test('suggestLedgerCode handles sub type codes without a dot', () => {
  assert.equal(suggestLedgerCode('A1', ['A1.1', 'A1.2']), 'A1.03')
})

test('suggestLedgerCode returns empty without a sub type code', () => {
  assert.equal(suggestLedgerCode('', ['A1.1']), '')
})

const names = ['Office Rent', 'Bank A/C']

test('addLedgerOption offers to add the typed name', () => {
  assert.deepEqual(addLedgerOption('  Staff Welfare ', names), { value: '__new_ledger__:Staff Welfare', label: '+ Add ledger "Staff Welfare"' })
})

test('addLedgerOption is not offered for blank text or an existing name', () => {
  assert.equal(addLedgerOption('   ', names), null)
  assert.equal(addLedgerOption('office rent', names), null)
})

test('newLedgerName reads the typed name back from the add option', () => {
  assert.equal(newLedgerName('__new_ledger__:Staff Welfare'), 'Staff Welfare')
  assert.equal(newLedgerName('12'), null)
  assert.equal(newLedgerName(''), null)
})

test('filterLedgerOption keeps the add option while typing between words', () => {
  assert.equal(filterLedgerOption({ value: '__new_ledger__:Staff', label: '+ Add ledger "Staff"' }, 'staff '), true)
  assert.equal(filterLedgerOption({ value: '3', label: 'B2.01 - Staff Welfare' }, 'staff w'), true)
  assert.equal(filterLedgerOption({ value: '4', label: 'C1 - Bank A/C' }, 'staff'), false)
})

test('parentGroupOptions offers same-type groups outside the edited branch', () => {
  const groups = [
    { id: 1, parent_id: null, account_type_id: 1, code: 'A', name: 'Top' },
    { id: 2, parent_id: 1, account_type_id: 1, code: 'B', name: 'Child' },
    { id: 3, parent_id: 2, account_type_id: 1, code: 'C', name: 'Grandchild' },
    { id: 4, parent_id: null, account_type_id: 1, code: 'D', name: 'Other' },
    { id: 5, parent_id: null, account_type_id: 2, code: 'E', name: 'Income' },
  ]
  assert.deepEqual(parentGroupOptions(groups, '1', 2).map(o => o.value), ['1', '4'])
  assert.deepEqual(parentGroupOptions(groups, 1).map(o => o.value), ['1', '2', '3', '4'])
  assert.deepEqual(parentGroupOptions(groups, ''), [])
})

test('parseOrder accepts blank or a whole number and rejects the rest', () => {
  assert.deepEqual(['', null, '0', 12].map(parseOrder), [null, null, 0, 12])
  assert.deepEqual(['abc', '-1', '1.5', '5000000000'].map(parseOrder), [undefined, undefined, undefined, undefined])
})

test('groupPathOptions lists groups in tree order with their full path', () => {
  const income = { id: 3, name: 'Income' }
  const assets = { id: 1, name: 'Assets' }
  const group = (id, parentId, code, name, type = income, order = null) =>
    ({ id, parent_id: parentId, code, name, account_type_id: type.id, account_type: type, sort_order: order })
  const groups = [
    group(5, 4, 'A.10', 'Direct Premium'),
    group(6, null, 'A.2', 'Other'),
    group(4, null, 'A.9', 'Gross Premium', income, 1),
    group(7, null, 'C.1', 'Bank', assets),
    group(8, 99, 'A.3', 'Orphan'),
  ]

  assert.deepEqual(groupPathOptions(groups).map(o => [o.value, o.label]), [
    ['7', 'Assets › Bank (C.1)'],
    ['4', 'Income › Gross Premium (A.9)'],
    ['5', 'Income › Gross Premium › Direct Premium (A.10)'],
    ['6', 'Income › Other (A.2)'],
    ['8', 'Income › Orphan (A.3)'],
  ])
  // A loop in the data must not hang or drop a group.
  assert.equal(groupPathOptions([group(1, 2, 'L1', 'One'), group(2, 1, 'L2', 'Two')]).length, 2)
})
