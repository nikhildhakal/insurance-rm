<template>
    <div class="flex h-dvh overflow-hidden bg-gray-100 dark:bg-gray-950 text-gray-800 dark:text-gray-100">
        <div v-if="navLoading" class="fixed top-0 left-0 right-0 z-[60] h-1 bg-indigo-500 dark:bg-cyan-400">
            <div class="h-full w-full animate-pulse bg-white/30" />
        </div>

        <Toaster class="!hidden sm:!block" position="top-right" :duration="4000" richColors closeButton :offset="80"
            :theme="theme.dark ? 'dark' : 'light'" :toastOptions="{
                style: { fontFamily: 'inherit', fontSize: '0.875rem' }
            }" />

        <Toaster class="sm:!hidden" position="bottom-center" :duration="4000" richColors closeButton :offset="24"
            :theme="theme.dark ? 'dark' : 'light'" :toastOptions="{
                style: { fontFamily: 'inherit', fontSize: '0.875rem' }
            }" />

        <div v-if="sidebarOpen" @click="sidebarOpen = false"
            class="fixed inset-0 bg-black/50 z-20 md:hidden cursor-pointer" />

        <aside :class="[
            'fixed md:sticky md:top-0 z-30 h-dvh flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 transition-all duration-300',
            (collapsed && !hovered) ? 'w-20' : 'w-64',
            sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
        ]" @mouseenter="hovered = true" @mouseleave="hovered = false">
            <div class="h-16 flex items-center gap-3 px-4 border-b border-gray-200 dark:border-gray-800">
                <img :src="logoUrl" class="w-8 h-8 object-contain flex-shrink-0" :alt="companyName" />
                <router-link v-show="!collapsed || hovered" :to="homeTarget" class="flex-1 min-w-0 overflow-hidden"
                    :style="(!collapsed || hovered) ? 'opacity:1; transition: opacity 0.15s' : 'opacity:0; transition: none'">
                    <p class="text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800 leading-tight whitespace-nowrap">
                        {{ companyName }}
                    </p>
                </router-link>
                <button @click="collapsed = !collapsed; hovered = false"
                    class="ml-auto hidden md:flex p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer flex-shrink-0 translate-x-4">
                    <Menu class="w-5 h-5" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 sidebar-nav">
                <div v-for="item in uniqueNavItems" :key="item.label">
                    <div v-if="item.children && item.children.length">
                        <button @click="toggleDropdown(item.label)" :class="[
                            'w-full flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors',
                            collapsed ? 'justify-center' : '',
                            isParentActive(item) ? 'text-indigo-600 dark:text-indigo-400' : ''
                        ]" :title="collapsed ? item.label : ''">
                            <div class="relative flex-shrink-0">
                                <component :is="item.icon" class="w-5 h-5" />
                            </div>
                            <span v-if="!collapsed || hovered" class="flex-1 text-left">{{ item.label }}</span>
                            <ChevronDown v-if="(!collapsed || hovered) && item.children"
                                class="w-4 h-4 transition-transform duration-200"
                                :class="{ 'rotate-180': openDropdowns.has(item.label) }" />
                        </button>

                        <div v-if="(!collapsed || hovered) && item.children && openDropdowns.has(item.label)"
                            class="ml-6 mt-1 space-y-1">
                            <template v-for="child in item.children" :key="child.label">
                                <router-link v-if="child.path" :to="child.path"
                                    @click="setActiveNav(child.label, child.path); sidebarOpen = false" :class="[
                                        'flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 text-sm cursor-pointer transition-colors',
                                        isActive(child.label) ? activeClass : ''
                                    ]">
                                    <component :is="child.icon" class="w-4 h-4 flex-shrink-0" />
                                    <span v-if="!collapsed || hovered">{{ child.label }}</span>
                                </router-link>
                            </template>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="border-t border-gray-200 dark:border-gray-800 p-3">
                <button @click="collapsed = !collapsed; hovered = false"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                    :class="collapsed && !hovered ? 'justify-center' : ''">
                    <ChevronLeft v-if="!collapsed" class="w-5 h-5 flex-shrink-0" />
                    <ChevronRight v-else class="w-5 h-5 flex-shrink-0" />
                    <span v-if="!collapsed || hovered" class="text-sm font-medium">Collapsed View</span>
                </button>
            </div>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header
                class="h-16 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between px-4 md:px-6">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen"
                        class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer md:hidden mr-2">
                        <Menu class="w-5 h-5" />
                    </button>
                </div>

                <div class="flex items-center gap-2 no-print">
                    <button @click="theme.toggle()"
                        class="w-9 h-9 flex items-center justify-center rounded-2xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <Sun v-if="theme.dark" class="w-5 h-5" />
                        <Moon v-else class="w-5 h-5" />
                    </button>

                    <div class="relative">
                        <button @click.stop="profileOpen = !profileOpen"
                            class="flex items-center gap-2 px-2 py-1 rounded-2xl hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                            <img :src="profileImage" class="w-8 h-8 rounded-full object-cover" />
                            <div class="hidden sm:block text-left">
                                <p class="text-sm font-semibold">{{ userName }}</p>
                                <p class="text-xs text-gray-500">{{ userRole }}</p>
                            </div>
                            <ChevronDown class="w-4 h-4 text-gray-400" />
                        </button>

                        <div v-if="profileOpen"
                            class="profile-dropdown absolute right-0 mt-2 w-72 bg-white dark:bg-gray-900 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 z-[80]">
                            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex gap-3">
                                <img :src="profileImage" class="w-12 h-12 rounded-full" />
                                <div class="min-w-0">
                                    <p class="font-semibold truncate">{{ userName }}</p>
                                    <p class="text-sm text-gray-500 truncate">{{ userEmail }}</p>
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
                            </div>
                            <div class="py-2">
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

            <main class="flex-1 min-h-0 overflow-y-auto app-main-scroll p-2 md:p-2 pb-24 md:pb-2">
                <slot />
            </main>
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
import { Toaster } from 'vue-sonner'

