<template>
  <div class="space-y-2">
    <div
      v-if="!isStandaloneManagement"
      class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900"
    >
      <div class="flex min-w-max" role="tablist" aria-label="Underwriting settings">
        <button
          v-for="tab in tabs.filter(t => !t.hidden)"
          :id="`${tab.id}-tab`"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-controls="`${tab.id}-panel`"
          :aria-selected="activeTabId === tab.id"
          :class="[
            'border-b-2 px-4 py-2.5 text-sm font-medium transition-colors',
            activeTabId === tab.id
              ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-950/40 dark:text-indigo-300'
              : 'border-transparent text-gray-500 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100',
          ]"
          @click="activeTabId = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>
    </div>

    <div
      v-if="activeTab"
      :id="`${activeTab.id}-panel`"
      role="tabpanel"
      :aria-labelledby="`${activeTab.id}-tab`"
    >
      <KeepAlive>
        <component :is="activeTab.component" :key="activeTab.id" v-bind="activeTab.props" />
      </KeepAlive>
    </div>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { settingsQuery, settingsResults, settingsPick } from '@/composables/useSettingsSearch'
import { useAuthStore } from '@/stores/auth'
import TargetManagement from '@/views/underwriting/TargetManagement.vue'
import CurrencyExchangeManagement from '@/views/underwriting/CurrencyExchangeManagement.vue'
import FiscalYearManagement from '@/views/underwriting/FiscalYearManagement.vue'
import QuarterManagement from '@/views/underwriting/QuarterManagement.vue'
import ClasswiseVatSetup from '@/views/underwriting/ClasswiseVatSetup.vue'
import CommissionTdsSetup from '@/views/underwriting/CommissionTdsSetup.vue'
import BranchClassSumInsuredLimits from '@/views/underwriting/BranchClassSumInsuredLimits.vue'
import NumberingSystem from '@/views/underwriting/NumberingSystem.vue'
import HistoryLog from '@/views/underwriting/HistoryLog.vue'
import PolicyExpiryNoticeSettings from '@/views/underwriting/PolicyExpiryNoticeSettings.vue'
import EndorsementRenewalSettings from '@/views/underwriting/EndorsementRenewalSettings.vue'

defineOptions({ name: '/underwriting/settings' })

const auth = useAuthStore()
const route = useRoute()
const activeTabId = ref(route.query.tab || 'target-management')
const isStandaloneManagement = computed(() => ['fiscal-years', 'quarters'].includes(route.query.tab))
watch(() => route.query.tab, t => { activeTabId.value = t || 'target-management' })

const roleNames = computed(() => [
  auth.user?.role,
  ...(auth.user?.role_names || []),
].filter(Boolean).map(role => role.toLowerCase()))

const isAdminLike = computed(() => roleNames.value.some(role => ['super_admin', 'admin'].includes(role)))
const hasPermission = permission => isAdminLike.value || auth.user?.permissions?.includes(permission)
const canManageGeneralSettings = computed(() => hasPermission('view claim'))
const canManageBranchLimits = computed(() => hasPermission('manage branch sum insured limits'))
const canManageGeneralLookups = computed(() => hasPermission('manage lookup types'))
const canViewDepartmentSettings = computed(() => hasPermission('view department lookup settings'))
const canViewLookupSettings = computed(() => canManageGeneralLookups.value || canViewDepartmentSettings.value)

