import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { buildTaxInvoiceData } from './taxInvoiceRelations'

vi.mock('@/lib/axios', () => ({ default: { get: vi.fn(async () => ({ data: {} })), post: vi.fn(async () => ({ data: {} })) } }))

const policy = {
  issue_date_ad: '2025-03-15',
  issue_date_bs: '2081-12-02',
  policy_period_from: '2025-03-17',
  policy_period_to: '2026-03-16',
}

describe('tax invoice dates', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    useSiteSettingsStore().settings = [
      { key: 'english_date_format', value: 'MM/DD/YYYY' },
      { key: 'nepali_date_format', value: 'DD-MM-YYYY' },
    ]
  })

  it('prints AD dates in the English format and the B.S. issue date in the Nepali format', () => {
    const data = buildTaxInvoiceData({ policy, calculationData: [] })
    expect(data.issuedDate).toBe('03/15/2025')
    expect(data.periodFrom).toBe('03/17/2025')
    expect(data.periodTo).toBe('03/16/2026')
    expect(data.issuedDateBs).toBe('02-12-2081')
  })

  it('gives the receipt the policy issue date as its policy date', () => {
    expect(buildTaxInvoiceData({ policy, calculationData: [] }).policyDate).toBe('03/15/2025')
  })
})
