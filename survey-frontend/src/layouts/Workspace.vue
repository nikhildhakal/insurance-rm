<template>
  <AppLayout>
    <div ref="tabBar" class="sticky top-0 z-30 flex items-center gap-1 border-b border-gray-200 bg-white px-2 dark:border-gray-800 dark:bg-gray-950 overflow-x-auto">
      <button title="Close all tabs" class="sticky left-0 z-10 shrink-0 p-1 bg-white dark:bg-gray-950 rounded text-gray-400 hover:text-red-600 cursor-pointer" @click="showCloseAll = true"><X class="w-3.5 h-3.5" /></button>
      <button v-for="tab in tabs" :key="tab.id" :data-active="tab.id === activeTabId" @click="activate(tab)" :class="[
        'group flex items-center gap-2 px-3 py-2 text-sm border-b-2 whitespace-nowrap cursor-pointer',
        tab.id === activeTabId
          ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400 dark:border-indigo-400 font-medium'
          : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'
      ]">
        <span v-if="tab.approved" title="Approved policy" class="inline-flex"><CheckCircle2 class="w-3.5 h-3.5 text-green-600" /></span>
        <span :title="tab.approved ? 'Approved policy' : undefined">{{ tab.label }}</span>
        <X class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100" @click.stop="close(tab)" />
      </button>
    </div>

    <div v-if="activeTab" class="min-w-0 max-w-full p-2">
     <KeepAlive :include="cachedNames">
       <component :is="resolveTabComponent(activeTab)" :key="activeTab.id" />
     </KeepAlive>
    </div>
        <AppTeleport
      :model-value="!!pendingTab"
      title="Unsaved changes"
      size="sm"
      @update:model-value="(v) => { if (!v) pendingTab = null }"
    >
      <p class="text-sm">
        "{{ pendingTab?.label }}" has unsaved changes. Save before closing, or discard them?
      </p>
      <template #footer>
        <AppButton variant="secondary" @click="pendingTab = null">Cancel</AppButton>
        <AppButton variant="danger" @click="discardAndClose">Discard</AppButton>
        <AppButton variant="success" :disabled="saving" @click="saveAndClose">Save & Close</AppButton>
      </template>
    </AppTeleport>
    <AppTeleport v-model="showCloseAll" title="Close all tabs" size="sm">
      <p class="text-sm">
        Do you want to close all internal tabs?
        <span v-if="tabs.some(t => tabsStore.isDirty(t.id))" class="block mt-1 text-red-600">Some tabs have unsaved changes that will be lost.</span>
      </p>
      <template #footer>
        <AppButton variant="secondary" @click="showCloseAll = false">Cancel</AppButton>
        <AppButton variant="danger" @click="closeAllTabs">Close All</AppButton>
      </template>
    </AppTeleport>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch, defineAsyncComponent, h } from 'vue'
import { Loader2 } from 'lucide-vue-next'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useRoute, useRouter } from 'vue-router'
import { X, CheckCircle2 } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import { useTabsStore } from '@/stores/tabs'
import { pageTabFor } from '@/lib/pageTabs'
import { VOUCHER_FORMS } from '@/lib/voucherForms'
import { createTabPage } from '@/components/ui/WorkspaceTabPage'

const route = useRoute()
const router = useRouter()
const tabsStore = useTabsStore()

const tabs = computed(() => tabsStore.tabs)
const activeTabId = computed(() => tabsStore.activeTabId)
// The policy list's print frame renders its URL directly, without a stored tab.
const isPrintFrame = () => !!route.query.auto_print && window.self !== window.top
const activeTab = computed(() => isPrintFrame()
  ? { id: route.fullPath, path: route.fullPath }
  : tabsStore.activeTab)
const openTabPaths = computed(() => tabs.value
  .filter(t => !String(t.path || '').split('?')[0].includes('/underwriting/clients/'))
  .map(t => resolveWorkspacePath(t.path)))

