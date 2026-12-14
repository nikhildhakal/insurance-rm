import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useSiteSettingsStore } from '@/stores/siteSettings'

describe('scheduleLanguageFor', () => {
  let store
  beforeEach(() => {
    setActivePinia(createPinia())
    store = useSiteSettingsStore()
  })

  it('defaults to Nepali, and to English for marine and aviation', () => {
    expect(store.scheduleLanguageFor({ id: 1, name: 'Property Insurance' })).toBe('ne')
    expect(store.scheduleLanguageFor({ id: 2, name: 'Marine Insurance' })).toBe('en')
    expect(store.scheduleLanguageFor({ id: 3, name: 'Aviation Insurance' })).toBe('en')
  })

  it('uses the department language set in Company Settings', () => {
    store.settings = [
      { key: 'schedule_language_by_department', value: JSON.stringify({ 1: 'en', 2: 'ne' }) },
    ]
    expect(store.scheduleLanguageFor({ id: 1, name: 'Property Insurance' })).toBe('en')
    expect(store.scheduleLanguageFor({ id: 2, name: 'Marine Insurance' })).toBe('ne')
    expect(store.scheduleLanguageFor({ id: 9, name: 'Property Insurance' })).toBe('ne')
  })

  it('ignores a malformed setting', () => {
    store.settings = [{ key: 'schedule_language_by_department', value: '{broken' }]
    expect(store.scheduleLanguageFor({ id: 1, name: 'Property Insurance' })).toBe('ne')
  })
})
