import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useUiStore } from '../stores/ui'
import NProgress from 'nprogress'
import 'nprogress/nprogress.css'
import { useSubscriptionStore } from '@/stores/subscription'

const DvUpload = () => import('@/views/dv/Upload.vue')
const MobileCameraHome = () => import('@/views/mobile/CameraHome.vue')
const MobileCameraReview = () => import('@/views/mobile/CameraReview.vue')

import { hasPermission, isSuperAdmin } from '@/lib/permissions'
import { permissionsForPath } from '@/config/routePermissions'
import { VOUCHER_FORMS } from '@/lib/voucherForms'
const APP_NAME = import.meta.env.VITE_APP_NAME || 'App'
const Workspace = () => import('@/layouts/Workspace.vue')
const routes = [
  {
    path: '/subscription',
    component: () => import('@/components/dashboard/Subscription.vue'),
    meta: { auth: true, title: 'Subscription' },
  },
  {
    path: '/agents',
    component: Workspace,
    meta: { auth: true, title: 'Agency Management', flushMain: true },
  },
  {
    path: '/add-agents',
    component: Workspace,
    meta: { auth: true, title: 'Agency Management', flushMain: true },
  },
  {
    path: '/technicians',
    component: Workspace,
    meta: { auth: true, title: 'Technician Management', flushMain: true },
  },
  {
    path: '/add-technicians',
    component: Workspace,
    meta: { auth: true, title: 'Technician Management', flushMain: true },
  },
  {
    path: '/products',
    component: Workspace,
    meta: { auth: true, title: 'Product Management', flushMain: true },
  },
  {
    path: '/add-products',
    component: Workspace,
    meta: { auth: true, title: 'Product Management', flushMain: true },
  },
  {
    path: '/underwriting-settings',
    component: Workspace,
    meta: { auth: true, title: 'Underwriting Settings', flushMain: true },
  },
  {
    path: '/underwriting/settings',
    component: Workspace,
    meta: { auth: true, title: 'Settings', flushMain: true },
  },
  {
    path: '/underwriting/formatting-settings',
    redirect: '/company-settings',
  },
  {
    path: '/company-settings',
    component: Workspace,
    meta: { auth: true, title: 'Company Settings', flushMain: true, permission: 'manage site settings' },
  },
  {
    path: '/company-settings/schedule-language',
    component: Workspace,
    meta: { auth: true, title: 'Schedule Language', flushMain: true, permission: 'manage site settings' },
  },

  {
    path: '/underwriting/set-lookups',
    component: Workspace,
    meta: { auth: true, title: 'Set Lookups', flushMain: true },
  },
  {
    path: '/underwriting/classwise-vat',
    component: Workspace,
    meta: { auth: true, title: 'Classwise VAT Setup', flushMain: true },
  },
  {
    path: '/underwriting/fiscal-years',
    component: Workspace,
    meta: { auth: true, title: 'Fiscal Year Management', flushMain: true },
  },
  {
    path: '/underwriting/quarters',
    component: Workspace,
    meta: { auth: true, title: 'Quarter Management', flushMain: true },
  },
  {
    path: '/underwriting/clients/:clientId/manage',
    component: Workspace,
    meta: { auth: true, title: 'Customer Kyc Manage', flushMain: true },
  },
  {
    path: '/underwriting/policy',
    component: Workspace,
    meta: { auth: true, title: 'Policy Management', flushMain: true },
  },
  {
    path: '/underwriting/policy-expiry',
    component: Workspace,
    meta: { auth: true, title: 'Policy Expiry Tracking', flushMain: true },
  },
  {
    path: '/underwriting/policy-approvals',
    component: Workspace,
    meta: { superAdminOnly: true, auth: true, title: 'Policy Approvals', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/tax-invoices',
    component: Workspace,
    meta: { auth: true, title: 'Tax Invoices', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/deposit-collection',
    component: Workspace,
    meta: { auth: true, title: 'Deposit Collection', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/credit-note',
    component: Workspace,
    meta: { auth: true, title: 'Credit Note', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/ird-sales-report',
    component: Workspace,
    meta: { auth: true, title: 'IRD VAT Sales Report', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/sales-book',
    component: Workspace,
    meta: { auth: true, title: 'Sales Book', flushMain: true },
  },
  {
    path: '/underwriting/premium-collection/premium-collection',
    component: Workspace,
    meta: { auth: true, title: 'Premium Collection', flushMain: true },
  },
  {
    path: '/underwriting/policy/create/:productCode',
    component: Workspace,
    meta: { auth: true, title: 'Create Policy', flushMain: true },
  },

  {
    path: '/underwriting/clients/:clientId/policy',
    component: Workspace,
    meta: { auth: true, title: 'Customer Policy Manage', flushMain: true },
  },
  {
    path: '/underwriting/clients/:clientId/policy/:productCode',
    component: Workspace,
    meta: { auth: true, title: 'Customer Policy Management', flushMain: true },
  },
  {
    path: '/underwriting/reinsurance-dashboard',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Reinsurance Dashboard' },
  },
  {
    path: '/underwriting/reinsurance',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Reinsurance & Broker Management' },
  },
  {
    path: '/underwriting/reinsurance-settings',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Treaty Setup' },
  },
  {
    path: '/underwriting/reinsurance-share-distribution',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Share Distribution' },
  },
  {
    path: '/underwriting/reinsurance-share-distribution/create',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Add Share Distribution' },
  },
  {
    path: '/underwriting/reinsurance-distribution',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Distribution' },
  },
  {
    path: '/underwriting/reinsurance-calculation',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Reinsurance Calculation' },
  },
  {
    path: '/underwriting/inward-facultative',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Inward Facultative' },
  },
  {
    path: '/underwriting/inward-facultative/create',
    component: () => import('@/views/underwriting/InwardFacultativeCreate.vue'),
    meta: { auth: true, title: 'New Inward Policy' },
  },
  {
    path: '/clients/:clientId/kyc',
    component: () => import('@/views/kyc/ClientKyc.vue'),
    meta: { auth: true, title: 'Customer KYC' },
  },
  {
    path: '/underwriting/kyc',
    component: Workspace,
    meta: { auth: true, title: 'Customer Management', flushMain: true },
  },
  {
    path: '/underwriting/banks',
    component: Workspace,
    meta: { auth: true, title: 'Bank Management', flushMain: true },
  },
  {
    path: '/underwriting/branches',
    component: Workspace,
    meta: { auth: true, title: 'Branch Management', flushMain: true },
  },
  {
    path: '/underwriting/branch-class-sum-insured-limits',
    component: Workspace,
    meta: {
      auth: true,
      permission: 'manage branch sum insured limits',
      title: 'Sum Insured Limits',
      flushMain: true,
    },
  },
  {
    path: '/underwriting/currency-exchanges',
    component: Workspace,
    meta: { auth: true, title: 'Currency & Exchange Rates', flushMain: true },
  },
  {
    path: '/underwriting/field-officers',
    component: Workspace,
    meta: { auth: true, title: 'Field Officer Management', flushMain: true },
  },
  {
    path: '/hr/dashboard',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'HR Dashboard', permission: ['view employees'] },
  },
  {
    path: '/hr/employees',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Employees', permission: ['view employees'] },
  },
  {
    path: '/hr/employees/create',
    component: () => import('@/views/hr/EmployeeForm.vue'),
    meta: { auth: true, title: 'Add Employee', permission: ['manage employees'] },
  },
  {
    path: '/hr/employees/:id(\\d+)/profile',
    component: () => import('@/views/hr/employees/profile/EmployeeProfile.vue'),
    meta: { auth: true, title: 'Employee Profile', permission: ['view employees'] },
  },
  // The signed-in employee's own profile (read-only unless they can manage employees).
  {
    path: '/hr/my-profile',
    component: () => import('@/views/hr/employees/profile/EmployeeProfile.vue'),
    meta: { auth: true, title: 'My Profile', permission: ['view own employee profile', 'view employees'] },
  },
  // The signed-in employee's own attendance: check in / out with camera photo and location.
  {
    path: '/hr/my-attendance',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'My Attendance', permission: ['clock attendance'] },
  },
  {
    path: '/hr/attendance/daily',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Daily Attendance', permission: ['view attendances'] },
  },
  {
    path: '/hr/attendance/monthly',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Monthly Attendance', permission: ['view attendances'] },
  },
  {
    path: '/hr/attendance/manage',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Update Attendance', permission: ['manage attendances'] },
  },
  // Editing moved to the profile; keep old links working.
  { path: '/hr/employees/:id(\\d+)/edit', redirect: to => `/hr/employees/${to.params.id}/profile` },
  {
    path: '/hr/leaves',
    component: Workspace,
    // Incharges without HR permissions reach it too (see allowLeaveApprover in the guard).
    meta: { flushMain: true, auth: true, title: 'Leaves', permission: ['view leaves', 'approve leaves'], allowLeaveApprover: true },
  },
  {
    path: '/hr/settings',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'HR Settings', permission: ['manage hr settings'] },
  },
  // The vehicle logbook reuses the Core HR record page.
  {
    path: '/hr/logbook',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Vehicle Logbook', resource: 'logbooks', permission: ['view logbooks', 'manage logbooks'] },
  },
  {
    path: '/hr/trainings',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Trainings', permission: ['view trainings', 'manage trainings'] },
  },
  {
    path: '/hr/trainers',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Trainers', permission: ['view trainers', 'manage trainers'] },
  },
  // Core HR record pages share one component; meta.resource picks the record type.
  ...[
    ['promotions', 'Promotions'], ['awards', 'Awards'], ['transfers', 'Transfers'], ['resignations', 'Resignations'],
    ['complaints', 'Complaints'], ['warnings', 'Warnings'], ['terminations', 'Terminations'],
    ['travels', 'Travels'],
  ].map(([resource, title]) => ({
    path: `/hr/core/${resource}`,
    component: Workspace,
    meta: { flushMain: true, auth: true, title, resource, permission: [`view ${resource}`, `manage ${resource}`] },
  })),
  {
    path: '/accounting/dashboard',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Dashboard' },
  },
  {
    path: '/accounting/bank-accounts',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Bank accounts' },
  },
  {
    path: '/accounting/bank-reconciliation',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Bank reconciliation' },
  },
  {
    path: '/accounting/sub-types',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Ledger Groups' },
  },
  {
    path: '/accounting/transaction-types',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Transaction Types' },
  },
  {
    path: '/accounting/head-mapping',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Voucher Head Mapping' },
  },
  {
    path: '/accounting/chart-of-accounts',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Chart of Accounts' },
  },
  // Customer/Vendors page was removed; vouchers no longer take a payee.
  { path: '/accounting/vendors', redirect: '/accounting/dashboard' },
  {
    path: '/accounting/transactions',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Transactions' },
  },
  {
    path: '/accounting/ledger-report',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Ledger Report' },
  },
  {
    path: '/accounting/group-summary',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Ledger Group Summary' },
  },
  {
    path: '/accounting/trial-balance',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Trial Balance' },
  },
  {
    path: '/underwriting/commission-payment',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Agency Commission Payment' },
  },
  { path: '/accounting/commission-payment', redirect: '/underwriting/commission-payment' },
  // Replaced by the ledger report.
  { path: '/accounting/client-statement', redirect: '/accounting/ledger-report' },
  { path: '/accounting/agent-statement', redirect: '/accounting/ledger-report' },
  ...Object.values(VOUCHER_FORMS).map(form => ({
    path: form.path,
    component: Workspace,
    meta: { flushMain: true, auth: true, title: form.label },
  })),
  {
    // Old Create Transaction link; edit links carry ?id=.
    path: '/accounting/transactions/create',
    redirect: to => ({ path: VOUCHER_FORMS['journal-voucher'].path, query: to.query }),
  },
  {
    path: '/templates/schedule-form',
    name: 'MotorcycleInsuranceSchedule',
    component: () => import('@/views/underwriting/MotorcycleInsuranceScheduleView.vue'),
    meta: { title: 'Motorcycle Insurance Schedule', auth: true },
  },
  {
    path: '/templates/schedule-4',
    name: 'Schedule4',
    component: () => import('@/views/underwriting/Schedule4View.vue'),
    meta: { title: 'Schedule 4', auth: true },
  },
  {
    path: '/templates/schedule-5',
    name: 'Schedule5',
    component: () => import('@/views/underwriting/Schedule5View.vue'),
    meta: { title: 'Schedule 5', auth: true },
  },
  {
    path: '/templates/schedule-6',
    name: 'Schedule6',
    component: () => import('@/views/underwriting/Schedule6View.vue'),
    meta: { title: 'Schedule 6', auth: true },
  },
  {
    path: '/templates/tax-invoice',
    name: 'TaxInvoice',
    component: () => import('@/views/underwriting/TaxInvoiceView.vue'),
    meta: { title: 'Tax Invoice', auth: true },
  },
  {
    path: '/templates/insurance-rates',
    name: 'InsuranceRates',
    component: () => import('@/views/underwriting/InsuranceRatesView.vue'),
    meta: { title: 'Insurance Rates', auth: true },
  },

  { path: '/login', component: () => import('../views/auth/Login.vue'), meta: { title: 'Login' } },
  {
    path: '/register',
    component: () => import('../views/auth/Register.vue'),
    meta: { title: 'Register' },
  },
  {
    path: '/registration-status',
    component: () => import('../views/auth/RegistrationStatus.vue'),
    meta: { auth: true, title: 'Registration Status' },
  },
  {
    path: '/forgot-password',
    component: () => import('../views/auth/ForgotPassword.vue'),
    meta: { title: 'Forgot Password' },
  },
  {
    path: '/reset-password/:token',
    component: () => import('../views/auth/ResetPassword.vue'),
    meta: { title: 'Reset Password' },
  },
  {
    path: '/dashboard',
    component: () => import('../views/Dashboard.vue'),
    meta: { auth: true, title: 'Dashboard' },
  },
  {
    path: '/surveys',
    component: () => import('../views/surveys/Index.vue'),
    meta: { auth: true, title: 'Surveys' },
  },
  {
    path: '/surveys/create',
    component: () => import('../views/surveys/Create.vue'),
    meta: { auth: true, title: 'Create Survey' },
  },
  {
    path: '/surveys/:id',
    component: () => import('../views/surveys/Show.vue'),
    meta: { auth: true, title: 'Survey Details' },
  },
  {
    path: '/table',
    component: () => import('../views/TableView.vue'),
    meta: { auth: true, title: 'Table View' },
  },
  {
    path: '/claim-note',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Claim Notes' },
  },
  {
    path: '/claim-note/:id',
    component: () => import('../views/ClaimNote.vue'),
    meta: { auth: true, title: 'Claim Note' },
  },
  {
    path: '/claims/:id/note',
    component: () => import('../views/ClaimNote.vue'),
    meta: { auth: true, title: 'Claim Note' },
  },
  {
    path: '/forwarded-cases',
    component: () => import('../views/ForwardedCases.vue'),
    meta: { auth: true, title: 'Forwarded Cases' },
  },
  {
    path: '/edit',
    name: 'EditProfile',
    component: () => import('@/components/account/EditProfile.vue'),
    meta: { title: 'Edit Profile' },
  },
  {
    path: '/site-settings',
    name: 'SiteSettings',
    component: () => import('@/components/account/SiteSettings.vue'),
    meta: { title: 'Site Settings', auth: true, permission: 'manage site settings' },
  },
  {
    path: '/manage',
    name: 'ManageUser',
    component: () => import('@/components/account/ManageUser.vue'),
    meta: { title: 'Manage User' },
  },

  {
    path: '/backup-data',
    name: 'BackupDatabase',
    component: () => import('@/components/backup/BackupDatabase.vue'),
    meta: { title: 'Backup Data' },
  },
  {
    path: '/manage/roles',
    name: 'ManageRole',
    component: () => import('@/components/account/ManageRole.vue'),
    meta: { title: 'Manage Roles & Permissions' },
  },
  {
    path: '/roles/edit/:id',
    name: 'EditRole',
    component: () => import('@/components/account/EditRole.vue'),
    meta: { title: 'Edit Role' },
  },
  {
    path: '/surveyor-profile',
    name: 'SurveyorProfile',
    component: () => import('@/components/account/SurveyorProfile.vue'),
    meta: { title: 'License / Company Profile' },
  },
  {
    path: '/surveyor-list',
    name: 'SurveyorList',
    component: Workspace,
    meta: { flushMain: true, title: 'Surveyor List' },
  },

  {
    path: '/claims',
    name: 'Claims',
    component: Workspace,
    meta: { flushMain: true, title: 'Registered Claims' },
  },
  {
    path: '/surveyor-deputation',
    name: 'SurveyorDeputation',
    component: Workspace,
    meta: { flushMain: true, title: 'Surveyor Deputation' },
  },
  {
    path: '/policy-level-flags',
    name: 'PolicyLevelFlag',
    component: Workspace,
    meta: { flushMain: true, title: 'Policy Level Red Flags' },
  },
  {
    path: '/accident-level-flags',
    name: 'AccidentLevelFlag',
    component: Workspace,
    meta: { flushMain: true, title: 'Accident Level Fraud Detection' },
  },
  {
    path: '/document-level-flags',
    name: 'DocumentLevelFlag',
    component: Workspace,
    meta: { flushMain: true, title: 'Document Level Fraud Detection' },
  },
  {
    path: '/repair-garage-flags',
    name: 'RepairGarageFlag',
    component: Workspace,
    meta: { flushMain: true, title: 'Repair Garage Fraud Detection' },
  },
  {
    path: '/miscellaneous-analytics-flags',
    name: 'MiscellaneousAnalyticsFlags',
    component: Workspace,
    meta: { flushMain: true, title: 'Miscellaneous Fraud Analytics' },
  },
  {
    path: '/market',
    name: 'WorkshopSearch',
    component: () => import('@/components/reports/WorkshopSearch.vue'),
    meta: { title: 'Market History' },
  },
  {
    path: '/current-reports',
    name: 'CurrentReports',
    component: Workspace,
    meta: { flushMain: true, title: 'Current Report' },
  },

  {
    path: '/medical-data',
    name: 'MedicalData',
    component: Workspace,
    meta: { flushMain: true, title: 'Medical Data', auth: true },
  },
  {
    path: '/check-report/:id',
    name: 'CheckReport',
    component: () => import('@/views/GeneralClaims/CheckReport.vue'),
    meta: { title: 'Check Report', auth: true },
  },
  {
    path: '/client-follow-up',
    name: 'ClientFollowUp',
    component: () => import('@/views/GeneralClaims/ClientFollowUp.vue'),
    meta: { title: 'Customer Follow Up', auth: true },
  },
  {
    path: '/dynamic-summary-report',
    name: 'DynamicSummaryReport',
    component: () => import('@/components/reports/DynamicSummaryReport.vue'),
    meta: { title: 'Dynamic Summary Report', auth: true },
  },
  { path: '/', redirect: '/dashboard' },

  {
    path: '/general-claims',
    component: () => import('@/views/GeneralClaims/CurrentClients.vue'),
    meta: { auth: true, title: 'General Claims' },
  },
  {
    path: '/submitted-reports',
    component: () => import('@/views/GeneralClaims/SubmittedReports.vue'),
    meta: { auth: true, title: 'Submitted Reports' },
  },
  {
    path: '/create/clients',
    component: () => import('@/views/GeneralClaims/AddSurvey.vue'),
    meta: { auth: true, title: 'Create Customers' },
  },
  { path: '/no-claims', redirect: '/general-claims?type=no_claims' },
  {
    path: '/add-no-claims',
    component: () => import('@/views/GeneralClaims/AddNoClaim.vue'),
    meta: { auth: true, title: 'Add No Claims' },
  },
  { path: '/knock-for-knock', redirect: '/general-claims?type=knock_for_knock' },
  {
    path: '/add-knock-for-knock',
    component: () => import('@/views/GeneralClaims/AddKnockForKnock.vue'),
    meta: { auth: true, title: 'Add Knock for Knock' },
  },
  { path: '/auto-plus', redirect: '/general-claims?type=auto_plus' },
  {
    path: '/add-auto-plus',
    component: () => import('@/views/GeneralClaims/AddAutoPlus.vue'),
    meta: { auth: true, title: 'Add Auto Plus' },
  },
  {
    path: '/report/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Report' },
  },
  {
    path: '/no-claims/report/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Report' },
  },
  {
    path: '/no-claims/status-report/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Status Report' },
  },
  {
    path: '/no-claims/policy-details/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Policy Details' },
  },
  {
    path: '/no-claims/survey-visits/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Survey Visits' },
  },
  {
    path: '/no-claims/enclosure/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Enclosure' },
  },
  {
    path: '/no-claims/executive-summary/:id',
    component: () => import('@/views/GeneralClaims/NoClaimReport.vue'),
    meta: { auth: true, title: 'No Claim Executive Summary' },
  },
  {
    path: '/knock-for-knock/report/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Report' },
  },
  {
    path: '/knock-for-knock/status-report/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Status Report' },
  },
  {
    path: '/knock-for-knock/policy-details/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Policy Details' },
  },
  {
    path: '/knock-for-knock/vehicle-particulars/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Vehicle Particulars' },
  },
  {
    path: '/knock-for-knock/license/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock License' },
  },
  {
    path: '/knock-for-knock/police-report/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Police Report' },
  },
  {
    path: '/knock-for-knock/incident-details/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Incident Details' },
  },
  {
    path: '/knock-for-knock/survey-visits/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Survey Visits' },
  },
  {
    path: '/knock-for-knock/add-items/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Add Items' },
  },
  {
    path: '/knock-for-knock/loss-assessment-OD/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Loss Assessment OD' },
  },
  {
    path: '/knock-for-knock/loss-assessment-TP/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Loss Assessment TP' },
  },
  {
    path: '/knock-for-knock/enclosure/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Enclosure' },
  },
  {
    path: '/knock-for-knock/executive-summary/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Executive Summary' },
  },
  {
    path: '/knock-for-knock/quotation-bill/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Quotation Bill' },
  },
  {
    path: '/knock-for-knock/date-details/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Date Details' },
  },
  {
    path: '/knock-for-knock/upload-documents/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Upload Documents' },
  },
  {
    path: '/knock-for-knock/upload-photos/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Upload Photos' },
  },
  {
    path: '/knock-for-knock/performa-invoice/:id',
    component: () => import('@/views/GeneralClaims/KnockForKnockReport.vue'),
    meta: { auth: true, title: 'Knock for Knock Performa Invoice' },
  },

  {
    path: '/auto-plus/report/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Report' },
  },
  {
    path: '/auto-plus/status-report/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Status Report' },
  },
  {
    path: '/auto-plus/policy-details/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Policy Details' },
  },
  {
    path: '/auto-plus/vehicle-particulars/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Vehicle Particulars' },
  },
  {
    path: '/auto-plus/license/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus License' },
  },
  {
    path: '/auto-plus/police-report/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Police Report' },
  },
  {
    path: '/auto-plus/incident-details/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Incident Details' },
  },
  {
    path: '/auto-plus/survey-visits/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Survey Visits' },
  },
  {
    path: '/auto-plus/add-items/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Add Items' },
  },
  {
    path: '/auto-plus/loss-assessment-OD/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Loss Assessment OD' },
  },
  {
    path: '/auto-plus/loss-assessment-TP/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Loss Assessment TP' },
  },
  {
    path: '/auto-plus/enclosure/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Enclosure' },
  },
  {
    path: '/auto-plus/executive-summary/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Executive Summary' },
  },
  {
    path: '/auto-plus/quotation-bill/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Quotation Bill' },
  },
  {
    path: '/auto-plus/date-details/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Date Details' },
  },
  {
    path: '/auto-plus/upload-documents/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Upload Documents' },
  },
  {
    path: '/auto-plus/upload-photos/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Upload Photos' },
  },
  {
    path: '/auto-plus/performa-invoice/:id',
    component: () => import('@/views/GeneralClaims/AutoPlusReport.vue'),
    meta: { auth: true, title: 'Auto Plus Performa Invoice' },
  },
  {
    path: '/preliminary-report/:id',
    component: () => import('@/views/GeneralClaims/PreliminaryReport.vue'),
    meta: { auth: true, title: 'Preliminary Report' },
  },
  {
    path: '/status-report/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Status Report' },
  },
  {
    path: '/policy-details/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Policy Details' },
  },
  {
    path: '/vehicle-particulars/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Vehicle Particulars' },
  },
  {
    path: '/license/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'License' },
  },
  {
    path: '/police-report/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Police Report' },
  },
  {
    path: '/incident-details/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Incident Details' },
  },
  {
    path: '/survey-visits/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Survey Visits' },
  },
  {
    path: '/add-items/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Add Items' },
  },
  // { path: '/loss-assessment/:id', component: () => import('@/views/GeneralClaims/Report.vue'), meta: { auth: true } },
  {
    path: '/loss-assessment-OD/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Loss Assessment OD' },
  },
  {
    path: '/loss-assessment-TP/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Loss Assessment TP' },
  },
  {
    path: '/enclosure/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Enclosure' },
  },
  {
    path: '/executive-summary/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Executive Summary' },
  },
  {
    path: '/quotation-bill/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Quotation Bill' },
  },
  {
    path: '/date-details/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Date Details' },
  },
  {
    path: '/upload-documents',
    component: MobileCameraHome,
    meta: { auth: true, title: 'Upload Documents' },
  },
  {
    path: '/upload-documents/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Upload Documents' },
  },
  {
    path: '/upload-photos/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Upload Photos' },
  },
  {
    path: '/performa-invoice/:id',
    component: () => import('@/views/GeneralClaims/Report.vue'),
    meta: { auth: true, title: 'Performa Invoice' },
  },

  {
    path: '/dv-voucher',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'DV Voucher' },
  },
  { path: '/dv-upload', component: DvUpload, meta: { auth: true, title: 'DV Upload' } },
  {
    path: '/mobile/camera',
    component: MobileCameraHome,
    meta: { auth: true, title: 'Mobile Camera' },
  },
  {
    path: '/mobile/camera/:clientId',
    component: MobileCameraReview,
    meta: { auth: true, title: 'Mobile Camera Review' },
  },
  {
    path: '/report-status',
    component: () => import('@/components/tables/ClaimReportStatus.vue'),
    meta: { auth: true, title: 'Report Status' },
  },

  {
    path: '/settled-claims',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Settled Claims' },
  },
  {
    path: '/claim-status',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Claim Status' },
  },

  // Report detail views
  {
    path: '/report/manufactured-year/:year',
    component: () => import('@/views/ManufacturedYearDetailView.vue'),
    meta: { auth: true, title: 'Manufactured Year Detail' },
  },
  {
    path: '/report/vehicle-model/:company',
    component: () => import('@/views/VehicleModelDetailView.vue'),
    meta: { auth: true, title: 'Vehicle Model Detail' },
  },
  {
    path: '/report/branch/:branch',
    component: () => import('@/views/BranchDetailView.vue'),
    meta: { auth: true, title: 'Branch Detail' },
  },
  {
    path: '/report/place-of-incident/:place',
    component: () => import('@/views/PlaceOfIncidentDetailView.vue'),
    meta: { auth: true, title: 'Place of Incident Detail' },
  },
  {
    path: '/report/loss-wise',
    component: () => import('@/views/LosswiseDetailView.vue'),
    meta: { auth: true, title: 'Loss Wise Detail' },
  },
  {
    path: '/report/loss-wise/:reasonOfLoss',
    component: () => import('@/views/LosswiseDetailView.vue'),
    meta: { auth: true, title: 'Loss Wise Detail' },
  },
  {
    path: '/report/all-assignee/:userId',
    component: () => import('@/views/AllAssigneeDetailView.vue'),
    meta: { auth: true, title: 'All Assignee Detail' },
  },

  // Document Management
  {
    path: '/docs',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Document Management' },
  },
  {
    path: '/docs/audit-trails',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Audit Trails' },
  },
  {
    path: '/docs/workflows',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Workflows' },
  },
  {
    path: '/docs/workflow-setup',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Workflow Setup' },
  },
  {
    path: '/docs/categories',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Document Categories' },
  },
  {
    path: '/docs/memos',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Memos' },
  },
  {
    path: '/docs/memos/create',
    component: () => import('@/views/document-management/Memos/MemoForm.vue'),
    meta: { auth: true, title: 'Create Memo' },
  },
  {
    path: '/docs/memos/:id/edit',
    component: () => import('@/views/document-management/Memos/MemoForm.vue'),
    meta: { auth: true, title: 'Edit Memo' },
  },
  {
    path: '/docs/memos/:id',
    component: () => import('@/views/document-management/Memos/MemoDetail.vue'),
    meta: { auth: true, title: 'Memo Detail' },
  },
  {
    path: '/docs/documents',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'All Documents' },
  },
  {
    path: '/docs/archived-documents',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Archived Documents' },
  },
  {
    path: '/docs/deleted-documents',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Deleted Documents' },
  },
  {
    path: '/docs/my-documents',
    component: Workspace,
    meta: { flushMain: true, auth: true, documentScope: 'my', title: 'My Documents' },
  },
  {
    path: '/docs/my-workflows',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'My Workflows' },
  },
  {
    path: '/docs/workflows/:id/edit',
    component: () => import('@/views/document-management/Workflow/WorkflowSetup.vue'),
    meta: { auth: true, title: 'Edit Workflow' },
  },
  {
    path: '/docs/workflows/:id/steps',
    component: () => import('@/views/document-management/Workflow/WorkflowSteps.vue'),
    meta: { auth: true, title: 'Workflow Steps' },
  },
  {
    path: '/docs/workflows/:id/transitions',
    component: () => import('@/views/document-management/Workflow/WorkflowTransitions.vue'),
    meta: { auth: true, title: 'Workflow Transitions' },
  },
  {
    path: '/docs/file-requests',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'File Requests' },
  },
  {
    path: '/docs/my-file-requests',
    component: Workspace,
    meta: { flushMain: true, auth: true, documentScope: 'my', title: 'My File Requests' },
  },
  {
    path: '/docs/file-requests/create',
    component: Workspace,
    meta: { flushMain: true, auth: true, title: 'Create File Request' },
  },
  {
    path: '/docs/file-requests/:id/edit',
    component: () => import('@/views/document-management/FileRequests/FileRequestForm.vue'),
    meta: { auth: true, title: 'Edit File Request' },
  },
  {
    path: '/docs/file-requests/:id',
    component: () => import('@/views/document-management/FileRequests/FileRequestDetail.vue'),
    meta: { auth: true, title: 'File Request Detail' },
  },
  {
    path: '/docs/file-request/:publicId',
    component: () =>
      import('@/views/document-management/FileRequests/public/FileRequestUpload.vue'),
    meta: { public: true, title: 'File Request Upload' },
  },
  // Local development only: not part of production builds.
  ...(import.meta.env.DEV ? [{
    path: '/system-testing',
    component: () => import('@/views/system-testing/SystemTestingPage.vue'),
    meta: { auth: true, title: 'System Testing', superAdminOnly: true },
  }] : []),
  {
    path: '/documentation',
    component: () => import('@/views/documentation/Documentation.vue'),
    meta: { auth: true, title: 'Documentation', superAdminOnly: true },
  },
  //for pms
  {
    path: '/pms/stocks-of-the-day',
    component: () => import('@/views/pms/StocksOfTheDay.vue'),
    meta: { public: true, title: 'Stocks of the Day' },
  },
  {
    path: '/pms/admin-trading',
    component: () => import('@/views/pms/EmbedFrame.vue'),
    props: { title: 'Admin Trading', targetPath: '/pms/embed-admin-trading' },
    meta: { public: true, title: 'Admin Trading' },
  },
  {
    path: '/pms/backtest-trend',
    component: () => import('@/views/pms/EmbedFrame.vue'),
    props: { title: 'Backtest Trend', targetPath: '/embed/backtest-trend' },
    meta: { public: true, title: 'Backtest Trend' },
  },
  {
    path: '/pms/price-volume-short',
    component: () => import('@/views/pms/EmbedFrame.vue'),
    props: { title: 'Price Volume Short', targetPath: '/embed/price-volume-short' },
    meta: { public: true, title: 'Price Volume Short' },
  },
  {
    path: '/pms/recurring-high-low-signal-history',
    component: () => import('@/views/pms/EmbedFrame.vue'),
    props: {
      title: 'Recurring High/Low History',
      targetPath: '/embed/recurring-high-low-signal-history',
    },
    meta: { public: true, title: 'Recurring High/Low History' },
  },
  {
    path: '/pms/vpoc-buy',
    component: () => import('@/views/pms/VpocBuy.vue'),
    meta: { public: true, title: 'VPOC Buy' },
  },
  {
    path: '/support/report-issue',
    component: () => import('@/views/support/ReportIssueView.vue'),
    meta: { auth: true, title: 'Report Issue' },
  },

  // Minimal, no-layout view for opening upload documents in a new tab
  {
    path: '/upload/:id/:token',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  {
    path: '/upload/:id',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  // Keep legacy short `/u` routes for backward compatibility
  {
    path: '/u/:id/:token',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  // Fallback for old links without token (will show error)
  {
    path: '/u/:id',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  // Keep old routes for backward compatibility
  {
    path: '/public/upload-documents/:id/:token',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  {
    path: '/public/upload-documents/:id',
    component: () => import('@/views/public/PublicUploadDocuments.vue'),
    meta: { title: 'Upload Documents' },
  },
  {
    path: '/privacy-policy',
    component: () => import('@/views/public/PrivacyPolicy.vue'),
    meta: { title: 'Privacy Policy' },
  },

  { path: '/403', component: () => import('../views/ErrorPage.vue'), props: { code: 403 }, meta: { title: 'Access denied' } },
  { path: '/500', component: () => import('../views/ErrorPage.vue'), props: { code: 500 }, meta: { title: 'Error' } },
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('../views/ErrorPage.vue'),
    props: { code: 404 },
    meta: { title: 'Not Found' },
  },
]

const router = createRouter({ history: createWebHistory(), routes })

const warmWorkspace = (path) => {
  if (!path.startsWith('/underwriting')) return
  const run = (fn) => fn().catch(() => {})
  run(() => import('@/layouts/Workspace.vue'))
  run(() => import('@/components/policies/Policy.vue'))
  if (path === '/underwriting-settings') {
    run(() => import('@/components/policies/PolicySettings.vue'))
  } else if (path.includes('/policy/')) {
    run(() => import('@/views/policy/ClientPolicyManage.vue'))
    run(() => import('@/components/policies/PolicyManagement.vue'))
  }
}

router.beforeEach(async (to) => {
  NProgress.start()
  warmWorkspace(to.path)
  useUiStore().startNavLoading()
  const auth = useAuthStore()
  const subscriptionStore = useSubscriptionStore()
  if (!auth.checked) await auth.bootstrap()

  if (to.meta.auth && !auth.isLoggedIn) {
    return to.path === '/login' ? true : '/login'
  }

  if (to.meta.superAdminOnly && auth.isLoggedIn && !isSuperAdmin(auth.user)) return '/403'

  // Deny by default when a permission is required; /dashboard is never guarded (no redirect loop).
  if (auth.isLoggedIn && to.path !== '/dashboard') {
    const required = to.meta.permission ?? permissionsForPath(to.path)
    const leaveApprover = to.meta.allowLeaveApprover && !!auth.user?.is_leave_approver
    if (!hasPermission(auth.user, required) && !leaveApprover) return '/403'
  }

  const isApproved = auth.isRegistrationApproved
  const pendingRegistration = auth.isLoggedIn && !isApproved

  if (pendingRegistration && to.path !== '/registration-status') {
    return '/registration-status'
  }

  const skipSubscriptionCheck =
    ['/login', '/register', '/forgot-password', '/registration-status', '/subscription'].includes(
      to.path,
    ) || to.path.startsWith('/reset-password')

  if (auth.isLoggedIn && isApproved && !skipSubscriptionCheck && to.meta.auth) {
    const cached = subscriptionStore.peekCache()
    const evaluate = (result) => {
      if (result.status === 'expired') return '/subscription'
      if (result.showWarning && !sessionStorage.getItem('warningClosed')) return '/subscription'
      return null
    }
    if (cached) {
      const redirect = evaluate(cached)
      if (redirect) return redirect
    } else {
      // No cache: verify in the background so navigation isn't blocked.
      subscriptionStore
        .checkSubscription()
        .then((result) => {
          const redirect = evaluate(result)
          if (redirect) router.replace(redirect)
        })
        .catch((error) => console.warn('Subscription check failed:', error))
    }
  }

  if (
    auth.isLoggedIn &&
    isApproved &&
    ['/login', '/register', '/forgot-password'].includes(to.path)
  ) {
    return '/dashboard'
  }
  if (auth.isLoggedIn && isApproved && to.path.startsWith('/reset-password')) {
    return '/dashboard'
  }

  // '/' already redirects to '/dashboard' via route config, so this branch is effectively dead —
  // safe to remove, but harmless to leave.
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | ${APP_NAME}` : APP_NAME
  NProgress.done()
  useUiStore().stopNavLoading()
})
router.onError(() => {
  useUiStore().stopNavLoading()
  router.replace('/500')
})

export default router
