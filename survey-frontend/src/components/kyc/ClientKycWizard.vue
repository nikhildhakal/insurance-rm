<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppCard from '@/components/ui/AppCard.vue'
import KycStepper from './molecules/KycStepper.vue'
import { useClientKycStore } from '@/stores/clientKyc'
import api from '@/lib/axios'

// Step components (built one at a time — placeholders until each is written)
import StepPersonalDetails from './steps/StepPersonalDetails.vue'
import StepFamilyDetails from './steps/StepFamilyDetails.vue'
import StepCompanyDetails from './steps/StepCompanyDetails.vue'
import StepDirectorsSignatories from './steps/StepDirectorsSignatories.vue'
import StepReview from './steps/StepReview.vue'
import PolicyKycPdfFormat from '@/components/policies/steps/PolicyKycPdfFormat.vue'
import InstitutionalKycPdfFormat from '@/components/policies/steps/InstitutionalKycPdfFormat.vue'

const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const emit = defineEmits(['submitted'])
const props = defineProps({
    embedded: { type: Boolean, default: false },
})

const allSteps = [
    { key: 'personal', label: 'Personal Details', component: StepPersonalDetails },
    { key: 'family', label: 'Family Details', component: StepFamilyDetails },
    { key: 'company', label: 'Company & Others', component: StepCompanyDetails },
    { key: 'directors', label: 'Directors and Signatories', component: StepDirectorsSignatories },
    { key: 'review', label: 'Review', component: StepReview },
]

const customerTypes = ref([])
const isIndividualCustomer = computed(() =>
    /individual/i.test(
        customerTypes.value.find(type => String(type.id) === String(store.kyc.customer_type_id))?.value_en
        || store.kyc.customer_type_label
        || '',
    ),
)
const steps = computed(() => {
    const clientSteps = isIndividualCustomer.value
        ? allSteps.filter(step => ['personal', 'family', 'review'].includes(step.key))
        : allSteps.filter(step => step.key !== 'family')

    const labelledSteps = clientSteps.map(step =>
        step.key === 'personal'
            ? { ...step, label: isIndividualCustomer.value ? 'Personal Details' : 'Organization Details' }
            : step,
    )

    return props.embedded
        ? [
            ...labelledSteps,
            isIndividualCustomer.value
                ? { key: 'pdf', label: 'Customer Information Form' }
                : { key: 'institution', label: 'Institution Information Form' },
        ]
        : labelledSteps
})

const currentStep = computed({
    get: () => store.currentStep,
    set: (v) => store.setStep(v),
})

const activeStep = computed(() => steps.value[currentStep.value - 1])
const activeComponent = computed(() => activeStep.value?.component)
const stepStorageKey = `client-kyc-step-${route.params.clientId}`

function persistStep(step) {
    if (route.params.clientId !== 'new') localStorage.setItem(stepStorageKey, String(step))
}

function goNext() {
    if (currentStep.value < steps.value.length) {
        currentStep.value++
        persistStep(currentStep.value)
    }
}
function goBack() {
    if (currentStep.value > 1) {
        currentStep.value--
        persistStep(currentStep.value)
    }
}
function goTo(step) {
    currentStep.value = step
    persistStep(step)
}

onMounted(async () => {
    const clientId = route.params.clientId
    if (clientId === 'new') {
        store.resetClientState()
        store.clientId = 'new'
    }
    await Promise.all([
        clientId === 'new' ? Promise.resolve() : store.load(clientId),
        api.get('/api/lookups/customer_type').then(({ data }) => { customerTypes.value = data }),
    ])
    const savedStep = Number(localStorage.getItem(stepStorageKey))
    if (savedStep >= 1 && savedStep <= steps.value.length) currentStep.value = savedStep
})
</script>

<template>
    <component
        :is="props.embedded ? 'div' : AppCard"
        title="Customer KYC"
        subtitle="Complete each section - progress is saved automatically as you go."
    >
        <!-- Responsive Stepper -->
        <KycStepper
            class="mb-6"
            :steps="steps"
            :current-step="currentStep"
            @go="goTo"
        />

        <!-- Loading -->
        <div
            v-if="store.loading"
            class="flex items-center justify-center py-12 text-sm text-gray-500"
        >
            Loading customer data...
        </div>

        <!-- Active Step -->
        <div v-else class="mt-4">
            <PolicyKycPdfFormat
                v-if="activeStep?.key === 'pdf'"
                :client-id="store.clientId"
                :client-name="store.client?.c_name || store.kyc.name_en || ''"
            />
            <InstitutionalKycPdfFormat v-else-if="activeStep?.key === 'institution'" />
            <component
                v-else
                :is="activeComponent"
                @next="goNext"
                @back="goBack"
                @submitted="emit('submitted')"
            />
        </div>
    </component>
</template>
