<script setup>
import { Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    notes: {
        type: String,
        default: '',
    },
})

const emit = defineEmits(['update:modelValue', 'update:notes'])

function addRow() {
    emit('update:modelValue', [...props.modelValue, { sn: '', question: '', answer: '' }])
}

function updateRow(index, changes) {
    emit('update:modelValue', props.modelValue.map((row, rowIndex) => (
        rowIndex === index ? { ...row, ...changes } : row
    )))
}

function removeRow(index) {
    emit('update:modelValue', props.modelValue.filter((_, rowIndex) => rowIndex !== index))
}
</script>

<template>
    <section class="mb-5 border-b border-sky-200 pb-5 dark:border-sky-900/50">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule 5 Questionnaire</p>
            <AppButton type="button" variant="secondary" size="sm" @click="addRow">Add Row</AppButton>
        </div>

        <div v-if="modelValue.length" class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
            <table class="w-full table-fixed border-collapse bg-white text-sm dark:bg-gray-900">
                <colgroup>
                    <col class="w-20" />
                    <col class="w-[48%]" />
                    <col />
                    <col class="w-14" />
                </colgroup>
                <thead class="bg-gray-100 text-xs uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="border-b px-2 py-2 text-left dark:border-gray-700">SN</th>
                        <th class="border-b px-2 py-2 text-left dark:border-gray-700">Question</th>
                        <th class="border-b px-2 py-2 text-left dark:border-gray-700">Answer</th>
                        <th class="border-b px-2 py-2 text-right dark:border-gray-700">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, index) in modelValue" :key="index" class="align-top even:bg-gray-50 dark:even:bg-gray-800/30">
                        <td class="border-b p-1 dark:border-gray-800">
                            <AppInput
                                :model-value="row.sn"
                                aria-label="Question serial number"
                                @update:model-value="updateRow(index, { sn: $event })"
                            />
                        </td>
                        <td class="border-b p-1 dark:border-gray-800">
                            <AppInput
                                :model-value="row.question"
                                type="textarea"
                                :rows="3"
                                aria-label="Question"
                                @update:model-value="updateRow(index, { question: $event })"
                            />
                        </td>
                        <td class="border-b p-1 dark:border-gray-800">
                            <AppInput
                                :model-value="row.answer"
                                type="textarea"
                                :rows="3"
                                aria-label="Answer"
                                @update:model-value="updateRow(index, { answer: $event })"
                            />
                        </td>
                        <td class="border-b p-1 text-right dark:border-gray-800">
                            <AppButton type="button" variant="icon-danger" title="Remove row" @click="removeRow(index)">
                                <Trash2 class="h-4 w-4" />
                            </AppButton>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="text-sm text-gray-500 dark:text-gray-400">No questionnaire rows added.</p>

        <div class="mt-5">
            <AppInput
                :model-value="notes"
                type="textarea"
                :rows="4"
                label="Schedule 5 Notes"
                @update:model-value="emit('update:notes', $event)"
            />
        </div>
    </section>
</template>
