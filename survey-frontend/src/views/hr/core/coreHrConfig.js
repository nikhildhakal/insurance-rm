// Page definitions for the Core HR record screens (one generic page, CoreHrPage.vue).
// API: /api/hr/core/{resource}; permissions: "view {resource}" / "manage {resource}".
import { formatDate } from '@/views/hr/leaves/leaveFormat'

export const employeeName = (e) => (e ? [e.first_name, e.last_name].filter(Boolean).join(' ') || '—' : '—')
const employeeLabel = (e) => (e ? [employeeName(e), e.staff_id].filter(Boolean).join(' · ') : '—')
export const money = (v) => (v == null || v === '' ? '—' : Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
const km = (v) => (v == null || v === '' ? '—' : Number(v).toLocaleString('en-IN', { maximumFractionDigits: 2 }))
export const vehicleLabel = (v) => (v ? [v.vehicle_no, v.name].filter(Boolean).join(' · ') : '—')
const branchName = (b) => b?.branch_name_english || ''
const arrow = (from, to) => (from || to ? `${from || '—'} → ${to || '—'}` : '—')

// Status choices per record type; `tone` colours the status badge.
const TONES = {
    amber: 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
    sky: 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300',
    emerald: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
    rose: 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300',
}

export const STATUS_OPTIONS = [
    { value: 'unsolved', label: 'Unsolved', tone: TONES.amber },
    { value: 'solved', label: 'Solved', tone: TONES.emerald },
]

export const TRAVEL_STATUS_OPTIONS = [
    { value: 'pending', label: 'Pending', tone: TONES.amber },
    { value: 'first_level_approval', label: 'First Level Approval', tone: TONES.sky },
    { value: 'approved', label: 'Approved', tone: TONES.emerald },
    { value: 'rejected', label: 'Rejected', tone: TONES.rose },
]

export const TRAINING_STATUS_OPTIONS = [
    { value: 'pending', label: 'Pending', tone: TONES.amber },
    { value: 'started', label: 'Started', tone: TONES.sky },
    { value: 'completed', label: 'Completed', tone: TONES.emerald },
    { value: 'terminated', label: 'Terminated', tone: TONES.rose },
]

export const TRAVEL_MODE_OPTIONS = [
    { value: 'bus', label: 'By Bus' },
    { value: 'train', label: 'By Train' },
    { value: 'plane', label: 'By Plane' },
    { value: 'taxi', label: 'By Taxi' },
    { value: 'rental_car', label: 'By Rental Car' },
    { value: 'other', label: 'Other' },
]

const optionLabel = (options, value) => options.find(o => o.value === value)?.label || value || '—'

// Shared field shapes.
const employeeField = (key = 'employee_id', label = 'Employee') => ({ key, label, type: 'select', source: 'employees', required: true })
const dateField = (key, label, required = true) => ({ key, label, type: 'date', required })
const descriptionField = (key = 'description', label = 'Description') => ({ key, label, type: 'textarea', span: 2 })
const statusField = (options = STATUS_OPTIONS) => ({ key: 'status', label: 'Status', type: 'select', options, default: options[0].value })

// Columns: `value` gives the cell text (also used for export); `employee` renders name + staff id.
const employeeColumn = (key = 'employee', label = 'Employee') => ({ key, label, employee: true, value: r => employeeLabel(r[key]) })
const dateColumn = (key, label) => ({ key, label, value: r => formatDate(r[key]) })
const statusColumn = (options = STATUS_OPTIONS) => ({ key: 'status', label: 'Status', status: true, value: r => optionLabel(options, r.status) })

export const CORE_HR_PAGES = [
    {
        resource: 'promotions',
        title: 'Promotions',
        singular: 'Promotion',
        subtitle: 'Promotions given to employees.',
        dateKey: 'promotion_date',
        columns: [
            employeeColumn(),
            { key: 'promotion_title', label: 'Promotion Title', value: r => r.promotion_title },
            dateColumn('promotion_date', 'Promotion Date'),
            { key: 'description', label: 'Description', truncate: true, value: r => r.description || '' },
        ],
        fields: [
            employeeField(),
            { key: 'promotion_title', label: 'Promotion Title', required: true },
            dateField('promotion_date', 'Promotion Date'),
            descriptionField(),
        ],
    },
    {
        resource: 'awards',
        title: 'Awards',
        singular: 'Award',
        subtitle: 'Awards, gifts and cash prizes given to employees. Award types are set in HR Settings.',
        dateKey: 'award_date',
        columns: [
            employeeColumn(),
            { key: 'award_type', label: 'Award Type', value: r => r.award_type?.name || '—' },
            dateColumn('award_date', 'Award Date'),
            { key: 'gift', label: 'Gift', value: r => r.gift || '—' },
            { key: 'cash', label: 'Cash', align: 'right', value: r => money(r.cash) },
        ],
        fields: [
            employeeField(),
            { key: 'award_type_id', label: 'Award Type', type: 'select', source: 'award_types' },
            dateField('award_date', 'Award Date'),
            { key: 'gift', label: 'Gift' },
            { key: 'cash', label: 'Cash', type: 'number' },
            descriptionField('award_information', 'Award Information'),
        ],
    },
    {
        resource: 'transfers',
        title: 'Transfers',
        singular: 'Transfer',
        subtitle: "Department and branch moves. Saving a transfer moves the employee to the new department and branch.",
        dateKey: 'transfer_date',
        columns: [
            employeeColumn(),
            dateColumn('transfer_date', 'Transfer Date'),
            { key: 'department', label: 'Department', value: r => arrow(r.from_department?.name, r.to_department?.name) },
            { key: 'branch', label: 'Branch', value: r => arrow(branchName(r.from_branch), branchName(r.to_branch)) },
            { key: 'description', label: 'Description', truncate: true, value: r => r.description || '' },
        ],
        fields: [
            employeeField(),
            dateField('transfer_date', 'Transfer Date'),
            { key: 'from_hr_department_id', label: 'From Department', type: 'select', source: 'departments', hint: "Empty = employee's current department" },
            { key: 'to_hr_department_id', label: 'To Department', type: 'select', source: 'departments' },
            { key: 'from_branch_id', label: 'From Branch', type: 'select', source: 'branches', hint: "Empty = employee's current branch" },
            { key: 'to_branch_id', label: 'To Branch', type: 'select', source: 'branches' },
            descriptionField(),
        ],
        validate: (f) => (!f.to_hr_department_id && !f.to_branch_id ? 'Choose a department or branch to transfer to' : null),
    },
    {
        resource: 'resignations',
        title: 'Resignations',
        singular: 'Resignation',
        subtitle: "Resignations. The resignation date is the last working day and becomes the employee's exit date.",
        dateKey: 'resignation_date',
        columns: [
            employeeColumn(),
            dateColumn('notice_date', 'Notice Date'),
            dateColumn('resignation_date', 'Resignation Date'),
            { key: 'description', label: 'Description', truncate: true, value: r => r.description || '' },
        ],
        fields: [
            employeeField(),
            dateField('notice_date', 'Notice Date', false),
            dateField('resignation_date', 'Resignation Date'),
            descriptionField(),
        ],
    },
    {
        resource: 'complaints',
        title: 'Complaints',
        singular: 'Complaint',
        subtitle: 'Complaints one employee files against another.',
        dateKey: 'complaint_date',
        statusOptions: STATUS_OPTIONS,
        nameKey: 'complaint_title',
        columns: [
            employeeColumn('complainant', 'Complaint From'),
            employeeColumn('accused', 'Complaint Against'),
            { key: 'complaint_title', label: 'Title', value: r => r.complaint_title },
            dateColumn('complaint_date', 'Complaint Date'),
            statusColumn(),
        ],
        fields: [
            employeeField('complaint_from', 'Complaint From'),
            employeeField('complaint_against', 'Complaint Against'),
            { key: 'complaint_title', label: 'Title', required: true },
            dateField('complaint_date', 'Complaint Date'),
            statusField(),
            descriptionField(),
        ],
        validate: (f) => (f.complaint_from && f.complaint_from === f.complaint_against ? 'An employee cannot complain against themselves' : null),
    },
    {
        resource: 'warnings',
        title: 'Warnings',
        singular: 'Warning',
        subtitle: 'Warnings issued to employees. Warning types are set in HR Settings.',
        dateKey: 'warning_date',
        statusOptions: STATUS_OPTIONS,
        nameKey: 'subject',
        columns: [
            employeeColumn(),
            { key: 'subject', label: 'Subject', value: r => r.subject },
            { key: 'warning_type', label: 'Warning Type', value: r => r.warning_type?.name || '—' },
            dateColumn('warning_date', 'Warning Date'),
            statusColumn(),
        ],
        fields: [
            employeeField(),
            { key: 'warning_type_id', label: 'Warning Type', type: 'select', source: 'warning_types' },
            { key: 'subject', label: 'Subject', required: true },
            dateField('warning_date', 'Warning Date'),
            statusField(),
            descriptionField(),
        ],
    },
    {
        resource: 'terminations',
        title: 'Terminations',
        singular: 'Termination',
        subtitle: "Terminations. The termination date becomes the employee's exit date. Termination types are set in HR Settings.",
        dateKey: 'termination_date',
        columns: [
            employeeColumn(),
            { key: 'termination_type', label: 'Termination Type', value: r => r.termination_type?.name || '—' },
            dateColumn('notice_date', 'Notice Date'),
            dateColumn('termination_date', 'Termination Date'),
            { key: 'description', label: 'Description', truncate: true, value: r => r.description || '' },
        ],
        fields: [
            employeeField(),
            { key: 'termination_type_id', label: 'Termination Type', type: 'select', source: 'termination_types' },
            dateField('notice_date', 'Notice Date'),
            dateField('termination_date', 'Termination Date'),
            descriptionField(),
        ],
    },
    {
        resource: 'travels',
        title: 'Travels',
        singular: 'Travel',
        subtitle: 'Business trips with their budget and approval status. Arrangement types are set in HR Settings.',
        dateKey: 'start_date',
        statusOptions: TRAVEL_STATUS_OPTIONS,
        nameKey: 'purpose_of_visit',
        columns: [
            employeeColumn(),
            { key: 'purpose_of_visit', label: 'Purpose', value: r => r.purpose_of_visit },
            { key: 'place_of_visit', label: 'Place', value: r => r.place_of_visit },
            { key: 'dates', label: 'Dates', value: r => `${formatDate(r.start_date)} – ${formatDate(r.end_date)}` },
            { key: 'travel_mode', label: 'Mode', value: r => (r.travel_mode ? optionLabel(TRAVEL_MODE_OPTIONS, r.travel_mode) : '—') },
            { key: 'expected_budget', label: 'Expected Budget', align: 'right', value: r => money(r.expected_budget) },
            { key: 'actual_budget', label: 'Actual Budget', align: 'right', value: r => money(r.actual_budget) },
            statusColumn(TRAVEL_STATUS_OPTIONS),
        ],
        fields: [
            employeeField(),
            { key: 'travel_type_id', label: 'Arrangement Type', type: 'select', source: 'travel_types' },
            { key: 'purpose_of_visit', label: 'Purpose Of Visit', required: true },
            { key: 'place_of_visit', label: 'Place Of Visit', required: true },
            dateField('start_date', 'Start Date'),
            dateField('end_date', 'End Date'),
            { key: 'expected_budget', label: 'Expected Budget', type: 'number' },
            { key: 'actual_budget', label: 'Actual Budget', type: 'number' },
            { key: 'travel_mode', label: 'Travel Mode', type: 'select', options: TRAVEL_MODE_OPTIONS },
            statusField(TRAVEL_STATUS_OPTIONS),
            descriptionField(),
        ],
        validate: (f) => (f.start_date && f.end_date && f.end_date < f.start_date ? 'End date cannot be before the start date' : null),
    },
    {
        resource: 'logbooks',
        title: 'Vehicle Logbook',
        singular: 'Log',
        plural: 'Log entries',
        subtitle: 'Trips, odometer readings and fuel filled for each company vehicle. Vehicles are set in HR Settings.',
        dateKey: 'log_date',
        nameKey: 'purpose_of_visit',
        // Extra list filters: `source` is a key of /api/hr/lookups.
        extraFilters: [{ key: 'vehicle_id', label: 'Vehicle', source: 'vehicles' }],
        columns: [
            { key: 'vehicle', label: 'Vehicle No', value: r => r.vehicle?.vehicle_no || '—' },
            employeeColumn(),
            { key: 'purpose_of_visit', label: 'Purpose of Visit', truncate: true, value: r => r.purpose_of_visit },
            { key: 'visit_location', label: 'Visit Location', value: r => r.visit_location },
            dateColumn('log_date', 'Date'),
            { key: 'starting_km', label: 'Starting Km', align: 'right', value: r => km(r.starting_km) },
            { key: 'ending_km', label: 'Ending Km', align: 'right', value: r => km(r.ending_km) },
            { key: 'distance_km', label: 'Distance (Km)', align: 'right', value: r => km(r.distance_km) },
            { key: 'fuel_quantity', label: 'Fuel Qty', align: 'right', value: r => km(r.fuel_quantity) },
            { key: 'fuel_amount', label: 'Fuel Amount', align: 'right', value: r => money(r.fuel_amount) },
        ],
        fields: [
            { key: 'vehicle_id', label: 'Vehicle', type: 'select', source: 'vehicles', required: true },
            { ...employeeField(), required: false },
            { key: 'purpose_of_visit', label: 'Purpose of Visit', required: true },
            { key: 'visit_location', label: 'Visit Location', required: true },
            { key: 'starting_km', label: 'Starting Km', type: 'number', required: true },
            { key: 'ending_km', label: 'Ending Km', type: 'number' },
            dateField('log_date', 'Date'),
            { key: 'fuel_quantity', label: 'Fuel Filled Quantity', type: 'number', required: true, hint: 'Litres; 0 if none' },
            { key: 'fuel_amount', label: 'Fuel Filled Amount', type: 'number', required: true, hint: '0 if none' },
        ],
        validate: (f) => (f.ending_km !== '' && f.ending_km != null && f.starting_km !== '' && Number(f.ending_km) < Number(f.starting_km)
            ? 'Ending km cannot be less than the starting km' : null),
    },
]

export const coreHrPage = (resource) => CORE_HR_PAGES.find(p => p.resource === resource)
