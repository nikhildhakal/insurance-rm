<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Accounting - Transactions</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Review transaction vouchers, edit entries, and inspect voucher lines.
                    </p>
                </div>

                <AppButton v-if="canCreateTransactionEntry" variant="primary" @click="goToCreate">
                    <Plus class="w-4 h-4" />
                    New Voucher
                </AppButton>
            </div>

            <div v-if="!canViewTransactionEntries"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view transaction entries.
                </p>
            </div>

            <template v-else>
                <AppCard title="Transaction Entries" subtitle="Search and manage voucher headers." buttons>
                    <template #buttons>
                        <AppButton variant="ghost" size="sm" :loading="loading" @click="loadTransactionEntries">
                            <RefreshCw class="w-4 h-4" />
                            Refresh
                        </AppButton>
                    </template>

                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                        <div class="flex-1 sm:min-w-[240px]">
                            <AppInput v-model="search" label="Search"
                                placeholder="Voucher no, date, type, vendor, policy no, narration, cheque no" />
                        </div>
                        <div class="sm:w-48">
                            <AppSelect v-model="fiscalYearId" label="Fiscal Year" :options="fiscalYearOptions"
                                placeholder="All fiscal years" :sort-options="false" :highlight-required="false"
                                @update:model-value="loadTransactionEntries" />
                        </div>
                        <div class="sm:w-48">
                            <AppSelect v-model="transactionTypeId" label="Transaction Type" :options="transactionTypeOptions"
                                placeholder="All types" :highlight-required="false"
                                @update:model-value="loadTransactionEntries" />
                        </div>
                        <div class="sm:w-40">
                            <AppSelect v-model="entryFilter" label="Entry" :options="entryOptions"
                                placeholder="All entries" :sort-options="false" :highlight-required="false"
                                @update:model-value="loadTransactionEntries" />
                        </div>
                        <div class="sm:w-40">
                            <AppInput v-model="dateFrom" type="date" label="Date From" :max="dateTo || undefined"
                                @update:model-value="loadTransactionEntries" />
                        </div>
                        <div class="sm:w-40">
                            <AppInput v-model="dateTo" type="date" label="Date To" :min="dateFrom || undefined"
                                @update:model-value="loadTransactionEntries" />
                        </div>
                        <AppButton v-if="hasExtraFilters" variant="ghost" size="sm" @click="clearFilters">
                            Clear filters
                        </AppButton>
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-2.5">
                            <p class="text-xs uppercase tracking-wide text-gray-400">Total</p>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                {{ filteredRows.length }}
                            </p>
                        </div>
                    </div>

                    <!-- Latest voucher number first. -->
                    <AppTable :columns="columns" :rows="filteredRows" :loading="loading" :show-search="false"
                        :paginate="true" :default-page-size="10" :show-page-size="true" :scroll="true"
                        exportable :export-file-name="exportFileName"
                        sort-field="voucher_no" sort-direction="desc">
                        <template #voucher_no="{ value }">
                            <span
                                class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-mono font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                {{ value || '-' }}
                            </span>
                        </template>

                        <template #transaction_date="{ value }">
                            <span class="font-mono text-xs text-gray-700 dark:text-gray-300">
                                {{ value || '-' }}
                            </span>
                        </template>

                        <template #transaction_type_name="{ value }">
                            <span class="text-gray-700 dark:text-gray-300">
                                {{ value || '-' }}
                            </span>
                        </template>

                        <template #vendor_name="{ row }">
                            <div class="flex flex-col">
                                <span class="font-medium text-gray-900 dark:text-gray-100">
                                    {{ row.vendor_name || '-' }}
                                </span>
                                <span class="text-xs text-gray-400">
                                    {{ row.vendor_vendor_id || '' }}
                                </span>
                            </div>
                        </template>

                        <template #description="{ value }">
                            <span class="block max-w-[420px] truncate text-gray-600 dark:text-gray-300">
                                {{ value || '-' }}
                            </span>
                        </template>

                        <template #actions="{ row }">
                            <div class="flex justify-end gap-2">
                                <AppButton v-if="canCreateTransactionEntry" variant="primary" size="xs" title="Edit"
                                    :disabled="row.reconciliation_locked || row.posting_locked"
                                    @click="goToEdit(row)">
                                    <Edit class="w-4 h-4" />
                                    Edit
                                </AppButton>
                                <AppButton variant="secondary" size="xs" title="Details" @click="openDetails(row)">
                                    <FileText class="w-4 h-4" />
                                    Details
                                </AppButton>
                                <AppButton v-if="canCreateTransactionEntry" variant="danger" size="xs" title="Delete"
                                    :disabled="row.reconciliation_locked || row.posting_locked"
                                    @click="confirmDelete(row)">
                                    <Trash2 class="w-4 h-4" />
                                    Delete
                                </AppButton>
                                <span v-if="row.posting_locked" class="text-xs text-sky-600" :title="row.posting_lock_reason">Auto-posted</span>
                                <span v-else-if="row.reconciliation_locked" class="text-xs text-amber-600" :title="row.reconciliation_lock_reason">Reconciliation locked</span>
                            </div>
                        </template>
                    </AppTable>
                </AppCard>
            </template>
        </div>

        <AppTeleport v-model="showDetailsModal" title="Transaction Details" size="xl" @close="closeDetails">
            <template #header-actions>
                <AppButton variant="icon-secondary" title="Print" aria-label="Print" @click="printDetails">
                    <Printer class="w-4 h-4" />
                </AppButton>
            </template>

            <div v-if="selectedEntry" class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-x-5 gap-y-2 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-900/70 px-4 py-2.5 lg:flex-nowrap">
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">JV No.</p>
                        <p class="font-mono text-sm font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ selectedEntry.voucher_no || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">Transaction Date</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ selectedEntry.transaction_date || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">Fiscal Year</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ selectedEntry.fiscal_year?.fiscal_year || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">Transaction Type</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ selectedEntry.transaction_type?.name || '-' }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">Customer/Vendor</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            {{ partyName(selectedEntry) }}
                        </p>
                        <p class="text-xs text-gray-400">
                            {{ partyRef(selectedEntry) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 whitespace-nowrap">Lines</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ selectedEntry.transactions?.length || 0 }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-400 mb-2">Narration</p>
                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-950 px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                        {{ selectedEntry.description || '-' }}
                    </div>
                </div>

                <!-- Lines stay in voucher order (no sort). -->
                <AppTable :columns="lineColumns" :rows="selectedTransactions" :show-search="false" :paginate="false"
                    :scroll="true" sort-field="">
                    <template #debit_amount="{ value }">
                        <span class="font-mono">{{ formatAmount(value) }}</span>
                    </template>
                    <template #credit_amount="{ value }">
                        <span class="font-mono">{{ formatAmount(value) }}</span>
                    </template>
                </AppTable>
            </div>

            <template #footer>
                <AppButton variant="ghost" @click="closeDetails">Close</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="deleteModalOpen" title="Delete Transaction" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <span class="font-semibold">{{ deleteTarget?.voucher_no }}</span>?
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="deleteTransaction">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Edit, FileText, Plus, Printer, RefreshCw, Trash2 } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { escapeHtml } from '@/lib/pdfWindow'
import { printHtml } from '@/lib/printHtml'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'
import { voucherFormPath } from '@/lib/voucherForms'
import { ledgerOption } from '@/lib/ledgers'

const router = useRouter()
const { canViewTransactionEntries, canCreateTransactionEntry } = useAccountingPermissions()

const transactionEntries = ref([])
const loading = ref(false)
const deleting = ref(false)
const search = ref('')
const deleteTarget = ref(null)
const showDetailsModal = ref(false)
const selectedEntry = ref(null)
const fiscalYears = ref([])
const fiscalYearId = ref('')
const transactionTypes = ref([])
const transactionTypeId = ref('')
const entryFilter = ref('')
const dateFrom = ref('')
const dateTo = ref('')

const transactionTypeOptions = computed(() => transactionTypes.value.map(type => ({
    value: String(type.id),
    label: type.code ? `${type.name} (${type.code})` : type.name,
})))
// Auto-posted: vouchers the system posts (policies, deposits, refunds); they can't be edited here.
const entryOptions = [
    { value: 'manual', label: 'Manual' },
    { value: 'auto', label: 'Auto-posted' },
]
const hasExtraFilters = computed(() => Boolean(transactionTypeId.value || entryFilter.value || dateFrom.value || dateTo.value))

function clearFilters() {
    transactionTypeId.value = ''
    entryFilter.value = ''
    dateFrom.value = ''
    dateTo.value = ''
    loadTransactionEntries()
}

const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({
    value: String(year.id),
    label: year.fiscal_year,
})))

