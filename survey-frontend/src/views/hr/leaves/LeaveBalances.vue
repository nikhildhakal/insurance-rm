<template>
    <AppCard title="Leave Balances" subtitle="Each employee gets the leave type's yearly days unless HR sets a different allocation here.">
        <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
            <div class="flex flex-wrap items-end gap-3">
                <div v-if="!props.employeeId" class="w-full sm:w-64"><AppSelect v-model="employeeId" label="Employee" :options="employeeOptions" search-placeholder="Select employee" /></div>
                <div class="w-full sm:w-36"><AppSelect v-model="fiscalYearId" label="Fiscal Year" :options="fiscalYearOptions" :sort-options="false" search-placeholder="Select year" /></div>
            </div>
        </div>

        <div v-if="!employeeId" class="py-10 text-center text-sm text-gray-500">Select an employee to see their leave balances.</div>
        <div v-else-if="loading" class="py-10 text-center text-sm text-gray-500">Loading…</div>
        <div v-else-if="!rows.length" class="py-10 text-center text-sm text-gray-500">No active leave types. Add them in HR Settings → Leave Type.</div>
        <div v-else class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900 text-left text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-3 py-2 font-medium">Leave Type</th>
                        <th class="px-3 py-2 font-medium">Allocated</th>
                        <th class="px-3 py-2 font-medium text-right">Used</th>
                        <th class="px-3 py-2 font-medium text-right">Pending</th>
                        <th class="px-3 py-2 font-medium text-right">Remaining</th>
                        <th class="px-3 py-2 font-medium text-right">Available to request</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr v-for="row in rows" :key="row.leave_type_id">
                        <td class="px-3 py-2 font-medium">{{ row.leave_type }}</td>
                        <td class="px-3 py-2">
                            <span v-if="!row.tracked" class="text-gray-500">Unlimited</span>
                            <span v-else-if="!canManage" class="tabular-nums">{{ formatDays(row.allocated_days) }}</span>
                            <div v-else class="flex items-center gap-2">
                                <input v-model="drafts[row.leave_type_id]" type="number" min="0" max="366" step="0.5"
                                    :aria-label="`Allocated ${row.leave_type} days`"
                                    class="h-8 w-20 rounded-md border border-gray-300 dark:border-gray-700 bg-transparent px-2 text-sm tabular-nums focus:outline-none focus:border-indigo-500" />
                                <AppButton v-if="isChanged(row)" variant="primary" size="sm" :loading="savingId === row.leave_type_id" @click="saveAllocation(row)">Save</AppButton>
                            </div>
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ formatDays(row.used_days) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ formatDays(row.pending_days) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ row.tracked ? formatDays(row.remaining_days) : '—' }}</td>
                        <td class="px-3 py-2 text-right tabular-nums font-semibold"
                            :class="row.tracked && availableOf(row) <= 0 ? 'text-red-600' : ''">
                            {{ row.tracked ? formatDays(availableOf(row)) : 'Unlimited' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppCard>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'
import { currentFiscalYear, formatDays } from '@/views/hr/leaves/leaveFormat'

// With `employeeId` (the employee profile) the employee is fixed and the URL is left alone.
const props = defineProps({
    lookups: { type: Object, required: true },
    leaveTypes: { type: Array, required: true },
    employeeId: { type: Number, default: null },
})

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const canManage = computed(() => hasPermission(auth.user, 'manage leaves'))

const employeeId = ref(props.employeeId || route.query.employee_id || null)
const fiscalYearId = ref(props.employeeId ? null : (route.query.fiscal_year_id || null))
const rows = ref([])
const loading = ref(false)
const drafts = reactive({})
const savingId = ref(null)

const employeeOptions = computed(() => (props.lookups.employees || []).map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const fiscalYearOptions = computed(() => (props.lookups.fiscal_years || []).map(fy => ({ value: fy.id, label: fy.fiscal_year })))

const availableOf = (row) => Number(row.remaining_days) - Number(row.pending_days)
const isChanged = (row) => drafts[row.leave_type_id] !== '' && Number(drafts[row.leave_type_id]) !== Number(row.allocated_days)

async function load() {
    rows.value = []
    if (!employeeId.value || !fiscalYearId.value) return
    if (!props.employeeId) router.replace({ query: { tab: 'balances', employee_id: employeeId.value, fiscal_year_id: fiscalYearId.value } })
    loading.value = true
    try {
        const { data } = await api.get('/api/hr/leaves/balances', { params: { employee_id: employeeId.value, fiscal_year_id: fiscalYearId.value } })
        rows.value = data.balances
        for (const row of rows.value) drafts[row.leave_type_id] = row.tracked ? Number(row.allocated_days) : ''
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load balances')
    } finally {
        loading.value = false
    }
}

async function saveAllocation(row) {
    savingId.value = row.leave_type_id
    try {
        await api.put('/api/hr/leave-balances', {
            employee_id: employeeId.value,
            leave_type_id: row.leave_type_id,
            fiscal_year_id: fiscalYearId.value,
            allocated_days: drafts[row.leave_type_id],
        })
        toast.success(`${row.leave_type} allocation updated`)
        await load()
    } catch (e) {
        const errors = e.response?.data?.errors
        toast.error(errors ? Object.values(errors)[0][0] : (e.response?.data?.message || 'Failed to update allocation'))
    } finally {
        savingId.value = null
    }
}

// Default to the fiscal year containing today once the years are loaded.
watch(() => props.lookups.fiscal_years, (years) => {
    if (!fiscalYearId.value && years?.length) fiscalYearId.value = currentFiscalYear(years)?.id ?? null
}, { immediate: true })

watch([employeeId, fiscalYearId], load, { immediate: true })
</script>
