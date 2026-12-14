<template>
    <AppLayout>
        <AppCard title="Site Settings" subtitle="Manage branding, login artwork, and core display settings" :buttons="true">
            <template #buttons>
                <AppButton variant="secondary" :loading="loading" @click="loadSettings">
                    <RefreshCw class="w-4 h-4" /> Refresh
                </AppButton>
                <AppButton variant="primary" :loading="saving" @click="saveSettings">
                    <Save class="w-4 h-4" /> Save Changes
                </AppButton>
            </template>
                <div v-if="loading" class="py-16 flex items-center justify-center text-gray-400">
                    <Loader2 class="w-6 h-6 animate-spin" />
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-if="!isAllowed"
                        class="md:col-span-2 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">
                        You do not have permission to manage site settings.
                    </div>

                    <div v-for="(setting, index) in filteredSettings" :key="setting.key" :class="[
                        'rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/20 p-4 md:p-5 space-y-4',
                        setting.type === 'photo' ? 'md:col-span-2' : ''
                    ]">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-gray-200 px-2 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ index + 1 }}
                                    </span>
                                    <h2 class="font-semibold text-gray-900 dark:text-gray-100">
                                        {{ setting.name }}
                                    </h2>
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                                        {{ setting.type }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 mt-1 font-mono">{{ setting.key }}</p>
                            </div>
                        </div>

                        <!-- text -->
                        <div v-if="setting.type === 'text'">
                            <AppInput v-model="setting.value_text" :label="setting.name"
                                :placeholder="`Enter ${setting.name.toLowerCase()}`" />
                        </div>

                        <!-- number -->
                        <div v-else-if="setting.type === 'number'">
                            <AppInput v-model="setting.value_number" :label="setting.name" type="number" step="0.01"
                                :placeholder="`Enter ${setting.name.toLowerCase()}`" />
                        </div>

                        <!-- boolean -->
                        <div v-else-if="setting.type === 'boolean'" class="space-y-2">
                            <label class="flex items-center gap-3 cursor-pointer select-none">
                                <input v-model="setting.value_boolean" type="checkbox"
                                    class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">
                                    {{ setting.value_boolean ? 'Enabled' : 'Disabled' }}
                                </span>
                            </label>
                        </div>

                        <!-- fiscal_year — FIX: :value not v-model -->
                        <div v-else-if="setting.type === 'fiscal_year'" class="space-y-3">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ setting.name }}
                            </label>
                            <div class="flex items-center gap-2">
                                <input :value="fiscalStartYear(setting)" type="number" min="2000" max="2100"
                                    placeholder="2025"
                                    class="w-28 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    @input="onFiscalYearChange(setting, $event)" />
                                <span class="text-gray-500 font-semibold">/</span>
                                <input :value="fiscalEndYear(setting)" type="number" readonly
                                    class="w-28 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-100 dark:bg-gray-800 px-3 py-2 text-sm text-gray-500 cursor-not-allowed" />
                            </div>
                            <p class="text-xs text-gray-400">
                                End year is automatically set to start year + 1
                            </p>
                        </div>

                        <!-- photo -->
                        <div v-else-if="setting.type === 'photo'" class="space-y-4">
                            <div class="grid gap-4 lg:grid-cols-[220px_minmax(0,1fr)]">
                                <div
                                    class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 p-3">
                                    <div
                                        class="aspect-[5/3] rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                                        <img v-if="setting.previewUrl" :src="setting.previewUrl" :alt="setting.name"
                                            class="h-full w-full object-contain" />
                                        <div v-else class="text-xs text-gray-400 px-4 text-center">
                                            No image selected
                                        </div>
                                    </div>
                                </div>
                                <div class="space-y-3">
                                    <AppInput :label="setting.name" type="file" accept="image/*"
                                        hint="Choose a new image to replace the current one"
                                        @change="onPhotoChange(setting, $event)" />
                                    <p class="text-xs text-gray-500">
                                        Current file:
                                        <span class="font-mono">{{ setting.value_photo || 'none' }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- fallback -->
                        <div v-else class="text-sm text-gray-500">
                            Unsupported setting type.
                        </div>
                    </div>

                    <div v-if="!filteredSettings.length" class="md:col-span-2 py-10 text-center text-sm text-gray-500">
                        No settings found.
                    </div>
                </div>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { hasRole } from '@/lib/permissions'
import { Loader2, RefreshCw, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const loading = ref(false)
const saving = ref(false)
const settings = ref([])
const previewUrls = new Set()

const isAllowed = computed(() =>
    hasRole(auth.user, ['super_admin', 'admin']) || auth.user?.permissions?.includes('manage site settings')
)

const filteredSettings = computed(() =>
    settings.value
)

// FIX 1: added value_fiscal_year to cloneSetting
const cloneSetting = (setting) => ({
    id: setting.id,
    key: setting.key,
    name: setting.name || setting.key,
    type: setting.type || 'text',
    value_text: setting.value_text ?? '',
    value_number: setting.value_number ?? '',
    value_boolean: Boolean(setting.value_boolean),
    value_photo: setting.value_photo ?? '',
    // ✅ for fiscal_year the backend appends value = value_fiscal_year via getValueAttribute
    value_fiscal_year: setting.value_fiscal_year || (setting.type === 'fiscal_year' ? setting.value : '') || '',
    previewUrl: setting.type === 'photo' ? (setting.value || setting.value_photo || '') : '',
    file: null,
})

const revokePreviewUrl = (url) => {
    if (!url || !url.startsWith('blob:')) return
    try {
        URL.revokeObjectURL(url)
    } catch {
        // ignore
    }
    previewUrls.delete(url)
}

const loadSettings = async () => {
    if (!isAllowed.value) {
        settings.value = []
        return
    }

    loading.value = true
    try {
        const { data } = await api.get('/api/site-settings', { params: { section: 'site' } })
        settings.value.forEach(setting => revokePreviewUrl(setting.previewUrl))
        settings.value = (data.data || []).map(cloneSetting)
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load site settings')
        settings.value = []
    } finally {
        loading.value = false
    }
}

const onPhotoChange = (setting, event) => {
    const file = event.target.files?.[0]
    if (!file) return

    if (setting.previewUrl) revokePreviewUrl(setting.previewUrl)

    setting.file = file
    setting.previewUrl = URL.createObjectURL(file)
    previewUrls.add(setting.previewUrl)
    setting.value_photo = file.name
}

// Fiscal year helpers
const fiscalStartYear = (setting) => {
    return setting.value_fiscal_year?.split('/')?.[0] ?? ''
}

const fiscalEndYear = (setting) => {
    const start = parseInt(setting.value_fiscal_year?.split('/')?.[0])
    return isNaN(start) ? '' : start + 1
}

const onFiscalYearChange = (setting, event) => {
    const start = parseInt(event.target.value)
    if (!isNaN(start) && start >= 2000 && start <= 2100) {
        setting.value_fiscal_year = `${start}/${start + 1}`
    } else {
        setting.value_fiscal_year = ''
    }
}

// FIX 2: added fiscal_year case to buildPayload
const buildPayload = () => {
    const formData = new FormData()

    settings.value.forEach(setting => {
        formData.append(`settings[${setting.key}][key]`, setting.key)
        formData.append(`settings[${setting.key}][name]`, setting.name)
        formData.append(`settings[${setting.key}][type]`, setting.type)

        if (setting.type === 'text') {
            formData.append(`settings[${setting.key}][value_text]`, setting.value_text ?? '')
        } else if (setting.type === 'number') {
            formData.append(`settings[${setting.key}][value_number]`, setting.value_number ?? '')
        } else if (setting.type === 'boolean') {
            formData.append(`settings[${setting.key}][value_boolean]`, setting.value_boolean ? '1' : '0')
        } else if (setting.type === 'photo') {
            if (setting.file) {
                formData.append(`settings[${setting.key}][file]`, setting.file)
            } else {
                formData.append(`settings[${setting.key}][value_photo]`, setting.value_photo || '')
            }
        } else if (setting.type === 'fiscal_year') {
            formData.append(`settings[${setting.key}][value_fiscal_year]`, setting.value_fiscal_year ?? '')
        }
    })

    return formData
}

const saveSettings = async () => {
    if (!isAllowed.value) {
        toast.error('You do not have permission to manage site settings')
        return
    }

    saving.value = true
    try {
        const payload = buildPayload()
        const { data } = await api.post('/api/site-settings?section=site', payload)
        settings.value.forEach(setting => revokePreviewUrl(setting.previewUrl))
        settings.value = (data.data || []).map(cloneSetting)
        // Reload siteSettings store to update logo in sidebar immediately
        await siteSettings.loadPublicSettings({ force: true })
        toast.success(data.message || 'Site settings updated')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to save site settings')
    } finally {
        saving.value = false
    }
}

onMounted(loadSettings)

onBeforeUnmount(() => {
    settings.value.forEach(setting => revokePreviewUrl(setting.previewUrl))
})
</script>
