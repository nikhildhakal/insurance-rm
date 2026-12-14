const formatAcValue = (value) => {
    if (value === null || value === undefined) return 'N/A'

    const normalized = String(value).trim().toLowerCase()
    if (!normalized || ['0', '1', 'true', 'false', 'yes', 'no', 'y', 'n', 'ac', 'n/a', 'na', 'none'].includes(normalized)) {
        return 'N/A'
    }

    return String(value).trim()
}

const formatDate = (date) => {
    if (!date) return ''
    return new Date(date).toISOString().split('T')[0]
}

const buildVehicleRows = (vehicles, formatter = value => value || '') => vehicles.map(vehicle => formatter(vehicle))

export const getVehicleParticularsRows = (client, claim) => {
    const damageTypeName = claim?.damage_type?.display_name || ''
    const isBoth = damageTypeName === 'OD & TP'
    const allVehicles = client?.vehicle_particulars || client?.vehicle_particulars_by_type || []

    const odVehicle = allVehicles.find(vehicle => vehicle?.type === 'OD')
    const tpVehicles = allVehicles.filter(vehicle => vehicle?.type === 'TP')
    const displayVehicles = isBoth
        ? [odVehicle, ...tpVehicles].filter(Boolean)
        : (damageTypeName === 'OD' ? [odVehicle].filter(Boolean) : tpVehicles)

    const headers = [
        { text: 'Description', bg: 'lightgray', class: 'font-semibold' },
        ...displayVehicles.map((vehicle, index) => ({
            text: vehicle?.type === 'OD'
                ? 'Insured'
                : `Third Party${vehicle?.vehicle_number ? ` (${vehicle.vehicle_number})` : ` ${isBoth ? index : index + 1}`}`,
            bg: 'lightgray',
            class: 'font-semibold'
        }))
    ]

    const makeRow = (label, getter) => ({
        cells: [
            { text: label, bg: 'lightgray', class: 'font-semibold' },
            ...buildVehicleRows(displayVehicles, getter)
        ]
    })

    return {
        headers,
        rows: [
            makeRow('Vehicle Number', vehicle => ({ text: vehicle?.vehicle_number || '' })),
            makeRow('Manufactured Year', vehicle => ({ text: vehicle?.manufactured_year || '' })),
            makeRow('Registered Date', vehicle => ({ text: formatDate(vehicle?.registered_date) })),
            makeRow('Owner of Vehicle', vehicle => ({ text: vehicle?.owner_name || '' })),
            makeRow('AC', vehicle => ({ text: formatAcValue(vehicle?.ac) })),
            makeRow('Manufacturing Company', vehicle => ({ text: vehicle?.manufacturing_company || '' })),
            makeRow('Make / Model', vehicle => ({ text: vehicle?.make_model || '' })),
            makeRow('Chassis No', vehicle => ({ text: vehicle?.chassis_no || '' })),
            makeRow('Engine No', vehicle => ({ text: vehicle?.engine_no || '' })),
            makeRow('No of Cylinders', vehicle => ({ text: vehicle?.no_of_cylinders || '' })),
            makeRow('Loading Capacity', vehicle => ({ text: vehicle?.loading_capacity || '' })),
            makeRow('Horsepower / Cubic Capacity', vehicle => ({ text: vehicle?.horsepower || '' })),
            makeRow('Use', vehicle => ({ text: vehicle?.use || '' })),
            makeRow('Condition', vehicle => ({ text: vehicle?.condition || '' })),
            makeRow('Regd. Validity', vehicle => ({ text: formatDate(vehicle?.regd_validity) })),
            makeRow('Remarks', vehicle => ({ text: vehicle?.remarks || '' }))
        ]
    }
}
