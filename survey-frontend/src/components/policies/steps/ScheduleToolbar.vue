<script setup>
import { Download } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import { SCHEDULE_LANGUAGE_OPTIONS } from '@/lib/scheduleLanguage'

defineProps({
    downloadKey: { type: String, required: true },
    downloadingSchedule: { type: String, default: '' },
    language: { type: String, default: 'ne' },
    showLanguage: { type: Boolean, default: true },
})

const emit = defineEmits(['download', 'update:language'])
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <AppButton
            type="button"
            variant="primary"
            size="sm"
            :loading="downloadingSchedule === downloadKey"
            :disabled="!!downloadingSchedule && downloadingSchedule !== downloadKey"
            @click="emit('download', downloadKey)"
        >
            <span>{{ downloadingSchedule === downloadKey ? 'Downloading...' : 'Download PDF' }}</span>
            <Download class="h-4 w-4" />
        </AppButton>
        <div
            v-if="showLanguage"
            class="flex w-fit gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-900"
            role="group"
            aria-label="Schedule language"
        >
            <button
                v-for="option in SCHEDULE_LANGUAGE_OPTIONS"
                :key="option.value"
                type="button"
                class="rounded-md px-3 py-1 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-60"
                :class="language === option.value
                    ? 'bg-white text-sky-700 shadow-sm dark:bg-gray-800 dark:text-sky-300'
                    : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                :aria-pressed="language === option.value"
                :disabled="!!downloadingSchedule"
                @click="emit('update:language', option.value)"
            >
                {{ option.label }}
            </button>
        </div>
    </div>
</template>
