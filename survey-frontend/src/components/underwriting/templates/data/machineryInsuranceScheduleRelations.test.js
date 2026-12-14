import { describe, expect, it } from 'vitest'
import {
  buildMachineryInsuranceNepaliScheduleData,
  buildMachineryInsuranceScheduleData,
} from '@/components/underwriting/templates/data/machineryInsuranceScheduleRelations'

const context = {
  policy: { policy_number: 'MI/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: {},
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('buildMachineryInsuranceNepaliScheduleData', () => {
  it('uses the selected policy branch as the issue-place fallback', () => {
    const data = buildMachineryInsuranceScheduleData({
      ...context,
      policy: { ...context.policy, branch_name: 'Pokhara Branch' },
    })

    expect(data.issuePlace).toBe('Pokhara Branch')
  })

  it('uses the insured property address for both locations when no separate property address exists', () => {
    const address = {
      house_no: '12',
      tole: 'Thamel',
      tole_np: 'थमेल',
      ward_no: '5',
      district_name: 'Kathmandu',
      district_name_np: 'काठमाडौं',
      province_name: 'Bagmati Province',
      province_name_np: 'बागमती प्रदेश',
    }
    const dynamicContext = {
      ...context,
      policy: {
        ...context.policy,
        location_of_insured_property_1789129309391: address,
      },
    }

    const english = buildMachineryInsuranceScheduleData(dynamicContext)
    const nepali = buildMachineryInsuranceNepaliScheduleData(english, dynamicContext)

    expect(english.riskLocation).toBe(
      'House No. 12, Thamel, Ward No. 5, Kathmandu, Bagmati Province',
    )
    expect(english.propertyLocation).toBe(
      'House No. 12, Thamel, Ward No. 5, Kathmandu, Bagmati Province',
    )
    expect(nepali.riskLocation).toBe(
      'घर नं. 12, थमेल, वडा नं. 5, काठमाडौं, बागमती प्रदेश',
    )
    expect(nepali.propertyLocation).toBe(
      'घर नं. 12, थमेल, वडा नं. 5, काठमाडौं, बागमती प्रदेश',
    )
  })

  it('prefers a separate property location when one is available', () => {
    const dynamicContext = {
      ...context,
      policy: {
        ...context.policy,
        location_of_insured_property_1789129309391: { house_no: '12' },
        property_location_1: { house_no: '25' },
      },
    }

    const data = buildMachineryInsuranceScheduleData(dynamicContext)

    expect(data.riskLocation).toBe('House No. 12')
    expect(data.propertyLocation).toBe('House No. 25')
  })

  it('passes every configured production table to the shared schedule table renderer', () => {
    const specificationKey = 'specification_of_machinary_plant_insured_a_1'
    const liabilityKey = 'third_party_liability_b_1'
    const dynamicContext = {
      ...context,
      productionFields: [
        {
          control: 'table',
          value: specificationKey,
          label: 'Specification of Insured Machinery',
          columns: [
            { value: 'year', label: 'Year', type: 'year', numeric: false },
            { value: 'suminsured', label: 'Sum Insured', type: 'number', numeric: true },
          ],
        },
        {
          control: 'table',
          value: liabilityKey,
          label: 'Third Party Liability',
          columns: [
            { value: 'insured_items', label: 'Insured Items', type: 'text', numeric: false },
            { value: 'limit', label: 'Limit of Indemnity', type: 'number', numeric: true },
          ],
        },
      ],
      policy: {
        ...context.policy,
        [specificationKey]: [{ year: '2024', suminsured: '1000' }],
        [liabilityKey]: [{ insured_items: 'Third party', limit: '500' }],
      },
    }

    const data = buildMachineryInsuranceScheduleData(dynamicContext)

    expect(data.itemTables.map((table) => table.title)).toEqual([
      'Specification of Insured Machinery',
      'Third Party Liability',
    ])
    expect(data.itemTables[0].numericTotals).toEqual({ suminsured: '1,000' })
    expect(data.itemTables[1].numericTotals).toEqual({ limit: '500' })
  })

  it('resolves bank and C/O details from the linked bank, client, and branch', () => {
    const partyContext = {
      ...context,
      policy: { ...context.policy, bank_finance_id: 7, care_of: 9 },
      banks: [
        {
          id: 7,
          bank_name: 'Nabil Bank',
          bank_name_np: 'नबिल बैंक',
          address: 'Durbar Marg',
          address_np: 'दरबारमार्ग',
        },
      ],
      careOfClient: { kyc_detail: { name_en: 'Sita', name_np: 'सीता' } },
      careOfBranch: { branch_address: 'Lekhnath', branch_address_np: 'लेखनाथ' },
    }

    const english = buildMachineryInsuranceScheduleData(partyContext)
    const nepali = buildMachineryInsuranceNepaliScheduleData(english, partyContext)

    expect(english.bankFinance).toBe('M/s Nabil Bank')
    expect(english.bankFinanceAddress).toBe('Durbar Marg')
    expect(english.careOfName).toBe('M/s Sita')
    expect(english.careOfAddress).toBe('Lekhnath')
    expect(nepali.bankFinance).toBe('श्री नबिल बैंक')
    expect(nepali.bankFinanceAddress).toBe('दरबारमार्ग')
    expect(nepali.careOfName).toBe('श्री सीता')
    expect(nepali.careOfAddress).toBe('लेखनाथ')
  })

  it('overlays Nepali names and keeps computed values', () => {
    const english = buildMachineryInsuranceScheduleData(context)
    const nepali = buildMachineryInsuranceNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.totalPremium).toBe(english.totalPremium)
  })
})
