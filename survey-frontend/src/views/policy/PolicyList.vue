<template>
    <AppCard title="Policy Management" subtitle="Browse saved policies only." buttons>
      <template #buttons>
        <AppButton variant="primary" size="sm" @click="openCreateModal">
          Add New Policy
        </AppButton>
      </template>

      <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-end gap-3">
          <div v-if="canFilterFiscalYear" class="w-full sm:w-28"><AppSelect v-model="fiscalYearFilter" label="Fiscal Year" :options="fiscalYearOptions" placeholder="Select Fiscal Year" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateFrom" type="date" label="From" :min="dateMin" :max="dateMax" /></div>
          <div class="w-36 shrink-0"><AppInput v-model="dateTo" type="date" label="To" :min="dateMin" :max="dateMax" /></div>
          <div class="w-full sm:w-56"><AppSelect v-model="departmentFilter" label="Department" :options="departmentOptions" placeholder="All Departments" /></div>
          <div class="flex-1 min-w-[12rem]"><AppSelect v-model="productFilter" label="Class" :options="productOptions" placeholder="All Classes" /></div>
          <div v-if="!hideBranchFilter" class="w-full sm:w-56"><AppSelect v-model="branchFilter" label="Branch" :options="branchOptions" placeholder="All Branches" /></div>
          <div v-if="isAdmin" class="w-full sm:w-48"><AppSelect v-model="policyTypeFilter" label="Policy Type" :options="policyTypeFilterOptions" placeholder="All Types" /></div>
          <div v-if="isAdmin" class="w-full sm:w-36"><AppSelect v-model="statusFilter" label="Status" :options="statusFilterOptions" placeholder="All Statuses" /></div>
          <div class="ml-auto flex flex-wrap items-center gap-3">
            <div class="flex gap-2">
              <AppButton variant="primary" size="sm" :loading="loading" @click="applyDateRange">Filter</AppButton>
              <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Showing policies from {{ dateFrom || 'all time' }} to {{ dateTo || 'today' }}.
            </p>
          </div>
        </div>
      </div>

      <AppTable
        ref="policyTableRef"
        @row-hover="schedulePreload($event, 250)"
        @row-leave="cancelPreload"
        :columns="columns"
        :rows="policies"
        :loading="loading"
        :show-search="true"
        :search-button="true"
        :paginate="true"
        :server-side="true"
        :total-rows="totalRows"
        sort-field="id"
        sort-direction="desc"
        :sticky-header="true"
        max-height="calc(100vh - 10rem)"
        exportable
        export-file-name="policies"
        :export-fetcher="fetchAllPolicies"
        @search="handleSearch"
        @page-change="handlePageChange"
      >
        <template #fiscal_year="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.fiscal_year || '—' }}
          </span>
        </template>

        <template #issue_date_ad="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.issue_date_ad ? formatPolicyDate(row.issue_date_ad) : '—' }}
          </span>
        </template>

        <template #policy_type="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ policyTypeLabel(row.policy_type, row.endorsement_type, row.document_type) }}
          </span>
        </template>

        <template #document_type="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ documentTypeLabel(row) }}
          </span>
        </template>

        <template #policy_number="{ row }">
          <span class="font-mono text-xs text-gray-700 dark:text-gray-300">
            {{ row.policy_number || '—' }}
          </span>
        </template>

        <template #draft_no="{ row }">
          <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ draftNo(row) || '—' }}</span>
        </template>

        <template #document_no="{ row }">
          <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ documentNo(row) || '—' }}</span>
        </template>

    <template #client_name="{ row }">
      <div class="flex flex-col">
        <a
          v-if="row.client_id"
          :href="`/underwriting/clients/${row.client_id}/manage`"
          class="text-sm font-medium text-sky-700 hover:underline dark:text-sky-400"
        >
          {{ row.client_name || '—' }}
        </a>
        <span v-else class="text-sm font-medium text-gray-900 dark:text-gray-100">
          {{ row.client_name || '—' }}
        </span>
        <span v-if="row.client_phone" class="text-xs text-gray-500 dark:text-gray-400">
          {{ row.client_phone }}
        </span>
      </div>
    </template>

        <template #policy_period_from="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.policy_period_from ? formatPolicyDate(row.policy_period_from) : '-' }}
          </span>
        </template>

        <template #policy_period_to="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.policy_period_to ? formatPolicyDate(row.policy_period_to) : '-'}}
          </span>
        </template>

        <template #sum_insured="{ row }">{{ formatMoney(row.sum_insured) }}</template>
        <template #total_premium="{ row }">{{ formatMoney(row.total_premium) }}</template>

        <template #remaining_days="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.policy_period_from && row.policy_period_to ? remainingDays(row.policy_period_to) : '-' }}
          </span>
        </template>

        <template #created_by_name="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.created_by_name || 'â€”' }}
          </span>
        </template>

        <template #department_name="{ row }">
          <span
            class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-400"
          >
            {{ row.department_name || '—' }}
          </span>
        </template>

        <template #product_name="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.product_name || '—' }}
          </span>
        </template>

        <template #branch_name="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ row.branch_name || row.branch_name_nepali || row.branch_code || '—' }}
          </span>
        </template>

        <template #status_label="{ row }">
          <div class="flex flex-col items-start gap-1.5">
            <span
              :class="statusBadgeClass(row)"
              class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium"
            >
              {{ row.status_label || 'Draft' }}
            </span>
            <AppButton
              v-if="canVerifyPolicy(row)"
              variant="success"
              size="sm"
              class="!px-2 !py-1 !text-xs"
              :loading="verifyingId === row.id"
              @click="openVerifyConfirmation(row)"
            >Approve Policy</AppButton>
          </div>
        </template>

        <template #created_at="{ row }">
          <span class="text-sm text-gray-700 dark:text-gray-300">
            {{ formatDate(row.created_at) }}
          </span>
        </template>

        <template #actions="{ row }">
          <div class="flex justify-end gap-2">
            <AppButton variant="secondary" size="sm" title="Print policy schedule" @mouseenter="schedulePreload(row)" @click="printSchedule(row)"><Printer class="h-4 w-4" /></AppButton>
            <AppButton v-if="row.policy_cancelled" variant="secondary" size="sm" class="opacity-60" title="This policy has already been cancelled — view details" @click="openCancelled(row)">Edit</AppButton>
            <AppButton v-else-if="row.verified_at" variant="primary" size="sm" :title="row.has_verified_cancellation ? 'This policy is locked by an approved cancellation endorsement' : ''" @click="router.push({ path: `/underwriting/clients/${row.client_id}/policy/${row.product_code}`, query: { document_no: row.document_no } })">View</AppButton>
            <AppButton v-else-if="row.client_id" variant="primary" size="sm" @click="router.push({ path: `/underwriting/clients/${row.client_id}/policy/${row.product_code}`, query: { document_no: row.document_no } })">Edit</AppButton>
            <AppButton v-else variant="primary" size="sm" @click="router.push({ path: `/underwriting/policy/create/${row.product_code}`, query: { department_id: row.department_id, product_id: row.product_id, branch_id: row.branch_id, fiscal_year_id: row.fiscal_year_id, document_no: row.document_no } })">Edit</AppButton>
            <div class="relative">
            <button type="button" title="Policy actions" class="rounded-lg cursor-pointer p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500 dark:hover:bg-slate-800 dark:hover:text-slate-200" @click.stop="toggleActionMenu(row.id, $event)">
              <Menu class="h-4 w-4" />
            </button>
            <Teleport to="body">
            <div v-if="actionMenuId === row.id" :style="actionMenuStyle" class="fixed z-[80] w-40 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 text-left shadow-lg dark:border-slate-700 dark:bg-slate-900">
            <AppButton variant="ghost" size="sm" class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left" :loading="duplicatingId === row.id" :disabled="duplicatingId !== null" @click="duplicatePolicy(row)"><Copy class="h-4 w-4" /> Duplicate Policy</AppButton>
            <span v-if="row.verified_at && row.has_verified_cancellation" class="block px-3 py-2 text-xs text-amber-700">Locked by approved cancellation</span>
            <AppButton v-else-if="row.verified_at" variant="ghost" size="sm" class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left" @click="closeActionMenu(); openRenewModal(row)"><RefreshCw class="h-4 w-4" /> Renew Policy</AppButton>
            <AppButton v-if="row.verified_at && !row.has_verified_cancellation" variant="ghost" size="sm" class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left" @click="closeActionMenu(); openAddPolicy(row)"><Plus class="h-4 w-4" /> Endorse Policy</AppButton>
            <AppButton v-if="canApproveRow(row) && !canApprove" variant="ghost" size="sm" class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left" @click="closeActionMenu(); requestApproval(row)"><Check class="h-4 w-4" /> Request Approval</AppButton>
            <AppButton v-if="canRejectPolicy(row)" variant="ghost" size="sm" class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left" @click="closeActionMenu(); openRejectModal(row)"><XCircle class="h-4 w-4" /> Reject Policy</AppButton>
            <AppButton
              v-if="canDeletePolicy(row) && !row.verified_at"
              variant="danger"
              size="sm"
              :loading="deletingId === row.id"
              class="!flex !w-full !justify-start !gap-2 !rounded-none !px-3 !py-2 !text-left"
              @click="closeActionMenu(); deletePolicy(row)"
            ><Trash2 class="h-4 w-4" /> Delete Policy</AppButton>
            </div>
            </Teleport>
            </div>
          </div>
        </template>
      </AppTable>
    </AppCard>

    <Teleport to="body">
        <iframe v-if="printSrc" :key="printSrc" ref="printFrame" :src="printSrc" title="Print policy schedule"
            class="fixed inset-0 z-[100] h-full w-full border-0"
            :class="printRequested && printReady ? '' : 'pointer-events-none opacity-0'" />
    </Teleport>

    <AppTeleport :model-value="printRequested && !printReady" title="Print Policy Schedule" size="sm" @close="closePrintFrame">
        <p class="text-sm text-slate-500">Preparing policy schedule for printing…</p>
        <template #footer><AppButton variant="ghost" @click="closePrintFrame">Cancel</AppButton></template>
    </AppTeleport>

    <AppTeleport v-model="decisionOpen" title="Approve Policy" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Do you really want to approve policy <strong>{{ decisionTarget?.document_no }}</strong>?
      </p>
      <template #footer>
        <AppButton variant="ghost" @click="decisionOpen = false">No</AppButton>
        <AppButton :variant="'primary'" :loading="decisionBusy" @click="submitDecision">
          Yes
        </AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="deleteModalOpen" title="Delete Draft Policy" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Are you sure you want to delete policy
        <strong>{{ deleteTarget?.policy_number || deleteTarget?.id }}</strong>?
      </p>
      <template #footer>
        <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
        <AppButton variant="danger" :loading="deletingId === deleteTarget?.id" @click="confirmDeletePolicy">
          Delete
        </AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="rejectModalOpen" title="Reject Policy" size="sm">
      <div class="space-y-3">
        <p class="text-sm text-gray-600 dark:text-gray-300">
          Reject policy <strong>{{ rejectTarget?.document_no || rejectTarget?.id }}</strong>?
          The policy creator will receive these remarks as a notification.
        </p>
        <div>
          <label for="policy-rejection-remarks" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Rejection remarks <span class="text-red-500">*</span>
          </label>
          <textarea
            id="policy-rejection-remarks"
            v-model="rejectionRemarks"
            rows="4"
            maxlength="2000"
            placeholder="Explain why this policy is being rejected..."
            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50 dark:border-gray-700 dark:bg-gray-800"
          />
        </div>
      </div>
      <template #footer>
        <AppButton variant="ghost" @click="rejectModalOpen = false">Cancel</AppButton>
        <AppButton variant="danger" :loading="rejectingId === rejectTarget?.id" :disabled="!rejectionRemarks.trim()" @click="confirmRejectPolicy">
          Reject Policy
        </AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="verifyClientModalOpen" title="Select Customer" size="sm">
      <AppSelect
        v-model="verifyClientId"
        label="Customer"
        :options="verifyClientOptions"
        placeholder="Select customer"
      />
      <template #footer>
        <AppButton variant="ghost" @click="verifyClientModalOpen = false">Cancel</AppButton>
        <AppButton
          variant="primary"
          :loading="verifyingId === verifyTarget?.id"
          :disabled="!verifyClientId"
          @click="approvePolicy(verifyClientId)"
        >Approve Policy</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="verifyConfirmOpen" title="Approve Policy?" size="sm">
      <p class="text-sm text-gray-600 dark:text-gray-300">
        Continue with approval for policy
        <strong>{{ verifyConfirmTarget?.document_no || verifyConfirmTarget?.policy_number || verifyConfirmTarget?.id }}</strong>?
      </p>
      <template #footer>
        <AppButton variant="ghost" @click="verifyConfirmOpen = false">No</AppButton>
        <AppButton variant="success" @click="confirmVerifyPolicy">Yes</AppButton>
      </template>
    </AppTeleport>

    <AppTeleport v-model="renewModalOpen" :title="policyAction === 'add' ? addPolicyTitle : 'Renew Policy'" size="sm">
      <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">{{ policyAction === 'add' ? addPolicyQuestion : 'Do you want to renew this policy?' }}</p>
      <AppSelect
        v-if="policyAction === 'add'"
        v-model="addPolicyType"
        label="Policy Type"
        :options="addPolicyTypeOptions"
      />
      <div v-if="policyAction !== 'add'" class="grid gap-3 sm:grid-cols-2">
        <AppInput v-model="renewEffectiveDate" type="date" label="Effective Date" />
        <AppInput v-model="renewExpiryDate" type="date" label="Expiry Date" />
      </div>
      <template #footer>
        <AppButton variant="ghost" @click="renewModalOpen = false">Cancel</AppButton>
        <AppButton variant="primary" :loading="renewingId === renewTarget?.id" @click="confirmRenewPolicy">Yes, {{ policyAction === 'add' ? addPolicyButtonLabel : 'Renew' }}</AppButton>
      </template>
    </AppTeleport>

    <PolicyDraftModal
      v-model="showCreateModal"
      :products="products"
      :branches="creatableBranches"
      :fiscal-years="fiscalYears"
      :default-fiscal-year-id="defaultFiscalYearId"
      :can-select-fiscal-year="canSelectFiscalYear"
      @continue="continuePolicyCreation"
    />
    <AppTeleport v-model="cancelOpen" title="Policy Cancelled" size="lg">
      <p class="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-700">This policy has already been cancelled (credit note generated). It cannot be edited — viewing details only.</p>
      <p v-if="cancelLoading" class="text-sm text-slate-500">Loading...</p>
      <div class="overflow-x-auto"><table v-if="!cancelLoading" class="w-full text-left text-xs">
        <thead><tr class="border-b text-slate-500"><th class="p-2">Event</th><th class="p-2">Date</th><th class="p-2">Document / Policy No</th><th class="p-2">Insured</th><th class="p-2">Department</th><th class="p-2">Class</th></tr></thead>
        <tbody><tr v-for="h in cancelHistory" :key="h.id" class="border-b">
          <td class="p-2 font-medium">{{ policyTypeLabel(h.policy_type, h.endorsement_type) }}<span v-if="h.credit_note_generated_at" class="ml-1 text-red-600">(Cancelled)</span></td>
          <td class="whitespace-nowrap p-2">{{ String(h.created_at || '').slice(0, 16).replace('T', ' ') }}</td>
          <td class="p-2">{{ h.document_no || '—' }}<br>{{ h.policy_number || '' }}</td>
          <td class="p-2">{{ h.client_name || '—' }}</td><td class="p-2">{{ h.department_name || '—' }}</td><td class="p-2">{{ h.product_name || '—' }}</td>
        </tr></tbody>
      </table></div>
      <template #footer><AppButton variant="ghost" @click="cancelOpen = false">Close</AppButton></template>
    </AppTeleport>
