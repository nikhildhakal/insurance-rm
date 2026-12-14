<template>
    <div v-if="open" @click="$emit('close')" class="fixed inset-0 bg-black/50 z-20 md:hidden cursor-pointer" />

        <aside
            :class="[
                'app-sidebar fixed md:sticky md:top-0 z-30 h-dvh flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 transition-all duration-300 overflow-hidden',
                (collapsed && !hovered) ? 'w-16' : 'w-56',
                open ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
            ]"
            @mouseenter="$emit('hover', true)"
            @mouseleave="$emit('hover', false)"
        >
            <div class="h-11 flex items-center gap-2 px-3 border-b border-gray-200 dark:border-gray-800 overflow-hidden">
                <img :src="logoUrl" class="w-6 h-6 object-contain flex-shrink-0" :alt="companyName" />
                <router-link v-if="!collapsed || hovered" :to="homeTarget" class="flex-1 min-w-0 overflow-hidden">
                    <p class="text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800 leading-tight whitespace-nowrap truncate">
                        {{ companyName }}
                    </p>
                </router-link>
                <button @click="$emit('toggle-collapse')" class="ml-auto hidden md:flex p-1.5 rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer flex-shrink-0 translate-x-4">
                    <Menu class="w-4 h-4" />
                </button>
            </div>

            <div class="relative flex-1 min-h-0">
            <nav ref="navEl" @scroll.passive="updateMore" class="h-full overflow-y-auto py-2 px-2 space-y-0.5 sidebar-nav">
                <div v-for="item in navigationItems" :key="item.label">
                    <div v-if="item.children?.length">
                        <button @click="$emit('toggle-dropdown', item.label)" :class="[
                            'w-full flex items-center gap-2.5 px-2.5 py-1.5 rounded-md text-[13px] font-medium leading-5 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors',
                            (collapsed && !hovered) ? 'justify-center' : '',
                            hasActive(item.label) ? 'text-indigo-600 dark:text-indigo-400' : ''
                        ]" :title="(collapsed && !hovered) ? item.label : ''">
                            <component :is="item.icon" class="w-4 h-4 flex-shrink-0" />
                            <span v-show="!collapsed || hovered" class="flex-1 text-left overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">
                                {{ item.label }}
                            </span>
                            <ChevronDown v-show="!collapsed || hovered" class="w-3.5 h-3.5 text-gray-400 transition-transform duration-200 flex-shrink-0" :class="{ 'rotate-180': openDropdowns.has(item.label) }" />
                        </button>

                        <Transition name="dropdown">
                            <div v-show="(!collapsed || hovered) && openDropdowns.has(item.label)" class="ml-3.5 mt-0.5 mb-1 pl-1.5 border-l border-gray-200 dark:border-gray-700 space-y-0.5">
                                <template v-for="child in item.children" :key="child.label">
                                    <button v-if="child.children?.length" type="button"
                                        @mouseenter="openFlyout(child, $event)" @mouseleave="scheduleClose" @click="toggleFlyout(child, $event)"
                                        :aria-expanded="flyout?.item.label === child.label" aria-haspopup="menu"
                                        :class="[rowClass, 'w-full text-left', flyout?.item.label === child.label ? 'bg-gray-100 dark:bg-gray-800' : '', hasActive(`${item.label}>${child.label}`) ? 'text-indigo-600 dark:text-indigo-400 font-medium' : '']">
                                        <component :is="child.icon" class="w-3.5 h-3.5 flex-shrink-0" />
                                        <span class="flex-1 overflow-hidden whitespace-nowrap truncate" :title="child.label">{{ short(child.label) }}</span>
                                        <ChevronRight class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" />
                                    </button>
                                    <router-link v-else-if="child.path" :to="child.path" @click="$emit('navigate', child.label, child.path)" :class="[
                                        rowClass,
                                        isLeaf(`${item.label}>${child.label}`) ? activeClass : ''
                                    ]">
                                        <component :is="child.icon" class="w-3.5 h-3.5 flex-shrink-0" />
                                        <span v-show="!collapsed || hovered" class="overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">{{ short(child.label) }}</span>
                                    </router-link>
                                    <button v-else type="button" @click="$emit('coming-soon', child)" :class="[rowClass, 'w-full text-left']">
                                        <component :is="child.icon" class="w-3.5 h-3.5 flex-shrink-0" />
                                        <span v-show="!collapsed || hovered" class="overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">{{ short(child.label) }}</span>
                                    </button>
                                </template>
                            </div>
                        </Transition>
                    </div>

                    <a v-else-if="item.external" :href="item.path" :target="item.target || '_self'" :rel="item.target === '_blank' ? 'noopener noreferrer' : undefined" :class="linkClass" :title="collapsed && !hovered ? item.label : ''">
                        <component :is="item.icon" class="w-4 h-4 flex-shrink-0" />
                        <span v-show="!collapsed || hovered" class="overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">{{ item.label }}</span>
                    </a>

                    <router-link v-else-if="item.path" :to="item.path" @click="$emit('navigate', item.label, item.path)" :class="[linkClass, isLeaf(item.label) ? activeClass : '']" :title="collapsed && !hovered ? item.label : ''">
                        <component :is="item.icon" class="w-4 h-4 flex-shrink-0" />
                        <span v-show="!collapsed || hovered" class="overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">{{ item.label }}</span>
                    </router-link>

                    <button v-else type="button" @click="$emit('coming-soon', item)" :class="[linkClass, 'w-full text-left']" :title="collapsed && !hovered ? item.label : ''">
                        <component :is="item.icon" class="w-4 h-4 flex-shrink-0" />
                        <span v-show="!collapsed || hovered" class="overflow-hidden whitespace-nowrap transition-all duration-300" :class="textVisibility">{{ item.label }}</span>
                    </button>
                </div>
            </nav>
            <Transition name="flyout">
                <button v-if="more" type="button" @click="scrollMore" aria-label="Scroll down"
                    class="absolute inset-x-0 bottom-0 h-10 flex items-end justify-center pb-1 bg-gradient-to-t from-white via-white/90 to-transparent dark:from-gray-900 dark:via-gray-900/90 cursor-pointer">
                    <ChevronDown class="w-4 h-4 text-gray-400 animate-bounce" />
                </button>
            </Transition>
            </div>

            <div class="border-t border-gray-200 dark:border-gray-800 p-2">
                <button @click="$emit('toggle-collapse')" class="w-full flex items-center gap-2.5 px-2.5 py-1.5 rounded-md text-[13px] leading-5 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors" :class="collapsed && !hovered ? 'justify-center' : ''">
                    <ChevronLeft v-if="!collapsed" class="w-4 h-4 flex-shrink-0" />
                    <ChevronRight v-else class="w-4 h-4 flex-shrink-0" />
                    <span v-if="!collapsed || hovered" class="font-medium">Collapsed View</span>
                </button>
            </div>
    </aside>

    <Teleport to="body">
        <Transition name="flyout">
            <div v-if="flyout" role="menu" :style="{ top: flyout.top + 'px', left: flyout.left + 'px' }"
                class="fixed z-50 w-60 rounded-r-xl border border-l-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 shadow-[8px_0_24px_-6px_rgba(15,23,42,0.18)] p-1.5 before:absolute before:left-0 before:top-2 before:bottom-2 before:w-0.5 before:rounded-full before:bg-indigo-500"
                @mouseenter="keepFlyout" @mouseleave="leaveFlyout" @keydown.esc="flyout = null">
                <p class="px-2.5 pt-1 pb-1.5 mb-1 border-b border-gray-200 dark:border-gray-700 text-[10px] font-semibold uppercase tracking-wider text-gray-400">{{ flyout.item.label }}</p>
                <router-link v-for="c in flyout.item.children" :key="c.label" :to="c.path" role="menuitem"
                    @click="pick(c)"
                    :class="[rowClass, isLeaf(`${flyout.parent}>${flyout.item.label}>${c.label}`) ? activeClass : '']">
                    <component :is="c.icon" class="w-3.5 h-3.5 flex-shrink-0" />
                    <span class="truncate">{{ short(c.label) }}</span>
                </router-link>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import { groupNav, flattenLeaves } from '@/config/navGrouping'
