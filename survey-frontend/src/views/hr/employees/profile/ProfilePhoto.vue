<template>
    <AppCard title="Profile Photo" subtitle="Shown on the employee profile and the user's account. JPG or PNG, up to 2 MB.">
        <div class="flex flex-wrap items-center gap-6">
            <img v-if="preview || employee.photo_url" :src="preview || employee.photo_url" alt="Profile photo"
                class="h-32 w-32 rounded-full object-cover ring-1 ring-gray-200 dark:ring-gray-700" />
            <div v-else class="flex h-32 w-32 items-center justify-center rounded-full bg-gray-100 text-sm text-gray-500 dark:bg-gray-800">
                No photo
            </div>

            <div v-if="canManage" class="space-y-2">
                <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="pick" />
                <div class="flex gap-2">
                    <AppButton variant="secondary" size="sm" @click="fileInput.click()">{{ employee.photo_url ? 'Change Photo' : 'Choose Photo' }}</AppButton>
                    <AppButton v-if="file" variant="success" size="sm" :loading="uploading" @click="upload">Upload</AppButton>
                </div>
                <p v-if="file" class="text-xs text-gray-500">{{ file.name }}</p>
                <p v-if="error" class="text-xs text-red-600 dark:text-red-400">{{ error }}</p>
            </div>
        </div>
    </AppCard>
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const props = defineProps({
    employee: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
})
const emit = defineEmits(['saved'])

const fileInput = ref(null)
const file = ref(null)
const preview = ref('')
const error = ref('')
const uploading = ref(false)

function clearPreview() {
    if (preview.value) URL.revokeObjectURL(preview.value)
    preview.value = ''
}

function pick(event) {
    const chosen = event.target.files?.[0]
    event.target.value = ''
    error.value = ''
    if (!chosen) return
    if (chosen.size > 2 * 1024 * 1024) {
        error.value = 'The photo must be 2 MB or smaller.'
        return
    }
    clearPreview()
    file.value = chosen
    preview.value = URL.createObjectURL(chosen)
}

async function upload() {
    uploading.value = true
    error.value = ''
    try {
        const body = new FormData()
        body.append('photo', file.value)
        const { data } = await api.post(`/api/hr/employees/${props.employee.id}/photo`, body)
        toast.success('Photo updated')
        file.value = null
        clearPreview()
        emit('saved', data)
    } catch (e) {
        error.value = e.response?.data?.errors?.photo?.[0] || e.response?.data?.message || 'Failed to upload photo'
    } finally {
        uploading.value = false
    }
}

onBeforeUnmount(clearPreview)
</script>
