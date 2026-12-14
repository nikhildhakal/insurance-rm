import { describe, expect, it } from 'vitest'
import { buildPropertyItemListAnnex } from '@/components/underwriting/templates/data/propertyItemListRelations'

const fields = [
  {
    control: 'table',
    value: 'machinery',
    columns: [{ value: 'name', label: 'Name' }],
    itemList: {
      enabled: true,
      totalColumn: 'sum_insured',
      columns: [
        { value: 'item', label: 'Item' },
        { value: 'sum_insured', label: 'Amount', control: 'input', type: 'number' },
      ],
    },
  },
]
const properties = [
  { order: 1, machinery: [{ name: 'Plant', __items: [{ item: 'Pump', sum_insured: 100 }] }] },
  { order: 2, machinery: [{ name: 'Plant', __items: [{ item: 'Fan', sum_insured: 50 }] }] },
]

describe('buildPropertyItemListAnnex language', () => {
  it('uses English built-in labels by default', () => {
    const annex = buildPropertyItemListAnnex(properties, fields)
    if (!annex) throw new Error('fixture did not produce an annex')
    expect(annex.sections[0].label).toBe('Location 1')
    expect(annex.totalLabel).toBe('Amount')
  })

  it('uses Nepali labels when asked', () => {
    const annex = buildPropertyItemListAnnex(properties, fields, 'ne')
    expect(annex.sections[0].label).toBe('स्थान 1')
    expect(annex.totalLabel).toBe('Amount')
    expect(annex.grandTotal).toBe(150)
  })
})
