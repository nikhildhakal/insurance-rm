<template>
    <AppTeleport :model-value="modelValue" title="Request Travel" size="md" @update:model-value="emit('update:modelValue', $event)">
        <div class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-2">
                <AppInput v-model="form.purpose_of_visit" label="Purpose of Visit" required :error="err('purpose_of_visit')" />
                <AppInput v-model="form.place_of_visit" label="Place of Visit" required :error="err('place_of_visit')" />
                <AppInput v-model="form.start_date" type="date" label="Start Date" required :error="err('start_date')" />
                <AppInput v-model="form.end_date" type="date" label="End Date" required :error="err('end_date')" />
                <AppSelect v-model="form.travel_mode" label="Travel Mode" :options="TRAVEL_MODE_OPTIONS" clearable
                    :searchable="false" :error="err('travel_mode')" />
                <AppSelect v-model="form.travel_type_id" label="Arrangement Type" :options="travelTypeOptions" clearable
                    :searchable="false" :error="err('travel_type_id')" />
                <AppInput v-model="form.expected_budget" type="number" label="Expected Budget" :error="err('expected_budget')" />
            </div>
            <AppInput v-model="form.description" type="textarea" :rows="2" label="Description" :error="err('description')" />

            <p v-if="dateWarning" class="text-xs text-amber-700 dark:text-amber-400">{{ dateWarning }}</p>
            <p v-if="formError" class="text-sm text-red-600 dark:text-red-400">{{ formError }}</p>
        </div>

        <template #footer>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">Cancel</AppButton>
            <AppButton variant="primary" :loading="saving" @click="save">Submit Request</AppButton>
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
import { TRAVEL_MODE_OPTIONS } from '@/views/hr/core/coreHrConfig'

// The signed-in employee's own travel request; HR approves it from Core HR → Travels.
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    travelTypes: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:modelValue', 'saved'])

const emptyForm = () => ({
    purpose_of_visit: '', place_of_visit: '', start_date: '', end_date: '',
    travel_mode: null, travel_type_id: null, expected_budget: '', description: '',
})
const form = ref(emptyForm())
const errors = ref({})
const formError = ref('')
const saving = ref(false)

const err = (key) => errors.value[key]?.[0]
const travelTypeOptions = computed(() => props.travelTypes.map(t => ({ value: t.id, label: t.name })))
const dateWarning = computed(() => (form.value.start_date && form.value.end_date && form.value.end_date < form.value.start_date
    ? 'End date is before the start date.' : ''))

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
        await api.post('/api/hr/me/travels', payload)
        toast.success('Travel request submitted for approval')
        emit('update:modelValue', false)
        emit('saved')
    } catch (e) {
        if (e.response?.status === 422 && e.response.data.errors) {
            errors.value = e.response.data.errors
        } else {
            formError.value = e.response?.data?.message || 'Failed to submit travel request'
        }
    } finally {
        saving.value = false
    }
}
</script>
