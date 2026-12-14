import NepaliDateModule from 'nepali-date-converter'

// Under Node the CommonJS default export arrives wrapped; under Vite it is the class itself.
const NepaliDate = typeof NepaliDateModule === 'function' ? NepaliDateModule : NepaliDateModule.default

export const SALES_BOOK_GROUPS = [{ key: 'taxable', label: 'कर योग्य बिक्री', span: 2 }, { key: 'export', label: 'निकासी', span: 4 }]
const GROUP_LABELS = Object.fromEntries(SALES_BOOK_GROUPS.map(group => [group.key, group.label]))

export const AMOUNT_KEYS = ['total_sales', 'exempt_sales', 'taxable_value', 'tax', 'export_value']

/** Sales book (बिक्री खाता) columns in the VAT Rule 23(1)(ja) order. */
export const SALES_BOOK_COLUMNS = [
  ['sn', 'क्र.सं.'],
  ['date', 'मिति'],
  ['invoice_no', 'बीजक नम्बर'],
  ['buyer_name', 'खरिदकर्ताको नाम'],
  ['buyer_pan', 'खरिदकर्ताको स्थायी लेखा नम्बर'],
  ['total_sales', 'जम्मा बिक्री / निकासी (रु)'],
  ['exempt_sales', 'स्थानीय कर छुटको बिक्री मूल्य (रु)'],
  ['taxable_value', 'मूल्य (रु)', 'taxable'],
  ['tax', 'कर (रु)', 'taxable'],
  ['export_value', 'निकासी गरेको वस्तु वा सेवाको मूल्य (रु)', 'export'],
  ['export_country', 'निकासी गरेको देश', 'export'],
  ['export_declaration_no', 'निकासी प्रज्ञापनपत्र नम्बर', 'export'],
  ['export_declaration_date', 'निकासी प्रज्ञापनपत्र मिति', 'export'],
].map(([key, label, group]) => ({
  key,
  label,
  ...(group ? { group } : {}),
  exportLabel: group ? `${GROUP_LABELS[group]} - ${label}` : label,
}))

export const isAmountKey = key => AMOUNT_KEYS.includes(key)

const money = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

export function formatAmount(value) {
  if (value === null || value === undefined || value === '') return ''
  return money.format(Number(value) || 0)
}

/** Default when the page passes no format; the page passes the Company Settings `nepali_date_format`. */
export const DEFAULT_BS_FORMAT = 'YYYY/MM/DD'

const applyFormat = (format, year, month, day) =>
  format.replace('YYYY', String(year)).replace('MM', String(month).padStart(2, '0')).replace('DD', String(day).padStart(2, '0'))

/** 'YYYY-MM-DD' (AD) → { year, month, day } (BS), or null when empty or invalid. */
function toBs(isoDate) {
  const match = String(isoDate || '').match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (!match) return null
  try {
    const date = new NepaliDate(new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])))
    return { year: date.getYear(), month: date.getMonth() + 1, day: date.getDate() }
  } catch {
    return null
  }
}

/** 'YYYY-MM-DD' (AD) → BS date in `format`; '' when empty or invalid. */
export function bsDate(isoDate, format = DEFAULT_BS_FORMAT) {
  const bs = toBs(isoDate)
  return bs ? applyFormat(format, bs.year, bs.month, bs.day) : ''
}

/** The API's row मिति ('DD/MM/YYYY' BS) in `format`; anything else is shown as it came. */
export function rowBsDate(value, format = DEFAULT_BS_FORMAT) {
  const match = String(value ?? '').match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/)
  return match ? applyFormat(format, match[3], match[2], match[1]) : String(value ?? '')
}

/**
 * The साल / महिना / कर अवधि values of the sales book heading, dates in `format`. The year is the BS year of the
 * period's start, so Baisakh-Ashadh of fiscal year '083-084' show 2084; without dates it is the fiscal year's first year.
 */
export function periodHeader(fiscalYear, month, from, to, format = DEFAULT_BS_FORMAT) {
  const start = toBs(from)
  const match = String(fiscalYear || '').match(/^\s*(\d{2,4})/)
  const fiscalFirstYear = match ? String(match[1].length === 4 ? Number(match[1]) : 2000 + Number(match[1])) : ''

  return { year: start ? String(start.year) : fiscalFirstYear, month: month || '', from: bsDate(from, format), to: bsDate(to, format) }
}

/**
 * Print-only rules, added to <head> just for the sales book's own print so they never reach other pages' prints.
 * The `body > div` selectors outrank other pages' rules that hide every body child but their own print target.
 */
export const SALES_BOOK_PRINT_CSS = `@media print {
  @page { size: A4 landscape; margin: 8mm; }
  body > *:not(.sales-book-print-target) { display: none !important; }
  body > div.sales-book-print-target { display: block !important; position: static !important; min-width: 0 !important; width: 100% !important; font-size: 9px !important; }
  body > div.sales-book-print-target, body > div.sales-book-print-target * { visibility: visible !important; }
  .sales-book-print-target th, .sales-book-print-target td { border-color: #000 !important; background: none !important; }
  .sales-book-print-target thead { display: table-header-group; }
  .sales-book-print-target tr { break-inside: avoid; }
}`

/** Prints a copy of the sales book sheet; the copy and the print rules are removed after printing. */
export function printSheet(sheet, doc = document, win = window) {
  const target = sheet?.cloneNode(true)
  if (!target) return
  const style = doc.createElement('style')
  style.textContent = SALES_BOOK_PRINT_CSS
  target.classList.add('sales-book-print-target')
  doc.head.appendChild(style)
  doc.body.appendChild(target)
  win.addEventListener('afterprint', () => {
    target.remove()
    style.remove()
  }, { once: true })
  win.print()
}
