<template>
    <AppLayout>
        <div class="space-y-2">
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div class="flex min-w-max" role="tablist" aria-label="Leave">
                    <button v-for="tab in TABS" :id="`${tab.id}-tab`" :key="tab.id" type="button" role="tab"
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
                <component :is="activeTab.component" :key="activeTab.id" :lookups="lookups" :leave-types="leaveTypes"
                    v-bind="activeTab.props || {}" />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import LeaveRequests from '@/views/hr/leaves/LeaveRequests.vue'
import LeaveBalances from '@/views/hr/leaves/LeaveBalances.vue'
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

// Incharges (is_leave_approver) get the approval tab and a list of their staff's leave
// without HR permissions; balances stay HR-only.
const auth = useAuthStore()
const isApprover = computed(() => hasPermission(auth.user, 'approve leaves') || !!auth.user?.is_leave_approver)
const canViewAll = computed(() => hasPermission(auth.user, 'view leaves'))
const TABS = computed(() => [
    isApprover.value && { id: 'awaiting', label: 'Awaiting My Approval', component: LeaveRequests, props: { awaiting: true } },
    { id: 'requests', label: 'Leave Requests', component: LeaveRequests },
    canViewAll.value && { id: 'balances', label: 'Balances', component: LeaveBalances },
].filter(Boolean))

const route = useRoute()
const router = useRouter()
const activeTab = computed(() => TABS.value.find(t => t.id === route.query.tab) || TABS.value[0])
// Switching tabs drops the other tab's filters from the URL.
const selectTab = (id) => router.replace({ query: { tab: id } })

const lookups = ref({ employees: [], fiscal_years: [] })
const leaveTypes = ref([])

onMounted(async () => {
    const [lookupRes, typeRes] = await Promise.allSettled([api.get('/api/hr/lookups'), api.get('/api/hr/leave-types')])
    if (lookupRes.status === 'fulfilled') lookups.value = lookupRes.value.data
    if (typeRes.status === 'fulfilled') leaveTypes.value = typeRes.value.data
    else toast.error('Failed to load leave types')
})
</script>
