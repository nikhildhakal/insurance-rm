<script setup>
import { computed, ref, watch } from 'vue'
import { useFormulaRowErrors } from '@/composables/useFormulaRowErrors'
import { useCalculationSheet } from '@/composables/useCalculationSheet'

const props = defineProps({
    rows: { type: Array, default: () => [] },
    rateRows: { type: Array, default: () => [] },
    policy: { type: Object, default: null },
    linkedFieldOptions: { type: Array, default: () => [] },
    linkedFieldSortOptions: { type: Array, default: () => [] },
    formulaFieldOptions: { type: Array, default: () => [] },
    formulaOptions: { type: Array, default: () => [] },
    departmentSettingValues: { type: Object, default: () => ({}) },
    marineGoodsOptions: { type: Array, default: () => [] },
    // Class fields that must be filled before a premium that uses them is calculated.
    classFields: { type: Array, default: () => [] }
})
const emit = defineEmits(['schedule-rows', 'calculation-rows', 'goto-field'])
let loggedMotorPrivateVehicleRateIssue = false

const {
    money,
    calculatedGroups,
    calculationGroups,
    showIfHiddenRows,
    displayNo,
    calculationRateText,
    calculationDescription,
    calculationRate,
    calculationAmount,
    missingClassFields,
    scheduleRows,
    normalizeFormulaReferences,
} = useCalculationSheet(props)
const tableRoot = ref(null)
const missingByRow = computed(() => new Map(
    calculationGroups.value
        .flatMap(group => group.fields)
        .map(row => [row.field_key, missingClassFields(row)])
        .filter(([, fields]) => fields.length),
))
const { rowErrors, flashing } = useFormulaRowErrors(props, tableRoot, {
    calculationGroups,
    displayNo,
    normalizeFormulaReferences,
})
watch(scheduleRows, rows => emit('schedule-rows', rows), { immediate: true, deep: true })

const parseRateText = (text) => {
    const num = parseFloat(String(text || '').replace(/[^0-9.-]/g, ''))
    return Number.isFinite(num) ? num : 0
}
const periodLabel = computed(() => ({ annual: 'Annual', pro_rata: 'Pro-rata', short_period: 'Short period' }[props.policy?.calculation_type] || 'Annual'))
const isSubtractedRow = (row) => {
    const sortOrder = Number(row?.sort_order)
    if (!Number.isFinite(sortOrder)) return false
    return props.rows.some((source) =>
        new RegExp(`-\\s*\\$${sortOrder}(?:\\.|\\b)`).test(
            String(source.custom_formula_expression || ''),
        ),
    )
}
const displayMoney = (value, row) => {
    const number = Number(String(value ?? '').replace(/,/g, ''))
    const deduction = number < 0 || (number > 0 && isSubtractedRow(row))
    const amount = deduction ? `(${money(Math.abs(number))})` : money(value)
    return amount
}
// A row quoting several percentages has no single rate to show.
const hasSeveralPercents = (row) =>
    (calculationDescription(row).match(/\p{Nd}\s*(?:%|प्रतिशत)/gu)?.length || 0) > 1
const displayRateText = (value) => {
    const text = String(value ?? '')
    return text.trimStart().startsWith('-') ? `(${text.trimStart().slice(1)})` : text
}
const calculatedRows = groups => {
    const updated = groups.map(group => ({
        ...group,
        fields: group.fields.map(row => {
            const manual = props.policy?.calculation_mode === 'manual'
            const premium_amount = calculationAmount(row)
            const rate = manual && row.rate_edited
                ? Number(row.rate || 0)
                : row.rate_formula_type !== 'custom_formula'
                ? calculationRate(row)
                : parseRateText(calculationRateText(row))

            if (
                !loggedMotorPrivateVehicleRateIssue &&
                /बांकी घोषित मूल्यको|बाँकी घोषित मूल्यको/u.test(String(row.risk_description || '')) &&
                Math.abs(Number(rate)) > 1000
            ) {
                loggedMotorPrivateVehicleRateIssue = true
                console.warn('[Motor private vehicle rate issue]', {
                    policy: {
                        id: props.policy?.id,
                        document_no: props.policy?.document_no,
                        department_id: props.policy?.department_id,
                        product_id: props.policy?.product_id,
                        product_name: props.policy?.product_name,
                        product_name_np: props.policy?.product_name_np,
                    },
                    row: { ...row },
                    calculated_rate: rate,
                    displayed_rate: calculationRateText(row),
                    calculated_amount: premium_amount,
                    formula_options: props.formulaOptions,
                })
            }

            return {
                ...row,
                showif_hidden: false,
                risk_description_resolved: calculationDescription(row),
                premium_amount,
                rate,
                ...(manual
                    ? { amount_edited: !!row.amount_edited, rate_edited: !!row.rate_edited }
                    : {}),
            }
        }),
    }))
    return [
        ...updated.flatMap(group => group.fields.map(row => ({ ...row }))),
        ...showIfHiddenRows.value.map(row => ({ ...row, premium_amount: 0, showif_hidden: true })),
    ]
}

