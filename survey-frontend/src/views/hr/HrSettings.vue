<template>
    <AppLayout>
        <div class="space-y-2">
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div class="flex min-w-max" role="tablist" aria-label="HR settings">
                    <button v-for="tab in TABS" :id="`${tab.resource}-tab`" :key="tab.resource" type="button"
                        role="tab" :aria-controls="`${tab.resource}-panel`" :aria-selected="activeTab.resource === tab.resource"
                        :class="[
                            'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab.resource === tab.resource
                                ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-950/40 dark:text-indigo-300'
                                : 'border-transparent text-gray-500 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100',
                        ]" @click="selectTab(tab.resource)">
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <div :id="`${activeTab.resource}-panel`" role="tabpanel" :aria-labelledby="`${activeTab.resource}-tab`">
                <HrSettingsTab :key="activeTab.resource" :config="activeTab" :lookups="lookups"
                    @changed="loadLookups" />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import HrSettingsTab from '@/views/hr/settings/HrSettingsTab.vue'
import api from '@/lib/axios'
import { formatPeriod } from '@/views/hr/leaves/leaveFormat'

const DAY_SHORT = { sunday: 'Sun', monday: 'Mon', tuesday: 'Tue', wednesday: 'Wed', thursday: 'Thu', friday: 'Fri', saturday: 'Sat' }
const hhmm = (t) => (t ? t.slice(0, 5) : '')
const activeLabel = (row) => (row.is_active ? 'Active' : 'Inactive')
const employeeName = (e) => [e.first_name, e.last_name].filter(Boolean).join(' ')

// Working days and the first day's hours, e.g. "Sun–Fri · 10:00–17:00".
const shiftSummary = (row) => {
    const days = Object.keys(DAY_SHORT).filter(d => row[`${d}_in`] || row[`${d}_out`])
    if (!days.length) return 'No working days'
    const first = days[0]
    const contiguous = days.length > 2 && days.every((d, i) => i === 0 || Object.keys(DAY_SHORT).indexOf(d) === Object.keys(DAY_SHORT).indexOf(days[i - 1]) + 1)
    const label = contiguous ? `${DAY_SHORT[first]}–${DAY_SHORT[days.at(-1)]}` : days.map(d => DAY_SHORT[d]).join(', ')
    return `${label} · ${hhmm(row[`${first}_in`]) || '?'}–${hhmm(row[`${first}_out`]) || '?'}`
}

const TABS = [
    {
        resource: 'departments',
        label: 'Department',
        title: 'Departments',
        subtitle: 'HR departments (separate from insurance departments).',
        singular: 'Department',
        nameKey: 'name',
        columns: [
            { key: 'name', label: 'Name', sortable: true },
            { key: 'head', label: 'Department Head', sortable: false, format: r => (r.head ? employeeName(r.head) : '—') },
            { key: 'designations_count', label: 'Designations', sortable: true },
            { key: 'employees_count', label: 'Employees', sortable: true },
            { key: 'is_active', label: 'Status', sortable: false, badge: true, format: activeLabel },
        ],
        fields: [
            { key: 'name', label: 'Name', required: true },
            { key: 'department_head_id', label: 'Department Head', type: 'select', source: 'employees', optionLabel: e => (e.staff_id ? `${e.name} (${e.staff_id})` : e.name) },
            { key: 'is_active', label: 'Active', type: 'checkbox', default: true },
        ],
    },
    {
        resource: 'designations',
        label: 'Designation',
        title: 'Designations',
        subtitle: 'Job titles, optionally grouped under a department.',
        singular: 'Designation',
        nameKey: 'name',
        columns: [
            { key: 'name', label: 'Name', sortable: true },
            { key: 'department', label: 'Department', sortable: false, format: r => r.department?.name || '—' },
            { key: 'employees_count', label: 'Employees', sortable: true },
            { key: 'is_active', label: 'Status', sortable: false, badge: true, format: activeLabel },
        ],
        fields: [
            { key: 'name', label: 'Name', required: true },
            { key: 'hr_department_id', label: 'Department', type: 'select', source: 'departments', optionLabel: d => d.name },
            { key: 'is_active', label: 'Active', type: 'checkbox', default: true },
        ],
    },
    {
        resource: 'office-shifts',
        label: 'Office Shift',
        title: 'Office Shifts',
        subtitle: 'Working hours per weekday. Leave a day empty for a day off.',
        singular: 'Office Shift',
        nameKey: 'shift_name',
        shiftDays: true,
        columns: [
            { key: 'shift_name', label: 'Name', sortable: true },
            { key: 'schedule', label: 'Schedule', sortable: false, format: shiftSummary },
            { key: 'employees_count', label: 'Employees', sortable: true },
            { key: 'is_default', label: 'Default', sortable: false, badge: true, format: r => (r.is_default ? 'Default' : '—') },
        ],
        fields: [
            { key: 'shift_name', label: 'Shift Name', required: true },
            { key: 'is_default', label: 'Default shift for new employees', type: 'checkbox', default: false },
        ],
    },
    {
        resource: 'employee-statuses',
        label: 'Employee Status',
        title: 'Employee Statuses',
        subtitle: 'Employment types such as Permanent, Probation or Contract.',
        singular: 'Employee Status',
        nameKey: 'title',
        columns: [
            { key: 'title', label: 'Title', sortable: true },
            { key: 'employees_count', label: 'Employees', sortable: true },
        ],
        fields: [{ key: 'title', label: 'Title', required: true }],
    },
    {
        resource: 'leave-types',
        endpoint: '/api/hr/leave-types',
        label: 'Leave Type',
        title: 'Leave Types',
        subtitle: 'Yearly allowance per employee. Leave "Days per year" empty for unlimited types such as unpaid leave.',
        singular: 'Leave Type',
        nameKey: 'name',
        columns: [
            { key: 'name', label: 'Name', sortable: true },
            {
                key: 'allocated_days', label: 'Days per Year', sortable: true,
                format: r => (r.allocated_days == null ? 'Unlimited' : String(Number(r.allocated_days))),
            },
            {
                key: 'counts_non_working_days', label: 'Counts', sortable: false,
                format: r => (r.counts_non_working_days ? 'Calendar days' : 'Working days'),
            },
            { key: 'leaves_count', label: 'Leave Requests', sortable: true },
            { key: 'is_active', label: 'Status', sortable: false, badge: true, format: activeLabel },
        ],
        fields: [
            { key: 'name', label: 'Name', required: true },
            { key: 'allocated_days', label: 'Days per Year', inputType: 'number', hint: 'Whole or half days. Empty = unlimited.' },
            { key: 'counts_non_working_days', label: 'Count weekly offs and holidays too (e.g. maternity leave)', type: 'checkbox', default: false },
            { key: 'is_active', label: 'Active', type: 'checkbox', default: true },
        ],
    },
]

