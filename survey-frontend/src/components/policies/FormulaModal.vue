<script setup>
import { computed, ref } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { amountTypeOptions, tierRangeLabel } from '@/lib/policyUtils'


const props = defineProps({
  modelValue: { type: Boolean, default: false },
  customFormulaDraft: { type: Object, required: true },
  formulaLinkFieldOptions: { type: Array, default: () => [] },
  conditionFieldOptions: { type: Array, default: () => [] },
  formulaBuilderHelpOpen: { type: Boolean, default: false },
  formulaDeleteConfirmOpen: { type: Boolean, default: false },
  inline: { type: Boolean, default: false },
  isTravelInsuranceProduct: { type: Boolean, default: false },
})

const linkedFieldOptions = computed(() =>
  props.formulaLinkFieldOptions.map(({ value, label }) => ({ value, label })),
)

const emit = defineEmits([
  'update:modelValue',
  'close',
  'add-tier',
  'remove-tier',
  'add-direct-value-row',
  'remove-direct-value-row',
  'save',
  'update:formulaBuilderHelpOpen',
'update:formulaDeleteConfirmOpen',
'confirm-remove-rule',
])
const conditionalFields = () => {
  const result = props.conditionFieldOptions
  .map((field) => ({
    ...field,
    value: String(field.value ?? ''),
    label: String(
      props.formulaLinkFieldOptions.find((item) => String(item.value) === String(field.value))?.label
        || field.label || field.name || field.title || field.value || '',
    ),
    options: (field.options || []).map((option) => ({
      value: String(option.value ?? option),
      label: String(option.label || option.name || option.value || option),
    })),
  }))
  .filter((field) =>
    field.value &&
    field.options.length &&
    ['select', 'radio', 'dropdown'].includes(String(field.control || '').toLowerCase()),
  )
  return result
}
const conditionalFieldChoices = () => conditionalFields().map(({ value, label }) => ({ value, label }))
const setConditionalField = (field) => {
  const config = props.customFormulaDraft.formula_config
  config.conditional_field = field || ''
  if (!field) return
  const source = config.tiers?.length ? config.tiers : [{ min: '', max: '', amount: '', amount_type: 'percent' }]
  config.conditional_tables = Object.fromEntries(
    (conditionalFields().find((item) => item.value === field)?.options || []).map((option) => [option.value, JSON.parse(JSON.stringify(source))]),
  )
}
const conditionalOptions = () => conditionalFields().find((field) => field.value === props.customFormulaDraft.formula_config.conditional_field)?.options || []
const conditionalTiers = (value) => props.customFormulaDraft.formula_config.conditional_tables?.[value] || []
const addConditionalTier = (value) => conditionalTiers(value).push({ min: '', max: '', amount: '', amount_type: 'percent' })
const removeConditionalTier = (value, index) => conditionalTiers(value).splice(index, 1)
const conditionFields = () => [...props.conditionFieldOptions, ...props.formulaLinkFieldOptions]
  .map((field) => ({
    ...field,
    value: String(field.value ?? ''),
    label: field.label || field.name || field.value,
  }))
  .filter((field, index, fields) => field.value && fields.findIndex((item) => item.value === field.value) === index)
