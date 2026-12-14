<script setup>
import { ref, reactive, watch, computed, onMounted } from 'vue'
import StepPersonalDetails from './StepPersonalDetails.vue'
import StepFamilyDetails from './StepFamilyDetails.vue'
import StepCompanyDetails from './StepCompanyDetails.vue'
import StepDirectorsSignatories from './StepDirectorsSignatories.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useClientKycStore } from '@/stores/clientKyc'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const emit = defineEmits(['back', 'submitted'])
const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const customerTypes = ref([])
const isIndividualCustomer = computed(() => /individual/i.test(
	customerTypes.value.find(type => String(type.id) === String(store.kyc.customer_type_id))?.value_en
	|| store.kyc.customer_type_label
	|| '',
))

const personalRef = ref(null)
const familyRef = ref(null)
const companyRef = ref(null)
const directorsRef = ref(null)

const dirtyMap = reactive({ personal: false, family: false, company: false, directors: false })
const isSaving = ref(false)
const submitting = ref(false)
const showSubmitModal = ref(false)
const confirmed = ref(true)
const sectionClass = 'rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10'

onMounted(async () => {
	const { data } = await api.get('/api/lookups/customer_type')
	customerTypes.value = data
})

watch(showSubmitModal, (open) => {
	if (open) confirmed.value = true
})

function onDirtyChange(section, val) {
	dirtyMap[section] = !!val
}

async function saveAll() {
	isSaving.value = true
	try {
		const sections = [
			personalRef.value,
			familyRef.value,
			companyRef.value,
			directorsRef.value,
		]

		for (const section of sections) {
			if (!section?.saveFromParent) continue
			const result = await section.saveFromParent()
			if (result === false) return false
		}

		Object.keys(dirtyMap).forEach(k => dirtyMap[k] = false)
		return true
	} finally { isSaving.value = false }
}

async function submitKyc() {
	if (!confirmed.value) return toast.error('Please confirm the review checkbox first.')
	submitting.value = true
	try {
		const saved = await saveAll()
		if (!saved) return
		await api.post(`/api/clients/${store.clientId}/kyc/submit`, { confirmed: true })
		toast.success('KYC submitted and marked as verified')
		showSubmitModal.value = false
		emit('submitted')
	} catch (error) {
		toast.error(error.response?.data?.message || 'Failed to submit KYC')
	} finally {
		submitting.value = false
	}
}
</script>

<template>
	<div class="space-y-8 pb-20">
		<div class="flex items-center justify-between">
			<div>
				<p class="text-lg font-semibold text-gray-900 dark:text-white">Review & Update Customer KYC</p>
				<p class="text-sm text-gray-500 dark:text-gray-400">Edit each section and save changes directly.</p>
			</div>
			<button class="text-sm text-gray-600" @click="emit('back')">Back</button>
		</div>

		<div :class="sectionClass">
			<StepPersonalDetails ref="personalRef" reviewMode @dirty-change="onDirtyChange('personal', $event)" />
		</div>
		<div :class="sectionClass">
			<StepFamilyDetails ref="familyRef" reviewMode @dirty-change="onDirtyChange('family', $event)" />
		</div>
		<div v-if="!isIndividualCustomer" :class="sectionClass">
			<StepCompanyDetails ref="companyRef" reviewMode @dirty-change="onDirtyChange('company', $event)" />
		</div>
		<div v-if="!isIndividualCustomer" :class="sectionClass">
			<StepDirectorsSignatories ref="directorsRef" reviewMode @dirty-change="onDirtyChange('directors', $event)" />
		</div>

		<div class="fixed bottom-6 right-6 z-40">
			<AppButton variant="primary" :loading="isSaving || submitting" @click="showSubmitModal = true" class="shadow-lg">
				Submit KYC
			</AppButton>
		</div>
	</div>
	<AppTeleport v-model="showSubmitModal" title="Submit KYC" size="md">
		<div class="space-y-4">
			<label class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-gray-700 dark:border-sky-900/50 dark:bg-sky-950/20 dark:text-gray-200">
				<input v-model="confirmed" type="checkbox" class="mt-1 h-4 w-4 rounded border-gray-300 text-sky-600 focus:ring-sky-500" />
				<span>I confirm that all details are correct and I have reviewed them.</span>
			</label>
			<div class="flex justify-end gap-3">
				<AppButton variant="secondary" @click="showSubmitModal = false">Cancel</AppButton>
				<AppButton variant="primary" :loading="isSaving || submitting" :disabled="!confirmed" @click="submitKyc">Submit</AppButton>
			</div>
		</div>
	</AppTeleport>
	</template>
