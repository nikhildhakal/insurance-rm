<template>
    <AppLayout>
        <div
            class="w-full min-w-0 bg-gray-50 dark:bg-gray-950 px-2 sm:px-4 pt-0 pb-3 sm:pb-4 rounded-xl overflow-hidden">
            <PreliminarySurveyReport :client-id="route.params.id" />
        </div>
    </AppLayout>
</template>

<script setup>
import { useRoute } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import PreliminarySurveyReport from '@/components/reports/PreliminarySurveyReport.vue'

const route = useRoute()
</script>
