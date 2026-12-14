<template>
    <SurveyorDashboard v-if="showSurveyor" />
    <AdminDashboard v-else-if="showAdmin" />
    <EmployeeDashboard v-else-if="showEmployee" />
    <AppLayout v-else>
        <AppCard title="Dashboard">
            <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                No dashboard is available for your role yet.
            </p>
        </AppCard>
    </AppLayout>
</template>

<script setup>
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { hasPermission, hasRole } from '@/lib/permissions'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import SurveyorDashboard from './SurveyorDashboard.vue'
import AdminDashboard from './AdminDashboard.vue'
import EmployeeDashboard from './hr/EmployeeDashboard.vue'

const auth = useAuthStore()
const isSurveyor = computed(() => hasRole(auth.user, 'surveyor'))
const showSurveyor = computed(() => isSurveyor.value && hasPermission(auth.user, 'view surveyor dashboard'))
const showAdmin = computed(() => !isSurveyor.value && hasPermission(auth.user, 'view dashboard'))
// Employee self-service dashboard for staff with an HR employee role.
const showEmployee = computed(() => hasPermission(auth.user, ['view own employee profile', 'request leave', 'request travel', 'submit logbook', 'clock attendance']))
</script>
