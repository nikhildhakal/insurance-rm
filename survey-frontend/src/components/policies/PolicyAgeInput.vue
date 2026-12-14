<script setup>
import AppInput from '@/components/ui/AppInput.vue'

const props = defineProps({
  modelValue: { type: [Object, String, Number], default: () => ({}) },
  label: { type: String, default: '' },
  required: { type: Boolean, default: false },
  readonly: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])
const units = [
  { key: 'years', label: 'Years' },
  { key: 'months', label: 'Months' },
  { key: 'days', label: 'Days' },
]

function valueFor(unit) {
  if (!props.modelValue || typeof props.modelValue !== 'object') return ''
  return props.modelValue[unit] ?? ''
}

function updateUnit(unit, value) {
  const current = props.modelValue && typeof props.modelValue === 'object' ? props.modelValue : {}
  emit('update:modelValue', { ...current, [unit]: value })
}
</script>

<template>
  <div class="min-w-36">
    <p v-if="label" class="mb-0.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ label }}<span v-if="required" class="ml-0.5 font-bold text-red-400">*</span></p>
    <div class="grid min-w-36 grid-cols-3 gap-1">
      <label v-for="unit in units" :key="unit.key" class="flex min-w-0 flex-col items-center">
        <AppInput
          :model-value="valueFor(unit.key)"
          type="number"
          input-mode="numeric"
          input-class="!px-1 text-right"
          size="sm"
          :required="required"
          :readonly="readonly"
          :disabled="disabled"
          @update:model-value="updateUnit(unit.key, $event)"
        />
        <span class="mb-0.5 text-[10px] text-gray-500 dark:text-gray-400">{{ unit.label }}</span>
      </label>
    </div>
  </div>
</template>
