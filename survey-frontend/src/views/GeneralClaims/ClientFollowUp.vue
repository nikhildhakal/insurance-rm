<template>
    <AppLayout>
        <div class="p-4 space-y-6">

            <AppCard title="Customer Follow Ups" buttons>
                <template #buttons>
                    <AppButton @click="openCreate" class="w-auto">+ New Follow Up</AppButton>
                </template>

                <!-- Desktop Table -->
                <table class="w-full border-collapse hidden md:table">
                    <thead>
                    <tr class="border-b">
                        <th class="text-left p-3">Title</th>
                        <th class="text-left p-3">Duration</th>
                        <th class="text-left p-3">Message</th>
                        <th class="text-right p-3">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="item in followups" :key="item.id" class="border-b">
                        <td class="p-3 max-w-[160px] truncate">{{ item.title }}</td>
                        <td class="p-3">{{ item.duration }} Days</td>
                        <td class="p-3 max-w-[280px]">
                            <span class="line-clamp-1">{{ item.message }}</span>
                            <button class="text-indigo-600 text-xs font-medium ml-1" @click="openView(item)">View</button>
                        </td>
                        <td class="p-3 text-right space-x-2">
                            <AppButton size="sm" class="w-auto" @click="openEdit(item.id)">Edit</AppButton>
                            <AppButton size="sm" variant="danger" class="w-auto" @click="openDelete(item)">Delete</AppButton>
                        </td>
                    </tr>
                    </tbody>
                </table>

                <!-- Mobile Cards -->
                <div class="md:hidden space-y-3">
                    <div v-for="item in followups" :key="item.id"
                        class="border rounded-lg p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold truncate">{{ item.title }}</p>
                            <span class="text-xs text-gray-500 shrink-0">{{ item.duration }} Days</span>
                        </div>
                        <p class="text-sm text-gray-500 line-clamp-2">{{ item.message }}</p>
                        <div class="flex items-center justify-between pt-1">
                            <button class="text-indigo-600 text-xs font-medium" @click="openView(item)">View Full Message</button>
                            <div class="flex gap-2">
                                <AppButton size="sm" class="w-auto" @click="openEdit(item.id)">Edit</AppButton>
                                <AppButton size="sm" variant="danger" class="w-auto" @click="openDelete(item)">Delete</AppButton>
                            </div>
                        </div>
                    </div>
                </div>

            </AppCard>

        </div>

        <!-- Create / Edit Modal -->
        <AppTeleport v-model="showForm" :title="isEdit ? 'Edit Follow Up' : 'Customer Follow Up'">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <AppInput v-model="form.title" label="Title" placeholder="Enter title" required />

                <div>
                    <label class="block mb-2 text-sm font-medium">Message</label>
                    <textarea
                        v-model="form.message"
                        rows="6"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2"
                        placeholder="Enter follow up message"
                        required
                    ></textarea>
                </div>

                <div>
                    <label class="block mb-2 text-sm font-medium">Duration (Days)</label>
                    <select
                        v-model.number="form.duration"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2"
                        required
                    >
                        <option value="" disabled>Select duration</option>
                        <option v-for="d in [1, 3, 5, 7, 10]" :key="d" :value="d">{{ d }} Days</option>
                    </select>
                </div>
            </form>

            <template #footer>
                <AppButton variant="secondary" class="w-auto" @click="showForm = false">Cancel</AppButton>
                <AppButton class="w-auto" :loading="loading" @click="handleSubmit">
                    {{ isEdit ? 'Update' : 'Save' }}
                </AppButton>
            </template>
        </AppTeleport>

        <!-- View Full Message Modal -->
        <AppTeleport v-model="showView" :title="viewTarget?.title || 'Message'">
            <div class="space-y-4">
                <div>
                    <p class="text-sm text-gray-500">Duration</p>
                    <p class="font-medium">{{ viewTarget?.duration }} Days</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Message</p>
                    <p class="whitespace-pre-line">{{ viewTarget?.message }}</p>
                </div>
            </div>

            <template #footer>
                <AppButton variant="secondary" class="w-auto" @click="showView = false">Close</AppButton>
            </template>
        </AppTeleport>

        <!-- Delete Confirm Modal -->
        <AppTeleport v-model="showDelete" title="Delete Follow Up" size="sm">
            <p>Are you sure you want to delete "<strong>{{ deleteTarget?.title }}</strong>"?</p>

            <template #footer>
                <AppButton variant="secondary" class="w-auto" @click="showDelete = false">Cancel</AppButton>
                <AppButton variant="danger" class="w-auto" :loading="deleting" @click="confirmDelete">Delete</AppButton>
            </template>
        </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { toast } from 'vue-sonner'

import api from '../../lib/axios'

import AppLayout from '../../layouts/AppLayout.vue'
import AppCard from '../../components/ui/AppCard.vue'
import AppInput from '../../components/ui/AppInput.vue'
import AppButton from '../../components/ui/AppButton.vue'
import AppTeleport from '../../components/ui/AppTeleport.vue'

const loading = ref(false)
const deleting = ref(false)

const followups = ref([])

const showForm = ref(false)
const showDelete = ref(false)
const showView = ref(false)
const deleteTarget = ref(null)
const viewTarget = ref(null)

const editingId = ref(null)
const isEdit = computed(() => !!editingId.value)

const form = reactive({
    title: '',
    message: '',
    duration: 1
})

const resetForm = () => {
    form.title = ''
    form.message = ''
    form.duration = 3
    editingId.value = null
}

const loadList = async () => {
    const { data } = await api.get('/api/client-follow-ups')
    followups.value = data
}

const openCreate = () => {
    resetForm()
    showForm.value = true
}

const openEdit = async (id) => {
    const { data } = await api.get(`/api/client-follow-ups/${id}`)
    form.title = data.title
    form.message = data.message
    form.duration = data.duration
    editingId.value = id
    showForm.value = true
}

const openView = (item) => {
    viewTarget.value = item
    showView.value = true
}

const handleSubmit = async () => {
    loading.value = true
    try {
        if (isEdit.value) {
            await api.put(`/api/client-follow-ups/${editingId.value}`, form)
            toast.success('Updated successfully')
        } else {
            await api.post('/api/client-follow-ups', form)
            toast.success('Saved successfully')
        }

        showForm.value = false
        resetForm()
        await loadList()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Something went wrong')
    } finally {
        loading.value = false
    }
}

const openDelete = (item) => {
    deleteTarget.value = item
    showDelete.value = true
}

const confirmDelete = async () => {
    if (!deleteTarget.value) return
    deleting.value = true
    try {
        await api.delete(`/api/client-follow-ups/${deleteTarget.value.id}`)
        toast.success('Deleted')
        showDelete.value = false
        deleteTarget.value = null
        await loadList()
    } catch (e) {
        toast.error(e.response?.data?.message || 'Something went wrong')
    } finally {
        deleting.value = false
    }
}

onMounted(loadList)
</script>