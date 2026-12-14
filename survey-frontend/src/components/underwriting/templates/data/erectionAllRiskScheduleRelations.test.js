import { describe, expect, it } from 'vitest'
import {
  buildErectionAllRiskNepaliScheduleData,
  buildErectionAllRiskScheduleData,
} from '@/components/underwriting/templates/data/erectionAllRiskScheduleRelations'

const context = {
  policy: { policy_number: 'ERA/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: {},
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('buildErectionAllRiskNepaliScheduleData', () => {
  it('uses the selected policy branch as the issue-place fallback', () => {
    const data = buildErectionAllRiskScheduleData({
      ...context,
      policy: { ...context.policy, branch_name: 'Pokhara Branch' },
    })

    expect(data.issuePlace).toBe('Pokhara Branch')
  })

  it('overlays Nepali names and keeps computed values', () => {
    const english = buildErectionAllRiskScheduleData(context)
    const nepali = buildErectionAllRiskNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.premiumLines).toEqual(english.premiumLines)
  })
})
