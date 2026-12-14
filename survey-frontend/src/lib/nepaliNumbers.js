const nepaliDigits = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९']
const englishDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9']

const nepaliToEnglishDigitMap = Object.fromEntries(
  nepaliDigits.map((digit, index) => [digit, englishDigits[index]]),
)

export const toNepaliDigits = (value) =>
  String(value ?? '').replace(/\d/g, (digit) => nepaliDigits[Number(digit)])

export const toEnglishDigits = (value) =>
  String(value ?? '').replace(/[०-९]/g, (digit) => nepaliToEnglishDigitMap[digit])

export const numericValue = (value) => {
  const number = Number(toEnglishDigits(value).replace(/,/g, '').replace(/[^\d.-]/g, ''))
  return Number.isFinite(number) ? number : 0
}

export const formatNepaliAmount = (value, options = {}) => {
  if (value === '' || value === null || value === undefined) return ''

  const maximumFractionDigits = options.maximumFractionDigits ?? 2
  const minimumFractionDigits = options.minimumFractionDigits ?? Math.min(2, maximumFractionDigits)

  const formatted = numericValue(value).toLocaleString('en-IN', {
    ...options,
    minimumFractionDigits,
    maximumFractionDigits,
  })

  return toNepaliDigits(formatted)
}
