<template>
    <AppLayout>
        <div class="p-4 md:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-3">
                        <AppButton variant="secondary" @click="$router.push('/manage/roles')">
                            Back
                        </AppButton>
                        <div>
                            <h1 class="text-xl font-bold">Edit Role</h1>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                Update role details and permissions
                            </p>
                        </div>
                    </div>
                </div>
                <AppButton variant="primary" :loading="saving" @click="saveRole">
                    Save Changes
                </AppButton>
            </div>

            <div v-if="loading"
                class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-12 text-center text-gray-400">
                Loading role...
            </div>
            <div v-else-if="loadError"
                class="rounded-2xl border border-red-200 bg-red-50 p-12 text-center text-red-500">
                {{ loadError }}
            </div>
            <div v-else class="space-y-6">
                <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
                    <div class="grid grid-cols-1 lg:grid-cols-[1.4fr_2fr] gap-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Role Name <span class="text-red-500">*</span></label>
                            <input v-model="roleForm.name" type="text" placeholder="e.g. manager"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition" />
                            <p class="text-xs text-gray-400">
                                Internal key: <span class="font-mono text-indigo-500">{{ roleSlug }}</span>
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium">Description</label>
                            <textarea v-model="roleForm.description" rows="3" placeholder="What does this role do?"
                                class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition resize-none" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <p v-if="error" class="text-sm text-red-500">{{ error }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base font-semibold">Permissions</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Select one or more permissions for this role
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="relative">
                                <input v-model="permissionSearch" type="text" placeholder="Search permissions..."
                                    class="w-56 px-3 py-1.5 pr-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50" />
                                <button v-if="permissionSearch" type="button" @click="permissionSearch = ''"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                {{ roleForm.permissions.length }} selected
                            </div>
                        </div>
                    </div>

                    <p v-if="isSuperAdminRole" class="mb-3 text-xs text-amber-600">
                        Super admin always has every permission and cannot be edited.
                    </p>
                    <div class="space-y-4">
                        <div v-for="mod in visibleModules" :key="mod.key"
                            class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden bg-gray-50 dark:bg-gray-900/60">
                            <label class="flex items-center gap-3 px-4 py-3 bg-gray-50 dark:bg-gray-800/70 cursor-pointer">
                                <input type="checkbox" :checked="state(mod.ids) === 'all'"
                                    :indeterminate.prop="state(mod.ids) === 'some'" :disabled="isSuperAdminRole"
                                    @change="toggle(mod.ids)"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    {{ mod.title }}
                                </h3>
                            </label>
                            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                                <div v-for="grp in mod.groups" :key="grp.title"
                                    class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 overflow-hidden"
                                    :class="{ 'col-span-full': mod.key === 'other' }">
                                    <label class="flex items-center gap-2 px-3 py-2 bg-gray-100 dark:bg-gray-700/50 cursor-pointer">
                                        <input type="checkbox" :checked="state(grp.ids) === 'all'"
                                            :indeterminate.prop="state(grp.ids) === 'some'" :disabled="isSuperAdminRole"
                                            @change="toggle(grp.ids)"
                                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                        <h4 class="text-xs font-semibold text-gray-600 dark:text-gray-300">{{ grp.title }}</h4>
                                    </label>
                                    <div class="p-2 gap-1"
                                        :class="mod.key === 'other' ? 'grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4' : 'flex flex-col'">
                                        <label v-for="perm in grp.perms" :key="perm.id"
                                            class="flex items-start gap-2.5 rounded-lg px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer transition">
                                            <input v-model="roleForm.permissions" type="checkbox" :value="perm.id"
                                                :disabled="isSuperAdminRole"
                                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                            <span class="text-sm font-medium">{{ perm.label }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <AppButton variant="primary" :loading="saving" @click="saveRole">
                            Save Changes
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'
import { toast } from 'vue-sonner'
import { PERMISSION_CATALOG, permissionLabel } from '@/config/permissionCatalog'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const saving = ref(false)
const error = ref('')
const loadError = ref('')

const roleForm = ref({ name: '', description: '', permissions: [] })
const allPermissions = ref([]) // flat [{ id, name }]
const permissionSearch = ref('')

const roleSlug = computed(() => roleForm.value.name.trim().toLowerCase().replace(/\s+/g, '_'))
const isSuperAdminRole = computed(() => roleSlug.value === 'super_admin')

// Build catalog modules with resolved permission ids; unknown permissions go to "Other".
const modules = computed(() => {
    const byName = new Map(allPermissions.value.map(p => [p.name, p]))
    const used = new Set()
    const resolve = (entry) => {
        const [name, label] = Array.isArray(entry) ? entry : [entry]
        const p = byName.get(name)
        if (!p) return null
        used.add(name)
        return { id: p.id, name, label: label || permissionLabel(name) }
    }
    const mods = PERMISSION_CATALOG.map(m => ({
        key: m.key,
        title: m.title,
        groups: m.groups.map(g => ({ title: g.title, perms: g.perms.map(resolve).filter(Boolean) })).filter(g => g.perms.length),
    })).filter(m => m.groups.length)

    const others = allPermissions.value.filter(p => !used.has(p.name))
        .map(p => ({ id: p.id, name: p.name, label: permissionLabel(p.name) }))
    if (others.length) mods.push({ key: 'other', title: 'Other', groups: [{ title: 'Other', perms: others }] })

    mods.forEach(m => {
        m.groups.forEach(g => { g.ids = g.perms.map(p => p.id) })
        m.ids = [...new Set(m.groups.flatMap(g => g.ids))]
    })
    return mods
})

const visibleModules = computed(() => {
    const q = permissionSearch.value.toLowerCase().trim()
    if (!q) return modules.value
    return modules.value.map(m => {
        const groups = m.groups.map(g => {
            const perms = g.perms.filter(p => p.name.toLowerCase().includes(q) || p.label.toLowerCase().includes(q))
            return { ...g, perms }
        }).filter(g => g.perms.length)
        return { ...m, groups }
    }).filter(m => m.groups.length)
})

const state = (ids) => {
    if (!ids.length) return 'none'
    const n = ids.filter(id => roleForm.value.permissions.includes(id)).length
    return n === 0 ? 'none' : n === ids.length ? 'all' : 'some'
}

const toggle = (ids) => {
    if (isSuperAdminRole.value) return
    if (state(ids) === 'all') {
        roleForm.value.permissions = roleForm.value.permissions.filter(id => !ids.includes(id))
    } else {
        roleForm.value.permissions = [...new Set([...roleForm.value.permissions, ...ids])]
    }
}

const loadRole = async () => {
    loading.value = true
    try {
        const [roleRes, permissionsRes] = await Promise.all([
            api.get(`/api/roles/${route.params.id}`),
            api.get('/api/permissions'),
        ])
        const role = roleRes.data
        roleForm.value.name = role.name || ''
        roleForm.value.description = role.description || ''
        const data = permissionsRes.data
        allPermissions.value = Array.isArray(data)
            ? data
            : Object.values(data || {}).flatMap(v => (Array.isArray(v) ? v : []))
        roleForm.value.permissions = role.name === 'super_admin'
            ? allPermissions.value.map(p => p.id)
            : (Array.isArray(role.permissions) ? role.permissions.map(p => p.id) : [])
    } catch (e) {
        loadError.value = e.response?.data?.message || e.message || 'Failed to load role'
        toast.error(loadError.value)
    } finally {
        loading.value = false
    }
}

const saveRole = async () => {
    error.value = ''
    if (!roleForm.value.name.trim()) {
        error.value = 'Role name is required.'
        return
    }
    saving.value = true
    try {
        await api.put(`/api/roles/${route.params.id}`, {
            name: roleForm.value.name,
            description: roleForm.value.description,
            permissions: roleForm.value.permissions,
        })
        toast.success('Role updated')
        await router.push('/manage/roles')
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to update role'
        toast.error(error.value)
    } finally {
        saving.value = false
    }
}

onMounted(loadRole)
</script>
