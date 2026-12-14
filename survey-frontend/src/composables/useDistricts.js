import { ref } from 'vue'
import api from '@/lib/axios'

const cache = new Map()
const loadingMap = new Map()

export function useDistricts() {
  const districts = ref([])
  const loaded = ref(false)

  const provinces = [
    { value: 1, label: 'Koshi Province', label_np: 'कोशी प्रदेश' },
    { value: 2, label: 'Madhesh Province', label_np: 'मधेश प्रदेश' },
    { value: 3, label: 'Bagmati Province', label_np: 'बागमती प्रदेश' },
    { value: 4, label: 'Gandaki Province', label_np: 'गण्डकी प्रदेश' },
    { value: 5, label: 'Lumbini Province', label_np: 'लुम्बिनी प्रदेश' },
    { value: 6, label: 'Karnali Province', label_np: 'कर्णाली प्रदेश' },
    { value: 7, label: 'Sudurpashchim Province', label_np: 'सुदूरपश्चिम प्रदेश' },
  ]

  async function load(provinceId) {
    const key = provinceId || 'all'
    districts.value = []
    loaded.value = false

    if (cache.has(key)) {
      districts.value = cache.get(key)
      loaded.value = true
      return
    }
    if (!loadingMap.has(key)) {
      const params = provinceId ? { province_id: provinceId } : {}
      loadingMap.set(
        key,
        api.get('/api/districts', { params }).then(({ data }) => data),
      )
    }
    const data = await loadingMap.get(key)
    cache.set(key, data)
    districts.value = data
    loaded.value = true
  }

  return { districts, loaded, provinces, load }
}
