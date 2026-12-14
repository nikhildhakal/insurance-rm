<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Accounting - Ledger Groups</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Add, edit, and remove ledger groups. A group can sit inside another group.
                    </p>
                </div>
            </div>

            <div v-if="!canViewSubTypes"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view ledger groups.
                </p>
            </div>

            <template v-else>
                <div class="grid grid-cols-1 xl:grid-cols-[360px_minmax(0,1fr)] gap-6">
                    <AppCard
                        :title="editingId ? 'Edit Ledger Group' : 'Create Ledger Group'"
                        subtitle="Use the form to add a new group or update an existing one.">
                        <form class="space-y-4" @submit.prevent="saveSubType">
                            <AppSelect v-model="form.account_type_id" label="Account Type" :options="accountTypeOptions"
                                :placeholder="accountTypePlaceholder" :required="true"
                                :disabled="!canCreateSubType || typesLoading" @update:modelValue="form.parent_id = ''" />

                            <AppSelect v-model="form.parent_id" label="Parent Group" :options="parentOptions"
                                placeholder="None (top level)" search-placeholder="None (top level)" clearable :highlight-required="false"
                                :disabled="!canCreateSubType || !form.account_type_id" />

                            <AppInput v-model="form.code" label="Code" placeholder="e.g. cash-on-hand" required
                                :disabled="!canCreateSubType" />

                            <AppInput v-model="form.name" label="Name" placeholder="e.g. Cash on Hand" required
                                :disabled="!canCreateSubType" />

                            <AppInput v-model="form.sort_order" label="Order (optional)" input-mode="numeric" placeholder="Position among its siblings"
                                :disabled="!canCreateSubType" />

                            <p v-if="formError" class="text-sm text-red-500">
                                {{ formError }}
                            </p>

                            <div class="flex flex-col sm:flex-row gap-3 sm:justify-end">
                                <AppButton type="button" variant="ghost" :disabled="saving" @click="resetForm">
                                    Reset
                                </AppButton>
                                <AppButton v-if="canCreateSubType" type="submit" variant="primary" :loading="saving">
                                    {{ editingId ? 'Update Group' : 'Create Group' }}
                                </AppButton>
                            </div>

                            <p v-if="!canCreateSubType" class="text-xs text-gray-400 dark:text-gray-500">
                                You can view ledger groups, but create and edit actions are disabled for your account.
                            </p>
                        </form>
                    </AppCard>

                    <AppCard title="Ledger Groups" subtitle="Search and manage ledger group records." buttons>
                        <template #buttons>
                            <AppButton variant="ghost" size="sm" :loading="loading" @click="loadSubTypes">
                                <RefreshCw class="w-4 h-4" />
                                Refresh
                            </AppButton>
                        </template>

                        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <AppInput v-model="search" label="Search"
                                    placeholder="Code, name, parent, account type, or creator" />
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
                            <template #code="{ value }">
                                <span
                                    class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-mono font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ value }}
                                </span>
                            </template>

                            <template #account_type_name="{ row }">
                                <div class="flex flex-col">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">
                                        {{ row.account_type_name || '—' }}
                                    </span>
                                    <span v-if="row.account_type_slug" class="text-xs text-gray-400">
                                        {{ row.account_type_slug }}
                                    </span>
                                </div>
                            </template>

                            <template #user_name="{ value }">
                                <span class="text-gray-600 dark:text-gray-300">
                                    {{ value || 'System' }}
                                </span>
                            </template>

                            <template #actions="{ row }">
                                <div class="flex justify-end gap-2">
                                    <AppButton v-if="canCreateSubType" variant="icon-primary" title="Edit"
                                        @click="startEdit(row)">
                                        <Edit class="w-4 h-4" />
                                    </AppButton>
                                    <AppButton v-if="canCreateSubType" variant="icon-danger" title="Delete"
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

        <AppTeleport v-model="deleteModalOpen" title="Delete Ledger Group" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <span class="font-semibold">{{ deleteTarget?.name }}</span>?
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteTarget = null">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="deleteSubType">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Edit, RefreshCw, Trash2 } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { parentGroupOptions, parseOrder } from '@/lib/ledgers'
import { useAccountingPermissions } from '@/composables/accounting/useAccountingPermissions'

const { canViewSubTypes, canCreateSubType } = useAccountingPermissions()

