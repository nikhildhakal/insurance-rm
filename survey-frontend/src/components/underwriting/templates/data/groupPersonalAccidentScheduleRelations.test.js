import { describe, expect, it } from 'vitest'
import {
  buildGroupPersonalAccidentEnglishScheduleData,
  buildGroupPersonalAccidentScheduleData,
  groupPersonalAccidentEnglishRelations,
} from '@/components/underwriting/templates/data/groupPersonalAccidentScheduleRelations'

const baseContext = {
  policy: {
    policy_number: '१२३/४५',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    proposal_date: '२०८२-०१-०१',
    covered_insureds: 'All employees',
    coverage_description: 'Accidental death',
    proposer_occupation: { value: 'bank', label: 'Banker', value_np: 'बैंकर' },
  },
  insurer: { name: 'Sample Insurance Ltd.', name_np: 'सम्पल इन्स्योरेन्स लि.' },
  proposerClient: { kyc_detail: { name_en: 'Hari Sharma', name_np: 'हरि शर्मा' } },
  client: {
    kyc_detail: { name: 'Ram Thapa', name_np: 'राम थापा' },
    permanent_address_np: 'काठमाडौं-५',
    permanent_address_en: 'Kathmandu-5',
  },
  calculationData: [{ risk_description: 'Basic Premium', premium_amount: '१,०००.००', rate: '१' }],
}

const english = (context = baseContext) =>
  buildGroupPersonalAccidentEnglishScheduleData(
    buildGroupPersonalAccidentScheduleData(context),
    context,
  )

describe('native Group PA output', () => {
  it('stays Nepali-first', () => {
    const data = buildGroupPersonalAccidentScheduleData(baseContext)
    expect(data.proposerName).toBe('हरि शर्मा')
    expect(data.insuredName).toBe('राम थापा')
    expect(data.policyHolderName).toBe('राम थापा')
    expect(data.issuePlace).toBe('काठमाडौं')
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
    expect(data.protectedPersonsDescription).toBe('All employees')
  })

  it('leaves the native data unchanged when building English', () => {
    const data = buildGroupPersonalAccidentScheduleData(baseContext)
    const snapshot = JSON.stringify(data)
    buildGroupPersonalAccidentEnglishScheduleData(data, baseContext)
    expect(JSON.stringify(data)).toBe(snapshot)
  })
})

describe('buildGroupPersonalAccidentEnglishScheduleData', () => {
  it('resolves proposer, occupation, place and company English-first', () => {
    const data = english()
    expect(data.proposerName).toBe('Hari Sharma')
    expect(data.proposerAddress).toBe('Kathmandu-5')
    expect(data.proposerOccupation).toBe('Banker')
    expect(data.policyHolderName).toBe('Ram Thapa')
    expect(data.issuePlace).toBe('Kathmandu')
    expect(data.companyName).toBe('Sample Insurance Ltd.')
  })

  it('prints Latin digits and keeps stored premium rows as stored', () => {
    const data = english()
    expect(data.policyNumber).toBe('123/45')
    expect(data.proposalDate).toBe('01/01/2082')
    expect(JSON.stringify(data.premiumRows)).not.toMatch(/[०-९]/)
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
        proposer_occupation: { value: '3', label_np: 'बैंकर' },
      },
    }
    const data = english(context)
    expect(data.proposerName).toBe('हरि शर्मा')
    expect(data.policyHolderName).toBe('राम थापा')
    expect(data.proposerOccupation).toBe('बैंकर')
    expect(data.issuePlace).toBe('काठमाडौं')
    expect(data.companyName).toBe('सम्पल इन्स्योरेन्स लि.')
  })

  it('never prints a bare id for option objects in the free-text fields', () => {
    const option = { value: '7', label_np: 'कर्मचारी' }
    const context = {
      ...baseContext,
      policy: { ...baseContext.policy, covered_insureds: option, coverage_description: option },
    }
    const data = english(context)
    expect(data.protectedPersonsDescription).toBe('कर्मचारी')
    expect(data.coverageDescription).toBe('कर्मचारी')
    const withEnglish = {
      ...context,
      policy: {
        ...context.policy,
        covered_insureds: { ...option, label_en: 'Employees' },
        coverage_description: { ...option, label_en: 'Death cover' },
      },
    }
    const result = english(withEnglish)
    expect(result.protectedPersonsDescription).toBe('Employees')
    expect(result.coverageDescription).toBe('Death cover')
  })

  it('reads the Group PA specific sources and ignores general remarks', () => {
    const context = {
      ...baseContext,
      policy: {
        ...baseContext.policy,
        covered_insureds: undefined,
        covered_persons: { value: '2', label_np: 'सदस्य', label_en: 'Members' },
        coverage_description: undefined,
        risk_description: 'Worldwide cover',
        remarks: 'General note',
      },
    }
    const data = english(context)
    expect(data.protectedPersonsDescription).toBe('Members')
    expect(data.coverageDescription).toBe('Worldwide cover')
  })

  it('exports the relation targets', () => {
    expect(groupPersonalAccidentEnglishRelations.map((relation) => relation.target)).toEqual(
      expect.arrayContaining([
        'protectedPersonsDescription',
        'coverageDescription',
        'proposerName',
        'proposerOccupation',
        'policyHolderName',
        'companyName',
      ]),
    )
  })
})
