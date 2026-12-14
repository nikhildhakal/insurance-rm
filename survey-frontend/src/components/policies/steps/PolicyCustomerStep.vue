<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import NpDatePicker from '@/components/ui/NpDatePicker.vue'
import { insuranceTypeOptions } from '@/components/underwriting/templates/data/motorcycleScheduleRelations'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import NepaliDate from 'nepali-date-converter'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import {
    invalidatePolicyLookupCache,
    loadPolicyClientKyc,
    loadPolicyClients,
    loadPolicyReinsuranceCompanies,
} from '@/composables/usePolicyLookups'

const props = defineProps({
    embedded: { type: Boolean, default: false },
    activeStep: { type: Number, default: 1 },
    policy: { type: Object, required: true },
    isPropertyInsuranceProduct: { type: Boolean, default: false },
    controlFor: { type: Function, required: true },
    opts: { type: Function, required: true },
    updateSchedule4PolicyField: { type: Function, required: true },
    clientName: { type: String, default: '' },
    clientCode: { type: String, default: '' },
    clientId: { type: [String, Number], default: null },
    clientSelectable: { type: Boolean, default: false },
    agents: { type: Array, default: () => [] },
    developmentOfficers: { type: Array, default: () => [] },
    subDevelopmentOfficers: { type: Array, default: () => [] },
    banks: { type: Array, default: () => [] },
    remoteOptionsLoading: { type: Boolean, default: false },
    isRenewal: { type: Boolean, default: false },
    isMarineInsuranceClass: { type: Boolean, default: false },
})

const emit = defineEmits(['next', 'client-selected'])

const reinsuranceCompanies = ref([])
const reinsuranceCompaniesLoading = ref(false)
const coInsuredCompanyOptions = computed(() => {
    const options = reinsuranceCompanies.value.map(({ company_name }) => ({
        label: company_name,
        value: company_name,
    }))
    const selectedCompany = props.policy.co_insured_company

    if (selectedCompany && !options.some((option) => option.value === selectedCompany)) {
        options.push({ label: selectedCompany, value: selectedCompany })
    }

    return options
})

// Insured is fixed once a policy number exists, except on endorsements and unapproved ownership transfers.
const insuredLocked = computed(() => {
    const { policy_type: type, endorsement_type: endorsementType, policy_number: number, is_approved: approved } = props.policy
    if (type === 'ownership_transfer' || endorsementType === 'ownership_transfer_endorsement') return !!approved
    return props.isRenewal || (!!number && !/endorsement/i.test(String(type || '')))
})
const clientOptionsByField = { insured_name: ref([]), care_of: ref([]), proposer_name: ref([]), bank_finance: ref([]) }
const preloadedClients = ref([])
const selectedInsuredClientId = ref(props.clientId ?? '')
const originalAssociations = ref(null)
const createCustomerOpen = ref(false)
const customerSaving = ref(false)
const customerDraft = reactive({ c_name: '', c_address: '', c_phone: '', name_en: '', name_np: '', honour: '' })
const insuredBranches = ref([])
const filteredInsuredBranches = ref([])
const selectedInsuredBranchId = ref('')
const branchLoading = ref(false)
const proposerBranches = ref([])
const filteredProposerBranches = ref([])
const selectedProposerBranchId = ref('')
const proposerBranchLoading = ref(false)
const bankFinanceBranches = ref([])
const filteredBankFinanceBranches = ref([])
const selectedBankFinanceBranchId = ref('')
const bankFinanceBranchLoading = ref(false)
const careOfBranches = ref([])
const filteredCareOfBranches = ref([])
const selectedCareOfBranchId = ref('')
const careOfBranchLoading = ref(false)
const addBranchOpen = ref(false)
const branchSaving = ref(false)
const branchDraft = reactive({ branch_name_en: '', branch_name_np: '', branch_address: '', branch_address_np: '', phone: '', email: '' })
const clientLoadingByField = { insured_name: ref(false), care_of: ref(false), proposer_name: ref(false), bank_finance: ref(false) }
const searchedDevelopmentOfficers = ref([])
const searchedSubDevelopmentOfficers = ref([])
const preloadedDevelopmentOfficers = ref([])
const preloadedSubDevelopmentOfficers = ref([])
const selectionPending = reactive({
    insured_name: false,
    care_of: false,
    development_officer: false,
    sub_development_officer: false,
    agency: false,
    proposer_name: false,
    bank_finance: false,
})
const remoteOptions = {
    agency: ref([]),
}
const preloadedRemoteOptions = {
    agency: ref([]),
}
const remoteLoading = {
    agency: ref(false),
    development_officer: ref(false),
    sub_development_officer: ref(false),
}
let preloadPromise = null
let reinsuranceCompaniesLoad = null
let insuredBranchRequest = 0
let proposerBranchRequest = 0
let careOfBranchRequest = 0
let bankFinanceBranchRequest = 0

const selectedDevelopmentOfficer = computed(() =>
    officerOptions('development_officer').find((officer) => String(officer.id) === String(props.policy.development_officer)) ?? null,
)
const selectedSubDevelopmentOfficer = computed(() =>
    officerOptions('sub_development_officer').find((officer) => String(officer.id) === String(props.policy.sub_development_officer)) ?? null,
)
const selectedInsuredClient = computed(() =>
    clientOptionsByField.insured_name.value.find((client) => String(client.id) === String(selectedInsuredClientId.value)) ?? null,
)
const selectedInsuredBranch = computed(() =>
    insuredBranches.value.find((branch) => String(branch.id) === String(selectedInsuredBranchId.value)) ?? null,
)
const selectedProposerBranch = computed(() =>
    proposerBranches.value.find((branch) => String(branch.id) === String(selectedProposerBranchId.value)) ?? null,
)
const selectedCareOfBranch = computed(() =>
    careOfBranches.value.find((branch) => String(branch.id) === String(selectedCareOfBranchId.value)) ?? null,
)
const selectedBankFinanceBranch = computed(() =>
    bankFinanceBranches.value.find((branch) => String(branch.id) === String(selectedBankFinanceBranchId.value)) ?? null,
)
const selectedBankFinanceClient = computed(() =>
    preloadedClients.value.find((client) => String(client.id) === String(props.policy.bank_finance_client_id)) ?? null,
)
const selectedCareOfClient = computed(() =>
    clientOptionsByField.care_of.value.find((client) => String(client.id) === String(props.policy.care_of)) ?? null,
)
const selectedProposerClient = computed(() =>
    clientOptionsByField.proposer_name.value.find((client) => {
        if (props.policy.proposer_client_id !== null && props.policy.proposer_client_id !== undefined) {
            return String(client.id) === String(props.policy.proposer_client_id)
        }

        return String(client.kyc_name_en || client.c_name || '') === String(props.policy.proposer_name ?? '')
    }) ?? null,
)

const officerOptions = (field) => field === 'development_officer'
    ? searchedDevelopmentOfficers.value
    : searchedSubDevelopmentOfficers.value
const loadingForField = (field) =>
    (clientLoadingByField[field] ?? remoteLoading[field])?.value ?? false

const officerSelectOptions = (field) => officerOptions(field).map((officer) => ({
    value: officer.id,
    label: [officer.code, officer.name || officer.email || `User ${officer.id}`].filter(Boolean).join(' - '),
}))

const remoteSelectOptions = (field) => {
    if (field === 'development_officer' || field === 'sub_development_officer') return officerSelectOptions(field)
    const options = remoteOptions[field]?.value ?? []
    return options.map((option) => ({
        value: option.id,
        label: [option.name || option.email || `User ${option.id}`, option.phone].filter(Boolean).join(' - '),
    }))
}

const officerValue = (field, key) => {
    if (selectionPending[field]) return ''
    const officer = field === 'development_officer'
        ? selectedDevelopmentOfficer.value
        : selectedSubDevelopmentOfficer.value
    if (!officer) return ''
    if (key === 'branch') return officer.branch_code || officer.location || ''
    if (key === 'code') return officer.id ?? ''
    return officer[key] || ''
}

