<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import TaxInvoice from '@/components/underwriting/templates/TaxInvoice.vue'
import { buildTaxInvoiceData } from '@/components/underwriting/templates/data/taxInvoiceRelations'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const auth = useAuthStore(), siteSettings = useSiteSettingsStore()
const products = ref([]), fiscalYears = ref([]), rows = ref([]), loading = ref(false)
const deleteTarget = ref(null)
const deleteModalOpen = computed({ get: () => Boolean(deleteTarget.value), set: value => { if (!value) deleteTarget.value = null } })
const viewOpen = ref(false), finding = ref(false), sourceError = ref(''), source = ref(null)
const generating = ref(false), printing = ref(false), printPreview = ref(null), printCopies = ref([])
const filters = reactive({ year: '', department_id: '', product_id: '', date_from: '', date_to: '' })
const departmentOptions = computed(() => [...new Map(products.value.map(p => [p.department_id, { value: p.department_id, label: p.department?.name || p.department_name }])).values()])
const classOptions = computed(() => products.value.filter(p => !filters.department_id || String(p.department_id) === String(filters.department_id)).map(p => ({ value: p.id, label: p.product_name })))
const yearOptions = computed(() => fiscalYears.value.map(y => ({ value: y.fiscal_year || y, label: y.fiscal_year || y })))
const selectedYear = computed(() => fiscalYears.value.find(y => String(y.fiscal_year) === String(filters.year)))
const dateMin = computed(() => selectedYear.value?.start_date?.slice(0, 10) || '')
const dateMax = computed(() => selectedYear.value?.end_date?.slice(0, 10) || '')
const automaticToDate = year => { const start = year?.start_date?.slice(0, 10) || ''; const end = year?.end_date?.slice(0, 10) || ''; const today = new Date().toISOString().slice(0, 10); return today < start ? start : today > end ? end : today }
const columns = [
  { key: 'sn', label: 'S.No', sortable: false }, { key: 'fiscal_year', label: 'Fiscal Year' }, { key: 'issue_date_ad', label: 'Issue Date' },
  { key: 'vat_bill_no', label: 'Vat Bill No.' }, { key: 'department_name', label: 'Department' }, { key: 'product_name', label: 'Class' },
  { key: 'ceding_company', label: 'Ceding Company' }, { key: 'insured_name', label: 'Insured Name' }, { key: 'policy_number', label: 'Policy No' },
  { key: 'document_no', label: 'Document No' }, { key: 'policy_type', label: 'Policy Type' }, { key: 'document_type', label: 'Document Type' }, { key: 'acceptance_sum_insured', label: 'Our Acceptance Sum Insured', align: 'right' },
  { key: 'share_premium', label: 'Our Share Premium', align: 'right' }, { key: 'actions', label: 'Action', sortable: false, align: 'center' },
]
const money = value => Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const date = value => value ? String(value).slice(0, 10).split('-').reverse().join('/') : '-'
const value = (data, keys) => keys.map(k => data?.[k]).find(v => v !== undefined && v !== null && v !== '') || '-'
const documentTypeLabel = code => ({ '51': 'Inward Fresh', '52': 'Inward Renewal', '53': 'Inward Additional', '54': 'Inward Nill', '55': 'Inward Refund', '56': 'Inward Cancellation' }[String(code)] || 'Inward Facultative')
const policyTypeLabel = (documentType, policyType) => ({
  '51': 'Inward Fresh Policy', '52': 'Inward Renewal Policy', '53': 'Inward Additional Endorsement',
  '54': 'Inward Nil Endorsement', '55': 'Inward Refund Endorsement', '56': 'Inward Cancellation Endorsement',
}[String(documentType)] || policyType || '-')
const tableRows = computed(() => rows.value.map((p, i) => {
  const data = typeof p.policy_data === 'string' ? (() => { try { return JSON.parse(p.policy_data) || {} } catch { return {} } })() : (p.policy_data || {})
  const calc = p.calculation_rows || [], facultative = calc.find(r => String(r.section).toLowerCase() === 'facultative' && !r.is_total) || calc.find(r => String(r.section).toLowerCase() === 'facultative') || {}
  return { ...p, sn: i + 1, issue_date_ad: date(p.issue_date_ad || p.created_at), insured_name: p.client_name || '-', policy_type: policyTypeLabel(p.document_type, p.policy_type), document_type: documentTypeLabel(p.document_type || data.document_type_code),
     vat_bill_no: p.vat_bill_no || '-', ceding_company: value(data, ['ceding_company', 'cedingCompany', 'reinsured_company']),
    acceptance_sum_insured: money(value(facultative, ['sum_insured']) === '-' ? value(data, ['our_acceptance_sum_insured']) === '-' ? p.sum_insured : data.our_acceptance_sum_insured : facultative.sum_insured),
    share_premium: money(value(facultative, ['premium']) === '-' ? value(data, ['our_share_premium']) === '-' ? p.premium : data.our_share_premium : facultative.premium) }
}))
const params = () => ({ ...Object.fromEntries(Object.entries(filters).map(([k, v]) => [k, v || undefined])), document_type: 'inward' })
function deletePolicy(row) { deleteTarget.value = row }
async function confirmDeletePolicy() { const row = deleteTarget.value; if (!row) return; try { await api.delete(`/api/reinsurance/inward-facultative/${row.id}`); deleteTarget.value = null; toast.success('Inward policy deleted'); await load() } catch (e) { toast.error(e.response?.data?.message || 'Failed to delete inward policy') } }
async function openInvoice(documentNo) {
  viewOpen.value = true
  finding.value = true
  sourceError.value = ''
  source.value = null
  try {
    const { data } = await api.get('/api/tax-invoices/source', { params: { document_no: documentNo } })
    source.value = data
    if (data.is_approved) {
      await api.post(`/api/tax-invoices/${data.id}/viewed`)
      await load()
    }
  } catch (error) {
    sourceError.value = error.response?.data?.message || 'Inward policy not found.'
  } finally {
    finding.value = false
  }
}
const invoiceData = computed(() => {
  if (!source.value) return {}
  const s = source.value
  const premium = Number(String(s.summary?.premium_total?.amount ?? s.policy?.our_share_premium ?? 0).replace(/,/g, ''))
  const vatAmount = 0
  const stampDuty = 0
  const total = premium
  const data = buildTaxInvoiceData({
    policy: s.policy,
    client: { c_name: s.client?.name, c_phone: s.client?.phone, c_address: s.client?.address, kyc_detail: s.client?.kyc_detail, permanentAddressNp: s.client?.permanentAddressNp },
    insurer: {
      logo_url: s.insurer?.logo_url, company_name: siteSettings.companyName, name_np: siteSettings.companyNameNepali,
      address: siteSettings.companyAddress, address_np: siteSettings.companyAddressNepali, phone: siteSettings.companyPhone,
      fax: siteSettings.companyFax, email: siteSettings.companyEmail, website: siteSettings.companyWebsite,
      pan: siteSettings.companyPanNo, stamp_url: s.insurer?.stamp_url,
      signature_url: auth.user?.digital_signature_url || auth.user?.digital_signature,
    },
    calculations: { sum_insured: s.policy?.our_acceptance_sum_insured, premium_subtotal: premium, vat_amount: vatAmount, stamp_duty: stampDuty, grand_total: total },
    riskPremium: [{ description: 'Our Share Premium', amount: premium }],
    clientName: s.client?.name,
  })
  return {
    ...data,
    premiumLines: [
      ['Our Share of Premium', 'our_share_premium'],
    ].map(([label, key, percentage]) => {
      const amount = s.policy?.[key]
      return {
        label,
        amount: amount === null || amount === undefined || amount === ''
          ? '—'
          : percentage ? `${amount}%` : Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
      }
    }),
    premiumSubtotal: premium.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    vatAmount: vatAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    stampDuty: stampDuty.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    grandTotal: total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
  }
})
async function generateVatBill() {
  if (!source.value?.id || generating.value) return
  generating.value = true
  try {
    await api.post(`/api/tax-invoices/${source.value.id}/generate`)
    const { data } = await api.get('/api/tax-invoices/source', { params: { document_no: source.value.document_no } })
    source.value = data
    toast.success('VAT Bill generated.')
    await load()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to generate VAT Bill')
  } finally {
    generating.value = false
  }
}
async function printInvoice() {
  if (!source.value?.id || !source.value?.is_approved || printing.value) return
  printing.value = true
  try {
    const { data } = await api.post(`/api/tax-invoices/${source.value.id}/print`)
    printCopies.value = data.first_print
      ? [{ titleText: 'कर बिजक', copyLabel: '' }, { titleText: 'बिजक', copyLabel: '' }, { titleText: 'बिजक', copyLabel: '' }]
      : [{ titleText: 'कर बिजक', copyLabel: `Copy of origin ${data.copy_number}` }]
    await nextTick()
    const printTarget = printPreview.value?.cloneNode(true)
    if (!printTarget) return
    printTarget.classList.remove('tax-invoice-print-source')
    printTarget.classList.add('tax-invoice-print-target')
    document.body.appendChild(printTarget)
    window.addEventListener('afterprint', () => {
      printTarget.remove()
      printCopies.value = []
    }, { once: true })
    window.print()
    await load()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to print tax invoice')
  } finally {
    printing.value = false
  }
}
async function load() { loading.value = true; try { const { data } = await api.get('/api/reinsurance-distribution/policies', { params: params() }); rows.value = data.data || data } catch (e) { toast.error(e.response?.data?.message || 'Failed to load inward facultative records') } finally { loading.value = false } }
watch(() => filters.year, year => { const selected = fiscalYears.value.find(y => String(y.fiscal_year) === String(year)); if (selected) { filters.date_from = selected.start_date?.slice(0, 10) || ''; filters.date_to = automaticToDate(selected) } })
onMounted(async () => { try { const [p, y] = await Promise.all([api.get('/api/products', { params: { per_page: 1000 } }), api.get('/api/fiscal-years', { params: { per_page: 1000 } })]); products.value = p.data.data || p.data; fiscalYears.value = y.data.data || y.data; filters.year = fiscalYears.value.find(x => x.is_default)?.fiscal_year || ''; const selected = fiscalYears.value.find(x => String(x.fiscal_year) === String(filters.year)); filters.date_from = selected?.start_date?.slice(0, 10) || ''; filters.date_to = automaticToDate(selected); await load() } catch { toast.error('Failed to load filters') } })
</script>

