<template>
    <div class="flex h-dvh overflow-hidden bg-gray-100 dark:bg-gray-950 text-gray-800 dark:text-gray-100">
        <div v-if="navLoading" class="fixed top-0 left-0 right-0 z-[60] h-1 bg-indigo-500 dark:bg-cyan-400">
            <div class="h-full w-full animate-pulse bg-white/30" />
        </div>
        <!-- Desktop toast: top-right, offset below header -->
        <Toaster class="!hidden sm:!block" position="top-right" :duration="4000" richColors closeButton :offset="80"
            :theme="theme.dark ? 'dark' : 'light'" :toastOptions="{
                style: { fontFamily: 'inherit', fontSize: '0.875rem' }
            }" />

        <!-- Mobile toast: bottom-center snackbar -->
        <Toaster class="sm:!hidden" position="bottom-center" :duration="4000" richColors closeButton :offset="24"
            :theme="theme.dark ? 'dark' : 'light'" :toastOptions="{
                style: { fontFamily: 'inherit', fontSize: '0.875rem' }
            }" />

        <Sidebar
            v-if="!route.meta.hideSidebar"
            :open="sidebarOpen"
            :collapsed="collapsed"
            :hovered="hovered"
            :open-dropdowns="openDropdowns"
            :active-nav-label="activeNavLabel"
            :active-class="activeClass"
            :logo-url="logoUrl"
            :company-name="companyName"
            :home-target="homeTarget"
            @close="sidebarOpen = false"
            @hover="hovered = $event"
            @toggle-collapse="toggleSidebarCollapsed"
            @toggle-dropdown="toggleDropdown"
            @navigate="(label, path) => { setActiveNav(label, path); sidebarOpen = false }"
            @coming-soon="showComingSoon"
        />

        <!-- Main Content Area -->
        <div class="min-w-0 flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
          
