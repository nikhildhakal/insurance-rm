<template>
    <div class="schedule-row">
        <span class="field-label">{{ toNepaliDigits(label) }}</span>
        <span class="field-separator">:</span>
        <span class="field-value">{{ english ? toEnglishDigits(value) : toNepaliDigits(value) }}</span>
    </div>
</template>

<script setup>
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    // Keep digits in English (policy, endorsement numbers).
    english: { type: Boolean, default: false },
})
</script>

<style scoped>
.schedule-row {
    display: flex;
    min-width: 0;
    align-items: center;
    min-height: 19px;
    padding: 5px 5px 0px 5px;
    border-bottom: 1px solid var(--rule);
}

.schedule-row:last-child {
    border-bottom: 0;
}

.field-label {
    flex: 0 0 200px;
    overflow-wrap: anywhere;
}

.field-separator {
    flex: 0 0 auto;
    margin-left: 10px;
    margin-right: 4px;
}

.field-value {
    min-width: 0;
    flex: 1;
    overflow-wrap: anywhere;
    padding-left: 1em;
}
</style>