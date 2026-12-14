import { ref, computed } from 'vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

export function useDocumentVersions(getDocumentKey, upsertDocument) {
    const showVersionsModal = ref(false)
    const versionsTarget = ref(null)
    const versions = ref([])
    const versionsLoading = ref(false)
    const versionSaving = ref(false)
    const versionError = ref('')
    const showUploadForm = ref(false)
    const versionFileInputKey = ref(0)
    const restoreTarget = ref(null)

    const versionForm = ref({
        file: null,
        change_summary: '',
        bump: 'minor',
    })

    const currentVersion = computed(() =>
        versions.value.find(v => v.is_current) ?? null
    )

    const nextMinorLabel = computed(() => {
        if (!currentVersion.value) return 'v1.1'
        return `v${currentVersion.value.major}.${currentVersion.value.minor + 1}`
    })

    const nextMajorLabel = computed(() => {
        if (!currentVersion.value) return 'v2.0'
        return `v${currentVersion.value.major + 1}.0`
    })

    // -------------------------------------------------------------------------
    // Open / close
    // -------------------------------------------------------------------------
    const openVersions = async (doc) => {
        versionsTarget.value = doc
        versions.value = []
        versionError.value = ''
        showUploadForm.value = false
        restoreTarget.value = null
        versionForm.value = { file: null, change_summary: '', bump: 'minor' }
        versionFileInputKey.value += 1
        showVersionsModal.value = true
        await fetchVersions(doc)
    }

    const closeVersionsModal = () => {
        showVersionsModal.value = false
        versionsTarget.value = null
        versions.value = []
        restoreTarget.value = null
    }

    // -------------------------------------------------------------------------
    // Fetch
    // -------------------------------------------------------------------------
    const fetchVersions = async (doc) => {
        versionsLoading.value = true
        try {
            const { data } = await api.get(
                `/api/document-management/documents/${getDocumentKey(doc)}/versions`
            )
            versions.value = Array.isArray(data) ? data : (data?.data ?? [])
        } catch {
            toast.error('Failed to load version history')
        } finally {
            versionsLoading.value = false
        }
    }

    // -------------------------------------------------------------------------
    // Upload new version
    // -------------------------------------------------------------------------
    const handleVersionFileChange = (event) => {
        versionForm.value.file = event.target.files?.[0] || null
    }

    const submitNewVersion = async () => {
        if (!versionForm.value.file || !versionsTarget.value) return
        versionError.value = ''
        versionSaving.value = true
        try {
            const payload = new FormData()
            payload.append('file', versionForm.value.file)
            payload.append('bump', versionForm.value.bump)
            if (versionForm.value.change_summary.trim()) {
                payload.append('change_summary', versionForm.value.change_summary.trim())
            }

            const { data } = await api.post(
                `/api/document-management/documents/${getDocumentKey(versionsTarget.value)}/versions`,
                payload
            )

            // Refresh version list
            await fetchVersions(versionsTarget.value)

            // Update document in table if file_path/url changed
            if (data?.document) upsertDocument(data.document)

            versionForm.value = { file: null, change_summary: '', bump: 'minor' }
            versionFileInputKey.value += 1
            showUploadForm.value = false
            toast.success('New version uploaded')
        } catch (error) {
            versionError.value = error.response?.data?.message || 'Failed to upload version'
            toast.error(versionError.value)
        } finally {
            versionSaving.value = false
        }
    }

    // -------------------------------------------------------------------------
    // Restore old version
    // -------------------------------------------------------------------------
    const confirmRestoreVersion = (version) => {
        restoreTarget.value = version
    }

    const submitRestoreVersion = async () => {
        if (!restoreTarget.value || !versionsTarget.value) return
        versionSaving.value = true
        try {
            const { data } = await api.post(
                `/api/document-management/documents/${getDocumentKey(versionsTarget.value)}/versions/${restoreTarget.value.id}/restore`
            )
            await fetchVersions(versionsTarget.value)
            if (data?.document) upsertDocument(data.document)
            restoreTarget.value = null
            toast.success('Version restored')
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to restore version')
        } finally {
            versionSaving.value = false
        }
    }

    return {
        showVersionsModal, versionsTarget, versions, versionsLoading,
        versionSaving, versionError, showUploadForm, versionFileInputKey,
        versionForm, currentVersion, nextMinorLabel, nextMajorLabel,
        restoreTarget,
        openVersions, closeVersionsModal, handleVersionFileChange,
        submitNewVersion, confirmRestoreVersion, submitRestoreVersion,
    }
}