// Voucher numbers are {PREFIX}-{YYYYMMDD}-{serial}: order by date and serial, not by the
// type prefix, so the latest voucher of any type comes first. Ties fall back to entry order.
const voucherSortKey = row => {
    const match = String(row.voucher_no || '').match(/(\d{8})-(\d+)$/)
    return match ? `${match[1]}-${match[2].padStart(10, '0')}` : ''
}
function sortByVoucherNo(rows, order) {
    const direction = order === 'asc' ? 1 : -1
    return rows.sort((a, b) => (
        voucherSortKey(a).localeCompare(voucherSortKey(b)) || (Number(a.id) - Number(b.id))
    ) * direction)
}

const columns = [
    { key: 'voucher_no', label: 'JV No.', sortable: true, width: '120px', numeric: false, sortFunction: sortByVoucherNo },
    { key: 'transaction_date', label: 'Transaction Date', sortable: true, width: '140px' },
    { key: 'fiscal_year_name', label: 'Fiscal Year', sortable: true, width: '110px' },
    { key: 'transaction_type_name', label: 'Transaction Type', sortable: true, width: '160px' },
    // Export keeps the vendor id / policy number shown under the name.
    { key: 'vendor_name', label: 'Name of Customer/s', sortable: true, width: '200px',
        exportValue: row => [row.vendor_name, row.vendor_vendor_id].filter(value => value && value !== '-').join(' - ') },
    { key: 'amount', label: 'Amount', sortable: true, width: '130px', numeric: true, align: 'right' },
    { key: 'description', label: 'Narration', sortable: true, width: '420px' },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right', width: '260px' },
]

