<template>
    <AppLayout>
        <div class="space-y-2">
            <!-- Top Header with Client Info and Actions -->
           <div class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-4 sm:px-6 py-4 flex flex-col gap-4">

  <div class="bg-white dark:bg-gray-900 px-4 sm:px-6 py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

    <!-- Info: stacked on mobile, inline on desktop -->
    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:gap-6 gap-1 text-sm">
        <div>
            <span class="text-gray-500">Customer Name:</span>
            <span class="ml-1 font-semibold">{{ client?.c_name }}</span>
        </div>
        <div class="flex items-center gap-4 sm:contents">
            <div>
                <span class="text-gray-500">Claim Id:</span>
                <span class="ml-1 font-semibold">{{ client?.id }}</span>
            </div>
            <div>
                <span class="text-gray-500">Damage Type:</span>
                <span class="ml-1 font-semibold">{{ resolvedDamageType }}</span>
            </div>
        </div>
    </div>

    <!-- Buttons: 2-col grid on mobile, inline row on desktop -->
    <div class="grid grid-cols-2 sm:flex sm:flex-row items-center gap-2 no-print w-full sm:w-auto">
        <AppButton @click="openSend" variant="primary" size="sm"
            class="w-full sm:w-auto justify-center col-span-2 sm:col-span-1"
            custom-class="bg-gray-400 text-white hover:bg-gray-500">
            <Edit class="w-4 h-4 mr-1 shrink-0" />
            <span class="truncate">Send Follow-up</span>
        </AppButton>

        <AppButton @click="editClient" variant="secondary" size="sm"
            class="w-full sm:w-auto justify-center"
            custom-class="bg-gray-400 text-white hover:bg-gray-500">
            <Edit class="w-4 h-4 mr-1 shrink-0" />
            <span class="truncate">Edit Customer</span>
        </AppButton>

        <AppButton @click="handleTabClick('Report')" variant="success" size="sm"
            class="w-full sm:w-auto justify-center"
            custom-class="bg-gray-400 text-white hover:bg-gray-500">
            <FileText class="w-4 h-4 mr-1 shrink-0" />
            Report
        </AppButton>
    </div>
