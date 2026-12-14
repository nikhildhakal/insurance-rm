import { expect, test } from '@playwright/test'
import {
  addDaysToAdDate,
  calculatePolicyPeriodDuration,
  policyEffectiveFormulaValues,
} from '../src/lib/policyEffectiveDuration.js'

test.describe('AD policy effective duration', () => {
  test('uses 30-day months and rounds a partial period up', () => {
    expect(calculatePolicyPeriodDuration('2025-01-01', addDaysToAdDate('2025-01-01', 330))).toEqual({
      elapsedDays: 330,
      effectiveMonths: 11,
    })
    expect(calculatePolicyPeriodDuration('2025-01-01', addDaysToAdDate('2025-01-01', 331))).toEqual({
      elapsedDays: 331,
      effectiveMonths: 12,
    })
    expect(calculatePolicyPeriodDuration('2025-01-01', addDaysToAdDate('2025-01-01', 360))).toEqual({
      elapsedDays: 360,
      effectiveMonths: 12,
    })
    expect(calculatePolicyPeriodDuration('2025-01-01', addDaysToAdDate('2025-01-01', 361)).effectiveMonths).toBe(13)
  })

  test('uses elapsed days across month ends and leap years', () => {
    expect(calculatePolicyPeriodDuration('2025-01-31', '2025-02-28').effectiveMonths).toBe(1)
    expect(calculatePolicyPeriodDuration('2024-02-29', '2025-02-28')).toEqual({
      elapsedDays: 365,
      effectiveMonths: 13,
    })
    expect(calculatePolicyPeriodDuration('2024-02-29', '2025-03-01').effectiveMonths).toBe(13)
  })

  test('returns zero for incomplete, invalid, same-day, or reversed ranges', () => {
    const zeroDuration = { elapsedDays: 0, effectiveMonths: 0 }
    expect(calculatePolicyPeriodDuration('', '2025-01-01')).toEqual(zeroDuration)
    expect(calculatePolicyPeriodDuration('2025-02-30', '2025-03-01')).toEqual(zeroDuration)
    expect(calculatePolicyPeriodDuration('2025-01-01', '2025-01-01')).toEqual(zeroDuration)
    expect(calculatePolicyPeriodDuration('2025-01-02', '2025-01-01')).toEqual(zeroDuration)
  })

  test('exposes only the effective-month formula value', () => {
    expect(
      policyEffectiveFormulaValues({
        policy_period_from: '2025-01-01',
        policy_period_to: '2025-12-02',
      }),
    ).toEqual({ policy_effective_months: 12 })
  })

  test('adds elapsed AD days without local-time drift', () => {
    expect(addDaysToAdDate('2024-02-29', 365)).toBe('2025-02-28')
    expect(addDaysToAdDate('2025-01-01', 365)).toBe('2026-01-01')
  })
})
