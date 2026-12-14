<template>
  <div>
    <div v-if="!auth.checked" class="fixed inset-0 z-[200] flex items-center justify-center bg-white dark:bg-gray-950">
      <div class="rounded-[2rem] border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-xl">
        <img :src="logoUrl" :alt="companyName" class="h-24 w-24 object-contain" />
      </div>
      <div
        class="absolute bottom-8 left-1/2 -translate-x-1/2 max-w-[90vw] whitespace-nowrap text-sm font-semibold text-gray-600 dark:text-gray-300 sm:text-base">
        {{ companyName }}
      </div>
    </div>
    <RouterView v-else />
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useAuthStore } from './stores/auth'
import { useSiteSettingsStore } from './stores/siteSettings'

const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const cachedCompanyName = typeof window !== 'undefined' ? localStorage.getItem('app_company_name') : null
const cachedLogoUrl = typeof window !== 'undefined' ? localStorage.getItem('app_logo') : null

const companyName = computed(() => siteSettings.loaded ? siteSettings.siteTitle : (cachedCompanyName || siteSettings.siteTitle) || import.meta.env.VITE_APP_NAME || 'Generic Insurance')
const logoUrl = computed(() => (siteSettings.loaded ? siteSettings.siteLogo : (cachedLogoUrl || siteSettings.siteLogo)) || import.meta.env.VITE_APP_LOGO || 'https://dummyimage.com/64x64/4f46e5/ffffff&text=GI')
const faviconUrl = computed(() => siteSettings.siteFavicon || import.meta.env.VITE_APP_FAVICON || '/favicon.ico')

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
</script>
