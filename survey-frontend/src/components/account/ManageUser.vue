<template>
    <AppLayout>
        <AppCard title="Manage Users" :subtitle="isSuperAdmin ? 'All system users' : 'Users you manage'" :buttons="true">
            <template #buttons>
                <AppButton v-if="canCreateRole" variant="success"
                    @click="showRoleModal = true; roleForm = { name: '', description: '' }; roleError = ''">
                    <Shield class="w-4 h-4" /> Create New Role
                </AppButton>
                <AppButton v-if="canManageRoles" variant="success" @click="$router.push('/manage/roles')">
                    <Shield class="w-4 h-4" /> Manage Roles &amp; Permissions
                </AppButton>
                <AppButton v-if="canCreateUser" variant="primary" @click="openCreate">
                    <UserPlus class="w-4 h-4" /> Add User
                </AppButton>
            </template>

            <AppTable :columns="userColumns" :rows="userRows" :loading="loading" :scroll="false"
                search-placeholder="Search by name, email, role...">
                <template #filters>
                    <div class="relative w-full sm:w-56" ref="roleDropdownRef">
                    <button type="button" @click="roleDropdownOpen = !roleDropdownOpen"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                        <span :class="filterRole ? '' : 'text-gray-400'">
                            {{filterRole ? creatableRoles.find(r => r.value === filterRole)?.label : 'All Roles'}}
                        </span>
                        <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" />
                    </button>
                    <div v-if="roleDropdownOpen"
                        class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                        <div @click="filterRole = ''; roleDropdownOpen = false"
                            class="px-3 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer text-gray-400">
                            All Roles
                        </div>
                        <div v-for="r in creatableRoles" :key="r.value"
                            class="flex items-center justify-between px-3 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-800 group">
                            <span class="cursor-pointer flex-1" @click="filterRole = r.value; roleDropdownOpen = false">
                                {{ r.label }}
                            </span>
                            <button v-if="canEditRole" type="button"
                                @click.stop="$router.push(`/roles/edit/${roles.find(x => x.name === r.value)?.id}`)"
                                class="text-indigo-400 hover:text-indigo-600 transition-all p-1 rounded">
                                <Pencil class="w-3.5 h-3.5" />
                            </button>
                            <button v-if="canDeleteRole" type="button"
                                @click.stop="deleteRoleTarget = roles.find(x => x.name === r.value)"
                                class="text-red-400 hover:text-red-600 transition-all p-1 rounded">
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
                </template>
                <template #name="{ row }">
                    <div class="flex items-center gap-3">
                        <img :src="row.logo || getAvatar(row.name)" class="w-8 h-8 rounded-full object-cover flex-shrink-0" />
                        <div>
                            <p class="font-medium">{{ row.name }}</p>
                            <p class="text-xs text-gray-500">{{ row.email }}</p>
                        </div>
                    </div>
                </template>
                <template #roles_text="{ row }">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span v-for="role in getUserRoles(row)" :key="role"
                            class="px-2.5 py-1 rounded-full text-xs font-medium" :class="getBadgeClass(role)">
                            {{ formatRole(role) }}
                        </span>
                    </div>
                </template>
                <template #status_text="{ row }">
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium" :class="getStatusBadgeClass(row)">
                        {{ row.status_text }}
                    </span>
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-end gap-1">
                        <AppButton
                            v-if="canApproveRegistration && (canApproveUser(row) || approvingRegistrationId === row.id)"
                            variant="success" size="sm" :loading="approvingRegistrationId === row.id"
                            :disabled="approvingRegistrationId === row.id" @click="approveRegistration(row)">Approve
                        </AppButton>
                        <AppButton v-if="canEditUser" variant="icon-primary" @click="openEdit(row)" title="Edit">
                            <Pencil class="w-4 h-4" />
                        </AppButton>
                        <AppButton v-if="canDeleteUser" variant="icon-danger" @click="confirmDelete(row)" title="Delete"
                            :disabled="row.role === 'super_admin'">
                            <Trash2 class="w-4 h-4" />
                        </AppButton>
                    </div>
                </template>
            </AppTable>
        </AppCard>

            <!-- Create / Edit User Modal -->
            <AppTeleport v-model="showModal" :title="editMode ? 'Edit User' : 'Create User'" size="lg"
                @close="closeModal">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Full Name <span class="text-red-500">*</span></label>
                            <input v-model="modalForm.name" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Email <span class="text-red-500">*</span></label>
                            <input v-model="modalForm.email" type="email"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Code</label>
                            <input v-model="modalForm.code" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Branch</label>
                            <select v-model="modalForm.branch_id"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                <option value="">No branch</option>
                                <option v-for="branch in branches" :key="branch.id" :value="branch.id"
                                    :disabled="branch.disabled && String(modalForm.branch_id) !== String(branch.id)">
                                    {{ branch.branch_name_english || branch.branch_name_nepali || `Branch ${branch.id}` }}
                                    {{ branch.branch_code ? ` (${branch.branch_code})` : '' }}
                                    {{ branch.disabled ? ' — Disabled' : '' }}
                                </option>
                            </select>
                        </div>
                     <div v-if="!modalForm.roles.includes('surveyor')" class="space-y-1.5 sm:col-span-2">
    <label class="text-sm font-medium">Roles <span class="text-red-500">*</span></label>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
        <label v-for="r in creatableRoles" :key="r.value" class="flex items-start gap-3 rounded-lg px-2 py-2 hover:bg-white/70 dark:hover:bg-gray-700/70 cursor-pointer transition">
            <input v-model="modalForm.roles" type="checkbox" :value="r.value" class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
            <span class="min-w-0">
                <span class="block text-sm font-medium">{{ r.label }}</span>
                <span class="block text-xs text-gray-400">{{ r.value }}</span>
            </span>
        </label>
    </div>
    <p v-if="selectedRoleLabels.length" class="text-xs text-gray-400">Selected: {{ selectedRoleLabels.join(', ') }}</p>
