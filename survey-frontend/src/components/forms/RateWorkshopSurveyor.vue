<template>
    <AppForm submit-label="Save Ratings" cancel-label="Cancel" :loading="loading || dataLoading" max-width="full"
        @submit="handleSubmit" @cancel="handleCancel">
        <template #fields>
            <div class="space-y-4">
                <div v-if="errors.general"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">
                    {{ errors.general }}
                </div>

                <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/50 p-4 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Claim Context</h3>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Claim-linked
                        </span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.claim_no" label="Claim No" placeholder="Claim number" disabled
                            :error="errors.claim_no" />
                        <AppInput v-model="form.client_name" label="Customer Name" placeholder="Customer name" disabled
                            :error="errors.client_name" />
                    </div>
                </div>

                <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/50 bg-emerald-50/60 dark:bg-emerald-900/10 p-4 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">Customer Rating</h3>
                            <p class="text-xs text-emerald-700/80 dark:text-emerald-300/80">How well the customer handled the claim and coordination.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.client_rating" label="Customer Rating (0-100)" type="number"
                            placeholder="Enter rating between 0-100" min="0" max="100" :error="errors.client_rating" />
                        <AppInput v-model="form.client_remarks" label="Customer Remarks" type="textarea"
                            placeholder="Enter customer remarks" :rows="3" :error="errors.client_remarks" />
                    </div>
                </div>

                <div class="rounded-2xl border border-indigo-200 dark:border-indigo-900/50 bg-indigo-50/70 dark:bg-indigo-900/10 p-4 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-indigo-900 dark:text-indigo-200">Workshop Rating</h3>
                            <p class="text-xs text-indigo-700/80 dark:text-indigo-300/80">Feedback on workshop communication, fairness, and billing.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppSelect v-model="selectedWorkshopId" label="Workshop Name" placeholder="Select workshop"
                            :options="workshopOptions" :error="errors.workshop_name" />
                        <AppInput v-model="form.workshop_fairness" label="Workshop Fairness (0-100)" type="number"
                            placeholder="Enter rating between 0-100" min="0" max="100" :error="errors.workshop_fairness" />
                        <AppInput v-model="form.workshop_remarks" label="Workshop Remarks" type="textarea"
                            placeholder="Enter workshop remarks" :rows="3" :error="errors.workshop_remarks" class="md:col-span-2" />
                    </div>
                </div>

                <div class="rounded-2xl border border-violet-200 dark:border-violet-900/50 bg-violet-50/70 dark:bg-violet-900/10 p-4 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-violet-900 dark:text-violet-200">Surveyor Rating</h3>
                            <p class="text-xs text-violet-700/80 dark:text-violet-300/80">Rating for the surveyor’s workmanship, clarity, and professionalism.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <AppInput v-model="form.surveyor_name" label="Surveyor Name" placeholder="Surveyor name" disabled
                            :error="errors.surveyor_name" />
                        <AppInput v-model="form.surveyor_rating" label="Surveyor Rating (0-100)" type="number"
                            placeholder="Enter rating between 0-100" min="0" max="100" :error="errors.surveyor_rating" />
                        <AppInput v-model="form.surveyor_remarks" label="Surveyor Remarks" type="textarea"
                            placeholder="Enter surveyor remarks" :rows="3" :error="errors.surveyor_remarks" class="md:col-span-2" />
                    </div>
                </div>
            </div>
        </template>
    </AppForm>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import api from '@/lib/axios'

const props = defineProps({
    claimId: {
        type: [Number, String],
        default: null
    },
    surveyorId: {
        type: [Number, String],
        default: null
    },
    workshopId: {
        type: [Number, String],
        default: null
    },
    claim: {
        type: Object,
        default: () => ({})
    },
    client: {
        type: Object,
        default: () => ({})
    },
    deputationQuotation: {
        type: Object,
        default: () => ({})
    }
})

const emit = defineEmits(['submit', 'cancel'])

const loading = ref(false)
const dataLoading = ref(false)
const errors = ref({})
const existingRatingId = ref(null)
const workshopLookupLoading = ref(false)
const existingRatings = ref([])
const selectedWorkshopId = ref('')
const getClientId = () => props.client?.id || props.claim?.client_id || null

