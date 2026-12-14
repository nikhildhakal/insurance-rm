import { ref, onBeforeUnmount, onDeactivated, onActivated } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { usePolicyRateRows } from './usePolicyRateRows'

export function usePolicyRiskRates(rateScope, setSaveState, saveErrorMessage) {
  const riskPremium = ref([])
  const rateFormRef = ref(null)
  const loading = ref(false)

  const isEditingMarineRates = ref(false)
  let unmounted = false
  onBeforeUnmount(() => {
    unmounted = true
  })
  onDeactivated(() => {
    unmounted = true
  })
  onActivated(() => {
    unmounted = false
  })
  const { defaultRateRows, displayRateRow, hasCalculationRows, renumberRowsInCurrentOrder } =
    usePolicyRateRows(riskPremium)

  async function loadRiskPremium() {
    loading.value = true
    try {
      if (!rateScope.department_id || !rateScope.product_id) {
        riskPremium.value = []
        return
      }
      const { data } = await api.get('/api/policy/risk-premium', { params: rateScope })
      if (unmounted) return
      const rows = data.data ?? []
      riskPremium.value = rows.map((row) => ({
        ...displayRateRow(row),
        premium_amount: row.premium_amount ?? '0',
      }))
    } finally {
      loading.value = false
    }
  }

  function addRateRow() {
    if (rateFormRef.value && rateFormRef.value.addRow) {
      rateFormRef.value.addRow()
    }
  }

  function addRateGroup() {
    if (rateFormRef.value && rateFormRef.value.addGroup) {
      rateFormRef.value.addGroup()
    }
  }

  async function saveRiskPremium(showSuccess = true) {
    if (!rateScope.department_id || !rateScope.product_id)
      return toast.error('Select department and product first.')
    const targetDepartmentId = rateScope.department_id
    const targetProductId = rateScope.product_id
    setSaveState('risk', 'saving')
    try {
      // Ensure rows with custom formula percent literals carry a rate value (e.g. "50%")
      const prepared = (riskPremium.value || []).map((r) => {
        try {
          if ((!r.rate || Number(r.rate) === 0) && r.custom_formula_expression) {
            const m = String(r.custom_formula_expression).match(
              /([+-]?(?:\d+(?:\.\d+)?|\.\d+))\s*%/,
            )
            if (m) {
              // store as numeric percent (50 => 50)
              return { ...r, rate: Number(m[1]) }
            }
          }
        } catch {
          // ignore
        }
        return r
      })
      const normalizedRiskPremium = renumberRowsInCurrentOrder(prepared)
      await api.post('/api/policy/risk-premium', {
        department_id: targetDepartmentId,
        product_id: targetProductId,
        risk_premium: normalizedRiskPremium,
      })
      if (unmounted) return false
      if (
        rateScope.department_id === targetDepartmentId &&
        rateScope.product_id === targetProductId
      ) {
        await loadRiskPremium()
        if (unmounted) return false
        rateFormRef.value?.clearSortDirty?.()
      }
      setSaveState('risk', 'saved')
      if (showSuccess) toast.success('Risk premium rates saved')
      return true
    } catch (error) {
      if (unmounted) return false
      setSaveState('risk', 'idle')
      toast.error(saveErrorMessage(error, 'Could not save risk premium rates.'))
      return false
    }
  }

  async function reorderRiskPremium(rows) {
    if (!rateScope.department_id || !rateScope.product_id)
      return toast.error('Select department and product first.')
    const normalizedRiskPremium = renumberRowsInCurrentOrder(rows)
    await api.post('/api/policy/risk-premium', {
      ...rateScope,
      risk_premium: normalizedRiskPremium,
    })
    if (unmounted) return
    await loadRiskPremium()
    if (unmounted) return
    rateFormRef.value?.clearSortDirty?.()
    toast.success('Sort order reordered')
  }

  return {
    riskPremium,
    rateFormRef,
    isEditingMarineRates,
    defaultRateRows,
    displayRateRow,
    hasCalculationRows,
    renumberRowsInCurrentOrder,
    loadRiskPremium,
    addRateRow,
    addRateGroup,
    saveRiskPremium,
    reorderRiskPremium,
    loading,
  }
}
