<script setup>
import { onMounted, ref } from 'vue'
import { Loader2, RefreshCw, Save } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { useSiteSettingsStore } from '@/stores/siteSettings'

defineOptions({ name: '/company-settings/schedule-language' })
const siteSettings = useSiteSettingsStore()
const loading = ref(false), saving = ref(false), departments = ref([]), setting = ref(null)
const languageOptions = [{ value: 'en', label: 'English' }, { value: 'ne', label: 'नेपाली' }]
const scheduleLanguageMap = () => {
  try { const parsed = JSON.parse(setting.value?.value_text || '{}'); return parsed && typeof parsed === 'object' ? parsed : {} } catch { return {} }
}
const departmentLanguage = department => {
  const saved = scheduleLanguageMap()[String(department.id)]
  return saved === 'en' || saved === 'ne' ? saved : /marine|aviation/i.test(department.name || '') ? 'en' : 'ne'
}
const setDepartmentLanguage = (department, language) => {
  setting.value.value_text = JSON.stringify({ ...scheduleLanguageMap(), [String(department.id)]: language })
}
async function load() {
  loading.value = true
  try {
    const [{ data: settings }, { data: departmentData }] = await Promise.all([
      api.get('/api/site-settings', { params: { section: 'company' } }),
      api.get('/api/products/departments'),
    ])
    const row = (settings.data || []).find(item => item.type === 'schedule_language')
    setting.value = row ? { ...row, value_text: String(row.value_text ?? row.value ?? '') } : null
    departments.value = Array.isArray(departmentData) ? departmentData : []
  } catch (error) { setting.value = null; departments.value = []; toast.error(error.response?.data?.message || 'Failed to load schedule language settings') }
  finally { loading.value = false }
}
async function save() {
  if (!setting.value) return
  saving.value = true
  try {
    const formData = new FormData()
    formData.append('settings[schedule_language][key]', setting.value.key)
    formData.append('settings[schedule_language][value_text]', setting.value.value_text)
    const { data } = await api.post('/api/site-settings?section=company', formData)
    const row = (data.data || []).find(item => item.type === 'schedule_language')
    if (row) setting.value = { ...row, value_text: String(row.value_text ?? row.value ?? '') }
    await siteSettings.loadPublicSettings({ force: true })
    toast.success(data.message || 'Schedule language updated')
  } catch (error) { toast.error(error.response?.data?.message || 'Failed to save schedule language') }
  finally { saving.value = false }
}
onMounted(load)
</script>

<template>
  <AppCard title="Schedule Language" subtitle="Set the default schedule language for each department.">
    <div class="flex justify-end gap-2">
      <AppButton variant="ghost" :loading="loading" @click="load"><RefreshCw class="h-4 w-4" /> Refresh</AppButton>
      <AppButton variant="primary" :loading="saving" :disabled="loading || !setting" @click="save"><Save class="h-4 w-4" /> Save</AppButton>
    </div>
    <div v-if="loading" class="flex justify-center py-14 text-gray-400"><Loader2 class="h-6 w-6 animate-spin" /></div>
    <div v-else-if="setting" class="mt-4">
      <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Language the endorsement schedule and Warranties step open in for each department. Both languages remain available from the toggle.</p>
      <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
        <li v-for="department in departments" :key="department.id" class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2 dark:border-gray-800 dark:bg-gray-900">
          <span class="min-w-0 truncate text-sm" :title="department.name">{{ department.name }}</span>
          <div class="flex shrink-0 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-950" role="radiogroup">
            <button v-for="option in languageOptions" :key="option.value" type="button" class="rounded-md px-2.5 py-1 text-xs font-semibold" :class="departmentLanguage(department) === option.value ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300' : 'text-gray-500'" @click="setDepartmentLanguage(department, option.value)">{{ option.label }}</button>
          </div>
        </li>
      </ul>
      <p v-if="!departments.length" class="text-sm text-gray-500">No departments found.</p>
    </div>
    <p v-else class="mt-4 text-sm text-gray-500">Schedule language setting not found.</p>
  </AppCard>
</template>