// Policy and deposit vouchers have no vendor: show their customer (and policy number) instead.
const partyName = entry => entry.vendor?.name || entry.client?.c_name || entry.policy?.client?.c_name || '-'
const partyRef = entry => entry.vendor?.vendor_id
    || (entry.policy ? `Policy ${entry.policy.policy_number || '#' + entry.policy.id}` : '')
    || (entry.client?.code ? `Customer ${entry.client.code}` : '')

const tableRows = computed(() => transactionEntries.value.map(entry => ({
    ...entry,
    transaction_type_name: entry.transaction_type?.name || '-',
    fiscal_year_name: entry.fiscal_year?.fiscal_year || '-',
    vendor_name: partyName(entry),
    vendor_vendor_id: partyRef(entry),
    line_count: entry.transactions?.length || 0,
    // Voucher total (its debit side).
    amount: Math.round((entry.transactions || []).reduce((sum, line) => sum + Number(line.debit_amount || 0), 0) * 100) / 100,
})))

const exportFileName = computed(() => {
    const year = fiscalYears.value.find(item => String(item.id) === String(fiscalYearId.value))
    return year ? `transactions-${year.fiscal_year}` : 'transactions'
})

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return tableRows.value

    return tableRows.value.filter(row => {
        return [
            row.voucher_no,
            row.transaction_date,
            row.fiscal_year_name,
            row.transaction_type_name,
            row.vendor_name,
            row.vendor_vendor_id,
            row.description,
            row.line_count,
            ...(row.transactions || []).flatMap(line => [line.description, line.cheque_number, line.general_ledger,
                line.chart_of_account?.code, line.chart_of_account?.account_name]),
        ].some(value => String(value || '').toLowerCase().includes(q))
    })
})

const deleteModalOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: value => {
        if (!value) deleteTarget.value = null
    },
})

const lineColumns = [
    { key: 'ledger', label: 'General Ledger', sortable: false },
    // Free-text line note; auto vouchers put their narration (e.g. payment method, cheque) here.
    { key: 'particulars', label: 'Particulars', sortable: false },
    { key: 'description', label: 'Description', sortable: false },
    { key: 'cheque_number', label: 'Cheque Number', sortable: false },
    { key: 'debit_amount', label: 'Debit Amount', sortable: false, align: 'right' },
    { key: 'credit_amount', label: 'Credit Amount', sortable: false, align: 'right' },
]

const selectedTransactions = computed(() => (selectedEntry.value?.transactions || []).map(transaction => ({
    ...transaction,
    ledger: transaction.chart_of_account ? ledgerOption(transaction.chart_of_account).label : '-',
    particulars: transaction.general_ledger || '-',
    description: transaction.description || '-',
    cheque_number: transaction.cheque_number || '-',
})))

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

function goToCreate() {
    router.push(voucherFormPath('journal-voucher'))
}

// Each voucher opens in its own type's form; other types open in the journal form, read-only.
function goToEdit(row) {
    router.push({
        path: voucherFormPath(row.transaction_type?.slug),
        query: { id: row.id },
    })
}

function openDetails(row) {
    selectedEntry.value = row
    showDetailsModal.value = true
}

