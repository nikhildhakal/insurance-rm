<template>
    <div ref="root" class="space-y-3">
        <!-- A disabled fieldset makes the whole form read-only for viewers. -->
        <fieldset :disabled="!canManage" class="min-w-0 space-y-3">
            <EmployeeFields v-if="sections.length" v-model="form" :sections="sections" :lookups="lookups" :options="options" :errors="errors" :employee-id="employee.id" />
            <slot :form="form" />
        </fieldset>
        <div v-if="canManage" class="flex justify-end gap-2">
            <AppButton variant="secondary" :disabled="saving" @click="reset">Reset</AppButton>
            <AppButton variant="success" :loading="saving" @click="save">Save Changes</AppButton>
        </div>
    </div>
</template>

<script setup>
import { nextTick, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import EmployeeFields from '@/views/hr/employees/EmployeeFields.vue'
import { employeeForm, employeePayload } from '@/views/hr/employees/employeeFields'
import api from '@/lib/axios'

/**
 * Edits part of the employee record (the chosen EmployeeFields sections plus
 * anything in the slot). Saving sends every employee field, so the parts not
 * shown here keep their stored values.
 */
const props = defineProps({
    employee: { type: Object, required: true },
    lookups: { type: Object, required: true },
    options: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    sections: { type: Array, default: () => [] },
})
const emit = defineEmits(['saved'])

const form = ref(employeeForm(props.employee))
const errors = ref({})
const saving = ref(false)
const root = ref(null)

function reset() {
    form.value = employeeForm(props.employee)
    errors.value = {}
}

async function save() {
    errors.value = {}
    saving.value = true
    try {
        const { data } = await api.put(`/api/hr/employees/${props.employee.id}`, employeePayload(form.value))
        toast.success('Employee updated')
        form.value = employeeForm(data)
        emit('saved', data)
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {}
            const first = Object.values(errors.value)[0]?.[0]
            toast.error(first || 'Please fix the highlighted fields')
            await nextTick()
            root.value?.querySelector('.text-red-600, .text-red-500')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
        } else {
            toast.error(e.response?.data?.message || 'Failed to save employee')
        }
    } finally {
        saving.value = false
    }
}
</script>
