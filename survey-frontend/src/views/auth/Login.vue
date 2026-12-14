<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-950 flex items-center justify-center p-4">
        <div
            class="flex flex-col md:flex-row w-full max-w-5xl bg-white dark:bg-gray-900 shadow-lg rounded-2xl overflow-hidden md:max-h-[600px]">

            <!-- Image -->
            <div class="hidden md:block md:w-1/2 relative flex-shrink-0">
                <img :src="heroImageUrl" alt="Login" class="absolute inset-0 w-full h-full object-cover" />
                <!-- Overlay for better visibility -->
                <div class="absolute inset-0 bg-black/10 dark:bg-black/30"></div>
            </div>

            <!-- Form -->
            <div class="w-full md:w-1/2 p-6 sm:p-10 flex flex-col justify-center">
                <!-- Mobile / small-screen logo (visible when left hero image is hidden) -->
                <!-- <div class="md:hidden mb-4"> -->
                <div class="mb-4">
                    <img :src="logoUrl" :alt="appName" class="mx-auto w-20 h-20 object-contain rounded-full" />
                </div>

                <div class="text-center">
                    <!-- <h2 class="text-lg md:text-xl font-semibold text-gray-600 dark:text-gray-400 mb-1">
                        {{ siteSettings.companyName }}
                    </h2> -->
                    <h1 class="text-center text-xl md:text-2xl font-bold text-gray-800 dark:text-gray-100">
                        {{ siteSettings.siteTitle }}
                    </h1>
                </div>

                <p v-if="verifiedNotice"
                    class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-300">
                    {{ verifiedNotice }}
                </p>

                <form @submit.prevent="handleLogin" class="mt-6">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                        <input v-model="form.email" type="email" required autofocus :class="[
                            'mt-1.5 border rounded-lg w-full p-3 focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                            errors.email
                                ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20'
                                : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                            'text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500'
                        ]" placeholder="Enter your email" />
                        <p v-if="errors.email" class="mt-1 text-red-500 dark:text-red-400 text-xs">{{ errors.email }}
                        </p>
                    </div>

                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Password
                        </label>

                        <div class="relative mt-1.5">
                            <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required :class="[
                                'border rounded-lg w-full p-3 pr-10 focus:ring-2 focus:ring-blue-500 focus:outline-none transition-colors',
                                errors.password
                                    ? 'border-red-500 dark:border-red-500 bg-red-50 dark:bg-red-900/20'
                                    : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800',
                                'text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500'
                            ]" placeholder="Enter your password" />

                            <span @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 transition-colors">
                                <Eye v-if="!showPassword" class="w-5 h-5" />
                                <EyeOff v-else class="w-5 h-5" />
                            </span>
                        </div>

                        <p v-if="errors.password" class="mt-1 text-red-500 dark:text-red-400 text-xs">
                            {{ errors.password }}
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <label class="flex items-center cursor-pointer">
                            <input v-model="form.remember" type="checkbox"
                                class="rounded border-gray-300 dark:border-gray-600 text-blue-600 focus:ring-blue-500 dark:bg-gray-800" />
                            <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Remember me</span>
                        </label>
                        <RouterLink to="/forgot-password"
                            class="text-sm text-blue-600 dark:text-blue-400 hover:underline">Forgot password?
                        </RouterLink>
                    </div>

                    <p v-if="errors.general" class="mt-3 text-center text-red-500 dark:text-red-400 text-sm">{{
                        errors.general }}</p>

                 <button
    type="submit"
    :class="[
        'mt-6 w-full font-semibold py-3 rounded-lg transition active:scale-[0.98]',
        loading
            ? 'bg-blue-400 dark:bg-blue-600 pointer-events-none cursor-not-allowed'
            : 'bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 cursor-pointer',
        'text-white'
    ]"
>
    <span class="flex items-center justify-center gap-2">
        <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
        {{ loading ? 'Logging in...' : 'Log in' }}
    </span>
</button>

                    <div class="text-center mt-4">
                        <RouterLink to="/register"
                            class="text-sm text-blue-600 underline dark:hover:text-blue-400 hover:underline transition-colors">
                            Register Surveyor, Branch, or Claim Team Account
                        </RouterLink>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useSiteSettingsStore } from '../../stores/siteSettings'; // Import the site settings store
import { Eye, EyeOff, Loader2 } from 'lucide-vue-next'
const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore() // Initialize the site settings store

const appName = computed(() => siteSettings.siteTitle)
const verifiedNotice = computed(() => route.query.verified === '1' ? 'Your email has been verified. Please log in to continue.' : '')

// Branding/logo: prefer site logo and cached logo to ensure logo stays visible after login
const cachedLogo = typeof window !== 'undefined' ? localStorage.getItem('app_logo') : null
const logoUrl = computed(() => siteSettings.siteLogo || cachedLogo || auth.user?.profile_photo_url || auth.user?.avatar || auth.user?.logo || import.meta.env.VITE_APP_LOGO || '/img/logo.jpeg')
const showPassword = ref(false)
const loading = ref(false)
const form = reactive({ email: '', password: '', remember: false })
const errors = reactive({ email: '', password: '', general: '' })

const heroImageUrl = computed(() => siteSettings.loginPageImage)

onMounted(async () => {
    await siteSettings.loadPublicSettings()
})

async function handleLogin() {
    if (loading.value) return
    errors.email = ''
    errors.password = ''
    errors.general = ''

    if (!form.email) {
        errors.email = 'Email is required'
        return
    }
    if (!form.password) {
        errors.password = 'Password is required'
        return
    }

    loading.value = true

    try {
        const user = await auth.login(form)
        const target = user?.registration_status === 'approved' || user?.approved_at ? '/dashboard' : '/registration-status'
        await router.replace(target)   // <-- await this
        // don't reset loading here — page is navigating away
    } catch (err) {
        const data = err.response?.data?.errors
        if (data?.email) {
            errors.email = Array.isArray(data.email) ? data.email[0] : data.email
        } else if (data?.password) {
            errors.password = Array.isArray(data.password) ? data.password[0] : data.password
        } else {
            errors.general = err.response?.data?.message || 'Login failed. Please check your credentials.'
        }
        loading.value = false   // <-- only reset on failure
    }
}
</script>

<style scoped>
/* Smooth transitions for theme switching */
input,
button,
a,
label {
    transition: all 0.2s ease;
}

/* Custom focus styles */
input:focus {
    outline: none;
    ring: 2px solid;
    ring-color: #3b82f6;
}

/* Remember me checkbox styling */
input[type="checkbox"] {
    cursor: pointer;
}

/* Dark mode specific adjustments */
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
