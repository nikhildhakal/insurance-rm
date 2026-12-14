<script setup>
import { computed } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import PolicyAgeInput from '@/components/policies/PolicyAgeInput.vue'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      enabled: false,
      table_field_key: '',
      age_field_key: '',
      sum_insured_field_key: '',
      bands: [],
    }),
  },
  tableFields: { type: Array, default: () => [] },
  saving: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'save'])
const ageGroupRate = computed(() => ({
  enabled: false,
  table_field_key: '',
  age_field_key: '',
  sum_insured_field_key: '',
  bands: [],
  ...props.modelValue,
}))

const ageGroupTableFields = computed(() =>
  props.tableFields.filter(
    (field) =>
      field.control === 'table' &&
      (field.columns || []).some((column) => !column.hidden && column.control === 'age') &&
      (field.columns || []).some(
        (column) =>
          !column.hidden &&
          column.control === 'input' &&
          (column.type === 'number' || column.numeric),
      ),
  ),
)
const selectedAgeGroupTable = computed(() =>
  ageGroupTableFields.value.find((field) => field.value === ageGroupRate.value.table_field_key),
)
const ageGroupAgeColumns = computed(() =>
  (selectedAgeGroupTable.value?.columns || []).filter(
    (column) => !column.hidden && column.control === 'age',
  ),
)
const ageGroupSumInsuredColumns = computed(() =>
  (selectedAgeGroupTable.value?.columns || []).filter(
    (column) =>
      !column.hidden &&
      column.control === 'input' &&
      (column.type === 'number' || column.numeric),
  ),
)

function updateAgeGroupRate(patch) {
  emit('update:modelValue', { ...ageGroupRate.value, ...patch })
}

function updateAgeGroupTable(value) {
  updateAgeGroupRate({
    table_field_key: value,
    age_field_key: '',
    sum_insured_field_key: '',
  })
}

function updateAgeGroupBand(index, key, value) {
  const bands = ageGroupRate.value.bands.map((band, bandIndex) =>
    bandIndex === index ? { ...band, [key]: value } : band,
  )
  updateAgeGroupRate({ bands })
}

function addAgeGroupBand() {
  updateAgeGroupRate({
    bands: [
      ...ageGroupRate.value.bands,
      {
        label: '',
        min_age: { years: '', months: '', days: '' },
        max_age: { years: '', months: '', days: '' },
        rate: '',
      },
    ],
  })
}

function removeAgeGroupBand(index) {
  updateAgeGroupRate({
    bands: ageGroupRate.value.bands.filter((_, bandIndex) => bandIndex !== index),
  })
}

function ageDays(age) {
  if (!age || typeof age !== 'object') return null
  const values = ['years', 'months', 'days'].map((unit) => {
    const raw = age[unit]
    if (raw === '' || raw === null || raw === undefined) return 0
    const value = Number(raw)
    return Number.isInteger(value) && value >= 0 ? value : null
  })
  if (
    values.includes(null) ||
    !['years', 'months', 'days'].some((unit) => age[unit] !== '' && age[unit] != null)
  ) {
    return null
  }
  return values[0] * 365 + values[1] * 30 + values[2]
}

function save() {
  if (ageGroupRate.value.enabled) {
    if (
      !selectedAgeGroupTable.value ||
      !ageGroupAgeColumns.value.some((column) => column.value === ageGroupRate.value.age_field_key) ||
      !ageGroupSumInsuredColumns.value.some(
        (column) => column.value === ageGroupRate.value.sum_insured_field_key,
      )
    ) {
      toast.error('Select a table, age column, and sum insured column for age-wise premium.')
      return
    }
    if (!ageGroupRate.value.bands.length) {
      toast.error('Add at least one age range and rate.')
      return
    }
    const bands = ageGroupRate.value.bands.map((band) => ({
      min: ageDays(band.min_age),
      max: ageDays(band.max_age),
      rate:
        band.rate === '' || band.rate === null || band.rate === undefined
          ? null
          : Number(band.rate),
    }))
    if (
      bands.some(
        (band) =>
          band.min === null ||
          band.max === null ||
          band.min > band.max ||
          !Number.isFinite(band.rate) ||
          band.rate < 0 ||
          band.rate > 100,
      )
    ) {
      toast.error('Each age range needs valid minimum and maximum ages and a rate from 0 to 100%.')
      return
    }
    const sortedBands = bands.slice().sort((a, b) => a.min - b.min)
    if (sortedBands.some((band, index) => index > 0 && band.min <= sortedBands[index - 1].max)) {
      toast.error('Age ranges must not overlap.')
      return
    }
  }
  emit('save', ageGroupRate.value)
}
</script>

