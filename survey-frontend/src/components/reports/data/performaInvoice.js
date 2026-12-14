const SECTION_A_KEYS = ['Professional Fee (Outstation)', 'Professional Fee (Location)', 'With Outstation (50%)']

const toNumber = (value) => parseFloat(String(value ?? '').replace(/[^0-9.-]/g, '')) || 0

const formatNumber = (value) => new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
}).format(toNumber(value))

const formatQty = (value) => {
    const qty = toNumber(value)
    if (!qty) return ''
    return Number.isInteger(qty) ? String(qty) : formatNumber(qty)
}

const describeParticular = (row) => {
    const particular = row?.particular || ''
    const detail = String(row?.detail || '').trim()

    if (detail && ['Flight (KTM-SIMARA-KTM)', 'By Road Travel'].includes(particular)) {
        return `${particular}: ${detail}`
    }

    return particular
}

const describeBills = (row) => {
    const bills = Array.isArray(row?.bills) ? row.bills : []
    if (!bills.length) return ''
    if (bills.length === 1) return bills[0]?.name || 'Attached'
    return `${bills.length} attachments`
}

const buildItemRows = (items, startIndex = 1) => items.map((row, index) => ({
    cells: [
        { text: `${startIndex + index}.`, class: 'text-center' },
        { text: describeParticular(row) },
        { text: formatQty(row?.qty), class: 'text-right' },
        { text: formatNumber(row?.rate), class: 'text-right' },
        { text: formatNumber(row?.amount), class: 'text-right' },
        { text: row?.remarks || '' },
        { text: describeBills(row) },
    ],
}))

export const getPerformaInvoiceRows = (invoice) => {
    const performa = invoice || {}
    const items = Array.isArray(performa?.items) ? performa.items : []
    const sectionA = items.filter((item) => SECTION_A_KEYS.includes(item?.particular))
    const sectionB = items.filter((item) => !SECTION_A_KEYS.includes(item?.particular))

    const subTotalA = sectionA.reduce((sum, row) => sum + toNumber(row?.amount), 0)
    const subTotalB = sectionB.reduce((sum, row) => sum + toNumber(row?.amount), 0)
    const subtotal = toNumber(performa?.subtotal) || (subTotalA + subTotalB)
    const vatAmount = toNumber(performa?.vat_amount)
    const total = toNumber(performa?.total) || (subtotal + vatAmount)
    const vatRate = subtotal > 0 && vatAmount > 0 ? ((vatAmount / subtotal) * 100).toFixed(0) : '0'

    const overviewRows = [
        {
            cells: [
                { text: 'Report No.', class: 'font-semibold' },
                { text: performa?.report_no || '' },
                { text: 'Invoice Type', class: 'font-semibold' },
                { text: performa?.invoice_type || '' },
            ],
        },
        {
            cells: [
                { text: 'Sub Total', class: 'font-semibold' },
                { text: formatNumber(subtotal) },
                { text: `VAT (${vatRate}%)`, class: 'font-semibold' },
                { text: formatNumber(vatAmount) },
            ],
        },
        {
            cells: [
                { text: 'Net Payable Survey Fee', class: 'font-semibold' },
                { text: formatNumber(total), colspan: 3, class: 'font-semibold' },
            ],
        },
    ]

    const detailRows = [
        { cells: [{ text: 'A. Professional Fee', colspan: 7, class: 'font-semibold' }], bg: '#f3f4f6' },
        ...buildItemRows(sectionA),
        {
            cells: [
                { text: 'Sub Total (I)', colspan: 4, class: 'font-semibold text-right' },
                { text: formatNumber(subTotalA), class: 'font-semibold text-right' },
                { text: '', colspan: 2 },
            ],
        },
        { cells: [{ text: 'B. Site & Other Expenditure', colspan: 7, class: 'font-semibold' }], bg: '#f3f4f6' },
        ...buildItemRows(sectionB),
        {
            cells: [
                { text: 'Sub Total (II)', colspan: 4, class: 'font-semibold text-right' },
                { text: formatNumber(subTotalB), class: 'font-semibold text-right' },
                { text: '', colspan: 2 },
            ],
        },
        {
            cells: [
                { text: 'Total', colspan: 4, class: 'font-semibold text-right' },
                { text: formatNumber(subtotal), class: 'font-semibold text-right' },
                { text: '', colspan: 2 },
            ],
        },
        {
            cells: [
                { text: `VAT ${vatRate}%`, colspan: 4, class: 'font-semibold text-right' },
                { text: formatNumber(vatAmount), class: 'font-semibold text-right' },
                { text: '', colspan: 2 },
            ],
        },
        {
            cells: [
                { text: 'Net Payable Survey Fee', colspan: 4, class: 'font-semibold text-right' },
                { text: formatNumber(total), class: 'font-semibold text-right' },
                { text: '', colspan: 2 },
            ],
        },
    ]

    return {
        hasData: items.length > 0 || Boolean(performa?.report_no),
        overview: {
            headers: [
                { text: 'Field', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Value', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Field', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Value', bg: 'lightgray', class: 'font-semibold' },
            ],
            rows: overviewRows,
        },
        details: {
            headers: [
                { text: 'S.N.', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Particular', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Qty', bg: 'lightgray', class: 'font-semibold text-right' },
                { text: 'Rate', bg: 'lightgray', class: 'font-semibold text-right' },
                { text: 'Amount', bg: 'lightgray', class: 'font-semibold text-right' },
                { text: 'Remarks', bg: 'lightgray', class: 'font-semibold' },
                { text: 'Bill', bg: 'lightgray', class: 'font-semibold' },
            ],
            rows: detailRows,
        },
        remarks: performa?.remarks || '',
    }
}
