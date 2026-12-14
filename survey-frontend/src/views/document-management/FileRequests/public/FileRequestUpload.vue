<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-950 flex flex-col">

        <!-- Top bar -->
        <div class="border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 px-4 py-3 flex items-center gap-3">
            <div class="w-7 h-7 rounded-lg bg-indigo-600 flex items-center justify-center flex-shrink-0">
                <FolderInput class="w-4 h-4 text-white" />
            </div>
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">File Request</span>
        </div>

        <!-- Password gate — shown before upload form when protected -->
        <div v-if="requiresPassword && !isUnlocked"
            class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center flex-shrink-0">
                    <Lock class="w-5 h-5 text-amber-500" />
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Password Required</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Enter the password to access this file request.</p>
                </div>
            </div>
            <div class="space-y-1.5">
                <div class="relative">
                    <input
                        v-model="passwordInput"
                        :type="showPasswordInput ? 'text' : 'password'"
                        placeholder="Enter password"
                        @keydown.enter="submitPassword"
                        class="w-full px-3 py-2.5 pr-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    <button type="button" @click="showPasswordInput = !showPasswordInput"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <Eye v-if="!showPasswordInput" class="w-4 h-4" />
                        <EyeOff v-else class="w-4 h-4" />
                    </button>
                </div>
                <p v-if="passwordError" class="text-xs text-red-500 flex items-center gap-1">
                    <AlertCircle class="w-3.5 h-3.5" /> {{ passwordError }}
                </p>
            </div>
            <button
                type="button"
                :disabled="unlocking || !passwordInput"
                @click="submitPassword"
                class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold transition-colors">
                <Loader2 v-if="unlocking" class="w-4 h-4 animate-spin" />
                <Lock v-else class="w-4 h-4" />
                {{ unlocking ? 'Checking...' : 'Unlock' }}
            </button>
        </div>

        <!-- Main content -->
        <div v-else class="flex-1 flex flex-col items-center justify-start py-10 px-4">
            <div class="w-full max-w-lg space-y-5">

                <!-- Loading -->
                <div v-if="pageLoading" class="flex flex-col items-center justify-center py-20 gap-3 text-gray-400">
                    <Loader2 class="w-7 h-7 animate-spin" />
                    <p class="text-sm">Loading request details...</p>
                </div>

                <!-- Error state -->
                <div v-else-if="pageError"
                    class="rounded-2xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 p-8 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/40 flex items-center justify-center mx-auto">
                        <AlertCircle class="w-6 h-6 text-red-500" />
                    </div>
                    <h2 class="text-base font-semibold text-red-700 dark:text-red-400">Link Unavailable</h2>
                    <p class="text-sm text-red-600 dark:text-red-400">{{ pageError }}</p>
                </div>

                <!-- Success state -->
                <div v-else-if="allDone"
                    class="rounded-2xl border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 p-8 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center mx-auto">
                        <CheckCircle class="w-6 h-6 text-green-500" />
                    </div>
                    <h2 class="text-base font-semibold text-green-700 dark:text-green-400">All Done!</h2>
                    <p class="text-sm text-green-600 dark:text-green-400">
                        Your file{{ uploadedFiles.length > 1 ? 's have' : ' has' }} been submitted successfully.
                        The requester will review {{ uploadedFiles.length > 1 ? 'them' : 'it' }} shortly.
                    </p>
                    <div class="pt-2 space-y-1.5">
                        <div
                            v-for="name in uploadedFiles"
                            :key="name"
                            class="flex items-center gap-2 px-3 py-2 rounded-lg bg-white dark:bg-gray-900 border border-green-100 dark:border-green-800 text-xs text-gray-600 dark:text-gray-400">
                            <FileCheck class="w-3.5 h-3.5 text-green-500 flex-shrink-0" />
                            {{ name }}
                        </div>
                    </div>
                    <button
                        v-if="slotsRemaining > 0"
                        @click="resetForMore"
                        class="mt-2 text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
                        Upload another file ({{ slotsRemaining }} slot{{ slotsRemaining > 1 ? 's' : '' }} left)
                    </button>
                </div>

                <template v-else-if="requestInfo">

                    <!-- Request info card -->
                    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h1 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                                    {{ requestInfo.subject }}
                                </h1>
                                <p v-if="requestInfo.requested_by"
                                    class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    Requested by {{ requestInfo.requested_by }}
                                </p>
                            </div>
                            <!-- Slots remaining pill -->
                            <span :class="[
                                'flex-shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium',
                                slotsRemaining === 0
                                    ? 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400'
                                    : slotsRemaining <= 2
                                        ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400'
                                        : 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400',
                            ]">
                                <Upload class="w-3 h-3" />
                                {{ slotsRemaining }} slot{{ slotsRemaining !== 1 ? 's' : '' }} left
                            </span>
                        </div>

                        <p v-if="requestInfo.description"
                            class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                            {{ requestInfo.description }}
                        </p>

                        <!-- Constraints row -->
                        <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-gray-500 dark:text-gray-400 border-t border-gray-100 dark:border-gray-800">
                            <div class="flex items-center gap-1">
                                <HardDrive class="w-3.5 h-3.5" />
                                Max {{ formatKb(requestInfo.max_file_size_kb) }} per file
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-gray-300 dark:text-gray-700">|</span>
                                <span class="flex items-center gap-1">
                                    <FileType class="w-3.5 h-3.5" />
                                    Accepted:
                                </span>
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="ext in requestInfo.allowed_extensions"
                                        :key="ext"
                                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                        {{ ext }}
                                    </span>
                                </div>
                            </div>
                            <div v-if="requestInfo.expires_at" class="flex items-center gap-1">
                                <span class="text-gray-300 dark:text-gray-700">|</span>
                                <Clock class="w-3.5 h-3.5" />
                                Expires {{ formatDate(requestInfo.expires_at) }}
                            </div>
                        </div>
                    </div>

                    <!-- No slots left -->
                    <div v-if="slotsRemaining === 0"
                        class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-6 text-center space-y-2">
                        <PackageCheck class="w-8 h-8 text-amber-500 mx-auto" />
                        <p class="text-sm font-medium text-amber-700 dark:text-amber-400">
                            Maximum uploads reached
                        </p>
                        <p class="text-xs text-amber-600 dark:text-amber-500">
                            This request has received all the files it needs.
                        </p>
                    </div>

                    <!-- Upload form -->
                    <div v-else class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 space-y-5">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            Upload Your File
                        </h2>

                        <!-- Uploader info -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Your Name
                                </label>
                                <input
                                    v-model="form.uploader_name"
                                    type="text"
                                    placeholder="John Doe"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Your Email
                                </label>
                                <input
                                    v-model="form.uploader_email"
                                    type="email"
                                    placeholder="john@example.com"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                        </div>

                        <!-- File drop zone -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                File <span class="text-red-500">*</span>
                            </label>
                            <label
                                :class="[
                                    'flex flex-col items-center justify-center gap-3 w-full rounded-2xl border-2 border-dashed px-6 py-10 cursor-pointer transition-colors',
                                    isDragging
                                        ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/10'
                                        : form.file
                                            ? 'border-green-300 dark:border-green-700 bg-green-50 dark:bg-green-900/10'
                                            : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                ]"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="handleDrop">

                                <div v-if="form.file" class="text-center space-y-1">
                                    <FileCheck class="w-8 h-8 text-green-500 mx-auto" />
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ form.file.name }}
                                    </p>
                                    <p class="text-xs text-gray-400">
                                        {{ formatBytes(form.file.size) }}
                                    </p>
                                    <button
                                        type="button"
                                        @click.prevent="clearFile"
                                        class="text-xs text-red-400 hover:text-red-600 transition-colors mt-1">
                                        Remove
                                    </button>
                                </div>

                                <div v-else class="text-center space-y-2">
                                    <Upload class="w-8 h-8 text-gray-300 dark:text-gray-600 mx-auto" />
                                    <div>
                                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Drop your file here or <span class="text-indigo-600 dark:text-indigo-400">browse</span>
                                        </p>
                                        <p class="text-xs text-gray-400 mt-1">
                                            {{ allowedExtensionsString }} · Max {{ formatKb(requestInfo.max_file_size_kb) }}
                                        </p>
                                    </div>
                                </div>

                                <input
                                    :key="fileInputKey"
                                    type="file"
                                    class="hidden"
                                    :accept="acceptString"
                                    @change="handleFileChange" />
                            </label>

                            <p v-if="fileError" class="text-xs text-red-500 flex items-center gap-1">
                                <AlertCircle class="w-3.5 h-3.5 flex-shrink-0" />
                                {{ fileError }}
                            </p>
                        </div>

                        <p v-if="uploadError" class="text-sm text-red-500">{{ uploadError }}</p>

                        <button
                            type="button"
                            :disabled="uploading || !form.file"
                            @click="submitUpload"
                            class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold transition-colors">
                            <Loader2 v-if="uploading" class="w-4 h-4 animate-spin" />
                            <Upload v-else class="w-4 h-4" />
                            {{ uploading ? 'Uploading...' : 'Submit File' }}
                        </button>
                    </div>
                </template>

            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-gray-200 dark:border-gray-800 px-4 py-3 text-center">
            <p class="text-xs text-gray-400">
                Secure file submission — your file will only be accessible to the requester.
            </p>
        </div>

    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import {
    FolderInput, Loader2, AlertCircle, CheckCircle, Upload,
    FileCheck, HardDrive, FileType, Clock, PackageCheck, Lock, Eye, EyeOff
} from 'lucide-vue-next'
import api from '@/lib/axios'

