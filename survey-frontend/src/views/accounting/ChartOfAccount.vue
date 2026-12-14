<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Accounting - Manage Chart of Accounts</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Add, edit, and remove chart of account records.
                    </p>
                </div>

                <div v-if="canCreateChartOfAccount" class="flex flex-wrap gap-2">
                    <AppButton variant="secondary" @click="openImportModal">
                        <Upload class="w-4 h-4" />
                        Import
                    </AppButton>
                    <AppButton variant="primary" @click="openCreateModal">
                        <Plus class="w-4 h-4" />
                        New Chart of Account
                    </AppButton>
                </div>
            </div>

            <div v-if="!canViewChartOfAccounts"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view chart of accounts.
                </p>
            </div>

            <template v-else>
                <AppCard title="Chart of Accounts" subtitle="Search and manage chart of account records." buttons>
                    <template #buttons>
                        <AppButton variant="ghost" size="sm" :loading="loading" @click="loadChartOfAccounts">
                            <RefreshCw class="w-4 h-4" />
                            Refresh
                        </AppButton>
                    </template>

                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1">
                            <AppInput v-model="search" label="Search"
                                placeholder="Code, budget code, account name, group, type, remarks, creator" />
                        </div>
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-2.5">
                            <p class="text-xs uppercase tracking-wide text-gray-400">Total</p>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                {{ filteredRows.length }}
                            </p>
                        </div>
                    </div>

                    <AppTable :columns="columns" :rows="filteredRows" :loading="loading" :show-search="false"
                        :paginate="true" :default-page-size="10" :show-page-size="true" :scroll="true"
                        exportable export-file-name="chart-of-accounts">
                        <template #code="{ value }">
                            <span
                                class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-mono font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                {{ value }}
                            </span>
                        </template>

                        <template #budget_code="{ value }">
                            <span
                                class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-mono font-semibold text-blue-700 dark:bg-blue-900/20 dark:text-blue-300">
                                {{ value }}
                            </span>
                        </template>

                        <template #account_sub_type_name="{ row }">
                            <div class="flex flex-col">
                                <span class="font-medium text-gray-900 dark:text-gray-100">
                                    {{ row.account_sub_type_name || '—' }}
                                </span>
                            </div>
                        </template>

                        <template #account_sub_type_code="{ value }">
                            <span class="font-mono text-xs text-gray-600 dark:text-gray-300">{{ value || '—' }}</span>
                        </template>

                        <template #account_type_name="{ value }">
                            <span class="text-gray-600 dark:text-gray-300">
                                {{ value || '—' }}
                            </span>
                        </template>

                        <template #remarks="{ value }">
                            <span class="block max-w-[360px] truncate text-gray-600 dark:text-gray-300">
                                {{ value || '—' }}
                            </span>
                        </template>

                        <template #user_name="{ value }">
                            <span class="text-gray-600 dark:text-gray-300">
                                {{ value || 'System' }}
                            </span>
                        </template>

                        <template #actions="{ row }">
                            <div class="flex justify-end gap-2">
                                <AppButton v-if="canCreateChartOfAccount" variant="icon-primary" title="Edit"
                                    @click="openEditModal(row)">
                                    <Edit class="w-4 h-4" />
                                </AppButton>
                                <AppButton v-if="canCreateChartOfAccount" variant="icon-danger" title="Delete"
                                    @click="deleteTarget = row">
                                    <Trash2 class="w-4 h-4" />
                                </AppButton>
                            </div>
                        </template>
                    </AppTable>
                </AppCard>
            </template>
        </div>

        <AppTeleport v-model="showFormModal" :title="editingId ? 'Edit Chart of Account' : 'Create Chart of Account'"
            size="lg" @close="closeFormModal">
            <form class="space-y-4" @submit.prevent="saveChartOfAccount">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <AppSelect v-model="form.account_sub_type_id" label="Ledger Group" :options="subTypeOptions"
                        :placeholder="subTypePlaceholder" required
                        :disabled="!canCreateChartOfAccount || subTypesLoading" />

                    <AppInput v-model="form.code" label="Code" placeholder="e.g. A1" required
                        :disabled="!canCreateChartOfAccount" />

                    <AppInput v-model="form.budget_code" label="Budget Code (Keep N/A if un-available)" placeholder="e.g. A1.1" required
                        :disabled="!canCreateChartOfAccount" />

                    <AppInput v-model="form.account_name" label="Account Name" placeholder="e.g. Bank Interest" required
                        :disabled="!canCreateChartOfAccount" />

                    <AppInput v-model="form.sort_order" label="Order (optional)" input-mode="numeric" placeholder="Position in its group"
                        :disabled="!canCreateChartOfAccount" />

                    <AppInput v-model="form.remarks" label="Remarks" type="textarea" :rows="3"
                        placeholder="Optional notes about the account" class="sm:col-span-2"
                        :disabled="!canCreateChartOfAccount" />
                </div>

                <p v-if="formError" class="text-sm text-red-500">
                    {{ formError }}
                </p>

                <div class="flex flex-col sm:flex-row gap-3 sm:justify-end">
                    <AppButton type="button" variant="ghost" :disabled="saving" @click="closeFormModal">
                        Cancel
                    </AppButton>
                    <AppButton type="submit" variant="primary" :loading="saving" :disabled="!canCreateChartOfAccount">
                        {{ editingId ? 'Update Chart of Account' : 'Create Chart of Account' }}
                    </AppButton>
                </div>

                <p v-if="!canCreateChartOfAccount" class="text-xs text-gray-400 dark:text-gray-500">
                    You can view chart of accounts, but create and edit actions are disabled for your account.
                </p>
            </form>
        </AppTeleport>

        <AppTeleport v-model="showImportModal" title="Import Chart of Accounts" size="lg" @close="closeImportModal">
            <div class="space-y-4">
                <div class="text-sm text-gray-600 dark:text-gray-300 space-y-1">
                    <p>
                        Upload a CSV or Excel file. <span class="font-semibold">Code</span> is the unique key: an existing
                        code is updated, a new code is added, and the code of a deleted head restores it. Heads not in the
                        file are left as they are.
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Columns: Code, Account Name, Ledger Group Code, Budget Code, and optionally Remarks (without that
                        column, remarks are kept). Other columns are ignored, so this page's export can be edited and
                        imported back.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <AppButton type="button" variant="ghost" size="sm" @click="downloadImportTemplate">
                        <Download class="w-4 h-4" />
                        Download template
                    </AppButton>
                    <input ref="importInput" type="file" accept=".csv,.xlsx" aria-label="Chart of accounts file"
                        class="text-sm" @change="selectImportFile" />
                </div>

                <p v-if="importChecking" class="text-sm text-gray-500">Checking file…</p>
                <p v-if="importError" role="alert" class="text-sm text-red-600">{{ importError }}</p>

                <div v-if="importPreview" class="space-y-3 text-sm">
                    <div class="flex flex-wrap gap-2">
                        <span v-for="item in importSummaryBadges" :key="item.key"
                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" :class="item.class">
                            {{ item.count }} {{ item.label }}
                        </span>
                        <span v-if="importPreview.errors.length"
                            class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/30 dark:text-red-300">
                            {{ importPreview.errors.length }} row(s) with errors
                        </span>
                    </div>

                    <ul v-if="importPreview.errors.length"
                        class="max-h-40 overflow-auto list-disc pl-5 text-red-600 dark:text-red-400">
                        <li v-for="(item, i) in importPreview.errors" :key="i">
                            {{ item.row ? `Row ${item.row}: ` : '' }}{{ item.messages.join(' ') }}
                        </li>
                    </ul>

                    <div v-if="changedImportRows.length"
                        class="max-h-64 overflow-auto rounded-lg border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-500">
                                <tr>
                                    <th class="p-2">Row</th>
                                    <th class="p-2">Change</th>
                                    <th class="p-2">Code</th>
                                    <th class="p-2">Account Name</th>
                                    <th class="p-2">Ledger Group</th>
                                    <th class="p-2">Budget Code</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in changedImportRows" :key="row.row"
                                    class="border-t border-gray-100 dark:border-gray-800">
                                    <td class="p-2 text-gray-400">{{ row.row }}</td>
                                    <td class="p-2 capitalize">{{ row.action }}</td>
                                    <td class="p-2 font-mono">{{ row.values.code }}</td>
                                    <td class="p-2">{{ row.values.account_name }}</td>
                                    <td class="p-2">{{ row.sub_type_name }}</td>
                                    <td class="p-2 font-mono">{{ row.values.budget_code }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else-if="importPreview.valid" class="text-gray-500">Nothing to change: every row matches the chart.</p>
                </div>
            </div>
            <template #footer>
                <AppButton variant="ghost" :disabled="importing" @click="closeImportModal">Cancel</AppButton>
                <AppButton variant="primary" :loading="importing"
                    :disabled="!importPreview?.valid || !changedImportRows.length || importChecking"
                    @click="runImport">
                    Import {{ changedImportRows.length || '' }} change{{ changedImportRows.length === 1 ? '' : 's' }}
                </AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="deleteModalOpen" title="Delete Chart of Account" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <span class="font-semibold">{{ deleteTarget?.account_name }}</span>?
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="deleteChartOfAccount">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Download, Edit, Plus, RefreshCw, Trash2, Upload } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { parseOrder } from '@/lib/ledgers'
import { exportCsv } from '@/composables/useTableExport'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const { canViewChartOfAccounts, canCreateChartOfAccount } = useAccountingPermissions()

