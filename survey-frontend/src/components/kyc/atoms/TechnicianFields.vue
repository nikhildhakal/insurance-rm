<script setup>
import { computed, onMounted, ref } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { blankTechnicianValue, normalizeTechnicianValue } from '@/lib/policyUtils'
import { isUserActive } from '@/lib/licenceStatus'

const props = defineProps({
  modelValue: { type: Object, default: blankTechnicianValue },
  disabled: { type: Boolean, default: false },
  loadOptions: { type: Boolean, default: true },
})

const emit = defineEmits(['update:modelValue'])

const technicians = ref([])
const loading = ref(false)
const loadError = ref('')
const value = computed(() => normalizeTechnicianValue(props.modelValue))

const technicianOptions = computed(() => {
  const options = technicians.value.map((technician) => ({
    value: technician.id,
    label: technician.name,
  }))

  const current = value.value
  if (
    current.technician_id !== '' &&
    current.technician_name &&
    !options.some((option) => String(option.value) === String(current.technician_id))
  ) {
    options.push({ value: current.technician_id, label: current.technician_name })
  }

  return options
})

async function loadTechnicians() {
  loading.value = true
  loadError.value = ''

  try {
    const { data } = await api.get('/api/users/by-role', {
      params: { role: 'technician' },
    })
    const records = data?.data ?? data
    technicians.value = (Array.isArray(records) ? records : []).filter((technician) => technician.id !== '' && technician.id !== null && isUserActive(technician))
  } catch (error) {
    technicians.value = []
    loadError.value = error.response?.data?.message || 'Unable to load technicians.'
  } finally {
    loading.value = false
  }
}

function selectTechnician(technicianId) {
  if (technicianId === '' || technicianId === null || technicianId === undefined) {
    emit('update:modelValue', blankTechnicianValue())
    return
  }

  const technician = technicians.value.find(
    (item) => String(item.id) === String(technicianId),
  )
  if (!technician) return

  emit('update:modelValue', {
    technician_id: technician.id,
    technician_name: technician.name || '',
    contact_no: technician.phone || '',
    code: technician.code || '',
  })
}

onMounted(() => {
  if (props.loadOptions) loadTechnicians()
})
</script>

<template>
  <div class="grid w-full grid-cols-1 gap-4 md:grid-cols-3">
    <AppSelect
      :model-value="value.technician_id"
      label="Technician's Name"
      :options="technicianOptions"
      placeholder="Search..."
      search-placeholder="Search..."
      :disabled="disabled"
      :loading="loading"
      :error="loadError"
      clearable
      @update:model-value="selectTechnician"
    />
    <AppInput
      :model-value="value.contact_no"
      label="Technician's Contact No."
      placeholder=""
      readonly
      :disabled="disabled"
    />
    <AppInput
      :model-value="value.code"
      label="Technician's Code No."
      placeholder=""
      readonly
      :disabled="disabled"
    />
  </div>
</template>
