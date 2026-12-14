<template>
    <div class="min-h-screen bg-white">
        <!-- Header -->
        <div class="bg-slate-900 text-white py-6 px-4 sm:px-6 lg:px-8">
            <div class="max-w-4xl mx-auto">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold">Volcussoft</h1>
                </div>
                <p class="text-slate-300 text-sm">Subscription Management</p>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <!-- Expired State -->
            <div v-if="subscriptionStatus === 'expired'" class="space-y-8">
                <div class="bg-red-50 border-l-4 border-red-600 p-6 sm:p-8 rounded">
                    <div class="flex gap-4">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h2 class="text-xl sm:text-2xl font-semibold text-red-900 mb-2">Subscription Expired</h2>
                            <p class="text-red-800 mb-4">Your subscription expired on <span class="font-semibold">{{ formatDate(expiresAt) }}</span>. To continue using our services, please renew your subscription.</p>
                        </div>
                    </div>
                </div>

                <!-- Expired Actions -->
                <div class="grid sm:grid-cols-2 gap-6">
                    <div class="bg-slate-50 p-6 sm:p-8 rounded-lg border border-slate-200">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">Renew Subscription</h3>
                        <p class="text-slate-600 text-sm mb-6">Renew your subscription to regain access to all features and services.</p>
                       
                    </div>

                    <div class="bg-slate-50 p-6 sm:p-8 rounded-lg border border-slate-200">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">Contact Support</h3>
                        <p class="text-slate-600 text-sm mb-4">Have questions? Get in touch with our support team.</p>
                        <div class="space-y-3">
                            <a href="tel:+977982377373" class="flex items-center gap-2 text-blue-600 hover:text-blue-700 font-medium">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773c.418 1.265 1.215 2.807 2.352 3.944 1.137 1.137 2.678 1.934 3.943 2.352l.773-1.548a1 1 0 011.06-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
                                </svg>
                                +977 9851064219
                            </a>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 border-l-4 border-blue-600 p-6 sm:p-8 rounded">
                    <h3 class="font-semibold text-blue-900 mb-2">Important Notice</h3>
                    <p class="text-blue-800 text-sm">Access to your account and services is currently restricted. Please renew your subscription to restore full functionality.</p>
                </div>
            </div>

            <!-- Warning State (7 days or less) -->
            <div v-else-if="subscriptionStatus === 'warning'" class="space-y-8">
                <div class="flex justify-end">
                  <button @click="closeWarning" class="fixed top-4 right-4 z-50 bg-red-500 rounded-full p-2 shadow-lg hover:bg-red-600">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
                </div>
                <div class="bg-amber-50 border-l-4 border-amber-600 p-6 sm:p-8 rounded">
                    <div class="flex gap-4">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v2m0 0v2m0-6v-2m0 0V7m0 6h4m-4 0h-4"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h2 class="text-xl sm:text-2xl font-semibold text-amber-900 mb-2">Subscription Renewal Required</h2>
                            <p class="text-amber-800">Your subscription will expire in <span class="font-bold text-lg">{{ remainingDays }} {{ remainingDays === 1 ? 'day' : 'days' }}</span>. Please renew your subscription to maintain uninterrupted service.</p>
                        </div>
                    </div>
                </div>

                <!-- Warning Actions -->
                <div class="grid sm:grid-cols-2 gap-6">
                    <div class="bg-blue-600 text-white p-6 sm:p-8 rounded-lg shadow-lg">
                        <h3 class="text-lg font-semibold mb-4">Renew Now</h3>
                        <p class="text-blue-100 text-sm mb-6">Secure your subscription and continue your service without any interruption.</p>
                       
                    </div>

                    <div class="bg-slate-50 p-6 sm:p-8 rounded-lg border border-slate-200">
                        <h3 class="text-lg font-semibold text-slate-900 mb-4">Subscription Details</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Expires On:</span>
                                <span class="font-semibold text-slate-900">{{ formatDate(expiresAt) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-600">Days Remaining:</span>
                                <span class="font-semibold text-amber-600">{{ remainingDays }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 border-l-4 border-slate-300 p-6 sm:p-8 rounded">
                    <h3 class="font-semibold text-slate-900 mb-2">Need Help?</h3>
                    <p class="text-slate-600 text-sm mb-4">Contact our support team if you have any questions about your subscription.</p>
                    <a href="tel:+977982377373" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-700 font-medium">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773c.418 1.265 1.215 2.807 2.352 3.944 1.137 1.137 2.678 1.934 3.943 2.352l.773-1.548a1 1 0 011.06-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
                        </svg>
                        +977 9851064219
                    </a>
                </div>
            </div>

            <!-- Loading State -->
            <div v-else class="flex justify-center items-center py-12">
                <div class="text-center">
                    <div class="inline-block">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
                    </div>
                    <p class="text-slate-600 mt-4">Verifying subscription...</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-slate-900 text-slate-400 py-8 px-4 sm:px-6 lg:px-8 mt-12 text-center text-sm">
            <p>&copy; 2026 Volcussoft Pvt Ltd. All rights reserved.</p>
        </div>
    </div>
</template>

<script setup>
import { formatAdDate } from '@/lib/dateFormats'
import { ref, onMounted } from 'vue'
import { useSubscriptionStore } from '@/stores/subscription'

const subscriptionStore = useSubscriptionStore()
const subscriptionStatus = ref(null)
const remainingDays = ref(0)
const expiresAt = ref(null)
const isChecking = ref(false)


const checkSubscription = async () => {
    if (isChecking.value) return
    isChecking.value = true
    
    try {
        const data = await subscriptionStore.checkSubscription({ force: true })

        expiresAt.value = data.expires_at
        if (data.status === 'expired') {
            subscriptionStatus.value = 'expired'
        } else if (data.showWarning) {
            if (sessionStorage.getItem('warningClosed')) {
                if (window.location.pathname !== '/dashboard') {
                    window.location.href = '/dashboard'
                }
                return
            }
            subscriptionStatus.value = 'warning'
            remainingDays.value = data.remainingDays
        } else {
            window.location.href = '/dashboard'
        }
    } catch (error) {
        console.error('Subscription check error:', error)
        subscriptionStatus.value = 'expired'
    } finally {
        isChecking.value = false
    }
}
const closeWarning = () => {
    sessionStorage.setItem('warningClosed', 'true')
    window.location.href = '/dashboard'
}
const formatDate = (dateString) => {
    if (!dateString) return ''
    return formatAdDate(dateString)
}


onMounted(checkSubscription)
</script>