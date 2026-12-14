<template>
    <AppCard title="Underwriting KYC" subtitle="Manage customer KYC and policy workflow." buttons>
      <template #buttons>
        <AppButton variant="success" size="sm" @click="openCreateCustomer">+ Create Customer</AppButton>
      </template>
    <AppTable :columns="columns" :rows="clients" :loading="loading" :show-search="true" :search-button="true" :paginate="true"
    :server-side="true" :total-rows="total" sort-field="id" sort-direction="desc"
    @search="onSearch" @page-change="onPageChange">
        <template #kyc_status="{ row }">
          <span
            :class="['inline-block rounded-full px-2 py-0.5 text-[10px] font-medium', statusClass(row.kyc_status_label)]"
          >
            {{ row.kyc_status_label || (row.kyc_detail_count > 0 ? 'Started' : 'Remaining') }}
          </span>
        </template>
        <template #active_status="{ row }">
          <span :class="statusClass(row.active_status === 'deactive' ? 'Deactive' : 'Active')">
            {{ row.active_status === 'deactive' ? 'Deactive' : 'Active' }}
          </span>
        </template>
        <template #customer_status="{ row }">
          <span :class="statusClass(row.customer_status === 'disabled' ? 'Disabled' : 'Active')">
            {{ row.customer_status === 'disabled' ? 'Disabled' : 'Active' }}
          </span>
        </template>
        <template #c_address="{ row }">
          <span class="block max-w-[220px] whitespace-normal break-words leading-4 line-clamp-2">{{ row.c_address || '—' }}</span>
        </template>
        <template #customer_type="{ row }">{{ row.customer_type || '' }}</template>
        <template #email_id="{ row }">{{ row.email_id || '' }}</template>
        <template #citizenship_number="{ row }">{{ row.citizenship_number || '' }}</template>
        <template #national_id="{ row }">{{ row.national_id || '' }}</template>
        <template #actions="{ row }">
          <div class="flex justify-end gap-2">
            <AppButton v-if="row.policies_count > 0" variant="outline" color="indigo" size="sm" @click="openPolicies(row)">View Policy</AppButton>
            <AppButton variant="outline" color="green" size="sm" @click="router.push(`/underwriting/clients/${row.id}/manage`)">Manage KYC</AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>

    <AppTeleport v-model="showPolicies" :title="`${selectedClient?.c_name || 'Client'} Policies`" size="lg">
      <AppTable :columns="policyColumns" :rows="policies" :loading="policyLoading" :paginate="false">
        <template #department_name="{ row }">{{ row.department_name || '—' }}</template>
        <template #product_name="{ row }">{{ row.product_name || row.product_code || '—' }}</template>
        <template #vehicle_number="{ row }">{{ row.vehicle_number || '—' }}</template>
        <template #policy_period_from="{ row }">{{ formatDate(row.policy_period_from) }}</template>
        <template #policy_period_to="{ row }">{{ formatDate(row.policy_period_to) }}</template>
        <template #remaining_days="{ row }">{{ remainingDays(row.policy_period_to) }} days</template>
        <template #policy_status="{ row }">
          <span :class="policyStatus(row) === 'Active' ? 'text-green-600' : policyStatus(row) === 'Expired' ? 'text-red-600' : 'text-amber-600'">
            {{ policyStatus(row) }}
          </span>
        </template>
        <template #actions="{ row }">
          <AppButton variant="outline" color="indigo" size="sm" @click="viewPolicy(row)">View</AppButton>
        </template>
      </AppTable>
    </AppTeleport>

    <Teleport to="body">
      <iframe
        v-if="scheduleViewSrc"
        ref="scheduleViewFrame"
        :key="scheduleViewSrc"
        :src="scheduleViewSrc"
        title="View policy schedule"
        class="fixed inset-0 z-[100] h-full w-full border-0"
        :class="scheduleViewRequested && scheduleViewReady ? '' : 'pointer-events-none opacity-0'"
      />
    </Teleport>
    <AppTeleport :model-value="scheduleViewRequested && !scheduleViewReady" title="View Policy Schedule" size="sm" @close="closeScheduleView">
      <p class="text-sm text-slate-500">Preparing policy schedule…</p>
      <template #footer><AppButton variant="ghost" @click="closeScheduleView">Cancel</AppButton></template>
    </AppTeleport>
</template>

<script setup>
import { ref, onMounted, onActivated, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useClientKycStore } from '@/stores/clientKyc'

defineOptions({ name: '/underwriting/kyc' })

const router = useRouter()
const newClientStore = useClientKycStore('new')
const clients = ref([])
const loading = ref(true)

const total = ref(0)
const page = ref(1)
const pageSize = ref(10)
const searchQuery = ref('')
const showPolicies = ref(false)
const policyLoading = ref(false)
const policies = ref([])
const selectedClient = ref(null)
const scheduleViewSrc = ref('')
const scheduleViewFrame = ref(null)
const scheduleViewRequested = ref(false)
const scheduleViewReady = ref(false)

