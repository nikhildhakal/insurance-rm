<template>
    <AppLayout>
        <div class="p-3 md:p-4 space-y-3">
            <div>
                <h1 class="text-xl font-bold">Agency Commission Payment</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Record one agent's commission for many policies, or view what was paid. Enter the payment voucher separately.
                </p>
            </div>

            <div v-if="!canView"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">You do not have permission to view accounting.</p>
            </div>

            <template v-else>
                <AppCard>
                    <form class="grid grid-cols-1 gap-3 md:grid-cols-3 xl:grid-cols-4 items-end" @submit.prevent="viewStatement">
                        <AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions"
                            placeholder="Any fiscal year" clearable :sort-options="false" :highlight-required="false"
                            :disabled="loadingOptions" @update:modelValue="applyFiscalYear" />
                        <AppSelect v-model="filters.branch_id" label="Branch" :options="asOptions(options.branches)"
                            placeholder="All branches" clearable :highlight-required="false"
                            :disabled="loadingOptions || Boolean(options.pinned_branch_id)" />
                        <AppSelect v-model="filters.month" label="Month" :options="months" placeholder="Any month" clearable
                            :sort-options="false" :highlight-required="false" :disabled="!months.length" @update:modelValue="applyMonth" />
                        <AppSelect v-model="filters.date_basis" label="Date To Take" :options="DATE_BASIS_OPTIONS"
                            :sort-options="false" :highlight-required="false" />
                        <AppInput v-model="filters.date_from" label="Date From" type="date" />
                        <AppInput v-model="filters.date_to" label="Date To" type="date" />
                        <AppSelect v-model="filters.field_officer_id" label="Field Officer" :options="asOptions(options.field_officers)"
                            placeholder="All field officers" clearable :highlight-required="false" :disabled="loadingOptions" />
                        <AppSelect v-model="filters.agent_id" label="Agent" :options="agentOptions"
                            placeholder="All agents" clearable :highlight-required="false" :disabled="loadingOptions" />
                        <AppSelect v-model="filters.voucher_no" label="Voucher Number (View only)" :options="voucherOptions"
                            placeholder="All vouchers" clearable :sort-options="false" :highlight-required="false"
                            :disabled="loadingOptions" />
                        <AppSelect v-model="filters.order_by" label="Order by" :options="ORDER_OPTIONS" :sort-options="false"
                            :highlight-required="false" />
                        <label class="flex items-center gap-2 text-sm py-2 cursor-pointer">
                            <input v-model="filters.summary" type="checkbox" class="rounded" /> Summarize Report
                        </label>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <AppButton type="button" variant="primary" :loading="loading === 'pay'" :disabled="loadingOptions || saving"
                                @click="loadPayable">Pay Commission</AppButton>
                            <AppButton type="submit" variant="ghost" :loading="loading === 'view'" :disabled="loadingOptions || saving">
                                View
                            </AppButton>
                        </div>
                        <p v-if="formError" class="text-sm text-red-500 md:col-span-3 xl:col-span-4">{{ formError }}</p>
                    </form>
                </AppCard>

                <p v-if="mode && !rows.length" class="text-sm text-gray-500 dark:text-gray-400 px-1">
                    {{ mode === 'pay' ? 'No payable commission for these filters.' : 'No paid commission for these filters.' }}
                </p>

                <AppCard v-if="mode === 'pay' && rows.length">
                    <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2 md:max-w-md">
                        <AppInput model-value="Auto Generated" label="Voucher Number" disabled />
                        <AppInput v-model="paymentDate" label="Payment Date" type="date" />
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1900px] text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left text-gray-500 dark:text-gray-400">
                                    <th class="px-2 py-1.5 w-8">
                                        <input type="checkbox" aria-label="Select all" :checked="allTicked" :disabled="saving"
                                            @change="toggleAll($event.target.checked)" />
                                    </th>
                                    <th v-for="column in PAY_COLUMNS" :key="column.key" class="px-2 py-1.5 font-semibold"
                                        :class="{ 'text-right': MONEY.has(column.key) }">{{ column.label }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in rows" :key="row.policy_id"
                                    class="border-b border-gray-100 dark:border-gray-800 align-top"
                                    :class="{ 'text-red-600 dark:text-red-400': row.is_refund }">
                                    <td class="px-2 py-1.5">
                                        <input type="checkbox" :aria-label="`Select ${row.document_no}`" :checked="ticked.has(row.policy_id)"
                                            :disabled="saving" @change="toggle(row.policy_id, $event.target.checked)" />
                                    </td>
                                    <td v-for="column in PAY_COLUMNS" :key="column.key" class="px-2 py-1.5"
                                        :class="{ 'text-right font-mono whitespace-nowrap': MONEY.has(column.key) }">
                                        {{ cellText(row, column.key) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm">
                            {{ totals.count }} selected · Commission {{ money(totals.commission) }} · Tax {{ money(totals.tds) }} ·
                            <span class="font-semibold">Net payable {{ money(totals.net) }}</span>
                        </p>
                        <div class="flex gap-2">
                            <AppButton type="button" variant="ghost" :disabled="!totals.count" @click="preview">
                                <Printer class="w-4 h-4" /> Preview
                            </AppButton>
                            <AppButton type="button" variant="primary" :loading="saving"
                                :disabled="!canCreate || !totals.count || !paymentDate || saving" @click="save">Save</AppButton>
                        </div>
                    </div>
                </AppCard>

                <AppCard v-if="(mode === 'view' || mode === 'summary') && rows.length">
                    <div class="mb-2 flex justify-end gap-2">
                        <AppButton type="button" variant="ghost" @click="printStatement">
                            <Printer class="w-4 h-4" /> Print
                        </AppButton>
                        <AppButton type="button" variant="ghost" @click="exportStatement">
                            <FileSpreadsheet class="w-4 h-4" /> Excel
                        </AppButton>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs" :class="mode === 'view' ? 'min-w-[1400px]' : 'min-w-[900px]'">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left text-gray-500 dark:text-gray-400">
                                    <th v-for="column in statementColumns" :key="column.key" class="px-2 py-1.5 font-semibold"
                                        :class="{ 'text-right': MONEY.has(column.key) }">{{ column.label }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="line in statementRows" :key="line.key" :class="LINE_CLASS[line.line]">
                                    <template v-if="mode === 'view' && line.line !== 'row'">
                                        <td :colspan="aggregateColspan" class="px-2 py-1.5 font-semibold">
                                            {{ cellText(line, 'sno') }}
                                        </td>
                                        <td v-for="column in statementColumns.slice(aggregateColspan)" :key="column.key"
                                            class="px-2 py-1.5"
                                            :class="{ 'text-right font-mono whitespace-nowrap': MONEY.has(column.key) }">
                                            {{ cellText(line, column.key) }}
                                        </td>
                                    </template>
                                    <template v-else>
                                        <td v-for="column in statementColumns" :key="column.key" class="px-2 py-1.5"
                                            :class="{ 'text-right font-mono whitespace-nowrap': MONEY.has(column.key) }">
                                            {{ cellText(line, column.key) }}
                                        </td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </AppCard>
            </template>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { FileSpreadsheet, Printer } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { escapeHtml } from '@/lib/pdfWindow'
import { printHtml } from '@/lib/printHtml'
import { hasPermission } from '@/lib/permissions'
import {
    ORDER_OPTIONS, PAY_COLUMNS, STATEMENT_COLUMNS, SUMMARY_COLUMNS, classOrder, monthOptions, payRow, selectedTotals,
    statementLines,
} from '@/lib/commissionPayment'
import { exportExcel } from '@/composables/useTableExport'
import { useAuthStore } from '@/stores/auth'

const URL_BASE = '/api/accounting/commission-payments'
const DATE_BASIS_OPTIONS = [
    { value: 'vat_date', label: 'Vat Bill Date' },
    { value: 'receipt_date', label: 'Receipt Date' },
]
const MONEY = new Set([
    'actual_premium', 'premium', 'commission', 'tds', 'net', 'paid_commission', 'paid_tax',
    'payable_commission', 'payable_tax', 'balance_commission', 'balance_tax',
])

const auth = useAuthStore()
const canView = computed(() => hasPermission(auth.user, 'view accounting'))
const canCreate = computed(() => hasPermission(auth.user, 'create accounting'))

const today = () => new Date().toLocaleDateString('en-CA')

const options = ref({ fiscal_years: [], branches: [], field_officers: [], agents: [], voucher_numbers: [], pinned_branch_id: null })
const filters = ref({
    fiscal_year_id: '', branch_id: '', month: '', date_basis: 'vat_date', date_from: '', date_to: '',
    field_officer_id: '', agent_id: '', voucher_no: '', order_by: 'vat_date', summary: false,
})
const loadingOptions = ref(false)
const loading = ref('')
const saving = ref(false)
const formError = ref('')
// What the table shows: '' (nothing), 'pay', 'view' or 'summary'.
const mode = ref('')
const rows = ref([])
const statementTotals = ref({})
const ticked = ref(new Set())
const paymentDate = ref(today())
// Answers to requests made before the latest filter change are dropped.
let request = 0

const asOptions = list => (list || []).map(item => ({ value: String(item.id), label: item.name }))
const fiscalYearOptions = computed(() => options.value.fiscal_years.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const voucherOptions = computed(() => options.value.voucher_numbers.map(number => ({ value: number, label: number })))
const agentOptions = computed(() => {
    const selectedOfficerId = String(filters.value.field_officer_id || '')
    if (!selectedOfficerId) return asOptions(options.value.agents)

    const officer = options.value.field_officers.find(item => String(item.id) === selectedOfficerId)
    if (!officer) return []

    const officerName = String(officer.name || '').trim().toLocaleLowerCase()
    return asOptions(options.value.agents.filter(agent =>
        String(agent.associated_field_officer || '').trim().toLocaleLowerCase() === officerName))
})
const selectedYear = computed(() => options.value.fiscal_years.find(year => String(year.id) === String(filters.value.fiscal_year_id)))
const months = computed(() => monthOptions(selectedYear.value))
const totals = computed(() => selectedTotals(rows.value, ticked.value))
const allTicked = computed(() => rows.value.length > 0 && ticked.value.size === rows.value.length)
const statementColumns = computed(() => mode.value === 'summary' ? SUMMARY_COLUMNS : STATEMENT_COLUMNS)
const aggregateColspan = computed(() => {
    const index = statementColumns.value.findIndex(column => ['premium', 'commission', 'tds', 'net'].includes(column.key))
    return index < 0 ? statementColumns.value.length : index
})
// Paid statement rows grouped by department and class; the summary report isn't grouped.
const statementRows = computed(() => statementLines(rows.value, statementTotals.value, { grouped: mode.value === 'view' }))
const LINE_CLASS = {
    row: 'border-b border-gray-100 dark:border-gray-800 align-top',
    classSubtotal: 'border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 font-semibold',
    departmentSubtotal: 'border-b border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 font-bold',
    total: 'font-bold',
}

const moneyFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const money = value => moneyFormat.format(Number(value) || 0)
const cellText = (row, key) => {
    const value = row[key]
    if (value === null || value === undefined || value === '') return ''
    return MONEY.has(key) ? money(value) : value
}

function clearTable() {
    request += 1
    mode.value = ''
    rows.value = []
    statementTotals.value = {}
    ticked.value = new Set()
    loading.value = ''
    formError.value = ''
}

// A row hidden by a new filter must never stay ticked and get saved.
watch(filters, clearTable, { deep: true, flush: 'sync' })
watch(() => filters.value.field_officer_id, () => {
    if (filters.value.agent_id && !agentOptions.value.some(option => option.value === String(filters.value.agent_id))) {
        filters.value.agent_id = ''
    }
})

function yearDates(year) {
    filters.value.date_from = year?.start_date ? String(year.start_date).slice(0, 10) : ''
    filters.value.date_to = year?.end_date ? String(year.end_date).slice(0, 10) : ''
}

function applyFiscalYear() {
    filters.value.month = ''
    yearDates(selectedYear.value)
}

function applyMonth(value) {
    const month = months.value.find(item => item.value === value)
    if (!month) return yearDates(selectedYear.value)
    filters.value.date_from = month.from
    filters.value.date_to = month.to
}

function toggle(id, on) {
    const next = new Set(ticked.value)
    if (on) next.add(id)
    else next.delete(id)
    ticked.value = next
}

function toggleAll(on) {
    ticked.value = new Set(on ? rows.value.map(row => row.policy_id) : [])
}

function extractErrorMessage(error, fallback) {
    const data = error?.response?.data
    const first = data?.errors && Object.values(data.errors).flat().find(Boolean)
    return first || data?.message || fallback
}

function queryParams() {
    const keys = ['fiscal_year_id', 'branch_id', 'date_basis', 'date_from', 'date_to', 'field_officer_id', 'agent_id', 'order_by']
    return Object.fromEntries(keys.map(key => [key, filters.value[key] || undefined]))
}

async function load(kind, url, params, apply) {
    clearTable()
    const current = request
    loading.value = kind
    try {
        const { data } = await api.get(url, { params })
        if (current === request) apply(data)
    } catch (error) {
        if (current === request) formError.value = extractErrorMessage(error, 'Failed to load commission')
    } finally {
        if (current === request) loading.value = ''
    }
}

function loadPayable() {
    return load('pay', `${URL_BASE}/payable`, queryParams(), data => {
        rows.value = data.data.map(payRow)
        mode.value = 'pay'
    })
}

function viewStatement() {
    const summary = filters.value.summary
    const params = { ...queryParams(), voucher_no: filters.value.voucher_no || undefined, summary: summary ? 1 : 0 }
    return load('view', URL_BASE, params, data => {
        // Numbered in class order so serial numbers run down the grouped table.
        rows.value = (summary ? data.data : classOrder(data.data)).map((row, index) => ({ ...row, sno: index + 1 }))
        statementTotals.value = data.totals
        mode.value = summary ? 'summary' : 'view'
    })
}

async function loadOptions() {
    const { data } = await api.get(`${URL_BASE}/options`)
    options.value = data
}

async function save() {
    saving.value = true
    formError.value = ''
    try {
        const { data } = await api.post(URL_BASE, { policy_ids: [...ticked.value], payment_date: paymentDate.value })
        toast.success(`Commission voucher ${data.voucher_no} saved`)
        await Promise.all([loadPayable(), loadOptions().catch(() => {})])
    } catch (error) {
        formError.value = extractErrorMessage(error, 'Failed to save the commission voucher')
        toast.error(formError.value)
    } finally {
        saving.value = false
    }
}

function printTable(title, columns, tableRows, footer) {
    const cell = (tag, value, key) => `<${tag}${MONEY.has(key) ? ' class="amount"' : ''}>${escapeHtml(String(value ?? ''))}</${tag}>`
    const aggregateIndex = columns.findIndex(column => ['premium', 'commission', 'tds', 'net'].includes(column.key))
    const bodyRow = row => {
        const groupedTotal = mode.value === 'view' && row.line && row.line !== 'row'
        const cells = groupedTotal
            ? `<td colspan="${aggregateIndex}">${escapeHtml(String(cellText(row, 'sno')))}</td>${columns.slice(aggregateIndex).map(column => cell('td', cellText(row, column.key), column.key)).join('')}`
            : columns.map(column => cell('td', cellText(row, column.key), column.key)).join('')
        return `<tr${row.line && row.line !== 'row' ? ' class="total"' : ''}>${cells}</tr>`
    }
    printHtml(`<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>${escapeHtml(title)}</title>
<style>
    @page { size: A4 landscape; margin: 8mm; }
    body { margin: 0; font: 8px Arial, 'Noto Sans Devanagari', sans-serif; color: #111; }
    h1 { margin: 0 0 6px; font-size: 14px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 2px 3px; text-align: left; vertical-align: top; }
    .amount { text-align: right; white-space: nowrap; }
    tr { break-inside: avoid; }
    tr.total td { font-weight: bold; background: #f3f3f3; }
</style>
</head>
<body>
<h1>${escapeHtml(title)}</h1>
<table><thead><tr>${columns.map(column => cell('th', column.label, column.key)).join('')}</tr></thead>
<tbody>${tableRows.map(bodyRow).join('')}</tbody></table>
${footer ? `<p><strong>${escapeHtml(footer)}</strong></p>` : ''}
</body>
</html>`)
}

const totalsLine = t => `Commission ${money(t.commission)} · Tax ${money(t.tds)} · Net ${money(t.net)}`

function preview() {
    printTable('Agency Commission Payment — Preview – not saved', PAY_COLUMNS,
        rows.value.filter(row => ticked.value.has(row.policy_id)), totalsLine(totals.value))
}

const statementTitle = () => mode.value === 'summary' ? 'Agency Commission Summary' : 'Agency Commission Statement'

// Prints the table as shown, ending at the grand total row, without a totals line below it.
function printStatement() {
    printTable(statementTitle(), statementColumns.value, statementRows.value)
}

function exportStatement() {
    exportExcel(statementColumns.value, [...rows.value, { sno: 'Total', ...statementTotals.value }],
        mode.value === 'summary' ? 'agency-commission-summary' : 'agency-commission-statement',
        column => MONEY.has(column.key) || column.key === 'policy_count')
}

onMounted(async () => {
    if (!canView.value) return
    loadingOptions.value = true
    try {
        await loadOptions()
        const years = options.value.fiscal_years
        const current = years.find(year =>
            String(year.start_date).slice(0, 10) <= today() && String(year.end_date).slice(0, 10) >= today())
            || years.find(year => year.is_default) || years[0]
        if (current) {
            filters.value.fiscal_year_id = String(current.id)
            applyFiscalYear()
        }
        if (options.value.pinned_branch_id) filters.value.branch_id = String(options.value.pinned_branch_id)
    } catch (error) {
        formError.value = extractErrorMessage(error, 'Failed to load filters')
    } finally {
        loadingOptions.value = false
    }
})
</script>
