<template>
  <div class="space-y-4 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3 sm:p-4 shadow-sm">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">{{ title }}</h3>
    </div>

    <div class="overflow-x-auto border rounded-lg border-gray-200 dark:border-gray-700">
      <table class="w-full min-w-[920px] text-xs text-left border-collapse">
        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 uppercase font-bold border-b border-gray-200 dark:border-gray-700">
          <tr>
            <th class="px-3 py-2 w-12 text-center border-r border-gray-200 dark:border-gray-700">S.No.</th>
            <th class="px-3 py-2 w-32 border-r border-gray-200 dark:border-gray-700">Bill No</th>
            <th class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">Item Name</th>
            <th class="px-3 py-2 w-20 text-center border-r border-gray-200 dark:border-gray-700">Qty</th>
            <th class="px-3 py-2 w-28 text-right border-r border-gray-200 dark:border-gray-700">Rate</th>
            <th class="px-3 py-2 w-32 text-right border-r border-gray-200 dark:border-gray-700">Claimed Amt</th>
            <th class="px-3 py-2 w-32 text-right border-r border-gray-200 dark:border-gray-700">Assessed Amt</th>
            <th class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">Remarks</th>
            <th class="px-3 py-2 w-16 text-center"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr v-for="(item, index) in localItems" :key="item.id || index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
            <td class="px-3 py-2 text-center text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">{{ index + 1 }}</td>
            <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-gray-100">{{ item.bill_no }}</td>
            <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-gray-100">{{ item.item_name }}</td>
            <td class="px-3 py-2 text-center border-r border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-gray-100">{{ formatDisplayValue(item.quantity) }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-medium text-gray-900 dark:text-gray-100">{{ formatCurrency(item.rate) }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 bg-gray-50/30 dark:bg-gray-800/30 font-medium text-gray-900 dark:text-gray-100">
              {{ formatCurrency(item.claimed_amount) }}
            </td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700">
              <input
                :value="formatDisplayValue(item.assessed_amount)"
                type="number"
                step="1"
                class="w-full bg-transparent border-none focus:ring-0 p-0 text-xs text-right font-semibold text-indigo-600 dark:text-indigo-400"
                @input="handleAssessedInput(item, $event.target.value)"
              />
            </td>
            <td class="px-3 py-2 border-r border-gray-200 dark:border-gray-700">
              <input v-model="item.remarks" type="text" class="w-full bg-transparent border-none focus:ring-0 p-0 text-xs text-gray-700 dark:text-gray-300" placeholder="Remarks" />
            </td>
            <td class="px-3 py-2 text-center">
              <button 
                @click="openHistory(item.item_name)"
                class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-bold hover:underline transition-all"
              >
                help
              </button>
            </td>
          </tr>

          <!-- Summary Rows -->
          <tr class="bg-gray-50/50 dark:bg-gray-800/50 font-bold border-t-2 border-gray-200 dark:border-gray-700 dark:text-gray-200">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 uppercase">Sub-Total</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700">{{ formatCurrency(totalClaimed) }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700">{{ formatCurrency(totalAssessed) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr v-if="hasDepreciation" class="text-red-600 dark:text-red-400 bg-red-50/30 dark:bg-red-900/10">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold uppercase">
              Depreciation (%)
              <span class="ml-2 text-center text-xs font-bold">{{ settings.depreciation_percentage }}%</span>
            </td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700"></td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold">{{ formatCurrency(depreciationAmount) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr v-if="hasDepreciation" class="bg-gray-50/50 dark:bg-gray-800/50 font-bold dark:text-gray-200">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 uppercase">Sub-Total</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700"></td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 border-t border-dashed border-gray-300 dark:border-gray-600">{{ formatCurrency(afterDepreciation) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr v-if="hasSalvage" class="bg-pink-50/30 dark:bg-pink-900/10 dark:text-pink-400">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold uppercase">
              Salvage(%)
              <input v-model.number="settings.salvage_percentage" type="number" class="w-12 bg-transparent border-b border-pink-200 dark:border-pink-900 focus:outline-none focus:border-pink-500 ml-2 text-center text-xs" />
            </td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700"></td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold">{{ formatCurrency(salvageAmount) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr v-if="hasSalvage" class="bg-gray-50/50 dark:bg-gray-800/50 font-bold dark:text-gray-200">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 uppercase">Sub-total</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700"></td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 border-t border-dashed border-gray-300 dark:border-gray-600">{{ formatCurrency(afterSalvage) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr v-if="hasTaxType" class="bg-gray-50/50 dark:bg-gray-800/50 font-bold dark:text-gray-200">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold uppercase">
              Select Tax Type:
              <select v-model="settings.tax_type" class="bg-emerald-100 dark:bg-emerald-900/40 border-none rounded py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300 focus:ring-0 ml-2">
                  <option value="PAN">PAN</option>
                  <option value="VAT (13%)">VAT (13%)</option>
              </select>
            </td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold text-gray-600 dark:text-gray-400">{{ formatCurrency(taxAmountOnClaimed) }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 font-bold text-gray-600 dark:text-gray-400">{{ formatCurrency(taxAmountOnAssessed) }}</td>
            <td colspan="2"></td>
          </tr>

          <tr class="bg-indigo-50/30 dark:bg-indigo-900/10 font-bold text-sm">
            <td colspan="5" class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 uppercase dark:text-gray-200">Total - {{ sectionSuffix }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 text-indigo-700 dark:text-indigo-400">{{ formatCurrency(totalClaimedFinal) }}</td>
            <td class="px-3 py-2 text-right border-r border-gray-200 dark:border-gray-700 text-indigo-700 dark:text-indigo-400">{{ formatCurrency(totalAssessedFinal) }}</td>
            <td colspan="2"></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-end">
      <button @click="submit" :disabled="loading" class="px-6 py-1.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-xs font-bold transition-all shadow-sm">
        <span v-if="loading">Saving...</span>
        <span v-else>Submit Section</span>
      </button>
    </div>

    <ItemHistoryModal 
        :is-open="isHistoryModalOpen" 
        :item-name="selectedItemName"
        :client-id="props.clientId"
        @close="isHistoryModalOpen = false" 
    />
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { toast } from 'vue-sonner'
import ItemHistoryModal from './ItemHistoryModal.vue'

const props = defineProps({
  title: String,
  items: Array,
  hasDepreciation: Boolean,
  hasSalvage: Boolean,
  hasTaxType: { type: Boolean, default: true },
  sectionSuffix: { type: String, default: 'B' },
  loading: Boolean,
  clientId: [String, Number],
  initialDepreciation: { type: Number, default: 0 },
  initialSalvage: { type: Number, default: 0 },
  initialTaxType: { type: String, default: 'PAN' }
})

const emit = defineEmits(['save'])

const localItems = ref([])
const isHistoryModalOpen = ref(false)
const selectedItemName = ref('')

const settings = ref({
  depreciation_percentage: props.initialDepreciation,
  salvage_percentage: props.initialSalvage,
  tax_type: props.initialTaxType
})

const openHistory = (name) => {
    selectedItemName.value = name
    isHistoryModalOpen.value = true
}

const normalizeNumericValue = (value) => {
    if (value === null || value === undefined || value === '') return ''

    const stringValue = String(value).trim()
    if (stringValue === '') return ''

    const parsed = Number(stringValue)
    if (!Number.isFinite(parsed)) return stringValue

    const normalized = parsed.toString()
    if (!normalized.includes('.')) return normalized

    return normalized.replace(/(\.\d*?[1-9])0+$/, '$1').replace(/\.0+$/, '')
}

const formatDisplayValue = (value) => normalizeNumericValue(value)

const formatCurrency = (val) => {
    const num = parseFloat(val) || 0;
    return num % 1 === 0 ? num.toString() : num.toFixed(2);
}

const handleAssessedInput = (item, value) => {
  item.assessed_amount = normalizeNumericValue(value)

  if (item.assessed_amount !== '' && parseFloat(item.assessed_amount) > parseFloat(item.claimed_amount || 0)) {
    toast.warning(`Assessed amount (${item.assessed_amount}) cannot exceed Claimed amount (${item.claimed_amount})`)
  }
}

watch(() => [props.items, props.initialDepreciation, props.initialSalvage, props.initialTaxType], ([newItems, newDep, newSalv, newTax]) => {
  if (newItems && newItems.length > 0) {
    // Only update if items have actually changed or if localItems is empty
    // Use ID tracking to prevent unnecessary re-renders/replacements
    const currentIds = localItems.value.map(i => i.id).filter(id => id).join(',')
    const newIds = newItems.map(i => i.id).filter(id => id).join(',')
    
    if (currentIds !== newIds || localItems.value.length === 0) {
      localItems.value = JSON.parse(JSON.stringify(newItems))
    }
  } else {
    localItems.value = []
  }
  settings.value.depreciation_percentage = newDep ?? settings.value.depreciation_percentage
  settings.value.salvage_percentage = newSalv ?? settings.value.salvage_percentage
  settings.value.tax_type = newTax ?? settings.value.tax_type
}, { immediate: true })

const totalClaimed = computed(() => localItems.value.reduce((sum, item) => sum + (parseFloat(item.claimed_amount) || 0), 0))
const totalAssessed = computed(() => localItems.value.reduce((sum, item) => sum + (parseFloat(item.assessed_amount) || 0), 0))
const depreciationAmount = computed(() => props.hasDepreciation ? totalAssessed.value * (settings.value.depreciation_percentage / 100) : 0)
const afterDepreciation = computed(() => totalAssessed.value - depreciationAmount.value)
const salvageAmount = computed(() => props.hasSalvage ? afterDepreciation.value * (settings.value.salvage_percentage / 100) : 0)
const afterSalvage = computed(() => afterDepreciation.value - salvageAmount.value)
const taxAmountOnClaimed = computed(() => settings.value.tax_type === 'VAT (13%)' ? totalClaimed.value * 0.13 : 0)
const taxAmountOnAssessed = computed(() => settings.value.tax_type === 'VAT (13%)' ? afterSalvage.value * 0.13 : 0)
const totalClaimedFinal = computed(() => totalClaimed.value + taxAmountOnClaimed.value)
const totalAssessedFinal = computed(() => afterSalvage.value + taxAmountOnAssessed.value)

const submit = () => {
  emit('save', {
    items: localItems.value,
    settings: settings.value,
    calculations: {
        depreciationAmount: depreciationAmount.value,
        salvageAmount: salvageAmount.value,
        taxAmount: taxAmountOnAssessed.value,
        totalFinal: totalAssessedFinal.value
    }
  })
}
</script>
