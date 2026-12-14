<template>
    <AppLayout>
        <div class="space-y-2">
            <div class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:gap-6 gap-1 text-sm">
                    <div>
                        <span class="text-gray-500">Customer Name:</span>
                        <span class="ml-1 font-semibold">{{ client?.c_name }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Claim Id:</span>
                        <span class="ml-1 font-semibold">{{ client?.id }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Damage Type:</span>
                        <span class="ml-1 font-semibold">{{ resolvedDamageType }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 no-print w-full sm:w-auto">
                    <AppButton @click="editClient" variant="secondary" size="sm" class="flex-1 sm:flex-none justify-center"
                        custom-class="bg-gray-400 text-white hover:bg-gray-500">
                        <Edit class="w-4 h-4 mr-1" />
                        Edit Customer Details
                    </AppButton>
                    <AppButton @click="handleTabClick('Report')" variant="secondary" size="sm" class="flex-1 sm:flex-none justify-center"
                        custom-class="bg-gray-400 text-white hover:bg-gray-500">
                        <FileText class="w-4 h-4 mr-1" />
                        Report
                    </AppButton>
                </div>
            </div>

            <div class="md:hidden">
                <select :value="activeTab" @change="handleMobileTabChange"
                    class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                    <option v-for="tab in mobileTabs" :key="tab" :value="tab">{{ tab }}</option>
                </select>
            </div>

            <div class="hidden md:flex flex-wrap gap-2 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-2">
                <button v-for="tab in tabs" :key="tab" @click="handleTabClick(tab)" :class="[
                    'px-4 py-2 rounded text-[10px] font-bold uppercase tracking-wider transition-colors flex flex-col items-center justify-center min-w-[100px] h-14 cursor-pointer',
                    activeTab === tab
                        ? 'bg-indigo-600 text-white'
                        : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
                ]">
                    <component :is="tabIcons[tab]" class="w-4 h-4 mb-1" />
                    {{ tab }}
                </button>
            </div>

            <AppCard v-if="activeTab === 'Edit Customer'" class="w-full" title="Edit Customer Details">
                <form @submit.prevent="handleEditSubmit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <AppInput v-model="editForm.c_name" label="Customer Name" required />
                        <AppInput v-model="editForm.c_address" label="Address" required />
                        <AppInput v-model="editForm.c_phone" label="Phone" required />
                        <AppInput v-model="editForm.c_email" label="Email" type="email" />
                        <AppInput v-model="editForm.insurer" label="Insurer" readonly disabled custom-class="bg-gray-100 dark:bg-gray-800" />
                        <AppSelect v-model="editForm.damage" label="Damage" :options="damageOptions" required />
                    </div>
                    <div class="flex justify-end gap-3 pt-4">
                        <AppButton type="submit" variant="primary" :loading="editLoading" class="w-auto" style="flex-grow: 0;">Update Customer</AppButton>
                    </div>
                </form>
            </AppCard>

            <AppCard v-else-if="activeTab === 'Policy Details'" class="w-full" title="Policy Details">
                <PolicyDetails :clientId="route.params.id" />
            </AppCard>

            <div v-else-if="activeTab === 'Update Status'" class="w-full space-y-6">
                <StatusReport :clientId="route.params.id" :clientName="client?.c_name" />
            </div>

            <AppCard v-else-if="activeTab === 'Vehicle Particulars'" class="w-full" title="Vehicle Particulars">
                <VehicleParticulars :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Driver License'" class="w-full" title="Driver and Driving License">
                <DriverLicense :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Police Report'" class="w-full" title="Police Report Information(Attached with the report)">
                <PoliceReport :clientId="route.params.id" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Incident Details'" class="w-full" title="Edit Incident Details">
                <IncidentDetails :claimId="activeClaimId" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Upload Documents'" class="w-full" title="Upload Documents">
                <UploadDocument :clientId="route.params.id" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Upload Photos'" class="w-full" title="Upload Photos">
                <UploadPhoto :clientId="route.params.id" :claim-id="activeClaimId" />
            </AppCard>
            <div v-else-if="activeTab === 'Performa Invoice'" class="w-full">
                <PerformaForm :clientId="route.params.id" />
            </div>
            <AppCard v-else-if="activeTab === 'Quotation Bill'" class="w-full" title="Quotation Bill">
                <DeputationQuotation :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Date Details'" class="w-full" title="Date Details">
                <DateDetails :clientId="route.params.id" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Executive Summary'" class="w-full" title="Executive Summary">
                <ExecuteSummary :claimId="activeClaimId" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Enclosure'" class="w-full" title="Enclosure">
                <Enclosure :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>
            <div v-else-if="activeTab === 'Survey Visits'" class="w-full space-y-6">
                <SurveyVisits :claimId="activeClaimId" :damageType="resolvedDamageType" />
            </div>
            <AppCard v-else-if="activeTab === 'Add Items'" class="w-full" title="Add Items for Loss Assessment">
                <AddItems :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>
            <AppCard v-else-if="activeTab === 'Loss Assessment'" class="w-full" title="Loss Assessment">
                <LossAssessmentSection :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>

            <div v-else class="w-full min-w-0 bg-gray-50 dark:bg-gray-950 px-2 sm:px-4 pt-0 pb-3 sm:pb-4 rounded-xl overflow-hidden">
                <FinalSurveyReport :client-id="route.params.id" />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Edit, FileText, RefreshCw, Clipboard, Car, User, ShieldAlert, Info, MapPin, List, Layout, FileSearch, Calendar, Upload, FileImage } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import api from '../../lib/axios'
import AppLayout from '../../layouts/AppLayout.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppButton from '../../components/ui/AppButton.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppSelect from '../../components/ui/AppSelect.vue'
import PolicyDetails from '../../components/forms/PolicyDetails.vue'
import VehicleParticulars from '../../components/forms/VehicleParticulars.vue'
import DriverLicense from '../../components/forms/DriverLicense.vue'
import PoliceReport from '../../components/forms/PoliceReport.vue'
import IncidentDetails from '../../components/forms/IncidentDetails.vue'
import SurveyVisits from '../../components/forms/SurveyVisits.vue'
import AddItems from '../../components/forms/AddItems.vue'
import LossAssessmentSection from '@/components/forms/LossAssessmentSection.vue'
import FinalSurveyReport from '../../components/reports/FinalSurveyReport.vue'
import StatusReport from '../../components/forms/StatusReport.vue'
import UploadDocument from '../../components/forms/UploadDocument.vue'
import PerformaForm from '../../components/forms/PerformaForm.vue'
import DeputationQuotation from '../../components/forms/DeputationQuotation.vue'
import ExecuteSummary from '../../components/forms/ExecuteSummary.vue'
import DateDetails from '../../components/forms/DateDetails.vue'
import Enclosure from '@/components/forms/Enclosure.vue'
import UploadPhoto from '@/components/forms/UploadPhoto.vue'

const route = useRoute()
const router = useRouter()
const client = ref(null)
const activeTab = ref('Report')
const editLoading = ref(false)

const editForm = ref({
    c_name: '',
    c_address: '',
    c_phone: '',
    c_email: '',
    insurer: '',
    damage: 'OD'
})

const damageOptions = [
    { label: 'OD', value: 'OD' },
    { label: 'TP', value: 'TP' },
    { label: 'OD & TP', value: 'OD & TP' }
]

const tabs = [
    'Update Status', 'Policy Details', 'Vehicle Particulars', 'Driver License',
    'Police Report', 'Incident Details', 'Survey Visits', 'Add Items',
    'Loss Assessment', 'Enclosure', 'Executive Summary', 'Quotation Bill', 'Date Details', 'Upload Documents', 'Upload Photos', 'Performa Invoice'
]
const mobileTabs = computed(() => ['Report', ...tabs])
const tabIcons = {
    'Update Status': RefreshCw,
    'Policy Details': Clipboard,
    'Vehicle Particulars': Car,
    'Driver License': User,
    'Police Report': ShieldAlert,
    'Incident Details': Info,
    'Survey Visits': MapPin,
    'Add Items': List,
    'Loss Assessment': Layout,
    'Enclosure': FileSearch,
    'Executive Summary': FileText,
    'Quotation Bill': Calendar,
    'Date Details': Calendar,
    'Upload Documents': Upload,
    'Upload Photos': FileImage,
    'Performa Invoice': FileText,
}
const tabPaths = {
    'Update Status': 'status-report',
    'Policy Details': 'policy-details',
    'Vehicle Particulars': 'vehicle-particulars',
    'Driver License': 'license',
    'Police Report': 'police-report',
    'Incident Details': 'incident-details',
    'Survey Visits': 'survey-visits',
    'Add Items': 'add-items',
    'Loss Assessment': 'loss-assessment-OD',
    'Enclosure': 'enclosure',
    'Executive Summary': 'executive-summary',
    'Date Details': 'date-details',
    'Quotation Bill': 'quotation-bill',
    'Upload Documents': 'upload-documents',
    'Upload Photos': 'upload-photos',
    'Performa Invoice': 'performa-invoice',
    'Report': 'report'
}

const activeClaimId = computed(() => client.value?.claims?.[0]?.id || route.params.id)
const resolvedDamageType = computed(() => {
    const claim = client.value?.claims?.[0]
    if (!claim) return 'OD'
    if (claim.damage_type?.display_name) return claim.damage_type.display_name
    if (claim.damage && typeof claim.damage === 'string') return claim.damage
    if (claim.damage_id == 1) return 'OD'
    if (claim.damage_id == 2) return 'TP'
    if (claim.damage_id == 3) return 'OD & TP'
    return 'OD'
})

const setActiveTabFromPath = () => {
    const section = route.path.split('/')[2] || 'report'
    const tabName = Object.keys(tabPaths).find(key => tabPaths[key] === section)
    if (tabName) {
        activeTab.value = section.startsWith('loss-assessment') ? 'Loss Assessment' : tabName
    } else {
        activeTab.value = 'Report'
    }
}

const handleTabClick = (tab) => {
    activeTab.value = tab
    let section = tabPaths[tab] || 'report'
    if (tab === 'Loss Assessment') {
        section = resolvedDamageType.value === 'TP' ? 'loss-assessment-TP' : 'loss-assessment-OD'
    }
    router.push(`/knock-for-knock/${section}/${route.params.id}`)
}

const handleMobileTabChange = (event) => handleTabClick(event.target.value)

const editClient = () => {
    activeTab.value = 'Edit Customer'
    if (client.value) {
        editForm.value = {
            c_name: client.value.c_name,
            c_address: client.value.c_address,
            c_phone: client.value.c_phone,
            c_email: client.value.email || '',
            insurer: client.value?.claims?.[0]?.insurer || '',
            damage: resolvedDamageType.value
        }
    }
}

const handleEditSubmit = async () => {
    editLoading.value = true
    try {
        await api.put(`/api/clients/${route.params.id}`, editForm.value)
        toast.success('Customer updated successfully')
        await fetchClientDetails()
        activeTab.value = 'Report'
        router.push(`/knock-for-knock/report/${route.params.id}`)
    } catch (error) {
        console.error('Error updating client:', error)
        toast.error('Failed to update customer')
    } finally {
        editLoading.value = false
    }
}

const fetchClientDetails = async () => {
    try {
        const response = await api.get(`/api/claims/${route.params.id}`)
        client.value = response.data
    } catch (error) {
        console.error('Error fetching knock-for-knock details:', error)
    }
}

watch(() => route.path, setActiveTabFromPath)

onMounted(() => {
    fetchClientDetails()
    setActiveTabFromPath()
})
</script>

<style scoped>
button{
    flex-grow: 1;
}
</style>
