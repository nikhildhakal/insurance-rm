import { describe, expect, it } from 'vitest'
import {
  buildPropertyLossOfProfitNepaliScheduleData,
  buildPropertyLossOfProfitScheduleData,
} from '@/components/underwriting/templates/data/propertyLossOfProfitScheduleRelations'

const baseContext = () => ({
  policy: {
    policy_number: 'P-100',
    agency: 'Agent A',
    policy_period_from: '2026-01-01',
    policy_period_to: '2026-12-31',
    total_sum_insured_1: '5000000',
    property_loss_of_profit: {
      insured_name: 'Ram Shrestha',
    },
  },
  agents: [{ id: 1, name: 'Agent A', license_no: 'L-7' }],
  insurer: { company_name: 'Test Insurance Limited' },
  client: {},
  calculations: {},
  calculationData: {},
})

describe('buildPropertyLossOfProfitScheduleData', () => {
  it('maps company, policy and insured fields to the template keys', () => {
    const data = buildPropertyLossOfProfitScheduleData(baseContext())

    expect(data.companyName).toBe('Test Insurance Limited')
    expect(data.policyNumber).toBe('P-100')
    expect(data.agencyName).toBe('Agent A')
    expect(data.agentNumber).toBe('L-7')
    expect(data.insuredName).toBe('Ram Shrestha')
    expect(data.periodFrom).toBe('01/01/2026')
    expect(data.periodTo).toBe('31/12/2026')
  })

  it('builds the premium table from the calculation engine rows', () => {
    const data = buildPropertyLossOfProfitScheduleData({
      ...baseContext(),
      calculationData: [
        { row_type: 'field', group_key: 'g1', risk_description: 'Basic Premium', rate: 0.5, premium_amount: 10000 },
        { row_type: 'field', group_key: 'g1', risk_description: 'Direct Discount', rate: 5, premium_amount: -500 },
        { row_type: 'field', group_key: 'g1', risk_description: 'Sub Total', rate: 0, premium_amount: 9500 },
      ],
    })

    expect(data.premiumLines.map((line) => line.label)).toEqual([
      'Basic Premium',
      'Direct Discount',
      'Sub Total',
    ])
    expect(data.premiumLines[1].amount).toBe('(500.00)')
    expect(data.subtotal).toBe('9,500.00')
    expect(data.stampDuty).toBe('20.00')
    expect(data.total).toBe('9,520.00')
    expect(data.vatRate).toBe('13')
    expect(data.vatAmount).toBe('1,235.00')
    expect(data.grandTotal).toBe('10,755.00')
  })

  it('falls back to empty text when nothing is saved', () => {
    const data = buildPropertyLossOfProfitScheduleData({
      policy: {},
      agents: [],
      insurer: {},
      client: {},
      calculations: {},
      calculationData: {},
    })

    expect(data.companyName).toBe('')
    expect(data.policyNumber).toBe('')
    // No engine rows means no premium table values.
    expect(data.premiumLines).toEqual([])
    expect(data.stampDuty).toBe('')
  })
})

describe('property form field keys', () => {
  it('reads the schedule text fields from the form keys with their generated suffixes', () => {
    const context = {
      ...baseContext(),
      policy: {
        the_business_1796368497625: 'Textile trading',
        the_premises_1796368509048: 'Plot 12, Kathmandu',
        the_indemnity_1796368516753: 'Loss of gross profit for 12 months',
        perils_covered_1796368549289: 'Fire, lightning',
        period_of_indemnity_1796368559153: '12 months',
        total_sum_insured_1796368622849: '2500000',
        deductible_excess_1796368644081: 'NPR 10,000 each loss',
      },
    }
    const data = buildPropertyLossOfProfitScheduleData(context)

    expect(data.business).toBe('Textile trading')
    expect(data.premises).toBe('Plot 12, Kathmandu')
    expect(data.indemnity).toBe('Loss of gross profit for 12 months')
    expect(data.perilsCovered).toBe('Fire, lightning')
    expect(data.indemnityPeriod).toBe('12 months')
    expect(data.totalSumInsured).toBe('25,00,000.00')
    expect(data.deductibleExcess).toBe('NPR 10,000 each loss')
  })
})

describe('buildPropertyLossOfProfitNepaliScheduleData', () => {
  it('returns a Nepali copy of the English data with the witness name', () => {
    const context = baseContext()
    const english = buildPropertyLossOfProfitScheduleData(context)
    const nepali = buildPropertyLossOfProfitNepaliScheduleData(english, context)

    expect(nepali.witnessCompanyName).toBe('Test Insurance Limited')
    expect(nepali.policyNumber).toBeDefined()
  })
})
