<template>
    <ProfileSideNav title="Core HR" :items="items">
        <template #default="{ item }">
            <CoreHrRecords :key="item.id" :resource="item.id" :employee-id="employeeId" />
        </template>
    </ProfileSideNav>
</template>

<script setup>
import { computed } from 'vue'
import ProfileSideNav from '@/views/hr/employees/profile/ProfileSideNav.vue'
import CoreHrRecords from '@/views/hr/core/CoreHrRecords.vue'
import { CORE_HR_PAGES } from '@/views/hr/core/coreHrConfig'
import { useAuthStore } from '@/stores/auth'
import { hasPermission } from '@/lib/permissions'

defineProps({ employeeId: { type: Number, required: true } })

const auth = useAuthStore()

// Only the record types this user may see.
const items = computed(() => CORE_HR_PAGES
    .filter(p => hasPermission(auth.user, [`view ${p.resource}`, `manage ${p.resource}`]))
    .map(p => ({ id: p.resource, label: p.singular })))
</script>
