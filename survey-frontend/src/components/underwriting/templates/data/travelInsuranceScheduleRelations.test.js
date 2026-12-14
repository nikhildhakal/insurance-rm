import { describe, expect, it } from 'vitest'
import {
  buildTravelInsuranceNepaliScheduleData,
  buildTravelInsuranceScheduleData,
} from '@/components/underwriting/templates/data/travelInsuranceScheduleRelations'

const context = {
  policy: {
    policy_number: 'TRV/2026/001',
    plan: { value: 'gold', label: 'Gold', label_np: 'सुनौलो' },
    country: { value: 'IN', label: 'India', label_np: 'भारत' },
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
  },
  client: { c_name: 'Ram', kyc_detail: { name_np: 'राम' } },
  insurer: { name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  riskPremium: [],
  calculations: {},
  agents: [],
}

describe('buildTravelInsuranceNepaliScheduleData', () => {
  it('overlays Nepali identity fields and option labels', () => {
    const english = buildTravelInsuranceScheduleData(context)
    const nepali = buildTravelInsuranceNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.issuePlace).toBe('काठमाडौं')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.plan.label_np ?? nepali.plan).toBeTruthy()
  })

  it('keeps class-computed premium values untouched', () => {
    const english = buildTravelInsuranceScheduleData(context)
    const nepali = buildTravelInsuranceNepaliScheduleData(english, context)
    expect(nepali.totalPremium).toBe(english.totalPremium)
    expect(nepali.stampDuty).toBe(english.stampDuty)
  })
})
