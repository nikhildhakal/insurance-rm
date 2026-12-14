// State shared by the Ledger Report and the Ledger Group Summary: the account tree on screen, the
// open ledger, collapsing, and Print / Excel of whatever is shown.
import { computed, ref } from 'vue'
import api from '@/lib/axios'
import { escapeHtml } from '@/lib/pdfWindow'
import { printHtml } from '@/lib/printHtml'
import { exportExcel } from '@/composables/useTableExport'
import { ledgerLinesView, lineAmount, money, treeColumns, treeViewRows } from '@/lib/ledgerReport'

export function extractErrorMessage(error, fallback) {
    const data = error?.response?.data
    const first = data?.errors && Object.values(data.errors).flat().find(Boolean)
    return first || data?.message || fallback
}

// Branch filter options; branch users get only their own, already picked.
export function useLedgerBranches() {
    const branches = ref([])
    const pinnedBranchId = ref(null)
    const branchOptions = computed(() => branches.value.map(branch => ({
        value: String(branch.id),
        label: [branch.branch_code, branch.branch_name_english].filter(Boolean).join(' - ') + (branch.deleted_at ? ' (deleted)' : ''),
    })))

    async function loadBranches(filters) {
        const { data } = await api.get('/api/accounting/ledger-report/branches')
        branches.value = data.branches || []
        pinnedBranchId.value = data.pinned_branch_id
        if (pinnedBranchId.value) filters.value.branch_id = String(pinnedBranchId.value)
    }

    return { branchOptions, pinnedBranchId, loadBranches }
}

// mode / showOpening are refs; they restyle what is already loaded. treeRowsFor builds the tree
// rows and noteFor adds a remark to the heading; both get the `meta` passed to load() for the
// report on screen.
export function useLedgerReport({ name, fileBase, mode, showOpening, treeRowsFor = treeViewRows, noteFor = () => '' }) {
    const report = ref(null)
    const loading = ref(false)
    const loadingLedger = ref(false)
    const formError = ref('')
    const collapsed = ref(new Set())
    // The open ledger: { title, data } where data is the ledger lines response.
    const drill = ref(null)
    // Filters of the report on screen; a ledger is opened with these, not with later edits.
    let viewedParams = {}
    // The same filters in words, shown with the figures on screen, in print and in Excel.
    const viewedFilters = ref('')
    let viewedMeta = {}
    // Only the latest request may update the screen.
    let requestNo = 0

    // What is on screen: the tree, or the open ledger. Print and Excel use the same.
    const view = computed(() => {
        if (!report.value) return { title: '', columns: [], rows: [] }
        const period = `${report.value.from} to ${report.value.to}`
        const heading = (...parts) => [...parts, viewedFilters.value].filter(Boolean).join(' · ')

        if (drill.value) {
            return { title: heading(drill.value.title, period), ...ledgerLinesView(drill.value.data, mode.value, showOpening.value) }
        }
        const rows = treeRowsFor(report.value, collapsed.value, viewedMeta)
        const note = rows.length ? noteFor(report.value, viewedMeta) : ''
        return { title: [heading(period), note].filter(Boolean).join(' · '), columns: treeColumns(showOpening.value), rows }
    })

    const hasRows = computed(() => view.value.rows.length > 0)

    function toggle(id) {
        const next = new Set(collapsed.value)
        next.has(id) ? next.delete(id) : next.add(id)
        collapsed.value = next
    }

    async function load(params, description, meta = {}) {
        const request = ++requestNo
        formError.value = ''
        loading.value = true
        loadingLedger.value = false
        try {
            const { data } = await api.get('/api/accounting/ledger-report/tree', { params })
            if (request !== requestNo) return
            // Set before the report, so the view is built with them.
            viewedMeta = meta
            viewedParams = params
            viewedFilters.value = description
            report.value = data
            collapsed.value = new Set()
            drill.value = null
            return true
        } catch (error) {
            if (request !== requestNo) return
            report.value = null
            drill.value = null
            formError.value = extractErrorMessage(error, `Failed to load the ${name.toLowerCase()}`)
            return false
        } finally {
            if (request === requestNo) loading.value = false
        }
    }

    async function openLedger(row) {
        const request = ++requestNo
        formError.value = ''
        loading.value = false
        loadingLedger.value = true
        try {
            const { data } = await api.get('/api/accounting/ledger-report', {
                params: { ...viewedParams, chart_of_account_id: row.chart_of_account_id },
            })
            if (request !== requestNo) return
            drill.value = { title: row.label, data }
        } catch (error) {
            if (request === requestNo) formError.value = extractErrorMessage(error, 'Failed to load the ledger')
        } finally {
            if (request === requestNo) loadingLedger.value = false
        }
    }

    function closeLedger() {
        drill.value = null
    }

    // The on-screen table as flat columns and values.
    function output(indent = true) {
        const columns = view.value.columns.map(column => ({
            key: column.key,
            label: column.group ? `${column.group} ${column.label}` : column.label,
        }))
        const rows = view.value.rows.map(row => drill.value
            ? row
            : { ...row, label: indent ? `${'    '.repeat(row.level)}${row.label}` : row.label })
        return { columns, rows }
    }

    const isAmount = key => /(^|_)(debit|credit)$/.test(key)

    function exportReport() {
        const { columns, rows } = output()
        exportExcel(columns, rows, `${fileBase}-${report.value.from}-to-${report.value.to}`,
            column => isAmount(column.key), { title: view.value.title })
    }

    function printReport() {
        const { columns, rows } = output(false)
        const text = (row, key) => {
            if (!isAmount(key)) return row[key] ?? ''
            return drill.value ? lineAmount(row, key) : money(row[key])
        }
        const cell = (tag, value, key, level = 0) => {
            const style = isAmount(key) || key === 'balance' ? ' class="amount"' : ''
            const indent = key === 'label' && level ? ` style="padding-left: ${4 + level * 12}px"` : ''
            return `<${tag}${style}${indent}>${escapeHtml(value)}</${tag}>`
        }

        printHtml(`<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>${escapeHtml(name)} ${escapeHtml(view.value.title)}</title>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    body { margin: 0; font: 10px Arial, 'Noto Sans Devanagari', sans-serif; color: #111; }
    h1 { margin: 0 0 4px; font-size: 15px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; vertical-align: top; }
    .amount { text-align: right; white-space: nowrap; }
    .total { font-weight: bold; }
    tr { break-inside: avoid; }
</style>
</head>
<body>
<h1>${escapeHtml(name)}</h1>
<p>${escapeHtml(view.value.title)}</p>
<table><thead><tr>${columns.map(column => cell('th', column.label, column.key)).join('')}</tr></thead>
<tbody>${rows.map(row => `<tr${row.total ? ' class="total"' : ''}>${columns.map(column => cell('td', text(row, column.key), column.key, row.level)).join('')}</tr>`).join('')}</tbody></table>
</body>
</html>`)
    }

    return {
        report, loading, loadingLedger, formError, drill, view, hasRows,
        load, openLedger, closeLedger, toggle, exportReport, printReport,
    }
}
