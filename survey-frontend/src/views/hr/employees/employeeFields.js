// Employee field lists shared by Add Employee and the employee profile.

// Keys AddressFields reads and writes (the *_name keys only feed its map search).
export const ADDRESS_FIELDS = [
    'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'house_no',
    'latitude', 'longitude', 'location_name',
]
export const ADDRESS_NAMES = ['province_name', 'district_name', 'local_level_name']

export const SOCIAL_FIELDS = ['skype_id', 'facebook_id', 'twitter_id', 'linkedin_id', 'whatsapp_id']

// Everything PUT /api/hr/employees/{id} saves on the employee record.
export const EMPLOYEE_FIELDS = [
    'first_name', 'last_name', 'staff_id', 'email', 'contact_no', 'date_of_birth', 'gender', 'marital_status',
    'branch_id', 'hr_department_id', 'designation_id', 'office_shift_id', 'employee_status_id', 'leave_approver_id',
    'joining_date', 'exit_date', 'is_active',
    ...ADDRESS_FIELDS,
    'basic_salary', 'payslip_type', 'attendance_type', 'pension_type', 'pension_amount', 'total_leave', 'remaining_leave',
    ...SOCIAL_FIELDS,
]

export const emptyEmployee = () => ({
    ...Object.fromEntries(EMPLOYEE_FIELDS.map(k => [k, null])),
    ...Object.fromEntries(ADDRESS_NAMES.map(k => [k, ''])),
    is_active: true,
})

/** Editable copy of an employee from the API (stored values as-is, no create defaults). */
export function employeeForm(data) {
    const form = emptyEmployee()
    for (const k of EMPLOYEE_FIELDS) form[k] = data[k] ?? null
    for (const k of ADDRESS_NAMES) form[k] = data[k] || ''
    form.is_active = !!data.is_active
    return form
}

/** Request body for the employee fields, with empty strings sent as null. */
export const employeePayload = (form) => Object.fromEntries(EMPLOYEE_FIELDS.map(k => [k, form[k] === '' ? null : form[k]]))

export const employeeName = (e) => [e?.first_name, e?.last_name].filter(Boolean).join(' ')
