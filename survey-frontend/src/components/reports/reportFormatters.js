export const valueOrFallback = (value, fallback = 'N/A') => {
    if (value === null || value === undefined || value === '') {
        return fallback
    }

    return value
}

export const formatDate = (value, fallback = 'N/A') => {
    if (!value) return fallback

    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return value

    return new Intl.DateTimeFormat('en-GB', {
        year: 'numeric',
        month: 'short',
        day: '2-digit'
    }).format(date)
}
