import { test } from 'node:test'
import assert from 'node:assert/strict'
import { headerRows } from './tableHeader.js'

const shape = rows => rows.map(row => row.map(cell => [cell.label, cell.column?.key ?? null, cell.colspan, cell.rowspan]))

test('one row of plain cells when no column has a group', () => {
  assert.deepEqual(shape(headerRows([{ key: 'a', label: 'A' }, { key: 'b', label: 'B' }])),
    [[['A', 'a', 1, 1], ['B', 'b', 1, 1]]])
})

test('adjacent columns of a group share a top cell', () => {
  const rows = headerRows([
    { key: 'p', label: 'Particulars' },
    { key: 'od', label: 'DR', group: 'Opening' },
    { key: 'oc', label: 'CR', group: 'Opening' },
  ])
  assert.deepEqual(shape(rows), [
    [['Particulars', 'p', 1, 2], ['Opening', null, 2, 1]],
    [['DR', 'od', 1, 1], ['CR', 'oc', 1, 1]],
  ])
})

test('the same group split by another column gives two top cells with distinct keys', () => {
  const [top] = headerRows([
    { key: 'a', label: 'A', group: 'G' },
    { key: 'b', label: 'B' },
    { key: 'c', label: 'C', group: 'G' },
  ])
  assert.deepEqual(top.map(cell => [cell.label, cell.colspan]), [['G', 1], ['B', 1], ['G', 1]])
  assert.equal(new Set(top.map(cell => cell.key)).size, 3)
})
