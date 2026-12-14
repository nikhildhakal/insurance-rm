import { ref } from 'vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { useDocumentPermissions } from './useDocumentPermissions'

export function useDocumentCrud(getDocumentKey, upsertDocument, removeDocument) {
    const { isFinalized } = useDocumentPermissions()

    const showModal = ref(false)
    const editMode = ref(false)
    const editKey = ref(null)
    const editSource = ref(null)
    const modalSaving = ref(false)
    const modalError = ref('')
    const fileInputKey = ref(0)

    const showDeleteModal = ref(false)
    const deleteTarget = ref(null)
    const deleteSaving = ref(false)

    const showArchiveModal = ref(false)
    const archiveTarget = ref(null)
    const archiveSaving = ref(false)
    const archiveForm = ref({ reason: '' })

    const showPermanentDeleteModal = ref(false)
    const permanentDeleteTarget = ref(null)
    const permanentDeleteSaving = ref(false)
    const permanentDeleteConfirmText = ref('')

    const blankForm = () => ({
        category_id: '',
        name: '',
        description: '',
        file: null,
        has_expiry: '0',
        expires_at: ''
    })
    const modalForm = ref(blankForm())

    const openCreate = () => {
        editMode.value = false
        editKey.value = null
        editSource.value = null
        modalForm.value = blankForm()
        modalError.value = ''
        fileInputKey.value += 1
        showModal.value = true
    }

    const openEdit = (doc) => {
        if (isFinalized(doc)) {
            toast.error('Finalized documents cannot be edited')
            return
        }
        editMode.value = true
        editKey.value = getDocumentKey(doc)
        editSource.value = doc
        modalForm.value = {
            ...blankForm(),
            category_id: doc.category_id ?? '',
            name: doc.name || '',
            description: doc.description || '',
            has_expiry: doc.expires_at ? '1' : '0',
            expires_at: doc.expires_at ? doc.expires_at.split('T')[0] : '',
        }
        modalError.value = ''
        fileInputKey.value += 1
        showModal.value = true
    }

    const closeModal = () => { showModal.value = false }

    const handleFileChange = (event) => {
        modalForm.value.file = event.target.files?.[0] || null
    }

    const saveDocument = async () => {
        modalError.value = ''
        if (!modalForm.value.category_id || !modalForm.value.name.trim() || !modalForm.value.description.trim()) {
            modalError.value = 'Category, name and description are required.'
            return
        }
        if (!editMode.value && !modalForm.value.file) {
            modalError.value = 'A file is required for new documents.'
            return
        }

        modalSaving.value = true
        try {
            const payload = new FormData()
            payload.append('category_id', String(modalForm.value.category_id))
            payload.append('name', modalForm.value.name.trim())
            payload.append('description', modalForm.value.description.trim())
            payload.append('has_expiry', modalForm.value.has_expiry)
            payload.append('expires_at', modalForm.value.expires_at)
            if (modalForm.value.file) payload.append('file', modalForm.value.file)
            if (editMode.value) payload.append('_method', 'PUT')

            const { data } = editMode.value
                ? await api.post(`/api/document-management/documents/${editKey.value}`, payload)
                : await api.post('/api/document-management/documents', payload)

            upsertDocument(data?.document || data)
            closeModal()
            toast.success(editMode.value ? 'Document updated' : 'Document created')
        } catch (error) {
            modalError.value = error.response?.data?.message || 'Failed to save document'
            toast.error(modalError.value)
        } finally {
            modalSaving.value = false
        }
    }

    const confirmDelete = (doc) => { deleteTarget.value = doc; showDeleteModal.value = true }
    const closeDeleteModal = () => { showDeleteModal.value = false; deleteTarget.value = null }

    const doDelete = async () => {
        if (!deleteTarget.value) return
        deleteSaving.value = true
        try {
            await api.delete(`/api/document-management/documents/${getDocumentKey(deleteTarget.value)}`)
            removeDocument(deleteTarget.value)
            closeDeleteModal()
            toast.success('Document deleted')
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to delete document')
        } finally {
            deleteSaving.value = false
        }
    }

    const confirmArchive = (doc) => {
        archiveTarget.value = doc
        archiveForm.value = { reason: '' }
        showArchiveModal.value = true
    }

    const closeArchiveModal = () => {
        showArchiveModal.value = false
        archiveTarget.value = null
    }

    const doArchive = async () => {
        if (!archiveTarget.value) return
        archiveSaving.value = true
        try {
            await api.post(
                `/api/document-management/documents/${getDocumentKey(archiveTarget.value)}/archive`,
                { reason: archiveForm.value.reason.trim() || null }
            )
            removeDocument(archiveTarget.value)
            closeArchiveModal()
            toast.success('Document archived')
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to archive document')
        } finally {
            archiveSaving.value = false
        }
    }

    const confirmPermanentDelete = (doc) => {
        permanentDeleteTarget.value = doc
        permanentDeleteConfirmText.value = ''
        showPermanentDeleteModal.value = true
    }

    const closePermanentDeleteModal = () => {
        showPermanentDeleteModal.value = false
        permanentDeleteTarget.value = null
        permanentDeleteConfirmText.value = ''
    }

    const doPermanentDelete = async () => {
        if (!permanentDeleteTarget.value) return
        if (permanentDeleteConfirmText.value !== permanentDeleteTarget.value.name) return

        permanentDeleteSaving.value = true
        try {
            await api.delete(
                `/api/document-management/documents/${getDocumentKey(permanentDeleteTarget.value)}/force`
            )
            removeDocument(permanentDeleteTarget.value)
            closePermanentDeleteModal()
            toast.success('Document permanently deleted')
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to permanently delete document')
        } finally {
            permanentDeleteSaving.value = false
        }
    }

    return {
        showModal, editMode, editSource, modalForm, modalSaving, modalError, fileInputKey,
        showDeleteModal, deleteTarget, deleteSaving,
        openCreate, openEdit, closeModal, handleFileChange, saveDocument,
        confirmDelete, closeDeleteModal, doDelete, showArchiveModal, archiveTarget, archiveSaving, archiveForm, confirmArchive, closeArchiveModal, doArchive, showPermanentDeleteModal, permanentDeleteTarget, permanentDeleteSaving, permanentDeleteConfirmText, confirmPermanentDelete, closePermanentDeleteModal, doPermanentDelete,
    }
}