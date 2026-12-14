<script setup>
import { ref, watch } from 'vue'
import AppSelect from './AppSelect.vue'

const model = defineModel({ type: String, default: '' })
defineProps({ label: String })

const months = [
    'Baisakh','Jestha','Ashadh','Shrawan','Bhadra','Ashwin',
    'Kartik','Mangsir','Poush','Magh','Falgun','Chaitra',
].map((m, i) => ({ value: i + 1, label: m }))

const years = Array.from({ length: 100 }, (_, i) => 2000 + i)
    .map(y => ({ value: y, label: String(y) }))

const days = Array.from({ length: 32 }, (_, i) => i + 1)
    .map(d => ({ value: d, label: String(d) }))

const year = ref('')
const month = ref('')
const day = ref('')

watch(model, (val) => {
    if (val && /^\d{4}-\d{1,2}-\d{1,2}$/.test(val)) {
        const [y, m, d] = val.split('-').map(Number)
        year.value = y; month.value = m; day.value = d
    }
}, { immediate: true })

watch([year, month, day], ([y, m, d]) => {
    if (y && m && d) {
        model.value = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`
    }
})
</script>

<template>
    <div>
        <label v-if="label" class="text-sm text-gray-500 dark:text-gray-400 mb-1 block">{{ label }}</label>
        <div class="grid grid-cols-3 gap-2">
            <AppSelect v-model="year" :options="years" placeholder="Year" />
            <AppSelect v-model="month" :options="months" placeholder="Month" />
            <AppSelect v-model="day" :options="days" placeholder="Day" />
        </div>
    </div>
</template>