const clientValue = (field, key) => {
    if (selectionPending[field]) return ''
    const client = field === 'insured_name'
        ? selectedInsuredClient.value
        : field === 'care_of'
            ? selectedCareOfClient.value
            : field === 'bank_finance' ? selectedBankFinanceClient.value : selectedProposerClient.value
    if (!client) return ''
    if (key === 'honour') return client.kyc_honour || ''
    if (key === 'name') return client.kyc_name_en || client.c_name || ''
    if (key === 'nepali_name') return client.kyc_name_np || ''
    if (key === 'branch') {
        if (field === 'insured_name') return selectedInsuredBranch.value?.branch_name_en || selectedInsuredBranch.value?.branch_address || props.policy.branch_name || client.c_address || ''
        if (field === 'care_of') return selectedCareOfBranch.value?.branch_name_en || selectedCareOfBranch.value?.branch_address || props.policy.care_of_branch_name || client.c_address || ''
        if (field === 'proposer_name') return selectedProposerBranch.value?.branch_name_en || selectedProposerBranch.value?.branch_address || props.policy.proposer_branch_name || client.c_address || ''
        return client.c_address || ''
    }
    return ''
}

const clientSelectOptions = (field) => clientOptionsByField[field].value.map((client) => ({
        value: client.id,
        label: [client.c_name || `Customer ${client.id}`, client.c_phone].filter(Boolean).join(' - '),
    }))

const insuredOptions = computed(() => [
    {
        value: '__create__',
        label: customerDraft.c_name.trim()
            ? `+ Create new customer: ${customerDraft.c_name.trim()}`
            : '+ Create New Customer',
    },
    ...clientSelectOptions('insured_name'),
])

const branchOptions = computed(() => [
    { value: '__create_branch__', label: '+ Add New Branch' },
    ...filteredInsuredBranches.value.map((branch) => ({
        value: branch.id,
        label: [branch.branch_name_en, branch.branch_address].filter(Boolean).join(' - '),
    })),
])
const proposerBranchOptions = computed(() => [
    { value: '__create_branch__', label: '+ Add New Branch' },
    ...filteredProposerBranches.value.map((branch) => ({
        value: branch.id,
        label: [branch.branch_name_en, branch.branch_address].filter(Boolean).join(' - '),
    })),
])
const bankFinanceBranchOptions = computed(() => filteredBankFinanceBranches.value.map((branch) => ({
    value: branch.id, label: [branch.branch_name_en, branch.branch_address].filter(Boolean).join(' - '),
})))
const careOfBranchOptions = computed(() => filteredCareOfBranches.value.map((branch) => ({
    value: branch.id,
    label: [branch.branch_name_en, branch.branch_address].filter(Boolean).join(' - '),
})))

const codeSelectValue = (field) => ({
    development_officer: props.policy.development_officer,
    agency: props.policy.agency,
    proposer_name: selectedProposerClient.value?.id ?? '',
    bank_finance: props.policy.bank_finance_client_id,
    insured_name: selectedInsuredClientId.value,
    care_of: props.policy.care_of,
    sub_development_officer: props.policy.sub_development_officer,
}[field] ?? '')

const codeSelectOptions = (field) => {
    if (['insured_name', 'care_of', 'proposer_name', 'bank_finance'].includes(field)) {
        return clientOptionsByField[field].value.map((client) => ({ value: client.id, label: String(client.id ?? '') }))
    }

    const options = remoteOptions[field]?.value ?? officerOptions(field)
    return options.map((option) => ({
        value: option.id,
        label: String(option.id ?? 'N/A'),
    }))
}

function updateCodeSelection(field, value) {
    selectionPending[field] = false
    if (field === 'insured_name') return updateInsured(value)
    if (field === 'care_of') return updateCareOf(value)
    if (field === 'proposer_name') return updateProposer(value)
    if (field === 'development_officer') props.policy.development_officer = value
    else if (field === 'sub_development_officer') props.policy.sub_development_officer = value
    else if (field === 'agency') updateAgency(value)
    else if (field === 'bank_finance') updateBankFinanceClient(value)
}

const codeValue = (field) => {
    if (selectionPending[field]) return ''
    if (['development_officer', 'sub_development_officer'].includes(field)) return officerValue(field, 'code') || props.policy[field] || 'N/A'
    if (field === 'agency') return props.policy.agency || 'N/A'
    if (['insured_name', 'care_of', 'proposer_name', 'bank_finance'].includes(field)) {
        const client = field === 'insured_name'
            ? selectedInsuredClient.value
            : field === 'care_of'
                ? selectedCareOfClient.value
                : field === 'bank_finance' ? selectedBankFinanceClient.value : selectedProposerClient.value
        const clientId = client?.id ?? codeSelectValue(field) ?? (field === 'insured_name' ? props.clientId : '')
        return clientId !== '' && clientId !== null && clientId !== undefined ? clientId : 'N/A'
    }
    return 'N/A'
}

const associationValue = (field, key) => {
    if (selectionPending[field]) return ''
    if (key === 'branch') {
        if (field === 'bank_finance') return selectedBankFinanceBranch.value?.branch_name_en || selectedBankFinanceBranch.value?.branch_address || props.policy.bank_finance_branch_name || props.policy.bank_finance_address
        if (field === 'agency') return props.policy.agency_branch_name
        if (field === 'care_of') return selectedCareOfBranch.value?.branch_name_en || selectedCareOfBranch.value?.branch_address || props.policy.care_of_branch_name || clientValue(field, 'branch')
        if (['development_officer', 'sub_development_officer'].includes(field)) return officerValue(field, 'branch')
        if (['insured_name', 'care_of', 'proposer_name'].includes(field)) return clientValue(field, 'branch')
        return props.policy.branch_name
    }
    if (key === 'honour') {
        if (field === 'bank_finance') return 'M/s'
        if (field === 'agency') return props.policy.agency_honour
        if (['development_officer', 'sub_development_officer'].includes(field)) return officerValue(field, 'honour')
        if (['insured_name', 'care_of', 'proposer_name'].includes(field)) return clientValue(field, 'honour')
        return props.policy.honour
    }
    if (key === 'name') {
        if (field === 'bank_finance') return clientValue(field, 'name') || props.policy.bank_finance
        if (field === 'agency') return props.policy.agency_name
        if (['development_officer', 'sub_development_officer'].includes(field)) return officerValue(field, 'name')
        if (['insured_name', 'care_of', 'proposer_name'].includes(field)) return clientValue(field, 'name')
        return props.policy.name_english
    }
    if (key === 'nepali_name') {
        if (field === 'bank_finance') return clientValue(field, 'nepali_name') || props.policy.bank_finance_np
        if (field === 'agency') return props.policy.agency_nepali_name
        if (['development_officer', 'sub_development_officer'].includes(field)) return officerValue(field, 'nepali_name')
        if (['insured_name', 'care_of', 'proposer_name'].includes(field)) return clientValue(field, 'nepali_name')
        return props.policy.name_nepali
    }
    return ''
}

