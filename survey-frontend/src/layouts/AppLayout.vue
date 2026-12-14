<template>
  <slot v-if="insideShell" />
  <AppShell v-else v-bind="$attrs">
    <slot />
  </AppShell>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { hasRole } from '@/lib/permissions'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useUiStore } from '../stores/ui'
import { useThemeStore } from '../stores/theme'
import { useSiteSettingsStore } from '../stores/siteSettings'
import { Toaster, toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import Sidebar from '@/components/layout/Sidebar.vue'
import api from '@/lib/axios'
import { requestPhotoLocation } from '@/lib/photoQueue'

import { FlaskConical,
    Sun, Moon, Bell, Menu, ChevronDown, User, Settings, LogOut, Star,
    CheckCircle, ClipboardList, FileText,
    Upload, BarChart3, Pin, DollarSign,
    Camera, Users, Database,
    Car,
    ThumbsUp, ClipboardCheck,
    Inbox, FileCheck, HeartPulse,
    BadgeCheck,
    ShieldAlert,
    Landmark,
    AlertTriangle,
    Receipt,
    FileSpreadsheet,
    TriangleAlert,
    FileArchive, FileBadge, FilesIcon,
    LayoutDashboard, PlusSquare,
    SquareArrowOutUpRight, SquareActivity,
    ArchiveX, FileBoxIcon, FilePen, LucideTrash,
    TrendingUp, LineChart, BarChart2, Activity, History, Cog, Wrench, WalletMinimal, Layers, BookOpen, Tag, PlusCircle, Edit3, Briefcase, CalendarDays, Clock, CalendarCheck, CalendarRange, ClockAlert,
    GraduationCap, Presentation

} from 'lucide-vue-next'

const props = defineProps({
    sidebarCollapsed: {
        type: Boolean,
        default: false
    }
})

const theme = useThemeStore()
const ui = useUiStore()
const auth = useAuthStore()
const siteSettings = useSiteSettingsStore()
const router = useRouter()
import { settingsQuery, settingsResults, settingsPick } from '@/composables/useSettingsSearch'
const pickSetting = r => { if (r) { settingsPick.value = { ...r, t: Date.now() }; settingsQuery.value = '' } }
const policySearch = ref('')
watch(policySearch, v => { if (!v && route.path === '/underwriting/policy' && route.query.search) router.push({ path: route.path, query: { _t: Date.now() } }) })
function submitPolicySearch() {
    if (!policySearch.value) return
    router.push({ path: '/underwriting/policy', query: { search: policySearch.value, _t: Date.now() } })
}
const route = useRoute()

const activeClass = 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 font-medium'
const activeNavLabel = ref(null)
const openDropdownsKey = 'app-layout-open-dropdowns'
const activeNavKey = 'app-layout-active-nav'
const isUnderwritingRoute = computed(() => route.path.startsWith('/underwriting'))
// State
const collapsed = ref(props.sidebarCollapsed)
const sidebarOpen = ref(false)
const hovered = ref(false)
const profileOpen = ref(false)
const loadOpenDropdowns = () => {
    try {
        return new Set(JSON.parse(localStorage.getItem(openDropdownsKey) || '[]'))
    } catch {
        return new Set()
    }
}

const saveOpenDropdowns = () => {
    localStorage.setItem(openDropdownsKey, JSON.stringify([...openDropdowns.value]))
}

const loadActiveNav = () => {
    try {
        return JSON.parse(localStorage.getItem(activeNavKey) || '{}')
    } catch {
        return {}
    }
}

const saveActiveNav = () => {
    localStorage.setItem(activeNavKey, JSON.stringify(activeNavMap))
}
const openDropdowns = ref(loadOpenDropdowns())
const activeNavMap = loadActiveNav()
const previousSidebarCollapsed = ref(null)
const comingSoonItem = ref(null)
const notificationOpen = ref(false)
const notifications = ref([])
const unreadCount = ref(0)
const seenNotificationIds = ref(new Set())
let notificationLoading = false
let lastNotificationLoadAt = 0
const NOTIFICATION_MIN_GAP_MS = 5000

// App config
const companyName = computed(() => auth.user?.company_name || siteSettings.companyName)
const logoUrl = computed(() => siteSettings.siteLogo || auth.user?.logo)
const faviconUrl = computed(() => siteSettings.siteFavicon || import.meta.env.VITE_APP_FAVICON || '/favicon.ico')

import { defaultAvatar as fallbackAvatar } from '@/utils/defaultAvatar'
import { voucherMenu } from '@/config/voucherMenu'
const profileImage = computed(() => auth.user?.profile_photo_url || fallbackAvatar)
const userName = computed(() => auth.user?.name || 'Guest')
const userEmail = computed(() => auth.user?.email || '')
const userRole = computed(() => {
    const r = auth.user?.role || 'User'
    return r.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
})
const isSurveyor = computed(() => hasRole(auth.user, 'surveyor'))
const isAccountant = computed(() => hasRole(auth.user, 'accountant'))
const isAdminLike = computed(() => hasRole(auth.user, ['super_admin', 'admin']))
const isDocumentManagementRoute = computed(() => route.path.startsWith('/docs'))
const homeTarget = computed(() => '/dashboard')
const navLoading = computed(() => ui.navLoading)

const hasAnyDmsDocumentPermission = computed(() => {
    return hasPermission('view document') || 
           hasPermission('view document category') || 
           hasPermission('view_all document') || 
           hasPermission('create document workflow') || 
           hasPermission('view document workflow') || 
           hasPermission('view_all document workflow') || 
           hasPermission('create file request') || 
           hasPermission('view_all file request') || 
           hasPermission('view file request') || 
           hasPermission('audit_trial document') || 
           hasPermission('view_archived document') || 
           hasPermission('view_deleted document') ||
           isSuperAdmin.value;
});

const updateFavicon = (href) => {
    if (typeof document === 'undefined') return

    const resolvedHref = href || '/favicon.ico'
    let link = document.head.querySelector("link[rel~='icon']")

    if (!link) {
        link = document.createElement('link')
        link.rel = 'icon'
        document.head.appendChild(link)
    }

    link.type = 'image/x-icon'
    link.href = resolvedHref
}

watch(faviconUrl, (href) => {
    updateFavicon(href)
}, { immediate: true })

const handleMobileNavClick = async (item, event) => {
    if (item.path !== '/mobile/camera') return
    event?.preventDefault?.()
    await requestPhotoLocation()
    await router.push(item.path)
}

const mobileNavItems = computed(() => isSurveyor.value
    ? [
        { label: 'Current Reports', path: '/general-claims?type=general_claims', match: '/general-claims', icon: Inbox },
        { label: 'Submitted Reports', path: '/submitted-reports', match: '/submitted-reports', icon: FileText },
        { label: 'Upload Documents', path: '/upload-documents', match: '/upload-documents', icon: Upload },
        { label: 'Upload Photos', path: '/mobile/camera', match: '/mobile/camera', icon: Camera },
    ]
    : [
        { label: 'Dashboard', path: '/dashboard', match: '/dashboard', icon: BarChart3 },
        { label: 'Intimation', path: '/general-claims', match: '/general-claims', icon: ClipboardList },
        { label: 'Surveyor', path: '/surveyor-list', match: '/surveyor-list', icon: Users },
        { label: 'Documents', path: '/upload-documents', match: '/upload-documents', icon: Upload },
        { label: 'Photos', path: '/mobile/camera', match: '/mobile/camera', icon: Camera },
    ])

const hasPermission = (perm) => {
    // if (hasRole(auth.user, 'super_admin')) return true
    if (hasRole(auth.user, ['super_admin', 'admin'])) return true
    const result = auth.user?.permissions?.includes(perm) ?? false
    return result
}
// const isSuperAdmin = computed(() => hasRole(auth.user, 'super_admin'))
const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

const canViewMarket = computed(() => auth.user?.permissions?.includes('view market search') || isSuperAdmin.value)
// Navigation items
const navItems = computed(() => {
    const documentManagementChildren = []

    if (hasPermission('view document') || hasPermission('view document category')) {
        documentManagementChildren.push({ label: 'Dashboard', icon: LayoutDashboard, path: '/docs' })
    }

    if (hasPermission('view document category')) {
        documentManagementChildren.push({ label: 'Document Categories', icon: FileBadge, path: '/docs/categories' })
    }

    if (hasPermission('view document')) {
        documentManagementChildren.push({ label: 'Memos', icon: Inbox, path: '/docs/memos' })
    }

    if (hasPermission('view_all document')) {
        documentManagementChildren.push({ label: 'All Documents', icon: FilesIcon, path: '/docs/documents' })
    }

    if (!isSuperAdmin.value && hasAnyDmsDocumentPermission.value) {
        documentManagementChildren.push({ label: 'My Documents', icon: FilesIcon, path: '/docs/my-documents' })
    }

    if (hasPermission('create document workflow')) {
        documentManagementChildren.push({ label: 'Create Workflow', icon: PlusSquare, path: '/docs/workflow-setup' })
    }

    if (hasPermission('view document workflow') || hasPermission('view_all document workflow')) {
        documentManagementChildren.push({ label: 'Workflows', icon: SquareArrowOutUpRight, path: '/docs/workflows' })
    }

    if (hasPermission('view document workflow')) {
        documentManagementChildren.push({ label: 'My Workflows', icon: SquareActivity, path: '/docs/my-workflows' })
    }

    if (hasPermission('create file request')) {
        documentManagementChildren.push({ label: 'Create File Request', icon: FilePen, path: '/docs/file-requests/create' })
    }

    if (hasPermission('view_all file request')) {
        documentManagementChildren.push({ label: 'File Requests', icon: FileBoxIcon, path: '/docs/file-requests' })
    }

    if (!isSuperAdmin.value && hasPermission('view file request')) {
        documentManagementChildren.push({ label: 'My File Requests', icon: FileBoxIcon, path: '/docs/my-file-requests' })
    }

    if (hasPermission('audit_trial document')) {
        documentManagementChildren.push({ label: 'Audit Trail', icon: TriangleAlert, path: '/docs/audit-trails' })
    }

    if (hasPermission('view_archived document')) {
        documentManagementChildren.push({ label: 'Archived Documents', icon: ArchiveX, path: '/docs/archived-documents' })
    }

    if (hasPermission('view_deleted document')) {
        documentManagementChildren.push({ label: 'Removed Documents', icon: LucideTrash, path: '/docs/deleted-documents' })
    }

    const documentManagementItems = documentManagementChildren.length
        ? [{ label: 'Document Mgmt', icon: FileArchive, children: documentManagementChildren }]
        : []

    if (isSurveyor.value) {
        const surveyorItems = [
            { label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' },
            { label: 'No Claims', icon: ThumbsUp, path: '/no-claims?type=no_claims' },
            { label: 'Knock for Knock', icon: BadgeCheck, path: '/knock-for-knock?type=knock_for_knock' },
            { label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' },
            { label: 'Customer Follow Up', icon: Car, path: '/client-follow-up' },

        ]

        return surveyorItems
    }

    const items = []

    // Intimation group
    const intimationChildren = []
    if (hasPermission('view claim'))
        intimationChildren.push({ label: 'Claim Registration', icon: CheckCircle, path: '/claims' })
    if (hasPermission('assign surveyor'))
        intimationChildren.push({ label: 'Surveyor Deputation', icon: ClipboardCheck, path: '/surveyor-deputation' })
    if (hasPermission('view surveyor'))
        intimationChildren.push({ label: 'Listed Surveyor', icon: ClipboardList, path: '/surveyor-list' })
    if (intimationChildren.length)
        items.push({ label: 'Intimation', icon: Bell, children: intimationChildren })

    // Check Reports group
    const reportChildren = []
    if (hasPermission('current claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Received Reports', icon: Inbox, path: '/current-reports' })
    if (hasPermission('proceed claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Processed Reports', icon: FileCheck, path: '/current-reports?mode=forwarded' })
    if (hasPermission('proceed claim report') || hasPermission('check report'))
        reportChildren.push({ label: 'Medical Data', icon: HeartPulse, path: '/medical-data' })
    if (hasPermission('approve report') || hasPermission('view claim note'))
        reportChildren.push({ label: 'Approved Report', icon: BadgeCheck, path: '/claim-note?source=approved-report' })
    if (hasPermission('view-settled claim'))
        reportChildren.push({ label: 'Settled Reports', icon: BadgeCheck, path: '/settled-claims' })
    if (reportChildren.length)
        items.push({ label: 'Check Reports', icon: FileText, children: reportChildren })

    // Finance group
    const financeChildren = []
    if (hasPermission('view discharge voucher'))
        financeChildren.push({ label: 'Discharge Voucher', icon: Receipt, path: '/dv-voucher' })
    if (hasPermission('view claim note'))
        financeChildren.push({ label: 'Claim Note', icon: FileText, path: '/claim-note' })
    if (financeChildren.length)
        items.push({ label: 'Finance', icon: DollarSign, children: financeChildren })

   

   

    // Claims group
    const claimsChildren = []
    if (hasPermission('view-settled claim'))
        claimsChildren.push({ label: 'Settled Claims', icon: CheckCircle, path: '/settled-claims' })
    if (hasPermission('view-status claim'))
        claimsChildren.push({ label: 'Claim Status', icon: Pin, path: '/claim-status' })
    if (claimsChildren.length)
        items.push({ label: 'Claims', icon: CheckCircle, children: claimsChildren })

    // Fraud Detection (Single Entry with Submenu) - All items show Coming Soon
    if (hasPermission('view fraud detection') || isAdminLike.value) {
        items.push({
            label: 'Fraud Detection',
            icon: ShieldAlert,
            children: [
                {
                    label: 'Policy-Level Red Flags',
                    icon: AlertTriangle,
                    path: '/policy-level-flags'

                },
                {
                    label: 'Accident-Level Fraud Detection',
                    icon: AlertTriangle,
                    path: '/accident-level-flags'
                },
                {
                    label: 'Document Fraud Detection',
                    icon: AlertTriangle,
                    path: '/document-level-flags'
                },
                {
                    label: 'Repair Garage Fraud Detection',
                    icon: AlertTriangle,
                    path: '/repair-garage-flags'
                },
                {
                    label: 'Miscellaneous Analytics',
                    icon: AlertTriangle,
                    path: '/miscellaneous-analytics-flags'
                }
            ]
        })
    }

    if (isAdminLike.value || hasRole(auth.user, 'branch_office')) {
        items.push({ label: 'NIA Report', icon: FileSpreadsheet, path: '/dynamic-summary-report' })
    }
     // Surveyor Section group (permission-driven)
    // NOTE: Do not gate this by `view claim`, otherwise "checker" roles will see Surveyor Section unintentionally.
    const surveyorSectionChildren = []
    if (hasPermission('view general claims'))
        surveyorSectionChildren.push({ label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' })
    if (hasPermission('view no claims'))
        surveyorSectionChildren.push({ label: 'No Claims', icon: ThumbsUp, path: '/general-claims?type=no_claims' })

    if (hasPermission('view knock for knock'))
        surveyorSectionChildren.push({ label: 'Knock for Knock', icon: BadgeCheck, path: '/general-claims?type=knock_for_knock' })
    if (hasPermission('view auto plus'))
        surveyorSectionChildren.push({ label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' })
    if (surveyorSectionChildren.length)
        items.push({ label: 'Surveyor Section', icon: Car, children: surveyorSectionChildren })
    if (hasPermission('view client follow up'))
        surveyorSectionChildren.push({ label: 'Customer Follow Up', icon: BadgeCheck, path: '/client-follow-up' })

    // HRM group
    const hrmChildren = []
    if (hasPermission('view employees'))
        hrmChildren.push({ label: 'HR Dashboard', icon: LayoutDashboard, path: '/hr/dashboard' })
    if (hasPermission('view employees'))
        hrmChildren.push({ label: 'Employees', icon: Users, path: '/hr/employees' })
    if (hasPermission('view leaves'))
        hrmChildren.push({ label: 'Leaves', icon: CalendarDays, path: '/hr/leaves' })
    if (hasPermission('clock attendance'))
        hrmChildren.push({ label: 'My Attendance', icon: Clock, path: '/hr/my-attendance' })
    if (hasPermission('view attendances')) {
        hrmChildren.push({ label: 'Daily Attendance', icon: CalendarCheck, path: '/hr/attendance/daily' })
        hrmChildren.push({ label: 'Monthly Attendance', icon: CalendarRange, path: '/hr/attendance/monthly' })
    }
    if (hasPermission('manage attendances'))
        hrmChildren.push({ label: 'Update Attendance', icon: ClockAlert, path: '/hr/attendance/manage' })
    if (hasPermission('view logbooks') || hasPermission('manage logbooks'))
        hrmChildren.push({ label: 'Vehicle Logbook', icon: Car, path: '/hr/logbook' })
    if (hasPermission('view trainings') || hasPermission('manage trainings'))
        hrmChildren.push({ label: 'Trainings', icon: GraduationCap, path: '/hr/trainings' })
    if (hasPermission('view trainers') || hasPermission('manage trainers'))
        hrmChildren.push({ label: 'Trainers', icon: Presentation, path: '/hr/trainers' })
    if (hasPermission('manage hr settings'))
        hrmChildren.push({ label: 'HR Settings', icon: Settings, path: '/hr/settings' })
    if (hrmChildren.length)
        items.push({ label: 'HRM', icon: Briefcase, children: hrmChildren })

    // User Management
    if (hasPermission('view user'))
        items.push({ label: 'User Management', icon: Users, path: '/manage' })

    // Backup Database
    if (hasPermission('backup database'))
        items.push({ label: 'Backup Data', icon: Database, path:'/backup-data'})

    // Company Settings
    if (hasPermission('manage site settings') || isAdminLike.value)
        items.push({ label: 'Company Settings', icon: Cog, path: '/company-settings' })
    if (hasPermission('manage site settings') || isAdminLike.value)
        items.push({ label: 'Schedule Language', icon: Settings, path: '/company-settings/schedule-language' })
    if (hasPermission('manage lookup types') || hasPermission('view department lookup settings') || isAdminLike.value)
        items.push({ label: 'Set Lookups', icon: Settings, path: '/underwriting/set-lookups' })

    // Underwriting group
    const underwritingChildren = []
    if (hasPermission('view claim') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Customer Management', icon: FileText, path: '/underwriting/kyc' })
        underwritingChildren.push({ label: 'Branch Management', icon: Landmark, path: '/underwriting/branches' })
        underwritingChildren.push({ label: 'Field Officer Management', icon: Users, path: '/underwriting/field-officers' })
        underwritingChildren.push({ label: 'Policy Management', icon: ClipboardList, path: '/underwriting/policy' })
        if (hasRole(auth.user, 'super_admin'))
            underwritingChildren.push({ label: 'Policy Approvals', icon: ClipboardList, path: '/underwriting/policy-approvals' })
        underwritingChildren.push({ label: 'Agency Management', icon: Users, path: '/agents' })
        underwritingChildren.push({ label: 'Technician Management', icon: Wrench, path: '/technicians' })
        underwritingChildren.push({ label: 'Product Management', icon: FileSpreadsheet, path: '/products' })
        underwritingChildren.push({ label: 'Underwriting Setup', icon: ClipboardList, path: '/underwriting-settings' })
        underwritingChildren.push({ label: 'Settings', icon: Settings, path: '/underwriting/settings' })

    }
    if (hasPermission('view policy') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Reports', icon: FileSpreadsheet, children: [
            { label: 'IRD VAT Sales Report', icon: FileSpreadsheet, path: '/underwriting/premium-collection/ird-sales-report' },
            { label: 'Sales Book (बिक्री खाता)', icon: FileSpreadsheet, path: '/underwriting/premium-collection/sales-book' },
        ] })
    }
    if (hasPermission('view accounting') || hasPermission('view bank reconciliation') || isAdminLike.value) {
        underwritingChildren.push({ label: 'Agency Commission Payment', icon: WalletMinimal, path: '/underwriting/commission-payment' })
    }
    if (
        hasPermission('manage branch sum insured limits') ||
        hasPermission('manage lookup types') ||
        hasPermission('view department lookup settings')
    ) {
        if (!underwritingChildren.some(item => item.path === '/underwriting/settings')) {
            underwritingChildren.push({ label: 'Settings', icon: Settings, children: [
                { label: 'General Settings', icon: Settings, path: '/underwriting/settings' },
                { label: 'Set Lookups', icon: Settings, path: '/underwriting/set-lookups' },
            ] })
        }
    }
    if (underwritingChildren.length)
        items.push({ label: 'Underwriting', icon: Landmark, children: underwritingChildren })

    if (hasPermission('view policy') || isAdminLike.value) {
        items.push({
            label: 'Premium Collection',
            icon: Receipt,
            children: [
                { label: 'Tax Invoice', icon: Receipt, path: '/underwriting/premium-collection/tax-invoices' },
                { label: 'Premium Collection', icon: FileSpreadsheet, path: '/underwriting/premium-collection/premium-collection' },
                { label: 'Deposit Collection', icon: WalletMinimal, path: '/underwriting/premium-collection/deposit-collection' },
                { label: 'Credit Note', icon: FileSpreadsheet, path: '/underwriting/premium-collection/credit-note' },
            ],
        })
    }

 // Reinsurance group (separate from Underwriting)
    if (hasPermission('view reinsurance') || isAdminLike.value) {
        items.push({
            label: 'Reinsurance',
            icon: ShieldAlert,
            children: [
                { label: 'Dashboard', icon: LayoutDashboard, path: '/underwriting/reinsurance-dashboard' },
                { label: 'Reinsurance & Broker Management', icon: Users, path: '/underwriting/reinsurance' },
                { label: 'Treaty Setup', icon: Cog, path: '/underwriting/reinsurance-settings' },
                { label: 'Share Distribution', icon: SquareArrowOutUpRight, path: '/underwriting/reinsurance-share-distribution' },
                { label: 'Distribution', icon: SquareActivity, path: '/underwriting/reinsurance-distribution' },
                // { label: 'Reinsurance Calculation', icon: ShieldAlert, path: '/underwriting/reinsurance-calculation' },
                { label: 'Inward Facultative', icon: Inbox, path: '/underwriting/inward-facultative' },
            ]
        })
    }

    if (documentManagementItems.length) {
        items.push(documentManagementItems[0])
    }
        // PMS group (placeholder routes — shows "Coming Soon" until pages exist)
    if (hasPermission('view claim') || isAdminLike.value) {
        items.push({
            label: 'PMS',
            icon: TrendingUp,
            children: [
                { label: 'Stocks of the Day', icon: BarChart2, path: '/pms/stocks-of-the-day' },
                { label: 'VPOC Analysis', icon: Activity, path: '/pms/vpoc-buy' },
                { label: 'Admin Trading', icon: LineChart, path: '/pms/admin-trading' },
                { label: 'Backtest Trend', icon: TrendingUp, path: '/pms/backtest-trend' },
                { label: 'Price Volume Short', icon: Activity, path: '/pms/price-volume-short' },
                { label: 'Recurring High/Low History', icon: History, path: '/pms/recurring-high-low-signal-history' },
            ]
        })
    }

    if (hasPermission('view accounting') || hasPermission('view bank reconciliation') || isAdminLike.value) {
        items.push({
            label: 'Accounting',
            icon: WalletMinimal,
            children: [
                { label: 'Dashboard', icon: Layers, path: '/accounting/dashboard' },
                ...(hasPermission('view bank reconciliation') ? [
                    { label: 'Bank accounts', icon: Landmark, path: '/accounting/bank-accounts' },
                    { label: 'Bank reconciliation', icon: BookOpen, path: '/accounting/bank-reconciliation' },
                ] : []),
                { label: 'Ledger Groups', icon: Layers, path: '/accounting/sub-types' },
                { label: 'Chart of Accounts', icon: BookOpen, path: '/accounting/chart-of-accounts' },
                { label: 'Transaction Types', icon: Tag, path: '/accounting/transaction-types' },
                { label: 'Voucher Head Mapping', icon: BookOpen, path: '/accounting/head-mapping' },
                ...(hasPermission('view accounting') || isAdminLike.value ? [voucherMenu()] : []),
                { label: 'Manage Transactions', icon: Edit3, path: '/accounting/transactions' },
                { label: 'Reports', icon: FileSpreadsheet, children: [
                    { label: 'Ledger Report', icon: BookOpen, path: '/accounting/ledger-report' },
                    { label: 'Ledger Group Summary', icon: BookOpen, path: '/accounting/group-summary' },
                    { label: 'Trial Balance', icon: BookOpen, path: '/accounting/trial-balance' },
                ] },
            ]
        })
    }

    if (hasRole(auth.user, 'super_admin')) {
        items.push({ label: 'Documentation', icon: BookOpen, path: '/documentation' })
        if (import.meta.env.DEV) items.push({ label: 'System Testing', icon: FlaskConical, path: '/system-testing' })
    }
    
    return items
})
//making a test


// ─── Active nav tracking by label (unique per item, avoids same-path conflicts) ─


const findLabelByPath = (fullPath) => {
    if (activeNavMap[fullPath]) return activeNavMap[fullPath]
    const find = items => {
        for (const item of items) {
            if (item.path === fullPath) return item.label
            const nested = find(item.children || [])
            if (nested) return nested
        }
        return null
    }
    return find(navItems.value)
}

const findParentLabelByPath = (fullPath) => navItems.value.find(item => {
    const containsPath = children => children.some(child => child.path === fullPath || containsPath(child.children || []))
    return containsPath(item.children || [])
})?.label

const syncOpenDropdowns = () => {
    const parentLabel = findParentLabelByPath(route.fullPath)
    if (parentLabel) {
        openDropdowns.value = new Set([parentLabel])
        saveOpenDropdowns()
        return
    }
    if (isDocumentManagementRoute.value) {
        const next = new Set()
        if (navItems.value.some(item => item.label === 'Document Management')) {
            next.add('Document Management')
        }
        openDropdowns.value = next
        saveOpenDropdowns()
    }
    // otherwise: leave openDropdowns untouched, no auto-open for any other group
}
watch(() => route.fullPath, () => {
    activeNavLabel.value = findLabelByPath(route.fullPath)
    comingSoonItem.value = null
    notificationOpen.value = false
    syncOpenDropdowns()
})

watch(isDocumentManagementRoute, (isDocs, wasDocs) => {
    if (isDocs) {
        if (previousSidebarCollapsed.value === null) {
            previousSidebarCollapsed.value = collapsed.value
        }
        collapsed.value = false
    } else if (wasDocs && previousSidebarCollapsed.value !== null) {
        collapsed.value = previousSidebarCollapsed.value
        previousSidebarCollapsed.value = null
    }
}, { immediate: true })

// ─── Notifications ────────────────────────────────────────────────────────────
const applyNotificationPayload = data => {
    const next = data.notifications || []
    const prevIds = seenNotificationIds.value
    const nextIds = new Set(next.map(n => n.id))
    if (prevIds.size) {
        const newest = next.find(n => !prevIds.has(n.id))
        if (newest) {
            toast.info(newest.data?.title || 'New notification', {
                description: newest.data?.message || '',
            })
        }
    }
    seenNotificationIds.value = nextIds
    notifications.value = next
    unreadCount.value = data.unread_count || 0
}

const loadNotifications = async ({ force = false } = {}) => {
    const now = Date.now()
    if (notificationLoading) return
    if (!force && document.hidden) return
    if (!force && now - lastNotificationLoadAt < NOTIFICATION_MIN_GAP_MS) return
    notificationLoading = true
    lastNotificationLoadAt = now
    try {
        const { data } = await api.get('/api/notifications')
        applyNotificationPayload(data)
    } catch {
        notifications.value = []
        unreadCount.value = 0
    } finally {
        notificationLoading = false
    }
}

const closeAllDropdowns = (e) => {
    const isNotificationClick = e.target.closest('.notification-dropdown') ||
        e.target.closest('button[aria-label="Notifications"]') // fallback
    const isProfileClick = e.target.closest('.profile-dropdown')

    if (!isNotificationClick && !isProfileClick) {
        notificationOpen.value = false
        profileOpen.value = false
    }
}

const toggleDropdown = (label) => {
    openDropdowns.value = openDropdowns.value.has(label) ? new Set() : new Set([label])
    saveOpenDropdowns()
}

const toggleSidebarCollapsed = () => {
    if (isDocumentManagementRoute.value) {
        collapsed.value = false
        hovered.value = false
        return
    }

    collapsed.value = !collapsed.value
    hovered.value = false
}

const setActiveNav = (label, path) => {
    activeNavLabel.value = label
    if (path) activeNavMap[path] = label
    saveActiveNav()
}

const showComingSoon = (item) => {
    comingSoonItem.value = item
    sidebarOpen.value = false
}

const toggleNotifications = async () => {
    notificationOpen.value = !notificationOpen.value
    profileOpen.value = false
    if (notificationOpen.value) await loadNotifications({ force: true })
}

const markNotificationRead = async (notification) => {
    if (notification.read_at) return
    notification.read_at = new Date().toISOString()
    unreadCount.value = Math.max(0, unreadCount.value - 1)
    try {
        await api.post(`/api/notifications/${notification.id}/read`)
    } catch {
        // console.error('Failed to mark notification as read:', error)
        // Revert optimistic update on failure
        notification.read_at = null
        unreadCount.value += 1
    }
}

const openNotification = async (notification) => {
    await markNotificationRead(notification)
    notificationOpen.value = false
    if (notification.data?.route) {
        const roleNames = auth.user?.role_names || []
        const isCheckerApproverVerifier = roleNames.includes('checker') || roleNames.includes('approver') || roleNames.includes('verifier') ||
            hasRole(auth.user, ['checker', 'approver', 'verifier'])
        const isSurveyAssignment = notification.data?.notification_type === 'survey_assignment'
            || notification.data?.type === 'survey_assignment'
        
        // Determine the correct target path based on claim type for survey assignments
        const targetPath = isAccountant.value && (notification.data.route === '/submitted-reports' || notification.data.route === '/current-reports')
            ? '/forwarded-cases'
            : isCheckerApproverVerifier && notification.data.route === '/submitted-reports'
                ? '/current-reports'
                : isSurveyAssignment && notification.data.route === '/current-reports'
                    ? '/general-claims'
                    : notification.data.route
        // Prioritize claim_id over client_id for more specific filtering
        const query = notification.data.claim_id
            ? {
                claim_id: notification.data.claim_id,
            }
            : notification.data.client_id
                ? { client_id: notification.data.client_id }
                : {}
        if (isSurveyAssignment && targetPath === '/general-claims') {
            const rawType = notification.data.claim_sub_type || notification.data.sub_type || notification.data.type || ''
            const normalizedType = String(rawType || '').trim().toLowerCase()
            const typeMap = {
                general_claim: 'general_claims',
                general_claims: 'general_claims',
                no_claim: 'no_claims',
                no_claims: 'no_claims',
                knock_for_knock: 'knock_for_knock',
                auto_plus: 'auto_plus',
                survey_assignment: 'general_claims',
            }
            query.type = typeMap[normalizedType] || normalizedType || 'general_claims'
        }
        
        router.push({ path: targetPath, query })
    } else if (notification.data?.url) {
        try {
            const urlObj = new URL(notification.data.url)
            router.push({ path: urlObj.pathname, query: Object.fromEntries(urlObj.searchParams) })
        } catch {
            router.push(notification.data.url)
        }
    } else if (notification.data?.claim_id) {
        router.push({ path: '/claims', query: { claim_id: notification.data.claim_id } })
    }
}
const markAllNotificationsRead = async () => {
    await Promise.all(notifications.value.map(markNotificationRead))
    notificationOpen.value = false
}

const formatNotificationTime = (value) => value ? new Date(value).toLocaleString() : ''

const handleLogout = async () => {
    try {
        sessionStorage.removeItem('warningClosed')
        await auth.logout()
    } finally {
        profileOpen.value = false
        await router.replace('/login')
    }
}


// On-screen log collector for mobile debugging
const logs = ref([])
const showLogs = ref(false)
const maxLogs = 200
const pushLog = (type, args) => {
    try {
        const msg = `[${new Date().toISOString()}] ${type} - ${args.map(a => (typeof a === 'object' ? JSON.stringify(a) : String(a))).join(' ')}`
        logs.value.push(msg)
        if (logs.value.length > maxLogs) logs.value.shift()
    } catch { /* ignore */ }
}

let _origLog = console.log
let _origError = console.error
let _origWarn = console.warn

const _overrideConsole = () => {
    console.error = (...args) => { _origError(...args); pushLog('ERROR', args) }
    console.warn = (...args) => { _origWarn(...args); pushLog('WARN', args) }
}

const _restoreConsole = () => {
    console.log = _origLog
    console.error = _origError
    console.warn = _origWarn
}
const showLabel = ref(!props.sidebarCollapsed)
let labelTimer = null

watch([collapsed, hovered], ([c, h]) => {
    clearTimeout(labelTimer)
    if (!c || h) {
        showLabel.value = true
    } else {
        labelTimer = setTimeout(() => { showLabel.value = false }, 150)
    }
})

// Visual viewport keyboard detection: add/remove class on html to allow CSS adjustments
const handleViewportChange = () => {
    try {
        const vv = window.visualViewport
        const vh = window.innerHeight
        const current = vv ? vv.height : window.innerHeight
        const keyboardOpen = current < vh - 150
        if (keyboardOpen) document.documentElement.classList.add('keyboard-open')
        else document.documentElement.classList.remove('keyboard-open')
    } catch (err) { console.log('viewport check error', err) }
}

onMounted(() => {
    activeNavLabel.value = findLabelByPath(route.fullPath)
    siteSettings.loadPublicSettings()
    syncOpenDropdowns()

    _overrideConsole()

    // Add click outside listener
    document.addEventListener('click', closeAllDropdowns)

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', handleViewportChange)
    } else {
        window.addEventListener('resize', handleViewportChange)
    }
    setTimeout(handleViewportChange, 300)
})

onBeforeUnmount(() => {
    _restoreConsole()

    // Remove click outside listener
    document.removeEventListener('click', closeAllDropdowns)

    if (window.visualViewport) {
        window.visualViewport.removeEventListener('resize', handleViewportChange)
    } else {
        window.removeEventListener('resize', handleViewportChange)
    }
})
import { inject, provide } from 'vue'
import AppShell from '@/layouts/AppShell.vue'

defineOptions({ inheritAttrs: false })

// A page shown in an internal tab is already inside the sidebar and header.
const insideShell = inject('insideAppShell', false)
provide('insideAppShell', true)
</script>
