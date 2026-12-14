import { useAuthStore } from '@/stores/auth'
import { hasRole } from '@/lib/permissions'
import { computed } from 'vue'

export function useAccountingPermissions() {
  const auth = useAuthStore()

  const isSuperAdmin = computed(() => hasRole(auth.user, ['super_admin', 'admin']))

  const canViewBankReconciliation = computed(() => auth.user?.permissions?.includes('view bank reconciliation') || false)
  const canManageBankReconciliation = computed(() => auth.user?.permissions?.includes('manage bank reconciliation') || false)
  const canCloseBankReconciliation = computed(() => auth.user?.permissions?.includes('close bank reconciliation') || false)

  const canViewSubTypes = computed(
    () => auth.user?.permissions?.includes('view_subtype accounting') || isSuperAdmin.value,
  )

  const canCreateSubType = computed(
    () => auth.user?.permissions?.includes('create_subtype accounting') || isSuperAdmin.value,
  )

  const canViewTransactionTypes = computed(
    () =>
      auth.user?.permissions?.includes('view_transaction_type accounting') || isSuperAdmin.value,
  )

  const canCreateTransactionType = computed(
    () =>
      auth.user?.permissions?.includes('create_transaction_type accounting') || isSuperAdmin.value,
  )

  const canViewChartOfAccounts = computed(
    () =>
      auth.user?.permissions?.includes('view_chart_of_account accounting') || isSuperAdmin.value,
  )

  const canCreateChartOfAccount = computed(
    () =>
      auth.user?.permissions?.includes('create_chart_of_account accounting') || isSuperAdmin.value,
  )

  const canViewTransactionEntries = computed(
    () =>
      auth.user?.permissions?.includes('view_transaction_entry accounting') || isSuperAdmin.value,
  )

  const canCreateTransactionEntry = computed(
    () =>
      auth.user?.permissions?.includes('create_transaction_entry accounting') || isSuperAdmin.value,
  )

  const canViewVendors = computed(
    () => auth.user?.permissions?.includes('view_vendor accounting') || isSuperAdmin.value,
  )

  const canCreateVendor = computed(
    () => auth.user?.permissions?.includes('create_vendor accounting') || isSuperAdmin.value,
  )

  // Voucher head mapping uses the plain accounting permissions, like its API routes.
  const canViewHeadMapping = computed(
    () => auth.user?.permissions?.includes('view accounting') || isSuperAdmin.value,
  )

  const canEditHeadMapping = computed(
    () =>
      ['create accounting', 'edit accounting', 'delete accounting'].every((permission) =>
        auth.user?.permissions?.includes(permission),
      ) || isSuperAdmin.value,
  )

  return {
    canViewHeadMapping,
    canEditHeadMapping,
    canViewBankReconciliation,
    canManageBankReconciliation,
    canCloseBankReconciliation,
    isSuperAdmin,
    canViewSubTypes,
    canCreateSubType,
    canViewTransactionTypes,
    canCreateTransactionType,
    canViewChartOfAccounts,
    canCreateChartOfAccount,
    canViewTransactionEntries,
    canCreateTransactionEntry,
    canViewVendors,
    canCreateVendor,
  }
}
