<template>
    <AppCard :title="page.title" :subtitle="page.subtitle" buttons>
        <template #buttons>
            <AppButton v-if="canManage" variant="success" size="sm" @click="openCreate">+ Add {{ page.singular }}</AppButton>
        </template>

        <AppTable :columns="columns" :rows="tableRows" :loading="loading" :paginate="true" :default-page-size="10"
            :search-placeholder="`Search ${page.title.toLowerCase()}`" :sort-field="null"
            exportable :export-file-name="`${page.title.toLowerCase().replace(/\s+/g, '-')}-${employeeId}`">
            <template v-for="col in page.columns" :key="col.key" #[col.key]="{ row }">
                <p v-if="col.truncate" class="text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate" :title="row[col.key]">{{ row[col.key] || '—' }}</p>
                <template v-else>
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ row[col.key] }}</span>
                    <div v-if="col.badges?.(row._raw).length" class="mt-0.5 flex gap-1">
                        <span v-for="badge in col.badges(row._raw)" :key="badge"
                            class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-medium text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300">{{ badge }}</span>
                    </div>
                </template>
            </template>
            <template #actions="{ row }">
                <div class="flex justify-end gap-2">
                    <AppButton variant="primary" size="sm" @click="openEdit(row._raw)">Edit</AppButton>
                    <AppButton variant="danger" size="sm" @click="askDelete(row._raw)">Delete</AppButton>
                </div>
            </template>
        </AppTable>

        <AppTeleport v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} ${page.singular}`" size="lg">
            <div class="grid gap-3 sm:grid-cols-2">
                <template v-for="field in page.fields" :key="field.key">
                    <AppSelect v-if="field.type === 'select'" v-model="form[field.key]" :label="field.label"
                        :options="selectOptions(field)" clearable :error="err(field.key)" />
                    <label v-else-if="field.type === 'checkbox'" class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 self-end pb-2">
                        <input v-model="form[field.key]" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        {{ field.label }}
                    </label>
                    <AppInput v-else v-model="form[field.key]" :label="field.label" :required="field.required"
                        :type="field.type || 'text'" :error="err(field.key)" :class="field.span === 2 && 'sm:col-span-2'" />
                </template>
            </div>
            <template #footer>
                <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
                <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="deleteModalOpen" :title="`Delete ${page.singular}`" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <strong>{{ deleteTarget?.[page.nameKey] }}</strong>? This cannot be undone.
            </p>
            <template #footer>
                <AppButton variant="ghost" @click="deleteModalOpen = false">Cancel</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="confirmDelete">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppCard>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { PROFILE_RECORDS } from '@/views/hr/employees/profile/profileRecordsConfig'

/** List + add/edit/delete for one of an employee's profile lists (`resource`, a key of profileRecordsConfig.js). */
const props = defineProps({
    resource: { type: String, required: true },
    employeeId: { type: Number, required: true },
    lookups: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
})

const page = PROFILE_RECORDS[props.resource]
const endpoint = `/api/hr/employees/${props.employeeId}/${props.resource}`

const columns = computed(() => [
    ...page.columns.map(c => ({ key: c.key, label: c.label, sortable: true })),
    ...(props.canManage ? [{ key: 'actions', label: 'Actions', sortable: false, align: 'right' }] : []),
])

const rows = ref([])
const loading = ref(false)
// Cells hold display text so the table's search, sort and export all see what is shown.
const tableRows = computed(() => rows.value.map(r => ({
    _raw: r,
    ...Object.fromEntries(page.columns.map(c => [c.key, c.value(r)])),
})))

async function load() {
    loading.value = true
    try {
        const { data } = await api.get(endpoint)
        rows.value = data
    } catch (e) {
        toast.error(e.response?.data?.message || `Failed to load ${page.title.toLowerCase()}`)
    } finally {
        loading.value = false
    }
}

const selectOptions = (field) => (props.lookups[field.source] || []).map(o => ({ value: o.id, label: o.name }))

// ── Add / edit ──
const modalOpen = ref(false)
const editingId = ref(null)
const form = ref({})
const errors = ref({})
const saving = ref(false)
const err = (key) => errors.value[key]?.[0]

const emptyForm = () => Object.fromEntries(page.fields.map(f => [f.key, f.default ?? '']))

function openCreate() {
    form.value = emptyForm()
    editingId.value = null
    errors.value = {}
    modalOpen.value = true
}

function openEdit(record) {
    const f = emptyForm()
    for (const key of Object.keys(f)) {
        const value = record[key]
        // Dates may come back as full timestamps; <input type="date"> wants YYYY-MM-DD.
        f[key] = typeof value === 'string' && /^\d{4}-\d{2}-\d{2}T/.test(value) ? value.slice(0, 10) : (value ?? f[key])
    }
    form.value = f
    editingId.value = record.id
    errors.value = {}
    modalOpen.value = true
}

const payload = () => Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' ? null : v]))

async function save() {
    const missing = page.fields.find(f => f.required && !String(form.value[f.key] ?? '').trim())
    if (missing) return toast.error(`${missing.label} is required`)

    errors.value = {}
    saving.value = true
    try {
        if (editingId.value) await api.put(`${endpoint}/${editingId.value}`, payload())
        else await api.post(endpoint, payload())
        toast.success(`${page.singular} ${editingId.value ? 'updated' : 'added'}`)
        modalOpen.value = false
        await load()
    } catch (e) {
        errors.value = e.response?.data?.errors || {}
        const first = Object.values(errors.value)[0]?.[0]
        toast.error(first || e.response?.data?.message || 'Failed to save')
    } finally {
        saving.value = false
    }
}

// ── Delete ──
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)

function askDelete(record) {
    deleteTarget.value = record
    deleteModalOpen.value = true
}

async function confirmDelete() {
    deleting.value = true
    try {
        await api.delete(`${endpoint}/${deleteTarget.value.id}`)
        toast.success(`${page.singular} deleted`)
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