const chartOfAccounts = ref([])
const subTypes = ref([])
const loading = ref(false)
const subTypesLoading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const search = ref('')
const editingId = ref(null)
const deleteTarget = ref(null)
const showFormModal = ref(false)
const formError = ref('')
const form = ref(blankForm())

const columns = [
    { key: 'code', label: 'Code', sortable: true, numeric: false },
    { key: 'budget_code', label: 'Budget Code', sortable: true, numeric: false },
    { key: 'account_name', label: 'Account Name', sortable: true },
    { key: 'account_sub_type_name', label: 'Ledger Group', sortable: true },
    { key: 'account_sub_type_code', label: 'Ledger Group Code', sortable: true, numeric: false },
    { key: 'account_type_name', label: 'Account Type', sortable: true },
    { key: 'sort_order', label: 'Order', sortable: true },
    { key: 'remarks', label: 'Remarks', sortable: true },
    { key: 'user_name', label: 'Created By', sortable: true },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const tableRows = computed(() => chartOfAccounts.value.map(item => ({
    ...item,
    account_sub_type_name: item.account_sub_type?.name || '',
    account_sub_type_code: item.account_sub_type?.code || '',
    account_type_name: item.account_sub_type?.account_type?.name || '',
    user_name: item.user?.name || 'System',
})))

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return tableRows.value

    return tableRows.value.filter(row => {
        return [
            row.code,
            row.budget_code,
            row.account_name,
            row.account_sub_type_name,
            row.account_sub_type_code,
            row.account_type_name,
            row.remarks,
            row.user_name,
        ].some(value => String(value || '').toLowerCase().includes(q))
    })
})

