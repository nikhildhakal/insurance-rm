<template>
    <div>
        <p class="mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">
            Photo <span class="text-red-500">*</span>
        </p>
        <div class="relative aspect-[4/3] w-full max-w-sm overflow-hidden rounded-lg border border-gray-200 bg-gray-900 dark:border-gray-700">
            <!-- Live preview is mirrored like a selfie camera; the captured photo is not. -->
            <video v-show="state === 'live'" ref="video" autoplay playsinline muted class="h-full w-full -scale-x-100 object-cover" />
            <img v-if="state === 'captured' && previewUrl" :src="previewUrl" alt="Captured photo" class="h-full w-full object-cover" />

            <div v-if="state === 'idle' || state === 'starting' || state === 'error'"
                class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-4 text-center text-xs text-gray-300">
                <Camera class="h-8 w-8 opacity-60" />
                <span v-if="state === 'starting'">Starting camera…</span>
                <span v-else-if="state === 'error'" class="text-red-300">{{ error }}</span>
                <span v-else>Camera is off</span>
            </div>
        </div>
        <canvas ref="canvas" class="hidden" />

        <div class="mt-2 flex flex-wrap gap-2">
            <AppButton v-if="state === 'live'" size="sm" :disabled="disabled" @click="capture">
                <Aperture class="h-4 w-4" /> Capture
            </AppButton>
            <AppButton v-else-if="state === 'captured'" size="sm" variant="secondary" :disabled="disabled" @click="start">
                <RefreshCw class="h-4 w-4" /> Retake
            </AppButton>
            <AppButton v-else size="sm" variant="secondary" :disabled="disabled || state === 'starting'" @click="start">
                <Camera class="h-4 w-4" /> {{ state === 'error' ? 'Try Again' : 'Start Camera' }}
            </AppButton>
        </div>
        <p v-if="errorText" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ errorText }}</p>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Aperture, Camera, RefreshCw } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'

// Small in-page camera: live preview → capture a JPEG Blob → preview with retake.
const props = defineProps({
    modelValue: { type: Blob, default: null },
    autoStart: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    errorText: { type: String, default: '' },
    maxWidth: { type: Number, default: 960 },
})
const emit = defineEmits(['update:modelValue'])

const video = ref(null)
const canvas = ref(null)
const state = ref('idle') // idle | starting | live | captured | error
const error = ref('')
const previewUrl = ref('')
let stream = null

async function start() {
    clearPhoto()
    error.value = ''
    if (!navigator.mediaDevices?.getUserMedia) {
        state.value = 'error'
        error.value = window.isSecureContext
            ? 'This browser cannot open the camera.'
            : 'The camera needs a secure (https) connection.'
        return
    }

    state.value = 'starting'
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
            audio: false,
        })
        video.value.srcObject = stream
        await video.value.play().catch(() => {})
        state.value = 'live'
    } catch (e) {
        stop()
        state.value = 'error'
        error.value = e?.name === 'NotAllowedError'
            ? 'Camera permission was denied. Allow camera access in your browser and try again.'
            : e?.name === 'NotFoundError' ? 'No camera was found on this device.' : 'Could not start the camera.'
    }
}

function capture() {
    const v = video.value
    if (!v?.videoWidth) return
    const scale = Math.min(1, props.maxWidth / v.videoWidth)
    const c = canvas.value
    c.width = Math.round(v.videoWidth * scale)
    c.height = Math.round(v.videoHeight * scale)
    c.getContext('2d').drawImage(v, 0, 0, c.width, c.height)
    c.toBlob((blob) => {
        if (!blob) return
        stop()
        previewUrl.value = URL.createObjectURL(blob)
        state.value = 'captured'
        emit('update:modelValue', blob)
    }, 'image/jpeg', 0.85)
}

function stop() {
    stream?.getTracks().forEach(t => t.stop())
    stream = null
    if (video.value) video.value.srcObject = null
}

function clearPhoto() {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = ''
    if (props.modelValue) emit('update:modelValue', null)
}

// Parent cleared the photo (e.g. after submitting): go back to idle.
watch(() => props.modelValue, (blob) => {
    if (!blob && state.value === 'captured') {
        if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
        previewUrl.value = ''
        state.value = 'idle'
    }
})

onMounted(() => { if (props.autoStart) start() })
onBeforeUnmount(() => {
    stop()
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})

defineExpose({ start, stop })
</script>