import { FlaskConical, ChevronDown, ChevronLeft, ChevronRight, Menu } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { hasPermission, hasRole } from '@/lib/permissions'
import { permissionsForPath } from '@/config/routePermissions'
import { voucherMenu } from '@/config/voucherMenu'
import {
    Activity, AlertTriangle, ArchiveX, ArrowLeftRight, Award, BarChart2, BadgeCheck, Bell, BookOpen, Briefcase, CalendarCheck, CalendarDays, CalendarRange, Car, Clock, ClockAlert, CheckCircle,
    ClipboardCheck, ClipboardList, Cog, Database, DollarSign, Edit3, FileArchive, FileBadge,
    FileBoxIcon, FileCheck, FilePen, FileSpreadsheet, FileText, FilesIcon, GraduationCap, HeartPulse, History,
    Inbox, Landmark, LayoutDashboard, Layers, LineChart, LogOut, LucideTrash, MessageSquareWarning, Pin, Plane, PlusCircle, PlusSquare, Presentation,
    Receipt, Settings, ShieldAlert, SquareActivity, SquareArrowOutUpRight, Tag, ThumbsUp,
    TriangleAlert, TrendingUp, UserCog, Users, UserX, WalletMinimal, Wrench
} from 'lucide-vue-next'

const props = defineProps({
    open: Boolean,
    collapsed: Boolean,
    hovered: Boolean,
    openDropdowns: { type: Object, default: () => new Set() },
    activeNavLabel: { type: String, default: null },
    activeClass: { type: String, default: '' },
    logoUrl: String,
    companyName: String,
    homeTarget: { type: String, default: '/dashboard' },
})

