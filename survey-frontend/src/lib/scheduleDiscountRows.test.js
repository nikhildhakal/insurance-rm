import { describe, expect, it } from 'vitest'
import { withoutZeroAmountRows } from '@/lib/scheduleDiscountRows'

const labels = (rows) => rows.map((row) => row.label)

describe('withoutZeroAmountRows', () => {
  it('drops any zero row, not only discounts', () => {
    const rows = [
      { label: 'Basic Premium', amount: '1,000.00' },
      { label: 'Additional Loading', amount: '0.00' },
      { label: 'RSMD/ST', amount: '500.00' },
      { label: 'Total Premium', amount: '1,500.00', total: true },
    ]
    expect(labels(withoutZeroAmountRows(rows))).toEqual(['Basic Premium', 'RSMD/ST', 'Total Premium'])
  })

  it('drops the subtotal after a zero row when it only repeats the amount above', () => {
    const rows = [
      { label: 'Basic Premium', amount: '1000' },
      { label: 'Direct Discount', amount: '0' },
      { label: 'Sub Total', amount: '1000', total: true },
      { label: 'Net Premium', amount: '1000' },
    ]
    expect(labels(withoutZeroAmountRows(rows))).toEqual(['Basic Premium', 'Net Premium'])
  })

  it('keeps a subtotal that differs from the amount above', () => {
    const rows = [
      { label: 'Basic Premium', amount: '1000' },
      { label: 'Riot', amount: '0' },
      { label: 'जम्मा', amount: '1200' },
      { label: 'कुल', amount: '1200' },
    ]
    expect(labels(withoutZeroAmountRows(rows))).toEqual(['Basic Premium', 'जम्मा', 'कुल'])
  })

  it('reads Devanagari digits and a blank discount as zero', () => {
    const rows = [
      { label: 'शुरु बीमाशुल्क', amount: '१,०००.००' },
      { label: 'प्रत्यक्ष छुट', amount: '' },
      { label: 'जम्मा', amount: '१,०००.००' },
      { label: 'हुलदंगा', amount: '०.००' },
      { label: 'कुल बीमाशुल्क', amount: '१,१५०.००' },
    ]
    expect(labels(withoutZeroAmountRows(rows))).toEqual(['शुरु बीमाशुल्क', 'कुल बीमाशुल्क'])
  })

  it('always keeps the last row and rows without an amount', () => {
    const rows = [
      { label: 'Premium', amount: '' },
      { label: 'Basic Premium', amount: '0' },
      { label: 'Total Premium', amount: '0' },
    ]
    expect(labels(withoutZeroAmountRows(rows))).toEqual(['Premium', 'Total Premium'])
  })
})
