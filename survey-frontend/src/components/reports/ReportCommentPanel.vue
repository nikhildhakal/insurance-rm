<template>
  <div v-if="mode !== 'hidden'" class="comment-panel">

    <!-- ── ADD FORM ───────────────────────────────────────────── -->
    <div v-if="mode === 'add'" class="panel-box">
      <textarea
        ref="addInput"
        v-model="draft"
        rows="3"
        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
        placeholder="Write your comment here…"
        @keydown.ctrl.enter="save"
      ></textarea>
      <div class="flex justify-end gap-2 mt-2">
        <button @click="$emit('close')"
          class="px-3 py-1 text-sm text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
          Cancel
        </button>
        <button @click="save" :disabled="!draft.trim()"
          class="px-3 py-1 text-sm bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50 transition-colors">
          Save Comment
        </button>
      </div>
    </div>

    <!-- ── COMMENTS LIST ──────────────────────────────────────── -->
    <div v-if="mode === 'view'" class="panel-box">
      <div class="flex justify-between items-center mb-2 pb-2 border-b border-gray-200">
        <h4 class="text-sm font-semibold text-gray-700">
          Comments
          <span v-if="comments.length" class="text-gray-500 font-normal">({{ comments.length }})</span>
        </h4>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 transition-colors">
          <X class="w-4 h-4" />
        </button>
      </div>

      <div v-if="!comments.length" class="text-center py-6">
        <p class="text-sm text-gray-500">No comments yet. Click the + button to add a comment.</p>
      </div>

      <AppTable v-else
        :columns="tableColumns"
        :rows="tableRows"
        :scroll="false"
        :show-search="false"
        :paginate="false"
        :sort-field="'date'"
        :sort-direction="'desc'">
        <template #content="{ value, row }">
          <div v-if="editingId !== row.originalComment.id">
            <p class="text-sm text-gray-700 leading-relaxed">{{ value }}</p>
          </div>
          <div v-else>
            <textarea v-model="editDraft" rows="2"
              class="w-full px-2 py-1 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
              @keydown.ctrl.enter="saveEdit(row.originalComment.id)">
            </textarea>
            <div class="flex justify-end gap-2 mt-2">
              <button @click="cancelEdit"
                class="text-xs px-2 py-1 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50">Cancel</button>
              <button @click="saveEdit(row.originalComment.id)" :disabled="!editDraft.trim()"
                class="text-xs px-2 py-1 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50">Save</button>
            </div>
          </div>
        </template>
        <template #status="{ row }">
          <div v-if="statusEditingId !== row.originalComment.id">
            <span v-if="row.status" class="text-sm text-gray-700">{{ row.status }}</span>
            <button v-else @click="startStatusEdit(row.originalComment)"
              class="text-blue-500 hover:text-blue-700 font-bold text-lg cursor-pointer">+</button>
          </div>
          <div v-else class="flex items-center gap-1">
            <input v-model="statusDraft" type="text"
              class="flex-1 px-2 py-1 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
              @keydown.enter="saveStatus(row.originalComment)"
              placeholder="Enter status" />
            <button @click="saveStatus(row.originalComment)"
              class="text-green-500 hover:text-green-700 font-bold text-lg cursor-pointer">✓</button>
            <button @click="cancelStatusEdit"
              class="text-red-500 hover:text-red-700 font-bold text-lg cursor-pointer">✕</button>
          </div>
        </template>
        <template #actions="{ row }">
          <div v-if="editingId !== row.originalComment.id" class="flex justify-center gap-2">
            <AppButton variant="primary" size="sm"
              custom-class="bg-blue-500 hover:bg-blue-600 text-white disabled:opacity-50 disabled:cursor-not-allowed"
              :disabled="!canEdit(row.originalComment)"
              @click="handleEditClick(row.originalComment)">
              Edit
            </AppButton>
            <AppButton variant="danger" size="sm"
              custom-class="bg-red-500 hover:bg-red-600 text-white disabled:opacity-50 disabled:cursor-not-allowed"
              :disabled="!canDelete(row.originalComment)"
              @click="handleDeleteClick(row.originalComment)">
              Delete
            </AppButton>
          </div>
        </template>
      </AppTable>
    </div>

    <!-- ── DELETE CONFIRMATION MODAL ──────────────────────────── -->
    <AppTeleport
      v-model="showDeleteConfirm"
      title="Confirm Delete"
      size="sm"
      @close="showDeleteConfirm = false"
    >
      <p class="text-gray-700 dark:text-gray-300">Are you sure you want to delete this comment?</p>
      <template #footer>
        <AppButton variant="secondary" @click="showDeleteConfirm = false">Cancel</AppButton>
        <AppButton variant="danger" @click="confirmDeleteComment">Delete</AppButton>
      </template>
    </AppTeleport>

    <!-- ── ALERT MODAL ──────────────────────────── -->
    <AppTeleport
      v-model="showAlertModal"
      title="Access Denied"
      size="sm"
      @close="showAlertModal = false"
    >
      <p class="text-gray-700 dark:text-gray-300">{{ alertMessage }}</p>
      <template #footer>
        <AppButton variant="primary" @click="showAlertModal = false">OK</AppButton>
      </template>
    </AppTeleport>

  </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, nextTick, watch, computed } from 'vue'
