import { describe, it, expect } from 'vitest'
import { evaluateFormula } from './formulaEval'

describe('evaluateFormula - basic arithmetic', () => {
  it('returns null for empty/undefined expression', () => {
    expect(evaluateFormula('', {})).toBeNull()
    expect(evaluateFormula(null, {})).toBeNull()
    expect(evaluateFormula(undefined, {})).toBeNull()
  })

  it('evaluates plain arithmetic with no placeholders', () => {
    expect(evaluateFormula('10 + 5', {})).toBe(15)
    expect(evaluateFormula('(2 + 3) * 4', {})).toBe(20)
  })

  it('rejects expressions with disallowed characters', () => {
    expect(evaluateFormula('alert(1)', {})).toBeNull()
    expect(evaluateFormula('10; console.log(1)', {})).toBeNull()
    expect(evaluateFormula('__proto__', {})).toBeNull()
  })

  it('returns null for invalid/unparseable expressions', () => {
    expect(evaluateFormula('10 + + ', {})).toBeNull()
    expect(evaluateFormula('(((10', {})).toBeNull()
  })

  it('returns null for non-finite results (e.g. divide by zero)', () => {
    expect(evaluateFormula('10 / 0', {})).toBeNull()
  })
})

describe('evaluateFormula - @key substitution', () => {
  it('substitutes @key with numeric value from valuesMap', () => {
    expect(evaluateFormula('@invoice_value + 100', { invoice_value: 1000 })).toBe(1100)
  })

  it('treats missing/non-numeric key as 0', () => {
    expect(evaluateFormula('@missing_key + 100', {})).toBe(100)
    expect(evaluateFormula('@bad_val + 100', { bad_val: 'abc' })).toBe(100)
  })

  it('substitutes multiple distinct @keys', () => {
    expect(evaluateFormula('@a + @b + @c', { a: 1, b: 2, c: 3 })).toBe(6)
  })

  it('substitutes every occurrence of a repeated @key', () => {
    expect(evaluateFormula('@x + @x', { x: 5 })).toBe(10)
  })
})

describe('evaluateFormula - percent operator', () => {
  it('converts trailing % on a number to /100', () => {
    expect(evaluateFormula('50%', {})).toBe(0.5)
  })

  it('applies % to a parenthesized group', () => {
    expect(evaluateFormula('(10+20)%', {})).toBe(0.3)
  })

  it('computes percentage-of correctly with @key', () => {
    // 10% of invoice value 1000 => 100
    expect(evaluateFormula('@invoice_value * 10%', { invoice_value: 1000 })).toBe(100)
  })
})

