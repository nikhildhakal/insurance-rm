import { computed, ref } from 'vue'
import api from '@/lib/axios'

const fixedLookups = ref([])
let loadPromise = null
const fixedLookupsReady = ref(false)
const fixedLookupsLoading = ref(false)
const fixedLookupsError = ref('')

export const fixedLookupTokenKey = (lookup) =>
  String(lookup?.token || `@lookup_${lookup?.code || ''}`).replace(/^@/, '')

export const fixedLookupOption = (lookup) => ({
  value: fixedLookupTokenKey(lookup),
  label: `Lookup: ${lookup.label}`,
  control: 'input',
  type: lookup.value_type === 'text' ? 'text' : 'number',
  numeric: lookup.value_type !== 'text',
  readonly: true,
  fixed_lookup: true,
  lookup_value_type: lookup.value_type,
  lookup_value: lookup.value,
})

export function useFixedLookups() {
  const fixedLookupValues = computed(() =>
    Object.fromEntries(fixedLookups.value.map((lookup) => [fixedLookupTokenKey(lookup), lookup.value])),
  )
  const fixedLookupOptions = computed(() => fixedLookups.value.map(fixedLookupOption))

  async function loadFixedLookups(force = false) {
    if (loadPromise) return loadPromise
    if (!force && fixedLookupsReady.value) return fixedLookups.value

    fixedLookupsLoading.value = true
    fixedLookupsError.value = ''
    loadPromise = api
      .get('/api/policy/fixed-lookups')
      .then(({ data }) => {
        fixedLookups.value = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
        return fixedLookups.value
      })
      .catch((error) => {
        fixedLookups.value = []
        fixedLookupsError.value =
          error.response?.data?.message || 'Could not load fixed lookup values.'
        return fixedLookups.value
      })
      .finally(() => {
        fixedLookupsReady.value = true
        fixedLookupsLoading.value = false
        loadPromise = null
      })

    return loadPromise
  }

  return {
    fixedLookups,
    fixedLookupsReady,
    fixedLookupsLoading,
    fixedLookupsError,
    fixedLookupValues,
    fixedLookupOptions,
    loadFixedLookups,
  }
}
