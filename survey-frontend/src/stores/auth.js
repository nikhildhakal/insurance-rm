import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { Capacitor } from '@capacitor/core'
import api from '../lib/axios'
import { storage } from '../lib/storage'
import { useTabsStore } from './tabs'

const isNative = Capacitor.isNativePlatform()

export const useAuthStore = defineStore('auth', () => {
  const userState = ref(null)
  const token = ref(null)
  const checked = ref(false)
  const isLoggedIn = computed(() => !!userState.value)
  const isRegistrationApproved = computed(() => userState.value?.registration_status === 'approved' || !!userState.value?.approved_at || !!userState.value?.approved_by || !userState.value)
  const user = computed(() => userState.value)
  let bootPromise = null
  watch(() => userState.value?.id, id => { if (id) useTabsStore().setOwner(id) }, { flush: 'sync' })
  const nativeSurveyorOnly = isNative
  const isAllowed = user => !nativeSurveyorOnly || user?.role === 'surveyor' || user?.role_names?.includes('surveyor')

  const normalizeUser = payload => {
    if (!payload) return null

    const user = { ...payload }
    const roles = Array.isArray(user.roles) ? user.roles : []
    const roleNames = roles
      .map(role => (typeof role === 'string' ? role : role?.name))
      .filter(Boolean)
    const permissions = roles
      .flatMap(role => Array.isArray(role?.permissions) ? role.permissions : [])
      .map(permission => typeof permission === 'string' ? permission : permission?.name)
      .filter(Boolean)

    if (!roleNames.length && user.role) roleNames.push(user.role)

    user.roles = roles.length ? roles : roleNames.map(name => ({ name }))
    user.role_names = roleNames
    user.permissions = [...new Set(permissions)]
    user.role = user.role || roleNames[0] || null

    return user
  }

  const setSession = async payload => {
    userState.value = normalizeUser(payload?.user ?? payload ?? null)
    token.value = payload?.token ?? null
    if (isNative && token.value) await storage.set('token', token.value)
    checked.value = true
  }

  const rejectIfBlocked = async () => {
    if (!isAllowed(userState.value)) {
      await clearSession()
      throw new Error('Only surveyor accounts can use the mobile app.')
    }
  }

  const setUser = payload => {
    userState.value = normalizeUser(payload)
  }

  const mergeUser = patch => {
    userState.value = normalizeUser({ ...userState.value, ...patch })
  }

const refreshUser = async () => {
  const res = await api.get('/api/user')
 
  setUser(res.data)
  return userState.value
}

  const clearSession = async ({ revalidate = false } = {}) => {
    userState.value = null
    token.value = null
    checked.value = !revalidate
    bootPromise = null
    if (isNative) await storage.remove('token')
    try {
      localStorage.removeItem('app_company_name')
      localStorage.removeItem('app_logo')
    } catch {
      // Storage unavailable; nothing to clear.
    }
  }

  const bootstrap = async () => {
    if (checked.value) return userState.value
    if (!bootPromise) {
      bootPromise = (async () => {
        if (isNative) {
          const storedToken = await storage.get('token')
          if (!storedToken) {
            await clearSession()
            return null
          }
          token.value = storedToken
        }

        try {
          const res = await api.get('/api/user')
          userState.value = normalizeUser(res.data)
          await rejectIfBlocked()
          return userState.value
        } catch {
          await clearSession()
          return null
        } finally {
          checked.value = true
          bootPromise = null
        }
      })()
    }
    return bootPromise
  }

  const login = async data => {
    const res = await api.post('/api/login', data)
    await setSession(res.data)
    await refreshUser()
    await rejectIfBlocked()
    return userState.value
  }

  const register = async data => {
    const res = await api.post('/api/register', data)
    await setSession(res.data)
    await refreshUser()
    await rejectIfBlocked()
    return userState.value
  }

  const logout = async () => {
    try {
      await api.post('/api/logout')
    } finally {
      await clearSession({ revalidate: true })
    }
  }

  return { user, token, checked, isLoggedIn, isRegistrationApproved, bootstrap, login, register, logout, clearSession, setUser, mergeUser, refreshUser }
})
