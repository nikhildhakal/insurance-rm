import { describe, expect, it } from 'vitest'
import { resolveTemplateText, resolveWarrantiesText } from './warrantyTemplateText'

const fields = [
  {
    value: 'district',
    label: 'District',
    control: 'select',
    options: [{ value: 'ktm', label: 'Kathmandu' }],
  },
  { value: 'vehicle_no', label: 'Vehicle No.', control: 'vehicle_registration' },
]

const registration = {
  registration_status: 'registered',
  plate_type: 'zonal',
  zone: 'BA',
  lot_no: '2',
  category: 'PA',
  number: '1234',
  display: 'BA 2 PA 1234',
}

const policy = {
  district: 'ktm',
  vehicle_no: JSON.stringify(registration),
  engine_no: 'E-99',
  policy_summary: { total: { amount: 1130 }, stamp_duty: { amount: 0 } },
}

describe('resolveTemplateText', () => {
  it('fills field, fixed and plain policy references', () => {
    const text =
      'In @district for @vehicle_no engine @engine_no total @total_premium_after_tax (@total_premium_after_tax_words_en)'
    expect(resolveTemplateText(text, { fields, policy, defaultStampDuty: 10 })).toBe(
      'In Kathmandu for BA 2 PA 1234 engine E-99 total 1,140.00 (One Thousand One Hundred Forty Rupees Only)',
    )
  })

  it('reads vehicle registration objects without a field definition', () => {
    expect(resolveTemplateText('@vehicle_no', { policy: { vehicle_no: registration } })).toBe(
      'BA 2 PA 1234',
    )
  })

  it('leaves unknown references and plain text alone', () => {
    expect(resolveTemplateText('@unknown_key and me@x.com', { fields, policy })).toBe(
      '@unknown_key and me@x.com',
    )
  })

  it('blanks premium references until the premium is calculated', () => {
    expect(resolveTemplateText('Rs. @total_premium_after_tax', { policy: {} })).toBe('Rs. ')
  })
})

describe('resolveWarrantiesText', () => {
  it('fills only the template text keys', () => {
    expect(
      resolveWarrantiesText(
        { general_template: '@district', warranty_template_id: 3 },
        { fields, policy },
      ),
    ).toEqual({ general_template: 'Kathmandu', warranty_template_id: 3 })
  })
})

describe('B.S. policy period references', () => {
  it('print in the company Nepali date format', async () => {
    const { createPinia, setActivePinia } = await import('pinia')
    const { useSiteSettingsStore } = await import('@/stores/siteSettings')
    setActivePinia(createPinia())
    useSiteSettingsStore().settings = [
      { key: 'english_date_format', value: 'DD/MM/YYYY' },
      { key: 'nepali_date_format', value: 'DD-MM-YYYY' },
    ]
    const policy = { policy_period_from_bs: '2081/12/03', policy_period_to_bs: '२०८२/१२/०२' }
    expect(resolveTemplateText('@policy_period_from_bs देखि @policy_period_to_bs सम्म', { policy })).toBe(
      '03-12-2081 देखि 02-12-2082 सम्म',
    )
  })
})

describe('templateReferenceSignature', () => {
  it('changes only when a referenced value changes', async () => {
    const { templateReferenceSignature } = await import('./warrantyTemplateText')
    const text = 'Located at @risk_address, ward @risk_address.'
    const before = templateReferenceSignature(text, { risk_address: { ward_no: '5' }, other: 1 })
    expect(templateReferenceSignature(text, { risk_address: { ward_no: '5' }, other: 2 })).toBe(before)
    expect(templateReferenceSignature(text, { risk_address: { ward_no: '6' }, other: 1 })).not.toBe(before)
  })

  it('is empty for text without references and follows the summary for premium totals', async () => {
    const { templateReferenceSignature } = await import('./warrantyTemplateText')
    const { TOTAL_PREMIUM_AFTER_TAX_KEY } = await import('@/lib/policyPremiumSummary')
    expect(templateReferenceSignature('Plain text', { a: 1 })).toBe('')
    const text = `Total @${TOTAL_PREMIUM_AFTER_TAX_KEY}`
    expect(templateReferenceSignature(text, { policy_summary: { total: 1 } })).not.toBe(
      templateReferenceSignature(text, { policy_summary: { total: 2 } }),
    )
  })
})
