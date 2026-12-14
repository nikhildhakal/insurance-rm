import { describe, expect, it } from 'vitest'
import {
  bankersBlanketEnglishRelations,
  buildBankersBlanketEnglishScheduleData,
  buildBankersBlanketIndemnityScheduleData,
} from '@/components/underwriting/templates/data/bankersBlanketIndemnityScheduleRelations'
import {
  attachmentDisplay,
  attachmentRawValue,
} from '@/components/underwriting/templates/data/dynamicAttachmentText'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const nativeContext = {
  policy: {
    policy_number: '१२३/४५',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
  },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  calculationData: [{ risk_description: 'Basic Premium', premium_amount: '१,०००.००' }],
}

describe('bankersBlanketEnglishRelations', () => {
  it('prefers the English insurer name over the Nepali one', () => {
    const data = buildBankersBlanketIndemnityScheduleData(nativeContext)
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    const result = toEnglishScheduleData(data, nativeContext, bankersBlanketEnglishRelations)
    expect(result.companyName).toBe('Sample Insurance Ltd.')
  })

  it('falls back to the Nepali insurer name when no English one exists', () => {
    const context = { ...nativeContext, insurer: { name_np: 'सम्पल इन्स्योरेन्स लि.' } }
    const data = buildBankersBlanketIndemnityScheduleData(context)
    const result = buildBankersBlanketEnglishScheduleData(data, context)
    expect(result.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })
})

describe('buildBankersBlanketEnglishScheduleData', () => {
  it('prints Latin digits and the English branch name', () => {
    const data = buildBankersBlanketIndemnityScheduleData(nativeContext)
    const english = buildBankersBlanketEnglishScheduleData(data, nativeContext)
    expect(english.policyNumber).toBe('123/45')
    expect(english.issuePlace).toBe('Kathmandu')
    expect(JSON.stringify(english.premiumRows)).not.toMatch(/[०-९]/)
  })

  it('falls back to the Nepali branch name when no English one exists', () => {
    const context = { ...nativeContext, policy: { policy_number: '1', branch_name_nepali: 'काठमाडौं' } }
    const data = buildBankersBlanketIndemnityScheduleData(context)
    expect(buildBankersBlanketEnglishScheduleData(data, context).issuePlace).toBe('काठमाडौं')
  })

  it('translates the fixed premium labels used when there are no calculation rows', () => {
    const context = {
      policy: { policy_number: '1' },
      calculations: { gross_premium: '1000', discount_amount: '100', total_premium: '1200' },
    }
    const data = buildBankersBlanketIndemnityScheduleData(context)
    const labels = buildBankersBlanketEnglishScheduleData(data, context).premiumRows.map(
      (row) => row.label,
    )
    expect(labels).toEqual(
      expect.arrayContaining(['Gross Premium', 'Direct Discount', 'Total', 'Stamp Duty', 'Total Premium']),
    )
    expect(labels.join(' ')).not.toMatch(/[ऀ-ॿ]/)
    expect(labels.some((label) => /^VAT\s*\d+/.test(label))).toBe(true)
  })

  it('prints stored calculation row labels as stored', () => {
    const context = {
      ...nativeContext,
      calculationData: [{ risk_description: 'जम्मा', premium_amount: '100' }],
    }
    const data = buildBankersBlanketIndemnityScheduleData(context)
    const rows = buildBankersBlanketEnglishScheduleData(data, context).premiumRows
    expect(rows[0].label).toBe('जम्मा')
  })

  it('leaves the native data unchanged', () => {
    const data = buildBankersBlanketIndemnityScheduleData(nativeContext)
    const snapshot = JSON.stringify(data)
    buildBankersBlanketEnglishScheduleData(data, nativeContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })
})

describe('English table cell resolution', () => {
  it('resolves an object cell to its English label before the Nepali one', () => {
    const cell = { label: 'Cash in Vault', label_np: 'तिजोरीमा नगद' }
    expect(attachmentDisplay(attachmentRawValue(cell, 'en'), 'en')).toBe('Cash in Vault')
  })
})