const conditionFieldSelectOptions = computed(() =>
  conditionFields().map(({ value, label }) => ({ value, label })),
)
const fieldOption = (field) => conditionFields().find((item) => item.value === field)
const condition = (row, field) => (row.conditions[field] ||= { value: '', min: '', max: '' })
const setCondition = (row, field, key, value) => { condition(row, field)[key] = value }
const addConditionField = (field) => {
  if (!field || props.customFormulaDraft.formula_config.dimensions.includes(field)) return
  props.customFormulaDraft.formula_config.dimensions.push(field)
}
const addConditionRow = () => props.customFormulaDraft.formula_config.conditions.push({ amount: '', amount_type: 'number', conditions: {} })
const removeConditionField = (field) => {
  props.customFormulaDraft.formula_config.dimensions = props.customFormulaDraft.formula_config.dimensions.filter((item) => item !== field)
  props.customFormulaDraft.formula_config.conditions.forEach((row) => { delete row.conditions[field] })
}
const removeConditionRow = (index) => props.customFormulaDraft.formula_config.conditions.splice(index, 1)
const travelMatrixDefaults = () => ({
  age_field: '',
  days_field: '',
  currency: 'USD',
  age_bands: [{ min: 5, max: 40 }, { min: 41, max: 60 }, { min: 61, max: 70 }],
  periods: [
    [1, 7, [20, 24, 30]], [8, 14, [24, 27, 36]], [15, 21, [26, 28, 38]],
    [22, 28, [28, 30, 42]], [29, 35, [33, 36, 50]], [36, 47, [37, 40, 56]],
    [48, 60, [40, 45, 63]], [61, 75, [49, 54, 78]], [76, 90, [56, 63, 91]],
    [91, 120, [90, 98, 145]], [121, 147, [110, 120, 173]], [148, 180, [135, 146, 220]],
  ].map(([min, max, amounts]) => ({ min, max, amounts })),
})
const travelMatrix = () => (props.customFormulaDraft.formula_config.travel_matrix ||= travelMatrixDefaults())
const travelFields = computed(() => [...props.conditionFieldOptions, ...props.formulaLinkFieldOptions, { value: 'age', label: 'Age', control: 'age', type: 'number' }]
  .filter((field, index, fields) => fields.findIndex((item) => item.value === field.value) === index))
const travelPlanField = computed(() => travelFields.value.find((field) => /plan/i.test(String(field.label || field.value))))
const travelAreaField = computed(() => travelFields.value.find((field) => /area/i.test(String(field.label || field.value))))
const travelAgeField = computed(() => travelFields.value.find((field) => /^age$/i.test(String(field.label || ''))))
const travelDaysField = computed(() => travelFields.value.find((field) => /no.?\s*of\s*days|policy.?period.?days/i.test(String(field.label || ''))))
const normalizeTravelOptions = (options, fallback) => (options?.length ? options : fallback).map((option) => typeof option === 'string' ? { value: option, label: option } : { value: String(option.value ?? option.label), label: option.label ?? option.value }).filter((option) => option.value)
const travelPlanOptions = computed(() => normalizeTravelOptions(travelPlanField.value?.options, [{ value: 'default', label: 'Default Plan' }]))
const travelAreaOptions = computed(() => normalizeTravelOptions(travelAreaField.value?.options, [{ value: 'default', label: 'Default Area' }]))
const activeTravelPlan = ref('')
const activeTravelArea = ref('')
const travelDebugLogged = ref(false)
const travelTable = () => {
  const matrix = travelMatrix()
  matrix.age_field ||= travelAgeField.value?.value || 'age'
  matrix.days_field ||= travelDaysField.value?.value || 'policy_period_days'
  if (!travelDebugLogged.value) {
    travelDebugLogged.value = true
  }
  matrix.plan_field ||= travelPlanField.value?.value || 'plan'
  matrix.area_field ||= travelAreaField.value?.value || 'area'
  const legacyBands = matrix.age_bands
  const legacyPeriods = matrix.periods
  matrix.tables ||= {}
  travelPlanOptions.value.forEach((plan) => travelAreaOptions.value.forEach((area) => {
    matrix.tables[plan.value] ||= {}
    matrix.tables[plan.value][area.value] ||= { age_bands: legacyBands || travelMatrixDefaults().age_bands, periods: legacyPeriods || travelMatrixDefaults().periods }
  }))
  const plan = activeTravelPlan.value || String(travelPlanOptions.value[0]?.value)
  const area = activeTravelArea.value || String(travelAreaOptions.value[0]?.value)
  activeTravelPlan.value = plan
  activeTravelArea.value = area
  matrix.tables[plan] ||= {}
  matrix.tables[plan][area] ||= { age_bands: travelMatrixDefaults().age_bands, periods: travelMatrixDefaults().periods }
  return matrix.tables[plan][area]
}
const buildTravelTables = () => {
  const matrix = travelMatrix()
  travelPlanOptions.value.forEach((plan) => travelAreaOptions.value.forEach((area) => {
    matrix.tables ||= {}
    matrix.tables[plan.value] ||= {}
    matrix.tables[plan.value][area.value] ||= { age_bands: travelMatrixDefaults().age_bands, periods: travelMatrixDefaults().periods }
  }))
  activeTravelPlan.value = String(travelPlanOptions.value[0]?.value || '')
  activeTravelArea.value = String(travelAreaOptions.value[0]?.value || '')
  return matrix
}
const setTravelIfElse = (enabled) => {
  if (props.isTravelInsuranceProduct && enabled) {
    props.customFormulaDraft.rule_type = 'multi_condition'
    buildTravelTables()
    return
  }
  props.customFormulaDraft.formula_config.conditional_field = enabled ? (conditionalFields()[0]?.value || '') : ''
}
const travelMatrixFieldOptions = () => props.formulaLinkFieldOptions
</script>