const resolveWorkshopNameFromClient = (clientObj) => {
    return clientObj?.workshop?.name || clientObj?.workshop_name || ''
}

const normalizeWorkshopOption = (workshop) => {
    if (!workshop) return null

    const workshopId = workshop.workshop_id ?? workshop.id ?? null
    const workshopName = workshop.workshop_name || workshop.name || ''

    if (!workshopId && !workshopName) return null

    const labelParts = [workshopName]
    if (workshop.workshop_location || workshop.location) {
        labelParts.push(`(${workshop.workshop_location || workshop.location})`)
    }
    if (workshop.workshop_type || workshop.type) {
        labelParts.push(`— ${workshop.workshop_type || workshop.type}`)
    }

    return {
        value: String(workshopId ?? workshopName),
        label: labelParts.filter(Boolean).join(' ').trim(),
        workshop_id: workshopId ? Number(workshopId) : null,
        workshop_name: workshopName,
    }
}

const workshopOptions = computed(() => {
    const sources = [
        ...(Array.isArray(props.deputationQuotation?.quotations) ? props.deputationQuotation.quotations : []),
        ...(Array.isArray(props.deputationQuotation?.invoices) ? props.deputationQuotation.invoices : []),
        props.client?.workshop ? [props.client.workshop] : [],
    ]

    const uniqueWorkshops = new Map()

    sources.forEach((workshop) => {
        const option = normalizeWorkshopOption(workshop)
        if (!option) return

        const key = option.workshop_id ? `id:${option.workshop_id}` : `name:${option.workshop_name.toLowerCase()}`
        if (!uniqueWorkshops.has(key)) {
            uniqueWorkshops.set(key, option)
        }
    })

    const options = Array.from(uniqueWorkshops.values())

    return options.length ? options : []
})

const getWorkshopOptionById = (workshopId) => {
    if (workshopId === null || workshopId === undefined || workshopId === '') return null
    return workshopOptions.value.find(option => String(option.value) === String(workshopId)) || null
}

const getExistingRatingForWorkshop = (workshopId) => {
    if (workshopId === null || workshopId === undefined || workshopId === '') return null
    const selectedWorkshop = getWorkshopOptionById(workshopId)
    const selectedWorkshopName = (selectedWorkshop?.workshop_name || '').trim().toLowerCase()

    return existingRatings.value.find((rating) => {
        const ratingWorkshopName = (rating.workshop?.name || rating.workshop_name || '').trim().toLowerCase()
        return String(rating.workshop_id) === String(workshopId) ||
            (selectedWorkshopName && ratingWorkshopName && ratingWorkshopName === selectedWorkshopName)
    }) || null
}

const syncStaticFormFields = () => {
    form.claim_no = props.claim?.claim_no || ''
    form.client_name = props.client?.c_name || ''
    form.surveyor_name = props.client?.surveyor?.name || props.claim?.surveyors?.[0]?.name || props.claim?.surveyor || props.claim?.surveyor_name || ''
    form.client_id = getClientId()
}

const resetRatingFields = () => {
    existingRatingId.value = null
    form.client_remarks = ''
    form.client_rating = ''
    form.workshop_remarks = ''
    form.workshop_fairness = ''
    form.surveyor_remarks = ''
    form.surveyor_rating = ''
}

const applyWorkshopSelection = (workshopId, { preferExisting = true } = {}) => {
    const resolvedWorkshopId = workshopId === null || workshopId === undefined || workshopId === ''
        ? ''
        : String(workshopId)

    selectedWorkshopId.value = resolvedWorkshopId

    const selectedWorkshop = getWorkshopOptionById(resolvedWorkshopId)
    form.workshop_id = selectedWorkshop?.workshop_id || (resolvedWorkshopId ? Number.isNaN(Number(resolvedWorkshopId)) ? null : Number(resolvedWorkshopId) : null)
    form.workshop_name = selectedWorkshop?.workshop_name || ''

    syncStaticFormFields()

    const existingRating = preferExisting ? getExistingRatingForWorkshop(form.workshop_id || resolvedWorkshopId) : null
    if (existingRating) {
        populateFormWithExistingData(existingRating)
        return
    }

    resetRatingFields()
}

