import { describe, expect, it } from 'vitest'
import {
  buildBurglaryHouseBreakingEnglishScheduleData,
  buildBurglaryHouseBreakingScheduleData,
  burglaryHouseBreakingEnglishRelations,
} from '@/components/underwriting/templates/data/burglaryHouseBreakingScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const nativeContext = {
  policy: {
    policy_number: '१२३/४५',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    bank_finance: 'Sample Bank Ltd.',
    borrower_name: 'Ram Thapa',
  },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  calculationData: [{ risk_description: 'Basic Premium', premium_amount: '१,०००.००' }],
}

describe('burglaryHouseBreakingEnglishRelations', () => {
  it('prefers the English insurer name over the Nepali one', () => {
    const data = buildBurglaryHouseBreakingScheduleData(nativeContext)
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    const result = toEnglishScheduleData(data, nativeContext, burglaryHouseBreakingEnglishRelations)
    expect(result.companyName).toBe('Sample Insurance Ltd.')
  })

  it('falls back to the Nepali insurer name when no English one exists', () => {
    const context = { ...nativeContext, insurer: { name_np: 'सम्पल इन्स्योरेन्स लि.' } }
    const data = buildBurglaryHouseBreakingScheduleData(context)
    const result = toEnglishScheduleData(data, context, burglaryHouseBreakingEnglishRelations)
    expect(result.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })
})

describe('buildBurglaryHouseBreakingEnglishScheduleData', () => {
  it('prints Latin digits in amounts and policy numbers, English place of issue', () => {
    const data = buildBurglaryHouseBreakingScheduleData(nativeContext)
    const english = buildBurglaryHouseBreakingEnglishScheduleData(data, nativeContext)
    expect(english.policyNumber).toBe('123/45')
    expect(JSON.stringify(english.premiumRows)).not.toMatch(/[०-९]/)
    expect(english.issuePlace).toBe('Kathmandu')
    expect(english.bankName).toBe('Sample Bank Ltd.')
    expect(english.borrowerName).toBe('Ram Thapa')
  })

  it('leaves the native data unchanged', () => {
    const data = buildBurglaryHouseBreakingScheduleData(nativeContext)
    const snapshot = JSON.stringify(data)
    buildBurglaryHouseBreakingEnglishScheduleData(data, nativeContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })
})
