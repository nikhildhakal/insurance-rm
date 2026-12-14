<template>
    <Teleport to="body">
        <div v-if="modelValue" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4">
            <form class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-800 dark:bg-gray-900" @submit.prevent="submit">
                <div class="flex justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold">Report Issue / Help</h2>
                        <p class="text-sm text-gray-500">This goes to VolcusSoft central support.</p>
                    </div>
                    <button type="button" class="cursor-pointer rounded-lg px-2 py-1" @click="$emit('update:modelValue', false)">x</button>
                </div>
                <div v-if="success" class="mt-4 rounded-xl border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ success }}</div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-medium">Issue Type
                        <select v-model="form.issue_type" class="mt-1 w-full cursor-pointer rounded-xl border border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                            <option value="bug">Bug</option>
                            <option value="feature">Feature</option>
                            <option value="question">Question</option>
                            <option value="other">Other</option>
                        </select>
                    </label>
                    <label class="text-sm font-medium">Subject
                        <input v-model.trim="form.subject" required maxlength="150" class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800" />
                    </label>
                </div>
                <label class="mt-4 block text-sm font-medium">Description
                    <textarea v-model.trim="form.description" required maxlength="5000" rows="5" class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800" />
                </label>
                <label class="mt-4 block text-sm font-medium">Screenshot
                    <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFileChange" />
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <button type="button" class="cursor-pointer rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" @click="fileInput?.click()">
                            Choose file
                        </button>
                        <span class="text-xs text-gray-500">
                            {{ form.screenshot?.name || 'No file chosen' }}
                        </span>
                    </div>
                </label>
                <p v-if="error" class="mt-3 text-sm text-red-600">{{ error }}</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="cursor-pointer rounded-xl border border-gray-300 px-4 py-2 text-sm dark:border-gray-700" @click="$emit('update:modelValue', false)">Cancel</button>
                    <button :disabled="loading" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{{ loading ? 'Sending...' : 'Send' }}</button>
                </div>
            </form>
        </div>
    </Teleport>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { supportService } from '@/services/supportService'

defineProps({ modelValue: { type: Boolean, default: false } })
const emit = defineEmits(['update:modelValue', 'submitted'])
const loading = ref(false)
const error = ref('')
const success = ref('')
const form = reactive({ issue_type: 'bug', subject: '', description: '', screenshot: null })
const fileInput = ref(null)

const onFileChange = (event) => {
    form.screenshot = event.target.files?.[0] || null
}

const browserInfo = () => ({
    userAgent: navigator.userAgent,
    language: navigator.language,
    platform: navigator.platform,
    screen: `${screen.width}x${screen.height}`,
})

const submit = async () => {
    loading.value = true
    error.value = ''
    success.value = ''
    try {
        const res = await supportService.create({ ...form, browser_info: browserInfo(), page_url: window.location.href })
        const ticketNumber = res.data?.ticket_number || res.data?.data?.ticket_number
        success.value = ticketNumber ? `Ticket submitted: ${ticketNumber}` : 'Ticket submitted.'
        form.subject = ''
        form.description = ''
        form.screenshot = null
        if (fileInput.value) fileInput.value.value = ''
        emit('submitted', res.data)
        emit('update:modelValue', false)
    } catch (e) {
        error.value = e.response?.data?.message || 'Could not submit support ticket.'
    } finally {
        loading.value = false
    }
}
</script>
