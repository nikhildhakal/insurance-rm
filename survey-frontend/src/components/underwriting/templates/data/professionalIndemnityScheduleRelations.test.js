import { describe, expect, it } from 'vitest'
import {
  buildProfessionalIndemnityNepaliScheduleData,
  buildProfessionalIndemnityScheduleData,
} from '@/components/underwriting/templates/data/professionalIndemnityScheduleRelations'
import { translateLiabilityLabel } from '@/components/underwriting/templates/data/liabilityNepaliLabels'

const context = {
  policy: {
    policy_number: 'PI/2026/001',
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

describe('buildProfessionalIndemnityNepaliScheduleData', () => {
  it('overlays Nepali identity, branch and company', () => {
    const english = buildProfessionalIndemnityScheduleData(context)
    const nepali = buildProfessionalIndemnityNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.issuePlace).toBe('काठमाडौं')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
  })

  it('keeps the computed premium rows', () => {
    const english = buildProfessionalIndemnityScheduleData(context)
    const nepali = buildProfessionalIndemnityNepaliScheduleData(english, context)
    expect(nepali.premiumRows).toEqual(english.premiumRows)
  })
})

describe('translateLiabilityLabel', () => {
  it('translates fixed labels and VAT, and leaves stored labels alone', () => {
    expect(translateLiabilityLabel('Stamp Duty')).toBe('टिकट दस्तुर')
    expect(translateLiabilityLabel('VAT 13.00 %')).toBe('मू.अ.कर 13.00 %')
    expect(translateLiabilityLabel('Custom Rate Row')).toBe('Custom Rate Row')
  })
})
