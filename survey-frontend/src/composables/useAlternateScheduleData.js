import { computed } from 'vue'
import {
  toEnglishScheduleData,
  toNepaliScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const DEFAULT_BUILDERS = {
  ne: toEnglishScheduleData,
  en: toNepaliScheduleData,
}

/**
 * Lazily builds the other-language schedule data for a schedule key.
 * Each key's computed is created on first request and then cached.
 */
export function useAlternateScheduleData({ sources, context }) {
  const cache = new Map()

  const createComputed = (key, source) => {
    const defaultBuild = DEFAULT_BUILDERS[source.native]
    if (!defaultBuild) {
      throw new Error(`Unknown native language "${source.native}" for schedule key "${key}"`)
    }
    const build = source.build || defaultBuild
    return computed(() => build(source.data.value, context.value))
  }

  return (key) => {
    const source = sources[key]
    if (!source) return {}
    if (!cache.has(key)) cache.set(key, createComputed(key, source))
    return cache.get(key).value
  }
}
