// Table export helpers. Exports raw data (not DOM), so slots, rowspans and pagination don't matter.

const isExportable = (col) => col.export !== false && col.key !== 'actions'

// Raw value for a cell. Use col.exportValue(row) for slot-rendered columns.
const getCellValue = (col, row) => {
    const value = typeof col.exportValue === 'function' ? col.exportValue(row) : row?.[col.key]
    if (value == null) return ''
    if (typeof value === 'object') return ''
    return value
}

// Escape one CSV field. Also neutralises spreadsheet formula injection (=, +, -, @) in text values.
// quoteAll wraps every field in quotes so spreadsheet apps keep values with spaces in one
// column even when their import dialog also splits on spaces/semicolons.
const toCsvField = (value, quoteAll = false) => {
    let str = String(value)
    if (typeof value === 'string' && /^[=+\-@\t\r]/.test(str) && !/^[-+]?\d[\d,]*(\.\d+)?$/.test(str.trim())) {
        str = `'${str}`
    }
    return quoteAll || /[",\r\n]/.test(str) ? `"${str.replace(/"/g, '""')}"` : str
}

export const buildCsv = (columns, rows, { quoteAll = false } = {}) => {
    const cols = columns.filter(isExportable)
    const lines = [cols.map((c) => toCsvField(c.label ?? c.key, quoteAll)).join(',')]
    for (const row of rows) {
        lines.push(cols.map((c) => toCsvField(getCellValue(c, row), quoteAll)).join(','))
    }
    return lines.join('\r\n')
}

const download = (blob, fileName) => {
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = fileName
    document.body.appendChild(a)
    a.click()
    a.remove()
    URL.revokeObjectURL(url)
}

const stamp = () => new Date().toISOString().slice(0, 10)

export const exportCsv = (columns, rows, fileName = 'export', options = {}) => {
    // BOM so Excel detects UTF-8 (Nepali/Unicode text)
    const blob = new Blob(['﻿', buildCsv(columns, rows, options)], { type: 'text/csv;charset=utf-8;' })
    download(blob, `${fileName}-${stamp()}.csv`)
}

/**
 * Excel export (ExcelJS, lazy-loaded so it isn't in the main bundle).
 * isNumeric(col, value) decides which cells are written as real numbers; everything else is
 * written as text (so long IDs / phone numbers never turn into 1.2E+10).
 */
export const exportExcel = async (columns, rows, fileName = 'export', isNumeric = () => false, { title = '' } = {}) => {
    const mod = await import('exceljs')
    const ExcelJS = mod.default ?? mod

    const cols = columns.filter(isExportable)
    const workbook = new ExcelJS.Workbook()
    const sheet = workbook.addWorksheet((fileName || 'Sheet1').replace(/[\\/?*[\]:]/g, ' ').slice(0, 31) || 'Sheet1', {
        views: [{ state: 'frozen', ySplit: title ? 2 : 1 }],
    })

    const widths = cols.map((c) => String(c.label ?? c.key).length)
    const thin = { style: 'thin', color: { argb: 'FFD1D5DB' } }
    const border = { top: thin, left: thin, bottom: thin, right: thin }

    // Optional heading above the column headers, e.g. the filters a report was run with.
    if (title) sheet.addRow([title]).font = { bold: true }

    const header = sheet.addRow(cols.map((c) => c.label ?? c.key))
    header.eachCell((cell) => {
        cell.font = { bold: true }
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF3F4F6' } }
        cell.alignment = { vertical: 'middle', wrapText: true }
        cell.border = border
    })

    rows.forEach((row) => {
        const excelRow = sheet.addRow([])
        cols.forEach((col, i) => {
            const raw = getCellValue(col, row)
            const cell = excelRow.getCell(i + 1)
            cell.border = border

            if (raw !== '' && isNumeric(col, raw)) {
                const num = typeof raw === 'number' ? raw : Number(String(raw).replace(/,/g, ''))
                if (Number.isFinite(num)) {
                    cell.value = num
                    cell.numFmt = Number.isInteger(num) ? '#,##0' : '#,##0.00'
                    cell.alignment = { horizontal: 'right', vertical: 'top' }
                    widths[i] = Math.max(widths[i], String(num).length + 2)
                    return
                }
            }

            const text = String(raw)
            cell.value = text
            cell.numFmt = '@'
            cell.alignment = { vertical: 'top' }
            widths[i] = Math.max(widths[i], Math.max(...text.split('\n').map((l) => l.length), 0))
        })
    })

    sheet.columns.forEach((column, i) => {
        column.width = Math.min(Math.max(widths[i] + 2, 10), 50)
    })
    sheet.autoFilter = { from: { row: header.number, column: 1 }, to: { row: header.number, column: cols.length } }

    const buffer = await workbook.xlsx.writeBuffer()
    download(
        new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }),
        `${fileName}-${stamp()}.xlsx`
    )
}