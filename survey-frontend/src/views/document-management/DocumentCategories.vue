<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold">Manage Document Categories</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ isSuperAdmin ? 'All document categories' : 'Categories you can manage' }}
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <AppButton v-if="canCreateCategory && canViewCategory" variant="primary" @click="openCreate">
                        <PlusCircle class="w-4 h-4" /> Add Category
                    </AppButton>
                </div>
            </div>

            <div v-if="!canViewCategory"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6">
                <h2 class="text-base font-semibold">Access denied</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You do not have permission to view document categories.
                </p>
            </div>

            <template v-else>
                <!-- Search -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative sm:w-[60%]">
                        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
                        <input v-model="search" type="text" name="document-category-search"
                            placeholder="Search by name or description..." autocomplete="off" autocapitalize="off"
                            autocorrect="off" spellcheck="false" inputmode="search"
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                    </div>
                    <div class="sm:w-[40%] flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2.5 text-sm">
                        <span class="text-gray-500 dark:text-gray-400">Showing</span>
                        <span class="font-semibold">{{ filteredCategories.length }}</span>
                    </div>
                </div>

                <!-- Table -->
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-800 text-left">
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Name</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400">Description</th>
                                    <th class="px-5 py-3.5 font-semibold text-gray-500 dark:text-gray-400 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="3" class="text-center py-12 text-gray-400">
                                        <Loader2 class="w-6 h-6 animate-spin mx-auto" />
                                    </td>
                                </tr>
                                <tr v-else-if="filteredCategories.length === 0">
                                    <td colspan="3" class="text-center py-12 text-gray-400">
                                        No document categories found
                                    </td>
                                </tr>
                                <tr v-for="category in filteredCategories" :key="getCategoryKey(category)"
                                    class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium">{{ category.name }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-gray-500">
                                        <p class="max-w-2xl whitespace-normal break-words">{{ category.description }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-end gap-1">
                                            <AppButton v-if="canEditCategory" variant="icon-primary"
                                                @click="openEdit(category)" title="Edit">
                                                <Pencil class="w-4 h-4" />
                                            </AppButton>
                                            <AppButton v-if="canDeleteCategory" variant="icon-danger"
                                                @click="confirmDelete(category)" title="Delete">
                                                <Trash2 class="w-4 h-4" />
                                            </AppButton>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Create / Edit Modal -->
                <AppTeleport v-model="showModal" :title="editMode ? 'Edit Category' : 'Create Category'" size="sm"
                    @close="closeModal">
                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Category Name <span class="text-red-500">*</span></label>
                            <input v-model="modalForm.name" type="text" placeholder="e.g. Insurance Claims"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Description <span class="text-red-500">*</span></label>
                            <textarea v-model="modalForm.description" rows="4" placeholder="Short explanation of this category"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                        </div>
                        <p v-if="modalError" class="text-sm text-red-500">{{ modalError }}</p>
                    </div>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeModal">Cancel</AppButton>
                        <AppButton variant="primary" :loading="modalSaving" @click="saveCategory">
                            {{ editMode ? 'Save Changes' : 'Create Category' }}
                        </AppButton>
                    </template>
                </AppTeleport>

                <!-- Delete Modal -->
                <AppTeleport v-model="showDeleteModal" title="Delete Category" size="sm" @close="closeDeleteModal">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                            <Trash2 class="w-5 h-5 text-red-500" />
                        </div>
                        <p class="text-sm text-gray-500">This action cannot be undone.</p>
                    </div>
                    <p class="text-sm">
                        Are you sure you want to delete
                        <span class="font-semibold">{{ deleteTarget?.name }}</span>?
                    </p>
                    <template #footer>
                        <AppButton variant="secondary" @click="closeDeleteModal">Cancel</AppButton>
                        <AppButton variant="danger" :loading="deleteSaving" @click="doDelete">Delete</AppButton>
                    </template>
                </AppTeleport>
            </template>
        </div>
    </AppLayout>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { hasRole } from '@/lib/permissions'
import { PlusCircle, Search, Pencil, Trash2, Loader2 } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const auth = useAuthStore()
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const canViewCategory = computed(() => auth.user?.permissions?.includes('view document category') || isSuperAdmin.value)
const canCreateCategory = computed(() => auth.user?.permissions?.includes('create document category') || isSuperAdmin.value)
const canEditCategory = computed(() => auth.user?.permissions?.includes('edit document category') || isSuperAdmin.value)
const canDeleteCategory = computed(() => auth.user?.permissions?.includes('delete document category') || isSuperAdmin.value)

const categories = ref([])
const loading = ref(false)
const search = ref('')

const showModal = ref(false)
const editMode = ref(false)
const editKey = ref(null)
const modalForm = ref({ name: '', description: '' })
const modalSaving = ref(false)
const modalError = ref('')

const deleteTarget = ref(null)
const showDeleteModal = ref(false)
const deleteSaving = ref(false)

const getCategoryKey = (category) => category.public_id || category.id

const blankForm = () => ({ name: '', description: '' })

const filteredCategories = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return categories.value
    return categories.value.filter(category => {
        return category.name?.toLowerCase().includes(q)
            || category.description?.toLowerCase().includes(q)
    })
})

