<template>
    <AppLayout>

        <AppCard title="Manage Roles & Permissions" subtitle="Create and maintain system roles" :buttons="true">
            <template #buttons>
                <AppButton v-if="canManageUsers" variant="secondary" @click="$router.push('/manage')">
                    <Users class="w-4 h-4" /> Manage Users
                </AppButton>
                <AppButton v-if="canCreateRole" variant="success"
                    @click="showRoleModal = true; roleForm = { name: '', description: '' }; roleError = ''">
                    <ShieldPlus class="w-4 h-4" /> Create New Role
                </AppButton>
            </template>

            <AppTable :columns="roleColumns" :rows="filteredRoles" :loading="loading" :scroll="false"
                search-placeholder="Search by role name or description...">
                <template #name="{ row }">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 flex items-center justify-center flex-shrink-0">
                            <Shield class="w-4 h-4" />
                        </div>
                        <span class="font-medium">{{ row.display_name || formatRole(row.name) }}</span>
                    </div>
                </template>
                <template #key="{ row }"><span class="font-mono text-xs">{{ row.name }}</span></template>
                <template #description="{ row }">{{ row.description || 'No description provided' }}</template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <AppButton v-if="canEditRole" variant="success" size="sm"
                            @click="$router.push(`/roles/edit/${row.id}`)">
                            Manage Permissions
                        </AppButton>
                        <AppButton v-if="canDeleteRole" variant="icon-danger" @click="deleteRoleTarget = row" title="Delete">
                            <Trash2 class="w-4 h-4" />
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

            <!-- Create Role Modal -->
            <AppTeleport v-model="showRoleModal" title="Create Role" size="sm">
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Role Name <span class="text-red-500">*</span></label>
                        <input v-model="roleForm.name" type="text" placeholder="e.g. manager"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        <div v-if="roleForm.name" class="text-xs text-gray-400 space-y-1">
                            <p>Display Name: <span class="font-mono text-indigo-500">{{ roleDisplayPreview }}</span></p>
                            <p>Role Key: <span class="font-mono text-indigo-500">{{ roleKeyPreview }}</span></p>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Description</label>
                        <textarea v-model="roleForm.description" rows="3" placeholder="What does this role do?"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                    </div>
                    <p v-if="roleError" class="text-sm text-red-500">{{ roleError }}</p>
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="showRoleModal = false">Cancel</AppButton>
                    <AppButton variant="success" :loading="roleSaving" @click="saveRole">Create Role</AppButton>
                </template>
            </AppTeleport>

            <!-- Delete Role Modal -->
            <AppTeleport v-model="showDeleteRoleModal" title="Delete Role" size="sm" @close="deleteRoleTarget = null">
                <div class="flex items-center gap-3 mb-4">
                    <div
                        class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                        <Trash2 class="w-5 h-5 text-red-500" />
                    </div>
                    <p class="text-sm text-gray-500">This action cannot be undone.</p>
                </div>
                <p class="text-sm">Are you sure you want to delete <span class="font-semibold">{{
                    deleteRoleTarget?.display_name || formatRole(deleteRoleTarget?.name)
                }}</span>?</p>
                <template #footer>
                    <AppButton variant="secondary" @click="showDeleteRoleModal = false; deleteRoleTarget = null">Cancel
                    </AppButton>
                    <AppButton variant="danger" :loading="roleDeleting" @click="doDeleteRole">Delete</AppButton>
                </template>
            </AppTeleport>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { hasRole } from '@/lib/permissions'
import { Trash2, Shield, ShieldPlus, Users } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'

const auth = useAuthStore()
// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const canCreateRole = computed(() => auth.user?.permissions?.includes('create role') || isSuperAdmin.value)
const canEditRole = computed(() => auth.user?.permissions?.includes('edit role') || isSuperAdmin.value)
const canDeleteRole = computed(() => auth.user?.permissions?.includes('delete role') || isSuperAdmin.value)
const canManageUsers = computed(() => {
    const permissions = auth.user?.permissions || []
    return isSuperAdmin.value
        || permissions.includes('create user')
        || permissions.includes('edit user')
        || permissions.includes('delete user')
})

const roles = ref([])
const loading = ref(false)
const search = ref('')

const showRoleModal = ref(false)
const roleForm = ref({ name: '', description: '' })
const roleSaving = ref(false)
const roleError = ref('')

const deleteRoleTarget = ref(null)
const showDeleteRoleModal = ref(false)
const roleDeleting = ref(false)

watch(deleteRoleTarget, (val) => { showDeleteRoleModal.value = !!val })
watch(showDeleteRoleModal, (val) => { if (!val) deleteRoleTarget.value = null })

const roleDisplayPreview = computed(() =>
    roleForm.value.name
        .trim()
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .replace(/\b\w/g, c => c.toUpperCase())
)
const roleKeyPreview = computed(() => roleForm.value.name.trim().toLowerCase().replace(/\s+/g, '_'))

const roleColumns = [
    { key: 'name', label: 'Role', align: 'left' },
    { key: 'key', label: 'Key', align: 'left' },
    { key: 'description', label: 'Description', align: 'left' },
    { key: 'actions', label: 'Actions', align: 'right', width: '240px' },
]

const filteredRoles = computed(() => {
    const q = search.value.trim().toLowerCase()
    return roles.value.filter(role => {
        if (!q) return true
        return role.name?.toLowerCase().includes(q)
            || role.display_name?.toLowerCase().includes(q)
            || role.description?.toLowerCase().includes(q)
    })
})

const formatRole = (role) => (role || '').replaceAll('_', ' ').replace(/\b\w/g, c => c.toUpperCase())

const fetchRoles = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/roles')
        roles.value = data
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load roles')
    } finally {
        loading.value = false
    }
}

const saveRole = async () => {
    roleError.value = ''
    if (!roleForm.value.name.trim()) {
        roleError.value = 'Name required.'
        return
    }

    roleSaving.value = true
    try {
        const { data } = await api.post('/api/roles', roleForm.value)
        roles.value.unshift(data)
        showRoleModal.value = false
        roleForm.value = { name: '', description: '' }
        toast.success(`Role "${data.display_name}" created`)
    } catch (e) {
        roleError.value = e.response?.data?.message || 'Error.'
        toast.error(roleError.value)
    } finally {
        roleSaving.value = false
    }
}

const doDeleteRole = async () => {
    if (!deleteRoleTarget.value) return

    roleDeleting.value = true
    try {
        const { status } = await api.delete(`/api/roles/${deleteRoleTarget.value.id}`)
        if (status !== 204) {
            throw new Error('Role was not deleted')
        }
        await fetchRoles()
        showDeleteRoleModal.value = false
        toast.success('Role deleted')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to delete role')
    } finally {
        roleDeleting.value = false
    }
}

onMounted(fetchRoles)
</script>
