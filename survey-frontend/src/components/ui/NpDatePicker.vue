<template>
  <div class="w-full">
    <label v-if="label" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
      {{ label }}<span v-if="required" class="ml-0.5 font-bold text-red-400">*</span>
    </label>
    <input
      ref="inputEl"
      type="text"
      :class="inputClasses"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      :readonly="false"
      inputmode="numeric"
      maxlength="10"
      @input="updateManualDate"
      @focus="alignPickerToInput"
      @blur="emit('blur')"
    />
    <p
      v-if="localError"
      class="mt-1 flex items-center gap-1 text-xs text-red-500 dark:text-red-400"
    >
      <AlertCircle class="h-3 w-3 flex-shrink-0" /> {{ localError }}
    </p>
    <p v-else-if="hint" class="mt-1 text-xs text-gray-400 dark:text-gray-500">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { AlertCircle } from 'lucide-vue-next'
import { bsDisplayFormat, formatDateOrEmpty } from '@/lib/dateFormats'

// The plugin has no bundler entry point ("main" is empty in its package.json),
// so it must be imported by its exact versioned filename. Check
// node_modules/@sajanm/nepali-date-picker/dist/ after installing/upgrading
// and update this path if the version number changes.
import '@sajanm/nepali-date-picker/dist/nepali.datepicker.v5.0.6.min.css'
import '@sajanm/nepali-date-picker/dist/nepali.datepicker.v5.0.6.min.js'

// Importing the JS file patches HTMLElement.prototype with a
// .nepaliDatePicker() method as a side effect — that's why this wrapper
// grabs the input via a ref and calls it directly, rather than the
// plugin being a real Vue component.

const props = defineProps({
  modelValue: { type: String, default: '' }, // BS date, e.g. "2082-05-30"
  label: String,
  placeholder: { type: String, default: 'Select Date (BS)' },
  required: Boolean,
  disabled: Boolean,
  error: String,
  hint: String,
  size: { type: String, default: 'sm' },
  inputClass: { type: String, default: '' },
  rules: { type: Array, default: () => [] },
  options: { type: Object, default: () => ({}) }, // passed straight to the plugin
})

const emit = defineEmits(['update:modelValue', 'close', 'blur'])

const inputEl = ref(null)
const pickerInstance = ref(null)
const fmtTokens = () => bsDisplayFormat().match(/YYYY|MM|DD/g)
const fmtSep = () => bsDisplayFormat().match(/[/-]/)[0]
// Stored value (YYYY-MM-DD / YYYY/MM/DD) -> admin-configured display format.
const displayBsDate = (value) => formatDateOrEmpty(value, 'bs') || String(value || '')
// Text typed/emitted in the configured display format -> stored YYYY-MM-DD.
const storedBsDate = (value) => {
  const text = String(value || '')
  const parts = text.split(/[-/]/)
  if (parts.length !== 3 || parts.some((p) => !/^\d+$/.test(p))) return text
  // Plugin output (always YYYY/MM/DD) and typed values in the display format both end up here.
  const order = /^\d{4}$/.test(parts[0]) ? ['YYYY', 'MM', 'DD'] : fmtTokens()
  const get = (t) => parts[order.indexOf(t)]
  return `${get('YYYY')}-${get('MM').padStart(2, '0')}-${get('DD').padStart(2, '0')}`
}

function updateManualDate(event) {
  const digits = String(event.target.value || '').replace(/\D/g, '').slice(0, 8)
  const sizes = fmtTokens().map((t) => (t === 'YYYY' ? 4 : 2))
  const groups = []
  let i = 0
  for (const size of sizes) {
    if (i >= digits.length) break
    groups.push(digits.slice(i, i + size))
    i += size
  }
  let formatted = groups.join(fmtSep())
  if (groups.length < 3 && groups.at(-1)?.length === sizes[groups.length - 1]) formatted += fmtSep()
  event.target.value = formatted

  const value = storedBsDate(formatted)
  if (/^\d{4}-\d{2}-\d{2}$/.test(value)) emit('update:modelValue', value)
  else if (!formatted) emit('update:modelValue', '')
}

const localError = computed(() => {
  if (props.error) return props.error
  if (!props.modelValue) return ''

  for (const rule of props.rules) {
    const result = rule(props.modelValue)
    if (result !== true) return result
  }

  return ''
})

const inputClasses = computed(() => [
  'nepali-date-input w-full rounded-xl border bg-white-50 text-gray-900 dark:bg-gray-800 dark:text-gray-100',
  'transition-colors focus:border-transparent focus:outline-none focus:ring-2 focus:ring-indigo-500',
  'placeholder:text-gray-400 dark:placeholder:text-gray-500',
  'disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400 dark:disabled:bg-gray-900',
  localError.value
    ? 'border-red-400 focus:ring-red-500 dark:border-red-600'
    : 'border-gray-300 dark:border-gray-700',
  props.size === 'sm' ? 'px-3 py-2 text-sm' : 'px-4 py-2.5 text-sm',
  props.disabled ? 'cursor-not-allowed' : 'cursor-pointer',
  props.inputClass,
])

function alignPickerToInput() {
  requestAnimationFrame(() => {
    const input = inputEl.value
    const picker = pickerInstance.value?.datePickerDiv
    const currentTop = Number.parseFloat(picker?.style.top)
    if (!input || !picker || !Number.isFinite(currentTop)) return

    const inputRect = input.getBoundingClientRect()
    const pickerRect = picker.getBoundingClientRect()

    if (pickerRect.top >= inputRect.bottom) {
      picker.style.top = `${currentTop - (pickerRect.top - inputRect.bottom)}px`
    } else if (pickerRect.bottom <= inputRect.top) {
      picker.style.top = `${currentTop + (inputRect.top - pickerRect.bottom)}px`
    }
  })
}

onMounted(() => {
  if (props.modelValue) inputEl.value.value = displayBsDate(props.modelValue)

  pickerInstance.value = inputEl.value.nepaliDatePicker({
    onSelect(selected) {
      // selected is a single {value, year, month, day} object normally,
      // or an array of them when options.multiple / options.range is true.
      const value = Array.isArray(selected)
        ? selected.map((d) => storedBsDate(d.value)).join(', ')
        : storedBsDate(selected.value)
      emit('update:modelValue', value)
    },
    onClose(selectedDates) {
      emit('close', selectedDates)
    },
    ...props.options,
    // Always this format, whatever options are passed: values are stored as YYYY/MM/DD.
    dateFormat: 'YYYY/MM/DD',
  })
})

// Keep the native input in sync if the parent changes modelValue externally
watch(
  () => props.modelValue,
  (val) => {
    if (inputEl.value && inputEl.value.value !== displayBsDate(val)) {
      inputEl.value.value = displayBsDate(val)
    }
  },
)

onBeforeUnmount(() => {
  // The plugin's cleanup API: calling it again with "destroy" removes
  // its listeners and DOM nodes for this input.
  inputEl.value?.nepaliDatePicker('destroy')
})
</script>