const form = reactive({
    claim_no: props.claim?.claim_no || '',
    client_name: props.client?.c_name || '',
    client_remarks: '',
    client_rating: '',
    workshop_name: resolveWorkshopNameFromClient(props.client),
    workshop_remarks: '',
    workshop_fairness: '',
    surveyor_name: props.client?.surveyor?.name || props.claim?.surveyors?.[0]?.name || props.claim?.surveyor || props.claim?.surveyor_name || '',
    surveyor_remarks: '',
    surveyor_rating: '',
    claim_id: props.claimId,
    client_id: getClientId(),
    surveyor_id: props.surveyorId,
    workshop_id: props.workshopId
})

const fetchWorkshopNameById = async (workshopId) => {
    if (!workshopId) return null
    workshopLookupLoading.value = true
    try {
        const response = await api.get('/api/workshops')
        const workshops = response.data?.data || []
        const found = workshops.find(w => String(w.id) === String(workshopId))
        return found?.name || found?.workshop_name || null
    } catch (error) {
        console.error('Failed to load workshops:', error)
        return null
    } finally {
        workshopLookupLoading.value = false
    }
}

const resolveBilledWorkshopFromDeputation = (dq) => {
    const invoices = dq?.invoices
    if (!Array.isArray(invoices) || !invoices.length) return { name: '', id: null }
    const billed = invoices[0]
    return { name: billed?.workshop_name || '', id: billed?.workshop_id || null }
}

// Fetch existing rating data
const fetchExistingRating = async () => {
    if (!props.claimId) return
    
    dataLoading.value = true
    try {
        const response = await api.get(`/api/surveyor-workshop-ratings/claim/${props.claimId}`)
        existingRatings.value = Array.isArray(response.data.data) ? response.data.data : []
        applyWorkshopSelection(selectedWorkshopId.value || props.workshopId || '', { preferExisting: true })
    } catch (error) {
        console.error('Error fetching existing rating:', error)
        // Don't show error to user as this is optional data loading
    } finally {
        dataLoading.value = false
    }
}

// Populate form with existing data
const populateFormWithExistingData = (ratingData) => {
    // Store the existing rating ID for updates
    existingRatingId.value = ratingData.id
    const currentWorkshopName = form.workshop_name
    const currentSurveyorName = form.surveyor_name
    const currentClientName = form.client_name
    const ratingWorkshopName = (ratingData.workshop?.name || ratingData.workshop_name || '').trim().toLowerCase()
    const selectedWorkshop =
        getWorkshopOptionById(ratingData.workshop_id) ||
        workshopOptions.value.find(option => option.workshop_name.trim().toLowerCase() === ratingWorkshopName) ||
        null
    
    // Handle both real rating data and foreign key mock data
    const workshopName =
        selectedWorkshop?.workshop_name ||
        ratingData.workshop?.name ||
        ratingData.workshop_name ||
        resolveWorkshopNameFromClient(props.client) ||
        ''
    const surveyorName = ratingData.surveyor?.name || ratingData.surveyor_name || props.client?.surveyor?.name || props.claim?.surveyors?.[0]?.name || props.claim?.surveyor || props.claim?.surveyor_name || ''
    selectedWorkshopId.value = String(ratingData.workshop_id || selectedWorkshop?.value || '')
    
    Object.assign(form, {
        claim_no: ratingData.claim_no || props.claim?.claim_no || '',
        client_name: ratingData.client_name || props.client?.c_name || currentClientName || '',
        client_remarks: ratingData.client_remarks || '',
        client_rating: ratingData.client_rating !== null ? ratingData.client_rating.toString() : '',
        // Never overwrite an already-resolved name with empty/null (prevents flicker to blank/null).
        workshop_name: workshopName || currentWorkshopName || '',
        workshop_remarks: ratingData.workshop_remarks || '',
        workshop_fairness: ratingData.workshop_fairness !== null ? ratingData.workshop_fairness.toString() : '',
        surveyor_name: surveyorName || currentSurveyorName || '',
        surveyor_remarks: ratingData.surveyor_remarks || '',
        surveyor_rating: ratingData.surveyor_rating !== null ? ratingData.surveyor_rating.toString() : '',
        claim_id: props.claimId,
        client_id: ratingData.client_id || getClientId(),
        surveyor_id: ratingData.surveyor_id || props.surveyorId,
        workshop_id: ratingData.workshop_id || selectedWorkshop?.workshop_id || props.workshopId
    })
}

