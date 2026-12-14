<template>
    <AppTeleport :model-value="modelValue" title="Add Vehicle Log" size="lg" @update:model-value="emit('update:modelValue', $event)">
        <div class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-2">
                <AppSelect v-model="form.vehicle_id" label="Vehicle" required :options="vehicleOptions"
                    search-placeholder="Select Vehicle..." :error="err('vehicle_id')" />
                <AppInput v-model="form.log_date" type="date" label="Date" required :error="err('log_date')" />
                <AppInput v-model="form.purpose_of_visit" label="Purpose of Visit" required :error="err('purpose_of_visit')" />
                <AppInput v-model="form.visit_location" label="Visit Location" required :error="err('visit_location')" />
                <AppInput v-model="form.starting_km" type="number" label="Starting Km" required :error="err('starting_km')" />
                <AppInput v-model="form.ending_km" type="number" label="Ending Km" :error="err('ending_km')" />
                <AppInput v-model="form.fuel_quantity" type="number" label="Fuel Filled Quantity" required
                    hint="Litres; 0 if none" :error="err('fuel_quantity')" />
                <AppInput v-model="form.fuel_amount" type="number" label="Fuel Filled Amount" required
                    hint="0 if none" :error="err('fuel_amount')" />
            </div>

            <p v-if="kmWarning" class="text-xs text-amber-700 dark:text-amber-400">{{ kmWarning }}</p>
            <p v-if="formError" class="text-sm text-red-600 dark:text-red-400">{{ formError }}</p>
        </div>

        <template #footer>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">Cancel</AppButton>
            <AppButton variant="primary" :loading="saving" @click="save">Add Log</AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'
import { vehicleLabel } from '@/views/hr/core/coreHrConfig'

// The signed-in employee's own logbook entry; HR sees it in HRM → Vehicle Logbook.
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    vehicles: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue', 'saved'])

const today = () => {
    const d = new Date()
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const emptyForm = () => ({
    vehicle_id: null, log_date: today(), purpose_of_visit: '', visit_location: '',
    starting_km: '', ending_km: '', fuel_quantity: '', fuel_amount: '',
})
const form = ref(emptyForm())
const errors = ref({})
const formError = ref('')
const saving = ref(false)

const err = (key) => errors.value[key]?.[0]
const vehicleOptions = computed(() => props.vehicles.map(v => ({ value: v.id, label: vehicleLabel(v) })))
const kmWarning = computed(() => (form.value.starting_km !== '' && form.value.ending_km !== ''
    && Number(form.value.ending_km) < Number(form.value.starting_km)
    ? 'Ending km is less than the starting km.' : ''))

watch(() => props.modelValue, (open) => {
    if (!open) return
    form.value = emptyForm()
    errors.value = {}
    formError.value = ''
})

async function save() {
    errors.value = {}
    formError.value = ''
    saving.value = true
    try {
        const payload = Object.fromEntries(Object.entries(form.value).map(([k, v]) => [k, v === '' ? null : v]))
        await api.post('/api/hr/me/logbooks', payload)
        toast.success('Vehicle log added')
        emit('update:modelValue', false)
        emit('saved')
    } catch (e) {
        if (e.response?.status === 422 && e.response.data.errors) {
            errors.value = e.response.data.errors
        } else {
            formError.value = e.response?.data?.message || 'Failed to add vehicle log'
        }
    } finally {
        saving.value = false
    }
}
</script>
