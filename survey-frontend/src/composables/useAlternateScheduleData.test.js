import { describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { useAlternateScheduleData } from './useAlternateScheduleData'

describe('useAlternateScheduleData', () => {
  it('uses toEnglishScheduleData for native ne', () => {
    const data = ref({ amount: '१२' })
    const get = useAlternateScheduleData({
      sources: { k: { data, native: 'ne' } },
      context: ref({}),
    })
    expect(get('k').amount).toBe('12')
  })

  it('uses toNepaliScheduleData for native en', () => {
    const data = ref({})
    const context = ref({ insurer: { name_np: 'बीमा कम्पनी', name: 'Insurer Ltd' } })
    const get = useAlternateScheduleData({
      sources: { k: { data, native: 'en' } },
      context,
    })
    expect(get('k').companyName).toBe('बीमा कम्पनी')
  })

  it('uses build when given', () => {
    const data = ref({ a: 1 })
    const context = ref({ c: 2 })
    const build = vi.fn((d, c) => ({ sum: d.a + c.c }))
    const get = useAlternateScheduleData({
      sources: { k: { data, native: 'en', build } },
      context,
    })
    expect(get('k')).toEqual({ sum: 3 })
    expect(build).toHaveBeenCalledWith({ a: 1 }, { c: 2 })
  })

  it('returns {} for an unregistered key', () => {
    const get = useAlternateScheduleData({ sources: {}, context: ref({}) })
    expect(get('missing')).toEqual({})
  })

  it('caches per key', () => {
    const build = vi.fn(() => ({ ok: true }))
    const get = useAlternateScheduleData({
      sources: { k: { data: ref({}), native: 'en', build } },
      context: ref({}),
    })
    get('k')
    get('k')
    expect(build).toHaveBeenCalledTimes(1)
  })

  it('recomputes when the source data changes', () => {
    const data = ref({ n: 1 })
    const get = useAlternateScheduleData({
      sources: { k: { data, native: 'en', build: (d) => ({ n: d.n }) } },
      context: ref({}),
    })
    expect(get('k').n).toBe(1)
    data.value = { n: 2 }
    expect(get('k').n).toBe(2)
  })
})
