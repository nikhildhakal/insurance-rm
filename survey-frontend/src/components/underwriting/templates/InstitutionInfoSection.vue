<template>
  <section class="institution-section">
    <p class="institution-heading">{{ text.heading }}</p>
    <p class="institution-value">{{ display(data.institutionName) }}</p>
    <ScheduleInfoRow :language="language" :label="text.address" :value="data.institutionAddress" />
    <ScheduleInfoRow :language="language" :label="text.phone" :value="data.institutionPhone" />
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import ScheduleInfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'

const TEXT = {
  ne: { heading: 'समूह/संस्था/समिति/ऋण दिने बैंक तथा वित्तीय संस्थाको नाम :', address: 'ठेगाना', phone: 'फोन नं.' },
  en: { heading: 'Name of Group / Institution / Committee / Lending Bank or Financial Institution :', address: 'Address', phone: 'Phone No.' },
}

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  language: { type: String, default: 'ne' },
})
const text = computed(() => TEXT[props.language] || TEXT.ne)

const display = (value) =>
  props.language === 'en'
    ? toEnglishDigits(String(value ?? '').trim())
    : toNepaliDigits(String(value ?? '').trim())
</script>

<style scoped>
.institution-section {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.institution-heading,
.institution-value {
  margin: 0;
  font-weight: 600;
}

.institution-heading {
  min-height: 22px;
}

.institution-value {
  min-height: 18px;
  overflow-wrap: anywhere;
}
</style>
