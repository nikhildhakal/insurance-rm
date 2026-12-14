<template>
    <div class="flex flex-wrap items-end gap-3">
        <slot />
        <div class="w-full sm:w-44">
            <AppSelect :model-value="modelValue.branch_id" label="Branch" :options="branchOptions" search-placeholder="All Branches" clearable
                @update:model-value="set('branch_id', $event)" />
        </div>
        <div class="w-full sm:w-44">
            <AppSelect :model-value="modelValue.hr_department_id" label="Department" :options="departmentOptions" search-placeholder="All Departments" clearable
                @update:model-value="set('hr_department_id', $event)" />
        </div>
        <div class="w-full sm:w-56">
            <AppSelect :model-value="modelValue.employee_id" label="Employee" :options="employeeOptions" search-placeholder="All Employees" clearable
                @update:model-value="set('employee_id', $event)" />
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import AppSelect from '@/components/ui/AppSelect.vue'

// Branch / department / employee filters shared by the attendance reports.
// The employee list narrows to the chosen branch and department.
const props = defineProps({
    modelValue: { type: Object, required: true }, // { branch_id, hr_department_id, employee_id }
    lookups: { type: Object, required: true }, // from /api/hr/attendance/lookups
})
const emit = defineEmits(['update:modelValue'])

const branchOptions = computed(() => (props.lookups.branches || []).map(b => ({ value: b.id, label: b.branch_name_english })))
const departmentOptions = computed(() => (props.lookups.departments || []).map(d => ({ value: d.id, label: d.name })))
const employeeOptions = computed(() => (props.lookups.employees || [])
    .filter(e => (!props.modelValue.branch_id || e.branch_id === props.modelValue.branch_id)
        && (!props.modelValue.hr_department_id || e.hr_department_id === props.modelValue.hr_department_id))
    .map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))

function set(key, value) {
    const next = { ...props.modelValue, [key]: value ?? null }
    // Drop an employee who is no longer in the narrowed list.
    if (key !== 'employee_id' && next.employee_id) {
        const e = (props.lookups.employees || []).find(x => x.id === next.employee_id)
        if (e && ((next.branch_id && e.branch_id !== next.branch_id) || (next.hr_department_id && e.hr_department_id !== next.hr_department_id))) {
            next.employee_id = null
        }
    }
    emit('update:modelValue', next)
}
</script>