// Watch for prop changes and update form
watch(() => props.claimId, (newClaimId) => {
    form.claim_id = newClaimId
    if (newClaimId) {
        fetchExistingRating()
    }
}, { immediate: true })

watch(() => props.surveyorId, (newSurveyorId) => {
    form.surveyor_id = newSurveyorId
})

watch(() => props.workshopId, (newWorkshopId) => {
    if (newWorkshopId) {
        selectedWorkshopId.value = String(newWorkshopId)
    }
}, { immediate: true })

watch(selectedWorkshopId, (newWorkshopId) => {
    applyWorkshopSelection(newWorkshopId, { preferExisting: true })
}, { immediate: true })

watch(workshopOptions, (options) => {
    if (options.length === 0) return

    const hasSelection = options.some(option => String(option.value) === String(selectedWorkshopId.value))
    if (hasSelection && !form.workshop_name) {
        applyWorkshopSelection(selectedWorkshopId.value, { preferExisting: true })
        return
    }

    if (!hasSelection) {
        const preferredWorkshopId =
            props.workshopId && options.some(option => String(option.value) === String(props.workshopId))
                ? props.workshopId
                : options[0].value

        selectedWorkshopId.value = String(preferredWorkshopId)
    }
}, { immediate: true })

watch(
    () => props.deputationQuotation,
    (newDq) => {
        // Prefer billed workshop from deputation quotation when workshop name isn't already known.
        // Do not override a loaded existing rating.
        if (existingRatingId.value || form.workshop_name) return

        const billed = resolveBilledWorkshopFromDeputation(newDq)
        if (billed.name) {
            form.workshop_name = billed.name
            return
        }
        if (billed.id) {
            fetchWorkshopNameById(billed.id).then((name) => {
                if (!existingRatingId.value && name && !form.workshop_name) {
                    form.workshop_name = name
                }
            })
        }
    },
    { immediate: true, deep: true }
)

// Watch for claim and client data changes to auto-populate fields
watch(() => props.claim, (newClaim) => {
    if (newClaim) {
        form.claim_no = newClaim.claim_no || ''
        form.client_id = newClaim.client_id || form.client_id || null
    }
}, { deep: true })

watch(() => props.client, (newClient) => {
    if (newClient) {
        form.client_name = newClient.c_name || ''
        form.surveyor_name = newClient.surveyor?.name || props.claim?.surveyors?.[0]?.name || props.claim?.surveyor || props.claim?.surveyor_name || ''
        form.client_id = newClient.id || props.claim?.client_id || null
        if (!selectedWorkshopId.value && !workshopOptions.value.length) {
            const resolvedWorkshop = resolveWorkshopNameFromClient(newClient)
            if (resolvedWorkshop) {
                form.workshop_name = resolvedWorkshop
            }
        }
    }
}, { deep: true })

