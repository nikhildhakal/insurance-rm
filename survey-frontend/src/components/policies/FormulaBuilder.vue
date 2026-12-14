<script setup>
import { ref } from 'vue'
import LookupFormula from './LookupFormula.vue'
import StandardFormula from './StandardFormula.vue'
import FormulaModal from './FormulaModal.vue'

defineProps({
  isMarineInsuranceClass: { type: Boolean, default: false },
  isTravelInsuranceProduct: { type: Boolean, default: false },
  lookupFormulaRules: { type: Array, default: () => [] },
  policyFieldOptions: { type: Array, default: () => [] },
  marineGoodsOptions: { type: Array, default: () => [] },
  formulaSections: { type: Array, default: () => [] },
  formulaDetailRows: { type: Array, default: () => [] },
  customFormulaRules: { type: Array, default: () => [] },
  formulaLinkFieldOptions: { type: Array, default: () => [] },
  saveLoading: { type: Boolean, default: false },
  formulaModalOpen: { type: Boolean, default: false },
  customFormulaDraft: { type: Object, required: true },
  formulaBuilderHelpOpen: { type: Boolean, default: false },
formulaDeleteConfirmOpen: { type: Boolean, default: false },
})

const emit = defineEmits([
  'add-lookup-rule',
  'patch-lookup-config',
  'rename-lookup-rule',
  'remove-lookup-rule',
  'open-modal',
  'help',
  'scroll-to',
  'remove-rule',
  'add-tier',
  'remove-tier',
  'patch-rule',
  'patch-config',
  'patch-tier',
  'save',
  'update:formulaModalOpen',
  'close-modal',
  'add-draft-tier',
  'remove-draft-tier',
  'add-draft-direct-value-row',
  'remove-draft-direct-value-row',
  'save-draft',
  'update:formulaBuilderHelpOpen',
'update:formulaDeleteConfirmOpen',
'confirm-remove-rule',
])

const formulaSubTab = ref('standard')
</script>

<template>
  <div class="space-y-4">
    <div v-if="isMarineInsuranceClass" class="flex gap-2 rounded-lg bg-gray-100 p-1 dark:bg-gray-900 w-fit">
      <button
        type="button"
        class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
        :class="formulaSubTab === 'standard' ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300' : 'text-gray-500'"
        @click="formulaSubTab = 'standard'"
      >
        Standard Formulas
      </button>
      <button
        type="button"
        class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
        :class="formulaSubTab === 'lookup' ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300' : 'text-gray-500'"
        @click="formulaSubTab = 'lookup'"
      >
        Goods Rate Lookup
      </button>
    </div>

    <LookupFormula
      v-if="isMarineInsuranceClass && formulaSubTab === 'lookup'"
      :rules="lookupFormulaRules"
      :builder-fields="policyFieldOptions"
      :marine-goods-options="marineGoodsOptions"
      @add="emit('add-lookup-rule', $event)"
      @patch-config="(...args) => emit('patch-lookup-config', ...args)"
      @rename="(...args) => emit('rename-lookup-rule', ...args)"
      @remove="emit('remove-lookup-rule', $event)"
      @save="emit('save')"
    />

    <StandardFormula
      v-else
      :formula-sections="formulaSections"
      :formula-detail-rows="formulaDetailRows"
      :custom-formula-rules="customFormulaRules"
      :linked-field-options="formulaLinkFieldOptions"
      :is-travel-insurance-product="isTravelInsuranceProduct"
      :condition-field-options="policyFieldOptions"
      :save-loading="saveLoading"
      @open-modal="emit('open-modal')"
      @help="emit('help')"
      @scroll-to="emit('scroll-to', $event)"
      @remove-rule="emit('remove-rule', $event)"
      @add-tier="(...args) => emit('add-tier', ...args)"
      @remove-tier="(...args) => emit('remove-tier', ...args)"
      @patch-rule="(...args) => emit('patch-rule', ...args)"
      @patch-config="(...args) => emit('patch-config', ...args)"
      @patch-tier="(...args) => emit('patch-tier', ...args)"
      @save="emit('save')"
    />
<FormulaModal
  :model-value="formulaModalOpen"
  :custom-formula-draft="customFormulaDraft"
  :formula-link-field-options="formulaLinkFieldOptions"
  :condition-field-options="policyFieldOptions"
  :is-travel-insurance-product="isTravelInsuranceProduct"
  :formula-builder-help-open="formulaBuilderHelpOpen"
  :formula-delete-confirm-open="formulaDeleteConfirmOpen"
  :inline="true"
  @update:model-value="emit('update:formulaModalOpen', $event)"
  @close="emit('close-modal')"
  @add-tier="emit('add-draft-tier')"
  @remove-tier="emit('remove-draft-tier', $event)"
  @add-direct-value-row="emit('add-draft-direct-value-row')"
  @remove-direct-value-row="emit('remove-draft-direct-value-row', $event)"
  @save="emit('save-draft')"
  @update:formula-builder-help-open="emit('update:formulaBuilderHelpOpen', $event)"
  @update:formula-delete-confirm-open="emit('update:formulaDeleteConfirmOpen', $event)"
  @confirm-remove-rule="emit('confirm-remove-rule')"
/>
  </div>
</template>