</div>
</div>

            <!-- Tab Buttons Row -->
            <div class="md:hidden">
                <select :value="activeTab" @change="handleMobileTabChange"
                    class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                    <option v-for="tab in mobileTabs" :key="tab" :value="tab">{{ tab }}</option>
                </select>
            </div>

            <div
                class="hidden md:flex flex-wrap gap-2 rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-2">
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

            <!-- Tab Content Area -->
            <AppCard v-if="activeTab === 'Edit Customer'" class="w-full" title="Edit Customer Details">
                <form @submit.prevent="handleEditSubmit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <AppInput v-model="editForm.c_name" label="Customer Name" required :error="errors.c_name"
                            @blur="validateClientName" />
                        <AppInput v-model="editForm.c_address" label="Address" required :error="errors.c_address"
                            @blur="validateAddress" />
                        <AppInput v-model="editForm.c_phone" label="Phone" required :error="errors.c_phone"
                            @blur="validatePhone" />
                        <AppInput v-model="editForm.c_email" label="Email" type="email" :error="errors.c_email"
                            @blur="validateEmail" />
                        <AppInput v-model="editForm.insurer" label="Insurer" readonly disabled
                            custom-class="bg-gray-100 dark:bg-gray-800" />
                        <AppSelect v-model="editForm.damage" label="Damage" :options="damageOptions" required />
                    </div>
                    <div class="flex justify-end gap-3 pt-4">
                        <AppButton type="submit" variant="primary" :loading="editLoading" class="w-auto" style="flex-grow: 0;">
                            Update Client
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <!-- Policy Details Tab -->
            <AppCard v-else-if="activeTab === 'Policy Details'" class="w-full" title="Policy Details">
                <PolicyDetails :clientId="route.params.id" />
            </AppCard>

            <!-- Update Status Tab -->
            <div v-else-if="activeTab === 'Update Status'" class="w-full space-y-6">
                <StatusReport :clientId="route.params.id" :clientName="client?.c_name" />
            </div>

            <!-- Vehicle Particulars Tab -->
            <AppCard v-else-if="activeTab === 'Vehicle Particulars'" class="w-full" title="Vehicle Particulars">
                <VehicleParticulars :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>

            <!-- Driver License Tab -->
            <AppCard v-else-if="activeTab === 'Driver License'" class="w-full" title="Driver and Driving License">
                <DriverLicense :clientId="route.params.id" :damageType="resolvedDamageType" />
            </AppCard>

            <!-- Police Report Tab -->
            <AppCard v-else-if="activeTab === 'Police Report'" class="w-full"
                title="Police Report Information(Attached with the report)">
                <PoliceReport :clientId="route.params.id" />
            </AppCard>

            <!-- Incident Details Tab -->
            <AppCard v-else-if="activeTab === 'Incident Details'" class="w-full" title="Edit Incident Details">
                <IncidentDetails :claimId="activeClaimId" />
            </AppCard>

            <AppCard v-else-if="activeTab === 'Upload Documents'" class="w-full" title="">
                <UploadDocument :clientId="route.params.id" :claim-id="activeClaimId" />
            </AppCard>

            <AppCard v-else-if="activeTab === 'Upload Photos'" class="w-full" title="Upload Photos">
                <UploadPhoto :clientId="route.params.id" :claim-id="activeClaimId" />
            </AppCard>

            <div v-else-if="activeTab === 'Performa Invoice'" class="w-full">
                <PerformaForm :clientId="route.params.id" />
            </div>

            <AppCard v-else-if="activeTab === 'Quotation Bill'" class="w-full" title="Quotation/Invoice"
                :buttons="true">
                <template #buttons>
                    <div v-if="deputationRef?.showTypeTabs"
                        class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl">
                        <button @click="deputationRef.setActiveSubTab('OD')" :class="[
                            'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                            deputationRef?.activeSubTab === 'OD'
                                ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm'
                                : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                        ]">Quotation (OD)</button>
                        <button v-if="deputationRef?.canAccessTP" @click="deputationRef.setActiveSubTab('TP')" :class="[
                            'px-6 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-all duration-200',
                            deputationRef?.activeSubTab === 'TP'
                                ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm'
                                : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                        ]">Quotation (TP)</button>
                    </div>
                </template>
                <DeputationQuotation ref="deputationRef" :clientId="route.params.id" :damageType="resolvedDamageType" />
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

            <!-- Survey Visits Tab -->
            <div v-else-if="activeTab === 'Survey Visits'" class="w-full space-y-6">
                <SurveyVisits :claimId="activeClaimId" :damageType="resolvedDamageType" />
            </div>

            <!-- Add Items Tab -->
            <AppCard v-else-if="activeTab === 'Add Items'" class="w-full" title="Add Items for Loss Assessment">
                <AddItems :clientId="route.params.id" :claimId="client?.claims?.[0]?.id"
                    :damageType="resolvedDamageType" />
            </AppCard>

            <!-- Loss Assessment Tab -->
            <AppCard v-else-if="activeTab === 'Loss Assessment'" class="w-full" title="Loss Assessment">
                <LossAssessmentSection :clientId="route.params.id" :claimId="client?.claims?.[0]?.id"
                    :damageType="resolvedDamageType" />
            </AppCard>

            <!-- Report Document Area -->
            <div v-else
                class="w-full min-w-0 bg-gray-50 dark:bg-gray-950 px-2 sm:px-4 pt-0 pb-3 sm:pb-4 rounded-xl overflow-hidden">
                <FinalSurveyReport :client-id="route.params.id" />
            </div>
        </div>
      <AppTeleport v-model="showSend" title="Send Follow-up Message" size="lg">

    <!-- List view -->
  <div v-if="!selectedMsg && !editingMsg" class="space-y-3">
    <div class="flex justify-end">
        <AppButton size="sm" @click="openMsgForm(null)" class="w-auto">+ New Message</AppButton>
    </div>

    <div v-for="item in followups" :key="item.id"
        class="p-3 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="min-w-0 flex-1 cursor-pointer" @click="selectedMsg = item">
            <p class="font-medium truncate">{{ item.title }}</p>
            <p class="text-sm text-gray-500 line-clamp-2">{{ item.message }}</p>
        </div>
        <div class="flex gap-2 shrink-0 self-end sm:self-auto">
            <AppButton size="sm" variant="secondary" class="w-auto" @click.stop="openMsgForm(item)">Edit</AppButton>
            <AppButton size="sm" variant="danger" class="w-auto" @click.stop="deleteMsg(item)">Delete</AppButton>
        </div>
    </div>