const tabs = computed(() => [
  ...(canManageGeneralSettings.value ? [
    { id: 'target-management', label: 'Target Management', component: TargetManagement },
    { id: 'currency-exchange', label: 'Currency & Exchange Rates', component: CurrencyExchangeManagement },
    { id: 'fiscal-years', label: 'Fiscal Year', component: FiscalYearManagement, hidden: true },
    { id: 'quarters', label: 'Quarter Management', component: QuarterManagement, hidden: true },
    { id: 'classwise-vat', label: 'Classwise VAT Setup', component: ClasswiseVatSetup },
    { id: 'commission-tds', label: 'Commission & TDS Setup', component: CommissionTdsSetup },
  ] : []),
  ...(canManageBranchLimits.value ? [
    { id: 'branch-class-limits', label: 'Sum Insured Limits', component: BranchClassSumInsuredLimits },
  ] : []),
  ...(canViewLookupSettings.value ? [
    { id: 'numbering-system', label: 'Numbering System', component: NumberingSystem },
  ] : []),
  ...(roleNames.value.includes('super_admin') ? [
    { id: 'endorsement-renewal', label: 'Endorsement & Renewal', component: EndorsementRenewalSettings },
    { id: 'policy-expiry-notice', label: 'Policy Expiry Notice', component: PolicyExpiryNoticeSettings },
  ] : []),
  ...(isAdminLike.value ? [
    { id: 'setup-history', label: 'Setup History', component: HistoryLog, props: { kind: 'setup' } },
    { id: 'login-history', label: 'Login History', component: HistoryLog, props: { kind: 'login' } },
  ] : []),
])

const tabKeywords = {
  'target-management': ['Field officer target', 'Branch target', 'Annual target'],
  'currency-exchange': ['Currency', 'Exchange rate', 'USD', 'Default currency'],
  'fiscal-years': ['Fiscal year', 'Default fiscal year'],
  quarters: ['Quarter', 'First quarter', 'Reporting period'],
  'classwise-vat': ['VAT', 'Class wise VAT', 'Tax rate'],
  'commission-tds': ['Commission', 'TDS', 'Agent commission'],
  'branch-class-limits': ['Sum insured limit', 'Branch limit', 'Product limit'],
  'numbering-system': ['Numbering', 'Policy number', 'Sequence', 'Prefix'],
  'endorsement-renewal': ['Endorsement', 'Renewal', 'Add deduct', 'Sum insured'],
  'policy-expiry-notice': ['Expiry', 'Notification', 'Renewal notice'],
  'setup-history': ['Setup history', 'Audit', 'Changed by'],
  'login-history': ['Login history', 'IP address', 'Device'],
}
watch([settingsQuery, tabs], ([q]) => {
  const needle = (q || '').toLowerCase()
  if (!needle) { settingsResults.value = []; return }
  const out = []
  for (const t of tabs.value.filter(t => !t.hidden)) {
    if (t.label.toLowerCase().includes(needle)) out.push({ tabId: t.id, tabLabel: t.label, keyword: '' })
    for (const k of tabKeywords[t.id] || []) if (k.toLowerCase().includes(needle)) out.push({ tabId: t.id, tabLabel: t.label, keyword: k })
  }
  settingsResults.value = out
}, { immediate: true })

// Open the chosen tab, then scroll to + flash the matching text inside it.
watch(settingsPick, async pick => {
  if (!pick) return
  activeTabId.value = pick.tabId
  const term = (pick.keyword || '').toLowerCase()
  if (!term) return
  for (const delay of [150, 700]) {
    await new Promise(r => setTimeout(r, delay))
    await nextTick()
    const root = document.getElementById(`${pick.tabId}-panel`)
    if (!root) continue
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT)
    let node
    while ((node = walker.nextNode())) {
      if (node.nodeValue.toLowerCase().includes(term) && node.parentElement?.offsetParent) {
        const el = node.parentElement
        el.scrollIntoView({ block: 'center', behavior: 'smooth' })
        el.style.transition = 'background .3s'; el.style.background = '#fde68a'
        setTimeout(() => { el.style.background = '' }, 2000)
        return
      }
    }
  }
})
onBeforeUnmount(() => { settingsQuery.value = ''; settingsResults.value = []; settingsPick.value = null })

const activeTab = computed(() => tabs.value.find(tab => tab.id === activeTabId.value) || tabs.value[0])

watch(tabs, availableTabs => {
  if (!availableTabs.some(tab => tab.id === activeTabId.value)) {
    activeTabId.value = availableTabs[0]?.id || ''
  }
}, { immediate: true })
</script>
