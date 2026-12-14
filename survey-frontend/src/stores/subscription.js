import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/lib/axios'

const CACHE_KEY = 'subs_check_cache'
const CACHE_MS = 2 * 60 * 60 * 1000

export const useSubscriptionStore = defineStore('subscription', () => {
  const data = ref(null)
  let loadPromise = null

  const readCache = () => {
    try {
      const raw = localStorage.getItem(CACHE_KEY)
      if (!raw) return null
      const parsed = JSON.parse(raw)
      if (!parsed?.checkedAt || Date.now() - parsed.checkedAt > CACHE_MS) return null
      return parsed.data
    } catch {
      return null
    }
  }

  const writeCache = (value) => {
    try {
      localStorage.setItem(CACHE_KEY, JSON.stringify({ checkedAt: Date.now(), data: value }))
    } catch {
      // Storage unavailable (private mode, quota); the cache is optional.
    }
  }

  const checkSubscription = async ({ force = false } = {}) => {
    if (!force) {
      const cached = await readCache()
      if (cached) {
        data.value = cached
        return cached
      }
    }
    if (!loadPromise) {
      loadPromise = (async () => {
        const result = await api.post('/api/subs-check')
        data.value = result.data
        writeCache(result.data)
        return result.data
      })().finally(() => {
        loadPromise = null
      })
    }
    return loadPromise
  }

  return { data, checkSubscription, peekCache: readCache }
})