const accountTypes = ref([])
const subTypes = ref([])
const loading = ref(false)
const typesLoading = ref(false)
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
    { key: 'account_type_name', label: 'Account Type', sortable: true },
    { key: 'parent_name', label: 'Parent Group', sortable: true },
    { key: 'sort_order', label: 'Order', sortable: true },
    { key: 'user_name', label: 'Created By', sortable: true },
    { key: 'actions', label: 'Actions', sortable: false, align: 'right' },
]

const accountTypeOptions = computed(() => accountTypes.value.map(type => ({
    value: type.id,
    label: type.status ? type.name : `${type.name} (Inactive)`,
})))

const parentOptions = computed(() => parentGroupOptions(subTypes.value, form.value.account_type_id, editingId.value))

const accountTypePlaceholder = computed(() => {
    if (typesLoading.value) return 'Loading account types...'
    return accountTypes.value.length ? 'Select account type' : 'No account types found'
})

const tableRows = computed(() => subTypes.value.map(item => ({
    ...item,
    account_type_name: item.account_type?.name || '',
    account_type_slug: item.account_type?.slug || '',
    parent_name: item.parent ? `${item.parent.code} - ${item.parent.name}` : '',
    user_name: item.user?.name || 'System',
})))

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return tableRows.value

    return tableRows.value.filter(row => {
        return [
            row.code,
            row.name,
            row.account_type_name,
            row.account_type_slug,
            row.parent_name,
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
        account_type_id: '',
        code: '',
        name: '',
        parent_id: '',
        sort_order: '',
    }
}

function resetForm() {
    formError.value = ''
    editingId.value = null
    form.value = blankForm()
}

function startEdit(row) {
    if (!canCreateSubType.value) return

    editingId.value = row.id
    form.value = {
        account_type_id: row.account_type_id ? String(row.account_type_id) : '',
        code: row.code || '',
        name: row.name || '',
        parent_id: row.parent_id ? String(row.parent_id) : '',
        sort_order: row.sort_order ?? '',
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

function slugifyCode(value) {
    return String(value || '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
}

watch(() => form.value.name, (value) => {
    if (editingId.value) return
    if (!form.value.code && value) {
        form.value.code = slugifyCode(value)
    }
})

async function loadAccountTypes() {
    typesLoading.value = true
    try {
        const { data } = await api.get('/api/account-types')
        accountTypes.value = Array.isArray(data) ? data : []
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to load account types'))
    } finally {
        typesLoading.value = false
    }
}

async function loadSubTypes() {
    loading.value = true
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
        loading.value = false
    }
}

async function saveSubType() {
    formError.value = ''

    if (!canCreateSubType.value) {
        formError.value = 'You do not have permission to manage ledger groups.'
        return
    }

    if (!form.value.account_type_id || !form.value.code.trim() || !form.value.name.trim()) {
        formError.value = 'Account type, code, and name are required.'
        return
    }

    const sortOrder = parseOrder(form.value.sort_order)
    if (sortOrder === undefined) {
        formError.value = 'Order must be a whole number from 0 to 999999.'
        return
    }

    const payload = {
        account_type_id: Number(form.value.account_type_id),
        code: form.value.code.trim(),
        name: form.value.name.trim(),
        parent_id: form.value.parent_id ? Number(form.value.parent_id) : null,
        sort_order: sortOrder,
    }

    const isEditing = Boolean(editingId.value)
    saving.value = true

    try {
        if (isEditing) {
            await api.put(`/api/account-sub-types/${editingId.value}`, payload)
        } else {
            await api.post('/api/account-sub-types', payload)
        }

        await loadSubTypes()
        resetForm()
        toast.success(isEditing ? 'Ledger group updated' : 'Ledger group created')
    } catch (error) {
        const message = extractErrorMessage(error, 'Failed to save ledger group')
        formError.value = message
        toast.error(message)
    } finally {
        saving.value = false
    }
}

async function deleteSubType() {
    if (!deleteTarget.value) return

    deleting.value = true
    try {
        await api.delete(`/api/account-sub-types/${deleteTarget.value.id}`)
        if (editingId.value === deleteTarget.value.id) {
            resetForm()
        }
        deleteTarget.value = null
        await loadSubTypes()
        toast.success('Ledger group deleted')
    } catch (error) {
        toast.error(extractErrorMessage(error, 'Failed to delete ledger group'))
    } finally {
        deleting.value = false
    }
}

onMounted(async () => {
    await Promise.all([
        loadAccountTypes(),
        loadSubTypes(),
    ])
})
</script>
