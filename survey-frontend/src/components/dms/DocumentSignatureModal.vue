<template>
    <AppTeleport v-model="isOpen" title="Add Signature" size="md" @close="isOpen = false">
        <div class="space-y-4">

            <!-- Document label -->
            <div v-if="document" class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Document</p>
                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ document.name }}</p>
            </div>

            <!-- Tab switcher -->
            <div class="flex rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden text-sm font-medium">
                <button
                    type="button"
                    :class="[
                        'flex-1 flex items-center justify-center gap-2 px-4 py-2.5 transition-colors',
                        activeTab === 'draw'
                            ? 'bg-indigo-600 text-white'
                            : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800',
                    ]"
                    @click="switchTab('draw')">
                    <PenLine class="w-4 h-4" />
                    Draw Signature
                </button>
                <button
                    type="button"
                    :class="[
                        'flex-1 flex items-center justify-center gap-2 px-4 py-2.5 transition-colors border-l border-gray-200 dark:border-gray-700',
                        activeTab === 'upload'
                            ? 'bg-indigo-600 text-white'
                            : 'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800',
                    ]"
                    @click="switchTab('upload')">
                    <Upload class="w-4 h-4" />
                    Upload File
                </button>
            </div>

            <!-- Draw tab -->
            <div v-if="activeTab === 'draw'" class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">
                        Sign in the area below
                    </label>
                    <button
                        type="button"
                        @click="clearCanvas"
                        class="flex items-center gap-1 text-xs text-gray-400 hover:text-red-500 transition-colors">
                        <Eraser class="w-3.5 h-3.5" />
                        Clear
                    </button>
                </div>

                <div class="relative rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-950 overflow-hidden">
                    <canvas
                        ref="canvasRef"
                        class="w-full touch-none block"
                        style="height: 200px;"
                        @pointerdown="onPointerDown"
                        @pointermove="onPointerMove"
                        @pointerup="onPointerUp"
                        @pointerleave="onPointerUp" />
                    <p
                        v-if="isEmpty"
                        class="absolute inset-0 flex items-center justify-center text-sm text-gray-300 dark:text-gray-600 pointer-events-none select-none">
                        Draw your signature here
                    </p>
                </div>

                <!-- Pen color & size -->
                <div class="flex items-center gap-4 pt-1">
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-gray-500 dark:text-gray-400">Color</label>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="color in penColors"
                                :key="color"
                                type="button"
                                :style="{ background: color }"
                                :class="[
                                    'w-5 h-5 rounded-full border-2 transition-all',
                                    penColor === color ? 'border-indigo-500 scale-110' : 'border-transparent',
                                ]"
                                @click="penColor = color" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2 ml-auto">
                        <label class="text-xs text-gray-500 dark:text-gray-400">Size</label>
                        <input
                            v-model.number="penSize"
                            type="range"
                            min="1"
                            max="6"
                            step="0.5"
                            class="w-20 accent-indigo-600" />
                    </div>
                </div>
            </div>

            <!-- Upload tab -->
            <div v-if="activeTab === 'upload'" class="space-y-2">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    Upload a signature image (PNG, JPG, SVG)
                </label>
                <label
                    class="flex flex-col items-center justify-center gap-3 w-full rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-4 py-10 cursor-pointer hover:border-indigo-400 hover:bg-indigo-50/50 dark:hover:bg-indigo-900/10 transition">
                    <template v-if="uploadPreview">
                        <img :src="uploadPreview" alt="Signature preview" class="max-h-28 object-contain" />
                        <span class="text-xs text-gray-500">{{ uploadFile?.name }}</span>
                    </template>
                    <template v-else>
                        <Upload class="w-8 h-8 text-gray-300 dark:text-gray-600" />
                        <div class="text-center">
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Click to upload signature</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">PNG, JPG or SVG · max 5MB</p>
                        </div>
                    </template>
                    <input
                        :key="fileInputKey"
                        type="file"
                        accept="image/png,image/jpeg,image/svg+xml"
                        class="hidden"
                        @change="handleFileUpload" />
                </label>
                <button
                    v-if="uploadPreview"
                    type="button"
                    @click="clearUpload"
                    class="flex items-center gap-1 text-xs text-gray-400 hover:text-red-500 transition-colors">
                    <Eraser class="w-3.5 h-3.5" /> Clear
                </button>
            </div>

            <!-- Remarks -->
            <div class="space-y-1.5">
                <label class="text-sm font-medium">Remarks</label>
                <textarea
                    v-model="remarks"
                    rows="3"
                    placeholder="Optional remarks for this signature"
                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
            </div>

            <p v-if="error" class="text-sm text-red-500">{{ error }}</p>
        </div>

        <template #footer>
            <AppButton variant="secondary" @click="isOpen = false">Cancel</AppButton>
            <AppButton variant="primary" :loading="saving" @click="submit">
                <PenLine class="w-4 h-4" /> Submit Signature
            </AppButton>
        </template>
    </AppTeleport>
</template>

<script setup>
import { ref, computed, watch, nextTick, onBeforeUnmount } from 'vue'
import { PenLine, Upload, Eraser } from 'lucide-vue-next'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

// ---------------------------------------------------------------------------
// Props / Emits
// ---------------------------------------------------------------------------
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    document:   { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'signed'])

const isOpen = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val),
})

