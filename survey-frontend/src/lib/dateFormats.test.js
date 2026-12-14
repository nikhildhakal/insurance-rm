import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { formatScheduleDate, formatScheduleDay } from '@/lib/dateFormats'

vi.mock('@/lib/axios', () => ({ default: { get: vi.fn(), post: vi.fn() } }))

const useFormat = (english, nepali = 'YYYY/MM/DD') => {
  useSiteSettingsStore().settings = [
    { key: 'english_date_format', value: english },
    { key: 'nepali_date_format', value: nepali },
  ]
}

describe('formatScheduleDate', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it.each([
    ['DD/MM/YYYY', '17/03/2025'],
    ['MM/DD/YYYY', '03/17/2025'],
    ['YYYY/MM/DD', '2025/03/17'],
    ['YYYY/DD/MM', '2025/17/03'],
    ['DD-MM-YYYY', '17-03-2025'],
    ['MM-DD-YYYY', '03-17-2025'],
    ['YYYY-MM-DD', '2025-03-17'],
    ['YYYY-DD-MM', '2025-17-03'],
  ])('prints a stored date in the %s company format', (format, expected) => {
    useFormat(format)
    expect(formatScheduleDay('2025-03-17')).toBe(expected)
    expect(formatScheduleDay('2025-03-17T10:20:00Z')).toBe(expected)
  })

  it.each(['DD/MM/YYYY', 'MM/DD/YYYY', 'DD-MM-YYYY', 'MM-DD-YYYY', 'YYYY/MM/DD', 'YYYY-MM-DD'])(
    'leaves a date already in the %s format unchanged',
    (format) => {
      useFormat(format)
      const once = formatScheduleDay('2025-03-07')
      expect(formatScheduleDay(once)).toBe(once)
    },
  )

  it('formats each date in a text once', () => {
    useFormat('MM/DD/YYYY')
    expect(formatScheduleDate('2025-03-17 देखि 2026-03-16 सम्म')).toBe('03/17/2025 देखि 03/16/2026 सम्म')
  })

  it('reads a day-first entry when the month cannot come first', () => {
    useFormat('MM/DD/YYYY')
    expect(formatScheduleDate('17/03/2025')).toBe('03/17/2025')
  })

  it('reads a year-last entry as day first for a year-first format', () => {
    useFormat('YYYY-MM-DD')
    expect(formatScheduleDate('07/03/2025')).toBe('2025-03-07')
  })

  it('uses the Nepali format for BS dates and accepts Devanagari digits', () => {
    useFormat('DD/MM/YYYY', 'DD-MM-YYYY')
    expect(formatScheduleDate('२०८१-१२-०३', 'bs')).toBe('03-12-2081')
  })
})