// Canonical tab path + label — must match the sidebar labels in AppShell.vue exactly
const TAB_LABELS = {
  '/underwriting/kyc': 'Customer Management',
  '/underwriting/banks': 'Bank Management',
  '/underwriting/branches': 'Branch Management',
  '/underwriting/branch-class-sum-insured-limits': 'Sum Insured Limits',
  '/underwriting/currency-exchanges': 'Currency & Exchange Rates',
  '/underwriting/field-officers': 'Field Officer Management',
  '/underwriting/policy': 'Policy Management',
  '/underwriting/policy-approvals': 'Policy Approvals',
  '/underwriting/policy-expiry': 'Policy Expiry Tracking',
  '/underwriting/premium-collection/tax-invoices': 'Tax Invoices',
  '/underwriting/premium-collection/premium-collection': 'Premium Collection',
  '/underwriting/premium-collection/credit-note': 'Credit Note',
  '/underwriting/premium-collection/ird-sales-report': 'IRD VAT Sales Report',
  '/underwriting/premium-collection/sales-book': 'Sales Book',
  '/underwriting/premium-collection/deposit-collection': 'Deposit Collection',
  '/underwriting/policy/create/:productCode': 'New Policy',
  '/agents': 'Agency Management',
  '/technicians': 'Technician Management',
  '/products': 'Product Management',
  '/underwriting-settings': 'Underwriting Setup',
  '/underwriting/settings': 'Settings',
  '/company-settings': 'Company Settings',
  '/company-settings/schedule-language': 'Schedule Language',
    '/underwriting/set-lookups': 'Lookup Settings',
  '/underwriting/classwise-vat': 'Classwise VAT Setup',
  '/underwriting/fiscal-years': 'Fiscal Year Management',
  '/underwriting/quarters': 'Quarter Management',

}

// Routes that should open an existing tab instead of creating their own
const CANONICAL_PATH = {
  '/add-agents': '/agents',
  '/add-technicians': '/technicians',
  '/add-products': '/products',
}

const WorkspaceLoading = () => h('div', { class: 'flex min-h-64 items-center justify-center' },
  [h(Loader2, { class: 'h-7 w-7 animate-spin text-indigo-600' })])
const lazy = loader => defineAsyncComponent({ loader, loadingComponent: WorkspaceLoading, delay: 0 })

const componentMap = {
  '/underwriting/kyc': lazy(() => import('@/views/kyc/KycClientList.vue')),
  '/underwriting/banks': lazy(() => import('@/views/underwriting/BankManagement.vue')),
  '/underwriting/branches': lazy(() => import('@/views/underwriting/BranchManagement.vue')),
  '/underwriting/branch-class-sum-insured-limits': lazy(() => import('@/views/underwriting/BranchClassSumInsuredLimits.vue')),
  '/underwriting/currency-exchanges': lazy(() => import('@/views/underwriting/CurrencyExchangeManagement.vue')),
  '/underwriting/field-officers': lazy(() => import('@/views/underwriting/FieldOfficerManagement.vue')),
  '/underwriting/policy': lazy(() => import('@/views/policy/PolicyList.vue')),
  '/underwriting/policy-expiry': lazy(() => import('@/views/policy/PolicyExpiryTracking.vue')),
  '/underwriting/policy-approvals': lazy(() => import('@/views/policy/PolicyApprovals.vue')),
  '/underwriting/premium-collection/tax-invoices': lazy(() => import('@/views/underwriting/TaxCollection.vue')),
  '/underwriting/premium-collection/premium-collection': lazy(() => import('@/views/underwriting/PremiumCollection.vue')),
  '/underwriting/premium-collection/credit-note': lazy(() => import('@/views/underwriting/CreditNote.vue')),
  '/underwriting/premium-collection/ird-sales-report': lazy(() => import('@/views/underwriting/IrdSalesReport.vue')),
  '/underwriting/premium-collection/sales-book': lazy(() => import('@/views/underwriting/SalesBook.vue')),
  '/underwriting/premium-collection/deposit-collection': lazy(() => import('@/views/underwriting/DepositCollection.vue')),
  '/underwriting/policy/create/:productCode': lazy(() => import('@/views/policy/PolicyCreate.vue')),
  '/agents': lazy(() => import('@/components/agents/Agents.vue')),
  '/technicians': lazy(() => import('@/components/technicians/Technicians.vue')),
  '/products': lazy(() => import('@/components/products/Products.vue')),
  '/underwriting-settings': lazy(() => import('@/components/policies/Policy.vue')),
  '/underwriting/settings': lazy(() => import('@/views/underwriting/SettingsManagement.vue')),
  '/company-settings': lazy(() => import('@/components/underwriting/FormattingSettings.vue')),
  '/company-settings/schedule-language': lazy(() => import('@/views/underwriting/ScheduleLanguageSettings.vue')),
  '/underwriting/clients/:clientId/manage': lazy(() => import('@/views/kyc/ClientUnderwritingManage.vue')),
  '/underwriting/clients/:clientId/policy/:productCode': lazy(() => import('@/views/policy/ClientPolicyManage.vue')),
'/underwriting/set-lookups': lazy(() => import('@/components/policies/SetLookups.vue')),
  '/underwriting/classwise-vat': lazy(() => import('@/views/underwriting/ClasswiseVatSetup.vue')),
  '/underwriting/fiscal-years': lazy(() => import('@/views/underwriting/FiscalYearManagement.vue')),
  '/underwriting/quarters': lazy(() => import('@/views/underwriting/QuarterManagement.vue')),
}

