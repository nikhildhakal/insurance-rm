<template>
  <AppLayout>
    <div class="h-full min-h-[calc(100vh-7rem)] w-full">
      <iframe
        v-if="iframeSrc"
        :src="iframeSrc"
        class="h-full min-h-[calc(100vh-7rem)] w-full border-0"
        title="Stocks of the Day"
        allow="clipboard-read; clipboard-write"
      />

      <AppCard v-else-if="!hasAccess" title="Access Restricted">
        <p class="text-sm text-gray-500">You don't have access to PMS - Stocks of the Day.</p>
      </AppCard>

      <AppCard v-else-if="error" title="Unable to Open Embed">
        <p class="text-sm text-gray-500">{{ error }}</p>
        <button class="mt-4 rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white" @click="loadEmbed">
          Retry
        </button>
      </AppCard>

      <AppCard v-else title="Opening Stocks of the Day">
        <p class="text-sm text-gray-500">Preparing secure embed...</p>
      </AppCard>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'
import { hasPermission } from '@/lib/permissions'
import { permissionsForPath } from '@/config/routePermissions'
import AppCard from '@/components/ui/AppCard.vue'
import AppLayout from '@/layouts/AppLayout.vue'

const auth = useAuthStore()
const route = useRoute()
const iframeSrc = ref('')
const error = ref('')

const hasAccess = computed(() => hasPermission(auth.user, permissionsForPath(route.path)))

const targetPath = '/stocks-of-the-day'

function resolveEmbedBase() {
  const envUrl = import.meta.env.VITE_LAGANISUTRA_URL
  if (envUrl) return String(envUrl).replace(/\/$/, '')
  try {
    const host = (typeof window !== 'undefined' && window.location && window.location.hostname) ? window.location.hostname : ''
    if (host === 'localhost' || host === '127.0.0.1') return 'http://localhost:8001'
  } catch {
    // ignore
  }
  return 'https://laganisutra.com'
}

async function loadEmbed() {
  if (!hasAccess.value) return

  error.value = ''
  iframeSrc.value = ''

  try {
    const { data } = await api.post('/api/embed/stocks-of-the-day/token', { scope: 'stocks-of-the-day' })
    const base = resolveEmbedBase()
    iframeSrc.value = `${base.replace(/\/$/, '')}${targetPath}?embed=1&token=${encodeURIComponent(
      data.token,
    )}`
  } catch (err) {
    error.value = err.response?.data?.message || 'Failed to get embed token.'
  }
}

onMounted(loadEmbed)
</script>
