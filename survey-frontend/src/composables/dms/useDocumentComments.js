import { ref } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

export function useDocumentComments() {
    const auth = useAuthStore()

    const showCommentsModal = ref(false)
    const commentsTarget = ref(null)
    const comments = ref([])
    const commentsLoading = ref(false)
    const commentSaving = ref(false)
    const commentError = ref('')

    // New comment
    const newCommentBody = ref('')

    // Reply state
    const replyingToId = ref(null)
    const replyBody = ref('')

    // Edit state
    const editingCommentId = ref(null)
    const editCommentBody = ref('')

    // ---------------------------------------------------------------------------
    // Open / close
    // ---------------------------------------------------------------------------
    const openComments = async (doc) => {
        commentsTarget.value = doc
        newCommentBody.value = ''
        commentError.value = ''
        replyingToId.value = null
        editingCommentId.value = null
        showCommentsModal.value = true
        await fetchComments(doc)
    }

    const closeCommentsModal = () => {
        showCommentsModal.value = false
        commentsTarget.value = null
        comments.value = []
    }

    // ---------------------------------------------------------------------------
    // Fetch
    // ---------------------------------------------------------------------------
    const fetchComments = async (doc) => {
        commentsLoading.value = true
        try {
            const key = doc.public_id || doc.id
            const { data } = await api.get(
                `/api/document-management/documents/${key}/comments`
            )
            comments.value = Array.isArray(data) ? data : (data?.data ?? [])
        } catch {
            toast.error('Failed to load comments')
        } finally {
            commentsLoading.value = false
        }
    }

    // ---------------------------------------------------------------------------
    // Post new comment
    // ---------------------------------------------------------------------------
    const submitComment = async () => {
        if (!newCommentBody.value.trim() || !commentsTarget.value) return
        commentError.value = ''
        commentSaving.value = true
        try {
            const key = commentsTarget.value.public_id || commentsTarget.value.id
            const { data } = await api.post(
                `/api/document-management/documents/${key}/comments`,
                { body: newCommentBody.value.trim() }
            )
            comments.value.push(data)
            newCommentBody.value = ''
        } catch (error) {
            commentError.value = error.response?.data?.message || 'Failed to post comment'
        } finally {
            commentSaving.value = false
        }
    }

    // ---------------------------------------------------------------------------
    // Reply
    // ---------------------------------------------------------------------------
    const submitReply = async (parentComment) => {
        if (!replyBody.value.trim() || !commentsTarget.value) return
        commentSaving.value = true
        try {
            const key = commentsTarget.value.public_id || commentsTarget.value.id
            const { data } = await api.post(
                `/api/document-management/documents/${key}/comments`,
                {
                    body: replyBody.value.trim(),
                    parent_id: parentComment.id,
                }
            )
            // Append reply to the parent's replies array
            const parent = comments.value.find(c => c.id === parentComment.id)
            if (parent) {
                parent.replies = [...(parent.replies ?? []), data]
            }
            replyingToId.value = null
            replyBody.value = ''
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to post reply')
        } finally {
            commentSaving.value = false
        }
    }

    // ---------------------------------------------------------------------------
    // Edit
    // ---------------------------------------------------------------------------
    const startEditComment = (comment) => {
        editingCommentId.value = comment.id
        editCommentBody.value = comment.body
    }

    const cancelEditComment = () => {
        editingCommentId.value = null
        editCommentBody.value = ''
    }

    const submitEditComment = async (comment) => {
        if (!editCommentBody.value.trim()) return
        commentSaving.value = true
        try {
            const { data } = await api.put(
                `/api/document-management/comments/${comment.id}`,
                { body: editCommentBody.value.trim() }
            )
            const idx = comments.value.findIndex(c => c.id === comment.id)
            if (idx !== -1) comments.value[idx] = { ...comments.value[idx], ...data }
            cancelEditComment()
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to update comment')
        } finally {
            commentSaving.value = false
        }
    }

    // ---------------------------------------------------------------------------
    // Delete
    // ---------------------------------------------------------------------------
    const deleteComment = async (comment) => {
        try {
            await api.delete(`/api/document-management/comments/${comment.id}`)
            // Top-level comment
            const idx = comments.value.findIndex(c => c.id === comment.id)
            if (idx !== -1) {
                comments.value.splice(idx, 1)
                return
            }
            // Reply — find parent and remove from replies
            for (const parent of comments.value) {
                const rIdx = (parent.replies ?? []).findIndex(r => r.id === comment.id)
                if (rIdx !== -1) {
                    parent.replies.splice(rIdx, 1)
                    break
                }
            }
        } catch (error) {
            toast.error(error.response?.data?.message || 'Failed to delete comment')
        }
    }

    // ---------------------------------------------------------------------------
    // Permissions
    // ---------------------------------------------------------------------------
    const canEditComment = (comment) => {
        return Number(comment.user_id) === Number(auth.user?.id)
    }

    const canDeleteComment = (comment) => {
        return Number(comment.user_id) === Number(auth.user?.id) ||
            hasRole(auth.user, ['admin', 'super_admin'])
    }

    return {
        showCommentsModal, commentsTarget, comments, commentsLoading,
        commentSaving, commentError, newCommentBody,
        replyingToId, replyBody,
        editingCommentId, editCommentBody,
        openComments, closeCommentsModal, submitComment,
        submitReply, startEditComment, cancelEditComment, submitEditComment,
        deleteComment, canEditComment, canDeleteComment,
    }
}