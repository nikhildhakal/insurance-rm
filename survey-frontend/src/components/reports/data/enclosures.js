const capitalize = (str) => {
    return str.charAt(0).toUpperCase() + str.slice(1)
}

export const getEnclosuresRows = (client, claim) => {
    const enclosures = client?.enclosures || []
    const damageTypeName = claim?.damage_type?.display_name || ''
    const isBoth = damageTypeName === 'OD & TP'

    const headers = [
        { text: 'S.N.', bg: 'lightgray', class: 'font-semibold' },
        { text: 'Enclosure', bg: 'lightgray', class: 'font-semibold' },
        { text: 'Yes/No', bg: 'lightgray', class: 'font-semibold' }
    ]

    const leftEnclosures = [
        {
            cells: [
                { text: 'i.' },
                { text: 'Final Survey Report' },
                { text: capitalize(enclosures?.final_survey_report || '') }
            ]
        },
        {
            cells: [
                { text: 'ii.' },
                { text: 'Concerned submitted documents' },
                { text: capitalize(enclosures?.concerned_submitted_documents || '') }
            ]
        },
        {
            cells: [
                { text: 'iii.' },
                { text: 'Photographs' },
                { text: capitalize(enclosures?.photographs || '') }
            ]
        },
        {
            cells: [
                { text: 'iv.' },
                { text: 'Professional Fee and Expenses Bill' },
                { text: capitalize(enclosures?.professional_fee_expenses_bill || '') }
            ]
        },
        {
            cells: [
                { text: 'v.' },
                { text: 'Performance Service Fee Bill' },
                { text: capitalize(enclosures?.performance_service_fee_bill || '') }
            ]
        },
        {
            cells: [
                { text: 'vi.' },
                { text: 'Police Report' },
                { text: capitalize(enclosures?.police_report || '') }
            ]
        }
    ]
    const rightEnclosures = [
        {
            cells: [
                { text: 'vii.' },
                { text: `Estimates of Repair ${isBoth ? 'OD and TP' : damageTypeName}` },
                { text: capitalize(enclosures?.estimates_of_repair_od || '') }
            ]
        },
        {
            cells: [
                { text: 'viii.' },
                { text: `Final Bill of Repair ${isBoth ? 'OD and TP' : damageTypeName}` },
                { text: capitalize(enclosures?.final_bill_of_repair_od || '') }
            ]
        },
        {
            cells: [
                { text: 'ix.' },
                { text: `Copy of Bill Book ${isBoth ? 'OD and TP' : damageTypeName}` },
                { text: capitalize(enclosures?.copy_of_bill_book_od || '') }
            ]
        },
        {
            cells: [
                { text: 'x.' },
                { text: `Copy of License ${isBoth ? 'OD and TP' : damageTypeName}` },
                { text: capitalize(enclosures?.copy_of_license_od || '') }
            ]
        },
        {
            cells: [
                { text: 'xi.' },
                { text: 'Claim Form' },
                { text: capitalize(enclosures?.claim_form || '') }
            ]
        },
        {
            cells: [
                { text: 'xii.' },
                { text: 'Drivers Letter' },
                { text: capitalize(enclosures?.drivers_letter || '') }
            ]
        }
    ]

    return {
        leftTable: { headers, rows: leftEnclosures },
        rightTable: { headers, rows: rightEnclosures }
    }
}