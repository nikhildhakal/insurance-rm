<script setup>
import { computed } from 'vue'
import { Select as VueSelect } from 'vue3-select-component'
import 'vue3-select-component/styles'

const props = defineProps({
  modelValue: { type: [String, Number, Array], default: null },
  label: String,
  options: { type: Array, required: true },
  optionLabel: { type: String, default: 'label' },
  optionValue: { type: String, default: 'value' },
  placeholder: String,
  searchPlaceholder: { type: String, default: 'Search...' },
  required: Boolean,
  disabled: Boolean,
  error: String,
  hint: String,
  size: { type: String, default: 'sm' },
  multiple: Boolean,
  searchable: { type: Boolean, default: true },
  clearable: Boolean,
  loading: Boolean,
  sortOptions: { type: Boolean, default: true },
  closeOnSelect: { default: null },
  // Optional (option, search) => boolean; the select's own label filter is used when unset.
  filterBy: { type: Function, default: undefined },
  // Marks empty required fields with an amber border. Set to false to turn off.
  highlightRequired: { type: Boolean, default: true },
})

const emit = defineEmits(['update:modelValue', 'blur', 'search'])

const optionText = (option) => option?.[props.optionLabel] ?? option?.label ?? ''
const optionKey = (option) => option?.[props.optionValue] ?? option?.value

const normalizedOptions = computed(() => {
  const options = props.options
    .flatMap((option) => (Array.isArray(option?.options) ? option.options : [option]))
    .filter((option) => option && !option.hidden)
    .map((option) => ({
      label: String(optionText(option)),
      value: String(optionKey(option) ?? ''),
      disabled: Boolean(option.disabled),
    }))

  return props.sortOptions
    ? options.sort((a, b) =>
        a.label.localeCompare(b.label, undefined, { numeric: true, sensitivity: 'base' }),
      )
    : options
})

// The select calls filterBy(option, label, search); our prop takes (option, search).
const selectFilterBy = computed(() =>
  props.filterBy ? (option, label, search) => props.filterBy(option, search) : undefined,
)

const normalizedModelValue = computed(() => {
  if (props.multiple) {
    return Array.isArray(props.modelValue) ? props.modelValue.map(String) : []
  }

  return props.modelValue === null || props.modelValue === undefined || props.modelValue === ''
    ? null
    : String(props.modelValue)
})

const isEmptyRequired = computed(
  () =>
    props.highlightRequired &&
    props.required &&
    !props.disabled &&
    (props.multiple ? normalizedModelValue.value.length === 0 : normalizedModelValue.value === null),
)

function updateModelValue(value) {
  if (props.multiple) {
    emit('update:modelValue', Array.isArray(value) ? value.map(String) : [])
    return
  }

  emit('update:modelValue', value === null || value === undefined ? '' : String(value))
}
</script>

<template>
  <div class="min-w-0 w-full">
    <label v-if="label" class="mb-0.5 block text-xs font-medium text-gray-700 dark:text-gray-300">
      {{ label }}<span v-if="required" class="ml-0.5 font-bold text-red-400">*</span>
    </label>
    <!--
      VueSelect applies `required` to its search input. That input is cleared
      after choosing an option, so native form validation incorrectly reports
      a required-field error even when the component has a selected value.
      Keep the required state for our UI and accessibility, but do not use
      native validation on the search input.
    -->
    <VueSelect
      :model-value="normalizedModelValue"
      :options="normalizedOptions"
      :multiple="multiple"
      :searchable="searchable"
      :clearable="clearable"
      :loading="loading"
      :close-on-select="closeOnSelect"
      :filter-by="selectFilterBy"
      :avoid-collisions="true"
      :side-flip="true"
      :placeholder="searchPlaceholder"
      :aria-required="required || undefined"
      :disabled="disabled"
      :aria-invalid="Boolean(error)"
      :class="[
        'app-select-control',
        size === 'sm' ? 'app-select-control--sm' : 'app-select-control--md',
        isEmptyRequired && 'app-select-control--required',
        error && 'app-select-control--error',
      ]"
      @update:model-value="updateModelValue"
      @search="emit('search', $event)"
      @menu-closed="emit('blur')"
    />
    <p v-if="error" class="mt-0.5 text-xs text-red-600 dark:text-red-400">{{ error }}</p>
    <p v-else-if="hint" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ hint }}</p>
  </div>
