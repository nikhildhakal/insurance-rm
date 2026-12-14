<template>
    <div>
        <div class="grid grid-cols-2 gap-3">
            <AppInput :model-value="display(modelValue?.latitude)" label="Latitude" required readonly
                :placeholder="locating ? 'Locating…' : ''" :error="errorText" />
            <AppInput :model-value="display(modelValue?.longitude)" label="Longitude" required readonly
                :placeholder="locating ? 'Locating…' : ''" />
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
            <span v-if="locating" class="text-gray-500">Getting your location…</span>
            <span v-else-if="error" class="text-red-600 dark:text-red-400">{{ error }}</span>
            <span v-else-if="modelValue?.accuracy" class="text-gray-500">Accurate to about {{ Math.round(modelValue.accuracy) }} m</span>
            <a v-if="mapUrl" :href="mapUrl" target="_blank" rel="noopener" class="text-indigo-600 hover:underline dark:text-indigo-400">View on map</a>
            <button type="button" class="inline-flex items-center gap-1 text-indigo-600 hover:underline disabled:opacity-50 dark:text-indigo-400"
                :disabled="locating || disabled" @click="locate">
                <LocateFixed class="h-3.5 w-3.5" /> Refresh
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { LocateFixed } from 'lucide-vue-next'
import AppInput from '@/components/ui/AppInput.vue'
import { gpsManager } from '@/services/gpsPermissionManager'

// Read-only latitude/longitude filled from the device location (browser or Capacitor).
const props = defineProps({
    modelValue: { type: Object, default: null }, // { latitude, longitude, accuracy }
    autoLocate: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
    errorText: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])

const locating = ref(false)
const error = ref('')

const display = (v) => (v == null ? '' : Number(v).toFixed(7))
const mapUrl = computed(() => (props.modelValue
    ? `https://www.google.com/maps?q=${props.modelValue.latitude},${props.modelValue.longitude}` : ''))

async function locate() {
    locating.value = true
    error.value = ''
    try {
        const pos = await gpsManager.getLocation({ timeout: 15000, enableHighAccuracy: true, maximumAge: 0 })
        if (!pos) {
            error.value = 'Could not get your location. Turn on location and allow access, then tap Refresh.'
            emit('update:modelValue', null)
            return
        }
        emit('update:modelValue', { latitude: pos.latitude, longitude: pos.longitude, accuracy: pos.accuracy ?? null })
    } finally {
        locating.value = false
    }
}

onMounted(() => { if (props.autoLocate) locate() })

defineExpose({ locate })
</script>
