import { describe, expect, it, vi } from 'vitest'

vi.mock('@/lib/axios', () => ({
  default: {
    get: vi.fn(async () => ({
      data: [{ id: 3, nature_of_risk: 'Residential', nepali_name: 'आवासीय' }],
    })),
  },
}))

const {
  buildSchedule7Data,
  buildSchedule7EnglishData,
  loadRiskNatures,
  riskNatureLabelFor,
} = await import('@/components/underwriting/templates/data/schedule7Relations')

const context = {
  policy: {
    policy_number: 'HOU/2026/001',
    branch_name_english: 'Kathmandu',
    branch_name_nepali: 'काठमाडौं',
    policy_period_from: '2026-01-01',
    policy_period_to: '2027-01-01',
    nature_of_the_insured_property_1: 'Dwelling House (बसोबास घर)',
    name_of_the_house_owner_1: 'Ram (राम)',
    total_sum_insured_1: 500000,
    properties: [
      {
        properties_within_the_building_premises_1: [
          { property: 'Building (भवन)', sum_insured: 300000 },
          { property: 'Machinery (यन्त्र)', sum_insured: 200000 },
        ],
      },
    ],
  },
  client: { c_name: 'Ram Sharma', kyc_detail: { name_np: 'राम शर्मा' } },
  calculationData: [],
  calculations: {},
  agents: [],
}

describe('riskNatureLabelFor', () => {
  it('returns the English label when language is en', async () => {
    await loadRiskNatures()
    expect(riskNatureLabelFor(3)).toBe('आवासीय')
    expect(riskNatureLabelFor(3, 'en')).toBe('Residential')
  })
})

describe('buildSchedule7EnglishData', () => {
  const english = () => buildSchedule7EnglishData(buildSchedule7Data(context), context)

  it('has no Devanagari digits in premium rows or anywhere else', () => {
    const data = english()
    expect(JSON.stringify([data.premium, data.totalAmount, data.vatAmount, data.ticketFee, data.breakdownRows])).not.toMatch(
      /[०-९]/,
    )
    expect(JSON.stringify(data)).not.toMatch(/[०-९]/)
  })

  it('uses English names, option text and period wording', () => {
    const data = english()
    expect(data.insuredFullName).toBe('Ram Sharma')
    expect(data.issuePlace).toBe('Kathmandu')
    expect(data.houseNature).toBe('Dwelling House')
    expect(data.ownerName).toBe('Ram')
    expect(data.policyPeriod).toBe('01/01/2026 to 01/01/2027')
    expect(data.breakdownRows[0]).toMatchObject({ no: '1.', label: 'Machinery and Equipment (give purchase and installation details for items above Rs. 1,00,000)' })
  })
})
