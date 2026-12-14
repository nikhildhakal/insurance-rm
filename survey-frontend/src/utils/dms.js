import { formatAdDate } from '@/lib/dateFormats'
export const getFileName = (doc) => {
    const path = doc?.file_path || ''
    return path ? path.split('/').pop() : (doc?.name || 'Document')
}

export const formatFileSize = (bytes, fallback = '') => {
    const value = Number(bytes)
    if (Number.isNaN(value)) return fallback || '—'
    if (value <= 0) return fallback || '0 B'

    const units = ['B', 'KB', 'MB', 'GB', 'TB']
    const index = Math.min(Math.floor(Math.log(value) / Math.log(1024)), units.length - 1)
    const size = value / (1024 ** index)

    return `${index === 0 ? size.toFixed(0) : size.toFixed(1)} ${units[index]}`
}

export const formatDate = (value, time = true) => {
    if (!value) return '—'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '—'
    const detailedOptions = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
    return time ? date.toLocaleString() : formatAdDate(date.toISOString())
}

export const formatWorkflowStatus = (status) => {
    const value = status === 'draft' ? 'pending' : (status || 'pending')
    return value.split('_').map(part => part.charAt(0).toUpperCase() + part.slice(1)).join(' ')
}

export const getWorkflowBadgeClass = (status) => {
    if (status === 'approved') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
    if (status === 'recommended') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (status === 'forwarded') return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
}

export const getCategoryBadgeClass = (name) => {
    const value = (name || '').toLowerCase()
    if (!value) return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
    if (value.includes('claim')) return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (value.includes('report')) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
    if (value.includes('receipt')) return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
}

export const getLatestWorkflowAction = () => {
    const actions = Array.isArray(document?.workflow_actions) ? document.workflow_actions : []
    return actions[0] || null
}

export const formatWorkflowAction = (action) => {
    if (!action) return ''

    const label = formatWorkflowStatus(action.action)
    const from = action.from_user?.name || 'System'
    const to = action.to_user?.name
    const date = formatDate(action.acted_at || action.created_at)

    return to
        ? `${label}: ${from} to ${to} - ${date}`
        : `${label}: ${from} - ${date}`
}