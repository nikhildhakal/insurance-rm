import { test, expect } from 'vitest'
import {
  OVERLAY_EXCLUDED_TARGETS,
  stripNepaliParenthetical,
  latinDigitsDeep,
  toEnglishScheduleData,
  toNepaliScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const makeContext = (overrides = {}) => ({
  policy: {},
  client: {},
  insurer: {},
  agents: [],
  calculationData: [],
  riskPremium: [],
  calculations: [],
  productionFields: [],
  ...overrides,
})

test('converts Devanagari digits deep in arrays and objects', () => {
  expect(latinDigitsDeep({ a: 'रु १,२३,४५६.००', rows: [{ amount: '५' }], n: 5 })).toEqual({
    a: 'रु 1,23,456.00',
    rows: [{ amount: '5' }],
    n: 5,
  })
})

test('overlays English insured name and address', () => {
  const ctx = makeContext({ client: { kyc_detail: { name_np: 'राम' }, c_name: 'Ram' } })
  const data = { insuredName: 'राम' }
  const result = toEnglishScheduleData(data, ctx)
  expect(result.insuredName).toBe('Ram')
  expect(data.insuredName).toBe('राम')
  expect(result).not.toBe(data)
})

test('falls back to native value when English source is empty', () => {
  const ctx = makeContext({ client: { kyc_detail: {} } })
  expect(toEnglishScheduleData({ insuredName: 'राम' }, ctx).insuredName).toBe('राम')
})

test('extra relations override class-specific fields', () => {
  const ctx = makeContext({ policy: { crop_name_en: 'Rice', crop_name_np: 'धान' } })
  const en = [{ target: 'cropName', sources: ['policy.crop_name_en'] }]
  const np = [{ target: 'cropName', sources: ['policy.crop_name_np'] }]
  expect(toEnglishScheduleData({ cropName: 'x' }, ctx, en).cropName).toBe('Rice')
  expect(toNepaliScheduleData({ cropName: 'x' }, ctx, np).cropName).toBe('धान')
})

test('toNepaliScheduleData overlays Nepali company name', () => {
  const ctx = makeContext({ insurer: { name_np: 'बीमा कम्पनी', company_name: 'Insurance Co' } })
  expect(toNepaliScheduleData({ companyName: 'Insurance Co' }, ctx).companyName).toBe('बीमा कम्पनी')
})

test('excluded targets keep class-computed values', () => {
  expect(OVERLAY_EXCLUDED_TARGETS).toContain('totalSumInsured')
  const ctx = makeContext({ policy: { total_sum_insured: 999 } })
  const data = { totalSumInsured: '५,००,०००.००' }
  expect(toEnglishScheduleData(data, ctx).totalSumInsured).toBe('5,00,000.00')
  expect(toNepaliScheduleData(data, ctx).totalSumInsured).toBe('५,००,०००.००')
})

test('extra relation opts an excluded target back in', () => {
  const ctx = makeContext({ policy: { total_sum_insured: 999 } })
  const extra = [{ target: 'totalSumInsured', sources: ['policy.total_sum_insured'] }]
  expect(toEnglishScheduleData({ totalSumInsured: '1' }, ctx, extra).totalSumInsured).toBe(999)
  expect(toNepaliScheduleData({ totalSumInsured: '1' }, ctx, extra).totalSumInsured).toBe(999)
})

test('omit skips a common target', () => {
  const ctx = makeContext({ client: { c_name: 'Ram' } })
  const result = toEnglishScheduleData({ insuredName: 'राम' }, ctx, [], { omit: ['insuredName'] })
  expect(result.insuredName).toBe('राम')
})

test('toNepaliScheduleData falls back to native value when Nepali source is empty', () => {
  const ctx = makeContext()
  expect(toNepaliScheduleData({ companyName: 'Insurance Co' }, ctx).companyName).toBe(
    'Insurance Co',
  )
})

test('relation format is applied', () => {
  const ctx = makeContext({ policy: { crop_name_en: 'rice' } })
  const extra = [
    { target: 'cropName', sources: ['policy.crop_name_en'], format: (v) => v.toUpperCase() },
  ]
  expect(toEnglishScheduleData({}, ctx, extra).cropName).toBe('RICE')
  expect(toNepaliScheduleData({}, ctx, extra).cropName).toBe('RICE')
})

test('latinDigitsDeep passes through null, Date and class instances and does not mutate input', () => {
  class Box {
    constructor() {
      this.v = '५'
    }
  }
  const date = new Date(0)
  const box = new Box()
  const input = { n: null, date, box, list: ['१'], nested: { a: '२' } }
  const snapshot = JSON.parse(JSON.stringify(input))
  const out = latinDigitsDeep(input)
  expect(out.n).toBeNull()
  expect(out.date).toBe(date)
  expect(out.box).toBe(box)
  expect(box.v).toBe('५')
  expect(out.list).toEqual(['1'])
  expect(out.nested).toEqual({ a: '2' })
  expect(out).not.toBe(input)
  expect(JSON.parse(JSON.stringify(input))).toEqual(snapshot)
})

test('toNepaliScheduleData does not mutate input and returns a new object', () => {
  const ctx = makeContext({ insurer: { name_np: 'बीमा' } })
  const data = { companyName: 'Co', rows: [{ a: '१' }] }
  const snapshot = JSON.parse(JSON.stringify(data))
  const out = toNepaliScheduleData(data, ctx)
  expect(out).not.toBe(data)
  expect(out.companyName).toBe('बीमा')
  expect(data).toEqual(snapshot)
})

test('English overlay converts Devanagari digits in overlaid values', () => {
  const ctx = makeContext({ policy: { plot_no: 'प्लट १२' } })
  const extra = [{ target: 'plot', sources: ['policy.plot_no'] }]
  expect(toEnglishScheduleData({}, ctx, extra).plot).toBe('प्लट 12')
})

test('English overlay prefers branch_name_english for issuePlace', () => {
  const both = makeContext({
    policy: { branch_name_english: 'Gandaki Regional Office', branch_name_nepali: 'गण्डकी प्रादेशिक कार्यालय' },
  })
  expect(toEnglishScheduleData({ issuePlace: 'गण्डकी' }, both).issuePlace).toBe('Gandaki Regional Office')
  const nepaliOnly = makeContext({ policy: { branch_name_nepali: 'गण्डकी प्रादेशिक कार्यालय' } })
  expect(toEnglishScheduleData({ issuePlace: '' }, nepaliOnly).issuePlace).toBe('गण्डकी प्रादेशिक कार्यालय')
})

test('Nepali overlay prefers branch_name_nepali for issuePlace', () => {
  const both = makeContext({
    policy: { branch_name_english: 'Gandaki Regional Office', branch_name_nepali: 'गण्डकी प्रादेशिक कार्यालय' },
  })
  expect(toNepaliScheduleData({ issuePlace: 'Gandaki' }, both).issuePlace).toBe('गण्डकी प्रादेशिक कार्यालय')
})

test('stripNepaliParenthetical removes Nepali parentheticals only', () => {
  expect(stripNepaliParenthetical('Per Family (प्रति परिवार)')).toBe('Per Family')
  expect(stripNepaliParenthetical('प्रति परिवार')).toBe('प्रति परिवार')
  expect(stripNepaliParenthetical('Medical Only')).toBe('Medical Only')
  expect(stripNepaliParenthetical(5)).toBe(5)
})

test('stripNepaliParenthetical keeps Nepali-only text whole', () => {
  expect(stripNepaliParenthetical('Premises (परीसर)')).toBe('Premises')
  expect(stripNepaliParenthetical('भवन (आवासीय वा अन्य)')).toBe('भवन (आवासीय वा अन्य)')
})

test('stripNepaliParenthetical removes nested Nepali brackets and keeps English ones', () => {
  expect(stripNepaliParenthetical('Work-in-progress (अर्धनिर्मित (काम))')).toBe('Work-in-progress')
  expect(stripNepaliParenthetical('Machinery (heavy) (यन्त्र)')).toBe('Machinery (heavy)')
})

