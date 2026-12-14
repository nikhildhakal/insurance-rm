<template>
  <PublicLiabilityInsuranceSchedule
    class="product-liability-schedule"
    :data="data"
    title="Product Liability Insurance"
    business-label="Products Insured:"
  />
</template>

<script setup>
import PublicLiabilityInsuranceSchedule from '@/components/underwriting/templates/PublicLiabilityInsuranceSchedule.vue'

defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
})
</script>
