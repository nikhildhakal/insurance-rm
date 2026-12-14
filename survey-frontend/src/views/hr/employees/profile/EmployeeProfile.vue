<template>
    <AppLayout>
        <div class="space-y-3">
            <router-link :to="backLink.to" class="text-xs text-indigo-600 hover:underline">← {{ backLink.label }}</router-link>

            <div v-if="loading" class="py-16 text-center text-sm text-gray-500">Loading…</div>

            <template v-else-if="employee">
                <!-- Header -->
                <div class="flex flex-wrap items-center gap-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <img v-if="employee.photo_url" :src="employee.photo_url" alt=""
                        class="h-16 w-16 rounded-full object-cover ring-1 ring-gray-200 dark:ring-gray-700" />
                    <div v-else class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-50 text-xl font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                        {{ initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="truncate text-lg font-semibold text-gray-900 dark:text-gray-100">{{ employee.full_name }}</h1>
                            <span :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', employee.is_active
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                                : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300']">
                                {{ employee.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ [employee.designation?.name, employee.department?.name].filter(Boolean).join(' · ') || 'No designation' }}
                        </p>
                        <p class="text-xs text-gray-500">
                            <span v-if="employee.staff_id" class="font-mono">{{ employee.staff_id }}</span>
                            <span v-if="employee.staff_id && employee.branch"> · </span>
                            <span v-if="employee.branch">{{ employee.branch.branch_name_english }}</span>
                        </p>
                    </div>
                </div>

                <!-- Top tabs -->
                <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex min-w-max" role="tablist" aria-label="Employee profile">
                        <button v-for="tab in tabs" :id="`${tab.id}-tab`" :key="tab.id" type="button" role="tab"
                            :aria-controls="`${tab.id}-panel`" :aria-selected="activeTab.id === tab.id"
                            :class="[
                                'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer',
                                activeTab.id === tab.id
                                    ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-950/40 dark:text-indigo-300'
                                    : 'border-transparent text-gray-500 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100',
                            ]" @click="selectTab(tab.id)">
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <div :id="`${activeTab.id}-panel`" role="tabpanel" :aria-labelledby="`${activeTab.id}-tab`">
                    <component :is="activeTab.component" :key="activeTab.id" v-bind="activeTab.props?.() ?? common" @saved="onSaved" />
                </div>
            </template>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import ProfileGeneral from '@/views/hr/employees/profile/ProfileGeneral.vue'
import ProfilePhoto from '@/views/hr/employees/profile/ProfilePhoto.vue'
import ProfileDetailsForm from '@/views/hr/employees/profile/ProfileDetailsForm.vue'
import ProfileCoreHr from '@/views/hr/employees/profile/ProfileCoreHr.vue'
import ProfileAccount from '@/views/hr/employees/profile/ProfileAccount.vue'
import LeaveRequests from '@/views/hr/leaves/LeaveRequests.vue'
import LeaveBalances from '@/views/hr/leaves/LeaveBalances.vue'
import { CORE_HR_PAGES } from '@/views/hr/core/coreHrConfig'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

/**
 * One employee: details, contacts, qualifications, salary, leave and Core HR
 * records in tabs. ?tab= keeps the open tab (and ?section= the General / Core
 * HR side menu item) across reloads.
 */
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const employee = ref(null)
const lookups = ref({})
const options = ref({ genders: [], marital_statuses: [], payslip_types: [] })
const leaveTypes = ref([])
const loading = ref(true)

// /hr/my-profile has no :id: it shows the signed-in user's own record (employees.id == users.id).
const isSelf = computed(() => !route.params.id)
const employeeId = computed(() => Number(route.params.id || auth.user?.id))
const can = (permission) => hasPermission(auth.user, permission)
const canSeeLeave = computed(() => can(['view leaves', 'manage leaves']) || (isSelf.value && can('request leave')))
const backLink = computed(() => (isSelf.value ? { to: '/dashboard', label: 'Dashboard' } : { to: '/hr/employees', label: 'Employees' }))
const canManage = computed(() => can('manage employees'))
const initials = computed(() => [employee.value?.first_name, employee.value?.last_name].filter(Boolean).map(n => n[0]).join('').toUpperCase())

const common = computed(() => ({ employee: employee.value, lookups: lookups.value, options: options.value, canManage: canManage.value }))
const leaveProps = () => ({ lookups: lookups.value, leaveTypes: leaveTypes.value, employeeId: employeeId.value })

const tabs = computed(() => [
    { id: 'general', label: 'General', component: ProfileGeneral },
    { id: 'profile', label: 'Profile', component: ProfilePhoto },
    // Salary is HR's business; it is not shown on the employee's own profile.
    !isSelf.value && { id: 'salary', label: 'Set Salary', component: ProfileDetailsForm, props: () => ({ ...common.value, sections: ['salary'] }) },
    canSeeLeave.value && { id: 'leave', label: 'Leave', component: LeaveRequests, props: leaveProps },
    CORE_HR_PAGES.some(p => can([`view ${p.resource}`, `manage ${p.resource}`]))
        && { id: 'core-hr', label: 'Core HR', component: ProfileCoreHr, props: () => ({ employeeId: employeeId.value }) },
    canSeeLeave.value && { id: 'remaining-leave', label: 'Remaining Leave', component: LeaveBalances, props: leaveProps },
    { id: 'account', label: 'Login Account', component: ProfileAccount, props: () => ({ ...common.value, isSelf: isSelf.value }) },
].filter(Boolean))

const activeTab = computed(() => tabs.value.find(t => t.id === route.query.tab) || tabs.value[0])
const selectTab = (id) => router.replace({ query: { tab: id } })

// Child tabs save through the API and hand back the updated employee.
function onSaved(data) {
    employee.value = data
}

async function loadEmployee() {
    try {
        const { data } = await api.get(`/api/hr/employees/${employeeId.value}`)
        employee.value = data
    } catch (e) {
        const missing = e.response?.status === 404
        toast.error(isSelf.value && missing ? 'No employee record exists for your account. Ask HR to add you.'
            : missing ? 'Employee not found' : 'Failed to load employee')
        router.push(backLink.value.to)
    }
}

onMounted(async () => {
    const [, lookupRes, optionRes, typeRes] = await Promise.allSettled([
        loadEmployee(),
        api.get('/api/hr/lookups'),
        api.get('/api/hr/employees/options'),
        canSeeLeave.value ? api.get('/api/hr/leave-types') : Promise.resolve({ data: [] }),
    ])
    if (lookupRes.status === 'fulfilled') lookups.value = lookupRes.value.data
    if (optionRes.status === 'fulfilled') options.value = optionRes.value.data
    if (typeRes.status === 'fulfilled') leaveTypes.value = typeRes.value.data
    loading.value = false
})
</script>
