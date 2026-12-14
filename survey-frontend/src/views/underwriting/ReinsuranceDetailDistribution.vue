<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import { Loader2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import FacultativeOfferPreview from './FacultativeOfferPreview.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { buildDetail } from '@/lib/treatyDistribution'

const props = defineProps({ policy: { type: Object, required: true }, year: { type: String, default: '' }, placements: { type: Array, required: true }, extras: { type: Array, required: true } })
const auth = useAuthStore()
// This policy's own copy of the shares, edited here and saved by the parent.
// The Share Distribution setup is only read, never written.
const isFacultative = name => /^\s*facultative/i.test(name || '')
const companies = ref([])
onMounted(async () => {
  try {
    const { data } = await api.get('/api/reinsurance-companies', { params: { per_page: 200 } })
    // Reinsurers only; same broker rule as the Share Distribution page.
    companies.value = (data.data || data).filter(c => (c.party_type
      || (`${c.company_type} ${c.company_origin}`.includes('broker') ? 'broker' : 'reinsurer')) === 'reinsurer')
  } catch {
    toast.error('Failed to load reinsurance companies')
  }
})
let lastId = Date.now()
const nextId = () => ++lastId
// Copy the setup shares for placements this policy has no saved rows for.
function seed() {
  buildDetail(props.placements, shares.value, props.policy.sum_insured, props.policy.premium).sections
    .filter(section => !props.extras.some(e => extraMatchesSection(e, section)))
    .forEach(section => section.rows.forEach(r => props.extras.push({
      id: nextId(), local: true, treaty_type: section.name, type: section.calculationType,
      company: { company_name: r.company }, share_percent: r.share, commission_percent: r.rate,
    })))
}
const extraMatchesSection = (extra, section) => {
  const type = String(extra.type || extra.calculation_type || 'Premium').trim().toLowerCase()
  return extra.treaty_type === section.name
    && (type === 'all' || type === String(section.calculationType || 'Premium').trim().toLowerCase())
}
const isSelectable = key => {
  const name = extraOf(key)?.company.company_name
  return name === '' || companies.value.some(c => c.company_name === name)
}
const sumInsuredDrafts = ref({})
const sumInsuredValue = row => Object.prototype.hasOwnProperty.call(sumInsuredDrafts.value, row.key)
  ? sumInsuredDrafts.value[row.key]
  : row.sumInsured.toFixed(2)
const updateSumInsuredDraft = (row, event) => { sumInsuredDrafts.value[row.key] = event.target.value }
function setSumInsured(section, row) {
  const value = props.placements.find(p => p.sequence === section.sequence)?.value
  if (!value) return
  const available = Math.max(0, 100 - (section.total.share - row.share))
  let sumInsured = Number(sumInsuredDrafts.value[row.key])
  if (!Number.isFinite(sumInsured)) sumInsured = 0
  let share = Math.max(0, sumInsured / value * 100)
  if (share > available + 0.000001) {
    share = available
    toast.error(`Only ${format(value * available / 100)} is available.`, { id: 'share-limit' })
  }
  extraOf(row.key).share_percent = share
  delete sumInsuredDrafts.value[row.key]
}
const expandedSections = ref({})
const addShare = section => {
  expandedSections.value[section.sequence] = true
  props.extras.push({
    id: nextId(), local: true, added: true, treaty_type: section.name, type: section.calculationType,
    company: { company_name: '' },
    share_percent: Number(Math.max(0, 100 - section.total.share).toFixed(4)) || '', commission_percent: 0,
  })
}
const removeShare = (id, section) => {
  props.extras.splice(props.extras.findIndex(e => e.id === id), 1)
  const current = buildDetail(props.placements, props.extras, props.policy.sum_insured, props.policy.premium)
    .sections.find(item => item.sequence === section.sequence)
  if (!current?.rows.length) expandedSections.value[section.sequence] = false
}
const extraOf = key => props.extras.find(e => e.id === key)
const hasUnallocated = section => Number(section.total.share || 0) < 99.995
// Caps an entry at what the other shares in the section leave free.
function setShare(section, row, event) {
  const extra = extraOf(row.key)
  const available = Number(Math.max(0, 100 - (section.total.share - row.share)).toFixed(4))
  let value = event.target.value
  if (value !== '' && (Number(value) > available || Number(value) < 0)) {
    value = Number(value) < 0 ? 0 : available
    event.target.value = value
    toast.error(`Only ${available}% is available.`, { id: 'share-limit' })
  }
  extra.share_percent = value
}

const shares = ref([]), loading = ref(false), sendingOfferKey = ref(null), offerPreview = ref(null), offerPreviewOpen = ref(false)
const isSectionExpanded = sequence => Boolean(expandedSections.value[sequence])
const toggleSection = sequence => { expandedSections.value[sequence] = !isSectionExpanded(sequence) }
const emailSubject = ref(''), emailMessage = ref(''), attachOfferPdf = ref(false)
const detail = computed(() => buildDetail(props.placements, props.extras, props.policy.sum_insured, props.policy.premium))
const detailGroups = computed(() => {
  const groups = new Map()
  detail.value.sections.forEach(section => {
    const type = section.calculationType || 'Premium'
    if (!groups.has(type)) groups.set(type, [])
    groups.get(type).push(section)
  })
  return [...groups].map(([name, sections]) => ({
    name,
    sections,
    total: ['sumInsured', 'premium', 'commission', 'tds', 'net'].reduce((total, key) => ({
      ...total, [key]: sections.reduce((sum, section) => sum + Number(section.total[key] || 0), 0),
    }), {}),
  }))
})
const hasOfferActions = computed(() => detail.value.sections.some(section => isFacultative(section.name) && section.rows.some(row => extraOf(row.key))))

// Tiny float leftovers are shown as "-".
const format = v => (Math.abs(v || 0) < 0.005 ? '-' : v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
const percent = v => (v ? Number(v.toFixed(4)) : '-')
const commissionPercent = rows => percent(rows.reduce((sum, row) => sum + Number(row.rate || 0), 0))
const emailMoney = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const companyFor = row => companies.value.find(c => c.company_name === extraOf(row.key)?.company?.company_name)
const companyAddressFor = company => {
  const foreignAddress = [company.foreign_full_address, company.foreign_city, company.foreign_country].filter(Boolean).join(', ')
  if (foreignAddress) return foreignAddress
  const provinceNames = ['', 'Koshi', 'Madhesh', 'Bagmati', 'Gandaki', 'Lumbini', 'Karnali', 'Sudurpashchim']
  return company.location_name || [
    company.tole || company.ward_no ? `${company.tole || ''}-${company.ward_no || ''}` : '', company.district?.name,
    provinceNames[Number(company.province_id)] || '',
  ].filter(Boolean).join(', ') || '-'
}
const policyPremium = key => Number(props.policy.premium_components?.[key] || 0)
function openOfferPreview(row) {
  const extra = extraOf(row.key), company = companyFor(row)
  if (!extra?.company?.company_name) return toast.error('Select a company first.')
  if (!company) return toast.error('Selected company could not be found.')
  const retention = detail.value.sections.find(section => /^retention/i.test(section.name))
  offerPreview.value = {
    row, company, companyAddress: companyAddressFor(company),
    refNo: props.policy.document_no || props.policy.policy_number || '-',
    insured: props.policy.client_name || props.policy.client?.c_name || '-',
    riskCovered: props.policy.policy_data?.risk_covered || props.policy.risk_covered
      || props.policy.policy_data?.type_of_coverage || props.policy.type_of_coverage
      || props.policy.policy_data?.risk_type || props.policy.risk_type || props.policy.type_of_insurance || '-',
    retention: retention?.total.sumInsured || 0,
    periodFrom: props.policy.policy_period_from || '-', periodTo: props.policy.policy_period_to || '-',
    totalPremium: Number(props.policy.premium || 0),
    personalAccident: policyPremium('pa'), rsdMdSt: policyPremium('rsd_md_st'), thirdParty: policyPremium('third_party'),
    senderName: auth.user?.name || '',
    senderRole: (auth.user?.role_names?.join(', ') || auth.user?.role || '').replace(/_/g, ' '),
  }
  emailSubject.value = 'Facultative Reinsurance Offer'
  emailMessage.value = [
    `To: ${offerPreview.value.company.company_name}`,
    offerPreview.value.companyAddress,
    '',
    `Ref No.: ${offerPreview.value.refNo}`,
    new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }).format(new Date()),
    '',
    'Dear Sir,',
    'We are pleased to offer Period Extension facultative Re-Insurance as below.',
    '',
    `Insured: ${offerPreview.value.insured}`,
    `Policy From: ${offerPreview.value.periodFrom}`,
    `Policy To: ${offerPreview.value.periodTo}`,
    `Total Premium: NRs. ${emailMoney(offerPreview.value.totalPremium)}`,
    `Personal Accident: NRs. ${emailMoney(offerPreview.value.personalAccident)}`,
    `RSD/MD/ST: NRs. ${emailMoney(offerPreview.value.rsdMdSt)}`,
    `Third Party: NRs. ${emailMoney(offerPreview.value.thirdParty)}`,
    `Risk Covered: ${offerPreview.value.riskCovered}`,
    `Sum Insured: NRs. ${emailMoney(row.sumInsured)}`,
    `Our Retention: NRs. ${emailMoney(offerPreview.value.retention)}`,
    `Facultative Offered: NRs. ${emailMoney(row.sumInsured)}`,
    `Gross Premium: NRs. ${emailMoney(row.premium)}`,
    `Period: ${offerPreview.value.periodFrom} to ${offerPreview.value.periodTo}`,
    `Rate: @ ${row.rate ?? '-'}%`,
    `RI Commission: ${row.rate ?? '-'}% including all Service Charges`,
    '',
    'Thanking You',
    '',
    offerPreview.value.senderName,
    ...(offerPreview.value.senderRole ? [offerPreview.value.senderRole] : []),
    'Reinsurance Department',
  ].join('\n')
  attachOfferPdf.value = false
  offerPreviewOpen.value = true
}
async function sendOffer() {
  const preview = offerPreview.value
  if (!preview) return
  if (!emailSubject.value.trim() || !emailMessage.value.trim()) return toast.error('Subject and message are required.')
  const { row, company } = preview
  sendingOfferKey.value = row.key
  try {
    await api.post('/api/reinsurance-distributions/facultative-offer', {
      policy_id: props.policy.id, company_id: company.id, year: props.year,
      share_percent: row.share, sum_insured: row.sumInsured, premium: row.premium,
      risk_covered: preview.riskCovered, period_from: preview.periodFrom, period_to: preview.periodTo,
      total_premium: preview.totalPremium, personal_accident: preview.personalAccident,
      rsd_md_st: preview.rsdMdSt, third_party: preview.thirdParty,
      our_retention: preview.retention, ri_commission_rate: row.rate,
      subject: emailSubject.value, message: emailMessage.value, as_pdf: attachOfferPdf.value,
    })
    toast.success(`Offer sent to ${company.company_name}`)
    offerPreviewOpen.value = false
  } catch (e) { toast.error(e.response?.data?.message || 'Failed to send offer') }
  finally { sendingOfferKey.value = null }
}

