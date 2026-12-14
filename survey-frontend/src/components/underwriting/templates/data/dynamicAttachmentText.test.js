import { test, expect } from 'vitest'
import {
  ATTACHMENT_TEXT,
  attachmentLabel,
  attachmentRawValue,
  attachmentDisplay,
} from '@/components/underwriting/templates/data/dynamicAttachmentText'

test('ne label keeps label_np, label, value order', () => {
  expect(attachmentLabel({ label_np: 'नेपाली', label: 'English', value: 'v' }, 'ne')).toBe('नेपाली')
  expect(attachmentLabel({ label: 'English', value: 'v' }, 'ne')).toBe('English')
  expect(attachmentLabel({ value: ' v ' }, 'ne')).toBe('v')
  expect(attachmentLabel(null, 'ne')).toBe('')
})

test('en label prefers label, strips Nepali parenthetical, falls back to label_np', () => {
  expect(attachmentLabel({ label_np: 'नेपाली', label: 'English' }, 'en')).toBe('English')
  expect(attachmentLabel({ label: 'Per Family (प्रति परिवार)', label_np: 'x' }, 'en')).toBe(
    'Per Family',
  )
  expect(attachmentLabel({ label: '', label_np: 'नेपाली', value: 'v' }, 'en')).toBe('नेपाली')
  expect(attachmentLabel({ value: 'v' }, 'en')).toBe('v')
})

test('ne raw value keeps label_np, label, name, value order', () => {
  expect(attachmentRawValue({ label_np: 'क', label: 'a', name: 'n', value: 'v' }, 'ne')).toBe('क')
  expect(attachmentRawValue({ label: 'a', name: 'n' }, 'ne')).toBe('a')
  expect(attachmentRawValue([{ value: 'x' }, 'y'], 'ne')).toBe('x, y')
  expect(attachmentRawValue(null, 'ne')).toBe('')
})

test('en raw value prefers label, then label_np, name, value, and strips', () => {
  expect(attachmentRawValue({ label_np: 'क', label: 'Self (आफू)' }, 'en')).toBe('Self')
  expect(attachmentRawValue({ label: '', label_np: 'क' }, 'en')).toBe('क')
  expect(attachmentRawValue({ name: 'n', value: 'v' }, 'en')).toBe('n')
  expect(attachmentRawValue('plain', 'en')).toBe('plain')
})

test('display converts digits per language', () => {
  expect(attachmentDisplay('12', 'ne')).toBe('१२')
  expect(attachmentDisplay('१२', 'en')).toBe('12')
  expect(attachmentDisplay('12', 'en')).toBe('12')
  expect(attachmentDisplay(null, 'en')).toBe('')
})

test('both languages share the same text keys and en has no Devanagari', () => {
  expect(Object.keys(ATTACHMENT_TEXT.en).sort()).toEqual(Object.keys(ATTACHMENT_TEXT.ne).sort())
  for (const text of Object.values(ATTACHMENT_TEXT.en)) expect(text).not.toMatch(/[ऀ-ॿ]/)
  expect(ATTACHMENT_TEXT.ne.totalLabel).toBe('जम्मा बीमाङ्क रकम')
})
