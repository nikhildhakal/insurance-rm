<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { useFormulaValidation } from '@/composables/useFormulaValidation'
import { PREMIUM_CATEGORIES } from '@/lib/premiumCategories'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  modelValue: {
    type: Object,
    default: () => ({
      schema_version: 1,
      dynamic_rows: [],
      premium_total: { description: 'Total Premium', source_field_id: null },
      vat: { description: 'VAT', source: 'classwise_vat_default', require_default: true, base_source_field_id: null },
      stamp_duty: { description: 'Stamp Duty', formula: '' },
    }),
  },
  formulaFieldOptions: { type: Array, default: () => [] },
  formulaOptions: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'save'])
const stampFormulaInput = ref(null)
const stampFormulaDraft = ref('')
const stampFormulaCaret = ref(0)
const showStampSuggestions = ref(false)

const formulaFieldOptionsWithSumInsured = computed(() => {
  const options = [
    { value: 'sum_insured', label: 'Sum Insured' },
    ...(props.formulaFieldOptions || []),
  ]
  const seen = new Set()
  return options.filter((option) => {
    const value = String(option.value || '')
    if (!value || seen.has(value)) return false
    seen.add(value)
    return true
  })
})

const { issuesFor } = useFormulaValidation({
  fieldOptions: () => formulaFieldOptionsWithSumInsured.value,
  formulaOptions: () => props.formulaOptions,
})

const eligibleRows = computed(() =>
  (props.rows || [])
    .filter((row) => ['field', 'subtotal'].includes(row.row_type))
    .slice()
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
)

const summaryDisplayRows = computed(() =>
  (props.rows || [])
    .filter((row) => ['group', 'field', 'subtotal'].includes(row.row_type))
    .slice()
    .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
)

const selectedIds = computed(
  () => new Set((props.modelValue.dynamic_rows || []).map((row) => String(row.source_field_id))),
)
const premiumTotalId = computed(() => String(props.modelValue.premium_total?.source_field_id || ''))

const selectedRows = computed(() => {
  const configured = new Map(
    (props.modelValue.dynamic_rows || []).map((row) => [String(row.source_field_id), row]),
  )
  return eligibleRows.value
    .filter((row) => configured.has(String(row.field_id || row.field_key)))
    .map((row) => ({ source: row, config: configured.get(String(row.field_id || row.field_key)) }))
})

const stampFormulaSuggestions = computed(() => {
  if (!showStampSuggestions.value) return []
  const beforeCaret = stampFormulaDraft.value.slice(0, stampFormulaCaret.value)
  const mention = beforeCaret.match(/@([A-Za-z0-9_]*)$/u)
  if (!mention) return []
  const query = mention[1].toLowerCase()
  return formulaFieldOptionsWithSumInsured.value
    .filter((option) => {
      const text = `${option.label || ''} ${option.value || ''}`.toLowerCase()
      return !query || text.includes(query)
    })
    .slice(0, 12)
})

function updateSettings(patch) {
  emit('update:modelValue', {
    schema_version: 1,
    dynamic_rows: props.modelValue.dynamic_rows || [],
    premium_total: {
      description: 'Total Premium',
      source_field_id: null,
      ...props.modelValue.premium_total,
    },
    vat: {
      description: 'VAT',
      source: 'classwise_vat_default',
      require_default: true,
      base_source_field_id: null,
      ...props.modelValue.vat,
    },
    stamp_duty: { description: 'Stamp Duty', formula: '', ...props.modelValue.stamp_duty },
    age_group_rate: props.modelValue.age_group_rate || {
      enabled: false,
      table_field_key: '',
      age_field_key: '',
      sum_insured_field_key: '',
      bands: [],
    },
    ...patch,
  })
}

function updateSelectedRow(row, checked) {
  const existing = new Map(
    (props.modelValue.dynamic_rows || []).map((item) => [String(item.source_field_id), item]),
  )
  const sourceId = String(row.field_id || row.field_key)
  if (checked) {
    existing.set(sourceId, existing.get(sourceId) || {
      source_field_id: sourceId,
      description_override: null,
      category: null,
      commissionable: false,
    })
  } else {
    existing.delete(sourceId)
  }
  const dynamicRows = eligibleRows.value
    .filter((item) => existing.has(String(item.field_id || item.field_key)))
    .map((item) => existing.get(String(item.field_id || item.field_key)))
  updateSettings({ dynamic_rows: dynamicRows })
}

function updateDynamicDescription(sourceId, value) {
  const dynamicRows = (props.modelValue.dynamic_rows || []).map((row) =>
    String(row.source_field_id) === String(sourceId)
      ? { ...row, description_override: value === '' ? null : value }
      : row,
  )
  updateSettings({ dynamic_rows: dynamicRows })
}

function updateDynamicCategory(sourceId, value) {
  const dynamicRows = (props.modelValue.dynamic_rows || []).map((row) =>
    String(row.source_field_id) === String(sourceId)
      // Picking a category resets the commission flag to its default: base premium only.
      ? { ...row, category: value || null, commissionable: value === 'premium' }
      : row,
  )
  updateSettings({ dynamic_rows: dynamicRows })
}