const route = useRoute()
const publicId = route.params.publicId

// ---------------------------------------------------------------------------
// Page state
// ---------------------------------------------------------------------------
const pageLoading  = ref(false)
const pageError    = ref('')
const requestInfo  = ref(null)
const slotsRemaining = ref(0)
const requiresPassword  = ref(false)
const isUnlocked        = ref(false)
const passwordInput     = ref('')
const showPasswordInput = ref(false)
const passwordError     = ref('')
const unlocking         = ref(false)

// ---------------------------------------------------------------------------
// Upload form
// ---------------------------------------------------------------------------
const uploading    = ref(false)
const uploadError  = ref('')
const fileError    = ref('')
const isDragging   = ref(false)
const fileInputKey = ref(0)
const allDone      = ref(false)
const uploadedFiles = ref([])

const form = ref({
    uploader_name:  '',
    uploader_email: '',
    file:           null,
})

// ---------------------------------------------------------------------------
// Computed
// ---------------------------------------------------------------------------
const allowedExtensionsString = computed(() => {
    const exts = requestInfo.value?.allowed_extensions ?? []
    return exts.map(e => `.${e.toUpperCase()}`).join(', ')
})

const acceptString = computed(() => {
    const exts = requestInfo.value?.allowed_extensions ?? []
    return exts.map(e => `.${e}`).join(',')
})

