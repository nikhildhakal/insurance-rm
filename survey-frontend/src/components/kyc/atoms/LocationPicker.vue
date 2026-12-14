<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const props = defineProps({
    modelValue: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
    // View mode: changes stay in a draft until "Save changes" is clicked.
    saveable: { type: Boolean, default: false },
    buttonLabel: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue', 'save'])
const open = ref(false), query = ref(''), loading = ref(false), error = ref('')
const mapEl = ref(null)
let map, marker, L
const draft = ref({})
const current = computed(() => props.saveable ? draft.value : props.modelValue)
const pinKey = (v) => [v.latitude, v.longitude].map(n => Number(n || 0).toFixed(7)).join()
const changed = computed(() => props.saveable && pinKey(draft.value) !== pinKey(props.modelValue))
const coordinates = computed(() => props.modelValue.latitude && props.modelValue.longitude
    ? `${Number(props.modelValue.latitude).toFixed(7)}, ${Number(props.modelValue.longitude).toFixed(7)}` : '')

function update(value) {
    if (props.saveable) draft.value = { ...draft.value, ...value }
    else emit('update:modelValue', { ...props.modelValue, ...value })
}
function save() { emit('save', { ...draft.value }); close() }
function loadLeaflet() {
    return new Promise((resolve, reject) => {
        if (window.L) return resolve(window.L)
        const script = document.createElement('script')
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
        script.onload = () => resolve(window.L)
        script.onerror = reject
        document.head.appendChild(script)
        const link = document.createElement('link')
        link.rel = 'stylesheet'; link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'
        document.head.appendChild(link)
    })
}
function setMarker(lat, lon, extra = {}) {
    if (!map) return
    if (marker) marker.setLatLng([lat, lon])
    else marker = L.marker([lat, lon], { draggable: true }).addTo(map).on('dragend', e => {
        const p = e.target.getLatLng(); update({ latitude: Number(p.lat.toFixed(7)), longitude: Number(p.lng.toFixed(7)) })
    })
    map.setView([lat, lon], Math.max(map.getZoom(), 15))
    // Leaflet returns long decimals; keep the 7 places the database stores.
    update({ latitude: Number(lat.toFixed(7)), longitude: Number(lon.toFixed(7)), ...extra })
}
async function search() {
    if (!query.value.trim()) return
    loading.value = true; error.value = ''
    try {
        const parts = query.value.split(',').map(v => v.trim()).filter(Boolean)
        let data = []
        for (let i = 0; i < parts.length && !data.length; i++) {
            const q = parts.slice(i).join(', ') + ', Nepal'
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=np&q=${encodeURIComponent(q)}`, { headers: { 'Accept-Language': 'en' } })
            data = await res.json()
        }
        if (!data.length) throw new Error('Location not found')
        const item = data[0]
        setMarker(Number(item.lat), Number(item.lon), { location_name: item.display_name })
    } catch (e) { error.value = e.message || 'Could not find this location' }
    finally { loading.value = false }
}
async function openPicker() {
    draft.value = { ...props.modelValue }
    open.value = true
    query.value = props.modelValue.location_name || [props.modelValue.tole, props.modelValue.branch_address, props.modelValue.local_level_name, props.modelValue.district_name, props.modelValue.province_name].filter(Boolean).join(', ')
    await nextTick()
    try {
        L = await loadLeaflet()
        const lat = Number(props.modelValue.latitude) || 27.7172, lon = Number(props.modelValue.longitude) || 85.3240
        map = L.map(mapEl.value).setView([lat, lon], props.modelValue.latitude ? 16 : 8)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map)
        map.on('click', e => setMarker(e.latlng.lat, e.latlng.lng))
        if (props.modelValue.latitude) setMarker(lat, lon)
    } catch { error.value = 'Map could not be loaded. Check your connection.' }
}
function close() { open.value = false; if (map) { map.remove(); map = null; marker = null } }
watch(open, value => { if (!value && map) close() })
onBeforeUnmount(() => { if (map) map.remove() })
</script>

<template>
    <div class="flex w-full items-end gap-3">
        <AppButton type="button" variant="primary" size="sm" class="shrink-0" :disabled="disabled" @click="openPicker">
            {{ buttonLabel || (modelValue.latitude ? 'Change map location' : 'Select on map') }}
        </AppButton>

        <div v-if="coordinates && !saveable" class="min-w-0 flex-1">
            <AppInput :model-value="coordinates" label="Coordinates" readonly />
        </div>

        <AppTeleport v-model="open" title="Select exact company location" size="xl" @close="close">
            <div class="space-y-3">
                <div class="flex gap-2">
                    <AppInput v-model="query" label="Search tole, local level, district or province" placeholder="e.g. Baneshwor, Kathmandu, Bagmati" @keyup.enter="search" />
                    <AppButton type="button" class="mt-6 shrink-0" :loading="loading" @click="search">Search</AppButton>
                </div>
                <p class="text-xs text-gray-500">Search starts with the full address and falls back to broader parts. Click or drag the pin to the exact address.</p>
                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
                <div ref="mapEl" class="h-[480px] max-h-[60vh] min-h-[320px] rounded-lg border"></div>
                <p v-if="current.location_name" class="text-xs text-gray-600 dark:text-gray-300">{{ current.location_name }}</p>
            </div>
            <template #footer>
                <AppButton v-if="changed" type="button" @click="save">Save changes</AppButton>
                <AppButton v-else type="button" :variant="saveable ? 'secondary' : 'primary'" @click="close">{{ saveable ? 'Close' : 'Use this location' }}</AppButton>
            </template>
        </AppTeleport>
    </div>
</template>
