<template>
    <AppLayout>
        <div class="space-y-6 p-4 md:p-6">
            <div v-if="!canView"
                class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view voucher head mapping.
                </p>
            </div>

            <AppCard v-else title="Accounting - Voucher Head Mapping"
                subtitle="Pick the ledger head each part of a policy voucher posts to. Set it once for all classes, and override it for a class that has its own head."
                buttons>
                <template #buttons>
                    <AppButton variant="ghost" size="sm" :loading="loading" @click="loadAll">
                        <RefreshCw class="h-4 w-4" />
                        Refresh
                    </AppButton>
                </template>

                <div
                    class="mb-4 flex max-w-full gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-gray-50 p-1 dark:border-gray-800 dark:bg-gray-950">
                    <button v-for="type in voucherTypes" :key="type.value" type="button"
                        class="shrink-0 cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold transition" :class="activeVoucher === type.value
                            ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-900 dark:text-sky-300'
                            : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'"
                        @click="activeVoucher = type.value">
                        {{ VOUCHER_LABELS[type.value] || type.value }}
                    </button>
                </div>

                <div v-if="loading" class="flex min-h-40 items-center justify-center">
                    <Loader2 class="h-7 w-7 animate-spin text-indigo-600" />
                </div>

                <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-[240px_minmax(0,1fr)]">
                    <div class="rounded-xl border border-gray-200 p-2 dark:border-gray-700">
                        <div class="flex items-baseline justify-between px-2 pb-2 pt-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Class</p>
                            <p class="text-[11px] text-gray-400">Heads set / parts</p>
                        </div>
                        <div class="max-h-64 space-y-1 overflow-y-auto lg:max-h-none">
                            <button v-for="scope in scopes" :key="scope.key" type="button"
                                class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition"
                                :class="activeScope === scope.key
                                    ? 'bg-sky-50 font-semibold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                    : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800/60'"
                                @click="activeScope = scope.key">
                                <span class="min-w-0 truncate">{{ scope.label }}</span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs tabular-nums" :class="scope.set === components.length
                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'">
                                    {{ scope.set }}/{{ components.length }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="min-w-0 rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                        <div class="mb-2 px-1">
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ activeScopeLabel }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ scopeSubtitle }}</p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] text-sm">
                                <thead>
                                    <tr
                                        class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700">
                                        <th class="px-3 py-2 font-semibold">Part</th>
                                        <th class="w-16 px-3 py-2 font-semibold">Side</th>
                                        <th class="px-3 py-2 font-semibold">Ledger head</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="component in components" :key="component.value"
                                        class="border-b border-gray-100 align-top last:border-0 dark:border-gray-800">
                                        <td class="px-3 py-3">
                                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ component.label }}</p>
                                            <p v-if="component.party_role" class="mt-0.5 text-xs text-gray-500">
                                                Tagged with the {{ PARTY_LABELS[component.party_role] || component.party_role }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="rounded px-1.5 py-0.5 text-xs font-semibold" :class="component.side === 'debit'
                                                ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                                : 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300'">
                                                {{ component.side === 'debit' ? 'Dr' : 'Cr' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-start gap-2">
                                                <AppSelect class="min-w-0 flex-1"
                                                    :model-value="rowFor(component.value)?.chart_of_account_id ?? null"
                                                    :options="ledgerOptions"
                                                    :placeholder="activeDepartmentId ? 'Same as all classes' : 'Select ledger head'"
                                                    :search-placeholder="activeDepartmentId ? 'Same as all classes' : 'Select ledger head'"
                                                    :highlight-required="false"
                                                    :disabled="!canEdit || savingKey === component.value"
                                                    @update:model-value="value => saveHead(component, value)" />
                                                <AppButton v-if="rowFor(component.value) && canEdit" variant="icon-danger"
                                                    :title="activeDepartmentId ? 'Remove class override' : 'Clear ledger head'"
                                                    :disabled="savingKey === component.value"
                                                    @click="clearHead(component)">
                                                    <X class="h-4 w-4" />
                                                </AppButton>
                                                <Loader2 v-if="savingKey === component.value"
                                                    class="mt-2 h-4 w-4 animate-spin text-indigo-600" />
                                            </div>
                                            <p v-if="activeDepartmentId && !rowFor(component.value)" class="mt-1 text-xs"
                                                :class="allClassRow(component.value) ? 'text-gray-500' : 'text-amber-600 dark:text-amber-400'">
                                                {{ allClassRow(component.value)
                                                    ? `Uses all classes: ${ledgerLabel(allClassRow(component.value))}`
                                                    : 'Not set for this class or for all classes' }}
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p v-if="!canEdit" class="mt-3 text-xs text-gray-400 dark:text-gray-500">
                            You can view the mapping, but changing it is disabled for your account.
                        </p>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Loader2, RefreshCw, X } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const VOUCHER_LABELS = {
    premium: 'Premium Voucher (PR)',
    collection: 'Receipt Voucher (RV)',
}
const ALL_CLASSES = 'all'
const PARTY_LABELS = { client: 'customer', agent: 'agent' }

const { canViewHeadMapping: canView, canEditHeadMapping: canEdit } = useAccountingPermissions()

const voucherTypes = ref([])
const departments = ref([])
const ledgers = ref([])
const mappings = ref([])
const loading = ref(false)
const savingKey = ref(null)
const activeVoucher = ref('premium')
const activeScope = ref(ALL_CLASSES)

const components = computed(
    () => voucherTypes.value.find(type => type.value === activeVoucher.value)?.components || [],
)
const activeDepartmentId = computed(() => (activeScope.value === ALL_CLASSES ? null : Number(activeScope.value)))
const voucherMappings = computed(() => mappings.value.filter(row => row.voucher_type === activeVoucher.value))

const ledgerOptions = computed(() => ledgers.value.map(ledger => ({
    value: ledger.id,
    label: `${ledger.code} - ${ledger.account_name}`,
})))

function findRow(component, departmentId) {
    return voucherMappings.value.find(row =>
        row.component === component && (row.department_id ?? null) === (departmentId ?? null))
}

function rowFor(component) {
    return findRow(component, activeDepartmentId.value)
}

function allClassRow(component) {
    return findRow(component, null)
}

function ledgerLabel(row) {
    const ledger = row?.chart_of_account
    return ledger ? `${ledger.code} - ${ledger.account_name}` : '-'
}

const scopes = computed(() => {
    const count = departmentId => components.value.filter(component =>
        findRow(component.value, departmentId) || (departmentId && findRow(component.value, null))).length
    return [
        { key: ALL_CLASSES, label: 'All classes', set: count(null) },
        ...departments.value.map(department => ({
            key: String(department.id),
            label: department.name,
            set: count(department.id),
        })),
    ]
})

const activeScopeLabel = computed(() => scopes.value.find(scope => scope.key === activeScope.value)?.label || '')
const scopeSubtitle = computed(() => (activeDepartmentId.value
    ? 'Leave a part empty to use the all-classes head.'
    : 'Default head for every class.'))

function errorMessage(error, fallback) {
    const data = error?.response?.data
    const first = data?.errors && Object.values(data.errors).flat().find(Boolean)
    return first || data?.message || fallback
}

async function loadAll() {
    loading.value = true
    try {
        const [optionsResp, mappingsResp, ledgersResp] = await Promise.all([
            api.get('/api/account-head-mappings/options'),
            api.get('/api/account-head-mappings'),
            api.get('/api/chart-of-accounts', { params: { per_page: 500 } }),
        ])
        voucherTypes.value = optionsResp.data.voucher_types || []
        departments.value = optionsResp.data.departments || []
        mappings.value = mappingsResp.data.data || []
        ledgers.value = ledgersResp.data.data || []
        if (!voucherTypes.value.some(type => type.value === activeVoucher.value)) {
            activeVoucher.value = voucherTypes.value[0]?.value || 'premium'
        }
    } catch (error) {
        toast.error(errorMessage(error, 'Failed to load voucher head mapping'))
    } finally {
        loading.value = false
    }
}

function replaceRow(saved, removedId = null) {
    mappings.value = [
        ...mappings.value.filter(row => row.id !== (removedId ?? saved?.id)),
        ...(saved ? [saved] : []),
    ]
}

async function saveHead(component, chartOfAccountId) {
    const existing = rowFor(component.value)
    if (!chartOfAccountId) {
        if (existing) await clearHead(component)
        return
    }
    if (existing && Number(existing.chart_of_account_id) === Number(chartOfAccountId)) return

    const payload = {
        voucher_type: activeVoucher.value,
        component: component.value,
        department_id: activeDepartmentId.value,
        chart_of_account_id: chartOfAccountId,
        sort_order: existing?.sort_order,
        is_active: true,
    }
    savingKey.value = component.value
    try {
        const { data } = existing
            ? await api.put(`/api/account-head-mappings/${existing.id}`, payload)
            : await api.post('/api/account-head-mappings', payload)
        replaceRow(data)
        toast.success(`${component.label} saved`)
    } catch (error) {
        toast.error(errorMessage(error, `Failed to save ${component.label}`))
    } finally {
        savingKey.value = null
    }
}

async function clearHead(component) {
    const existing = rowFor(component.value)
    if (!existing) return

    savingKey.value = component.value
    try {
        await api.delete(`/api/account-head-mappings/${existing.id}`)
        replaceRow(null, existing.id)
        toast.success(activeDepartmentId.value ? `${component.label} now uses all classes` : `${component.label} cleared`)
    } catch (error) {
        toast.error(errorMessage(error, `Failed to clear ${component.label}`))
    } finally {
        savingKey.value = null
    }
}

onMounted(loadAll)
</script>