const VoucherForm = lazy(() => import('@/views/accounting/VoucherForm.vue'))
const voucherPage = voucherType => () => h(VoucherForm, { voucherType })
const CoreHrPage = lazy(() => import('@/views/hr/core/CoreHrPage.vue'))

const pages = {
  '/claims': lazy(() => import('@/components/tables/Claims.vue')),
  '/surveyor-deputation': lazy(() => import('@/components/tables/SurveyorDeputation.vue')),
  '/surveyor-list': lazy(() => import('@/components/tables/SurveyorList.vue')),
  '/current-reports': lazy(() => import('@/components/reports/CurrentReports.vue')),
  '/medical-data': lazy(() => import('@/components/reports/MedicalData.vue')),
  '/settled-claims': lazy(() => import('@/components/tables/SettledClaims.vue')),
  '/dv-voucher': lazy(() => import('@/components/tables/DvClient.vue')),
  '/claim-note': lazy(() => import('@/views/ClaimNoteList.vue')),
  '/claim-status': lazy(() => import('@/components/tables/ClaimStatus.vue')),
  '/policy-level-flags': lazy(() => import('@/components/tables/PolicyLevelFlag.vue')),
  '/accident-level-flags': lazy(() => import('@/components/tables/AccidentLevelFlag.vue')),
  '/document-level-flags': lazy(() => import('@/components/tables/DocumentLevelFlag.vue')),
  '/repair-garage-flags': lazy(() => import('@/components/tables/RepairGarageFlag.vue')),
  '/miscellaneous-analytics-flags': lazy(() => import('@/components/tables/MiscellaneousAnalyticsFlags.vue')),
  '/underwriting/reinsurance-dashboard': lazy(() => import('@/views/underwriting/ReinsuranceDashboard.vue')),
  '/underwriting/reinsurance': lazy(() => import('@/views/underwriting/ReinsuranceManagement.vue')),
  '/underwriting/reinsurance-settings': lazy(() => import('@/views/underwriting/ReinsuranceSetting.vue')),
  '/underwriting/reinsurance-share-distribution': lazy(() => import('@/views/underwriting/ReinsuranceShareDistribution.vue')),
  '/underwriting/reinsurance-distribution': lazy(() => import('@/views/underwriting/ReinsuranceDistribution.vue')),
  '/underwriting/reinsurance-calculation': lazy(() => import('@/views/underwriting/ReinsuranceCalculation.vue')),
  '/underwriting/inward-facultative': lazy(() => import('@/views/underwriting/InwardFacultative.vue')),
  '/accounting/dashboard': lazy(() => import('@/views/accounting/AccountingDashboard.vue')),
  '/accounting/bank-accounts': lazy(() => import('@/views/accounting/BankAccounts.vue')),
  '/accounting/bank-reconciliation': lazy(() => import('@/views/accounting/BankReconciliation.vue')),
  '/accounting/sub-types': lazy(() => import('@/views/accounting/SubTypes.vue')),
  '/accounting/chart-of-accounts': lazy(() => import('@/views/accounting/ChartOfAccount.vue')),
  '/accounting/transaction-types': lazy(() => import('@/views/accounting/TransactionTypes.vue')),
  '/accounting/head-mapping': lazy(() => import('@/views/accounting/AccountHeadMappings.vue')),
  ...Object.fromEntries(Object.entries(VOUCHER_FORMS).map(([slug, form]) => [form.path, voucherPage(slug)])),
  '/accounting/transactions': lazy(() => import('@/views/accounting/TransactionIndex.vue')),
  '/accounting/ledger-report': lazy(() => import('@/views/accounting/LedgerReport.vue')),
  '/accounting/group-summary': lazy(() => import('@/views/accounting/LedgerGroupSummary.vue')),
  '/accounting/trial-balance': lazy(() => import('@/views/accounting/TrialBalance.vue')),
  '/underwriting/commission-payment': lazy(() => import('@/views/accounting/CommissionPayment.vue')),
  '/hr/dashboard': lazy(() => import('@/views/hr/HrDashboard.vue')),
  '/hr/employees': lazy(() => import('@/views/hr/EmployeeList.vue')),
  '/hr/leaves': lazy(() => import('@/views/hr/HrLeaves.vue')),
  '/hr/my-attendance': lazy(() => import('@/views/hr/attendance/MyAttendance.vue')),
  '/hr/attendance/daily': lazy(() => import('@/views/hr/attendance/AttendanceDailyReport.vue')),
  '/hr/attendance/monthly': lazy(() => import('@/views/hr/attendance/AttendanceMonthlyReport.vue')),
  '/hr/attendance/manage': lazy(() => import('@/views/hr/attendance/ManageAttendance.vue')),
  '/hr/logbook': lazy(() => import('@/views/hr/core/CoreHrPage.vue')),
  '/hr/trainings': lazy(() => import('@/views/hr/training/TrainingList.vue')),
  '/hr/trainers': lazy(() => import('@/views/hr/training/TrainerList.vue')),
  '/hr/settings': lazy(() => import('@/views/hr/HrSettings.vue')),
  '/hr/core/promotions': CoreHrPage,
  '/hr/core/awards': CoreHrPage,
  '/hr/core/transfers': CoreHrPage,
  '/hr/core/resignations': CoreHrPage,
  '/hr/core/complaints': CoreHrPage,
  '/hr/core/warnings': CoreHrPage,
  '/hr/core/terminations': CoreHrPage,
  '/hr/core/travels': CoreHrPage,
  '/docs': lazy(() => import('@/views/document-management/DmsDashboard.vue')),
  '/docs/categories': lazy(() => import('@/views/document-management/DocumentCategories.vue')),
  '/docs/memos': lazy(() => import('@/views/document-management/Memos/MemoIndex.vue')),
  '/docs/documents': lazy(() => import('@/views/document-management/AllDocuments.vue')),
  '/docs/my-documents': lazy(() => import('@/views/document-management/AllDocuments.vue')),
  '/docs/workflow-setup': lazy(() => import('@/views/document-management/Workflow/WorkflowSetup.vue')),
  '/docs/workflows': lazy(() => import('@/views/document-management/Workflow/WorkflowIndex.vue')),
  '/docs/my-workflows': lazy(() => import('@/views/document-management/Workflow/MyWorkflowTasks.vue')),
  '/docs/file-requests/create': lazy(() => import('@/views/document-management/FileRequests/FileRequestForm.vue')),
  '/docs/file-requests': lazy(() => import('@/views/document-management/FileRequests/FileRequestIndex.vue')),
  '/docs/my-file-requests': lazy(() => import('@/views/document-management/FileRequests/FileRequestIndex.vue')),
  '/docs/audit-trails': lazy(() => import('@/views/document-management/AuditTrail.vue')),
  '/docs/archived-documents': lazy(() => import('@/views/document-management/ArchivedDocuments.vue')),
  '/docs/deleted-documents': lazy(() => import('@/views/document-management/DeletedDocuments.vue')),
}

