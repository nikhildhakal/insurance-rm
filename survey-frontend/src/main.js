import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import './assets/main.css'
import { useThemeStore } from './stores/theme'
import { useSiteSettingsStore } from './stores/siteSettings'
import AppButton from './components/ui/AppButton.vue'
import { formatNepaliNumberForDisplay } from './lib/numberFormatter'
import alphabeticalSelect, { sortOptions } from './directives/alphabeticalSelect'
import 'vue-sonner/style.css'

// Capacitor
import { Capacitor } from '@capacitor/core'
import { Keyboard } from '@capacitor/keyboard'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)
app.config.globalProperties.$formatNepaliNumber = formatNepaliNumberForDisplay
app.provide('appName', import.meta.env.VITE_APP_NAME)
app.component('AppButton', AppButton)
app.directive('alphabetical-select', alphabeticalSelect)

const sortNativeSelects = () =>
  document.querySelectorAll('select').forEach(sortOptions)

useThemeStore(pinia).init()

const bootstrap = async () => {
  app.mount('#app')
  sortNativeSelects()
  new MutationObserver(sortNativeSelects).observe(document.getElementById('app'), {
    childList: true,
    subtree: true,
  })

  try {
    await useSiteSettingsStore(pinia).loadPublicSettings()
  } catch {
    console.warn('Failed to load public settings, using fallbacks.')
  }

  // ==================== KEYBOARD PLUGIN (Only on Native) ====================
  if (Capacitor.isNativePlatform()) {
    try {
      Keyboard.addListener('keyboardWillShow', (info) => {
        document.documentElement.style.setProperty(
          '--keyboard-height', 
          `${info.keyboardHeight}px`
        )
        document.documentElement.classList.add('keyboard-open')
      })

      Keyboard.addListener('keyboardWillHide', () => {
        document.documentElement.style.setProperty('--keyboard-height', '0px')
        document.documentElement.classList.remove('keyboard-open')
      })

    } catch (err) {
      console.warn('Keyboard plugin failed to initialize:', err)
    }
  } 
}

bootstrap()
