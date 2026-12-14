import test from 'node:test'
import assert from 'node:assert/strict'
import { VOUCHER_FORMS, voucherForm, voucherFormPath, voucherLinePayload, voucherLineConfig, voucherTabLabel, voucherTypeError } from './voucherForms.js'

test('three forms in menu order', () => {
  assert.deepEqual(Object.keys(VOUCHER_FORMS), ['journal-voucher', 'payment-voucher', 'bank-receipt-voucher'])
})

test('bankColumns is false for journal', () => {
  assert.equal(voucherForm('journal-voucher').bankColumns, false)
})

test('bankColumns is true for payment and bank receipt', () => {
  assert.equal(voucherForm('payment-voucher').bankColumns, true)
  assert.equal(voucherForm('bank-receipt-voucher').bankColumns, true)
})

test('each form has its own path and label', () => {
  assert.deepEqual(voucherForm('payment-voucher'), {
    slug: 'payment-voucher', path: '/accounting/vouchers/payment', label: 'Payment Voucher', bankColumns: true,
  })
  assert.equal(voucherFormPath('bank-receipt-voucher'), '/accounting/vouchers/bank-receipt')
})

test('voucherFormPath falls back to journal for other slugs', () => {
  for (const slug of ['premium-voucher', undefined, '']) {
    assert.equal(voucherFormPath(slug), '/accounting/vouchers/journal')
  }
  assert.equal(voucherForm('receipt-voucher').slug, 'journal-voucher')
})

const row = {
  chart_of_account_id: '7', general_ledger: ' Rent ', description: '  June office rent ', cheque_number: ' CHQ-9 ',
  debit_amount: '1200.456', credit_amount: '',
}

test('voucherLinePayload trims text and rounds amounts', () => {
  assert.deepEqual(voucherLinePayload(row, true), {
    chart_of_account_id: 7, general_ledger: 'Rent', description: 'June office rent', cheque_number: 'CHQ-9',
    debit_amount: 1200.46, credit_amount: null,
  })
})

test('voucherLinePayload drops the cheque number on journal vouchers', () => {
  assert.equal(voucherLinePayload(row, false).cheque_number, null)
  assert.equal(voucherLinePayload(row, false).description, 'June office rent')
})

test('voucherLinePayload sends blank text as null', () => {
  const line = voucherLinePayload({ ...row, general_ledger: '  ', description: '', cheque_number: undefined }, true)
  assert.deepEqual([line.general_ledger, line.description, line.cheque_number], [null, null, null])
})

test('voucherLineConfig keeps cheque columns for a payment voucher opened in the journal form', () => {
  assert.equal(voucherLineConfig('journal-voucher', 'payment-voucher').bankColumns, true)
  assert.equal(voucherLineConfig('journal-voucher', 'bank-receipt-voucher').bankColumns, true)
})

test('voucherLineConfig uses the route form for new vouchers and auto or legacy types', () => {
  assert.equal(voucherLineConfig('payment-voucher', undefined).bankColumns, true)
  assert.equal(voucherLineConfig('journal-voucher', 'premium-voucher').bankColumns, false)
  assert.equal(voucherLineConfig('payment-voucher', 'journal-voucher').bankColumns, false)
})

test('voucherTabLabel names a voucher of another type opened in this form', () => {
  assert.equal(voucherTabLabel('journal-voucher', { slug: 'receipt-voucher', name: 'Receipt Voucher' }), 'Receipt Voucher')
})

test('voucherTabLabel keeps the form label for new and same-type vouchers', () => {
  assert.equal(voucherTabLabel('payment-voucher', null), 'Payment Voucher')
  assert.equal(voucherTabLabel('payment-voucher', { slug: 'payment-voucher', name: 'Payment Voucher' }), 'Payment Voucher')
})

test('voucherTypeError reports a missing type only after lookups loaded', () => {
  assert.equal(voucherTypeError('bank-receipt-voucher', { loaded: true, found: false }), 'Bank Receipt Voucher type is not set up.')
  assert.equal(voucherTypeError('bank-receipt-voucher', { loaded: false, found: false }), '')
  assert.equal(voucherTypeError('bank-receipt-voucher', { loaded: true, found: true }), '')
})
