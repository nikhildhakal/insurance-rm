import { test, expect } from '@playwright/test'

const view = 'view bank reconciliation',
  manage = 'manage bank reconciliation',
  close = 'close bank reconciliation'
const account = {
  id: 1,
  chart_of_account_id: 1,
  nickname: 'Operating account',
  account_number: '001',
  currency: 'NPR',
  is_active: true,
  reconciliation_start_date: '2026-01-01',
  opening_balance: '0.00',
  statements_count: 1,
  chart_of_account: { id: 1, code: 'C1', account_name: 'Operating ledger' },
}

async function mockApi(page, permissions = [view, manage, close]) {
  const writes = []
  const state = {
    id: 1,
    bank_account_id: 1,
    bank_account: account,
    period_start: '2026-01-01',
    period_end: '2026-01-31',
    opening_balance: '0.00',
    closing_balance: '100.00',
    status: 'draft',
    source_file_name: null,
    lines: [
      {
        id: 1,
        transaction_date: '2026-01-10',
        reference: 'REF1',
        description: 'Client deposit',
        amount: '100.00',
        source_type: 'manual',
        match_groups: [],
        excluded_at: null,
      },
    ],
    match_groups: [],
    events: [],
  }
  const ledger = {
    id: 10,
    chart_of_account_id: 1,
    debit_amount: '100.00',
    credit_amount: null,
    general_ledger: 'REF1',
    transaction_entry: { voucher_no: 'TX-20260110-0001', transaction_date: '2026-01-10' },
  }
  await page.route('**/api/**', async (route) => {
    const request = route.request(),
      path = new URL(request.url()).pathname,
      method = request.method()
    const json = (data) => route.fulfill({ json: data })
    if (path === '/api/user')
      return json({
        id: 1,
        name: 'Test accountant',
        registration_status: 'approved',
        role: 'accountant',
        roles: [{ name: 'accountant', permissions }],
        permissions,
      })
    if (path === '/api/subs-check') return json({ status: 'active', showWarning: false })
    if (path === '/api/accounting/bank-accounts/options')
      return json({
        accounts: [account.chart_of_account, { id: 2, code: 'B1', account_name: 'Fees' }],
        eligible_accounts: [],
        vendors: [{ id: 1, name: 'Bank vendor' }],
        transaction_types: [{ id: 1, name: 'Journal' }],
      })
    if (path === '/api/accounting/bank-accounts') return json([account])
    if (path === '/api/accounting/bank-statements' && method === 'GET')
      return json({ data: [state], last_page: 1 })
    if (path === '/api/accounting/bank-statements/1' && method === 'GET')
      return json({
        statement: state,
        summary: {
          book_balance: '100.00',
          outstanding_total: state.match_groups.length ? '0.00' : '100.00',
          adjusted_statement_balance: state.match_groups.length ? '100.00' : '200.00',
          difference: state.match_groups.length ? '0.00' : '100.00',
          statement_difference: '0.00',
          outstanding: [],
        },
        ledger: state.match_groups.length ? [] : [ledger],
        suggestions: [
          {
            statement_line_id: 1,
            candidates: [{ transaction_id: 10, reference_match: true, days_apart: 0 }],
          },
        ],
      })
    if (path.endsWith('/matches') && method === 'POST') {
      writes.push({ path, body: request.postDataJSON() })
      const group = {
        id: 1,
        status: 'active',
        match_method: 'manual',
        statement_lines: [state.lines[0]],
        transactions: [ledger],
      }
      state.match_groups = [group]
      state.lines[0] = { ...state.lines[0], match_groups: [{ id: 1, status: 'active' }] }
      state.status = 'reconciling'
      return json(group)
    }
    if (path.endsWith('/close') && method === 'POST') {
      writes.push({ path })
      state.status = 'closed'
      return json(state)
    }
    if (path.endsWith('/lines') && method === 'POST') {
      const body = request.postDataJSON()
      writes.push({ path, body })
      const line = { ...body, id: 2, source_type: 'manual', match_groups: [], excluded_at: null }
      state.lines.push(line)
      return json(line)
    }
    // No test request may reach the real API.
    return json({ data: [], total: 0, unread_count: 0 })
  })
  await page.route('**/sanctum/csrf-cookie', (route) => route.fulfill({ status: 204 }))
  return writes
}

test('account screen renders mapping and locks established identity', async ({ page }) => {
  const errors = []
  page.on('pageerror', (e) => errors.push(e.message))
  await mockApi(page)
  await page.goto('/accounting/bank-accounts')
  await expect(page.getByRole('heading', { name: 'Bank accounts', exact: true })).toBeVisible()
  await expect(page.getByRole('cell', { name: 'Operating account', exact: true })).toBeVisible()
  await expect(page.getByRole('cell', { name: '001', exact: true })).toBeVisible()
  await page.getByRole('button', { name: 'Edit', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Edit bank account', exact: true })).toBeVisible()
  await expect(page.getByLabel('Bank institution')).toHaveCount(0)
  await expect(
    page.getByText('Statements exist. Account number, ledger mapping and the opening baseline are locked.'),
  ).toBeVisible()
  expect(errors).toEqual([])
})

test('selects matching lines and closes a reconciled statement', async ({ page }) => {
  const errors = []
  page.on('pageerror', (e) => errors.push(e.message))
  const writes = await mockApi(page)
  await page.goto('/accounting/bank-reconciliation?account=1')
  await expect(
    page.getByRole('heading', { name: 'Bank reconciliation', exact: true }),
  ).toBeVisible()
  await page.getByRole('checkbox', { name: 'Select statement line 1', exact: true }).check()
  await page.getByRole('checkbox', { name: 'Select ledger line 10', exact: true }).check()
  await page.getByRole('button', { name: 'Match selected lines', exact: true }).click()
  await expect(page.getByText('Match #1 · manual', { exact: true })).toBeVisible()
  expect(writes[0].body).toEqual({
    statement_line_ids: [1],
    transaction_ids: [10],
    method: 'manual',
  })
  await page.getByRole('button', { name: 'Close period', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Close statement', exact: true })).toBeVisible()
  await page.getByRole('button', { name: 'Confirm', exact: true }).click()
  await expect(page.getByRole('button', { name: 'Reopen', exact: true })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Match selected lines', exact: true })).toHaveCount(
    0,
  )
  expect(errors).toEqual([])
})

test('view-only access hides changes and close controls on mobile', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 })
  await mockApi(page, [view])
  await page.goto('/accounting/bank-reconciliation')
  await expect(page.getByText('Client deposit', { exact: true })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Close period', exact: true })).toHaveCount(0)
  await expect(page.getByRole('button', { name: 'Add manual line', exact: true })).toHaveCount(0)
  await expect(page.getByRole('button', { name: 'Match selected lines', exact: true })).toHaveCount(
    0,
  )
})
