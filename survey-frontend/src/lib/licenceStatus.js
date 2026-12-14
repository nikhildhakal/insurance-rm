import { bsToAd } from '@/lib/bsToAd'

export function licenceExpiry(user) {
  const profile = user?.agency_profile || user?.technician_profile || {}
  return profile.licence_expiry_date || ''
}

export function isLicenceExpired(user) {
  const ad = bsToAd(licenceExpiry(user))
  return Boolean(ad && ad < new Date().toISOString().slice(0, 10))
}

export function isUserActive(user) {
  return !user?.disabled && !isLicenceExpired(user)
}