const pageTabOf = tab => pageTabFor(router.resolve(tab.path))
const tabPages = new Map()
function resolveTabComponent(tab) {
  const pageTab = pageTabOf(tab)
  if (!pageTab) return resolveWorkspaceComponent(tab.path)
  if (!tabPages.has(tab.id)) {
    tabPages.set(tab.id, createTabPage(`tab:${tab.id}`, tab.id, tab.path, pages[pageTab.page]))
  }
  return tabPages.get(tab.id)
}
const cachedNames = computed(() => [...openTabPaths.value, ...tabs.value.map(t => `tab:${t.id}`)])

function resolveWorkspacePath(path) {
  path = String(path || '').split('?')[0]
  if (CANONICAL_PATH[path]) return CANONICAL_PATH[path]
  if (/^\/underwriting\/policy\/create\/[^/]+$/.test(path)) return '/underwriting/policy/create/:productCode'
  if (/^\/underwriting\/clients\/[^/]+\/manage$/.test(path)) return '/underwriting/clients/:clientId/manage'
  // NEW: match .../policy/<productCode> first (more specific)
  if (/^\/underwriting\/clients\/[^/]+\/policy\/[^/]+$/.test(path)) return '/underwriting/clients/:clientId/policy/:productCode'
  return path
}

function resolveWorkspaceComponent(path) {
  return componentMap[resolveWorkspacePath(path)]
}

