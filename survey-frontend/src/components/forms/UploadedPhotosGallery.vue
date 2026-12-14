<template>
    <div v-if="displayPhotos.length > 0"
        class="w-full bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">

        <!-- Header -->
        <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">Uploaded Photos</h2>
        </div>

        <!-- Photos Grid -->
        <div class="p-4 md:p-5">
            <div class="flex flex-wrap gap-3">
                <div v-for="doc in displayPhotos" :key="doc.id" class="relative group">
                    <div @click="openModal(doc)"
                        class="w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                        <img :src="getFileUrl(doc)" class="w-full h-full object-cover" :alt="doc.original_name"
                            @error="onImgError($event, doc)" />
                    </div>
                    <button v-if="doc.photo_metadata?.ai_flagged" type="button"
                        class="mt-1 inline-flex w-full items-center justify-center rounded-full bg-amber-500 px-2 py-1 text-[10px] font-semibold text-white shadow"
                        @click.stop="openModal(doc, 'suspicious')">
                        Suspicious
                    </button>
                    <button v-if="doc.photo_metadata?.duplicate_of" type="button"
                        class="mt-1 inline-flex w-full items-center justify-center rounded-full bg-red-500 px-2 py-1 text-[10px] font-semibold text-white shadow"
                        @click.stop="openModal(doc, 'duplicate')">
                        Duplicate
                    </button>
                    <button @click.stop="pendingDeleteId = doc.id"
                        class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-200 hover:bg-red-600 shadow-md z-10">
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Photo Modal -->
        <Teleport to="body">
            <Transition name="fade">
                <div v-if="selected"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                    @click.self="closeModal">
                    <div
                        class="relative w-full max-w-4xl max-h-[90vh] flex flex-col md:flex-row bg-gray-900 rounded-xl overflow-hidden shadow-2xl">
                        <button @click="closeModal"
                            class="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white">
                            <X class="w-5 h-5" />
                        </button>
                        <div class="flex-1 flex items-center justify-center p-6 bg-gray-950 min-h-[300px]">
                            <img :src="getFileUrl(selected)" class="max-w-full max-h-[70vh] object-contain rounded-lg"
                                :alt="selected.original_name" @error="e => e.target.style.opacity = '0.2'" />
                        </div>
                        <div class="w-full md:w-80 bg-white dark:bg-gray-900 border-t md:border-t-0 md:border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
                            <div class="p-5 space-y-5">
                                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Photo Properties</h3>
                                <div v-if="selected.photo_metadata" class="space-y-3 text-sm">
                                    <span :class="selected.photo_metadata.ai_flagged
                                        ? 'inline-flex rounded-full bg-red-100 px-2 py-1 text-red-700 dark:bg-red-950/40 dark:text-red-200'
                                        : 'inline-flex rounded-full bg-gray-100 px-2 py-1 text-gray-700 dark:bg-gray-800 dark:text-gray-200'">
                                        Edit/Modified: {{ selected.photo_metadata.ai_flagged ? 'Yes' : 'No' }}
                                    </span>
                                    <div class="space-y-1.5 text-gray-900 dark:text-gray-100">
                                        <p class="break-all">File: {{ selected.original_name }}</p>
                                        <p>Taken at: {{ selected.photo_metadata.taken_at ? formatDate(selected.photo_metadata.taken_at) : 'n/a' }}</p>
                                        <p>Camera: {{ [selected.photo_metadata.camera_make, selected.photo_metadata.camera_model].filter(Boolean).join(' ') || 'n/a' }}</p>
                                        <p>Location: {{ selected.photo_metadata.place_name || 'n/a' }}</p>
                                    </div>
                                    <div v-if="selected.photo_metadata.ai_flagged"
                                        class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-900/40 dark:bg-amber-950/30">
                                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300 mb-1">⚠ Suspicious — Missing EXIF data:</p>
                                        <ul class="space-y-0.5">
                                            <li v-for="reason in getSuspiciousReasons(selected)" :key="reason"
                                                class="text-xs text-amber-700 dark:text-amber-200">• {{ reason }}</li>
                                        </ul>
                                        <p class="mt-2 text-[11px] text-amber-600 dark:text-amber-400 leading-relaxed">
                                            Photos shared via WhatsApp/Messenger may trigger this. Upload directly from your camera or via Gmail to avoid it.
                                        </p>
                                    </div>
                                    <div v-if="selected.photo_metadata.duplicate_of"
                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 dark:border-red-900/40 dark:bg-red-950/30">
                                        <p class="text-xs font-semibold text-red-700 dark:text-red-300 mb-1">🔴 Duplicate Detected</p>
                                        <p class="text-xs text-red-600 dark:text-red-200">This photo has been used in other claims. Please verify before proceeding.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Confirm Delete -->
        <Teleport to="body">
            <div v-if="pendingDeleteId"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60">
                <div class="bg-white dark:bg-gray-900 rounded-xl p-6 shadow-xl text-center space-y-4 mx-4">
                    <p class="text-gray-900 dark:text-white font-semibold">Delete this photo?</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">This action cannot be undone.</p>
                    <div class="flex gap-3 justify-center">
                        <button @click="pendingDeleteId = null"
                            class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button @click="$emit('delete', pendingDeleteId); pendingDeleteId = null; closeModal()"
                            class="px-4 py-2 rounded-lg bg-red-500 hover:bg-red-600 text-white text-sm font-semibold">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref } from 'vue'
import { X } from 'lucide-vue-next'

defineProps({
    displayPhotos: { type: Array, default: () => [] },
})
defineEmits(['delete'])
const pendingDeleteId = ref(null)


const selected = ref(null)

const getFileUrl = (doc) => {
    if (doc?.file_url) return doc.file_url
    if (doc?.file_path) {
        const clean = doc.file_path.replace(/^storage\//, '')
        return `${import.meta.env.VITE_API_BASE_URL || window.location.origin}/storage/${clean}`
    }
    return doc?.url || ''
}

const formatDate = (d) => d ? `${formatAdDate(d)} ${new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}` : '—'

const getSuspiciousReasons = (doc) => {
    const m = doc?.photo_metadata || {}
    const reasons = []
    if (!m.camera_make) reasons.push('Make: camera manufacturer not found')
    if (!m.camera_model) reasons.push('Model: camera model not found')
    if (!m.gps_latitude && !m.gps_longitude) reasons.push('GPS: location coordinates not found')
    if (!m.taken_at) reasons.push('DateTimeOriginal: capture date not found')
    return reasons
}

const onImgError = (e, doc) => {
    const clean = doc.file_path?.replace(/^storage\//, '')
    const alt = `${window.location.origin}/storage/${clean}`
    if (e.target.src !== alt) { e.target.src = alt; return }
    e.target.style.display = 'none'
    e.target.parentElement.innerHTML = `<div class="w-full h-full flex items-center justify-center bg-gray-100 dark:bg-gray-800"><svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>`
}

const openModal = (doc) => {
    selected.value = doc
    document.body.style.overflow = 'hidden'
}

const closeModal = () => {
    selected.value = null
    document.body.style.overflow = ''
}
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