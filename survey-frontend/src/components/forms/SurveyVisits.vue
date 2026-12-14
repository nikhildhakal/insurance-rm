<template>
    <div class="space-y-8">
        <!-- OD Section -->
        <div v-if="showOD" class="space-y-4">
            <AppCard title="For OD">
                <AppTable 
                    :columns="columns" 
                    :rows="odVisits" 
                    :show-search="false" 
                    :show-page-size="false"
                >
                    <template #time="{ row }">
                        {{ formatTime(row.from_time) }} to {{ formatTime(row.to_time) }}
                    </template>
                    <template #date_of_survey="{ value }">
                        {{ formatDate(value) }}
                    </template>
                    <template #actions="{ row }">
                        <div class="flex items-center justify-center gap-2">
                            <AppButton 
                                @click="editVisit(row)"
                                variant="primary"
                                size="xs"
                            >
                                <Edit class="w-3 h-3 mr-1" /> Edit
                            </AppButton>
                            <AppButton 
                                @click="confirmDelete(row.id)"
                                variant="danger"
                                size="xs"
                            >
                                <Trash2 class="w-3 h-3 mr-1" /> Delete
                            </AppButton>
                        </div>
                    </template>
                </AppTable>
            </AppCard>

            <!-- OD Edit/Add Form -->
            <AppCard v-if="odForm.active" class="bg-gray-50 dark:bg-gray-800/50 border-gray-200" title="Edit Survey Description (OD)">

                <form @submit.prevent="handleSubmit('OD')" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <AppInput v-model="odForm.place_of_survey" label="Place of survey" placeholder="Enter place" required />
                        <AppInput v-model="odForm.date_of_survey" label="Date of survey" type="date" required />
                        <AppInput v-model="odForm.from_time" label="From (time)" type="time" required />
                        <AppInput v-model="odForm.to_time" label="To" type="time" required />
                    </div>
                    
                    <div class="grid grid-cols-1 gap-4">
                        <AppInput v-model="odForm.remarks" label="Remarks" placeholder="Enter remarks" />
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" @click="resetForm('OD')" class="px-4 py-2 bg-emerald-500 text-white rounded-lg text-sm font-bold hover:bg-emerald-600 transition-colors">
                            {{ odForm.editingId ? 'Cancel Edit' : 'Add more visit' }}
                        </button>
                        
                        <AppButton
                            type="submit"
                            variant="primary"
                            :loading="saving"
                            custom-class="px-8"
                        >
                            {{ odForm.editingId ? 'Update' : 'Submit' }}
                        </AppButton>
                    </div>
                </form>
            </AppCard>
            <div v-else class="flex justify-start">
                <button @click="odForm.active = true" class="px-4 py-2 bg-emerald-500 text-white rounded-lg text-sm font-bold hover:bg-emerald-600 transition-colors">
                    Add more visit
                </button>
            </div>
        </div>

        <!-- TP Section -->
        <div v-if="canAccessTP" class="space-y-4">
            <AppCard title="For TP">
                <AppTable 
                    :columns="columns" 
                    :rows="tpVisits" 
                    :show-search="false" 
                    :show-page-size="false"
                >
                    <template #time="{ row }">
                        {{ formatTime(row.from_time) }} to {{ formatTime(row.to_time) }}
                    </template>
                    <template #date_of_survey="{ value }">
                        {{ formatDate(value) }}
                    </template>
                    <template #actions="{ row }">
                        <div class="flex items-center justify-center gap-2">
                            <AppButton 
                                @click="editVisit(row)"
                                variant="primary"
                                size="xs"
                            >
                                <Edit class="w-3 h-3 mr-1" /> Edit
                            </AppButton>
                            <AppButton 
                                @click="confirmDelete(row.id)"
                                variant="danger"
                                size="xs"
                            >
                                <Trash2 class="w-3 h-3 mr-1" /> Delete
                            </AppButton>
                        </div>
                    </template>
                </AppTable>
            </AppCard>

            <!-- TP Edit/Add Form -->
            <AppCard v-if="tpForm.active" class="bg-gray-50 dark:bg-gray-800/50 border-gray-200" title="Edit Survey Description (TP)">

                <form @submit.prevent="handleSubmit('TP')" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <AppInput v-model="tpForm.place_of_survey" label="Place of survey" placeholder="Enter place" required />
                        <AppInput v-model="tpForm.date_of_survey" label="Date of survey" type="date" required />
                        <AppInput v-model="tpForm.from_time" label="From (time)" type="time" required />
                        <AppInput v-model="tpForm.to_time" label="To" type="time" required />
                    </div>
                    
                    <div class="grid grid-cols-1 gap-4">
                        <AppInput v-model="tpForm.remarks" label="Remarks" placeholder="Enter remarks" />
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" @click="resetForm('TP')" class="px-4 py-2 bg-emerald-500 text-white rounded-lg text-sm font-bold hover:bg-emerald-600 transition-colors">
                            {{ tpForm.editingId ? 'Cancel Edit' : 'Add more visit' }}
                        </button>
                        
                        <AppButton
                            type="submit"
                            variant="primary"
                            :loading="saving"
                            custom-class="px-8"
                        >
                            {{ tpForm.editingId ? 'Update' : 'Submit' }}
                        </AppButton>
                    </div>
                </form>
            </AppCard>
            <div v-else class="flex justify-start">
                <button @click="tpForm.active = true" class="px-4 py-2 bg-emerald-500 text-white rounded-lg text-sm font-bold hover:bg-emerald-600 transition-colors">
                    Add more visit
                </button>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Teleport to="body">
            <div v-if="deleteId" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                <div class="bg-white dark:bg-gray-900 rounded-2xl p-6 max-w-sm w-full space-y-4 shadow-2xl border border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-bold">Confirm Delete</h3>
                    <p class="text-sm text-gray-500">Are you sure you want to delete this survey visit? This action cannot be undone.</p>
                    <div class="flex justify-end gap-3">
                        <AppButton variant="secondary" @click="deleteId = null">Cancel</AppButton>
                        <AppButton variant="danger" :loading="deleting" @click="doDelete">Delete</AppButton>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { Edit, Trash2 } from 'lucide-vue-next'
