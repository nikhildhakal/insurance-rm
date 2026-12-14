<template>
    <AppLayout>
        <div class="space-y-4">

            <AppCard title="Edit Profile" subtitle="Update your personal information" :buttons="true">
                <template #buttons>
                    <AppButton variant="secondary" @click="resetForm">Cancel</AppButton>
                    <AppButton variant="success" :loading="saving" @click="saveProfile">Save Changes</AppButton>
                </template>
                <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                    <div class="relative">
                        <img :src="avatarPreview || profileImage"
                            class="w-20 h-20 rounded-full object-cover ring-2 ring-indigo-500/30" />
                        <label
                            class="absolute bottom-0 right-0 w-7 h-7 bg-indigo-600 rounded-full flex items-center justify-center cursor-pointer hover:bg-indigo-700 transition-colors">
                            <Camera class="w-3.5 h-3.5 text-white" />
                            <input type="file" accept="image/*" class="hidden" @change="handleAvatarChange" />
                        </label>
                    </div>
                    <div>
                        <p class="font-semibold text-base">{{ form.name || auth.user?.name }}</p>
                        <p class="text-sm text-gray-500">{{ auth.user?.email }}</p>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-medium"
                            :class="roleBadgeClass">{{ displayRole }}</span>
                    </div>
                </div>
            </AppCard>

            <!-- Form -->
            <AppCard title="Personal Info" class="space-y-5">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Full Name</label>
                        <input v-model="form.name" type="text" placeholder="Your name"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Email</label>
                        <input v-model="form.email" type="email" placeholder="you@example.com"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Phone Number</label>
                        <input v-model="form.phone" type="tel" placeholder="+977 98XXXXXXXX"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Company Name</label>
                        <input v-model="form.company_name" type="text" placeholder="Company"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>

                    <div v-if="canEditApprovalLimit" class="space-y-1.5">
                        <label class="text-sm font-medium">Approval Limit</label>
                        <input v-model="form.approval_limit" type="number" placeholder="Approval limit"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>
                </div>

                <div class="mt-5 border-t border-gray-200 dark:border-gray-800 pt-5">
                    <h2
                        class="font-semibold text-sm text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">
                        Attachments</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <AppInput type="file" label="Digital Signature" accept="image/*"
                                hint="Upload a signature image used in generated documents."
                                @change="handleDocumentChange('digital_signature', $event)" />
                            <div
                                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/60 p-3">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Preview</p>
                                <img v-if="signaturePreviewUrl" :src="signaturePreviewUrl"
                                    class="h-32 w-full rounded-xl object-contain bg-white dark:bg-gray-950" />
                                <div v-else
                                    class="flex h-32 items-center justify-center rounded-xl bg-white dark:bg-gray-950 text-xs text-gray-400">
                                    No digital signature uploaded
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <AppInput type="file" label="Digital Stamp" accept="image/*"
                                hint="Upload a stamp image used in generated documents."
                                @change="handleDocumentChange('digital_stamp', $event)" />
                            <div
                                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/60 p-3">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Preview</p>
                                <img v-if="stampPreviewUrl" :src="stampPreviewUrl"
                                    class="h-32 w-full rounded-xl object-contain bg-white dark:bg-gray-950" />
                                <div v-else
                                    class="flex h-32 items-center justify-center rounded-xl bg-white dark:bg-gray-950 text-xs text-gray-400">
                                    No digital stamp uploaded
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Surveyor-specific fields -->
                <template v-if="hasRole(auth.user, 'surveyor')">
                    <div class="border-t border-gray-200 dark:border-gray-800 pt-5">
                        <h2
                            class="font-semibold text-sm text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">
                            Surveyor Details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Surveyor Type</label>
                                <select v-model="form.surveyor_type"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option value="individual">Individual</option>
                                    <option value="firm">Firm</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Registration Type</label>
                                <select v-model="form.registration_type"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                    <option value="vat">VAT</option>
                                    <option value="pan">PAN</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Surveyor Station</label>
                                <input v-model="form.surveyor_station" type="text"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">License No.</label>
                                <input v-model="form.license" type="text"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">VAT No.</label>
                                <input v-model="form.vat" type="text"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Expertise</label>
                                <input v-model="form.expertise" type="text"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Class</label>
                                <input v-model="form.class" type="text"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                        </div>
                    </div>
                </template>
            </AppCard>

            <!-- Change Password -->
            <AppCard title="Change Password">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="text-sm font-medium">Current Password</label>
                        <div class="relative">
                            <input v-model="form.current_password" :type="showPwd.current ? 'text' : 'password'"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition pr-10" />
                            <button type="button" @click="showPwd.current = !showPwd.current"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <Eye v-if="!showPwd.current" class="w-4 h-4" />
                                <EyeOff v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">New Password</label>
                        <div class="relative">
                            <input v-model="form.password" :type="showPwd.new ? 'text' : 'password'"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition pr-10" />
                            <button type="button" @click="showPwd.new = !showPwd.new"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <Eye v-if="!showPwd.new" class="w-4 h-4" />
                                <EyeOff v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Confirm New Password</label>
                        <input v-model="form.password_confirmation" type="password"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>
                </div>
            </AppCard>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { hasRole } from '@/lib/permissions'
