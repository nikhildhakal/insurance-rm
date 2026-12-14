const formatDateOnly = (value) => {
    if (!value) return ''

    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? '' : value.toISOString().slice(0, 10)
    }

    if (typeof value === 'string') {
        const trimmed = value.trim()
        if (!trimmed) return ''

        if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
            return trimmed
        }

        const parsed = new Date(trimmed)
        if (Number.isNaN(parsed.getTime())) {
            return trimmed
        }

        return parsed.toISOString().slice(0, 10)
    }

    return ''
}

const periodCover = (policy) => {
    const startDate = formatDateOnly(policy?.period_cover_start)
    const endDate = formatDateOnly(policy?.period_cover_end)

    if (startDate && endDate) {
        return `${startDate} to ${endDate}`
    }
    return ''
}

export const getPolicyDetailRows = (client, policy, claim, vehicle) => [
    {
        cells: [
            { text: 'Insured Name', bg: 'lightgray', class: 'font-semibold' },
            { text: client?.c_name || '', colspan: 3 }
        ],
    },
    {
        cells: [
            { text: 'A/C', bg: 'lightgray', class: 'font-semibold' },
            { text: vehicle?.ac || '', colspan: 3 }
        ]
    },
    {
        cells: [
            { text: 'Policy No', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.policy_no || '', colspan: 3 }
        ]
    },
    {
        cells: [
            { text: 'Policy Issued District', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.district_name || '', colspan: 3 }
        ]
    },
    {
        cells: [
            { text: 'Claim No', bg: 'lightgray', class: 'font-semibold' },
            { text: claim?.claim_no || '', colspan: 3 }
        ]
    },
    {
        cells: [
            { text: 'Mandatory Excess', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.policy_excess_mandatory_val || '' },
            { text: 'Optional Excess', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.policy_excess_optional || '' }
        ]
    },
    {
        cells: [
            { text: 'Vehicle No', bg: 'lightgray', class: 'font-semibold' },
            { text: vehicle?.vehicle_number || '' },
            { text: 'Period Cover', bg: 'lightgray', class: 'font-semibold' },
            { text: periodCover(policy) }
        ]
    },
    {
        cells: [
            { text: 'Risk Covered', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.risk_covered || '' },
            { text: 'Sum Insured', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.sum_insured || '' }
        ]
    },
    {
        cells: [
            { text: 'Type of Policy', bg: 'lightgray', class: 'font-semibold' },
            { text: policy?.type_of_policy || '' },
            { text: 'Date of Incident', bg: 'lightgray', class: 'font-semibold' },
            { text: formatDateOnly(policy?.date_of_incident) }
        ]
    }
]