</div>

    <!-- Add/Edit message form -->
    <form v-else-if="editingMsg" @submit.prevent="saveMsg" class="space-y-6">
        <AppInput v-model="msgForm.title" label="Title" required />

        <div>
            <label class="block mb-2 text-sm font-medium">Message</label>
            <textarea v-model="msgForm.message" rows="6" required
                class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2"></textarea>
        </div>

        <div>
            <label class="block mb-2 text-sm font-medium">Duration (Days)</label>
            <select v-model.number="msgForm.duration" required
                class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2">
                <option value="" disabled>Select duration</option>
                <option v-for="d in [1, 3, 5, 7, 10]" :key="d" :value="d">{{ d }} Days</option>
            </select>
        </div>
    </form>

    <!-- Send view -->
    <div v-else class="space-y-4">
        <div><p class="text-sm text-gray-500">To (Customer)</p><p class="font-medium">{{ clientEmail }}</p></div>
        <div><p class="text-sm text-gray-500">Subject</p><p class="font-medium">{{ selectedMsg.title }}</p></div>
        <div><p class="text-sm text-gray-500">Message</p><p class="whitespace-pre-line">{{ selectedMsg.message }}</p></div>
    </div>

  <template #footer>
    <AppButton v-if="editingMsg" variant="secondary" class="w-auto" @click="editingMsg = null">Cancel</AppButton>
    <AppButton v-if="editingMsg" :loading="msgSaving" class="w-auto" @click="saveMsg">Save</AppButton>

    <AppButton v-if="selectedMsg && !editingMsg" variant="secondary" class="w-auto" @click="selectedMsg = null">Back</AppButton>

    <AppButton variant="success" v-if="selectedMsg && !editingMsg" class="w-auto justify-center"
        custom-class="bg-green-600" @click="sendWhatsApp">
        <MessageCircle class="w-4 h-4 mr-1" />
        WhatsApp
    </AppButton>

    <AppButton variant="danger" v-if="selectedMsg && !editingMsg" class="w-auto justify-center"
 @click="openGmail">
        <Mail class="w-4 h-4 mr-1" />
        Gmail
    </AppButton>
</template>
</AppTeleport>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '../../layouts/AppLayout.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppButton from '../../components/ui/AppButton.vue'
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
import api from '../../lib/axios'
import { toast } from 'vue-sonner'
import { useAuthStore } from '../../stores/auth'
import AppInput from '../../components/ui/AppInput.vue'
import AppSelect from '../../components/ui/AppSelect.vue'
import {
    Edit, FileText, RefreshCw, Clipboard, Car, User,
    ShieldAlert, Info, MapPin, List, Layout, FileSearch, Calendar, Upload, FileImage,
    MessageCircle, Mail
} from 'lucide-vue-next'
import Enclosure from '@/components/forms/Enclosure.vue'
import UploadPhoto from '@/components/forms/UploadPhoto.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const client = ref(null)
const deputationRef = ref(null)
const editLoading = ref(false)
const errors = ref({})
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


const followups = ref([])
const showSend = ref(false)
const selectedMsg = ref(null)

const editingMsg = ref(null)
const msgSaving = ref(false)
const msgForm = ref({ title: '', message: '', duration: '' })

const clientEmail = computed(() => client.value?.email || '')
const clientPhone = computed(() => client.value?.c_phone || '')

const loadList = async () => {
    const { data } = await api.get('/api/client-follow-ups')
    followups.value = data
}

const openSend = async () => {
    selectedMsg.value = null
    editingMsg.value = null
    await loadList()
    showSend.value = true
}