/*
async function loadClients(field, search) {
    const query = String(search ?? '').trim()
    if (query.length < 3) {
        clientOptionsByField[field].value = []
        return
    }

    const requestId = ++clientSearchRequest[field]
    clientLoadingByField[field].value = true
    clientErrorByField[field].value = ''

    try {
        const { data } = await api.get('/api/policy/clients', { params: { search: query, per_page: 20 } })
        if (requestId === clientSearchRequest[field]) clientOptionsByField[field].value = data.data ?? data
    } catch {
        if (requestId === clientSearchRequest[field]) {
            clientOptionsByField[field].value = []
            clientErrorByField[field].value = 'Unable to load clients.'
        }
    } finally {
        if (requestId === clientSearchRequest[field]) clientLoadingByField[field].value = false
    }
}

const hasSelection = (field) => {
    const value = ['insured_name', 'care_of'].includes(field)
        ? field === 'insured_name' ? selectedInsuredClientId.value : props.policy.care_of
        : codeSelectValue(field)
    return value !== null && value !== undefined && String(value) !== ''
}

function searchClients(field, search) {
    const query = String(search ?? '').trim()
    clearTimeout(clientSearchTimer[field])
    clientSearchRequest[field]++
    selectionPending[field] = Boolean(query)
    if (query.length < 3) {
        if (query === '' && hasSelection(field)) {
            clientLoadingByField[field].value = false
            return
        }
        clientOptionsByField[field].value = []
        clientLoadingByField[field].value = false
        clientErrorByField[field].value = ''
        return
    }

    clientLoadingByField[field].value = true
    clientSearchTimer[field] = setTimeout(() => loadClients(field, query), 250)
}

function searchRemote(field, search) {
    const query = String(search ?? '').trim()
    clearTimeout(remoteTimers[field])
    const requestId = (remoteRequests[field] ?? 0) + 1
    remoteRequests[field] = requestId
    selectionPending[field] = Boolean(query)
    if (query.length < 3) {
        if (query === '' && hasSelection(field)) {
            remoteLoading[field].value = false
            return
        }
        if (field === 'development_officer') searchedDevelopmentOfficers.value = []
        else if (field === 'sub_development_officer') searchedSubDevelopmentOfficers.value = []
        else remoteOptions[field].value = []
        remoteLoading[field].value = false
        remoteErrors[field].value = ''
        return
    }

    remoteLoading[field].value = true
    remoteTimers[field] = setTimeout(async () => {
        remoteLoading[field].value = true
        remoteErrors[field].value = ''
        try {
            const params = field === 'development_officer' || field === 'sub_development_officer'
                ? { role: field === 'development_officer' ? 'dev_officer' : 'sub_dev_officer', search: query }
                : field === 'agency'
                    ? { role: 'agent', search: query }
                    : { search: query, per_page: 20 }
            const endpoint = field === 'development_officer' || field === 'sub_development_officer' || field === 'agency'
                ? '/api/users/by-role'
                : '/api/users'
            const { data } = await api.get(endpoint, { params })
            if (requestId !== remoteRequests[field]) return
            const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
            if (field === 'development_officer') searchedDevelopmentOfficers.value = list
            else if (field === 'sub_development_officer') searchedSubDevelopmentOfficers.value = list
            else remoteOptions[field].value = field === 'agency' ? list.filter(isUserActive) : list
        } catch {
            if (requestId === remoteRequests[field]) {
                remoteErrors[field].value = 'Unable to load options.'
            }
        } finally {
            if (requestId === remoteRequests[field]) remoteLoading[field].value = false
        }
    }, 250)
}
*/

const optionText = (option) => [
    option?.code,
    option?.name,
    option?.c_name,
    option?.kyc_name_en,
    option?.email,
    option?.phone,
    option?.bank_name,
].filter(Boolean).join(' ').toLowerCase()

const filterPreloadedOptions = (options, search) => {
    const query = String(search ?? '').trim().toLowerCase()
    return query ? options.filter((option) => optionText(option).includes(query)) : [...options]
}

const loadReinsuranceCompanies = async () => {
    if (reinsuranceCompaniesLoad) return reinsuranceCompaniesLoad

    reinsuranceCompaniesLoading.value = true
    reinsuranceCompaniesLoad = (async () => {
        try {
            reinsuranceCompanies.value = await loadPolicyReinsuranceCompanies()
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to load reinsurance companies')
        } finally {
            reinsuranceCompaniesLoading.value = false
            reinsuranceCompaniesLoad = null
        }
    })()
    return reinsuranceCompaniesLoad
}

const preloadDropdownOptions = async () => {
    clientLoadingByField.insured_name.value = true
    clientLoadingByField.care_of.value = true
    clientLoadingByField.proposer_name.value = true
    clientLoadingByField.bank_finance.value = true

    let clients = []
    try {
        clients = await loadPolicyClients()
    } catch {
        // The cache only marks successful requests as loaded, so a later
        // visit can retry if the client list could not be fetched.
    }

    preloadedClients.value = clients
    clientOptionsByField.insured_name.value = [...clients]
    clientOptionsByField.care_of.value = [...clients]
    clientOptionsByField.proposer_name.value = [...clients]
    clientOptionsByField.bank_finance.value = [...clients]
    if (props.policy.proposer_client_id === null || props.policy.proposer_client_id === undefined) {
        const existingProposer = clients.find((client) =>
            String(client.kyc_name_en || client.c_name || '') === String(props.policy.proposer_name ?? ''),
        )
        if (existingProposer) props.policy.proposer_client_id = existingProposer.id
    }

    if (!originalAssociations.value) {
        const policyKeys = [
            'development_officer', 'sub_development_officer', 'agency', 'agency_code',
            'agency_branch_name', 'agency_honour', 'agency_honour_np', 'agency_name',
            'agency_nepali_name', 'insurance_agent_details', 'agent_license_no',
            'agent_registration_no', 'agent_marketing_code', 'proposer_client_id', 'proposer_name',
            'bank_finance_client_id', 'bank_finance_id', 'bank_finance', 'bank_finance_np',
            'bank_finance_address', 'bank_finance_address_np', 'bank_finance_phone',
            'bank_finance_branch_id', 'bank_finance_branch_name', 'proposer_branch_id', 'proposer_branch_name', 'insured_branch_id', 'branch_name',
            'care_of', 'care_of_branch_id', 'care_of_branch_name',
        ]
        originalAssociations.value = {
            policy: Object.fromEntries(policyKeys.map((key) => [key, props.policy[key]])),
            insuredClientId: selectedInsuredClientId.value,
            insuredBranchId: selectedInsuredBranchId.value || props.policy.insured_branch_id || '',
            careOfBranchId: selectedCareOfBranchId.value || props.policy.care_of_branch_id || '',
            bankFinanceBranchId: selectedBankFinanceBranchId.value || props.policy.bank_finance_branch_id || '',
        }
    }

    clientLoadingByField.insured_name.value = false
    clientLoadingByField.care_of.value = false
    clientLoadingByField.proposer_name.value = false
    clientLoadingByField.bank_finance.value = false
}

function clearNewAssociations() {
    const original = originalAssociations.value
    if (!original) return

    Object.assign(props.policy, original.policy)
    selectedInsuredClientId.value = original.insuredClientId ?? ''
    selectedInsuredBranchId.value = original.insuredBranchId ?? ''
    selectedCareOfBranchId.value = original.careOfBranchId ?? ''
    selectedBankFinanceBranchId.value = original.bankFinanceBranchId ?? ''
    Object.keys(selectionPending).forEach((field) => { selectionPending[field] = false })
    customerDraft.c_name = ''
    clientOptionsByField.insured_name.value = [...preloadedClients.value]
    clientOptionsByField.care_of.value = [...preloadedClients.value]
    clientOptionsByField.proposer_name.value = [...preloadedClients.value]
    clientOptionsByField.bank_finance.value = [...preloadedClients.value]
    searchedDevelopmentOfficers.value = [...preloadedDevelopmentOfficers.value]
    searchedSubDevelopmentOfficers.value = [...preloadedSubDevelopmentOfficers.value]
    remoteOptions.agency.value = [...preloadedRemoteOptions.agency.value]
    loadInsuredBranches(selectedInsuredClientId.value)
    loadCareOfBranches(props.policy.care_of)
    loadBankFinanceBranches(props.policy.bank_finance_client_id)
    const client = preloadedClients.value.find(
        (item) => String(item.id) === String(selectedInsuredClientId.value),
    ) ?? null
    emit('client-selected', {
        clientId: selectedInsuredClientId.value || null,
        clientName: client?.c_name || '',
        client,
    })
}

const ensureDropdownOptions = () => {
    if (preloadPromise) return preloadPromise
    preloadPromise = preloadDropdownOptions().finally(() => { preloadPromise = null })
    return preloadPromise
}

const ensureCustomerStepData = () => ensureDropdownOptions()

watch(
    [() => props.agents, () => props.developmentOfficers, () => props.subDevelopmentOfficers],
    ([agents, developmentOfficers, subDevelopmentOfficers]) => {
        preloadedDevelopmentOfficers.value = [...developmentOfficers]
        searchedDevelopmentOfficers.value = [...developmentOfficers]
        preloadedSubDevelopmentOfficers.value = [...subDevelopmentOfficers]
        searchedSubDevelopmentOfficers.value = [...subDevelopmentOfficers]
        preloadedRemoteOptions.agency.value = [...agents]
        remoteOptions.agency.value = [...agents]
    },
    { immediate: true },
)
watch(
    () => props.remoteOptionsLoading,
    (loading) => {
        Object.values(remoteLoading).forEach((state) => { state.value = loading })
    },
    { immediate: true },
)

