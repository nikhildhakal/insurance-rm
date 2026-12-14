import { computed } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'

export function useDocumentPermissions() {
    const auth = useAuthStore()
    const route = useRoute()

    const isSuperAdmin = computed(() =>
        hasRole(auth.user, ['super_admin', 'admin']))

    const isMyDocumentsMode = computed(() =>
        route.meta?.documentScope === 'my')

    const hasAnyDmsDocumentPermission = computed(() => [
        'view document', 'create document',
    ].some(p => auth.user?.permissions?.includes(p)))

    const canViewDocuments = computed(() => isMyDocumentsMode.value
        ? hasAnyDmsDocumentPermission.value || isSuperAdmin.value
        : auth.user?.permissions?.includes('view_all document') || isSuperAdmin.value)

    const canCreateDocument = computed(() =>
        auth.user?.permissions?.includes('create document') || isSuperAdmin.value)

    const canEditDocument = computed(() =>
        auth.user?.permissions?.includes('edit document') || isSuperAdmin.value)

    const canCommentDocument = computed(() =>
        auth.user?.permissions?.includes('comment document') || isSuperAdmin.value)

    const canDeleteDocument = computed(() =>
        auth.user?.permissions?.includes('delete document') || isSuperAdmin.value)

    const canArchiveDocument = computed(() =>
    auth.user?.permissions?.includes('archive document') || isSuperAdmin.value)

    const isFinalized = (document) => document?.is_finalized === true

    const canEditDocumentItem = (document) => {
        if (isSuperAdmin.value) return true
        if (!canEditDocument.value) return false
        if (isFinalized(document)) return false
        return true
    }

    const canDeleteDocumentItem = (document) => {
        if (isSuperAdmin.value) return true
        if (!canDeleteDocument.value) return false
        if (isFinalized(document)) return false
        return true
    }

    const canPermanentlyDeleteDocumentItem = () => {
        return isSuperAdmin.value
    }

    const canArchiveDocumentItem = (document) => {
        if (document.is_archived) return false
        if (!isSuperAdmin.value) return false
        if (!document.workflow_id) return true      // no workflow applied — allow archive
        return isFinalized(document)                // workflow applied — must be finalized
    }

    const canApplyWorkflow = (document) => {
        if (!canEditDocument.value && !isSuperAdmin.value) return false
        if (isFinalized(document)) return false
        return !document.workflow_id
    }

    const canActOnDocument = (document) => {
        if (isFinalized(document)) return false
        return !!document.workflow_id
    }

    return {
        isSuperAdmin,
        isMyDocumentsMode,
        canViewDocuments,
        canCreateDocument,
        canEditDocument,
        canDeleteDocument,
        isFinalized,
        canEditDocumentItem,
        canDeleteDocumentItem,
        canApplyWorkflow,
        canActOnDocument,
        canArchiveDocument,
        canArchiveDocumentItem,
        canPermanentlyDeleteDocumentItem,
        canCommentDocument
    }
}