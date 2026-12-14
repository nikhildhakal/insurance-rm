<template>
    <div class="flex items-center gap-2">
        <a v-if="photo" :href="photo" target="_blank" rel="noopener" title="Open photo">
            <img :src="photo" alt="" class="h-8 w-8 rounded object-cover ring-1 ring-gray-200 dark:ring-gray-700" />
        </a>
        <div>
            <p class="font-medium tabular-nums text-gray-800 dark:text-gray-100">{{ time || '—' }}</p>
            <a v-if="lat != null && lng != null" :href="`https://www.google.com/maps?q=${lat},${lng}`" target="_blank" rel="noopener"
                class="inline-flex items-center gap-0.5 text-[11px] text-indigo-600 hover:underline dark:text-indigo-400">
                <MapPin class="h-3 w-3" /> Map
            </a>
        </div>
    </div>
</template>

<script setup>
import { MapPin } from 'lucide-vue-next'

// One side (check in or check out) of an attendance row: time, photo thumbnail, map link.
defineProps({
    time: { type: String, default: null },
    photo: { type: String, default: null },
    lat: { type: [String, Number], default: null },
    lng: { type: [String, Number], default: null },
})
</script>