<template>
  <AppCard title="Age-wise Premium Rate">
    <div class="space-y-3">
      <label class="flex items-start gap-2">
        <input
          type="checkbox"
          class="mt-1 h-4 w-4 accent-sky-600"
          :checked="ageGroupRate.enabled"
          @change="updateAgeGroupRate({ enabled: $event.target.checked })"
        />
        <span>
          <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100">Enable age-wise premium summary</span>
          <span class="block text-xs text-gray-500">Group the table's sum insured by age range and apply each configured rate.</span>
        </span>
      </label>
      <template v-if="ageGroupRate.enabled">
        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">
          Livestock table
          <select
            :value="ageGroupRate.table_field_key"
            class="mt-1 h-8 w-full rounded-md border border-gray-300 bg-white px-2 text-sm dark:border-gray-600 dark:bg-gray-800"
            @change="updateAgeGroupTable($event.target.value)"
          >
            <option value="">Select a table</option>
            <option v-for="field in ageGroupTableFields" :key="field.value" :value="field.value">
              {{ field.label || field.value }}
            </option>
          </select>
        </label>
        <div class="grid gap-2 sm:grid-cols-2">
          <label class="text-xs font-medium text-gray-600 dark:text-gray-300">
            Age column
            <select
              :value="ageGroupRate.age_field_key"
              class="mt-1 h-8 w-full rounded-md border border-gray-300 bg-white px-2 text-sm dark:border-gray-600 dark:bg-gray-800"
              @change="updateAgeGroupRate({ age_field_key: $event.target.value })"
            >
              <option value="">Select age</option>
              <option v-for="column in ageGroupAgeColumns" :key="column.value" :value="column.value">
                {{ column.label || column.value }}
              </option>
            </select>
          </label>
          <label class="text-xs font-medium text-gray-600 dark:text-gray-300">
            Sum insured column
            <select
              :value="ageGroupRate.sum_insured_field_key"
              class="mt-1 h-8 w-full rounded-md border border-gray-300 bg-white px-2 text-sm dark:border-gray-600 dark:bg-gray-800"
              @change="updateAgeGroupRate({ sum_insured_field_key: $event.target.value })"
            >
              <option value="">Select sum insured</option>
              <option
                v-for="column in ageGroupSumInsuredColumns"
                :key="column.value"
                :value="column.value"
              >
                {{ column.label || column.value }}
              </option>
            </select>
          </label>
        </div>
        <div class="space-y-2">
          <div
            v-for="(band, index) in ageGroupRate.bands"
            :key="index"
            class="space-y-2 rounded-md border border-gray-200 p-2 dark:border-gray-700"
          >
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">Age range {{ index + 1 }}</span>
              <button
                type="button"
                class="text-xs text-red-600 hover:text-red-500"
                @click="removeAgeGroupBand(index)"
              >
                Remove
              </button>
            </div>
            <div class="grid gap-2 sm:grid-cols-2">
              <PolicyAgeInput
                label="From (inclusive)"
                :model-value="band.min_age"
                @update:model-value="updateAgeGroupBand(index, 'min_age', $event)"
              />
              <PolicyAgeInput
                label="To (inclusive)"
                :model-value="band.max_age"
                @update:model-value="updateAgeGroupBand(index, 'max_age', $event)"
              />
            </div>
            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">
              Display label
              <AppInput
                :model-value="band.label"
                placeholder="For example: 1 month to 3 months"
                @update:model-value="updateAgeGroupBand(index, 'label', $event)"
              />
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-300">
              Rate %
              <AppInput
                :model-value="band.rate"
                type="number"
                min="0"
                max="100"
                step="0.01"
                class="w-28"
                @update:model-value="updateAgeGroupBand(index, 'rate', $event)"
              />
            </label>
          </div>
          <button
            type="button"
            class="rounded-md border border-sky-300 px-2 py-1 text-xs font-medium text-sky-700 hover:bg-sky-50 dark:border-sky-700 dark:text-sky-300 dark:hover:bg-sky-950/30"
            @click="addAgeGroupBand"
          >
            Add age range
          </button>
        </div>
        <p class="text-xs text-gray-500">Ranges use 365 days per year and 30 days per month. Rows outside configured ranges are shown without a premium.</p>
      </template>
      <div class="flex justify-end border-t border-gray-200 pt-3 dark:border-gray-700">
        <AppButton variant="primary" :loading="saving" @click="save">Save Age-wise Rates</AppButton>
      </div>
    </div>
  </AppCard>
</template>
