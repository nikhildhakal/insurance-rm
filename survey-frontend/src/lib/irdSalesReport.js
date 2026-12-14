import NepaliDateModule from 'nepali-date-converter'

// Under Node the CommonJS default export arrives wrapped; under Vite it is the class itself.
const NepaliDate = typeof NepaliDateModule === 'function' ? NepaliDateModule : NepaliDateModule.default

const AMOUNT_KEYS = new Set(['amount', 'discount', 'taxable_amount', 'tax_amount', 'total_amount', 'vat_refund_amount'])
const BOOLEAN_KEYS = new Set(['sync_with_ird', 'is_bill_printed', 'is_bill_active', 'is_realtime'])

const yesNo = value => (value ? 'Yes' : 'No')

/** Report columns in IRD order. Amount columns export as numbers; flags export as Yes/No. */
export const IRD_COLUMNS = [
  ['fiscal_year', 'Fiscal Year'], ['bill_type', 'Bill_Type'], ['bill_no', 'Bill_no'], ['ref_bill_no', 'Ref_Bill_No'],
  ['customer_name', 'Customer_name'], ['customer_pan', 'Customer_Pan'], ['bill_date', 'Bill_Date'], ['nep_bill_date', 'Nep_Bill_Date'],
  ['amount', 'Amount'], ['discount', 'Discount'], ['taxable_amount', 'Taxable_Amount'], ['tax_amount', 'Tax_Amount'],
  ['total_amount', 'Total_Amount'], ['sync_with_ird', 'Sync with IRD'], ['is_bill_printed', 'IS_Bill_Printed'],
  ['is_bill_active', 'Is_bill_Active'], ['printed_time', 'Printed_Time'], ['entered_by', 'Entered_By'], ['printed_by', 'Printed_by'],
  ['is_realtime', 'Is_realtime'], ['payment_method', 'Payment_Method'], ['vat_refund_amount', 'VAT_Refund_Amount'],
  ['transaction_id', 'Transaction_Id'], ['reason_for_return', 'Reason_for_Return'], ['branch', 'BRANCH'],
].map(([key, label]) => ({
  key,
  label,
  sortable: false,
  ...(BOOLEAN_KEYS.has(key) ? { exportValue: row => yesNo(row[key]) } : {}),
}))

export const AMOUNT_COLUMN_KEYS = [...AMOUNT_KEYS]

export const isAmountColumn = column => AMOUNT_KEYS.has(column?.key)

const money = value => new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value) || 0)

export function displayValue(key, value) {
  if (BOOLEAN_KEYS.has(key)) return yesNo(value)
  if (value === null || value === undefined) return ''
  if (AMOUNT_KEYS.has(key)) return money(value)
  return String(value)
}

/** Sum of each amount column, keyed like a row. */
export function amountTotals(rows) {
  return Object.fromEntries(AMOUNT_COLUMN_KEYS.map(key => [key, rows.reduce((sum, row) => sum + (Number(row[key]) || 0), 0)]))
}

export const NEPALI_MONTHS = ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra']

const isoDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`

/**
 * AD date range of a BS month inside a fiscal year such as '083-084' or '2083/84'.
 * The fiscal year runs Shrawan to Ashadh: Shrawan-Chaitra fall in its first BS year, Baisakh-Ashadh in the second.
 */
export function bsMonthRange(fiscalYear, month) {
  const index = NEPALI_MONTHS.indexOf(month)
  const match = String(fiscalYear || '').match(/^\s*(\d{2,4})/)
  if (index < 0 || !match) return null
  const firstYear = match[1].length === 4 ? Number(match[1]) : 2000 + Number(match[1])
  const year = index >= 3 ? firstYear : firstYear + 1

  const to = new NepaliDate(year, index + 1, 1).toJsDate() // month 12 rolls over to Baisakh of the next year
  to.setDate(to.getDate() - 1)

  return { from: isoDate(new NepaliDate(year, index, 1).toJsDate()), to: isoDate(to) }
}
