const formatNumber = (num) => {
    return new Intl.NumberFormat('en-IN').format(num);
}

export const getInvoiceRows = (claim, client) => {
    const isBoth = claim?.damage_type?.display_name === 'OD & TP'
    const invoices = client?.deputation_quotation?.invoices ?? []

    const invoicesOd = invoices.filter(d => d?.claim_type === 'od')
    const invoicesTp = invoices.filter(d => d?.claim_type === 'tp')

    const buildRows = (invoices) => {
        return invoices.map((q, index) => ({
            cells: [
                { text: `${index + 1}.`, width: '30px' },
                { text: q?.workshop_name ?? '' },
                { text: formatNumber(q?.invoice_amount ?? 0) }
            ]
        }))
    }

    const odRows = buildRows(invoicesOd)
    const tpRows = buildRows(invoicesTp)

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