const openMsgForm = (item) => {
    if (item) {
        msgForm.value = { title: item.title, message: item.message, duration: item.duration }
        editingMsg.value = item
    } else {
        msgForm.value = { title: '', message: '', duration: '' }
        editingMsg.value = { id: null } // truthy = "new"
    }
}

const saveMsg = async () => {
    msgSaving.value = true
    try {
        if (editingMsg.value.id) {
            await api.put(`/api/client-follow-ups/${editingMsg.value.id}`, msgForm.value)
            toast.success('Updated successfully')
        } else {
            await api.post('/api/client-follow-ups', msgForm.value)
            toast.success('Saved successfully')
        }
        editingMsg.value = null
        await loadList()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Something went wrong')
    } finally {
        msgSaving.value = false
    }
}

const deleteMsg = async (item) => {
    if (!confirm(`Delete "${item.title}"?`)) return
    await api.delete(`/api/client-follow-ups/${item.id}`)
    toast.success('Deleted')
    await loadList()
}

const sendWhatsApp = () => {
    const phone = '977' + clientPhone.value.replace(/\D/g, '')
    const text = encodeURIComponent(`*${selectedMsg.value.title}*\n\n${selectedMsg.value.message}`)
    window.open(`https://wa.me/${phone}?text=${text}`, '_blank')
}

const openGmail = () => {
    const isMobileWidth = window.innerWidth < 768 // matches your md: breakpoint

    if (isMobileWidth) {
        const url = `mailto:${encodeURIComponent(clientEmail.value)}?subject=${encodeURIComponent(selectedMsg.value.title)}&body=${encodeURIComponent(selectedMsg.value.message)}`
        window.location.href = url
    } else {
        const url = `https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(clientEmail.value)}&su=${encodeURIComponent(selectedMsg.value.title)}&body=${encodeURIComponent(selectedMsg.value.message)}`
        window.open(url, '_blank')
    }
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
    // 'Loss Assessment': 'loss-assessment',
    'Loss Assessment': 'loss-assessment-OD',
    'Loss Assessment TP': 'loss-assessment-TP',
    'Enclosure': 'enclosure',
    'Executive Summary': 'executive-summary',
    'Date Details': 'date-details',
    'Quotation Bill': 'quotation-bill',
    'Upload Documents': 'upload-documents',
    'Upload Photos': 'upload-photos',
    'Performa Invoice': 'performa-invoice',
    'Report': 'report'
}

const activeTab = ref('Report')
const activeClaimId = computed(() => client.value?.claims?.[0]?.id || route.params.id)
const standardTabs = [
    'Update Status', 'Policy Details', 'Vehicle Particulars', 'Driver License',
    'Police Report', 'Incident Details', 'Survey Visits', 'Add Items',
    'Loss Assessment', 'Enclosure', 'Executive Summary', 'Quotation Bill', 'Date Details', 'Upload Documents', 'Upload Photos', 'Performa Invoice'
]
const tabs = computed(() => standardTabs)
const mobileTabs = computed(() => ['Report', ...tabs.value])

// Set active tab based on current URL
const setActiveTabFromPath = () => {
    const path = route.path.split('/')[1]
    const tabName = Object.keys(tabPaths).find(key => tabPaths[key] === path)
    if (tabName) {
        if (path === 'loss-assessment-OD' || path === 'loss-assessment-TP' || path === 'loss-assessment') {
            activeTab.value = 'Loss Assessment'
        } else {
            activeTab.value = tabName
        }
    } else if (route.path.startsWith('/report')) {
        activeTab.value = 'Report'
    }
}

watch(() => route.path, () => {
    setActiveTabFromPath()
})

const handleTabClick = (tab) => {
    activeTab.value = tab
    let path = tabPaths[tab] || 'report'

    // Dynamic path for Loss Assessment based on damage type
    if (tab === 'Loss Assessment') {
        path = resolvedDamageType.value === 'TP' ? 'loss-assessment-TP' : 'loss-assessment-OD'
    }

    router.push(`/${path}/${route.params.id}`)
}

const handleMobileTabChange = (event) => {
    handleTabClick(event.target.value)
}

