export function formatNepaliNumber(value) {
  const numeric = Number(String(value ?? '').replace(/,/g, ''))
  if (!Number.isFinite(numeric)) return String(value ?? '')
  return numeric.toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

export const formatNepaliNumberForDisplay = (value, options = {}) => {
  if (value === '' || value === null || value === undefined) return ''

  const text = String(value).replace(/,/g, '')
  if (options.integer) {
    const numeric = Number(text)
    return Number.isFinite(numeric) ? Math.round(numeric).toLocaleString('en-IN') : text
  }

  const match = text.match(/^(-?)(\d*)(\.?\d*)$/)
  if (!match) return text

  const [, sign, integer, decimal] = match
  if (!integer) return sign + (decimal ? `0${decimal}` : '')

  const grouped = integer.length > 3
    ? `${integer.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',')},${integer.slice(-3)}`
    : integer

  return `${sign}${grouped}${decimal}`
}

// Pads an amount to two decimals as a string, so large values stay exact.
export function padDecimals(value) {
  const text = String(value ?? '')
  const match = text.match(/^(\d+)(?:\.(\d{0,2}))?$/)
  return match ? `${match[1]}.${(match[2] || '').padEnd(2, '0')}` : text
}
