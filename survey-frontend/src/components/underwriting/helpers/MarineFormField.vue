<template>
    <div :class="['form-field', { 'is-multiline': multiline, 'is-bold': bold, 'has-border-bottom': borderBottom }]">
        <span class="field-label">{{ label }}{{ label ? ':' : '' }}<span v-if="rate" class="field-rate">{{ formatNumber(rate) }} %</span></span>
        <span class="field-space"></span>
        <span v-if="suffix" class="field-suffix">{{ suffix }}</span>
        <span class="field-value" :style="{ textAlign: valueAlign }">{{ numeric ? formatNumber(value) : value }}</span>
    </div>
</template>

<script setup>
function formatNumber(value) {
    // Convert to number if not already a number
    if (typeof value !== 'number') {
        // Handle null/undefined
        if (value === null || value === undefined || value === '') {
            return value;
        }
        
        // Handle boolean
        if (typeof value === 'boolean') {
            value = value ? 1 : 0;
        } else {
            // Try to parse strings/other types
            // Remove common formatting chars (commas, spaces, currency symbols)
            const cleaned = String(value).replace(/[,$\s%]/g, '');
            const parsed = parseFloat(cleaned);
            
            // If parsing failed, return original value
            if (isNaN(parsed)) {
                return value;
            }
            value = parsed;
        }
    }
    
    // Format the number
    return value.toLocaleString('en-IN', { 
        minimumFractionDigits: 2, 
        maximumFractionDigits: 2 
    });
}

defineProps({
    label: { type: String, default: '' },
    suffix: { type: String, default: '' },
    multiline: { type: Boolean, default: false },
    bold: { type: Boolean, default: false },
    // Only amounts opt in; dates, reference numbers and lists are printed as given.
    numeric: { type: Boolean, default: false },
    value: { type: [String, Number], default: '' },
    rate: { type: [String, Number], default: null },
    valueAlign: { type: String, default: 'right' },
    borderBottom: { type: Boolean, default: false },
})
</script>
<style scoped>
.insured-value-panel .form-field,
.total-panel .form-field {
    gap: 8px;
}

.field-rate {
    margin-left: 4px;
}

.insured-value-panel .form-field .field-label,
.total-panel .field-label {
    flex: 0 0 112px;
}

.insured-value-panel .field-suffix,
.total-panel .field-suffix {
    order: 4;
    margin-left: 40px;
}

.total-panel .field-suffix {
    margin-left: 12px;
}

.words-panel .form-field .field-label {
    text-transform: capitalize;
    min-width: 60px;
}

.insured-value-panel .field-space,
.total-panel .field-space {
    order: 3;
}

.insured-value-panel .field-value,
.total-panel .field-value {
    order: 2;
    min-width: 35px;
}

.assured-panel,
.reference-panel {
    min-height: 130px;
    height: 105px;
}

.words-panel .form-field .field-value {
    text-transform: capitalize;
    min-width: 80px;
}

.assured-panel .form-field:first-child {
    min-height: 25px;
}

.insured-value-panel,
.total-panel {
    padding: 4px 0 2px;
    line-height: 19.2px;
}

.insured-value-panel .form-field,
.total-panel .form-field {
    min-height: 20px;
}

.words-panel {
    min-height: 68px;
}

.questionnaire-panel .form-field,
.reference-panel .form-field {
    min-height: 23.5px;
}

.subject-panel .form-field:first-child {
    min-height: 68px;
}

.subject-panel .form-field:last-child {
    min-height: 70px;
}

.voyage-panel .form-field {
    min-height: 20px;
    padding-top: 2px;
    padding-bottom: 1px;
}

.warranty-panel .form-field:first-child {
    min-height: 24px;
}

.claim-panel .form-field {
    min-height: 21px;
    padding-left: 0;
    padding-right: 0;
}
</style>
