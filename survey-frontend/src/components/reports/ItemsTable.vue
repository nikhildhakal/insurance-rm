<template>
    <table class="report-table">
        <colgroup>
            <!-- <col style="width: 40px" />
            <col style="width: 90px" />
            <col style="width: 100px" />
            <col style="width: 50px" />
            <col style="width: 80px" />
            <col style="width: 90px" />
            <col style="width: 100px" />
            <col style="width: 80px" />
            <col style="width: 60px" />
            <col v-if="showMarketAverage" style="width: 90px" /> -->
            <!-- added to increase width of the table in downloaded pdf report -->
            <col v-for="(width, index) in columnWidths" :key="index" :style="{ width }" />
        </colgroup>

        <thead>
            <tr>
                <th rowspan="2">S.N</th>
                <th rowspan="2">Bill No. / S. No.</th>
                <th rowspan="2">Description</th>
                <th colspan="3" class="text-center">Quoted Amount</th>
                <th rowspan="2">Assessed Amount</th>
                <th rowspan="2">Remarks</th>
                <th v-if="showMarketAverage" rowspan="2">Market Average</th>
            </tr>
            <tr>
                <th>Qty</th>
                <th>Rate</th>
                <th>Total Amount</th>
            </tr>
        </thead>

        <tbody>
            <!-- Data rows -->
            <tr v-for="(row, index) in rows" :key="row.id || index" :class="row.class" :style="row.style">
                <td>{{ index + 1 }}</td>
                <td>{{ row.bill_no }}</td>
                <td>{{ row.item_name }}</td>
                <td>{{ row.quantity }}</td>
                <td>{{ row.rate }}</td>
                <td>{{ row.total_amount }}</td>
                <td>{{ row.assessed_amount }}</td>
                <td>{{ row.remarks }}</td>
                <td v-if="showMarketAverage">{{ row.market_average || '' }}</td>
            </tr>

            <!-- Sub-Total -->
            <tr class="summary-row">
                <td colspan="5"><strong>Sub-Total</strong></td>
                <td>{{ formatAmount(totals.subTotalQuoted) }}</td>
                <td class="font-semibold">{{ formatAmount(totals.subTotalAssessed) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>

            <!-- Depreciation -->
            <tr class="summary-row">
                <td colspan="5"><strong>Depreciation ({{ depreciationLabel }})</strong></td>
                <td />
                <td class="font-semibold">{{ formatAmount(totals.totalDepreciation) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>

            <!-- Sub-Total after depreciation -->
            <tr class="summary-row">
                <td colspan="5"><strong>Sub-Total</strong></td>
                <td>{{ formatAmount(totals.subTotalQuoted) }}</td>
                <td class="font-semibold">{{ formatAmount(totals.subTotalAfterDepreciation) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>

            <!-- Salvage -->
            <tr v-if="hasSalvage" class="summary-row">
                <td colspan="5"><strong>Salvage ({{ totals.salvagePercentage }}%)</strong></td>
                <td />
                <td class="font-semibold">{{ formatAmount(totals.totalSalvage) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>

            <!-- VAT -->
            <tr class="summary-row">
                <td colspan="5"><strong>{{ taxLabel }}</strong></td>
                <td>{{ formatAmount(totals.totalTax) }}</td>
                <td class="font-semibold">{{ formatAmount(totals.assessedTax) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>

            <!-- Total A -->
            <tr class="summary-row total-row">
                <td colspan="5"><strong>Total- {{ totalLabel }}</strong></td>
                <td>{{ formatAmount(totals.grandTotalQuoted) }}</td>
                <td class="font-semibold">{{ formatAmount(totals.grandTotalAssessed) }}</td>
                <td />
                <td v-if="showMarketAverage" />
            </tr>
        </tbody>
    </table>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    rows: {
        type: Array,
        required: true
    },
    hasSalvage: {
        type: Boolean,
        default: false
    },
    totalLabel: {
        type: String,
        default: 'A'
    },
    showMarketAverage: {
        type: Boolean,
        default: false
    }
})

const columnWidths = computed(() => props.showMarketAverage
    ? ['5%', '12%', '16%', '6%', '10%', '12%', '13%', '13%', '13%']
    : ['6%', '14%', '22%', '7%', '12%', '14%', '14%', '11%']
)

// Derive depreciation label from rows (e.g. "50%" if all rows share same percentage)
const depreciationLabel = computed(() => {
    //Uncaught (in promise) TypeError: Cannot read properties of undefined (reading 'map')
    const percentages = [...new Set(props.rows?.map(r => r.depreciation_percentage).filter(Boolean))]
    return percentages.length === 1 ? `${percentages[0]}%` : 'Depreciation'
})

// Derive tax label from rows (e.g. "VAT (13%)")
const taxLabel = computed(() => {
    const types = [...new Set(props.rows?.map(r => r.tax_type).filter(Boolean))]
    const type = types[0] ?? 'VAT'
    return type
})

const totals = computed(() => {
    const sum = (key) => props.rows && props.rows.length > 0 ? props.rows.reduce((acc, r) => acc + (parseFloat(r[key]) || 0), 0) : 0

    const subTotalQuoted = sum('total_amount')
    const subTotalAssessed = sum('assessed_amount')
    const totalDepreciation = sum('depreciation_amount')
    const totalTax = sum('tax_amount')
    let totalSalvage = 0
    if (props.hasSalvage) {
        totalSalvage = sum('salvage_amount')
    }

    const subTotalAfterDepreciation = subTotalAssessed - (totalDepreciation + totalSalvage)
    const assessedTax = subTotalAfterDepreciation * (totalTax / subTotalAssessed || 0)
    const grandTotalQuoted = subTotalQuoted + totalTax
    const grandTotalAssessed = subTotalAfterDepreciation + assessedTax

    return {
        subTotalQuoted,
        subTotalAssessed,
        totalDepreciation,
        totalTax,
        totalSalvage,
        subTotalAfterDepreciation,
        assessedTax,
        grandTotalQuoted,
        grandTotalAssessed,
        salvagePercentage: props.rows && props.rows.length > 0 ? props.rows[0].salvage_percentage : 0
    }
})

const formatAmount = (value) => {
    if (value === null || value === undefined || isNaN(value)) return '-'
    return parseFloat(value).toFixed(2)
}
</script>

<style scoped>
@reference "tailwindcss";

.report-table {
    @apply border-collapse text-xs w-full;
    table-layout: fixed;
}

.report-table th,
.report-table td {
    @apply border border-gray-300 text-left align-top overflow-hidden;
    padding: 2px 4px;
    word-break: break-word;
}

.report-table thead th {
    @apply bg-gray-50;
}

.report-table tbody tr:nth-child(even) {
    @apply bg-gray-50;
}

.report-table .first-col {
    @apply whitespace-nowrap;
}

.report-table .text-center {
    @apply text-center;
}

.report-table .summary-row td:first-child {
    text-align: right;
}
</style>
