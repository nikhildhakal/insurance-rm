<template>
    <table class="report-table">
        <colgroup v-if="headers && headers.length">
            <col v-for="(header, index) in headers" :key="`col-${index}`"
                :style="columnWidths[index] ? { width: columnWidths[index] } : {}" />
        </colgroup>
        <thead v-if="headers && headers.length">
            <tr>
                <th v-for="(header, index) in headers" :key="`th-${index}`" :colspan="header.colspan || 1"
                    :rowspan="header.rowspan || 1" :class="header.class" :style="getHeaderStyle(header)">
                    {{ header.text || header }}
                </th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(row, rowIndex) in rows" :key="`tr-${rowIndex}`" :class="row.class">
                <template v-for="(cell, cellIndex) in getCells(row)" :key="`td-${rowIndex}-${cellIndex}`">
                    <td :colspan="cell.colspan || 1" :rowspan="cell.rowspan || 1"
                        :class="[cell.class, cellIndex === 0 ?? '']" :style="getCellStyle(cell, cellIndex, row)">
                        {{ formatValue(cell.text !== undefined ? cell.text : cell) }}
                    </td>
                </template>
            </tr>
        </tbody>
    </table>
</template>

<script setup>
const props = defineProps({
    headers: {
        type: Array,
        default: () => []
    },
    rows: {
        type: Array,
        required: true
    },
    columnBg: {
        type: Array,
        default: () => []
    },
    columnWidths: {
        type: Array,
        default: () => []
    }
})

const ISO_DATE_RE = /^\d{4}-\d{2}-\d{2}T00:00:00(\.\d+)?Z?$/

const formatValue = (value) => {
    if (typeof value !== 'string') return value
    if (ISO_DATE_RE.test(value)) {
        // T00:00:00Z → date-only string, format as YYYY-MM-DD
        return new Date(value).toISOString().slice(0, 10)
    }
    return value
}

const getCells = (row) => {
    if (Array.isArray(row)) return row
    if (Array.isArray(row.cells)) return row.cells
    return []
}

const buildStyle = (bg, width) => {
    const style = {}
    if (bg) style.backgroundColor = bg
    if (width) style.width = width
    return Object.keys(style).length ? style : null
}

const getHeaderStyle = (header) => buildStyle(header.bg || null)

const getCellStyle = (cell, cellIndex, row) => {
    const bg = cell.bg || (row && row.bg) || props.columnBg[cellIndex] || null
    const width = cell.width || null
    return buildStyle(bg, width)
}
</script>

<style scoped>
.report-table {
    border-collapse: collapse;
    font-size: 12px;
    table-layout: fixed;
    width: 100%;
}

.report-table th,
.report-table td {
    border: 1px solid #d1d5db;
    padding: 2px 4px;
    text-align: left;
    vertical-align: top;
    overflow: hidden;
    word-break: break-word;
}

.report-table thead th {
    background: #f9fafb;
}

.report-table tbody tr:nth-child(even) {
    background: #fafafa;
}

.report-table .first-col {
    white-space: nowrap;
}
</style>