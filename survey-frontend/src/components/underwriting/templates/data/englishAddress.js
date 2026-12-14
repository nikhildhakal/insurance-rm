import { toEnglishDigits } from '@/lib/nepaliNumbers'

const parseAddressObject = (value) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) return value
  if (typeof value !== 'string' || !value.trim().startsWith('{')) return null
  try {
    const parsed = JSON.parse(value.trim())
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
  } catch {
    return null
  }
}

const englishLookup = (rows, id) => {
  const key = String(id ?? '').trim()
  if (!key || !Array.isArray(rows)) return ''
  const item = rows.find((row) => String(row?.id ?? row?.value ?? '') === key)
  return item?.name || item?.label || ''
}

const nepaliLookup = (rows, id) => {
  const key = String(id ?? '').trim()
  if (!key || !Array.isArray(rows)) return ''
  const item = rows.find((row) => String(row?.id ?? row?.value ?? '') === key)
  return item?.nepali_name || item?.label_np || ''
}

// Order per part: explicit English field, English name by id, then the Nepali value as the last fallback.
const englishAddressPart = (english, rows, id, nepali) => {
  for (const value of english) if (value) return value
  return englishLookup(rows, id) || nepali.find(Boolean) || nepaliLookup(rows, id)
}

export const formatEnglishAddress = (value, { provinces, districts, municipalities } = {}) => {
  const address = parseAddressObject(value)
  if (!address) return toEnglishDigits(value ?? '')

  const province = englishAddressPart(
    [address.province, address.province_name],
    provinces,
    address.province_id,
    [address.province_np, address.province_name_np],
  )
  const district = englishAddressPart(
    [address.district, address.district_name],
    districts,
    address.district_id,
    [address.district_np, address.district_name_np],
  )
  const municipality = englishAddressPart(
    [address.municipality, address.local_level, address.local_level_name],
    municipalities,
    address.local_level_id,
    [address.municipality_np, address.local_level_name_np],
  )

  return toEnglishDigits(
    [
      address.house_no && `House No. ${address.house_no}`,
      address.tole,
      address.ward_no && `Ward No. ${address.ward_no}`,
      municipality,
      district,
      province,
    ]
      .map((part) => String(part ?? '').trim())
      .filter(Boolean)
      .join(', '),
  )
}
