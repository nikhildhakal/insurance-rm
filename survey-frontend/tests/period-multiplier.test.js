import assert from 'node:assert/strict'
import test from 'node:test'
import { stripPeriodMultiplier } from '../src/lib/periodMultiplier.js'

test('the short period multiplier is not part of the rate', () => {
  const base = '@total>2000000 ? (@total-2000000)*#more : 0'
  const multiplier = '(@calculation_type=="Short period" ? #short : 100%)'
  assert.equal(stripPeriodMultiplier(`(${base})\n* ${multiplier}`), base)
  assert.equal(stripPeriodMultiplier(`${multiplier} * (${base})`), base)
  assert.equal(stripPeriodMultiplier('(@a)*(@b)'), '(@a)*(@b)')
})
