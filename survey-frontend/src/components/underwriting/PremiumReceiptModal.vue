<template>
  <AppTeleport :model-value="modelValue" :title="withInvoice ? 'Tax Invoice & Receipt' : deposit ? 'Deposit Receipt' : 'Receipt'" size="lg" @update:model-value="$emit('update:modelValue', $event)">
    <p v-if="loading" class="text-sm text-slate-500">Loading...</p>
    <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    <div v-if="source" class="space-y-6">
      <section v-if="withInvoice">
        <div class="mb-2 flex items-center justify-between">
          <h3 class="text-sm font-semibold">Tax Invoice</h3>
          <AppButton size="sm" variant="primary" :loading="printing" @click="printInvoice">Download PDF</AppButton>
        </div>
        <div class="rounded bg-slate-100 p-2 dark:bg-slate-950">
          <div class="mx-auto w-[210mm] max-w-full bg-white text-gray-950 shadow"><TaxInvoice :data="invoiceData" :show-receipt="false" /></div>
        </div>
      </section>
      <section>
        <div class="mb-2 flex items-center justify-between">
          <h3 class="text-sm font-semibold">{{ deposit ? 'Deposit Receipt' : 'Receipt' }}</h3>
          <AppButton size="sm" variant="primary" @click="printReceipt">Download PDF</AppButton>
        </div>
        <div class="rounded bg-slate-100 p-2 dark:bg-slate-950">
          <div ref="receiptEl" class="mx-auto w-[210mm] max-w-full bg-white text-gray-950 shadow"><TaxInvoice :data="receiptData" :show-invoice="false" :deposit-mode="!!deposit" /></div>
        </div>
      </section>
    </div>
    <div v-if="printCopies.length" ref="printSrc" class="receipt-print-source" aria-hidden="true">
      <TaxInvoice v-for="(c, i) in printCopies" :key="i" :data="invoiceData" :title-text="c.titleText" :copy-label="c.copyLabel" :show-receipt="false" />
    </div>
    <template #footer><AppButton variant="ghost" @click="$emit('update:modelValue', false)">Close</AppButton></template>
  </AppTeleport>
</template>

<script setup>
import { resolveStampDuty, resolveSummaryTotal } from '@/lib/policyPremiumSummary'
import { formatDateOrEmpty } from '@/lib/dateFormats'
import { computed, nextTick, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import TaxInvoice from '@/components/underwriting/templates/TaxInvoice.vue'
import { buildTaxInvoiceData } from '@/components/underwriting/templates/data/taxInvoiceRelations'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const props = defineProps({ modelValue: Boolean, row: { type: Object, default: null }, deposit: { type: Object, default: null } })
defineEmits(['update:modelValue'])
const auth = useAuthStore(), siteSettings = useSiteSettingsStore()
const source = ref(null), loading = ref(false), error = ref(''), printing = ref(false)
const printCopies = ref([]), printSrc = ref(null), receiptEl = ref(null)
const pc = computed(() => {
  const d = props.deposit
  return d ? { receipt_no: d.receipt_no, date: d.deposit_date, amount: d.amount, bank: d.bank_name, payments: [{ method: d.payment_mode, amount: d.amount, cheque_number: d.cheque_number }] } : props.row?.premium_collection || {}
})
const withInvoice = computed(() => !!pc.value.with_tax_invoice)

watch(() => [props.modelValue, props.row, props.deposit], async () => {
  if (!props.modelValue || !(props.row || props.deposit)) return
  if (props.deposit) { source.value = { client: { name: props.deposit.client_name }, insurer: {}, summary: {} }; error.value = ''; return }
  loading.value = true; error.value = ''; source.value = null
  try { source.value = (await api.get('/api/tax-invoices/source', { params: { document_no: props.row.document_no } })).data }
  catch (e) { error.value = e.response?.data?.message || 'Could not load the document.' }
  finally { loading.value = false }
})

const baseData = computed(() => {
  const s = source.value
  if (!s) return {}
  return buildTaxInvoiceData({ policy: s.policy || {}, client: { c_name: s.client?.name, c_phone: s.client?.phone, c_address: s.client?.address, kyc_detail: s.client?.kyc_detail, permanentAddressNp: s.client?.permanentAddressNp }, insurer: {
    logo_url: s.insurer?.logo_url, company_name: siteSettings.companyName, name_np: siteSettings.companyNameNepali, address: siteSettings.companyAddress, address_np: siteSettings.companyAddressNepali, phone: siteSettings.companyPhone,
    fax: siteSettings.companyFax, email: siteSettings.companyEmail, website: siteSettings.companyWebsite, pan: siteSettings.companyPanNo,
    stamp_url: s.insurer?.stamp_url, signature_url: auth.user?.digital_signature_url || auth.user?.digital_signature,
  }, calculations: {
    premium_subtotal: s.summary?.premium_total?.amount, vat_amount: s.summary?.vat?.amount, stamp_duty: resolveStampDuty(s.summary, siteSettings.defaultStampDuty), grand_total: resolveSummaryTotal(s.summary, siteSettings.defaultStampDuty) ?? s.summary?.total?.amount,
  }, riskPremium: s.risk_premium, clientName: s.client?.name })
})
const invoiceData = baseData

const money = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const dmy = v => formatDateOrEmpty(v)
const receiptData = computed(() => {
  const c = pc.value
  const pays = c.payments || []
  const sum = re => pays.filter(p => re.test(p.method)).reduce((t, p) => t + Number(p.amount || 0), 0)
  const cash = sum(/^cash$/i), cheque = sum(/^cheque$/i), credit = sum(/^bank advice$/i), esewa = sum(/esewa/i), khalti = sum(/khalti/i), digital = sum(/digital|fonepay|ime/i)
  const other = pays.reduce((t, p) => t + Number(p.amount || 0), 0) - cash - cheque - credit - esewa - khalti - digital
  const chequeLines = pays.filter(p => /^cheque$/i.test(p.method) && p.cheque_number)
  const misc = Number(c.misc_adjustment || 0)
  return {
    ...baseData.value,
    // The receipt is an English document; the invoice header uses the Nepali company details.
    companyName: siteSettings.companyName, companyAddress: siteSettings.companyAddress,
    issuedDate: dmy(c.date || c.collection_date), receiptNo: c.receipt_no || '', printTime: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }),
    cashAmount: money(cash), chequeAmount: money(cheque), creditAdviceAmount: money(credit), accountAdjustmentAmount: money(c.adjust_amount),
    bankDepositAmount: money(other), esewaAmount: money(esewa), khaltiAmount: money(khalti), digitalPaymentAmount: digital ? money(digital) : '',
    depositBank: props.deposit?.bank_label || '',
    chequeNo: chequeLines.map(p => p.cheque_number).join(', '), chequeBank: chequeLines.length ? (c.bank || '') : '',
    excessAmount: '', miscAdjustment: misc ? money(misc) : '', receiptBlankAmount1: '', receiptBlankAmount2: '', receiptBlankAmount3: '',
    receivedAmount: money(Number(c.amount || 0) + misc), remarks: '', guaranteeNo: '', guaranteeBank: '',
  }
})

