import { describe, expect, it } from 'vitest'
import { formatEnglishAddress } from '@/components/underwriting/templates/data/englishAddress'

describe('formatEnglishAddress', () => {
  const lookups = {
    provinces: [{ value: 3, label: 'Bagmati Province', label_np: 'बागमती प्रदेश' }],
    districts: [{ id: 28, name: 'Kathmandu', nepali_name: 'काठमाडौं' }],
    municipalities: [{ id: 9, name: 'Kathmandu Metropolitan City', nepali_name: 'काठमाडौं महानगरपालिका' }],
  }

  it('prefers English names over _np fields when both exist', () => {
    const text = formatEnglishAddress(
      {
        house_no: '१२',
        tole: 'Thamel',
        ward_no: '२',
        province_id: 3,
        province_np: 'बागमती प्रदेश',
        district_id: 28,
        district_np: 'काठमाडौं',
        local_level_id: 9,
        municipality_np: 'काठमाडौं महानगरपालिका',
      },
      lookups,
    )
    expect(text).toBe(
      'House No. 12, Thamel, Ward No. 2, Kathmandu Metropolitan City, Kathmandu, Bagmati Province',
    )
  })

  it('uses an explicit English field before the id lookup', () => {
    const text = formatEnglishAddress({ district: 'Lalitpur', district_id: 28, district_np: 'ललितपुर' }, lookups)
    expect(text).toBe('Lalitpur')
  })

  it('falls back to the Nepali name when only that exists', () => {
    const text = formatEnglishAddress({ district_np: 'काठमाडौं', municipality_np: 'कीर्तिपुर' })
    expect(text).toBe('कीर्तिपुर, काठमाडौं')
  })

  it('returns an empty string for empty input and passes plain text through with Latin digits', () => {
    expect(formatEnglishAddress('')).toBe('')
    expect(formatEnglishAddress(undefined)).toBe('')
    expect(formatEnglishAddress('Kathmandu-१०')).toBe('Kathmandu-10')
  })
})
