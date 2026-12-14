<script setup>
import { computed, onMounted, ref } from 'vue'
import { Loader2, RefreshCw, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { useSiteSettingsStore } from '@/stores/siteSettings'

defineOptions({ name: '/company-settings' })

/**
 * A company site setting as edited here. `type` is one of: text, number,
 * percentage, boolean, photo, date_format, schedule_language (JSON in value_text);
 * the matching value_* key holds its value.
 *
 * @typedef {{ id: number, key: string, name: string, type: string, section: 'company',
 *   display_order: number, value: string|number|boolean|null, value_text: string,
 *   value_number: string|number|undefined, value_boolean: boolean, value_photo: string }} SiteSetting
 */

const loading = ref(false)
const saving = ref(false)
const siteSettings = useSiteSettingsStore()
/** @type {import('vue').Ref<SiteSetting[]>} */
const settings = ref([])
/** @type {import('vue').Ref<Record<string, string>>} */
const errors = ref({})

const search = ref('')
const filteredSettings = computed(() => {
    const term = search.value.trim().toLowerCase()
    if (!term) return settings.value
    return settings.value.filter((setting) => `${setting.name} ${setting.key}`.toLowerCase().includes(term))
})

const dateFormatHint = 'Use YYYY, MM, and DD once with / or - separators. Example: YYYY-MM-DD'

// Not editable here; the stored values are still used in premium calculations.
const hiddenKeys = ['default_stamp_duty', 'direct_discount']
const toSettings = (rows) => (rows || []).filter((row) => !hiddenKeys.includes(row.key) && row.type !== 'schedule_language').map(cloneSetting)

/** @returns {SiteSetting} */
const cloneSetting = (setting) => ({
    id: setting.id ?? 0,
    key: setting.key ?? '',
    name: setting.name || setting.key || '',
    type: setting.type || 'text',
    section: 'company',
    display_order: setting.display_order ?? 1000,
    value: setting.value ?? null,
    value_text: String(setting.value_text ?? (['text', 'date_format', 'schedule_language'].includes(setting.type || '') ? setting.value ?? '' : '')),
    value_number: setting.value_number ?? (['number', 'percentage'].includes(setting.type || '') ? setting.value ?? '' : ''),
    value_boolean: Boolean(setting.value_boolean ?? (setting.type === 'boolean' ? setting.value : false)),
    value_photo: String(setting.value_photo ?? (setting.type === 'photo' ? setting.value ?? '' : '')),
})

const isValidDateFormat = (format) => {
    const match = format.toUpperCase().match(/^(YYYY|MM|DD)([/-])(YYYY|MM|DD)([/-])(YYYY|MM|DD)$/)
    if (!match) return false

    return [match[1], match[3], match[5]].sort().join('|') === 'DD|MM|YYYY'
}

const dateFormatRule = (value) => isValidDateFormat(value) || 'Use YYYY, MM, and DD exactly once with / or - separators.'

const isValidPercentage = (value) => {
    if (value === undefined || value === '') return false
    const percentage = Number(value)
    return Number.isFinite(percentage) && percentage >= 0 && percentage <= 100
}

const percentageRule = (value) => isValidPercentage(value) || 'Enter a percentage between 0 and 100.'

// Default Schedule Language: one English / Nepali choice per department, saved as
// JSON {"<department id>": "en"|"ne"} in the setting's value_text.
const departments = ref([])
const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'ne', label: 'नेपाली' },
]

const loadDepartments = async () => {
    try {
        const { data } = await api.get('/api/products/departments')
        departments.value = Array.isArray(data) ? data : []
    } catch {
        departments.value = []
    }
}

const scheduleLanguageMap = (setting) => {
    try {
        const parsed = JSON.parse(setting.value_text || '{}')
        return parsed && typeof parsed === 'object' ? parsed : {}
    } catch {
        return {}
    }
}

// Saved choice, else the built-in default (marine / aviation English).
const departmentLanguage = (setting, department) => {
    const saved = scheduleLanguageMap(setting)[String(department.id)]
    if (saved === 'en' || saved === 'ne') return saved
    return /marine|aviation/i.test(department.name || '') ? 'en' : 'ne'
}

const setDepartmentLanguage = (setting, department, language) => {
    setting.value_text = JSON.stringify({ ...scheduleLanguageMap(setting), [String(department.id)]: language })
}

const loadSettings = async () => {
    loading.value = true
    errors.value = {}

    try {
        const { data } = await api.get('/api/site-settings', { params: { section: 'company' } })
        settings.value = toSettings(data.data)
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to load company settings')
        settings.value = []
    } finally {
        loading.value = false
    }
}

const validateSettings = () => {
    const nextErrors = {}

    settings.value.forEach((setting) => {
        if (setting.type === 'date_format' && !isValidDateFormat(setting.value_text)) {
            nextErrors[setting.key] = 'Use YYYY, MM, and DD exactly once with / or - separators.'
        } else if (setting.type === 'percentage' && !isValidPercentage(setting.value_number)) {
            nextErrors[setting.key] = 'Enter a percentage between 0 and 100.'
        }
    })

    errors.value = nextErrors
    return Object.keys(nextErrors).length === 0
}

const buildPayload = () => {
    const formData = new FormData()

    settings.value.forEach((setting) => {
        formData.append(`settings[${setting.key}][key]`, setting.key)

        if (['number', 'percentage'].includes(setting.type)) {
            formData.append(`settings[${setting.key}][value_number]`, String(setting.value_number ?? ''))
        } else if (setting.type === 'boolean') {
            formData.append(`settings[${setting.key}][value_boolean]`, setting.value_boolean ? '1' : '0')
        } else if (setting.type === 'photo') {
            formData.append(`settings[${setting.key}][value_photo]`, setting.value_photo ?? '')
        } else {
            formData.append(`settings[${setting.key}][value_text]`, setting.value_text ?? '')
        }
    })

    return formData
}

