<script setup>
import { computed } from 'vue'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

// Company heading of a schedule, the same layout as the endorsement schedule.
// Nepali: name with a suffix, central office, then phone, fax and email.
// English: name, Head Office, then Tel, Fax no. and Email (labels and values at weight 500).
const props = defineProps({
  data: { type: Object, default: () => ({}) },
  language: { type: String, default: 'ne' },
})

const isEnglish = computed(() => props.language === 'en')
const display = (value) => (isEnglish.value ? toEnglishDigits(value ?? '') : toNepaliDigits(value ?? ''))

// Company name without a trailing "लिमिटेड" / "Limited" (printed once, after the name).
const nameText = computed(() =>
  String(props.data.companyName ?? '').replace(/\s*(लिमिटेड|limited|ltd\.?)\s*$/i, '').trim(),
)
const suffix = computed(() => (/[a-z]/i.test(nameText.value) ? 'Limited' : 'लिमिटेड'))
</script>

<template>
  <header class="schedule-company" :class="{ 'is-english': isEnglish }">
    <template v-if="isEnglish">
      <h1>{{ display(nameText) }} {{ suffix }}</h1>
      <p><span class="company-label">Head Office:</span> {{ display(data.companyAddress) }}</p>
      <p class="contact-row">
        <span><span class="company-label">Tel:</span> {{ display(data.companyPhone) }}</span>
        <span><span class="company-label">Fax no.:</span> {{ display(data.companyFax) }}</span>
        <span><span class="company-label">Email:</span> {{ data.companyEmail ?? '' }}</span>
      </p>
    </template>
    <template v-else>
      <h1>{{ display(nameText) }} {{ suffix }}</h1>
      <p>केन्द्रीय कार्यालय : {{ display(data.companyAddress) }}</p>
      <p class="contact-row">
        <span>फोन न : {{ display(data.companyPhone) }},</span>
        <span>फ्याक्स न. : {{ display(data.companyFax) }}</span>
        <span>इमेल : {{ data.companyEmail ?? '' }}</span>
      </p>
    </template>
  </header>
</template>

<style scoped>
/* Nepali: name bold, details at 600 (the endorsement layout). */
.schedule-company {
  text-align: center;
  margin-bottom: 14px;
}

.schedule-company h1 {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
}

.schedule-company p {
  margin: 0;
  font-weight: 600;
}

.schedule-company .contact-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 4px;
}

/* English: labels and values at weight 500; the company name stays bold (700). */
.schedule-company.is-english p,
.schedule-company.is-english .company-label,
.schedule-company.is-english .contact-row span {
  font-weight: 500;
}

.schedule-company.is-english .contact-row {
  gap: 14px;
}

.schedule-company.is-english h1 {
  font-weight: 700;
}
</style>