</template>

<style>
/* ---------- Base (light) ---------- */
.app-select-control {
  --vs-border: 1px solid #9ca3af;              /* gray-400: clearly visible */
  --vs-border-radius: 0.375rem;                /* matches AppInput rounded-md */
  --vs-font-size: 0.875rem;                   /* 13px */
  --vs-text-color: #111827;
  --vs-placeholder-color: #9ca3af;
  --vs-background-color: #fff;
  --vs-disabled-background-color: #f3f4f6;
  --vs-outline-width: 1px;
  --vs-outline-color: #4f46e5;                 /* indigo-600, muted */
  --vs-option-selected-background-color: #c7d2fe;
  --vs-option-focused-background-color: #e0e7ff;
  transition: --vs-background-color 150ms;
}

.app-select-control:hover:not(:focus-within) {
  --vs-border: 1px solid #6b7280;              /* gray-500 */
}

/* Active field: soft tinted background */
.app-select-control:focus-within {
  --vs-border: 1px solid #4f46e5;
  --vs-background-color: #eef2ff;              /* indigo-50 */
}

/* ---------- Sizes ---------- */
.app-select-control--sm {
  --vs-min-height: 36px;
  --vs-padding-y: 0.25rem;
  --vs-padding-x: 0.625rem;
}

.app-select-control--md {
  --vs-min-height: 36px;
  --vs-padding-y: 0.3125rem;
  --vs-padding-x: 0.75rem;
}

/* ---------- States ---------- */
/* Required + empty: muted amber border */
.app-select-control--required:not(:focus-within) {
  --vs-border: 1px solid #d97706;              /* amber-600 */
}

.app-select-control--error,
.app-select-control--error:not(:focus-within) {
  --vs-border: 1px solid #dc2626;
  --vs-outline-color: #dc2626;
}

/* ---------- Dropdown menu (rendered in a popover) ---------- */
[data-select-popover] {
  --vs-menu-height: 240px !important;
  --vs-option-focused-background-color: var(--vs-menu-background-color);
  --vs-option-selected-background-color: #c7d2fe;
}

/* ---------- Dark ---------- */
.dark .app-select-control,
.dark [data-select-popover] {
  --vs-border: 1px solid #4b5563;              /* gray-600 */
  --vs-text-color: #f3f4f6;
  --vs-placeholder-color: #6b7280;
  --vs-background-color: #1f2937;
  --vs-disabled-background-color: #111827;
  --vs-menu-background-color: #1f2937;
  --vs-option-hover-background-color: #374151;
  --vs-option-focused-background-color: #1f2937;
  --vs-option-selected-background-color: #3730a3;
  --vs-option-disabled-background-color: #111827;
}

.dark .app-select-control {
  --vs-outline-color: #818cf8;                 /* indigo-400 */
}

.dark .app-select-control:hover:not(:focus-within) {
  --vs-border: 1px solid #6b7280;
}

.dark .app-select-control:focus-within {
  --vs-border: 1px solid #818cf8;
  --vs-background-color: #1e2440;              /* dark indigo tint */
}

.dark .app-select-control--required:not(:focus-within) {
  --vs-border: 1px solid #b45309;              /* amber-700 */
}

.dark .app-select-control--error,
.dark .app-select-control--error:not(:focus-within) {
  --vs-border: 1px solid #ef4444;
  --vs-outline-color: #ef4444;
}
</style>