</div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Phone</label>
                            <input v-model="modalForm.phone" type="tel"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Company Name</label>
                            <input v-model="modalForm.company_name" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Contact Person</label>
                            <input v-model="modalForm.contact_person" type="text"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Deputation Limit</label>
                            <input v-model="modalForm.approval_limit" type="number" min="0" step="0.01"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        </div>
                        <div v-if="editMode" class="sm:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                                <input v-model="modalForm.update_password" type="checkbox"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update Password</span>
                            </label>
                            <p class="text-xs text-gray-400 mt-1">Leave it unchecked to keep the current password.</p>
                        </div>
                        <template v-if="!editMode || modalForm.update_password">
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">
                                    Password <span v-if="!editMode" class="text-red-500">*</span>
                                </label>
                                <input v-model="modalForm.password" type="password"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium">Confirm Password</label>
                                <input v-model="modalForm.password_confirmation" type="password"
                                    class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            </div>
                        </template>
                        <template
                            v-if="modalForm.roles.includes('surveyor') || modalForm.roles.includes('in_house_surveyor')">
                            <div class="sm:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-3">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Surveyor
                                    Details</p>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Surveyor Type</label>
                                        <select v-model="modalForm.surveyor_type"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                            <option value="individual">Individual</option>
                                            <option value="firm">Firm</option>
                                        </select>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Registration Type</label>
                                        <select v-model="modalForm.registration_type"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition">
                                            <option value="vat">VAT</option>
                                            <option value="pan">PAN</option>
                                        </select>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Surveyor Station</label>
                                        <input v-model="modalForm.surveyor_station" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">License</label>
                                        <input v-model="modalForm.license_no" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                   <div class="space-y-1.5">
    <label class="text-sm font-medium">{{ modalForm.registration_type === 'vat' ? 'VAT No' : 'PAN No' }}</label>
    <input v-model="modalForm.vat" type="text"
        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
