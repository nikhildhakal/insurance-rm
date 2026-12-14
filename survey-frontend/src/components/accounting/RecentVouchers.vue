<template>
    <AppCard title="Recent Vouchers" :subtitle="fiscalYearId ? `Last 10 vouchers · ${periodLabel}` : 'Last 10 vouchers'">
        <div class="min-h-[220px]">
            <AppTable :columns="columns" :rows="rows" :showSearch="false" :paginate="false"/>
        </div>
    </AppCard>
</template>

<script setup>
import { ref, watch } from 'vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import api from '@/lib/axios'

const columns = [
    { key: 'date', label: 'Date' },
    { key: 'voucher_no', label: 'Voucher No' },
    { key: 'type', label: 'Type' },
    { key: 'amount', label: 'Amount', align: 'right' },
]
const rows = ref([])

const props = defineProps({
    fiscalYearId: { type: String, default: '' },
    periodLabel: { type: String, default: '' },
})
const params = () => (props.fiscalYearId ? { fiscal_year_id: props.fiscalYearId } : {})

watch(() => props.fiscalYearId, async () => {
    const { data } = await api.get('/api/accounting/dashboard/recent-vouchers', { params: params() })
    rows.value = data
}, { immediate: true })
</script>