<template>
  <section class="policy-section form-section">
    <ScheduleInfoRow :language="language" :label="text.policyNumber" :value="data.policyNumber" english />
    <p v-if="agentHeading" class="policy-subheading">{{ agentHeading }}</p>
    <ScheduleInfoRow :language="language" :label="agentNameLabel || text.agentName" :value="data.agentName" />
    <ScheduleInfoRow :language="language" :label="text.agentDo" :value="agentDo" />
    <ScheduleInfoRow :language="language" :label="text.issuePlace" :value="data.issuePlace" />
    <ScheduleInfoRow :language="language" :label="text.issueDate" :value="data.issueDate" />
    <ScheduleInfoRow :language="language" :label="text.issueTime" :value="data.issueTime" />
    <ScheduleInfoRow :language="language" :label="text.receiptNumber" :value="data.receiptNumber" />
    <ScheduleInfoRow :language="language" :label="text.receiptDate" :value="data.receiptDate" />
    <ScheduleInfoRow :language="language" :label="text.receiptTime" :value="data.receiptTime" />
    <ScheduleInfoRow v-if="totalCountLabel" :language="language" :label="totalCountLabel" :value="totalCountValue" />
    <slot />
  </section>
</template>

<script setup>
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { computed } from 'vue'
import ScheduleInfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const TEXT = {
  ne: {
    policyNumber: 'बीमालेख नं.', agentName: 'अभिकर्ताको नाम', agentDo: 'अभिकर्ता / वि. अ.', issuePlace: 'बीमालेख जारी स्थान',
    issueDate: 'बीमालेख जारी मिति', issueTime: 'बीमालेख जारी समय', receiptNumber: 'नगदी रसिद नं.',
    receiptDate: 'नगदी रसिद जारी मिति', receiptTime: 'नगदी रसिद जारी समय',
  },
  en: {
    policyNumber: 'Policy No.', agentName: "Agent's Name", agentDo: 'Agent / D.O.', issuePlace: 'Place of Issue',
    issueDate: 'Date of Issue', issueTime: 'Time of Issue', receiptNumber: 'Cash Receipt No.',
    receiptDate: 'Cash Receipt Date', receiptTime: 'Cash Receipt Time',
  },
}

const props = defineProps({
  language: { type: String, default: 'ne' },
  data: { type: Object, default: () => ({}) },
  agentHeading: { type: String, default: '' },
  agentNameLabel: { type: String, default: '' },
  totalCountLabel: { type: String, default: '' },
  totalCountValue: { type: [String, Number], default: '' },
})
const text = computed(() => TEXT[props.language] || TEXT.ne)
const agentDo = useScheduleAgentDo(() => props.data.agentCode)
</script>

<style scoped>
.policy-section.form-section {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding-block: 4px;
}

.policy-section :deep(.info-row) {
  display: grid;
  grid-template-columns: minmax(0, 45%) 8px minmax(0, 1fr);
  min-height: 24px;
  column-gap: 5px;
  line-height: 1.4;
}

.policy-section :deep(.info-colon) {
  text-align: center;
}

.policy-subheading {
  min-height: 19px;
  margin: 0;
  line-height: 1.15;
  font-weight: 600;
}
</style>
