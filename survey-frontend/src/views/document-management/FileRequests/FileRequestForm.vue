<template>
    <AppLayout>
        <div class="p-4 md:p-6 max-w-2xl mx-auto space-y-6">

            <!-- Header -->
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-3">
                    <router-link
                        to="/docs/file-requests"
                        class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                        File Requests
                    </router-link>
                    <ChevronRight class="w-4 h-4" />
                    <span class="text-gray-900 dark:text-gray-100">
                        {{ isEdit ? 'Edit Request' : 'New Request' }}
                    </span>
                </div>
                <h1 class="text-xl font-bold">
                    {{ isEdit ? 'Edit File Request' : 'Create File Request' }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ isEdit
                        ? 'Update the details of this file request.'
                        : 'Set up a link to collect files from others.' }}
                </p>
            </div>

            <!-- Loading -->
            <div v-if="loading" class="flex items-center justify-center py-16">
                <Loader2 class="w-6 h-6 animate-spin text-gray-400" />
            </div>

            <template v-else>
                <!-- Basic Info -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-6 space-y-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-3">
                        Basic Information
                    </h2>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Subject <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.subject"
                            type="text"
                            placeholder="e.g. Q3 Financial Reports"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        <p v-if="errors.subject" class="text-xs text-red-500">{{ errors.subject }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="What files are you requesting and why?"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Recipient Email
                        </label>
                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="recipient@example.com"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        <p class="text-xs text-gray-400">Optional — for your reference only.</p>
                        <p v-if="errors.email" class="text-xs text-red-500">{{ errors.email }}</p>
                    </div>

                    <!-- Password protection -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    v-model="hasPassword"
                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50"
                                    @change="!hasPassword && (form.password = '')" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">Password protect this link</span>
                            </label>
                        </div>
                        <div v-if="hasPassword" class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Enter a password for this link"
                                    class="w-full px-3 py-2.5 pr-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                                    <Eye v-if="!showPassword" class="w-4 h-4" />
                                    <EyeOff v-else class="w-4 h-4" />
                                </button>
                            </div>
                            <p class="text-xs text-gray-400">
                                {{ isEdit ? 'Leave blank to keep the existing password.' : 'Uploaders must enter this to access the form.' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="form.is_active"
                                class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">Active</span>
                        </label>
                        <span class="text-xs text-gray-400">Inactive requests won't accept uploads.</span>
                    </div>
                </div>

                <!-- Upload Constraints -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-6 space-y-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-3">
                        Upload Constraints
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Max file size -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Max File Size <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model.number="fileSizeValue"
                                    type="number"
                                    min="1"
                                    placeholder="10"
                                    class="flex-1 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                <select
                                    v-model="fileSizeUnit"
                                    class="px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option value="kb">KB</option>
                                    <option value="mb">MB</option>
                                </select>
                            </div>
                            <p class="text-xs text-gray-400">
                                Stored as {{ form.max_file_size_kb }} KB
                            </p>
                            <p v-if="errors.max_file_size_kb" class="text-xs text-red-500">{{ errors.max_file_size_kb }}</p>
                        </div>

                        <!-- Max documents -->
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Max Documents <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model.number="form.max_documents"
                                type="number"
                                min="1"
                                max="100"
                                placeholder="5"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            <p class="text-xs text-gray-400">Total files the uploader can submit.</p>
                            <p v-if="errors.max_documents" class="text-xs text-red-500">{{ errors.max_documents }}</p>
                        </div>
                    </div>

                    <!-- Allowed extensions -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Allowed File Types <span class="text-red-500">*</span>
                        </label>

                        <!-- Preset groups -->
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="group in extensionPresets"
                                :key="group.label"
                                type="button"
                                @click="applyPreset(group)"
                                class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors"
                                :class="isPresetActive(group)
                                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400'
                                    : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-indigo-300 dark:hover:border-indigo-700'">
                                {{ group.label }}
                            </button>
                        </div>

                        <!-- Individual checkboxes -->
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                            <label
                                v-for="ext in allExtensions"
                                :key="ext"
                                class="flex items-center gap-1.5 cursor-pointer group">
                                <input
                                    type="checkbox"
                                    :value="ext"
                                    v-model="form.allowed_extensions"
                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50" />
                                <span class="text-xs font-mono text-gray-600 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-gray-200 uppercase">
                                    {{ ext }}
                                </span>
                            </label>
                        </div>

                        <!-- Custom extension input -->
                        <div class="flex items-center gap-2">
                            <input
                                v-model="customExt"
                                type="text"
                                placeholder="Add custom (e.g. dwg)"
                                @keydown.enter.prevent="addCustomExtension"
                                class="flex-1 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition font-mono" />
                            <AppButton variant="secondary" @click="addCustomExtension">
                                <Plus class="w-4 h-4" /> Add
                            </AppButton>
                        </div>

                        <!-- Selected chips -->
                        <div v-if="form.allowed_extensions.length" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="ext in form.allowed_extensions"
                                :key="ext"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 text-xs font-medium font-mono">
                                .{{ ext }}
                                <button
                                    type="button"
                                    @click="removeExtension(ext)"
                                    class="hover:text-indigo-800 dark:hover:text-indigo-200 ml-0.5">
                                    <X class="w-3 h-3" />
                                </button>
                            </span>
                        </div>
                        <p v-if="errors.allowed_extensions" class="text-xs text-red-500">{{ errors.allowed_extensions }}</p>
                    </div>
                </div>

                <!-- Expiry -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-6 space-y-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-3">
                        Link Expiration
                    </h2>

                    <div class="flex items-center gap-3 mb-3">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="hasExpiry"
                                class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500/50"
                                @change="!hasExpiry && (form.expires_at = null)" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">Set an expiry date</span>
                        </label>
                    </div>

                    <div v-if="hasExpiry" class="space-y-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Expires At <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.expires_at"
                            type="datetime-local"
                            :min="minExpiryDate"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />

                        <!-- Quick presets -->
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button
                                v-for="preset in expiryPresets"
                                :key="preset.label"
                                type="button"
                                @click="applyExpiryPreset(preset.days)"
                                class="px-3 py-1 rounded-lg border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-400 hover:border-indigo-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                {{ preset.label }}
                            </button>
                        </div>
                        <p v-if="errors.expires_at" class="text-xs text-red-500">{{ errors.expires_at }}</p>
                    </div>

                    <p v-else class="text-sm text-gray-400 italic">
                        This link will never expire.
                    </p>
                </div>

                <p v-if="generalError" class="text-sm text-red-500">{{ generalError }}</p>

                <!-- Footer -->
                <div class="flex items-center justify-between">
                    <router-link to="/docs/file-requests">
                        <AppButton variant="secondary">Cancel</AppButton>
                    </router-link>
                    <AppButton variant="primary" :loading="saving" @click="save">
                        <CheckCircle class="w-4 h-4" />
                        {{ isEdit ? 'Save Changes' : 'Create Request' }}
                    </AppButton>
                </div>
            </template>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useTabsStore } from '@/stores/tabs'
import { ChevronRight, Loader2, Plus, X, CheckCircle, Eye, EyeOff } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const router = useRouter()
const route  = useRoute()
const tabsStore = useTabsStore()
const isEdit = !!route.params.id

// ---------------------------------------------------------------------------
// Form state
// ---------------------------------------------------------------------------
const loading     = ref(false)
const saving      = ref(false)
const generalError = ref('')
const errors      = ref({})
const hasExpiry   = ref(false)
const customExt   = ref('')
const fileSizeValue = ref(10)
const fileSizeUnit  = ref('mb')
const hasPassword  = ref(false)
const showPassword = ref(false)

const form = ref({
    subject:            '',
    description:        '',
    email:              '',
    max_file_size_kb:   10240, // 10 MB default
    max_documents:      5,
    allowed_extensions: ['pdf', 'docx'],
    expires_at:         null,
    is_active:          true,
    password:           '',
})

// ---------------------------------------------------------------------------
// File size — keep max_file_size_kb in sync with value + unit
// ---------------------------------------------------------------------------
watch([fileSizeValue, fileSizeUnit], () => {
    const v = Number(fileSizeValue.value) || 0
    form.value.max_file_size_kb = fileSizeUnit.value === 'mb'
        ? v * 1024
        : v
})

// ---------------------------------------------------------------------------
// Extension presets
// ---------------------------------------------------------------------------
const allExtensions = [
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',
    'zip', 'rar', '7z',
    'txt', 'csv', 'json', 'xml',
    'mp4', 'mov', 'mp3',
]

const extensionPresets = [
    { label: 'Documents',  exts: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'] },
    { label: 'Images',     exts: ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'] },
    { label: 'Archives',   exts: ['zip', 'rar', '7z'] },
    { label: 'All',        exts: allExtensions },
]

const isPresetActive = (group) =>
    group.exts.every(e => form.value.allowed_extensions.includes(e))

const applyPreset = (group) => {
    if (isPresetActive(group)) {
        // Deselect all from this group
        form.value.allowed_extensions = form.value.allowed_extensions
            .filter(e => !group.exts.includes(e))
    } else {
        // Add missing exts from group
        const merged = [...new Set([...form.value.allowed_extensions, ...group.exts])]
        form.value.allowed_extensions = merged
    }
}

const addCustomExtension = () => {
    const ext = customExt.value.trim().toLowerCase().replace(/^\./, '')
    if (!ext) return
    if (!form.value.allowed_extensions.includes(ext)) {
        form.value.allowed_extensions.push(ext)
    }
    customExt.value = ''
}

const removeExtension = (ext) => {
    form.value.allowed_extensions = form.value.allowed_extensions.filter(e => e !== ext)
}

// ---------------------------------------------------------------------------
// Expiry presets
// ---------------------------------------------------------------------------
const expiryPresets = [
    { label: '1 day',    days: 1  },
    { label: '3 days',   days: 3  },
    { label: '7 days',   days: 7  },
    { label: '14 days',  days: 14 },
    { label: '30 days',  days: 30 },
]

const minExpiryDate = computed(() => {
    const now = new Date()
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset())
    return now.toISOString().slice(0, 16)
})

const applyExpiryPreset = (days) => {
    const d = new Date()
    d.setDate(d.getDate() + days)
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset())
    form.value.expires_at = d.toISOString().slice(0, 16)
}

// ---------------------------------------------------------------------------
// Load existing for edit
// ---------------------------------------------------------------------------
onMounted(async () => {
    if (!isEdit) return
    loading.value = true
    try {
        const { data } = await api.get(`/api/document-management/file-requests/${route.params.id}`)
        form.value = {
            subject:            data.subject,
            description:        data.description ?? '',
            email:              data.email ?? '',
            max_file_size_kb:   data.max_file_size_kb,
            max_documents:      data.max_documents,
            allowed_extensions: data.allowed_extensions ?? [],
            expires_at:         data.expires_at
                ? new Date(data.expires_at).toISOString().slice(0, 16)
                : null,
            is_active: data.is_active,
        }

        hasExpiry.value = !!data.expires_at
        hasPassword.value = data.is_password_protected

        // Reverse-compute file size display
        if (data.max_file_size_kb >= 1024 && data.max_file_size_kb % 1024 === 0) {
            fileSizeValue.value = data.max_file_size_kb / 1024
            fileSizeUnit.value  = 'mb'
        } else {
            fileSizeValue.value = data.max_file_size_kb
            fileSizeUnit.value  = 'kb'
        }
    } catch {
        toast.error('Failed to load file request')
        router.push('/docs/file-requests')
    } finally {
        loading.value = false
    }
})

// ---------------------------------------------------------------------------
// Save
// ---------------------------------------------------------------------------
const save = async () => {
    errors.value      = {}
    generalError.value = ''

    if (!form.value.subject.trim()) {
        errors.value.subject = 'Subject is required.'
        return
    }
    if (!form.value.max_file_size_kb || form.value.max_file_size_kb < 1) {
        errors.value.max_file_size_kb = 'Please enter a valid file size.'
        return
    }
    if (!form.value.max_documents || form.value.max_documents < 1) {
        errors.value.max_documents = 'Please enter a valid document limit.'
        return
    }
    if (!form.value.allowed_extensions.length) {
        errors.value.allowed_extensions = 'Select at least one file type.'
        return
    }
    if (hasExpiry.value && !form.value.expires_at) {
        errors.value.expires_at = 'Please set an expiry date.'
        return
    }

    saving.value = true
    try {
        const payload = {
            ...form.value,
            expires_at: hasExpiry.value ? form.value.expires_at : null,
            password: hasPassword.value ? form.value.password : '',
        }

        if (isEdit) {
            await api.put(`/api/document-management/file-requests/${route.params.id}`, payload)
            toast.success('File request updated')
        } else {
            await api.post('/api/document-management/file-requests', payload)
            toast.success('File request created')
        }

        await router.push('/docs/file-requests')
        // Close the create tab so it opens blank next time.
        if (!isEdit) tabsStore.closeTab('/docs/file-requests/create')
    } catch (error) {
        if (error.response?.data?.errors) {
            errors.value = Object.fromEntries(
                Object.entries(error.response.data.errors).map(([k, v]) => [k, v[0]])
            )
        }
        generalError.value = error.response?.data?.message || 'Failed to save file request'
        toast.error(generalError.value)
    } finally {
        saving.value = false
    }
}
</script>