function updateDynamicCommission(sourceId, checked) {
  const dynamicRows = (props.modelValue.dynamic_rows || []).map((row) =>
    String(row.source_field_id) === String(sourceId) ? { ...row, commissionable: checked } : row,
  )
  updateSettings({ dynamic_rows: dynamicRows })
}

function isCommissionable(config) {
  return config?.commissionable ?? config?.category === 'premium'
}

// Categories already used by another row; each category can be on one row only.
function categoryTakenElsewhere(category, row) {
  const sourceId = String(row.field_id || row.field_key)
  return (props.modelValue.dynamic_rows || []).some(
    (item) => item.category === category && String(item.source_field_id) !== sourceId,
  )
}

function configFor(row) {
  return selectedRows.value.find(
    (item) => String(item.source.field_id || item.source.field_key) === String(row.field_id || row.field_key),
  )?.config
}

function updatePremiumTotalSource(sourceId) {
  updateSettings({
    premium_total: {
      ...props.modelValue.premium_total,
      source_field_id: sourceId || null,
    },
  })
}

function updateFixedRow(section, key, value) {
  updateSettings({
    [section]: { ...props.modelValue[section], [key]: value },
  })
}

function updateStampFormula(value, caret = String(value).length) {
  stampFormulaDraft.value = value
  stampFormulaCaret.value = caret
  showStampSuggestions.value = true
  updateFixedRow('stamp_duty', 'formula', value)
}

function onStampFormulaInput(event) {
  updateStampFormula(event.target.value, event.target.selectionStart ?? event.target.value.length)
}

function onStampFormulaFocus(event) {
  stampFormulaDraft.value = event.target.value
  stampFormulaCaret.value = event.target.selectionStart ?? event.target.value.length
  showStampSuggestions.value = true
}

function closeStampSuggestions() {
  window.setTimeout(() => {
    showStampSuggestions.value = false
  }, 150)
}

function insertStampField(option) {
  const beforeCaret = stampFormulaDraft.value.slice(0, stampFormulaCaret.value)
  const mention = beforeCaret.match(/@[A-Za-z0-9_]*$/u)
  if (!mention) return
  const start = stampFormulaCaret.value - mention[0].length
  const token = `@${option.value}`
  const nextValue = `${stampFormulaDraft.value.slice(0, start)}${token}${stampFormulaDraft.value.slice(stampFormulaCaret.value)}`
  const nextCaret = start + token.length
  updateStampFormula(nextValue, nextCaret)
  showStampSuggestions.value = false
  nextTick(() => {
    stampFormulaInput.value?.focus()
    stampFormulaInput.value?.setSelectionRange(nextCaret, nextCaret)
  })
}

function save() {
  const formulaIssues = issuesFor(props.modelValue.stamp_duty?.formula)
  if (formulaIssues.length) {
    toast.error(`Fix the Stamp Duty formula before saving: ${formulaIssues.join(', ')}`)
    return
  }
  emit('save')
}

watch(
  () => props.modelValue.stamp_duty?.formula,
  (value) => {
    stampFormulaDraft.value = value || ''
  },
  { immediate: true },
)
</script>

