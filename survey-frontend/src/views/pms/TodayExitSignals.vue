<template>
  <div class="h-full w-full">
    <iframe
      v-if="hasAccess"
      :src="embedUrl"
      class="h-full w-full border-0"
      title="Stocks of the Day"
    />
    <AppCard v-else title="Access Restricted">
      <p class="text-sm text-gray-500">You don't have access to PMS - Stocks of the Day.</p>
    </AppCard>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useAuthStore } from '@/stores/auth'
import AppCard from '@/components/ui/AppCard.vue'

const auth = useAuthStore()
const hasAccess = computed(() =>
  auth.user?.permissions?.includes('view pms') || hasRole(auth.user, ['super_admin','admin'])
)
const embedUrl = 'https://laganisutra.com/stocks-of-the-day?embed=1'
</script>