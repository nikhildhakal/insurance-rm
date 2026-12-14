<template>
    <div class="report-field">
        <p class="report-field-label">{{ label }}</p>
        <p class="report-field-value">{{ displayValue }}</p>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { valueOrFallback } from './reportFormatters'

const props = defineProps({
    label: {
        type: String,
        required: true
    },
    value: {
        type: [String, Number],
        default: null
    }
})

const displayValue = computed(() => valueOrFallback(props.value))
</script>

<style scoped>
.report-field {
    width: 100%;
    text-align: left;
}

.report-field-label {
    margin-bottom: 6px;
    color: #6b7280;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.report-field-value {
    color: #111827;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.5;
}
</style>
