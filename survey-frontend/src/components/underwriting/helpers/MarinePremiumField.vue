<template>
    <div :class="['premium-field', { 'is-bold': bold, 'has-border-bottom': hasBorderBottom }]">
        <span>{{ label }}</span>
        <span class="premium-space">{{ rate ? formatNumber(rate) + ' %' : ''}}</span>
        <span class="premium-space text-right">{{ value }}</span>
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
    label: { type: String, required: true },
    rate: { type: [String, Number], default: '' },
    value: { type: [String, Number], default: '' },
    bold: { type: Boolean, default: false },
    hasBorderBottom: { type: Boolean, default: false },
})
</script>
<style scoped>
.text-right {
    text-align: right;
}
</style>