</div>
                                 <div class="space-y-1.5" id="modal-expertise-wrapper" style="position:relative">
    <label class="text-sm font-medium">Expertise</label>
    <button type="button" @click="modalExpertiseOpen = !modalExpertiseOpen" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition flex items-center justify-between">
<span :class="modalForm.expertise ? '' : 'text-gray-400'">{{ modalForm.expertise || 'Select expertise' }}</span>
        <ChevronDown class="w-4 h-4 text-gray-400 flex-shrink-0" />
    </button>
    <div v-if="modalExpertiseOpen" class="absolute z-20 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg py-1">
        <div v-for="opt in expertiseOptions" :key="opt" @click="toggleModalExpertise(opt)" :class="['px-4 py-2.5 text-sm cursor-pointer flex items-center gap-2 transition-colors', (modalForm.expertise ? modalForm.expertise.split(',').map(s => s.trim()).includes(opt) : false) ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 font-medium' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700']">
            <input type="checkbox" :checked="modalForm.expertise ? modalForm.expertise.split(',').map(s => s.trim()).includes(opt) : false"  class="pointer-events-none" />
            {{ opt }}
        </div>
    </div>
</div>
<div class="space-y-1.5">
    <label class="text-sm font-medium">Education Degree</label>
    <input v-model="modalForm.education_degree" type="text" placeholder="Enter education degree"
        class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
</div>

                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Class</label>
                                        <input v-model="modalForm.class" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template v-if="modalForm.roles.includes('branch_office')">
                            <div class="sm:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-3">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Branch Office Details</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Branch Code</label>
                                        <input v-model="modalForm.branch_code" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Location</label>
                                        <input v-model="modalForm.location" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template v-if="modalForm.roles.includes('claim_team')">
                            <div class="sm:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-3">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Claim Team Details</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Designation</label>
                                        <input v-model="modalForm.designation" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-sm font-medium">Address</label>
                                        <input v-model="modalForm.address" type="text"
                                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <p v-if="modalError" class="text-sm text-red-500">{{ modalError }}</p>
                </div>
                <template #footer>
                    <AppButton variant="secondary" @click="closeModal">Cancel</AppButton>
                    <AppButton variant="primary" :loading="modalSaving" @click="saveUser">
                        {{ editMode ? 'Save Changes' : 'Create User' }}
                    </AppButton>
                </template>
            </AppTeleport>

            <!-- Delete User Modal -->
            <AppTeleport v-model="showDeleteModal" title="Delete User" size="sm" @close="deleteTarget = null">
                <div class="flex items-center gap-3 mb-4">
                    <div
                        class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                        <Trash2 class="w-5 h-5 text-red-500" />
                    </div>
                    <p class="text-sm text-gray-500">This action cannot be undone.</p>
                </div>
                <p class="text-sm">Are you sure you want to delete <span class="font-semibold">{{ deleteTarget?.name
                }}</span>?</p>
                <template #footer>
                    <AppButton variant="secondary" @click="showDeleteModal = false; deleteTarget = null">Cancel
                    </AppButton>
                    <AppButton variant="danger" :loading="deleteSaving" @click="doDelete">Delete</AppButton>
                </template>
            </AppTeleport>

            <!-- Create Role Modal -->
            <AppTeleport v-model="showRoleModal" title="Create Role" size="sm">
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-sm font-medium">Role Name <span class="text-red-500">*</span></label>
                        <input v-model="roleForm.name" type="text" placeholder="e.g. manager"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                        <p v-if="roleForm.name" class="text-xs text-gray-400">
                            Display Name: <span class="font-mono text-indigo-500">{{
                                roleForm.name.trim().toLowerCase().replace(/\s+/g, ' ') }}</span>
                        </p>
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
                    deleteRoleTarget?.display_name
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
import { UserPlus, Pencil, Trash2, Shield, ChevronDown } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppTable from '@/components/ui/AppTable.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { onClickOutside } from '@vueuse/core'

