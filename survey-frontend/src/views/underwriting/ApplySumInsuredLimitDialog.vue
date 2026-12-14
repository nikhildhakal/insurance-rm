<template>
  <AppTeleport v-model="open" title="Apply limit to multiple classes" size="lg">
    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">{{ context }}</p>

    <div class="grid gap-3 sm:grid-cols-2">
      <AppInput
        :model-value="amount"
        label="Sum Insured Limit"
        type="number"
        nepali-number
        input-mode="decimal"
        input-class="text-right font-mono"
        placeholder="Enter amount"
        :decimals="2"
        required
        @update:model-value="amount = $event"
        @blur="amount = padDecimals(amount)"
        @enter="apply"
      />
      <AppInput v-model="search" label="Search" placeholder="Department, class name or code" />
    </div>

    <label class="mt-3 flex items-center gap-2 text-sm">
      <input v-model="onlyUnset" type="checkbox" class="h-4 w-4 accent-indigo-600" />
      Show only classes without a limit
    </label>

    <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
      <label class="flex items-center gap-2 bg-gray-50 px-3 py-2 text-sm font-semibold dark:bg-gray-800">
        <input
          type="checkbox"
          class="h-4 w-4 accent-indigo-600"
          :checked="isAllSelected(visibleIds)"
          :indeterminate="isPartlySelected(visibleIds)"
          :disabled="!visibleIds.length"
          @change="setSelected(visibleIds, $event.target.checked)"
        />
        <span class="flex-1">{{ isFiltered ? 'Select all shown classes' : 'All departments (all classes)' }}</span>
        <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ selected.size }} selected</span>
      </label>

      <div class="max-h-[40vh] overflow-y-auto">
        <div v-for="group in groups" :key="group.name" class="border-t border-gray-200 dark:border-gray-700">
          <div class="flex items-center gap-2 px-3 py-2 text-sm">
            <input
              type="checkbox"
              class="h-4 w-4 accent-indigo-600"
              :aria-label="`Select ${group.name}`"
              :checked="isAllSelected(group.ids)"
              :indeterminate="isPartlySelected(group.ids)"
              @change="setSelected(group.ids, $event.target.checked)"
            />
            <button
              type="button"
              class="flex flex-1 items-center gap-1 text-left font-medium"
              :aria-expanded="isExpanded(group.name)"
              @click="toggleExpanded(group.name)"
            >
              <component :is="isExpanded(group.name) ? ChevronDown : ChevronRight" class="h-4 w-4 shrink-0" />
              <span class="flex-1">{{ group.name }}</span>
              <span class="text-xs font-normal text-gray-500 dark:text-gray-400">
                {{ countSelected(group.ids) }}/{{ group.ids.length }}
              </span>
            </button>
          </div>

          <template v-if="isExpanded(group.name)">
            <label
              v-for="product in group.products"
              :key="product.id"
              class="flex cursor-pointer items-center gap-2 py-1.5 pl-10 pr-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <input
                type="checkbox"
                class="h-4 w-4 accent-indigo-600"
                :checked="selected.has(product.id)"
                @change="setSelected([product.id], $event.target.checked)"
              />
              <span class="flex-1">
                {{ product.product_name }}
                <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ product.product_code }}</span>
              </span>
              <span class="font-mono text-xs text-gray-500 dark:text-gray-400">
                {{ hasLimit(product.id) ? formatNepaliNumber(limits[product.id]) : 'Not set' }}
              </span>
            </label>
          </template>
        </div>
        <p v-if="!groups.length" class="px-3 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
          No classes match.
        </p>
      </div>
    </div>

    <template #footer>
      <p class="mr-auto text-xs text-amber-700 dark:text-amber-400">
        <template v-if="overwriteCount">{{ overwriteCount }} existing limit(s) will be overwritten.</template>
      </p>
      <AppButton variant="secondary" size="sm" @click="open = false">Cancel</AppButton>
      <AppButton size="sm" :disabled="!canApply" @click="apply">
        Apply to {{ selected.size }} class{{ selected.size === 1 ? '' : 'es' }}
      </AppButton>
    </template>
  </AppTeleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { ChevronDown, ChevronRight } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { formatNepaliNumber, padDecimals } from '@/lib/numberFormatter'

const props = defineProps({
  products: { type: Array, default: () => [] },
  limits: { type: Object, default: () => ({}) },
  context: { type: String, default: '' },
  initialAmount: { type: [String, Number], default: '' },
  initialProductId: { type: Number, default: null },
})
const emit = defineEmits(['apply'])
const open = defineModel({ type: Boolean, default: false })

const amount = ref('')
const search = ref('')
const onlyUnset = ref(false)
const selected = ref(new Set())
const expanded = ref(new Set())

// Every opening starts from a clean selection.
watch(open, isOpen => {
  if (!isOpen) return
  amount.value = padDecimals(props.initialAmount)
  search.value = ''
  onlyUnset.value = false
  selected.value = new Set()
  const source = props.products.find(product => product.id === props.initialProductId)
  expanded.value = new Set(source ? [departmentName(source)] : [])
})

function departmentName(product) {
  return product.department?.name || product.department_name || 'No department'
}

function hasLimit(productId) {
  return String(props.limits[productId] ?? '') !== ''
}

const isFiltered = computed(() => Boolean(search.value.trim()) || onlyUnset.value)

const groups = computed(() => {
  const term = search.value.trim().toLowerCase()
  const byName = new Map()

  for (const product of props.products) {
    if (onlyUnset.value && hasLimit(product.id)) continue
    const name = departmentName(product)
    const text = `${name} ${product.product_name || ''} ${product.product_name_np || ''} ${product.product_code || ''}`
    if (term && !text.toLowerCase().includes(term)) continue
    if (!byName.has(name)) byName.set(name, [])
    byName.get(name).push(product)
  }

  return [...byName].map(([name, products]) => ({ name, products, ids: products.map(product => product.id) }))
})

const visibleIds = computed(() => groups.value.flatMap(group => group.ids))
const overwriteCount = computed(() => [...selected.value].filter(hasLimit).length)
const canApply = computed(() => Number(amount.value) > 0 && selected.value.size > 0)

function countSelected(ids) {
  return ids.filter(id => selected.value.has(id)).length
}

function isAllSelected(ids) {
  return ids.length > 0 && countSelected(ids) === ids.length
}

function isPartlySelected(ids) {
  const count = countSelected(ids)
  return count > 0 && count < ids.length
}

function setSelected(ids, checked) {
  const next = new Set(selected.value)
  ids.forEach(id => (checked ? next.add(id) : next.delete(id)))
  selected.value = next
}

// Searching opens every matching department so results are visible.
function isExpanded(name) {
  return Boolean(search.value.trim()) || expanded.value.has(name)
}

function toggleExpanded(name) {
  const next = new Set(expanded.value)
  if (!next.delete(name)) next.add(name)
  expanded.value = next
}

function apply() {
  if (!canApply.value) return
  emit('apply', { productIds: [...selected.value], amount: padDecimals(amount.value) })
  open.value = false
}
</script>
