<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const router = useRouter(), route = useRoute(), loading = ref(false), products = ref([]), years = ref([]), clients = ref([]), companies = ref([]), parents = ref([])
const editingId = computed(() => String(route.query.id || ''))
const vatBillGenerated = ref(false)
const isLocked = computed(() => vatBillGenerated.value)
const searches = reactive({ parent: '', company: '', insured: '' })
const form = reactive({ department_id: '', product_id: '', document_type: '51', parent_policy_id: '', ceding_company_id: '', client_id: '', ceding_policy_number: '', closing_no: '', fiscal_year_id: '', policy_number: '', document_no: '', premium_payment_process: '', total_installment: '', installment_number: '', total_sum_insured: '', ceding_company_retention: '', reinsurer_sum_insured: '', our_acceptance_sum_insured: '', original_premium: '', our_share_premium: '', commission_percent: '', commission_amount: '', government_tax: '', government_amount: '', service_charge_percent: '', service_charge_amount: '', net_amount: '', risk_details: '', issue_date_ad: '', effective_date: '', expiry_date: '' })
const amount = value => Number.parseFloat(value) || 0
const rounded = value => Math.round((value + Number.EPSILON) * 100) / 100
const decimalFields = ['total_sum_insured', 'ceding_company_retention', 'reinsurer_sum_insured', 'our_acceptance_sum_insured', 'original_premium', 'our_share_premium', 'commission_percent', 'government_tax', 'service_charge_percent']
function formatDecimal(key) { const value = form[key]; if (value !== '' && value !== null && value !== undefined && Number.isFinite(Number(value))) form[key] = Number(value).toFixed(2) }
function recalculateAmounts() {
  form.commission_amount = rounded(amount(form.our_share_premium) * amount(form.commission_percent) / 100).toFixed(2)
  form.government_amount = rounded(amount(form.commission_amount) * amount(form.government_tax) / 100).toFixed(2)
  form.service_charge_amount = rounded(amount(form.our_share_premium) * amount(form.service_charge_percent) / 100).toFixed(2)
  form.net_amount = rounded(amount(form.our_share_premium) - amount(form.commission_amount) - amount(form.government_amount) - amount(form.service_charge_amount)).toFixed(2)
}
watch(() => [form.our_share_premium, form.commission_percent, form.government_tax, form.service_charge_percent], recalculateAmounts, { immediate: true })
const departmentOptions = computed(() => [...new Map(products.value.map(p => [p.department_id, { value: p.department_id, label: p.department?.name || p.department_name }])).values()])
const classOptions = computed(() => products.value.filter(p => !form.department_id || String(p.department_id) === String(form.department_id)).map(p => ({ value: p.id, label: p.product_name })))
const yearOptions = computed(() => years.value.map(y => ({ value: y.id, label: y.fiscal_year })))
const companyOptions = computed(() => companies.value.filter(c => c.company_origin === 'nepali_general').map(c => ({ value: c.id, label: c.company_name })))
const clientOptions = computed(() => clients.value.map(c => ({ value: c.id, label: c.c_name || c.kyc_name_en || `Client ${c.id}` })))
const parentOptions = computed(() => { const matches = parents.value.filter(p => (!form.department_id || String(p.department_id) === String(form.department_id)) && (!form.product_id || String(p.product_id) === String(form.product_id))).map(p => { const number = [p.policy_number, p.document_no].find(v => v !== null && v !== undefined && !['', '-', '--'].includes(String(v).trim())); const client = p.client_name || 'Uninsured'; return { value: p.id, label: number ? `${number} - ${client}` : client } }); return searches.parent.trim() && !matches.length ? [{ value: '__no_parent_match__', label: 'No matching values', disabled: true }] : matches })
const options = { document: [{ value: '51', label: 'Inward Fresh' }, { value: '52', label: 'Inward Renewal' }, { value: '53', label: 'Inward Additional' }, { value: '54', label: 'Inward Nill' }, { value: '55', label: 'Inward Refund' }, { value: '56', label: 'Inward Cancellation' }], payment: [{ value: 'full', label: 'Full Payment' }, { value: 'installment', label: 'Installment Payment' }] }
const selectedDocCode = computed(() => form.document_type || '')
const policyNumberType = documentType => ({ '51': 'fresh_policy', '52': 'renewal_policy' }[String(documentType)] || 'endorsement')
let policyNumberRequest = 0, documentNumberRequest = 0, parentSearchRequest = 0
watch(() => [form.department_id, form.product_id, form.fiscal_year_id, form.client_id, form.document_type], async ([departmentId, productId, fiscalYearId, clientId, documentType]) => {
  const request = ++policyNumberRequest
  if (editingId.value) return
  form.policy_number = ''
  if (!departmentId || !productId || !fiscalYearId) return
  try {
    const { data } = await api.get('/api/numbering-settings/preview', { params: { type: 'policy', policy_type: policyNumberType(documentType), department_id: departmentId, product_id: productId, fiscal_year_id: fiscalYearId, client_id: clientId || undefined } })
    if (request === policyNumberRequest) form.policy_number = data.policy_number || ''
  } catch (e) {
    if (request === policyNumberRequest) toast.error(e.response?.data?.message || 'Failed to generate inward policy number')
  }
})
watch(() => [form.department_id, form.product_id, form.fiscal_year_id, form.client_id, form.document_type], async ([departmentId, productId, fiscalYearId, clientId, documentType]) => {
  const request = ++documentNumberRequest
  if (editingId.value) return
  form.document_no = ''
  if (!departmentId || !productId || !fiscalYearId) return
  try {
    const { data } = await api.get('/api/numbering-settings/preview', { params: { type: 'document', document_type: 'inward_facultative', inward_document_type: documentType, department_id: departmentId, product_id: productId, fiscal_year_id: fiscalYearId, client_id: clientId || undefined } })
    if (request === documentNumberRequest) form.document_no = data.document_no || ''
  } catch (e) {
    if (request === documentNumberRequest) toast.error(e.response?.data?.message || 'Failed to generate inward document number')
  }
})
async function searchParentPolicies(term) {
  searches.parent = String(term || '')
  const request = ++parentSearchRequest

  // vue3-select-component resets its search text after an option is selected.
  // Keep the loaded options in that case; clearing them makes the selected
  // parent disappear immediately and prevents the value from being selected.
  if (!searches.parent.trim()) return

  try {
    const { data } = await api.get('/api/reinsurance-distribution/policies', { params: { search: searches.parent.trim(), document_type: 'inward', department_id: form.department_id || undefined, product_id: form.product_id || undefined } })
    if (request === parentSearchRequest) parents.value = data.data || data
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to search parent policies')
  }
}
let companySearchRequest = 0, clientSearchRequest = 0
async function searchCompanies(term) { searches.company = String(term || ''); const request = ++companySearchRequest; if (!searches.company.trim()) return; try { const { data } = await api.get('/api/reinsurance-companies', { params: { search: searches.company.trim(), company_origin: 'nepali_general', per_page: 50 } }); if (request === companySearchRequest) companies.value = data.data || data } catch (e) { toast.error(e.response?.data?.message || 'Failed to search ceding companies') } }
async function searchClients(term) { searches.insured = String(term || ''); const request = ++clientSearchRequest; if (!searches.insured.trim()) return; try { const { data } = await api.get('/api/policy/clients', { params: { search: searches.insured.trim(), per_page: 50 } }); if (request === clientSearchRequest) clients.value = data.data || data } catch (e) { toast.error(e.response?.data?.message || 'Failed to search insured customers') } }
async function save() { if (isLocked.value) return toast.error('VAT Bill has been generated; this inward policy is locked.'); loading.value = true; try { const fields = { ...form }; fields.ceding_company = companies.value.find(c => String(c.id) === String(form.ceding_company_id))?.company_name || ''; fields.document_type_label = options.document.find(x => x.value === form.document_type)?.label || ''; const payload = { ...form, auto_generate_policy_number: !editingId.value, policy_period_from: form.effective_date, policy_period_to: form.expiry_date, fields }; if (editingId.value) await api.put(`/api/reinsurance/inward-facultative/${editingId.value}`, payload); else await api.post('/api/reinsurance/inward-facultative', payload); toast.success(editingId.value ? 'Inward policy updated' : 'Inward policy saved'); router.push('/underwriting/inward-facultative') } catch (e) { toast.error(e.response?.data?.message || 'Failed to save inward policy') } finally { loading.value = false } }
function fillEditForm(policy) { vatBillGenerated.value = Boolean(policy.tax_invoice_generated_at); const data = typeof policy.policy_data === 'string' ? JSON.parse(policy.policy_data || '{}') : (policy.policy_data || {}); Object.assign(form, data, { department_id: policy.department_id || '', product_id: policy.product_id || '', document_type: String(policy.document_type || '51'), parent_policy_id: policy.parent_policy_id || '', client_id: policy.client_id || '', fiscal_year_id: policy.fiscal_year_id || '', policy_number: policy.policy_number || '', document_no: policy.document_no || '', issue_date_ad: String(policy.issue_date_ad || '').slice(0, 10), effective_date: String(policy.policy_period_from || '').slice(0, 10), expiry_date: String(policy.policy_period_to || '').slice(0, 10), ceding_company_id: data.ceding_company_id || '' }); decimalFields.forEach(formatDecimal) }
onMounted(async () => { try { const [p, y, c, r, parentsResponse] = await Promise.all([api.get('/api/products', { params: { per_page: 1000 } }), api.get('/api/fiscal-years', { params: { per_page: 1000 } }), api.get('/api/policy/clients', { params: { per_page: 1000 } }), api.get('/api/reinsurance-companies', { params: { per_page: 1000 } }), api.get('/api/reinsurance-distribution/policies', { params: { per_page: 1000, document_type: 'inward' } })]); products.value = p.data.data || p.data; years.value = y.data.data || y.data; clients.value = c.data.data || c.data; companies.value = r.data.data || r.data; parents.value = parentsResponse.data.data || parentsResponse.data; form.fiscal_year_id = years.value.find(x => x.is_default)?.id || years.value[0]?.id || ''; if (editingId.value) { const policy = parents.value.find(x => String(x.id) === editingId.value); if (policy) fillEditForm(policy) } } catch (e) { toast.error(e.response?.data?.message || 'Failed to load form options') } })
</script>

