import test from 'node:test'
import assert from 'node:assert/strict'
import { createPinia, setActivePinia } from 'pinia'
import { permissionsForPath } from '../config/routePermissions.js'
import { useTabsStore } from '../stores/tabs.js'
import { PERMISSION_CATALOG } from '../config/permissionCatalog.js'

test('menu-gated pages also require a permission by direct URL', () => {
  for (const path of [
    '/underwriting/settings',
    '/underwriting/set-lookups',
    '/underwriting/fiscal-years',
    '/underwriting/reinsurance-settings',
    '/underwriting/reinsurance-calculation',
    '/underwriting/clients/5/manage',
    '/roles/edit/3',
    '/dynamic-summary-report',
    '/client-follow-up',
  ]) assert.ok(permissionsForPath(path)?.length, `${path} is unguarded`)
})

test('tabs survive for the same user and are dropped for another', () => {
  setActivePinia(createPinia())
  const tabs = useTabsStore()
  tabs.setOwner(1)
  tabs.openTab({ path: '/underwriting/policy', label: 'Policy Management' })
  tabs.setOwner(1)
  assert.equal(tabs.tabs.length, 1)
  tabs.setOwner(2)
  assert.equal(tabs.tabs.length, 0)
  assert.equal(tabs.activeTabId, null)
})

test('each PMS page has its own permission, listed in the role editor', () => {
  const pages = ['stocks-of-the-day', 'vpoc-buy', 'admin-trading', 'backtest-trend', 'price-volume-short', 'recurring-high-low-signal-history']
  const required = pages.map((page) => permissionsForPath(`/pms/${page}`)?.join())
  assert.equal(new Set(required).size, pages.length)
  const module = PERMISSION_CATALOG.find((m) => m.key === 'pms')
  assert.deepEqual(module.groups.flatMap((g) => g.perms.map((p) => p[0])).sort(), [...required].sort())
})
