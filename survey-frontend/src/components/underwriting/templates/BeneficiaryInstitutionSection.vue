<template>
  <div class="lower-left form-section">
    <section class="beneficiary-section">
      <p class="section-label">{{ text.heading }}</p>
      <ScheduleInfoRow :language="language" :label="text.name" :value="data.beneficiaryName" />
      <ScheduleInfoRow
        :language="language"
        :label="text.relationship"
        :value="data.beneficiaryRelationship"
      />
      <ScheduleInfoRow :language="language" :label="text.father" :value="data.beneficiaryFatherName" />
      <ScheduleInfoRow :language="language" :label="text.mother" :value="data.beneficiaryMotherName" />
      <div class="beneficiary-identification">
        <ScheduleInfoRow :language="language" :label="text.contact" :value="data.beneficiaryContactNumber" />
        <ScheduleInfoRow :language="language" :label="text.citizenship" :value="data.beneficiaryCitizenshipNumber" />
        <!-- <ScheduleInfoRow label="आधार" :value="data.beneficiaryBasis" /> -->
      </div>
    </section>

    <InstitutionInfoSection :data="data" :language="language" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import InstitutionInfoSection from '@/components/underwriting/templates/InstitutionInfoSection.vue'
import ScheduleInfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const TEXT = {
  ne: {
    heading: 'इच्छाइएको व्यक्तिको', name: 'नाम थर', relationship: 'बीमित र इच्छाइएको व्यक्ति बीचको नाता',
    father: 'इच्छाइएको व्यक्तिको पिताको नाम', mother: 'इच्छाइएको व्यक्तिको माताको नाम',
    contact: 'सम्पर्क नं.', citizenship: 'नागरिकता',
  },
  en: {
    heading: "Beneficiary's", name: 'Full Name', relationship: 'Relationship between the Insured and the Beneficiary',
    father: "Beneficiary's Father's Name", mother: "Beneficiary's Mother's Name",
    contact: 'Contact No.', citizenship: 'Citizenship',
  },
}

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  language: { type: String, default: 'ne' },
})
const text = computed(() => TEXT[props.language] || TEXT.ne)
</script>

<style scoped>
.lower-left.form-section {
  display: flex;
  flex-direction: column;
  min-height: 0;
  gap: 8px;
  padding-block: 4px;
}

.beneficiary-section {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.section-label {
  margin: 0;
  font-weight: 600;
}

.beneficiary-identification {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 6px;
}

.section-label {
  min-height: 19px;
  line-height: 1.15;
}
</style>
