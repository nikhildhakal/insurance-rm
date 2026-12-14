<script setup>
import AppSelect from '@/components/ui/AppSelect.vue'

defineOptions({ inheritAttrs: false })

defineProps({
  modelValue: { type: Array, default: () => [] },
  label: String,
  options: { type: Array, required: true },
  optionLabel: { type: String, default: 'label' },
  optionValue: { type: String, default: 'value' },
  placeholder: String,
  required: Boolean,
  disabled: Boolean,
  error: String,
  hint: String,
  size: { type: String, default: 'sm' },
  searchable: { type: Boolean, default: true },
  clearable: Boolean,
  loading: Boolean,
})

const emit = defineEmits(['update:modelValue', 'blur'])
</script>

<template>
  <AppSelect
    v-bind="$attrs"
    :model-value="modelValue"
    :label="label"
    :options="options"
    :option-label="optionLabel"
    :option-value="optionValue"
    :placeholder="placeholder"
    :required="required"
    :disabled="disabled"
    :error="error"
    :hint="hint"
    :size="size"
    :searchable="searchable"
    :clearable="clearable"
    :loading="loading"
    :close-on-select="false"
    multiple
    @update:model-value="emit('update:modelValue', $event)"
    @blur="emit('blur')"
  />
</template>
