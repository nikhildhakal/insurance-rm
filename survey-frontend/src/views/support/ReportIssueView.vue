<template>
    <AppLayout>
        <AppCard title="Report Issue / Help" subtitle="Send bugs, questions, or feature requests to VolcusSoft support." :buttons="true">
            <template #buttons>
                <button type="button" class="cursor-pointer rounded-xl border border-gray-300 bg-transparent px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800" @click="infoOpen = true">
                    How it works
                </button>
                <button class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white" @click="open = true">
                    New Support Ticket
                </button>
            </template>
            <div class="grid gap-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900/60">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Your ticket history</p>
                            <p class="text-xs text-gray-500">Latest submissions from this account.</p>
                        </div>
                        <button type="button" class="cursor-pointer rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium dark:border-gray-700" @click="loadHistory">
                            Refresh
                        </button>
                    </div>
                    <div v-if="historyLoading" class="mt-4 text-sm text-gray-500">Loading tickets...</div>
                    <div v-else-if="tickets.length" class="mt-4 space-y-3">
                        <button v-for="ticket in tickets" :key="ticket.id" type="button" class="w-full cursor-pointer rounded-xl border border-gray-200 bg-gray-50 p-3 text-left transition hover:border-indigo-300 hover:bg-indigo-50/40 dark:border-gray-800 dark:bg-gray-900 dark:hover:border-indigo-700 dark:hover:bg-indigo-950/20" @click="selectedTicket = ticket">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        {{ ticket.subject }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ ticket.ticket_number || `Ticket #${ticket.id}` }} · {{ ticket.issue_type }}
                                    </p>
                                </div>
                                <span :class="statusClass(ticket.status)" class="rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ ticket.status }}
                                </span>
                            </div>
                            <p class="mt-2 max-h-12 overflow-hidden text-sm text-gray-600 dark:text-gray-300">
                                {{ ticket.description }}
                            </p>
                            <p class="mt-2 text-[11px] text-gray-400">
                                Submitted {{ formatDate(ticket.created_at) }}
                                <span v-if="ticket.resolved_at"> · Resolved {{ formatDate(ticket.resolved_at) }}</span>
                            </p>
                        </button>
                    </div>
                    <div v-else class="mt-4 rounded-xl border border-dashed border-gray-300 px-4 py-6 text-sm text-gray-500 dark:border-gray-700">
                        No support tickets yet.
                    </div>
                </div>
            </div>
        </AppCard>
        <SupportModal v-model="open" @submitted="loadHistory" />

        <Teleport to="body">
            <div v-if="infoOpen" class="fixed inset-0 z-[100] flex items-center justify-center bg-white/20 p-4 backdrop-blur-sm dark:bg-gray-950/20">
                <section class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">How support tickets work</h2>
                            <p class="mt-1 text-sm text-gray-500">Send the issue once, then track the fix from your ticket history.</p>
                        </div>
                        <button type="button" class="cursor-pointer rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="infoOpen = false">x</button>
                    </div>
                    <div class="mt-5 space-y-3 text-sm text-gray-600 dark:text-gray-300">
                        <p>Select whether it is a bug, feature request, question, or other issue.</p>
                        <p>Write what happened, add a screenshot if needed, and send the ticket to support.</p>
                        <p>Your ticket will show as pending while the team is working on it. Once it is fixed, you will see it as resolved and get a notification thanking you for the feedback.</p>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="button" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white" @click="infoOpen = false">Close</button>
                    </div>
                </section>
            </div>
        </Teleport>

        <Teleport to="body">
            <div v-if="selectedTicket" class="fixed inset-0 z-[100] flex items-center justify-center bg-white/20 p-4 backdrop-blur-sm dark:bg-gray-950/20">
                <section class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-semibold text-gray-900 dark:text-gray-100">{{ selectedTicket.subject }}</h2>
                            <p class="mt-1 text-sm text-gray-500">{{ selectedTicket.ticket_number || `Ticket #${selectedTicket.id}` }}</p>
                        </div>
                        <button type="button" class="cursor-pointer rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="selectedTicket = null">x</button>
                    </div>
                    <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Status</dt>
                            <dd class="mt-1">
                                <span :class="statusClass(selectedTicket.status)" class="rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ selectedTicket.status }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Issue type</dt>
                            <dd class="mt-1 text-gray-700 dark:text-gray-200">{{ selectedTicket.issue_type }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Submitted</dt>
                            <dd class="mt-1 text-gray-700 dark:text-gray-200">{{ formatDate(selectedTicket.created_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-gray-400">Resolved</dt>
                            <dd class="mt-1 text-gray-700 dark:text-gray-200">{{ selectedTicket.resolved_at ? formatDate(selectedTicket.resolved_at) : 'Not resolved yet' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-5">
                        <p class="text-xs font-semibold uppercase text-gray-400">Description</p>
                        <p class="mt-2 whitespace-pre-wrap rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">{{ selectedTicket.description }}</p>
                    </div>
                    <div v-if="selectedTicket.screenshot_url" class="mt-5">
                        <p class="text-xs font-semibold uppercase text-gray-400">Screenshot</p>
                        <button type="button" class="mt-2 block w-full cursor-pointer overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-950" @click="previewScreenshotUrl = selectedTicket.screenshot_url">
                            <img :src="selectedTicket.screenshot_url" alt="Ticket screenshot" class="max-h-96 w-full object-contain" />
                        </button>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="button" class="cursor-pointer rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white" @click="selectedTicket = null">Close</button>
                    </div>
                </section>
            </div>
        </Teleport>

        <Teleport to="body">
            <div v-if="previewScreenshotUrl" class="fixed inset-0 z-[110] flex items-center justify-center bg-white/20 p-4 backdrop-blur-sm dark:bg-gray-950/20">
                <section class="w-full max-w-5xl rounded-2xl border border-gray-200 bg-white p-4 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Screenshot preview</h2>
                        <button type="button" class="cursor-pointer rounded-lg px-2 py-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="previewScreenshotUrl = ''">x</button>
                    </div>
                    <div class="max-h-[75vh] overflow-auto rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-950">
                        <img :src="previewScreenshotUrl" alt="Ticket screenshot preview" class="mx-auto max-h-[75vh] max-w-full object-contain" />
                    </div>
                </section>
            </div>
        </Teleport>
    </AppLayout>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { supportService } from '@/services/supportService'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import SupportModal from '@/components/support/SupportModal.vue'

const open = ref(false)
const infoOpen = ref(false)
const selectedTicket = ref(null)
const previewScreenshotUrl = ref('')
const tickets = ref([])
const historyLoading = ref(false)
let refreshTimer = null

const loadHistory = async ({ silent = false } = {}) => {
    if (!silent) historyLoading.value = true
    try {
        const { data } = await supportService.listMine()
        const nextTickets = data.tickets || data.data || []
        tickets.value = nextTickets
        if (selectedTicket.value) {
            selectedTicket.value = nextTickets.find(ticket => ticket.id === selectedTicket.value.id) || selectedTicket.value
        }
    } catch {
        if (!silent) tickets.value = []
    } finally {
        if (!silent) historyLoading.value = false
    }
}

const handleVisibilityChange = () => {
    if (!document.hidden) loadHistory({ silent: true })
}

const formatDate = (value) => value ? new Date(value).toLocaleString() : ''

const statusClass = (status) => {
    switch (String(status || '').toLowerCase()) {
        case 'resolved':
        case 'closed':
            return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
        case 'pending':
            return 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300'
        case 'failed':
            return 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300'
        default:
            return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
    }
}

onMounted(() => {
    loadHistory()
    refreshTimer = window.setInterval(() => loadHistory({ silent: true }), 15000)
    document.addEventListener('visibilitychange', handleVisibilityChange)
})

onUnmounted(() => {
    if (refreshTimer) window.clearInterval(refreshTimer)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>
