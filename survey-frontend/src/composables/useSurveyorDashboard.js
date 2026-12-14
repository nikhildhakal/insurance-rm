import { ref, onMounted, computed } from 'vue'
import api from '../lib/axios'

const emptyStats = Object.freeze({
    cards: [],
    queue: [],
    quickStats: [],
    summary: {}
})

export function useSurveyorDashboard() {
    const dashboardData = ref({ ...emptyStats })
    const loading = ref(true)
    const error = ref(null)

    const cards = computed(() => dashboardData.value.cards || [])
    const queue = computed(() => dashboardData.value.queue || [])
    const quickStats = computed(() => dashboardData.value.quickStats || [])
    const summary = computed(() => dashboardData.value.summary || {})

    const fetchDashboard = async () => {
        loading.value = true
        error.value = null

        try {
            const { data } = await api.get('/api/dashboard/surveyor')
            dashboardData.value = data
        } catch (fetchError) {
            error.value = fetchError
            console.error('Error fetching dashboard data:', fetchError)
            dashboardData.value = { ...emptyStats }
        } finally {
            loading.value = false
        }
    }

    onMounted(fetchDashboard)

    return {
        dashboardData,
        loading,
        error,
        cards,
        queue,
        quickStats,
        summary,
        fetchDashboard,
    }
}
