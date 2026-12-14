<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Accounting - Manage Transaction Types</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Voucher types are fixed and can't be renamed or deleted. Only older types (not used for new vouchers) can be renamed.
                    </p>
                </div>
            </div>

            <div v-if="!canViewTransactionTypes"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view transaction types.
                </p>
            </div>

            <template v-else>
                <div class="grid grid-cols-1 xl:grid-cols-[360px_minmax(0,1fr)] gap-6">
                    <AppCard
                        title="Rename Transaction Type"
                        subtitle="Pick an older type from the list to rename it.">
                        <form class="space-y-4" @submit.prevent="saveTransactionType">

                            <AppInput v-model="form.name" label="Name" placeholder="Select an older type to rename" required
                                :disabled="!canCreateTransactionType || !editingId" />

                            <p v-if="formError" class="text-sm text-red-500">
                                {{ formError }}
                            </p>

                            <div class="flex flex-col sm:flex-row gap-3 sm:justify-end">
                                <AppButton type="button" variant="ghost" :disabled="saving" @click="resetForm">
                                    Reset
                                </AppButton>
                                <AppButton v-if="canCreateTransactionType" type="submit" variant="primary" :loading="saving"
                                    :disabled="!editingId">
                                    Update Transaction Type
                                </AppButton>
                            </div>

                            <p v-if="!canCreateTransactionType" class="text-xs text-gray-400 dark:text-gray-500">
                                You can view transaction types, but renaming is disabled for your account.
                            </p>
                        </form>
                    </AppCard>

                    <AppCard title="Transaction Types" subtitle="Search and manage account transaction type records." buttons>
                        <template #buttons>
                            <AppButton variant="ghost" size="sm" :loading="loading" @click="loadTransactionTypes">
                                <RefreshCw class="w-4 h-4" />
                                Refresh
                            </AppButton>
                        </template>

                        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <AppInput v-model="search" label="Search"
                                    placeholder="Name or creator" />
                            </div>
                            <div
                                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-2.5">
                                <p class="text-xs uppercase tracking-wide text-gray-400">Total</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                    {{ filteredRows.length }}
                                </p>
                            </div>
                        </div>

                        <AppTable :columns="columns" :rows="filteredRows" :loading="loading" :show-search="false"
                            :paginate="true" :default-page-size="10" :show-page-size="true">

                            <template #user_name="{ value }">
                                <span class="text-gray-600 dark:text-gray-300">
                                    {{ value || 'System' }}
                                </span>
                            </template>

                            <template #actions="{ row }">
                                <div class="flex justify-end gap-2">
                                    <AppButton v-if="canCreateTransactionType && !row.is_system" variant="icon-primary" title="Edit"
                                        @click="startEdit(row)">
                                        <Edit class="w-4 h-4" />
                                    </AppButton>
                                    <AppButton v-if="canCreateTransactionType && !row.is_system" variant="icon-danger" title="Delete"
                                        @click="deleteTarget = row">
                                        <Trash2 class="w-4 h-4" />
                                    </AppButton>
                                </div>
                            </template>
                        </AppTable>
                    </AppCard>
                </div>
            </template>
        </div>

        <AppTeleport v-model="deleteModalOpen" title="Delete Transaction Type" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <span class="font-semibold">{{ deleteTarget?.name }}</span>?
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="deleteTransactionType">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Edit, RefreshCw, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const { canViewTransactionTypes, canCreateTransactionType } = useAccountingPermissions()

const transactionTypes = ref([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const search = ref('')
const editingId = ref(null)
const deleteTarget = ref(null)
const formError = ref('')
const form = ref(blankForm())

const columns = [
    { key: 'code', label: 'Code', sortable: true },
    { key: 'name', label: 'Name', sortable: true },
    { key: 'posting', label: 'Posting', sortable: true },
    { key: 'user_name', label: 'Created By', sortable: true },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const tableRows = computed(() => transactionTypes.value.map(item => ({
    ...item,
    code: item.code || '-',
    posting: item.is_system ? (item.is_auto ? 'Automatic' : 'Manual') : 'Old type (not used for new vouchers)',
    user_name: item.user?.name || 'System',
})))

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return tableRows.value

    return tableRows.value.filter(row => {
        return [
            row.code,
            row.name,
            row.posting,
            row.user_name,
        ].some(value => String(value || '').toLowerCase().includes(q))
    })
})

const deleteModalOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: value => {
        if (!value) deleteTarget.value = null
    },
})

function blankForm() {
    return {
        name: '',
    }
}

function resetForm() {
    formError.value = ''
    editingId.value = null
    form.value = blankForm()
}

function startEdit(row) {
    if (!canCreateTransactionType.value) return

    editingId.value = row.id
    form.value = {
        name: row.name || '',
    }
    formError.value = ''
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


async function loadTransactionTypes() {
    loading.value = true
    try {
        const { data } = await api.get('/api/transaction-types', {
            params: {
                per_page: 500,
                search: search.value,
            },
        })

        transactionTypes.value = data.data || data
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load transaction types'))
    } finally {
        loading.value = false
    }
}

async function saveTransactionType() {
    formError.value = ''

    if (!canCreateTransactionType.value) {
        formError.value = 'You do not have permission to manage transaction types.'
        return
    }

    if (!editingId.value) {
        formError.value = 'Select a transaction type to rename.'
        return
    }

    if (!form.value.name.trim()) {
        formError.value = 'Transaction type name is required.'
        return
    }

    const payload = {
        name: form.value.name.trim(),
    }

    const isEditing = Boolean(editingId.value)
    saving.value = true

    try {
        await api.put(`/api/transaction-types/${editingId.value}`, payload)

        await loadTransactionTypes()
        resetForm()
        toast.success(isEditing ? 'Transaction Type updated' : 'Transaction Type created')
    } catch (error) {
        const message = extractErrorMessage(error, 'Failed to save transaction type')
        formError.value = message
        toast.error(message)
    } finally {
        saving.value = false
    }
}

async function deleteTransactionType() {
    if (!deleteTarget.value) return

    deleting.value = true
    try {
        await api.delete(`/api/transaction-types/${deleteTarget.value.id}`)
        if (editingId.value === deleteTarget.value.id) {
            resetForm()
        }
        deleteTarget.value = null
        await loadTransactionTypes()
        toast.success('Transaction Type deleted')
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to delete transaction type'))
    } finally {
        deleting.value = false
    }
}

onMounted(async () => {
    await loadTransactionTypes()
})
</script>