const emit = defineEmits(['close', 'hover', 'toggle-collapse', 'toggle-dropdown', 'navigate', 'coming-soon'])

const auth = useAuthStore()
const can = (...perms) => hasPermission(auth.user, perms)

const rawItems = computed(() => {
    if (hasRole(auth.user, 'surveyor')) {
        return [
            { label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' },
            { label: 'No Claims', icon: ThumbsUp, path: '/no-claims?type=no_claims' },
            { label: 'Knock for Knock', icon: BadgeCheck, path: '/knock-for-knock?type=knock_for_knock' },
            { label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' },
            ...(can('view client follow-up') ? [{ label: 'Customer Follow Up', icon: Car, path: '/client-follow-up' }] : []),
        ]
    }

    const items = []
    const addGroup = (label, icon, children) => children.length && items.push({ label, icon, children })
    const intimation = []
    if (can('view claim')) intimation.push({ label: 'Claim Registration', icon: CheckCircle, path: '/claims' })
    if (can('assign surveyor')) intimation.push({ label: 'Surveyor Deputation', icon: ClipboardCheck, path: '/surveyor-deputation' })
    if (can('view surveyor')) intimation.push({ label: 'Listed Surveyor', icon: ClipboardList, path: '/surveyor-list' })
    addGroup('Intimation', Bell, intimation)

    const reports = []
    if (can('current claim report') || can('check report')) reports.push({ label: 'Received Reports', icon: Inbox, path: '/current-reports' })
    if (can('proceed claim report') || can('check report')) reports.push({ label: 'Processed Reports', icon: FileCheck, path: '/current-reports?mode=forwarded' })
    if (can('proceed claim report') || can('check report')) reports.push({ label: 'Medical Data', icon: HeartPulse, path: '/medical-data' })
    if (can('approve report') || can('view claim note')) reports.push({ label: 'Approved Report', icon: BadgeCheck, path: '/claim-note?source=approved-report' })
    if (can('view-settled claim')) reports.push({ label: 'Settled Reports', icon: BadgeCheck, path: '/settled-claims' })
    addGroup('Check Reports', FileText, reports)

    const finance = []
    if (can('view discharge voucher')) finance.push({ label: 'Discharge Voucher', icon: Receipt, path: '/dv-voucher' })
    if (can('view claim note')) finance.push({ label: 'Claim Note', icon: FileText, path: '/claim-note' })
    addGroup('Finance', DollarSign, finance)

    const claims = []
    if (can('view-settled claim')) claims.push({ label: 'Settled Claims', icon: CheckCircle, path: '/settled-claims' })
    if (can('view-status claim')) claims.push({ label: 'Claim Status', icon: Pin, path: '/claim-status' })
    addGroup('Claims', CheckCircle, claims)

    if (can('view fraud reports')) items.push({ label: 'Fraud Detection', icon: ShieldAlert, children: [
        { label: 'Policy-Level Red Flags', icon: AlertTriangle, path: '/policy-level-flags' },
        { label: 'Accident-Level Fraud Detection', icon: AlertTriangle, path: '/accident-level-flags' },
        { label: 'Document Fraud Detection', icon: AlertTriangle, path: '/document-level-flags' },
        { label: 'Repair Garage Fraud Detection', icon: AlertTriangle, path: '/repair-garage-flags' },
        { label: 'Miscellaneous Analytics', icon: AlertTriangle, path: '/miscellaneous-analytics-flags' },
    ] })
    if (can('view report') || can('view claim note')) items.push({ label: 'NIA Report', icon: FileSpreadsheet, path: '/dynamic-summary-report' })

    const documents = []
    if (can('view document') || can('view document category')) documents.push({ label: 'Dashboard', icon: LayoutDashboard, path: '/docs' })
    if (can('view document category')) documents.push({ label: 'Document Categories', icon: FileBadge, path: '/docs/categories' })
    if (can('view document')) documents.push({ label: 'Memos', icon: Inbox, path: '/docs/memos' })
    if (can('view_all document')) documents.push({ label: 'All Documents', icon: FilesIcon, path: '/docs/documents' })
    if (can('view file request')) documents.push({ label: 'My Documents', icon: FilesIcon, path: '/docs/my-documents' })
    if (can('create document workflow')) documents.push({ label: 'Create Workflow', icon: PlusSquare, path: '/docs/workflow-setup' })
    if (can('view document workflow') || can('view_all document workflow')) documents.push({ label: 'Workflows', icon: SquareArrowOutUpRight, path: '/docs/workflows' })
    if (can('view document workflow')) documents.push({ label: 'My Workflows', icon: SquareActivity, path: '/docs/my-workflows' })
    if (can('create file request')) documents.push({ label: 'Create File Request', icon: FilePen, path: '/docs/file-requests/create' })
    if (can('view_all file request')) documents.push({ label: 'File Requests', icon: FileBoxIcon, path: '/docs/file-requests' })
    if (can('audit_trial document')) documents.push({ label: 'Audit Trail', icon: TriangleAlert, path: '/docs/audit-trails' })
    if (can('view_archived document')) documents.push({ label: 'Archived Documents', icon: ArchiveX, path: '/docs/archived-documents' })
    if (can('view_deleted document')) documents.push({ label: 'Removed Documents', icon: LucideTrash, path: '/docs/deleted-documents' })
    addGroup('Document Mgmt', FileArchive, documents)

    const surveyor = []
    if (can('view general claims')) surveyor.push({ label: 'General Claims', icon: ClipboardList, path: '/general-claims?type=general_claims' })
    if (can('view no claims')) surveyor.push({ label: 'No Claims', icon: ThumbsUp, path: '/general-claims?type=no_claims' })
    if (can('view knock for knock')) surveyor.push({ label: 'Knock for Knock', icon: BadgeCheck, path: '/general-claims?type=knock_for_knock' })
    if (can('view auto plus')) surveyor.push({ label: 'Auto Plus', icon: Car, path: '/general-claims?type=auto_plus' })
    if (can('view client follow-up')) surveyor.push({ label: 'Customer Follow Up', icon: BadgeCheck, path: '/client-follow-up' })
    addGroup('Surveyor Section', Car, surveyor)

    const hrm = []
    if (can('view employees')) hrm.push({ label: 'HR Dashboard', icon: LayoutDashboard, path: '/hr/dashboard' })
    if (can('view employees')) hrm.push({ label: 'Employees', icon: Users, path: '/hr/employees' })
    // Incharges (is_leave_approver) approve their staff's leave without HR permissions.
    if (can('view leaves', 'approve leaves') || auth.user?.is_leave_approver) hrm.push({ label: 'Leaves', icon: CalendarDays, path: '/hr/leaves' })
    if (can('clock attendance')) hrm.push({ label: 'My Attendance', icon: Clock, path: '/hr/my-attendance' })
    if (can('view attendances')) hrm.push({ label: 'Daily Attendance', icon: CalendarCheck, path: '/hr/attendance/daily' })
    if (can('view attendances')) hrm.push({ label: 'Monthly Attendance', icon: CalendarRange, path: '/hr/attendance/monthly' })
    if (can('manage attendances')) hrm.push({ label: 'Update Attendance', icon: ClockAlert, path: '/hr/attendance/manage' })
    if (can('view logbooks', 'manage logbooks')) hrm.push({ label: 'Vehicle Logbook', icon: Car, path: '/hr/logbook' })
    if (can('view trainings', 'manage trainings')) hrm.push({ label: 'Trainings', icon: GraduationCap, path: '/hr/trainings' })
    if (can('view trainers', 'manage trainers')) hrm.push({ label: 'Trainers', icon: Presentation, path: '/hr/trainers' })
    if (can('manage hr settings')) hrm.push({ label: 'HR Settings', icon: Settings, path: '/hr/settings' })
    addGroup('HRM', Briefcase, hrm)

    const coreHr = []
    for (const [resource, label, icon] of [
        ['promotions', 'Promotions', TrendingUp],
        ['awards', 'Awards', Award],
        ['transfers', 'Transfers', ArrowLeftRight],
        ['resignations', 'Resignations', LogOut],
        ['complaints', 'Complaints', MessageSquareWarning],
        ['warnings', 'Warnings', AlertTriangle],
        ['terminations', 'Terminations', UserX],
        ['travels', 'Travels', Plane],
    ]) {
        if (can(`view ${resource}`, `manage ${resource}`)) coreHr.push({ label, icon, path: `/hr/core/${resource}` })
    }
    addGroup('Core HR', UserCog, coreHr)

    if (can('view user')) items.push({ label: 'User Management', icon: Users, path: '/manage' })
    if (can('view claim')) items.push(
        { label: 'Fiscal Year', icon: CalendarRange, path: '/underwriting/settings?tab=fiscal-years' },
        { label: 'Quarter Management', icon: CalendarDays, path: '/underwriting/settings?tab=quarters' },
    )
    if (can('backup database')) items.push({ label: 'Backup Data', icon: Database, path: '/backup-data' })
    if (can('manage site settings')) items.push(
        { label: 'Company Settings', icon: Cog, path: '/company-settings' },
        { label: 'Schedule Language', icon: Cog, path: '/company-settings/schedule-language' },
    )
    if (can('manage lookup types', 'view department lookup settings')) items.push({ label: 'Set Lookups', icon: Settings, path: '/underwriting/set-lookups' })

    const underwriting = []
    if (can('view client kyc')) underwriting.push({ label: 'Customer Management', icon: FileText, path: '/underwriting/kyc' })
    if (can('view policy')) underwriting.push(
        { label: 'Branch Management', icon: Landmark, path: '/underwriting/branches' },
        { label: 'Field Officer Management', icon: Users, path: '/underwriting/field-officers' },
        { label: 'Policy Management', icon: ClipboardList, path: '/underwriting/policy' },
        { label: 'Policy Expiry Tracking', icon: History, path: '/underwriting/policy-expiry' },
    )
    if (can('view agent')) underwriting.push({ label: 'Agency Management', icon: Users, path: '/agents' })
    if (can('view workshop')) underwriting.push({ label: 'Technician Management', icon: Wrench, path: '/technicians' })
    if (can('view product')) underwriting.push({ label: 'Product Management', icon: FileSpreadsheet, path: '/products' })
    if (can('manage underwriting settings')) underwriting.push({ label: 'Underwriting Setup', icon: ClipboardList, path: '/underwriting-settings' })
    if (can('manage underwriting settings', 'manage branch sum insured limits', 'manage lookup types', 'view department lookup settings')) {
        underwriting.push({ label: 'Settings', icon: Settings, path: '/underwriting/settings' })
    }
    if (can('view policy')) underwriting.push({ label: 'Reports', icon: FileSpreadsheet, children: [
        { label: 'IRD VAT Sales Report', icon: FileSpreadsheet, path: '/underwriting/premium-collection/ird-sales-report' },
        { label: 'Sales Book (बिक्री खाता)', icon: FileSpreadsheet, path: '/underwriting/premium-collection/sales-book' },
    ] })
    if (can('view accounting', 'view bank reconciliation')) underwriting.push({ label: 'Agency Commission Payment', icon: WalletMinimal, path: '/underwriting/commission-payment' })
    addGroup('Underwriting', Landmark, underwriting)

    if (can('view policy')) items.push({ label: 'Premium Collection', icon: Receipt, children: [
        { label: 'Tax Invoice', icon: Receipt, path: '/underwriting/premium-collection/tax-invoices' },
        { label: 'Premium Collection', icon: FileSpreadsheet, path: '/underwriting/premium-collection/premium-collection' },
        { label: 'Deposit Collection', icon: WalletMinimal, path: '/underwriting/premium-collection/deposit-collection' },
        { label: 'Credit Note', icon: FileSpreadsheet, path: '/underwriting/premium-collection/credit-note' },
    ] })

    if (can('view accounting', 'view bank reconciliation')) items.push({ label: 'Accounting', icon: WalletMinimal, children: [
        { label: 'Dashboard', icon: Layers, path: '/accounting/dashboard' },
        { label: 'Bank accounts', icon: Landmark, path: '/accounting/bank-accounts' },
        { label: 'Bank reconciliation', icon: BookOpen, path: '/accounting/bank-reconciliation' },
        { label: 'Ledger Groups', icon: Layers, path: '/accounting/sub-types' },
        { label: 'Chart of Accounts', icon: BookOpen, path: '/accounting/chart-of-accounts' },
        { label: 'Transaction Types', icon: Tag, path: '/accounting/transaction-types' },
        { label: 'Voucher Head Mapping', icon: BookOpen, path: '/accounting/head-mapping' },
        ...(can('view accounting') ? [voucherMenu()] : []),
        { label: 'Manage Transactions', icon: Edit3, path: '/accounting/transactions' },
        { label: 'Reports', icon: FileSpreadsheet, children: [
            { label: 'Ledger Report', icon: BookOpen, path: '/accounting/ledger-report' },
            { label: 'Ledger Group Summary', icon: BookOpen, path: '/accounting/group-summary' },
            { label: 'Trial Balance', icon: BookOpen, path: '/accounting/trial-balance' },
        ] },
    ] })

    if (can('view reinsurance')) items.push({ label: 'Reinsurance', icon: ShieldAlert, children: [
        { label: 'Dashboard', icon: LayoutDashboard, path: '/underwriting/reinsurance-dashboard' },
        { label: 'Reinsurance & Broker Management', icon: Users, path: '/underwriting/reinsurance' },
        { label: 'Treaty Setup', icon: Cog, path: '/underwriting/reinsurance-settings' },
        { label: 'Share Distribution', icon: SquareArrowOutUpRight, path: '/underwriting/reinsurance-share-distribution' },
        { label: 'Distribution', icon: SquareActivity, path: '/underwriting/reinsurance-distribution' },
        // { label: 'Reinsurance Calculation', icon: ShieldAlert, path: '/underwriting/reinsurance-calculation' },
        { label: 'Inward Facultative', icon: Inbox, path: '/underwriting/inward-facultative' },
    ] })
    const pms = [
        { label: 'Stocks of the Day', icon: BarChart2, path: '/pms/stocks-of-the-day' },
        { label: 'VPOC Analysis', icon: Activity, path: '/pms/vpoc-buy' },
        { label: 'Admin Trading', icon: LineChart, path: '/pms/admin-trading' },
        { label: 'Backtest Trend', icon: TrendingUp, path: '/pms/backtest-trend' },
        { label: 'Price Volume Short', icon: Activity, path: '/pms/price-volume-short' },
        { label: 'Recurring High/Low History', icon: History, path: '/pms/recurring-high-low-signal-history' },
    ].filter(item => hasPermission(auth.user, permissionsForPath(item.path)))
    addGroup('PMS', TrendingUp, pms)
    if (hasRole(auth.user, 'super_admin')) items.push({ label: 'Documentation', icon: BookOpen, path: '/documentation' })
    if (import.meta.env.DEV && hasRole(auth.user, 'super_admin')) items.push({ label: 'System Testing', icon: FlaskConical, path: '/system-testing' })

    return items
})

const navigationItems = computed(() => groupNav(rawItems.value))

// ── Active tracking: best-matching leaf by path + query, keyed by label trail ──
const route = useRoute()
const leaves = computed(() => flattenLeaves(navigationItems.value).filter(l => l.path && !l.external))
const score = (l) => {
    const [p, q = ''] = l.path.split('?')
    let s = route.path === p ? 100 : route.path.startsWith(p.replace(/\/$/, '') + '/') ? p.length : -1
    if (s < 0) return -1
    for (const [k, v] of new URLSearchParams(q)) { if (route.query[k] !== v) return -1; s += 10 }
    return s + (l.label === props.activeNavLabel ? 1 : 0)
}
const activeKey = computed(() => {
    let best = null, top = -1
    for (const l of leaves.value) { const s = score(l); if (s > top) { top = s; best = l.key } }
    return best
})
const isLeaf = key => activeKey.value === key
const hasActive = key => !!activeKey.value && activeKey.value.startsWith(key + '>')

// ── Flyout for second-level groups: stays open while hovered, closes on leave/select ──
const flyout = ref(null)
let timer
const keepFlyout = () => { clearTimeout(timer); emit('hover', true) }
const scheduleClose = () => { clearTimeout(timer); timer = setTimeout(() => (flyout.value = null), 220) }
const leaveFlyout = () => { emit('hover', false); scheduleClose() }
const openFlyout = (item, e) => {
    clearTimeout(timer)
    const r = e.currentTarget.getBoundingClientRect()
    const edge = e.currentTarget.closest('aside').getBoundingClientRect().right
    const h = item.children.length * 32 + 48
    flyout.value = { item, parent: parentOf(item), left: edge, top: Math.max(8, Math.min(r.top - 6, window.innerHeight - h - 8)) }
}
const parentOf = item => navigationItems.value.find(i => i.children?.includes(item))?.label
const toggleFlyout = (item, e) => flyout.value?.item.label === item.label ? (flyout.value = null) : openFlyout(item, e)
const pick = c => { clearTimeout(timer); flyout.value = null; emit('navigate', c.label, c.path) }
watch(() => route.fullPath, () => (flyout.value = null))
watch(() => props.open, () => (flyout.value = null))
onBeforeUnmount(() => clearTimeout(timer))

const navEl = ref(null)
const more = ref(false)
const updateMore = () => { const n = navEl.value; more.value = !!n && n.scrollHeight - n.scrollTop - n.clientHeight > 8 }
const scrollMore = () => navEl.value?.scrollBy({ top: navEl.value.clientHeight * 0.7, behavior: 'smooth' })
let ro
onMounted(() => { ro = new ResizeObserver(updateMore); ro.observe(navEl.value); updateMore() })
watch([navigationItems, () => props.openDropdowns], () => nextTick(updateMore), { deep: true })
onBeforeUnmount(() => ro?.disconnect())

const short = l => l.replace(/Management/g, 'Mgmt')
const rowClass = 'flex items-center gap-2 px-2 py-1 rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-[13px] leading-5 cursor-pointer transition-colors'
const textVisibility = computed(() => props.collapsed && !props.hovered ? 'opacity-0 max-w-0' : 'opacity-100 max-w-xs')
const linkClass = computed(() => [
    'flex items-center gap-2.5 px-2.5 py-1.5 rounded-md text-[13px] font-medium leading-5 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors',
    props.collapsed && !props.hovered ? 'justify-center' : ''
])
</script>

<style scoped>
.flyout-enter-active, .flyout-leave-active { transition: opacity .14s ease, transform .14s ease; }
.flyout-enter-from, .flyout-leave-to { opacity: 0; transform: translateX(-10px); }
aside .text-sm { white-space: normal; word-break: break-word; line-height: 1.3; }
.sidebar-nav { scrollbar-width: none; }
.sidebar-nav::-webkit-scrollbar { display: none; }
</style>
