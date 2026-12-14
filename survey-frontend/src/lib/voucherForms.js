// Create Voucher forms, keyed by transaction type slug, in menu order.
// bankColumns: the lines also take a cheque number (payment and bank receipt vouchers).
export const VOUCHER_FORMS = {
  'journal-voucher': { path: '/accounting/vouchers/journal', label: 'Journal Voucher', bankColumns: false },
  'payment-voucher': { path: '/accounting/vouchers/payment', label: 'Payment Voucher', bankColumns: true },
  'bank-receipt-voucher': { path: '/accounting/vouchers/bank-receipt', label: 'Bank Receipt Voucher', bankColumns: true },
}

const DEFAULT_SLUG = 'journal-voucher'

// Other types (auto-posted, legacy) open in the journal form, read-only.
export function voucherForm(slug) {
  const key = VOUCHER_FORMS[slug] ? slug : DEFAULT_SLUG
  return { slug: key, ...VOUCHER_FORMS[key] }
}

export function voucherFormPath(slug) {
  return voucherForm(slug).path
}

// Line layout for a voucher: its own type's form when it has one, so a payment or bank receipt
// voucher keeps its cheque numbers even when opened under another path; otherwise the route's form.
export function voucherLineConfig(formSlug, entrySlug) {
  return VOUCHER_FORMS[entrySlug] ? voucherForm(entrySlug) : voucherForm(formSlug)
}

const text = value => String(value ?? '').trim() || null

const amount = value => {
  const parsed = Number(value)
  return Number.isFinite(parsed) && parsed > 0 ? Math.round(parsed * 100) / 100 : null
}

// One voucher line for the API; only payment and bank receipt lines keep a cheque number.
export function voucherLinePayload(row, bankColumns) {
  return {
    chart_of_account_id: Number(row.chart_of_account_id),
    general_ledger: text(row.general_ledger),
    description: text(row.description),
    cheque_number: bankColumns ? text(row.cheque_number) : null,
    debit_amount: amount(row.debit_amount),
    credit_amount: amount(row.credit_amount),
  }
}

// Tab label: the form's own label, or the loaded voucher's type when it is another type
// (auto-posted and older vouchers open read-only in the journal form).
export function voucherTabLabel(formSlug, entryType) {
  const form = voucherForm(formSlug)
  return entryType?.name && entryType.slug !== form.slug ? entryType.name : form.label
}

// Inline error when this form's type is missing; a failed lookup load is reported separately.
export function voucherTypeError(formSlug, { loaded, found }) {
  return loaded && !found ? `${voucherForm(formSlug).label} type is not set up.` : ''
}
