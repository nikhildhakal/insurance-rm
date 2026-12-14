import { describe, expect, it } from 'vitest'
import {
  buildTrekkingInsuranceNepaliScheduleData,
  buildTrekkingInsuranceScheduleData,
} from '@/components/underwriting/templates/data/trekkingInsuranceScheduleRelations'

const context = {
  policy: {
    policy_number: 'TRK/2026/001',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    proposer_name: 'Hari',
  },
  client: { c_name: 'Ram', kyc_detail: { name_np: 'राम' } },
  proposerClient: { kyc_detail: { name_en: 'Hari', name_np: 'हरि' } },
  insurer: { name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  riskPremium: [],
  calculationData: [],
  calculations: {},
  agents: [],
}

describe('buildTrekkingInsuranceNepaliScheduleData', () => {
  it('overlays Nepali identity, branch, company and proposer', () => {
    const english = buildTrekkingInsuranceScheduleData(context)
    const nepali = buildTrekkingInsuranceNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.issuePlace).toBe('काठमाडौं')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.proposerNameAddress).toBe('हरि')
  })

  it('keeps class-computed premium values untouched', () => {
    const english = buildTrekkingInsuranceScheduleData(context)
    const nepali = buildTrekkingInsuranceNepaliScheduleData(english, context)
    expect(nepali.totalPremium).toBe(english.totalPremium)
    expect(nepali.vatAmount).toBe(english.vatAmount)
  })
})
