<template>
  <AppLayout>
    <div class="h-full min-h-[calc(100vh-7rem)] w-full">
      <iframe
        v-if="iframeSrc"
        :src="iframeSrc"
        class="h-full min-h-[calc(100vh-7rem)] w-full border-0"
        :title="title"
        allow="clipboard-read; clipboard-write"
      />

      <AppCard v-else-if="!hasAccess" title="Access Restricted">
        <p class="text-sm text-gray-500">You don't have access to {{ title }}.</p>
      </AppCard>

      <AppCard v-else-if="error" title="Unable to Open Embed">
        <p class="text-sm text-gray-500">{{ error }}</p>
        <button class="mt-4 rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white" @click="loadEmbed">
          Retry
        </button>
      </AppCard>

      <AppCard v-else :title="`Opening ${title}`">
        <p class="text-sm text-gray-500">Preparing secure embed...</p>
      </AppCard>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, watch, ref } from 'vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'
import { hasPermission } from '@/lib/permissions'
import { permissionsForPath } from '@/config/routePermissions'
import AppCard from '@/components/ui/AppCard.vue'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
  title: { type: String, required: true },
  targetPath: { type: String, required: true },
})

const auth = useAuthStore()
const route = useRoute()
const iframeSrc = ref('')
const error = ref('')

const hasAccess = computed(() => hasPermission(auth.user, permissionsForPath(route.path)))

function resolveEmbedBase() {
  const envUrl = import.meta.env.VITE_LAGANISUTRA_URL
  if (envUrl) return String(envUrl).replace(/\/$/, '')
  try {
    const host = window.location?.hostname || ''
    if (host === 'localhost' || host === '127.0.0.1') return 'http://localhost:8001'
  } catch {
    // Fall through to the production URL.
  }
  return 'https://laganisutra.com'
}

// Map each targetPath to its own token scope — never share one token across pages
const EMBED_TOKEN_SCOPES = {
  '/pms/embed-admin-trading': 'admin-trading',
  '/embed/backtest-trend': 'backtest-trend',
  '/embed/backtest-trend-accuracy': 'backtest-trend-accuracy',
  '/embed/price-volume-short': 'price-volume-short',
  '/embed/recurring-high-low-signal-history': 'recurring-high-low-signal-history',
  '/pms/stocks-of-the-day': 'stocks-of-the-day',
}

async function loadEmbed() {
  if (!hasAccess.value) return
  error.value = ''
  iframeSrc.value = ''

  const scope = EMBED_TOKEN_SCOPES[props.targetPath]
  if (!scope) {
    error.value = `No embed scope configured for ${props.targetPath}.`
    return
  }

  try {
    const { data } = await api.post('/api/embed/stocks-of-the-day/token', { scope })
    iframeSrc.value = `${resolveEmbedBase()}${props.targetPath}?embed=1&token=${encodeURIComponent(data.token)}`
  } catch (err) {
    error.value = err.response?.data?.message || 'Failed to get embed token.'
  }
}

onMounted(loadEmbed)

// Re-run whenever targetPath changes, since this component is reused across routes
watch(() => props.targetPath, loadEmbed)
</script>
