<template>
  <SportInsuranceScheduleEnglish
    class="group-personal-accident-schedule-en engineering-schedule-page"
    :data="data"
    schedule-title="Group Personal Accident Insurance Policy"
    protected-persons-heading="Insured Persons Covered under this Policy"
    group-policy
  />
</template>

<script setup>
import SportInsuranceScheduleEnglish from '@/components/underwriting/templates/SportInsuranceScheduleEnglish.vue'

defineProps({ data: { type: Object, default: () => ({}) } })
</script>

<style scoped>
.group-personal-accident-schedule-en {
  width: 100%;
  max-width: 900px;
  min-height: 297mm;
  font-weight: 400;
}
.group-personal-accident-schedule-en :deep(.schedule-box) {
  border-width: 1px;
}
.group-personal-accident-schedule-en :deep(.info-line > span:first-child),
.group-personal-accident-schedule-en :deep(.period-row strong),
.group-personal-accident-schedule-en :deep(.premium-row span:nth-child(2)) {
  font-weight: 600;
}
.group-personal-accident-schedule-en :deep(.info-value),
.group-personal-accident-schedule-en :deep(.dynamic-table td) {
  font-weight: 400;
}
.group-personal-accident-schedule-en :deep(.dynamic-table th) {
  border-width: 1px;
  font-weight: 600;
}
.group-personal-accident-schedule-en :deep(.dynamic-table td) {
  border-width: 1px;
}
.group-personal-accident-schedule-en :deep(.dynamic-table h3) {
  font-weight: 600;
}
.group-personal-accident-schedule-en :deep(.attachment-meta) {
  border-bottom-width: 1px;
}
.group-personal-accident-schedule-en :deep(.sport-attachment-page) {
  width: 100%;
  min-height: 0;
  margin-left: 0;
  padding: 4mm;
}
.group-personal-accident-schedule-en :deep(.premium-row.tax),
.group-personal-accident-schedule-en :deep(.premium-row.total) {
  font-weight: 600;
}
@media print {
  .group-personal-accident-schedule-en {
    width: 100%;
    max-width: none;
    min-height: 0;
    padding: 0;
    break-after: auto;
    page-break-after: auto;
  }
  .group-personal-accident-schedule-en :deep(.top-grid),
  .group-personal-accident-schedule-en :deep(.middle-grid),
  .group-personal-accident-schedule-en :deep(.holder-premium-grid),
  .group-personal-accident-schedule-en :deep(.schedule-box),
  .group-personal-accident-schedule-en :deep(.sport-attachment-page) {
    min-height: 0;
  }
}
</style>
