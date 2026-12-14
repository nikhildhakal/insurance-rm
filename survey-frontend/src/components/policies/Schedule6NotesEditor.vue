<script setup>
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { schedule6NoteMarker, schedule6NotesForDisplay } from '@/components/policies/data/schedule6Notes'

const props = defineProps({
    modelValue: {
        type: [Array, String],
        default: undefined,
    },
})

const emit = defineEmits(['update:modelValue'])

const notes = computed(() => schedule6NotesForDisplay(props.modelValue))

function updateNote(index, value) {
    const nextNotes = [...notes.value]
    nextNotes[index] = value
    emit('update:modelValue', nextNotes)
}

function addNote() {
    emit('update:modelValue', [...notes.value, ''])
}

function removeNote(index) {
    emit('update:modelValue', notes.value.filter((_, noteIndex) => noteIndex !== index))
}
</script>

<template>
    <section class="mb-5 border-b border-sky-200 pb-5 dark:border-sky-900/50">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule 6 Notes (द्रष्टव्य:)</p>
            <AppButton type="button" variant="secondary" size="sm" @click="addNote">Add Note</AppButton>
        </div>
        <div v-if="notes.length" class="space-y-3">
            <div v-for="(note, index) in notes" :key="index" class="grid grid-cols-[auto_1fr_auto] items-end gap-2">
                <span class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">({{ schedule6NoteMarker(index) }})</span>
                <AppInput
                    :model-value="note"
                    type="textarea"
                    :rows="3"
                    :label="`Note ${index + 1}`"
                    @update:model-value="updateNote(index, $event)"
                />
                <AppButton type="button" variant="danger" @click="removeNote(index)">Remove</AppButton>
            </div>
        </div>
        <p v-else class="text-sm text-gray-500 dark:text-gray-400">No notes added.</p>
    </section>
</template>
