const formatNumber = (num) => new Intl.NumberFormat('en-IN').format(num)
const toFloat = (val) => parseFloat(String(val).replace(/[^0-9.-]/g, '')) || 0

const normalizeClaimType = (value) => {
    if (!value) return 'od'
    const v = String(value).toLowerCase()
    if (v === 'ot') return 'tp'
    if (v === 'tp') return 'tp'
    return 'od'
}

export const getAssessmentSummaryRows = (client, claim) => {
    const isBoth = claim?.damage_type?.display_name === 'OD & TP'

    const summaryData = client?.lossAssessmentSummary || client?.loss_assessment_summary || []
    const deputationQuotation = client?.deputation_quotation || {}
    const quotations = deputationQuotation?.quotations || []

    const quotationsOd = quotations.filter(q => normalizeClaimType(q.claim_type) === 'od')
    const quotationsTp = quotations.filter(q => normalizeClaimType(q.claim_type) === 'tp')

    const totalQuotationAmountOd = quotationsOd.reduce((sum, q) => sum + (parseFloat(q.quotation_amount) || 0), 0)
    const totalQuotationAmountTp = quotationsTp.reduce((sum, q) => sum + (parseFloat(q.quotation_amount) || 0), 0)
    const totalQuotationAmount = quotations.reduce((sum, q) => sum + (parseFloat(q.quotation_amount) || 0), 0)

    const odSummary = summaryData?.find(s => s?.type === 'OD')
    const tpSummary = summaryData?.find(s => s?.type === 'TP')

    const odClaimed = toFloat(odSummary?.total_claimed)
    const odAssessed = toFloat(odSummary?.total_assessed)
    const tpClaimed = toFloat(tpSummary?.total_claimed)
    const tpAssessed = toFloat(tpSummary?.total_assessed)

    const totalClaimed = odClaimed + tpClaimed
    const totalAssessed = odAssessed + tpAssessed

    if (isBoth) {
        const headers = [
            { text: 'S.N.', bg: 'lightgray', class: 'font-semibold' },
            { text: 'Enclosure', bg: 'lightgray', class: 'font-semibold' },
            { text: 'OD (NRS)', bg: 'lightgray', class: 'font-semibold' },
            { text: 'TP (NRS)', bg: 'lightgray', class: 'font-semibold' }
        ]

        const rows = [
            { cells: [{ text: 'i.' }, { text: 'Quotation' }, { text: formatNumber(totalQuotationAmountOd) }, { text: formatNumber(totalQuotationAmountTp) }] },
            { cells: [{ text: 'ii.' }, { text: 'Claimed' }, { text: formatNumber(odClaimed) }, { text: formatNumber(tpClaimed) }] },
            { cells: [{ text: 'iii.' }, { text: 'Assessed' }, { text: formatNumber(odAssessed) }, { text: formatNumber(tpAssessed) }] },
            { cells: [{ text: 'iv.' }, { text: 'Total Assessed Amount' }, { text: '' }, { text: formatNumber(totalAssessed), class: 'font-semibold' }] }
        ]

        return {
            headers,
            rows,
            totalClaimedOd: formatNumber(odClaimed),
            totalClaimedTp: formatNumber(tpClaimed),
            totalAssessedOd: formatNumber(odAssessed),
            totalAssessedTp: formatNumber(tpAssessed),
            totalAssessed: formatNumber(totalAssessed)
        }
    } else {
        const headers = [
            { text: 'S.N.', bg: 'lightgray', class: 'font-semibold' },
            { text: 'Enclosure', bg: 'lightgray', class: 'font-semibold' },
            { text: 'Amount (NRS)', bg: 'lightgray', class: 'font-semibold' }
        ]

        const rows = [
            { cells: [{ text: 'i.' }, { text: 'Quotation' }, { text: formatNumber(totalQuotationAmount) }] },
            { cells: [{ text: 'ii.' }, { text: 'Claimed' }, { text: formatNumber(totalClaimed) }] },
            { cells: [{ text: 'iii.' }, { text: 'Assessed' }, { text: formatNumber(totalAssessed) }] },
            { cells: [{ text: 'iv.' }, { text: 'Total Assessed Amount' }, { text: formatNumber(totalAssessed), class: 'font-semibold' }] }
        ]

        return {
            headers,
            rows,
            totalClaimed: formatNumber(totalClaimed),
            totalAssessed: formatNumber(totalAssessed)
        }
    }
}