// New local filtering over the preloaded API options; no 3-character API request is required.
function searchClients(field, search) {
    const query = String(search ?? '').trim()
    if (field === 'insured_name') customerDraft.c_name = query
    selectionPending[field] = Boolean(query)
    clientOptionsByField[field].value = filterPreloadedOptions(preloadedClients.value, query)
}

function searchRemote(field, search) {
    const query = String(search ?? '').trim()
    selectionPending[field] = Boolean(query)
    const source = field === 'development_officer'
        ? preloadedDevelopmentOfficers.value
        : field === 'sub_development_officer'
            ? preloadedSubDevelopmentOfficers.value
            : preloadedRemoteOptions[field]?.value ?? []
    const filtered = filterPreloadedOptions(source, query)
    if (field === 'development_officer') searchedDevelopmentOfficers.value = filtered
    else if (field === 'sub_development_officer') searchedSubDevelopmentOfficers.value = filtered
    else remoteOptions[field].value = filtered
}

function confirmRemoteSelection(field) {
    selectionPending[field] = false
}

function updateCareOf(clientId) {
    selectionPending.care_of = false
    props.policy.care_of = clientId === '' || clientId === null ? null : Number(clientId)
    selectedCareOfBranchId.value = ''
    props.policy.care_of_branch_id = null
    props.policy.care_of_branch_name = ''
}

function updateProposer(clientId) {
    selectionPending.proposer_name = false
    const client = clientOptionsByField.proposer_name.value.find((item) => String(item.id) === String(clientId))
    props.policy.proposer_client_id = client?.id ?? null
    props.policy.proposer_name = client ? client.kyc_name_en || client.c_name || '' : ''
    selectedProposerBranchId.value = ''
    props.policy.proposer_branch_id = null
    props.policy.proposer_branch_name = ''
    loadProposerBranches(client?.id)
}

function updateInsured(clientId) {
    if (clientId === '__create__') {
        openCreateCustomer(customerDraft.c_name)
        return
    }
    selectionPending.insured_name = false
    selectedInsuredClientId.value = clientId === '' || clientId === null ? '' : Number(clientId)
    const client = clientOptionsByField.insured_name.value.find((item) => String(item.id) === String(clientId)) ?? null
    selectedInsuredBranchId.value = ''
    props.policy.insured_branch_id = null
    props.policy.branch_name = ''
    loadInsuredBranches(selectedInsuredClientId.value)
    emit('client-selected', {
        clientId: clientId === '' || clientId === null ? null : Number(clientId),
        clientName: client?.c_name || '',
        client,
    })
}

async function loadInsuredBranches(clientId) {
    const requestId = ++insuredBranchRequest
    if (!clientId) {
        insuredBranches.value = []
        filteredInsuredBranches.value = []
        branchLoading.value = false
        return
    }
    branchLoading.value = true
    try {
        const data = await loadPolicyClientKyc(clientId)
        if (requestId !== insuredBranchRequest) return
        insuredBranches.value = data.branches || []
        filteredInsuredBranches.value = [...insuredBranches.value]
    } catch (error) {
        if (requestId !== insuredBranchRequest) return
        insuredBranches.value = []
        filteredInsuredBranches.value = []
        toast.error(error.response?.data?.message || 'Unable to load insured customer branches')
    } finally {
        if (requestId === insuredBranchRequest) branchLoading.value = false
    }
}

async function loadProposerBranches(clientId) {
    const requestId = ++proposerBranchRequest
    if (!clientId) {
        proposerBranches.value = []
        filteredProposerBranches.value = []
        proposerBranchLoading.value = false
        return
    }
    proposerBranchLoading.value = true
    try {
        const data = await loadPolicyClientKyc(clientId)
        if (requestId !== proposerBranchRequest) return
        proposerBranches.value = data.branches || []
        filteredProposerBranches.value = [...proposerBranches.value]
    } catch (error) {
        if (requestId !== proposerBranchRequest) return
        proposerBranches.value = []
        filteredProposerBranches.value = []
        toast.error(error.response?.data?.message || "Unable to load proposer's branches")
    } finally {
        if (requestId === proposerBranchRequest) proposerBranchLoading.value = false
    }
}

async function loadBankFinanceBranches(clientId) {
    const requestId = ++bankFinanceBranchRequest
    if (!clientId) {
        bankFinanceBranches.value = []
        filteredBankFinanceBranches.value = []
        bankFinanceBranchLoading.value = false
        return
    }

    bankFinanceBranchLoading.value = true
    try {
        const data = await loadPolicyClientKyc(clientId)
        if (requestId !== bankFinanceBranchRequest) return
        bankFinanceBranches.value = data.branches || []
        filteredBankFinanceBranches.value = [...bankFinanceBranches.value]
    } catch (error) {
        if (requestId !== bankFinanceBranchRequest) return
        bankFinanceBranches.value = []
        filteredBankFinanceBranches.value = []
        toast.error(error.response?.data?.message || 'Unable to load Bank/Finance customer branches')
    } finally {
        if (requestId === bankFinanceBranchRequest) bankFinanceBranchLoading.value = false
    }
}

async function loadCareOfBranches(clientId) {
    const requestId = ++careOfBranchRequest
    if (!clientId) {
        careOfBranches.value = []
        filteredCareOfBranches.value = []
        careOfBranchLoading.value = false
        return
    }

    careOfBranchLoading.value = true
    try {
        const data = await loadPolicyClientKyc(clientId)
        if (requestId !== careOfBranchRequest) return
        careOfBranches.value = data.branches || []
        filteredCareOfBranches.value = [...careOfBranches.value]
    } catch (error) {
        if (requestId !== careOfBranchRequest) return
        careOfBranches.value = []
        filteredCareOfBranches.value = []
        toast.error(error.response?.data?.message || 'Unable to load C/o customer branches')
    } finally {
        if (requestId === careOfBranchRequest) careOfBranchLoading.value = false
    }
}

function searchInsuredBranches(search) {
    const query = String(search ?? '').trim().toLowerCase()
    filteredInsuredBranches.value = query
        ? insuredBranches.value.filter((branch) => [branch.branch_name_en, branch.branch_name_np, branch.branch_address].filter(Boolean).join(' ').toLowerCase().includes(query))
        : [...insuredBranches.value]
}

function searchProposerBranches(search) {
    const query = String(search ?? '').trim().toLowerCase()
    filteredProposerBranches.value = query
        ? proposerBranches.value.filter((branch) => [branch.branch_name_en, branch.branch_name_np, branch.branch_address].filter(Boolean).join(' ').toLowerCase().includes(query))
        : [...proposerBranches.value]
}

function searchBankFinanceBranches(search) {
    const query = String(search ?? '').trim().toLowerCase()
    filteredBankFinanceBranches.value = query
        ? bankFinanceBranches.value.filter((branch) => [branch.branch_name_en, branch.branch_name_np, branch.branch_address].filter(Boolean).join(' ').toLowerCase().includes(query))
        : [...bankFinanceBranches.value]
}

function searchCareOfBranches(search) {
    const query = String(search ?? '').trim().toLowerCase()
    filteredCareOfBranches.value = query
        ? careOfBranches.value.filter((branch) => [branch.branch_name_en, branch.branch_name_np, branch.branch_address].filter(Boolean).join(' ').toLowerCase().includes(query))
        : [...careOfBranches.value]
}

function updateInsuredBranch(branchId) {
    if (branchId === '__create_branch__') {
        openAddBranch()
        return
    }
    selectedInsuredBranchId.value = branchId || ''
    props.policy.insured_branch_id = branchId ? Number(branchId) : null
    const branch = insuredBranches.value.find((item) => String(item.id) === String(branchId))
    props.policy.branch_name = branch?.branch_name_en || branch?.branch_address || ''
}

function updateProposerBranch(branchId) {
    if (branchId === '__create_branch__') {
        openAddBranch('proposer_name')
        return
    }
    selectedProposerBranchId.value = branchId || ''
    props.policy.proposer_branch_id = branchId ? Number(branchId) : null
    const branch = proposerBranches.value.find((item) => String(item.id) === String(branchId))
    props.policy.proposer_branch_name = branch?.branch_name_en || branch?.branch_address || ''
}

