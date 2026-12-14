import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { schedule4DefaultNotes, schedule4PolicyFields } from '@/components/policies/data/schedule4PolicyFields'
import { formatNepaliAmount } from '@/lib/nepaliNumbers'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
    for (const source of sources) {
        const value = getPath(context, source)
        if (value !== undefined && value !== null && value !== '') return value
    }
    return ''
}

const joinValues = (...values) => values.filter(value => value !== undefined && value !== null && value !== '').join(', ')
const formatLimitAmount = value => formatNepaliAmount(value, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const insurerDetails = context => joinValues(
    context.insurer?.name_np || context.insurer?.name,
    context.insurer?.address_np || context.insurer?.address,
)
const vehicleMake = context => joinValues(context.policy?.manufacturing_company, context.policy?.vehicle_model)
const validityPeriods = context => {
    const from = firstValue(context, ['policy.policy_period_from', 'policy.risk_start_date'])
    const to = firstValue(context, ['policy.policy_period_to', 'policy.risk_end_date'])

    if (!from && !to) return []

    return [{
        from,
        to,
        certifyingOfficer: firstValue(context, ['policy.authorized_name', 'policy.certifying_officer']),
        stamp: firstValue(context, ['policy.authorized_stamp']),
        remarks: firstValue(context, ['policy.validity_remarks']),
    }]
}
const schedule4Notes = context => {
    const notes = context.policy?.schedule4_notes
    if (Array.isArray(notes)) return notes.filter(note => note !== undefined && note !== null && note !== '')
    if (typeof notes === 'string' && notes.trim()) return notes.split(/\r?\n/).filter(Boolean)
    return schedule4DefaultNotes
}

// Schedule 4, 4.1 and 4.2 all resolve through this list.
export const schedule4Relations = [
    { target: 'insurerNameAndAddress', resolve: insurerDetails },
    { target: 'certificateNumber', sources: ['policy.certificate_number', 'policy.certificate_no'] },
    { target: 'certificateIssueDate', sources: ['policy.certificate_issue_date', 'policy.issue_date_ad', 'policy.issue_date'] },
    { target: 'insuredName', sources: ['client.kyc_detail.name_np', 'policy.name_np', 'client.c_name', 'clientName'] },
    { target: 'insuredAddress', sources: ['client.permanentAddressNp', 'client.permanent_address_np', 'policy.permanent_address_np', 'client.c_address'] },
    {
        target: 'telephoneNumber',
        sources: ['client.kyc_detail.phone_no', 'client.kyc_detail.mobile_number', 'policy.phone_no', 'policy.mobile_number', 'client.c_phone'],
    },
    { target: 'policyNumber', sources: ['policy.policy_number', 'policy.policy_no'] },
    ...schedule4PolicyFields.map(field => ({ target: field.value, sources: field.sources, format: formatLimitAmount })),
    { target: 'vehicleType', sources: ['policy.type_of_vehicle', 'policy.motorcycle_insurance_type'] },
    { target: 'vehicleMake', resolve: vehicleMake },
    { target: 'registrationNumber', sources: ['policy.vehicle_registration_no'] },
    { target: 'registrationDate', sources: ['policy.registration_date'] },
    { target: 'chassisNumber', sources: ['policy.chasis_no', 'policy.chassis_no'] },
    { target: 'engineNumber', sources: ['policy.engine_no'] },
    { target: 'carryingCapacity', sources: ['policy.total_number_of_seats', 'policy.carrying_capacity'] },
    { target: 'validityPeriods', resolve: validityPeriods },
    { target: 'notes', resolve: schedule4Notes },
    { target: 'stickerCompanyName', sources: ['insurer.name_np', 'insurer.name', 'insurer.company_name'] },
    { target: 'companyAddress', sources: ['insurer.address_np', 'insurer.address'] },
    { target: 'companyPhone', sources: ['insurer.phone'] },
    { target: 'companyFax', sources: ['insurer.fax'] },
    { target: 'companyEmail', sources: ['insurer.email'] },
    { target: 'stickerLogoUrl', sources: ['insurer.logo_url'] },
    { target: 'stickerCertificateNumber', sources: ['policy.certificate_number', 'policy.certificate_no'] },
    { target: 'stickerIssueDate', sources: ['policy.certificate_issue_date', 'policy.issue_date_ad', 'policy.issue_date'] },
    { target: 'stickerValidityFrom', sources: ['policy.policy_period_from', 'policy.risk_start_date'] },
    { target: 'stickerValidityTo', sources: ['policy.policy_period_to', 'policy.risk_end_date'] },
    { target: 'transfereeName', sources: ['policy.transferee_name', 'policy.new_insured_name'] },
    { target: 'transfereeOccupation', sources: ['policy.transferee_occupation', 'policy.new_insured_occupation'] },
]

export function buildSchedule4Data(context) {
    return schedule4Relations.reduce((data, relation) => {
        let value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
        value = formatRelationValue(relation, value, context, 'np')
        data[relation.target] = value ?? ''
        return data
    }, {})
}
