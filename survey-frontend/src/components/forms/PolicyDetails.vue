<template>
    <div class="space-y-6">
        <!-- <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Policy Details</h2>
        </div> -->

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <AppSelect
                v-model="form.district_id"
                label="Policy Issued District:"
                :options="districtOptions"
                option-label="name"
                option-value="id"
                :placeholder="districtsLoading ? 'Loading districts…' : 'Select district'"
                :disabled="districtsLoading"
            />
            <AppInput
                v-model="form.policy_no"
                label="Policy No:"
                placeholder="Enter Policy No"
            />
            <AppInput
                v-model="form.vehicle_number"
                label="Vehicle Number:"
                placeholder="Enter Vehicle Number"
            />
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">Policy Excess</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6 border border-gray-100 dark:border-gray-800 rounded-xl bg-gray-50/50 dark:bg-gray-900/50">
                <div class="flex items-start gap-3">
                    <AppInput
                        v-model="form.policy_excess_mandatory_val"
                        nepali-number
                        label="Mandatory:"
                        placeholder="Enter Mandatory Excess"
                        class="flex-1"
                    />
                </div>
                <AppInput
                    v-model="form.policy_excess_optional"
                    nepali-number
                    label="Optional:"
                    placeholder="Enter Optional Excess"
                />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <AppInput
                v-model="form.risk_covered"
                label="Risk Covered:"
                placeholder="Enter Risk Covered"
            />
            <div class="md:col-span-1 grid grid-cols-2 gap-2">
                <AppInput
                    v-model="form.period_cover_start"
                    label="Period Cover:"
                    type="date"
                />
                <AppInput
                    v-model="form.period_cover_end"
                    label="To:"
                    type="date"
                    class="mt-0"
                />
            </div>
            <div class="flex items-end gap-2">
                <AppInput
                    v-model="form.sum_insured"
                    nepali-number
                    label="Sum Insured:"
                    placeholder="Enter Sum Insured"
                    class="flex-1"
                />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <AppInput
                v-model="form.type_of_policy"
                label="Type of Policy:"
                placeholder="Enter Type of Policy"
            />
            <AppInput
                v-model="form.date_of_incident"
                label="Date of Incident:"
                type="date"
            />
        </div>

        <AppInput
            v-model="form.remarks"
            label="Remarks"
            type="textarea"
            :rows="4"
            placeholder="Enter any remarks here..."
        />

        <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
            <AppButton
                variant="primary"
                :loading="saving"
                @click="saveDetails"
                custom-class="px-8"
            >
                Save Details
            </AppButton>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, reactive, onMounted } from 'vue'
import AppInput from '../ui/AppInput.vue'
import AppSelect from '../ui/AppSelect.vue'
import AppButton from '../ui/AppButton.vue'
import api from '../../lib/axios'
import { toast } from 'vue-sonner'

const props = defineProps({
    clientId: {
        type: [String, Number],
        required: true
    }
})
const emit = defineEmits(['saved'])

const loading = ref(false)
const saving = ref(false)
const districts = ref([])
const districtsLoading = ref(false)

const form = reactive({
    district_id: '',
    policy_no: '',
    vehicle_number: '',
    policy_excess_mandatory_val: '',
    policy_excess_optional: '',
    risk_covered: '',
    period_cover_start: '',
    period_cover_end: '',
    sum_insured: '',
    type_of_policy: '',
    date_of_incident: '',
    remarks: ''
})

const districtOptions = computed(() => districts.value.map(district => ({
    id: String(district.id),
    name: district.name,
})))

const fetchDistricts = async () => {
    districtsLoading.value = true
    try {
        const { data } = await api.get('/api/districts')
        districts.value = Array.isArray(data) ? data : []
    } catch (error) {
        console.error('Error fetching districts:', error)
        toast.error('Failed to load districts')
    } finally {
        districtsLoading.value = false
    }
}

const fetchDetails = async () => {
    loading.value = true
    try {
        const { data } = await api.get(`/api/policy-details/${props.clientId}`)
        // Format dates for input[type="date"]
        Object.keys(form).forEach(key => {
            if (data[key] !== undefined) {
                if (['period_cover_start', 'period_cover_end', 'date_of_incident'].includes(key) && data[key]) {
                    form[key] = data[key].split('T')[0]
                } else {
                    form[key] = key === 'district_id'
                        ? (data[key] !== null && data[key] !== undefined ? String(data[key]) : '')
                        : data[key]
                }
            }
        })
    } catch (error) {
        console.error('Error fetching policy details:', error)
    } finally {
        loading.value = false
    }
}

const saveDetails = async () => {
    saving.value = true
    try {
        await api.post(`/api/policy-details/${props.clientId}`, form)
        toast.success('Policy details saved successfully')
        emit('saved')
    } catch (error) {
        console.error('Error saving policy details:', error)
        toast.error(error.response?.data?.message || 'Failed to save policy details')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    fetchDistricts()
    fetchDetails()
})
</script>

<style scoped>
/* Remove default margin from label in date range if needed */
:deep(.mt-0 label) {
    margin-bottom: 0.25rem;
}
</style>
