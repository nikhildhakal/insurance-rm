<template>
  <article v-if="props.showInvoice" class="tax-invoice" :class="{ 'debit-note-mode': isDebitNote }">
    <div v-if="isDebitNote && props.watermarkText" class="debit-note-watermark" aria-hidden="true">{{ props.watermarkText }}</div>
    <header class="invoice-header">
      <section class="company-block">
        <div class="brand-row">
          <div class="logo-box">
            <img v-if="invoice.logoUrl" :src="invoice.logoUrl" alt="Company logo" />
            <div v-else class="logo-placeholder">
              <span>लोगो</span>
            </div>
          </div>
          <div class="company-copy">
            <h1>{{ invoice.companyName }}</h1>
            <p>{{ invoice.companyAddress }}</p>
            <p>फोन: {{ display(invoice.phone) }} फ्याक्स: {{ display(invoice.fax) }}</p>
            <p>इमेल:{{ invoice.email }} वेबसाइट:{{ invoice.website }}</p>
          </div>
        </div>
      </section>

      <section class="invoice-title-block">
        <p class="invoice-title">{{ props.titleText || (isDebitNote ? 'डेबिट नोट' : 'कर बिजक') }}</p>
        <p v-if="invoice.invoiceNumber" class="invoice-number">{{ invoiceNumberLabel }} <span>{{ invoice.invoiceNumber }}</span></p>
        <p v-if="props.copyLabel" class="invoice-copy-label">{{ props.copyLabel }}</p>
      </section>
    </header>

    <section class="pan-row">
      <div class="label-cell">बीमकको स्थायी लेखा</div>
      <DigitBoxes :value="display(invoice.insurerPan)" />
    </section>

    <section class="insured-address-row">
      <div class="label-cell">बीमितको नाम र ठेगाना</div>
      <div class="insured-address">{{ insuredLine }}</div>
    </section>

    <section class="meta-row">
      <div class="pan-inline">
        <span class="label-cell">बीमितको स्थायी लेखा नं</span>
        <DigitBoxes :value="display(invoice.insuredPan)" />
      </div>
      <div class="issued-meta">
        <p>
          <span>जारी मिति:</span>
          <strong>{{ showDate(invoice.issuedDate) }}</strong>
        </p>
        <p>
          <span>अभिकर्ता:</span><strong>{{ display(invoice.agentCode) }}</strong>
          <span class="hscode">एच. एस. कोड: <strong>{{ display(invoice.hscode) }}</strong></span>
        </p>
      </div>
    </section>

    <table class="invoice-body">
      <colgroup>
        <col class="invoice-body-particulars-col" />
        <col class="invoice-body-label-col" />
        <col class="invoice-body-value-col" />
      </colgroup>
      <thead>
        <tr>
          <th class="particulars-heading">विवरण</th>
          <th class="amount-heading" colspan="2">रकम रु</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="particulars">
            <div class="policy-grid">
              <div>
                <p v-if="isDebitNote"><span>{{ documentNoLabel }}</span><strong>{{ invoice.documentNo }}</strong></p>
                <template v-else>
                  <p><span>बीमालेख नं.:</span><strong class="policy-no-value">{{ toEnglishDigits(invoice.policyNo ?? '') }}</strong></p>
                  <p><span>सम्पुष्टि नं.:</span><strong>{{ toEnglishDigits(invoice.endorsementNo ?? '') }}</strong></p>
                </template>
                <p><span>बीमाङ्क:</span><strong>{{ formatAmount(invoice.sumInsured) }}</strong></p>
                <p><span>&nbsp;</span>&nbsp;</p>
                <div class="flex-wrap">
                  <div>
                    <span>अवधि: देखि</span><strong>{{ showDate(invoice.periodFrom) }}</strong>
                    <span class="mg-left-2">सम्म:</span><strong>{{ showDate(invoice.periodTo) }}</strong>
                  </div>
                </div>
              </div>
            </div>
          </td>

          <td colspan="2" class="amount-combined-cell">
            <div v-for="row in invoiceRowsV2" v-show="row.key !== 'premium-subtotal'" :key="row.key" class="amount-line" :class="{ strong: row.strong }">
              <span class="amount-line-label">{{ row.label }}</span>
              <span class="amount-line-value">{{ display(row.amount) }}</span>
            </div>
            <div class="amount-line amount-subtotal strong">
              <span class="amount-line-label">कर लाग्ने जम्मा दस्तूर</span>
              <span class="amount-line-value">{{ display(invoice.premiumSubtotal) }}</span>
            </div>
          </td>
        </tr>
      </tbody>
    </table>

    <section class="bottom-row">
      <div class="amount-words">
        <p class="amount-title">अक्षरेपी:</p>
        <p>{{ display(amountInWords) }}</p>
      </div>
      <table class="summary-table">
        <tbody>
          <tr>
            <td>{{ display('13') }} % मु.अ.कर</td>
            <td>{{ display(invoice.vatAmount) }}</td>
          </tr>
          <tr>
            <td>टिकट दस्तुर</td>
            <td>{{ display(invoice.stampDuty) }}</td>
          </tr>
          <tr class="strong">
            <td>कुल जम्मा</td>
            <td>{{ display(invoice.grandTotal) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <footer class="invoice-footer">
      <p>भुलचुक लिनेदिने</p>
      <div class="signature-block">
        <p>{{ display(invoice.footerText) }}</p>
        <div class="stamp-area">
          <img v-if="invoice.stampUrl" :src="invoice.stampUrl" alt="Stamp" />
          <span v-else>टिकट</span>
        </div>
        <img v-if="invoice.signatureUrl" class="signature-image" :src="invoice.signatureUrl" alt="Authorized signature" />
        <p>अधिकार प्राप्त दस्तखत</p>
      </div>
    </footer>
  </article>

  <article v-if="props.showReceipt" class="payment-receipt">
    <header class="receipt-header">
      <section class="receipt-company">
        <div class="brand-row">
          <div class="logo-box receipt-logo">
            <img v-if="invoice.logoUrl" :src="invoice.logoUrl" alt="टिकट" />
            <div v-else class="logo-placeholder">
              <span>DF</span>
            </div>
          </div>
          <div class="company-copy">
            <h1>{{ invoice.companyName }}</h1>
            <p>{{ invoice.companyAddress }}</p>
            <p>Phone: {{ display(invoice.phone) }} Fax: {{ display(invoice.fax) }}</p>
            <p>Email:{{ invoice.email }} Website:{{ invoice.website }}</p>
          </div>
        </div>
      </section>

      <section class="receipt-meta">
        <p><span>Date :</span><strong>{{ display(invoice.issuedDate) }}</strong></p>
        <p><span>Receipt No. :</span><strong>{{ invoice.receiptNo }}</strong></p>
        <p><span>Printed At :</span><strong>{{ display(invoice.printTime) }}</strong></p>
        <p><span>D.O./Agent :</span><strong>{{ display(invoice.agentCode) }}</strong></p>
      </section>
    </header>

    <h2 v-if="props.depositMode" style="text-align:center;font-weight:700;font-size:1.1em;margin:4px 0">Deposit Receipt</h2>
    <section class="receipt-insured-row">
      <span>Insured Name &amp; Address:</span>
      <div>
        <p v-for="(line, index) in invoice.insuredNameAddress" :key="`receipt-insured-${index}`">{{ display(line) }}</p>
      </div>
    </section>

    <section class="received-row">
      <p>Received with thanks a sum of Rupees <strong>{{ display(props.depositMode ? invoice.receivedAmount : invoice.grandTotal) }}</strong></p>
      <p v-if="paid(invoice.cashAmount)">by Cash: <strong>{{ display(invoice.cashAmount) }}</strong></p>
      <p v-if="paid(invoice.chequeAmount)">by Cheque : <strong>{{ display(invoice.chequeAmount) }}</strong></p>
    </section>

    <section class="receipt-words-row">
      <div class="receipt-narrative">
        <p class="receipt-words">( In words: <strong>{{ display(invoice.receiptAmountInWords || toNepaliWords(invoice.receivedAmount)) }}</strong> )</p>
        <div v-if="!props.depositMode" class="settlement-row">
          <p>
            <span>Guarantee No. :</span>
            <strong>{{ display(invoice.guaranteeNo) }}</strong>
          </p>
          <p>
            <span>Guarantee Bank:</span>
            <strong>{{ display(invoice.guaranteeBank) }}</strong>
          </p>
          <p class="settlement-full">
            <em>In settlement of Bill/Policy No.</em>
            <strong>{{ invoice.invoiceNumber }}</strong>
          </p>
          <p class="settlement-full settlement-policy-no">
            <span>Policy No.:</span>
            <strong>{{ toEnglishDigits(invoice.policyNo || invoice.policyNumber || '') }}</strong>
          </p>
        </div>
      </div>
      <div class="payment-breakdown">
        <p v-if="paid(invoice.creditAdviceAmount)">by Credit advice :: <strong>{{ display(invoice.creditAdviceAmount) }}</strong></p>
        <p v-if="paid(invoice.accountAdjustmentAmount)">by Acc. Adjustment: <strong>{{ display(invoice.accountAdjustmentAmount) }}</strong></p>
        <p v-if="paid(invoice.bankDepositAmount)">by Bank Deposits : <strong>{{ display(invoice.bankDepositAmount) }}</strong></p>
        <p v-if="paid(invoice.esewaAmount)">by eSewa : <strong>{{ display(invoice.esewaAmount) }}</strong></p>
        <p v-if="paid(invoice.khaltiAmount)">by Khalti : <strong>{{ display(invoice.khaltiAmount) }}</strong></p>
        <p v-if="invoice.digitalPaymentAmount">by <em>Digital Payment</em> <strong>{{ display(invoice.digitalPaymentAmount) }}</strong></p>
        <p v-if="!props.depositMode">Policy date <strong>{{ display(invoice.policyDate) }}</strong></p>
      </div>
    </section>

    <section class="receipt-lower">
      <table class="receipt-table">
        <tbody>
          <tr v-for="row in (props.depositMode ? receiptRowsV2.filter(r => /Received Amount/i.test(r.label)) : receiptRowsV2)" :key="row.key" :class="{ strong: row.strong }">
            <td>{{ row.label }}</td>
            <td>{{ display(row.amount) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="cheque-info">
        <template v-if="!props.depositMode || invoice.chequeNo">
          <p>Cheque No : <strong>{{ display(invoice.chequeNo) }}</strong></p>
          <p>Cheque Bank : <strong>{{ display(invoice.chequeBank) }}</strong></p>
        </template>
        <p v-if="props.depositMode">Deposited To : <strong>{{ invoice.depositBank }}</strong></p>
        <p v-else>Cr. A. Bank:</p>
        <p><span>Remarks:</span><strong>{{ invoice.remarks }}</strong></p>
      </div>

      <div class="receipt-signature">
        <div class="stamp-area receipt-stamp">
          <img v-if="invoice.stampUrl" :src="invoice.stampUrl" alt="Stamp" />
          <span v-else>STAMP</span>
        </div>
        <p>for, {{ invoice.companyName }}</p>
        <img v-if="invoice.signatureUrl" class="signature-image" :src="invoice.signatureUrl" alt="Authorized signature" />
        <div v-else class="signature-line"></div>
        <p>Authorised Signature</p>
      </div>
    </section>

    <footer class="receipt-footer">PAYMENTS BY CHEQUES/DRAFTS ARE SUBJECT TO REALISATION</footer>
  </article>
</template>

<script setup>
const paid = (v) => parseFloat(String(v ?? '').replace(/[\u0966-\u096F]/g, (d) => d.charCodeAt(0) - 0x966).replace(/,/g, '')) > 0
import { computed } from 'vue'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { formatAdDate } from '@/lib/dateFormats'
import DigitBoxes from './DigitBoxes.vue'
import { toCurrency } from 'to-words'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  titleText: { type: String, default: '' },
  documentNoLabel: { type: String, default: 'ड्राफ्ट नं.:' },
  copyLabel: { type: String, default: '' },
  showReceipt: { type: Boolean, default: true },
  showInvoice: { type: Boolean, default: true },
  depositMode: { type: Boolean, default: false },
  watermarkText: { type: String, default: 'DEBIT NOTE' },
})

const display = value => toNepaliDigits(value ?? '')
// Dates follow Company Settings (AD format); non-ISO strings pass through unchanged.
// Name and address on one line: drop empties and any part already contained in another part.
const insuredLine = computed(() => {
  const parts = [...new Set((invoice.value.insuredNameAddress || []).map(x => String(x ?? '').trim()).filter(Boolean))]
  return display(parts.filter((x, i) => !parts.some((y, j) => i !== j && y.includes(x))).join(', '))
})
// Dates arrive in the Company Settings format (tax invoice data / receipt); printed as given.
const showDate = value => display(value)
const invoiceNumberLabel = computed(() => (props.titleText || (isDebitNote.value ? 'डेबिट नोट' : 'कर बिजक')) + ' नं.:')
const formatAmount = value => formatNepaliAmount(value)
const premiumLabelTranslations = {
  'group a (basic premium)': 'बीमाशुल्क',
  'group b (third party premium)': 'तेस्रो पक्ष',
  'group c (rsd/md/st premium)': 'आतंकवाद, हुलदंगा तथा तोडफोड',
  'group d (summary)': 'सारांश',
  'total premium': 'कुल बीमाशुल्क',
}
const translatePremiumLabel = label =>
  premiumLabelTranslations[String(label ?? '').trim().toLowerCase()] ?? label

const defaultInvoice = {
  logoUrl: '',
  stampUrl: '',
  companyName: 'Default Insurance Ltd.',
  companyAddress: 'Kathmandu',
  phone: '046-111111',
  fax: '',
  email: 'info@example.com.np',
  website: 'https://example.com.np',
  invoiceNumber: 'LLB-PI-000803-81-82',
  insurerPan: '',
  insuredPan: '',
  insuredNameAddress: [
    '....... बैंक लि., ...... शाखा',
    '.......',
    'बागमती ०४',
    '',
  ],
  issuedDate: '',
  issuedDateBs: '2082/02/16',
  receiptNo: 'LLB-COL-000803-81-82',
  printTime: '1:47 PM',
  agentCode: '1764/0543',
  policyNo: 'LLB-MTR-PCF-00010-81-82',
  endorsementNo: '',
  sumInsured: '2,205,000.00',
  periodFrom: '30/05/2025',
  periodTo: '29/05/2026',
  premium: '12,277.00',
  rsdMd: '3,933.00',
  transferCharge: '0.00',
  thirdParty: '4,800.00',
  taxableTotal: '21,010.00',
  vatAmount: '2,731.30',
  stampDuty: '30.00',
  grandTotal: '23,771.30',
  amountInWords: 'रु तेइस हजार सात सय एकहत्तर र तीस पैसा मात्र ।',
  receiptAmountInWords: '',
  cashAmount: '0.00',
  chequeAmount: '0.00',
  creditAdviceAmount: '0.00',
  accountAdjustmentAmount: '0.00',
  bankDepositAmount: '23,771.30',
  digitalPaymentAmount: '',
  esewaAmount: '0.00',
  khaltiAmount: '0.00',
  footerText: 'निर्मित, ....................',
  policyDate: '30/05/2025',
  excessAmount: '0.00',
  miscAdjustment: '',
  receiptBlankAmount1: '0.00',
  receiptBlankAmount2: '0.00',
  receiptBlankAmount3: '0.00',
  receivedAmount: '23,771.30',
  remarks: 'Premium is deposited in the bank.',
}

const insuredNameAddressLines = values => [
  values.slice(0, 2).filter(Boolean).join(', '),
  values.slice(2, 4).filter(Boolean).join(', '),
].filter(Boolean)

const todayAdDate = () => {
  const today = new Date()
  return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`
}

const invoice = computed(() => {
  const insuredNameAddress = Array.isArray(props.data.insuredNameAddress)
    ? props.data.insuredNameAddress
    : defaultInvoice.insuredNameAddress

  return {
    ...defaultInvoice,
    ...props.data,
    issuedDate: props.data.issuedDate || formatAdDate(todayAdDate()),
    insuredNameAddress: insuredNameAddressLines(insuredNameAddress),
  }
})

const toNepaliWords = value => {
  const normalizedValue = toEnglishDigits(value).replace(/,/g, '').replace(/[^\d.-]/g, '')
  const amount = Number(normalizedValue)

  return normalizedValue && Number.isFinite(amount)
    ? toCurrency(amount, { localeCode: 'ne-NP' })
    : ''
}

const amountInWords = computed(() => {
  const grandTotal = invoice.value.grandTotal
  return grandTotal === '' || grandTotal === null || grandTotal === undefined
    ? invoice.value.amountInWords
    : toNepaliWords(grandTotal)
})

const isDebitNote = computed(() => !invoice.value.isApproved)

const invoicePremiumRowsV2 = computed(() => (
  Array.isArray(invoice.value.premiumLines) && invoice.value.premiumLines.length
    ? invoice.value.premiumLines.filter(row => !/^\s*@|==/.test(String(row.label ?? ''))).map((row, index) => ({
        key: `premium-${index}`,
        label: translatePremiumLabel(row.label),
        amount: row.amount,
      }))
    : [
        { key: 'premium', label: 'बीमाशुल्क', amount: invoice.value.premium },
        { key: 'rsd-md', label: 'आतंकबाद, हुलदंगा तथा तोडफोड', amount: invoice.value.rsdMd },
        { key: 'transfer', label: 'नामसारी दस्तूर', amount: invoice.value.transferCharge },
        { key: 'third-party', label: 'तेस्रो पक्ष', amount: invoice.value.thirdParty },
      ]
))

const invoiceRowsV2 = computed(() => [
  ...invoicePremiumRowsV2.value,
  { key: 'premium-subtotal', label: 'कर लाग्ने जम्मा दस्तूर', amount: invoice.value.premiumSubtotal, strong: true },
  // { key: 'vat', label: `${display(invoice.value.vatRate || 13)} % मु.अ. कर`, amount: invoice.value.vatAmount },
  // { key: 'stamp', label: 'टिकट दस्तूर', amount: invoice.value.ticketFee },
  // { key: 'total', label: 'कुल जम्मा', amount: invoice.value.grandTotal, strong: true },
])

const receiptRowsV2 = computed(() => [
  ...invoicePremiumRowsV2.value,
  { key: 'premium-subtotal', label: 'Taxable Amount', amount: invoice.value.premiumSubtotal },
  { key: 'vat', label: `${display(invoice.value.vatRate || 13)} % VAT`, amount: invoice.value.vatAmount },
  { key: 'stamp', label: 'Ticket Fee', amount: invoice.value.ticketFee },
  { key: 'total', label: 'Grand Total', amount: invoice.value.grandTotal, strong: true },
  { key: 'excess', label: 'Excess Amount', amount: invoice.value.excessAmount },
  { key: 'misc', label: 'Misc. Adjustment', amount: invoice.value.miscAdjustment },
  { key: 'blank-1', label: '', amount: invoice.value.receiptBlankAmount1 },
  { key: 'blank-2', label: '', amount: invoice.value.receiptBlankAmount2 },
  { key: 'blank-3', label: '', amount: invoice.value.receiptBlankAmount3 },
  { key: 'received', label: 'Received Amount Rs.', amount: invoice.value.receivedAmount, strong: true },
])

</script>

<style scoped>
.tax-invoice {
  position: relative;
  box-sizing: border-box;
  margin: 0 auto;
  padding: 3mm 3mm 2mm;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', sans-serif;
  font-size: 13px;
  font-weight: 500;
  line-height: 1.2;
}

.invoice-header {
  display: grid;
  grid-template-columns: 1fr 80mm;
  border-bottom: 1.4px solid #222;
}

.company-block {
  min-height: 28mm;
  padding-bottom: 2mm;
}

.brand-row {
  display: flex;
  gap: 4mm;
  align-items: flex-start;
}

.logo-box {
  width: 28mm;
  height: 20mm;
  display: grid;
  place-items: center;
}

.logo-box img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.logo-placeholder {
  width: 25mm;
  height: 17mm;
  display: grid;
  place-items: end center;
  border-bottom: 2px solid #222;
  font-weight: 800;
  letter-spacing: 2px;
}

.company-copy h1 {
  margin: 0 0 1mm;
  font-size: 18px;
  font-weight: 800;
}

.company-copy p,
.invoice-title-block p,
.invoice-title-block h2,
.insured-address p,
.policy-grid p,
.issued-meta p,
.invoice-footer p {
  margin: 0;
}

.invoice-title-block {
  display: flex;
  min-height: 28mm;
  flex-direction: column;
  align-items: flex-end;
  justify-content: center;
  padding-right: 5mm;
  border-left: 1.4px solid #222;
  font-weight: 700;
  text-align: right;
}

.invoice-title {
  font-size: 15px;
}

.invoice-number {
  margin-top: 3mm !important;
  font-size: 12px;
  font-weight: 700;
}

.invoice-number span {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  letter-spacing: 0.2px;
}

.invoice-copy-label {
  margin-top: 1mm !important;
  font-size: 10px;
  font-weight: 700;
}

.invoice-title-block h2 {
  font-size: 14px;
  font-weight: 800;
}

.pan-row,
.insured-address-row,
.meta-row {
  display: grid;
  grid-template-columns: 66mm 1fr;
  align-items: start;
  padding: 1.5mm 0 0;
}

.label-cell {
  font-weight: 600;
}

.insured-address {
  font-weight: 600;
}

.insured-address-row {
  grid-template-columns: auto 1fr;
  column-gap: 5mm;
}

.meta-row {
  grid-template-columns: 1fr 75mm;
  align-items: center;
  margin-top: 1.5mm;
}

.pan-inline {
  display: flex;
  gap: 4mm;
  align-items: center;
}

.issued-meta p {
  display: flex;
  gap: 2mm;
  justify-content: flex-start;
}

.hscode {
  margin-left: auto;
}

.hscode strong {
  text-decoration: underline;
  text-underline-offset: 2px;
}

.invoice-body {
  width: 100%;
  table-layout: fixed;
  border-collapse: collapse;
  margin-top: 1.5mm;
  border: 1.4px solid #222;
}

/* Particulars keeps the bulk of the width; the label column now sits
   inside what used to be the "left" area, right next to particulars,
   with no border between them. Only the value column occupies the
   narrow "second column" on the far right. */
.invoice-body-particulars-col {
  width: 50%;
}

.invoice-body-label-col {
  width: 25%;
}

.invoice-body-value-col {
  width: 20%;
}

.invoice-body thead th {
  height: 8mm;
  padding: 0 2mm;
  border-bottom: 1.2px solid #222;
  font-weight: 700;
  text-align: center;
}

.particulars-heading {
  border-right: 1.4px solid #222;
}

.amount-heading {
  border-left: 1.4px solid #222;
}

.particulars {
  min-height: 40mm;
  vertical-align: top;
  /* no border-right here anymore: the label column that follows is
     visually part of this "left" block */
}

.policy-grid {
  display: grid;
  grid-template-columns: 1fr 15mm;
  gap: 4mm;
  padding: 1.5mm 2mm;
  font-size: 14px;
}

.policy-grid p {
  min-height: 7mm;
}

.policy-grid span {
  margin-right: 2mm;
}

/* Latin digits look larger than the Devanagari text; sized down to keep the number on one line. */
.policy-grid .policy-no-value {
  font-size: 12px;
  white-space: nowrap;
}

.flex-wrap {
  display: flex;
  gap: 1em;
}

.mg-left-2 {
  margin-left: 10px;
}

.amount-combined-cell {
  position: relative;
  vertical-align: top;
  padding: 0;
}

.amount-subtotal {
  position: absolute;
  right: 0;
  bottom: 0;
  left: 0;
}

.amount-combined-cell::after {
  content: '';
  position: absolute;
  inset: 0 auto 0 55.5556%;
  border-left: 1.4px solid #222;
  pointer-events: none;
}

.amount-line {
  display: grid;
  grid-template-columns: 5fr 4fr;
  min-height: 7mm;
  font-variant-numeric: tabular-nums;
}

.amount-line > span {
  padding: 0.8mm 2mm;
  text-align: right;
}

.amount-line-label {
  overflow-wrap: anywhere;
}

.amount-line-value {
  white-space: nowrap;
}

.amount-line.strong {
  font-weight: 800;
}

.amount-label-cell {
  /* right side of the "left" block: still no divider from particulars */
}

.amount-value-cell {
  border-left: 1.4px solid #222;
}

.amount-row {
  height: 7mm;
  display: flex;
  align-items: flex-start;
  font-variant-numeric: tabular-nums;
}

.amount-label-cell .amount-row {
  justify-content: flex-end;
  text-align: right;
  white-space: normal;
  word-break: break-word;
  overflow-wrap: anywhere;
}

.amount-value-cell .amount-row {
  justify-content: flex-end;
  text-align: right;
  white-space: nowrap;
}

.amount-row.strong {
  font-weight: 800;
}

.summary-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.summary-table td:first-child {
  text-align: right;
}

.summary-table td:last-child {
  font-variant-numeric: tabular-nums;
  text-align: right;
  padding-right: 2mm;
}

.strong td,
.summary-table .strong td {
  font-weight: 800;
}

.bottom-row {
  display: grid;
  grid-template-columns: 1fr 116mm;
  border-right: 1.4px solid #222;
  border-bottom: 1.4px solid #222;
  border-left: 1.4px solid #222;
}

.amount-words {
  min-height: 20mm;
  padding: 1.5mm 2mm;
  border-right: 1.4px solid #222;
}

.amount-title {
  margin: 0 0 2mm;
  font-weight: 700;
}

.amount-words p:last-child {
  margin: 0;
  font-weight: 600;
}

.summary-table tr + tr {
  border-top: 1.2px solid #222;
}

.invoice-footer {
  display: grid;
  grid-template-columns: 1fr 70mm;
  align-items: start;
  min-height: 18mm;
  padding: 1mm 2mm 0;
}

.signature-block {
  text-align: center;
}

.stamp-area {
  display: grid;
  width: 24mm;
  height: 14mm;
  place-items: center;
  margin: -1mm auto 0;
  color: #5877a8;
  font-weight: 700;
}

.stamp-area img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.signature-image {
  display: block;
  width: 22mm;
  height: 9mm;
  margin: 0 auto -1mm;
  object-fit: contain;
}

.payment-receipt {
  box-sizing: border-box;
  margin: 8mm auto 0;
  padding: 3mm 3mm 2mm;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.18;
}

.receipt-header {
  display: grid;
  grid-template-columns: 1fr 82mm;
  border-top: 1.3px solid #222;
  border-bottom: 1.3px solid #222;
}

.receipt-company {
  min-height: 23mm;
  padding: 1mm 0;
}

.receipt-logo {
  width: 27mm;
  height: 18mm;
}

.receipt-meta {
  padding: 1.2mm 0 1mm 6mm;
  border-left: 1.3px solid #222;
  font-size: 13px;
}

.receipt-meta p,
.receipt-insured-row p,
.received-row p,
.receipt-words-row p,
.settlement-row p,
.cheque-info p,
.receipt-signature p {
  margin: 0;
}

.receipt-meta p {
  display: flex;
  gap: 3mm;
  min-height: 5mm;
}

.receipt-meta span {
  width: 25mm;
}

.receipt-insured-row {
  display: grid;
  grid-template-columns: 56mm 1fr;
  padding: 1.2mm 0;
  border-bottom: 1px solid #222;
}

.receipt-insured-row > span {
  font-weight: 600;
}

.receipt-insured-row div {
  font-weight: 600;
}

.received-row {
  display: grid;
  grid-template-columns: 1fr 48mm 52mm;
  gap: 7mm;
  padding: 1.5mm 0;
}

.received-row p,
.payment-breakdown p {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 3mm;
}
.received-row strong,
.payment-breakdown strong {
  float: none;
  min-width: 26mm;
  text-align: right;
}

.receipt-words-row {
  display: grid;
  grid-template-columns: 1fr 78mm;
  gap: 8mm;
  align-items: start;
}

.receipt-words {
  font-size: 13px;
  font-style: italic;
  line-height: 1.35;
}

.payment-breakdown p {
  min-height: 5.2mm;
}

.settlement-row {
  display: grid;
  grid-template-columns: 70mm 1fr;
  column-gap: 12mm;
  row-gap: 0.5mm;
  margin-top: 1mm;
  padding-bottom: 1mm;
}

.settlement-full {
  grid-column: 1 / -1;
}

.settlement-row em {
  margin-right: 9mm;
}

.settlement-policy-no {
  display: flex;
  gap: 2mm;
  align-items: baseline;
  margin-top: 0.5mm;
}

.settlement-policy-no span {
  white-space: nowrap;
}

.receipt-lower {
  display: grid;
  grid-template-columns: 126mm 38mm 1fr;
  gap: 2mm;
  align-items: end;
}

.receipt-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.receipt-table td {
  height: 6mm;
  padding: 0.6mm 2mm;
  border: 1.2px solid #222;
}

.receipt-table td:first-child {
  width: 86mm;
  font-weight: 600;
  text-align: right;
}

.receipt-table td:last-child {
  width: 32mm;
  font-variant-numeric: tabular-nums;
  text-align: right;
}

.receipt-table .strong td {
  font-weight: 800;
}

.cheque-info {
  align-self: start;
  padding-top: 1mm;
}

.cheque-info p {
  min-height: 10mm;
}

.cheque-info p:last-child {
  display: grid;
  grid-template-columns: 22mm 1fr;
}

.receipt-signature {
  align-self: end;
  text-align: center;
}

.receipt-signature .receipt-stamp {
  margin-bottom: 1mm;
}

.signature-line {
  width: 22mm;
  height: 9mm;
  margin: 0 auto -1mm;
  border-bottom: 1.2px solid #222;
  border-radius: 50%;
}

.receipt-footer {
  margin-top: 1mm;
  padding-top: 1mm;
  border-top: 1.3px solid #222;
  font-size: 13px;
  font-weight: 700;
  text-align: center;
}

.debit-note-watermark {
  position: absolute;
  inset: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  pointer-events: none;
  color: rgba(0, 0, 0, 0.12);
  font-family: Arial, sans-serif;
  font-size: 84px;
  font-weight: 800;
  letter-spacing: 4px;
  white-space: nowrap;
  transform: rotate(-52deg);
  print-color-adjust: exact;
}

@media print {
  @page {
    size: A4;
    margin: 0;
  }

  .tax-invoice,
  .payment-receipt {
    width: 100%;
    min-height: 297mm;
    margin: 0;
    print-color-adjust: exact;
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .tax-invoice {
    break-after: page;
    page-break-after: always;
  }

  .payment-receipt {
    break-before: page;
    page-break-before: always;
    margin-top: 0;
  }
}
</style>
