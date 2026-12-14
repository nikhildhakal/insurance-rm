<template>
  <PublicLiabilityInsuranceScheduleNepali
    class="product-liability-schedule-ne"
    :data="data"
    title="उत्पादन दायित्व बीमा"
    business-label="बीमित उत्पादनहरू:"
  />
</template>

<script setup>
import PublicLiabilityInsuranceScheduleNepali from '@/components/underwriting/templates/PublicLiabilityInsuranceScheduleNepali.vue'

defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
})
</script>
