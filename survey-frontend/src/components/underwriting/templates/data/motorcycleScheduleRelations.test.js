import { describe, expect, it } from 'vitest'
import {
  buildMotorcycleEnglishScheduleData,
  buildMotorcycleScheduleData,
  resolveMotorcycleInsuranceType,
} from '@/components/underwriting/templates/data/motorcycleScheduleRelations'

const baseContext = () => ({
  policy: { policy_number: 'MC-1', bank_finance_id: 7, branch_name_english: 'Pokhara' },
  client: {
    c_name: 'Ram Thapa',
    kyc_detail: { name_np: 'राम थापा', name: 'Ram Thapa', occupation: { value_np: 'व्यापार', value_en: 'Business' } },
    permanentAddressNp: 'पोखरा',
    c_address: 'Pokhara',
  },
  banks: [{ id: 7, bank_name: 'Nabil Bank', bank_name_np: 'नबिल बैंक', address: 'Durbar Marg', address_np: 'दरबारमार्ग' }],
  careOfClient: { kyc_detail: { name_np: 'सीता', name_en: 'Sita' } },
  careOfBranch: { branch_address: 'Lekhnath', branch_address_np: 'लेखनाथ' },
})

const buildBoth = (context) => {
  const data = buildMotorcycleScheduleData(context)
  return { data, english: buildMotorcycleEnglishScheduleData(data, context) }
}

describe('buildMotorcycleEnglishScheduleData', () => {
  it('prefers English sources for insured, bank and occupation', () => {
    const { data, english } = buildBoth(baseContext())
    expect(data.insuredName).toBe('राम थापा')
    expect(english.insuredName).toBe('Ram Thapa')
    expect(english.insuredOccupation).toBe('Business')
    expect(english.bankFinance).toBe('Nabil Bank')
    expect(english.bankFinanceAddress).toBe('Durbar Marg')
    expect(english.careOfName).toBe('Sita')
    expect(english.careOfAddress).toBe('Lekhnath')
    expect(english.issuePlace).toBe('Pokhara')
  })

  it('falls back to the Nepali value when no English one exists', () => {
    const context = baseContext()
    context.client = { kyc_detail: { name_np: 'राम थापा', occupation: { value_np: 'व्यापार' } } }
    context.banks = [{ id: 7, bank_name_np: 'नबिल बैंक', address_np: 'दरबारमार्ग' }]
    const { english } = buildBoth(context)
    expect(english.insuredName).toBe('राम थापा')
    expect(english.insuredOccupation).toBe('व्यापार')
    expect(english.bankFinance).toBe('नबिल बैंक')
    expect(english.bankFinanceAddress).toBe('दरबारमार्ग')
  })

  it('keeps identifying numbers in Latin digits', () => {
    const context = baseContext()
    context.policy.engine_no = 'ए१२३'
    context.policy.chasis_no = '४५६'
    const { english } = buildBoth(context)
    expect(english.engineNumber).toBe('ए123')
    expect(english.chassisNumber).toBe('456')
  })

  it('uses the English insurance type label and covered-risk wording', () => {
    const context = baseContext()
    context.policy.motorcycle_insurance_type = { label: 'Third Party (तेस्रो पक्ष)', label_np: 'तेस्रो पक्ष' }
    const { data, english } = buildBoth(context)
    expect(data.motorcycleInsuranceType).toBe('तेस्रो पक्ष')
    expect(english.motorcycleInsuranceType).toBe('Third Party')
    expect(english.coveredRisks).toBe('As per the attached premium calculation table.')
  })

  it('strips the Nepali part of a bilingual vehicle make', () => {
    const context = baseContext()
    context.policy.type_of_vehicle = 'Scooter (स्कुटर)'
    const { english } = buildBoth(context)
    expect(english.make).toBe('Scooter')
  })

  it('translates default policy form fields only', () => {
    const context = baseContext()
    context.scheduleFormFields = {
      limitations_of_use: {
        title: 'प्रयोगको सीमा:',
        content: 'यस बीमालेख अन्तर्गत रक्षावरण गरिएको सवारी साधन भाडा, इनाम, संगठनात्मक दौड, प्रतियोगिता, टिकाउ परीक्षण, गति परीक्षण वा कुनै कार्यसँग सम्बन्धित कुनै प्रयोजनमा प्रयोग गर्न पाइने छैन ।',
      },
      driver: { title: 'चालकः', content: 'Custom driver text' },
    }
    const { english } = buildBoth(context)
    expect(english.policyFormFields.limitations_of_use.title).toBe('Limitations of Use:')
    expect(english.policyFormFields.limitations_of_use.content).toMatch(/^The vehicle covered/)
    expect(english.policyFormFields.driver.title).toBe('Driver:')
    expect(english.policyFormFields.driver.content).toBe('Custom driver text')
  })
})

describe('resolveMotorcycleInsuranceType', () => {
  const withType = (raw) => ({ policy: { motorcycle_insurance_type: raw } })

  it('keeps the native Nepali behaviour by default', () => {
    expect(resolveMotorcycleInsuranceType(withType('Third Party'))).toBe('तेस्रो पक्ष')
    expect(resolveMotorcycleInsuranceType(withType('Comprehensive'))).toBe('व्यापक')
    expect(resolveMotorcycleInsuranceType(withType({ label: 'Third Party', label_np: 'तेस्रो पक्ष' }))).toBe('तेस्रो पक्ष')
    expect(resolveMotorcycleInsuranceType({ policy: {} })).toBe('')
  })

  it('prefers the English label and strips bilingual text', () => {
    expect(resolveMotorcycleInsuranceType(withType({ label: 'Comprehensive (व्यापक)', label_np: 'व्यापक' }), 'en')).toBe('Comprehensive')
    expect(resolveMotorcycleInsuranceType(withType('Third Party (तेस्रो पक्ष)'), 'en')).toBe('Third Party')
  })

  it('translates a Nepali-only stored value and otherwise falls back', () => {
    expect(resolveMotorcycleInsuranceType(withType('व्यापक'), 'en')).toBe('Comprehensive')
    expect(resolveMotorcycleInsuranceType(withType({ label_np: 'अन्य' }), 'en')).toBe('अन्य')
  })
})