<!-- Header -->
            <header
                class="app-header h-11 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between px-3 md:px-4">

                <div class="flex items-center gap-2">
                    <button @click="sidebarOpen = !sidebarOpen"
                        class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer md:hidden mr-1">
                        <Menu class="w-4 h-4" />
                    </button>
                    <router-link v-if="canViewMarket && !isUnderwritingRoute" to="/market"
                        class="px-2.5 h-7 inline-flex items-center rounded-xl border border-green-600 text-green-700 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 text-xs font-medium transition-colors">
                        <span class="sm:hidden">Market</span>
                        <span class="hidden sm:inline">Market Search</span>
                    </router-link>
                    <div v-if="route.path === '/underwriting/settings'" class="relative ml-1">
                        <input v-model.trim="settingsQuery" type="search" placeholder="Search settings..."
                            class="w-40 sm:w-64 h-7 px-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:border-indigo-500"
                            @keydown.enter.prevent="pickSetting(settingsResults[0])" @keydown.esc="settingsQuery = ''" />
                        <div v-if="settingsQuery && settingsResults.length"
                            class="absolute left-0 top-9 z-50 w-72 max-h-80 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl py-1">
                            <button v-for="(r, i) in settingsResults" :key="i" type="button" @click="pickSetting(r)"
                                class="w-full text-left px-3 py-1.5 text-xs hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer">
                                <span class="font-medium">{{ r.keyword || r.tabLabel }}</span>
                                <span v-if="r.keyword" class="text-gray-400"> · {{ r.tabLabel }}</span>
                            </button>
                        </div>
                        <div v-else-if="settingsQuery"
                            class="absolute left-0 top-9 z-50 w-72 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl px-3 py-2 text-xs text-gray-500">
                            No matching setting</div>
                    </div>
                </div>
                <!-- test comment 2  test 3  test 4-->

                <!-- Right side icons -->
                <div class="flex items-center gap-1.5 no-print min-w-0">
                    <form class="relative min-w-0 w-28 sm:w-44 md:w-64 focus-within:w-40 sm:focus-within:w-56 transition-all"
                        @submit.prevent="submitPolicySearch">
                        <input v-model.trim="policySearch" type="search" placeholder="Policy / Document no."
                            class="w-full h-7 px-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:border-indigo-500" />
                    </form>
                    <router-link to="/support/report-issue"
                        class="px-2.5 h-7 inline-flex items-center rounded-xl border border-green-600 text-green-700 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 text-xs font-medium transition-colors">
                        <span class="sm:hidden">Help</span>
                        <span class="hidden sm:inline">Help / Report Issue</span>
                    </router-link>

                    <!-- Theme Toggle -->
                    <button @click="theme.toggle()"
                        class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <Sun v-if="theme.dark" class="w-4 h-4" />
                        <Moon v-else class="w-4 h-4" />
                    </button>

                    <!-- Notifications -->
                    <div class="relative">
                        <button @click.stop="toggleNotifications"
                            class="w-7 h-7 flex items-center justify-center rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 relative cursor-pointer">
                            <Bell class="w-4 h-4" />
                            <span v-if="unreadCount"
                                class="absolute top-0 right-0 min-w-3.5 h-3.5 px-1 rounded-full bg-red-500 text-white text-[9px] leading-[14px] text-center">
                                {{ unreadCount }}
                            </span>
                        </button>

                        <div v-if="notificationOpen"
                            class="notification-dropdown fixed top-11 left-2 right-2 sm:absolute sm:top-auto sm:left-auto sm:right-0 sm:mt-2 w-auto sm:w-96 max-h-[calc(100dvh-4rem)] bg-white dark:bg-gray-900 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 z-50 overflow-hidden">
                            <div
                                class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between gap-3">
                                <p class="font-semibold min-w-0 truncate">Notifications</p>
                                <button v-if="notifications.length" @click="markAllNotificationsRead"
                                    class="text-xs text-indigo-600 hover:underline cursor-pointer">
                                    Mark all as read
                                </button>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <button v-for="notification in notifications" :key="notification.id"
                                    @click="openNotification(notification)"
                                    class="w-full text-left px-4 py-3 border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-1 w-2.5 h-2.5 rounded-full bg-indigo-500"
                                            :class="{ 'opacity-30': notification.read_at }" />
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium">
                                                {{ notification.data?.title || 'Notification' }}
                                            </p>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ notification.data?.message || '' }}
                                            </p>
                                            <p class="text-[11px] text-gray-400 mt-1">
                                                {{ formatNotificationTime(notification.created_at) }}
                                            </p>
                                        </div>
                                    </div>
                                </button>
                                <div v-if="!notifications.length" class="px-4 py-8 text-center text-sm text-gray-500">
                                    No notifications
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Dropdown -->
                    <div class="relative">
                        <button @click.stop="profileOpen = !profileOpen"
                            class="flex items-center gap-1.5 px-1.5 py-0.5 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                            <img :src="profileImage" class="w-6 h-6 rounded-full object-cover" />
                            <div class="hidden sm:block text-left leading-tight">
                                <p class="text-xs font-semibold">{{ userName }}</p>
                                <p class="text-[10px] text-gray-500">{{ userRole }}</p>
                            </div>
                            <ChevronDown class="w-3.5 h-3.5 text-gray-400" />
                        </button>

                        <div v-if="profileOpen"
                            class="profile-dropdown absolute right-0 mt-2 w-80 bg-white dark:bg-gray-900 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 z-[80]">
                            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex gap-3">
                                <img :src="profileImage" class="w-12 h-12 rounded-full" />
                                <div>
                                    <p class="font-semibold">{{ userName }}</p>
                                    <p class="text-sm text-gray-500">{{ userEmail }}</p>
                                </div>
                            </div>
                            <div class="py-2">
                                <router-link v-if="isAdminLike" to="/site-settings"
                                    class="flex items-center gap-3 px-5 py-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                    <Star class="w-4 h-4" /> Site Settings
                                </router-link>
                                <router-link to="/edit"
                                    class="flex items-center gap-3 px-5 py-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                    <User class="w-4 h-4" /> Edit profile
                                </router-link>
                                <router-link v-if="isSurveyor" to="/surveyor-profile"
                                    class="flex items-center gap-3 px-5 py-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                    <FileText class="w-4 h-4" /> License / Company Profile
                                </router-link>

                                <router-link v-if="isAdminLike" to="/manage"
                                    class="flex items-center gap-3 px-5 py-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                    <Settings class="w-4 h-4" /> Manage User
                                </router-link>
                            </div>
                            <div class="border-t border-gray-200 dark:border-gray-800">
                                <button @click="handleLogout"
                                    class="w-full flex items-center gap-3 px-5 py-3 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 cursor-pointer">
                                    <LogOut class="w-4 h-4" /> Log out
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <!-- Page Content -->
            <main :class="[
                'min-w-0 flex-1 min-h-0 overflow-x-hidden overflow-y-auto app-main-scroll pb-24 md:pb-2',
                route.meta.flushMain ? '' : 'p-2 md:p-2',
            ]">
                <AppCard v-if="comingSoonItem" class="max-w-2xl mx-auto mt-6" title="Coming Soon"
                    :subtitle="`${comingSoonItem.label} is not available yet.`">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        This section is being prepared.
                    </p>
                </AppCard>
                <slot v-else />
            </main>

            <!-- Debug log floating toggle + panel (useful on-device) -->
            <div v-if="showLogs"
                class="hidden md:block fixed left-4 bottom-20 z-60 w-[92vw] max-w-[720px] h-64 bg-black/90 text-white rounded-lg p-2 overflow-auto text-xs">
                <div class="flex justify-between items-center mb-2">
                    <strong>Debug Logs</strong>
                    <button @click="showLogs = false" class="text-sm px-2 py-1 bg-white/10 rounded">Close</button>
                </div>
                <div v-for="(l, i) in logs" :key="i" class="mb-1">{{ l }}</div>
            </div>

            <nav
                class="md:hidden fixed bottom-0 left-0 right-0 z-40 border-t border-gray-200/80 dark:border-gray-800 bg-white/95 dark:bg-gray-950/95 backdrop-blur">
                <div
                    :class="['grid gap-1 px-2 py-2 text-[11px] font-medium', isSurveyor ? 'grid-cols-4' : 'grid-cols-5']">
                    <router-link v-for="item in mobileNavItems" :key="item.label" :to="item.path"
                        @click="handleMobileNavClick(item, $event)"
                        class="flex flex-col items-center justify-center gap-1 rounded-xl py-2"
                        :class="route.path.startsWith(item.match) ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'text-gray-500 dark:text-gray-400'">
                        <component :is="item.icon" class="w-5 h-5" />
                        <span class="leading-none text-center">{{ item.label }}</span>
                    </router-link>
                </div>
            </nav>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useUiStore } from '../stores/ui'
