import { computed, onMounted, ref, toValue, watch } from 'vue'
import api from '../lib/axios'

const emptyObject = Object.freeze({})
const emptyArray = Object.freeze([])

// Cache to store loaded data and prevent duplicate requests
const dataCache = new Map()
const pendingRequests = new Map()

export function useReportData(clientId) {
    const report = ref({
        client: null,
        policy: null,
        vehicleOd: null,
        vehicleTp: null,
        licenseOd: null,
        licenseTp: null,
        deputationQuotation: null,
        policeReport: null,
        incident: null,
        surveyVisits: []
    })
    const loading = ref(true)
    const error = ref(null)

    const currentClientId = computed(() => toValue(clientId))

    const normalizeSingle = (value) => {
        if (Array.isArray(value)) return value[0] || null
        return value || null
    }

    const fetchOptional = async (request) => {
        try {
            const { data } = await request()
            return data
        } catch (requestError) {
            console.error('Error fetching report data:', requestError)
            return null
        }
    }

    const refresh = async (force = false) => {
        if (!currentClientId.value) {
            loading.value = false
            return
        }

        const id = currentClientId.value
        const cacheKey = `report_data_${id}`
        
        // Return cached data if available and not forcing refresh
        if (!force && dataCache.has(cacheKey)) {
            const cached = dataCache.get(cacheKey)
            report.value = cached
            loading.value = false
            error.value = null
            return
        }
        
        // Prevent duplicate simultaneous requests for the same client
        if (pendingRequests.has(cacheKey)) {
            await pendingRequests.get(cacheKey)
            // After waiting, load from cache
            if (dataCache.has(cacheKey)) {
                report.value = dataCache.get(cacheKey)
                loading.value = false
                return
            }
            return
        }

        loading.value = true
        error.value = null

        const loadPromise = (async () => {
            try {
                const [
                    client,
                    policy,
                    vehicleOd,
                    vehicleTp,
                    licenseOd,
                    licenseTp,
                    deputationQuotation,
                    policeReport,
                    incident,
                    surveyVisits
                ] = await Promise.all([
                    fetchOptional(() => api.get(`/api/claims/${id}`)),
                    fetchOptional(() => api.get(`/api/policy-details/${id}`)),
                    fetchOptional(() => api.get(`/api/vehicle-particulars/${id}/OD`)),
                    fetchOptional(() => api.get(`/api/vehicle-particulars/${id}/TP`)),
                    fetchOptional(() => api.get(`/api/driver-license/${id}/OD`)),
                    fetchOptional(() => api.get(`/api/driver-license/${id}/TP`)),
                    fetchOptional(() => api.get(`/api/deputation-quotation/${id}`)),
                    fetchOptional(() => api.get(`/api/police-report/${id}`)),
                    fetchOptional(() => api.get(`/api/incident-details/${id}`)),
                    fetchOptional(() => api.get(`/api/survey-visits/${id}`))
                ])

                const newReport = {
                    client,
                    policy,
                    vehicleOd: normalizeSingle(vehicleOd),
                    vehicleTp: Array.isArray(vehicleTp) ? vehicleTp : normalizeSingle(vehicleTp),
                    licenseOd: normalizeSingle(licenseOd),
                    licenseTp: Array.isArray(licenseTp) ? licenseTp : normalizeSingle(licenseTp),
                    deputationQuotation,
                    policeReport,
                    incident,
                    surveyVisits: Array.isArray(surveyVisits) ? surveyVisits : []
                }
                
                report.value = newReport
                dataCache.set(cacheKey, newReport)
                
                // Clear cache after 5 minutes to avoid stale data
                setTimeout(() => {
                    dataCache.delete(cacheKey)
                }, 5 * 60 * 1000)
            } catch (refreshError) {
                error.value = refreshError
                console.error('Error refreshing report data:', refreshError)
            } finally {
                loading.value = false
                pendingRequests.delete(cacheKey)
            }
        })()

        pendingRequests.set(cacheKey, loadPromise)
        await loadPromise
    }

    // Watch for clientId changes but don't auto-refresh if already cached
    
    const loadIfNeeded = async () => {
        if (!currentClientId.value) return
        
        const id = currentClientId.value
        const cacheKey = `report_data_${id}`
        
        // Only load if not in cache
        if (!dataCache.has(cacheKey)) {
            await refresh(false)
        } else {
            // Load from cache
            report.value = dataCache.get(cacheKey)
            loading.value = false
        }
    }

    onMounted(loadIfNeeded)
    
    // Only refresh when clientId actually changes, not on every re-run
    watch(currentClientId, async (newId, oldId) => {
        if (newId !== oldId && newId) {
            await loadIfNeeded()
        }
    })

    return {
        report,
        loading,
        error,
        refresh: () => refresh(true), // Pass force=true to force refresh
        client: computed(() => report.value.client || emptyObject),
        claim: computed(() => report.value.client?.claims?.[0] || emptyObject),
        policy: computed(() => report.value.policy || emptyObject),
        vehicle: computed(() => report.value.vehicleOd || (Array.isArray(report.value.vehicleTp) ? report.value.vehicleTp[0] : report.value.vehicleTp) || emptyObject),
        vehicleOd: computed(() => report.value.vehicleOd || emptyObject),
        vehicleTp: computed(() => report.value.vehicleTp || emptyArray),
        license: computed(() => report.value.licenseOd || (Array.isArray(report.value.licenseTp) ? report.value.licenseTp[0] : report.value.licenseTp) || emptyObject),
        licenseOd: computed(() => report.value.licenseOd || emptyObject),
        licenseTp: computed(() => report.value.licenseTp || emptyArray),
        deputationQuotation: computed(() => report.value.deputationQuotation || emptyObject),
        policeReport: computed(() => report.value.policeReport || emptyObject),
        incident: computed(() => report.value.incident || emptyObject),
        surveyVisits: computed(() => report.value.surveyVisits || emptyArray),
        // Helper to check if data is already loaded
        hasData: computed(() => !!report.value.client)
    }
}