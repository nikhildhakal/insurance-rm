<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="visible" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                @click.self="$emit('close')">
                <div
                    class="relative w-full max-w-4xl max-h-[90vh] bg-white dark:bg-gray-900 rounded-2xl overflow-y-auto shadow-2xl">

                    <!-- Close button -->
                    <button @click="$emit('close')"
                        class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 flex items-center justify-center">
                        <X class="w-5 h-5 text-gray-600 dark:text-gray-300" />
                    </button>

                    <div class="p-6">
                        <div v-if="displayPhotos.length === 0"
                            class="flex items-center justify-center h-40 text-gray-500 dark:text-gray-400 text-sm">
                            No photos have been uploaded for this claim.
                        </div>
                        <UploadedPhotosGallery v-else :display-photos="displayPhotos" @delete="handleDelete" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue'
import { X } from 'lucide-vue-next'
import UploadedPhotosGallery from './UploadedPhotosGallery.vue'
import api from '@/lib/axios'

const props = defineProps({
    visible: { type: Boolean, default: false },
    clientId: { type: [String, Number], default: null },
})
defineEmits(['close'])

const displayPhotos = ref([])

const fetchPhotos = async () => {
    if (!props.clientId) return
    try {
        const { data } = await api.get(`/api/clients/${props.clientId}/photos`)
        displayPhotos.value = data
    } catch (e) {
        console.error('Failed to load photos:', e)
    }
}

const handleDelete = async (id) => {
    try {
        await api.delete(`/api/photos/${id}`)
        displayPhotos.value = displayPhotos.value.filter(d => d.id !== id)
    } catch (e) {
        console.error('Failed to delete photo:', e)
    }
}

watch(() => props.visible, (val) => {
    if (val) fetchPhotos()
})
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>