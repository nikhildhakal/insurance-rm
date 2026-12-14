import test from 'node:test'
import assert from 'node:assert/strict'
import { bsMonthRange } from './irdSalesReport.js'
import { SALES_BOOK_COLUMNS, SALES_BOOK_GROUPS, SALES_BOOK_PRINT_CSS, bsDate, formatAmount, periodHeader, printSheet, rowBsDate } from './salesBook.js'

/** Minimal stand-ins for document/window: enough for printSheet to append, print and clean up. */
function fakeDom() {
  const node = tag => ({
    tagName: tag, textContent: '', classList: { list: [], add(name) { this.list.push(name) } },
    children: [], appendChild(child) { this.children.push(child); child.parent = this },
    remove() { this.parent.children = this.parent.children.filter(child => child !== this) },
  })
  const doc = { body: node('BODY'), head: node('HEAD'), createElement: node }
  const listeners = {}
  const win = {
    printed: 0,
    print() { this.printed += 1 },
    addEventListener(type, fn) { listeners[type] = fn },
    fire(type) { listeners[type]?.() },
  }
  const sheet = { cloneNode: () => node('DIV') }
  return { doc, win, sheet }
}

test('SALES_BOOK_COLUMNS lists the 13 sales book headers in order', () => {
  assert.deepEqual(SALES_BOOK_COLUMNS.map(column => column.label), [
    'क्र.सं.', 'मिति', 'बीजक नम्बर', 'खरिदकर्ताको नाम', 'खरिदकर्ताको स्थायी लेखा नम्बर', 'जम्मा बिक्री / निकासी (रु)',
    'स्थानीय कर छुटको बिक्री मूल्य (रु)', 'मूल्य (रु)', 'कर (रु)', 'निकासी गरेको वस्तु वा सेवाको मूल्य (रु)',
    'निकासी गरेको देश', 'निकासी प्रज्ञापनपत्र नम्बर', 'निकासी प्रज्ञापनपत्र मिति',
  ])
})

test('grouped columns carry the group in their export label', () => {
  const byKey = Object.fromEntries(SALES_BOOK_COLUMNS.map(column => [column.key, column]))
  assert.equal(byKey.tax.exportLabel, 'कर योग्य बिक्री - कर (रु)')
  assert.equal(byKey.export_country.exportLabel, 'निकासी - निकासी गरेको देश')
  assert.equal(byKey.invoice_no.exportLabel, 'बीजक नम्बर')
  assert.deepEqual(SALES_BOOK_GROUPS.map(group => [group.label, group.span]), [['कर योग्य बिक्री', 2], ['निकासी', 4]])
  assert.equal(SALES_BOOK_COLUMNS.filter(column => column.group === 'taxable').length, 2)
  assert.equal(SALES_BOOK_COLUMNS.filter(column => column.group === 'export').length, 4)
})

test('formatAmount uses two decimals and keeps the minus', () => {
  assert.equal(formatAmount(-1130), '-1,130.00')
  assert.equal(formatAmount(0), '0.00')
  assert.equal(formatAmount(null), '')
})

test('bsDate converts AD to BS in the given format, YYYY/MM/DD by default', () => {
  assert.equal(bsDate(''), '')
  const { from } = bsMonthRange('083-084', 'Shrawan')
  assert.equal(bsDate(from), '2083/04/01')
  assert.equal(bsDate(from, 'DD-MM-YYYY'), '01-04-2083')
})

test('rowBsDate reformats the API row date (DD/MM/YYYY BS)', () => {
  assert.equal(rowBsDate('02/08/2083'), '2083/08/02')
  assert.equal(rowBsDate('02/08/2083', 'DD-MM-YYYY'), '02-08-2083')
  assert.equal(rowBsDate('2/8/2083', 'YYYY-MM-DD'), '2083-08-02')
  assert.equal(rowBsDate(null), '')
  assert.equal(rowBsDate('not a date'), 'not a date')
})

test('periodHeader puts Baisakh-Ashadh in the second BS year', () => {
  const baisakh = bsMonthRange('083-084', 'Baisakh')
  const header = periodHeader('083-084', 'Baisakh', baisakh.from, baisakh.to)
  assert.equal(header.year, '2084')
  assert.equal(header.month, 'Baisakh')
  assert.equal(header.from, '2084/01/01')
  assert.match(header.to, /^2084\/01\/3[0-2]$/)

  const shrawan = bsMonthRange('083-084', 'Shrawan')
  assert.equal(periodHeader('083-084', 'Shrawan', shrawan.from, shrawan.to).year, '2083')
  const dayFirst = periodHeader('083-084', 'Shrawan', shrawan.from, shrawan.to, 'DD/MM/YYYY')
  assert.equal(dayFirst.year, '2083')
  assert.equal(dayFirst.from, '01/04/2083')
})

test('print CSS exists only while the sales book prints', () => {
  const { doc, win, sheet } = fakeDom()

  printSheet(sheet, doc, win)

  assert.equal(win.printed, 1)
  assert.equal(doc.head.children.length, 1)
  assert.equal(doc.head.children[0].textContent, SALES_BOOK_PRINT_CSS)
  assert.deepEqual(doc.body.children[0].classList.list, ['sales-book-print-target'])

  win.fire('afterprint')

  assert.equal(doc.head.children.length, 0)
  assert.equal(doc.body.children.length, 0)
})

test('print CSS sets landscape and outranks other pages print targets', () => {
  assert.match(SALES_BOOK_PRINT_CSS, /@page\s*\{\s*size:\s*A4 landscape/)
  assert.match(SALES_BOOK_PRINT_CSS, /body > div\.sales-book-print-target/)
})

test('periodHeader without a month or dates', () => {
  assert.deepEqual(periodHeader('083-084', '', '', ''), { year: '2083', month: '', from: '', to: '' })
})
