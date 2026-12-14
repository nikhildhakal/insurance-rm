<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const {
  canViewBankReconciliation: canView,
  canManageBankReconciliation: canManage,
  canCloseBankReconciliation: canClose,
} = useAccountingPermissions()
const route = useRoute()
const accounts = ref([]),
  accountId = ref(''),
  statements = ref([]),
  statementId = ref(''),
  detail = ref(null)
const options = ref({ vendors: [], transaction_types: [], accounts: [] })
const busy = ref(false),
  loading = ref(false),
  error = ref(''),
  statementModal = ref(false),
  lineModal = ref(false),
  voucherModal = ref(false)
const statementForm = ref({}),
  lineForm = ref({}),
  voucherForm = ref({}),
  file = ref(null),
  preview = ref(null)
const selectedLines = ref([]),
  selectedLedger = ref([]),
  editingLine = ref(null),
  voucherLine = ref(null)
const actionModal = ref(false),
  pendingAction = ref(null),
  actionReason = ref(''),
  closingBalance = ref('')
const endpoint = '/api/accounting/bank-statements'
const statement = computed(() => detail.value?.statement)
const account = computed(() => accounts.value.find((a) => String(a.id) === String(accountId.value)))
const editable = computed(
  () => canManage.value && statement.value?.status !== 'closed' && account.value?.is_active,
)
const activeGroups = computed(
  () => statement.value?.match_groups?.filter((g) => g.status === 'active') || [],
)
const accountOptions = computed(() =>
  accounts.value.map((a) => ({
    value: a.id,
    label: `${a.nickname} (${a.account_number})${a.is_active ? '' : ' — inactive'}`,
  })),
)
const statementOptions = computed(() =>
  statements.value.map((s) => ({
    value: s.id,
    label: `${s.period_start} → ${s.period_end} · ${s.status}`,
  })),
)
const opt = (rows, key = 'name') => rows.map((r) => ({ value: r.id, label: r[key] }))
const counterpartOptions = computed(() =>
  options.value.accounts
    .filter((a) => a.id !== account.value?.chart_of_account_id)
    .map((a) => ({ value: a.id, label: `${a.code} — ${a.account_name}` })),
)
const isMatched = (l) => l.match_groups?.some((g) => g.status === 'active')
const signed = (t) => cents(t.debit_amount) - cents(t.credit_amount)
function cents(value) {
  const text = String(value ?? '0')
  const negative = text.startsWith('-')
  const [whole, fraction = ''] = text.replace(/^-/, '').split('.')
  return (
    (BigInt(whole || '0') * 100n + BigInt(fraction.padEnd(2, '0').slice(0, 2))) *
    (negative ? -1n : 1n)
  )
}
function money(value) {
  const amount = typeof value === 'bigint' ? value : cents(value)
  const abs = amount < 0n ? -amount : amount
  return `${amount < 0n ? '-' : ''}${(abs / 100n).toLocaleString('en-US')}.${String(abs % 100n).padStart(2, '0')}`
}
const selectedStatementTotal = computed(() =>
  (statement.value?.lines || [])
    .filter((l) => selectedLines.value.includes(l.id))
    .reduce((sum, l) => sum + cents(l.amount), 0n),
)
const selectedLedgerTotal = computed(() =>
  (detail.value?.ledger || [])
    .filter((l) => selectedLedger.value.includes(l.id))
    .reduce((sum, l) => sum + signed(l), 0n),
)
const message = (e) => e.response?.data?.message || 'Could not complete the request.'
async function run(action) {
  busy.value = true
  error.value = ''
  try {
    await action()
  } catch (e) {
    error.value = message(e)
    toast.error(error.value)
  } finally {
    busy.value = false
  }
}
let detailRequest = 0
async function loadDetail() {
  const current = ++detailRequest
  selectedLines.value = []
  selectedLedger.value = []
  detail.value = null
  if (!statementId.value) return
  loading.value = true
  try {
    const { data } = await api.get(`${endpoint}/${statementId.value}`)
    if (current === detailRequest) {
      detail.value = data
      closingBalance.value = data.statement.closing_balance
    }
  } catch (e) {
    if (current === detailRequest) error.value = message(e)
  } finally {
    if (current === detailRequest) loading.value = false
  }
}
let listRequest = 0
async function loadStatements(select = null) {
  const current = ++listRequest
  if (!accountId.value) {
    statements.value = []
    statementId.value = ''
    return
  }
  const rows = []
  let page = 1,
    last
  do {
    const { data } = await api.get(endpoint, { params: { bank_account_id: accountId.value, page } })
    rows.push(...data.data)
    last = data.last_page
    page++
  } while (page <= last)
  if (current !== listRequest) return
  statements.value = rows
  const chosen =
    select ||
    (rows.some((s) => String(s.id) === String(statementId.value))
      ? statementId.value
      : rows[0]?.id || '')
  if (String(chosen) === String(statementId.value)) await loadDetail()
  else statementId.value = String(chosen)
}
async function refresh() {
  await loadStatements()
}
function newStatement() {
  const previous = statements.value[0]
  let start = account.value.reconciliation_start_date
  if (previous) {
    const d = new Date(`${previous.period_end}T00:00:00Z`)
    d.setUTCDate(d.getUTCDate() + 1)
    start = d.toISOString().slice(0, 10)
  }
  statementForm.value = {
    bank_account_id: account.value.id,
    period_start: start,
    period_end: start,
    opening_balance: previous?.closing_balance ?? account.value.opening_balance,
    closing_balance: previous?.closing_balance ?? account.value.opening_balance,
  }
  file.value = null
  preview.value = null
  error.value = ''
  statementModal.value = true
}
function payload() {
  const data = new FormData()
  Object.entries(statementForm.value).forEach(([key, value]) => data.append(key, value))
  if (file.value) data.append('file', file.value)
  return data
}
function selectFile(event) {
  file.value = event.target.files[0] || null
  preview.value = null
}
async function previewFile() {
  await run(async () => {
    preview.value = (await api.post(`${endpoint}/preview`, payload())).data
  })
}
async function createStatement() {
  await run(async () => {
    const { data } = await api.post(endpoint, payload())
    statementModal.value = false
    await loadStatements(data.id)
    toast.success('Statement created')
  })
}
async function download(url, name) {
  await run(async () => {
    const { data } = await api.get(url, { responseType: 'blob' })
    const link = document.createElement('a'),
      objectUrl = URL.createObjectURL(data)
    link.href = objectUrl
    link.download = name
    link.click()
    URL.revokeObjectURL(objectUrl)
  })
}
function openLine(line = null) {
  editingLine.value = line
  lineForm.value = line
    ? {
        transaction_date: line.transaction_date,
        reference: line.reference,
        description: line.description,
        amount: line.amount,
        running_balance: line.running_balance,
      }
    : {
        transaction_date: statement.value.period_start,
        reference: '',
        description: '',
        amount: '',
        running_balance: '',
      }
  error.value = ''
  lineModal.value = true
}
async function saveLine() {
  await run(async () => {
    const url =
      `${endpoint}/${statementId.value}/lines` +
      (editingLine.value ? `/${editingLine.value.id}` : '')
    await api[editingLine.value ? 'put' : 'post'](url, lineForm.value)
    lineModal.value = false
    await loadDetail()
  })
}
async function match(
  lineIds = selectedLines.value,
  transactionIds = selectedLedger.value,
  method = 'manual',
) {
  await run(async () => {
    await api.post(`${endpoint}/${statementId.value}/matches`, {
      statement_line_ids: lineIds,
      transaction_ids: transactionIds,
      method,
    })
    await refresh()
    toast.success('Match confirmed')
  })
}
function suggestionFor(line) {
  return detail.value?.suggestions?.find((s) => s.statement_line_id === line.id)?.candidates?.[0]
}
function askAction(type, item = null) {
  pendingAction.value = { type, item }
  actionReason.value = ''
  error.value = ''
  actionModal.value = true
}
const actionTitles = {
  close: 'Close statement',
  reopen: 'Reopen statement',
  unmatch: 'Void match',
  exclude: 'Exclude statement line',
  restore: 'Restore statement line',
  deleteLine: 'Remove manual line',
  discard: 'Discard draft',
}
const needsReason = computed(() =>
  ['reopen', 'unmatch', 'exclude'].includes(pendingAction.value?.type),
)
async function confirmAction() {
  await run(async () => {
    const { type, item } = pendingAction.value,
      base = `${endpoint}/${statementId.value}`
    if (type === 'close' || type === 'reopen')
      await api.post(`${base}/${type}`, { reason: actionReason.value })
    if (type === 'unmatch')
      await api.post(`${base}/matches/${item.id}/void`, { reason: actionReason.value })
    if (type === 'exclude' || type === 'restore')
      await api.post(`${base}/lines/${item.id}/exclude`, {
        excluded: type === 'exclude',
        reason: actionReason.value,
      })
    if (type === 'deleteLine') await api.delete(`${base}/lines/${item.id}`)
    if (type === 'discard') await api.delete(base)
    actionModal.value = false
    await refresh()
    toast.success('Statement updated')
  })
}
function openVoucher(line) {
  voucherLine.value = line
  voucherForm.value = {
    transaction_type_id: options.value.transaction_types.find((t) => t.code === 'BRV')?.id ?? '',
    counterparts: [{ chart_of_account_id: '', amount: String(line.amount).replace('-', '') }],
  }
  error.value = ''
  voucherModal.value = true
}
async function createVoucher() {
  await run(async () => {
    await api.post(
      `${endpoint}/${statementId.value}/lines/${voucherLine.value.id}/voucher`,
      voucherForm.value,
    )
    voucherModal.value = false
    await refresh()
    toast.success('Balanced voucher created and matched')
  })
}
watch(accountId, () => {
  statementId.value = ''
  detail.value = null
  run(() => loadStatements())
})
watch(statementId, loadDetail)
watch(
  statementForm,
  () => {
    preview.value = null
  },
  { deep: true },
)
// The page stays cached in its tab, so follow later "reconcile this account" links.
watch(
  () => route.query.account,
  (id) => {
    if (accounts.value.some((a) => String(a.id) === String(id))) accountId.value = String(id)
  },
)
onMounted(() =>
  run(async () => {
    if (!canView.value) return
    const [a, o] = await Promise.all([
      api.get('/api/accounting/bank-accounts'),
      api.get('/api/accounting/bank-accounts/options'),
    ])
    accounts.value = a.data
    options.value = o.data
    accountId.value = String(
      accounts.value.find((a) => String(a.id) === String(route.query.account))?.id ||
        accounts.value[0]?.id ||
        '',
    )
  }),
)
</script>