const sortCategories = (items) => [...items].sort((a, b) => (a.name || '').localeCompare(b.name || ''))

const upsertCategory = (category) => {
    const key = getCategoryKey(category)
    const next = categories.value.filter(item => getCategoryKey(item) !== key)
    next.push(category)
    categories.value = sortCategories(next)
}

const removeCategory = (category) => {
    const key = getCategoryKey(category)
    categories.value = categories.value.filter(item => getCategoryKey(item) !== key)
}

const fetchCategories = async () => {
    if (!canViewCategory.value) return
    loading.value = true
    try {
        const { data } = await api.get('/api/document-management/categories')
        categories.value = sortCategories(Array.isArray(data) ? data : (data?.data || []))
    } catch (error) {
        console.error(error)
        toast.error(error.response?.data?.message || 'Failed to load document categories')
    } finally {
        loading.value = false
    }
}

const openCreate = () => {
    if (document.activeElement instanceof HTMLElement) document.activeElement.blur()
    editMode.value = false
    editKey.value = null
    modalForm.value = blankForm()
    modalError.value = ''
    showModal.value = true
}

const openEdit = (category) => {
    if (document.activeElement instanceof HTMLElement) document.activeElement.blur()
    editMode.value = true
    editKey.value = getCategoryKey(category)
    modalForm.value = {
        ...blankForm(),
        name: category.name || '',
        description: category.description || '',
    }
    modalError.value = ''
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
}

const saveCategory = async () => {
    modalError.value = ''
    if (!modalForm.value.name.trim() || !modalForm.value.description.trim()) {
        modalError.value = 'Name and description are required.'
        return
    }

    modalSaving.value = true
    try {
        const payload = {
            name: modalForm.value.name.trim(),
            description: modalForm.value.description.trim(),
        }

        const { data } = editMode.value
            ? await api.put(`/api/document-management/categories/${editKey.value}`, payload)
            : await api.post('/api/document-management/categories', payload)

        const category = data?.category || data
        upsertCategory(category)
        closeModal()
        toast.success(editMode.value ? 'Category updated' : 'Category created')
    } catch (error) {
        modalError.value = error.response?.data?.message || 'Failed to save category'
        toast.error(modalError.value)
    } finally {
        modalSaving.value = false
    }
}

const confirmDelete = (category) => {
    deleteTarget.value = category
    showDeleteModal.value = true
}

const closeDeleteModal = () => {
    showDeleteModal.value = false
    deleteTarget.value = null
}

const doDelete = async () => {
    if (!deleteTarget.value) return

    deleteSaving.value = true
    try {
        await api.delete(`/api/document-management/categories/${getCategoryKey(deleteTarget.value)}`)
        removeCategory(deleteTarget.value)
        closeDeleteModal()
        toast.success('Category deleted')
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to delete category')
    } finally {
        deleteSaving.value = false
    }
}

onMounted(fetchCategories)
</script>
