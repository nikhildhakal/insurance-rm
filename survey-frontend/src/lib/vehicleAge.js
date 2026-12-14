import { bsToAd } from '@/lib/bsToAd'

function policyDateToAd(value, isBs) {
  if (!value) return null
  const normalized = String(value).trim().replace(/\//g, '-')
  if (isBs) return bsToAd(normalized)

  const yearFirstMatch = normalized.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/)
  const dayFirstMatch = normalized.match(/^(\d{1,2})-(\d{1,2})-(\d{4})$/)
  if (!yearFirstMatch && !dayFirstMatch) return null
  const [, year, month, day] = yearFirstMatch
    ? yearFirstMatch
    : [dayFirstMatch[0], dayFirstMatch[3], dayFirstMatch[2], dayFirstMatch[1]]
  const date = new Date(Date.UTC(Number(year), Number(month) - 1, Number(day)))
  if (
    date.getUTCFullYear() !== Number(year) ||
    date.getUTCMonth() !== Number(month) - 1 ||
    date.getUTCDate() !== Number(day)
  ) {
    return null
  }
  return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

function addCalendarMonths(date, months) {
  const monthIndex = date.getUTCMonth() + months
  const year = date.getUTCFullYear() + Math.floor(monthIndex / 12)
  const month = ((monthIndex % 12) + 12) % 12
  const day = Math.min(date.getUTCDate(), new Date(Date.UTC(year, month + 1, 0)).getUTCDate())
  return new Date(Date.UTC(year, month, day))
}

export function vehicleAgeDisplayValue(policy, ageField = 'vehicle_age') {
  if (!policy) {
    return ''
  }
  if (!policy) return ''
  const registrationDate =
    policyDateToAd(policy.registration_date, true) ||
    policyDateToAd(policy.registration_date_ad, false)
  const policyStartDate =
    policyDateToAd(policy.policy_period_from_bs, true) ||
    policyDateToAd(policy.policy_period_from, false)

 

  if (registrationDate && policyStartDate) {
    const start = new Date(`${registrationDate}T00:00:00Z`)
    const end = new Date(`${policyStartDate}T00:00:00Z`)
    if (start <= end) {
      let years = end.getUTCFullYear() - start.getUTCFullYear()
      let cursor = addCalendarMonths(start, years * 12)
      if (cursor > end) {
        years -= 1
        cursor = addCalendarMonths(start, years * 12)
      }

      let months =
        (end.getUTCFullYear() - cursor.getUTCFullYear()) * 12 +
        end.getUTCMonth() -
        cursor.getUTCMonth()
      if (addCalendarMonths(cursor, months) > end) months -= 1
      cursor = addCalendarMonths(cursor, months)
      const days = Math.floor((end.getTime() - cursor.getTime()) / 86400000)
      const result = `${years}:${String(months).padStart(2, '0')}:${String(days).padStart(2, '0')}`
      return result
    }
  }

  const value = policy[ageField]
  const years = Number(value)
  return value !== '' && value !== null && value !== undefined && Number.isFinite(years)
    ? `${Math.max(0, Math.floor(years))}:00:00`
    : ''
}
