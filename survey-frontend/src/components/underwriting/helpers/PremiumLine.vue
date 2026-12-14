<template>
    <div class="premium-line" :class="{ 'premium-line-strong': strong }">
        <span class="premium-label">{{ digits(plain ? label.replace(/\s*[:：]?\s*-?\s*$/, '') : label) }}{{ plain ? '' : '-' }}</span>
        <span class="premium-amount" :class="{ 'premium-amount-bordered': bordered }">
            <span class="currency">{{ english ? 'Rs.' : 'रु.' }}</span>
            <span class="amount-value">{{ digits(value || '................') }}</span>
        </span>
    </div>
</template>

<script setup>
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({
    label: { type: String, required: true },
    plain: { type: Boolean, default: false },
    value: { type: [String, Number], default: '' },
    strong: { type: Boolean, default: false },
    bordered: { type: Boolean, default: false },
    // English schedules: Latin digits and "Rs." instead of Devanagari digits and the rupee label.
    english: { type: Boolean, default: false },
})

const digits = (text) => (props.english ? toEnglishDigits(text) : toNepaliDigits(text))
</script>

<style scoped>
.premium-line {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 110px;
    gap: 10px;
    min-height: 17px;
    align-items: baseline;
    font-size: 13px;
}

.premium-line-strong {
    font-weight: 700;
}

.premium-amount {
    display: grid;
    grid-template-columns: 20px minmax(0, 1fr);
    column-gap: 6px;
    align-items: baseline;
}

.premium-amount-bordered {
    margin-top: 2px;
    padding-top: 2px;
    border-top: 1px solid var(--rule);
}

.currency {
    justify-self: start;
}

.amount-value {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-align: right;
    font-variant-numeric: tabular-nums;
}
</style>