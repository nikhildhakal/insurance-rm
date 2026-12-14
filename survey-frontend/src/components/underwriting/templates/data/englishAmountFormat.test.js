import { describe, expect, it } from 'vitest'
import { formatEnglishAmount } from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'

describe('English schedule amounts', () => {
  it('use lakh / crore grouping', () => {
    expect(formatEnglishAmount(100000)).toBe('1,00,000.00')
    expect(formatEnglishAmount('12345678.5')).toBe('1,23,45,678.50')
    expect(formatEnglishAmount('१,२३,४५६')).toBe('1,23,456.00')
  })
})
