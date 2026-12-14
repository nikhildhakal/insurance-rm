import { formatRelationValue } from '@/components/underwriting/templates/data/scheduleRelationFormat'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import {
  commonEnglishMiscellaneousScheduleRelations,
  presentEnglishScheduleValue,
  resolveEnglishScheduleRelation,
} from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import {
  commonMiscellaneousScheduleRelations,
  presentScheduleValue,
  resolveScheduleRelation,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'

const isPlainObject = (value) => {
  if (value === null || typeof value !== 'object') return false
  const proto = Object.getPrototypeOf(value)
  return proto === Object.prototype || proto === null
}

export const latinDigitsDeep = (value) => {
  if (typeof value === 'string') return toEnglishDigits(value)
  if (Array.isArray(value)) return value.map(latinDigitsDeep)
  if (isPlainObject(value)) {
    return Object.fromEntries(
      Object.entries(value).map(([key, item]) => [key, latinDigitsDeep(item)]),
    )
  }
  return value
}

// Removes bilingual "(Nepali)" suffixes from stored option labels. A value that is still Nepali
// without them (or has nothing else left) is Nepali-only text, so it is kept whole.
export const stripNepaliParenthetical = (value) => {
  if (typeof value !== 'string') return value
  // Brackets can be nested, so drop each outermost group that holds Nepali text.
  let kept = ''
  let group = ''
  let depth = 0
  for (const char of value) {
    if (char === '(') depth += 1
    if (depth > 0) group += char
    else kept += char
    if (char === ')' && depth > 0) {
      depth -= 1
      if (depth === 0) {
        if (!/[\u0900-\u097F]/.test(group)) kept += group
        group = ''
      }
    }
  }
  const stripped = (kept + group).replace(/\s{2,}/g, ' ').trim()
  return stripped && !/[\u0900-\u097F]/.test(stripped) ? stripped : value
}

export const OVERLAY_EXCLUDED_TARGETS = ['totalSumInsured', 'issueDate', 'periodFrom', 'periodTo']

// Non-empty-wins: a resolved value replaces the native one. Common relations for
// OVERLAY_EXCLUDED_TARGETS (and `omit`) are skipped so class-computed values survive; `extra` is never skipped.
const overlay = (data, common, extra, omit, resolve, present, context) => {
  const skipped = new Set([...OVERLAY_EXCLUDED_TARGETS, ...omit])
  const relations = [...common.filter((relation) => !skipped.has(relation.target)), ...extra]
  const result = { ...data }
  for (const relation of relations) {
    let value = resolve(context, relation)
    if (!present(value)) continue
    value = formatRelationValue(relation, value, context, common === commonEnglishMiscellaneousScheduleRelations ? 'en' : 'np')
    if (present(value)) result[relation.target] = value
  }
  return result
}

export const toEnglishScheduleData = (data, context, extra = [], { omit = [] } = {}) =>
  latinDigitsDeep(
    overlay(
      latinDigitsDeep(data),
      commonEnglishMiscellaneousScheduleRelations,
      extra,
      omit,
      resolveEnglishScheduleRelation,
      presentEnglishScheduleValue,
      context,
    ),
  )

export const toNepaliScheduleData = (data, context, extra = [], { omit = [] } = {}) =>
  overlay(
    data,
    commonMiscellaneousScheduleRelations,
    extra,
    omit,
    resolveScheduleRelation,
    presentScheduleValue,
    context,
  )
