// One formatter per policy field type: turns a saved field value into display text.
// Used by the warranty templates (@field references) and by every schedule that prints a field.
// Language 'ne' or 'en' picks the names and labels; lookups name address parts (see addressText.js).
import { formatAddressParts, isAddressValue } from '@/lib/addressText'
import { buildVehicleDisplay, normalizeVehicleRegistration } from '@/lib/vehicleRegistration'
import { formatScheduleDate } from '@/lib/dateFormats'

const isBlank = (value) => value === null || value === undefined || String(value).trim() === ''

// Saved as JSON text in some places; read back as objects.
function parseJsonValue(value) {
  if (typeof value !== 'string' || !/^\s*[{[]/.test(value)) return value
  try {
    return JSON.parse(value)
  } catch {
    return value
  }
}

// A dropdown / radio value prints its option's label when the field lists options.
function optionLabel(options, value) {
  const option = (options || []).find((item) =>
    item && typeof item === 'object' ? String(item.value) === String(value) : String(item) === String(value),
  )
  if (option === undefined) return String(value)
  return String(typeof option === 'object' ? (option.label ?? option.value) : option)
}

// Registration values carry plate or status keys even when the field's control is not known.
const looksLikeVehicle = (value) =>
  Boolean(value) && typeof value === 'object' && ('plate_type' in value || 'registration_status' in value)

// Address parts in the policy's address field, named from the lookups.
const formatAddress = (value, { lookups, language }) => formatAddressParts(value, lookups, language)

// Vehicle registration: the same display the registration step shows.
const formatVehicle = (value) => {
  const registration = normalizeVehicleRegistration(value)
  return registration.display || buildVehicleDisplay(registration)
}

// Technician: name, contact number and code, as saved.
const formatTechnician = (value) => {
  const parts = [value.technician_name ?? value.name, value.contact_no ?? value.technician_contact_no ?? value.phone, value.code ?? value.technician_code]
  return parts.map((part) => String(part ?? '').trim()).filter(Boolean).join(', ')
}

// Currency and exchange rate: "USD 133.50" (the rate as saved).
const formatCurrencyExchange = (value) => {
  const code = value.currency_code ?? value.currency?.code ?? ''
  const rate = value.exchange_rate ?? value.rate ?? ''
  return [code, isBlank(rate) ? '' : String(rate)].map((part) => String(part).trim()).filter(Boolean).join(' ')
}

// Property rates: risk nature and rate names when the value carries them.
const formatPropertyRates = (value) =>
  [value.risk_nature_name ?? value.risk_nature, value.property_rate_name ?? value.property_rate]
    .map((part) => String(part ?? '').trim())
    .filter(Boolean)
    .join(' / ')

/**
 * @param {string} control the field's control type (e.g. 'address', 'technician')
 * @param {*} rawValue the saved value
 * @param {{ language?: 'ne'|'en', lookups?: object, options?: Array }} settings
 *   options: the field's dropdown / radio options, so a saved value prints its label
 * @returns {string} display text; '' for a blank value
 */
export function formatFieldValue(control, rawValue, { language = 'ne', lookups = {}, options = [] } = {}) {
  const value = parseJsonValue(rawValue)
  if (isBlank(value)) return ''

  if (isAddressValue(value)) return formatAddress(value, { lookups, language })
  // An address saved as plain text prints as it is.
  if (control === 'address' && typeof value === 'string') return value.trim()
  if (control === 'vehicle_registration' || looksLikeVehicle(value)) return formatVehicle(value)
  // Dates use the date format set in the company settings, AD or BS.
  if (control === 'date') return formatScheduleDate(value, 'ad')
  if (control === 'nepaliDate') return formatScheduleDate(value, 'bs')
  if (control === 'technician' && typeof value === 'object') return formatTechnician(value)
  if (control === 'currency_exchange' && typeof value === 'object') return formatCurrencyExchange(value)
  if (control === 'property_rates' && typeof value === 'object') return formatPropertyRates(value)

  if (Array.isArray(value)) {
    // Rows of a table are not printed as text.
    if (value.some((item) => item && typeof item === 'object')) return ''
    return value.map((item) => (options.length ? optionLabel(options, item) : formatFieldValue(null, item, { language, lookups }))).filter(Boolean).join(', ')
  }
  if (typeof value === 'boolean') {
    if (language === 'en') return value ? 'Yes' : 'No'
    return value ? 'हो' : 'होइन'
  }
  if (typeof value === 'object') return String(value.display ?? value.label ?? value.name ?? '')
  if (options.length) return optionLabel(options, value)
  // Digits stay as saved; each schedule converts them for its own language.
  return String(value)
}
