<template>
    <AppLayout>
        <AppCard title="Claim Status" subtitle="Claim registration to settlement tracking">
            <AppTable :columns="columns" :rows="rows" :loading="loading" :show-date-filter="false"
                :default-page-size="20" :scroll="false">
                <template #client_name="{ row }">
                    <button type="button"
                        class="text-left font-semibold text-indigo-600 dark:text-indigo-400 underline cursor-pointer"
                        @mouseenter="showClientDetails(row, $event)" @mouseleave="hideClientDetails">
                        {{ row.client_name }}
                    </button>
                </template>

                <template v-for="(step, index) in statusColumns" :key="step.key" #[step.key]="{ row }">
                    <div class="flex flex-col items-center justify-center gap-1">
                        <span v-if="stepState(row, index).type === 'done'"
                            class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-green-100 dark:bg-green-900/40"
                            :title="statusTitle(row, index)">
                            <Check class="w-3.5 h-3.5 text-green-600 dark:text-green-400" :stroke-width="2.5" />
                        </span>
                        <span v-else-if="stepState(row, index).type === 'ongoing'"
                            class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-medium text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300"
                            :title="statusTitle(row, index)">
                            Ongoing
                        </span>
                        <span v-if="index === 0 && stepState(row, index).type === 'done'"
                            class="whitespace-nowrap text-[11px] font-medium text-gray-500 dark:text-gray-400"
                            :title="statusTitle(row, index)">
                            {{ formatDate(statusDate(row, step)) }}
                        </span>
                        <span v-else-if="stepDuration(row, index)"
                            class="whitespace-nowrap text-[11px] font-medium text-gray-500 dark:text-gray-400"
                            :title="statusTitle(row, index)">
                            {{ stepDuration(row, index) }}
                        </span>
                        <span v-else-if="stepState(row, index).type === 'pending'"
                            class="text-gray-400 dark:text-gray-600 select-none">—</span>
                    </div>
                </template>
            </AppTable>
        </AppCard>

        <div v-if="visible"
            class="fixed z-[70] w-80 pointer-events-none rounded-2xl border border-gray-200 bg-white p-4 shadow-2xl dark:border-gray-800 dark:bg-gray-900"
            :style="popupStyle">
            <div class="space-y-3">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ client.client_name || 'Customer'
                        }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Policy details</p>
                </div>
                <div class="grid gap-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Policy No</span>
                        <span class="font-medium">{{ client.policy_no || '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Reg. Date</span>
                        <span class="font-medium">{{ formatDate(client.reg_date) }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Phone</span>
                        <span class="font-medium">{{ client.phone || '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Damage</span>
                        <span class="font-medium">{{ client.damage || '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Surveyor</span>
                        <span class="font-medium">{{ client.surveyor || '—' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { onMounted, ref, computed } from 'vue'
import { useReloadOnReturn } from '@/composables/useReloadOnReturn'
import api from '@/lib/axios'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import { useClientDetailsPopup } from '@/services/showClientDetails'
import { Check } from 'lucide-vue-next'

const rows = ref([])
const loading = ref(true)
const statusColumns = computed(() => {
    const first = rows.value[0]?.claim_status_detail || {}
    return Object.keys(first)
        .filter(key => {
            // Exclude approve_remark and any other fields ending with '_at'
            if (key === 'approve_remark') return false
            if (key.endsWith('_at')) return false
            return true
        })
        .filter(key => typeof first[key] === 'boolean')
        .map(key => ({
            key,
            label: key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()),
        }))
})

const columns = computed(() => [
    { key: 'client_name', label: 'Customer Name', width: '180px' },
    ...statusColumns.value.map(step => ({
        key: step.key,
        label: step.label,
        sortable: false,
        width: '150px',
        headerClass: 'whitespace-normal leading-tight',
        cellAlign: 'center',
        headerAlign: 'center',
    })),
])

const { visible, client, style, showClientDetails, hideClientDetails } = useClientDetailsPopup()
const formatDate = v => v ? formatAdDate(v).replace(/\//g, '-') : '—'

// Popup dimensions (w-80 = 320px, estimated height ~220px)
const POPUP_WIDTH = 320
const POPUP_HEIGHT = 224
const OFFSET = 12

const popupStyle = computed(() => {
    if (!style.value) return {}

    // Parse the raw top/left from the existing style string or object
    let rawTop, rawLeft
    if (typeof style.value === 'string') {
        const topMatch = style.value.match(/top:\s*([\d.]+)px/)
        const leftMatch = style.value.match(/left:\s*([\d.]+)px/)
        rawTop = topMatch ? parseFloat(topMatch[1]) : 0
        rawLeft = leftMatch ? parseFloat(leftMatch[1]) : 0
    } else {
        rawTop = parseFloat(style.value.top) || 0
        rawLeft = parseFloat(style.value.left) || 0
    }

    const vw = window.innerWidth
    const vh = window.innerHeight

    // Flip vertically if popup would overflow bottom
    let top = rawTop
    if (rawTop + POPUP_HEIGHT > vh - OFFSET) {
        top = rawTop - POPUP_HEIGHT - OFFSET
    }
    // Clamp top so it never goes above viewport
    if (top < OFFSET) top = OFFSET

    // Flip horizontally if popup would overflow right
    let left = rawLeft
    if (rawLeft + POPUP_WIDTH > vw - OFFSET) {
        left = vw - POPUP_WIDTH - OFFSET
    }
    // Clamp left so it never goes off-screen left
    if (left < OFFSET) left = OFFSET

    return { top: `${top}px`, left: `${left}px` }
})

const stepState = (row, index) => {
    const status = row?.claim_status_detail || {}
    const step = statusColumns.value[index]
    if (!step) return { type: 'pending' }

    // A step cannot be active or complete while an earlier step is incomplete.
    // This also protects the UI from inconsistent historical status data.
    const allPreviousDone = statusColumns.value.slice(0, index).every(s => {
        const val = status[s.key]
        return val === 1 || val === true
    })

    if (!allPreviousDone) return { type: 'pending' }

    const isComplete = status[step.key] === 1 || status[step.key] === true
    if (isComplete) return { type: 'done' }

    // The first incomplete step is the only step that can be ongoing.
    return { type: 'ongoing' }
}

const parseDate = value => {
    if (!value) return null
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? null : date
}

const statusDate = (row, step) => parseDate(row?.claim_status_detail?.[`${step.key}_at`])

const previousStatusDate = (row, index) => {
    for (let i = index - 1; i >= 0; i--) {
        const date = statusDate(row, statusColumns.value[i])
        if (date) return date
    }

    // For first step, try claim_created_at first, then reg_date, then claim.created_at
    const createdAt = parseDate(row?.claim_created_at)
    if (createdAt) return createdAt
    
    const regDate = parseDate(row?.reg_date)
    if (regDate) return regDate

    // Fallback to parsing the claim's created_at if available in the data
    const nestedCreatedAt = parseDate(row?.claim?.created_at)
    if (nestedCreatedAt) return nestedCreatedAt
    return null
}

const formatDuration = (start, end) => {
    if (!start || !end || end < start) return ''

    const totalMinutes = Math.floor((end - start) / (1000 * 60))
    const days = Math.floor(totalMinutes / (24 * 60))
    const hours = Math.floor((totalMinutes % (24 * 60)) / 60)
    const minutes = totalMinutes % 60

    if (days > 0) return `${days}d ${hours}h ${minutes}m`
    if (hours > 0) return `${hours}h ${minutes}m`
    return `${minutes}m`
}

const stepDuration = (row, index) => {
    // Skip duration for first column (claim registration)
    if (index === 0) return ''

    const state = stepState(row, index)
    if (state.type === 'pending') return ''

    const step = statusColumns.value[index]
    // Use previous step's date as start point for cumulative time calculation
    const start = previousStatusDate(row, index)
    
    if (!start) return ''

    // Calculate end time based on step state
    if (state.type === 'done') {
        const end = statusDate(row, step)
        if (!end) return ''
        // For completed steps show static duration between previous and this step
        return formatDuration(start, end)
    }

    // Ongoing step: show duration from previous step to now
    return formatDuration(start, new Date())
}

const statusTitle = (row, index) => {
    const state = stepState(row, index)
    const duration = stepDuration(row, index)

    if (!duration) return state.type === 'done' ? 'Completed' : 'Ongoing'
    return `${state.type === 'done' ? 'Completed in' : 'Ongoing for'} ${duration}`
}

const loadRows = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/claim-status-new')
        rows.value = (Array.isArray(data) ? data : []).filter(row => (row.client_name || '').trim())
    } finally {
        loading.value = false
    }
}

useReloadOnReturn(() => loadRows())
onMounted(loadRows)
</script>