<template>
  <AppCard title="Premium Summary Setup" subtitle="Select summary rows and configure VAT and Stamp Duty.">
    <div v-if="loading" class="py-4 text-center text-sm text-gray-500">Loading summary settings...</div>
    <div v-else class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(300px,360px)]">
      <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <div class="mb-2">
          <p class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Summary rows</p>
        <p class="mt-0.5 text-xs text-gray-500">Select rows to display and one row as the Total Premium base. Give each row a category so accounts can post it to the right ledger head.</p>
        </div>
        <div class="mb-1 grid grid-cols-[minmax(0,1fr)_48px] items-center gap-2 px-2 text-[10px] font-semibold uppercase tracking-wide text-gray-400">
          <span>Risk row</span>
          <span class="text-center">Summary</span>
        </div>
        <div class="space-y-1">
          <template v-for="row in summaryDisplayRows" :key="String(row.field_id || row.field_key || row.group_key || row.sort_order)">
            <div
              v-if="row.row_type === 'group'"
              class="mt-2 rounded-md bg-slate-100 px-2 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-600 first:mt-0 dark:bg-slate-800 dark:text-slate-300"
            >
              <span class="mr-1 text-slate-400">{{ row.sort_order }}.</span>{{ row.group_label || row.risk_description || row.field_key }}
            </div>
            <label
              v-else
              class="grid cursor-pointer grid-cols-[minmax(0,1fr)_48px] items-start gap-2 rounded-md px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-gray-800/60"
            >
              <div class="min-w-0 break-words text-sm leading-6 text-gray-700 dark:text-gray-200">
                <span class="mr-1 text-xs text-gray-400">{{ row.sort_order }}.</span>{{ row.risk_description || row.field_key }}
                <div
                  v-if="selectedIds.has(String(row.field_id || row.field_key))"
                  class="mt-1 flex flex-col gap-1 sm:flex-row"
                  @click.stop
                >
                  <AppInput
                    class="min-w-0 flex-1"
                    :model-value="configFor(row)?.description_override ?? row.risk_description"
                    placeholder="Description override"
                    @update:model-value="updateDynamicDescription(row.field_id || row.field_key, $event)"
                  />
                  <select
                    :value="configFor(row)?.category || ''"
                    title="Premium category (used to pick the ledger head)"
                    class="h-8 rounded-md border border-gray-400 bg-white px-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:w-36"
                    @change="updateDynamicCategory(row.field_id || row.field_key, $event.target.value)"
                  >
                    <option value="">No category</option>
                    <option
                      v-for="option in PREMIUM_CATEGORIES"
                      :key="option.value"
                      :value="option.value"
                      :disabled="categoryTakenElsewhere(option.value, row)"
                    >
                      {{ option.label }}
                    </option>
                  </select>
                  <label
                    class="flex h-8 shrink-0 cursor-pointer items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300"
                    title="Agency commission is calculated on this row's amount"
                  >
                    <input
                      type="checkbox"
                      class="h-4 w-4 accent-sky-600"
                      :checked="isCommissionable(configFor(row))"
                      @change="updateDynamicCommission(row.field_id || row.field_key, $event.target.checked)"
                    />
                    Commission
                  </label>
                </div>
              </div>
              <input
                type="checkbox"
                title="Show in summary"
                class="mt-1 h-[18px] w-[18px] justify-self-center accent-sky-600"
                :checked="selectedIds.has(String(row.field_id || row.field_key))"
                @change="updateSelectedRow(row, $event.target.checked)"
              />
            </label>
          </template>
          <p v-if="!eligibleRows.length" class="py-3 text-sm text-gray-500">No field or subtotal rows available.</p>
        </div>
      </div>

      <div class="space-y-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <div class="flex items-center gap-2">
          <label class="w-20 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Premium</label>
          <select
            :value="premiumTotalId"
            class="h-8 min-w-0 flex-1 rounded-md border border-gray-400 bg-white px-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
            title="Premium row used for VAT"
            @change="updatePremiumTotalSource($event.target.value)"
          >
            <option value="">Select premium row</option>
            <option v-for="row in eligibleRows" :key="String(row.field_id || row.field_key)" :value="String(row.field_id || row.field_key)">
              {{ row.sort_order }}. {{ row.risk_description || row.field_key }}
            </option>
          </select>
        </div>
        <p class="-mt-2 pl-[88px] text-xs text-gray-500">VAT is applied to the selected Premium row amount.</p>
        <div class="flex items-center gap-2">
          <label class="w-20 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">VAT</label>
          <AppInput
            :model-value="modelValue.vat?.description || 'VAT'"
            class="min-w-0 flex-1"
            placeholder="VAT description"
            @update:model-value="updateFixedRow('vat', 'description', $event)"
          />
        </div>
        <p class="-mt-2 pl-[88px] text-xs text-gray-500">The default Classwise VAT percentage for the policy fiscal year and product is applied to Total Premium.</p>

        <div class="flex items-center gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
          <label class="w-20 shrink-0 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Stamp Duty</label>
          <AppInput
            :model-value="modelValue.stamp_duty?.description || 'Stamp Duty'"
            class="min-w-0 flex-1"
            placeholder="Stamp Duty description"
            @update:model-value="updateFixedRow('stamp_duty', 'description', $event)"
          />
        </div>
        <div class="flex items-start gap-2">
          <label class="w-20 shrink-0 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Formula</label>
          <div class="relative min-w-0 flex-1">
            <input
              ref="stampFormulaInput"
              :value="stampFormulaDraft"
              type="text"
              placeholder="@sum_insured>5000000?20:10"
              class="h-8 w-full rounded-md border border-gray-400 bg-white px-2 text-sm text-gray-900 outline-none focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600/40 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
              @focus="onStampFormulaFocus"
              @blur="closeStampSuggestions"
              @input="onStampFormulaInput"
            />
            <div
              v-if="stampFormulaSuggestions.length"
              class="absolute left-0 right-0 top-full z-20 mt-1 max-h-48 overflow-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
            >
              <button
                v-for="option in stampFormulaSuggestions"
                :key="option.value"
                type="button"
                class="block w-full px-3 py-1.5 text-left text-sm text-gray-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800"
                @mousedown.prevent="insertStampField(option)"
              >
                {{ option.label }} <span class="text-xs text-gray-500">@{{ option.value }}</span>
              </button>
            </div>
            <p v-for="issue in issuesFor(modelValue.stamp_duty?.formula)" :key="issue" class="mt-1 text-xs text-red-600">
              {{ issue }}
            </p>
          </div>
        </div>

        <div class="flex justify-end border-t border-gray-200 pt-3 dark:border-gray-700">
          <AppButton variant="primary" :loading="saving" @click="save">Save Summary</AppButton>
        </div>
      </div>
    </div>
  </AppCard>
</template>
