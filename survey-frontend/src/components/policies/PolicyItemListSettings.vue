<script setup>
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { itemListFieldTypeOptions, itemListFieldTypeValue } from '@/lib/policyUtils'

// Settings panel for the per-row item list of a Property table (Form Builder).
// `actions` are the item-list helpers returned by usePolicyFormBuilder.
const props = defineProps({
  tableField: { type: Object, required: true },
  actions: { type: Object, required: true },
})

const itemList = computed(() => props.tableField.itemList || { columns: [] })

const totalColumnOptions = computed(() =>
  itemList.value.columns
    .filter((column) => column.control === 'input' && column.type === 'number')
    .map((column) => ({ value: column.value, label: column.label })),
)

const targetColumnOptions = computed(() => [
  { value: '', label: 'None' },
  ...(props.tableField.columns || [])
    .filter((column) => !column.hidden && (column.type === 'number' || column.numeric))
    .map((column) => ({ value: column.value, label: column.label })),
])

const optionsText = (column) =>
  (column.options || []).map((option) => option.label || option.value).join('\n')
</script>

<template>
  <div
    class="mb-3 space-y-3 rounded-md border border-dashed border-teal-300 bg-teal-50/40 p-3 dark:border-teal-800 dark:bg-teal-950/20"
  >
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
      <AppInput
        :model-value="itemList.label"
        label="Item List Label"
        placeholder="Item Details"
        @update:model-value="actions.patchItemList(tableField, { label: $event })"
      />
      <AppSelect
        :model-value="itemList.totalColumn"
        label="Total from (item column)"
        :options="totalColumnOptions"
        :sort-options="false"
        :searchable="false"
        placeholder="Add a numeric item column"
        @update:model-value="actions.patchItemList(tableField, { totalColumn: $event || '' })"
      />
      <AppSelect
        :model-value="itemList.targetColumn"
        label="Total goes to (row column)"
        :options="targetColumnOptions"
        :sort-options="false"
        :searchable="false"
        :disabled="!itemList.totalColumn"
        @update:model-value="actions.patchItemList(tableField, { targetColumn: $event || '' })"
      />
    </div>

    <div class="overflow-x-auto">
      <table class="w-full min-w-[640px] text-xs">
        <thead>
          <tr class="text-left text-gray-600 dark:text-gray-400">
            <th class="px-1 pb-1 font-medium">Label</th>
            <th class="px-1 pb-1 font-medium">Key</th>
            <th class="px-1 pb-1 font-medium">Field Type</th>
            <th class="px-1 pb-1 font-medium">Options</th>
            <th class="w-8 px-1 pb-1"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="column in itemList.columns" :key="column.ui_key" class="align-top">
            <td class="p-1">
              <AppInput
                :model-value="column.label"
                @update:model-value="
                  actions.patchItemListColumn(tableField, column, { label: $event })
                "
              />
            </td>
            <td class="p-1">
              <AppInput
                :model-value="column.value"
                @update:model-value="actions.updateItemListColumnKey(tableField, column, $event)"
              />
            </td>
            <td class="p-1">
              <AppSelect
                :model-value="itemListFieldTypeValue(column)"
                :options="itemListFieldTypeOptions"
                :sort-options="false"
                :searchable="false"
                @update:model-value="actions.setItemListColumnType(tableField, column, $event)"
              />
            </td>
            <td class="p-1">
              <AppInput
                v-if="column.control === 'select'"
                :model-value="optionsText(column)"
                type="textarea"
                :rows="2"
                placeholder="One option per line"
                @update:model-value="
                  actions.patchItemListColumnOptions(tableField, column, $event)
                "
              />
              <span v-else class="block px-1 pt-2 text-gray-400">—</span>
            </td>
            <td class="p-1 text-center">
              <button
                type="button"
                class="pt-2 text-sm font-medium text-red-600 hover:text-red-500 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="itemList.columns.length <= 1"
                title="Remove column"
                @click="actions.removeItemListColumn(tableField, column)"
              >
                ✕
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-between gap-2">
      <p class="text-[11px] text-gray-500 dark:text-gray-400">
        Each row of this table gets its own item list in the policy. The item total fills the
        selected row column.
      </p>
      <AppButton
        size="sm"
        variant="secondary"
        type="button"
        @click="actions.addItemListColumn(tableField)"
        >+ Column</AppButton
      >
    </div>
  </div>
</template>
