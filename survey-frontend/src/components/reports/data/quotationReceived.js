const formatNumber = (num) => {
    return new Intl.NumberFormat('en-IN').format(num);
}

export const getQuotationRows = (claim, client) => {
    const isBoth = claim?.damage_type?.display_name === 'OD & TP'
    const quotations = client?.deputation_quotation?.quotations ?? []

    const quotationsOd = quotations.filter(d => d?.claim_type === 'od')
    const quotationsTp = quotations.filter(d => d?.claim_type === 'tp')

    const buildRows = (quotations) => {
        return quotations.map((q, index) => ({
            cells: [
                { text: `${index + 1}.`, width: '30px' },
                { text: q?.workshop_name ?? '' },
                { text: formatNumber(q?.quotation_amount ?? 0) }
            ]
        }))
    }

    const odRows = buildRows(quotationsOd)
    const tpRows = buildRows(quotationsTp)

    if (isBoth) {
        return {
            odTable: odRows,
            tpTable: tpRows
        }
    }
    return {
        singleTable: odRows.length ? odRows : tpRows
    }

}