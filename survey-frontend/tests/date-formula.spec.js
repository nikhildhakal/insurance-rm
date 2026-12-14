import { expect, test } from '@playwright/test'
import { evaluateDateAwareFormula } from '../src/lib/dateFormula.js'

const fields = [
  { value: 'maintenance_period_up_to_date', control: 'date' },
  { value: 'policy_period_to', control: 'date' },
]

const values = {
  maintenance_period_up_to_date: '2026-10-11',
  policy_period_to: '2026-05-01',
}

test.describe('AD date formulas', () => {
  test('calculates completed 30-day periods between arbitrary AD fields', () => {
    expect(
      evaluateDateAwareFormula(
        'months(@maintenance_period_up_to_date - @policy_period_to)',
        values,
        fields,
      ),
    ).toBe(5)
    expect(
      evaluateDateAwareFormula(
        'months(@maintenance_period_up_to_date - @policy_period_to)',
        {
          maintenance_period_up_to_date: '2025-02-28',
          policy_period_to: '2025-01-31',
        },
        fields,
      ),
    ).toBe(0)
  })

  test('rounds a partial 30-day period up when requested', () => {
    expect(
      evaluateDateAwareFormula(
        'ceilmonths(@maintenance_period_up_to_date - @policy_period_to)',
        values,
        fields,
      ),
    ).toBe(6)
    expect(
      evaluateDateAwareFormula(
        'ceilmonths(@maintenance_period_up_to_date - @policy_period_to)',
        {
          maintenance_period_up_to_date: '2026-04-02',
          policy_period_to: '2025-05-01',
        },
        fields,
      ),
    ).toBe(12)
    expect(
      evaluateDateAwareFormula(
        'ceilmonths(@maintenance_period_up_to_date - @policy_period_to)',
        {
          maintenance_period_up_to_date: '2025-02-28',
          policy_period_to: '2025-01-31',
        },
        fields,
      ),
    ).toBe(1)
  })

  test('returns zero for missing or reversed rounded-month ranges', () => {
    expect(
      evaluateDateAwareFormula(
        'ceilmonths(@maintenance_period_up_to_date - @policy_period_to)',
        { maintenance_period_up_to_date: '', policy_period_to: '2026-05-01' },
        fields,
      ),
    ).toBe(0)
    expect(
      evaluateDateAwareFormula(
        'ceilmonths(@maintenance_period_up_to_date - @policy_period_to)',
        {
          maintenance_period_up_to_date: '2026-05-01',
          policy_period_to: '2026-10-11',
        },
        fields,
      ),
    ).toBe(0)
  })
})
