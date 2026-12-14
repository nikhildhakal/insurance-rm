<template>
  <section class="owner-section form-section">
    <ScheduleInfoRow :language="language" :label="nameLabel || text.name" :value="data.proposerName || data.ownerName" />
    <div :class="{ 'paired-line': showOccupation }">
      <ScheduleInfoRow :language="language" :label="text.citizenship" :value="data.citizenshipNumber" />
      <ScheduleInfoRow v-if="showOccupation" :language="language" :label="text.occupation" :value="data.occupation" />
    </div>
    <ScheduleInfoRow class="address-row" :language="language" :label="text.address" :value="data.ownerAddress" />
    <div class="paired-line">
      <ScheduleInfoRow :language="language" :label="provinceLabel || text.province" :value="data.ownerProvince" />
      <ScheduleInfoRow :language="language" :label="districtLabel || text.district" :value="data.ownerDistrict" />
    </div>
    <div class="paired-line municipality-line">
      <ScheduleInfoRow :language="language" :label="municipalityLabel || text.municipality" :value="data.ownerMunicipality" />
      <ScheduleInfoRow :language="language" :label="text.ward" :value="data.ownerWardNumber" />
    </div>
    <div class="paired-line">
      <ScheduleInfoRow :language="language" :label="text.tole" :value="data.ownerTole" />
      <ScheduleInfoRow :language="language" :label="text.phone" :value="data.ownerPhone" />
    </div>

    <ScheduleInfoRow v-if="showEmail" :language="language" :label="text.email" :value="data.email" />
  </section>
</template>

<script setup>
import { computed } from 'vue'
import ScheduleInfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const TEXT = {
  ne: {
    name: 'प्रस्तावकको नाम', province: 'प्रदेश', district: 'जिल्ला', municipality: 'न.पा./गा.वि.स',
    citizenship: 'नागरिकता नं.', occupation: 'पेशा', address: 'ठेगाना', ward: 'वडा नं.',
    tole: 'टोल', phone: 'फोन नं.', email: 'इमेल',
  },
  en: {
    name: "Proposer's Name", province: 'Province', district: 'District', municipality: 'Municipality',
    citizenship: 'Citizenship No.', occupation: 'Occupation', address: 'Address', ward: 'Ward No.',
    tole: 'Tole', phone: 'Phone No.', email: 'Email',
  },
}

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  language: { type: String, default: 'ne' },
  nameLabel: { type: String, default: '' },
  provinceLabel: { type: String, default: '' },
  districtLabel: { type: String, default: '' },
  municipalityLabel: { type: String, default: '' },
  showOccupation: { type: Boolean, default: false },
  showEmail: { type: Boolean, default: false },
})
const text = computed(() => TEXT[props.language] || TEXT.ne)
</script>

<style scoped>
.owner-section.form-section {
  display: flex;
  flex-direction: column;
  gap: 3px;
  padding-block: 4px;
}

.paired-line {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 6px;
}
</style>
