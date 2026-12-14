<template>
  <SportInsuranceSchedule
    class="group-personal-accident-schedule engineering-schedule-page"
    :data="data"
    schedule-title="सामूहिक दुर्घटना बीमालेख"
    protected-persons-heading="यस बीमालेखले रक्षावरण गरेका बीमितहरू"
    group-policy
  />
</template>

<script setup>
import SportInsuranceSchedule from '@/components/underwriting/templates/SportInsuranceSchedule.vue'

defineProps({ data: { type: Object, default: () => ({}) } })
</script>

<style scoped>
.group-personal-accident-schedule {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  font-weight: 400;
}
.group-personal-accident-schedule :deep(.schedule-box) {
  border-width: 1px;
}
.group-personal-accident-schedule :deep(.info-line > span:first-child),
.group-personal-accident-schedule :deep(.period-row strong),
.group-personal-accident-schedule :deep(.premium-row span:nth-child(2)) {
  font-weight: 600;
}
.group-personal-accident-schedule :deep(.info-value),
.group-personal-accident-schedule :deep(.dynamic-table td) {
  font-weight: 400;
}
.group-personal-accident-schedule :deep(.dynamic-table th) {
  border-width: 1px;
  font-weight: 600;
}
.group-personal-accident-schedule :deep(.dynamic-table td) {
  border-width: 1px;
}
.group-personal-accident-schedule :deep(.dynamic-table h3) {
  font-weight: 600;
}
.group-personal-accident-schedule :deep(.attachment-meta) {
  border-bottom-width: 1px;
}
.group-personal-accident-schedule :deep(.sport-attachment-page) {
  width: 100%;
  min-height: 0;
  margin-left: 0;
  padding: 4mm;
}
.group-personal-accident-schedule :deep(.premium-row.tax),
.group-personal-accident-schedule :deep(.premium-row.total) {
  font-weight: 600;
}
@media print {
  .group-personal-accident-schedule {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .group-personal-accident-schedule :deep(.top-grid),
  .group-personal-accident-schedule :deep(.middle-grid),
  .group-personal-accident-schedule :deep(.holder-premium-grid),
  .group-personal-accident-schedule :deep(.schedule-box),
  .group-personal-accident-schedule :deep(.sport-attachment-page) {
    min-height: 0;
  }
}
</style>
