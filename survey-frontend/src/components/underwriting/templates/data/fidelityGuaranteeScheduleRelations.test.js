import { describe, expect, it } from 'vitest'
import {
  buildFidelityGuaranteeNepaliScheduleData,
  buildFidelityGuaranteeScheduleData,
} from '@/components/underwriting/templates/data/fidelityGuaranteeScheduleRelations'

const context = {
  policy: { policy_number: 'FG/2026/001', branch_name_nepali: 'काठमाडौं' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: [],
  calculations: {},
  agents: [],
}

describe('buildFidelityGuaranteeNepaliScheduleData', () => {
  it('overlays Nepali names and keeps the computed premium rows', () => {
    const english = buildFidelityGuaranteeScheduleData(context)
    const nepali = buildFidelityGuaranteeNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.issuePlace).toBe('काठमाडौं')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.premiumLines).toEqual(english.premiumLines)
    expect(nepali.totalPremium).toBe(english.totalPremium)
  })
})