TABS.push({
    resource: 'holidays',
    endpoint: '/api/hr/holidays',
    label: 'Holiday',
    title: 'Holidays',
    subtitle: 'Published holidays are not counted as leave days. Leave saved earlier keeps its day count.',
    singular: 'Holiday',
    nameKey: 'name',
    columns: [
        { key: 'name', label: 'Name', sortable: true },
        { key: 'start_date', label: 'Date', sortable: true, format: r => formatPeriod(r) },
        { key: 'branch', label: 'Branch', sortable: false, format: r => r.branch?.branch_name_english || 'All branches' },
        { key: 'is_published', label: 'Status', sortable: false, badge: true, format: r => (r.is_published ? 'Published' : 'Draft') },
    ],
    fields: [
        { key: 'name', label: 'Name', required: true },
        { key: 'branch_id', label: 'Branch', type: 'select', source: 'branches', optionLabel: b => b.branch_name_english, hint: 'Empty = all branches' },
        { key: 'start_date', label: 'Start Date', inputType: 'date', required: true },
        { key: 'end_date', label: 'End Date', inputType: 'date', required: true },
        { key: 'description', label: 'Description' },
        { key: 'is_published', label: 'Published', type: 'checkbox', default: true },
    ],
})

// Simple named lookups: award, warning, termination and travel arrangement types, contact relations and qualification lists.
const typeTab = (resource, label, subtitle, usedBy, usedByLabel) => ({
    resource,
    label,
    title: `${label}s`,
    subtitle,
    singular: label,
    nameKey: 'name',
    columns: [
        { key: 'name', label: 'Name', sortable: true },
        { key: `${usedBy}_count`, label: usedByLabel, sortable: true },
    ],
    fields: [{ key: 'name', label: 'Name', required: true }],
})

TABS.push(
    typeTab('award-types', 'Award Type', 'Kinds of awards, such as Employee of the Month.', 'awards', 'Awards'),
    typeTab('warning-types', 'Warning Type', 'Kinds of warnings, such as Verbal or Written.', 'warnings', 'Warnings'),
    typeTab('termination-types', 'Termination Type', 'Reasons for termination, such as Misconduct.', 'terminations', 'Terminations'),
    typeTab('travel-types', 'Travel Arrangement', 'How a travel is arranged, such as Company Arranged or Self Arranged.', 'travels', 'Travels'),
    typeTab('relation-types', 'Relation Type', 'How an emergency contact is related to the employee, such as Spouse or Father.', 'contacts', 'Contacts'),
    typeTab('education-levels', 'Education Level', 'Qualification levels, such as SLC, +2 or Bachelor.', 'qualifications', 'Qualifications'),
    typeTab('languages', 'Language', 'Languages an employee can list on a qualification.', 'qualifications', 'Qualifications'),
    typeTab('skills', 'Skill', 'General skills an employee can list on a qualification.', 'qualifications', 'Qualifications'),
    typeTab('training-types', 'Training Type', 'Kinds of training, such as Technical or Safety.', 'trainings', 'Trainings'),
)