import { hasRole } from '@/lib/permissions'
import { X } from 'lucide-vue-next'
import AppTable from '@/components/ui/AppTable.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
  mode:     { type: String, default: 'hidden' }, // 'hidden' | 'add' | 'view'
  comments: { type: Array,  default: () => [] },
  currentUserId: { type: [Number, String], default: null },
  claimId: { type: [Number, String], required: true }
})

const emit = defineEmits(['close', 'save', 'update', 'delete'])

const auth = useAuthStore()

const draft     = ref('')
const editingId = ref(null)
const editDraft = ref('')

// Status editing state
const statusEditingId = ref(null)
const statusDraft = ref('')
const addInput  = ref(null)

// Delete confirmation state
const showDeleteConfirm = ref(false)
const commentToDelete = ref(null)

// Alert state
const showAlertModal = ref(false)
const alertMessage = ref('')

const showAlert = (message) => {
  alertMessage.value = message
  showAlertModal.value = true
}

// Status editing functions
const startStatusEdit = (comment) => {
  statusEditingId.value = comment.id
  statusDraft.value = comment.status || ''
}

const cancelStatusEdit = () => {
  statusEditingId.value = null
  statusDraft.value = ''
}

const saveStatus = async (comment) => {
  if (!statusDraft.value.trim()) {
    cancelStatusEdit()
    return
  }

  try {
    await api.patch(`/api/claims/${props.claimId}/comments/${comment.id}/status`, {
      status: statusDraft.value
    })

    // Update the local comment status
    const commentIndex = props.comments.findIndex(c => c.id === comment.id)
    if (commentIndex !== -1) {
      props.comments[commentIndex].status = statusDraft.value
    }

    cancelStatusEdit()
  } catch (error) {
    console.error('Failed to update status:', error)
  }
}

// auto-focus textarea when add form opens
watch(() => props.mode, (val) => {
  if (val === 'add') {
    draft.value = ''
    nextTick(() => addInput.value?.focus())
  }
})

const fmt = (ds) => {
  if (!ds) return ''
  return `${formatAdDate(ds)} ${new Date(ds).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`
}

const save = () => {
  if (!draft.value.trim()) return
  emit('save', draft.value.trim())
  draft.value = ''
}

const startEdit = (c) => { editingId.value = c.id; editDraft.value = c.content }
const cancelEdit = () => { editingId.value = null; editDraft.value = '' }

const saveEdit = (id) => {
  if (!editDraft.value.trim()) return
  emit('update', { id, content: editDraft.value.trim() })
  cancelEdit()
}

const del = (id) => {
  showDeleteConfirm.value = true
  commentToDelete.value = id
}

const confirmDeleteComment = () => {
  emit('delete', commentToDelete.value)
  toast.success('Comment deleted successfully')
  showDeleteConfirm.value = false
  commentToDelete.value = null
}

const canEdit = (comment) => {
  // const isSuperAdmin = hasRole(auth.user, 'super_admin')
  const isSuperAdmin = hasRole(auth.user, ['super_admin', 'admin'])
  const isOwner = props.currentUserId && comment.user?.id === props.currentUserId
  return isSuperAdmin || isOwner
}

const canDelete = (comment) => {
  // const isSuperAdmin = hasRole(auth.user, 'super_admin')
  const isSuperAdmin = hasRole(auth.user, ['super_admin', 'admin'])
  const isOwner = props.currentUserId && comment.user?.id === props.currentUserId
  return isSuperAdmin || isOwner
}

const handleEditClick = (comment) => {
  if (!canEdit(comment)) {
    showAlert('You cannot edit comments made by other users.')
    return
  }
  startEdit(comment)
}

const handleDeleteClick = (comment) => {
  if (!canDelete(comment)) {
    showAlert('You cannot delete comments made by other users.')
    return
  }
  del(comment.id)
}

// Table columns definition
const tableColumns = computed(() => [
  {
    key: 'user',
    label: 'User',
    width: '150px',
    align: 'left'
  },
  {
    key: 'content',
    label: 'Comment',
    align: 'left'
  },
  {
    key: 'date',
    label: 'Date',
    width: '180px',
    align: 'left'
  },
  {
    key: 'status',
    label: 'Status',
    width: '200px',
    align: 'left'
  },
  {
    key: 'actions',
    label: 'Actions',
    width: '120px',
    align: 'center'
  }
])

// Transform comments to table rows
const tableRows = computed(() => {
  return props.comments.map(c => ({
    id: c.id,
    user: c.user?.name || 'Unknown',
    content: c.content,
    date: fmt(c.created_at),
    status: c.status || null,
    originalComment: c
  }))
})
</script>

<style scoped>
.comment-panel {
  width: 100%;
  margin-top: 8px;
  margin-bottom: 4px;
}

.panel-box {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px;
  box-shadow: 0 1px 3px rgba(0,0,0,.08);
}

.space-y-3::-webkit-scrollbar       { width: 6px; }
.space-y-3::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 3px; }
.space-y-3::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
</style>