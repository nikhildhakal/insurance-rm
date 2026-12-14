import { describe, expect, it } from 'vitest'
import { evaluate } from '@/lib/formulaEngine'

const run = (expression, agency) => evaluate(expression, { resolveField: () => agency })

describe('empty field compared with null', () => {
  it.each(['==', '='])('"%s null" is true for an empty field', (op) => {
    expect(run(`@agency${op}null?5:0`, '')).toBe(5)
    expect(run(`@agency${op}null?5:0`, null)).toBe(5)
  })
  it('is false once the field is filled', () => {
    expect(run('@agency==null?5:0', 'abc agency')).toBe(0)
    expect(run('@agency!=null?5:0', 'abc agency')).toBe(5)
  })
  it('"!= null" is false for an empty field', () => {
    expect(run('@agency!=null?5:0', '')).toBe(0)
  })
  it('does not treat a typed 0 as empty', () => {
    expect(run('@agency==null?5:0', 0)).toBe(0)
  })
})