<template>
  <AppLayout><AppCard title="Inward Facultative" subtitle="View inward facultative reinsurance records." buttons>
    <template #buttons><AppButton variant="primary" @click="$router.push('/underwriting/inward-facultative/create')">New Inward Policy</AppButton></template>
    <div class="mb-4 grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950 md:grid-cols-5">
      <AppSelect v-model="filters.year" label="Fiscal Year" :options="yearOptions" />
      <AppSelect v-model="filters.department_id" label="Department" :options="departmentOptions" />
      <AppSelect v-model="filters.product_id" label="Class" :options="classOptions" :disabled="!filters.department_id" />
      <AppInput v-model="filters.date_from" type="date" label="Date From" :min="dateMin" :max="dateMax" />
      <AppInput v-model="filters.date_to" type="date" label="Date To" :min="dateMin" :max="dateMax" />
      <div><AppButton variant="primary" :loading="loading" @click="load">Search</AppButton></div>
    </div>
    <AppTable :columns="columns" :rows="tableRows" :loading="loading" sort-field="id" sort-direction="desc" :show-search="true" :search-button="true" :paginate="true" :scroll="true">
      <template #acceptance_sum_insured="{ row }"><span class="whitespace-nowrap">{{ row.acceptance_sum_insured }}</span></template>
      <template #share_premium="{ row }"><span class="whitespace-nowrap">{{ row.share_premium }}</span></template>
      <template #actions="{ row }"><div class="flex gap-1"><AppButton size="sm" variant="secondary" @click="$router.push({ path: '/underwriting/inward-facultative/create', query: { id: row.id } })">Edit</AppButton><AppButton :disabled="Boolean(row.tax_invoice_generated_at)" size="sm" variant="danger" @click="deletePolicy(row)">Delete</AppButton><AppButton size="sm" variant="primary" @click="openInvoice(row.document_no)">{{ row.tax_invoice_generated_at ? 'View VAT Bill' : 'VAT Bill Generate' }}</AppButton></div></template>
    </AppTable>
    <AppTeleport v-model="viewOpen" title="VAT Bill" size="lg">
      <div class="space-y-3">
        <p v-if="sourceError" class="text-sm text-red-600">{{ sourceError }}</p>
        <p v-if="finding" class="text-sm text-slate-500">Loading tax invoice...</p>
        <div v-if="source" class="rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
          <div class="grid gap-2 sm:grid-cols-2">
            <p v-if="source.vat_bill_number || source.policy?.invoice_number"><span class="text-slate-500">VAT Bill No:</span> <strong>{{ source.vat_bill_number || source.policy.invoice_number }}</strong></p>
            <p><span class="text-slate-500">VAT Bill Status:</span> <strong :class="source.is_approved ? 'text-green-600' : 'text-amber-600'">{{ source.is_approved ? (source.tax_invoice_generated_at ? 'VAT Bill generated' : 'Approved - yet to generate VAT Bill') : 'Not approved yet' }}</strong></p>
            <p><span class="text-slate-500">Document No:</span> <strong>{{ source.document_no }}</strong></p>
            <p><span class="text-slate-500">Insured:</span> <strong>{{ source.client?.name || '—' }}</strong></p>
            <p><span class="text-slate-500">Policy:</span> <strong>{{ source.policy_number || '—' }}</strong></p>
            <p><span class="text-slate-500">Status:</span> <strong :class="source.is_approved ? 'text-green-600' : 'text-amber-600'">{{ source.is_approved ? (source.tax_invoice_generated_at ? 'Tax invoice generated' : 'Approved — yet to generate') : 'Not approved yet' }}</strong></p>
          </div>
          <div v-if="source.is_approved" class="mt-4 overflow-x-auto rounded bg-slate-100 p-3 dark:bg-slate-950">
            <div class="tax-invoice-preview mx-auto w-[210mm] bg-white text-gray-950 shadow"><TaxInvoice :data="invoiceData" /></div>
          </div>
        </div>
      </div>
      <template #footer>
        <AppButton variant="ghost" @click="viewOpen = false">Close</AppButton>
        <AppButton v-if="source?.is_approved && !source.tax_invoice_generated_at" variant="primary" :loading="generating" @click="generateVatBill">Generate VAT Bill</AppButton>
        <AppButton v-if="source?.is_approved" variant="secondary" :disabled="!source.tax_invoice_generated_at" :loading="printing" @click="printInvoice">Print / Download VAT Bill</AppButton>
      </template>
    </AppTeleport>
  </AppCard></AppLayout>
  <div v-if="printCopies.length" ref="printPreview" class="tax-invoice-print-source" aria-hidden="true">
    <TaxInvoice v-for="(copy, index) in printCopies" :key="`${index}-${copy.titleText}-${copy.copyLabel}`" :data="invoiceData" :title-text="copy.titleText" :copy-label="copy.copyLabel" :show-receipt="false" />
  </div>
  <AppTeleport v-model="deleteModalOpen" title="Delete Inward Policy" size="sm">
    <p class="text-sm text-gray-600 dark:text-gray-300">Are you sure you want to delete {{ deleteTarget?.document_no || deleteTarget?.policy_number || 'this inward policy' }}?</p>
    <template #footer><AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton><AppButton variant="danger" @click="confirmDeletePolicy">Delete</AppButton></template>
  </AppTeleport>
