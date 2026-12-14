import { toEnglishDigits } from '@/lib/nepaliNumbers'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const DEFAULT_AD_FORMAT = 'DD/MM/YYYY'
const DEFAULT_BS_FORMAT = 'YYYY/MM/DD'

// Admin-configurable formats (Company Settings); falls back to the legacy hardcoded ones.
function configuredFormat(key, fallback) {
  let stored
  try {
    stored = useSiteSettingsStore().getValue(key, '')
  } catch {
    // No active store (code run outside the app): the default format.
    return fallback
  }
  const value = String(stored || '').toUpperCase()
  return /^(YYYY|MM|DD)([/-])(YYYY|MM|DD)([/-])(YYYY|MM|DD)$/.test(value) ? value : fallback
}

const applyFormat = (format, year, month, day) =>
  format.replace('YYYY', year).replace('MM', month.padStart(2, '0')).replace('DD', day.padStart(2, '0'))

export const bsDisplayFormat = () => configuredFormat('nepali_date_format', DEFAULT_BS_FORMAT)
export const adDisplayFormat = () => configuredFormat('english_date_format', DEFAULT_AD_FORMAT)

// Stored/ISO-style date (YYYY-MM-DD or YYYY/MM/DD) with optional time -> configured display string, '' when empty/invalid.
export function formatDateOrEmpty(value, calendar = 'ad') {
  const text = String(value || '').slice(0, 10)
  return /^\d{4}[-/]\d{1,2}[-/]\d{1,2}$/.test(text) ? (calendar === 'bs' ? formatBsDate(text) : formatAdDate(text)) : ''
}

export function formatAdDate(value) {
  if (!value) return '—'
  const [year, month, day] = String(value).slice(0, 10).split(/[-/]/)
  return year && month && day ? applyFormat(configuredFormat('english_date_format', DEFAULT_AD_FORMAT), year, month, day) : '—'
}

export function formatBsDate(value) {
  if (!value) return '—'
  const [year, month, day] = String(value).slice(0, 10).split(/[-/]/)
  return year && month && day ? applyFormat(configuredFormat('nepali_date_format', DEFAULT_BS_FORMAT), year, month, day) : '—'
}

export function formatScheduleDate(value, calendar = 'ad') {
  if (value === null || value === undefined || value === '') return ''

  const text = toEnglishDigits(String(value))
  const isBs = calendar === 'bs'
  const format = isBs ? configuredFormat('nepali_date_format', DEFAULT_BS_FORMAT) : configuredFormat('english_date_format', DEFAULT_AD_FORMAT)
  // A year-last date is either already in a year-last company format (MM/DD/YYYY or DD/MM/YYYY), so it is
  // read in that order, or a DD/MM/YYYY entry. Each date is matched once, so a result is never re-read.
  const monthFirst = format.indexOf('MM') < format.indexOf('DD')
  const readYearLast = (first, second) =>
    format.endsWith('YYYY') && monthFirst && Number(first) <= 12 ? [first, second] : [second, first]
  return text.replace(
    /(^|[^\d])(?:(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})|(\d{1,2})[-/.](\d{1,2})[-/.](\d{4}))(?!\d)/g,
    (_, prefix, year, month, day, first, second, lastYear) => {
      if (year) return `${prefix}${applyFormat(format, year, month, day)}`
      const [m, d] = readYearLast(first, second)
      return `${prefix}${applyFormat(format, lastYear, m, d)}`
    },
  )
}

// Schedule date without any trailing time part (e.g. from an ISO timestamp).
export const formatScheduleDay = (value) =>
  formatScheduleDate(String(value ?? '').replace(/[T ]\d{2}:\d{2}.*$/, ''))
