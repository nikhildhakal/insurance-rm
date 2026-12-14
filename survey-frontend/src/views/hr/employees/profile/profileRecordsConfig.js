// Emergency contacts, qualifications and work experience on the employee profile.
// API: /api/hr/employees/{id}/{resource}. Lookups come from /api/hr/lookups.
import { formatDate } from '@/views/hr/leaves/leaveFormat'

const period = (r) => (r.from_date || r.to_date ? `${formatDate(r.from_date) || '—'} to ${formatDate(r.to_date) || 'Present'}` : '—')
const join = (...parts) => parts.filter(Boolean).join(', ')

// `value` gives the cell text (searched and exported); `badges` adds small labels under it.
export const PROFILE_RECORDS = {
    contacts: {
        title: 'Emergency Contacts',
        singular: 'Contact',
        subtitle: 'People to reach in an emergency. Relation types are set in HR Settings.',
        nameKey: 'contact_name',
        columns: [
            {
                key: 'contact_name', label: 'Name', value: r => r.contact_name,
                badges: r => [r.is_primary && 'Primary', r.is_dependent && 'Dependent'].filter(Boolean),
            },
            { key: 'relation', label: 'Relation', value: r => r.relation_type?.name || '—' },
            { key: 'phone', label: 'Phone', value: r => join(r.personal_phone, r.home_phone, r.work_phone && `${r.work_phone}${r.work_phone_ext ? ` ext ${r.work_phone_ext}` : ''}`) || '—' },
            { key: 'email', label: 'Email', value: r => join(r.personal_email, r.work_email) || '—' },
            { key: 'address', label: 'Address', value: r => join(r.address1, r.address2, r.city, r.state, r.zip, r.country?.name) || '—' },
        ],
        fields: [
            { key: 'contact_name', label: 'Name', required: true },
            { key: 'relation_type_id', label: 'Relation', type: 'select', source: 'relation_types' },
            { key: 'is_primary', label: 'Primary contact', type: 'checkbox', default: false },
            { key: 'is_dependent', label: 'Dependent', type: 'checkbox', default: false },
            { key: 'personal_phone', label: 'Personal Phone', type: 'tel' },
            { key: 'home_phone', label: 'Home Phone', type: 'tel' },
            { key: 'work_phone', label: 'Work Phone', type: 'tel' },
            { key: 'work_phone_ext', label: 'Work Phone Ext.' },
            { key: 'personal_email', label: 'Personal Email', type: 'email' },
            { key: 'work_email', label: 'Work Email', type: 'email' },
            { key: 'address1', label: 'Address Line 1' },
            { key: 'address2', label: 'Address Line 2' },
            { key: 'city', label: 'City' },
            { key: 'state', label: 'State / Province' },
            { key: 'zip', label: 'ZIP / Postal Code' },
            { key: 'country_id', label: 'Country', type: 'select', source: 'countries' },
        ],
    },
    qualifications: {
        title: 'Qualifications',
        singular: 'Qualification',
        subtitle: 'Education history. Education levels, languages and skills are set in HR Settings.',
        nameKey: 'institution_name',
        columns: [
            { key: 'institution_name', label: 'School / University', value: r => r.institution_name },
            { key: 'education_level', label: 'Education Level', value: r => r.education_level?.name || '—' },
            { key: 'period', label: 'Time Period', value: period },
            { key: 'language', label: 'Language', value: r => r.language?.name || '—' },
            { key: 'skill', label: 'Skill', value: r => r.skill?.name || '—' },
        ],
        fields: [
            { key: 'institution_name', label: 'School / University', required: true },
            { key: 'education_level_id', label: 'Education Level', type: 'select', source: 'education_levels' },
            { key: 'from_date', label: 'From', type: 'date' },
            { key: 'to_date', label: 'To', type: 'date' },
            { key: 'language_id', label: 'Language', type: 'select', source: 'languages' },
            { key: 'skill_id', label: 'Skill', type: 'select', source: 'skills' },
            { key: 'description', label: 'Description', type: 'textarea', span: 2 },
        ],
    },
    'work-experiences': {
        title: 'Work Experience',
        singular: 'Work Experience',
        subtitle: 'Previous jobs before joining.',
        nameKey: 'company_name',
        columns: [
            { key: 'company_name', label: 'Company', value: r => r.company_name },
            { key: 'post', label: 'Post', value: r => r.post },
            { key: 'period', label: 'Time Period', value: period },
            { key: 'description', label: 'Description', truncate: true, value: r => r.description || '' },
        ],
        fields: [
            { key: 'company_name', label: 'Company', required: true },
            { key: 'post', label: 'Post', required: true },
            { key: 'from_date', label: 'From', type: 'date' },
            { key: 'to_date', label: 'To', type: 'date' },
            { key: 'description', label: 'Description', type: 'textarea', span: 2 },
        ],
    },
}