</template>

<style scoped>
.tax-invoice-preview :deep(.payment-receipt) { display: none; }
.tax-invoice-print-source { position: fixed; top: 0; left: -10000px; width: 210mm; }

@media print {
  @page { size: A4; margin: 8mm 0 !important; }
  :global(body) { margin: 0 !important; }
  :global(body > *:not(.tax-invoice-print-target)) { display: none !important; }
  :global(body *) { visibility: hidden !important; }
  :global(.tax-invoice-print-target), :global(.tax-invoice-print-target *) { visibility: visible !important; }
  :global(.tax-invoice-print-target) { position: static !important; width: 233.3mm !important; height: auto !important; margin: 0 !important; box-shadow: none !important; zoom: 0.9 !important; }
  :global(.tax-invoice-print-target .tax-invoice), :global(.tax-invoice-print-target .payment-receipt) { min-height: 297mm !important; margin: 0 !important; break-inside: avoid !important; page-break-inside: avoid !important; }
  :global(.tax-invoice-print-target .tax-invoice:not(:last-of-type)) { break-after: page !important; page-break-after: always !important; }
  :global(.tax-invoice-print-target .tax-invoice:last-of-type) { break-after: auto !important; page-break-after: auto !important; }
  :global(.tax-invoice-print-target .payment-receipt) { break-before: page !important; page-break-before: always !important; }
}
</style>
