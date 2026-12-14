import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import { stripNepaliParenthetical } from '@/components/underwriting/templates/data/scheduleLanguageData'

export const ATTACHMENT_TEXT = {
  ne: {
    policyNo: 'बीमालेख नं',
    serial: 'क्र. सं',
    forLabel: 'निमित्त:',
    signatory: 'अधिकार प्राप्त अधिकारीको दस्तखत',
    totalLabel: 'जम्मा बीमाङ्क रकम',
  },
  en: {
    policyNo: 'Policy No.',
    serial: 'S.N.',
    forLabel: 'For:',
    signatory: 'Authorised Signatory',
    totalLabel: 'Total Sum Insured',
  },
}

const isEnglish = (language) => language === 'en'
const firstFilled = (...candidates) =>
  candidates.find((candidate) => candidate !== undefined && candidate !== null && candidate !== '')

export const attachmentLabel = (item, language = 'ne') => {
  if (!isEnglish(language)) return String(item?.label_np || item?.label || item?.value || '').trim()
  const text = String(item?.label || item?.label_np || item?.value || '').trim()
  return stripNepaliParenthetical(text)
}

export const attachmentRawValue = (value, language = 'ne') => {
  const recurse = (inner) => attachmentRawValue(inner, language)
  if (Array.isArray(value)) return value.map(recurse).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return isEnglish(language)
      ? recurse(firstFilled(value.label, value.label_np, value.name, value.value) ?? '')
      : recurse(value.label_np ?? value.label ?? value.name ?? value.value ?? '')
  }
  const text = String(value ?? '').trim()
  return isEnglish(language) ? stripNepaliParenthetical(text) : text
}

export const attachmentDisplay = (value, language = 'ne') => {
  const text = String(value ?? '')
  return isEnglish(language) ? toEnglishDigits(text) : toNepaliDigits(text)
}
