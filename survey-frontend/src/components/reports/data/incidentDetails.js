const formatDate = (date) => {
    if (!date) return '';
    return new Date(date).toISOString().split('T')[0];
}

export const getIncidentDetailRows = (incident) => {
    const topDetail = [
        {
            cells: [
                { text: 'Date of Instruction', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.date_of_instruction ? formatDate(incident.date_of_instruction) : '' }
            ]
        },
        {
            cells: [
                { text: 'Contact Person', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.contact_person || '' }
            ]
        },
        {
            cells: [
                { text: 'Phone Number', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.phone_number || '' }
            ]
        }
    ]
    const bottomDetail = [
        {
            cells: [
                { text: 'Date of Incident', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.date_of_incident ? formatDate(incident.date_of_incident) : '' }
            ]
        },
        {
            cells: [
                { text: 'Place of Incident', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.place_of_incident || '' }
            ]
        },
        {
            cells: [
                { text: 'Reason of Loss', bg: 'lightgray', class: 'font-semibold', width: '150px' },
                { text: incident?.reason_of_loss || '' }
            ]
        }
    ]
    return {
        topDetail: topDetail,
        bottomDetail: bottomDetail,
    }
}
