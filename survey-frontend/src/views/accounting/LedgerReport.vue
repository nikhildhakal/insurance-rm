<template>
    <AppLayout>
        <div class="p-3 md:p-4 space-y-3">
            <div>
                <h1 class="text-xl font-bold">Ledger Report</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    View account balances by date or inspect each voucher line.
                </p>
            </div>

            <div v-if="!canViewTransactionEntries"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">You do not have permission to view accounting.</p>
            </div>

            <template v-else>
                <AppCard>
                    <form class="grid grid-cols-1 gap-3 md:grid-cols-3 xl:grid-cols-12 items-end" @submit.prevent="loadReport">
                        <AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions"
                            placeholder="Fiscal year" :sort-options="false" :highlight-required="false"
                            :disabled="loadingLookups" class="xl:col-span-2" @update:modelValue="applyFiscalYear" />
                        <AppSelect v-model="filters.account" label="Account Name" :options="accountOptions"
                            placeholder="Select an account" search-placeholder="Code or account name" required :sort-options="false"
                            :disabled="loadingLookups" class="md:col-span-2 xl:col-span-6" />
                        <div class="grid grid-cols-2 gap-2 md:col-span-3 xl:col-span-4">
                            <AppInput v-model="filters.date_from" label="Date from" type="date" />
                            <AppInput v-model="filters.date_to" label="Date to" type="date" />
                        </div>
                        <AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" placeholder="All" search-placeholder="All"
                            :clearable="!pinnedBranchId" :highlight-required="false" :disabled="loadingLookups || Boolean(pinnedBranchId)" class="xl:col-span-3" />
                        <AppSelect v-model="filters.transaction_type_id" label="Voucher Type" :options="voucherTypeOptions"
                            placeholder="All" search-placeholder="All" clearable :highlight-required="false" :disabled="loadingLookups" class="xl:col-span-3" />
                        <div class="space-y-1.5 text-sm xl:col-span-3">
                            <div class="flex flex-wrap gap-x-4 gap-y-1">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input v-model="mode" type="radio" value="summary" /> Summary date wise
                                </label>
                                <label v-if="isSuperAdmin" class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input v-model="mode" type="radio" value="detail" /> Detail voucher wise
                                </label>
                            </div>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input v-model="showOpening" type="checkbox" /> Show Opening Balance
                            </label>
                        </div>
                        <div class="md:col-span-3 xl:col-span-3 flex flex-wrap items-center justify-end gap-2">
                            <AppButton type="button" variant="ghost" :disabled="!hasRows" @click="printReport">
                                <Printer class="w-4 h-4" /> Print
                            </AppButton>
                            <AppButton type="button" variant="ghost" :disabled="!hasRows" @click="exportReport">
                                <FileSpreadsheet class="w-4 h-4" /> Excel
                            </AppButton>
                            <AppButton type="submit" variant="primary" :loading="loading" :disabled="loadingLookups">
                                View
                            </AppButton>
                        </div>
                        <p v-if="formError" class="md:col-span-3 xl:col-span-12 text-sm text-red-500">{{ formError }}</p>
                    </form>
                </AppCard>

                <AppCard v-if="report">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-semibold">{{ view.title }}</h2>
                    </div>

                    <LedgerTreeTable v-if="!drill" :columns="view.columns" :rows="view.rows" :loading="loading || loadingLedger" :can-open-ledger="isSuperAdmin"
                        @toggle="toggle" @open="openLedger" />
                    <LedgerLinesTable v-else :columns="view.columns" :rows="view.rows" />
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
import LedgerTreeTable from '@/components/accounting/LedgerTreeTable.vue'
import LedgerLinesTable from '@/components/accounting/LedgerLinesTable.vue'
import api from '@/lib/axios'
import { ledgerOption } from '@/lib/ledgers'
import { accountScope, chartAccountViewRows, currentFiscalYear } from '@/lib/ledgerReport'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'
import { extractErrorMessage, useLedgerBranches, useLedgerReport } from '@/composables/accounting/useLedgerReport'

