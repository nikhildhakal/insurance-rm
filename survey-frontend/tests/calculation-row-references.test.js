import assert from 'node:assert/strict'
import test from 'node:test'
import { renumberCalculationRows } from '../src/lib/calculationRowReferences.js'

const baseRows = [
  { field_id: 'group', row_type: 'group', group_key: 'a' },
  { field_id: 'a', row_type: 'field', group_key: 'a', sort_order: 1 },
  { field_id: 'b', row_type: 'field', group_key: 'a', sort_order: 2 },
  { field_id: 'c', row_type: 'field', group_key: 'a', sort_order: 3 },
  { field_id: 'total', row_type: 'field', group_key: 'a', sort_order: 4, custom_formula_expression: '$1+$2+$3' },
]

test('add, reorder, then delete a field preserves original formula targets', () => {
  const added = [...baseRows.slice(0, 3), { field_id: 'new', row_type: 'field', group_key: 'a' }, ...baseRows.slice(3)]
  const afterAdd = renumberCalculationRows(added, baseRows)
  const reordered = renumberCalculationRows(
    [afterAdd[0], afterAdd[1], afterAdd[3], afterAdd[2], afterAdd[4], afterAdd[5]],
    afterAdd,
  )
  assert.equal(reordered.find((row) => row.field_id === 'total').custom_formula_expression, '$1+$3+$4')
  const afterDelete = renumberCalculationRows(reordered.filter((row) => row.field_id !== 'new'), reordered)

  assert.deepEqual(afterDelete.map((row) => row.field_id), baseRows.map((row) => row.field_id))
  assert.equal(afterDelete.find((row) => row.field_id === 'total').custom_formula_expression, '$1+$2+$3')
})
