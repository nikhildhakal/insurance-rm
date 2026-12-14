import { defineStore } from 'pinia'
import api from '@/lib/axios'

const emptyAddress = () => ({ province_id: '', district_id: '', local_level_id: '', ward_no: '', tole: '' })

const clientKycStoreOptions = {
    state: () => ({
        clientId: null,
        client: null,
        loading: false,
        saving: false,
        currentStep: 1,

        kyc: {},
        family: {},
        company: {},
        branches: [],
        directors: [],
        signatories: [],
        riskFactorIds: [],
        addresses: [], // personal client addresses (context: 'permanent')
    }),

    actions: {
        resetClientState() {
            this.client = null
            this.kyc = {}
            this.family = {}
            this.company = {}
            this.branches = []
            this.directors = []
            this.signatories = []
            this.riskFactorIds = []
            this.addresses = []
            this.currentStep = 1
        },

        async load(clientId) {
            this.clientId = clientId
            this.resetClientState()
            this.loading = true
            try {
                const { data } = await api.get(`/api/clients/${clientId}/kyc`)
                this.client = data
                this.kyc = data.kyc_detail || {}
                this.family = data.family_detail || {}
                this.company = data.company_detail || {}
                this.branches = data.branches || []
                this.directors = data.directors || []
                this.signatories = data.signatories || []
                this.riskFactorIds = (data.risk_factors || []).map(r => r.id)
                this.addresses = data.addresses || []
            } finally {
                this.loading = false
            }
        },

        async saveKyc(payload) {
            this.saving = true
            try {
                if (this.clientId === 'new') {
                    const address = [payload.province_id, payload.district_id, payload.local_level_id, payload.ward_no, payload.tole]
                        .filter(Boolean).join(', ') || 'N/A'
                    const { data: client } = await api.post('/api/clients/underwriting', {
                        c_name: payload.name_en,
                        c_phone: payload.mobile_number || payload.phone_no || '0000000000',
                        c_address: address,
                    })
                    this.clientId = client.id
                    this.client = client
                }
                const { data } = await api.put(`/api/clients/${this.clientId}/kyc`, { kyc: payload })
                this.kyc = {
                    ...this.kyc,
                    ...data.kyc_detail,
                }
                return data
            } finally {
                this.saving = false
            }
        },

        async saveFamily(payload) {
            this.saving = true
            try {
                const { data } = await api.put(`/api/clients/${this.clientId}/kyc`, { family: payload })
                this.family = data.family_detail || this.family
                return data
            } finally {
                this.saving = false
            }
        },

        async saveCompany(payload) {
            this.saving = true
            try {
                const { data } = await api.put(`/api/clients/${this.clientId}/kyc`, { company: payload })
                this.company = data.company_detail || this.company
                return data
            } finally {
                this.saving = false
            }
        },

        async saveRiskFactors(ids) {
            this.saving = true
            try {
                await api.put(`/api/clients/${this.clientId}/kyc`, { risk_factor_ids: ids })
                this.riskFactorIds = ids
            } finally {
                this.saving = false
            }
        },

        // ---- Directors ----
        async addDirector(payload) {
            const { data } = await api.post(`/api/clients/${this.clientId}/directors`, payload)
            this.directors.push(data)
            return data
        },
        async updateDirector(id, payload) {
            payload.append('_method', 'PUT')
            const { data } = await api.post(`/api/clients/${this.clientId}/directors/${id}`, payload)
            const i = this.directors.findIndex(d => d.id === id)
            if (i !== -1) this.directors[i] = data
            return data
        },
        async removeDirector(id) {
            await api.delete(`/api/clients/${this.clientId}/directors/${id}`)
            this.directors = this.directors.filter(d => d.id !== id)
        },

        // ---- Signatories ----
        async addSignatory(payload) {
            const { data } = await api.post(`/api/clients/${this.clientId}/signatories`, payload)
            this.signatories.push(data)
            return data
        },
        async updateSignatory(id, payload) {
            payload.append('_method', 'PUT')
            const { data } = await api.post(`/api/clients/${this.clientId}/signatories/${id}`, payload)
            const i = this.signatories.findIndex(s => s.id === id)
            if (i !== -1) this.signatories[i] = data
            return data
        },
        async removeSignatory(id) {
            await api.delete(`/api/clients/${this.clientId}/signatories/${id}`)
            this.signatories = this.signatories.filter(s => s.id !== id)
        },

        // ---- Branches ----
        async addBranch(payload) {
            const { data } = await api.post(`/api/clients/${this.clientId}/branches`, payload)
            this.branches.push(data)
            return data
        },
        async updateBranch(id, payload) {
            const { data } = await api.put(`/api/clients/${this.clientId}/branches/${id}`, payload)
            const i = this.branches.findIndex(b => b.id === id)
            if (i !== -1) this.branches[i] = data
            return data
        },
        async removeBranch(id) {
            await api.delete(`/api/clients/${this.clientId}/branches/${id}`)
            this.branches = this.branches.filter(b => b.id !== id)
        },

        setStep(step) {
            this.currentStep = step
        },

        isCompanyType() {
            // adjust this check once customer_type lookup values are confirmed;
            // treat non-"Individual" as company-like for skipping Step 4
            return this.kyc.customer_type_id && this.kyc.customer_type_label !== 'Individual'
        },
    },
}

const storeDefinitions = new Map()

export function useClientKycStore(clientId = 'default') {
    const id = `clientKyc:${String(clientId || 'default')}`
    if (!storeDefinitions.has(id)) {
        storeDefinitions.set(id, defineStore(id, clientKycStoreOptions))
    }
    return storeDefinitions.get(id)()
}

export { emptyAddress }
