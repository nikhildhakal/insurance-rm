<template>
  <section class="location-section form-section">
    <h3>{{ title }}</h3>
    <ScheduleInfoRow
      v-if="leadingLabel && hasLeadingValue"
      :language="language"
      class="location-leading-row"
      :label="leadingLabel"
      :value="leadingValue"
    />
    <div class="paired-line">
      <ScheduleInfoRow :language="language" :label="provinceLabel || text.province" :value="province" />
      <ScheduleInfoRow :language="language" :label="districtLabel || text.district" :value="district" />
    </div>
    <div class="paired-line">
      <ScheduleInfoRow :language="language" :label="municipalityLabel || text.municipality" :value="municipality" />
      <ScheduleInfoRow :language="language" :label="text.ward" :value="wardNumber" />
    </div>
    <div class="paired-line">
      <ScheduleInfoRow :language="language" :label="text.tole" :value="tole" />
      <ScheduleInfoRow v-if="hasAreaValue" :language="language" :label="text.area" :value="areaValue" />
    </div>
    <ScheduleInfoRow
      v-if="tailLabel && hasTailValue"
      :language="language"
      class="location-tail-row"
      :label="tailLabel"
      :value="tailValue"
    />
  </section>
</template>

<script setup>
import { computed } from 'vue'
import ScheduleInfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const TEXT = {
  ne: { province: 'प्रदेश', district: 'जिल्ला', municipality: 'न.पा./गा.वि.स', ward: 'वडा नं.', tole: 'टोल', area: 'क्षेत्रफल' },
  en: { province: 'Province', district: 'District', municipality: 'Municipality', ward: 'Ward No.', tole: 'Tole', area: 'Area' },
}

const props = defineProps({
  language: { type: String, default: 'ne' },
  title: { type: String, required: true },
  leadingLabel: { type: String, default: '' },
  leadingValue: { type: [String, Number], default: '' },
  provinceLabel: { type: String, default: '' },
  districtLabel: { type: String, default: '' },
  province: { type: [String, Number], default: '' },
  district: { type: [String, Number], default: '' },
  municipality: { type: [String, Number], default: '' },
  wardNumber: { type: [String, Number], default: '' },
  tole: { type: [String, Number], default: '' },
  areaValue: { type: [String, Number], default: '' },
  tailLabel: { type: String, default: '' },
  tailValue: { type: [String, Number], default: '' },
  municipalityLabel: { type: String, default: '' },
})
const text = computed(() => TEXT[props.language] || TEXT.ne)

const hasLeadingValue = computed(
  () =>
    props.leadingValue !== null &&
    props.leadingValue !== undefined &&
    String(props.leadingValue).trim() !== '',
)
const hasAreaValue = computed(
  () =>
    props.areaValue !== null &&
    props.areaValue !== undefined &&
    String(props.areaValue).trim() !== '',
)
const hasTailValue = computed(
  () =>
    props.tailValue !== null &&
    props.tailValue !== undefined &&
    String(props.tailValue).trim() !== '',
)
</script>

<style scoped>
h3 {
  min-height: 18px;
  margin: 0 0 1px;
  text-align: center;
  font-size: inherit;
  font-weight: 600;
}

.paired-line {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
}

.location-leading-row,
.location-tail-row {
  width: 100%;
}
</style>
