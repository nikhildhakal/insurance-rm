import { ref, onMounted } from 'vue'
import api from '../lib/axios'

const emptyArray = Object.freeze([])

export function useWorkshopData() {
    const workshops = ref([])
    const loading = ref(true)
    const error = ref(null)

    const fetchWorkshops = async () => {
        loading.value = true
        error.value = null

        try {
            const { data } = await api.get('/api/workshops/top')
            workshops.value = data.data || []
        } catch (fetchError) {
            error.value = fetchError
            console.error('Error fetching workshop data:', fetchError)
            workshops.value = []
        } finally {
            loading.value = false
        }
    }

    onMounted(fetchWorkshops)

    return {
        workshops,
        loading,
        error,
        fetchWorkshops,
        workshopRows: ref(emptyArray)
    }
}
