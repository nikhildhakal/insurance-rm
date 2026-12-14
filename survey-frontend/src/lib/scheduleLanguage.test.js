import { test, expect } from 'vitest'
import { SCHEDULE_LANGUAGE_OPTIONS, variantPdfKey, languageVariantTarget } from './scheduleLanguage.js'

test('SCHEDULE_LANGUAGE_OPTIONS lists English and Nepali', () => {
  expect(SCHEDULE_LANGUAGE_OPTIONS).toEqual([
    { value: 'en', label: 'English' },
    { value: 'ne', label: 'नेपाली' },
  ])
})

test('variantPdfKey returns alternate key only for non-native language', () => {
  expect(variantPdfKey('cattle', 'ne', 'ne')).toBe('cattle')
  expect(variantPdfKey('cattle', 'en', 'ne')).toBe('cattleEnglish')
  expect(variantPdfKey('marine', 'ne', 'en')).toBe('marineNepali')
})

test('languageVariantTarget copies base options and suffixes filename/label/selector', () => {
  const ref = { value: null }
  const base = {
    ref,
    selectors: ['.schedule-seven', '#plain'],
    filename: 'Schedule_7',
    label: 'Schedule 7',
    pageClasses: ['x'],
    pdfOptions: { a: 1 },
  }
  const en = languageVariantTarget(base, 'en')
  expect(en.selectors).toEqual(['.schedule-seven-en', '#plain'])
  expect(en.filename).toBe('Schedule_7_English')
  expect(en.label).toBe('Schedule 7 (English)')
  expect(en.pageClasses).toEqual(['x'])
  expect(en.pdfOptions).toEqual({ a: 1 })
  expect(en.ref).toBe(ref)
  expect('serverPdf' in en).toBe(false)
  expect(base.selectors).toEqual(['.schedule-seven', '#plain'])

  const ne = languageVariantTarget({ ...base, serverPdf: true }, 'ne')
  expect(ne.selectors[0]).toBe('.schedule-seven-ne')
  expect(ne.filename).toBe('Schedule_7_Nepali')
  expect(ne.label).toBe('Schedule 7 (नेपाली)')
  expect(ne.serverPdf).toBe(true)
})