function updateCareOfBranch(branchId) {
    if (branchId === '__create_branch__') {
        openAddBranch('care_of')
        return
    }
    selectedCareOfBranchId.value = branchId || ''
    props.policy.care_of_branch_id = branchId ? Number(branchId) : null
    const branch = careOfBranches.value.find((item) => String(item.id) === String(branchId))
    props.policy.care_of_branch_name = branch?.branch_name_en || branch?.branch_address || ''
}

function updateBankFinanceBranch(branchId) {
    if (branchId === '__create_branch__') {
        openAddBranch('bank_finance')
        return
    }
    selectedBankFinanceBranchId.value = branchId || ''
    props.policy.bank_finance_branch_id = branchId ? Number(branchId) : null
    const branch = bankFinanceBranches.value.find((item) => String(item.id) === String(branchId))
    props.policy.bank_finance_branch_name = branch?.branch_name_en || branch?.branch_address || ''
    props.policy.bank_finance_address = branch
        ? branch.branch_address || branch.branch_name_en || ''
        : selectedBankFinanceClient.value?.c_address || ''
}

const branchOwnerField = ref('insured_name')

function openAddBranch(field = 'insured_name') {
    branchOwnerField.value = field
    Object.assign(branchDraft, { branch_name_en: '', branch_name_np: '', branch_address: '', branch_address_np: '', phone: '', email: '' })
    addBranchOpen.value = true
}

async function createBranch() {
    const clients = {
        insured_name: selectedInsuredClient.value,
        proposer_name: selectedProposerClient.value,
        bank_finance: selectedBankFinanceClient.value,
        care_of: selectedCareOfClient.value,
    }
    const client = clients[branchOwnerField.value]
    if (!client?.id || !branchDraft.branch_name_en.trim()) {
        toast.error('Branch name is required')
        return
    }
    branchSaving.value = true
    try {
        const { data } = await api.post(`/api/clients/${client.id}/branches`, {
            ...branchDraft,
            branch_name_en: branchDraft.branch_name_en.trim(),
        })
        const branchLists = {
            insured_name: [insuredBranches, filteredInsuredBranches, selectedInsuredBranchId],
            proposer_name: [proposerBranches, filteredProposerBranches, selectedProposerBranchId],
            bank_finance: [bankFinanceBranches, filteredBankFinanceBranches, selectedBankFinanceBranchId],
            care_of: [careOfBranches, filteredCareOfBranches, selectedCareOfBranchId],
        }
        const [branches, filteredBranches, selectedBranchId] = branchLists[branchOwnerField.value]
        branches.value = [...branches.value, data]
        filteredBranches.value = [...branches.value]
        selectedBranchId.value = data.id
        if (branchOwnerField.value === 'insured_name') updateInsuredBranch(data.id)
        else if (branchOwnerField.value === 'proposer_name') updateProposerBranch(data.id)
        else if (branchOwnerField.value === 'bank_finance') updateBankFinanceBranch(data.id)
        else updateCareOfBranch(data.id)
        invalidatePolicyLookupCache(`client-kyc:${client.id}`)
        addBranchOpen.value = false
        toast.success('Branch added')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Unable to add branch')
    } finally {
        branchSaving.value = false
    }
}

function openCreateCustomer(name = '') {
    Object.assign(customerDraft, { c_name: String(name).trim(), c_address: '', c_phone: '', name_en: String(name).trim(), name_np: '', honour: '' })
    createCustomerOpen.value = true
}

function editInsuredDraft(key, value) {
    const client = selectedInsuredClient.value
    if (!client) return
    client[key] = value
}

const insuredEditValue = (key) => {
    const client = selectedInsuredClient.value
    if (!client) return ''

    if (key === 'branch') return client.c_address || ''
    if (key === 'name') return client.kyc_name_en || client.name_en || client.c_name || ''
    if (key === 'nepali_name') return client.kyc_name_np || client.name_np || ''
    return client.kyc_honour || ''
}

async function saveInsuredDetails() {
    const client = selectedInsuredClient.value
    if (!client?.id) return
    try {
        const { data } = await api.put(`/api/clients/${client.id}/underwriting`, {
            c_name: client.c_name || '',
            c_address: client.c_address || '',
            c_phone: client.c_phone || '',
            email: client.email || null,
            name_en: client.kyc_name_en || '',
            name_np: client.kyc_name_np || '',
            honour: client.kyc_honour || '',
        })
        invalidatePolicyLookupCache('clients')
        invalidatePolicyLookupCache(`client-kyc:${client.id}`)
        const index = preloadedClients.value.findIndex((item) => String(item.id) === String(client.id))
        if (client.kyc_name_en) client.c_name = client.kyc_name_en
        if (index !== -1) preloadedClients.value[index] = { ...preloadedClients.value[index], ...client, ...data, kyc_name_en: client.kyc_name_en, kyc_name_np: client.kyc_name_np, kyc_honour: client.kyc_honour }
        emit('client-selected', { clientId: client.id, clientName: client.c_name || '', client })
        toast.success('Customer details updated')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Unable to update customer details')
    }
}

async function createCustomer() {
    if (!customerDraft.c_name.trim() || !customerDraft.c_address.trim() || !customerDraft.c_phone.trim()) {
        toast.error('Name, address, and phone are required')
        return
    }
    customerSaving.value = true
    try {
        const { data } = await api.post('/api/clients/underwriting', {
            c_name: customerDraft.c_name.trim(), c_address: customerDraft.c_address.trim(), c_phone: customerDraft.c_phone.trim(),
            name_en: customerDraft.name_en.trim(), name_np: customerDraft.name_np.trim(), honour: customerDraft.honour.trim(),
        })
        invalidatePolicyLookupCache('clients')
        const client = { ...data, kyc_name_en: customerDraft.name_en, kyc_name_np: customerDraft.name_np, kyc_honour: customerDraft.honour }
        preloadedClients.value = [client, ...preloadedClients.value]
        Object.values(clientOptionsByField).forEach((options) => { options.value = [client, ...options.value] })
        createCustomerOpen.value = false
        await updateInsured(client.id)
        toast.success('Customer created')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Unable to create customer')
    } finally {
        customerSaving.value = false
    }
}

function findAgent(value) {
    const normalized = String(value ?? '').trim()
    if (!normalized) return null

    return [...remoteOptions.agency.value, ...props.agents].find((agent) =>
        String(agent?.id ?? '').trim() === normalized ||
        String(agent?.name ?? '').trim() === normalized
    ) ?? null
}

function clearAgencyDetails() {
    props.policy.agency_code = ''
    props.policy.agency_branch_name = ''
    props.policy.agency_honour = ''
    props.policy.agency_honour_np = ''
    props.policy.agency_name = ''
    props.policy.agency_nepali_name = ''
    props.policy.insurance_agent_details = ''
    props.policy.agent_license_no = ''
    props.policy.agent_registration_no = ''
    props.policy.agent_marketing_code = ''
}

function syncAgencyDetails(agent) {
    props.policy.agency_code = agent.code || agent.license_no || ''
    props.policy.agency_branch_name = agent.branch_name || agent.branch_code || agent.location || ''
    props.policy.agency_honour = agent.honour || ''
    props.policy.agency_honour_np = agent.honour_np || ''
    props.policy.agency_name = agent.name || ''
    props.policy.agency_nepali_name = agent.nepali_name || ''
    props.policy.insurance_agent_details = agent.name || ''
    props.policy.agent_license_no = agent.license_no || ''
    props.policy.agent_registration_no = agent.agent_registration_no || ''
    props.policy.agent_marketing_code = agent.agent_marketing_code || ''
}

function updateAgency(value) {
    selectionPending.agency = false
    if (value === '' || value === null || value === undefined) {
        props.policy.agency = ''
        clearAgencyDetails()
        return
    }

    const agent = findAgent(value)
    props.policy.agency = agent?.id ?? value

    if (agent) syncAgencyDetails(agent)
    else clearAgencyDetails()
}