<template>
  <AppTeleport
    v-if="!inline"
    :model-value="modelValue"
    title="Add Formula Section"
    size="lg"
    @update:model-value="emit('update:modelValue', $event)"
    @close="emit('close')"
  >
    <div class="space-y-5">
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <AppInput
          v-model="customFormulaDraft.particular"
          label="Formula Heading"
          placeholder="e.g. CC Wise Premium Calculation"
        />
        <AppSelect
          v-if="!(isTravelInsuranceProduct && customFormulaDraft.formula_config?.travel_matrix)"
          v-model="customFormulaDraft.input_key"
          label="Linked Field"
          :options="linkedFieldOptions"
          placeholder="Select field"
        />
        <AppSelect
          v-model="customFormulaDraft.rule_type"
          label="Rule Type"
          :options="[
            { value: 'tier', label: 'Range' },
            { value: 'multi_condition', label: 'Multiple Conditions' },
            { value: 'fixed', label: 'Direct Value' },
          ]"
        />
        <label v-if="customFormulaDraft.rule_type === 'tier'" class="flex items-center gap-2 self-end pb-2 text-sm"><input type="checkbox" :checked="Boolean(customFormulaDraft.formula_config.conditional_field)" @change="setTravelIfElse($event.target.checked)" />Use If/Else rates</label>
      </div>

      <div v-if="customFormulaDraft.rule_type === 'tier' && customFormulaDraft.formula_config.conditional_field" class="space-y-4">
        <AppSelect :model-value="customFormulaDraft.formula_config.conditional_field" label="Condition field" :options="conditionalFieldChoices()" placeholder="Select dropdown field" @update:model-value="setConditionalField" />
        <div v-for="option in conditionalOptions()" :key="option.value" class="space-y-2 rounded-lg border border-sky-200 p-3 dark:border-sky-900">
          <p class="font-semibold">{{ option.label }}</p><div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppInput v-model="customFormulaDraft.formula_config.column_labels.min" label="Min Heading" /><AppInput v-model="customFormulaDraft.formula_config.column_labels.max" label="Max Heading" /><AppInput v-model="customFormulaDraft.formula_config.column_labels.amount" label="Premium Amount Heading" /></div>
          <table class="min-w-full border-collapse text-sm"><thead><tr><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.min || 'Min' }}</th><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.max || 'Max' }}</th><th class="border p-2 text-left">Applies To</th><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.amount || 'Premium Amount' }}</th><th class="border p-2">Type</th><th class="border p-2">Action</th></tr></thead><tbody><tr v-for="(tier, index) in conditionalTiers(option.value)" :key="index"><td class="border p-1"><input v-model="tier.min" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-1"><input v-model="tier.max" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-2 text-sky-600">{{ tierRangeLabel(conditionalTiers(option.value), index) }}</td><td class="border p-1"><input v-model="tier.amount" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-1"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td><td class="border p-1"><AppButton type="button" variant="icon-danger" @click="removeConditionalTier(option.value, index)"><Trash2 class="h-4 w-4" /></AppButton></td></tr></tbody></table>
          <AppButton type="button" variant="secondary" @click="addConditionalTier(option.value)">Add Tier</AppButton>
        </div>
      </div>
      <div v-else-if="isTravelInsuranceProduct && customFormulaDraft.rule_type === 'multi_condition'" class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-300">Travel premium matrix: choose the age and travel-day fields, then enter the rates.</p>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2"><AppSelect v-model="activeTravelPlan" label="Plan" :options="travelPlanOptions" @update:model-value="travelTable" /><AppSelect v-model="activeTravelArea" label="Area" :options="travelAreaOptions" @update:model-value="travelTable" /></div><div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppSelect v-model="travelMatrix().age_field" label="Age field" :options="travelMatrixFieldOptions()" /><AppSelect v-model="travelMatrix().days_field" label="Policy period days field" :options="travelMatrixFieldOptions()" /><AppSelect v-model="travelMatrix().currency" label="Premium currency" :options="[{ value: 'USD', label: 'USD' }, { value: 'EUR', label: 'EUR' }, { value: 'NPR', label: 'NPR' }]" /></div>
        <div class="overflow-x-auto"><table class="min-w-full border-collapse text-sm"><thead><tr><th class="border p-2 text-left">Period</th><th v-for="(band, index) in travelTable().age_bands" :key="index" class="border p-2 text-center"><div class="flex justify-center gap-1"><input v-model="band.min" type="number" class="w-16 bg-transparent" /><span>-</span><input v-model="band.max" type="number" class="w-16 bg-transparent" /></div><div class="mt-1 text-xs">Premium ({{ travelMatrix().currency }})</div></th></tr></thead><tbody><tr v-for="(period, rowIndex) in travelTable().periods" :key="rowIndex"><td class="border p-1"><div class="flex gap-1"><input v-model="period.min" type="number" class="w-16 bg-transparent" /><span>-</span><input v-model="period.max" type="number" class="w-16 bg-transparent" /></div></td><td v-for="(_, bandIndex) in travelTable().age_bands" :key="bandIndex" class="border p-1"><input v-model="period.amounts[bandIndex]" type="number" class="w-20 bg-transparent text-center" /></td></tr></tbody></table></div>
      </div>
      <div v-else-if="customFormulaDraft.rule_type === 'multi_condition'" class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-300">Add fields, then define an AND condition row for each rate.</p>
        <div class="flex flex-wrap gap-2">
          <AppSelect :options="conditionFieldSelectOptions.filter(f => !(customFormulaDraft.formula_config.dimensions || []).includes(f.value))" placeholder="Add linked field" @update:model-value="addConditionField" />
          <AppButton type="button" variant="secondary" :disabled="!customFormulaDraft.formula_config.dimensions?.length" @click="addConditionRow">Add Rate Row</AppButton>
        </div>
        <div v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="flex items-center gap-2 text-xs text-sky-700 dark:text-sky-300">
          <span>{{ fieldOption(field)?.label || field }}</span><button type="button" class="text-red-500" @click="removeConditionField(field)">Remove</button>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
            <thead><tr><th v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="border px-2 py-2 text-left">{{ fieldOption(field)?.label || field }}</th><th class="border px-2 py-2">Amount</th><th class="border px-2 py-2">Type</th><th class="border px-2 py-2">Action</th></tr></thead>
            <tbody><tr v-for="(row, rowIndex) in customFormulaDraft.formula_config.conditions" :key="rowIndex">
              <td v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="border p-1">
                <AppSelect v-if="fieldOption(field)?.options?.length" :model-value="condition(row, field).value" :options="fieldOption(field).options" placeholder="Any" @update:model-value="setCondition(row, field, 'value', $event)" />
                <div v-else class="flex gap-1"><input :value="condition(row, field).min" type="number" placeholder="Min" class="w-20 bg-transparent px-1 py-1" @input="setCondition(row, field, 'min', $event.target.value)" /><input :value="condition(row, field).max" type="number" placeholder="Max" class="w-20 bg-transparent px-1 py-1" @input="setCondition(row, field, 'max', $event.target.value)" /></div>
              </td>
              <td class="border p-1"><input v-model="row.amount" type="number" class="w-24 bg-transparent px-2 py-1" /></td><td class="border p-1"><AppSelect v-model="row.amount_type" :options="amountTypeOptions" /></td><td class="border p-1"><AppButton type="button" variant="icon-danger" @click="removeConditionRow(rowIndex)"><Trash2 class="h-4 w-4" /></AppButton></td>
            </tr></tbody>
          </table>
        </div>
      </div>
      <div v-else-if="customFormulaDraft.rule_type === 'tier' && !customFormulaDraft.formula_config.conditional_field" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.min"
            label="Min Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.max"
            label="Max Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.amount"
            label="Premium Amount Heading"
          />
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
          <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
            <thead
              class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
            >
              <tr>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.min || 'Min' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.max || 'Max' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Applies To</th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.amount || 'Premium Amount' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  <div class="flex items-center gap-1">
                    <span>Type</span>
                    <AppSelect
                      :model-value="''"
                      :options="amountTypeOptions"
                      placeholder="Set all"
                      class="w-20"
                      @update:model-value="
                        customFormulaDraft.formula_config.tiers = (
                          customFormulaDraft.formula_config.tiers || []
                        ).map((item) => ({ ...item, amount_type: $event }))
                      "
                    />
                  </div>
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(tier, tierIndex) in customFormulaDraft.formula_config.tiers"
                :key="tierIndex"
                class="even:bg-gray-50 dark:even:bg-gray-800/40"
              >
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.min"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.max"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td
                  class="border px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-300 dark:border-gray-700"
                >
                  {{ tierRangeLabel(customFormulaDraft.formula_config.tiers, tierIndex) }}
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.amount"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <AppSelect v-model="tier.amount_type" :options="amountTypeOptions" />
                </td>
                <td class="border p-0 text-center dark:border-gray-700">
                  <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', tierIndex)">
                    <Trash2 class="h-4 w-4" />
                  </AppButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end">
          <AppButton type="button" variant="secondary" @click="emit('add-tier')">Add Row</AppButton>
        </div>
      </div>

      <div v-else class="space-y-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <AppInput
            v-model="customFormulaDraft.formula_config.direct_value_labels.value"
            label="Value Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.direct_value_labels.amount"
            label="Premium Amount Heading"
          />
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
          <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
            <thead
              class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
            >
              <tr>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.direct_value_labels.value || 'Value' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{
                    customFormulaDraft.formula_config.direct_value_labels.amount ||
                    'Premium Amount'
                  }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  <div class="flex items-center gap-1">
                    <span>Type</span>
                    <AppSelect
                      :model-value="''"
                      :options="amountTypeOptions"
                      placeholder="Set all"
                      class="w-20"
                      @update:model-value="
                        customFormulaDraft.formula_config.direct_values = (
                          customFormulaDraft.formula_config.direct_values || []
                        ).map((item) => ({ ...item, amount_type: $event }))
                      "
                    />
                  </div>
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, rowIndex) in customFormulaDraft.formula_config.direct_values"
                :key="rowIndex"
                class="even:bg-gray-50 dark:even:bg-gray-800/40"
              >
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="row.value"
                    type="text"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="row.amount"
                    type="text"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <AppSelect
                    v-model="row.amount_type"
                    :options="[
                      { value: 'number', label: 'No.' },
                      { value: 'percent', label: '%' },
                    ]"
                  />
                </td>
                <td class="border p-0 text-center dark:border-gray-700">
                  <AppButton
                    type="button"
                    variant="icon-danger"
                    @click="emit('remove-direct-value-row', rowIndex)"
                  >
                    <Trash2 class="h-4 w-4" />
                  </AppButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end">
          <AppButton type="button" variant="secondary" @click="emit('add-direct-value-row')">
            Add Row
          </AppButton>
        </div>
      </div>
    </div>
    <template #footer>
      <AppButton type="button" variant="secondary" @click="emit('close')">Cancel</AppButton>
      <AppButton type="button" variant="primary" @click="emit('save')">Add Formula</AppButton>
    </template>
  </AppTeleport>

    <div id="formula-add-section" v-else-if="modelValue" class="space-y-5 rounded-xl border border-gray-200 bg-white/80 p-5 dark:border-gray-800 dark:bg-gray-950/40">
      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <AppInput
          v-model="customFormulaDraft.particular"
          label="Formula Heading"
          placeholder="e.g. CC Wise Premium Calculation"
        />
        <AppSelect
          v-if="!(isTravelInsuranceProduct && customFormulaDraft.formula_config?.travel_matrix)"
          v-model="customFormulaDraft.input_key"
          label="Linked Field"
          :options="linkedFieldOptions"
          placeholder="Select field"
        />
        <AppSelect
          v-model="customFormulaDraft.rule_type"
          label="Rule Type"
          :options="[
            { value: 'tier', label: 'Range' },
            { value: 'multi_condition', label: 'Multiple Conditions' },
            { value: 'fixed', label: 'Direct Value' },
          ]"
        />
        <label v-if="customFormulaDraft.rule_type === 'tier'" class="flex items-center gap-2 self-end pb-2 text-sm"><input type="checkbox" :checked="Boolean(customFormulaDraft.formula_config.conditional_field)" @change="setTravelIfElse($event.target.checked)" />Use If/Else rates</label>
      </div>

      <div v-if="customFormulaDraft.rule_type === 'tier' && customFormulaDraft.formula_config.conditional_field" class="space-y-4">
        <AppSelect :model-value="customFormulaDraft.formula_config.conditional_field" label="Condition field" :options="conditionalFieldChoices()" placeholder="Select dropdown field" @update:model-value="setConditionalField" />
        <div v-for="option in conditionalOptions()" :key="option.value" class="space-y-2 rounded-lg border border-sky-200 p-3 dark:border-sky-900"><p class="font-semibold">{{ option.label }}</p><div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppInput v-model="customFormulaDraft.formula_config.column_labels.min" label="Min Heading" /><AppInput v-model="customFormulaDraft.formula_config.column_labels.max" label="Max Heading" /><AppInput v-model="customFormulaDraft.formula_config.column_labels.amount" label="Premium Amount Heading" /></div><table class="min-w-full border-collapse text-sm"><thead><tr><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.min || 'Min' }}</th><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.max || 'Max' }}</th><th class="border p-2 text-left">Applies To</th><th class="border p-2 text-left">{{ customFormulaDraft.formula_config.column_labels.amount || 'Premium Amount' }}</th><th class="border p-2">Type</th><th class="border p-2">Action</th></tr></thead><tbody><tr v-for="(tier, index) in conditionalTiers(option.value)" :key="index"><td class="border p-1"><input v-model="tier.min" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-1"><input v-model="tier.max" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-2 text-sky-600">{{ tierRangeLabel(conditionalTiers(option.value), index) }}</td><td class="border p-1"><input v-model="tier.amount" type="number" class="w-full bg-transparent p-1" /></td><td class="border p-1"><AppSelect v-model="tier.amount_type" :options="amountTypeOptions" /></td><td class="border p-1"><AppButton type="button" variant="icon-danger" @click="removeConditionalTier(option.value, index)"><Trash2 class="h-4 w-4" /></AppButton></td></tr></tbody></table><AppButton type="button" variant="secondary" @click="addConditionalTier(option.value)">Add Tier</AppButton></div>
      </div>
      <div v-else-if="isTravelInsuranceProduct && customFormulaDraft.rule_type === 'multi_condition'" class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-300">Travel premium matrix: choose the age and travel-day fields, then enter the rates.</p>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2"><AppSelect v-model="activeTravelPlan" label="Plan" :options="travelPlanOptions" @update:model-value="travelTable" /><AppSelect v-model="activeTravelArea" label="Area" :options="travelAreaOptions" @update:model-value="travelTable" /></div><div class="grid grid-cols-1 gap-3 md:grid-cols-3"><AppSelect v-model="travelMatrix().age_field" label="Age field" :options="travelMatrixFieldOptions()" /><AppSelect v-model="travelMatrix().days_field" label="Policy period days field" :options="travelMatrixFieldOptions()" /><AppSelect v-model="travelMatrix().currency" label="Premium currency" :options="[{ value: 'USD', label: 'USD' }, { value: 'EUR', label: 'EUR' }, { value: 'NPR', label: 'NPR' }]" /></div>
        <div class="overflow-x-auto"><table class="min-w-full border-collapse text-sm"><thead><tr><th class="border p-2 text-left">Period</th><th v-for="(band, index) in travelTable().age_bands" :key="index" class="border p-2 text-center"><div class="flex justify-center gap-1"><input v-model="band.min" type="number" class="w-16 bg-transparent" /><span>-</span><input v-model="band.max" type="number" class="w-16 bg-transparent" /></div><div class="mt-1 text-xs">Premium ({{ travelMatrix().currency }})</div></th></tr></thead><tbody><tr v-for="(period, rowIndex) in travelTable().periods" :key="rowIndex"><td class="border p-1"><div class="flex gap-1"><input v-model="period.min" type="number" class="w-16 bg-transparent" /><span>-</span><input v-model="period.max" type="number" class="w-16 bg-transparent" /></div></td><td v-for="(_, bandIndex) in travelTable().age_bands" :key="bandIndex" class="border p-1"><input v-model="period.amounts[bandIndex]" type="number" class="w-20 bg-transparent text-center" /></td></tr></tbody></table></div>
      </div>
      <div v-else-if="customFormulaDraft.rule_type === 'multi_condition'" class="space-y-4">
        <p class="text-sm text-gray-600 dark:text-gray-300">Add fields, then define an AND condition row for each rate.</p>
        <div class="flex flex-wrap gap-2"><AppSelect :options="conditionFieldSelectOptions.filter(f => !(customFormulaDraft.formula_config.dimensions || []).includes(f.value))" placeholder="Add linked field" @update:model-value="addConditionField" /><AppButton type="button" variant="secondary" :disabled="!customFormulaDraft.formula_config.dimensions?.length" @click="addConditionRow">Add Rate Row</AppButton></div>
        <div v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="text-xs text-sky-700 dark:text-sky-300">{{ fieldOption(field)?.label || field }} <button type="button" class="text-red-500" @click="removeConditionField(field)">Remove</button></div>
        <div class="overflow-x-auto"><table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900"><thead><tr><th v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="border px-2 py-2 text-left">{{ fieldOption(field)?.label || field }}</th><th class="border px-2 py-2">Amount</th><th class="border px-2 py-2">Type</th><th class="border px-2 py-2">Action</th></tr></thead><tbody><tr v-for="(row, rowIndex) in customFormulaDraft.formula_config.conditions" :key="rowIndex"><td v-for="field in customFormulaDraft.formula_config.dimensions" :key="field" class="border p-1"><AppSelect v-if="fieldOption(field)?.options?.length" :model-value="condition(row, field).value" :options="fieldOption(field).options" placeholder="Any" @update:model-value="setCondition(row, field, 'value', $event)" /><div v-else class="flex gap-1"><input :value="condition(row, field).min" type="number" placeholder="Min" class="w-20 bg-transparent px-1 py-1" @input="setCondition(row, field, 'min', $event.target.value)" /><input :value="condition(row, field).max" type="number" placeholder="Max" class="w-20 bg-transparent px-1 py-1" @input="setCondition(row, field, 'max', $event.target.value)" /></div></td><td class="border p-1"><input v-model="row.amount" type="number" class="w-24 bg-transparent px-2 py-1" /></td><td class="border p-1"><AppSelect v-model="row.amount_type" :options="amountTypeOptions" /></td><td class="border p-1"><AppButton type="button" variant="icon-danger" @click="removeConditionRow(rowIndex)"><Trash2 class="h-4 w-4" /></AppButton></td></tr></tbody></table></div>
      </div>
      <div v-else-if="customFormulaDraft.rule_type === 'tier' && !customFormulaDraft.formula_config.conditional_field" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.min"
            label="Min Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.max"
            label="Max Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.column_labels.amount"
            label="Premium Amount Heading"
          />
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
          <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
            <thead
              class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
            >
              <tr>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.min || 'Min' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.max || 'Max' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Applies To</th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  {{ customFormulaDraft.formula_config.column_labels.amount || 'Premium Amount' }}
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  <div class="flex items-center gap-1">
                    <span>Type</span>
                    <AppSelect
                      :model-value="''"
                      :options="amountTypeOptions"
                      placeholder="Set all"
                      class="w-20"
                      @update:model-value="
                        customFormulaDraft.formula_config.tiers = (
                          customFormulaDraft.formula_config.tiers || []
                        ).map((item) => ({ ...item, amount_type: $event }))
                      "
                    />
                  </div>
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(tier, tierIndex) in customFormulaDraft.formula_config.tiers"
                :key="tierIndex"
                class="even:bg-gray-50 dark:even:bg-gray-800/40"
              >
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.min"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.max"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-300 dark:border-gray-700">
                  {{ tierRangeLabel(customFormulaDraft.formula_config.tiers, tierIndex) }}
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input
                    v-model="tier.amount"
                    type="number"
                    class="w-full border-0 bg-transparent px-3 py-2 outline-none"
                  />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <AppSelect v-model="tier.amount_type" :options="amountTypeOptions" />
                </td>
                <td class="border p-0 text-center dark:border-gray-700">
                  <AppButton type="button" variant="icon-danger" @click="emit('remove-tier', tierIndex)">
                    <Trash2 class="h-4 w-4" />
                  </AppButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end">
          <AppButton type="button" variant="secondary" @click="emit('add-tier')">Add Row</AppButton>
        </div>
      </div>

      <div v-else class="space-y-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <AppInput
            v-model="customFormulaDraft.formula_config.direct_value_labels.value"
            label="Value Heading"
          />
          <AppInput
            v-model="customFormulaDraft.formula_config.direct_value_labels.amount"
            label="Premium Amount Heading"
          />
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
          <table class="min-w-full border-collapse bg-white text-sm dark:bg-gray-900">
            <thead class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
              <tr>
                <th class="border px-3 py-2 text-left dark:border-gray-700">{{ customFormulaDraft.formula_config.direct_value_labels.value || 'Value' }}</th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">{{ customFormulaDraft.formula_config.direct_value_labels.amount || 'Premium Amount' }}</th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">
                  <div class="flex items-center gap-1">
                    <span>Type</span>
                    <AppSelect
                      :model-value="''"
                      :options="amountTypeOptions"
                      placeholder="Set all"
                      class="w-20"
                      @update:model-value="
                        customFormulaDraft.formula_config.direct_values = (
                          customFormulaDraft.formula_config.direct_values || []
                        ).map((item) => ({ ...item, amount_type: $event }))
                      "
                    />
                  </div>
                </th>
                <th class="border px-3 py-2 text-left dark:border-gray-700">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, rowIndex) in customFormulaDraft.formula_config.direct_values" :key="rowIndex" class="even:bg-gray-50 dark:even:bg-gray-800/40">
                <td class="border p-0 dark:border-gray-700">
                  <input v-model="row.value" type="text" class="w-full border-0 bg-transparent px-3 py-2 outline-none" />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <input v-model="row.amount" type="text" class="w-full border-0 bg-transparent px-3 py-2 outline-none" />
                </td>
                <td class="border p-0 dark:border-gray-700">
                  <AppSelect v-model="row.amount_type" :options="[{ value: 'number', label: 'No.' }, { value: 'percent', label: '%' }]" />
                </td>
                <td class="border p-0 text-center dark:border-gray-700">
                  <AppButton type="button" variant="icon-danger" @click="emit('remove-direct-value-row', rowIndex)">
                    <Trash2 class="h-4 w-4" />
                  </AppButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end">
          <AppButton type="button" variant="secondary" @click="emit('add-direct-value-row')">Add Row</AppButton>
        </div>
      </div>

      <div class="flex justify-end pt-3">
        <AppButton type="button" variant="secondary" @click="emit('close')">Cancel</AppButton>
        <AppButton type="button" variant="primary" @click="emit('save')">Add Formula</AppButton>
      </div>
    </div>