<template>
  <AppLayout>
    <div class="p-4 md:p-6 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-bold">Bank reconciliation</h1>
          <p class="text-sm text-gray-500 mt-1">
            Positive amounts are money received. Negative amounts are money paid. All amounts in
            NPR.
          </p>
        </div>
        <AppButton v-if="canView" variant="ghost" :disabled="busy || loading" @click="run(refresh)"
          >Refresh</AppButton
        >
      </div>
      <p v-if="!canView" role="alert">You do not have permission to view bank reconciliation.</p>
      <template v-else>
        <p
          v-if="error && !statementModal && !lineModal && !voucherModal && !actionModal"
          class="text-red-600"
          role="alert"
        >
          {{ error }}
        </p>
        <div class="grid gap-4 md:grid-cols-[1fr_1fr_auto] items-end">
          <AppSelect
            v-model="accountId"
            label="Bank account"
            :options="accountOptions"
            :disabled="busy"
          />
          <AppSelect
            v-model="statementId"
            label="Statement period"
            :options="statementOptions"
            :disabled="busy"
          />
          <AppButton
            v-if="canManage && account?.is_active"
            :disabled="busy || statements.some((s) => s.status !== 'closed')"
            @click="newStatement"
            >New statement</AppButton
          >
        </div>
        <p v-if="!accounts.length && !busy" class="text-gray-500">
          Register a bank account under Accounting → Bank accounts to begin.
        </p>
        <p v-if="loading" role="status">Loading statement…</p>
        <template v-if="statement">
          <AppCard
            :title="`${statement.bank_account.nickname} · ${statement.period_start} to ${statement.period_end}`"
          >
            <div class="flex flex-wrap justify-between gap-4">
              <div>
                <span
                  class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-200 text-sm"
                  >{{ statement.status }}</span
                >
                <p class="text-sm mt-3">
                  Opening {{ money(statement.opening_balance) }} · Closing
                  {{ money(statement.closing_balance) }}
                </p>
              </div>
              <div class="flex flex-wrap gap-2 items-start">
                <AppButton
                  v-if="statement.source_file_name"
                  variant="ghost"
                  size="sm"
                  @click="
                    download(`${endpoint}/${statement.id}/source`, statement.source_file_name)
                  "
                  >Source file</AppButton
                >
                <AppButton
                  v-if="canClose && statement.status !== 'closed'"
                  :disabled="busy || !account?.is_active"
                  @click="askAction('close')"
                  >Close period</AppButton
                >
                <AppButton
                  v-if="canClose && statement.status === 'closed'"
                  :disabled="busy || statements[0]?.id !== statement.id"
                  @click="askAction('reopen')"
                  >Reopen</AppButton
                >
                <AppButton
                  v-if="editable && !activeGroups.length"
                  variant="danger"
                  size="sm"
                  :disabled="busy"
                  @click="askAction('discard')"
                  >Discard draft</AppButton
                >
              </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4 mt-5">
              <div
                v-for="(label, key) in {
                  book_balance: 'Book balance',
                  outstanding_total: 'Outstanding ledger',
                  adjusted_statement_balance: 'Adjusted statement',
                  difference: 'Difference',
                }"
                :key="key"
                class="rounded-xl bg-gray-50 dark:bg-gray-800 p-4"
              >
                <p class="text-xs text-gray-500">{{ label }}</p>
                <p class="font-mono text-lg mt-1">{{ money(detail.summary[key]) }}</p>
              </div>
            </div>
            <div v-if="editable" class="flex flex-wrap items-end gap-3 mt-4">
              <AppInput v-model="closingBalance" nepali-number label="Correct closing balance (NPR)" /><AppButton
                variant="ghost"
                :disabled="busy"
                @click="
                  run(async () => {
                    await api.put(`${endpoint}/${statement.id}`, {
                      closing_balance: closingBalance,
                    })
                    await loadDetail()
                  })
                "
                >Update balance</AppButton
              ><span class="text-sm text-gray-500"
                >Statement total difference: {{ money(detail.summary.statement_difference) }}</span
              >
            </div>
          </AppCard>
          <div
            v-if="editable"
            class="flex flex-wrap justify-between gap-3 p-4 rounded-xl bg-blue-50 dark:bg-blue-950"
          >
            <p class="text-sm">
              Selected statement: <b>{{ money(selectedStatementTotal) }}</b> · Selected ledger:
              <b>{{ money(selectedLedgerTotal) }}</b>
            </p>
            <AppButton
              :disabled="busy || !selectedLines.length || !selectedLedger.length"
              @click="match()"
              >Match selected lines</AppButton
            >
          </div>
          <div class="grid gap-5 xl:grid-cols-2">
            <AppCard title="Statement lines"
              ><div class="flex justify-between items-center mb-3">
                <p class="text-sm text-gray-500">{{ statement.lines.length }} lines</p>
                <AppButton v-if="editable" size="sm" :disabled="busy" @click="openLine()"
                  >Add manual line</AppButton
                >
              </div>
              <div class="overflow-auto max-h-[620px]">
                <table class="w-full text-sm text-left">
                  <thead>
                    <tr class="border-b dark:border-gray-700">
                      <th class="p-2">Select</th>
                      <th class="p-2">Date / description</th>
                      <th class="p-2 text-right">Amount</th>
                      <th class="p-2">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="line in statement.lines"
                      :key="line.id"
                      class="border-b border-gray-100 dark:border-gray-800"
                      :class="line.excluded_at ? 'opacity-60' : ''"
                    >
                      <td class="p-2">
                        <input
                          v-if="editable && !isMatched(line) && !line.excluded_at"
                          v-model="selectedLines"
                          type="checkbox"
                          :value="line.id"
                          :aria-label="`Select statement line ${line.id}`"
                          :disabled="busy"
                        /><span v-else class="text-xs">{{
                          line.excluded_at ? 'Excluded' : isMatched(line) ? 'Matched' : ''
                        }}</span>
                      </td>
                      <td class="p-2">
                        <span class="font-mono text-xs">{{ line.transaction_date }}</span>
                        <p>{{ line.description }}</p>
                        <p class="text-xs text-gray-500">{{ line.reference }}</p>
                        <p v-if="line.exclusion_reason" class="text-xs">
                          {{ line.exclusion_reason }}
                        </p>
                      </td>
                      <td class="p-2 text-right font-mono whitespace-nowrap">
                        {{ money(line.amount) }}
                      </td>
                      <td class="p-2">
                        <div v-if="editable && !isMatched(line)" class="flex flex-wrap gap-1">
                          <template v-if="!line.excluded_at"
                            ><AppButton
                              v-if="suggestionFor(line)"
                              size="xs"
                              variant="primary"
                              :disabled="busy"
                              @click="
                                match([line.id], [suggestionFor(line).transaction_id], 'suggested')
                              "
                              >Match #{{ suggestionFor(line).transaction_id }} ({{
                                suggestionFor(line).days_apart
                              }}d)</AppButton
                            ><AppButton
                              size="xs"
                              variant="ghost"
                              :disabled="busy"
                              @click="openVoucher(line)"
                              >Create voucher</AppButton
                            ><AppButton
                              v-if="line.source_type === 'manual'"
                              size="xs"
                              variant="ghost"
                              :disabled="busy"
                              @click="openLine(line)"
                              >Edit</AppButton
                            ><AppButton
                              size="xs"
                              variant="ghost"
                              :disabled="busy"
                              @click="askAction('exclude', line)"
                              >Exclude</AppButton
                            ><AppButton
                              v-if="line.source_type === 'manual'"
                              size="xs"
                              variant="ghost"
                              :disabled="busy"
                              @click="askAction('deleteLine', line)"
                              >Remove</AppButton
                            ></template
                          >
                          <AppButton
                            v-else
                            size="xs"
                            variant="ghost"
                            :disabled="busy"
                            @click="askAction('restore', line)"
                            >Restore</AppButton
                          >
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <p v-if="!statement.lines.length" class="py-6 text-gray-500">
                  No statement lines. Add them manually or discard this draft and import a completed
                  template.
                </p>
              </div>
            </AppCard>
            <AppCard
              :title="
                statement.status === 'closed' ? 'Outstanding at close' : 'Unmatched bank ledger'
              "
            >
              <p class="text-xs text-gray-500 mb-3">
                Includes prior outstanding entries through this period end.
              </p>
              <div class="overflow-auto max-h-[620px]">
                <table class="w-full text-sm text-left">
                  <thead>
                    <tr class="border-b dark:border-gray-700">
                      <th class="p-2">Select / ID</th>
                      <th class="p-2">Date / voucher</th>
                      <th class="p-2 text-right">Bank movement</th>
                    </tr>
                  </thead>
                  <tbody>
                    <template v-if="statement.status !== 'closed'"
                      ><tr
                        v-for="line in detail.ledger"
                        :key="line.id"
                        class="border-b border-gray-100 dark:border-gray-800"
                      >
                        <td class="p-2">
                          <input
                            v-if="editable"
                            v-model="selectedLedger"
                            :value="line.id"
                            type="checkbox"
                            :disabled="busy"
                            :aria-label="`Select ledger line ${line.id}`"
                          />
                          #{{ line.id }}
                        </td>
                        <td class="p-2">
                          <p>
                            {{ line.transaction_entry?.transaction_date }} ·
                            {{ line.transaction_entry?.voucher_no }}
                          </p>
                          <p class="text-gray-500">
                            {{ line.general_ledger || line.transaction_entry?.description }}
                          </p>
                        </td>
                        <td class="p-2 text-right font-mono">{{ money(signed(line)) }}</td>
                      </tr></template
                    >
                    <template v-else
                      ><tr
                        v-for="item in detail.summary.outstanding"
                        :key="item.id"
                        class="border-b border-gray-100 dark:border-gray-800"
                      >
                        <td class="p-2">#{{ item.transaction_id }}</td>
                        <td class="p-2">
                          {{ item.transaction?.transaction_entry?.transaction_date }} ·
                          {{ item.transaction?.transaction_entry?.voucher_no }}
                        </td>
                        <td class="p-2 text-right font-mono">{{ money(item.signed_amount) }}</td>
                      </tr></template
                    >
                  </tbody>
                </table>
              </div>
            </AppCard>
          </div>
          <AppCard title="Confirmed matches"
            ><div
              v-for="group in activeGroups"
              :key="group.id"
              class="flex justify-between gap-3 py-3 border-b border-gray-100 dark:border-gray-800"
            >
              <div>
                <p class="text-sm font-medium">Match #{{ group.id }} · {{ group.match_method }}</p>
                <p class="text-xs text-gray-500">
                  Statement lines {{ group.statement_lines.map((l) => `#${l.id}`).join(', ') }} ↔
                  Ledger lines {{ group.transactions.map((t) => `#${t.id}`).join(', ') }}
                </p>
              </div>
              <AppButton
                v-if="editable"
                variant="ghost"
                size="sm"
                :disabled="busy"
                @click="askAction('unmatch', group)"
                >Unmatch</AppButton
              >
            </div>
            <p v-if="!activeGroups.length" class="text-sm text-gray-500">
              No confirmed matches yet.
            </p></AppCard
          >
          <AppCard title="Audit history"
            ><div class="max-h-80 overflow-auto">
              <details
                v-for="event in [...statement.events].reverse()"
                :key="event.id"
                class="py-2 text-sm border-b border-gray-100 dark:border-gray-800"
              >
                <summary class="cursor-pointer">
                  {{ event.created_at }} · {{ event.user?.name || 'System' }} ·
                  {{ event.event_type.replaceAll('_', ' ') }}
                </summary>
                <pre class="whitespace-pre-wrap text-xs mt-2">{{
                  JSON.stringify(event.payload, null, 2)
                }}</pre>
              </details>
            </div></AppCard
          >
        </template>
      </template>
    </div>

    <AppTeleport v-model="statementModal" title="New bank statement" size="xl">
      <form class="space-y-4" @submit.prevent="createStatement">
        <div class="grid gap-4 sm:grid-cols-2">
          <AppInput
            v-model="statementForm.period_start"
            label="Start date"
            type="date"
            required
          /><AppInput
            v-model="statementForm.period_end"
            label="End date"
            type="date"
            required
          /><AppInput
            v-model="statementForm.opening_balance"
            nepali-number
            label="Opening balance"
            required
          /><AppInput v-model="statementForm.closing_balance" nepali-number label="Closing balance" required />
        </div>
        <p class="text-sm text-gray-500">
          Enter lines manually after creating the statement, or upload the fixed template. Dates
          must be YYYY-MM-DD text. Amounts are signed decimals. XLSX files must have one worksheet.
        </p>
        <div class="flex flex-wrap items-center gap-3">
          <AppButton
            type="button"
            variant="ghost"
            @click="download(`${endpoint}/template`, 'bank-statement-template.csv')"
            >Download CSV template</AppButton
          ><input
            type="file"
            accept=".csv,.xlsx"
            aria-label="Statement file"
            @change="selectFile"
          /><AppButton
            v-if="file"
            type="button"
            variant="secondary"
            :disabled="busy"
            @click="previewFile"
            >Preview file</AppButton
          >
        </div>
        <div v-if="preview" class="text-sm">
          <p>
            {{ preview.lines.length }} parsed lines ·
            {{ preview.valid ? 'Ready to import' : 'Fix the errors below' }}
          </p>
          <ul v-if="preview.errors.length" class="text-red-600 list-disc pl-5">
            <li v-for="(e, i) in preview.errors" :key="i">
              {{ e.row ? `Row ${e.row}: ` : '' }}{{ e.messages.join(' ') }}
            </li>
          </ul>
          <div class="max-h-60 overflow-auto mt-2">
            <table class="w-full text-left">
              <tbody>
                <tr v-for="(line, i) in preview.lines" :key="i">
                  <td class="p-1">{{ line.transaction_date }}</td>
                  <td class="p-1">{{ line.reference }}</td>
                  <td class="p-1">{{ line.description }}</td>
                  <td class="p-1 text-right">{{ money(line.amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <p v-if="error" role="alert" class="text-red-600">{{ error }}</p>
        <div class="flex justify-end gap-2">
          <AppButton type="button" variant="ghost" @click="statementModal = false">Cancel</AppButton
          ><AppButton type="submit" :loading="busy" :disabled="Boolean(file) && !preview?.valid">{{
            file ? 'Import statement' : 'Create manual statement'
          }}</AppButton>
        </div>
      </form>
    </AppTeleport>
    <AppTeleport
      v-model="lineModal"
      :title="editingLine ? 'Edit manual line' : 'Add manual line'"
      size="lg"
      ><form class="space-y-4" @submit.prevent="saveLine">
        <div class="grid sm:grid-cols-2 gap-4">
          <AppInput
            v-model="lineForm.transaction_date"
            type="date"
            label="Date"
            required
          /><AppInput v-model="lineForm.reference" label="Reference" /><AppInput
            v-model="lineForm.amount"
            nepali-number
            label="Signed amount (NPR)"
            required
          /><AppInput v-model="lineForm.running_balance" nepali-number label="Running balance (optional)" />
        </div>
        <AppInput v-model="lineForm.description" label="Description" required />
        <p v-if="error" role="alert" class="text-red-600">{{ error }}</p>
        <div class="flex justify-end">
          <AppButton type="submit" :loading="busy">Save line</AppButton>
        </div>
      </form></AppTeleport
    >
    <AppTeleport v-model="voucherModal" title="Create and match voucher" size="lg"
      ><form class="space-y-4" @submit.prevent="createVoucher">
        <p class="text-sm">
          {{ voucherLine?.description }} · Bank
          {{ Number(voucherLine?.amount) > 0 ? 'debit' : 'credit' }}
          {{ money(voucherLine?.amount) }}. Select balancing counterpart accounts.
        </p>
        <div class="grid sm:grid-cols-2 gap-4">
          <AppSelect
            v-model="voucherForm.transaction_type_id"
            label="Transaction type"
            :options="options.transaction_types.map((t) => ({ value: t.id, label: `${t.code} - ${t.name}` }))"
            required
          />
        </div>
        <div v-for="(row, i) in voucherForm.counterparts" :key="i" class="flex items-end gap-2">
          <AppSelect
            v-model="row.chart_of_account_id"
            class="flex-1"
            label="Counterpart ledger"
            :options="counterpartOptions"
            required
          /><AppInput v-model="row.amount" nepali-number label="Amount" class="w-32" required /><AppButton
            v-if="voucherForm.counterparts.length > 1"
            type="button"
            variant="ghost"
            @click="voucherForm.counterparts.splice(i, 1)"
            >Remove</AppButton
          >
        </div>
        <AppButton
          type="button"
          variant="ghost"
          @click="voucherForm.counterparts.push({ chart_of_account_id: '', amount: '' })"
          >Add counterpart</AppButton
        >
        <p v-if="error" role="alert" class="text-red-600">{{ error }}</p>
        <div class="flex justify-end">
          <AppButton type="submit" :loading="busy">Create voucher and match</AppButton>
        </div>
      </form></AppTeleport
    >
    <AppTeleport
      v-model="actionModal"
      :title="actionTitles[pendingAction?.type] || 'Confirm action'"
      size="md"
      ><form class="space-y-4" @submit.prevent="confirmAction">
        <p v-if="pendingAction?.type === 'close'" class="text-sm">
          Closing requires all included lines to be matched and both balance differences to be
          within NPR 0.01. Outstanding ledger entries carry forward.
        </p>
        <p v-else-if="pendingAction?.type === 'discard'" class="text-sm">
          Discard this unmatched draft and its lines? Its audit record and source file will be
          retained.
        </p>
        <p v-else class="text-sm">
          Confirm this change to the statement. The action will be recorded in the audit history.
        </p>
        <AppInput v-if="needsReason" v-model="actionReason" label="Reason" required />
        <p v-if="error" role="alert" class="text-red-600">{{ error }}</p>
        <div class="flex justify-end gap-2">
          <AppButton type="button" variant="ghost" @click="actionModal = false">Cancel</AppButton
          ><AppButton type="submit" :loading="busy" :disabled="needsReason && !actionReason.trim()"
            >Confirm</AppButton
          >
        </div>
      </form></AppTeleport
    >
  </AppLayout>
</template>
