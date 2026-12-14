// Applies a relation's format, and prints date targets in the company date format (Company Settings).
import { formatScheduleDay } from '@/lib/dateFormats'

// Targets that hold a date: issue / proposal / receipt dates, policy period from / to, sticker validity.
export const isDateTarget = (target) =>
  /(Date|DateFrom|DateTo|[Pp]eriodFrom|[Pp]eriodTo|ValidityFrom|ValidityTo)$/.test(String(target ?? ''))

const omittedHonours = new Set(['none', 'n/a', 'na', 'छैन', 'कुनै छैन'])

const present = (value) => value !== undefined && value !== null && String(value).trim() !== ''

const firstPresent = (...values) => values.find(present) ?? ''

const englishHonourPrefix = /^(?:mr\.?|mrs\.?|ms\.?|miss\.?|m\/s\.?|messrs\.?|shri\.?|smt\.?)\s+/iu
const nepaliHonourPrefix = /^(?:श्री|श्रीमती|मे\.?\s*स\.?)\s*/u

const honourFor = (context, target, language) => {
  const policy = context?.policy || {}
  const client = context?.client || {}
  const kyc = client?.kyc_detail || client?.kycDetail || {}
  const careOfClient = context?.careOfClient || context?.care_of_client || {}
  const careOfKyc = careOfClient?.kyc_detail || careOfClient?.kycDetail || {}
  const bankClient = context?.bankFinanceClient || context?.bank_finance_client || {}
  const bankKyc = bankClient?.kyc_detail || bankClient?.kycDetail || {}
  const party = /bankFinance|bankName|associatedInstitutionName|beneficiaryInstitutionName/i.test(target)
    ? 'bank'
    : /careOf/i.test(target)
      ? 'care'
      : 'insured'
  const selectedKyc = party === 'bank' ? bankKyc : party === 'care' ? careOfKyc : kyc
  const kycHonour = selectedKyc.honour && typeof selectedKyc.honour === 'object'
    ? selectedKyc.honour
    : {}
  const scalarKycHonour = typeof selectedKyc.honour === 'string' ? selectedKyc.honour : ''
  const english = party === 'bank'
    ? firstPresent(selectedKyc.honour_en, kycHonour.value_en, scalarKycHonour, policy.bank_finance_honour, policy.bankFinanceHonour)
    : party === 'care'
      ? firstPresent(selectedKyc.honour_en, kycHonour.value_en, scalarKycHonour, careOfClient.kyc_honour, policy.care_of_honour, policy.careOfHonour)
      : firstPresent(selectedKyc.honour_en, kycHonour.value_en, scalarKycHonour, client.kyc_honour, policy.honour_name_english, policy.honour)
  const nepali = party === 'bank'
    ? firstPresent(selectedKyc.honour_np, selectedKyc.honour_ne, kycHonour.value_np, policy.bank_finance_honour_np)
    : party === 'care'
      ? firstPresent(selectedKyc.honour_np, selectedKyc.honour_ne, kycHonour.value_np, careOfClient.kyc_honour_np, policy.care_of_honour_np)
      : firstPresent(selectedKyc.honour_np, selectedKyc.honour_ne, kycHonour.value_np, client.kyc_honour_np, policy.honour, client.kyc_honour)
  const candidate = String(language === 'np' ? nepali : english).trim()
  if (candidate && !omittedHonours.has(candidate.toLowerCase())) {
    if (language === 'en' && /[\u0900-\u097f]/u.test(candidate)) return 'M/s'
    if (language === 'np' && /[A-Za-z]/.test(candidate)) {
      if (/^(?:mrs?\.?|smt\.?)$/i.test(candidate)) return 'श्रीमती'
      return 'श्री'
    }
    return candidate
  }
  return language === 'np' ? 'श्री' : 'M/s'
}

export const formatSchedulePartyName = (target, value, context, language = 'en') => {
  if (!/^(insuredName|insuredFullName|bankFinance|bankName|associatedInstitutionName|beneficiaryInstitutionName|careOf(?:Name)?|careOf)$/i.test(String(target ?? ''))) return value
  let rawName = value
  const policy = context?.policy || {}
  if (/^careOf/i.test(target) && /^\d+$/.test(String(rawName ?? '').trim())) {
    const careOfClient = context?.careOfClient || context?.care_of_client || {}
    const kyc = careOfClient.kyc_detail || careOfClient.kycDetail || {}
    rawName = firstPresent(
      language === 'np' ? kyc.name_np : kyc.name_en,
      kyc.name,
      careOfClient.c_name,
      language === 'np' ? policy.care_of_name_np : policy.care_of_name_en,
      policy.care_of_name,
    ) || rawName
  }
  if (/^(bankFinance|bankName|associatedInstitutionName|beneficiaryInstitutionName)$/i.test(target) && /^\d+$/.test(String(rawName ?? '').trim())) {
    const bankClient = context?.bankFinanceClient || context?.bank_finance_client || {}
    const kyc = bankClient.kyc_detail || bankClient.kycDetail || {}
    const bankId = String(rawName).trim()
    const bank = (Array.isArray(context?.banks) ? context.banks : []).find((item) => String(item?.id ?? '') === bankId)
    rawName = firstPresent(
      language === 'np' ? bank?.bank_name_np : bank?.bank_name,
      language === 'np' ? kyc.name_np : kyc.name_en,
      kyc.name,
      bankClient.c_name,
      language === 'np' ? policy.bank_finance_name_np : policy.bank_finance_name_en,
      policy.bank_finance,
    ) || rawName
  }
  let name = String(rawName ?? '').trim()
  if (!name) return value
  const honourPrefix = language === 'np' ? englishHonourPrefix : nepaliHonourPrefix
  if (honourPrefix.test(name)) name = name.replace(honourPrefix, '').trim()
  else if (englishHonourPrefix.test(name) || nepaliHonourPrefix.test(name)) return value
  return `${honourFor(context, target, language)} ${name}`
}

export const formatRelationValue = (relation, value, context, language = 'en') => {
  if (relation.format) value = value === '' ? value : relation.format(value)
  if (isDateTarget(relation.target) && value !== '' && value !== null && value !== undefined) value = formatScheduleDay(value)
  return formatSchedulePartyName(relation.target, value, context, language)
}
