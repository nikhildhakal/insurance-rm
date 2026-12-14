// Shared display helpers for the leave screens.

export const STATUS_OPTIONS = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: 'rejected', label: 'Rejected' },
    { value: 'cancelled', label: 'Cancelled' },
]

const STATUS_CLASSES = {
    pending: 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
    approved: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
    rejected: 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300',
    cancelled: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
}

export const statusLabel = (status) => STATUS_OPTIONS.find(o => o.value === status)?.label || status || '—'
export const statusClass = (status) => STATUS_CLASSES[status] || STATUS_CLASSES.cancelled

export const HALF_DAY_LABELS = { first_half: 'First half', second_half: 'Second half' }

// "2026-12-05" -> "05/12/2026", matching the other HR lists.
export const formatDate = (value) => {
    const m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/)
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '—'
}

export const formatPeriod = (leave) => {
    if (leave.half_day) return `${formatDate(leave.start_date)} (${HALF_DAY_LABELS[leave.half_day]})`
    return leave.start_date === leave.end_date
        ? formatDate(leave.start_date)
        : `${formatDate(leave.start_date)} – ${formatDate(leave.end_date)}`
}

// "3.0" -> "3", "0.5" -> "0.5", null -> "—"
export const formatDays = (value) => (value == null || value === '' ? '—' : String(Number(value)))

// The fiscal year that contains a YYYY-MM-DD date.
export const fiscalYearFor = (fiscalYears, date) =>
    date ? fiscalYears.find(fy => fy.start_date?.slice(0, 10) <= date && fy.end_date?.slice(0, 10) >= date) || null : null

// Local date (not UTC, which is a day behind in Nepal for the first 5h45m after midnight).
export const todayIso = () => {
    const d = new Date()
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export const currentFiscalYear = (fiscalYears) =>
    fiscalYearFor(fiscalYears, todayIso()) || fiscalYears.find(fy => fy.is_default) || fiscalYears[0] || null
