<template>
    <AppLayout>
        <div class="p-3 md:p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">{{ pageTitle }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Enter a {{ config.label.toLowerCase() }} with balanced debit and credit lines.
                    </p>
                </div>
            </div>

            <div v-if="!canViewTransactionEntries"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view transaction entries.
                </p>
            </div>

            <template v-else>
                <form class="space-y-3" @submit.prevent="saveTransactionEntry">
                    <AppCard>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <AppInput v-model="form.voucher_no" label="Voucher No." readonly
                                :disabled="loadingEntry || loadingLookups" />

                            <AppInput v-model="form.transaction_date" label="Transaction Date" type="date" required
                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />

                            <div>
                                <AppInput :model-value="fiscalYearForDate?.fiscal_year || ''" label="Fiscal Year"
                                    readonly placeholder="Set by the date" :disabled="loadingEntry || loadingLookups" />
                                <p v-if="form.transaction_date && !loadingLookups && !fiscalYearForDate"
                                    class="mt-1 text-xs text-red-500">
                                    No fiscal year covers this date.
                                </p>
                            </div>
                        </div>
                    </AppCard>

                    <AppCard>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm" :class="lineConfig.bankColumns ? 'min-w-[1180px]' : 'min-w-[1000px]'">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-800 text-left">
                                        <th class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400 min-w-[340px]">General Ledger</th>
                                        <th class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400">Description</th>
                                        <th v-if="lineConfig.bankColumns" class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400">Cheque Number</th>
                                        <th class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400">Debit Amount</th>
                                        <th class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400">Credit Amount</th>
                                        <th class="px-2 py-2 font-semibold text-gray-500 dark:text-gray-400 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in rows" :key="row.local_id"
                                        class="border-b border-gray-100 dark:border-gray-800 last:border-0">
                                        <td class="px-2 py-2 align-top">
                                            <AppSelect :model-value="row.chart_of_account_id" :options="ledgerOptionsFor(row)"
                                                :filter-by="filterLedgerOption"
                                                placeholder="Search ledger" search-placeholder="Code or ledger name" size="sm"
                                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups"
                                                @search="text => (ledgerSearch[row.local_id] = text)"
                                                @update:modelValue="value => pickLedger(row, value)" />
                                            <p v-if="row.chart_of_account_id" class="mt-1 text-xs text-gray-400">
                                                {{ ledgerPathFor(row.chart_of_account_id) }}
                                            </p>
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <AppInput v-model="row.description" type="text" placeholder="Description"
                                                maxlength="255" size="sm" input-class="!py-2"
                                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />
                                        </td>
                                        <td v-if="lineConfig.bankColumns" class="px-2 py-2 align-top">
                                            <AppInput v-model="row.cheque_number" type="text" placeholder="Cheque number"
                                                maxlength="50" size="sm" input-class="!py-2"
                                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <AppInput v-model="row.debit_amount" type="number" min="0" step="0.01"
                                                placeholder="0.00" size="sm" input-class="!py-2"
                                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <AppInput v-model="row.credit_amount" type="number" min="0" step="0.01"
                                                placeholder="0.00" size="sm" input-class="!py-2"
                                                :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />
                                        </td>
                                        <td class="px-2 py-2 align-top">
                                            <div class="flex justify-end">
                                                <AppButton v-if="canCreateTransactionEntry" variant="icon-danger" type="button"
                                                    title="Remove row" @click="removeRow(index)">
                                                    <Trash2 class="w-4 h-4" />
                                                </AppButton>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2">
                                <p class="text-xs uppercase tracking-wide text-gray-400">Total Debit</p>
                                <p class="mt-0.5 text-base font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatAmount(totalDebit) }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2">
                                <p class="text-xs uppercase tracking-wide text-gray-400">Total Credit</p>
                                <p class="mt-0.5 text-base font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatAmount(totalCredit) }}
                                </p>
                            </div>
                            <div class="rounded-xl border px-3 py-2"
                                :class="balanceClass">
                                <p class="text-xs uppercase tracking-wide">Status</p>
                                <p class="mt-1 text-sm font-semibold">
                                    {{ balanceMessage }}
                                </p>
                            </div>
                        </div>

                        <p v-if="formError" class="mt-3 text-sm text-red-500">
                            {{ formError }}
                        </p>
                    </AppCard>

                    <AppCard>
                        <AppInput v-model="form.description" label="Narration" type="textarea" :rows="3"
                            :disabled="!canCreateTransactionEntry || loadingEntry || loadingLookups" />
                    </AppCard>

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <AppButton type="button" variant="ghost" :disabled="saving || loadingEntry || loadingLookups"
                            @click="resetForm">
                            Reset
                        </AppButton>
                        <AppButton type="button" variant="success"
                            :disabled="!canCreateTransactionEntry || saving || loadingEntry || loadingLookups"
                            @click="addRow">
                            <Plus class="w-4 h-4" />
                            Add
                        </AppButton>
                        <AppButton v-if="canCreateTransactionEntry" type="submit" variant="primary" :loading="saving"
                            :disabled="!isBalanced || loadingEntry || loadingLookups || voucherLocked || !form.transaction_type_id">
                            {{ isEditing ? 'Update' : 'Save' }}
                        </AppButton>
                    </div>
                </form>
            </template>
        </div>
        <AppTeleport v-model="ledgerModalOpen" title="Add Ledger" size="sm">
            <form class="space-y-4" @submit.prevent="saveLedger">
                <AppInput v-model="ledgerForm.account_name" label="Ledger Name" placeholder="e.g. Office Rent" required
                    maxlength="255" />
                <AppSelect v-model="ledgerForm.account_sub_type_id" label="Ledger Group" :options="subTypeOptions"
                    placeholder="Select ledger group" search-placeholder="Type or group" required
                    @update:modelValue="suggestCode" />
                <div class="grid grid-cols-2 gap-3">
                    <AppInput v-model="ledgerForm.code" label="Code" placeholder="e.g. B2.01" required maxlength="255" />
                    <AppInput v-model="ledgerForm.budget_code" label="Budget Code" placeholder="N/A" required
                        maxlength="255" />
                </div>
                <p v-if="ledgerError" class="text-sm text-red-500">{{ ledgerError }}</p>
            </form>
            <template #footer>
                <AppButton variant="ghost" :disabled="savingLedger" @click="ledgerModalOpen = false">Cancel</AppButton>
                <AppButton variant="primary" :loading="savingLedger" @click="saveLedger">Add Ledger</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onActivated, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Plus, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'
import { voucherForm, voucherLineConfig, voucherLinePayload, voucherTabLabel, voucherTypeError } from '@/lib/voucherForms'
import { useTabsStore } from '@/stores/tabs'
import { addLedgerOption, filterLedgerOption, ledgerOption, ledgerPath, newLedgerName, suggestLedgerCode } from '@/lib/ledgers'

const props = defineProps({
    // Transaction type slug this form creates (journal, payment or bank receipt voucher).
    voucherType: { type: String, required: true },
})

const route = useRoute()
const tabsStore = useTabsStore()
const config = computed(() => voucherForm(props.voucherType))
const { canViewTransactionEntries, canCreateTransactionEntry, canCreateChartOfAccount } = useAccountingPermissions()

const loadingLookups = ref(false)
const lookupsLoaded = ref(false)
const loadingEntry = ref(false)
const voucherLoading = ref(false)
const saving = ref(false)
const formError = ref('')
const voucherLocked = ref(false)
const suppressVoucherWatcher = ref(false)

const accountTypes = ref([])
const accountSubTypes = ref([])
const chartOfAccounts = ref([])
const transactionTypes = ref([])

const editingId = ref(null)
const form = ref(blankForm())
const rows = ref([blankRow()])

const chartOfAccountMap = computed(() =>
    new Map(chartOfAccounts.value.map(item => [String(item.id), item]))
)

const isEditing = computed(() => Boolean(editingId.value))
const fiscalYears = ref([])

// The server files a voucher under the fiscal year its date falls in; show that here.
const fiscalYearForDate = computed(() => {
    const date = form.value.transaction_date
    if (!date) return null
    return fiscalYears.value.find(year =>
        year.start_date && year.end_date
        && String(year.start_date).slice(0, 10) <= date
        && String(year.end_date).slice(0, 10) >= date) || null
})

// Ledgers are chart of accounts heads; type and sub type follow from the ledger.
const ledgerOptions = computed(() => chartOfAccounts.value.map(ledgerOption))

// Typed text per line; offers "+ Add ledger" for a name that doesn't exist yet.
const ledgerSearch = ref({})

function ledgerOptionsFor(row) {
    const add = canCreateChartOfAccount.value && !voucherLocked.value
        ? addLedgerOption(ledgerSearch.value[row.local_id], chartOfAccounts.value.map(chart => chart.account_name))
        : null
    return add ? [add, ...ledgerOptions.value] : ledgerOptions.value
}

function pickLedger(row, value) {
    const name = newLedgerName(value)
    ledgerSearch.value[row.local_id] = ''
    if (name !== null) {
        openLedgerModal(row, name)
        return
    }
    row.chart_of_account_id = value
}

const ledgerPathFor = id => ledgerPath(chartOfAccountMap.value.get(String(id)))

const subTypeOptions = computed(() => {
    const typeNames = new Map(accountTypes.value.map(type => [String(type.id), type.name]))
    return accountSubTypes.value.map(subType => ({
        value: String(subType.id),
        label: [typeNames.get(String(subType.account_type_id)), `${subType.code} - ${subType.name}`].filter(Boolean).join(' › '),
    }))
})

const selectedTransactionType = computed(() =>
    transactionTypes.value.find(type => String(type.id) === String(form.value.transaction_type_id)) || null
)

// This form's own type; vouchers of other types open here read-only (from Manage Transactions).
const formTransactionType = computed(() =>
    transactionTypes.value.find(type => type.slug === config.value.slug) || null
)

// Columns follow the voucher's own type, so editing never drops its cheque numbers.
const lineConfig = computed(() => voucherLineConfig(config.value.slug, selectedTransactionType.value?.slug))

const pageTitle = computed(() => isEditing.value
    ? `Edit ${selectedTransactionType.value?.name || config.value.label}`
    : `Create ${config.value.label}`)

const totalDebit = computed(() =>
    rows.value.reduce((sum, row) => sum + toAmount(row.debit_amount), 0)
)

const totalCredit = computed(() =>
    rows.value.reduce((sum, row) => sum + toAmount(row.credit_amount), 0)
)

const balanceDifference = computed(() =>
    Math.abs(roundAmount(totalDebit.value) - roundAmount(totalCredit.value))
)

const isBalanced = computed(() =>
    rows.value.length > 0 &&
    roundAmount(totalDebit.value) > 0 &&
    balanceDifference.value <= 0.01
)

const balanceMessage = computed(() => {
    if (!rows.value.length) return 'Add at least one row.'
    if (balanceDifference.value <= 0.01 && roundAmount(totalDebit.value) > 0) return 'Balanced'
    if (roundAmount(totalDebit.value) === 0 && roundAmount(totalCredit.value) === 0) return 'Enter debit and credit amounts.'
    return `Out of balance by ${formatAmount(balanceDifference.value)}`
})

const balanceClass = computed(() =>
    balanceDifference.value <= 0.01 && roundAmount(totalDebit.value) > 0
        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/20 dark:text-emerald-300'
        : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-300'
)

const transactionId = computed(() => {
    const id = route.query.id
    return id ? String(id) : ''
})

function blankForm() {
    return {
        voucher_no: '',
        transaction_date: todayString(),
        transaction_type_id: '',
        vendor_id: '',
        description: '',
    }
}

function blankRow() {
    return {
        local_id: makeLocalId(),
        chart_of_account_id: '',
        general_ledger: '',
        description: '',
        cheque_number: '',
        debit_amount: '',
        credit_amount: '',
    }
}

function makeLocalId() {
    return `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
}

function todayString() {
    return new Date().toLocaleDateString('en-CA')
}

function resetFormState() {
    voucherLocked.value = false
    formError.value = ''
    form.value = blankForm()
    // The type is fixed by the menu item; lookups must be loaded first.
    form.value.transaction_type_id = formTransactionType.value ? String(formTransactionType.value.id) : ''
    const typeError = voucherTypeError(config.value.slug, { loaded: lookupsLoaded.value, found: Boolean(formTransactionType.value) })
    if (typeError) formError.value = typeError
    rows.value = [blankRow()]
}

function addRow() {
    rows.value.push(blankRow())
}

function removeRow(index) {
    if (rows.value.length === 1) {
        rows.value[0] = blankRow()
        return
    }

    rows.value.splice(index, 1)
}

function cloneRow(transaction) {
    const chart = transaction.chart_of_account || transaction.chartOfAccount || null

    return {
        local_id: transaction.id ?? makeLocalId(),
        chart_of_account_id: chart?.id ? String(chart.id) : '',
        general_ledger: transaction.general_ledger || '',
        description: transaction.description || '',
        cheque_number: transaction.cheque_number || '',
        debit_amount: transaction.debit_amount != null ? String(transaction.debit_amount) : '',
        credit_amount: transaction.credit_amount != null ? String(transaction.credit_amount) : '',
    }
}

function applyLoadedEntry(entry) {
    formError.value = ''
    // Old vouchers may use a type that is no longer offered for new entries; keep it selectable for display.
    if (entry.transaction_type && !transactionTypes.value.some(type => type.id === entry.transaction_type.id)) {
        transactionTypes.value = [...transactionTypes.value, entry.transaction_type]
    }
    const lineLedgers = (entry.transactions || [])
        .map(line => line.chart_of_account || line.chartOfAccount)
        .filter(chart => chart && !chartOfAccountMap.value.has(String(chart.id)))
    if (lineLedgers.length) chartOfAccounts.value = [...chartOfAccounts.value, ...lineLedgers]
    editingId.value = entry.id
    form.value = {
        voucher_no: entry.voucher_no || '',
        transaction_date: entry.transaction_date || todayString(),
        transaction_type_id: entry.transaction_type_id ? String(entry.transaction_type_id) : '',
        vendor_id: entry.vendor_id ? String(entry.vendor_id) : '',
        description: entry.description || '',
    }
    rows.value = Array.isArray(entry.transactions) && entry.transactions.length
        ? entry.transactions.map(cloneRow)
        : [blankRow()]
}

function extractErrorMessage(error, fallback) {
    const data = error?.response?.data
    if (data?.message) return data.message

    const errors = data?.errors
    if (errors && typeof errors === 'object') {
        const firstMessage = Object.values(errors).flat().find(Boolean)
        if (firstMessage) return firstMessage
    }

    return fallback
}

function roundAmount(value) {
    return Math.round((Number(value) || 0) * 100) / 100
}

function toAmount(value) {
    if (value === '' || value == null) return 0
    const parsed = Number(value)
    return Number.isFinite(parsed) ? parsed : 0
}

function formatAmount(value) {
    return roundAmount(value).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })
}

function buildFallbackVoucherNo(date) {
    const code = selectedTransactionType.value?.code
    if (!code) return ''
    const compact = String(date || todayString()).replace(/-/g, '')
    return `${code}-${compact}-0001`
}

async function loadLookups() {
    loadingLookups.value = true
    try {
        const [accountTypesResp, subTypesResp, chartsResp, transactionTypesResp, fiscalYearsResp] =
            await Promise.all([
                api.get('/api/account-types'),
                api.get('/api/account-sub-types', { params: { per_page: 500 } }),
                api.get('/api/chart-of-accounts', { params: { per_page: 500 } }),
                api.get('/api/transaction-types', { params: { per_page: 500, manual: 1 } }),
                api.get('/api/transaction-entries/fiscal-years'),
            ])

        accountTypes.value = Array.isArray(accountTypesResp.data) ? accountTypesResp.data : []
        accountSubTypes.value = subTypesResp.data.data || subTypesResp.data || []
        chartOfAccounts.value = chartsResp.data.data || chartsResp.data || []
        transactionTypes.value = transactionTypesResp.data.data || transactionTypesResp.data || []
        fiscalYears.value = Array.isArray(fiscalYearsResp.data) ? fiscalYearsResp.data : []
        lookupsLoaded.value = true
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load voucher form data'))
    } finally {
        loadingLookups.value = false
    }
}

async function refreshVoucherNo() {
    if (isEditing.value) return
    // Numbers are per voucher type (JV-, PV-, BRV-), so wait until a type is chosen.
    if (!form.value.transaction_type_id) {
        form.value.voucher_no = ''
        return
    }

    voucherLoading.value = true
    try {
        const { data } = await api.get('/api/transaction-entries/next-voucher-no', {
            params: {
                date: form.value.transaction_date || todayString(),
                transaction_type_id: form.value.transaction_type_id,
            },
        })
        form.value.voucher_no = data.voucher_no || buildFallbackVoucherNo(form.value.transaction_date)
    } catch (error) {
        form.value.voucher_no = buildFallbackVoucherNo(form.value.transaction_date)
        toast.error(extractErrorMessage(error, 'Failed to generate voucher number'))
    } finally {
        voucherLoading.value = false
    }
}

async function loadTransactionEntry(id) {
    if (!id) return

    loadingEntry.value = true
    try {
        const { data } = await api.get(`/api/transaction-entries/${id}`)
        applyLoadedEntry(data)
        // Auto-posted (policy) vouchers and reconciled vouchers open read-only.
        voucherLocked.value = Boolean(data.posting_locked || data.reconciliation_locked)
        if (voucherLocked.value) formError.value = data.posting_lock_reason || data.reconciliation_lock_reason
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load transaction entry'))
    } finally {
        loadingEntry.value = false
    }
}

function validateRows() {
    if (!rows.value.length) {
        formError.value = 'Add at least one transaction row.'
        return false
    }

    for (let i = 0; i < rows.value.length; i += 1) {
        const row = rows.value[i]
        const debit = toAmount(row.debit_amount)
        const credit = toAmount(row.credit_amount)

        if (!row.chart_of_account_id) {
            formError.value = `Row ${i + 1}: select a general ledger.`
            return false
        }

        if (debit <= 0 && credit <= 0) {
            formError.value = `Row ${i + 1}: enter either a debit or credit amount.`
            return false
        }

        if (debit > 0 && credit > 0) {
            formError.value = `Row ${i + 1}: debit and credit cannot both be greater than zero.`
            return false
        }
    }

    if (!isBalanced.value) {
        formError.value = 'Total debit and credit amounts must match.'
        return false
    }

    return true
}

async function saveTransactionEntry() {
    if (voucherLocked.value) return
    formError.value = ''

    if (!canCreateTransactionEntry.value) {
        formError.value = 'You do not have permission to manage transaction entries.'
        return
    }

    if (!form.value.transaction_type_id) {
        formError.value = voucherTypeError(config.value.slug, { loaded: lookupsLoaded.value, found: Boolean(formTransactionType.value) })
            || 'The voucher form could not load its data. Reload the page and try again.'
        return
    }

    if (!form.value.transaction_date) {
        formError.value = 'Transaction date is required.'
        return
    }

    if (!validateRows()) return

    const payload = {
        // No payee field; an older voucher keeps the payee it was saved with.
        vendor_id: form.value.vendor_id ? Number(form.value.vendor_id) : null,
        transaction_type_id: Number(form.value.transaction_type_id),
        transaction_date: form.value.transaction_date,
        description: form.value.description?.trim() || null,
        transactions: rows.value.map(row => voucherLinePayload(row, lineConfig.value.bankColumns)),
    }

    saving.value = true
    try {
        if (isEditing.value) {
            const { data } = await api.put(`/api/transaction-entries/${editingId.value}`, payload)
            applyLoadedEntry(data)
            toast.success(`${selectedTransactionType.value?.name || config.value.label} updated`)
        } else {
            const { data } = await api.post('/api/transaction-entries', payload)
            toast.success(`${config.value.label} created`)
            resetFormState()
            form.value.voucher_no = buildFallbackVoucherNo(form.value.transaction_date)
            if (data?.voucher_no) {
                form.value.voucher_no = data.voucher_no
            } else {
                await refreshVoucherNo()
            }
        }
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to save transaction entry'))
    } finally {
        saving.value = false
    }
}

function resetForm() {
    if (isEditing.value) {
        loadTransactionEntry(editingId.value)
        return
    }

    resetFormState()
}

// Quick add: create a ledger without leaving the voucher and put it on the row that asked.
const ledgerModalOpen = ref(false)
const savingLedger = ref(false)
const ledgerError = ref('')
const ledgerRow = ref(null)
const ledgerForm = ref(blankLedger())

function blankLedger() {
    return { account_name: '', account_sub_type_id: '', code: '', budget_code: 'N/A' }
}

function openLedgerModal(row, name = '') {
    ledgerRow.value = row
    ledgerForm.value = { ...blankLedger(), account_name: name }
    ledgerError.value = ''
    ledgerModalOpen.value = true
}

function suggestCode(subTypeId) {
    const subType = accountSubTypes.value.find(item => String(item.id) === String(subTypeId))
    ledgerForm.value.code = suggestLedgerCode(subType?.code, chartOfAccounts.value.map(chart => chart.code))
}

async function saveLedger() {
    const data = ledgerForm.value
    if (!data.account_name.trim() || !data.account_sub_type_id || !data.code.trim() || !data.budget_code.trim()) {
        ledgerError.value = 'Ledger name, ledger group, code and budget code are required.'
        return
    }

    savingLedger.value = true
    ledgerError.value = ''
    try {
        const { data: ledger } = await api.post('/api/chart-of-accounts', {
            account_sub_type_id: Number(data.account_sub_type_id),
            code: data.code.trim(),
            budget_code: data.budget_code.trim(),
            account_name: data.account_name.trim(),
        })
        chartOfAccounts.value = [...chartOfAccounts.value, ledger]
        if (ledgerRow.value) ledgerRow.value.chart_of_account_id = String(ledger.id)
        ledgerModalOpen.value = false
        toast.success(`Ledger ${ledger.account_name} added`)
    } catch (error) {
        ledgerError.value = extractErrorMessage(error, 'Failed to add the ledger')
    } finally {
        savingLedger.value = false
    }
}

watch(() => [form.value.transaction_date, form.value.transaction_type_id], () => {
    if (!isEditing.value && !suppressVoucherWatcher.value) refreshVoucherNo()
})

watch(transactionId, async (id) => {
    if (id) {
        editingId.value = id
        await loadTransactionEntry(id)
    } else {
        editingId.value = null
        suppressVoucherWatcher.value = true
        resetFormState()
        await refreshVoucherNo()
        suppressVoucherWatcher.value = false
    }
})

// The workspace resets the tab label when the tab is reopened; show the loaded voucher's type.
const tabLabel = computed(() => voucherTabLabel(config.value.slug, isEditing.value ? selectedTransactionType.value : null))
watch(tabLabel, label => tabsStore.updateTabLabel(config.value.path, label))
onActivated(() => tabsStore.updateTabLabel(config.value.path, tabLabel.value))

onMounted(async () => {
    await loadLookups()

    if (transactionId.value) {
        editingId.value = transactionId.value
        await loadTransactionEntry(transactionId.value)
    } else {
        suppressVoucherWatcher.value = true
        resetFormState()
        await refreshVoucherNo()
        suppressVoucherWatcher.value = false
    }
})
</script>
