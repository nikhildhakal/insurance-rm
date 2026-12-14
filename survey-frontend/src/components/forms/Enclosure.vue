<template>
    <div class="space-y-6">
        <!-- <div v-if="loading" class="flex justify-center py-12">
            <Loader2 class="w-8 h-8 animate-spin text-indigo-600" />
        </div> -->

        <!-- Video Modal -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showVideoModal"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closeVideoModal"
                >
                    <div class="relative w-full max-w-4xl max-h-[90vh] bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                        <!-- Close button -->
                        <button
                            @click="closeVideoModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
                        >
                            <X class="w-5 h-5" />
                        </button>

                        <!-- Video Player -->
                        <div class="flex items-center justify-center p-4 min-h-[400px]">
                            <video
                                v-if="uploadedVideo.url"
                                :src="uploadedVideo.url"
                                controls
                                class="w-full max-h-[70vh] rounded-lg"
                                autoplay
                            />
                        </div>

                        <!-- Video Properties -->
                        <div class="p-4 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Video Properties</h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                                <div>
                                    <p class="text-gray-500 uppercase tracking-wider mb-1">File Name</p>
                                    <p class="text-gray-900 dark:text-gray-100 break-all">{{ uploadedVideo.original_name }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-500 uppercase tracking-wider mb-1">File Size</p>
                                    <p class="text-gray-900 dark:text-gray-100">{{ formatFileSize(uploadedVideo.file_size) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-500 uppercase tracking-wider mb-1">Type</p>
                                    <p class="text-gray-900 dark:text-gray-100">{{ uploadedVideo.file_type }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-500 uppercase tracking-wider mb-1">Uploaded</p>
                                    <p class="text-gray-900 dark:text-gray-100">{{ formatDate(uploadedVideo.uploaded_at) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Form Card -->
        <div class="w-full">
            <form @submit.prevent="saveDetails">
                <div class="p-4 md:p-5 space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-8 gap-y-0">

                        <!-- LEFT COLUMN - General Fields -->
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <RadioRow
                                v-for="field in leftFields"
                                :key="field.key"
                                :label="field.label"
                                v-model="form[field.key]"
                            />

                            <!-- Remarks -->
                            <div class="py-5">
                                <AppInput
                                    v-model="form.remarks"
                                    label="Remarks"
                                    type="textarea"
                                    :rows="4"
                                    placeholder="Enter any remarks here..."
                                />
                            </div>
                        </div>

                        <!-- MIDDLE COLUMN - OD Fields -->
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <RadioRow
                                v-for="field in odFields"
                                :key="field.key"
                                :label="field.label"
                                v-model="form[field.key]"
                            />

                            <!-- Upload Incident Video -->
                            <div class="py-5">
                                <AppInput
                                    ref="videoInput"
                                    label="Upload Incident Video"
                                    type="file"
                                    hint="MP4, MOV, AVI, WMV, WebM, MKV (max 500MB)"
                                    @change="handleVideoUpload"
                                    accept="video/*,.mp4,.mov,.avi,.wmv,.webm,.mkv,.3gp,.m4v,.mpeg,.mpg,.flv"
                                />
                                <!-- Show selected file ready to upload -->
                                <div v-if="videoFile" class="mt-2 p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg border border-indigo-200 dark:border-indigo-800">
                                    <p class="text-xs text-gray-700 dark:text-gray-300">
                                        <span class="font-semibold">Ready to upload:</span> {{ videoFile.name }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        {{ formatFileSize(videoFile.size) }} • Click "Update" to upload
                                    </p>
                                </div>
                                <!-- Show hint when video already exists -->
                                <div v-else-if="uploadedVideo.url" class="mt-2 p-2 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                    <p class="text-xs text-green-700 dark:text-green-300">
                                        Video already uploaded. Select a new file to replace it.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT COLUMN - TP Fields -->
                        <div v-if="canAccessTP" class="divide-y divide-gray-200 dark:divide-gray-700">
                            <RadioRow
                                v-for="field in tpFields"
                                :key="field.key"
                                :label="field.label"
                                v-model="form[field.key]"
                            />

                            <!-- Number of Pictures -->
                            <div class="py-5 flex items-center justify-between">
                                <span class="text-sm font-bold text-gray-800 dark:text-gray-200">Number of Pictures:</span>
                                <input
                                    v-model="form.number_of_pictures"
                                    type="number"
                                    class="w-20 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                />
                            </div>
                        </div>

                        <!-- Number of Pictures for OD only (when no TP access) -->
                        <div v-else class="divide-y divide-gray-200 dark:divide-gray-700">
                            <div class="py-5 flex items-center justify-between">
                                <span class="text-sm font-bold text-gray-800 dark:text-gray-200">Number of Pictures:</span>
                                <input
                                    v-model="form.number_of_pictures"
                                    type="number"
                                    class="w-20 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-4 md:px-5 py-3 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-3">
                    <AppButton
                        type="button"
                        variant="danger"
                        :disabled="saving"
                        custom-class="px-8"
                        @click="deleteDetails"
                    >
                        Delete
                    </AppButton>
                    <AppButton
                        type="submit"
                        variant="primary"
                        :loading="saving"
                        custom-class="px-8"
                    >
                        Update
                    </AppButton>
                </div>
            </form>
        </div>

        <!-- Uploaded Video Card (below form, like UploadDocument.vue layout) -->
        <div
            v-if="uploadedVideo.url"
            class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm"
        >
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Uploaded Incident Video</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Previously uploaded video file.
                </p>
            </div>

            <div class="p-4 md:p-5">
                <div class="flex flex-wrap gap-3">
                    <div class="relative group">
                        <div
                            @click="openVideoModal"
                            class="w-48 h-32 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center relative"
                        >
                            <video
                                :src="uploadedVideo.url"
                                class="w-full h-full object-cover"
                                preload="metadata"
                                muted
                            />
                            <div class="absolute inset-0 flex items-center justify-center bg-black/30 group-hover:bg-black/40 transition-all">
                                <div class="w-12 h-12 rounded-full bg-white/90 flex items-center justify-center">
                                    <Play class="w-6 h-6 text-indigo-600 ml-0.5" />
                                </div>
                            </div>
                        </div>

                        <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                            <p class="font-medium truncate w-48">{{ uploadedVideo.original_name }}</p>
                            <p class="text-gray-400">{{ formatFileSize(uploadedVideo.file_size) }}</p>
                            <p class="text-gray-400">{{ uploadedVideo.file_type }}</p>
                        </div>

                        <button
                            @click.stop="deleteVideo"
                            class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-200 hover:bg-red-600 shadow-md z-10"
                            title="Delete video"
                        >
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, reactive, onMounted, defineComponent, h, computed } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppButton from '../ui/AppButton.vue'
import { Play, X } from 'lucide-vue-next'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

// Inline RadioRow component
const RadioRow = defineComponent({
    props: {
        label: String,
        modelValue: String,
    },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const uid = Math.random().toString(36).slice(2)
        return () =>
            h('div', { class: 'flex items-center justify-between py-4' }, [
                h('span', { class: 'text-sm font-bold text-gray-800 dark:text-gray-200' }, props.label),
                h('div', { class: 'flex items-center gap-6' }, [
                    h('label', { class: 'flex items-center gap-1.5 cursor-pointer text-sm text-gray-700 dark:text-gray-300' }, [
                        h('input', {
                            type: 'radio',
                            name: uid,
                            value: 'yes',
                            checked: props.modelValue === 'yes',
                            onChange: () => emit('update:modelValue', 'yes'),
                            class: 'accent-indigo-600 w-4 h-4 cursor-pointer',
                        }),
                        'Yes',
                    ]),
                    h('label', { class: 'flex items-center gap-1.5 cursor-pointer text-sm text-gray-700 dark:text-gray-300' }, [
                        h('input', {
                            type: 'radio',
                            name: uid,
                            value: 'no',
                            checked: props.modelValue === 'no',
                            onChange: () => emit('update:modelValue', 'no'),
                            class: 'accent-indigo-600 w-4 h-4 cursor-pointer',
                        }),
                        'No',
                    ]),
                ]),
            ])
    },
})

const leftFields = [
    { key: 'final_survey_report',            label: 'Final Survey Report:' },
    { key: 'concerned_submitted_documents',  label: 'Concerned submitted documents:' },
    { key: 'photographs',                    label: 'Photographs:' },
    { key: 'professional_fee_expenses_bill', label: 'Professional Fee and Expenses Bill:' },
    { key: 'performance_service_fee_bill',   label: 'Performance Service Fee Bill:' },
    { key: 'police_report',                  label: 'Police Report:' },
]

const odFields = [
    { key: 'estimates_of_repair_od', label: 'Estimates of Repair OD :' },
    { key: 'final_bill_of_repair_od', label: 'Final Bill of Repair OD :' },
    { key: 'copy_of_bill_book_od',   label: 'Copy of Bill Book OD :' },
    { key: 'copy_of_license_od',     label: 'Copy of License OD :' },
    { key: 'claim_form',             label: 'Claim Form:' },
    { key: 'drivers_letter',         label: 'Drivers Letter:' },
]

const tpFields = [
    { key: 'estimates_of_repair_tp', label: 'Estimates of Repair TP:' },
    { key: 'final_bill_of_repair_tp', label: 'Final Bill of Repair TP:' },
    { key: 'copy_of_bill_book_tp',   label: 'Copy of Bill Book TP:' },
    { key: 'copy_of_license_tp',     label: 'Copy of License TP:' },
]

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    },
    damageType: {
        type: String,
        default: 'OD'
    }
})
const emit = defineEmits(['saved'])

const canAccessTP = computed(() => {
    return props.damageType === 'TP' || props.damageType === 'OD & TP' || props.damageType === 'OT'
})

const loading = ref(false)
const saving = ref(false)
const videoFile = ref(null)
const showVideoModal = ref(false)
const videoInput = ref(null)

// Uploaded video metadata (same format as UploadDocument.vue)
const uploadedVideo = reactive({
    url: null,
    original_name: null,
    file_type: null,
    file_size: null,
    uploaded_at: null,
})

const form = reactive({
    final_survey_report: '',
    concerned_submitted_documents: '',
    photographs: '',
    professional_fee_expenses_bill: '',
    performance_service_fee_bill: '',
    police_report: '',
    estimates_of_repair_od: '',
    final_bill_of_repair_od: '',
    copy_of_bill_book_od: '',
    copy_of_license_od: '',
    estimates_of_repair_tp: '',
    final_bill_of_repair_tp: '',
    copy_of_bill_book_tp: '',
    copy_of_license_tp: '',
    claim_form: '',
    drivers_letter: '',
    number_of_pictures: '',
    remarks: '',
})

const handleVideoUpload = (payload) => {
    // AppInput emits the raw DOM change event, but make this resilient in case
    // a File/FileList/array is emitted in the future.
    let file

    if (payload instanceof File) {
        file = payload
    } else if (payload instanceof FileList) {
        file = payload?.[0] || null
    } else if (Array.isArray(payload)) {
        file = payload?.[0] || null
    } else {
        file = payload?.target?.files?.[0] || null
    }

    videoFile.value = file

    if (!file) {
        return
    }

    // Keep frontend consistent with backend validation (max:512000 KB = 500 MB)
    const maxBytes = 500 * 1024 * 1024
    if (file.size > maxBytes) {
        toast.error(`Video is too large (${formatFileSize(file.size)}). Max allowed is 500 MB.`)
        videoFile.value = null
        return
    }
}

const formatFileSize = (bytes) => {
    if (!bytes || bytes === 0) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`
}

const formatDate = (dateString) => {
    if (!dateString) return '—'
    return `${formatAdDate(dateString)} ${new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

const openVideoModal = () => {
    showVideoModal.value = true
    document.body.style.overflow = 'hidden'
}

const closeVideoModal = () => {
    showVideoModal.value = false
    document.body.style.overflow = ''
}

const deleteVideo = async () => {
    if (!confirm('Are you sure you want to delete the incident video?')) return
    saving.value = true
    try {
        // Clear video fields in enclosure
        const payload = new FormData()
        Object.keys(form).forEach(key => payload.append(key, form[key] || ''))
        payload.append('delete_video', '1')

        await api.post(`/api/enclosure/${props.clientId}`, payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        // Clear local video data
        uploadedVideo.url = null
        uploadedVideo.original_name = null
        uploadedVideo.file_type = null
        uploadedVideo.file_size = null
        uploadedVideo.uploaded_at = null
        videoFile.value = null

        toast.success('Video deleted successfully')
        emit('saved')
    } catch {
        toast.error('Failed to delete video')
    } finally {
        saving.value = false
    }
}

const fetchDetails = async () => {
    loading.value = true
    try {
        const [{ data }, { data: performaData }] = await Promise.all([
            api.get(`/api/enclosure/${props.clientId}`),
            api.get(`/api/performa-invoice/${props.clientId}`).catch(() => ({ data: {} }))
        ])
        Object.keys(form).forEach(key => {
            form[key] = data[key] !== undefined ? (data[key] || '') : ''
        })

        // Sync number of pictures from performa invoice if not set in enclosure
        if (!form.number_of_pictures && performaData?.items) {
            const photosRow = performaData.items.find(i => i.particular === 'Photographs')
            if (photosRow && photosRow.qty) {
                form.number_of_pictures = photosRow.qty
            }
        }

        // Populate video metadata
        uploadedVideo.url = data.incident_video_url || null
        uploadedVideo.original_name = data.incident_video_original_name || null
        uploadedVideo.file_type = data.incident_video_file_type || null
        uploadedVideo.file_size = data.incident_video_file_size || null
        uploadedVideo.uploaded_at = data.incident_video_uploaded_at || null
    } catch {
        // silent (UI already has loading state)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true

    try {
        const payload = new FormData()

        // Append all form fields
        Object.keys(form).forEach(key => {
            const value = form[key]
            payload.append(key, value !== null && value !== undefined ? String(value) : '')
        })

        // Send video in SAME format as UploadDocument.vue
        if (videoFile.value) {
            payload.append('files[]', videoFile.value)
            payload.append('categories[]', 'incident_video')
        }

        const { data } = await api.post(`/api/enclosure/${props.clientId}`, payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        if (data?.data) {
            Object.keys(form).forEach(key => {
                if (data.data[key] !== undefined) form[key] = data.data[key] ?? ''
            })

            // Update video metadata after successful upload
            uploadedVideo.url = data.data.incident_video_url || null
            uploadedVideo.original_name = data.data.incident_video_original_name || null
            uploadedVideo.file_type = data.data.incident_video_file_type || null
            uploadedVideo.file_size = data.data.incident_video_file_size || null
            uploadedVideo.uploaded_at = data.data.incident_video_uploaded_at || null

            // Clear the file input
            videoFile.value = null
            if (videoInput.value) {
                const inputEl = videoInput.value.$el.querySelector('input[type="file"]')
                if (inputEl) inputEl.value = ''
            }
        }
        
        // Sync to performa invoice if needed
        if (form.number_of_pictures !== undefined && form.number_of_pictures !== null) {
            api.get(`/api/performa-invoice/${props.clientId}`).then(async ({ data: performaData }) => {
                if (performaData && performaData.items) {
                    const photosRow = performaData.items.find(i => i.particular === 'Photographs')
                    if (photosRow && Number(photosRow.qty) !== Number(form.number_of_pictures)) {
                        photosRow.qty = form.number_of_pictures !== '' ? form.number_of_pictures : ''
                        photosRow.amount = ((parseFloat(photosRow.qty) || 0) * (parseFloat(photosRow.rate) || 0)).toFixed(2)
                        
                        // Recalculate totals
                        const sectionA = performaData.items.filter(r => ['Professional Fee (Outstation)', 'Professional Fee (Location)', 'With Outstation (50%)'].includes(r.particular))
                        const sectionB = performaData.items.filter(r => !['Professional Fee (Outstation)', 'Professional Fee (Location)', 'With Outstation (50%)'].includes(r.particular))
                        const subTotalA = sectionA.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0)
                        const subTotalB = sectionB.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0)
                        const subtotal = subTotalA + subTotalB
                        const vat_amount = performaData.registration_type === 'vat' ? subtotal * 0.13 : 0
                        const total = subtotal + vat_amount
                        
                        await api.post(`/api/performa-invoice/${props.clientId}`, {
                            ...performaData,
                            subtotal,
                            vat_amount,
                            total
                        })
                    }
                }
            }).catch(() => {})
        }

        toast.success('Enclosure details updated successfully')
        emit('saved')
    } catch (error) {
        toast.error(error.response?.data?.message || error.message || 'Failed to save enclosure details')
    } finally {
        saving.value = false
    }
}

const deleteDetails = async () => {
    const ok = confirm('Delete enclosure details?')
    if (!ok) return

    saving.value = true
    try {
        await api.delete(`/api/enclosure/${props.clientId}`)
        Object.keys(form).forEach(key => (form[key] = ''))
        videoFile.value = null

        // Clear video data
        uploadedVideo.url = null
        uploadedVideo.original_name = null
        uploadedVideo.file_type = null
        uploadedVideo.file_size = null
        uploadedVideo.uploaded_at = null

        toast.success('Enclosure details deleted successfully')
        emit('saved')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to delete enclosure details')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    fetchDetails()
})
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
