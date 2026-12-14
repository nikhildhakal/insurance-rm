<template>
    <AppLayout>
        <div class="p-3 md:p-4 space-y-3">
            <div>
                <h1 class="text-xl font-bold">Ledger Group Summary</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Opening, period and closing balances by ledger group. Pick a ledger to see its lines.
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
                        <!-- One row from sm up; labels line up even though Account Name has a hint under it. -->
                        <div class="md:col-span-3 xl:col-span-12 flex flex-col sm:flex-row items-start gap-3">
                            <AppSelect v-model="filters.fiscal_year_id" label="Fiscal Year" :options="fiscalYearOptions"
                                placeholder="Fiscal year" :sort-options="false" :highlight-required="false"
                                :disabled="loadingLookups" class="w-full shrink-0 sm:w-48" @update:modelValue="applyFiscalYear" />
                            <div class="grid grid-cols-2 gap-2 w-full shrink-0 sm:w-80">
                                <AppInput v-model="filters.date_from" label="From" type="date" />
                                <AppInput v-model="filters.date_to" label="To" type="date" />
                            </div>
                            <div class="w-full min-w-0 sm:flex-1">
                                <AppSelect v-model="filters.group_id" label="Account Name" :options="groupOptions"
                                    placeholder="All groups" search-placeholder="Search ledger group" clearable :sort-options="false"
                                    :highlight-required="false" :disabled="loadingLookups" />
                                <p class="mt-1 text-xs italic text-gray-500 dark:text-gray-400">Select group to filter specific ledger group</p>
                            </div>
                            <AppSelect v-model="filters.branch_id" label="Branch" :options="branchOptions" placeholder="All"
                                search-placeholder="All" :clearable="!pinnedBranchId" :highlight-required="false"
                                :disabled="loadingLookups || Boolean(pinnedBranchId)" class="w-full shrink-0 sm:w-52" />
                        </div>
                        <div class="md:col-span-2 xl:col-span-6 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input v-model="filters.hide_zero" type="checkbox" /> Do not show zero balance
                            </label>
                        </div>
                        <div class="md:col-span-3 xl:col-span-6 flex flex-wrap items-center justify-end gap-2">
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
                        <AppButton v-if="drill" type="button" variant="ghost" @click="closeLedger">
                            <ArrowLeft class="w-4 h-4" /> Back
                        </AppButton>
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
import { computed, onMounted, ref } from 'vue'
import { ArrowLeft, FileSpreadsheet, Printer } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import LedgerTreeTable from '@/components/accounting/LedgerTreeTable.vue'
import LedgerLinesTable from '@/components/accounting/LedgerLinesTable.vue'
import api from '@/lib/axios'
import { groupPathOptions } from '@/lib/ledgers'
import { currentFiscalYear } from '@/lib/ledgerReport'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'
import { extractErrorMessage, useLedgerBranches, useLedgerReport } from '@/composables/accounting/useLedgerReport'

const { canViewTransactionEntries, isSuperAdmin } = useAccountingPermissions()
const { branchOptions, pinnedBranchId, loadBranches } = useLedgerBranches()

const loadingLookups = ref(false)
const groups = ref([])
const fiscalYears = ref([])
const fiscalYearOptions = computed(() => fiscalYears.value.map(year => ({ value: String(year.id), label: year.fiscal_year })))
const filters = ref({ fiscal_year_id: '', date_from: '', date_to: '', group_id: '', branch_id: '', hide_zero: true })

// A ledger opened from here shows voucher-wise lines with the opening balance.
const {
    report, loading, loadingLedger, formError, drill, view, hasRows,
    load, openLedger, closeLedger, toggle, exportReport, printReport,
} = useLedgerReport({ name: 'Ledger Group Summary', fileBase: 'ledger-group-summary', mode: ref('detail'), showOpening: ref(true) })

const groupOptions = computed(() => groupPathOptions(groups.value))

function describeFilters({ fiscal_year_id, group_id, branch_id, hide_zero }) {
    const named = (name, options, value) => value
        && `${name}: ${options.find(option => option.value === String(value))?.label ?? value}`
    return [
        fiscal_year_id && `Fiscal year: ${fiscalYearOptions.value.find(option => option.value === String(fiscal_year_id))?.label ?? fiscal_year_id}`,
        named('Account', groupOptions.value, group_id),
        named('Branch', branchOptions.value, branch_id),
        hide_zero && 'Zero balances hidden',
    ].filter(Boolean).join(' · ')
}

function applyFiscalYear(id) {
    const year = fiscalYears.value.find(item => String(item.id) === String(id))
    if (!year) return
    filters.value.date_from = String(year.start_date).slice(0, 10)
    filters.value.date_to = String(year.end_date).slice(0, 10)
}

async function loadLookups() {
    loadingLookups.value = true
    try {
        const [groupsResp, yearsResp] = await Promise.all([
            api.get('/api/account-sub-types', { params: { per_page: 500 } }),
            api.get('/api/transaction-entries/fiscal-years'),
            loadBranches(filters),
        ])
        groups.value = groupsResp.data.data || groupsResp.data || []
        fiscalYears.value = Array.isArray(yearsResp.data) ? yearsResp.data : []
        const year = currentFiscalYear(fiscalYears.value, new Date().toLocaleDateString('en-CA'))
        if (year) {
            filters.value.fiscal_year_id = String(year.id)
            applyFiscalYear(year.id)
        }
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load report filters'))
    } finally {
        loadingLookups.value = false
    }
}

function loadReport() {
    const { fiscal_year_id, date_from, date_to, group_id, branch_id, hide_zero } = filters.value
    load({
        date_from: date_from || undefined,
        date_to: date_to || undefined,
        fiscal_year_id: fiscal_year_id || undefined,
        account_sub_type_id: group_id || undefined,
        branch_id: branch_id || undefined,
        zero_balance: hide_zero ? 'hide_closed' : 'all',
    }, describeFilters(filters.value))
}

onMounted(loadLookups)
</script>
