<template>
  <AppTeleport :model-value="modelValue" title="Credit Note" size="lg" @update:model-value="$emit('update:modelValue', $event)">
    <p v-if="loading" class="text-sm text-slate-500">Loading...</p>
    <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    <div v-if="source && !saved && refundAmount > 0"
      class="mb-3 grid grid-cols-1 gap-3 rounded-lg border border-amber-200 bg-amber-50/60 p-3 sm:grid-cols-3 dark:border-amber-900/50 dark:bg-amber-900/10">
      <p class="text-sm text-gray-700 sm:col-span-3 dark:text-gray-300">
        Saving posts the refund voucher and pays the customer <span class="font-semibold">Rs. {{ formatAmount(refundAmount) }}</span>
        from the bank below (refund payment voucher).
      </p>
      <div class="sm:col-span-2">
        <AppSelect v-model="bankAccountId" label="Refund paid from (Bank) *" :options="bankOptions"
          :placeholder="bankOptions.length ? 'Select bank account' : 'No bank accounts available'" />
      </div>
      <AppInput v-model="paymentReference" label="Cheque / reference no." placeholder="Optional" />
    </div>
    <div v-if="source" class="rounded bg-slate-100 p-2 dark:bg-slate-950">
      <div ref="noteEl" class="mx-auto w-[210mm] max-w-full bg-white text-gray-950 shadow"><TaxInvoice :data="noteData" :document-no-label="source.endorsement_no ? 'सम्पुष्टि नं.:' : undefined" title-text="क्रेडिट नोट" :copy-label="copyLabel" watermark-text="" :show-receipt="false" /></div>
    </div>
    <template #footer>
      <AppButton variant="ghost" @click="$emit('update:modelValue', false)">Close</AppButton>
      <span v-if="source && !saved" class="mr-auto text-xs text-amber-600">Save the credit note first to enable printing.</span>
      <AppButton v-if="source && !saved" variant="primary" :loading="saving" @click="generate">Save Credit Note</AppButton>
      <AppButton v-if="source" variant="primary" :disabled="!saved" :loading="printing" @click="printNote">Print Credit Note</AppButton>
    </template>
  </AppTeleport>
</template>

<script setup>
import { resolveStampDuty, resolveSummaryTotal } from '@/lib/policyPremiumSummary'
import { computed, nextTick, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import TaxInvoice from '@/components/underwriting/templates/TaxInvoice.vue'
import { buildTaxInvoiceData } from '@/components/underwriting/templates/data/taxInvoiceRelations'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const props = defineProps({ modelValue: Boolean, row: { type: Object, default: null } })
const emit = defineEmits(['update:modelValue', 'generated'])
const auth = useAuthStore(), siteSettings = useSiteSettingsStore()
const source = ref(null), loading = ref(false), error = ref(''), saving = ref(false), saved = ref(false), noteEl = ref(null)
// Reprints are labelled as copies, like tax invoices.
const printing = ref(false), copyLabel = ref('')

// Refund payment: the bank the refund is paid from, posted with the credit note.
const bankAccounts = ref([]), bankAccountId = ref(''), paymentReference = ref('')
const bankOptions = computed(() => bankAccounts.value.filter(b => b.is_active !== false && b.is_active !== 0).map(b => ({
  value: String(b.id),
  label: (b.bank_name ? b.bank_name + ' - ' : '') + b.nickname + (b.account_number ? ` (${b.account_number})` : ''),
})))
// Refunds may be saved as positive or negative amounts; the customer is owed the size of it.
const refundAmount = computed(() => {
  const s = source.value
  if (!s) return 0
  return Math.abs(Number(resolveSummaryTotal(s.summary, siteSettings.defaultStampDuty) ?? s.summary?.total?.amount ?? 0)) || 0
})
const formatAmount = value => new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0)
const loadBanks = async () => {
  if (bankAccounts.value.length) return
  try { bankAccounts.value = (await api.get('/api/accounting/bank-accounts')).data || [] } catch { bankAccounts.value = [] }
}

