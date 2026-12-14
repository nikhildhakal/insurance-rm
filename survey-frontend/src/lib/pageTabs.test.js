import test from 'node:test'
import assert from 'node:assert/strict'
import { createPinia, setActivePinia } from 'pinia'
import { pageTabFor } from './pageTabs.js'
import { useTabsStore } from '../stores/tabs.js'

test('received and processed reports get separate tabs', () => {
  assert.equal(pageTabFor({ path: '/current-reports' }).id, '/current-reports')
  assert.equal(pageTabFor({ path: '/current-reports', query: { claim_id: '4' } }).id, '/current-reports')
  assert.equal(pageTabFor({ path: '/current-reports', query: { mode: 'forwarded' } }).label, 'Processed Reports')
})

test('query changes and sub-routes stay in the same tab', () => {
  assert.equal(pageTabFor({ path: '/surveyor-deputation', query: { mode: 'withdrawn' } }).id, '/surveyor-deputation')
  assert.equal(
    pageTabFor({ path: '/underwriting/reinsurance-share-distribution/create' }).id,
    '/underwriting/reinsurance-share-distribution',
  )
})

test('detail pages are not tabs', () => {
  assert.equal(pageTabFor({ path: '/claim-note/7' }), null)
  assert.equal(pageTabFor({ path: 'constructor' }), null)
})

test('a tab keeps its id while its path follows the query', () => {
  setActivePinia(createPinia())
  const tabs = useTabsStore()
  tabs.openTab({ id: '/surveyor-deputation', path: '/surveyor-deputation', label: 'Surveyor Deputation' })
  tabs.openTab({ id: '/surveyor-deputation', path: '/surveyor-deputation?mode=withdrawn', label: 'Surveyor Deputation' })
  assert.equal(tabs.tabs.length, 1)
  assert.equal(tabs.activeTab.path, '/surveyor-deputation?mode=withdrawn')
})

test('accounting, HRM and Core HR menu pages open as tabs', () => {
  assert.equal(pageTabFor({ path: '/accounting/transactions' }).label, 'Manage Transactions')
  assert.equal(pageTabFor({ path: '/accounting/vouchers/payment', query: { id: '3' } }).id, '/accounting/vouchers/payment')
  assert.equal(pageTabFor({ path: '/accounting/vouchers/bank-receipt' }).label, 'Bank Receipt Voucher')
  assert.equal(pageTabFor({ path: '/accounting/vouchers/journal' }).label, 'Journal Voucher')
  assert.equal(pageTabFor({ path: '/accounting/ledger-report' }).label, 'Ledger Report')
  // The Customer/Vendors page was removed; old tabs open the accounting dashboard.
  assert.equal(pageTabFor({ path: '/accounting/vendors' }).id, '/accounting/dashboard')
  // Tabs saved before the statements were replaced open the ledger report.
  assert.equal(pageTabFor({ path: '/accounting/client-statement' }).id, '/accounting/ledger-report')
  assert.equal(pageTabFor({ path: '/accounting/agent-statement' }).id, '/accounting/ledger-report')
  // Tabs saved before the Create Voucher menu still open as the journal tab.
  assert.equal(pageTabFor({ path: '/accounting/transactions/create', query: { id: '3' } }).id, '/accounting/vouchers/journal')
  assert.equal(pageTabFor({ path: '/hr/leaves', query: { tab: 'balances' } }).id, '/hr/leaves')
  assert.equal(pageTabFor({ path: '/hr/core/awards' }).label, 'Awards')
  assert.equal(pageTabFor({ path: '/hr/employees/7/profile' }), null)
  assert.equal(pageTabFor({ path: '/docs/memos', query: { box: 'draft' } }).label, 'Memos')
  assert.equal(pageTabFor({ path: '/docs/memos/abc' }), null)
})
