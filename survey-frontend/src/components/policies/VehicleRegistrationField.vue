<script setup>
// src/components/policies/VehicleRegistrationField.vue
//
// v-model value (object, like the `address` control). Every plate part lives under
// its own key; which keys are used depends on the plate type. `display` is the
// ready-to-print string, e.g. "Ba 55 Pa 2020" or "Bagmati B AA 0123".
//
// The fields shown for each plate type come from PLATE_TYPES in
// src/lib/vehicleRegistration.js: change that file, not this one, to adjust them.
import { computed, ref, watch } from 'vue'
import api from '@/lib/axios'
import AppSelect from '@/components/ui/AppSelect.vue'
import {
  NOT_REGISTERED_TEXT,
  registrationStatusOptions,
  plateTypeOptions,
  getPlateType,
  normalizeVehicleRegistration,
  withVehicleDisplay,
  sanitizeVehicleInput,
} from '@/lib/vehicleRegistration'

const props = defineProps({
  modelValue: { type: [Object, String], default: null },
  label: String,
  required: Boolean,
  disabled: Boolean,
  error: String,
  // product_code of the policy's class; limits lookup-backed dropdowns to that class
  productCode: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const value = computed(() => normalizeVehicleRegistration(props.modelValue))
const activeType = computed(() => getPlateType(value.value.plate_type))
const groupName = `vehicle-reg-${Math.random().toString(36).slice(2, 8)}`

// Lookup-backed dropdowns (e.g. Category). Loaded from Settings > Lookups per product;
// the static options in vehicleRegistration.js are used until/unless the lookup loads.
const lookupOptions = ref({})
let lookupRequest = 0

async function loadLookupOptions() {
  const request = ++lookupRequest
  const codes = [...new Set((activeType.value?.fields || []).map((f) => f.lookup).filter(Boolean))]
  const next = {}
  await Promise.all(
    codes.map(async (code) => {
      try {
        const { data } = await api.get(`/api/lookups/${code}`, {
          params: props.productCode ? { product: props.productCode } : {},
        })
        const rows = Array.isArray(data) ? data : data?.data || []
        const options = rows
          .map((row) => ({ value: row.code || row.value_en, label: row.value_en }))
          .filter((option) => option.value)
        if (options.length) next[code] = options
      } catch {
        // keep the built-in options
      }
    }),
  )
  if (request === lookupRequest) lookupOptions.value = { ...lookupOptions.value, ...next }
}

watch(
  () => [value.value.plate_type, props.productCode],
  loadLookupOptions,
  { immediate: true },
)

const optionsFor = (field) =>
  (field.lookup && lookupOptions.value[field.lookup]) || field.options

function patch(changes) {
  emit('update:modelValue', withVehicleDisplay({ ...value.value, ...changes }))
}

function setStatus(status) {
  // Switching status clears everything else so stale plate data never lingers.
  emit('update:modelValue', withVehicleDisplay({ registration_status: status }))
}

function setPlateType(type) {
  emit(
    'update:modelValue',
    withVehicleDisplay({ registration_status: 'registered', plate_type: type }),
  )
}

function onText(field, event) {
  const clean = sanitizeVehicleInput(field, event.target.value)
  event.target.value = clean // keeps the box in sync even when nothing changed
  patch({ [field.key]: clean })
}

const fieldLabel = (field) => (field.required === false ? `${field.label} (optional)` : field.label)

const nativeInput =
  'h-8 w-full rounded-md border border-gray-400 bg-white px-2.5 text-[13px] text-gray-900 ' +
  'transition-colors hover:border-gray-500 placeholder:text-gray-400 ' +
  'focus:outline-none focus:ring-1 focus:ring-indigo-600/40 focus:border-indigo-600 focus:bg-indigo-50/70 ' +
  'disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 ' +
  'dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:border-gray-500 ' +
  'dark:focus:border-indigo-400 dark:focus:ring-indigo-400/30 dark:focus:bg-indigo-950/40'

const labelClass = 'mb-0.5 block text-xs font-medium text-gray-700 dark:text-gray-300'
</script>

<template>
  <div class="w-full">
    <p v-if="label" :class="labelClass">
      {{ label }}<span v-if="required" class="ml-0.5 text-red-500">*</span>
    </p>

    <div
      class="rounded-md border border-gray-300 bg-gray-50/40 p-2 dark:border-gray-700 dark:bg-gray-800/30"
    >
      <!-- Row 1: status radios + plate type -->
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <label
          v-for="option in registrationStatusOptions"
          :key="option.value"
          class="flex cursor-pointer items-center gap-1 text-[13px] text-gray-800 dark:text-gray-200"
          :class="disabled ? 'cursor-not-allowed opacity-60' : ''"
        >
          <input
            type="radio"
            :name="groupName"
            :value="option.value"
            :checked="value.registration_status === option.value"
            :disabled="disabled"
            class="h-3.5 w-3.5 accent-indigo-600"
            @change="setStatus(option.value)"
          />
          {{ option.label }}
        </label>
        <AppSelect
          v-if="value.registration_status === 'registered'"
         class="min-w-0 flex-1"
          :model-value="value.plate_type"
          :options="plateTypeOptions"
          :searchable="false"
          :disabled="disabled"
          placeholder="Select plate type"
          @update:model-value="setPlateType"
        />
      </div>

      <p
        v-if="value.registration_status === 'not_registered'"
        class="mt-1 rounded-md border border-gray-300 bg-gray-50 px-2 py-1 text-[13px] text-gray-600 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-300"
      >
        {{ NOT_REGISTERED_TEXT }}
      </p>

      <!-- Row 2: plate fields -->
      <div v-else-if="value.registration_status === 'registered' && activeType" class="mt-1.5">
       <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
          <template v-for="field in activeType.fields" :key="`${activeType.value}-${field.key}`">
            <AppSelect
              v-if="field.kind === 'select'"
             class="min-w-0"
              :model-value="value[field.key]"
              :label="fieldLabel(field)"
              :options="optionsFor(field)"
              :searchable="optionsFor(field).length > 8"
              :disabled="disabled"
              :placeholder="field.placeholder"
              @update:model-value="patch({ [field.key]: $event })"
            />
         <div v-else class="min-w-0">
              <label :class="labelClass">{{ fieldLabel(field) }}</label>
              <input
                :value="value[field.key]"
                :disabled="disabled"
                :inputmode="field.input === 'digits' ? 'numeric' : 'text'"
                :maxlength="field.maxLength"
                :placeholder="field.placeholder"
                :class="[nativeInput, field.input === 'letters' ? 'uppercase' : '']"
                @input="onText(field, $event)"
              />
            </div>
          </template>
        </div>

        <!-- Example and plate preview share one line -->
        <p class="mt-1 flex flex-wrap items-center gap-x-4 text-xs text-gray-500 dark:text-gray-400">
          <span v-if="activeType.example">Example: {{ activeType.example }}</span>
          <span v-if="value.display">
            Plate:
            <span class="font-semibold text-gray-800 dark:text-gray-100">{{ value.display }}</span>
          </span>
        </p>
      </div>
    </div>

    <p v-if="error" class="mt-0.5 text-xs text-red-600 dark:text-red-400">{{ error }}</p>
  </div>
</template>