function closeDetails() {
    showDetailsModal.value = false
    selectedEntry.value = null
}

function printDetails() {
    const entry = selectedEntry.value
    if (!entry) return

    const lines = selectedTransactions.value
    const total = key => formatAmount(lines.reduce((sum, line) => sum + Number(line[key] || 0), 0))
    const isAmount = column => column.align === 'right'
    const cell = (tag, value, column) => `<${tag}${isAmount(column) ? ' class="amount"' : ''}>${escapeHtml(value)}</${tag}>`
    const summary = [
        ['JV No.', entry.voucher_no || '-'],
        ['Transaction Date', entry.transaction_date || '-'],
        ['Fiscal Year', entry.fiscal_year?.fiscal_year || '-'],
        ['Transaction Type', entry.transaction_type?.name || '-'],
        ['Customer/Vendor', [partyName(entry), partyRef(entry)].filter(Boolean).join(' - ')],
        ['Lines', lines.length],
    ]

    printHtml(`<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>${escapeHtml(entry.voucher_no || 'Transaction')}</title>
<style>
    @page { size: A4 landscape; margin: 12mm; }
    body { margin: 0; font: 12px Arial, 'Noto Sans Devanagari', sans-serif; color: #111; }
    h1 { margin: 0 0 10px; font-size: 16px; }
    dl { display: flex; justify-content: space-between; gap: 16px; margin: 0 0 10px; }
    dt { font-size: 10px; text-transform: uppercase; color: #555; }
    dd { margin: 2px 0 0; font-weight: bold; }
    p { white-space: pre-line; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
    .amount { text-align: right; white-space: nowrap; }
    tr { break-inside: avoid; }
    tbody + tbody td { font-weight: bold; }
</style>
</head>
<body>
<h1>Transaction Details</h1>
<dl>${summary.map(([label, value]) => `<div><dt>${label}</dt><dd>${escapeHtml(value)}</dd></div>`).join('')}</dl>
<p><strong>Narration:</strong> ${escapeHtml(entry.description || '-')}</p>
<table>
<thead><tr>${lineColumns.map(column => cell('th', column.label, column)).join('')}</tr></thead>
<tbody>${lines.map(line => `<tr>${lineColumns.map(column => cell('td', isAmount(column) ? formatAmount(line[column.key]) : line[column.key], column)).join('')}</tr>`).join('')}</tbody>
<tbody><tr><td colspan="${lineColumns.length - 2}">Total</td><td class="amount">${total('debit_amount')}</td><td class="amount">${total('credit_amount')}</td></tr></tbody>
</table>
</body>
</html>`)
}

function confirmDelete(row) {
    deleteTarget.value = row
}

function formatAmount(value) {
    const amount = Number(value || 0)
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(amount)
}

async function loadTransactionEntries() {
    loading.value = true
    try {
        const { data } = await api.get('/api/transaction-entries', {
            params: {
                per_page: 500,
                fiscal_year_id: fiscalYearId.value || undefined,
                transaction_type_id: transactionTypeId.value || undefined,
                entry: entryFilter.value || undefined,
                date_from: dateFrom.value || undefined,
                date_to: dateTo.value || undefined,
            },
        })

        transactionEntries.value = data.data || data
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load transaction entries'))
    } finally {
        loading.value = false
    }
}

async function deleteTransaction() {
    if (!deleteTarget.value) return

    deleting.value = true
    try {
        await api.delete(`/api/transaction-entries/${deleteTarget.value.id}`)

        if (selectedEntry.value?.id === deleteTarget.value.id) {
            closeDetails()
        }

        deleteTarget.value = null
        await loadTransactionEntries()
        toast.success('Transaction deleted')
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to delete transaction'))
    } finally {
        deleting.value = false
    }
}

// Start on the default fiscal year; the filter can switch to another or to all.
async function loadFiscalYears() {
    try {
        const { data } = await api.get('/api/transaction-entries/fiscal-years')
        fiscalYears.value = Array.isArray(data) ? data : []
        const current = fiscalYears.value.find(year => year.is_default)
        if (current) fiscalYearId.value = String(current.id)
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load fiscal years'))
    }
}

async function loadTransactionTypes() {
    try {
        const { data } = await api.get('/api/transaction-types', { params: { per_page: 500 } })
        transactionTypes.value = data.data || data || []
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load transaction types'))
    }
}

onMounted(async () => {
    loadTransactionTypes()
    await loadFiscalYears()
    loadTransactionEntries()
})
</script>
