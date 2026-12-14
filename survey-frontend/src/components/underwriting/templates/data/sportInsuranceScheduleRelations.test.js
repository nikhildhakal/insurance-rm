import { describe, expect, it } from 'vitest'
import {
  buildSportEnglishScheduleData,
  buildSportInsuranceScheduleData,
  sportEnglishRelations,
} from '@/components/underwriting/templates/data/sportInsuranceScheduleRelations'
import { preferLookupValue } from '@/components/underwriting/templates/data/personalAccidentScheduleRelations'

const baseContext = {
  policy: {
    policy_number: '१२३/४५',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    proposal_date: '२०८२-०१-०१',
    nature_of_sport: 'Football tournament',
    proposer_occupation: { value: 'coach', label: 'Coach', value_np: 'प्रशिक्षक' },
  },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  proposerClient: { kyc_detail: { name_en: 'Hari Sharma', name_np: 'हरि शर्मा' } },
  client: {
    kyc_detail: { name: 'Ram Thapa', name_np: 'राम थापा' },
    permanent_address_np: 'काठमाडौं-५',
    permanent_address_en: 'Kathmandu-5',
  },
  calculationData: [
    { risk_description: 'Basic Premium', premium_amount: '१,०००.००', rate: '१' },
  ],
}

const english = (context = baseContext) =>
  buildSportEnglishScheduleData(buildSportInsuranceScheduleData(context), context)

describe('native Sport output', () => {
  it('stays Nepali-first', () => {
    const data = buildSportInsuranceScheduleData(baseContext)
    expect(data.proposerName).toBe('हरि शर्मा')
    expect(data.insuredName).toBe('राम थापा')
    expect(data.policyHolderName).toBe('राम थापा')
    expect(data.policyHolderAddress).toBe('काठमाडौं-५')
    expect(data.issuePlace).toBe('काठमाडौं')
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    expect(data.premiumRows.map((row) => row.label)).toEqual([
      'Basic Premium',
      'Stamp Duty',
      'VAT 13.00%',
      'Total Premium',
    ])
  })

  it('keeps the shared lookup helper default', () => {
    expect(preferLookupValue({ value_np: 'प्रशिक्षक', value_en: 'Coach' })).toBe('प्रशिक्षक')
  })
})

describe('buildSportEnglishScheduleData', () => {
  it('resolves proposer, holder and place English-first', () => {
    const data = english()
    expect(data.proposerName).toBe('Hari Sharma')
    expect(data.proposerAddress).toBe('Kathmandu-5')
    expect(data.proposerOccupation).toBe('Coach')
    expect(data.policyHolderName).toBe('Ram Thapa')
    expect(data.policyHolderAddress).toBe('Kathmandu-5')
    expect(data.issuePlace).toBe('Kathmandu')
    expect(data.companyName).toBe('Sample Insurance Ltd.')
  })

  it('uses the English insured when no proposer is given', () => {
    const context = { ...baseContext, proposerClient: {} }
    const data = english(context)
    expect(data.proposerName).toBe('Ram Thapa')
    expect(data.proposerAddress).toBe('Kathmandu-5')
  })

  it('keeps explicit policy proposer and holder values', () => {
    const context = {
      ...baseContext,
      policy: {
        ...baseContext.policy,
        proposer_address: 'Pokhara',
        policy_holder_name: 'Himal Sports Club',
      },
    }
    const data = english(context)
    expect(data.proposerAddress).toBe('Pokhara')
    expect(data.policyHolderName).toBe('Himal Sports Club')
  })

  it('falls back to Nepali values, never blank', () => {
    const context = {
      ...baseContext,
      proposerClient: { kyc_detail: { name_np: 'हरि शर्मा' } },
      client: { kyc_detail: { name_np: 'राम थापा' }, permanent_address_np: 'काठमाडौं-५' },
      insurer: { name_np: 'सम्पल इन्स्योरेन्स लि.' },
      policy: {
        ...baseContext.policy,
        branch_name_english: '',
        proposer_occupation: { value: '3', label_np: 'प्रशिक्षक' },
      },
    }
    const data = english(context)
    expect(data.proposerName).toBe('हरि शर्मा')
    expect(data.proposerAddress).toBe('काठमाडौं-5')
    expect(data.proposerOccupation).toBe('प्रशिक्षक')
    expect(data.policyHolderName).toBe('राम थापा')
    expect(data.issuePlace).toBe('काठमाडौं')
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })

  it('prints Latin digits and keeps stored premium rows as stored', () => {
    const data = english()
    expect(data.policyNumber).toBe('123/45')
    expect(data.proposalDate).toBe('01/01/2082')
    expect(data.premiumRows.map((row) => row.label)).toEqual([
      'Basic Premium',
      'Stamp Duty',
      'VAT 13.00%',
      'Total Premium',
    ])
    expect(JSON.stringify(data.premiumRows)).not.toMatch(/[०-९]/)
  })

  it('leaves premiumRows empty without calculation rows so the template fallback applies', () => {
    const context = { ...baseContext, calculationData: [] }
    const data = english(context)
    expect(data.premiumRows).toEqual([])
  })

  it('never prints a bare id for option objects in the free-text fields', () => {
    const option = { value: '7', label_np: 'खेलाडी' }
    const context = {
      ...baseContext,
      policy: {
        ...baseContext.policy,
        nature_of_sport: option,
        coverage_description: option,
      },
    }
    const data = english(context)
    expect(data.protectedPersonsDescription).toBe('खेलाडी')
    expect(data.coverageDescription).toBe('खेलाडी')
    const withEnglish = {
      ...context,
      policy: { ...context.policy, nature_of_sport: { ...option, label_en: 'Players' } },
    }
    expect(english(withEnglish).protectedPersonsDescription).toBe('Players')
    expect(english().protectedPersonsDescription).toBe('Football tournament')
  })

  it('leaves the native data unchanged', () => {
    const data = buildSportInsuranceScheduleData(baseContext)
    const snapshot = JSON.stringify(data)
    buildSportEnglishScheduleData(data, baseContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })

  it('exports the relation targets', () => {
    expect(sportEnglishRelations.map((relation) => relation.target)).toEqual(
      expect.arrayContaining(['proposerName', 'proposerAddress', 'policyHolderName', 'companyName']),
    )
  })
})