const resolvedDamageType = computed(() => {
    const claim = client.value?.claims?.[0]
    if (!claim) return 'OD';

    // Check damage_type relationship first (newest approach)
    if (claim.damage_type?.display_name) return claim.damage_type.display_name;

    // Fallback to legacy damage string
    if (claim.damage && typeof claim.damage === 'string') {
        const d = claim.damage.trim();
        if (['OD', 'TP', 'OD & TP'].includes(d)) return d;
        if (d === 'OD and TP' || d === 'OD AND TP') return 'OD & TP';
        if (d.toLowerCase() === 'od_tp') return 'OD & TP';
        if (d.toLowerCase() === 'tp') return 'TP';
        if (d.toLowerCase() === 'od') return 'OD';
    }

    // Fallback to damage_id (most reliable if relationship is missing)
    if (claim.damage_id == 1) return 'OD';
    if (claim.damage_id == 2) return 'TP';
    if (claim.damage_id == 3) return 'OD & TP';

    return 'OD';
})

const editClient = () => {
    activeTab.value = 'Edit Customer'
    errors.value = {}
    if (client.value) {
        editForm.value = {
            c_name: client.value.c_name,
            c_address: client.value.c_address,
            c_phone: client.value.c_phone,
            c_email: client.value.email || '',
            insurer: client.value.claims?.[0]?.insurer || '',
            damage: resolvedDamageType.value
        }
    }
}

const validateClientName = () => {
    const value = editForm.value.c_name?.trim() ?? ''
    if (!value) { errors.value.c_name = 'Customer name is required'; return false }
    errors.value.c_name = ''
    return true
}

const validateAddress = () => {
    const value = editForm.value.c_address?.trim() ?? ''
    if (!value) { errors.value.c_address = 'Address is required'; return false }
    errors.value.c_address = ''
    return true
}

const validatePhone = () => {
const phone = clientPhone.value.replace(/\D/g, '')
    if (!phone) { errors.value.c_phone = 'Phone number is required'; return false }
    const digits = phone.replace(/\D/g, '')
    if (digits.length > 10) { errors.value.c_phone = 'Phone number must be maximum 10 digits'; return false }
    if (digits.length < 10) { errors.value.c_phone = 'Phone number must be at least 10 digits'; return false }
    errors.value.c_phone = ''
    return true
}

const validateEmail = () => {
    const email = editForm.value.c_email?.trim() ?? ''
    if (!email) { errors.value.c_email = ''; return true } // Email is not required
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(email)) { errors.value.c_email = 'Please enter a valid email address'; return false }
    errors.value.c_email = ''
    return true
}

const handleEditSubmit = async () => {
    // Run all validations
    const isNameValid = validateClientName()
    const isAddressValid = validateAddress()
    const isPhoneValid = validatePhone()
    const isEmailValid = validateEmail()

    if (!isNameValid || !isAddressValid || !isPhoneValid || !isEmailValid) {
        return
    }

    editLoading.value = true
    try {
        await api.put(`/api/clients/${route.params.id}`, editForm.value)
        toast.success('Customer updated successfully')
        await fetchClientDetails()
        activeTab.value = 'Report'
    } catch (error) {
        console.error('Error updating client:', error)
        toast.error('Failed to update customer')
    } finally {
        editLoading.value = false
    }
}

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
    'Performa Invoice': FileText
}

const fetchClientDetails = async () => {
    try {
        const response = await api.get(`/api/claims/${route.params.id}`)
        client.value = response.data
        // If claim status indicates submitted in claim_statuses, block access to this report view
        const claim = client.value?.claims?.[0] || client.value
        const status = claim?.status || {}
        const isSubmitted = status?.submitted === 1 || status?.report_submitted || client.value?.report_submitted
        // allow super_admin to view submitted reports
        if (isSubmitted && !hasRole(auth.user, 'super_admin')) {
            toast.error('This report has been submitted and cannot be viewed here.')
            router.replace('/submitted-reports')
            return
        }
    } catch (error) {
        console.error('Error fetching client details:', error)
    }
}

onMounted(() => {
    fetchClientDetails()
    setActiveTabFromPath()
})

</script>

<style scoped>
button {
    flex-grow: 1;
}
</style>