const saveSettings = async () => {
    if (!validateSettings()) {
        toast.error('Please fix the highlighted date format settings')
        return
    }

    saving.value = true

    try {
        const { data } = await api.post('/api/site-settings?section=company', buildPayload())
        settings.value = toSettings(data.data)
        await siteSettings.loadPublicSettings({ force: true })
        errors.value = {}
        toast.success(data.message || 'Company settings updated')
    } catch (error) {
        errors.value = Object.fromEntries(
            Object.entries(error.response?.data?.errors || {}).map(([key, value]) => [
                String(key).split('.')[1] || key,
                Array.isArray(value) ? value[0] : String(value),
            ]),
        )
        toast.error(error.response?.data?.message || 'Failed to save company settings')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    loadSettings()
    loadDepartments()
})
</script>

<template>
    <AppCard title="Company Settings" subtitle="Settings related to PDF invoices, schedules, and company details">
        <div class="space-y-4">
            <div class="flex items-center justify-end gap-2">
                <div class="w-full sm:w-72">
                    <AppInput v-model="search" type="search" placeholder="Search settings..." aria-label="Search settings" />
                </div>
                <AppButton variant="ghost" :loading="loading" @click="loadSettings">
                    <RefreshCw class="h-4 w-4" />
                    Refresh
                </AppButton>
            </div>

            <div class="fixed bottom-6 right-6 z-40">
                <AppButton variant="primary" class="shadow-lg" :loading="saving" :disabled="loading" @click="saveSettings">
                    <Save class="h-4 w-4" />
                    Save
                </AppButton>
            </div>

            <div v-if="loading" class="flex items-center justify-center py-14 text-gray-400">
                <Loader2 class="h-6 w-6 animate-spin" />
            </div>

            <form v-else class="grid pb-16 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" @submit.prevent="saveSettings">
                <div
                    v-for="setting in filteredSettings"
                    :key="setting.key"
                    class="rounded-lg border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-950/20"
                    :class="{ 'md:col-span-2 xl:col-span-3': setting.type === 'schedule_language' }"
                >
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ setting.name }}</h2>
                            <p class="mt-1 font-mono text-xs text-gray-500">{{ setting.key }}</p>
                        </div>
                        <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[11px] font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            {{ setting.type }}
                        </span>
                    </div>

                    <AppInput
                        v-if="setting.type === 'date_format'"
                        v-model="setting.value_text"
                        :label="setting.name"
                        placeholder="YYYY/MM/DD"
                        :hint="dateFormatHint"
                        :rules="[dateFormatRule]"
                        :error="errors[setting.key]"
                        @blur="setting.value_text = setting.value_text.toUpperCase()"
                    />

                    <AppInput
                        v-else-if="setting.type === 'number'"
                        v-model="setting.value_number"
                        :label="setting.name"
                        type="number"
                        step="0.01"
                        placeholder="0.00"
                    />

                    <AppInput
                        v-else-if="setting.type === 'percentage'"
                        v-model="setting.value_number"
                        :label="`${setting.name} (%)`"
                        type="number"
                        input-mode="decimal"
                        placeholder="2.5"
                        hint="Percentage from 0 to 100"
                        :rules="[percentageRule]"
                        :error="errors[setting.key]"
                    />

                    <div v-else-if="setting.type === 'schedule_language'">
                        <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                            Language the endorsement schedule and the Warranties step open in for each department.
                            Both languages stay available from the toggle.
                        </p>
                        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            <li
                                v-for="department in departments"
                                :key="department.id"
                                class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2 dark:border-gray-800 dark:bg-gray-900"
                            >
                                <span class="min-w-0 truncate text-sm text-gray-800 dark:text-gray-200" :title="department.name">
                                    {{ department.name }}
                                </span>
                                <div
                                    class="flex shrink-0 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-950"
                                    role="radiogroup"
                                    :aria-label="`${department.name} schedule language`"
                                >
                                    <button
                                        v-for="option in languageOptions"
                                        :key="option.value"
                                        type="button"
                                        role="radio"
                                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition"
                                        :class="departmentLanguage(setting, department) === option.value
                                            ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                                            : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                                        :aria-checked="departmentLanguage(setting, department) === option.value"
                                        @click="setDepartmentLanguage(setting, department, option.value)"
                                    >
                                        {{ option.label }}
                                    </button>
                                </div>
                            </li>
                        </ul>
                        <p v-if="!departments.length" class="text-sm text-gray-500">No departments found.</p>
                    </div>

                    <label v-else-if="setting.type === 'boolean'" class="flex items-center gap-3 text-sm">
                        <input
                            v-model="setting.value_boolean"
                            type="checkbox"
                            class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <span class="text-gray-700 dark:text-gray-300">
                            {{ setting.value_boolean ? 'Enabled' : 'Disabled' }}
                        </span>
                    </label>

                    <AppInput
                        v-else
                        v-model="setting.value_text"
                        :label="setting.name"
                        :placeholder="`Enter ${setting.name.toLowerCase()}`"
                    />
                </div>

                <div v-if="!filteredSettings.length" class="py-10 text-center text-sm text-gray-500 md:col-span-2 xl:col-span-3">
                    {{ search ? 'No settings match your search.' : 'No company settings found.' }}
                </div>
            </form>
        </div>
    </AppCard>
</template>