const auth = useAuthStore()
// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const canCreateUser = computed(() => auth.user?.permissions?.includes('create user') || isSuperAdmin.value)
const canEditUser = computed(() => auth.user?.permissions?.includes('edit user') || isSuperAdmin.value)
const canDeleteUser = computed(() => auth.user?.permissions?.includes('delete user') || isSuperAdmin.value)
const canCreateRole = computed(() => auth.user?.permissions?.includes('create role') || isSuperAdmin.value)
const canEditRole = computed(() => auth.user?.permissions?.includes('edit role') || isSuperAdmin.value)
const canDeleteRole = computed(() => auth.user?.permissions?.includes('delete role') || isSuperAdmin.value)
const canManageRoles = computed(() => canCreateRole.value || canEditRole.value || canDeleteRole.value || isSuperAdmin.value)
const canApproveRegistration = computed(() => isSuperAdmin.value)

const creatableRoles = computed(() =>
    roles.value.map(r => ({ value: r.name, label: formatRole(r.display_name || r.name) }))
)

const selectedRoleLabels = computed(() =>
    creatableRoles.value
        .filter(r => modalForm.value.roles.includes(r.value))
        .map(r => r.label)
)

const users = ref([])
const branches = ref([])
const loading = ref(false)
const search = ref('')
const filterRole = ref('')

const showModal = ref(false)
const editMode = ref(false)
const editId = ref(null)
const modalSaving = ref(false)
const modalError = ref('')

// Separate boolean modals for delete (since deleteTarget is an object)
const deleteTarget = ref(null)
const showDeleteModal = ref(false)
const deleteSaving = ref(false)

const roles = ref([])
const showRoleModal = ref(false)
const roleForm = ref({ name: '', description: '' })
const roleSaving = ref(false)
const roleError = ref('')
const deleteRoleTarget = ref(null)
const showDeleteRoleModal = ref(false)
const roleDeleting = ref(false)
const approvingRegistrationId = ref(null)

const roleDropdownOpen = ref(false)
const modalExpertiseOpen = ref(false)
const expertiseOptions = ['Automobile', 'Property', 'Marine', 'CAR', 'Engineering']

function toggleModalExpertise(opt) {
    const current = modalForm.value.expertise ? modalForm.value.expertise.split(',').map(s => s.trim()).filter(Boolean) : []
    const idx = current.indexOf(opt)
    if (idx === -1) current.push(opt)
    else current.splice(idx, 1)
    modalForm.value.expertise = current.join(',')
}
const roleDropdownRef = ref(null)

onClickOutside(roleDropdownRef, () => roleDropdownOpen.value = false)

// Sync object refs with boolean modal visibility
watch(deleteTarget, (val) => { showDeleteModal.value = !!val })
watch(showDeleteModal, (val) => { if (!val) deleteTarget.value = null })
watch(deleteRoleTarget, (val) => { showDeleteRoleModal.value = !!val })
watch(showDeleteRoleModal, (val) => { if (!val) deleteRoleTarget.value = null })

const blankForm = () => ({
    name: '', email: '', code: '', roles: [], phone: '', branch_id: '',
    company_name: '', contact_person: '', branch_code: '', location: '',
    address: '', designation: '',
    password: '', password_confirmation: '',
    update_password: false,
    license_no: '', vat: '', expertise: '', class: '', education_degree:'',
    surveyor_type: 'individual', registration_type: 'vat', surveyor_station: '',
    approval_limit: '',
})
const modalForm = ref(blankForm())

const getUserRoles = (user) => {
    const rolesFromApi = Array.isArray(user.roles) ? user.roles.map(r => r.name).filter(Boolean) : []
    if (rolesFromApi.length) return rolesFromApi
    return user.role ? [user.role] : []
}

