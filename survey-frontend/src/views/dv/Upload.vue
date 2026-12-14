<template>
  <AppLayout>
    <div v-if="clientId">
      <DvFromClient :client-id="clientId" :client-name="clientName" @back="router.back()" />
    </div>
    <AppCard v-else title="Upload Signed DV Voucher">
      <p class="text-sm text-gray-500 dark:text-gray-400">Select a customer first.</p>
    </AppCard>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import DvFromClient from '@/components/forms/DvFromClient.vue'

const route = useRoute()
const router = useRouter()

const clientId = computed(() => route.query.client_id || '')
const clientName = computed(() => route.query.client_name || '')
</script>
