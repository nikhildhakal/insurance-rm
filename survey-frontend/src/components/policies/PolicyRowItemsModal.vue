<script setup>
import { computed, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import { toast } from 'vue-sonner'
import { Download, FileSpreadsheet, Upload } from 'lucide-vue-next'
import { exportCsv } from '@/composables/useTableExport'
import { cleanRowItems, emptyRowItem, rowItemsFromCsv, rowItemsTotal } from '@/lib/policyUtils'

// Popup for entering one table row's item list (Property tables with itemList enabled).
// Edits a local copy; `save` emits the cleaned items, Cancel discards changes.
// CSV: download the format (headers only), import (appends rows), export the current items.
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  itemList: { type: Object, required: true },
  items: { type: Array, default: () => [] },
  title: { type: String, default: 'Items' },
  targetLabel: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue', 'save'])

const draft = ref([])

watch(
  () => props.modelValue,
  (open) => {
    if (!open) return
    const copy = JSON.parse(JSON.stringify(props.items || []))
    draft.value = copy.length ? copy : [emptyRowItem(props.itemList)]
  },
  { immediate: true },
)

const columns = computed(() => props.itemList?.columns || [])
const totalColumnLabel = computed(
  () => columns.value.find((column) => column.value === props.itemList?.totalColumn)?.label || '',
)
const total = computed(() => rowItemsTotal(props.itemList, draft.value))
const formatAmount = (value) =>
  Number(value || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 })

function addItem() {
  draft.value.push(emptyRowItem(props.itemList))
}
function removeItem(index) {
  draft.value.splice(index, 1)
}
function close() {
  emit('update:modelValue', false)
}

// ---- CSV format / import / export ----
const importInput = ref(null)
const csvColumns = computed(() =>
  columns.value.map((column) => ({ key: column.value, label: column.label })),
)
const fileSlug = computed(
  () =>
    String(props.title || 'items')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '') || 'items',
)

function downloadFormat() {
  exportCsv(csvColumns.value, [], `${fileSlug.value}-format`, { quoteAll: true })
}

function exportItems() {
  const items = cleanRowItems(props.itemList, draft.value)
  if (!items.length) {
    toast.error('No items to export.')
    return
  }
  exportCsv(csvColumns.value, items, fileSlug.value, { quoteAll: true })
}

async function importItems(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  try {
    const { items, error } = rowItemsFromCsv(props.itemList, await file.text())
    if (error) {
      toast.error(error)
      return
    }
    if (!items.length) {
      toast.error('The CSV has no item rows.')
      return
    }
    // Replace untouched blank rows, keep items already entered, then append the import.
    draft.value = [...cleanRowItems(props.itemList, draft.value), ...items]
    toast.success(`Imported ${items.length} item${items.length === 1 ? '' : 's'}.`)
  } catch {
    toast.error('Could not read the CSV file.')
  }
}
function save() {
  emit('save', cleanRowItems(props.itemList, draft.value))
  close()
}
</script>

<template>
  <AppTeleport :model-value="modelValue" :title="title" size="lg" @update:model-value="close">
    <template #header-actions>
      <AppButton
        size="sm"
        variant="ghost"
        type="button"
        title="Download the CSV format (column headers)"
        @click="downloadFormat"
      >
        <FileSpreadsheet class="h-3.5 w-3.5" /> Format
      </AppButton>
      <AppButton
        size="sm"
        variant="secondary"
        type="button"
        title="Import items from a CSV file (adds to the list)"
        @click="importInput?.click()"
      >
        <Upload class="h-3.5 w-3.5" /> Import
      </AppButton>
      <AppButton
        size="sm"
        variant="secondary"
        type="button"
        title="Export these items as CSV"
        @click="exportItems"
      >
        <Download class="h-3.5 w-3.5" /> Export
      </AppButton>
      <input
        ref="importInput"
        type="file"
        accept=".csv,text/csv"
        class="hidden"
        @change="importItems"
      />
    </template>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[560px] border-collapse text-sm">
        <thead>
          <tr class="bg-gray-50 text-left text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            <th class="w-10 border border-gray-200 px-2 py-1.5 text-center dark:border-gray-700">
              SN
            </th>
            <th
              v-for="column in columns"
              :key="column.value"
              class="border border-gray-200 px-2 py-1.5 font-medium dark:border-gray-700"
              :class="column.numeric ? 'text-right' : ''"
            >
              {{ column.label }}
            </th>
            <th class="w-8 border border-gray-200 dark:border-gray-700"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in draft" :key="index" class="align-top">
            <td
              class="border border-gray-200 px-2 py-1.5 text-center text-gray-500 dark:border-gray-700"
            >
              {{ index + 1 }}
            </td>
            <td
              v-for="column in columns"
              :key="column.value"
              class="border border-gray-200 p-1 dark:border-gray-700"
            >
              <AppSelect
                v-if="column.control === 'select'"
                v-model="item[column.value]"
                :options="column.options || []"
                :sort-options="false"
              />
              <NpDatePicker v-else-if="column.control === 'nepaliDate'" v-model="item[column.value]" />
              <AppInput v-else-if="column.control === 'date'" v-model="item[column.value]" type="date" />
              <AppInput
                v-else-if="column.type === 'textarea'"
                v-model="item[column.value]"
                type="textarea"
                :rows="1"
              />
              <AppInput
                v-else-if="column.numeric"
                v-model="item[column.value]"
                type="number"
                input-class="text-right"
              />
              <AppInput v-else v-model="item[column.value]" />
            </td>
            <td class="border border-gray-200 px-1 text-center dark:border-gray-700">
              <button
                type="button"
                class="pt-2 text-sm font-medium text-red-600 hover:text-red-500"
                title="Remove item"
                @click="removeItem(index)"
              >
                ✕
              </button>
            </td>
          </tr>
          <tr v-if="!draft.length">
            <td
              :colspan="columns.length + 2"
              class="border border-dashed border-gray-300 px-3 py-4 text-center text-gray-500 dark:border-gray-700"
            >
              No items. Saving will clear this row's item list.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
      <AppButton size="sm" variant="secondary" type="button" @click="addItem">+ Add Item</AppButton>
      <p v-if="itemList.totalColumn" class="text-sm text-gray-700 dark:text-gray-300">
        Total {{ totalColumnLabel }}:
        <span class="font-semibold">{{ formatAmount(total) }}</span>
        <span v-if="targetLabel" class="ml-1 text-xs text-gray-500 dark:text-gray-400"
          >→ fills {{ targetLabel }}</span
        >
      </p>
    </div>
    <template #footer>
      <AppButton size="sm" variant="ghost" type="button" @click="close">Cancel</AppButton>
      <AppButton size="sm" variant="primary" type="button" @click="save">Save Items</AppButton>
    </template>
  </AppTeleport>
</template>
