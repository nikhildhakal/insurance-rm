<template>
    <AppCard :title="config.title" :subtitle="config.subtitle" buttons>
        <template #buttons>
            <AppButton variant="success" size="sm" @click="openCreate">+ Add {{ config.singular }}</AppButton>
        </template>

        <AppTable :columns="columns" :rows="rows" :loading="loading" :show-search="true"
            :search-placeholder="`Search ${config.title.toLowerCase()}...`" :sort-field="config.sortField ?? 'name'">
            <template v-for="col in config.columns.filter(c => c.format)" :key="col.key" #[col.key]="{ row }">
                <span v-if="col.badge" :class="badgeClass(col.format(row))">{{ col.format(row) }}</span>
                <span v-else>{{ col.format(row) }}</span>
            </template>
            <template #actions="{ row }">
                <div class="flex justify-end gap-2">
                    <AppButton variant="primary" size="sm" @click="openEdit(row)">Edit</AppButton>
                    <AppButton variant="danger" size="sm" @click="askDelete(row)">Delete</AppButton>
                </div>
            </template>
        </AppTable>

        <AppTeleport v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} ${config.singular}`"
            :size="config.shiftDays ? 'lg' : 'md'">
            <div class="grid gap-3 sm:grid-cols-2">
                <template v-for="field in visibleFields" :key="field.key">
                    <AppSelect v-if="field.type === 'select'" v-model="form[field.key]" :label="field.label"
                        :options="selectOptions(field)" :required="field.required" :sort-options="field.sort !== false"
                        :hint="field.hint" clearable class="sm:col-span-1" />
                    <label v-else-if="field.type === 'checkbox'"
                        class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 sm:col-span-2">
                        <input v-model="form[field.key]" type="checkbox"
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        {{ field.label }}
                    </label>
                    <AppInput v-else v-model="form[field.key]" :label="field.label" :required="field.required"
                        :type="field.inputType || 'text'" :hint="field.hint" />
                </template>
            </div>

            <div v-if="config.shiftDays" class="mt-4">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Weekly schedule</p>
                    <button type="button" class="text-xs text-indigo-600 hover:underline cursor-pointer"
                        @click="copyFirstDay">Copy first filled day to all</button>
                </div>
                <div class="rounded-lg border border-gray-200 dark:border-gray-800 divide-y divide-gray-100 dark:divide-gray-800">
                    <div class="grid grid-cols-[6rem_1fr_1fr_auto] gap-2 px-3 py-1.5 text-[11px] font-medium uppercase text-gray-500">
                        <span>Day</span><span>In</span><span>Out</span><span class="invisible">Off</span>
                    </div>
                    <div v-for="day in DAYS" :key="day"
                        class="grid grid-cols-[6rem_1fr_1fr_auto] items-center gap-2 px-3 py-1.5">
                        <span class="text-sm capitalize">{{ day }}</span>
                        <input v-model="form[`${day}_in`]" type="time" :aria-label="`${day} in`" :class="timeClass" />
                        <input v-model="form[`${day}_out`]" type="time" :aria-label="`${day} out`" :class="timeClass" />
                        <button type="button" class="text-xs text-gray-400 hover:text-red-500 cursor-pointer"
                            :title="`Mark ${day} as off`" @click="form[`${day}_in`] = form[`${day}_out`] = ''">Off</button>
                    </div>
                </div>
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="modalOpen = false">Cancel</AppButton>
                <AppButton variant="success" :loading="saving" @click="save">{{ editingId ? 'Update' : 'Create' }}</AppButton>
            </template>
        </AppTeleport>

        <AppTeleport v-model="deleteModalOpen" :title="`Delete ${config.singular}`" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Delete <strong>{{ deleteTarget && (config.deleteName ? config.deleteName(deleteTarget) : deleteTarget[config.nameKey]) }}</strong>? This cannot be undone.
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

/**
 * Generic list + create/edit/delete tab for one HR lookup.
 * `config`: { resource, title, subtitle, singular, nameKey, deleteName?, sortField?, columns, fields, shiftDays }
 *   field.visible(form, lookups): optional; a hidden field is sent as null.
 * `lookups`: shared lookup lists (departments, employees) for select fields.
 */
const props = defineProps({
    config: { type: Object, required: true },
    lookups: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['changed'])

const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
const timeClass = 'h-8 w-full rounded-md border border-gray-300 dark:border-gray-700 bg-transparent px-2 text-sm focus:outline-none focus:border-indigo-500'

// Most setups share /api/hr/settings/{resource}; a tab can point elsewhere (e.g. leave types).
const endpoint = computed(() => props.config.endpoint || `/api/hr/settings/${props.config.resource}`)
const columns = computed(() => [...props.config.columns, { key: 'actions', label: 'Actions', sortable: false, align: 'right' }])

const rows = ref([])
const loading = ref(false)
const saving = ref(false)
const modalOpen = ref(false)
const editingId = ref(null)
const form = ref({})
const deleteModalOpen = ref(false)
const deleteTarget = ref(null)
const deleting = ref(false)

const emptyForm = () => {
    const f = {}
    for (const field of props.config.fields) f[field.key] = field.default ?? (field.type === 'checkbox' ? false : '')
    if (props.config.shiftDays) for (const day of DAYS) f[`${day}_in`] = f[`${day}_out`] = ''
    return f
}

const isVisible = (field) => !field.visible || field.visible(form.value, props.lookups)
const visibleFields = computed(() => props.config.fields.filter(isVisible))

const selectOptions = (field) => (props.lookups[field.source] || []).map(o => ({ value: o.id, label: field.optionLabel(o) }))

const badgeClass = (text) => [
    'inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium',
    ['Active', 'Default', 'Published'].includes(text)
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
        : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
]

async function load() {
    loading.value = true
    try {
        const { data } = await api.get(endpoint.value)
        rows.value = data
    } catch (e) {
        toast.error(e.response?.data?.message || `Failed to load ${props.config.title.toLowerCase()}`)
    } finally {
        loading.value = false
    }
}

function openCreate() {
    form.value = emptyForm()
    editingId.value = null
    modalOpen.value = true
}

function openEdit(row) {
    const f = emptyForm()
    for (const key of Object.keys(f)) {
        const value = row[key]
        // API time columns come back as HH:MM:SS; <input type="time"> wants HH:MM.
        f[key] = typeof value === 'string' && /^\d{2}:\d{2}:\d{2}$/.test(value) ? value.slice(0, 5) : (value ?? f[key])
    }
    form.value = f
    editingId.value = row.id
    modalOpen.value = true
}

function copyFirstDay() {
    const source = DAYS.find(d => form.value[`${d}_in`] || form.value[`${d}_out`])
    if (!source) return toast.info('Fill in one day first')
    for (const day of DAYS) {
        form.value[`${day}_in`] = form.value[`${source}_in`]
        form.value[`${day}_out`] = form.value[`${source}_out`]
    }
}

const hiddenKeys = () => new Set(props.config.fields.filter(f => !isVisible(f)).map(f => f.key))
const payload = () => {
    const hidden = hiddenKeys()
    return Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' || hidden.has(k) ? null : v]))
}

async function save() {
    const missing = visibleFields.value.find(f => f.required && !String(form.value[f.key] ?? '').trim())
    if (missing) return toast.error(`${missing.label} is required`)

    saving.value = true
    try {
        if (editingId.value) await api.put(`${endpoint.value}/${editingId.value}`, payload())
        else await api.post(endpoint.value, payload())
        toast.success(`${props.config.singular} ${editingId.value ? 'updated' : 'created'}`)
        modalOpen.value = false
        await load()
        emit('changed', props.config.resource)
    } catch (e) {
        const errors = e.response?.data?.errors
        toast.error(errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Failed to save'))
    } finally {
        saving.value = false
    }
}

function askDelete(row) {
    deleteTarget.value = row
    deleteModalOpen.value = true
}

async function confirmDelete() {
    deleting.value = true
    try {
        await api.delete(`${endpoint.value}/${deleteTarget.value.id}`)
        toast.success(`${props.config.singular} deleted`)
        await load()
        emit('changed', props.config.resource)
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
