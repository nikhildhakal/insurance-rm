// Address fields are saved as JSON parts (province_id, district_id, local_level_id, ward_no, tole,
// house_no). This turns them into one line of text, the way the agriculture schedules print them:
// names come from the lookup lists (provinces, districts, municipalities) by id.

const isBlank = (value) => value === null || value === undefined || String(value).trim() === ''

const ADDRESS_KEYS = ['province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'house_no']


// Parts saved as a JSON object or as JSON text.
export function parseAddressValue(value) {
  if (value && typeof value === 'object' && !Array.isArray(value)) return value
  if (typeof value !== 'string' || !value.trim().startsWith('{')) return null
  try {
    const parsed = JSON.parse(value.trim())
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
  } catch {
    return null
  }
}

export const isAddressValue = (value) => {
  const parsed = parseAddressValue(value)
  return Boolean(parsed) && ADDRESS_KEYS.some((key) => key in parsed)
}

const byId = (rows, id) => {
  const key = String(id ?? '').trim()
  if (!key || !Array.isArray(rows)) return null
  return rows.find((row) => String(row?.id ?? row?.value ?? '') === key) ?? null
}

// First non-blank value of the keys, in order.
const firstOf = (address, keys) => keys.map((key) => address[key]).find((value) => !isBlank(value)) ?? ''

/**
 * Each part of an address as its display name: province, district, municipality (with its type).
 * Names saved on the address win; otherwise the name is looked up by id in the lookups.
 * @param {object|string} value address parts
 * @param {{ provinces?: Array, districts?: Array, municipalities?: Array }} lookups
 *   provinces: { value, label, label_np }; districts: { id, name, nepali_name };
 *   municipalities: { id, name, nepali_name, type, type_np }
 * @param {'ne'|'en'} language Nepali or English; Nepali falls back to English
 * @returns {{ province: string, district: string, municipality: string }}
 */
export function addressPartNames(value, { provinces = [], districts = [], municipalities = [] } = {}, language = 'ne') {
  const address = parseAddressValue(value)
  if (!address) return { province: '', district: '', municipality: '' }
  const en = language === 'en'
  // English: saved English name, then the lookup's. Nepali: saved Nepali name, then the lookup's Nepali
  // name, and only then an English name (the address step saves English names on the address).
  const named = (npKeys, enKeys, row, npName, enName) => {
    const english = firstOf(address, enKeys) || (row ? row[enName] ?? '' : '')
    if (en) return english
    return firstOf(address, npKeys) || (row ? row[npName] ?? '' : '') || english
  }

  const province = byId(provinces, address.province_id)
  const district = byId(districts, address.district_id)
  const municipality = byId(municipalities, address.local_level_id)

  const provinceName = named(['province_name_np'], ['province_name', 'province'], province, 'label_np', 'label')
  const districtName = named(['district_name_np'], ['district_name', 'district'], district, 'nepali_name', 'name')
  const municipalityName = named(
    ['local_level_name_np', 'municipality_np'], ['local_level_name', 'municipality', 'local_level'],
    municipality, 'nepali_name', 'name',
  )
  const municipalityType = named(
    ['local_level_type_np', 'municipality_type_np', 'type_np'], ['local_level_type', 'municipality_type', 'type'],
    municipality, 'type_np', 'type',
  )

  return {
    province: provinceName,
    district: districtName,
    municipality: [municipalityName, municipalityType].filter(Boolean).join(' '),
  }
}

/**
 * Address parts as one line: house no, tole, ward, municipality, district, province.
 * @param {object|string} value address parts
 * @param {object} lookups see addressPartNames
 * @param {'ne'|'en'} language Nepali or English labels and names
 */
export function formatAddressParts(value, lookups = {}, language = 'ne') {
  const address = parseAddressValue(value)
  if (!address) return ''
  const en = language === 'en'
  const names = addressPartNames(address, lookups, language)

  return [
    !isBlank(address.house_no) && (en ? `House No. ${address.house_no}` : `घर नं. ${address.house_no}`),
    // Nepali prints the Nepali tole when one was entered.
    (en ? !isBlank(address.tole) && String(address.tole).trim() : firstOf(address, ['tole_np', 'tole']).toString().trim()),
    !isBlank(address.ward_no) && (en ? `Ward No. ${address.ward_no}` : `वडा नं. ${address.ward_no}`),
    names.municipality,
    names.district,
    names.province,
  ]
    .filter(Boolean)
    .join(', ')
}
