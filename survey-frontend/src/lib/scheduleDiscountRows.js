import { numericValue, toEnglishDigits } from '@/lib/nepaliNumbers'

// Schedule premium tables hide rows that add nothing, like the motor premium sheet (Schedule 6):
// a row whose amount is 0 is noise, and so is a subtotal right after it that only repeats the
// amount above. A discount row with no amount at all counts as 0.

const AFTER_DISCOUNT_LABEL = /premium\s*after\s*discount|छुट\s*(?:पछि|पश्चात)/i
const DISCOUNT_LABEL = /छुट|discount/i
const PLAIN_SUBTOTAL_LABEL = /^\s*(?:जम्मा|उप\s*-?\s*जम्मा|sub\s*-?\s*total|total)\s*:?\s*$/i

export const isZeroScheduleAmount = (value) => numericValue(value ?? '') === 0

const amountNumber = (value) => {
  const text = toEnglishDigits(value ?? '').replace(/[,()]/g, '').trim()
  if (text === '') return null
  const number = Number(text)
  return Number.isFinite(number) ? number : null
}

const isDiscountLabel = (label) =>
  DISCOUNT_LABEL.test(String(label ?? '')) && !AFTER_DISCOUNT_LABEL.test(String(label ?? ''))

const isSubtotalLabel = (label) =>
  PLAIN_SUBTOTAL_LABEL.test(String(label ?? '')) ||
  AFTER_DISCOUNT_LABEL.test(String(label ?? '')) ||
  /sub\s*-?\s*total|उप\s*-?\s*जम्मा/i.test(String(label ?? ''))

/**
 * Drops zero-amount rows, and a subtotal right after one that repeats the last amount shown
 * (or has no amount). The last row, the total, always stays. Group rows (no amount, not a
 * discount) are kept. Rows are matched by label, so it works for Nepali and English schedules.
 */
export function withoutZeroAmountRows(
  rows,
  {
    labelOf = (row) => row?.label,
    amountOf = (row) => row?.amount,
    isSubtotal = (row) => Boolean(row?.total),
  } = {},
) {
  if (!Array.isArray(rows)) return rows
  const result = []
  let lastShownAmount = null
  let afterZero = false
  rows.forEach((row, index) => {
    const isLast = index === rows.length - 1
    const label = labelOf(row)
    const amount = amountNumber(amountOf(row))
    const zero = amount === 0 || (amount === null && isDiscountLabel(label))
    if (zero && !isLast) {
      afterZero = true
      return
    }
    if (
      afterZero &&
      !isLast &&
      (isSubtotal(row) || isSubtotalLabel(label)) &&
      (amount === null || amount === lastShownAmount)
    ) {
      afterZero = false
      return
    }
    afterZero = false
    if (amount !== null) lastShownAmount = amount
    result.push(row)
  })
  return result
}