// ---------------------------------------------------------------------------
// Load request info (public endpoint)
// ---------------------------------------------------------------------------
const fetchRequest = async () => {
    pageLoading.value = true
    pageError.value   = ''
    try {
        const { data } = await api.get(`/api/file-request/${publicId}`)
        if (data.is_password_protected) {
            requiresPassword.value = true
            // Store minimal info for the header
            requestInfo.value = { subject: data.subject, requested_by: data.requested_by }
        } else {
            requestInfo.value    = data
            slotsRemaining.value = data.slots_remaining ?? 0
        }
    } catch (error) {
        pageError.value = error.response?.data?.message
            || error.response?.data?.errors?.link?.[0]
            || 'This link is invalid or no longer available.'
    } finally {
        pageLoading.value = false
    }
}

// Password submission
const submitPassword = async () => {
    if (!passwordInput.value) return
    passwordError.value = ''
    unlocking.value     = true
    try {
        const { data } = await api.post(`/api/file-request/${publicId}/unlock`, {
            password: passwordInput.value,
        })
        requestInfo.value    = data
        slotsRemaining.value = data.slots_remaining ?? 0
        isUnlocked.value     = true
    } catch (error) {
        passwordError.value = error.response?.data?.errors?.password?.[0]
            || 'Incorrect password.'
    } finally {
        unlocking.value = false
    }
}

