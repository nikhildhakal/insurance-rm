import { ref, computed } from 'vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

export function useDocumentWorkflow(getDocumentKey, upsertDocument) {
    // Available transitions cache
    const availableTransitions = ref({})

    // Transition execution
    const showWorkflowModal = ref(false)
    const transitionTarget = ref(null)
    const selectedTransition = ref(null)
    const transitionAssignableUsers = ref([])
    const transitionUsersLoading = ref(false)
    const workflowSaving = ref(false)
    const workflowError = ref('')
    const workflowForm = ref({ user_ids: [], remarks: '' })

    const showSignatureModal = ref(false)
    const signatureTarget = ref(null)
    const signatureLoading = ref(false)

    // Flow details
    const showFlowModal = ref(false)
    const flowTarget = ref(null)

    // Apply workflow
    const workflows = ref([])
    const showApplyWorkflowModal = ref(false)
    const applyWorkflowTarget = ref(null)
    const applyWorkflowSelected = ref(null)
    const applyWorkflowSearch = ref('')
    const applyWorkflowSaving = ref(false)
    const applyWorkflowError = ref('')

    const workflowTitle = computed(() => selectedTransition.value?.name ?? 'Execute Transition')
    const workflowSubmitLabel = computed(() => selectedTransition.value?.name ?? 'Submit')
    const flowModalTitle = computed(() =>
        flowTarget.value ? `Workflow Flow — ${flowTarget.value.name}` : 'Workflow Flow')

    const showShareModal = ref(false)
    const shareTarget = ref(null)
    const shareLinks = ref([])
    const shareLoading = ref(false)
    const shareSaving = ref(false)
    const shareExpiryDays = ref(7)

    const openShare = async (doc) => {
        shareTarget.value = doc
        shareLinks.value = []
        showShareModal.value = true
        shareLoading.value = true
        try {
            const { data } = await api.get(
                `/api/document-management/documents/${doc.public_id || doc.id}/share-links`
            )
            shareLinks.value = Array.isArray(data) ? data : (data?.data ?? [])
        } catch {
            toast.error('Failed to load share links')
        } finally {
            shareLoading.value = false
        }
    }

    const generateShareLink = async () => {
        shareSaving.value = true
        try {
            const { data } = await api.post(
                `/api/document-management/documents/${shareTarget.value.public_id || shareTarget.value.id}/share-links`,
                { expires_in_days: shareExpiryDays.value }
            )
            shareLinks.value.unshift(data)
            toast.success('Share link generated')
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to generate link')
        } finally {
            shareSaving.value = false
        }
    }

    const revokeShareLink = async (link) => {
        try {
            await api.delete(
                `/api/document-management/documents/${shareTarget.value.public_id || shareTarget.value.id}/share-links/${link.id}`
            )
            shareLinks.value = shareLinks.value.filter(l => l.id !== link.id)
            toast.success('Link revoked')
        } catch {
            toast.error('Failed to revoke link')
        }
    }

    const copyShareLink = (token) => {
        const url = `${api.defaults.baseURL}/api/share/${token}`
        navigator.clipboard.writeText(url)
        toast.success('Link copied to clipboard')
    }

    const filteredApplyWorkflows = computed(() => {
        const q = applyWorkflowSearch.value.trim().toLowerCase()
        return workflows.value.filter(w =>
            w.is_active &&
            (!q || w.name.toLowerCase().includes(q) ||
                (w.description || '').toLowerCase().includes(q)))
    })

    const workflowFlowEntries = computed(() => {
        const actions = Array.isArray(flowTarget.value?.workflow_actions)
            ? [...flowTarget.value.workflow_actions] : []
        return actions
            .map((action, index) => ({
                key: action.id || `${index}-${action.action}-${action.acted_at}`,
                index,
                action: action.action || 'draft',
                label: formatWorkflowStatus(action.action),
                from: action.from_user?.name || 'System',
                to: action.to_user?.name || null,
                remarks: typeof action.remarks === 'string' ? action.remarks.trim() : '',
                date: action.acted_at || action.created_at,
                timestamp: new Date(action.acted_at || action.created_at || 0).getTime(),
            }))
            .sort((a, b) => a.timestamp - b.timestamp || a.index - b.index)
    })

    const getAvailableTransitions = (doc) =>
        availableTransitions.value[getDocumentKey(doc)] ?? []

    const fetchAvailableTransitions = async (doc) => {
        const key = getDocumentKey(doc)
        if (!doc.workflow_id || availableTransitions.value[key]) return
        try {
            const { data } = await api.get(
                `/api/document-management/documents/${key}/available-transitions`)
            availableTransitions.value[key] = data
        } catch {
            availableTransitions.value[key] = []
        }
    }

    const clearTransitionsCache = (doc) => {
        delete availableTransitions.value[getDocumentKey(doc)]
    }

    const fetchWorkflows = async () => {
        try {
            const { data } = await api.get('/api/document-management/workflows')
            const items = Array.isArray(data) ? data : (data?.data || [])
            workflows.value = [...items].sort((a, b) =>
                (a.name || '').localeCompare(b.name || ''))
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to load workflows')
        }
    }

    // Transition modal
    const openTransition = async (doc, transition) => {
        transitionTarget.value = doc
        selectedTransition.value = transition
        workflowForm.value = { user_ids: [], remarks: '' }
        workflowError.value = ''
        showWorkflowModal.value = true

        if (transition.requires_recipient) {
            transitionUsersLoading.value = true
            try {
                const { data } = await api.get(
                    `/api/document-management/transitions/${transition.id}/assignable-users`)
                transitionAssignableUsers.value =
                    Array.isArray(data) ? data : (data?.data ?? [])
            } catch {
                transitionAssignableUsers.value = []
            } finally {
                transitionUsersLoading.value = false
            }
        } else {
            transitionAssignableUsers.value = []
        }
    }

    const closeWorkflowModal = () => {
        showWorkflowModal.value = false
        transitionTarget.value = null
        workflowError.value = ''
    }

    const submitWorkflow = async () => {
        if (!transitionTarget.value || !selectedTransition.value) return
        workflowError.value = ''

        const transition = selectedTransition.value
        const selectedUserIds = workflowForm.value.user_ids
            .map(id => Number(id)).filter(Boolean)

        if (transition.requires_recipient && selectedUserIds.length === 0) {
            workflowError.value = 'Please select at least one recipient.'
            return
        }

        workflowSaving.value = true
        try {
            const { data } = await api.post(
                `/api/document-management/documents/${getDocumentKey(transitionTarget.value)}/transition`,
                {
                    transition_id: transition.id,
                    user_ids: selectedUserIds,
                    remarks: workflowForm.value.remarks.trim() || null,
                })
            upsertDocument(data?.document || data)
            clearTransitionsCache(transitionTarget.value)
            closeWorkflowModal()
            toast.success(data?.message ?? `${transition.name} completed`)
        } catch (error) {
            workflowError.value = error.response?.data?.message || 'Failed to execute transition'
            toast.error(workflowError.value)
        } finally {
            workflowSaving.value = false
        }
    }

    // Signature modal
    const openSignature = (doc) => {
        signatureTarget.value = doc
        showSignatureModal.value = true
    }

    const closeSignatureModal = () => {
        showSignatureModal.value = false
        signatureTarget.value = null
    }

    const viewSignature = (documentId) => {
        signatureLoading.value = true
        try {
            const signatureUrl = `${api.defaults.baseURL}/api/document-management/documents/${documentId}/signature`
            if (window.Capacitor?.isNativePlatform()) {
                window.open(signatureUrl, '_system')
            } else {
                window.open(signatureUrl, '_blank')
            }
        } catch (error) {
            console.error('Error opening signature:', error)
            toast.error('Failed to open signature')
        } finally {
            signatureLoading.value = false
        }
    }

    const onSigned = (updatedDoc) => {
        upsertDocument(updatedDoc)
        clearTransitionsCache(updatedDoc)
    }

    // Flow details modal
    const openFlowDetails = (doc) => { flowTarget.value = doc; showFlowModal.value = true }
    const closeFlowModal = () => { showFlowModal.value = false; flowTarget.value = null }

    // Apply workflow modal
    const openApplyWorkflow = (doc) => {
        applyWorkflowTarget.value = doc
        applyWorkflowSelected.value = null
        applyWorkflowSearch.value = ''
        applyWorkflowError.value = ''
        showApplyWorkflowModal.value = true
    }

    const closeApplyWorkflowModal = () => {
        showApplyWorkflowModal.value = false
        applyWorkflowTarget.value = null
        applyWorkflowSelected.value = null
    }

    const submitApplyWorkflow = async () => {
        if (!applyWorkflowTarget.value || !applyWorkflowSelected.value) return
        applyWorkflowError.value = ''
        applyWorkflowSaving.value = true
        try {
            const { data } = await api.post(
                `/api/document-management/documents/${getDocumentKey(applyWorkflowTarget.value)}/apply-workflow`,
                { workflow_id: applyWorkflowSelected.value })
            upsertDocument(data?.document || data)
            closeApplyWorkflowModal()
            toast.success('Workflow applied successfully')
        } catch (error) {
            applyWorkflowError.value = error.response?.data?.message || 'Failed to apply workflow'
            toast.error(applyWorkflowError.value)
        } finally {
            applyWorkflowSaving.value = false
        }
    }

    return {
        // transitions
        availableTransitions, getAvailableTransitions,
        fetchAvailableTransitions, clearTransitionsCache,
        showWorkflowModal, selectedTransition, transitionAssignableUsers,
        transitionUsersLoading, workflowSaving, workflowError, workflowForm,
        workflowTitle, workflowSubmitLabel,
        openTransition, closeWorkflowModal, submitWorkflow,
        // flow details
        showFlowModal, flowTarget, flowModalTitle, workflowFlowEntries,
        openFlowDetails, closeFlowModal,
        // apply workflow
        workflows, showApplyWorkflowModal, applyWorkflowTarget,
        applyWorkflowSelected, applyWorkflowSearch, applyWorkflowSaving,
        applyWorkflowError, filteredApplyWorkflows,
        fetchWorkflows, openApplyWorkflow, closeApplyWorkflowModal, submitApplyWorkflow,
        // signature
        showSignatureModal, signatureTarget, signatureLoading,
        openSignature, closeSignatureModal, viewSignature, onSigned,
        // target for modal display
        workflowTarget: transitionTarget,
        // Shareable Links
        showShareModal, shareTarget, shareLinks, shareLoading, shareSaving, shareExpiryDays,
        openShare, generateShareLink, revokeShareLink, copyShareLink
    }
}

const formatWorkflowStatus = (status) => {
    const value = status === 'draft' ? 'pending' : (status || 'pending')
    return value.split('_')
        .map(p => p.charAt(0).toUpperCase() + p.slice(1)).join(' ')
}