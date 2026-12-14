import { describe, expect, it } from 'vitest'
import {
  buildCashInTransitEnglishScheduleData,
  buildCashInTransitScheduleData,
  cashInTransitEnglishRelations,
} from '@/components/underwriting/templates/data/cashInTransitScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const nativeContext = {
  policy: { policy_number: '१२३/४५', branch_name_english: 'Kathmandu', branch_name_nepali: 'काठमाडौं' },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  calculationData: [{ risk_description: 'Basic Premium', premium_amount: '१,०००.००' }],
}

describe('cashInTransitEnglishRelations', () => {
  it('prefers the English insurer name over the Nepali one', () => {
    const data = buildCashInTransitScheduleData(nativeContext)
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    const result = toEnglishScheduleData(data, nativeContext, cashInTransitEnglishRelations)
    expect(result.companyName).toBe('Sample Insurance Ltd.')
  })

  it('falls back to the Nepali insurer name when no English one exists', () => {
    const context = { ...nativeContext, insurer: { name_np: 'सम्पल इन्स्योरेन्स लि.' } }
    const data = buildCashInTransitScheduleData(context)
    const result = toEnglishScheduleData(data, context, cashInTransitEnglishRelations)
    expect(result.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })
})

describe('buildCashInTransitEnglishScheduleData', () => {
  it('prints Latin digits in amounts and policy numbers, English place of issue', () => {
    const data = buildCashInTransitScheduleData(nativeContext)
    const english = buildCashInTransitEnglishScheduleData(data, nativeContext)
    expect(english.policyNumber).toBe('123/45')
    expect(JSON.stringify(english.premiumRows)).not.toMatch(/[०-९]/)
    expect(english.issuePlace).toBe('Kathmandu')
  })

  it('leaves the native data unchanged', () => {
    const data = buildCashInTransitScheduleData(nativeContext)
    const snapshot = JSON.stringify(data)
    buildCashInTransitEnglishScheduleData(data, nativeContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })
})