</template>

<script setup>
import { computed, nextTick, onActivated, onMounted, ref, watch } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import PolicyDraftModal from '@/components/policies/PolicyDraftModal.vue'
import { Check, Copy, Menu, Plus, Printer, RefreshCw, Trash2, XCircle } from 'lucide-vue-next'
import { usePolicyLookups } from '@/composables/usePolicyLookups'
import { useAuthStore } from '@/stores/auth'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
defineOptions({ name: '/underwriting/policy' })
const branches = ref([])
const fiscalYears = ref([])
const defaultFiscalYearId = ref('')
const canSelectFiscalYear = ref(false)

async function loadBranches() {
  const { data } = await api.get('/api/dashboard/branch-options')
  branches.value = data.data || []
  // Admins can browse all branches by default; other users stay on their branch.
  defaultBranchId.value = isAdmin.value ? '' : String(auth.user?.branch_id || '')
  branchWatchMuted = true
  branchFilter.value = defaultBranchId.value
  await nextTick()
  branchWatchMuted = false
}
async function loadFiscalYears() {
  const { data } = await api.get('/api/policy/fiscal-years')
  fiscalYears.value = data.data || []
  defaultFiscalYearId.value = data.default_fiscal_year_id || ''
  fiscalYearFilter.value = defaultFiscalYearId.value
    ? String(defaultFiscalYearId.value)
    : ''
  canSelectFiscalYear.value = Boolean(data.can_select_fiscal_year)
}
const toDateInput = (date) => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const today = new Date()
const defaultTo = toDateInput(today)
const defaultFrom = '2025-01-01'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
// Admins can choose a branch or leave it empty to browse all branches.
const isSuperAdmin = computed(() =>
  [auth.user?.role, ...(auth.user?.role_names || [])].some((r) => String(r).trim().toLowerCase() === 'super_admin'),
)
const hideBranchFilter = computed(() => !isAdmin.value)
// Mirrors the API: everyone except super admins can only create for their own branch.
const creatableBranches = computed(() => {
  const ownBranchId = auth.user?.branch_id
  if (isSuperAdmin.value || !ownBranchId) return branches.value
  return branches.value.filter((branch) => String(branch.id) === String(ownBranchId))
})
const policyTableRef = ref(null)
const policies = ref([])
const loading = ref(true)
const deletingId = ref(null)
const duplicatingId = ref(null)
const rejectingId = ref(null)
const rejectModalOpen = ref(false)
const rejectTarget = ref(null)
const rejectionRemarks = ref('')
const verifyingId = ref(null)
const verifyTarget = ref(null)
const verifyClientModalOpen = ref(false)
const verifyClientId = ref(null)
const verifyClientOptions = ref([])
const verifyConfirmOpen = ref(false)
const verifyConfirmTarget = ref(null)
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const renewModalOpen = ref(false)
const renewTarget = ref(null)
const renewingId = ref(null)
const renewEffectiveDate = ref('')
const renewExpiryDate = ref('')
const policyAction = ref('renew')
const addPolicyType = ref('additional_policy')
const addPolicyTypeOptions = [
  { value: 'additional_policy', label: 'Additional Endorsement' },
  { value: 'refund_policy', label: 'Refund Endorsement' },
  { value: 'cancellation_policy', label: 'Cancellation Endorsement' },
  { value: 'nil_endorsement', label: 'Nil Endorsement' },
  { value: 'ownership_transfer_endorsement', label: 'Ownership Transfer' },
]
const addPolicyTitle = computed(() => ({
  additional_policy: 'Endorse Policy',
  refund_policy: 'Refund Policy',
  cancellation_policy: 'Cancellation Endorsement',
  nil_endorsement: 'Nil Endorsement',
  ownership_transfer_endorsement: 'Ownership Transfer',
}[addPolicyType.value]))
const addPolicyQuestion = computed(() => {
  if (addPolicyType.value === 'nil_endorsement') return 'Create a nil endorsement for this policy?'
  if (addPolicyType.value === 'ownership_transfer_endorsement') return 'Create a new ownership transfer policy?'
  return `Do you want to ${addPolicyType.value === 'refund_policy' ? 'refund' : 'endorse'} this policy?`
})
const addPolicyButtonLabel = computed(() => ({
  additional_policy: 'Endorse',
  refund_policy: 'Refund',
  cancellation_policy: 'Cancel',
  nil_endorsement: 'Create',
  ownership_transfer_endorsement: 'Create',
}[addPolicyType.value]))
const showCreateModal = ref(false)
const totalRows = ref(0)
const currentPage = ref(1)
const pageSize = ref(10)
const dateFrom = ref(defaultFrom)
const dateTo = ref(defaultTo)
const searchQuery = ref('')
const fiscalYearFilter = ref('')
const departmentFilter = ref('')
const productFilter = ref('')
const branchFilter = ref('')
// Admin-only filters (the API ignores them for other users).
const policyTypeFilter = ref('')
const statusFilter = ref('')
const policyTypeFilterOptions = [
  { value: 'fresh_policy', label: 'Fresh Policy' },
  { value: 'renewal_policy', label: 'Renewal Policy' },
  { value: 'additional_policy', label: 'Additional Endorsement' },
  { value: 'refund_policy', label: 'Refund Endorsement' },
  { value: 'cancellation_policy', label: 'Cancellation Endorsement' },
  { value: 'endorsement', label: 'Endorsement' },
  { value: 'nil_endorsement', label: 'Nil Endorsement' },
  { value: 'ownership_transfer', label: 'Ownership Transfer' },
]
const statusFilterOptions = [
  { value: 'draft', label: 'Draft' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]
const defaultBranchId = ref('')
let branchWatchMuted = false
const actionMenuId = ref(null)
const actionMenuStyle = ref({})
const { products, loadProducts } = usePolicyLookups()

const fiscalYearOptions = computed(() =>
  fiscalYears.value.map((fiscalYear) => ({
    value: fiscalYear.id,
    label: `${fiscalYear.fiscal_year}`,
  })),
)

const branchOptions = computed(() =>
  branches.value.map((branch) => ({
    value: branch.id,
    label: branch.code ? `${branch.name} (${branch.code})` : branch.name,
  })),
)

const departmentOptions = computed(() => {
  const seen = new Set()
  return products.value
    .filter((product) => {
      if (seen.has(product.department_id)) return false
      seen.add(product.department_id)
      return true
    })
    .map((product) => ({
      value: product.department_id,
      label: product.department?.name || product.department_name || 'Department',
    }))
})

const productOptions = computed(() =>
  products.value
    .filter((product) => !departmentFilter.value || String(product.department_id) === String(departmentFilter.value))
    .map((product) => ({
      value: product.id,
      label: product.product_name,
    })),
)

const buildPolicyParams = () => ({
  search: searchQuery.value || undefined,
  fiscal_year_id: (canFilterFiscalYear.value ? fiscalYearFilter.value : defaultFiscalYearId.value) || undefined,
  department_id: departmentFilter.value || undefined,
  product_id: productFilter.value || undefined,
  branch_id: branchFilter.value || undefined,
  policy_type: (isAdmin.value && policyTypeFilter.value) || undefined,
  status: (isAdmin.value && statusFilter.value) || undefined,
  from: dateFrom.value || undefined,
  to: dateTo.value || undefined,
})

// Pulls every page for the current filters. Works even if the API caps per_page.
async function fetchAllPolicies() {
  try {
    const all = []
    let page = 1
    let lastPage = 1
    do {
      const { data } = await api.get('/api/policies', {
        params: { ...buildPolicyParams(), per_page: 500, page },
      })
      all.push(...(data.data || data))
      lastPage = data.last_page ?? 1
      page += 1
    } while (page <= lastPage)
    return all
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to export policies')
    throw e
  }
}

// Unapproved records show a draft number; approved ones show their endorsement or document number.
const draftNo = (row) => (row.verified_at ? '' : row.document_no || '')
const documentNo = (row) => (row.verified_at ? row.endorsement_no || row.document_no || '' : '')

const columns = [
  { key: 'policy_number', pinned: true, label: 'Policy No.', sortable: false },
  { key: 'client_name', pinned: true, label: 'Insured Name', sortable: false, size: 'medium', },
  { key: 'id', label: 'ID', sortable: false },
  { key: 'branch_name', label: 'Branch', sortable: false,
    size: 'medium', exportValue: (r) => r.branch_name || r.branch_name_nepali || r.branch_code || '' },
  { key: 'fiscal_year', label: 'Fiscal Year', sortable: false, size: 'medium', },
  { key: 'issue_date_ad', label: 'Issue Date', sortable: false,
    exportValue: (r) => (r.issue_date_ad ? formatPolicyDate(r.issue_date_ad) : '') },
  { key: 'policy_type', label: 'Policy Type', sortable: false, size: 'medium',
    exportValue: (r) => policyTypeLabel(r.policy_type, r.endorsement_type, r.document_type) },
  { key: 'document_type', label: 'Document Type', sortable: false,
    exportValue: (r) => documentTypeLabel(r) },
  { key: 'draft_no', label: 'Draft No.', sortable: false,
    exportValue: (r) => draftNo(r) },
  { key: 'document_no', label: 'Document No.', sortable: false,
    exportValue: (r) => documentNo(r) },
  { key: 'department_name', label: 'Department', sortable: false, size: 'medium', },
  { key: 'product_name', label: 'Class', sortable: false, size: 'large', },
  { key: 'policy_period_from', label: 'Effective Date', sortable: false,
    exportValue: (r) => (r.policy_period_from ? formatPolicyDate(r.policy_period_from) : '') },
  { key: 'policy_period_to', label: 'Expiry Date', sortable: false,
    exportValue: (r) => (r.policy_period_to ? formatPolicyDate(r.policy_period_to) : '') },
  { key: 'remaining_days', label: 'Remaining Days', sortable: false,
    exportValue: (r) => (r.policy_period_from && r.policy_period_to ? remainingDays(r.policy_period_to) : '') },
  { key: 'sum_insured', label: 'Sum Insured', sortable: false, align: 'right',
    exportValue: (r) => r.sum_insured ?? '' },
  { key: 'total_premium', label: 'Total Premium', sortable: false, align: 'right',
    exportValue: (r) => r.total_premium ?? '' },
  { key: 'created_by_name', label: 'Created By', sortable: false },
  { key: 'status_label', label: 'Status', sortable: false,
    exportValue: (r) => r.status_label || 'Draft' },
  { key: 'created_at', label: 'Created At', sortable: false, size: 'medium',
    exportValue: (r) => (r.created_at ? formatDate(r.created_at) : '') },
  { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const formatMoney = (value) => (value == null ? '-' : Number(value).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))

const formatDate = (value) => {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('en-CA', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

const policyDateParts = (value) => {
  const match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (!match) return null
  const [, year, month, day] = match
  return { year: Number(year), month: Number(month), day: Number(day) }
}

const formatPolicyDate = (value) => {
  const date = policyDateParts(value)
  if (!date) return 'â€”'
  return `${String(date.day).padStart(2, '0')}/${String(date.month).padStart(2, '0')}/${date.year}`
}

const cancelOpen = ref(false), cancelLoading = ref(false), cancelHistory = ref([])
const openCancelled = async row => {
  cancelOpen.value = true; cancelLoading.value = true; cancelHistory.value = []
  try { cancelHistory.value = (await api.get(`/api/policies/${row.id}/history`)).data.data }
  catch (e) { toast.error(e.response?.data?.message || 'Failed to load details') }
  finally { cancelLoading.value = false }
}
const inwardDocumentLabels = {
  '51': { policy: 'Inward Fresh Policy', document: 'Inward Fresh' },
  '52': { policy: 'Inward Renewal Policy', document: 'Inward Renewal' },
  '53': { policy: 'Inward Additional Endorsement', document: 'Inward Additional' },
  '54': { policy: 'Inward Nil Endorsement', document: 'Inward Nill' },
  '55': { policy: 'Inward Refund Endorsement', document: 'Inward Refund' },
  '56': { policy: 'Inward Cancellation Endorsement', document: 'Inward Cancellation' },
}

const policyTypeLabel = (value, endorsementType, documentType) => {
  const inwardType = inwardDocumentLabels[String(documentType)]
  if (inwardType) return inwardType.policy
  if (value === 'ownership_transfer') return 'Ownership Transfer'
  if (value === 'nil_endorsement') return 'Nil Endorsement'
  if (value === 'endorsement') {
    return {
      nil_endorsement: 'Nil Endorsement',
    }[endorsementType] || 'Endorsement'
  }
  return ({
    fresh_policy: 'Fresh Policy',
    renewal_policy: 'Renewal Policy',
    additional_policy: 'Additional Endorsement',
    refund_policy: 'Refund Endorsement',
    cancellation_policy: 'Cancellation Endorsement',
  }[value] || '—')
}

// Approved rows show their policy type; unapproved rows show what kind of draft they are.
const documentTypeLabel = (row) => {
  const inwardType = inwardDocumentLabels[String(row.document_type)]
  if (inwardType) return inwardType.document
  if (row.verified_at) return policyTypeLabel(row.policy_type, row.endorsement_type)
  return [null, undefined, '', 'fresh_policy', 'renewal_policy'].includes(row.policy_type) ? 'Draft Policy' : 'Draft Endorsement'
}

const remainingDays = (value) => {
  const date = policyDateParts(value)
  if (!date) return 'â€”'

  const today = new Date()
  const todayUtc = Date.UTC(today.getFullYear(), today.getMonth(), today.getDate())
  const expiryUtc = Date.UTC(date.year, date.month - 1, date.day)
  return Math.round((expiryUtc - todayUtc) / 86_400_000)
}

const statusBadgeClass = (row) => {
  if (row?.verified_at || row?.status === 1) {
    return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
  }
  if (Number(row?.status) === 2) {
    return 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'
  }
  if (row?.status === 0 || !row?.status) {
    return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
  }
  return 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
}

const isAdmin = computed(() => {
  const roles = [auth.user?.role, ...(auth.user?.role_names || [])]
    .filter(Boolean)
    .map((role) => String(role).toLowerCase())
  return roles.some((role) => ['admin', 'super_admin'].includes(role))
})
const isBranchRole = computed(() => {
  const roles = [auth.user?.role, ...(auth.user?.role_names || [])]
    .filter(Boolean)
    .map((role) => String(role).trim().toLowerCase().replace(/[\s-]+/g, '_'))
  return roles.some((role) => ['branch', 'branch_office'].includes(role))
})
const canFilterFiscalYear = computed(() => isAdmin.value || isBranchRole.value)

const selectedFiscalYear = computed(() => {
  const selectedYearId = canFilterFiscalYear.value ? fiscalYearFilter.value : defaultFiscalYearId.value
  return fiscalYears.value.find((year) => String(year.id) === String(selectedYearId)) || null
})

const dateMin = computed(() => selectedFiscalYear.value?.start_date?.slice(0, 10) || '')
const dateMax = computed(() => selectedFiscalYear.value?.end_date?.slice(0, 10) || '')

const selectedFiscalYearId = computed(() => selectedFiscalYear.value?.id ?? null)
const fiscalYearDateRanges = new Map()
let resettingFilters = false

function clampDateToFiscalYear(value, year) {
  let date = value || ''
  const min = year?.start_date?.slice(0, 10) || ''
  const max = year?.end_date?.slice(0, 10) || ''

  if (min && (!date || date < min)) date = min
  if (max && (!date || date > max)) date = max
  return date
}

function defaultDateRangeForFiscalYear(year) {
  const start = year?.start_date?.slice(0, 10)
  const end = year?.end_date?.slice(0, 10)
  if (start && end) {
    const today = toDateInput(new Date())
    return {
      from: start,
      to: today >= start && today <= end ? today : end,
    }
  }

  const from = clampDateToFiscalYear(defaultFrom, year)
  const to = clampDateToFiscalYear(defaultTo, year)
  return from <= to ? { from, to } : { from: to, to: from }
}

watch(selectedFiscalYearId, (yearId, previousYearId) => {
  if (previousYearId && !resettingFilters) {
    fiscalYearDateRanges.set(String(previousYearId), {
      from: dateFrom.value,
      to: dateTo.value,
    })
  }
  resettingFilters = false

  if (!yearId) return

  const year = fiscalYears.value.find((item) => String(item.id) === String(yearId))
  const range = fiscalYearDateRanges.get(String(yearId)) || defaultDateRangeForFiscalYear(year)
  dateFrom.value = clampDateToFiscalYear(range.from, year)
  dateTo.value = clampDateToFiscalYear(range.to, year)

  if (dateFrom.value > dateTo.value) {
    dateTo.value = year?.end_date?.slice(0, 10) || dateFrom.value
  }

  if (mounted.value) {
    currentPage.value = 1
    loadPolicies()
  }
})

const canApprove = computed(() => isSuperAdmin.value || (auth.user?.permissions || []).includes('policy approval'))
const canApproveRow = (row) => !row.verified_at
const requestApproval = async (row) => {
  try {
    const { data } = await api.post(`/api/policies/${row.id}/request-approval`)
    toast.success(data.message || 'Approval request sent.')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Action failed')
  }
}
const decisionOpen = ref(false)
const decisionType = ref('approve')
const decisionTarget = ref(null)
const decisionBusy = ref(false)

function openDecision(row, type) {
  if (!canApprove.value) return toast.error("You don't have permission to approve or reject policies.")
  decisionTarget.value = row
  decisionType.value = type
  decisionOpen.value = true
}

async function submitDecision() {
  const row = decisionTarget.value
  decisionBusy.value = true
  try {
    const { data } = await api.post(`/api/policies/${row.id}/approve`)
    toast.success(`Policy approved. Policy no: ${data.policy_number}`)
    decisionOpen.value = false
    await loadPolicies()
  } catch (error) {
    toast.error(error.response?.data?.code === 'client_required'
      ? 'Open the policy and select a customer before approving.'
      : error.response?.data?.message || 'Action failed')
  } finally {
    decisionBusy.value = false
  }
}

const canDeletePolicy = (row) => isAdmin.value && (row.status === 0 || row.status == null) && !row.verified_at
const canRejectPolicy = (row) => (isAdmin.value || canApprove.value) && !row.verified_at && Number(row.status ?? 0) === 0
const canVerifyPolicy = (row) =>
  !row.verified_at && [0, 2].includes(Number(row.status ?? 0))

const canApprovePolicy = (row) =>
  hasRole(auth.user, 'super_admin') ||
  Number(auth.user?.approval_limit || 0) >= Number(row.premium_amount || 0)

function openVerifyConfirmation(row) {
  if (!canVerifyPolicy(row) || verifyingId.value) return
  verifyConfirmTarget.value = row
  verifyConfirmOpen.value = true
}

async function confirmVerifyPolicy() {
  const row = verifyConfirmTarget.value
  verifyConfirmOpen.value = false
  if (row) await verifyPolicy(row)
}

async function loadVerifyClients() {
  if (verifyClientOptions.value.length) return
  const { data } = await api.get('/api/policy/clients', { params: { per_page: 1000 } })
  verifyClientOptions.value = (data.data || data).map((client) => ({
    value: client.id,
    label: `${client.c_name || client.kyc_name_en || ''}${client.code ? ` (${client.code})` : ''}`,
  }))
}

async function verifyPolicy(row) {
  if (!canVerifyPolicy(row) || verifyingId.value) return
  verifyTarget.value = row
  if (!canApprovePolicy(row)) {
    verifyingId.value = row.id
    try {
      const { data } = await api.post(`/api/policies/${row.id}/request-approval`)
      toast.success(data.message || 'Approval request sent.')
    } catch (error) {
      toast.error(error.response?.data?.message || 'Failed to request approval')
    } finally {
      verifyingId.value = null
    }
    return
  }

  if (!row.client_id) {
    try {
      await loadVerifyClients()
      verifyClientId.value = null
      verifyClientModalOpen.value = true
    } catch (error) {
      toast.error(error.response?.data?.message || 'Failed to load customers')
    }
    return
  }
  await approvePolicy(row.client_id)
}

async function approvePolicy(clientId) {
  const row = verifyTarget.value
  if (!row || !canVerifyPolicy(row)) return
  verifyingId.value = row.id
  try {
    const { data } = await api.post(`/api/policies/${row.id}/approve`, { client_id: clientId || row.client_id || undefined })
    verifyClientModalOpen.value = false
    toast.success(`Policy approved. Policy no: ${data.policy_number}`)
    await loadPolicies()
  } catch (error) {
    if (error.response?.data?.code === 'client_required') {
      try {
        await loadVerifyClients()
        verifyClientModalOpen.value = true
      } catch (clientError) {
        toast.error(clientError.response?.data?.message || 'Failed to load customers')
      }
    } else {
      toast.error(error.response?.data?.message || 'Failed to approve policy')
    }
  } finally {
    verifyingId.value = null
  }
}

function openRejectModal(row) {
  rejectTarget.value = row
  rejectionRemarks.value = ''
  rejectModalOpen.value = true
}

async function confirmRejectPolicy() {
  const row = rejectTarget.value
  const remarks = rejectionRemarks.value.trim()
  if (!row || !remarks || !canRejectPolicy(row)) return
  rejectingId.value = row.id
  try {
    await api.post(`/api/policies/${row.id}/reject`, { remarks })
    rejectModalOpen.value = false
    rejectTarget.value = null
    rejectionRemarks.value = ''
    toast.success('Policy rejected. The creator has been notified.')
    await loadPolicies()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to reject policy')
  } finally {
    rejectingId.value = null
  }
}

// Prints without leaving the list: a same-origin hidden frame loads the schedule,
// then reveals only its print dialog on top of this page.
const printSrc = ref('')
const printReady = ref(false)
const printFrame = ref(null)
const printRequested = ref(false) // false while a frame is only preloading on hover
let preloadTimer = null
let preloadExpiry = null

function printUrl(row) {
  const path = row.client_id
    ? `/underwriting/clients/${row.client_id}/policy/${row.product_code}`
    : `/underwriting/policy/create/${row.product_code}`
  const query = new URLSearchParams({ document_no: row.document_no, auto_print: '1' })
  return `${router.resolve(path).href}?${query}`
}

function loadPrintFrame(url) {
  closePrintFrame()
  window.addEventListener('message', onPrintMessage)
  printSrc.value = url
}

// Resting the pointer on a row (or on its Print button) starts loading early.
function schedulePreload(row, delay = 50) {
  cancelPreload()
  preloadTimer = setTimeout(() => {
    if (printRequested.value) return
    const url = printUrl(row)
    if (printSrc.value !== url) loadPrintFrame(url)
    // An unused preload is dropped so a later click never prints old data.
    clearTimeout(preloadExpiry)
    preloadExpiry = setTimeout(() => { if (!printRequested.value) closePrintFrame() }, 15000)
  }, delay)
}

function cancelPreload() {
  clearTimeout(preloadTimer)
}

function printSchedule(row) {
  cancelPreload()
  clearTimeout(preloadExpiry)
  const url = printUrl(row)
  if (printSrc.value !== url) loadPrintFrame(url)
  printRequested.value = true
  if (printReady.value) showPrintFrame()
}

async function showPrintFrame() {
  await nextTick()
  printFrame.value?.focus()
}

function onPrintMessage({ origin, source, data }) {
  if (origin !== window.location.origin || source !== printFrame.value?.contentWindow || data?.type !== 'policy-print') return
  if (data.status === 'ready') {
    printReady.value = true
    if (printRequested.value) showPrintFrame()
    return
  }
  if (data.status === 'error' && printRequested.value) toast.error(data.message)
  closePrintFrame()
}

function closePrintFrame() {
  window.removeEventListener('message', onPrintMessage)
  clearTimeout(preloadExpiry)
  printSrc.value = ''
  printReady.value = false
  printRequested.value = false
}

function toggleActionMenu(id, event) {
  if (actionMenuId.value === id) {
    actionMenuId.value = null
    return
  }
  const rect = event.currentTarget.getBoundingClientRect()
  const width = 160
  const left = Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8))
  const openBelow = rect.bottom + 180 <= window.innerHeight
  actionMenuStyle.value = openBelow
    ? { top: `${rect.bottom + 4}px`, left: `${left}px` }
    : { bottom: `${window.innerHeight - rect.top + 4}px`, left: `${left}px` }
  actionMenuId.value = id
}

function closeActionMenu() {
  actionMenuId.value = null
}

async function deletePolicy(row) {
  if (!canDeletePolicy(row)) return
  deleteTarget.value = row
  deleteModalOpen.value = true
}

async function duplicatePolicy(row) {
  if (duplicatingId.value) return
  duplicatingId.value = row.id
  try {
    const { data: created } = await api.post(`/api/policies/${row.id}/duplicate`)
    toast.success('Policy duplicated as draft')
    await router.push(created.client_id
      ? { path: `/underwriting/clients/${created.client_id}/policy/${row.product_code}`, query: { document_no: created.document_no } }
      : { path: `/underwriting/policy/create/${row.product_code}`, query: { department_id: created.department_id, product_id: created.product_id, branch_id: created.branch_id, fiscal_year_id: created.fiscal_year_id, document_no: created.document_no } })
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to duplicate policy')
  } finally {
    duplicatingId.value = null
  }
}

async function confirmDeletePolicy() {
  const row = deleteTarget.value
  if (!row || !canDeletePolicy(row)) return
  deletingId.value = row.id
  try {
    await api.delete(`/api/policy-records/${row.id}`)
    deleteModalOpen.value = false
    deleteTarget.value = null
    await loadPolicies()
  } finally {
    deletingId.value = null
  }
}

function openRenewModal(row) {
  if (row.has_verified_cancellation) return toast.error('This policy has an approved cancellation endorsement and is locked.')
  policyAction.value = 'renew'
  if (!row.policy_period_to) return toast.error('This policy has no expiry date.')
  const expiry = new Date(`${row.policy_period_to}T00:00:00`)
  if (remainingDays(row.policy_period_to) > 60) return toast.error('This policy can be renewed only when 60 or fewer days remain.')
  renewTarget.value = row
  const effective = new Date(expiry)
  effective.setDate(effective.getDate() + 1)
  renewEffectiveDate.value = toDateInput(effective)
  const renewalExpiry = new Date(effective)
  renewalExpiry.setFullYear(renewalExpiry.getFullYear() + 1)
  renewExpiryDate.value = toDateInput(renewalExpiry)
  renewModalOpen.value = true
}

function openAddPolicy(row) {
  if (row.has_verified_cancellation) return toast.error('This policy has an approved cancellation endorsement and is locked.')
  policyAction.value = 'add'
  renewTarget.value = row
  const effective = new Date()
  effective.setHours(0, 0, 0, 0)
  renewEffectiveDate.value = toDateInput(effective)
  const expiry = new Date(effective)
  expiry.setFullYear(expiry.getFullYear() + 1)
  renewExpiryDate.value = toDateInput(expiry)
  renewModalOpen.value = true
  addPolicyType.value = 'additional_policy'
}

async function confirmRenewPolicy() {
  const row = renewTarget.value
  if (!row) return
  renewingId.value = row.id
  try {
    const { data: created } = await api.post(`/api/policies/${row.id}/renew`, {
      effective_date: renewEffectiveDate.value,
      expiry_date: renewExpiryDate.value,
      reset_sum_insured:
        policyAction.value === 'add' &&
        !['nil_endorsement', 'ownership_transfer_endorsement', 'cancellation_policy'].includes(addPolicyType.value),
      ...(policyAction.value === 'add'
        ? addPolicyType.value.endsWith('_endorsement')
          ? {
              policy_type: addPolicyType.value === 'ownership_transfer_endorsement'
                ? 'ownership_transfer'
                : addPolicyType.value === 'nil_endorsement'
                  ? 'nil_endorsement'
                  : 'endorsement',
              endorsement_type: addPolicyType.value,
            }
          : { policy_type: addPolicyType.value }
        : {}),
    })
    renewModalOpen.value = false
    renewTarget.value = null
    if (policyAction.value === 'add') {
      // The endorsement is listed only after it is saved on the policy page.
      toast.info('Save the endorsement to add it to the policy list.')
      await router.push(created.client_id
        ? { path: `/underwriting/clients/${created.client_id}/policy/${row.product_code}`, query: { document_no: created.document_no } }
        : { path: `/underwriting/policy/create/${row.product_code}`, query: { department_id: created.department_id, product_id: created.product_id, branch_id: created.branch_id, fiscal_year_id: created.fiscal_year_id, document_no: created.document_no } })
      return
    }
    toast.success('Policy renewed')
    for (const warning of created.warnings || []) toast.warning(warning, { duration: 15000 })
    await loadPolicies()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to renew policy')
  } finally {
    renewingId.value = null
  }
}

let latestLoad = 0
async function loadPolicies() {
  const load = ++latestLoad
  loading.value = true
  try {
    const { data } = await api.get('/api/policies', {
      params: { per_page: pageSize.value, page: currentPage.value, ...buildPolicyParams() },
    })
    // A newer search or filter is on its way; don't overwrite it with older rows.
    if (load !== latestLoad) return
    policies.value = data.data || data
    totalRows.value = data.total ?? policies.value.length
    currentPage.value = data.current_page ?? currentPage.value
    pageSize.value = data.per_page ?? pageSize.value
  } finally {
    if (load === latestLoad) loading.value = false
  }
}

function openCreateModal() {
  showCreateModal.value = true
}

function continuePolicyCreation(scope) {
  if (!scope?.product_code || !scope?.branch_id || !scope?.fiscal_year_id) return

  const product = products.value.find((item) => String(item.id) === String(scope.product_id))
  if (product?.department?.is_enabled === false || product?.is_enabled === false) {
    const remarks =
      product.department?.is_enabled === false
        ? product.department.remarks
        : product.remarks
    toast.error(`Policy creation is disabled.${remarks ? ` Reason: ${remarks}` : ''}`)
    return
  }

  router.push({
    path: `/underwriting/policy/create/${encodeURIComponent(scope.product_code)}`,
    query: {
      department_id: scope.department_id,
      product_id: scope.product_id,
      branch_id: scope.branch_id,
      fiscal_year_id: scope.fiscal_year_id,
      document_no: scope.document_no,
    },
  })
}

async function applyDateRange() {
  currentPage.value = 1
  await loadPolicies()
}

async function resetFilters() {
  const defaultYearId = defaultFiscalYearId.value ? String(defaultFiscalYearId.value) : ''
  const currentYearId = selectedFiscalYearId.value ? String(selectedFiscalYearId.value) : ''
  const fiscalYearChanged = Boolean(defaultYearId && currentYearId !== defaultYearId)
  const defaultYear = fiscalYears.value.find((year) => String(year.id) === defaultYearId)
  const defaultRange = defaultDateRangeForFiscalYear(defaultYear)

  if (fiscalYearChanged) resettingFilters = true
  if (defaultYearId) fiscalYearDateRanges.delete(defaultYearId)
  fiscalYearFilter.value = defaultYearId
  dateFrom.value = defaultRange.from
  dateTo.value = defaultRange.to
  departmentFilter.value = ''
  productFilter.value = ''
  policyTypeFilter.value = ''
  statusFilter.value = ''
  branchWatchMuted = true
  branchFilter.value = defaultBranchId.value
  nextTick(() => { branchWatchMuted = false })
  searchQuery.value = ''
  policyTableRef.value?.clearSearch?.()
  currentPage.value = 1
  if (!fiscalYearChanged) await loadPolicies()
}

async function handleSearch(query) {
  searchQuery.value = query
  currentPage.value = 1
  await loadPolicies()
}

watch(departmentFilter, () => {
  const matches = products.value.filter((p) => String(p.department_id) === String(departmentFilter.value))
  productFilter.value = matches.length === 1 ? matches[0].id : ''
  if (matches.length === 1) applyDateRange()
})

watch(branchFilter, async (value) => {
  if (branchWatchMuted || !mounted.value) return
  const branch = branches.value.find((b) => String(b.id) === String(value))
  toast.info(branch ? `Showing ${branch.name} policies only` : 'Showing policies from all branches')
  currentPage.value = 1
  await loadPolicies()
})

watch(productFilter, (value) => {
  if (value) applyDateRange()
})

async function handlePageChange({ page, pageSize: nextPageSize }) {
  currentPage.value = page
  pageSize.value = nextPageSize
  await loadPolicies()
}

const mounted = ref(false)

onMounted(async () => {
  await Promise.allSettled([loadProducts(), loadBranches(), loadFiscalYears()])
  const routeSearch = applyRouteSearch()
  // Set before waiting on the first load, so a header search made meanwhile is not ignored.
  mounted.value = true
  if (!(await routeSearch)) await Promise.allSettled([loadPolicies()])
})

// Header quick-search: only search by policy/document no., ignoring filters
async function applyRouteSearch() {
  const q = route.query.search
  if (!q || route.query._t === lastSearchStamp) return false
  lastSearchStamp = route.query._t
  searchQuery.value = String(q)
  fiscalYearFilter.value = ''
  departmentFilter.value = ''
  productFilter.value = ''
  policyTypeFilter.value = ''
  statusFilter.value = ''
  branchWatchMuted = true
  branchFilter.value = ''
  nextTick(() => { branchWatchMuted = false })
  dateFrom.value = ''
  dateTo.value = ''
  currentPage.value = 1
  await loadPolicies()
  return true
}
let lastSearchStamp = null
watch(() => route.query._t, async () => {
  if (!mounted.value) return
  if (!route.query.search && searchQuery.value) { searchQuery.value = ''; lastSearchStamp = null; currentPage.value = 1; await loadPolicies(); return }
  applyRouteSearch()
})

onActivated(async () => {
  if (mounted.value && !(await applyRouteSearch())) loadPolicies()
})
</script>