function updateBankFinanceClient(clientId) {
    selectionPending.bank_finance = false
    selectedBankFinanceBranchId.value = ''
    if (clientId === '' || clientId === null) {
        props.policy.bank_finance_client_id = null
        props.policy.bank_finance_id = ''
        props.policy.bank_finance = ''
        props.policy.bank_finance_np = ''
        props.policy.bank_finance_address = ''
        props.policy.bank_finance_address_np = ''
        props.policy.bank_finance_phone = ''
        props.policy.bank_finance_branch_id = null
        props.policy.bank_finance_branch_name = ''
        return
    }

    const client = preloadedClients.value.find((item) => String(item.id) === String(clientId))
    props.policy.bank_finance_client_id = Number(clientId)
    props.policy.bank_finance_id = ''
    props.policy.bank_finance = client?.kyc_name_en || client?.c_name || ''
    props.policy.bank_finance_np = client?.kyc_name_np || ''
    props.policy.bank_finance_address = client?.c_address || ''
    props.policy.bank_finance_address_np = ''
    props.policy.bank_finance_phone = client?.c_phone || ''
    props.policy.bank_finance_branch_id = null
    props.policy.bank_finance_branch_name = ''
}

const now = new Date()
const padDatePart = (value) => String(value).padStart(2, '0')
const adToBs = (value) => {
    if (!value) return ''
    try {
        return new NepaliDate(new Date(`${value}T00:00:00`)).format('YYYY-MM-DD')
    } catch {
        return ''
    }
}

const policyDateTimestamp = (value) => {
    const match = String(value ?? '').slice(0, 10).match(/^(\d{4})-(\d{2})-(\d{2})$/)
    if (!match) return null
    const [, yearPart, monthPart, dayPart] = match
    const year = Number(yearPart)
    const month = Number(monthPart)
    const day = Number(dayPart)
    const timestamp = Date.UTC(year, month - 1, day)
    const date = new Date(timestamp)
    if (
        date.getUTCFullYear() !== year ||
        date.getUTCMonth() !== month - 1 ||
        date.getUTCDate() !== day
    ) return null
    return timestamp
}

const todayTimestamp = () => {
    const now = new Date()
    return Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())
}

const isPolicyExpired = computed(() => {
    const end = policyDateTimestamp(props.policy.policy_period_to)
    return end !== null && end < todayTimestamp()
})

const policyPeriodDays = computed(() => {
    const start = policyDateTimestamp(props.policy.policy_period_from)
    const end = policyDateTimestamp(props.policy.policy_period_to)
    if (start === null || end === null || end < start) return ''
    return Math.round((end - start) / 86400000)
})

if (!props.policy.issue_date_ad) {
    props.policy.issue_date_ad = `${now.getFullYear()}-${padDatePart(now.getMonth() + 1)}-${padDatePart(now.getDate())}`
}
if (!props.policy.proposal_date) props.policy.proposal_date = props.policy.issue_date_ad
if (!props.policy.policy_period_from) props.policy.policy_period_from = props.policy.issue_date_ad
if (!props.policy.policy_period_to) {
    const policyEnd = new Date(`${props.policy.policy_period_from}T00:00:00`)
    policyEnd.setFullYear(policyEnd.getFullYear() + 1)
    props.policy.policy_period_to = `${policyEnd.getFullYear()}-${padDatePart(policyEnd.getMonth() + 1)}-${padDatePart(policyEnd.getDate())}`
}
props.policy.policy_period_from_bs = adToBs(props.policy.policy_period_from)
props.policy.policy_period_to_bs = adToBs(props.policy.policy_period_to)

const updatePeriodFromAd = (value) => { props.policy.policy_period_from_bs = adToBs(value) }
const updatePeriodToAd = (value) => { props.policy.policy_period_to_bs = adToBs(value) }

watch(() => props.policy.policy_period_from, (value) => {
    props.policy.policy_period_from_bs = adToBs(value)
})
watch(() => props.policy.policy_period_to, (value) => {
    props.policy.policy_period_to_bs = adToBs(value)
})
watch(() => props.policy.policy_period_from_bs, () => {
    const value = adToBs(props.policy.policy_period_from)
    if (props.policy.policy_period_from_bs !== value) props.policy.policy_period_from_bs = value
})
watch(() => props.policy.policy_period_to_bs, () => {
    const value = adToBs(props.policy.policy_period_to)
    if (props.policy.policy_period_to_bs !== value) props.policy.policy_period_to_bs = value
})

onMounted(() => {
    if (!props.embedded || props.activeStep === 1) ensureCustomerStepData()
})

watch(() => props.activeStep, (step) => {
    if (step === 1) ensureCustomerStepData()
})

watch(
    [() => props.policy.type_of_insurance, () => props.activeStep],
    ([typeOfInsurance, step]) => {
        const customerStepVisible = !props.embedded || step === 1
        if (customerStepVisible && typeOfInsurance === 'coinsurance') loadReinsuranceCompanies()
    },
    { immediate: true },
)

watch(() => props.policy.type_of_insurance, (value) => {
    if (value === '' || value === null || value === undefined) props.policy.type_of_insurance = 'direct'
}, { immediate: true })

watch(() => props.clientId, (value) => {
    selectedInsuredClientId.value = value ?? ''
    selectedInsuredBranchId.value = props.policy.insured_branch_id ?? ''
    loadInsuredBranches(value)
}, { immediate: true })

watch(() => props.policy.proposer_client_id, (clientId) => {
    selectedProposerBranchId.value = props.policy.proposer_branch_id ?? ''
    loadProposerBranches(clientId)
}, { immediate: true })

watch(() => props.policy.care_of, (clientId) => {
    selectedCareOfBranchId.value = props.policy.care_of_branch_id ?? ''
    loadCareOfBranches(clientId)
}, { immediate: true })

watch(() => props.policy.bank_finance_client_id, (clientId) => {
    selectedBankFinanceBranchId.value = props.policy.bank_finance_branch_id ?? ''
    loadBankFinanceBranches(clientId)
}, { immediate: true })

watch(
    [() => props.policy.agency, () => props.agents],
    ([agency]) => {
        if (agency === '' || agency === null || agency === undefined) {
            clearAgencyDetails()
            return
        }

        const agent = findAgent(agency)
        if (!agent) return

        if (String(props.policy.agency) !== String(agent.id)) props.policy.agency = agent.id
        syncAgencyDetails(agent)
    },
    { immediate: true },
)

</script>