// Manual mode follows the formulas until the user types over a rate or amount.
const manualRate = (row) =>
    row.rate_edited ? row.rate : parseRateText(calculationRateText(row))
const manualAmount = (row) => Number(Number(calculationAmount(row) || 0).toFixed(2))
function editManual(row, key, flag, value) {
    // An emptied box goes back to the formula.
    row[flag] = value !== ''
    if (value !== '') row[key] = Number(value)
}

const isManual = computed(() => props.policy?.calculation_mode === 'manual')

// Shown each time manual mode is entered, until closed.
const manualHintOpen = ref(true)
watch(() => props.policy?.calculation_mode, () => { manualHintOpen.value = true })

const emitCalculatedRows = groups => emit('calculation-rows', calculatedRows(groups))

defineExpose({
    calculatedRows: () => calculatedRows(calculationGroups.value),
})

// Exclude calculated outputs written by the parent so this watcher cannot observe and re-emit its own result.
// Without this, production loops forever (Vue stops recursive watchers only in dev).
// Typed (manual) values are inputs, so they stay in the signature.
const withoutOutputs = source => {
    const row = { ...source }
    delete row.risk_description_resolved
    if (!row.rate_edited) delete row.rate
    if (!row.amount_edited) delete row.premium_amount
    return row
}

const calculationInputSignature = () => {
    const generatedKeys = new Set((props.rows || []).map(row => row.field_key).filter(Boolean))
    const rows = (props.rows || []).map(withoutOutputs)
    const rateRows = (props.rateRows || []).map(withoutOutputs)
    const policy = Object.fromEntries(
        Object.entries(props.policy || {}).filter(([key]) => !generatedKeys.has(key)),
    )
    return JSON.stringify({
        rows,
        rateRows,
        policy,
        formulaOptions: props.formulaOptions,
        formulaFieldOptions: props.formulaFieldOptions,
        classFields: props.classFields,
        departmentSettingValues: props.departmentSettingValues,
        linkedFieldOptions: props.linkedFieldOptions,
        marineGoodsOptions: props.marineGoodsOptions,
    })
}

watch(calculationInputSignature, () => emitCalculatedRows(calculationGroups.value), { immediate: true })

</script>

