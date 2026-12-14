import { describe, expect, it } from 'vitest'
import { aggregatePropertyCalculationRows, buildPolicyPremiumSummary, evaluateSummaryFormula, isStampExempt, resolveStampDuty, resolveSummaryTotal } from './policyPremiumSummary'

describe('buildPolicyPremiumSummary age bands', () => {
  it('groups insured values by inclusive age ranges and adds band premiums to total premium', () => {
    const policy = {
      livestock: [
        { age: { months: 1 }, sum_insured: '1,000' },
        { age: { months: 3 }, sum_insured: '2,000' },
        { age: { days: 91 }, sum_insured: '3,000' },
        { age: { years: 5 }, sum_insured: '4,000' },
        { age: { years: 6 }, sum_insured: '5,000' },
        { age: { years: 8 }, sum_insured: '700' },
      ],
    }
    const result = buildPolicyPremiumSummary({
      settings: {
        dynamic_rows: [],
        premium_total: { source_field_id: 'base' },
        vat: {},
        age_group_rate: {
          enabled: true,
          table_field_key: 'livestock',
          age_field_key: 'age',
          sum_insured_field_key: 'sum_insured',
          bands: [
            { label: 'Young goats', min_age: { months: 1 }, max_age: { months: 3 }, rate: 7 },
            { min_age: { days: 91 }, max_age: { years: 5 }, rate: 5 },
            { min_age: { years: 5, days: 1 }, max_age: { years: 7 }, rate: 7 },
          ],
        },
      },
      rows: [{ field_key: 'base', row_type: 'field', premium_amount: 100 }],
      policy,
      vatSetting: { vat_percentage: 13 },
    })

    expect(result.age_group_rows).toEqual([
      {
        description: 'Young goats',
        sum_insured: 3000,
        goat_count: 2,
        rate: 7,
        premium_amount: 210,
      },
      {
        description: '91 days - 5 years',
        sum_insured: 7000,
        goat_count: 2,
        rate: 5,
        premium_amount: 350,
      },
      {
        description: '5 years 1 day - 7 years',
        sum_insured: 5000,
        goat_count: 1,
        rate: 7,
        premium_amount: 350,
      },
      {
        description: 'Outside configured age ranges',
        sum_insured: 700,
        goat_count: 1,
        rate: null,
        premium_amount: 0,
        unmatched: true,
      },
    ])
    expect(result.premium_total.amount).toBe(1010)
    expect(result.vat.base_amount).toBe(1010)
    expect(result.vat.amount).toBe(131.3)
    // No stamp duty formula: the fallback stamp duty (20) is added.
    expect(result.total.amount).toBe(1161.3)
  })

  it('does not add an age loading when age-wise calculation is disabled', () => {
    const result = buildPolicyPremiumSummary({
      settings: {
        dynamic_rows: [],
        premium_total: { source_field_id: 'base' },
        age_group_rate: { enabled: false },
      },
      rows: [{ field_key: 'base', row_type: 'field', premium_amount: 100 }],
      policy: { livestock: [{ age: { years: 1 }, sum_insured: 1000 }] },
    })

    expect(result.age_group_rows).toEqual([])
    expect(result.premium_total.amount).toBe(100)
  })
})

describe('stamp duty', () => {
  const settings = (formula) => ({ premium_total: { source_field_id: 'base' }, stamp_duty: { formula } })
  const rows = [{ field_key: 'base', row_type: 'field', premium_amount: 1000 }]

  it('uses the summary formula when one is set', () => {
    const result = buildPolicyPremiumSummary({
      settings: settings('@sum_insured>5000?30:10'),
      rows,
      policy: { sum_insured: 6000 },
      defaultStampDuty: 50,
    })
    expect(result.stamp_duty.amount).toBe(30)
    expect(result.total.amount).toBe(1160) // 1000 + 13% VAT + 30
  })

  it('uses the default stamp duty setting when no formula is set', () => {
    const result = buildPolicyPremiumSummary({ settings: settings(''), rows, defaultStampDuty: 50 })
    expect(result.stamp_duty.amount).toBe(50)
    expect(result.total.amount).toBe(1180) // 1000 + 13% VAT + 50
  })

  it('resolves saved summaries the same way', () => {
    const withFormula = { stamp_duty: { formula: '10', amount: 10 }, total: { amount: 110 } }
    const withoutFormula = { stamp_duty: { formula: '', amount: 0 }, total: { amount: 100 } }
    expect(resolveStampDuty(withFormula, 50)).toBe(10)
    expect(resolveStampDuty(withoutFormula, 50)).toBe(50)
    expect(resolveStampDuty({}, 50)).toBe(50)
    expect(resolveStampDuty({}, null)).toBe(20)
    expect(resolveSummaryTotal(withoutFormula, 50)).toBe(150)
    expect(resolveSummaryTotal(withFormula, 50)).toBe(110)
  })
})

describe('VAT rate', () => {
  const settings = { premium_total: { source_field_id: 'base' }, stamp_duty: { formula: '0' } }
  const rows = [{ field_key: 'base', row_type: 'field', premium_amount: 1000 }]

  it('uses the classwise VAT setting when one exists', () => {
    const result = buildPolicyPremiumSummary({ settings, rows, vatSetting: { vat_percentage: 5 } })
    expect(result.vat.rate).toBe(5)
    expect(result.vat.amount).toBe(50)
  })

  it('applies 13% when no VAT setting exists', () => {
    const result = buildPolicyPremiumSummary({ settings, rows, vatSetting: null })
    expect(result.vat.rate).toBe(13)
    expect(result.vat.amount).toBe(130)
    expect(result.total.amount).toBe(1130)
  })
})