const columns = [
  { key: 'id', label: 'ID', sortable: false },
  { key: 'c_name', label: 'Name', sortable: false },
  { key: 'name_np', label: 'Nepali Name', sortable: false },
  { key: 'c_phone', label: 'Phone', sortable: false },
  { key: 'email_id', label: 'Email ID', sortable: false },
  { key: 'c_address', label: 'Address', sortable: false },
  { key: 'customer_type', label: 'Customer Type', sortable: false },
  { key: 'citizenship_number', label: 'Citizenship Number', sortable: false },
  { key: 'national_id', label: 'National ID', sortable: false },
  { key: 'pan_vat_no', label: 'PAN No.', sortable: false },
  { key: 'kyc_status', label: 'KYC Status', sortable: false, align: 'center' },
  { key: 'active_status', label: 'Policy Status', sortable: false, align: 'center' },
  { key: 'customer_status', label: 'Customer Status', sortable: false, align: 'center' },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const policyColumns = [
  { key: 'department_name', label: 'Department', sortable: false },
  { key: 'product_name', label: 'Class', sortable: false },
  { key: 'vehicle_number', label: 'Vehicle Number', sortable: false },
  { key: 'policy_period_from', label: 'Start Date', sortable: false },
  { key: 'policy_period_to', label: 'End Date', sortable: false },
  { key: 'remaining_days', label: 'Remaining', sortable: false },
  { key: 'policy_status', label: 'Status', sortable: false },
  { key: 'actions', label: 'Action', sortable: false, align: 'right' },
]

function statusClass(status) {
  if (status === 'Active') return 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400'
  if (status === 'Deactive') return 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
  if (status === 'Verified') return 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400'
  if (status === 'Completed') return 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
  if (status === 'Pending') return 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'
  if (status === 'Started') return 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400'
  return 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
}

async function loadClients() {
  loading.value = true
  try {
    const { data } = await api.get('/api/clients/kyc-list', {
      params: { page: page.value, per_page: pageSize.value, search: searchQuery.value || undefined }
    })
    clients.value = data.data || data
    total.value = data.total ?? clients.value.length
  } finally {
    loading.value = false
  }
}

function onSearch(query) {
  searchQuery.value = query || ''
  page.value = 1
  loadClients()
}

function onPageChange({ page: p, pageSize: ps }) {
  page.value = p
  pageSize.value = ps
  loadClients()
}

async function openPolicies(client) {
  selectedClient.value = client
  showPolicies.value = true
  policyLoading.value = true
  try {
    const { data } = await api.get('/api/policies', { params: { client_id: client.id, per_page: 1000 } })
    policies.value = data.data || data || []
  } finally {
    policyLoading.value = false
  }
}

function viewPolicy(policy) {
  showPolicies.value = false
  closeScheduleView()
  const path = `/underwriting/clients/${selectedClient.value.id}/policy/${policy.product_code}`
  const query = new URLSearchParams({
    document_no: policy.document_no || '',
    policy_id: String(policy.id),
    auto_print: '1',
  })
  window.addEventListener('message', onScheduleViewMessage)
  scheduleViewSrc.value = `${router.resolve(path).href}?${query}`
  scheduleViewRequested.value = true
}

function onScheduleViewMessage({ origin, source, data }) {
  if (origin !== window.location.origin || source !== scheduleViewFrame.value?.contentWindow || data?.type !== 'policy-print') return
  if (data.status === 'ready') {
    scheduleViewReady.value = true
  } else if (data.status === 'error') {
    toast.error(data.message || 'Failed to load policy schedule')
    closeScheduleView()
  } else if (data.status === 'close') {
    closeScheduleView()
  }
}

function closeScheduleView() {
  window.removeEventListener('message', onScheduleViewMessage)
  scheduleViewSrc.value = ''
  scheduleViewRequested.value = false
  scheduleViewReady.value = false
}

function formatDate(value) {
  return value ? new Date(`${value}T00:00:00`).toLocaleDateString() : '—'
}

function remainingDays(value) {
  if (!value) return 0
  const end = new Date(`${value}T23:59:59`)
  return Math.max(0, Math.ceil((end - new Date()) / 86400000))
}

function policyStatus(policy) {
  if (policy.policy_cancelled) return 'Cancelled'
  return remainingDays(policy.policy_period_to) === 0 ? 'Expired' : 'Active'
}

function openCreateCustomer() {
  newClientStore.resetClientState()
  newClientStore.clientId = 'new'
  router.push('/underwriting/clients/new/manage')
}

onMounted(loadClients)
onActivated(loadClients)
onBeforeUnmount(closeScheduleView)
</script>
