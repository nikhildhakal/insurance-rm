<template>
    <AppLayout>
        <div class="mx-auto max-w-[1400px] p-4">
            <AppCard title="Add Auto Plus">
                <form class="space-y-8" @submit.prevent="handleSubmit">
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <AppInput
                            v-model="form.c_name"
                            label="Customer Name"
                            placeholder="Enter customer name"
                            required
                            size="lg"
                        />

                        <AppInput
                            v-model="form.claim_type"
                            label="Claim Type"
                            readonly
                            disabled
                            size="lg"
                            input-class="bg-gray-100 dark:bg-gray-800"
                        />

                        <AppInput
                            v-model="form.c_address"
                            label="Address"
                            placeholder="Enter address"
                            required
                            size="lg"
                        />

                        <AppInput
                            v-model="form.c_phone"
                            label="Phone"
                            placeholder="Enter phone number"
                            required
                            size="lg"
                        />

                        <AppSelect
                            v-model="form.insurer"
                            label="Insurer"
                            :options="insurerOptions"
                            placeholder="Select insurer"
                            required
                            size="lg"
                        />

                        <AppSelect
                            v-model="form.damage"
                            label="Damage"
                            :options="damageOptions"
                            required
                            size="lg"
                        />
                    </div>

                    <div class="flex justify-end">
                        <AppButton type="submit" variant="primary" :loading="loading">
                            Add Client
                        </AppButton>
                    </div>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import api from '../../lib/axios'
import AppLayout from '../../layouts/AppLayout.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppSelect from '../../components/ui/AppSelect.vue'
import AppButton from '../../components/ui/AppButton.vue'

const router = useRouter()
const loading = ref(false)
const form = reactive({
    c_name: '',
    claim_type: 'Auto Plus',
    c_address: '',
    c_phone: '',
    insurer: '',
    damage: ''
})

const insurerOptions = [
    { label: 'Insurer 1', value: 'Insurer 1' },
    { label: 'Insurer 2', value: 'Insurer 2' }
]
const damageOptions = [
    { label: 'OD', value: 'OD' },
    { label: 'TP', value: 'TP' },
    { label: 'OD & TP', value: 'OD & TP' }
]

const handleSubmit = async () => {
    loading.value = true
    try {
        await api.post('/api/clients', {
            ...form,
            sub_type: 'auto_plus'
        })
        toast.success('Auto Plus customer added successfully')
        router.push('/general-claims?type=auto_plus')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to add customer')
    } finally {
        loading.value = false
    }
}
</script>