import { useThemeStore } from '../stores/theme'
import { useSiteSettingsStore } from '../stores/siteSettings'
import { Toaster, toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import Sidebar from '@/components/layout/Sidebar.vue'
import { groupNav, flattenLeaves } from '@/config/navGrouping'
import { voucherMenu } from '@/config/voucherMenu'
import api from '@/lib/axios'
import { listenForNotifications } from '@/lib/realtime'
import { requestPhotoLocation } from '@/lib/photoQueue'

import { FlaskConical,
    Sun, Moon, Bell, Menu, ChevronDown, User, Settings, LogOut, Star,
    CheckCircle, ClipboardList, FileText,
    Upload, BarChart3, Pin, DollarSign,
    Camera, Users, Database,
    Car,
    ThumbsUp, ClipboardCheck,
    Inbox, FileCheck, HeartPulse,
    BadgeCheck,
    ShieldAlert,
    Landmark,
    AlertTriangle,
    Receipt,
    FileSpreadsheet,
    TriangleAlert,
    FileArchive, FileBadge, FilesIcon,
    LayoutDashboard, PlusSquare,
    SquareArrowOutUpRight, SquareActivity,
    ArchiveX, FileBoxIcon, FilePen, LucideTrash,
    TrendingUp, LineChart, BarChart2, Activity, History, Cog, Wrench, WalletMinimal, Layers, BookOpen, Tag, PlusCircle, Edit3, Briefcase, CalendarDays, Clock, CalendarCheck, CalendarRange, ClockAlert,
    GraduationCap, Presentation

} from 'lucide-vue-next'

const props = defineProps({
    sidebarCollapsed: {
        type: Boolean,
        default: false
    }
})

const theme = useThemeStore()
const ui = useUiStore()
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const router = useRouter()
import { settingsQuery, settingsResults, settingsPick } from '@/composables/useSettingsSearch'
const pickSetting = r => { if (r) { settingsPick.value = { ...r, t: Date.now() }; settingsQuery.value = '' } }
const policySearch = ref('')
watch(policySearch, v => { if (!v && route.path === '/underwriting/policy' && route.query.search) router.push({ path: route.path, query: { _t: Date.now() } }) })
function submitPolicySearch() {
    if (!policySearch.value) return
    router.push({ path: '/underwriting/policy', query: { search: policySearch.value, _t: Date.now() } })
}
const route = useRoute()

const activeClass = 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 font-medium'
const activeNavLabel = ref(null)
const openDropdownsKey = 'app-layout-open-dropdowns'
const activeNavKey = 'app-layout-active-nav'
const isUnderwritingRoute = computed(() => route.path.startsWith('/underwriting'))
// State
const collapsed = ref(props.sidebarCollapsed)
const sidebarOpen = ref(false)
const hovered = ref(false)
const profileOpen = ref(false)
const loadOpenDropdowns = () => {
    try {
        return new Set(JSON.parse(localStorage.getItem(openDropdownsKey) || '[]'))
    } catch {
        return new Set()
    }
}

const saveOpenDropdowns = () => {
    localStorage.setItem(openDropdownsKey, JSON.stringify([...openDropdowns.value]))
}

const loadActiveNav = () => {
    try {
        return JSON.parse(localStorage.getItem(activeNavKey) || '{}')
    } catch {
        return {}
    }
}

const saveActiveNav = () => {
    localStorage.setItem(activeNavKey, JSON.stringify(activeNavMap))
}
const openDropdowns = ref(loadOpenDropdowns())
const activeNavMap = loadActiveNav()
const previousSidebarCollapsed = ref(null)
const comingSoonItem = ref(null)
const notificationOpen = ref(false)
const notifications = ref([])
const unreadCount = ref(0)
const seenNotificationIds = ref(new Set())
let notificationLoading = false
let lastNotificationLoadAt = 0
let notificationsLoaded = false
const NOTIFICATION_MIN_GAP_MS = 5000

// App config
const companyName = computed(() => auth.user?.company_name || siteSettings.companyName)
const logoUrl = computed(() => siteSettings.siteLogo || auth.user?.logo)
const faviconUrl = computed(() => siteSettings.siteFavicon || import.meta.env.VITE_APP_FAVICON || '/favicon.ico')

import { defaultAvatar as fallbackAvatar } from '@/utils/defaultAvatar'
const profileImage = computed(() => auth.user?.profile_photo_url || fallbackAvatar)
const userName = computed(() => auth.user?.name || 'Guest')
const userEmail = computed(() => auth.user?.email || '')
const userRole = computed(() => {
    const r = auth.user?.role || 'User'
    return r.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
})
const isSurveyor = computed(() => hasRole(auth.user, 'surveyor'))
const isAccountant = computed(() => hasRole(auth.user, 'accountant'))
const isAdminLike = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const isDocumentManagementRoute = computed(() => route.path.startsWith('/docs'))
const homeTarget = computed(() => '/dashboard')
const navLoading = computed(() => ui.navLoading)

const hasAnyDmsDocumentPermission = computed(() => {
    return hasPermission('view document') || 
           hasPermission('view document category') || 
           hasPermission('view_all document') || 
           hasPermission('create document workflow') || 
           hasPermission('view document workflow') || 
           hasPermission('view_all document workflow') || 
           hasPermission('create file request') || 
           hasPermission('view_all file request') || 
           hasPermission('view file request') || 
           hasPermission('audit_trial document') || 
           hasPermission('view_archived document') || 
           hasPermission('view_deleted document') ||
           isSuperAdmin.value;
});

const updateFavicon = (href) => {
    if (typeof document === 'undefined') return

    const resolvedHref = href || '/favicon.ico'
    let link = document.head.querySelector("link[rel~='icon']")

    if (!link) {
        link = document.createElement('link')
        link.rel = 'icon'
        document.head.appendChild(link)
    }

    link.type = 'image/x-icon'
    link.href = resolvedHref
}

watch(faviconUrl, (href) => {
    updateFavicon(href)
}, { immediate: true })

const handleMobileNavClick = async (item, event) => {
    if (item.path !== '/mobile/camera') return
    event?.preventDefault?.()
    await requestPhotoLocation()
    await router.push(item.path)
}

const mobileNavItems = computed(() => isSurveyor.value
    ? [
        { label: 'Current Reports', path: '/general-claims?type=general_claims', match: '/general-claims', icon: Inbox },
        { label: 'Submitted Reports', path: '/submitted-reports', match: '/submitted-reports', icon: FileText },
        { label: 'Upload Documents', path: '/upload-documents', match: '/upload-documents', icon: Upload },
        { label: 'Upload Photos', path: '/mobile/camera', match: '/mobile/camera', icon: Camera },
    ]
    : [
        { label: 'Dashboard', path: '/dashboard', match: '/dashboard', icon: BarChart3 },
        { label: 'Intimation', path: '/general-claims', match: '/general-claims', icon: ClipboardList },
        { label: 'Surveyor', path: '/surveyor-list', match: '/surveyor-list', icon: Users },
        { label: 'Documents', path: '/upload-documents', match: '/upload-documents', icon: Upload },
        { label: 'Photos', path: '/mobile/camera', match: '/mobile/camera', icon: Camera },
    ])

const hasPermission = (perm) => {
    // if (hasRole(auth.user, 'super_admin')) return true
    if (hasRole(auth.user, ['super_admin', 'admin'])) return true
    const result = auth.user?.permissions?.includes(perm) ?? false
    return result
}
// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const canViewMarket = computed(() => auth.user?.permissions?.includes('view market search') || isSuperAdmin.value)
// Navigation items
const navItems = computed(() => groupNav(buildNavItems()))
const buildNavItems = () => {
    const documentManagementChildren = []

    if (hasPermission('view document') || hasPermission('view document category')) {
        documentManagementChildren.push({ label: 'Dashboard', icon: LayoutDashboard, path: '/docs' })
    }

    if (hasPermission('view document category')) {
        documentManagementChildren.push({ label: 'Document Categories', icon: FileBadge, path: '/docs/categories' })
    }

    if (hasPermission('view document')) {
        documentManagementChildren.push({ label: 'Memos', icon: Inbox, path: '/docs/memos' })
    }

    if (hasPermission('view_all document')) {
        documentManagementChildren.push({ label: 'All Documents', icon: FilesIcon, path: '/docs/documents' })
    }

    if (!isSuperAdmin.value && hasAnyDmsDocumentPermission.value) {
        documentManagementChildren.push({ label: 'My Documents', icon: FilesIcon, path: '/docs/my-documents' })
    }

    if (hasPermission('create document workflow')) {
        documentManagementChildren.push({ label: 'Create Workflow', icon: PlusSquare, path: '/docs/workflow-setup' })
    }

    if (hasPermission('view document workflow') || hasPermission('view_all document workflow')) {
        documentManagementChildren.push({ label: 'Workflows', icon: SquareArrowOutUpRight, path: '/docs/workflows' })
    }

    if (hasPermission('view document workflow')) {
        documentManagementChildren.push({ label: 'My Workflows', icon: SquareActivity, path: '/docs/my-workflows' })
    }

    if (hasPermission('create file request')) {
        documentManagementChildren.push({ label: 'Create File Request', icon: FilePen, path: '/docs/file-requests/create' })
    }

    if (hasPermission('view_all file request')) {
        documentManagementChildren.push({ label: 'File Requests', icon: FileBoxIcon, path: '/docs/file-requests' })
    }

    if (!isSuperAdmin.value && hasPermission('view file request')) {
        documentManagementChildren.push({ label: 'My File Requests', icon: FileBoxIcon, path: '/docs/my-file-requests' })
    }

    if (hasPermission('audit_trial document')) {
        documentManagementChildren.push({ label: 'Audit Trail', icon: TriangleAlert, path: '/docs/audit-trails' })
    }

    if (hasPermission('view_archived document')) {
        documentManagementChildren.push({ label: 'Archived Documents', icon: ArchiveX, path: '/docs/archived-documents' })
    }

    if (hasPermission('view_deleted document')) {
        documentManagementChildren.push({ label: 'Removed Documents', icon: LucideTrash, path: '/docs/deleted-documents' })
    }

    const documentManagementItems = documentManagementChildren.length
        ? [{ label: 'Document Mgmt', icon: FileArchive, children: documentManagementChildren }]
        : []

    if (isSurveyor.value) {
        const surveyorItems = [
            { label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' },
            { label: 'No Claims', icon: ThumbsUp, path: '/no-claims?type=no_claims' },
            { label: 'Knock for Knock', icon: BadgeCheck, path: '/knock-for-knock?type=knock_for_knock' },
            { label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' },
            { label: 'Customer Follow Up', icon: Car, path: '/client-follow-up' },

        ]

        return surveyorItems
    }

    const items = []

    // Intimation group
    const intimationChildren = []
    if (hasPermission('view claim'))
        intimationChildren.push({ label: 'Claim Registration', icon: CheckCircle, path: '/claims' })
    if (hasPermission('assign surveyor'))
        intimationChildren.push({ label: 'Surveyor Deputation', icon: ClipboardCheck, path: '/surveyor-deputation' })
    if (hasPermission('view surveyor'))
        intimationChildren.push({ label: 'Listed Surveyor', icon: ClipboardList, path: '/surveyor-list' })
    if (intimationChildren.length)
        items.push({ label: 'Intimation', icon: Bell, children: intimationChildren })

    // Check Reports group
    const reportChildren = []
    if (hasPermission('current claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Received Reports', icon: Inbox, path: '/current-reports' })
    if (hasPermission('proceed claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Processed Reports', icon: FileCheck, path: '/current-reports?mode=forwarded' })
    if (hasPermission('proceed claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Medical Data', icon: HeartPulse, path: '/medical-data' })
    if (hasPermission('approve report') || hasPermission('view claim note'))
        reportChildren.push({ label: 'Approved Report', icon: BadgeCheck, path: '/claim-note?source=approved-report' })
    if (hasPermission('view-settled claim'))
        reportChildren.push({ label: 'Settled Reports', icon: BadgeCheck, path: '/settled-claims' })
    if (reportChildren.length)
        items.push({ label: 'Check Reports', icon: FileText, children: reportChildren })

    // Finance group
    const financeChildren = []
    if (hasPermission('view discharge voucher'))
        financeChildren.push({ label: 'Discharge Voucher', icon: Receipt, path: '/dv-voucher' })
    if (hasPermission('view claim note'))
        financeChildren.push({ label: 'Claim Note', icon: FileText, path: '/claim-note' })
    if (financeChildren.length)
        items.push({ label: 'Finance', icon: DollarSign, children: financeChildren })

   

   

    // Claims group
    const claimsChildren = []
    if (hasPermission('view-settled claim'))
        claimsChildren.push({ label: 'Settled Claims', icon: CheckCircle, path: '/settled-claims' })
    if (hasPermission('view-status claim'))
        claimsChildren.push({ label: 'Claim Status', icon: Pin, path: '/claim-status' })
    if (claimsChildren.length)
        items.push({ label: 'Claims', icon: CheckCircle, children: claimsChildren })

    // Fraud Detection (Single Entry with Submenu) - All items show Coming Soon
    if (hasPermission('view fraud detection') || isAdminLike.value) {
        items.push({
            label: 'Fraud Detection',
            icon: ShieldAlert,
            children: [
                {
                    label: 'Policy-Level Red Flags',
                    icon: AlertTriangle,
                    path: '/policy-level-flags'

                },
                {
                    label: 'Accident-Level Fraud Detection',
                    icon: AlertTriangle,
                    path: '/accident-level-flags'
                },
                {
                    label: 'Document Fraud Detection',
                    icon: AlertTriangle,
                    path: '/document-level-flags'
                },
                {
                    label: 'Repair Garage Fraud Detection',
                    icon: AlertTriangle,
                    path: '/repair-garage-flags'
                },
                {
                    label: 'Miscellaneous Analytics',
                    icon: AlertTriangle,
                    path: '/miscellaneous-analytics-flags'
                }
            ]
        })
    }

    if (isAdminLike.value || hasRole(auth.user, 'branch_office')) {
        items.push({ label: 'NIA Report', icon: FileSpreadsheet, path: '/dynamic-summary-report' })
    }
     // Surveyor Section group (permission-driven)
    // NOTE: Do not gate this by `view claim`, otherwise "checker" roles will see Surveyor Section unintentionally.
    const surveyorSectionChildren = []
    if (hasPermission('view general claims'))
        surveyorSectionChildren.push({ label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' })
    if (hasPermission('view no claims'))
        surveyorSectionChildren.push({ label: 'No Claims', icon: ThumbsUp, path: '/general-claims?type=no_claims' })

    if (hasPermission('view knock for knock'))
        surveyorSectionChildren.push({ label: 'Knock for Knock', icon: BadgeCheck, path: '/general-claims?type=knock_for_knock' })
    if (hasPermission('view auto plus'))
        surveyorSectionChildren.push({ label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' })
    if (surveyorSectionChildren.length)
        items.push({ label: 'Surveyor Section', icon: Car, children: surveyorSectionChildren })
    if (hasPermission('view client follow up'))
        surveyorSectionChildren.push({ label: 'Customer Follow Up', icon: BadgeCheck, path: '/client-follow-up' })

    // HRM group
    const hrmChildren = []
    if (hasPermission('view employees'))
        hrmChildren.push({ label: 'HR Dashboard', icon: LayoutDashboard, path: '/hr/dashboard' })
    if (hasPermission('view employees'))
        hrmChildren.push({ label: 'Employees', icon: Users, path: '/hr/employees' })
    if (hasPermission('view leaves'))
        hrmChildren.push({ label: 'Leaves', icon: CalendarDays, path: '/hr/leaves' })
    if (hasPermission('clock attendance'))
        hrmChildren.push({ label: 'My Attendance', icon: Clock, path: '/hr/my-attendance' })
    if (hasPermission('view attendances')) {
        hrmChildren.push({ label: 'Daily Attendance', icon: CalendarCheck, path: '/hr/attendance/daily' })
        hrmChildren.push({ label: 'Monthly Attendance', icon: CalendarRange, path: '/hr/attendance/monthly' })
    }
    if (hasPermission('manage attendances'))
        hrmChildren.push({ label: 'Update Attendance', icon: ClockAlert, path: '/hr/attendance/manage' })
    if (hasPermission('view logbooks') || hasPermission('manage logbooks'))
        hrmChildren.push({ label: 'Vehicle Logbook', icon: Car, path: '/hr/logbook' })
    if (hasPermission('view trainings') || hasPermission('manage trainings'))
        hrmChildren.push({ label: 'Trainings', icon: GraduationCap, path: '/hr/trainings' })
    if (hasPermission('view trainers') || hasPermission('manage trainers'))
        hrmChildren.push({ label: 'Trainers', icon: Presentation, path: '/hr/trainers' })
    if (hasPermission('manage hr settings'))
        hrmChildren.push({ label: 'HR Settings', icon: Settings, path: '/hr/settings' })
    if (hrmChildren.length)
        items.push({ label: 'HRM', icon: Briefcase, children: hrmChildren })

    // User Management
    if (hasPermission('view user'))
        items.push({ label: 'User Management', icon: Users, path: '/manage' })

    // Backup Database
    if (hasPermission('backup database'))
        items.push({ label: 'Backup Data', icon: Database, path:'/backup-data'})

    // Company Settings
    if (hasPermission('manage site settings') || isAdminLike.value)
        items.push({ label: 'Company Settings', icon: Cog, path: '/company-settings' })
    if (hasPermission('manage site settings') || isAdminLike.value)
        items.push({ label: 'Schedule Language', icon: Settings, path: '/company-settings/schedule-language' })
    if (hasPermission('manage lookup types') || hasPermission('view department lookup settings') || isAdminLike.value)
        items.push({ label: 'Set Lookups', icon: Settings, path: '/underwriting/set-lookups' })

    // Underwriting group
    const underwritingChildren = []
    if (hasPermission('view claim') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Customer Management', icon: FileText, path: '/underwriting/kyc' })
        underwritingChildren.push({ label: 'Branch Management', icon: Landmark, path: '/underwriting/branches' })
        underwritingChildren.push({ label: 'Field Officer Management', icon: Users, path: '/underwriting/field-officers' })
        underwritingChildren.push({ label: 'Policy Management', icon: ClipboardList, path: '/underwriting/policy' })
        underwritingChildren.push({ label: 'Policy Expiry Tracking', icon: ClipboardList, path: '/underwriting/policy-expiry' })
        if (hasRole(auth.user, 'super_admin'))
            underwritingChildren.push({ label: 'Policy Approvals', icon: ClipboardList, path: '/underwriting/policy-approvals' })
        underwritingChildren.push({ label: 'Agency Management', icon: Users, path: '/agents' })
        underwritingChildren.push({ label: 'Technician Management', icon: Wrench, path: '/technicians' })
        underwritingChildren.push({ label: 'Product Management', icon: FileSpreadsheet, path: '/products' })
        underwritingChildren.push({ label: 'Underwriting Setup', icon: ClipboardList, path: '/underwriting-settings' })
        underwritingChildren.push({ label: 'Settings', icon: Settings, path: '/underwriting/settings' })

    }
    if (hasPermission('view policy') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Reports', icon: FileSpreadsheet, children: [
            { label: 'IRD VAT Sales Report', icon: FileSpreadsheet, path: '/underwriting/premium-collection/ird-sales-report' },
            { label: 'Sales Book (बिक्री खाता)', icon: FileSpreadsheet, path: '/underwriting/premium-collection/sales-book' },
        ] })
    }
    if (hasPermission('view accounting') || hasPermission('view bank reconciliation') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Agency Commission Payment', icon: WalletMinimal, path: '/underwriting/commission-payment' })
    }
    if (
        hasPermission('manage branch sum insured limits') ||
        hasPermission('manage lookup types') ||
        hasPermission('view department lookup settings')
    ) {
        if (!underwritingChildren.some(item => item.path === '/underwriting/settings')) {
            underwritingChildren.push({ label: 'Settings', icon: Settings, children: [
                { label: 'General Settings', icon: Settings, path: '/underwriting/settings' },
                { label: 'Set Lookups', icon: Settings, path: '/underwriting/set-lookups' },
            ] })
        }
    }
    if (underwritingChildren.length)
        items.push({ label: 'Underwriting', icon: Landmark, children: underwritingChildren })

    if (hasPermission('view policy') || isAdminLike.value) {
        items.push({
            label: 'Premium Collection',
            icon: Receipt,
            children: [
                { label: 'Tax Invoice', icon: Receipt, path: '/underwriting/premium-collection/tax-invoices' },
                { label: 'Premium Collection', icon: FileSpreadsheet, path: '/underwriting/premium-collection/premium-collection' },
                { label: 'Deposit Collection', icon: WalletMinimal, path: '/underwriting/premium-collection/deposit-collection' },
                { label: 'Credit Note', icon: FileSpreadsheet, path: '/underwriting/premium-collection/credit-note' },
            ],
        })
    }

 // Reinsurance group (separate from Underwriting)
    if (hasPermission('view reinsurance') || isAdminLike.value) {
        items.push({
            label: 'Reinsurance',
            icon: ShieldAlert,
            children: [
                { label: 'Dashboard', icon: LayoutDashboard, path: '/underwriting/reinsurance-dashboard' },
                { label: 'Reinsurance & Broker Management', icon: Users, path: '/underwriting/reinsurance' },
                { label: 'Treaty Setup', icon: Cog, path: '/underwriting/reinsurance-settings' },
                { label: 'Share Distribution', icon: SquareArrowOutUpRight, path: '/underwriting/reinsurance-share-distribution' },
                { label: 'Distribution', icon: SquareActivity, path: '/underwriting/reinsurance-distribution' },
                // { label: 'Reinsurance Calculation', icon: ShieldAlert, path: '/underwriting/reinsurance-calculation' },
            ]
        })
    }

    if (documentManagementItems.length) {
        items.push(documentManagementItems[0])
    }
        // PMS group (placeholder routes — shows "Coming Soon" until pages exist)
    if (hasPermission('view claim') || isAdminLike.value) {
        items.push({
            label: 'PMS',
            icon: TrendingUp,
            children: [
                { label: 'Stocks of the Day', icon: BarChart2, path: '/pms/stocks-of-the-day' },
                { label: 'VPOC Analysis', icon: Activity, path: '/pms/vpoc-buy' },
                { label: 'Admin Trading', icon: LineChart, path: '/pms/admin-trading' },
                { label: 'Backtest Trend', icon: TrendingUp, path: '/pms/backtest-trend' },
                { label: 'Price Volume Short', icon: Activity, path: '/pms/price-volume-short' },
                { label: 'Recurring High/Low History', icon: History, path: '/pms/recurring-high-low-signal-history' },
            ]
        })
    }

    if (hasPermission('view accounting') || hasPermission('view bank reconciliation') || isAdminLike.value) {
        items.push({
            label: 'Accounting',
            icon: WalletMinimal,
            children: [
                { label: 'Dashboard', icon: Layers, path: '/accounting/dashboard' },
                ...(hasPermission('view bank reconciliation') ? [
                    { label: 'Bank accounts', icon: Landmark, path: '/accounting/bank-accounts' },
                    { label: 'Bank reconciliation', icon: BookOpen, path: '/accounting/bank-reconciliation' },
                ] : []),
                { label: 'Ledger Groups', icon: Layers, path: '/accounting/sub-types' },
                { label: 'Chart of Accounts', icon: BookOpen, path: '/accounting/chart-of-accounts' },
                { label: 'Transaction Types', icon: Tag, path: '/accounting/transaction-types' },
                { label: 'Voucher Head Mapping', icon: BookOpen, path: '/accounting/head-mapping' },
                ...(hasPermission('view accounting') || isAdminLike.value ? [voucherMenu()] : []),
                { label: 'Manage Transactions', icon: Edit3, path: '/accounting/transactions' },
                { label: 'Reports', icon: FileSpreadsheet, children: [
                    { label: 'Ledger Report', icon: BookOpen, path: '/accounting/ledger-report' },
                    { label: 'Ledger Group Summary', icon: BookOpen, path: '/accounting/group-summary' },
                    { label: 'Trial Balance', icon: BookOpen, path: '/accounting/trial-balance' },
                ] },
            ]
        })
    }

    if (hasRole(auth.user, 'super_admin')) {
        items.push({ label: 'Documentation', icon: BookOpen, path: '/documentation' })
        if (import.meta.env.DEV) items.push({ label: 'System Testing', icon: FlaskConical, path: '/system-testing' })
    }
    
    return items
}
//making a test


// ─── Active nav tracking by label (unique per item, avoids same-path conflicts) ─


const findLabelByPath = (fullPath) => {
    if (activeNavMap[fullPath]) return activeNavMap[fullPath]
    for (const item of navItems.value) {
        if (item.path === fullPath) return item.label
        for (const child of flattenLeaves(item.children || [])) {
            if (child.path === fullPath) return child.label
        }
    }
    return null
}

const findParentLabelByPath = (fullPath) => navItems.value.find(item =>
    flattenLeaves(item.children || []).some(child => child.path === fullPath)
)?.label

const syncOpenDropdowns = () => {
    const parentLabel = findParentLabelByPath(route.fullPath)
    if (parentLabel) {
        openDropdowns.value = new Set([parentLabel])
        saveOpenDropdowns()
        return
    }
    if (isDocumentManagementRoute.value) {
        const next = new Set()
        if (navItems.value.some(item => item.label === 'Document Management')) {
            next.add('Document Management')
        }
        openDropdowns.value = next
        saveOpenDropdowns()
    }
    // otherwise: leave openDropdowns untouched, no auto-open for any other group
}
watch(() => route.fullPath, () => {
    activeNavLabel.value = findLabelByPath(route.fullPath)
    comingSoonItem.value = null
    notificationOpen.value = false
    syncOpenDropdowns()
})

watch(isDocumentManagementRoute, (isDocs, wasDocs) => {
    if (isDocs) {
        if (previousSidebarCollapsed.value === null) {
            previousSidebarCollapsed.value = collapsed.value
        }
        collapsed.value = false
    } else if (wasDocs && previousSidebarCollapsed.value !== null) {
        collapsed.value = previousSidebarCollapsed.value
        previousSidebarCollapsed.value = null
    }
}, { immediate: true })

// ─── Notifications ────────────────────────────────────────────────────────────
const applyNotificationPayload = data => {
    const next = data.notifications || []
    const prevIds = seenNotificationIds.value
    const loadedBefore = notificationsLoaded
    notificationsLoaded = true
    const nextIds = new Set(next.map(n => n.id))
    if (loadedBefore) {
        const newest = next.find(n => !prevIds.has(n.id))
        if (newest) {
            toast.info(newest.data?.title || 'New notification', {
                description: newest.data?.message || '',
            })
        }
    }
    seenNotificationIds.value = nextIds
    notifications.value = next
    unreadCount.value = data.unread_count || 0
}

const loadNotifications = async ({ force = false } = {}) => {
    const now = Date.now()
    if (notificationLoading) return
    if (!force && document.hidden) return
    if (!force && now - lastNotificationLoadAt < NOTIFICATION_MIN_GAP_MS) return
    notificationLoading = true
    lastNotificationLoadAt = now
    try {
        const { data } = await api.get('/api/notifications')
        applyNotificationPayload(data)
    } catch {
        notifications.value = []
        unreadCount.value = 0
    } finally {
        notificationLoading = false
    }
}

// Refresh the bell badge on load and when the browser tab is shown again.
const refreshNotifications = () => loadNotifications()

// Several notifications can arrive together: reload once, after any running load ends.
let pushTimer = null
const reloadAfterPush = () => {
    clearTimeout(pushTimer)
    pushTimer = setTimeout(() => {
        if (notificationLoading) reloadAfterPush()
        else loadNotifications({ force: true })
    }, 500)
}
let stopListening = () => {}
watch(() => auth.user?.id, userId => {
    stopListening()
    stopListening = listenForNotifications(userId, { onStored: reloadAfterPush, onSubscribed: refreshNotifications })
}, { immediate: true })

const closeAllDropdowns = (e) => {
    const isNotificationClick = e.target.closest('.notification-dropdown') ||
        e.target.closest('button[aria-label="Notifications"]') // fallback
    const isProfileClick = e.target.closest('.profile-dropdown')

    if (!isNotificationClick && !isProfileClick) {
        notificationOpen.value = false
        profileOpen.value = false
    }
}

const toggleDropdown = (label) => {
    openDropdowns.value = openDropdowns.value.has(label) ? new Set() : new Set([label])
    saveOpenDropdowns()
}

const toggleSidebarCollapsed = () => {
    if (isDocumentManagementRoute.value) {
        collapsed.value = false
        hovered.value = false
        return
    }

    collapsed.value = !collapsed.value
    hovered.value = false
}

const setActiveNav = (label, path) => {
    activeNavLabel.value = label
    if (path) activeNavMap[path] = label
    saveActiveNav()
}

const showComingSoon = (item) => {
    comingSoonItem.value = item
    sidebarOpen.value = false
}

const toggleNotifications = async () => {
    notificationOpen.value = !notificationOpen.value
    profileOpen.value = false
    if (notificationOpen.value) await loadNotifications({ force: true })
}

const markNotificationRead = async (notification) => {
    if (notification.read_at) return
    notification.read_at = new Date().toISOString()
    unreadCount.value = Math.max(0, unreadCount.value - 1)
    try {
        await api.post(`/api/notifications/${notification.id}/read`)
    } catch {
        // console.error('Failed to mark notification as read:', error)
        // Revert optimistic update on failure
        notification.read_at = null
        unreadCount.value += 1
    }
}

const openNotification = async (notification) => {
    await markNotificationRead(notification)
    notificationOpen.value = false
    if (notification.data?.route) {
        const roleNames = auth.user?.role_names || []
        const isCheckerApproverVerifier = roleNames.includes('checker') || roleNames.includes('approver') || roleNames.includes('verifier') ||
            hasRole(auth.user, ['checker', 'approver', 'verifier'])
        const isSurveyAssignment = notification.data?.notification_type === 'survey_assignment'
            || notification.data?.type === 'survey_assignment'
        
        // Determine the correct target path based on claim type for survey assignments
        const targetPath = isAccountant.value && (notification.data.route === '/submitted-reports' || notification.data.route === '/current-reports')
            ? '/forwarded-cases'
            : isCheckerApproverVerifier && notification.data.route === '/submitted-reports'
                ? '/current-reports'
                : isSurveyAssignment && notification.data.route === '/current-reports'
                    ? '/general-claims'
                    : notification.data.route
        // Prioritize claim_id over client_id for more specific filtering
        const query = notification.data.policy_id
            ? { policy_id: notification.data.policy_id }
            : notification.data.claim_id
            ? {
                claim_id: notification.data.claim_id,
            }
            : notification.data.client_id
                ? { client_id: notification.data.client_id }
                : {}
        if (isSurveyAssignment && targetPath === '/general-claims') {
            const rawType = notification.data.claim_sub_type || notification.data.sub_type || notification.data.type || ''
            const normalizedType = String(rawType || '').trim().toLowerCase()
            const typeMap = {
                general_claim: 'general_claims',
                general_claims: 'general_claims',
                no_claim: 'no_claims',
                no_claims: 'no_claims',
                knock_for_knock: 'knock_for_knock',
                auto_plus: 'auto_plus',
                survey_assignment: 'general_claims',
            }
            query.type = typeMap[normalizedType] || normalizedType || 'general_claims'
        }
        
        router.push({ path: targetPath, query })
    } else if (notification.data?.url) {
        try {
            const urlObj = new URL(notification.data.url)
            router.push({ path: urlObj.pathname, query: Object.fromEntries(urlObj.searchParams) })
        } catch {
            router.push(notification.data.url)
        }
    } else if (notification.data?.claim_id) {
        router.push({ path: '/claims', query: { claim_id: notification.data.claim_id } })
    }
}
const markAllNotificationsRead = async () => {
    await Promise.all(notifications.value.map(markNotificationRead))
    notificationOpen.value = false
}

const formatNotificationTime = (value) => value ? new Date(value).toLocaleString() : ''

const handleLogout = async () => {
    try {
        sessionStorage.removeItem('warningClosed')
        await auth.logout()
    } finally {
        profileOpen.value = false
        await router.replace('/login')
    }
}


// On-screen log collector for mobile debugging
const logs = ref([])
const showLogs = ref(false)
const maxLogs = 200
const pushLog = (type, args) => {
    try {
        const msg = `[${new Date().toISOString()}] ${type} - ${args.map(a => (typeof a === 'object' ? JSON.stringify(a) : String(a))).join(' ')}`
        logs.value.push(msg)
        if (logs.value.length > maxLogs) logs.value.shift()
    } catch { /* ignore */ }
}

let _origLog = console.log
let _origError = console.error
let _origWarn = console.warn

const _overrideConsole = () => {
    console.error = (...args) => { _origError(...args); pushLog('ERROR', args) }
    console.warn = (...args) => { _origWarn(...args); pushLog('WARN', args) }
}

const _restoreConsole = () => {
    console.log = _origLog
    console.error = _origError
    console.warn = _origWarn
}
const showLabel = ref(!props.sidebarCollapsed)
let labelTimer = null

watch([collapsed, hovered], ([c, h]) => {
    clearTimeout(labelTimer)
    if (!c || h) {
        showLabel.value = true
    } else {
        labelTimer = setTimeout(() => { showLabel.value = false }, 150)
    }
})

// Visual viewport keyboard detection: add/remove class on html to allow CSS adjustments
const handleViewportChange = () => {
    try {
        const vv = window.visualViewport
        const vh = window.innerHeight
        const current = vv ? vv.height : window.innerHeight
        const keyboardOpen = current < vh - 150
        if (keyboardOpen) document.documentElement.classList.add('keyboard-open')
        else document.documentElement.classList.remove('keyboard-open')
    } catch (err) { console.log('viewport check error', err) }
}

onMounted(() => {
    activeNavLabel.value = findLabelByPath(route.fullPath)
    siteSettings.loadPublicSettings()
    syncOpenDropdowns()

    _overrideConsole()

    // Add click outside listener
    document.addEventListener('click', closeAllDropdowns)
    document.addEventListener('visibilitychange', refreshNotifications)
    loadNotifications()

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', handleViewportChange)
    } else {
        window.addEventListener('resize', handleViewportChange)
    }
    setTimeout(handleViewportChange, 300)
})

onBeforeUnmount(() => {
    _restoreConsole()

    // Remove click outside listener
    document.removeEventListener('click', closeAllDropdowns)
    document.removeEventListener('visibilitychange', refreshNotifications)
    clearTimeout(pushTimer)
    stopListening()

    if (window.visualViewport) {
        window.visualViewport.removeEventListener('resize', handleViewportChange)
    } else {
        window.removeEventListener('resize', handleViewportChange)
    }
})
</script>

<style scoped>
aside .text-sm {
    white-space: normal;
    word-break: break-word;
    line-height: 1.3;
}

aside .w-5 {
    width: 1.25rem;
    height: 1.25rem;
}


.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}

.sidebar-nav {
    scrollbar-width: thin;
    scrollbar-color: transparent transparent;
    transition: scrollbar-color 0.3s;
}

.sidebar-nav:hover {
    scrollbar-color: #94a3b8 transparent;
}

.sidebar-nav::-webkit-scrollbar {
    width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: transparent;
    border-radius: 99px;
    transition: background 0.3s;
}

.sidebar-nav:hover::-webkit-scrollbar-thumb {
    background: #94a3b8;
}

.app-main-scroll {
    scrollbar-width: thin;
    scrollbar-color: transparent transparent;
}

.app-main-scroll:hover {
    scrollbar-color: #94a3b8 transparent;
}

.app-main-scroll::-webkit-scrollbar {
    width: 6px;
}

.app-main-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.app-main-scroll::-webkit-scrollbar-thumb {
    background: transparent;
    border-radius: 99px;
}

.app-main-scroll:hover::-webkit-scrollbar-thumb {
    background: #94a3b8;
}
</style>
<style>
/* When keyboard opens on mobile, avoid full-screen dark overlays covering content */
:root.keyboard-open .modal-avoid-keyboard {
    background-color: transparent !important;
    align-items: flex-start !important;
    padding-bottom: env(safe-area-inset-bottom);
}

:root.keyboard-open .modal-avoid-keyboard>div {
    margin-top: 12vh !important;
    max-height: calc(100vh - 20vh) !important;
}

.dropdown-enter-active,
.dropdown-leave-active {
    transition: max-height 0.3s ease, opacity 0.3s ease;
    overflow: hidden;
}

.dropdown-enter-from,
.dropdown-leave-to {
    max-height: 0;
    opacity: 0;
}

.dropdown-enter-to,
.dropdown-leave-from {
    max-height: 500px;
    opacity: 1;
}
</style>