// Print rules live here and are added only while a receipt or tax invoice prints, so they
// never apply to other pages' prints.
const PRINT_CSS = `
@media print {
  @page { size: A4; margin: 8mm 0 !important; }
  body { margin: 0 !important; }
  body > *:not(.tax-invoice-print-target) { display: none !important; }
  body * { visibility: hidden !important; }
  .tax-invoice-print-target, .tax-invoice-print-target * { visibility: visible !important; }
  .tax-invoice-print-target { position: static !important; width: 233.3mm !important; height: auto !important; margin: 0 !important; box-shadow: none !important; zoom: 0.9 !important; }
  .tax-invoice-print-target .tax-invoice, .tax-invoice-print-target .payment-receipt { min-height: 297mm !important; margin: 0 !important; break-inside: avoid !important; page-break-inside: avoid !important; }
  .tax-invoice-print-target .tax-invoice:not(:last-of-type) { break-after: page !important; page-break-after: always !important; }
  .tax-invoice-print-target .tax-invoice:last-of-type { break-after: auto !important; page-break-after: auto !important; }
}`

const printWithRules = () => {
  const style = document.createElement('style')
  style.textContent = PRINT_CSS
  document.head.appendChild(style)
  window.addEventListener('afterprint', () => style.remove(), { once: true })
  window.print()
}

const printEl = async el => {
  const target = el?.cloneNode(true)
  if (!target) return
  target.classList.add('tax-invoice-print-target')
  document.body.appendChild(target)
  window.addEventListener('afterprint', () => target.remove(), { once: true })
  printWithRules()
}
const printReceipt = () => printEl(receiptEl.value)
const printInvoice = async () => {
  if (!source.value?.id || printing.value) return
  printing.value = true
  try {
    const { data } = await api.post(`/api/tax-invoices/${source.value.id}/print`)
    printCopies.value = data.first_print
      ? [{ titleText: 'कर बिजक', copyLabel: '' }, { titleText: 'बिजक', copyLabel: '' }, { titleText: 'बिजक', copyLabel: '' }]
      : [{ titleText: 'कर बिजक', copyLabel: `Copy of origin ${data.copy_number}` }]
    await nextTick()
    const target = printSrc.value?.cloneNode(true)
    if (!target) return
    target.classList.remove('receipt-print-source')
    target.classList.add('tax-invoice-print-target')
    document.body.appendChild(target)
    window.addEventListener('afterprint', () => { target.remove(); printCopies.value = [] }, { once: true })
    printWithRules()
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to print tax invoice') }
  finally { printing.value = false }
}
</script>

<style>
.receipt-print-source { position: fixed; top: 0; left: -10000px; width: 210mm; }
</style>
