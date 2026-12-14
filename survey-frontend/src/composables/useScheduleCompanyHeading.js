import { computed } from 'vue'
import { useSiteSettingsStore } from '@/stores/siteSettings'

// Company heading details: the company settings first (Nepali name and address for Nepali
// schedules), then the schedule's own values as a fallback.
export function useScheduleCompanyHeading(getData, language = 'ne') {
  const siteSettings = useSiteSettingsStore()
  return computed(() => {
    const data = getData() || {}
    const ne = language === 'ne'
    return {
      companyName: (ne ? siteSettings.companyNameNepali : '') || siteSettings.companyName || data.companyName,
      companyAddress: (ne ? siteSettings.companyAddressNepali : '') || siteSettings.companyAddress || data.companyAddress,
      companyPhone: siteSettings.companyPhone || data.companyPhone,
      companyFax: siteSettings.companyFax || data.companyFax,
      companyEmail: siteSettings.companyEmail || data.companyEmail,
    }
  })
}
