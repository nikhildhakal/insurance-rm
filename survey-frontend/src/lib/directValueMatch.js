const normalizeText = (value) =>
  String(value ?? '')
    .trim()
    .toLowerCase()
    .replace(/[\s_-]+/g, '')

// "10,00,000", "1,000,000" and "5.0" read as numbers; "Class 1" does not.
const toNumber = (value) => {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null
  const text = String(value ?? '').replace(/[,\s]/g, '')
  return /^[+-]?(?:\d+\.?\d*|\.\d+)$/.test(text) ? Number(text) : null
}

const isBlank = (value) => String(value ?? '').trim() === ''

// Finds the Direct Value row for a field value. Numbers compare as numbers, text
// compares loosely, and a row with a blank Value is the default for anything else.
export function matchDirectValueRow(rows, input) {
  const list = Array.isArray(rows) ? rows : []
  const inputNumber = toNumber(input)
  const inputText = normalizeText(input)
  const exact = list.find((row) => {
    if (isBlank(row?.value)) return false
    const rowNumber = toNumber(row.value)
    if (inputNumber !== null && rowNumber !== null) return inputNumber === rowNumber
    return normalizeText(row.value) === inputText
  })
  return exact ?? list.find((row) => isBlank(row?.value))
}