const validateForm = () => {
    const newErrors = {}

    // Only validate if values are provided (all fields are optional)
    if (form.claim_no?.trim() && form.claim_no.trim().length > 255) {
        newErrors.claim_no = 'Claim number must be less than 255 characters'
    }

    if (form.client_name?.trim() && form.client_name.trim().length > 255) {
        newErrors.client_name = 'Customer name must be less than 255 characters'
    }

    if (form.client_remarks?.trim() && form.client_remarks.trim().length > 1000) {
        newErrors.client_remarks = 'Customer remarks must be less than 1000 characters'
    }

    if (form.client_rating !== '') {
        const clientRating = parseInt(form.client_rating)
        if (isNaN(clientRating) || clientRating < 0 || clientRating > 100) {
            newErrors.client_rating = 'Customer rating must be between 0 and 100'
        }
    }

    if (form.workshop_name?.trim() && form.workshop_name.trim().length > 255) {
        newErrors.workshop_name = 'Workshop name must be less than 255 characters'
    }

    if (form.workshop_remarks?.trim() && form.workshop_remarks.trim().length > 1000) {
        newErrors.workshop_remarks = 'Workshop remarks must be less than 1000 characters'
    }

    if (form.workshop_fairness !== '') {
        const workshopFairness = parseInt(form.workshop_fairness)
        if (isNaN(workshopFairness) || workshopFairness < 0 || workshopFairness > 100) {
            newErrors.workshop_fairness = 'Workshop fairness must be between 0 and 100'
        }
    }

    if (form.surveyor_name?.trim() && form.surveyor_name.trim().length > 255) {
        newErrors.surveyor_name = 'Surveyor name must be less than 255 characters'
    }

    if (form.surveyor_remarks?.trim() && form.surveyor_remarks.trim().length > 1000) {
        newErrors.surveyor_remarks = 'Surveyor remarks must be less than 1000 characters'
    }

    if (form.surveyor_rating !== '') {
        const surveyorRating = parseInt(form.surveyor_rating)
        if (isNaN(surveyorRating) || surveyorRating < 0 || surveyorRating > 100) {
            newErrors.surveyor_rating = 'Surveyor rating must be between 0 and 100'
        }
    }

    errors.value = newErrors
    return Object.keys(newErrors).length === 0
}

const handleSubmit = async () => {
    if (!validateForm()) {
        return
    }

    loading.value = true
    errors.value = {}

    try {
        const payload = {
            claim_no: form.claim_no || null,
            client_name: form.client_name || null,
            client_remarks: form.client_remarks || null,
            client_rating: form.client_rating !== '' ? parseInt(form.client_rating) : null,
            workshop_name: form.workshop_name || null,
            workshop_remarks: form.workshop_remarks || null,
            workshop_fairness: form.workshop_fairness !== '' ? parseInt(form.workshop_fairness) : null,
            surveyor_name: form.surveyor_name || null,
            surveyor_remarks: form.surveyor_remarks || null,
            surveyor_rating: form.surveyor_rating !== '' ? parseInt(form.surveyor_rating) : null,
            claim_id: form.claim_id,
            client_id: form.client_id,
            surveyor_id: form.surveyor_id,
            workshop_id: form.workshop_id
        }

        let response
        if (existingRatingId.value) {
            // Update existing record
            response = await api.put(`/api/surveyor-workshop-ratings/${existingRatingId.value}`, payload)
        } else {
            // Create new record
            response = await api.post('/api/surveyor-workshop-ratings', payload)
        }

        emit('submit', response.data)
        resetForm()
    } catch (error) {
        console.error('Error submitting rating:', error)
        
        // Emit error response to parent
        const errorResponse = {
            success: false,
            message: error.response?.data?.message || 'An error occurred while saving the rating'
        }
        emit('submit', errorResponse)
        
        if (error.response?.data?.errors) {
            errors.value = error.response.data.errors
        } else if (error.response?.data?.message) {
            errors.value = { general: error.response.data.message }
        } else {
            errors.value = { general: 'An error occurred while saving the rating' }
        }
    } finally {
        loading.value = false
    }
}

const handleCancel = () => {
    emit('cancel')
}

const resetForm = () => {
    existingRatingId.value = null
    syncStaticFormFields()
    resetRatingFields()
    form.claim_id = props.claimId
    form.client_id = getClientId()
    form.surveyor_id = props.surveyorId
    const fallbackWorkshopId = workshopOptions.value.find(option => String(option.value) === String(props.workshopId))?.value
        || workshopOptions.value[0]?.value
        || props.workshopId
        || ''
    selectedWorkshopId.value = String(fallbackWorkshopId)
    applyWorkshopSelection(selectedWorkshopId.value, { preferExisting: false })
    errors.value = {}
}

const setSubmitError = (message) => {
    errors.value = { general: message }
}

// Expose methods for parent component
defineExpose({
    resetForm,
    setSubmitError
})
</script>
