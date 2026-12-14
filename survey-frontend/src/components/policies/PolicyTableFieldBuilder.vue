<script setup>
import { ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import FormulaDefaultInput from '@/components/policies/FormulaDefaultInput.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import PolicyRiskRateFields from '@/components/kyc/atoms/PolicyRiskRateFields.vue'

const props = defineProps({
  tableFormFields: { type: Array, default: () => [] },
  isMarineInsuranceClass: { type: Boolean, default: false },
  fieldTypeOptions: { type: Array, default: () => [] },
  tableFormulaFieldOptions: { type: Function, required: true },
  updateProductFieldLabel: { type: Function, required: true },
  patchProductField: { type: Function, required: true },
  removeTableField: { type: Function, required: true },
  updateTableColumnLabel: { type: Function, required: true },
  updateTableColumnKey: { type: Function, required: true },
  setTableColumnType: { type: Function, required: true },
  patchTableColumn: { type: Function, required: true },
  addTableColumnField: { type: Function, required: true },
  patchTableColumnOptions: { type: Function, required: true },
  removeTableColumnField: { type: Function, required: true },
  addColumnExtraField: { type: Function, required: true },
  updateColumnExtraFieldLabelAtIndex: { type: Function, required: true },
  updateColumnExtraFieldKeyAtIndex: { type: Function, required: true },
  setColumnExtraFieldTypeAtIndex: { type: Function, required: true },
  patchColumnExtraField: { type: Function, required: true },
  normalizePropertyRateValue: {
    type: Function,
    default: (value) => value || { risk_nature_id: '', property_rate_id: '' },
  },
  fieldTypeValue: { type: Function, required: true },
  isCustomProductField: { type: Function, required: true },
  patchTableHeaders: { type: Function, required: true },
})

watch(
  () => props.tableFormFields,
  (fields) => {
    fields.forEach((tableField) => {
      ;(tableField.columns || []).forEach((column) => {
        if (props.isMarineInsuranceClass && !(column.extraFields || []).length) {
          props.addColumnExtraField(tableField, column)
        }
      })
    })
  },
  { immediate: true, deep: true },
)

const atDropdownFor = ref(null)
function fieldOptionsForAt(tableField, column, currentLabel) {
  const label = currentLabel ?? column.label ?? ''
  const atIndex = label.lastIndexOf('@')
  const search = atIndex !== -1 ? label.slice(atIndex + 1).toLowerCase() : ''
  const all = (tableField.columns || []).flatMap((c) => [
    ...(c !== column
      ? [
          {
            label: c.label,
            value: c.value,
            ui_key: c.ui_key,
            control: c.control,
            type: c.type,
            options: c.options,
            defaultValue: c.defaultValue,
          },
        ]
      : []),
    ...(c.extraFields || []).map((ef) => ({
      label: ef.label,
      value: ef.value,
      ui_key: ef.ui_key || ef.value,
      control: ef.control,
      type: ef.type,
      options: ef.options,
      defaultValue: ef.defaultValue,
    })),
  ])
  return all.filter((c) => c.value && c.label.toLowerCase().includes(search))
}
function onColumnLabelInput(tableField, column, value) {
  props.updateTableColumnLabel(tableField, column, value)
  const atIndex = value.lastIndexOf('@')
  atDropdownFor.value = atIndex !== -1 ? column.ui_key : null
}
function selectAtField(tableField, column, source) {
  const atIndex = (column.label || '').lastIndexOf('@')
  const prefix = atIndex !== -1 ? column.label.slice(0, atIndex) : ''
  props.patchTableColumn(tableField, column, {
    label: prefix + source.label,
    value: source.value,
    control: source.control,
    type: source.type,
    options: source.options,
    defaultValue: source.defaultValue,
  })
  atDropdownFor.value = null
}
function onExtraFieldLabelInput(tableField, column, extraIndex, value) {
  props.updateColumnExtraFieldLabelAtIndex(tableField, column, extraIndex, value)
  const atIndex = value.lastIndexOf('@')
  atDropdownFor.value = atIndex !== -1 ? `${column.ui_key}-extra-${extraIndex}` : null
}
function selectAtFieldForExtra(tableField, column, extraIndex, extraField, source) {
  const atIndex = (extraField.label || '').lastIndexOf('@')
  const prefix = atIndex !== -1 ? extraField.label.slice(0, atIndex) : ''
  props.patchColumnExtraField(tableField, column, extraIndex, {
    label: prefix + source.label,
    value: source.value,
    control: source.control,
    type: source.type,
    options: source.options,
    defaultValue: source.defaultValue,
  })
  atDropdownFor.value = null
}
</script>

<template>
  <section
    class="space-y-4 rounded-xl border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10"
  >
    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Table Fields</p>

    <div
      v-for="tableField in tableFormFields"
      :key="tableField.ui_key"
      class="space-y-4 rounded-xl border border-dashed border-gray-300 bg-white/70 p-4 dark:border-gray-700 dark:bg-gray-950/40"
    >
      <div class="flex items-center justify-between gap-3">
        <AppInput
          :model-value="tableField.label"
          label="Table Label"
          @update:model-value="updateProductFieldLabel(tableField, $event)"
        />
        <AppInput
          :model-value="tableField.rowLabel"
          label="Row Label"
          placeholder="e.g. Item"
          @update:model-value="patchProductField(tableField, { rowLabel: $event })"
        />
        <AppButton variant="danger" @click="removeTableField(tableField)">Remove Table</AppButton>
      </div>

      <div class="flex justify-end gap-2">
        <AppButton variant="secondary" size="sm" @click="addTableColumnField(tableField)"
          >+ Add Column</AppButton
        >
      </div>

      <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
        <table class="min-w-full border-collapse text-left text-sm">
          <thead>
            <tr>
              <th
                class="border border-gray-200 bg-gray-100 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
              >
                <input
                  class="w-full bg-transparent text-sm font-medium text-gray-700 outline-none dark:text-gray-200"
                  :value="tableField.headers?.label ?? 'Group Heading'"
                  @input="patchTableHeaders(tableField, { label: $event.target.value })"
                />
              </th>
              <th
                class="border border-gray-200 bg-gray-100 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
              >
                <input
                  class="w-full bg-transparent text-sm font-medium text-gray-700 outline-none dark:text-gray-200"
                  :value="tableField.headers?.key ?? 'Field Key'"
                  @input="patchTableHeaders(tableField, { key: $event.target.value })"
                />
              </th>
              <th
                class="border border-gray-200 bg-gray-100 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
              >
                <input
                  class="w-full bg-transparent text-sm font-medium text-gray-700 outline-none dark:text-gray-200"
                  :value="tableField.headers?.type ?? 'Field Type'"
                  @input="patchTableHeaders(tableField, { type: $event.target.value })"
                />
              </th>
              <th
                class="border border-gray-200 bg-gray-100 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
              >
                <input
                  class="w-full bg-transparent text-sm font-medium text-gray-700 outline-none dark:text-gray-200"
                  :value="tableField.headers?.default ?? 'Default'"
                  @input="patchTableHeaders(tableField, { default: $event.target.value })"
                />
              </th>
              <th
                class="border border-gray-200 bg-gray-100 px-3 py-2 font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
              >
                Action
              </th>
            </tr>
          </thead>
          <tbody>
            <template v-for="column in tableField.columns || []" :key="column.ui_key">
              <tr>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700 relative">
                  <AppInput
                    :model-value="column.label"
                    @update:model-value="onColumnLabelInput(tableField, column, $event)"
                  />
                  <div
                    v-if="
                      atDropdownFor === column.ui_key &&
                      fieldOptionsForAt(tableField, column, column.label).length
                    "
                    class="mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800"
                  >
                    <button
                      v-for="src in fieldOptionsForAt(tableField, column, column.label)"
                      :key="src.ui_key"
                      type="button"
                      class="block w-full px-3 py-1.5 text-left text-xs hover:bg-gray-100 dark:hover:bg-gray-700"
                      @click="selectAtField(tableField, column, src)"
                    >
                      {{ src.label }}
                    </button>
                  </div>
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <AppInput
                    :model-value="column.value"
                    :disabled="!isCustomProductField(column)"
                    @update:model-value="updateTableColumnKey(tableField, column, $event)"
                  />
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <AppSelect
                    :model-value="fieldTypeValue(column)"
                    :options="fieldTypeOptions.filter((option) => option.value !== 'table')"
                    @update:model-value="setTableColumnType(tableField, column, $event)"
                  />
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <div
                    v-if="column.control === 'input' && column.type === 'number'"
                    class="space-y-2"
                  >
                    <FormulaDefaultInput
                      :model-value="column.defaultValue"
                      :options="tableFormulaFieldOptions(tableField, column)"
                      @update:model-value="
                        patchTableColumn(tableField, column, { defaultValue: $event })
                      "
                    />
                  </div>
                  <AppInput
                    v-else-if="!['address', 'property_rates'].includes(column.control)"
                    :model-value="column.defaultValue"
                    @update:model-value="
                      patchTableColumn(tableField, column, { defaultValue: $event })
                    "
                  />
                  <div
                    v-else-if="column.control === 'address'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                  >
                    <AddressFields
                      :model-value="{
                        province_id: '',
                        district_id: '',
                        local_level_id: '',
                        ward_no: '',
                        tole: '',
                        house_no: '',
                      }"
                      disabled
                    />
                  </div>
                  <div
                    v-else-if="column.control === 'property_rates'"
                    class="rounded-md border border-dashed border-sky-300 bg-sky-50/40 p-2 dark:border-sky-800 dark:bg-sky-950/20"
                  >
                    <PolicyRiskRateFields
                      :model-value="normalizePropertyRateValue(column.defaultValue)"
                    />
                  </div>
                </td>
                <td class="border border-gray-200 px-2 py-2 text-center dark:border-gray-700">
                  <button
                    type="button"
                    class="text-sm font-medium text-red-600 hover:text-red-500"
                    @click="removeTableColumnField(tableField, column)"
                  >
                    Remove
                  </button>
                </td>
              </tr>
              <template v-if="isMarineInsuranceClass">
              <tr
                v-for="(extraField, extraIndex) in column.extraFields || []"
                :key="`${column.ui_key}-middle-${extraIndex}`"
              >
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <AppInput
                    :model-value="extraField.label"
                    placeholder="Extra field label"
                    @update:model-value="
                      onExtraFieldLabelInput(tableField, column, extraIndex, $event)
                    "
                  />
                  <div
                    v-if="
                      atDropdownFor === `${column.ui_key}-extra-${extraIndex}` &&
                      fieldOptionsForAt(tableField, column, extraField.label).length
                    "
                    class="mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800"
                  >
                    <button
                      v-for="src in fieldOptionsForAt(tableField, column, extraField.label)"
                      :key="src.ui_key"
                      type="button"
                      class="block w-full px-3 py-1.5 text-left text-xs hover:bg-gray-100 dark:hover:bg-gray-700"
                      @click="
                        selectAtFieldForExtra(tableField, column, extraIndex, extraField, src)
                      "
                    >
                      {{ src.label }}
                    </button>
                  </div>
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <AppInput
                    :model-value="extraField.value"
                    placeholder="Extra field key"
                    @update:model-value="
                      updateColumnExtraFieldKeyAtIndex(tableField, column, extraIndex, $event)
                    "
                  />
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <AppSelect
                    :model-value="extraField.control"
                    :options="fieldTypeOptions.filter((option) => option.value !== 'table')"
                    @update:model-value="
                      setColumnExtraFieldTypeAtIndex(tableField, column, extraIndex, $event)
                    "
                  />
                </td>
                <td class="border border-gray-200 px-2 py-2 dark:border-gray-700">
                  <div
                    v-if="extraField.control === 'input' && extraField.type === 'number'"
                    class="space-y-2"
                  >
                    <FormulaDefaultInput
                      :model-value="extraField.defaultValue"
                      :options="tableFormulaFieldOptions(tableField, extraField)"
                      @update:model-value="
                        patchColumnExtraField(tableField, column, extraIndex, {
                          defaultValue: $event,
                        })
                      "
                    />
                  </div>
                  <AppInput
                    v-else-if="!['select', 'radio'].includes(extraField.control)"
                    :model-value="extraField.defaultValue"
                    placeholder="Default value"
                    @update:model-value="
                      patchColumnExtraField(tableField, column, extraIndex, {
                        defaultValue: $event,
                      })
                    "
                  />
                  <AppInput
                    v-else
                    :model-value="
                      (extraField.options || [])
                        .map((option) => option.label || option.value)
                        .join('\n')
                    "
                    type="textarea"
                    placeholder="One option per line"
                    @update:model-value="
                      patchColumnExtraField(tableField, column, extraIndex, {
                        options: $event
                          .split('\n')
                          .map((value) => value.trim())
                          .filter(Boolean)
                          .map((value) => ({ value, label: value })),
                      })
                    "
                  />
                </td>
                <td class="border border-gray-200 px-2 py-2 text-center dark:border-gray-700">
                  <button
                    type="button"
                    class="text-sm font-medium text-red-600 hover:text-red-500"
                    @click="removeTableColumnField(tableField, column)"
                  >
                    Remove
                  </button>
                </td>
              </tr>
              </template>
            </template>
            <tr v-if="!(tableField.columns || []).length">
              <td
                colspan="4"
                class="border border-dashed border-gray-300 px-3 py-4 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
              >
                No fields configured yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
