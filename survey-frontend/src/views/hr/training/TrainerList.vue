<template>
    <AppLayout>
        <AppCard title="Trainers" subtitle="People who run trainings. A trainer with trainings cannot be deleted; mark them inactive instead." buttons>
            <template #buttons>
                <AppButton v-if="canManage" variant="success" size="sm" @click="openCreate">+ Add Trainer</AppButton>
            </template>

            <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-72"><AppInput v-model="filters.search" label="Search" placeholder="Name, email, phone or expertise" @enter="applyFilters" /></div>
                    <div class="w-full sm:w-40"><AppSelect v-model="filters.is_active" label="Status" :options="STATUS_FILTER" :sort-options="false" search-placeholder="All" clearable /></div>
                    <div class="ml-auto flex flex-wrap items-center gap-3">
                        <div class="flex gap-2">
                            <AppButton variant="primary" size="sm" :loading="loading" @click="applyFilters">Filter</AppButton>
                            <AppButton variant="secondary" size="sm" :disabled="loading" @click="resetFilters">Reset</AppButton>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Showing {{ total }} {{ total === 1 ? 'trainer' : 'trainers' }}.</p>
                    </div>
                </div>
            </div>

            <AppTable ref="tableRef" :columns="columns" :rows="rows" :loading="loading" :show-search="false"
                :paginate="true" :server-side="true" :total-rows="total" :default-page-size="pageSize"
                :sort-field="null" :sticky-header="true" max-height="calc(100vh - 16rem)"
                exportable export-file-name="trainers" :export-fetcher="fetchAll"
                @page-change="handlePageChange">
                <template #full_name="{ row }">
                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ row.full_name }}</span>
                </template>
                <template #expertise="{ row }">
                    <p class="text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate" :title="row.expertise">{{ row.expertise || '—' }}</p>
                </template>
                <template #is_active="{ row }">
                    <span :class="['inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium', row.is_active
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                        : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400']">{{ row.is_active ? 'Active' : 'Inactive' }}</span>
                </template>
                <template #actions="{ row }">
                    <div class="flex justify-end gap-2">
                        <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
                        <AppButton variant="danger" size="sm" @click="askDelete(row)">Delete</AppButton>
                    </div>
                </template>
            </AppTable>

            <AppTeleport v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} Trainer`" size="lg">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput v-model="form.first_name" label="First Name" required />
                    <AppInput v-model="form.last_name" label="Last Name" />
                    <AppInput v-model="form.email" type="email" label="Email" />
                    <AppInput v-model="form.contact_no" type="tel" label="Contact No" />
                    <AppInput v-model="form.expertise" label="Expertise" class="sm:col-span-2" hint="e.g. Motor claims, Excel, First aid" />
                    <AppInput v-model="form.address" type="textarea" label="Address" class="sm:col-span-2" />
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 sm:col-span-2">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        Active
                    </label>
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
                    <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
                </template>
            </AppTeleport>

            <AppTeleport v-model="deleteModalOpen" title="Delete Trainer" size="sm">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Delete trainer <strong>{{ deleteTarget?.full_name }}</strong>? This cannot be undone.
                </p>
                <template #footer>
                    <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
                    <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
                </template>
            </AppTeleport>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

/** Trainers: list + search + add/edit/delete. */
const endpoint = '/api/hr/trainers'
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const canManage = computed(() => hasPermission(auth.user, 'manage trainers'))

const STATUS_FILTER = [{ value: '1', label: 'Active' }, { value: '0', label: 'Inactive' }]

const columns = computed(() => [
    { key: 'full_name', label: 'Name', sortable: false, exportValue: r => r.full_name },
    { key: 'contact_no', label: 'Contact No', sortable: false, exportValue: r => r.contact_no || '' },
    { key: 'email', label: 'Email', sortable: false, exportValue: r => r.email || '' },
    { key: 'expertise', label: 'Expertise', sortable: false, exportValue: r => r.expertise || '' },
    { key: 'trainings_count', label: 'Trainings', sortable: false, align: 'right', exportValue: r => r.trainings_count },
    { key: 'is_active', label: 'Status', sortable: false, exportValue: r => (r.is_active ? 'Active' : 'Inactive') },
    ...(canManage.value ? [{ key: 'actions', label: 'Actions', sortable: false, align: 'right' }] : []),
])

// ── List ──
const FILTER_KEYS = ['search', 'is_active']
const filters = reactive(Object.fromEntries(FILTER_KEYS.map(k => [k, route.query[k] ?? ''])))
const rows = ref([])
const total = ref(0)
const loading = ref(false)
const currentPage = ref(1)
const pageSize = ref(20)
const tableRef = ref(null)

const buildParams = () => Object.fromEntries(FILTER_KEYS.map(k => [k, filters[k] === '' ? undefined : filters[k]]))

async function load() {
    loading.value = true
    try {
        const { data } = await api.get(endpoint, { params: { ...buildParams(), page: currentPage.value, per_page: pageSize.value } })
        rows.value = data.data
        total.value = data.total
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load trainers')
    } finally {
        loading.value = false
    }
}

async function fetchAll() {
    const all = []
    for (let p = 1; ; p++) {
        const { data } = await api.get(endpoint, { params: { ...buildParams(), page: p, per_page: 100 } })
        all.push(...data.data)
        if (p >= data.last_page) return all
    }
}

async function applyFilters() {
    currentPage.value = 1
    tableRef.value?.resetPagination()
    router.replace({ query: Object.fromEntries(FILTER_KEYS.filter(k => filters[k] !== '').map(k => [k, filters[k]])) })
    await load()
}

async function resetFilters() {
    for (const k of FILTER_KEYS) filters[k] = ''
    await applyFilters()
}

async function handlePageChange({ page, pageSize: size }) {
    currentPage.value = page
    pageSize.value = size
    await load()
}

// ── Add / edit ──
const modalOpen = ref(false)
const editingId = ref(null)
const form = ref({})
const saving = ref(false)

const FIELDS = ['first_name', 'last_name', 'email', 'contact_no', 'expertise', 'address']
const emptyForm = () => ({ ...Object.fromEntries(FIELDS.map(k => [k, ''])), is_active: true })

function openCreate() {
    form.value = emptyForm()
    editingId.value = null
    modalOpen.value = true
}

function openEdit(row) {
    form.value = { ...Object.fromEntries(FIELDS.map(k => [k, row[k] ?? ''])), is_active: row.is_active }
    editingId.value = row.id
    modalOpen.value = true
}

const payload = () => Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' ? null : v]))

async function save() {
    if (!String(form.value.first_name).trim()) return toast.error('First Name is required')

    saving.value = true
    try {
        if (editingId.value) await api.put(`${endpoint}/${editingId.value}`, payload())
        else await api.post(endpoint, payload())
        toast.success(`Trainer ${editingId.value ? 'updated' : 'added'}`)
        modalOpen.value = false
        await load()
    } catch (e) {
        const errors = e.response?.data?.errors
        toast.error(errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Failed to save'))
    } finally {
        saving.value = false
    }
}

// ── Delete ──
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)

function askDelete(row) {
    deleteTarget.value = row
    deleteModalOpen.value = true
}

async function confirmDelete() {
    deleting.value = true
    try {
        await api.delete(`${endpoint}/${deleteTarget.value.id}`)
        toast.success('Trainer deleted')
        await load()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to delete')
    } finally {
        deleting.value = false
        deleteModalOpen.value = false
        deleteTarget.value = null
    }
}

onMounted(load)
</script>
