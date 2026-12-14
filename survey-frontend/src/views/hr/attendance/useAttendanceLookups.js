import { ref } from 'vue'
import api from '@/lib/axios'

// Filter options for the attendance reports (branches, departments, employees, server "today").
export function useAttendanceLookups() {
    const lookups = ref({ branches: [], departments: [], employees: [], today: '' })

    async function loadLookups() {
        try {
            const { data } = await api.get('/api/hr/attendance/lookups')
            lookups.value = data
        } catch {
            // Filters stay empty; the report itself still loads and shows its own error.
        }
    }

    return { lookups, loadLookups }
}
