export const SCHEDULE_LANGUAGE_OPTIONS = [
  { value: 'en', label: 'English' },
  { value: 'ne', label: 'नेपाली' },
]

const VARIANT_NAMES = {
  en: { key: 'English', filename: 'English', label: 'English' },
  ne: { key: 'Nepali', filename: 'Nepali', label: 'नेपाली' },
}

export const variantPdfKey = (baseKey, language, nativeLanguage) =>
  language === nativeLanguage ? baseKey : `${baseKey}${VARIANT_NAMES[language].key}`

export const languageVariantTarget = (base, language) => {
  const names = VARIANT_NAMES[language]
  const target = {
    ref: base.ref,
    selectors: (base.selectors || []).map((selector) =>
      selector.startsWith('.') ? `${selector}-${language}` : selector,
    ),
    filename: `${base.filename}_${names.filename}`,
    label: `${base.label} (${names.label})`,
    pageClasses: base.pageClasses,
    pdfOptions: base.pdfOptions,
  }
  if ('serverPdf' in base) target.serverPdf = base.serverPdf
  return target
}
