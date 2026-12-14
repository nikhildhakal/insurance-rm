// Single source of truth for how permissions are grouped in the role editor.
// Entry: 'permission name' or ['permission name', 'Label'].
// A permission may appear in several groups (same checkbox state).
// Permissions returned by the API but missing here show up under "Other".
export const PERMISSION_CATALOG = [
  { key: 'claims', title: 'Claims', groups: [
    { title: 'Claim Registration', perms: [['view claim', 'View Claim'], ['create claim', 'Register Claim'], 'edit claim', ['export claim', 'Export'], ['attach-policy claim', 'Attach Policy']] },
    { title: 'Surveyor Deputation', perms: [['view claim', 'View Claim'], 'withdraw claim', 'assign surveyor', 'add surveyor', ['in-house', 'In-house'], ['request clients documents', 'Request Customer Document']] },
    { title: 'Listed Surveyor', perms: [['reset password', 'Password Reset'], 'view surveyor', 'create surveyor', 'edit surveyor', 'delete surveyor', ['export surveyor', 'Export Surveyor List'], 'view in-house surveyor', 'create in-house surveyor', 'assign in-house surveyor', 'edit in-house surveyor', 'delete in-house surveyor'] },
    { title: 'Claim Status', perms: [['view-settled claim', 'View Settled Claim'], ['view-status claim', 'View Claim Status']] },
    { title: 'Claim Note', perms: [['view claim', 'View Claim'], ['create claim', 'Register Claim'], ['export claim', 'Export Claim'], 'view claim note'] },
    { title: 'Claim Comments', perms: ['view claim comment', 'create claim comment', 'edit claim comment', 'delete claim comment'] },
    { title: 'Deputation', perms: ['view deputation', 'create deputation'] },
  ] },
  { key: 'reports', title: 'Reports', groups: [
    { title: 'Received Reports', perms: [['current claim report', 'View Current Claim Report'], 'check report', 'view report', 'create report', 'edit report', 'delete report'] },
    { title: 'Processed Reports', perms: [['proceed claim report', 'View Proceed Claim Report']] },
    { title: 'Settled Reports', perms: [['view-settled claim', 'View Settled Claim']] },
    { title: 'Approved Reports', perms: [['export claim', 'Export'], 'view claim note', 'approve report', 'download discharge voucher', 'view approved reports', 'forward to finance', ['view signed dv', 'View Signed DV'], 'upload receipt'] },
    { title: 'Medical Data', perms: ['view medical data', 'create medical data', 'delete medical data'] },
  ] },
  { key: 'finance', title: 'Finance', groups: [
    { title: 'Discharge Voucher', perms: ['view discharge voucher', 'download discharge voucher', 'upload discharge voucher'] },
    { title: 'Forwarding', perms: ['forward to finance', ['view signed dv', 'View Signed DV'], 'view forwarded cases', 'upload receipt'] },
    { title: 'Accountant', perms: ['assign accountant'] },
  ] },
  { key: 'accounting', title: 'Accounting', groups: [
    { title: 'Accounting', perms: ['view accounting', 'create accounting', 'edit accounting', 'delete accounting'] },
    { title: 'Bank Reconciliation', perms: ['view bank reconciliation', 'manage bank reconciliation', 'close bank reconciliation'] },
  ] },
  { key: 'surveyor', title: 'Surveyor Section', groups: [
    { title: 'Surveyor Menus', perms: [['view general claims', 'General Claim'], ['view no claims', 'No Claim'], ['view submitted reports', 'Submitted Reports'], ['view surveyor profile', 'Profile'], ['view auto plus', 'Auto Plus'], ['view knock for knock', 'Knock for Knock']] },
  ] },
  { key: 'documents', title: 'Documents (DMS)', groups: [
    { title: 'Document Category', perms: ['view document category', 'create document category', 'edit document category', 'delete document category'] },
    { title: 'Document', perms: [['view_all document', 'View All Document'], 'view document', 'create document', 'edit document', 'comment document', 'share document', 'sign document', 'archive document', 'delete document', ['audit_trial document', 'Audit Trail Document'], ['view_archived document', 'View Archived Document'], ['view_deleted document', 'View Deleted Document']] },
    { title: 'Document Workflow', perms: [['view_all document workflow', 'View All Document Workflow'], 'view document workflow', 'create document workflow', 'edit document workflow', 'delete document workflow', 'manage document workflow'] },
    { title: 'File Request', perms: [['view_all file request', 'View All File Request'], 'view file request', 'create file request', 'edit file request', 'delete file request'] },
  ] },
  { key: 'masters', title: 'Masters & Underwriting', groups: [
    { title: 'Customer', perms: ['create client', 'edit client', 'delete client'] },
    { title: 'Customer KYC', perms: ['view client kyc', 'manage client kyc'] },
    { title: 'Customer Follow-Up', perms: ['view client follow-up', 'create client follow-up', 'edit client follow-up', 'delete client follow-up'] },
    { title: 'Agent', perms: ['view agent', 'create agent', 'edit agent', 'delete agent'] },
    { title: 'Product', perms: ['view product', 'manage product', 'manage branch sum insured limits'] },
    { title: 'Policy', perms: ['view policy', 'manage policy'] },
    { title: 'Reinsurance', perms: ['view reinsurance', 'manage reinsurance'] },
    { title: 'Workshop', perms: ['view workshop', 'manage workshop', 'manage surveyor rating'] },
  ] },
  { key: 'settings', title: 'Settings', groups: [
    { title: 'System Settings', perms: ['manage site settings', 'manage underwriting settings', 'manage lookup types'] },
    { title: 'Department Settings', perms: ['view department lookup settings', 'add department setting', 'edit department setting', 'delete department setting'] },
  ] },
  { key: 'pms', title: 'Portfolio Management System (PMS)', groups: [
    { title: 'PMS Menu', perms: [
      ['view pms stocks of the day', 'Stocks of the Day'],
      ['view pms vpoc analysis', 'VPOC Analysis'],
      ['view pms admin trading', 'Admin Trading'],
      ['view pms backtest trend', 'Backtest Trend'],
      ['view pms price volume short', 'Price Volume Short'],
      ['view pms recurring high low history', 'Recurring High/Low History'],
    ] },
  ] },
  { key: 'security', title: 'Fraud & Compliance', groups: [
    { title: 'Fraud', perms: ['view fraud reports', 'manage blacklist'] },
    { title: 'Compliance', perms: ['search pan', 'approve registration'] },
  ] },
  { key: 'admin', title: 'Administration', groups: [
    { title: 'Role', perms: ['view role', 'create role', 'edit role', 'delete role'] },
    { title: 'User', perms: ['view user', 'create user', 'edit user', 'delete user'] },
    { title: 'Dashboards', perms: [['view dashboard', 'Admin / Management Dashboard'], ['view surveyor dashboard', 'Surveyor Dashboard']] },
    { title: 'System', perms: ['view logs', 'backup database', 'view market search'] },
  ] },
]

export const permissionLabel = (name) =>
  name.replace(/view[_-]all/gi, 'View All').replace(/\bclient\b/gi, 'customer').split(' ')
    .map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ')