const loadSource = async () => {
  source.value = (await api.get('/api/tax-invoices/source', { params: { document_no: props.row.document_no } })).data
}

watch(() => [props.modelValue, props.row], async () => {
  if (!props.modelValue || !props.row) return
  loading.value = true; error.value = ''; source.value = null; saved.value = !!props.row.credit_note_generated_at
  bankAccountId.value = ''; paymentReference.value = ''; copyLabel.value = ''
  if (!saved.value) loadBanks()
  try { await loadSource() }
  catch (e) { error.value = e.response?.data?.message || 'Could not load the credit note.' }
  finally { loading.value = false }
})

// Same document as the debit note for now: isApproved is forced off so the template renders in debit-note mode.
const noteData = computed(() => {
  const s = source.value
  if (!s) return {}
  return { ...buildTaxInvoiceData({ policy: s.policy, client: { c_name: s.client?.name, c_phone: s.client?.phone, c_address: s.client?.address, kyc_detail: s.client?.kyc_detail, permanentAddressNp: s.client?.permanentAddressNp }, insurer: {
    logo_url: s.insurer?.logo_url, company_name: siteSettings.companyName, name_np: siteSettings.companyNameNepali, address: siteSettings.companyAddress, address_np: siteSettings.companyAddressNepali, phone: siteSettings.companyPhone,
    fax: siteSettings.companyFax, email: siteSettings.companyEmail, website: siteSettings.companyWebsite, pan: siteSettings.companyPanNo,
    stamp_url: s.insurer?.stamp_url, signature_url: auth.user?.digital_signature_url || auth.user?.digital_signature,
  }, calculations: {
    premium_subtotal: s.summary?.premium_total?.amount, vat_amount: s.summary?.vat?.amount, stamp_duty: resolveStampDuty(s.summary, siteSettings.defaultStampDuty), grand_total: resolveSummaryTotal(s.summary, siteSettings.defaultStampDuty) ?? s.summary?.total?.amount,
  }, riskPremium: s.risk_premium, clientName: s.client?.name }), isApproved: false,
    // Credit note's own numbers, issued on save; the draft number shows until then.
    invoiceNumber: s.credit_note_no || '', documentNo: s.endorsement_no || s.document_no }
})

const printNote = async () => {
  if (!noteEl.value || !saved.value || printing.value) return
  printing.value = true
  try {
    const { data } = await api.post(`/api/credit-notes/${props.row.id}/print`)
    copyLabel.value = data.first_print ? '' : `Copy of origin ${data.copy_number}`
    await nextTick()
    const target = noteEl.value?.cloneNode(true)
    if (!target) return
    target.classList.add('tax-invoice-print-target')
    document.body.appendChild(target)
    window.addEventListener('afterprint', () => target.remove(), { once: true })
    window.print()
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to record the credit note print') }
  finally { printing.value = false }
}

const generate = async () => {
  if (refundAmount.value > 0 && !bankAccountId.value) return toast.error('Select the bank the refund is paid from.')
  saving.value = true
  try {
    await api.post(`/api/credit-notes/${props.row.id}/generate`, {
      bank_account_id: bankAccountId.value ? Number(bankAccountId.value) : null,
      payment_reference: paymentReference.value.trim() || null,
    })
    toast.success('Credit note generated.')
    saved.value = true
    emit('generated')
    await loadSource()
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to generate credit note') }
  finally { saving.value = false }
}
</script>

<style>
@media print {
  @page { size: A4; margin: 8mm 0 !important; }
  body { margin: 0 !important; }
  body > *:not(.tax-invoice-print-target) { display: none !important; }
  body * { visibility: hidden !important; }
  .tax-invoice-print-target, .tax-invoice-print-target * { visibility: visible !important; }
  .tax-invoice-print-target { position: static !important; width: 210mm !important; max-width: none !important; height: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; zoom: 1 !important; }
  .tax-invoice-print-target .tax-invoice { width: 100% !important; max-width: none !important; }
  .tax-invoice-print-target .tax-invoice { min-height: 297mm !important; margin: 0 !important; break-inside: avoid !important; page-break-inside: avoid !important; }
}
</style>
