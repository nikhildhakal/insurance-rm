import { describe, expect, it } from 'vitest'
import {
  buildMachineryLossOfProfitNepaliScheduleData,
  buildMachineryLossOfProfitScheduleData,
  resolvePremiumValues,
} from '@/components/underwriting/templates/data/machineryLossOfProfitScheduleRelations'

const context = {
  policy: { policy_number: 'MLOP/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: {},
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('buildMachineryLossOfProfitNepaliScheduleData', () => {
  it('uses the selected policy branch as the issue place fallback', () => {
    const data = buildMachineryLossOfProfitScheduleData({
      ...context,
      policy: { ...context.policy, branch_name: 'Pokhara Branch' },
    })

    expect(data.issuePlace).toBe('Pokhara Branch')
  })

  it('overlays Nepali names and keeps computed values', () => {
    const english = buildMachineryLossOfProfitScheduleData(context)
    const nepali = buildMachineryLossOfProfitNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.premiumLines).toEqual(english.premiumLines)
  })
})

describe('MLOP premium calculation rows', () => {
  const row = (risk_description, premium_amount, extra = {}) => ({
    row_type: 'field',
    group_key: 'premium',
    risk_description,
    premium_amount,
    ...extra,
  })

  it('uses the resolved row description and named Total Premium like Motorcycle', () => {
    const values = resolvePremiumValues({
      calculationData: [
        row('Basic Premium', 50000),
        row('Less: Direct Discount @lookup_direct_discount%', -1250, {
          risk_description_resolved: 'Less: Direct Discount 2.50%',
        }),
        row('Sub Total', 48750),
        row('Add: RSD/MD/ST', 2500),
        row('Total Premium', 51250),
      ],
      calculations: { stamp_duty: 20, vat_rate: 13 },
    })

    expect(values.premiumLines[1].label).toBe('Less: Direct Discount 2.50%')
    expect(values.subtotal).toBe(51250)
    expect(values.vatAmount).toBe(6662.5)
    expect(values.grandTotal).toBe(57932.5)
  })

  it('prefers an explicit subtotal when the last row is a non-total adjustment', () => {
    const values = resolvePremiumValues({
      calculationData: [
        row('Basic Premium', 50000),
        row('Direct Discount', -1250),
        row('Sub Total', 48750),
        row('Net Premium Adjustment', 2500),
      ],
      calculations: { stamp_duty: 20, vat_rate: 13 },
    })

    expect(values.subtotal).toBe(48750)
    expect(values.vatAmount).toBe(6337.5)
    expect(values.grandTotal).toBe(55107.5)
  })
})