// ---------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------
const activeTab    = ref('draw')
const remarks      = ref('')
const error        = ref('')
const saving       = ref(false)
const fileInputKey = ref(0)

// --- Draw ---
const canvasRef = ref(null)
const isEmpty   = ref(true)
const penColor  = ref('#1e1e1e')
const penSize   = ref(2.5)
const penColors = ['#1e1e1e', '#1d4ed8', '#dc2626']
let isDrawing   = false
let lastX       = 0
let lastY       = 0
let ctx         = null

// --- Upload ---
const uploadFile    = ref(null)
const uploadPreview = ref(null)

// ---------------------------------------------------------------------------
// Canvas setup — reinitialise whenever modal opens on the draw tab
// ---------------------------------------------------------------------------
watch(() => props.modelValue, async (open) => {
    if (!open) return
    resetState()
    if (activeTab.value === 'draw') {
        await nextTick()
        initCanvas()
    }
})

watch(activeTab, async (tab) => {
    if (tab === 'draw') {
        await nextTick()
        initCanvas()
    }
})

const initCanvas = () => {
    const canvas = canvasRef.value
    if (!canvas) return
    // Match physical pixel size to CSS size for sharpness
    const rect = canvas.getBoundingClientRect()
    canvas.width  = rect.width  * window.devicePixelRatio
    canvas.height = rect.height * window.devicePixelRatio
    ctx = canvas.getContext('2d')
    ctx.scale(window.devicePixelRatio, window.devicePixelRatio)
    ctx.lineCap   = 'round'
    ctx.lineJoin  = 'round'
    ctx.clearRect(0, 0, canvas.width, canvas.height)
    isEmpty.value = true
}

// ---------------------------------------------------------------------------
// Draw handlers
// ---------------------------------------------------------------------------
const getPos = (e) => {
    const rect = canvasRef.value.getBoundingClientRect()
    const src  = e.touches ? e.touches[0] : e
    return [src.clientX - rect.left, src.clientY - rect.top]
}

const onPointerDown = (e) => {
    canvasRef.value.setPointerCapture(e.pointerId)
    isDrawing = true;
    [lastX, lastY] = getPos(e)
}

const onPointerMove = (e) => {
    if (!isDrawing || !ctx) return
    const [x, y] = getPos(e)
    ctx.beginPath()
    ctx.strokeStyle = penColor.value
    ctx.lineWidth   = penSize.value
    ctx.moveTo(lastX, lastY)
    ctx.lineTo(x, y)
    ctx.stroke()
    lastX = x
    lastY = y
    isEmpty.value = false
}

const onPointerUp = () => { isDrawing = false }

const clearCanvas = () => {
    if (!ctx || !canvasRef.value) return
    ctx.clearRect(0, 0, canvasRef.value.width, canvasRef.value.height)
    isEmpty.value = true
}

// ---------------------------------------------------------------------------
// Upload handlers
// ---------------------------------------------------------------------------
const handleFileUpload = (e) => {
    const file = e.target.files?.[0]
    if (!file) return
    if (file.size > 5 * 1024 * 1024) {
        error.value = 'File must be under 5MB.'
        return
    }
    uploadFile.value    = file
    uploadPreview.value = URL.createObjectURL(file)
    error.value         = ''
}

const clearUpload = () => {
    uploadFile.value    = null
    uploadPreview.value = null
    fileInputKey.value += 1
}

// ---------------------------------------------------------------------------
// Tab switch
// ---------------------------------------------------------------------------
const switchTab = (tab) => {
    activeTab.value = tab
    error.value     = ''
}

// ---------------------------------------------------------------------------
// Reset
// ---------------------------------------------------------------------------
const resetState = () => {
    activeTab.value    = 'draw'
    remarks.value      = ''
    error.value        = ''
    uploadFile.value   = null
    uploadPreview.value = null
    fileInputKey.value += 1
    isEmpty.value      = true
    isDrawing          = false
}

onBeforeUnmount(() => {
    if (uploadPreview.value) URL.revokeObjectURL(uploadPreview.value)
})

// ---------------------------------------------------------------------------
// Submit
// ---------------------------------------------------------------------------
const submit = async () => {
    error.value = ''

    // Validate
    if (activeTab.value === 'draw' && isEmpty.value) {
        error.value = 'Please draw your signature before submitting.'
        return
    }
    if (activeTab.value === 'upload' && !uploadFile.value) {
        error.value = 'Please upload a signature image before submitting.'
        return
    }

    saving.value = true
    try {
        const payload = new FormData()
        payload.append('remarks', remarks.value.trim())

        if (activeTab.value === 'draw') {
            // Export canvas as PNG blob
            const blob = await new Promise((resolve) =>
                canvasRef.value.toBlob(resolve, 'image/png')
            )
            payload.append('signature', blob, 'signature.png')
            payload.append('signature_type', 'drawn')
        } else {
            payload.append('signature', uploadFile.value)
            payload.append('signature_type', 'uploaded')
        }

        const key = props.document?.public_id || props.document?.id
        const { data } = await api.post(
            `/api/document-management/documents/${key}/signature`,
            payload
        )

        emit('signed', data?.document || data)
        isOpen.value = false
        toast.success('Signature submitted successfully')
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to submit signature'
        toast.error(error.value)
    } finally {
        saving.value = false
    }
}
</script>