const { canViewTransactionEntries, isSuperAdmin } = useAccountingPermissions()
const { branchOptions, pinnedBranchId, loadBranches } = useLedgerBranches()

const loadingLookups = ref(false)
const ledgers = ref([])
const fiscalYears = ref([])
const voucherTypes = ref([])

const filters = ref({
    fiscal_year_id: '',
    account: '',
    date_from: '',
    date_to: '',
    branch_id: '',
    transaction_type_id: '',
})
const mode = ref('summary')
const showOpening = ref(true)

const {
    report, loading, loadingLedger, formError, drill, view, hasRows,
    load, openLedger, toggle, exportReport, printReport,
} = useLedgerReport({
    name: 'Ledger Report', fileBase: 'ledger-report', mode, showOpening,
    treeRowsFor: chartAccountViewRows,
})

const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const byLabel = options => options.sort((a, b) => a.label.localeCompare(b.label, undefined, { numeric: true }))
const accountOptions = computed(() => byLabel(ledgers.value.map(chart => {
    const option = ledgerOption(chart)
    return { ...option, value: `ledger:${option.value}` }
})))
const voucherTypeOptions = computed(() => voucherTypes.value.map(type => ({ value: String(type.id), label: type.name })))

function describeFilters({ account, branch_id, transaction_type_id }) {
    const named = (name, options, value) => value
        && `${name}: ${options.find(option => option.value === String(value))?.label ?? value}`
    return [
        named('Account', accountOptions.value, account),
        named('Branch', branchOptions.value, branch_id),
        named('Voucher Type', voucherTypeOptions.value, transaction_type_id),
    ].filter(Boolean).join(' · ')
}

// Picking a fiscal year fills the From / To dates; they can be narrowed by hand.
function applyFiscalYear(id) {
    const year = fiscalYears.value.find(item => String(item.id) === String(id))
    if (!year) return
    filters.value.date_from = String(year.start_date).slice(0, 10)
    filters.value.date_to = String(year.end_date).slice(0, 10)
}

async function loadLookups() {
    loadingLookups.value = true
    try {
        const [ledgersResp, yearsResp, voucherTypesResp] = await Promise.all([
            api.get('/api/chart-of-accounts', { params: { per_page: 500 } }),
            api.get('/api/transaction-entries/fiscal-years'),
            api.get('/api/transaction-types', { params: { per_page: 100 } }),
            loadBranches(filters),
        ])
        ledgers.value = ledgersResp.data.data || ledgersResp.data || []
        fiscalYears.value = Array.isArray(yearsResp.data) ? yearsResp.data : []
        voucherTypes.value = voucherTypesResp.data.data || voucherTypesResp.data || []

        const current = currentFiscalYear(fiscalYears.value, new Date().toLocaleDateString('en-CA'))
        if (current) {
            filters.value.fiscal_year_id = String(current.id)
            applyFiscalYear(current.id)
        }
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load report filters'))
    } finally {
        loadingLookups.value = false
    }
}

async function loadReport() {
    const { account, fiscal_year_id, date_from, date_to, branch_id, transaction_type_id } = filters.value
    if (!account) {
        formError.value = 'Select an account name to view the ledger report.'
        return
    }
    const loaded = await load({
        ...accountScope(account),
        fiscal_year_id: fiscal_year_id || undefined,
        date_from: date_from || undefined,
        date_to: date_to || undefined,
        branch_id: branch_id || undefined,
        transaction_type_id: transaction_type_id || undefined,
    }, describeFilters(filters.value))
    if (loaded && mode.value === 'detail' && isSuperAdmin.value) {
        const selectedAccount = accountOptions.value.find(option => option.value === account)
        openLedger({
            chart_of_account_id: Number(account.split(':')[1]),
            label: selectedAccount?.label || account,
        })
    }
}

watch(mode, nextMode => {
    if (nextMode === 'detail' && !isSuperAdmin.value) {
        mode.value = 'summary'
        return
    }
    if (!loadingLookups.value && filters.value.account) loadReport()
})

onMounted(async () => {
    await loadLookups()
    filters.value.account = accountOptions.value[0]?.value || ''
    if (filters.value.account) loadReport()
})
</script>