const getUserPhone = (user) => user.phone || ''
const getRegistrationStatus = (user) => {
    if (user.registration_status) return user.registration_status
    if (user.approved_at) return 'approved'
    if (user.email_verified_at) return 'pending_approval'
    return 'pending_email_verification'
}
const getRegistrationStatusLabel = (user) => {
    const status = getRegistrationStatus(user)
    if (status === 'approved') return 'Verified'
    if (status === 'pending_approval') return 'Pending approval'
    if (status === 'pending_email_verification') return 'Pending email verification'
    if (status === 'rejected') return 'Rejected'
    return 'Unknown'
}
const getStatusBadgeClass = (user) => {
    const status = getRegistrationStatus(user)
    if (status === 'approved') return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300'
    if (status === 'pending_approval') return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
    if (status === 'pending_email_verification') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    if (status === 'rejected') return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300'
    return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
}
const canApproveUser = (user) => getRegistrationStatus(user) === 'pending_approval'

const userColumns = [
    { key: 'name', label: 'User', align: 'left' },
    { key: 'roles_text', label: 'Role', align: 'left' },
    { key: 'status_text', label: 'Status', align: 'left' },
    { key: 'phone_text', label: 'Phone', align: 'left' },
    { key: 'company_name', label: 'Company', align: 'left' },
    { key: 'actions', label: 'Actions', align: 'right', width: '160px' },
]
const userRows = computed(() => filteredUsers.value.map(u => ({
    ...u,
    roles_text: getUserRoles(u).map(formatRole).join(', '),
    status_text: getRegistrationStatusLabel(u),
    phone_text: getUserPhone(u) || '—',
    company_name: u.company_name || '—',
})))

const filteredUsers = computed(() => {
    return users.value.filter(u => {
        const q = search.value.toLowerCase()
        const matchSearch = !q || u.name?.toLowerCase().includes(q) || u.email?.toLowerCase().includes(q)
        const matchRole = !filterRole.value || getUserRoles(u).includes(filterRole.value)
        return matchSearch && matchRole
    })
})
const fetchRoles = async () => {
    const { data } = await api.get('/api/roles')
    const list = data.data || data.roles || data
    roles.value = Array.isArray(list) ? list : []
}

const doDeleteRole = async () => {
    roleDeleting.value = true
    try {
        await api.delete(`/api/roles/${deleteRoleTarget.value.id}`)
        roles.value = roles.value.filter(r => r.id !== deleteRoleTarget.value.id)
        showDeleteRoleModal.value = false
        toast.success('Role deleted')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to delete role')
    } finally {
        roleDeleting.value = false
    }
}