function activate(tab) {
  router.push(tab.path)
}

// Keep the active tab visible when the bar overflows.
const tabBar = ref(null)
watch(
  [activeTabId, () => tabs.value.length, () => tabsStore.activeTab?.label, tabBar],
  () => tabBar.value?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest', inline: 'nearest' }),
  { flush: 'post' },
)

const pendingTab = ref(null)
const saving = ref(false)

function forceClose(tab) {
  const fallbackPath = tabsStore.closeTab(tab.id)
  if (fallbackPath) {
    router.push(fallbackPath)
  } else if (fallbackPath === null) {
    router.push('/dashboard')
  }
}

const showCloseAll = ref(false)
function closeAllTabs() {
  showCloseAll.value = false
  tabsStore.closeAll()
  // Land on a fresh Policy Management tab. Opened here too: the route may not change.
  const path = '/underwriting/policy'
  tabsStore.openTab({ path, label: TAB_LABELS[path] })
  router.push(path)
}

function close(tab) {
  if (tabsStore.isDirty(tab.id)) {
    pendingTab.value = tab
    return
  }
  forceClose(tab)
}

function discardAndClose() {
  const tab = pendingTab.value
  pendingTab.value = null
  if (tab) forceClose(tab)
}

async function saveAndClose() {
  const tab = pendingTab.value
  if (!tab) return
  saving.value = true
  const ok = await tabsStore.runSave(tab.id)
  saving.value = false
  if (ok) {
    pendingTab.value = null
    forceClose(tab)
  }
}
watch(
  () => route.fullPath,
  (fullPath) => {
    // The print frame shares localStorage; it must not create or persist tabs.
    if (isPrintFrame()) return
    const path = route.path
    const tabPath = fullPath
    const canonical = resolveWorkspacePath(path)

   if (path.includes('/underwriting/clients/')) {
  const tabQueryValue = (value, key) =>
    new URLSearchParams(String(value || '').split('?')[1] || '').get(key) || ''
  const requestedDocumentNo = tabQueryValue(tabPath, 'document_no')
  const existingTab = tabsStore.tabs.find(t =>
    t.id === tabPath || (
      String(t.path || '').split('?')[0] === path &&
      requestedDocumentNo && tabQueryValue(t.path, 'document_no') === requestedDocumentNo
    ),
  )

  if (existingTab) {
    // Label is owned by the client-data loader — never overwrite it here.
    tabsStore.setActive(existingTab.id)
    return
  }

  const clientName = route.query.clientName || route.params.clientName || 'Customer'
  const productCode = route.params.productCode
  const label = path.includes('/manage')
  ? `${clientName} KYC`
  : productCode
    ? `${clientName} - ${productCode}`
    : `${clientName} Policy`
  tabsStore.openTab({ path: tabPath, label, clientName })
  return
}

    const pageTab = pageTabFor(route)
    if (pageTab) {
      tabsStore.openTab({ id: pageTab.id, path: fullPath, label: pageTab.label })
      return
    }

    const label = TAB_LABELS[canonical]
    if (!label) return

    const existingTab = tabsStore.tabs.find(t => t.id === path)
    if (existingTab) {
      tabsStore.updateTabLabel(path, label)
    } else {
      tabsStore.openTab({ path, label })
    }
    tabsStore.setActive(path)
  },
  { immediate: true, deep: true }
)
</script>
