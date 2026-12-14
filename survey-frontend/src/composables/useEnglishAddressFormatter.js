import { computed, onMounted, ref, watch } from 'vue'
import api from '@/lib/axios'
import { useDistricts } from '@/composables/useDistricts'
import { formatEnglishAddress } from '@/components/underwriting/templates/data/englishAddress'

const parseAddress = (value) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) return value
  if (typeof value !== 'string') return null
  const text = value.trim()
  if (!text.startsWith('{')) return null
  try {
    const parsed = JSON.parse(text)
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
  } catch {
    return null
  }
}

// English schedule addresses: resolves English place names by id (districts, lazily loaded municipalities).
// `addressSources` is a getter returning the raw address values the template will print.
export function useEnglishAddressFormatter(addressSources) {
  const { districts, provinces, load: loadDistricts } = useDistricts()
  const municipalities = ref([])
  const loadedMunicipalityDistricts = new Set()

  const districtIds = computed(() => [
    ...new Set(
      (addressSources() || [])
        .map(parseAddress)
        .filter(Boolean)
        .map((address) => address.district_id)
        .filter(Boolean),
    ),
  ])

  const loadMunicipalities = async (districtId) => {
    const key = String(districtId ?? '').trim()
    if (!key || loadedMunicipalityDistricts.has(key)) return
    loadedMunicipalityDistricts.add(key)
    try {
      const { data } = await api.get('/api/municipalities', { params: { district_id: key } })
      const rows = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : []
      const knownIds = new Set(municipalities.value.map((item) => String(item.id)))
      municipalities.value.push(...rows.filter((item) => !knownIds.has(String(item.id))))
    } catch {
      loadedMunicipalityDistricts.delete(key)
    }
  }

  watch(districtIds, (ids) => ids.forEach(loadMunicipalities), { immediate: true })

  onMounted(() => {
    loadDistricts().catch(() => {})
  })

  const formatAddress = (value) =>
    formatEnglishAddress(value, {
      provinces,
      districts: districts.value,
      municipalities: municipalities.value,
    })

  // The loaded name lists, for the shared address formatter (lib/fieldValueFormatter.js).
  const addressLookups = computed(() => ({
    provinces,
    districts: districts.value,
    municipalities: municipalities.value,
  }))

  return { formatAddress, addressLookups }
}
