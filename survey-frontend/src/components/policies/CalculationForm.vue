<script setup>
import { ref, watch } from 'vue'
import CalculationSettingTable from './CalculationSettingTable.vue'
import CalculationManagementTable from './CalculationManagementTable.vue'

const props = defineProps({
    rows: { type: Array, default: () => [] },
    rateRows: { type: Array, default: () => [] },
    linkedFieldOptions: { type: Array, default: () => [] },
    linkedFieldSortOptions: { type: Array, default: () => [] },
    formulaFieldOptions: { type: Array, default: () => [] },
    formulaOptions: { type: Array, default: () => [] },
    departmentSettingValues: { type: Object, default: () => ({}) },
    policy: { type: Object, default: null },
    mode: { type: String, default: 'management' },
    canManageMarineRates: { type: Boolean, default: false },
    marineGoodsOptions: { type: Array, default: () => [] },
    classFields: { type: Array, default: () => [] }
})
const emit = defineEmits(['update:rows', 'update:rateRows', 'reorder:rows', 'sort-dirty', 'schedule-rows', 'calculation-rows', 'editing-rates', 'goto-field'])

const settingTableRef = ref(null)
const managementTableRef = ref(null)
watch(() => props.formulaOptions, () => {
}, { immediate: true, deep: true })
watch(() => props.marineGoodsOptions, () => {
}, { immediate: true })
defineExpose({
    addGroup: (...args) => settingTableRef.value?.addGroup(...args),
    addRow: (...args) => settingTableRef.value?.addRow(...args),
    clearSortDirty: (...args) => settingTableRef.value?.clearSortDirty(...args),
    calculatedRows: () => managementTableRef.value?.calculatedRows?.() || [],
})


</script>

<template>
    <CalculationSettingTable
        v-if="mode === 'setting'"
        ref="settingTableRef"
        :rows="rows"
        :rate-rows="rateRows"
        :policy="policy"
        :linked-field-options="linkedFieldOptions"
        :linked-field-sort-options="linkedFieldSortOptions"
        :formula-field-options="formulaFieldOptions"
        :formula-options="formulaOptions"
        :department-setting-values="departmentSettingValues"
        :can-manage-marine-rates="canManageMarineRates"
        :marine-goods-options="marineGoodsOptions"
        @update:rows="emit('update:rows', $event)"
        @reorder:rows="emit('reorder:rows', $event)"
        @sort-dirty="emit('sort-dirty', $event)"
        @editing-rates="emit('editing-rates', $event)"
    />
    <CalculationManagementTable
        v-else
        ref="managementTableRef"
        :rows="rows"
        :rate-rows="rateRows"
        :policy="policy"
        :linked-field-options="linkedFieldOptions"
        :linked-field-sort-options="linkedFieldSortOptions"
        :marine-goods-options="marineGoodsOptions"
        :formula-field-options="formulaFieldOptions"
        :formula-options="formulaOptions"
        :department-setting-values="departmentSettingValues"
        :class-fields="classFields"
        @goto-field="emit('goto-field', $event)"
        @schedule-rows="emit('schedule-rows', $event)"
        @calculation-rows="emit('calculation-rows', $event)"
    />
</template>
