<script setup>
import { watchEffect } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'

const props = defineProps({
  modelValue: { type: Object, required: true },
  fieldOptions: { type: Array, default: () => [] },
  premiumFieldOptions: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue'])

function patch(p) {
  emit('update:modelValue', { ...props.modelValue, ...p })
}

// Default premium source to the last row in Risk & Premium Rate Setup
// (e.g. "Total Premium (USD)") if nothing chosen yet.
watchEffect(() => {
  if (!props.modelValue.premium_source_field && props.premiumFieldOptions.length) {
    patch({ premium_source_field: props.premiumFieldOptions[props.premiumFieldOptions.length - 1].value })
  }
})
</script>

<template>
  <div class="space-y-3 rounded-md border border-dashed border-sky-300 p-3">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
      <AppSelect
        :model-value="modelValue.row_count_field || ''"
        label="Row Count Field (No. of Installments)"
        :options="fieldOptions"
        @update:model-value="patch({ row_count_field: $event })"
      />
        <AppSelect
      :model-value="modelValue.premium_source_field || ''"
      label="Total Premium Field (to split across installments)"
      :options="premiumFieldOptions"
      @update:model-value="patch({ premium_source_field: $event })"
    />
       <AppSelect
      :model-value="modelValue.type_installment_field || ''"
      label="Type of Installment Field"
      :options="fieldOptions"
      @update:model-value="patch({ type_installment_field: $event })"
    />
    <label class="flex items-center gap-2 text-xs font-medium">
      <input
        type="checkbox"
        :checked="modelValue.show_exchange_rate"
        @change="patch({ show_exchange_rate: $event.target.checked })"
      />
      Show Exchange Rate Column (e.g. Aviation — foreign currency)
    </label>
    </div>
    </div>
</template>