<AppTeleport
  :model-value="formulaBuilderHelpOpen"
  title="How To Create Formula"
  size="lg"
  @update:model-value="emit('update:formulaBuilderHelpOpen', $event)"
>        <div class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
          <p>Create the formula heading first, then add either range rows or simple value rows.</p>
          <div class="rounded-xl bg-slate-100 p-3 dark:bg-slate-800">
            <p>
              <strong>Range:</strong> leave Min or Max empty for open-ended limits.
              <span
                >Min/Max are inclusive. First matching row (top-down) wins — new rows auto-fill Min
                from previous Max.</span
              >
            </p>
            <p>
              <strong>Direct Value:</strong> use the left column for the name, and the right column
              for the value.
            </p>
            <p>
              <strong>Calculation rows:</strong> select the formula heading in Risk & Premium Rate
              Setup when a row should use it.
            </p>
          </div>
        </div>
      </AppTeleport>
<AppTeleport
  :model-value="formulaDeleteConfirmOpen"
  title="Delete Formula"
  size="md"
  @update:model-value="emit('update:formulaDeleteConfirmOpen', $event)"
>        <p class="text-sm text-gray-700 dark:text-gray-300">
          Are you sure you want to delete this formula? This change will be saved immediately.
        </p>
        <template #footer>
          <AppButton type="button" variant="secondary" @click="emit('update:formulaDeleteConfirmOpen', false)"
            >Cancel</AppButton
          >
          <AppButton type="button" variant="danger" @click="emit('confirm-remove-rule')"
            >Delete Formula</AppButton
          >
        </template>
      </AppTeleport>

</template>
