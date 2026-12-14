import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { useDocumentPermissions } from './useDocumentPermissions'

export function useDocuments() {
    const route = useRoute()
    const { canViewDocuments, isMyDocumentsMode } = useDocumentPermissions()

    const documents = ref([])
    const categories = ref([])
    const loading = ref(false)
    const categoryLoading = ref(false)
    const search = ref('')
    const categoryFilter = ref('')

    const sortByName = (items) =>
        [...items].sort((a, b) => (a.name || '').localeCompare(b.name || ''))

    const sortByUpdatedAt = (items) =>
        [...items].sort((a, b) =>
            new Date(b.updated_at || b.created_at || 0) -
            new Date(a.updated_at || a.created_at || 0))

    const categoryOptions = computed(() => sortByName(categories.value))

    const filteredDocuments = computed(() => {
        const q = search.value.trim().toLowerCase()
        return documents.value.filter(doc => {
            const workflowText = [
                doc.workflow_status,
                doc.approved_by?.name,
                ...(doc.workflow_actions || []).flatMap(a =>
                    [a.action, a.from_user?.name, a.to_user?.name]),
            ].filter(Boolean).join(' ')

            const matchSearch = !q || [
                doc.name, doc.description,
                doc.category?.name, doc.mime_type,
                doc.file_path, workflowText,
            ].filter(Boolean).some(v => String(v).toLowerCase().includes(q))

            const matchCategory = !categoryFilter.value ||
                String(doc.category_id) === String(categoryFilter.value)

            return matchSearch && matchCategory
        })
    })

    const getDocumentKey = (doc) => doc.public_id || doc.id

    const upsertDocument = (doc) => {
        const key = getDocumentKey(doc)
        const next = documents.value.filter(d => getDocumentKey(d) !== key)
        next.push(doc)
        documents.value = sortByUpdatedAt(next)
    }

    const removeDocument = (doc) => {
        const key = getDocumentKey(doc)
        documents.value = documents.value.filter(d => getDocumentKey(d) !== key)
    }

    const fetchDocuments = async () => {
        if (!canViewDocuments.value) return
        loading.value = true
        try {
            const { data } = await api.get('/api/document-management/documents', {
                params: isMyDocumentsMode.value ? { scope: 'my' } : {},
            })
            documents.value = sortByUpdatedAt(
                Array.isArray(data) ? data : (data?.data || []))
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to load documents')
        } finally {
            loading.value = false
        }
    }

    const fetchCategories = async () => {
        categoryLoading.value = true
        try {
            const { data } = await api.get('/api/document-management/categories')
            categories.value = sortByName(
                Array.isArray(data) ? data : (data?.data || []))
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to load categories')
        } finally {
            categoryLoading.value = false
        }
    }

    watch(() => route.meta?.documentScope, () => {
        search.value = ''
        categoryFilter.value = ''
        fetchDocuments()
    })

    return {
        documents, categories, loading, search, categoryFilter,
        categoryOptions, filteredDocuments,
        getDocumentKey, upsertDocument, removeDocument,
        fetchDocuments, fetchCategories,
    }
}