<template>
    <section v-if="!embedded || activeStep === 1" class="flex flex-col gap-3 p-3">
        <div class="order-0 flex items-center justify-between gap-2">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Customer & Associated</p>
            <div class="flex items-center gap-2">
                <AppButton
                    type="button"
                    variant="secondary"
                    size="xs"
                    :disabled="!originalAssociations"
                    @click="clearNewAssociations"
                >
                    Clear
                </AppButton>
                <AppButton type="button" size="xs" @click="emit('next')">Next</AppButton>
            </div>
        </div>
        <div v-if="false" class="order-5 rounded-lg border border-sky-200 bg-sky-50/30 p-3 dark:border-sky-900/50 dark:bg-sky-950/10 grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            <AppInput v-model="policy.proposer_name" label="Proposer's Name (प्रस्तावकको नाम)" />
            <AppInput v-model="policy.proposer_address" label="Proposer's Address (प्रस्तावकको ठेगाना)" />
            <AppInput v-model="policy.proposer_occupation" label="Proposer's Occupation (प्रस्तावकको पेसा)" />
            <!-- <AppInput v-model="policy.questionnaire_date_ad" label="Date of Questionnaire (A.D.)" type="date" /> -->
            <NpDatePicker v-model="policy.risk_start_date" label="Risk Commencement Date (जोखिम वहन गर्न शुरु हुने मिति)" />
            <AppInput v-model="policy.risk_start_time" type="time" label="Risk Commencement Time (जोखिम वहन गर्न शुरु हुने समय)" />
            <AppInput v-model="policy.covered_risks" type="textarea" :rows="2" label="Risks Covered (रक्षावरण गरिएका जोखिमहरु)" class="sm:col-span-2 lg:col-span-3" />
        </div>

        <div class="order-1 overflow-x-auto">
            <table class="customer-associators-table w-full min-w-307.5 table-fixed border-collapse bg-white text-sm dark:bg-gray-900">
                <colgroup>
                    <col class="w-42.5" />
                    <col class="w-37.5" />
                    <col class="w-70" />
                    <col class="w-47.5" />
                    <col class="w-22.5" />
                    <col class="w-55" />
                    <col class="w-47.5" />
                </colgroup>
                <thead class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <tr>
                        <th class="customer-head bg-gray-100 text-left dark:bg-gray-800">Customer Associators</th>
                        <th class="customer-head bg-gray-100 text-left dark:bg-gray-800">Code</th>
                        <th class="customer-head text-left">Name (English)</th>
                        <th class="customer-head text-left">Branch Name</th>
                        <th class="customer-head text-left">Honour</th>
                        <th class="customer-head text-left">Name (English)</th>
                        <th class="customer-head text-left">Name Nepali</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in [
                        { label: 'Department Officer', field: 'development_officer' },
                        { label: 'Agency', field: 'agency' },
                        { label: `Proposer's Name`, field: 'proposer_name' },
                        { label: 'Insured Name', field: 'insured_name' },
                        { label: 'Bank/Finance', field: 'bank_finance' },
                        { label: 'C/o', field: 'care_of' },
                        { label: 'Sub Development Officer', field: 'sub_development_officer' },
                    ]" :key="row.field" class="border-b border-sky-100 last:border-0 dark:border-sky-900/50">
                        <th class="customer-cell bg-white text-left font-medium dark:bg-gray-900">{{ row.label }}</th>
                        <td class="customer-cell bg-white dark:bg-gray-900">
                            <AppSelect
                                v-if="['development_officer', 'agency', 'proposer_name', 'care_of', 'bank_finance', 'sub_development_officer', 'insured_name'].includes(row.field)"
                                :model-value="codeSelectValue(row.field)"
                                label=""
                                :options="codeSelectOptions(row.field)"
                                :sort-options="false"
                                :placeholder="`Search ${row.label.toLowerCase()} code or name`"
                                clearable
                                :loading="loadingForField(row.field)"
                                :disabled="insuredLocked && row.field === 'insured_name'"
                                @search="['insured_name', 'care_of', 'proposer_name', 'bank_finance'].includes(row.field) ? searchClients(row.field, $event) : searchRemote(row.field, $event)"
                                @update:model-value="updateCodeSelection(row.field, $event)"
                            />
                            <AppInput v-else :model-value="codeValue(row.field)" label="" disabled readonly />
                        </td>
                        <td class="customer-cell">
                            <AppSelect
                                v-if="row.field === 'insured_name'"
                                :model-value="selectedInsuredClientId"
                                label=""
                                :options="insuredOptions"
                                :sort-options="false"
                                placeholder="Select customer"
                                clearable
                                :loading="loadingForField('insured_name')"
                                :disabled="insuredLocked"
                                @search="searchClients('insured_name', $event)"
                                @update:model-value="updateInsured"
                            />
                            <AppSelect v-else-if="row.field === 'development_officer'" v-model="policy.development_officer" label="" :options="remoteSelectOptions('development_officer')" :sort-options="false" :loading="loadingForField('development_officer')" @search="searchRemote('development_officer', $event)" @update:model-value="confirmRemoteSelection('development_officer')" />
                            <AppSelect v-else-if="row.field === 'sub_development_officer'" v-model="policy.sub_development_officer" label="" :options="remoteSelectOptions('sub_development_officer')" :sort-options="false" :loading="loadingForField('sub_development_officer')" @search="searchRemote('sub_development_officer', $event)" @update:model-value="confirmRemoteSelection('sub_development_officer')" />
                            <AppSelect
                                v-else-if="row.field === 'agency'"
                                :model-value="policy.agency"
                                label=""
                                :options="remoteSelectOptions('agency')"
                                :sort-options="false"
                                placeholder="Select agency"
                                clearable
                                :loading="loadingForField('agency')"
                                @search="searchRemote('agency', $event)"
                                @update:model-value="updateAgency"
                            />
                            <AppSelect
                                v-else-if="row.field === 'bank_finance'"
                                :model-value="policy.bank_finance_client_id"
                                label=""
                                :options="clientSelectOptions('bank_finance')"
                                placeholder="Select Bank/Finance customer"
                                clearable
                                :loading="loadingForField('bank_finance')"
                                @search="searchClients('bank_finance', $event)"
                                @update:model-value="updateBankFinanceClient"
                            />
                            <AppSelect
                                v-else-if="row.field === 'care_of'"
                                :model-value="policy.care_of"
                                label=""
                                :options="clientSelectOptions('care_of')"
                                placeholder="Select customer"
                                clearable
                                :loading="loadingForField('care_of')"
                                @search="searchClients('care_of', $event)"
                                @update:model-value="updateCareOf"
                            />
                            <AppSelect
                                v-else-if="row.field === 'proposer_name'"
                                :model-value="selectedProposerClient?.id ?? ''"
                                label=""
                                :options="clientSelectOptions('proposer_name')"
                                placeholder="Select proposer"
                                clearable
                                :loading="loadingForField('proposer_name')"
                                @search="searchClients('proposer_name', $event)"
                                @update:model-value="updateProposer"
                            />
                            <component v-else :is="controlFor(row.field)" v-model="policy[row.field]" label="" :options="opts(row.field)" />
                        </td>
                        <td class="customer-cell">
                            <AppSelect
                                v-if="row.field === 'insured_name'"
                                :model-value="selectedInsuredBranchId"
                                :options="branchOptions"
                                :sort-options="false"
                                placeholder="Select branch"
                                clearable
                                :loading="branchLoading"
                                :disabled="isRenewal"
                                @search="searchInsuredBranches"
                                @update:model-value="updateInsuredBranch"
                            />
                            <AppSelect
                                v-else-if="row.field === 'proposer_name'"
                                :model-value="selectedProposerBranchId"
                                :options="proposerBranchOptions"
                                :sort-options="false"
                                :placeholder="proposerBranchLoading ? 'Loading branches' : policy.proposer_client_id ? 'Select branch' : 'Select proposer first'"
                                clearable
                                :loading="proposerBranchLoading"
                                @search="searchProposerBranches"
                                @update:model-value="updateProposerBranch"
                            />
                            <AppSelect
                                v-else-if="row.field === 'bank_finance'"
                                :model-value="selectedBankFinanceBranchId"
                                :options="[{ value: '__create_branch__', label: '+ Add New Branch' }, ...bankFinanceBranchOptions]"
                                :sort-options="false"
                                :placeholder="bankFinanceBranchLoading ? 'Loading branches' : policy.bank_finance_client_id ? 'Select branch' : 'Select Bank/Finance first'"
                                clearable
                                :loading="bankFinanceBranchLoading"
                                @search="searchBankFinanceBranches"
                                @update:model-value="updateBankFinanceBranch"
                            />
                            <AppSelect
                                v-else-if="row.field === 'care_of'"
                                :model-value="selectedCareOfBranchId"
                                :options="[{ value: '__create_branch__', label: '+ Add New Branch' }, ...careOfBranchOptions]"
                                :sort-options="false"
                                :placeholder="careOfBranchLoading ? 'Loading branches' : policy.care_of ? 'Select branch' : 'Select C/o first'"
                                clearable
                                :loading="careOfBranchLoading"
                                @search="searchCareOfBranches"
                                @update:model-value="updateCareOfBranch"
                            />
                            <AppInput v-else :model-value="associationValue(row.field, 'branch')" label="" disabled readonly />
                        </td>
                        <td class="customer-cell">
                            <AppInput v-if="row.field === 'insured_name'" :model-value="insuredEditValue('honour')" label="" :disabled="isRenewal" @update:model-value="editInsuredDraft('kyc_honour', $event)" @blur="saveInsuredDetails" />
                            <AppInput v-else :model-value="associationValue(row.field, 'honour')" label="" disabled readonly />
                        </td>
                        <td class="customer-cell">
                            <AppInput v-if="row.field === 'insured_name'" :model-value="insuredEditValue('name')" label="" :disabled="isRenewal" @update:model-value="editInsuredDraft('kyc_name_en', $event)" @blur="saveInsuredDetails" />
                            <AppInput v-else :model-value="associationValue(row.field, 'name')" label="" disabled readonly />
                        </td>
                        <td class="customer-cell">
                            <AppInput v-if="row.field === 'insured_name'" :model-value="insuredEditValue('nepali_name')" label="" :disabled="isRenewal" @update:model-value="editInsuredDraft('kyc_name_np', $event)" @blur="saveInsuredDetails" />
                            <AppInput v-else :model-value="associationValue(row.field, 'nepali_name')" label="" disabled readonly />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="order-2 rounded-lg border border-sky-200 bg-sky-50/30 p-3 dark:border-sky-900/50 dark:bg-sky-950/10">
            <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                <p class="m-0 text-sm font-semibold text-gray-700 dark:text-gray-300">Policy Information</p>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <!-- <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Policy No.</span> -->
                    <div class="w-80">
                        <AppInput :model-value="policy.policy_number" disabled readonly />
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Policy No. automatically generated</span>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-x-3 gap-y-2 sm:grid-cols-2 lg:grid-cols-6">
                <div class="w-full min-w-0 max-w-45">
                    <AppInput v-model="policy.proposal_date" label="Date of Proposal" type="date" />
                </div>
                <div class="w-full min-w-0 max-w-45">
                    <AppInput v-model="policy.issue_date_ad" label="Date of Issue (A.D.)" type="date" />
                </div>
                <div class="w-full min-w-0 max-w-50">
                    <AppInput v-model="policy.policy_period_from" :label="isMarineInsuranceClass ? 'Voyage From (A.D.)' : 'Policy Period From (A.D.)'" type="date" @update:model-value="updatePeriodFromAd" />
                </div>
                <div class="w-full min-w-0 max-w-50">
                    <AppInput v-model="policy.policy_period_to" :label="isMarineInsuranceClass ? 'Voyage To (A.D.)' : 'Policy Period To (A.D.)'" type="date" @update:model-value="updatePeriodToAd" />
                </div>
                <div class="w-full min-w-0 max-w-50">
                    <div class="mb-0.5 flex items-center gap-1">
                        <span class="text-xs font-medium text-gray-700 dark:text-gray-300">No. of Days</span>
                        <span v-if="isPolicyExpired" class="text-[10px] font-medium text-red-600 dark:text-red-400">Expired</span>
                    </div>
                    <AppInput :model-value="policyPeriodDays" disabled readonly />
                </div>
                <input v-model="policy.policy_period_from_bs" type="hidden" name="policy_period_from_bs" />
                <input v-model="policy.policy_period_to_bs" type="hidden" name="policy_period_to_bs" />
                <div class="w-full min-w-0 max-w-50">
                    <AppSelect v-model="policy.type_of_insurance" label="Type of Policy" :options="insuranceTypeOptions" option-label="label_np" />
                </div>
                <template v-if="policy.type_of_insurance === 'coinsurance'">
                    <div class="w-full max-w-65">
                        <AppSelect v-model="policy.co_insured_company" label="Co-insured Company" :options="coInsuredCompanyOptions" :loading="reinsuranceCompaniesLoading" />
                    </div>
                    <div class="w-full max-w-45">
                        <AppInput v-model="policy.co_insured_percentage" label="Our Share Percentage" type="number" input-mode="decimal" min="0" max="100" />
                    </div>
                </template>
            </div>
        </div>

        <!-- <div v-if="!isPropertyInsuranceProduct" class="order-3 rounded-lg border border-sky-200 bg-sky-50/30 p-3 dark:border-sky-900/50 dark:bg-sky-950/10">
            <Schedule4PolicyFieldsEditor :values="policy" :show-notes="false"
                @update-field="updateSchedule4PolicyField" />
        </div> -->
    </section>
    <AppTeleport v-model="createCustomerOpen" title="Create New Customer" size="lg">
        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2" @submit.prevent="createCustomer">
            <AppInput v-model="customerDraft.c_name" label="Customer Name" required />
            <AppInput v-model="customerDraft.c_address" label="Branch / Address" required />
            <AppInput v-model="customerDraft.c_phone" label="Phone" type="tel" required />
            <AppInput v-model="customerDraft.name_en" label="Name (English)" />
            <AppInput v-model="customerDraft.name_np" label="Name (Nepali)" />
            <AppInput v-model="customerDraft.honour" label="Honour" />
            <div class="flex justify-end gap-2 sm:col-span-2">
                <AppButton type="button" variant="ghost" @click="createCustomerOpen = false">Cancel</AppButton>
                <AppButton type="submit" :loading="customerSaving">Create Customer</AppButton>
            </div>
        </form>
    </AppTeleport>
    <AppTeleport v-model="addBranchOpen" title="Add New Branch" size="lg">
        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2" @submit.prevent="createBranch">
            <AppInput v-model="branchDraft.branch_name_en" label="Branch Name (English)" required />
            <AppInput v-model="branchDraft.branch_name_np" label="Branch Name (Nepali)" />
            <AppInput v-model="branchDraft.branch_address" label="Branch Address (English)" />
            <AppInput v-model="branchDraft.branch_address_np" label="Branch Address (Nepali)" />
            <AppInput v-model="branchDraft.phone" label="Phone" type="tel" />
            <AppInput v-model="branchDraft.email" label="Email" type="email" />
            <div class="flex justify-end gap-2 sm:col-span-2">
                <AppButton type="button" variant="ghost" @click="addBranchOpen = false">Cancel</AppButton>
                <AppButton type="submit" :loading="branchSaving">Add Branch</AppButton>
            </div>
        </form>
    </AppTeleport>
