<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-950 flex items-center justify-center p-4">
        <div class="flex flex-col md:flex-row w-full max-w-5xl bg-white dark:bg-gray-900 shadow-lg rounded-2xl overflow-hidden">
            <div class="hidden md:block md:w-1/2 relative">
                <img :src="heroImageUrl" alt="Reset" class="absolute inset-0 w-full h-full object-cover" />
                <div class="absolute inset-0 bg-black/10 dark:bg-black/30"></div>
            </div>
            <div class="w-full md:w-1/2 p-6 sm:p-10 flex flex-col justify-center">
                <div class="text-center">
                    <h2 class="text-lg md:text-xl font-semibold text-gray-600 dark:text-gray-400 mb-1">{{ appName }}</h2>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-gray-100">Survey Management System</h1>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Send reset link by email</p>
                </div>
                <form @submit.prevent="submit" class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                    <input v-model="form.email" type="email" required class="mt-1.5 border rounded-lg w-full p-3 focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500" placeholder="Enter your email" />
                    <p v-if="error" class="mt-2 text-sm text-red-500">{{ error }}</p>
                    <p v-if="sent" class="mt-2 text-sm text-green-600 dark:text-green-400">{{ sent }}</p>
                    <button type="submit" :disabled="loading" class="mt-6 w-full bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white font-semibold py-3 rounded-lg disabled:opacity-50">
                        {{ loading ? 'Sending...' : 'Send reset link' }}
                    </button>
                    <div class="text-center mt-4">
                        <RouterLink to="/login" class="text-sm text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:underline">Back to login</RouterLink>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref, onMounted } from 'vue'
import api from '../../lib/axios'
import { useSiteSettingsStore } from '../../stores/siteSettings'

const appName = computed(() => import.meta.env.VITE_APP_NAME || 'Generic Insurance Company')
const siteSettings = useSiteSettingsStore()
const heroImageUrl = computed(() => siteSettings.loginPageImage)
const form = reactive({ email: '' })
const loading = ref(false)
const error = ref('')
const sent = ref('')

onMounted(async () => {
    await siteSettings.loadPublicSettings()
})

const submit = async () => {
    error.value = ''
    sent.value = ''
    loading.value = true
    try {
        const { data } = await api.post('/api/forgot-password', form)
        sent.value = data.message || 'Reset link sent.'
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to send reset link.'
    } finally {
        loading.value = false
    }
}
</script>

<style scoped>
input,
button,
a,
label { transition: all .2s ease; }
input:focus { outline: none; }
input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus,
.dark input:-webkit-autofill,
.dark input:-webkit-autofill:hover,
.dark input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px #f9fafb inset !important;
    box-shadow: 0 0 0 1000px #f9fafb inset !important;
    -webkit-text-fill-color: #111827 !important;
    caret-color: #111827;
}
.dark input:-webkit-autofill,
.dark input:-webkit-autofill:hover,
.dark input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px #1f2937 inset !important;
    box-shadow: 0 0 0 1000px #1f2937 inset !important;
    -webkit-text-fill-color: #e5e7eb !important;
    caret-color: #e5e7eb;
}
</style>