let request = 0
watch(() => [props.policy.department_id, props.policy.product_id, props.year], async () => {
  const current = ++request
  loading.value = true
  shares.value = []
  try {
    const { data } = await api.get('/api/reinsurance-share-distributions', { params: { department_id: props.policy.department_id, product_id: props.policy.product_id, year: props.year } })
    if (current === request) {
      shares.value = data.data || data
      seed()
    }
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to load share distribution')
  } finally {
    if (current === request) loading.value = false
  }
}, { immediate: true })
</script>

<template>
  <div class="mt-6">
    <h3 class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">Detail Reinsurance Distribution</h3>
    <div v-if="loading" class="flex min-h-32 items-center justify-center"><Loader2 class="h-7 w-7 animate-spin text-indigo-600" /></div>
    <div v-else class="overflow-x-auto">
      <table class="detail-table w-full border-collapse text-xs">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th v-for="heading in ['Sequence', 'Placement', 'Company', 'Share %', 'Sum Insured', 'Premium', 'Commission %', 'Commission', 'TDS', 'Net Commission']" :key="heading">{{ heading }}</th>
            <th v-if="hasOfferActions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="group in detailGroups" :key="group.name">
            <tr>
              <td :colspan="hasOfferActions ? 11 : 10" class="bg-indigo-50 px-3 py-2 text-left font-semibold text-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-200">
                {{ group.name }} Calculation
              </td>
            </tr>
            <template v-for="section in group.sections" :key="section.sequence">
            <template v-if="isSectionExpanded(section.sequence)">
              <tr v-for="(row, index) in section.rows" :key="row.key">
                <td v-if="!index" :rowspan="section.rows.length + 1" class="text-center">{{ section.sequence }}</td>
                <td v-if="!index" :rowspan="section.rows.length + 1">{{ section.name }}</td>
                <td>
                <div v-if="(isFacultative(section.name) || extraOf(row.key)?.added) && isSelectable(row.key)" class="flex items-center gap-1">
                  <select v-model="extraOf(row.key).company.company_name" class="detail-input">
                    <option value="">Select company</option>
                    <option v-for="c in companies" :key="c.id" :value="c.company_name">{{ c.company_name }}</option>
                  </select>
                   <button type="button" class="text-red-600" title="Remove" @click="removeShare(row.key, section)">✕</button>
                </div>
                <template v-else>{{ row.company }}</template>
                </td>
              <td class="text-center">
                <input v-if="extraOf(row.key)" :value="extraOf(row.key).share_percent === '' ? '' : Number(row.share.toFixed(6))" @change="setShare(section, row, $event)" type="number" min="0" max="100" step="any" class="detail-input w-20 text-right" />
                <template v-else>{{ percent(row.share) }}</template>
              </td>
              <td class="text-right">
                <input v-if="extraOf(row.key)" :value="sumInsuredValue(row)" type="number" min="0" step="any" class="detail-input w-32 text-right" @input="updateSumInsuredDraft(row, $event)" @blur="setSumInsured(section, row)" />
                <template v-else>{{ format(row.sumInsured) }}</template>
              </td>
              <td class="text-right">{{ format(row.premium) }}</td>
              <td class="text-right">
                <input v-if="extraOf(row.key)" v-model.number="extraOf(row.key).commission_percent" type="number" min="0" max="100" step="any" class="detail-input w-16 text-right" />
                <template v-else>{{ percent(row.rate) }}</template>
              </td>
              <td class="text-right">{{ format(row.commission) }}</td>
              <td class="text-right">{{ format(row.tds) }}</td>
              <td class="text-right">{{ format(row.net) }}</td>
              <td v-if="hasOfferActions" class="text-center">
                <AppButton v-if="isFacultative(section.name) && extraOf(row.key)" type="button" size="sm" variant="primary" :disabled="!extraOf(row.key)?.company?.company_name" @click="openOfferPreview(row)">Send Offer</AppButton>
              </td>
              </tr>
            </template>
            <tr class="font-semibold">
              <template v-if="!isSectionExpanded(section.sequence)">
                <td class="text-center">{{ section.sequence }}</td>
                <td>{{ section.name }}</td>
              </template>
              <td>
                <div class="flex items-center gap-3 whitespace-nowrap">
                  <span>Total</span>
                  <span class="ml-auto inline-flex items-center gap-3">
                    <button v-if="hasUnallocated(section)" type="button" class="text-indigo-600 underline" @click="addShare(section)">+ Add share</button>
                    <button v-if="section.rows.length" type="button" class="text-indigo-600 underline" @click="toggleSection(section.sequence)">
                      {{ isSectionExpanded(section.sequence) ? 'Hide details' : 'See details' }}
                    </button>
                  </span>
                </div>
                <span v-if="!section.rows.length || section.unallocated >= 0.005" class="block font-normal text-amber-600">
                  {{ section.rows.length ? 'Shares below 100%' : 'No share distribution set' }}<template v-if="section.unallocated >= 0.005">: {{ format(section.unallocated) }} unallocated</template>
                </span>
              </td>
              <td class="text-center">{{ percent(section.total.share) }}</td>
              <td class="text-right">{{ format(section.total.sumInsured) }}</td>
              <td class="text-right">{{ format(section.total.premium) }}</td>
              <td class="text-center">{{ commissionPercent(section.rows) }}</td>
              <td class="text-right">{{ format(section.total.commission) }}</td>
              <td class="text-right">{{ format(section.total.tds) }}</td>
               <td class="text-right">{{ format(section.total.net) }}</td><td v-if="hasOfferActions" />
            </tr>
            <template v-if="section.summary && isSectionExpanded(section.sequence)">
              <tr class="font-semibold">
                <td /><td /><td /><td />
                <td class="text-right">{{ format(section.summary.sumInsured) }}</td>
                <td class="text-right">{{ format(section.summary.premium) }}</td>
                <td class="text-center">{{ commissionPercent(section.rows) }}</td>
                <td class="text-right">{{ format(section.summary.commission) }}</td>
                <td class="text-right">{{ format(section.summary.tds) }}</td>
                 <td class="text-right">{{ format(section.summary.net) }}</td><td v-if="hasOfferActions" />
              </tr>
              <tr class="font-semibold">
                <td /><td /><td /><td />
                <td class="text-right">{{ format(section.summary.remainingSumInsured) }}</td>
                <td class="text-right">{{ format(section.summary.remainingPremium) }}</td>
                <td /><td /><td /><td /><td v-if="hasOfferActions" />
              </tr>
            </template>
            </template>
            <tr class="font-semibold bg-indigo-50/50 dark:bg-indigo-950/20">
              <td colspan="4" class="text-right">Grand Total</td>
              <td class="text-right">{{ format(group.total.sumInsured) }}</td>
              <td class="text-right">{{ format(group.total.premium) }}</td>
              <td class="text-center">{{ commissionPercent(group.sections.flatMap(section => section.rows)) }}</td>
              <td class="text-right">{{ format(group.total.commission) }}</td>
              <td class="text-right">{{ format(group.total.tds) }}</td>
              <td class="text-right">{{ format(group.total.net) }}</td>
              <td v-if="hasOfferActions" />
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
  <AppTeleport v-model="offerPreviewOpen" title="Facultative Reinsurance Offer Preview" size="xl">
    <div v-if="offerPreview" class="grid gap-4 lg:grid-cols-2">
      <div class="min-w-0">
        <p class="mb-3 break-all text-sm text-gray-600 dark:text-gray-300">To: {{ offerPreview.company.email || offerPreview.company.foreign_email || 'No company email found' }}</p>
        <AppInput v-model="emailSubject" label="Subject" required />
        <label class="mt-3 block text-sm font-medium text-gray-700 dark:text-gray-200">Message</label>
        <textarea v-model="emailMessage" rows="12" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800" />
        <label class="mt-3 flex items-center gap-2 text-sm">
          <input v-model="attachOfferPdf" type="checkbox" class="h-4 w-4" />
          Attach the offer as a PDF
        </label>
      </div>
      <div class="min-w-0">
        <FacultativeOfferPreview :offer="offerPreview" />
      </div>
    </div>
    <template #footer>
      <AppButton variant="secondary" :disabled="sendingOfferKey !== null" @click="offerPreviewOpen = false">Cancel</AppButton>
      <AppButton variant="primary" :loading="sendingOfferKey !== null" @click="sendOffer">Send to Email</AppButton>
    </template>
  </AppTeleport>
</template>

<style scoped>
.detail-table th, .detail-table td { border: 1px solid #9ca3af; padding: 0.375rem 0.5rem; }
.detail-input { border: 1px solid #9ca3af; border-radius: 0.25rem; padding: 0.125rem 0.25rem; background: transparent; }
</style>
