<script setup>
import { computed, watchEffect } from 'vue'
import { useInstallmentSchedule } from '@/composables/useInstallmentSchedule'

const props = defineProps({
  policy: { type: Object, required: true },
  config: { type: Object, required: true },
  fields: { type: Array, default: () => [] },
})

const fieldsRef = computed(() => props.fields)
const { rowCount, showExchangeRate, isPercentageType, ensureRows, updateCell } = useInstallmentSchedule(props.policy, props.config, fieldsRef)
const totalsRow = computed(() => ensureRows().totalsRow)

watchEffect(() => ensureRows())

function ordinal(i) {
  return ['1st', '2nd', '3rd'][i] || `${i + 1}th`
}
function money(v) {
  return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const th = 'border border-slate-200 dark:border-slate-700 px-3 py-2 text-center font-semibold bg-slate-50 dark:bg-slate-800 text-gray-900 dark:text-gray-100 whitespace-nowrap'
const td = 'border border-slate-200 dark:border-slate-700 px-3 py-2 text-gray-900 dark:text-gray-100'
const tdTotal = 'border border-slate-200 dark:border-slate-700 px-3 py-2 font-semibold bg-slate-50 dark:bg-slate-800 text-gray-900 dark:text-gray-100'
</script>

<template>
  <div v-if="rowCount > 0" class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700">
    <table class="w-full min-w-[760px] border-collapse text-sm bg-white dark:bg-gray-900">
      <thead>
        <tr>
          <th rowspan="2" :class="th">Installment number</th>
          <th v-if="isPercentageType" rowspan="2" :class="th">Installment %</th>
          <th rowspan="2" :class="th">Installment Amount</th>
          <th :colspan="showExchangeRate ? 4 : 3" :class="th">When issuing tax invoice</th>
        </tr>
        <tr>
          <th v-if="showExchangeRate" :class="th">Exchange rate of Invoice date</th>
          <th :class="th">Premium NPR</th>
          <th :class="th">Policy Stamp</th>
          <th :class="th">VAT 13%</th>
          <th :class="th">Total NPR</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, i) in policy.installment_rows" :key="i">
                   <td :class="[td, 'text-left']">{{ ordinal(i) }} Installment</td>
          <td v-if="isPercentageType" :class="[td, 'text-right']">
            <input
              type="number"
              class="w-full bg-transparent text-right text-sm outline-none text-gray-900 dark:text-gray-100"
              :value="row.percentage"
              @input="updateCell(i, 'percentage', $event.target.value)"
            />
          </td>
          <td :class="[td, 'text-right']">{{ money(row.installment_amount) }}</td>
          <td v-if="showExchangeRate" :class="[td, 'text-right']">
            <input
              type="number"
              class="w-full bg-transparent text-right text-sm outline-none text-gray-900 dark:text-gray-100"
              :value="row.exchange_rate"
              @input="updateCell(i, 'exchange_rate', $event.target.value)"
            />
          </td>
          <td :class="[td, 'text-right']">{{ money(row.premium_npr) }}</td>
          <td :class="[td, 'text-right']">
            <input
              type="number"
              class="w-full bg-transparent text-right text-sm outline-none text-gray-900 dark:text-gray-100"
              :value="row.policy_stamp"
              @input="updateCell(i, 'policy_stamp', $event.target.value)"
            />
          </td>
          <td :class="[td, 'text-right']">{{ money(row.vat) }}</td>
          <td :class="[td, 'text-right font-semibold']">{{ money(row.total_npr) }}</td>
        </tr>
        <tr>
                   <td :class="[tdTotal, 'text-left']">Total</td>
          <td v-if="isPercentageType" :class="[tdTotal, 'text-right']">{{ totalsRow.percentage }}</td>
          <td :class="[tdTotal, 'text-right']">{{ money(totalsRow.installment_amount) }}</td>
          <td v-if="showExchangeRate" :class="tdTotal"></td>
          <td :class="[tdTotal, 'text-right']">{{ money(totalsRow.premium_npr) }}</td>
          <td :class="[tdTotal, 'text-right']">{{ money(totalsRow.policy_stamp) }}</td>
          <td :class="[tdTotal, 'text-right']">{{ money(totalsRow.vat) }}</td>
          <td :class="[tdTotal, 'text-right']">{{ money(totalsRow.total_npr) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>