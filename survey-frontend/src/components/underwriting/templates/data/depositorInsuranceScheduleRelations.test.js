import { describe, expect, it } from 'vitest'
import {
  buildDepositorEnglishScheduleData,
  buildDepositorInsuranceScheduleData,
  depositorEnglishRelations,
} from '@/components/underwriting/templates/data/depositorInsuranceScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const nativeContext = {
  policy: {
    policy_number: '१२३/४५',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    total_number_of_person_1: '२५',
  },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  calculationData: [],
  calculations: { gross_premium: '१,०००.००', stamp_duty: '२०', vat_rate: '१३' },
}

describe('depositorEnglishRelations', () => {
  it('prefers the English insurer name over the Nepali one', () => {
    const data = buildDepositorInsuranceScheduleData(nativeContext)
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    const result = toEnglishScheduleData(data, nativeContext, depositorEnglishRelations)
    expect(result.companyName).toBe('Sample Insurance Ltd.')
  })

  it('falls back to the Nepali insurer name when no English one exists', () => {
    const context = { ...nativeContext, insurer: { name_np: 'सम्पल इन्स्योरेन्स लि.' } }
    const data = buildDepositorInsuranceScheduleData(context)
    const result = toEnglishScheduleData(data, context, depositorEnglishRelations)
    expect(result.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })
})

describe('buildDepositorEnglishScheduleData', () => {
  it('prints Latin digits and the English issue place', () => {
    const data = buildDepositorInsuranceScheduleData(nativeContext)
    const english = buildDepositorEnglishScheduleData(data, nativeContext)
    expect(english.policyNumber).toBe('123/45')
    expect(english.issuePlace).toBe('Kathmandu')
    expect(JSON.stringify(english.premiumRows)).not.toMatch(/[०-९]/)
  })

  it('translates the generated premium rows when no calculation rows exist', () => {
    const data = buildDepositorInsuranceScheduleData(nativeContext)
    const english = buildDepositorEnglishScheduleData(data, nativeContext)
    const labels = english.premiumRows.map((row) => row.label)
    expect(labels.length).toBeGreaterThan(0)
    expect(labels.join(' ')).not.toMatch(/[ऀ-ॿ]/)
    expect(labels).toContain('Total Rs.')
  })

  it('prints stored calculation rows as stored', () => {
    const context = {
      ...nativeContext,
      calculationData: [{ risk_description: 'जम्मा', premium_amount: '१,०००.००' }],
    }
    const data = buildDepositorInsuranceScheduleData(context)
    const english = buildDepositorEnglishScheduleData(data, context)
    expect(english.premiumRows[0].label).toBe('जम्मा')
  })

  it('leaves the native data unchanged', () => {
    const data = buildDepositorInsuranceScheduleData(nativeContext)
    const snapshot = JSON.stringify(data)
    buildDepositorEnglishScheduleData(data, nativeContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })
})

describe('sum insured row', () => {
  const context = {
    ...nativeContext,
    policy: { ...nativeContext.policy, total_sum_insured: '२५००००' },
  }

  it('fills sumInsured from the total sum insured on the Nepali schedule', () => {
    const data = buildDepositorInsuranceScheduleData(context)
    expect(data.sumInsured).not.toBe('')
    expect(data.sumInsured).toBe(data.totalSumInsured)
  })

  it('prints the same sum insured with Latin digits on the English schedule', () => {
    const data = buildDepositorInsuranceScheduleData(context)
    const english = buildDepositorEnglishScheduleData(data, context)
    expect(english.sumInsured).toBe(english.totalSumInsured)
    expect(english.sumInsured).not.toMatch(/[ऀ-ॿ]/)
    expect(english.sumInsured.replace(/[^0-9]/g, '')).toMatch(/^250000/)
  })
})
