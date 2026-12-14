<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-950">
        <!-- Error state -->
        <div v-if="error" class="min-h-screen flex items-center justify-center px-4">
            <div class="max-w-md w-full bg-white dark:bg-gray-900 rounded-2xl shadow-lg p-8 text-center">
                <div class="w-16 h-16 bg-red-100 dark:bg-red-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Invalid Link</h2>
                <p class="text-gray-600 dark:text-gray-400 mb-6">{{ error }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-500">Please check the link and try again, or contact support if the problem persists.</p>
            </div>
        </div>

        <!-- Loading state -->
        <div v-else-if="loading" class="min-h-screen flex items-center justify-center">
            <div class="text-center">
                <div class="w-12 h-12 border-4 border-purple-200 border-t-purple-600 rounded-full animate-spin mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400">Loading...</p>
            </div>
        </div>

        <!-- Normal state -->
        <div v-else>
            <div class="max-w-6xl mx-auto px-4 py-6">
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Customer Details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Customer Id:</span>
                            <span class="ml-1 font-semibold">{{ clientId }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Customer Name:</span>
                            <span class="ml-1 font-semibold">{{ client?.c_name || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Customer Damage:</span>
                            <span class="ml-1 font-semibold">{{ resolvedDamageType }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Surveyor:</span>
                            <span class="ml-1 font-semibold">{{ surveyorName }}</span>
                        </div>
                    </div>
                </div>

                <!-- <UploadDocument :clientId="clientId" /> -->
                <UploadDocument :clientId="clientId" :claimId="client?.claims?.[0]?.id" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import UploadDocument from '@/views/public/UploadDocument.vue'

const route = useRoute()
const client = ref(null)
const loading = ref(true)
const error = ref('')

const clientId = computed(() => route.params.id)
const token = computed(() => route.params.token)

const resolvedDamageType = computed(() => {
    const claim = client.value?.claims?.[0]
    if (!claim) return 'OD'

    if (claim.damage_type?.display_name) return claim.damage_type.display_name

    if (claim.damage && typeof claim.damage === 'string') {
        const d = claim.damage.trim()
        if (['OD', 'TP', 'OD & TP'].includes(d)) return d
        if (d === 'OD and TP' || d === 'OD AND TP') return 'OD & TP'
    }

    if (claim.damage_id == 1) return 'OD'
    if (claim.damage_id == 2) return 'TP'
    if (claim.damage_id == 3) return 'OD & TP'

    return 'OD'
})

const surveyorName = computed(() => {
    // Try to get surveyor from client.surveyor first
    if (client.value?.surveyor?.name) return client.value.surveyor.name
    
    // Try to get surveyor from claim data
    const claim = client.value?.claims?.[0]
    if (claim?.surveyor?.name) return claim.surveyor.name
    if (claim?.surveyor) return claim.surveyor
    
    return '-'
})

const fetchClientDetails = async () => {
    loading.value = true
    error.value = ''

    // Validate client ID and token
    if (!clientId.value || isNaN(clientId.value)) {
        error.value = 'Invalid customer ID in the link.'
        loading.value = false
        return
    }

    if (!token.value) {
        error.value = 'Invalid or missing security token in the link.'
        loading.value = false
        return
    }

    try {
        const response = await api.get(`/api/public/client/${clientId.value}/${token.value}`)
        client.value = response.data
    } catch (err) {
        console.error('Error fetching client details:', err)
        if (err.response?.status === 403) {
            error.value = 'The link is invalid or has expired. Please request a new link.'
        } else if (err.response?.status === 404) {
            error.value = 'The customer link is invalid or has been removed.'
        } else {
            error.value = 'Failed to load customer information. Please try again later.'
        }
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchClientDetails()
})
</script>