TABS.push({
    resource: 'vehicles',
    label: 'Vehicle',
    title: 'Vehicles',
    subtitle: 'Company vehicles used in the logbook. A vehicle with logbook entries cannot be deleted; mark it inactive instead.',
    singular: 'Vehicle',
    nameKey: 'vehicle_no',
    columns: [
        { key: 'vehicle_no', label: 'Vehicle No', sortable: true },
        { key: 'name', label: 'Name / Model', sortable: true, format: r => r.name || '—' },
        { key: 'logs_count', label: 'Logbook Entries', sortable: true },
        { key: 'is_active', label: 'Status', sortable: false, badge: true, format: activeLabel },
    ],
    fields: [
        { key: 'vehicle_no', label: 'Vehicle No', required: true, hint: 'e.g. Lu 3 Cha 8489' },
        { key: 'name', label: 'Name / Model' },
        { key: 'is_active', label: 'Active', type: 'checkbox', default: true },
    ],
})

// Employee hierarchy: ranked levels, then who holds each post over which area.
const SCOPE_LABELS = { company: 'Whole company', department: 'Department', province: 'Province', branch: 'Branch', none: 'None (staff)' }
const levelScope = (form, lookups) => (lookups.hierarchy_levels || []).find(l => String(l.id) === String(form.hierarchy_level_id))?.scope

TABS.push({
    resource: 'hierarchy-levels',
    label: 'Hierarchy Level',
    title: 'Hierarchy Levels',
    subtitle: 'Ranks used to route leave approval; 1 is the top. Scope is the area an incharge of that level covers. Staff (scope None) is everyone without a post.',
    singular: 'Hierarchy Level',
    nameKey: 'name',
    sortField: 'rank',
    columns: [
        { key: 'rank', label: 'Rank', sortable: true },
        { key: 'name', label: 'Name', sortable: true },
        { key: 'scope', label: 'Scope', sortable: false, format: r => SCOPE_LABELS[r.scope] || r.scope },
        { key: 'assignments_count', label: 'Incharges', sortable: true },
        { key: 'is_active', label: 'Status', sortable: false, badge: true, format: activeLabel },
    ],
    fields: [
        { key: 'name', label: 'Name', required: true },
        { key: 'rank', label: 'Rank', inputType: 'number', required: true, hint: '1 = top (CEO). Must be unique.' },
        {
            key: 'scope', label: 'Scope', type: 'select', source: 'hierarchy_scopes', optionLabel: o => o.name, sort: false,
            required: true, hint: 'Cannot change while the level has incharges.',
        },
        { key: 'is_active', label: 'Active', type: 'checkbox', default: true },
    ],
}, {
    resource: 'hierarchy-assignments',
    endpoint: '/api/hr/hierarchy-assignments',
    label: 'Incharge',
    title: 'Incharges',
    subtitle: 'Who holds each post. Leave goes to the nearest incharge above the employee: Head Office staff via Department Incharge, branch staff via Branch then Province Incharge, then DCEO and CEO.',
    singular: 'Incharge',
    nameKey: 'area_label',
    sortField: '', // keep the API order: level rank, then area
    deleteName: r => `${r.level?.name} · ${r.area_label} (${r.employee?.full_name || '—'})`,
    columns: [
        { key: 'level', label: 'Level', sortable: false, format: r => r.level?.name },
        { key: 'area_label', label: 'Area', sortable: true },
        { key: 'employee', label: 'Incharge', sortable: false, format: r => [r.employee?.full_name, r.employee?.staff_id].filter(Boolean).join(' · ') || '—' },
    ],
    fields: [
        { key: 'hierarchy_level_id', label: 'Level', type: 'select', source: 'hierarchy_levels', optionLabel: l => l.name, required: true, sort: false },
        {
            key: 'hr_department_id', label: 'Department', type: 'select', source: 'departments', optionLabel: d => d.name, required: true,
            visible: (f, l) => levelScope(f, l) === 'department',
        },
        {
            key: 'province', label: 'Province', type: 'select', source: 'provinces', optionLabel: p => `${p.id} · ${p.name}`, required: true, sort: false,
            visible: (f, l) => levelScope(f, l) === 'province',
        },
        {
            key: 'branch_id', label: 'Branch', type: 'select', source: 'branches', optionLabel: b => b.branch_name_english, required: true,
            visible: (f, l) => levelScope(f, l) === 'branch',
        },
        {
            key: 'employee_id', label: 'Employee', type: 'select', source: 'employees',
            optionLabel: e => [e.name, e.staff_id].filter(Boolean).join(' · '), required: true,
        },
    ],
})

const route = useRoute()
const router = useRouter()

const activeTab = computed(() => TABS.find(t => t.resource === route.query.tab) || TABS[0])
const selectTab = (resource) => router.replace({ query: { ...route.query, tab: resource } })

const lookups = ref({ departments: [], employees: [] })
async function loadLookups() {
    try {
        const { data } = await api.get('/api/hr/lookups')
        lookups.value = {
            ...data,
            hierarchy_scopes: Object.entries(SCOPE_LABELS).map(([id, name]) => ({ id, name })),
        }
    } catch {
        // Select fields fall back to empty options; the tab itself still works.
    }
}

onMounted(loadLookups)
</script>