describe('evaluateFormula - $N.col cell references', () => {
  const tableContext = {
    rows: [
      { invoice_value: 1000, duty_percent: 10 },
      { invoice_value: 2000, duty_percent: 20 },
    ],
    columns: [
      { value: 'invoice_value', label: 'Invoice Value' },
      { value: 'duty_percent', label: 'Duty %' },
    ],
  }

  it('reads a specific column from a specific row (1-indexed)', () => {
    expect(evaluateFormula('$1.invoice_value', {}, tableContext)).toBe(1000)
    expect(evaluateFormula('$2.invoice_value', {}, tableContext)).toBe(2000)
  })

  it('resolves column key via label match, not just exact value', () => {
    const ctx = {
      rows: [{ custom_duty_1788089625866: 42 }],
      columns: [{ value: 'custom_duty_1788089625866', label: 'DutyAmount' }],
    }
    expect(evaluateFormula('$1.DutyAmount', {}, ctx)).toBe(42)
  })

  it('label references cannot contain spaces — trailing text after the word token is parsed as formula syntax, not part of the key', () => {
    const ctx = {
      rows: [{ duty_percent: 10 }],
      columns: [{ value: 'duty_percent', label: 'Duty %' }],
    }
    // "$1.Duty" resolves via label match to duty_percent (10),
    // then the leftover " %" applies the percent operator to it.
    expect(evaluateFormula('$1.Duty %', {}, ctx)).toBe(0.1)
  })

  it('falls back to primaryColumnKey when no .col given', () => {
    const ctx = { ...tableContext, primaryColumnKey: 'invoice_value' }
    expect(evaluateFormula('$1', {}, ctx)).toBe(1000)
  })

  it('treats missing row as 0', () => {
    expect(evaluateFormula('$5.invoice_value', {}, tableContext)).toBe(0)
  })

  it('treats null/empty cell value as 0, not NaN', () => {
    const ctx = {
      rows: [{ invoice_value: null }],
      columns: tableContext.columns,
    }
    expect(evaluateFormula('$1.invoice_value + 5', {}, ctx)).toBe(5)
  })

  it('uses per-row column set from rowColumns when provided', () => {
    const ctx = {
      rows: [{ a: 7 }, { b: 9 }],
      rowColumns: [[{ value: 'a', label: 'A' }], [{ value: 'b', label: 'B' }]],
    }
    expect(evaluateFormula('$1.A + $2.B', {}, ctx)).toBe(16)
  })

  it('keeps underwriting row references stable when an earlier table adds a row', () => {
    const ctx = {
      rows: [
        { __underwriting_sort_no: 1, amount: 10 },
        { __underwriting_sort_no: 2, amount: 20 },
        // Newly added row in the first table: it is physically before table B,
        // but it must not take over table B's underwriting row number.
        { __underwriting_sort_no: 7, amount: 999 },
        { __underwriting_sort_no: 3, amount: 2 },
        { __underwriting_sort_no: 4, amount: 500000 },
      ],
      columns: [{ value: 'amount', label: 'Amount' }],
      primaryColumnKey: 'amount',
    }

    expect(evaluateFormula('$3 * $4', {}, ctx)).toBe(1000000)
  })
})

describe('evaluateFormula - sum($a:$b) ranges', () => {
  const tableContext = {
    rows: [{ amount: 100 }, { amount: 200 }, { amount: 300 }],
    columns: [{ value: 'amount', label: 'Amount' }],
  }

  it('sums a column across an inclusive row range', () => {
    expect(evaluateFormula('sum($1.amount:$3.amount)', {}, tableContext)).toBe(600)
  })

  it('sums a partial range', () => {
    expect(evaluateFormula('sum($1.amount:$2.amount)', {}, tableContext)).toBe(300)
  })

  it('ignores non-finite/missing values in the range', () => {
    const ctx = {
      rows: [{ amount: 100 }, { amount: null }, { amount: 50 }],
      columns: tableContext.columns,
    }
    expect(evaluateFormula('sum($1.amount:$3.amount)', {}, ctx)).toBe(150)
  })

  it('falls back to primaryColumnKey when range has no .col', () => {
    const ctx = { ...tableContext, primaryColumnKey: 'amount' }
    expect(evaluateFormula('sum($1:$3)', {}, ctx)).toBe(600)
  })
})

describe('evaluateFormula - combined real-world style formulas', () => {
  it('computes a duty amount from invoice value and duty percent columns', () => {
    const ctx = {
      rows: [{ invoice_value: 5000, duty_percent: 15 }],
      columns: [
        { value: 'invoice_value', label: 'Invoice Value' },
        { value: 'duty_percent', label: 'Duty %' },
      ],
    }
    // 5000 * 15% = 750
    expect(evaluateFormula('$1.invoice_value * $1.duty_percent%', {}, ctx)).toBe(750)
  })

  it('combines @key and $N.col in the same formula', () => {
    const ctx = {
      rows: [{ incidental_cost: 200 }],
      columns: [{ value: 'incidental_cost', label: 'Incidental Cost' }],
    }
    expect(
      evaluateFormula('@invoice_value + $1.incidental_cost', { invoice_value: 1000 }, ctx),
    ).toBe(1200)
  })
})
