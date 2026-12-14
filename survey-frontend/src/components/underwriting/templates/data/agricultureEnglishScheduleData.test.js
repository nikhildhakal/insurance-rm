import { describe, expect, it } from 'vitest'
import { buildAgricultureEnglishScheduleData } from '@/components/underwriting/templates/data/agricultureEnglishScheduleData'

const data = {
  ownerName: 'राम',
  ownerAddress: 'भक्तपुर',
  ownerProvince: 'बागमती प्रदेश',
  ownerDistrict: 'भक्तपुर',
  ownerMunicipality: 'भक्तपुर',
  totalPremium: '९,९७०',
}
const context = {
  policy: {},
  client: {
    c_name: 'Ram',
    permanentAddressEn: 'Bhaktapur-1',
    kyc_detail: {
      province_id: 3,
      district: { name: 'Bhaktapur', nepali_name: 'भक्तपुर' },
      local_level: { name: 'Suryabinayak', type: 'Municipality' },
    },
  },
}

describe('buildAgricultureEnglishScheduleData', () => {
  it('overlays English owner and address fields', () => {
    const result = buildAgricultureEnglishScheduleData(data, context)
    expect(result.ownerName).toBe('Ram')
    expect(result.ownerAddress).toBe('Bhaktapur-1')
    expect(result.ownerProvince).toBe('Bagmati Province')
    expect(result.ownerDistrict).toBe('Bhaktapur')
    expect(result.ownerMunicipality).toBe('Suryabinayak Municipality')
  })

  it('keeps native values when no English source exists and converts digits', () => {
    const result = buildAgricultureEnglishScheduleData(data, { policy: {}, client: {} })
    expect(result.ownerAddress).toBe('भक्तपुर')
    expect(result.totalPremium).toBe('9,970')
  })

  it('uses the English agent name, occupation and option text', () => {
    const result = buildAgricultureEnglishScheduleData(
      { agentName: 'राम', occupation: 'किसान', farmingType: 'फलफूल', insuranceType: 'x' },
      {
        policy: {
          occupation: 'Farmer',
          type_of_farming: 'Organic Farming (जैविक खेती)',
          type_of_insurance: 'Plant Insurance (बोट बीमा)',
        },
        client: {},
      },
    )
    expect(result.occupation).toBe('Farmer')
    expect(result.farmingType).toBe('Organic Farming')
    expect(result.insuranceType).toBe('Plant Insurance')
  })

  it('prints saved select options as text and leaves address objects alone', () => {
    const address = { province_id: 3, ward_no: 4 }
    const result = buildAgricultureEnglishScheduleData(
      {
        variety: { value: 'a', label: 'Hybrid (वर्ण शंकर)', label_np: 'वर्ण शंकर' },
        bananaLocation: address,
      },
      { policy: {}, client: {} },
    )
    expect(result.variety).toBe('Hybrid')
    expect(result.bananaLocation).toEqual(address)
  })
})