const saveRole = async () => {
    roleError.value = ''
    if (!roleForm.value.name) { roleError.value = 'Name required.'; return }
    roleSaving.value = true
    try {
        const { data } = await api.post('/api/roles', roleForm.value)
        roles.value.push(data)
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

const getAvatar = (name) => `https://api.dicebear.com/7.x/identicon/svg?seed=${encodeURIComponent(name)}`
const formatRole = (r) => (r || '').replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
const getBadgeClass = (role) => {
    if (role === 'super_admin') return 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300'
    if (role === 'admin') return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
    if (role === 'surveyor') return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
    return 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'
}

const fetchUsers = async () => {
    loading.value = true
    try {
        const { data } = await api.get('/api/users')
        const list = data.data || data.users || data
        users.value = Array.isArray(list) ? list : []
    } catch (e) {
        console.error(e)
        users.value = []
    } finally {
        loading.value = false
    }
}
const fetchBranches = async () => {
    try {
        const { data } = await api.get('/api/user-branches')
        branches.value = Array.isArray(data) ? data : (data.data || [])
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to load branches')
    }
}
const openCreate = () => {
    if (document.activeElement instanceof HTMLElement) document.activeElement.blur()
    editMode.value = false
    editId.value = null
    modalForm.value = blankForm()
    modalError.value = ''
    showModal.value = true
}

const openEdit = (user) => {
    if (document.activeElement instanceof HTMLElement) document.activeElement.blur()
    editMode.value = true
    editId.value = user.id
    modalForm.value = {
        ...blankForm(),
        ...user,
        roles: getUserRoles(user),
        phone: user.phone  || '',
        code: user.code || '',
        company_name: user.company_name || '',
        contact_person: user.contact_person || '',
        branch_code: user.branch_code || '',
        branch_id: user.branch_id ?? '',
        location: user.location || '',
        address: user.address || '',
        designation: user.designation || '',
        update_password: false,
        password: '',
        password_confirmation: '',
        expertise: Array.isArray(user.expertise) ? user.expertise.join(',') : (user.expertise || ''),
        vat: user.vat_pan_no || '',

education_degree: user.education_degree || '',
    }
    // Normalize approval limit field from API (camelCase or snake_case)
    if (user.approvalLimit !== undefined && modalForm.value.approval_limit === '') {
        modalForm.value.approval_limit = user.approvalLimit
    }
    if (user.approval_limit !== undefined && modalForm.value.approval_limit === '') {
        modalForm.value.approval_limit = user.approval_limit
    }
    modalError.value = ''
    showModal.value = true
}

const closeModal = () => { showModal.value = false }

const saveUser = async () => {
    modalError.value = ''
    if (!modalForm.value.name || !modalForm.value.email || !modalForm.value.roles.length) {
        modalError.value = 'Name, email and at least one role are required.'
        return
    }
    if ((!editMode.value || modalForm.value.update_password) && !modalForm.value.password) {
        modalError.value = 'Password is required.'
        return
    }
    modalSaving.value = true
    try {
        const payload = {
            ...modalForm.value,
            roles: [...modalForm.value.roles],
            update_password: editMode.value ? !!modalForm.value.update_password : true,
            approval_limit: modalForm.value.approval_limit === '' ? null : Number(modalForm.value.approval_limit),
            phone: modalForm.value.phone || '',
            company_name: modalForm.value.company_name || modalForm.value.name || '',
            contact_person: modalForm.value.contact_person || '',
            branch_code: modalForm.value.branch_code || '',
            branch_id: modalForm.value.branch_id === '' ? null : Number(modalForm.value.branch_id),
            location: modalForm.value.location || '',
            address: modalForm.value.address || '',
            designation: modalForm.value.designation || '',
            vat_pan_no: modalForm.value.vat || '',
education_degree: modalForm.value.education_degree || '',
        }
        if (editMode.value && !modalForm.value.update_password) {
            payload.password = ''
            payload.password_confirmation = ''
        }
        if (editMode.value) {
            const { data } = await api.put(`/api/users/${editId.value}`, payload)
            const idx = users.value.findIndex(u => u.id === editId.value)
            if (idx > -1) users.value[idx] = data.user || data
            if (auth.user?.id === editId.value) auth.mergeUser(data.user || data)
        } else {
            const { data } = await api.post('/api/users', payload)
            users.value.unshift(data.user || data)
        }
        closeModal()
        toast.success(editMode.value ? 'User updated' : 'User created successfully')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to save user')
    } finally {
        modalSaving.value = false
    }
}

const confirmDelete = (user) => {
    if (user.role === 'super_admin') return
    deleteTarget.value = user
}

const doDelete = async () => {
    deleteSaving.value = true
    try {
        await api.delete(`/api/users/${deleteTarget.value.id}`)
        users.value = users.value.filter(u => u.id !== deleteTarget.value.id)
        showDeleteModal.value = false
        toast.success('User deleted')
    } catch (e) {
        console.error(e)
    } finally {
        deleteSaving.value = false
    }
}

const approveRegistration = async (user) => {
    approvingRegistrationId.value = user.id
    try {
        const { data } = await api.post(`/api/users/${user.id}/approve-registration`)
        const idx = users.value.findIndex(item => item.id === user.id)
        if (idx > -1) users.value[idx] = data.user || data
        toast.success(data.message || 'Registration approved')
    } catch (e) {
        toast.error(e.response?.data?.message || 'Failed to approve registration')
    } finally {
        approvingRegistrationId.value = null
    }
}

onMounted(() => {
    fetchUsers()
    fetchRoles()
    fetchBranches()
})
</script>
