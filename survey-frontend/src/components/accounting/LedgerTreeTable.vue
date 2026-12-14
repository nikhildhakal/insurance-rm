<template>
    <AppTable :columns="pinnedColumns" :rows="rows" :loading="loading" :paginate="false" :show-search="false" sort-direction=""
        :row-class="rowClass">
        <template #label="{ row }">
            <div class="flex items-center gap-1" :style="{ paddingLeft: `${row.level * 18}px` }">
                <button v-if="row.expandable" type="button" class="cursor-pointer"
                    :aria-label="`${row.expanded ? 'Collapse' : 'Expand'} ${row.label}`" :aria-expanded="row.expanded"
                    @click="emit('toggle', row.id)">
                    <component :is="row.expanded ? ChevronDown : ChevronRight" class="w-3.5 h-3.5" />
                </button>
                <button v-if="row.chart_of_account_id && canOpenLedger" type="button"
                    class="pl-4 text-left text-indigo-600 hover:underline dark:text-indigo-400 cursor-pointer"
                    @click="emit('open', row)">{{ row.label }}</button>
                <span v-else>{{ row.label }}</span>
            </div>
        </template>
        <template v-for="column in columns.slice(1)" :key="column.key" #[column.key]="{ value }">
            <span class="block text-right font-mono">{{ money(value) }}</span>
        </template>
    </AppTable>
</template>

<script setup>
import { computed } from 'vue'
import { ChevronDown, ChevronRight } from 'lucide-vue-next'
import AppTable from '@/components/ui/AppTable.vue'
import { money } from '@/lib/ledgerReport'

const props = defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    loading: { type: Boolean, default: false },
    canOpenLedger: { type: Boolean, default: true },
})
// Account names stay in view while the amounts are swiped across on narrow screens.
const pinnedColumns = computed(() => props.columns.map((column, index) => index ? column : { ...column, pinned: true }))
const emit = defineEmits(['toggle', 'open'])

const rowClass = row => row.total ? 'font-semibold bg-gray-50 dark:bg-gray-800' : ''
</script>