</template>

<style scoped>
.cell {
    border: 1px solid rgb(226 232 240);
    padding: 0.5rem 0.75rem;
    min-height: 36px;
}
.customer-associators-table {
    border: 0;
}
.customer-head {
    border: 1px solid rgb(226 232 240);
    padding: 0.4rem 0.5rem;
    font-size: 0.6875rem;
    font-weight: 500;
}
.customer-cell {
    border: 1px solid rgb(226 232 240);
    padding: 0.35rem 0.5rem;
    font-size: 0.75rem;
    min-height: 44px;
    vertical-align: middle;
}
.customer-associators-table :deep(input),
.customer-associators-table :deep(textarea) {
    font-size: 0.75rem !important;
    min-height: 1.75rem;
    height: 1.75rem;
    padding: 0.25rem 0.375rem !important;
    border-radius: 0.25rem;
}
.customer-associators-table :deep(input:disabled),
.customer-associators-table :deep(input[readonly]),
.customer-associators-table :deep(textarea:disabled),
.customer-associators-table :deep(textarea[readonly]) {
    color: rgb(31 41 55);
    opacity: 1;
}
.customer-associators-table :deep(label) {
    font-size: 0.6875rem;
}
.customer-associators-table :deep(.app-select-control) {
    --vs-font-size: 0.75rem;
    --vs-min-height: 1.75rem;
    --vs-padding-y: 0.125rem;
    --vs-padding-x: 0.375rem;
    --vs-border-radius: 0.25rem;
}
.customer-head:nth-child(1),
.customer-cell:nth-child(1) {
    position: sticky;
    left: 0;
    z-index: 3;
}
.customer-head:nth-child(2),
.customer-cell:nth-child(2) {
    position: sticky;
    left: 170px;
    z-index: 3;
    box-shadow: 2px 0 3px rgb(15 23 42 / 0.08);
}
.customer-head:nth-child(-n + 2) {
    z-index: 4;
}
:global(.dark .customer-associators-table),
:global(.dark .customer-associators-table .customer-head),
:global(.dark .customer-associators-table .customer-cell) {
    border-color: rgb(51 65 85);
}
:global(.dark .customer-associators-table input:disabled),
:global(.dark .customer-associators-table input[readonly]),
:global(.dark .customer-associators-table textarea:disabled),
:global(.dark .customer-associators-table textarea[readonly]) {
    color: rgb(209 213 219) !important;
    -webkit-text-fill-color: rgb(209 213 219);
    opacity: 1 !important;
}
.sheet-head {
    border: 1px solid rgb(203 213 225);
    padding: 0.5rem 0.75rem;
}
:global(.dark) .cell { border-color: rgb(15 23 42); }
:global(.dark) .sheet-head { border-color: rgb(15 23 42); }
</style>
