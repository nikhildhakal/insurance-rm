export const getSurveyVisitsRows = (claim, surveyVisits) => {
    const isBoth = claim?.damage_type?.display_name === 'OD & TP'

    const surveyVisitsOd = surveyVisits.filter(d => d?.type === 'OD')
    const surveyVisitsTp = surveyVisits.filter(d => d?.type === 'TP')

    const buildHeaders = (visits) => {
        const visitHeaders = visits.map((_, i) => ({
            text: `Visit ${i + 1}`,
            class: 'text-center',
            bg: 'lightgray'
        }))
        return [
            { text: 'Description', class: 'text-left', bg: 'lightgray' },
            ...visitHeaders
        ]
    }

    const buildRows = (visits) => {
        const descriptions = [
            'Place of Survey',
            'Date of Survey',
            'Time of Survey',
            'Remarks',
        ]

        return descriptions.map((desc, descIndex) => ({
            cells: [
                { text: desc, class: 'font-semibold' },
                ...visits.map((visit) => ({
                    text: visit?.[getFieldKey(descIndex)] ?? '',
                    class: 'text-center'
                }))
            ]
        }))
    }

    const getFieldKey = (index) => {
        const keys = [
            'place_of_survey',
            'formatted_date_of_survey',
            'visit_time',
            'remarks',
        ]
        return keys[index]
    }

    if (isBoth) {
        return {
            odTable: {
                headers: buildHeaders(surveyVisitsOd),
                rows: buildRows(surveyVisitsOd)
            },
            tpTable: {
                headers: buildHeaders(surveyVisitsTp),
                rows: buildRows(surveyVisitsTp)
            }
        }
    }

    const visits = surveyVisitsOd.length ? surveyVisitsOd : surveyVisitsTp
    return {
        singleTable: {
            headers: buildHeaders(visits),
            rows: buildRows(visits)
        }
    }
}