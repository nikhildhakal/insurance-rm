import api from '@/lib/axios'

const buildDateParams = (from, to) => {
    const params = {}
    if (from) params.from = from
    if (to) params.to = to
    return params
}

export const fetchTopWorkshops = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/workshops/top', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchTopWorkshopsWithLimit = async ({ from, to, limit } = {}) => {
    const params = buildDateParams(from, to)
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/workshops/top', { params })
    return data?.data || []
}

export const fetchTopSurveyors = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/surveyors/top', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchTopSurveyorsWithLimit = async ({ from, to, limit } = {}) => {
    const params = buildDateParams(from, to)
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/surveyors/top', { params })
    return data?.data || []
}

export const fetchNoClaimSurveyorSummary = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/surveyors/no-claims-summary', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchNoClaimSurveyorSummaryWithLimit = async ({ from, to, limit } = {}) => {
    const params = buildDateParams(from, to)
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/surveyors/no-claims-summary', { params })
    return data?.data || []
}

export const fetchTopClaimStatusUsers = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/claim-status/top', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchTopClaimStatusUsersWithLimit = async ({ from, to, limit } = {}) => {
    const params = buildDateParams(from, to)
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/claim-status/top', { params })
    return data?.data || []
}

export const fetchBranchStatistics = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/branch-statistics', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchPlaceOfIncidentStatistics = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/dashboard/place-of-incident-statistics', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchAdminDashboardStats = async () => {
    const { data } = await api.get('/api/dashboard/admin')
    return data
}

export const fetchCaseDetailStats = async ({ from, to } = {}) => {
    const params = {}
    if (from) params.from = from
    if (to) params.to = to
    const { data } = await api.get('/api/dashboard/case-detail-statistics', { params })
    return data
}

export const fetchClaimDurationStats = async ({ from, to, limit } = {}) => {
    const params = {}
    if (from) params.from = from
    if (to) params.to = to
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/dashboard/claim-duration-statistics', { params })
    return data?.data || []
}

export const fetchPortfolioStats = async ({ from, to } = {}) => {
    const params = {}
    if (from) params.from = from
    if (to) params.to = to
    const { data } = await api.get('/api/dashboard/portfolio-statistics', { params })
    return data
}

export const fetchAllAssigneeDetails = async ({ from, to } = {}) => {
    const { data } = await api.get('/api/claim-status/all-users', { params: buildDateParams(from, to) })
    return data?.data || []
}

export const fetchAllAssigneeDetailsWithLimit = async ({ from, to, limit } = {}) => {
    const params = buildDateParams(from, to)
    if (limit !== undefined && limit !== null) params.limit = limit
    const { data } = await api.get('/api/claim-status/all-users', { params })
    return data?.data || []
}

export const fetchAllAssigneeClaimDetails = async (userId, { from, to } = {}) => {
    const { data } = await api.get(`/api/claim-status/all-users/${userId}/claims`, { params: buildDateParams(from, to) })
    return data
}
