<template>
    <AppTable :columns="columns" :rows="rows" :paginate="false" :show-search="false" sort-direction="" :row-class="rowClass" scroll>
        <template #voucher_no="{ row }">
            <button v-if="row.entry_id" type="button"
                class="whitespace-nowrap text-indigo-600 hover:underline dark:text-indigo-400 cursor-pointer"
                @click="openVoucher(row)">{{ row.voucher_no }}</button>
        </template>
        <template #debit="{ row }">
            <span class="block text-right font-mono">{{ lineAmount(row, 'debit') }}</span>
        </template>
        <template #credit="{ row }">
            <span class="block text-right font-mono">{{ lineAmount(row, 'credit') }}</span>
        </template>
        <template v-for="key in ['particulars', 'description', 'narration']" :key="key" #[key]="{ value }">
            <div class="w-64 whitespace-normal">{{ value || '—' }}</div>
        </template>
        <template #balance="{ value }">
            <span class="block text-right font-mono whitespace-nowrap">{{ value }}</span>
        </template>
    </AppTable>
</template>

<script setup>
import { useRouter } from 'vue-router'
import AppTable from '@/components/ui/AppTable.vue'
import { lineAmount } from '@/lib/ledgerReport'
import { voucherFormPath } from '@/lib/voucherForms'

defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
})

const router = useRouter()
const rowClass = row => row.total ? 'font-semibold bg-gray-50 dark:bg-gray-800' : ''

function openVoucher(row) {
    router.push({ path: voucherFormPath(row.voucher_slug), query: { id: row.entry_id } })
}
</script>
