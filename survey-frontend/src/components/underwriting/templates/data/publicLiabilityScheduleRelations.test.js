import { describe, expect, it } from 'vitest'
import {
  buildPublicLiabilityNepaliScheduleData,
  buildPublicLiabilityScheduleData,
} from '@/components/underwriting/templates/data/publicLiabilityScheduleRelations'

const context = {
  policy: {
    policy_number: 'PL/2026/001',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
  },
  client: { c_name: 'Ram', kyc_detail: { name_np: 'राम' } },
  insurer: { name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  riskPremium: [],
  calculationData: [],
  calculations: {},
  agents: [],
}

describe('buildPublicLiabilityNepaliScheduleData', () => {
  it('overlays Nepali identity, branch and company', () => {
    const english = buildPublicLiabilityScheduleData(context)
    const nepali = buildPublicLiabilityNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.issuePlace).toBe('काठमाडौं')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
  })

  it('keeps the computed premium rows', () => {
    const english = buildPublicLiabilityScheduleData(context)
    const nepali = buildPublicLiabilityNepaliScheduleData(english, context)
    expect(nepali.premiumRows).toEqual(english.premiumRows)
  })
})