import AppInput from '../ui/AppInput.vue'
import AppButton from '../ui/AppButton.vue'
import AppCard from '../ui/AppCard.vue'
import AppTable from '../ui/AppTable.vue'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    claimId: {
        type: [String, Number],
        default: null
    },
    clientId: {
        type: [String, Number],
        default: null
    },
    damageType: {
        type: String,
        default: 'OD'
    }
})
const emit = defineEmits(['saved'])

const columns = [
    { key: 'place_of_survey', label: 'Description', sortable: false },
    { key: 'date_of_survey', label: 'Visits', align: 'center', sortable: false },
    { key: 'time', label: 'Time', align: 'center', sortable: false },
    { key: 'remarks', label: 'Remarks', sortable: false },
    { key: 'actions', label: 'Action', align: 'right', sortable: false }
]

const visits = ref([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const deleteId = ref(null)

const canAccessTP = computed(() => {
    return props.damageType === 'TP' || props.damageType === 'OD & TP'
})
const targetId = computed(() => props.claimId ?? props.clientId)

const showOD = computed(() => {
    return props.damageType === 'OD' || props.damageType === 'OD & TP'
})

const odVisits = computed(() => visits.value.filter(v => v.type === 'OD'))
const tpVisits = computed(() => visits.value.filter(v => v.type === 'TP'))

const odForm = reactive({
    active: false,
    editingId: null,
    place_of_survey: '',
    date_of_survey: '',
    from_time: '',
    to_time: '',
    remarks: ''
})

const tpForm = reactive({
    active: false,
    editingId: null,
    place_of_survey: '',
    date_of_survey: '',
    from_time: '',
    to_time: '',
    remarks: ''
})

const resetForm = (type) => {
    const form = type === 'OD' ? odForm : tpForm
    form.active = false
    form.editingId = null
    form.place_of_survey = ''
    form.date_of_survey = ''
    form.from_time = ''
    form.to_time = ''
    form.remarks = ''
}

const fetchVisits = async () => {
    if (!targetId.value) return
    loading.value = true
    try {
        const { data } = await api.get(`/api/survey-visits/${targetId.value}`)
        visits.value = data
    } catch (error) {
        console.error('Error fetching survey visits:', error)
    } finally {
        loading.value = false
    }
}

const handleSubmit = async (type) => {
    saving.value = true
    const form = type === 'OD' ? odForm : tpForm
    try {
        const payload = {
            type,
            place_of_survey: form.place_of_survey,
            date_of_survey: form.date_of_survey,
            from_time: form.from_time,
            to_time: form.to_time,
            remarks: form.remarks
        }
        
        if (form.editingId) {
            payload.id = form.editingId
        }
        
        await api.post(`/api/survey-visits/${targetId.value}`, payload)
        toast.success(form.editingId ? 'Visit updated successfully' : 'Visit added successfully')
        resetForm(type)
        fetchVisits()
        emit('saved')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to save visit')
    } finally {
        saving.value = false
    }
}

const editVisit = (visit) => {
    const form = visit.type === 'OD' ? odForm : tpForm
    form.active = true
    form.editingId = visit.id
    form.place_of_survey = visit.place_of_survey
    form.date_of_survey = visit.date_of_survey.split('T')[0]
    form.from_time = visit.from_time
    form.to_time = visit.to_time
    form.remarks = visit.remarks
}

const confirmDelete = (id) => {
    deleteId.value = id
}

const doDelete = async () => {
    deleting.value = true
    try {
        await api.delete(`/api/survey-visits/${deleteId.value}`)
        toast.success('Visit deleted successfully')
        fetchVisits()
        emit('saved')
    } catch {
        toast.error('Failed to delete visit')
    } finally {
        deleting.value = false
        deleteId.value = null
    }
}

const formatDate = (date) => {
    if (!date) return '—'
    return date.split('T')[0]
}

const formatTime = (time) => {
    if (!time) return '—'
    return time.substring(0, 5) // HH:mm
}

watch(targetId, () => {
    fetchVisits()
}, { immediate: true })
</script>
