<template>
  <div class="info-row">
    <span class="info-label">{{ label }}</span>
    <span class="info-colon" aria-hidden="true">:</span>
    <span class="info-value">{{ english || language === 'en' ? toEnglishDigits(String(value ?? '').trim()) : display(value) }}</span>
  </div>
</template>

<script setup>
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '' },
  // Keep digits in English (policy, endorsement numbers).
  english: { type: Boolean, default: false },
  language: { type: String, default: 'ne' },
})

const display = (value) => toNepaliDigits(String(value ?? '').trim())
</script>

<style scoped>
.info-row {
  display: flex;
  min-width: 0;
  min-height: 19px;
  gap: 5px;
  line-height: 1.15;
}

.info-label {
  flex: 0 0 auto;
  white-space: nowrap;
  font-weight: 600;
}

.info-colon {
  flex: 0 0 auto;
  font-weight: 600;
}

.info-value {
  min-width: 0;
  min-height: 17px;
  flex: 1;
  overflow-wrap: anywhere;
  font-weight: 600;
}
</style>