const subTypeOptions = computed(() => subTypes.value.map(subType => ({
    value: subType.id,
    label: [
        subType.name,
        subType.account_type?.name || 'No Type',
    ].filter(Boolean).join(' - '),
})))

const subTypePlaceholder = computed(() => {
    if (subTypesLoading.value) return 'Loading ledger groups...'
    return subTypes.value.length ? 'Select ledger group' : 'No ledger groups found'
})

const deleteModalOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: value => {
        if (!value) deleteTarget.value = null
    },
})

function blankForm() {
    return {
        account_sub_type_id: '',
        code: '',
        budget_code: '',
        account_name: '',
        remarks: '',
        sort_order: '',
    }
}

function resetForm() {
    formError.value = ''
    editingId.value = null
    form.value = blankForm()
}

function closeFormModal() {
    showFormModal.value = false
    resetForm()
}

function openCreateModal() {
    resetForm()
    showFormModal.value = true
}

function openEditModal(row) {
    if (!canCreateChartOfAccount.value) return

    editingId.value = row.id
    form.value = {
        account_sub_type_id: row.account_sub_type_id ? String(row.account_sub_type_id) : '',
        code: row.code || '',
        budget_code: row.budget_code || '',
        account_name: row.account_name || '',
        remarks: row.remarks || '',
        sort_order: row.sort_order ?? '',
    }
    formError.value = ''
    showFormModal.value = true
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

async function loadSubTypes() {
    subTypesLoading.value = true
    try {
        const { data } = await api.get('/api/account-sub-types', {
            params: {
                per_page: 500,
            },
        })

        subTypes.value = data.data || data
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load ledger groups'))
    } finally {
        subTypesLoading.value = false
    }
}

async function loadChartOfAccounts() {
    loading.value = true
    try {
        const { data } = await api.get('/api/chart-of-accounts', {
            params: {
                per_page: 500,
            },
        })

        chartOfAccounts.value = data.data || data
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load chart of accounts'))
    } finally {
        loading.value = false
    }
}

async function saveChartOfAccount() {
    formError.value = ''

    if (!canCreateChartOfAccount.value) {
        formError.value = 'You do not have permission to manage chart of accounts.'
        return
    }

    if (
        !form.value.account_sub_type_id ||
        !form.value.code.trim() ||
        !form.value.budget_code.trim() ||
        !form.value.account_name.trim()
    ) {
        formError.value = 'Ledger group, code, budget code, and account name are required.'
        return
    }

    const sortOrder = parseOrder(form.value.sort_order)
    if (sortOrder === undefined) {
        formError.value = 'Order must be a whole number from 0 to 999999.'
        return
    }

    const payload = {
        account_sub_type_id: Number(form.value.account_sub_type_id),
        code: form.value.code.trim(),
        budget_code: form.value.budget_code.trim(),
        account_name: form.value.account_name.trim(),
        remarks: form.value.remarks.trim() || null,
        sort_order: sortOrder,
    }

    const isEditing = Boolean(editingId.value)
    saving.value = true

    try {
        if (isEditing) {
            await api.put(`/api/chart-of-accounts/${editingId.value}`, payload)
        } else {
            await api.post('/api/chart-of-accounts', payload)
        }

        await loadChartOfAccounts()
        closeFormModal()
        toast.success(isEditing ? 'Chart of account updated' : 'Chart of account created')
    } catch (error) {
        const message = extractErrorMessage(error, 'Failed to save chart of account')
        formError.value = message
        toast.error(message)
    } finally {
        saving.value = false
    }
}

async function deleteChartOfAccount() {
    if (!deleteTarget.value) return

    deleting.value = true
    try {
        await api.delete(`/api/chart-of-accounts/${deleteTarget.value.id}`)
        if (editingId.value === deleteTarget.value.id) {
            closeFormModal()
        }
        deleteTarget.value = null
        await loadChartOfAccounts()
        toast.success('Chart of account deleted')
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to delete chart of account'))
    } finally {
        deleting.value = false
    }
}

// Import: the file is checked on the server as soon as it's picked (nothing saved), then
// imported in one go once every row is valid.
const showImportModal = ref(false)
const importInput = ref(null)
const importFile = ref(null)
const importPreview = ref(null)
const importChecking = ref(false)
const importing = ref(false)
const importError = ref('')

const changedImportRows = computed(() => (importPreview.value?.rows || []).filter(row => row.action !== 'unchanged'))
const importSummaryBadges = computed(() => {
    const summary = importPreview.value?.summary || {}
    return [
        { key: 'create', label: 'new', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' },
        { key: 'update', label: 'updated', class: 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300' },
        { key: 'restore', label: 'restored', class: 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' },
        { key: 'unchanged', label: 'unchanged', class: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' },
    ].map(item => ({ ...item, count: summary[item.key] || 0 })).filter(item => item.count > 0)
})

function openImportModal() {
    importFile.value = null
    importPreview.value = null
    importError.value = ''
    if (importInput.value) importInput.value.value = ''
    showImportModal.value = true
}

function closeImportModal() {
    if (importing.value) return
    showImportModal.value = false
}

function importFormData() {
    const data = new FormData()
    data.append('file', importFile.value)
    return data
}

async function selectImportFile(event) {
    importFile.value = event.target.files?.[0] || null
    importPreview.value = null
    importError.value = ''
    if (!importFile.value) return

    importChecking.value = true
    try {
        const { data } = await api.post('/api/chart-of-accounts/import/preview', importFormData())
        importPreview.value = data
    } catch (error) {
        importError.value = extractErrorMessage(error, 'The file could not be checked')
    } finally {
        importChecking.value = false
    }
}

async function runImport() {
    if (!importFile.value || !importPreview.value?.valid) return

    importing.value = true
    importError.value = ''
    try {
        const { data } = await api.post('/api/chart-of-accounts/import', importFormData())
        toast.success(data.message || 'Chart of accounts imported')
        importing.value = false
        closeImportModal()
        await loadChartOfAccounts()
    } catch (error) {
        importError.value = extractErrorMessage(error, 'Import failed')
        toast.error(importError.value)
    } finally {
        importing.value = false
    }
}

function downloadImportTemplate() {
    const templateColumns = [
        { key: 'code', label: 'Code' },
        { key: 'account_name', label: 'Account Name' },
        { key: 'sub_type_code', label: 'Ledger Group Code' },
        { key: 'budget_code', label: 'Budget Code' },
        { key: 'remarks', label: 'Remarks' },
    ]
    // Headers only, so nothing gets imported by accident. Group codes are in the table.
    exportCsv(templateColumns, [], 'chart-of-accounts-template')
}

onMounted(async () => {
    await Promise.all([
        loadSubTypes(),
        loadChartOfAccounts(),
    ])
})
</script>
