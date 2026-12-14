import fs from 'node:fs'
import { afterAll, describe, expect, it } from 'vitest'
import { checkProduct } from './checks.js'

const here = new URL('.', import.meta.url)
const data = JSON.parse(fs.readFileSync(new URL('.settings.json', here), 'utf8'))
const casesDir = new URL('expected/', here)
const casesByProduct = new Map()
for (const file of fs.readdirSync(casesDir).filter((f) => f.endsWith('.json'))) {
  const { product_id, cases } = JSON.parse(fs.readFileSync(new URL(file, casesDir), 'utf8'))
  casesByProduct.set(product_id, [...(casesByProduct.get(product_id) || []), ...cases])
}

const className = new Map(data.departments.map((d) => [d.id, d.name]))
const products = [...data.products].sort((a, b) =>
  `${className.get(a.department_id)} ${a.name}`.localeCompare(`${className.get(b.department_id)} ${b.name}`),
)
const results = []

describe('premium setup', () => {
  for (const product of products) {
    const title = `${className.get(product.department_id)} > ${product.name} [${product.id}]`
    it(title, async () => {
      const cases = casesByProduct.get(product.id) || []
      const issues = await checkProduct(data, product, cases)
      results.push({ product, cases: cases.length, issues })
      const errors = issues
        .filter((i) => i.severity === 'error')
        .map((i) => `row ${i.row} ${i.field}: ${i.problem}`)
      expect(errors).toEqual([])
    })
  }
})

afterAll(() => {
  const out = new URL('report/', here)
  fs.mkdirSync(out, { recursive: true })
  const columns = ['severity', 'class', 'product', 'product_id', 'row', 'field', 'problem', 'formula']
  const flat = results.flatMap(({ product, issues }) =>
    issues.map((i) => ({ ...i, class: className.get(product.department_id), product: product.name, product_id: product.id })),
  )
  const csv = (v) => `"${String(v ?? '').replaceAll('"', '""')}"`
  fs.writeFileSync(new URL('report.csv', out),
    '﻿' + [columns, ...flat.map((r) => columns.map((c) => r[c]))].map((r) => r.map(csv).join(',')).join('\n'))

  const cell = (v) => String(v ?? '').replaceAll('|', '\\|').replace(/\s+/g, ' ')
  const table = (head, body) => [`| ${head.join(' | ')} |`, `|${head.map(() => '---').join('|')}|`,
    ...body.map((r) => `| ${r.map(cell).join(' | ')} |`)]
  const count = (list, severity) => list.filter((i) => i.severity === severity).length
  const status = (r) => r.issues.some((i) => i.problem.includes('not covered')) ? 'NOT TESTED'
    : count(r.issues, 'error') ? 'FAIL' : r.cases ? 'VERIFIED' : 'runs, not verified'

  // First match wins.
  const categories = [
    ['Wrong amount (expected value did not match)', (i) => i.problem.startsWith('case ')],
    ['Calculation crashed (likely a code error)', (i) => /crashed|not a number/.test(i.problem)],
    ['Setup missing', (i) => /no rate rows|is empty|no formula or rate|has no /.test(i.problem)],
    ['Affected by another broken row', (i) => i.problem.startsWith('depends on')],
    ['Broken formula (fix in setup)', (i) => i.severity === 'error'],
    ['Check: tier ranges', (i) => /gap between|overlap/.test(i.problem)],
    ['Check: always 0', (i) => i.problem.startsWith('amount was 0')],
    ['Check: other', () => true],
  ]
  const grouped = categories.map(([name]) => [name, []])
  for (const issue of flat) grouped[categories.findIndex(([, matches]) => matches(issue))][1].push(issue)
  const found = grouped.filter(([, list]) => list.length)

  const today = new Date().toLocaleDateString('en-CA').replaceAll('-', '')
  const write = (name, lines) => fs.writeFileSync(new URL(`${name}_${today}.md`, out), lines.join('\n') + '\n')
  const failed = results.filter((r) => count(r.issues, 'error'))
  const verified = results.filter((r) => status(r) === 'VERIFIED')
  const skipped = results.filter((r) => status(r) === 'NOT TESTED')

  write('test_summary', [`# Premium test summary ${today}`, '',
    ...table(['Result', 'Products'], [
      ['Tested', results.length], ['FAIL', failed.length], ['VERIFIED against expected values', verified.length],
      ['Not tested', skipped.length],
      ['Runs, not verified', results.length - failed.length - verified.length - skipped.length]]), '',
    ...table(['Issue type', 'Count', 'Products'],
      found.map(([name, list]) => [name, list.length, new Set(list.map((i) => i.product_id)).size])), '',
    '## By product', '',
    ...table(['Class', 'Product', 'Status', 'Errors', 'Warnings'], results.map((r) => [
      className.get(r.product.department_id), `${r.product.name} [${r.product.id}]`, status(r),
      count(r.issues, 'error'), count(r.issues, 'warning')]))])

  write('error_summary', [`# Premium error summary ${today}`, '',
    '"Row" is the rate row number on the risk and premium setup screen.',
    ...(found.length ? found.flatMap(([name, list]) => ['', `## ${name} (${list.length})`, '',
      ...table(['Class', 'Product', 'Row', 'Field', 'Problem', 'Formula'], list.map((i) => [
        i.class, `${i.product} [${i.product_id}]`, i.row, i.field, i.problem, i.formula]))]) : ['', 'No issues.'])])
})
