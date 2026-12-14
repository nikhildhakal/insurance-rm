import test from 'node:test'
import assert from 'node:assert/strict'
import NepaliDateModule from 'nepali-date-converter'
import { IRD_COLUMNS, NEPALI_MONTHS, bsMonthRange, displayValue, isAmountColumn } from './irdSalesReport.js'

const NepaliDate = typeof NepaliDateModule === 'function' ? NepaliDateModule : NepaliDateModule.default
const ad = (y, m, d) => {
  const date = new NepaliDate(y, m, d).toJsDate()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

test('IRD_COLUMNS lists the 25 report headers in order', () => {
  assert.deepEqual(IRD_COLUMNS.map(column => column.label), [
    'Fiscal Year', 'Bill_Type', 'Bill_no', 'Ref_Bill_No', 'Customer_name', 'Customer_Pan', 'Bill_Date', 'Nep_Bill_Date',
    'Amount', 'Discount', 'Taxable_Amount', 'Tax_Amount', 'Total_Amount', 'Sync with IRD', 'IS_Bill_Printed',
    'Is_bill_Active', 'Printed_Time', 'Entered_By', 'Printed_by', 'Is_realtime', 'Payment_Method',
    'VAT_Refund_Amount', 'Transaction_Id', 'Reason_for_Return', 'BRANCH',
  ])
})

test('displayValue shows booleans as Yes/No, amounts to 2 places and nulls blank', () => {
  assert.equal(displayValue('sync_with_ird', false), 'No')
  assert.equal(displayValue('is_bill_active', true), 'Yes')
  assert.equal(displayValue('tax_amount', 130), '130.00')
  assert.equal(displayValue('total_amount', -1130.5), '-1,130.50')
  assert.equal(displayValue('customer_pan', null), '')
  assert.equal(displayValue('bill_no', 'TI-1'), 'TI-1')
})

test('Excel export writes amounts as numbers and booleans as Yes/No', () => {
  const amount = IRD_COLUMNS.find(column => column.key === 'tax_amount')
  const flag = IRD_COLUMNS.find(column => column.key === 'is_bill_printed')
  assert.equal(isAmountColumn(amount), true)
  assert.equal(isAmountColumn(flag), false)
  assert.equal(flag.exportValue({ is_bill_printed: true }), 'Yes')
  assert.equal(amount.exportValue, undefined)
})

test('bsMonthRange puts Shrawan-Chaitra in the first BS year of the fiscal year', () => {
  assert.deepEqual(bsMonthRange('083-084', 'Shrawan'), { from: ad(2083, 3, 1), to: dayBefore(ad(2083, 4, 1)) })
  assert.deepEqual(bsMonthRange('083-084', 'Chaitra'), { from: ad(2083, 11, 1), to: dayBefore(ad(2084, 0, 1)) })
})

test('bsMonthRange puts Baisakh-Ashadh in the second BS year of the fiscal year', () => {
  assert.deepEqual(bsMonthRange('083-084', 'Baisakh'), { from: ad(2084, 0, 1), to: dayBefore(ad(2084, 1, 1)) })
  assert.deepEqual(bsMonthRange('2083/84', 'Ashadh'), { from: ad(2084, 2, 1), to: dayBefore(ad(2084, 3, 1)) })
})

test('bsMonthRange returns null for an unknown month or fiscal year', () => {
  assert.equal(bsMonthRange('083-084', 'Foo'), null)
  assert.equal(bsMonthRange('', 'Baisakh'), null)
  assert.equal(NEPALI_MONTHS.length, 12)
})

function dayBefore(iso) {
  const date = new Date(`${iso}T00:00:00`)
  date.setDate(date.getDate() - 1)
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}
