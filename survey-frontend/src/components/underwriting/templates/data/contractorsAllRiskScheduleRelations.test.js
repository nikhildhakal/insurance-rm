import { describe, expect, it } from 'vitest'
import {
  buildContractorsAllRiskNepaliScheduleData,
  buildContractorsAllRiskScheduleData,
} from '@/components/underwriting/templates/data/contractorsAllRiskScheduleRelations'

const context = {
  policy: { policy_number: 'CAR/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  warranties: { general_template: 'English text', general_template_en: 'English text', },
  calculationData: {},
  calculations: {},
  riskPremium: [],
  agents: [],
  productionFields: [],
}

describe('buildContractorsAllRiskNepaliScheduleData', () => {
  it('overlays Nepali insured and company names', () => {
    const english = buildContractorsAllRiskScheduleData(context)
    const nepali = buildContractorsAllRiskNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
  })

  it('uses the Nepali general template, falling back to the English one', () => {
    const english = buildContractorsAllRiskScheduleData(context)
    const withNepali = buildContractorsAllRiskNepaliScheduleData(english, {
      ...context,
      warranties: { general_template: 'नेपाली पाठ', general_template_en: 'English text' },
    })
    expect(withNepali.generalTemplate).toBe('नेपाली पाठ')
    const fallback = buildContractorsAllRiskNepaliScheduleData(english, {
      ...context,
      warranties: { general_template_en: 'English text' },
    })
    expect(fallback.generalTemplate).toBe('English text')
  })
})
