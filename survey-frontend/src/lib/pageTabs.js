import { VOUCHER_FORMS } from './voucherForms.js'

// Menu pages (outside Underwriting) that open as internal tabs.
const LABELS = {
  '/claims': 'Claim Registration',
  '/surveyor-deputation': 'Surveyor Deputation',
  '/surveyor-list': 'Listed Surveyor',
  '/current-reports': 'Received Reports',
  '/medical-data': 'Medical Data',
  '/settled-claims': 'Settled Claims',
  '/dv-voucher': 'Discharge Voucher',
  '/claim-note': 'Claim Note',
  '/claim-status': 'Claim Status',
  '/policy-level-flags': 'Policy-Level Red Flags',
  '/accident-level-flags': 'Accident-Level Fraud Detection',
  '/document-level-flags': 'Document Fraud Detection',
  '/repair-garage-flags': 'Repair Garage Fraud Detection',
  '/miscellaneous-analytics-flags': 'Miscellaneous Analytics',
  '/underwriting/reinsurance-dashboard': 'Reinsurance Dashboard',
  '/underwriting/reinsurance': 'Reinsurance & Broker Management',
  '/underwriting/reinsurance-settings': 'Treaty Setup',
  '/underwriting/reinsurance-share-distribution': 'Share Distribution',
  '/underwriting/reinsurance-distribution': 'Distribution',
  '/underwriting/reinsurance-calculation': 'Reinsurance Calculation',
  '/underwriting/inward-facultative': 'Inward Facultative',
  '/accounting/dashboard': 'Accounting Dashboard',
  '/accounting/bank-accounts': 'Bank accounts',
  '/accounting/bank-reconciliation': 'Bank reconciliation',
  '/accounting/sub-types': 'Ledger Groups',
  '/accounting/chart-of-accounts': 'Chart of Accounts',
  '/accounting/transaction-types': 'Transaction Types',
  '/accounting/head-mapping': 'Voucher Head Mapping',
  ...Object.fromEntries(Object.values(VOUCHER_FORMS).map(form => [form.path, form.label])),
  '/accounting/transactions': 'Manage Transactions',
  '/accounting/ledger-report': 'Ledger Report',
  '/accounting/group-summary': 'Ledger Group Summary',
  '/accounting/trial-balance': 'Trial Balance',
  '/underwriting/commission-payment': 'Agency Commission Payment',
  '/hr/dashboard': 'HR Dashboard',
  '/hr/employees': 'Employees',
  '/hr/leaves': 'Leaves',
  '/hr/my-attendance': 'My Attendance',
  '/hr/attendance/daily': 'Daily Attendance',
  '/hr/attendance/monthly': 'Monthly Attendance',
  '/hr/attendance/manage': 'Update Attendance',
  '/hr/logbook': 'Vehicle Logbook',
  '/hr/trainings': 'Trainings',
  '/hr/trainers': 'Trainers',
  '/hr/settings': 'HR Settings',
  '/hr/core/promotions': 'Promotions',
  '/hr/core/awards': 'Awards',
  '/hr/core/transfers': 'Transfers',
  '/hr/core/resignations': 'Resignations',
  '/hr/core/complaints': 'Complaints',
  '/hr/core/warnings': 'Warnings',
  '/hr/core/terminations': 'Terminations',
  '/hr/core/travels': 'Travels',
  '/docs': 'Document Dashboard',
  '/docs/categories': 'Document Categories',
  '/docs/memos': 'Memos',
  '/docs/documents': 'All Documents',
  '/docs/my-documents': 'My Documents',
  '/docs/workflow-setup': 'Create Workflow',
  '/docs/workflows': 'Workflows',
  '/docs/my-workflows': 'My Workflows',
  '/docs/file-requests/create': 'Create File Request',
  '/docs/file-requests': 'File Requests',
  '/docs/my-file-requests': 'My File Requests',
  '/docs/audit-trails': 'Audit Trail',
  '/docs/archived-documents': 'Archived Documents',
  '/docs/deleted-documents': 'Removed Documents',
}

// Sub-routes that stay inside their list page's tab.
const ALIASES = {
  // Old Create Transaction page (the router redirects it to the journal voucher form).
  '/accounting/transactions/create': VOUCHER_FORMS['journal-voucher'].path,
  // Customer/Vendors page was removed (vouchers no longer take a payee).
  '/accounting/vendors': '/accounting/dashboard',
  // Customer and Agent statements were replaced by the ledger report.
  '/accounting/client-statement': '/accounting/ledger-report',
  '/accounting/agent-statement': '/accounting/ledger-report',
  '/underwriting/reinsurance-share-distribution/create': '/underwriting/reinsurance-share-distribution',
}

// `?mode=` values that get a tab of their own.
const MODE_TABS = {
  '/current-reports': { forwarded: 'Processed Reports', approved: 'Approved Reports' },
}

export function pageTabFor({ path, query = {} }) {
  const page = ALIASES[path] || path
  if (!Object.hasOwn(LABELS, page)) return null
  const modes = MODE_TABS[page]
  if (modes && Object.hasOwn(modes, query.mode)) {
    return { id: `${page}?mode=${query.mode}`, page, label: modes[query.mode] }
  }
  return { id: page, page, label: LABELS[page] }
}