import { Camera, Eye, EyeOff } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'

const auth = useAuthStore()
const canEditApprovalLimit = computed(() => hasRole(auth.user, 'super_admin'))

import { defaultAvatar as fallbackAvatar } from '@/utils/defaultAvatar'
const profileImage = computed(() => {
    return auth.user?.profile_photo_url || fallbackAvatar
})
const avatarPreview = ref(null)
const signaturePreview = ref(null)
const stampPreview = ref(null)
const saving = ref(false)
const showPwd = ref({ current: false, new: false })
const backendUrl = (import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000').replace(/\/$/, '')

const form = ref({
    name: '', email: '', phone: '', company_name: '',
    license: '', vat: '', expertise: '', class: '',
    approval_limit: '',
    surveyor_type: 'individual', registration_type: 'vat', surveyor_station: '',
    current_password: '', password: '', password_confirmation: '',
    profile_photo: null,
    digital_signature: null,
    digital_stamp: null,
})

const displayRole = computed(() => {
    const r = auth.user?.role || ''
    return r.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
})

const roleBadgeClass = computed(() => {
    const r = auth.user?.role
    if (r === 'super_admin') return 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300'
    if (r === 'admin') return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
    if (r === 'surveyor') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
})

const resolveFileUrl = (value) => {
    if (!value) return null
    if (/^https?:\/\//i.test(value)) return value
    const cleanPath = value.startsWith('storage/') ? value.slice(8) : value.replace(/^\/+/, '')
    return `${backendUrl}/storage/${cleanPath}`
}

const signaturePreviewUrl = computed(() => signaturePreview.value || resolveFileUrl(auth.user?.digital_signature_url || auth.user?.digital_signature))
const stampPreviewUrl = computed(() => stampPreview.value || resolveFileUrl(auth.user?.digital_stamp_url || auth.user?.digital_stamp))

const clearBlobPreview = (previewRef) => {
    const current = previewRef.value
    if (current && current.startsWith('blob:')) URL.revokeObjectURL(current)
    previewRef.value = null
}

const handleDocumentChange = (field, event) => {
    const file = event.target.files?.[0]
    const previewRef = field === 'digital_signature' ? signaturePreview : stampPreview

    if (!file) {
        clearBlobPreview(previewRef)
        form.value[field] = null
        return
    }

    clearBlobPreview(previewRef)
    form.value[field] = file
    previewRef.value = URL.createObjectURL(file)
}

onMounted(() => {
    const u = auth.user
    if (!u) return
    form.value = {
        ...form.value,
        name: u.name || '', email: u.email || '',
        phone: u.phone || '', company_name: u.company_name || '',
        approval_limit: u.approval_limit ?? '',
        license: u.license || '', vat: u.vat || '',
        expertise: u.expertise || '', class: u.class || '',
        surveyor_type: u.surveyor_type || 'individual',
        registration_type: u.registration_type || 'vat',
        surveyor_station: u.surveyor_station || '',
    }
    clearBlobPreview(signaturePreview)
    clearBlobPreview(stampPreview)
})

const handleAvatarChange = (e) => {
    const file = e.target.files[0]
    if (!file) return
    form.value.profile_photo = file
    avatarPreview.value = URL.createObjectURL(file)
}

const resetForm = () => {
    const u = auth.user
    clearBlobPreview(signaturePreview)
    clearBlobPreview(stampPreview)
    form.value = {
        name: u?.name || '', email: u?.email || '',
        phone: u?.phone || '', company_name: u?.company_name || '',
        license: u?.license || '', vat: u?.vat || '',
        expertise: u?.expertise || '', class: u?.class || '',
        surveyor_type: u?.surveyor_type || 'individual',
        registration_type: u?.registration_type || 'vat',
        surveyor_station: u?.surveyor_station || '',
        current_password: '', password: '', password_confirmation: '', profile_photo: null,
        digital_signature: null, digital_stamp: null,
    }
    avatarPreview.value = null
}

const saveProfile = async () => {
    saving.value = true
    try {
        const data = new FormData()
        Object.entries(form.value).forEach(([k, v]) => {
            if (v !== null && v !== '' && !['profile_photo', 'digital_signature', 'digital_stamp'].includes(k)) data.append(k, v)
        })
        if (form.value.profile_photo) data.append('profile_photo', form.value.profile_photo)
        if (form.value.digital_signature) data.append('digital_signature', form.value.digital_signature)
        if (form.value.digital_stamp) data.append('digital_stamp', form.value.digital_stamp)

        const res = await api.post('/api/profile/update', data, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        auth.mergeUser(res.data.user)
        avatarPreview.value = null
        form.value.profile_photo = null
        toast.success('Profile updated successfully')
        form.value.current_password = ''
        form.value.password = ''
        form.value.password_confirmation = ''
        form.value.digital_signature = null
        form.value.digital_stamp = null
        clearBlobPreview(signaturePreview)
        clearBlobPreview(stampPreview)
    } catch (err) {
        toast.error(err.response?.data?.message || 'Failed to update profile.')
    } finally {
        saving.value = false
    }
}

onBeforeUnmount(() => {
    clearBlobPreview(signaturePreview)
    clearBlobPreview(stampPreview)
})
</script>
