import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { formatNepaliAmount, numericValue, toNepaliDigits } from '@/lib/nepaliNumbers'

const getPath = (source, path) => path.split('.').reduce((value, key) => value?.[key], source)

const firstValue = (context, sources = []) => {
    for (const source of sources) {
        const value = getPath(context, source)
        if (value !== undefined && value !== null && value !== '') return value
    }
    return ''
}

const formatAmount = value => formatNepaliAmount(value)

const optionalAmount = value => value === undefined || value === null || value === '' ? '' : formatAmount(value)

const governmentTypeLabel = value => ({
    government: 'सरकारी',
    non_government: 'सरकारी बाहेक',
}[value] || value)

const totalDeclaredValue = context => {
    const vehicleValue = numericValue(context.policy?.declared_price_excluding_others_goods)
    const accessoriesValue = numericValue(context.policy?.declared_value_of_others_property)

    return vehicleValue || accessoriesValue ? formatAmount(vehicleValue + accessoriesValue) : ''
}

const answers = context => {
    const savedAnswers = context.policy?.schedule5_answers || context.policy?.proposal_answers || {}
    const result = { ...savedAnswers }
    const availableAnswers = {
        1: firstValue(context, ['policy.motorcycle_insurance_type']),
        2: firstValue(context, ['policy.voluntary_excess']),
        10: firstValue(context, ['policy.no_claim_year']),
        13: firstValue(context, ['policy.rsd_terrorism_cover']),
    }

    Object.entries(availableAnswers).forEach(([number, value]) => {
        if ((result[number] === undefined || result[number] === null || result[number] === '') && value !== '') {
            result[number] = value
        }
    })

    return result
}

const questionnaireRows = context => {
    const rows = firstValue(context, ['policy.schedule5_questionnaire_rows'])
    if (!Array.isArray(rows)) return rows

    return rows.map(row => ({
        ...row,
        sn: toNepaliDigits(row?.sn ?? ''),
        question: toNepaliDigits(row?.question ?? ''),
        answer: toNepaliDigits(row?.answer ?? ''),
    }))
}

const localizedAnswers = context => {
    const sourceAnswers = answers(context)

    return Object.fromEntries(Object.entries(sourceAnswers).map(([key, value]) => [
        key,
        value && typeof value === 'object' && !Array.isArray(value)
            ? Object.fromEntries(Object.entries(value).map(([nestedKey, nestedValue]) => [nestedKey, toNepaliDigits(nestedValue)]))
            : toNepaliDigits(value),
    ]))
}

// Schedule 5 identity, vehicle and proposal answers all resolve through this list.
export const schedule5Relations = [
    { target: 'governmentTypeLabel', sources: ['policy.government_type'], format: governmentTypeLabel },
    { target: 'proposerName', sources: ['proposerClient.kyc_detail.name_np', 'proposerClient.kyc_detail.name_en', 'policy.proposer_name', 'client.kyc_detail.name_np', 'policy.name_np', 'client.c_name', 'clientName'] },
    { target: 'proposerAddress', sources: ['policy.proposer_address', 'client.permanentAddressNp', 'client.permanent_address_np', 'policy.permanent_address_np', 'client.c_address'] },
    {
        target: 'proposerTelephone',
        sources: ['client.kyc_detail.phone_no', 'client.kyc_detail.mobile_number', 'policy.proposer_telephone', 'policy.phone_no', 'policy.mobile_number', 'client.c_phone'],
    },
    { target: 'proposerEmail', sources: ['policy.proposer_email', 'policy.email', 'client.email'] },
    {
        target: 'proposerOccupation',
        sources: ['client.kyc_detail.occupation.value_np', 'client.kyc_detail.occupation.value_en', 'policy.proposer_occupation', 'policy.occupation'],
    },
    { target: 'relatedPersonName', sources: ['policy.related_person_name'] },
    { target: 'relatedPersonAddress', sources: ['policy.related_person_address'] },
    { target: 'relatedPersonTelephone', sources: ['policy.related_person_telephone'] },
    { target: 'relatedPersonEmail', sources: ['policy.related_person_email'] },
    { target: 'relatedPersonOccupation', sources: ['policy.related_person_occupation'] },
    { target: 'engineNumber', sources: ['policy.engine_no'] },
    { target: 'chassisNumber', sources: ['policy.chasis_no', 'policy.chassis_no'] },
    { target: 'registrationNumber', sources: ['policy.vehicle_registration_no'] },
    { target: 'manufacturer', sources: ['policy.manufacturing_company'] },
    { target: 'make', sources: ['policy.type_of_vehicle'] },
    { target: 'model', sources: ['policy.vehicle_model'] },
    { target: 'manufacturedYear', sources: ['policy.year_of_manufacture'] },
    { target: 'cubicCapacity', sources: ['policy.cubic_capacity_cc'] },
    { target: 'registrationDate', sources: ['policy.registration_date'] },
    { target: 'vehicleDeclaredValue', sources: ['policy.declared_price_excluding_others_goods'], format: optionalAmount },
    { target: 'accessoriesDeclaredValue', sources: ['policy.declared_value_of_others_property'], format: optionalAmount },
    { target: 'purchaseDate', sources: ['policy.purchase_date'] },
    { target: 'purchaseCondition', sources: ['policy.purchase_condition'] },
    { target: 'totalDeclaredValue', resolve: totalDeclaredValue },
    { target: 'questionnaireRows', resolve: questionnaireRows },
    { target: 'schedule5Notes', sources: ['policy.schedule5_notes'] },
    { target: 'answers', resolve: localizedAnswers },
    { target: 'policyPeriodFrom', sources: ['policy.policy_period_from', 'policy.risk_start_date'] },
    { target: 'policyPeriodTo', sources: ['policy.policy_period_to', 'policy.risk_end_date'] },
    { target: 'companyName', sources: ['insurer.name_np', 'insurer.name'] },
    { target: 'declarationDate', sources: ['policy.declaration_date', 'policy.proposal_date'] },
    { target: 'agentName', sources: ['policy.insurance_agent_details', 'policy.agency'] },
    { target: 'proposerSignature', sources: ['policy.proposer_signature', 'policy.insured_signature'] },
]

export function buildSchedule5Data(context) {
    return schedule5Relations.reduce((data, relation) => {
        let value = relation.resolve ? relation.resolve(context) : firstValue(context, relation.sources)
        value = formatRelationValue(relation, value, context, 'np')
        data[relation.target] = value ?? ''
        return data
    }, {})
}
