import { ref } from 'vue'
import api from '@/lib/axios'

// module-level cache so every component instance shares one fetch
const lookupTypes = ref([])
let loaded = false

const lookupLanguageOptions = [
  { value: 'en', label: 'English', shortLabel: 'EN' },
  { value: 'np', label: 'Nepali', shortLabel: 'NP' },
  { value: 'both', label: 'English (Nepali)', shortLabel: 'EN (NP)' },
]

export function lookupLanguagesFor(type) {
  return type?.use_nepali ? lookupLanguageOptions : lookupLanguageOptions.slice(0, 1)
}

export function lookupValueForLanguage(value, language = 'en') {
  const english = String(value?.value_en || '').trim()
  const nepali = String(value?.value_np || '').trim()

  if (language === 'np') return nepali || english
  if (language === 'both') return nepali ? `${english} (${nepali})` : english
  return english
}

async function loadLookupTypes() {
  if (loaded) return lookupTypes.value
  const { data } = await api.get('/api/admin/lookup-types')
  lookupTypes.value = (data?.data || data || []).filter((type) => (type.value_type || 'select') === 'select')
  loaded = true
  return lookupTypes.value
}

function filterTypes(query) {
  const q = (query || '').toLowerCase()
  return lookupTypes.value.filter(
    (t) => t.code.toLowerCase().includes(q) || t.label.toLowerCase().includes(q),
  )
}

async function fetchLookupValues(code, language = 'en') {
  const { data } = await api.get(`/api/lookups/${code}`)
  const rows = data?.data || data
  return (Array.isArray(rows) ? rows : [])
    .map((value) => lookupValueForLanguage(value, language))
    .filter(Boolean)
}

// detects a trailing "@query" on the last line of a textarea value
function matchTrigger(text) {
  const lines = String(text || '').split('\n')
  const last = lines[lines.length - 1]
  const m = last.match(/@([a-zA-Z0-9_ ]*)$/)
  if (!m) return null
  return { query: m[1], prefixLines: lines.slice(0, -1) }
}

function applySelection(text, values) {
  const match = matchTrigger(text)
  if (!match) return text
  const lines = [...match.prefixLines, ...values]
  return lines.join('\n')
}

export function useLookupAutocomplete() {
  return {
    lookupTypes,
    loadLookupTypes,
    filterTypes,
    lookupLanguagesFor,
    fetchLookupValues,
    matchTrigger,
    applySelection,
  }
}
