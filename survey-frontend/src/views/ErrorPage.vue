<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4 dark:bg-gray-950">
        <div class="w-full max-w-md text-center">
            <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-2xl"
                :class="meta.badge">
                <component :is="meta.icon" class="h-8 w-8" />
            </div>
            <p class="text-sm font-semibold tracking-widest" :class="meta.text">ERROR {{ code }}</p>
            <h1 class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ meta.title }}</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ meta.message }}</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <AppButton variant="secondary" @click="$router.back()"><ArrowLeft class="h-4 w-4" /> Go Back</AppButton>
                <AppButton v-if="code === 500" variant="primary" @click="reload"><RefreshCw class="h-4 w-4" /> Try Again</AppButton>
                <AppButton v-else variant="primary" @click="$router.push('/dashboard')"><Home class="h-4 w-4" /> Go to Dashboard</AppButton>
            </div>
            <p class="mt-6 text-xs text-gray-400">If this keeps happening, contact your administrator.</p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { ArrowLeft, Home, RefreshCw, ShieldOff, SearchX, ServerCrash } from 'lucide-vue-next'

const props = defineProps({ code: { type: Number, default: 404 } })

const META = {
    403: { icon: ShieldOff, title: "You don't have access", message: 'Your account does not have permission to view this page. Ask an administrator if you need access.', badge: 'bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400', text: 'text-amber-600 dark:text-amber-400' },
    404: { icon: SearchX, title: 'Page not found', message: 'The page you are looking for does not exist or has been moved.', badge: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400', text: 'text-indigo-600 dark:text-indigo-400' },
    500: { icon: ServerCrash, title: 'Something went wrong', message: "We couldn't complete your request. Please try again in a moment.", badge: 'bg-red-100 text-red-600 dark:bg-red-500/10 dark:text-red-400', text: 'text-red-600 dark:text-red-400' },
}
const meta = computed(() => META[props.code] || META[404])
const reload = () => window.location.reload()
</script>