describe('buildPolicyPremiumSummary categories', () => {
  it('carries each summary row category and commission flag from the settings', () => {
    const result = buildPolicyPremiumSummary({
      settings: {
        dynamic_rows: [
          { source_field_id: 'base', category: 'premium' },
          { source_field_id: 'tp', description_override: 'Third party', category: 'third_party' },
          { source_field_id: 'od', category: 'rsd_md_st', commissionable: true },
          { source_field_id: 'misc' },
        ],
        premium_total: { source_field_id: 'base' },
      },
      rows: [
        { field_key: 'base', row_type: 'field', premium_amount: 10000 },
        { field_key: 'tp', row_type: 'field', premium_amount: 4000 },
        { field_key: 'od', row_type: 'field', premium_amount: 3000 },
        { field_key: 'misc', row_type: 'field', premium_amount: 50 },
      ],
    })

    expect(result.dynamic_rows.map((row) => [row.source_field_id, row.category, row.commissionable])).toEqual([
      ['base', 'premium', true],
      ['tp', 'third_party', false],
      ['od', 'rsd_md_st', true],
      ['misc', null, false],
    ])
  })
})

describe('sum insured in summary formulas', () => {
  const formula = '@sum_insured<100000?10:20'

  it('uses the declared values over a stale stored sum_insured', () => {
    const policy = { sum_insured: 50000, declared_price_excluding_others_goods: '15,00,000', declared_value_of_others_property: 0 }
    expect(evaluateSummaryFormula(formula, policy)).toBe(20)
  })

  it('uses sum_insured when the policy has no declared values', () => {
    expect(evaluateSummaryFormula(formula, { sum_insured: 500000, declared_price_excluding_others_goods: '' })).toBe(20)
  })

  it('is zero for an untouched zero-value endorsement', () => {
    const policy = { __sum_insured_initial_zero: true, declared_price_excluding_others_goods: 1500000 }
    expect(evaluateSummaryFormula('@sum_insured', policy)).toBe(0)
  })
})

describe('stamp duty on endorsements', () => {
  const settings = {
    dynamic_rows: [{ source_field_id: 'base', category: 'premium' }],
    premium_total: { source_field_id: 'base' },
    stamp_duty: { formula: '' },
  }
  const rows = [{ field_key: 'base', row_type: 'field', premium_amount: 1000 }]

  it('charges the default stamp duty on fresh and renewal policies only', () => {
    expect(isStampExempt({ policy_type: 'fresh_policy' })).toBe(false)
    expect(isStampExempt({ policy_type: 'renewal_policy' })).toBe(false)
    expect(isStampExempt({})).toBe(false)
    expect(isStampExempt({ policy_type: 'additional_policy' })).toBe(true)
    expect(isStampExempt({ policy_type: 'refund_policy' })).toBe(true)
    expect(isStampExempt({ policy_type: 'endorsement', endorsement_type: 'ownership_transfer_endorsement' })).toBe(false)
    expect(isStampExempt({ policy_type: 'ownership_transfer' })).toBe(false)
    expect(isStampExempt({ policy_type: 'endorsement', endorsement_type: 'additional_endorsement' })).toBe(true)
    expect(isStampExempt({ policy_type: 'endorsement', endorsement_type: 'cancellation_endorsement' })).toBe(true)
  })

  it('builds an endorsement summary with no stamp duty, even with a stamp formula', () => {
    const fresh = buildPolicyPremiumSummary({ settings, rows, policy: { policy_type: 'fresh_policy' }, defaultStampDuty: 10 })
    const endorsement = buildPolicyPremiumSummary({
      settings: { ...settings, stamp_duty: { formula: '25' } },
      rows,
      policy: { policy_type: 'additional_policy' },
      defaultStampDuty: 10,
    })

    expect([fresh.stamp_duty.amount, fresh.stamp_duty.exempt, fresh.total.amount]).toEqual([10, false, 1140])
    expect([endorsement.stamp_duty.amount, endorsement.stamp_duty.exempt, endorsement.total.amount]).toEqual([0, true, 1130])
  })

  it('shows no stamp duty for a saved endorsement summary, whatever the default', () => {
    const saved = { stamp_duty: { formula: '', amount: 0, exempt: true }, total: { amount: 1130 } }

    expect(resolveStampDuty(saved, 20)).toBe(0)
    expect(resolveSummaryTotal(saved, 20)).toBe(1130)
    // Without the flag, a formula-less summary takes the current default.
    expect(resolveSummaryTotal({ stamp_duty: { amount: 10 }, total: { amount: 1140 } }, 20)).toBe(1150)
  })
})

describe('aggregatePropertyCalculationRows', () => {
  it('returns null when no property has calculation rows', () => {
    expect(aggregatePropertyCalculationRows([{}, { calculation_data: [] }])).toBeNull()
  })

  it('sums each row premium across properties and keeps group rows', () => {
    const rows = aggregatePropertyCalculationRows([
      {
        calculation_data: [
          { field_key: 'group_a', row_type: 'group', premium_amount: null },
          { field_key: 'basic', row_type: 'field', premium_amount: 100.5, rate: 2 },
          { field_key: 'total', row_type: 'field', premium_amount: 110 },
        ],
      },
      {
        calculation_data: [
          { field_key: 'basic', row_type: 'field', premium_amount: '1,000', rate: 3 },
          { field_key: 'total', row_type: 'field', premium_amount: 1100 },
        ],
      },
    ])
    expect(rows).toEqual([
      { field_key: 'group_a', row_type: 'group', premium_amount: null },
      { field_key: 'basic', row_type: 'field', premium_amount: 1100.5, rate: 2 },
      { field_key: 'total', row_type: 'field', premium_amount: 1210 },
    ])
  })
})
