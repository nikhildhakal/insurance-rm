<template>
    <div class="schedule-field">
        <span
            class="field-label"
            :class="{ 'schedule-field-bold': bold }"
            :style="underlined ? { borderBottom: '1px solid currentColor', lineHeight: '1.2' } : undefined"
        >{{ toNepaliDigits(label) }}      :</span>
        <span class="field-value" :class="{ 'english-number': englishValue }">{{ englishValue ? toEnglishDigits(value) : toNepaliDigits(value) }}</span>
    </div>
</template>

<script setup>
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    underlined: { type: Boolean, default: false },
    bold: { type: Boolean, default: false },
    englishValue: { type: Boolean, default: false },
})
</script>

<style scoped>
.schedule-field {
    display: flex;
    min-width: 0;
    gap: 5px;
    min-height: 21px;
    align-items: baseline;
}

.schedule-field-bold {
    font-weight: 700;
}

.field-label {
    flex: 0 0 auto;
}

.field-value {
    min-width: 0;
    flex: 1;
    overflow-wrap: anywhere;
}


.english-number {
    font-size: 0.9em;
}
</style>