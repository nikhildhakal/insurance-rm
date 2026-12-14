import { ref } from 'vue'
import api from '@/lib/axios'
import { isUserActive } from '@/lib/licenceStatus'

// These refs and request caches are module-scoped so policy views can share
// lookups even when their component instances are mounted separately.
const products = ref([])
const agents = ref([])
const devOfficers = ref([])
const subDevOfficers = ref([])
const banks = ref([])
const templates = ref([])

const loadedLookups = new Set()
const lookupValues = new Map()
const lookupRequests = new Map()
const lookupVersions = new Map()

async function loadCachedLookup(key, loader, force = false) {
  if (lookupRequests.has(key)) return lookupRequests.get(key)
  if (!force && loadedLookups.has(key)) return lookupValues.get(key)

  const version = lookupVersions.get(key) || 0
  const request = Promise.resolve()
    .then(loader)
    .then((value) => {
      if ((lookupVersions.get(key) || 0) === version) {
        lookupValues.set(key, value)
        loadedLookups.add(key)
      }
      return value
    })
    .finally(() => {
      if (lookupRequests.get(key) === request) lookupRequests.delete(key)
    })

  lookupRequests.set(key, request)
  return request
}

const responseList = (data) =>
  Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []

export async function loadPolicyClients(force = false) {
  return loadCachedLookup(
    'clients',
    async () => {
      const { data } = await api.get('/api/policy/clients', { params: { per_page: 1000 } })
      return responseList(data)
    },
    force,
  )
}

export async function loadPolicyRoleUsers(role, force = false) {
  return loadCachedLookup(
    `role:${role}`,
    async () => {
      const { data } = await api.get('/api/users/by-role', { params: { role } })
      return responseList(data)
    },
    force,
  )
}

export async function loadPolicyReinsuranceCompanies(force = false) {
  return loadCachedLookup(
    'reinsurance-companies',
    async () => {
      const { data } = await api.get('/api/reinsurance-companies', { params: { per_page: 1000 } })
      return responseList(data).filter((company) => company.company_name)
    },
    force,
  )
}

export async function loadPolicyClientKyc(clientId, force = false) {
  if (!clientId) return null
  return loadCachedLookup(
    `client-kyc:${clientId}`,
    async () => {
      const { data } = await api.get(`/api/clients/${clientId}/kyc`)
      return data
    },
    force,
  )
}

// Call after a successful mutation that changes a cached lookup. Omitting the
// key clears every lookup; callers can also pass clients, role:agent,
// reinsurance-companies, or client-kyc:<id>.
export function invalidatePolicyLookupCache(key) {
  if (key) {
    lookupVersions.set(key, (lookupVersions.get(key) || 0) + 1)
    loadedLookups.delete(key)
    lookupValues.delete(key)
    lookupRequests.delete(key)
    return
  }

  for (const cacheKey of new Set([
    ...loadedLookups,
    ...lookupValues.keys(),
    ...lookupRequests.keys(),
  ])) {
    lookupVersions.set(cacheKey, (lookupVersions.get(cacheKey) || 0) + 1)
  }
  loadedLookups.clear()
  lookupValues.clear()
  lookupRequests.clear()
}

export function usePolicyLookups() {
  async function loadProducts(force = false) {
    products.value = await loadCachedLookup(
      'products',
      async () => {
        const { data } = await api.get('/api/products', { params: { per_page: 100 } })
        return responseList(data)
      },
      force,
    )
  }

  async function loadTemplates(departmentId = null, productId = null) {
    const params = {}
    if (departmentId) params.department_id = departmentId
    if (productId) params.product_id = productId
    try {
      const { data } = await api.get('/api/policy/templates', { params })
      templates.value = data
    } catch {
      templates.value = []
    }
  }

  async function loadAgents(force = false) {
    try {
      agents.value = (await loadPolicyRoleUsers('agent', force)).filter(isUserActive)
    } catch {
      agents.value = []
    }
  }

  async function loadDevOfficers(force = false) {
    try {
      devOfficers.value = await loadPolicyRoleUsers('dev_officer', force)
    } catch {
      devOfficers.value = []
    }
  }

  async function loadSubDevOfficers(force = false) {
    try {
      subDevOfficers.value = await loadPolicyRoleUsers('sub_dev_officer', force)
    } catch {
      subDevOfficers.value = []
    }
  }

  async function loadBanks(force = false) {
    try {
      banks.value = await loadCachedLookup(
        'banks',
        async () => {
          const { data } = await api.get('/api/banks', { params: { per_page: 1000 } })
          return responseList(data)
        },
        force,
      )
    } catch {
      banks.value = []
    }
  }

  return {
    products,
    agents,
    devOfficers,
    subDevOfficers,
    banks,
    templates,
    loadProducts,
    loadTemplates,
    loadAgents,
    loadDevOfficers,
    loadSubDevOfficers,
    loadBanks,
  }
}
