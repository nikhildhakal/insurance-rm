const formatDate = (date) => {
    if (!date) return ''
    return new Date(date).toISOString().split('T')[0]
}

export const getDriverLicenseRows = (client, claim) => {
    const damageTypeName = claim?.damage_type?.display_name || ''
    const isBoth = damageTypeName === 'OD & TP'
    const allLicenses = client?.driver_licenses || client?.driver_licenses_by_type || []
    const allVehicles = client?.vehicle_particulars || client?.vehicle_particulars_by_type || []

    const odLicense = allLicenses.find(license => license?.type === 'OD')
    const tpLicenses = allLicenses.filter(license => license?.type === 'TP')
    const tpVehicles = allVehicles.filter(vehicle => vehicle?.type === 'TP')

    const displayLicenses = isBoth
        ? [odLicense, ...tpLicenses].filter(Boolean)
        : (damageTypeName === 'OD' ? [odLicense].filter(Boolean) : tpLicenses)

    const headers = [
        { text: 'Description', bg: 'lightgray', class: 'font-semibold' },
        ...displayLicenses.map((license, index) => {
            if (license?.type === 'OD') {
                return { text: 'Insured', bg: 'lightgray', class: 'font-semibold' }
            }

            const tpIndex = isBoth ? index - 1 : index
            const vehicleNumber = tpVehicles[tpIndex]?.vehicle_number
            return {
                text: vehicleNumber ? `Third Party (${vehicleNumber})` : `Third Party ${tpIndex + 1}`,
                bg: 'lightgray',
                class: 'font-semibold'
            }
        })
    ]

    const makeRow = (label, getter) => ({
        cells: [
            { text: label, bg: 'lightgray', class: 'font-semibold' },
            ...displayLicenses.map(license => getter(license))
        ]
    })

    return {
        headers,
        rows: [
            makeRow('Driver Name', license => ({ text: license?.name || '' })),
            makeRow('License No', license => ({ text: license?.license_no || '' })),
            makeRow('Category', license => ({ text: license?.category || '' })),
            makeRow('Date of Issue', license => ({ text: formatDate(license?.date_of_issue) })),
            makeRow('Validity', license => ({ text: formatDate(license?.validity) })),
            makeRow('Issued By', license => ({ text: license?.issued_by || '' }))
        ]
    }
}