<template>
    <div ref="tableRoot">
    <div v-if="policy?.calculation_mode === 'manual' && manualHintOpen" role="status"
        class="fixed bottom-4 left-1/2 z-50 flex w-[min(92vw,36rem)] -translate-x-1/2 items-start gap-3 rounded-lg border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-900 shadow-lg print:hidden dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100">
        <span aria-hidden="true" class="font-bold">ⓘ</span>
        <p class="flex-1">
            <strong>Manual calculation:</strong> type a rate or amount, then press <kbd class="rounded border px-1 font-semibold">Enter</kbd> to update the formula-based results. Clear a field to restore its formula value. <span class="rounded border border-amber-500 bg-amber-50 px-1 text-amber-900 dark:bg-amber-950/30 dark:text-amber-200">Yellow</span> fields are manually edited.
        </p>
        <button type="button" aria-label="Close" class="cursor-pointer text-lg leading-none" @click="manualHintOpen = false">×</button>
    </div>
    <div v-if="rows.some(row => row.particular)" class="overflow-x-auto">
        <table class="calc-sheet-table w-full min-w-[760px] border-collapse bg-white text-sm dark:bg-gray-900">
            <thead class="bg-sky-50/60 text-gray-700 dark:bg-gray-800/60 dark:text-gray-200">
                <tr><th colspan="4" class="sheet-head calc-dark-border text-left">Comprehensive</th><th colspan="4" class="sheet-head calc-dark-border text-left">Third Party Only</th></tr>
                <tr class="text-xs uppercase">
                    <th class="sheet-head calc-dark-border">Particular</th><th class="sheet-head calc-dark-border">Value</th><th class="sheet-head calc-dark-border text-right">Rate</th><th class="sheet-head calc-dark-border">Amount</th>
                    <th class="sheet-head calc-dark-border">Particular</th><th class="sheet-head calc-dark-border">Value</th><th class="sheet-head calc-dark-border text-right">Rate</th><th class="sheet-head calc-dark-border">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="index in Math.max(calculatedGroups.comprehensive.length, calculatedGroups.third_party.length)" :key="index">
                    <td class="cell calc-dark-border">{{ calculatedGroups.comprehensive[index - 1]?.particular || '' }}</td>
                    <td class="cell calc-dark-border">{{ calculatedGroups.comprehensive[index - 1]?.value || '' }}</td>
                    <td class="cell calc-dark-border text-right">{{ displayMoney(calculatedGroups.comprehensive[index - 1]?.rate || 0) }}</td>
                    <td class="cell calc-dark-border">{{ displayMoney(calculatedGroups.comprehensive[index - 1]?.premium_amount || 0, calculatedGroups.comprehensive[index - 1]) }}</td>
                    <td class="cell calc-dark-border">{{ calculatedGroups.third_party[index - 1]?.particular || '' }}</td>
                    <td class="cell calc-dark-border">{{ calculatedGroups.third_party[index - 1]?.value || '' }}</td>
                    <td class="cell calc-dark-border text-right">{{ displayMoney(calculatedGroups.third_party[index - 1]?.rate || 0) }}</td>
                    <td class="cell calc-dark-border">{{ displayMoney(calculatedGroups.third_party[index - 1]?.premium_amount || 0, calculatedGroups.third_party[index - 1]) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-else :class="{ 'overflow-x-auto': isManual }">
        <table :class="{ 'manual-table min-w-[560px]': isManual }" class="calc-sheet-table w-full table-fixed border-collapse bg-white text-sm dark:bg-gray-900">
            <colgroup>
                <col style="width: 3.5rem;" />
                <col :style="{ width: isManual ? 'auto' : '31%' }" />
                <col :style="{ width: isManual ? '9.5rem' : '24%' }" />
                <col :style="{ width: isManual ? '11.5rem' : '30%' }" />
                <col style="width: 4.5rem;" />
            </colgroup>
            <thead class="bg-sky-50/60 text-gray-700 dark:bg-gray-800/60 dark:text-gray-200">
                <tr>
                    <th class="sheet-head calc-dark-border">Sno.</th>
                    <th class="sheet-head calc-dark-border text-left">Risk Description</th>
                    <th class="sheet-head calc-dark-border text-right">Premium Rate</th>
                    <th class="sheet-head calc-dark-border text-right">Premium Amount ({{ periodLabel }})</th>
                    <th class="sheet-head calc-dark-border text-center">Suffix</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="group in calculationGroups" :key="group.key">
                    <tr class="bg-sky-100 font-bold text-sky-900 dark:bg-sky-950/50 dark:text-sky-100">
                        <td colspan="5" class="cell calc-dark-border">
                            <span class="inline-flex items-center gap-1">
                              <span v-if="group.suffix">{{ group.suffix }}</span>
                                <span>{{ group.label }}</span>
                            </span>
                        </td>
                    </tr>
                    <tr v-for="row in group.fields" :key="row.field_key" :data-row-key="row.field_key"
                        class="transition-colors duration-1000"
                        :class="{ 'bg-red-50 dark:bg-red-950/40': flashing && rowErrors.has(row.field_key) }">
                    <td class="cell text-center">{{ displayNo(row) }}</td>
                        <td class="cell break-words">
                            {{ calculationDescription(row) }}
                        </td>
                        <td class="cell break-words text-right">
                            <input v-if="isManual" :value="manualRate(row)" @change="editManual(row, 'rate', 'rate_edited', $event.target.value)" @keydown.enter.prevent="$event.target.blur()" @wheel="$event.target.blur()" @focus="$event.target.select()" type="number" step="any" inputmode="decimal" aria-label="Premium rate" class="manual-input" :class="{ 'is-edited': row.rate_edited }" />
                            <span v-else-if="!missingByRow.has(row.field_key) && !hasSeveralPercents(row)">{{ displayRateText(calculationRateText(row)) }}</span>
                        </td>
                        <td class="cell text-right">
                            <input v-if="isManual" :value="manualAmount(row)" @change="editManual(row, 'premium_amount', 'amount_edited', $event.target.value)" @keydown.enter.prevent="$event.target.blur()" @wheel="$event.target.blur()" @focus="$event.target.select()" type="number" step="any" inputmode="decimal" aria-label="Premium amount" class="manual-input" :class="{ 'is-edited': row.amount_edited }" />
                            <div v-else-if="missingByRow.has(row.field_key)" role="status" class="text-xs text-amber-700 dark:text-amber-300">
                                <span class="font-semibold">Class field not filled: </span>
                                <template v-for="(field, index) in missingByRow.get(row.field_key)" :key="field.key">
                                    <span v-if="index">, </span>
                                    <button v-if="field.linkable" type="button" class="cursor-pointer font-medium text-indigo-600 underline dark:text-indigo-400" @click="emit('goto-field', field.key)">{{ field.label }}</button>
                                    <span v-else>{{ field.label }}</span>
                                </template>
                            </div>
                            <span v-else>{{ displayMoney(calculationAmount(row), row) }}</span>
                        </td>
                        <td class="cell text-center">
                            {{ row.suffix || '' }}
                            <span v-if="rowErrors.has(row.field_key)" class="group/error relative inline-block print:hidden">
                                <button type="button" :aria-label="rowErrors.get(row.field_key).join(' ')" class="cursor-help px-1 text-xs font-bold text-red-600 dark:text-red-400">✕</button>
                                <span role="tooltip" class="pointer-events-none absolute right-full top-1/2 z-20 mr-1 hidden w-64 -translate-y-1/2 rounded border border-red-300 bg-white px-2 py-1 text-left text-xs font-medium text-red-700 shadow-lg group-focus-within/error:block group-hover/error:block dark:border-red-800 dark:bg-gray-900 dark:text-red-300">
                                    <span v-for="message in rowErrors.get(row.field_key)" :key="message" class="block">{{ message }}</span>
                                </span>
                            </span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    </div>
</template>

<style scoped>
@reference "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

.manual-table .cell {
    @apply px-3 py-1 align-middle text-[13px];
}
.manual-input {
    @apply h-7 w-full rounded-md border border-gray-300 bg-white px-2 text-right text-[13px] tabular-nums text-gray-900 transition-colors hover:border-gray-400 focus:border-indigo-600 focus:bg-indigo-50/70 focus:ring-1 focus:ring-indigo-600/40 focus:outline-none dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:focus:border-indigo-400 dark:focus:bg-indigo-950/40;
    appearance: textfield;
}
.manual-input.is-edited {
    @apply border-amber-500 bg-amber-50 dark:border-amber-500/70 dark:bg-amber-950/30;
}
.manual-input::-webkit-inner-spin-button,
.manual-input::-webkit-outer-spin-button {
    appearance: none;
}
.cell {
    border: 1px solid rgb(226 232 240);
    padding: 0.5rem 0.75rem;
    min-height: 36px;
}
.sheet-head {
    border: 1px solid rgb(203 213 225);
    padding: 0.5rem 0.75rem;
}
:global(.dark) .cell {
    border-color: rgb(15 23 42);
}
:global(.dark) .sheet-head {
    border-color: rgb(15 23 42);
}
html.dark .calc-sheet-table .cell,
body.dark .calc-sheet-table .cell,
.dark .calc-sheet-table .cell,
html.dark .calc-sheet-table .sheet-head,
body.dark .calc-sheet-table .sheet-head,
.dark .calc-sheet-table .sheet-head {
    border-color: rgba(51, 65, 85, 0.35) !important;
}
</style>
