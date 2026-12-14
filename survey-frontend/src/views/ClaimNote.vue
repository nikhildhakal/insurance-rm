<template>
  <AppLayout>
    <div class="flex flex-col min-h-full bg-gray-50 dark:bg-neutral-900">
      <div class="print:hidden sticky top-0 z-10 flex items-center gap-3 px-4 py-3 bg-white dark:bg-neutral-800 border-b border-gray-200 dark:border-neutral-700">
        <AppButton variant="outline" color="indigo" @click="goBack" class="flex items-center gap-1.5 text-sm">
          <i class="fas fa-arrow-left"></i><span>Back</span>
        </AppButton>
        <div class="flex-1 min-w-0">
          <span class="font-semibold text-lg">Loss Assessment of Motor</span>
        </div>
        <AppButton variant="outline" color="indigo" :loading="isExporting" @click="exportToPDF" class="flex items-center gap-2">
          <i class="fas fa-file-pdf"></i>
          <span class="hidden sm:inline">Export PDF</span>
        </AppButton>
      </div>
      <ClaimNoteDocument ref="claimNoteRef" :claim-id="claimId" :claim-number="claimNumber" />
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import ClaimNoteDocument from '@/components/reports/ClaimNoteDocument.vue'

const route = useRoute()
const router = useRouter()
const claimNoteRef = ref(null)
const claimId = route.params.id
const claimNumber = 'CLM-000035'
const isExporting = ref(false)

const goBack = () => router.back()
const exportToPDF = async () => {
  if (isExporting.value) return
  isExporting.value = true
  try {
    await claimNoteRef.value?.exportToPDF?.()
  } finally {
    isExporting.value = false
  }
}
</script>
