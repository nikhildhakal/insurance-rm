<template>
  <div class="min-h-screen bg-gray-100 dark:bg-gray-950 flex items-center justify-center p-4">
    <div class="w-full max-w-2xl bg-white dark:bg-gray-900 rounded-2xl shadow-2xl overflow-hidden">
      <div class="bg-blue-600 dark:bg-blue-700 text-white px-6 py-5">
        <p class="text-xs uppercase tracking-widest opacity-80">Registration status</p>
        <h1 class="text-2xl font-bold mt-1">{{ siteSettings.siteTitle }}</h1>
      </div>

      <div class="p-6 sm:p-8 space-y-6">
        <div class="flex items-start gap-4">
          <div :class="['w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0', statusBadgeClass]">
            <CheckCircle v-if="isApproved" class="w-6 h-6" />
            <Clock3 v-else-if="isEmailVerified" class="w-6 h-6" />
            <Mail v-else class="w-6 h-6" />
          </div>

          <div class="min-w-0">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
              {{ statusTitle }}
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              {{ statusMessage }}
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
          <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <p class="text-gray-500 dark:text-gray-400">Name</p>
            <p class="font-medium text-gray-900 dark:text-gray-100 mt-1">{{ auth.user?.name || '—' }}</p>
          </div>
          <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <p class="text-gray-500 dark:text-gray-400">Role</p>
            <p class="font-medium text-gray-900 dark:text-gray-100 mt-1">{{ roleLabel }}</p>
          </div>
          <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <p class="text-gray-500 dark:text-gray-400">Email</p>
            <p class="font-medium text-gray-900 dark:text-gray-100 mt-1 break-all">{{ auth.user?.email || '—' }}</p>
          </div>
          <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <p class="text-gray-500 dark:text-gray-400">Status</p>
            <p class="font-medium mt-1" :class="statusTextClass">{{ statusTitle }}</p>
          </div>
        </div>

        <div v-if="!isApproved" class="rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-800 p-4 space-y-3">
          <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ emailPrompt }}
          </p>
          <div class="flex flex-wrap gap-3">
            <button
              v-if="!isEmailVerified"
              type="button"
              class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition disabled:opacity-50"
              :disabled="sendingVerification"
              @click="resendVerification"
            >
              {{ sendingVerification ? 'Sending…' : 'Resend verification email' }}
            </button>
            <button
              type="button"
              class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
              :disabled="refreshing"
              @click="refreshStatus"
            >
              {{ refreshing ? 'Refreshing…' : 'Refresh status' }}
            </button>
            <button
              type="button"
              class="px-4 py-2 rounded-lg border border-red-300 text-sm font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition"
              :disabled="loggingOut"
              @click="logout"
            >
              Log out
            </button>
          </div>
        </div>

        <div v-else class="flex flex-wrap gap-3">
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition"
            @click="goDashboard"
          >
            Go to dashboard
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
            @click="logout"
          >
            Log out
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { CheckCircle, Clock3, Mail } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const auth = useAuthStore()
const router = useRouter()
const siteSettings = useSiteSettingsStore()

const refreshing = ref(false)
const sendingVerification = ref(false)
const loggingOut = ref(false)

const isApproved = computed(() => auth.user?.registration_status === 'approved' || !!auth.user?.approved_at)
const isEmailVerified = computed(() => !!auth.user?.email_verified_at)
const roleLabel = computed(() => (auth.user?.role || '—').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()))
const statusTitle = computed(() => {
  if (isApproved.value) return 'Verified'
  if (isEmailVerified.value) return 'Pending approval'
  return 'Pending email verification'
})
const statusMessage = computed(() => {
  if (isApproved.value) {
    return 'Your registration has been approved. You can access the dashboard now.'
  }
  if (isEmailVerified.value) {
    return 'Your email is verified. We have notified the super admin and are waiting for approval.'
  }
  return 'Please verify your email first. Once verified, your request will be sent for approval.'
})
const emailPrompt = computed(() => {
  if (isEmailVerified.value) return 'Your email is already verified. Use refresh to check if approval has been granted.'
  return 'We can resend the verification email if you did not receive it.'
})
const statusBadgeClass = computed(() => {
  if (isApproved.value) return 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-300'
  if (isEmailVerified.value) return 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300'
  return 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-300'
})
const statusTextClass = computed(() => {
  if (isApproved.value) return 'text-green-600 dark:text-green-300'
  if (isEmailVerified.value) return 'text-amber-600 dark:text-amber-300'
  return 'text-blue-600 dark:text-blue-300'
})

const refreshStatus = async () => {
  refreshing.value = true
  try {
    await auth.refreshUser()
    if (isApproved.value) {
      await router.replace('/dashboard')
    }
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to refresh status')
  } finally {
    refreshing.value = false
  }
}

const resendVerification = async () => {
  sendingVerification.value = true
  try {
    const { data } = await api.post('/api/registration/resend-verification')
    toast.success(data.message || 'Verification email sent')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to resend verification email')
  } finally {
    sendingVerification.value = false
  }
}

const logout = async () => {
  loggingOut.value = true
  try {
    await auth.logout()
    await router.replace('/login')
  } finally {
    loggingOut.value = false
  }
}

const goDashboard = async () => {
  await router.replace('/dashboard')
}

onMounted(async () => {
  await siteSettings.loadPublicSettings()
  await refreshStatus()
})
</script>
