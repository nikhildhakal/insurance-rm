<template>
    <AppLayout>
        <div class="mx-auto max-w-[1400px] p-4">
            <AppCard title="Add Knock for Knock">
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
    claim_type: 'Knock for Knock',
    c_address: '',
    c_phone: '',
    insurer: 'Nepal Insurance Company Ltd.',
    damage: 'OD',
})

const insurerOptions = [
    { label: 'Nepal Insurance Company Ltd.', value: 'Nepal Insurance Company Ltd.' },
    { label: 'The Oriental Insurance Company Ltd.', value: 'The Oriental Insurance Company Ltd.' },
    { label: 'National Insurance Company Ltd.', value: 'National Insurance Company Ltd.' },
    { label: 'Himalayan Everest Company Ltd.', value: 'Himalayan Everest Company Ltd.' },
    { label: 'United Ajod Insurance Limited', value: 'United Ajod Insurance Limited' },
    { label: 'Siddharta Premier Insurance Company Ltd.', value: 'Siddharta Premier Insurance Company Ltd.' },
    { label: 'Neco Insurance Ltd.', value: 'Neco Insurance Ltd.' },
    { label: 'Sagarmatha Lumbini Insurance Company Ltd.', value: 'Sagarmatha Lumbini Insurance Company Ltd.' },
    { label: 'Prabhu Insurance Ltd.', value: 'Prabhu Insurance Ltd.' },
    { label: 'Shikhar Insurance Company Ltd.', value: 'Shikhar Insurance Company Ltd.' },
    { label: 'NLG Insurance Ltd.', value: 'NLG Insurance Ltd.' },
    { label: 'Rastriya Bima Company Ltd.', value: 'Rastriya Bima Company Ltd.' },
    { label: 'Sanima GIC Insurance Ltd.', value: 'Sanima GIC Insurance Ltd.' },
    { label: 'IGI Prudential Insurance Ltd.', value: 'IGI Prudential Insurance Ltd.' },
    { label: 'Nepal Re-Insurance Company Ltd.', value: 'Nepal Re-Insurance Company Ltd.' },
    { label: 'Himalayan Re-Insurance Company Ltd.', value: 'Himalayan Re-Insurance Company Ltd.' },
    { label: 'Nepal Micro Insurance Company Ltd.', value: 'Nepal Micro Insurance Company Ltd.' },
    { label: 'Protective Insurance Company Ltd.', value: 'Protective Insurance Company Ltd.' },
    { label: 'Star Micro Insurance Company Ltd.', value: 'Star Micro Insurance Company Ltd.' },
    { label: 'Trust Micro Insurance', value: 'Trust Micro Insurance' },
]

const damageOptions = [
    { label: 'OD', value: 'OD' },
    { label: 'TP', value: 'TP' },
    { label: 'OD & TP', value: 'OD & TP' },
]

const handleSubmit = async () => {
    loading.value = true
    try {
        await api.post('/api/clients', {
            c_name: form.c_name,
            c_address: form.c_address,
            c_phone: form.c_phone,
            insurer: form.insurer,
            damage: form.damage,
            sub_type: 'knock_for_knock',
        })
        toast.success('Knock-for-knock customer added successfully')
        router.push('/general-claims?type=knock_for_knock')
    } catch (error) {
        console.error('Failed to add knock-for-knock client:', error)
        toast.error(error.response?.data?.message || 'Failed to add knock-for-knock customer')
    } finally {
        loading.value = false
    }
}
</script>
