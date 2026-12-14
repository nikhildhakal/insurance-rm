import assert from 'node:assert/strict'
import test from 'node:test'
import { passesShowIf, stripShowIf } from '../src/lib/showIf.js'

const above = (value) => (key, operator, expected) => value > Number(expected)

test('showif decides visibility and is never displayed', () => {
  const text = 'showif(@total>2000000) @total>2000000? थप'
  assert.equal(passesShowIf(text, above(2500000)), true)
  assert.equal(passesShowIf(text, above(2000000)), false)
  assert.equal(passesShowIf('plain row', above(0)), true)
  assert.equal(stripShowIf(text).trim(), '@total>2000000? थप')
})
