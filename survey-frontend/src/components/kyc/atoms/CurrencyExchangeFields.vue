<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import {
  blankCurrencyExchangeValue,
  normalizeCurrencyExchangeValue,
} from '@/lib/policyUtils'

const props = defineProps({
  modelValue: { type: [Object, String, Number], default: () => ({}) },
  defaultValue: { type: [Object, String, Number], default: () => ({}) },
  currencyValue: { type: [Object, String, Number], default: () => ({}) },
  mode: {
    type: String,
    default: 'combined',
    validator: (value) => ['combined', 'currency', 'exchange-rate'].includes(value),
  },
  currencyLabel: { type: String, default: 'Currency' },
  exchangeRateLabel: { type: String, default: 'Exchange Rate' },
  title: { type: String, default: '' },
  disabled: Boolean,
  readonly: Boolean,
  matchParentGrid: Boolean,
  stacked: Boolean,
})

const emit = defineEmits(['update:modelValue'])
const rates = ref([])
const loading = ref(false)

let cachedRates = null
let ratesRequest = null

async function fetchRates() {
  if (cachedRates) return cachedRates
  if (!ratesRequest) {
    ratesRequest = api
      .get('/api/currency-exchange-rates', { params: { per_page: 100 } })
      .then(({ data }) => {
        cachedRates = data.data || data
        return cachedRates
      })
      .finally(() => {
        ratesRequest = null
      })
  }
  return ratesRequest
}

const configuredDefault = computed(() => normalizeCurrencyExchangeValue(props.defaultValue))
const currentValue = computed(() => normalizeCurrencyExchangeValue(props.modelValue))
const hasCurrency = (value) => value.currency_id !== '' && value.currency_id !== null
const normalized = computed(() =>
  hasCurrency(currentValue.value) ? currentValue.value : configuredDefault.value,
)
const linkedExchangeRate = computed(() => {
  const rate = normalizeCurrencyExchangeValue(props.currencyValue).exchange_rate
  if (rate === '' || rate === null || rate === undefined) return ''
  const numeric = Number(String(rate).replace(/,/g, ''))
  return Number.isFinite(numeric) ? numeric : ''
})
const currencyOptions = computed(() => {
  const options = rates.value.map((rate) => ({
    value: rate.currency_id,
    label: rate.currency?.code || rate.currency_code || `Currency #${rate.currency_id}`,
  }))
  if (
    hasCurrency(normalized.value) &&
    !options.some(
      (option) =>
        String(option.value) === String(normalized.value.currency_id) ||
        String(option.label) === String(normalized.value.currency_code || normalized.value.currency_id),
    )
  ) {
    options.push({
      value: normalized.value.currency_id,
      label:
        normalized.value.currency_code ||
        (typeof normalized.value.currency_id === 'string' &&
        !/^\d+$/.test(normalized.value.currency_id)
          ? normalized.value.currency_id
          : `Currency #${normalized.value.currency_id}`),
    })
  }
  return options
})
const selectedCurrencyId = computed(() => {
  const value = normalized.value
  const byId = currencyOptions.value.find(
    (option) => String(option.value) === String(value.currency_id),
  )
  if (byId) return byId.value
  const code = value.currency_code || value.currency_id
  return (
    currencyOptions.value.find((option) => String(option.label) === String(code))?.value ??
    value.currency_id
  )
})

function snapshotFor(currencyId) {
  const rate = rates.value.find((item) => String(item.currency_id) === String(currencyId))
  if (!rate) return { ...blankCurrencyExchangeValue(), currency_id: currencyId ?? '' }
  return {
    currency_id: rate.currency_id,
    currency_code: rate.currency?.code || rate.currency_code || '',
    exchange_rate_id: rate.id,
    exchange_rate: rate.exchange_rate,
  }
}

function updateCurrency(currencyId) {
  if (props.disabled || props.readonly) return
  emit('update:modelValue', snapshotFor(currencyId))
}

function hydrateMissingSnapshot() {
  if (props.mode === 'exchange-rate') return
  const selected = normalized.value
  if (!hasCurrency(selected)) {
    const defaultRate = rates.value.find((rate) => rate.is_default)
    if (defaultRate) emit('update:modelValue', snapshotFor(defaultRate.currency_id))
    return
  }
  if (selected.exchange_rate !== '') return
  const snapshot = snapshotFor(selected.currency_id)
  if (snapshot.exchange_rate !== '') emit('update:modelValue', snapshot)
}

watch(
  () => [props.readonly, props.defaultValue, props.modelValue],
  () => {
    if (props.mode === 'exchange-rate') return
    if (!props.readonly || !hasCurrency(configuredDefault.value)) return
    const current = currentValue.value
    if (
      String(current.currency_id) !== String(configuredDefault.value.currency_id) ||
      String(current.exchange_rate) !== String(configuredDefault.value.exchange_rate)
    ) {
      emit('update:modelValue', configuredDefault.value)
    }
  },
  { immediate: true, deep: true },
)

watch(
  () => [props.mode, linkedExchangeRate.value],
  ([mode, rate]) => {
    if (mode !== 'exchange-rate') return
    const current = props.modelValue === '' || props.modelValue === null ? '' : Number(props.modelValue)
    if (current !== rate) emit('update:modelValue', rate)
  },
  { immediate: true },
)

onMounted(async () => {
  if (props.mode === 'exchange-rate') return
  loading.value = true
  try {
    rates.value = await fetchRates()
    hydrateMissingSnapshot()
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to load currency exchange rates')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div :class="matchParentGrid ? 'contents' : 'w-full min-w-0'">
    <p v-if="title" class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
      {{ title }}
    </p>
    <div
      :class="
        matchParentGrid
          ? 'contents'
          : [
              'currency-field-grid grid min-w-0 max-w-full gap-4',
              mode === 'combined' && !stacked ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1',
            ]
      "
    >
      <div v-if="mode !== 'exchange-rate'" :class="matchParentGrid ? 'currency-field-cell' : 'min-w-0'">
        <AppSelect
          :model-value="selectedCurrencyId"
          :label="currencyLabel"
          :options="currencyOptions"
          :loading="loading"
          :disabled="disabled || readonly"
          :sort-options="false"
          clearable
          @update:model-value="updateCurrency"
        />
      </div>
      <div v-if="mode !== 'currency'" :class="matchParentGrid ? 'currency-field-cell' : 'min-w-0'">
        <AppInput
          :model-value="mode === 'exchange-rate' ? linkedExchangeRate : normalized.exchange_rate"
          :label="exchangeRateLabel"
          readonly
          :disabled="disabled"
          input-class="text-right"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.currency-field-grid {
  container-type: inline-size;
}

.currency-field-cell {
  grid-column: span 60;
  min-width: 0;
}

@container (min-width: 600px) {
  .currency-field-cell {
    grid-column: span 30;
  }
}

@container (min-width: 900px) {
  .currency-field-cell {
    grid-column: span 15;
  }
}
</style>