// ---------------------------------------------------------------------------
// File handling
// ---------------------------------------------------------------------------
const validateFile = (file) => {
    if (!file) return 'Please select a file.'

    const ext = file.name.split('.').pop()?.toLowerCase()
    const allowed = (requestInfo.value?.allowed_extensions ?? []).map(e => e.toLowerCase())

    if (!allowed.includes(ext)) {
        return `File type .${ext} is not allowed. Accepted: ${allowedExtensionsString.value}`
    }

    const maxBytes = (requestInfo.value?.max_file_size_kb ?? 0) * 1024
    if (maxBytes > 0 && file.size > maxBytes) {
        return `File is too large. Maximum size is ${formatKb(requestInfo.value.max_file_size_kb)}.`
    }

    return null
}

const handleFileChange = (event) => {
    const file = event.target.files?.[0]
    if (!file) return
    fileError.value = validateFile(file) ?? ''
    if (!fileError.value) form.value.file = file
}

const handleDrop = (event) => {
    isDragging.value = false
    const file = event.dataTransfer?.files?.[0]
    if (!file) return
    fileError.value = validateFile(file) ?? ''
    if (!fileError.value) form.value.file = file
}

const clearFile = () => {
    form.value.file  = null
    fileError.value  = ''
    fileInputKey.value += 1
}

// ---------------------------------------------------------------------------
// Submit
// ---------------------------------------------------------------------------
const submitUpload = async () => {
    if (!form.value.file) return

    const validationError = validateFile(form.value.file)
    if (validationError) {
        fileError.value = validationError
        return
    }

    uploadError.value = ''
    uploading.value   = true

    try {
        const payload = new FormData()
        payload.append('file', form.value.file)
        if (form.value.uploader_name.trim())  payload.append('uploader_name',  form.value.uploader_name.trim())
        if (form.value.uploader_email.trim()) payload.append('uploader_email', form.value.uploader_email.trim())
        if (requiresPassword.value) {
            payload.append('password', passwordInput.value)
        }

        const { data } = await api.post(`/api/file-request/${publicId}/upload`, payload)

        uploadedFiles.value.push(form.value.file.name)
        slotsRemaining.value = data.slots_remaining ?? 0
        allDone.value = slotsRemaining.value === 0 || true // show success after each upload
    } catch (error) {
        uploadError.value = error.response?.data?.message
            || error.response?.data?.errors?.file?.[0]
            || 'Upload failed. Please try again.'
    } finally {
        uploading.value = false
    }
}

// ---------------------------------------------------------------------------
// Upload another
// ---------------------------------------------------------------------------
const resetForMore = () => {
    allDone.value     = false
    uploadError.value = ''
    fileError.value   = ''
    form.value        = { uploader_name: form.value.uploader_name, uploader_email: form.value.uploader_email, file: null }
    fileInputKey.value += 1
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
const formatKb = (kb) => {
    if (!kb) return '—'
    if (kb < 1024) return `${kb} KB`
    return `${(kb / 1024).toFixed(0)} MB`
}

const formatBytes = (bytes) => {
    if (!bytes) return '—'
    const units = ['B', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(1024))
    return `${(bytes / Math.pow(1024, i)).toFixed(1)} ${units[i]}`
}

const formatDate = (value) => {
    if (!value) return '—'
    return formatAdDate(value)
}

onMounted(fetchRequest)
</script>