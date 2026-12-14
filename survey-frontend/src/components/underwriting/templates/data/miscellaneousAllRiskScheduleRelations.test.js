import { describe, expect, it } from 'vitest'
import { buildMiscellaneousAllRiskScheduleData } from '@/components/underwriting/templates/data/miscellaneousAllRiskScheduleRelations'
import { toNepaliScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'

const context = {
  policy: { policy_number: 'MAR/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: [],
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('Miscellaneous All Risk Nepali data', () => {
  it('overlays the Nepali insured and company names and keeps computed values', () => {
    const english = buildMiscellaneousAllRiskScheduleData(context)
    const nepali = toNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.premiumLines).toEqual(english.premiumLines)
    expect(nepali.riskCover).toBe(english.riskCover)
  })
})