<template>
  <AppLayout><AppCard :title="editingId ? 'Edit Inward Policy' : 'New Inward Policy'" subtitle="Enter and save inward facultative policy details." buttons>
    <template #buttons><AppButton variant="secondary" @click="router.push('/underwriting/inward-facultative')">Back</AppButton></template>
    <p v-if="isLocked" class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">VAT Bill generated. This inward policy is locked and cannot be edited.</p>
    <fieldset :disabled="isLocked" class="grid grid-cols-1 gap-3 md:grid-cols-3">
      <AppSelect v-model="form.department_id" label="Department" :options="departmentOptions" :disabled="isLocked" />
      <AppSelect v-model="form.product_id" label="Class" :options="classOptions" :disabled="isLocked || !form.department_id" />
      <div class="contents"><AppSelect v-model="form.document_type" label="Document Type" :options="options.document" :disabled="isLocked" /><AppInput :model-value="selectedDocCode" label="Document Code" disabled readonly /></div>
      <AppInput v-model="form.policy_number" label="Inward Policy Number" disabled readonly />
      <AppInput v-model="form.document_no" label="Inward Document Number" disabled readonly />
      <AppSelect v-model="form.parent_policy_id" label="Parent Policy" :options="parentOptions" :disabled="isLocked" search-placeholder="Type policy, document, insured, department, or class" @search="searchParentPolicies" />
      <AppSelect v-model="form.ceding_company_id" label="Ceding Company" :options="companyOptions" :disabled="isLocked" search-placeholder="Type company name" @search="searchCompanies" />
      <AppSelect v-model="form.client_id" label="Insured Name" :options="clientOptions" :disabled="isLocked" search-placeholder="Type customer name" @search="searchClients" />
      <AppInput v-model="form.ceding_policy_number" label="Policy Number" />
      <AppInput v-model="form.closing_no" label="Closing No." />
      <AppSelect v-model="form.fiscal_year_id" label="Policy Fiscal Year" :options="yearOptions" :disabled="isLocked" />
      <AppSelect v-model="form.premium_payment_process" label="Premium Payment Process" :options="options.payment" :disabled="isLocked" />
      <AppInput v-if="form.premium_payment_process === 'installment'" v-model="form.total_installment" type="number" label="Total Installment" />
      <AppInput v-if="form.premium_payment_process === 'installment'" v-model="form.installment_number" type="number" label="Installment Number" />
      <AppInput v-model="form.total_sum_insured" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('total_sum_insured')" label="Total Sum Insured" />
      <AppInput v-model="form.ceding_company_retention" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('ceding_company_retention')" label="Ceding Company's Retention" />
      <AppInput v-model="form.reinsurer_sum_insured" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('reinsurer_sum_insured')" label="Reinsurer Sum Insured" />
      <AppInput v-model="form.our_acceptance_sum_insured" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('our_acceptance_sum_insured')" label="Our Acceptance Sum Insured" />
      <AppInput v-model="form.original_premium" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('original_premium')" label="Original Premium" />
      <AppInput v-model="form.our_share_premium" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('our_share_premium')" label="Our Share of Premium" />
      <AppInput v-model="form.commission_percent" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('commission_percent')" label="Commission %" />
      <AppInput v-model="form.commission_amount" type="number" label="Commission Amount" disabled readonly />
      <AppInput v-model="form.government_tax" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('government_tax')" label="Government Tax %" />
      <AppInput v-model="form.government_amount" type="number" label="Government Tax Amount" disabled readonly />
      <AppInput v-model="form.service_charge_percent" type="number" :decimals="2" placeholder="0.00" @blur="formatDecimal('service_charge_percent')" label="Service Charge %" />
      <AppInput v-model="form.service_charge_amount" type="number" label="Service Charge Amount" disabled readonly />
      <AppInput v-model="form.net_amount" type="number" label="Net Amount" disabled readonly />
      <div class="md:col-span-3"><label class="mb-1 block text-sm font-medium">Risk Details</label><textarea v-model="form.risk_details" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-900" /></div>
      <AppInput v-model="form.issue_date_ad" type="date" label="Issue Date" />
      <AppInput v-model="form.effective_date" type="date" label="Effective Date" />
      <AppInput v-model="form.expiry_date" type="date" label="Expiry Date" />
    </fieldset>
    <div class="mt-6 flex justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-700"><AppButton variant="secondary" @click="router.push('/underwriting/inward-facultative')">Cancel</AppButton><AppButton variant="primary" :loading="loading" :disabled="isLocked" @click="save">{{ editingId ? 'Update' : 'Save' }}</AppButton></div>
  </AppCard></AppLayout>
</template>
