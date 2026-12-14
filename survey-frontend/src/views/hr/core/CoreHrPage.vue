<template>
    <AppLayout>
        <!-- Keyed so moving between Core HR menu items starts each list fresh. -->
        <CoreHrRecords :key="route.meta.resource" :resource="route.meta.resource" />
    </AppLayout>
</template>

<script setup>
import { useRoute } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import CoreHrRecords from '@/views/hr/core/CoreHrRecords.vue'

const route = useRoute()
</script>
