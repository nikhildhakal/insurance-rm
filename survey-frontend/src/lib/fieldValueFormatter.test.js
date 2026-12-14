import { describe, expect, it } from 'vitest'
import { formatFieldValue } from './fieldValueFormatter'

const lookups = {
  provinces: [{ value: 3, label: 'Bagmati Province', label_np: 'बागमती प्रदेश' }],
  districts: [{ id: 10, name: 'Kathmandu', nepali_name: 'काठमाडौं' }],
  municipalities: [{ id: 100, name: 'Kathmandu', nepali_name: 'काठमाडौं', type: 'Metropolitan City', type_np: 'महानगरपालिका' }],
}
const address = { province_id: 3, district_id: 10, local_level_id: 100, ward_no: '5', tole: 'Thamel', house_no: '12' }

describe('formatFieldValue', () => {
  it('builds an address from its parts in the chosen language', () => {
    expect(formatFieldValue('address', address, { language: 'en', lookups }))
      .toBe('House No. 12, Thamel, Ward No. 5, Kathmandu Metropolitan City, Kathmandu, Bagmati Province')
    expect(formatFieldValue('address', JSON.stringify(address), { language: 'ne', lookups }))
      .toBe('घर नं. 12, Thamel, वडा नं. 5, काठमाडौं महानगरपालिका, काठमाडौं, बागमती प्रदेश')
  })

  it('prints nothing for blank values', () => {
    expect(formatFieldValue('input:text', null)).toBe('')
    expect(formatFieldValue('address', '')).toBe('')
  })

  it('prints technician and currency exchange parts as saved', () => {
    expect(formatFieldValue('technician', { technician_name: 'Ram', contact_no: '9800000000', code: 'T1' })).toBe('Ram, 9800000000, T1')
    expect(formatFieldValue('currency_exchange', { currency_code: 'USD', exchange_rate: '133.5' }, { language: 'en' })).toBe('USD 133.5')
  })

  it('prints booleans and lists as text', () => {
    expect(formatFieldValue('checkbox', true, { language: 'en' })).toBe('Yes')
    expect(formatFieldValue('checkbox', ['A', 'B'], { language: 'en' })).toBe('A, B')
  })

  it('does not print table rows as text', () => {
    expect(formatFieldValue('table', [{ a: 1 }])).toBe('')
  })
})
