import { computed } from 'vue'

export function useInstallmentSchedule(policy, config, fields = { value: [] }) {
  const isRowCountFieldVisible = computed(() => {
    const field = (fields.value || []).find((f) => f.value === config?.row_count_field)
    if (!field?.visibleIf?.field) return true
    return String(policy[field.visibleIf.field] ?? '') === String(field.visibleIf.value ?? '')
  })

  const isPercentageType = computed(() => {
    const value = String(policy[config?.type_installment_field] ?? '')
    return /percentage/i.test(value)
  })
  const rowCount = computed(() => {
    if (isPercentageType.value) return 2
    return isRowCountFieldVisible.value ? Number(policy[config?.row_count_field] || 0) : 0
  })

  const totalPremium = computed(() => Number(policy[config?.premium_source_field] || 0))
  const showExchangeRate = computed(() => Boolean(config?.show_exchange_rate))

  const equalInstallmentAmount = computed(() =>
    rowCount.value ? totalPremium.value / rowCount.value : 0,
  )

  function recalcRow(row) {
    row.installment_amount = isPercentageType.value
      ? totalPremium.value * ((Number(row.percentage) || 0) / 100)
      : equalInstallmentAmount.value
    row.premium_npr = showExchangeRate.value
      ? row.installment_amount * (Number(row.exchange_rate) || 0)
      : row.installment_amount
    row.vat = row.premium_npr * 0.13
    row.total_npr = row.premium_npr + (Number(row.policy_stamp) || 0) + row.vat
  }

  function ensureRows() {
    if (!Array.isArray(policy.installment_rows)) policy.installment_rows = []
    const rows = policy.installment_rows
    const count = rowCount.value

    if (rows.length > count) rows.length = count
    while (rows.length < count) {
      rows.push({
        exchange_rate: '',
        policy_stamp: rows.length === 0 ? 20 : 0,
        percentage: '',
      })
    }

    rows.forEach((row) => {
      if (row.exchange_rate === undefined) row.exchange_rate = ''
      if (row.policy_stamp === undefined) row.policy_stamp = 0
      if (row.percentage === undefined) row.percentage = ''
      recalcRow(row)
    })

    const totalsRow = {
      installment_amount: rows.reduce((s, r) => s + (r.installment_amount || 0), 0),
      premium_npr: rows.reduce((s, r) => s + (r.premium_npr || 0), 0),
      policy_stamp: rows.reduce((s, r) => s + (Number(r.policy_stamp) || 0), 0),
      vat: rows.reduce((s, r) => s + (r.vat || 0), 0),
      total_npr: rows.reduce((s, r) => s + (r.total_npr || 0), 0),
      percentage: rows.reduce((s, r) => s + (Number(r.percentage) || 0), 0),
    }

    return { rows, totalsRow }
  }

  function updateCell(rowIndex, key, value) {
    const { rows } = ensureRows()
    if (!rows[rowIndex]) return
    rows[rowIndex][key] = value

    // Auto-balance the other row's percentage so both always sum to 100.
    if (key === 'percentage' && isPercentageType.value && rows.length === 2) {
      const otherIndex = rowIndex === 0 ? 1 : 0
      const entered = Number(value)
      rows[otherIndex].percentage = Number.isFinite(entered) ? Math.max(0, 100 - entered) : ''
    }

    rows.forEach(recalcRow)
    policy.installment_rows = [...rows]
  }

  return { rowCount, showExchangeRate, isPercentageType, ensureRows, updateCell }
}
