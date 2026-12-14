<template>
    <AppLayout>
        <div class="max-w-6xl mx-auto p-4 space-y-6">
            <AppCard title="Add Survey">

                <form @submit.prevent="handleSubmit" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Client Name -->
                        <AppInput
                            v-model="form.c_name"
                            label="Customer Name"
                            placeholder="Enter customer name"
                            required
                        />

                        <!-- Address -->
                        <AppInput
                            v-model="form.c_address"
                            label="Address"
                            placeholder="Enter address"
                            required
                        />

                        <!-- Phone -->
                        <AppInput
                            v-model="form.c_phone"
                            label="Phone"
                            placeholder="Enter phone number"
                            required
                        />

                        <!-- Insurer -->
                        <AppInput
                            v-model="form.insurer"
                            label="Insurer"
                            readonly
                            disabled
                            custom-class="bg-gray-100 dark:bg-gray-800"
                        />

                        <!-- Damage Select -->
                        <AppSelect
                            v-model="form.damage"
                            label="Damage"
                            :options="damageOptions"
                            required
                        />
                    </div>

                    <div class="flex justify-end pt-4">
                        <AppButton
                            type="submit"
                            variant="primary"
                            :loading="loading"
                        >
                            Add Client
                        </AppButton>
                    </div>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import AppLayout from '../../layouts/AppLayout.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppSelect from '../../components/ui/AppSelect.vue'
import AppButton from '../../components/ui/AppButton.vue'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const router = useRouter()
const auth = useAuthStore()
const loading = ref(false)

const form = reactive({
    c_name: '',
    c_address: '',
    c_phone: '',
    insurer: '', 
    damage: 'OD'
})

const damageOptions = [
    { label: 'OD', value: 'OD' },
    { label: 'TP', value: 'TP' },
    { label: 'OD & TP', value: 'OD & TP' }
]

onMounted(() => {
    if (auth.user) {
        form.insurer = auth.user.company_name
    }
})

const handleSubmit = async () => {
    loading.value = true
    try {
        await api.post('/api/clients', form)
        router.push('/general-claims')
        setTimeout(() => {
            toast.success('Customer added successfully')
        }, 100)
    } catch (error) {
        console.error('Error adding client:', error)
        toast.error(error.response?.data?.message || 'Failed to add customer')
    } finally {
        loading.value = false
    }
}
</script>
