import { describe, expect, it } from 'vitest'
import { agricultureEnglishScheduleConfig } from '@/components/underwriting/templates/data/agricultureEnglishScheduleConfig'

const KEYS = [
  'banana', 'cardamom', 'coffee', 'dragonFruit', 'fish', 'fruits', 'ginger', 'goat', 'grassland',
  'honeyBee', 'horse', 'junarOrange', 'kiwi', 'lemon', 'lentil', 'mango', 'mentha', 'mushroom',
  'orange', 'ostrich', 'paddy', 'pheasantKalij', 'pig', 'potato', 'poultry', 'seedProduction',
  'sugarcane', 'tea', 'timur', 'turmeric', 'vegetables', 'walnut', 'cattle',
]

const strings = (value, sink = []) => {
  if (typeof value === 'string') sink.push(value)
  else if (typeof value === 'function') strings(value({}), sink)
  else if (Array.isArray(value)) value.forEach((item) => strings(item, sink))
  else if (value && typeof value === 'object') Object.values(value).forEach((item) => strings(item, sink))
  return sink
}

describe('agricultureEnglishScheduleConfig', () => {
  it('every agriculture key has a config entry', () => {
    expect(KEYS).toHaveLength(33)
    KEYS.forEach((key) => {
      expect(agricultureEnglishScheduleConfig[key], key).toBeTruthy()
      expect(agricultureEnglishScheduleConfig[key].scheduleClass, key).toMatch(/-schedule$/)
    })
    expect(Object.keys(agricultureEnglishScheduleConfig).sort()).toEqual([...KEYS].sort())
  })

  it('no config label contains Devanagari', () => {
    Object.entries(agricultureEnglishScheduleConfig).forEach(([key, entry]) => {
      expect(strings(entry).filter((text) => /[ऀ-ॿ]/.test(text)), key).toEqual([])
    })
  })
})
