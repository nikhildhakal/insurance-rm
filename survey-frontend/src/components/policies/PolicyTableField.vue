<script setup>
import { computed, onMounted, watch } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'

const props = defineProps({
    field: { type: Object, required: true },
    record: { type: Object, required: true },
    isMarineInsuranceClass: { type: Boolean, default: false },
    isPropertyInsuranceProduct: { type: Boolean, default: false },
    showHeading: { type: Boolean, default: true },
    rowsTotal: { type: [Number, String], default: 0 },
    tableFieldRowValue: { type: Function, required: true },
    updateTableFieldRowValue: { type: Function, required: true },
    tableFieldRowExtraValue: { type: Function, required: true },
    updateTableFieldRowExtraValue: { type: Function, required: true },
    tableColumnOptionsFor: { type: Function, required: true },
    tableHasMarineMiddleColumn: { type: Function, required: true },
    ensureRows: { type: Function, required: true },
    addRow: { type: Function, required: true },
    removeRow: { type: Function, required: true },
    sumInsuredColumnFor: { type: Function, required: true },
})

const firstColumn = computed(() => (props.field.columns || [])[0] || null)
const autoRowsFromFirstColumn = computed(() => props.isPropertyInsuranceProduct && firstColumn.value?.control === 'select')
const firstColumnOptions = computed(() => autoRowsFromFirstColumn.value ? props.tableColumnOptionsFor(firstColumn.value) : [])
const firstColumnOptionsKey = computed(() => firstColumnOptions.value.map(o => o.value).join('|'))
function firstColumnDisplayLabel(rowIndex) {
    const value = props.tableFieldRowValue(props.record, props.field, firstColumn.value, rowIndex)
    const match = firstColumnOptions.value.find(o => String(o.value) === String(value))
    return match?.label ?? firstColumnOptions.value[rowIndex]?.label ?? ''
}
function syncAutoRows() {
    if (!autoRowsFromFirstColumn.value) return
    const column = firstColumn.value
    const options = firstColumnOptions.value
    if (!options.length) return
    let rows = props.ensureRows(props.record, props.field)
    while (rows.length < options.length) { props.addRow(props.record, props.field); rows = props.ensureRows(props.record, props.field) }
    while (rows.length > options.length) { props.removeRow(props.record, props.field, rows.length - 1); rows = props.ensureRows(props.record, props.field) }
    options.forEach((option, index) => {
        const currentValue = props.tableFieldRowValue(props.record, props.field, column, index)
        if (String(currentValue ?? '') !== String(option.value ?? '')) {
            props.updateTableFieldRowValue(props.record, props.field, column, option.value, index)
        }
    })
}
onMounted(syncAutoRows)
watch(() => [autoRowsFromFirstColumn.value, firstColumnOptionsKey.value], syncAutoRows)

onMounted(() => {
    try {
        props.ensureRows(props.record, props.field)
    } catch (e) {
        console.log('[PolicyTableField] mounted error', e)
    }
})
</script>

<template>
    <div>
        <div v-if="showHeading" class="mb-2">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ field.label }}</p>
        </div>
        <div v-if="(field.columns || []).length" class="overflow-x-auto rounded-xl border border-gray-200 bg-white/80 dark:border-gray-700 dark:bg-gray-900/40">
            <table class="min-w-full border-collapse text-left text-sm">
                <thead>
                    <tr>
                        <th v-for="column in field.columns || []" :key="`${column.ui_key}-th`" class="border border-gray-200 bg-gray-100 px-3 py-2 font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            {{ column.label || column.value || 'Column' }}
                        </th>
                        <th v-if="!isPropertyInsuranceProduct" class="border border-gray-200 bg-gray-100 px-3 py-2 text-center font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, rowIndex) in ensureRows(record, field)" :key="rowIndex">
                        <td v-for="column in field.columns || []" :key="`${column.ui_key}-td-${rowIndex}`" class="border border-gray-200 px-2 py-2 align-top text-gray-600 dark:border-gray-700 dark:text-gray-300">
                            <AppInput v-if="autoRowsFromFirstColumn && field.columns.indexOf(column) === 0" :model-value="firstColumnDisplayLabel(rowIndex)" readonly />
                            <AddressFields v-else-if="column.control === 'address'" :model-value="tableFieldRowValue(record, field, column, rowIndex) || { province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '', house_no: '' }" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <PolicyRiskRateFields v-else-if="column.control === 'property_rates'" :model-value="tableFieldRowValue(record, field, column, rowIndex) || { risk_nature_id: '', property_rate_id: '' }" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <PolicyAgeInput v-else-if="column.control === 'age'" :model-value="tableFieldRowValue(record, field, column, rowIndex)" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <AppInput v-else-if="column.control === 'input' && column.type === 'number' && String(column.defaultValue || '').includes('@')" :model-value="tableFieldRowValue(record, field, column, rowIndex)" :formula="true" :nepali-number="!/phone|contact|mobile|telephone/i.test(`${column.value || ''} ${column.label || ''}`)" />
                            <AppSelect v-else-if="['select', 'radio'].includes(column.control)" :model-value="tableFieldRowValue(record, field, column, rowIndex)" :options="tableColumnOptionsFor(column)" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <AppInput v-else-if="column.control === 'date'" :model-value="tableFieldRowValue(record, field, column, rowIndex)" type="date" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <AppInput v-else-if="column.type === 'number' || column.numeric" :model-value="tableFieldRowValue(record, field, column, rowIndex)" type="number" :nepali-number="column.type === 'number' || column.numeric" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                            <AppInput v-else :model-value="tableFieldRowValue(record, field, column, rowIndex)" :nepali-number="/one time limit|estimated yearly limit/i.test(`${column.value || ''} ${column.label || ''}`)" @update:model-value="updateTableFieldRowValue(record, field, column, $event, rowIndex)" />
                        </td>
                        <td v-if="!isPropertyInsuranceProduct" class="border border-gray-200 px-2 py-2 text-center dark:border-gray-700">
                            <button type="button" class="text-red-600 hover:text-red-500 text-sm" title="Delete" @click="removeRow(record, field, rowIndex)">
                                <Trash2 class="mx-auto h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="sumInsuredColumnFor(field)">
                    <tr>
                        <td v-for="column in field.columns || []" :key="`${column.ui_key}-tf`" class="border border-gray-200 bg-gray-50 px-3 py-2 font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-200" :class="{ 'text-right': column === sumInsuredColumnFor(field) }">
                            <template v-if="column === sumInsuredColumnFor(field)">{{ $formatNepaliNumber(rowsTotal) }}</template>
                            <template v-else-if="field.columns.indexOf(column) === 0">Total</template>
                        </td>
                        <td v-if="!isPropertyInsuranceProduct" class="border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/60"></td>
                    </tr>
                </tfoot>
            </table>
           <div v-if="!isPropertyInsuranceProduct" class="mt-2 flex justify-end">
    <AppButton type="button" variant="secondary" size="sm" @click="addRow(record, field)">
        + Add Row
    </AppButton>
</div>
        </div>
        <div v-else class="rounded-lg border border-dashed border-gray-300 p-3 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">No columns added yet.</div>
    </div>
</template>
