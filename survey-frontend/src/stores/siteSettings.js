import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import api from '../lib/axios'
import { FALLBACK_STAMP_DUTY } from '@/lib/policyPremiumSummary'

export const useSiteSettingsStore = defineStore('siteSettings', () => {
  const settings = ref([])
  const loaded = ref(false)
  let loadPromise = null

  const settingsMap = computed(() => {
    const map = {}
    for (const setting of settings.value) {
      if (setting?.key) map[setting.key] = setting
    }
    return map
  })

  const normalizeSetting = (setting) => ({
    ...setting,
    value: setting?.value ?? setting?.value_text ?? setting?.value_number ?? setting?.value_boolean ?? setting?.value_photo ?? null,
  })

  const loadPublicSettings = async ({ force = false } = {}) => {
    if (loaded.value && !force) return settings.value
    if (!loadPromise) {
      loadPromise = (async () => {
        const { data } = await api.get('/api/site-settings/public')
        settings.value = (Array.isArray(data?.data) ? data.data : Object.values(data?.data && typeof data.data === 'object' ? data.data : {})).map(normalizeSetting)
        allCache = { at: 0, data: null }
        loaded.value = true
        return settings.value
      })().finally(() => {
        loadPromise = null
      })
    }
    return loadPromise
  }

  let allCache = { at: 0, data: null }
  const loadAllSettings = async ({ force = false, ttl = 300000 } = {}) => {
    if (!force && allCache.data && Date.now() - allCache.at < ttl) return allCache.data
    const { data } = await api.get('/api/site-settings')
    allCache = { at: Date.now(), data: data?.data || [] }
    return allCache.data
  }

  const getSetting = (key) => settingsMap.value[key] || null

  const getValue = (key, fallback = null) => {
    const setting = getSetting(key)
    return setting?.value ?? fallback
  }

  const resolveAssetUrl = (value) => {
    if (!value) return value
    const backendUrl = import.meta.env.VITE_BACKEND_URL || (import.meta.env.VITE_API_URL || '').replace(/\/api\/?$/, '')
    if (import.meta.env.DEV && String(value).startsWith('/storage/')) return value
    if (import.meta.env.DEV && backendUrl && String(value).startsWith(`${backendUrl}/storage/`)) {
      return String(value).slice(backendUrl.length)
    }
    if (!String(value).startsWith('/')) return value
    return backendUrl ? `${backendUrl}${value}` : value
  }

  const siteTitle = computed(() => getValue('site_title', import.meta.env.VITE_APP_NAME || 'Generic Insurance'))
  const defaultStampDuty = computed(() => {
    const raw = getValue('default_stamp_duty', null)
    const amount = Number(raw)
    return raw === null || raw === '' || !Number.isFinite(amount) ? FALLBACK_STAMP_DUTY : amount
  })
  const companyCode = computed(() => getValue('company_code', ''))
  const companyName = computed(() => getValue('company_name', 'Generic Insurance Company'))
  const companyNameNepali = computed(() => getValue('company_name_nepali', ''))
  const companyAddress = computed(() => getValue('company_address', ''))
  const companyAddressNepali = computed(() => getValue('company_address_nepali', ''))
  const companyPhone = computed(() => getValue('company_phone', ''))
  const companyFax = computed(() => getValue('company_fax', ''))
  const companyEmail = computed(() => getValue('company_email', ''))
  const companyWebsite = computed(() => getValue('company_website', ''))
  const companyVatNo = computed(() => getValue('company_vat_no', ''))
  const companyPanNo = computed(() => getValue('company_pan_no', ''))
  const siteLogo = computed(() => resolveAssetUrl(getValue('site_logo', import.meta.env.VITE_APP_LOGO || '/img/logo.jpeg')))
  const siteFavicon = computed(() => getValue('site_favicon', import.meta.env.VITE_APP_FAVICON || '/favicon.ico'))
  const loginPageImage = computed(() => getValue('login_page_image', '/img/login-page.jpeg'))
  const registerPageImage = computed(() => getValue('register_page_image', '/img/login-page.jpeg'))

  watch([siteLogo, siteTitle], ([logo, title]) => {
    try {
      if (!loaded.value) return
      if (logo) localStorage.setItem('app_logo', logo)
      if (title) localStorage.setItem('app_company_name', title)
    } catch { /* ignore */ }
  })

  // Default schedule / warranties language per department (Company Settings), stored as
  // JSON {"<department id>": "en"|"ne"}.
  const scheduleLanguages = computed(() => {
    const raw = getValue('schedule_language_by_department', null)
    if (raw && typeof raw === 'object') return raw
    try {
      const parsed = JSON.parse(raw || '{}')
      return parsed && typeof parsed === 'object' ? parsed : {}
    } catch {
      return {}
    }
  })

  // 'en' or 'ne' for a department; departments not set use English for marine / aviation.
  const scheduleLanguageFor = ({ id, name } = {}) => {
    const configured = scheduleLanguages.value[String(id ?? '')]
    if (configured === 'en' || configured === 'ne') return configured
    return /marine|aviation/i.test(String(name ?? '')) ? 'en' : 'ne'
  }

  return {
    settings,
    loaded,
    scheduleLanguages,
    scheduleLanguageFor,
    loadPublicSettings,
    loadAllSettings,
    getSetting,
    getValue,
    siteTitle,
    companyCode,
    defaultStampDuty,
    companyName,
    companyNameNepali,
    companyAddress,
    companyAddressNepali,
    companyPhone,
    companyFax,
    companyEmail,
    companyWebsite,
    companyVatNo,
    companyPanNo,
    siteLogo,
    siteFavicon,
    loginPageImage,
    registerPageImage,
  }
})
