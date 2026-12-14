<template>
    <div class="space-y-6 p-4">
        <!-- ── Main Form ── -->
        <AppForm submit-label="Save Details" :loading="saving" :disabled="fetching" :columns="1" max-width="full"
            @submit="handleSubmit" @cancel="handleReset">
            <template #fields>
                <!-- Remarks -->
                <div class="col-span-full">
                    <AppInput v-model="form.remarks" type="textarea" label="Remarks" :rows="4"
                        :error="errors.remarks" />
                </div>
            </template>

            <template #submit-icon>
                <Save class="w-3.5 h-3.5" />
            </template>

            <template #footer-actions>
                <AppButton type="button" variant="danger" size="md" :disabled="fetching || saving"
                    @click="handleDelete">
                    Delete
                </AppButton>
            </template>

            <template #cancel-label>Reset</template>
        </AppForm>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { Save } from 'lucide-vue-next'
import AppForm from '@/components/ui/AppForm.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

// ─── Props ─────────────────────────────────────────────────────────────────────
const props = defineProps({
    claimId: { type: [String, Number], required: true },
})
const emit = defineEmits(['saved'])

// ─── State ─────────────────────────────────────────────────────────────────────
const fetching = ref(false)
const saving = ref(false)
const errors = ref({})

// ─── Main form ─────────────────────────────────────────────────────────────────
const form = reactive({
    remarks: '',
})

// ─── Submit ────────────────────────────────────────────────────────────────────
const fetchDetails = async () => {
    fetching.value = true
    try {
        const { data } = await api.get(`/api/executive-summary/${props.claimId}`)
        form.remarks = data?.remarks || ''
    } catch (e) {
        console.error('Error fetching executive summary:', e)
    } finally {
        fetching.value = false
    }
}

const handleSubmit = async () => {
    errors.value = {}
    saving.value = true

    try {
        await api.post(`/api/executive-summary/${props.claimId}`, { remarks: form.remarks })
        toast.success('Executive summary saved successfully')
        emit('saved')
    } catch (e) {
        if (e.response?.data?.errors) {
            errors.value = e.response.data.errors
        } else {
            errors.value.general = 'Failed to save remarks. Please try again.'
        }
        toast.error(e.response?.data?.message || 'Failed to save executive summary')
    } finally {
        saving.value = false
    }
}

const handleDelete = async () => {
    const ok = confirm('Delete executive summary?')
    if (!ok) return

    saving.value = true
    try {
        await api.delete(`/api/executive-summary/${props.claimId}`)
        form.remarks = ''
        toast.success('Executive summary deleted successfully')
        emit('saved')
    } catch (e) {
        console.error('Error deleting executive summary:', e)
        toast.error(e.response?.data?.message || 'Failed to delete executive summary')
    } finally {
        saving.value = false
    }
}

const handleReset = () => {
    errors.value = {}
    form.remarks = ''
}

onMounted(() => {
    fetchDetails()
})
</script>
