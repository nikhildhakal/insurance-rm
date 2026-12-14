<template>
    <div class="space-y-3">
        <AppCard v-if="show('personal')" title="Personal Details">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <AppInput v-model="form.first_name" label="First Name" required :error="err('first_name')" />
                <AppInput v-model="form.last_name" label="Last Name" :error="err('last_name')" />
                <AppInput v-model="form.staff_id" label="Staff ID" :error="err('staff_id')" />
                <AppSelect v-model="form.gender" label="Gender" :options="toOptions(options.genders)" clearable :error="err('gender')" />
                <AppInput v-model="form.date_of_birth" label="Date of Birth" type="date" :error="err('date_of_birth')" />
                <AppSelect v-model="form.marital_status" label="Marital Status" :options="toOptions(options.marital_statuses)" clearable :error="err('marital_status')" />
                <AppInput v-model="form.email" label="Contact Email" type="email" :error="err('email')" />
                <AppInput v-model="form.contact_no" label="Contact No." type="tel" :error="err('contact_no')" />
            </div>
        </AppCard>

        <AppCard v-if="show('employment')" title="Employment">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <AppSelect v-model="form.hr_department_id" label="Department" :options="departmentOptions" clearable :error="err('hr_department_id')" />
                <AppSelect v-model="form.designation_id" label="Designation" :options="designationOptions" clearable :error="err('designation_id')" />
                <AppSelect v-model="form.branch_id" label="Branch" :options="branchOptions" clearable :error="err('branch_id')" />
                <AppSelect v-model="form.office_shift_id" label="Office Shift" :options="shiftOptions" clearable :error="err('office_shift_id')" />
                <AppSelect v-model="form.employee_status_id" label="Employee Status" :options="statusOptions" clearable :error="err('employee_status_id')" />
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 self-end pb-2">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    Active employee
                </label>
                <AppInput v-model="form.joining_date" label="Joining Date" type="date" :error="err('joining_date')" />
                <AppInput v-model="form.exit_date" label="Exit Date" type="date" :error="err('exit_date')" />
                <AppSelect v-model="form.leave_approver_id" label="Leave Approver Override" :options="approverOptions" clearable
                    search-placeholder="Use the hierarchy" hint="Empty = nearest incharge from Hierarchy settings."
                    :error="err('leave_approver_id')" />
            </div>
        </AppCard>

        <AppCard v-if="show('address')" title="Address">
            <!-- AddressFields emits the whole object back, so the form itself is its model. -->
            <AddressFields :model-value="form" @update:model-value="form = $event" />
            <p v-for="key in ADDRESS_FIELDS.filter(k => err(k))" :key="key"
                class="mt-1 text-xs text-red-600 dark:text-red-400">{{ err(key) }}</p>
        </AppCard>

        <AppCard v-if="show('salary')" title="Salary & Leave">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <AppInput v-model="form.basic_salary" label="Basic Salary" type="number" :error="err('basic_salary')" />
                <AppSelect v-model="form.payslip_type" label="Payslip Type" :options="toOptions(options.payslip_types)" clearable :error="err('payslip_type')" />
                <AppInput v-model="form.pension_type" label="Pension Type" :error="err('pension_type')" />
                <AppInput v-model="form.pension_amount" label="Pension Amount" type="number" :error="err('pension_amount')" />
                <AppInput v-model="form.attendance_type" label="Attendance Type" :error="err('attendance_type')" />
                <AppInput v-model="form.total_leave" label="Total Leave (days)" type="number" :error="err('total_leave')" />
                <AppInput v-model="form.remaining_leave" label="Remaining Leave (days)" type="number" :error="err('remaining_leave')" />
            </div>
        </AppCard>
    </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AddressFields from '@/components/kyc/atoms/AddressFields.vue'
import { ADDRESS_FIELDS } from '@/views/hr/employees/employeeFields'

/**
 * The employee detail cards shared by Add Employee and the employee profile.
 * `sections` picks which cards to show: personal, employment, address, salary.
 */
const form = defineModel({ type: Object, required: true })
const props = defineProps({
    sections: { type: Array, default: () => ['personal', 'employment', 'address', 'salary'] },
    lookups: { type: Object, required: true },
    options: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    // The employee being edited, left out of the leave approver choices.
    employeeId: { type: Number, default: null },
})

const show = (section) => props.sections.includes(section)
const err = (key) => props.errors[key]?.[0]
const toOptions = (list) => (list || []).map(v => ({ value: v, label: v }))
const list = (key) => props.lookups[key] || []

const departmentOptions = computed(() => list('departments').map(d => ({ value: d.id, label: d.is_active ? d.name : `${d.name} (inactive)` })))
const designationOptions = computed(() => list('designations')
    .filter(d => !form.value.hr_department_id || !d.hr_department_id || String(d.hr_department_id) === String(form.value.hr_department_id))
    .map(d => ({ value: d.id, label: d.name })))
const branchOptions = computed(() => list('branches').map(b => ({ value: b.id, label: b.branch_name_english })))
const shiftOptions = computed(() => list('office_shifts').map(s => ({ value: s.id, label: s.is_default ? `${s.shift_name} (default)` : s.shift_name })))
const approverOptions = computed(() => list('employees')
    .filter(e => e.id !== props.employeeId)
    .map(e => ({ value: e.id, label: e.staff_id ? `${e.name} (${e.staff_id})` : e.name })))
const statusOptions = computed(() => list('employee_statuses').map(s => ({ value: s.id, label: s.title })))

// Changing department clears a designation that belongs to another department.
watch(() => form.value.hr_department_id, () => {
    if (form.value.designation_id && list('designations').length
        && !designationOptions.value.some(o => String(o.value) === String(form.value.designation_id))) {
        form.value.designation_id = null
    }
})
</script>
