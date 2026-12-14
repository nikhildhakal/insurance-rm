<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const { canViewBankReconciliation: canView, canManageBankReconciliation: canManage } =
  useAccountingPermissions()
const accounts = ref([]),
  options = ref({ eligible_accounts: [], accounts: [] })
const loading = ref(false),
  saving = ref(false),
  modal = ref(false),
  error = ref(''),
  editing = ref(null)
const blank = () => ({
  chart_of_account_id: '',
  bank_name: '',
  nickname: '',
  account_number: '',
  currency: 'NPR',
  reconciliation_start_date: '',
  opening_balance: '0.00',
  is_active: true,
})
const form = ref(blank())
const bankNames = ref([])
api.get('/api/lookups/bank_finances').then(({ data }) => { bankNames.value = data.map((b) => ({ value: b.value_en, label: b.value_en })) }).catch(() => {})
const locked = computed(
  () => editing.value?.mapping_locked || (editing.value?.statements_count || 0) > 0,
)
const coaOptions = computed(() => {
  const rows = [...options.value.eligible_accounts]
  const current = editing.value?.chart_of_account
  if (current && !rows.some((a) => a.id === current.id)) rows.push(current)
  return rows.map((a) => ({ value: a.id, label: `${a.code} — ${a.account_name}` }))
})
const message = (e) => e.response?.data?.message || 'Could not complete the request.'
async function load() {
  if (!canView.value) return
  loading.value = true
  try {
    const [a, o] = await Promise.all([
      api.get('/api/accounting/bank-accounts'),
      api.get('/api/accounting/bank-accounts/options'),
    ])
    accounts.value = a.data
    options.value = o.data
  } catch (e) {
    toast.error(message(e))
  } finally {
    loading.value = false
  }
}
function open(account = null) {
  editing.value = account
  form.value = account
    ? Object.fromEntries(Object.keys(blank()).map((k) => [k, account[k]]))
    : blank()
  error.value = ''
  modal.value = true
}
async function save() {
  saving.value = true
  error.value = ''
  try {
    const url = '/api/accounting/bank-accounts' + (editing.value ? `/${editing.value.id}` : '')
    await api[editing.value ? 'put' : 'post'](url, form.value)
    modal.value = false
    await load()
    toast.success('Bank account saved')
  } catch (e) {
    error.value = message(e)
  } finally {
    saving.value = false
  }
}
onMounted(load)
</script>

<template>
  <AppLayout>
    <div class="p-4 md:p-6 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold">Bank accounts</h1>
          <p class="text-sm text-gray-500 mt-1">
            Link each account to its asset ledger. Currency: NPR.
          </p>
        </div>
        <AppButton v-if="canManage && canView" @click="open()">Add bank account</AppButton>
      </div>
      <p v-if="!canView" role="alert">You do not have permission to view bank reconciliation.</p>
      <AppCard v-else title="Registered bank accounts">
        <p v-if="loading">Loading accounts…</p>
        <p v-else-if="!accounts.length" class="text-gray-500 py-8">
          No bank accounts yet. Add an account and select its asset chart of account to begin.
        </p>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-700">
                <th class="p-3">Account</th>
                <th class="p-3">Account number</th>
                <th class="p-3">Asset ledger</th>
                <th class="p-3">Start / opening</th>
                <th class="p-3">Status</th>
                <th class="p-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="a in accounts"
                :key="a.id"
                class="border-b border-gray-100 dark:border-gray-800"
              >
                <td class="p-3 font-medium">{{ a.nickname }}</td>
                <td class="p-3">{{ a.account_number }}</td>
                <td class="p-3">
                  {{ a.chart_of_account?.code }} — {{ a.chart_of_account?.account_name }}
                </td>
                <td class="p-3">{{ a.reconciliation_start_date }}<br />{{ a.opening_balance }}</td>
                <td class="p-3">{{ a.is_active ? 'Active' : 'Inactive' }}</td>
                <td class="p-3">
                  <div class="flex gap-3 items-center">
                    <AppButton v-if="canManage" size="sm" variant="ghost" @click="open(a)"
                      >Edit</AppButton
                    ><RouterLink
                      :to="{ path: '/accounting/bank-reconciliation', query: { account: a.id } }"
                      class="text-blue-600 hover:underline"
                      >Statements</RouterLink
                    >
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </AppCard>
    </div>
    <AppTeleport
      v-model="modal"
      :title="editing ? 'Edit bank account' : 'Add bank account'"
      size="lg"
    >
      <form class="space-y-4" @submit.prevent="save">
        <p class="text-sm text-gray-500">
          The opening balance must equal the ledger balance before your start date. Save as inactive
          while preparing opening entries.
        </p>
        <p v-if="locked" class="text-sm text-amber-600">
          Statements exist. Account number, ledger mapping and the opening baseline are locked.
        </p>
        <div class="grid gap-4 sm:grid-cols-2">
          <AppSelect v-model="form.bank_name" label="Bank name" :options="bankNames" required />
          <AppInput v-model="form.nickname" label="Account name" required />
          <AppInput
            v-model="form.account_number"
            label="Account number"
            :disabled="locked"
            required
          />
          <AppSelect
            v-model="form.chart_of_account_id"
            label="Asset chart of account"
            :options="coaOptions"
            :disabled="locked"
            required
          />
          <AppInput
            v-model="form.reconciliation_start_date"
            label="Reconciliation start date"
            type="date"
            :disabled="locked"
            required
          />
          <AppInput
            v-model="form.opening_balance"
            nepali-number
            label="Opening bank balance (NPR)"
            :disabled="locked"
            required
          />
        </div>
        <label class="flex items-center gap-2 text-sm"
          ><input v-model="form.is_active" type="checkbox" /> Active</label
        >
        <p v-if="error" class="text-red-600" role="alert">{{ error }}</p>
        <div class="flex justify-end gap-2">
          <AppButton variant="ghost" type="button" @click="modal = false">Cancel</AppButton
          ><AppButton type="submit" :loading="saving">Save bank account</AppButton>
        </div>
      </form>
    </AppTeleport>
  </AppLayout>
</template>
