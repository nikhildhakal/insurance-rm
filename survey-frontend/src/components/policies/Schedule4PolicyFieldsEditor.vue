<script setup>
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { schedule4DefaultNotes, schedule4PolicyFields } from '@/components/policies/data/schedule4PolicyFields'

const props = defineProps({
    values: {
        type: Object,
        default: () => ({}),
    },
    showLimits: {
        type: Boolean,
        default: true,
    },
    showNotes: {
        type: Boolean,
        default: true,
    },
})

const emit = defineEmits(['update-field'])

const noteRows = computed(() => {
    const notes = props.values.schedule4_notes
    if (Array.isArray(notes)) return notes
    if (typeof notes === 'string' && notes.trim()) return notes.split(/\r?\n/).filter(Boolean)
    return schedule4DefaultNotes
})

function updateNote(index, value) {
    const nextNotes = [...noteRows.value]
    nextNotes[index] = value
    emit('update-field', 'schedule4_notes', nextNotes)
}

function addNote() {
    emit('update-field', 'schedule4_notes', [...noteRows.value, ''])
}

function removeNote(index) {
    emit('update-field', 'schedule4_notes', noteRows.value.filter((_, noteIndex) => noteIndex !== index))
}
</script>

<template>
    <section class="mb-5 border-b border-sky-200 pb-5 dark:border-sky-900/50">
        <p v-if="showLimits" class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule 4 Insurance Limits</p>
        <div v-if="showLimits" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <AppInput
                v-for="field in schedule4PolicyFields"
                :key="field.value"
                :model-value="values[field.policyKey]"
                :label="field.label"
                type="number"
                @update:model-value="emit('update-field', field.policyKey, $event)"
            />
        </div>
        <div v-if="showNotes" class="space-y-3" :class="{ 'mt-5': showLimits }">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule 4 Notes (द्रष्टव्य:)</p>
                <AppButton type="button" variant="secondary" size="sm" @click="addNote">Add Note</AppButton>
            </div>
            <div v-if="noteRows.length" class="space-y-3">
                <div v-for="(note, index) in noteRows" :key="index" class="grid grid-cols-[1fr_auto] gap-2">
                    <AppInput
                        :model-value="note"
                        type="textarea"
                        :label="`Note ${index + 1}`"
                        @update:model-value="updateNote(index, $event)"
                    />
                    <AppButton type="button" variant="danger" class="self-end" @click="removeNote(index)">Remove</AppButton>
                </div>
            </div>
            <p v-else class="text-sm text-gray-500 dark:text-gray-400">No notes added.</p>
        </div>
    </section>
</template>
