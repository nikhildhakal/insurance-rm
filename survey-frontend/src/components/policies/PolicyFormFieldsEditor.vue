<script setup>
import AppInput from '@/components/ui/AppInput.vue'

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits(['update:modelValue'])

function updateField(index, changes) {
    emit('update:modelValue', props.modelValue.map((field, fieldIndex) => (
        fieldIndex === index ? { ...field, ...changes } : field
    )))
}
</script>

<template>
    <section v-if="modelValue.length" class="mb-5 border-b border-sky-200 pb-5 dark:border-sky-900/50">
        <p class="mb-1 text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule Text</p>
        <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
            Only fields enabled here are stored with the product and shown in generated schedules.
        </p>

        <div class="divide-y divide-gray-200 dark:divide-gray-800">
            <div v-for="(field, fieldIndex) in modelValue" :key="field.value" class="py-4 first:pt-0 last:pb-0">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ field.label }}</p>
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="field.show"
                        class="flex shrink-0 cursor-pointer items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-400"
                        @click="updateField(fieldIndex, { show: !field.show })"
                    >
                        <span>Show in schedule</span>
                        <span
                            class="relative h-6 w-11 rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2"
                            :class="field.show ? 'bg-sky-600' : 'bg-gray-300 dark:bg-gray-700'"
                            title="Show or hide this field in the schedule"
                        >
                            <span
                                class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow-sm transition-transform"
                                :class="field.show ? 'translate-x-5' : 'translate-x-0'"
                            ></span>
                        </span>
                    </button>
                </div>

                <div v-show="field.show" class="mt-3 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(180px,0.35fr)_minmax(0,1fr)]">
                    <AppInput
                        :model-value="field.title"
                        label="Schedule Title"
                        @update:model-value="updateField(fieldIndex, { title: $event })"
                    />
                    <AppInput
                        :model-value="field.content"
                        type="textarea"
                        :rows="3"
                        label="Schedule Paragraph"
                        @update:model-value="updateField(fieldIndex, { content: $event })"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