import {
    Sun, Moon, Menu, ChevronDown, ChevronLeft, ChevronRight,
    User, LogOut, Star,
} from 'lucide-vue-next'

const props = defineProps({
    sidebarCollapsed: {
        type: Boolean,
        default: false,
    },
})

const theme = useThemeStore()
const ui = useUiStore()
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const router = useRouter()
const route = useRoute()

const activeClass = 'bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300'
const activeNavLabel = ref(null)
const openDropdownsKey = 'modules-layout-open-dropdowns'
const activeNavKey = 'modules-layout-active-nav'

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
const homeTarget = computed(() => {
    const firstGroup = navItems.value[0]
    return firstGroup?.children?.[0]?.path || '/dashboard'
})

const companyName = computed(() => auth.user?.company_name || siteSettings.companyName)
const logoUrl = computed(() => auth.user?.logo || siteSettings.siteLogo)
const faviconUrl = computed(() => siteSettings.siteFavicon || import.meta.env.VITE_APP_FAVICON || '/favicon.ico')

import { defaultAvatar as fallbackAvatar } from '@/utils/defaultAvatar'
const profileImage = computed(() => auth.user?.profile_photo_url || fallbackAvatar)
const userName = computed(() => auth.user?.name || 'Guest')
const userEmail = computed(() => auth.user?.email || '')
const userRole = computed(() => {
    const value = auth.user?.role || 'User'
    return value.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
})
const isAdminLike = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const navLoading = computed(() => ui.navLoading)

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


const navItems = computed(() => {
    return []
})

const uniqueNavItems = computed(() => {
    const seen = new Set()
    return navItems.value.filter(item => {
        if (seen.has(item.label)) return false
        seen.add(item.label)
        return true
    })
})

const isActive = (label) => activeNavLabel.value === label
const isParentActive = (item) => item.children?.some(child => isActive(child.label))

const findLabelByPath = (fullPath) => {
    if (activeNavMap[fullPath]) return activeNavMap[fullPath]
    for (const item of navItems.value) {
        if (item.path === fullPath) return item.label
        for (const child of item.children || []) {
            if (child.path === fullPath) return child.label
        }
    }
    return null
}

const syncOpenDropdowns = () => {
    const next = new Set()
    navItems.value.forEach(item => {
        if (item.children && isParentActive(item)) {
            next.add(item.label)
        }
    })
    openDropdowns.value = next
    saveOpenDropdowns()
}

watch(() => route.path, () => {
    activeNavLabel.value = findLabelByPath(route.path)
    syncOpenDropdowns()
}, { immediate: true })

const closeProfileDropdown = (event) => {
    if (!(event.target instanceof Element)) return
    if (!event.target.closest('.profile-dropdown')) {
        profileOpen.value = false
    }
}

const toggleDropdown = (label) => {
    openDropdowns.value = openDropdowns.value.has(label) ? new Set() : new Set([label])
    saveOpenDropdowns()
}

const setActiveNav = (label, path) => {
    activeNavLabel.value = label
    if (path) activeNavMap[path] = label
    saveActiveNav()
}

const handleLogout = async () => {
    try {
        await auth.logout()
    } finally {
        profileOpen.value = false
        await router.replace('/login')
    }
}

const handleVisibilityChange = () => {
    if (!document.hidden) {
        syncOpenDropdowns()
    }
}

onMounted(() => {
    siteSettings.loadPublicSettings()
    document.addEventListener('click', closeProfileDropdown)
    document.addEventListener('visibilitychange', handleVisibilityChange)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', closeProfileDropdown)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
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
