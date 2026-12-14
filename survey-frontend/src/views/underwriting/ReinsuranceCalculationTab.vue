<script setup>
import { ref, watch, onMounted, computed } from 'vue'
import { toast } from 'vue-sonner'
import { Loader2, Plus, Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/axios'

const props = defineProps({
  departmentId: { type: [String, Number], default: '' },
  productId: { type: [String, Number], default: '' },
  fiscalYear: { type: String, default: '' },
  initialTotalSumInsured: { type: [String, Number], default: null },
  initialTotalPremium: { type: [String, Number], default: null },
  policyMode: { type: Boolean, default: false },
  policyId: { type: [String, Number], default: null },
})
const emit = defineEmits(['saved'])

let __rowIdCounter = 0
const genRowId = () => `r${Date.now()}_${++__rowIdCounter}`
const blankRow = (isNew = false) => ({ _id: genRowId(), ...(isNew ? { _newRow: true } : {}), ri_company: '', broker: '', share_percentage: isNew ? null : '0.0000', sum_insured: '0.0000', premium: '0.0000', ri_commission_rate: isNew ? null : '0.0000', ri_commission: '0.0000', tds_on_ri_commission: '0.0000', net_ri_commission: '0.0000' })
const defaultCalculationRows = () => [
  { section: 'Direct Session', sectionRowspan: 2, ...blankRow() },
  { ri_company: 'Total', is_total: true, broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },

  { section: 'Retention', sectionRowspan: 1, ri_company: 'Self Company', broker: '', share_percentage: '0.33', ri_commission_rate: '0.00' },

  { section: 'Remaining', sectionRowspan: 1, is_remaining: true, ri_company: '', broker: '', share_percentage: '89.67', ri_commission_rate: '0.00' },

  // Reinsurer row: Sum Insured / Share % are derived (see recalcReinsurerRow)
  { section: 'Quota Share', sectionRowspan: 3, ri_company: 'Reinsurer', broker: 'Broker', share_percentage: '0.00', ri_commission_rate: '0.00' },
  { ...blankRow() },
  { ri_company: 'Total', is_total: true, broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },

  { section: 'Remaining', sectionRowspan: 1, is_remaining: true, ri_company: '', broker: '', share_percentage: '89.58', ri_commission_rate: '0.00' },

  { section: 'Surplus', sectionRowspan: 3, ri_company: 'Surplus Limit', broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },
  { ...blankRow() },
  { ri_company: 'Total', is_total: true, broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },

  { section: 'Remaining', sectionRowspan: 1, is_remaining: true, ri_company: '', broker: '', share_percentage: '56.25', ri_commission_rate: '0.00' },

  { section: 'Facultative', sectionRowspan: 2, ...blankRow() },
  { ri_company: 'Total', is_total: true, broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },

  { section: 'Grand Total', sectionRowspan: 1, is_total: true, ri_company: '', broker: '', share_percentage: '0.00', ri_commission_rate: '0.00' },
].map(row => (row._id ? row : { _id: genRowId(), ...row }))

// Ensures every row in an externally-loaded array (e.g. from the API) has a
// stable _id, without altering any existing field/value on that row.
function ensureRowIds(rows) {
  return (rows || []).map(row => (row._id ? row : { _id: genRowId(), ...row }))
}

const calculationRows = ref(defaultCalculationRows())

const totalSumInsured = ref(0)
const totalPremium = ref(0)
const savingCalc = ref(false)
const initialLoading = ref(true)
const loadingCalc = ref(false)

// Percentages + per-section Max SI Limits pulled from ReinsuranceSettings.vue for this department/product
const settingPct = ref({
  direct: 0, retention: 0, quota: 0, surplus: 0,
  directMaxSI: 0, retentionMaxSI: 0, quotaMaxSI: 0,
})

async function loadSettingPercentages() {
  if (!props.departmentId || !props.productId) return
  try {
    const [{ data: settingData }, { data: treatyData }] = await Promise.all([
      api.get('/api/reinsurance-settings', {
        params: { department_id: props.departmentId, product_id: props.productId, year: props.fiscalYear },
      }),
      api.get('/api/treaties', { params: { year: props.fiscalYear } }),
    ])
    const row = (settingData.data || settingData)[0]
    const treatyRows = (treatyData.data || treatyData).filter(t =>
      String(t.department_id) === String(props.departmentId) &&
      String(t.product_id) === String(props.productId) &&
      !t.disabled
    )
    const treatyValue = (type, field) => {
      const treaty = treatyRows.find(t => String(t.treaty_type || '').trim().toLowerCase() === type)
      return treaty?.[field] ?? null
    }
    settingPct.value = {
      direct: Number(treatyValue('direct session', 'percent_limit') ?? row?.direct_cession_percentage) || 0,
      retention: Number(treatyValue('retention', 'percent_limit') ?? row?.retention_percentage) || 0,
      quota: Number(treatyValue('quota share', 'percent_limit') ?? row?.quota_share_percentage) || 0,
      surplus: Number(treatyValue('surplus', 'amount_limit') ?? row?.surplus) || 0,
      // Fall back to the old hardcoded caps if a saved setting predates these fields
      directMaxSI: Number(row?.direct_cession_maximum_si_limit) || 0,
      retentionMaxSI: Number(row?.retention_maximum_si_limit) || RETENTION_CAP,
      quotaMaxSI: Number(row?.quota_share_maximum_si_limit) || REINSURER_CAP,
    }
  } catch {
    settingPct.value = { direct: 0, retention: 0, quota: 0, surplus: 0, directMaxSI: 0, retentionMaxSI: RETENTION_CAP, quotaMaxSI: REINSURER_CAP }
  }
}

// Apply fetched setting percentages into default rows' Share % (only used on defaults, never overwrites saved rows)
function applySettingPercentages(onlyEmpty = false) {
  const setShare = (row, value) => {
    if (!onlyEmpty || !parseNum(row.share_percentage)) row.share_percentage = value.toFixed(4)
  }
  calculationRows.value.forEach(row => {
    if (row.section === 'Direct Session' && !row.is_total) setShare(row, settingPct.value.direct)
    if (row.section === 'Retention') setShare(row, settingPct.value.retention)
    if (row.section === 'Quota Share' && row.ri_company === 'Reinsurer') setShare(row, settingPct.value.quota)
    // Only the configured placement receives the treaty value. Other placement
    // rows must start at zero and remain available for manual entry.
    if (row.section === 'Quota Share' && !row.is_total && row.ri_company !== 'Reinsurer' && !parseNum(row.share_percentage)) row.share_percentage = '0.0000'
    if (row.section === 'Surplus' && row.ri_company === 'Surplus Limit') {
      row.share_percentage = '0.0000'
    }
    if (row.section === 'Surplus' && !row.is_total && row.ri_company !== 'Surplus Limit') {
      row.share_percentage = '0.0000'
    }
  })
}

const parseNum = v => Number(String(v ?? '').replace(/,/g, '')) || 0
const formatNum = v => {
  const number = parseNum(v)
  return Number.isFinite(number) ? number.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }) : '0.0000'
}
function isCompanyShareRow(row) {
  return !row.is_total && !row.is_remaining &&
    !['Reinsurer', 'Surplus Limit'].includes(row.ri_company)
}
const highestCompanyShare = computed(() => Math.max(
  0,
  ...calculationRows.value.filter(isCompanyShareRow).map(row => parseNum(row.share_percentage)),
))
function isHighestShareRow(row) {
  const share = parseNum(row.share_percentage)
  return isCompanyShareRow(row) && share > 0 && share === highestCompanyShare.value
}
const calculationNumericFields = ['share_percentage', 'sum_insured', 'premium', 'ri_commission_rate', 'ri_commission', 'tds_on_ri_commission', 'net_ri_commission']
const RETENTION_CAP = 10000000
const REINSURER_CAP = 2500000

function recalcCalcRow(row) {
  const share = parseNum(row.share_percentage)
  const premiumVal = totalPremium.value * share / 100
  row.sum_insured = formatNum(totalSumInsured.value * share / 100)
  row.premium = formatNum(premiumVal)
  const rate = parseNum(row.ri_commission_rate)
  const commission = premiumVal * rate / 100
  const tds = commission * 0.05
  row.ri_commission = formatNum(commission)
  row.tds_on_ri_commission = formatNum(tds)
  row.net_ri_commission = formatNum(commission - tds)
}

// Until the user manually edits this row (Share % or Sum Insured), its Sum Insured
// mirrors the Retention Max SI Limit from ReinsuranceSettings.vue (falls back to the
// legacy RETENTION_CAP constant if that setting isn't saved yet) — same idea as how
// the Surplus Limit row always mirrors its setting. Once touched, it's driven by
// whichever field the user entered, still clamped so it can never exceed the limit.
function recalcRetentionRow(row) {
  const limit = settingPct.value.retentionMaxSI || RETENTION_CAP

  if (!row._touched) {
    const configuredShare = Number(settingPct.value.retention) || parseNum(row.share_percentage)
    const configuredSumInsured = totalSumInsured.value * configuredShare / 100
    const sumInsured = Math.min(configuredSumInsured, limit)
    const share = totalSumInsured.value ? (sumInsured / totalSumInsured.value) * 100 : configuredShare
    row.sum_insured = formatNum(sumInsured)
    row.share_percentage = share.toFixed(4)
    const premiumVal = totalPremium.value * share / 100
    row.premium = formatNum(premiumVal)
    const rate = parseNum(row.ri_commission_rate)
    const commission = premiumVal * rate / 100
    const tds = commission * 0.05
    row.ri_commission = formatNum(commission)
    row.tds_on_ri_commission = formatNum(tds)
    row.net_ri_commission = formatNum(commission - tds)
    return
  }

  recalcCalcRow(row)
  if (parseNum(row.sum_insured) > limit) {
    row.sum_insured = formatNum(limit)
    const cappedShare = totalSumInsured.value ? (limit / totalSumInsured.value) * 100 : 0
    row.share_percentage = cappedShare.toFixed(4)
    const cappedPremium = totalPremium.value * cappedShare / 100
    row.premium = formatNum(cappedPremium)
    const rate = parseNum(row.ri_commission_rate)
    const commission = cappedPremium * rate / 100
    const tds = commission * 0.05
    row.ri_commission = formatNum(commission)
    row.tds_on_ri_commission = formatNum(tds)
    row.net_ri_commission = formatNum(commission - tds)
  }
}

// Sum Insured = Total Sum Insured - preceding Total.Sum Insured - Retention.Sum Insured
// Premium = Total Premium - preceding Total.Premium - Retention.Premium ; Share % = Sum Insured / Total Sum Insured * 100
function recalcRemainingRow(row, lastTotalRow, retentionRow) {
  const sumInsuredVal = Math.max(0, totalSumInsured.value - parseNum(lastTotalRow?.sum_insured) - parseNum(retentionRow?.sum_insured))
  row.sum_insured = formatNum(sumInsuredVal)
  const premiumVal = Math.max(0, totalPremium.value - parseNum(lastTotalRow?.premium) - parseNum(retentionRow?.premium))
  row.premium = formatNum(premiumVal)
  const share = totalSumInsured.value ? (sumInsuredVal / totalSumInsured.value) * 100 : 0
  row.share_percentage = share.toFixed(4)
  row.ri_commission = formatNum(0)
  row.tds_on_ri_commission = formatNum(0)
  row.net_ri_commission = formatNum(0)
}

// Sum Insured = IF(preceding Remaining.Sum Insured > Quota Share Max SI Limit, that limit, that value) ; Share % = Sum Insured / Total Sum Insured * 100
function recalcReinsurerRow(row, remainingRow) {
  const limit = settingPct.value.quotaMaxSI || REINSURER_CAP
  const remVal = parseNum(remainingRow?.sum_insured)
  const sumInsuredVal = remVal > limit ? limit : remVal
  row.sum_insured = formatNum(sumInsuredVal)
  const share = totalSumInsured.value ? (sumInsuredVal / totalSumInsured.value) * 100 : 0
  row.share_percentage = share.toFixed(4)
  row.premium = formatNum(totalPremium.value * share / 100)
  row.ri_commission = formatNum(0)
  row.tds_on_ri_commission = formatNum(0)
  row.net_ri_commission = formatNum(0)
}

function sumSection(rows, start, end, key, isMoney) {
  let s = 0
  for (let i = start; i < end; i++) {
    const row = rows[i]
    // Skip Reinsurer and Surplus Limit rows when calculating totals
    if (row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit') continue
    s += parseNum(row[key])
  }
  return isMoney ? formatNum(s) : s.toFixed(4)
}

// Sum Insured = Reinsurer.Sum Insured × Share % ; Premium = Reinsurer.Premium × Share %
function recalcQuotaShareChildRow(row, reinsurerRow) {
  const share = parseNum(row.share_percentage)
  const sumInsuredVal = parseNum(reinsurerRow.sum_insured) * share / 100
  const premiumVal = parseNum(reinsurerRow.premium) * share / 100
  row.sum_insured = formatNum(sumInsuredVal)
  row.premium = formatNum(premiumVal)
  const rate = parseNum(row.ri_commission_rate)
  const commission = premiumVal * rate / 100
  const tds = commission * 0.05
  row.ri_commission = formatNum(commission)
  row.tds_on_ri_commission = formatNum(tds)
  row.net_ri_commission = formatNum(commission - tds)
}

// Sum Insured = Remaining(before Quota Share).Sum Insured - Reinsurer.Sum Insured
// Premium = Remaining(before Quota Share).Premium - Reinsurer.Premium ; Share % = Sum Insured / Total Sum Insured * 100
function recalcRemainingAfterQuota(row, baseRemainingRow, reinsurerRow) {
  const sumInsuredVal = Math.max(0, parseNum(baseRemainingRow?.sum_insured) - parseNum(reinsurerRow?.sum_insured))
  const premiumVal = Math.max(0, parseNum(baseRemainingRow?.premium) - parseNum(reinsurerRow?.premium))
  row.sum_insured = formatNum(sumInsuredVal)
  row.premium = formatNum(premiumVal)
  const share = totalSumInsured.value ? (sumInsuredVal / totalSumInsured.value) * 100 : 0
  row.share_percentage = share.toFixed(4)
  row.ri_commission = formatNum(0)
  row.tds_on_ri_commission = formatNum(0)
  row.net_ri_commission = formatNum(0)
}

function recalcSurplusLimitRow(row) {
  // Surplus Limit shows the surplus value from ReinsuranceSettings
  const surplusValue = settingPct.value.surplus
  row.sum_insured = formatNum(surplusValue)
  row.ri_company = 'Surplus Limit'
  row.broker = ''
  // Calculate share percentage based on total sum insured
  const share = totalSumInsured.value ? (surplusValue / totalSumInsured.value) * 100 : 0
  row.share_percentage = share.toFixed(4)
  const premiumVal = totalPremium.value * share / 100
  row.premium = formatNum(premiumVal)
  row.ri_commission = formatNum(0)
  row.tds_on_ri_commission = formatNum(0)
  row.net_ri_commission = formatNum(0)
}

// Sum Insured = Total Sum Insured - Direct Total - Retention - Quota Share Total - (Surplus Limit or Surplus Total)
function recalcRemainingAfterSurplus(row, directTotalRow, retentionRow, quotaTotalRow, surplusTotalRow, surplusLimitValue) {
  const surplusTotal = parseNum(surplusTotalRow?.sum_insured)

  // Check if Surplus Total exceeds the Surplus Limit
  let surplusToSubtract = surplusTotal
  if (surplusTotal > surplusLimitValue) {
    // Only subtract the limit amount, excess goes to Facultative
    surplusToSubtract = surplusLimitValue
  }

  const sumInsuredVal = Math.max(0, totalSumInsured.value - parseNum(directTotalRow?.sum_insured) - parseNum(retentionRow?.sum_insured) - parseNum(quotaTotalRow?.sum_insured) - surplusToSubtract)
  row.sum_insured = formatNum(sumInsuredVal)
  const premiumVal = Math.max(0, totalPremium.value - parseNum(directTotalRow?.premium) - parseNum(retentionRow?.premium) - parseNum(quotaTotalRow?.premium) - (parseNum(surplusTotalRow?.premium) * (surplusToSubtract / (surplusTotal || 1))))
  row.premium = formatNum(premiumVal)
  const share = totalSumInsured.value ? (sumInsuredVal / totalSumInsured.value) * 100 : 0
  row.share_percentage = share.toFixed(4)
  row.ri_commission = formatNum(0)
  row.tds_on_ri_commission = formatNum(0)
  row.net_ri_commission = formatNum(0)
}

function recalcGrandTotalRow(row, directTotalRow, retentionRow, quotaReinsurerRow, surplusLimitRowFinal, quotaTotalRow, surplusTotalRow, facultativeTotalRow) {
  // Grand Total - sum of all sections
  const shareRows = [directTotalRow, retentionRow, quotaReinsurerRow, surplusLimitRowFinal, facultativeTotalRow]
  row.share_percentage = shareRows.reduce((s, r) => s + parseNum(r?.share_percentage), 0).toFixed(4)

  // For money columns, use section totals (which exclude Reinsurer/Surplus Limit)
  const sumRows = [directTotalRow, retentionRow, quotaTotalRow, surplusTotalRow, facultativeTotalRow]
  const sum = key => formatNum(sumRows.reduce((s, r) => s + parseNum(r?.[key]), 0))
  row.sum_insured = sum('sum_insured')
  row.premium = sum('premium')
  row.ri_commission = sum('ri_commission')
  row.tds_on_ri_commission = sum('tds_on_ri_commission')
  row.net_ri_commission = sum('net_ri_commission')
}

function refreshSectionRowspans() {
  calculationRows.value.forEach((row, index, rows) => {
    if (!row.section) return
    let end = index + 1
    while (end < rows.length && !rows[end].section) end++
    row.sectionRowspan = end - index
  })
}

function recalcAll() {
  refreshSectionRowspans()
  const rows = calculationRows.value
  let sectionStart = 0
  let currentSection = ''
  let lastTotalRow = null
  let lastTotalSection = ''
  let retentionRow = null
  let lastRemainingRow = null
  let firstRemainingRow = null
  let quotaReinsurerRow = null
  let quotaReinsurerIndex = -1
  let surplusLimitRow = null
  let surplusLimitIndex = -1
  let surplusLimitFinalRow = null
  let directTotalRow = null
  let quotaTotalRow = null
  let surplusTotalRow = null
  let facultativeTotalRow = null
  let surplusLimitValue = settingPct.value.surplus

  rows.forEach((row, i) => {
    if (row.section) { sectionStart = i; currentSection = row.section }
    if (row.is_total && !row.section) {
      let sumStart = sectionStart
      if (currentSection === 'Quota Share' && quotaReinsurerIndex > -1) sumStart = quotaReinsurerIndex + 1
      if (currentSection === 'Surplus' && surplusLimitIndex > -1) sumStart = surplusLimitIndex + 1
      // Share % sums from section start but excludes Reinsurer/Surplus Limit rows via sumSection
      row.share_percentage    = sumSection(rows, sectionStart, i, 'share_percentage', false)
      row.sum_insured         = sumSection(rows, sumStart, i, 'sum_insured', true)
      row.premium              = sumSection(rows, sumStart, i, 'premium', true)
      row.ri_commission        = sumSection(rows, sumStart, i, 'ri_commission', true)
      row.tds_on_ri_commission = sumSection(rows, sumStart, i, 'tds_on_ri_commission', true)
      row.net_ri_commission    = sumSection(rows, sumStart, i, 'net_ri_commission', true)

      // Show Treaty Setup values in section totals when the default section rows are empty.
      if (currentSection === 'Quota Share' && !parseNum(row.share_percentage)) {
        row.share_percentage = settingPct.value.quota.toFixed(4)
      }
      if (currentSection === 'Surplus' && !parseNum(row.sum_insured) && surplusLimitValue) {
        row.sum_insured = formatNum(surplusLimitValue)
        row.share_percentage = totalSumInsured.value
          ? ((surplusLimitValue / totalSumInsured.value) * 100).toFixed(4)
          : '0.0000'
        row.premium = formatNum(totalPremium.value * parseNum(row.share_percentage) / 100)
      }

      // If this is the Surplus Total row, cap it at the Surplus Limit
      if (currentSection === 'Surplus') {
        const totalSumInsuredVal = parseNum(row.sum_insured)
        if (totalSumInsuredVal > surplusLimitValue) {
          row.sum_insured = formatNum(surplusLimitValue)
          // Recalculate share percentage based on capped value
          const cappedShare = totalSumInsured.value ? (surplusLimitValue / totalSumInsured.value) * 100 : 0
          row.share_percentage = cappedShare.toFixed(4)
          const cappedPremium = totalPremium.value * cappedShare / 100
          row.premium = formatNum(cappedPremium)
          // Recalculate commission based on capped premium
          const rate = parseNum(row.ri_commission_rate)
          const commission = cappedPremium * rate / 100
          const tds = commission * 0.05
          row.ri_commission = formatNum(commission)
          row.tds_on_ri_commission = formatNum(tds)
          row.net_ri_commission = formatNum(commission - tds)
        }
        surplusTotalRow = row
        surplusLimitRow = null
        surplusLimitIndex = -1
      }

      lastTotalRow = row
      lastTotalSection = currentSection
      if (currentSection === 'Direct Session') directTotalRow = row
      if (currentSection === 'Quota Share') {
        quotaTotalRow = row
        surplusLimitRow = null
        surplusLimitIndex = -1
      }
      if (currentSection === 'Facultative') facultativeTotalRow = row
    } else if (row.section === 'Grand Total') {
      recalcGrandTotalRow(row, directTotalRow, retentionRow, quotaReinsurerRow, surplusLimitFinalRow, quotaTotalRow, surplusTotalRow, facultativeTotalRow)
    } else if (row.section === 'Retention') {
      recalcRetentionRow(row)
      retentionRow = row
    } else if (row.is_remaining) {
      if (lastTotalSection === 'Surplus') {
        recalcRemainingAfterSurplus(row, directTotalRow, retentionRow, quotaTotalRow, lastTotalRow, surplusLimitValue)
      } else if (lastTotalSection === 'Quota Share') {
        recalcRemainingAfterQuota(row, firstRemainingRow, quotaReinsurerRow)
      } else {
        recalcRemainingRow(row, lastTotalRow, retentionRow)
        if (!firstRemainingRow) firstRemainingRow = row
      }
      lastRemainingRow = row
    } else if (currentSection === 'Quota Share' && row.ri_company === 'Reinsurer') {
      recalcReinsurerRow(row, lastRemainingRow)
      quotaReinsurerRow = row
      quotaReinsurerIndex = i
    } else if (currentSection === 'Quota Share' && quotaReinsurerRow) {
      // Keep the entered child-row Share %. Treaty Setup is used only for
      // initial/default rows; it must not overwrite later user edits.
      recalcQuotaShareChildRow(row, quotaReinsurerRow)
    } else if (row.section === 'Surplus' && row.ri_company === 'Surplus Limit') {
      recalcSurplusLimitRow(row)
      surplusLimitRow = row
      surplusLimitIndex = i
      surplusLimitFinalRow = row
    } else if (currentSection === 'Surplus' && surplusLimitRow) {
      // Manual entry: child rows are calculated from the entered Share %
      // (validated on input in patchCalc to never push the section past the limit).
      if (!row.is_total && row.ri_company !== 'Surplus Limit') {
        recalcCalcRow(row)
      }
    } else if (row.section === 'Facultative' && !row.is_total) {
      // Facultative calculation based on Sum Insured values
      const surplusTotal = parseNum(surplusTotalRow?.sum_insured)

      // Calculate remaining after Direct, Retention, Quota Share
      let remainingAfterQuota = totalSumInsured.value - parseNum(directTotalRow?.sum_insured) - parseNum(retentionRow?.sum_insured) - parseNum(quotaTotalRow?.sum_insured)

      let facultativeSumInsured
      if (surplusTotal > surplusLimitValue) {
        // Excess goes to facultative
        facultativeSumInsured = Math.max(0, remainingAfterQuota - surplusLimitValue)
      } else {
        // No excess, facultative gets remaining after all sections
        facultativeSumInsured = Math.max(0, remainingAfterQuota - surplusTotal)
      }

      row.sum_insured = formatNum(facultativeSumInsured)
      const share = totalSumInsured.value ? (facultativeSumInsured / totalSumInsured.value) * 100 : 0
      row.share_percentage = share.toFixed(4)
      const premiumVal = totalPremium.value * share / 100
      row.premium = formatNum(premiumVal)
      const rate = parseNum(row.ri_commission_rate)
      const commission = premiumVal * rate / 100
      const tds = commission * 0.05
      row.ri_commission = formatNum(commission)
      row.tds_on_ri_commission = formatNum(tds)
      row.net_ri_commission = formatNum(commission - tds)
    } else {
      recalcCalcRow(row)
    }
  })
}

watch([totalSumInsured, totalPremium], recalcAll)

// Section this row belongs to, found by walking back to the nearest row with a `.section`
function getRowSection(row) {
  const idx = calculationRows.value.indexOf(row)
  for (let i = idx; i >= 0; i--) {
    if (calculationRows.value[i].section) return calculationRows.value[i].section
  }
  return ''
}

// Max allowed combined Share % for editable (company) rows in a section.
// For Surplus section, we don't enforce a cap since it uses Sum Insured values
function sectionShareCap(section) {
  if (section === 'Direct Session') return settingPct.value.direct
  if (section === 'Quota Share') return settingPct.value.quota
  if (section === 'Surplus') {
    // No cap for surplus - users can enter any percentage
    return null
  }
  if (section === 'Facultative') return 100 - settingPct.value.direct - settingPct.value.retention - settingPct.value.quota - settingPct.value.surplus
  return null
}

// Sum of Share % across editable company rows in the same section as `row`, excluding `row` itself.
function editableSectionShareSum(row) {
  const idx = calculationRows.value.indexOf(row)
  let start = idx
  while (start > 0 && !calculationRows.value[start].section) start--
  let sum = 0
  for (let i = start; i < calculationRows.value.length; i++) {
    const r = calculationRows.value[i]
    if (i > start && r.section) break
    if (r === row) continue
    if (isCompanyEditable(r)) sum += parseNum(r.share_percentage)
  }
  return sum
}

// Sum of Sum Insured across editable company rows within the Surplus section,
// excluding `row` itself. Used to cap manual entry at the Surplus Limit.
function editableSurplusSumInsuredSum(row) {
  const idx = calculationRows.value.indexOf(row)
  let start = idx
  while (start > 0 && !calculationRows.value[start].section) start--
  let sum = 0
  for (let i = start; i < calculationRows.value.length; i++) {
    const r = calculationRows.value[i]
    if (i > start && r.section) break
    if (r === row) continue
    if (isCompanyEditable(r)) sum += parseNum(r.sum_insured)
  }
  return sum
}

function patchCalc(row, key, value) {
  const section = getRowSection(row)
  if (key === 'sum_insured' && section === 'Retention') {
    // Retention's Sum Insured is directly editable, capped at the Retention Max SI Limit
    const limit = settingPct.value.retentionMaxSI || RETENTION_CAP
    const newSumInsured = parseNum(value)
    if (newSumInsured > limit + 0.01) {
      toast.error(`Retention Sum Insured cannot exceed ${formatNum(limit)}`)
      return
    }
    row._touched = true
    row.sum_insured = value
    row.share_percentage = (totalSumInsured.value ? (newSumInsured / totalSumInsured.value) * 100 : 0).toFixed(4)
    recalcAll()
    return
  }
  if (key === 'share_percentage' && section === 'Retention') {
    // Retention is a single fixed row; cap by its own Max SI Limit from settings
    const limit = settingPct.value.retentionMaxSI || RETENTION_CAP
    const newShare = parseNum(value)
    const newSumInsured = totalSumInsured.value * newShare / 100
    if (newSumInsured > limit + 0.01) {
      toast.error(`Retention Sum Insured cannot exceed ${formatNum(limit)}`)
      return
    }
    row._touched = true
  } else if (key === 'share_percentage' && isCompanyEditable(row)) {
    if (section === 'Surplus') {
      // Surplus is capped by Sum Insured (not Share %) against the Surplus Limit
      const limit = settingPct.value.surplus
      const otherSumInsured = editableSurplusSumInsuredSum(row)
      const newShare = parseNum(value)
      const newSumInsured = totalSumInsured.value * newShare / 100
      if (otherSumInsured + newSumInsured > limit + 0.01) {
        toast.error(`Surplus Sum Insured cannot exceed ${formatNum(limit)} (available: ${formatNum(Math.max(0, limit - otherSumInsured))})`)
        return
      }
    } else {
      const cap = sectionShareCap(section)
      // Only validate if cap is not null
      if (cap !== null) {
        const otherSum = editableSectionShareSum(row)
        const newValue = parseNum(value)
        const totalWithNew = otherSum + newValue
        if (totalWithNew > cap + 0.001) {
          toast.error(`${section} share % cannot exceed ${cap.toFixed(4)}% (available: ${Math.max(0, cap - otherSum).toFixed(4)}%)`)
          return
        }
      }
    }
  }
  row[key] = value
  if (key === 'share_percentage') delete row._newRow
  if (key === 'share_percentage' || key === 'ri_commission_rate') {
    recalcAll()
  }
}

function focusCalc(row, key) {
  if (parseNum(row[key]) === 0) row[key] = ''
}

function focusTotal(target) {
  if (Number(target.value) === 0) target.value = ''
}

function addCalculationRow(row) {
  if (!isCompanyEditable(row)) return
  const index = calculationRows.value.indexOf(row)
  // Always insert a genuinely blank row (Company/Broker empty, all values 0.00)
  // rather than pre-filling Share % from the section default, so it never
  // visually mirrors the clicked row's computed Sum Insured/Premium.
  const newRow = blankRow(true)
  calculationRows.value.splice(index + 1, 0, newRow)
  recalcAll()
}

function deleteCalculationRow(row) {
  if (!isCompanyEditable(row)) return
  const index = calculationRows.value.indexOf(row)
  if (row.section) {
    const next = calculationRows.value[index + 1]
    if (!next || next.section || next.is_total) {
      Object.assign(row, blankRow(), { section: row.section })
      recalcAll()
      return
    }
    next.section = row.section
  }
  calculationRows.value.splice(index, 1)
  recalcAll()
}

async function saveCalculation() {
  if (!props.departmentId || !props.productId || !props.fiscalYear) return toast.error('Select department, product and fiscal year first.')
  savingCalc.value = true
  try {
    const normalizedRows = calculationRows.value.map(row => {
      const normalizedRow = { ...row }
      calculationNumericFields.forEach(key => {
        normalizedRow[key] = formatNum(row[key])
      })
      return normalizedRow
    })
    calculationRows.value = normalizedRows

    await api.post('/api/reinsurance-settings/calculation', {
      department_id: props.departmentId,
      product_id: props.productId,
      ...(props.policyMode && props.policyId ? { policy_id: props.policyId } : {}),
      year: props.fiscalYear,
      total_sum_insured: parseNum(totalSumInsured.value),
      total_premium: parseNum(totalPremium.value),
      rows: normalizedRows,
    })
    toast.success('Calculation saved')
    emit('saved')
  } catch (error) {
    toast.error(error.response?.data?.message || 'Failed to save calculation')
  } finally {
    savingCalc.value = false
  }
}

const companies = ref([])
const companyOptions = computed(() =>
  companies.value.map(c => ({ value: c.company_name, label: c.company_name }))
)

async function loadCompanies() {
  try {
    const { data } = await api.get('/api/reinsurance-companies', { params: { per_page: 200 } })
    companies.value = data.data || data
  } catch {
    companies.value = []
  }
}

async function loadCalculation() {
  loadingCalc.value = true
  try {
    if (!props.departmentId || !props.productId) {
      calculationRows.value = defaultCalculationRows()
      totalSumInsured.value = 0
      totalPremium.value = 0
      applySettingPercentages()
    } else {
      const { data } = await api.get('/api/reinsurance-settings/calculation', {
        params: {
          department_id: props.departmentId,
          product_id: props.productId,
          year: props.fiscalYear,
          ...(props.policyMode && props.policyId ? { policy_id: props.policyId } : {}),
        },
      })
      if (data?.rows?.length) {
        calculationRows.value = ensureRowIds(data.rows)
        applySettingPercentages(true)
        totalSumInsured.value = props.policyMode ? (Number(props.initialTotalSumInsured) || 0) : Number(data.total_sum_insured ?? totalSumInsured.value)
        totalPremium.value = props.policyMode ? (Number(props.initialTotalPremium) || 0) : Number(data.total_premium ?? totalPremium.value)
      } else {
        calculationRows.value = defaultCalculationRows()
        applySettingPercentages()
        if (props.policyMode) {
          totalSumInsured.value = Number(props.initialTotalSumInsured) || 0
          totalPremium.value = Number(props.initialTotalPremium) || 0
        }
      }
    }
    recalcAll()
  } catch {
    calculationRows.value = defaultCalculationRows()
    applySettingPercentages()
    if (props.policyMode) {
      totalSumInsured.value = Number(props.initialTotalSumInsured) || 0
      totalPremium.value = Number(props.initialTotalPremium) || 0
    }
    recalcAll()
  } finally {
    loadingCalc.value = false
  }
}

// Returns true for rows where the company field should be a free dropdown
function isCompanyEditable(row) {
  return !row.is_total && !row.is_remaining && row.ri_company !== 'Reinsurer' && row.ri_company !== 'Surplus Limit' && row.section !== 'Retention' && row.section !== 'Grand Total'
}

function isViewOnlyRow(row) {
  return row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit'
}

// Only the Retention row's Sum Insured is directly editable (capped at its Max SI Limit);
// every other row's Sum Insured stays a computed/readonly field.
function isSumInsuredEditable(row) {
  return getRowSection(row) === 'Retention' && !row.is_total
}

function displayRowValue(row, key) {
  if (row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit') {
    if (['ri_commission_rate', 'ri_commission', 'tds_on_ri_commission', 'net_ri_commission'].includes(key)) return '0.0000'
  }
  return row[key] ?? '0.0000'
}

onMounted(async () => {
  recalcAll()
  await Promise.all([loadCompanies(), loadSettingPercentages()])
  await loadCalculation()
  initialLoading.value = false
})

watch([
  () => props.departmentId,
  () => props.productId,
  () => props.fiscalYear,
  () => props.policyId,
  () => props.initialTotalSumInsured,
  () => props.initialTotalPremium,
], async () => {
  await loadSettingPercentages()
  await loadCalculation()
})
</script>

<template>
  <div>
    <div :class="{ 'pointer-events-none select-none': policyMode }">
    <div v-if="initialLoading" class="flex min-h-64 items-center justify-center">
      <Loader2 class="h-7 w-7 animate-spin text-indigo-600" />
    </div>
    <template v-else>
    <div class="mb-4 grid grid-cols-1 gap-4 sm:max-w-md sm:grid-cols-2">
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Total Sum Insured</label>
        <input v-model.number="totalSumInsured" type="number" step="0.0001" @focus="focusTotal($event.target)"
          class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 transition-colors placeholder:text-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Total Premium</label>
        <input v-model.number="totalPremium" type="number" step="0.0001" @focus="focusTotal($event.target)"
          class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 transition-colors placeholder:text-gray-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500" />
      </div>
    </div>

    <div class="rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden overflow-x-auto">
      <table class="min-w-full table-fixed border-collapse text-xs font-sans">
        <colgroup>
          <col style="width: 8%">
          <col style="width: 12%">
          <col style="width: 6%">
          <col style="width: 8%">
          <col style="width: 11%">
          <col style="width: 11%">
          <col style="width: 10%">
          <col style="width: 9%">
          <col style="width: 9%">
          <col style="width: 9%">
          <col v-if="!policyMode" style="width: 5%">
        </colgroup>
        <thead class="bg-gray-50 dark:bg-gray-900">
          <tr class="sticky top-0">
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Placement</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Company</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-left font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Broker</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Share %</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Sum Insured</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Premium</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">RI Commission Rate</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">RI Commission</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">TDS on RI Commission</th>
            <th class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-right font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Net RI Commission</th>
            <th v-if="!policyMode" class="border border-gray-200 dark:border-gray-800 px-2 py-2 text-center font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loadingCalc"><td :colspan="policyMode ? 10 : 11" class="border border-gray-200 dark:border-gray-800 py-8 text-center"><Loader2 class="mx-auto h-6 w-6 animate-spin text-indigo-600" /></td></tr>
          <template v-else>
          <tr v-for="(row, index) in calculationRows" :key="row._id ?? index" class="transition-colors" :class="isHighestShareRow(row) ? 'highest-share-row' : row.is_total ? 'font-semibold bg-gray-100 dark:bg-gray-800/60' : 'even:bg-gray-50/70 dark:even:bg-gray-800/25 hover:bg-gray-50 dark:hover:bg-gray-800/50'">
            <td v-if="row.sectionRowspan" :rowspan="row.sectionRowspan" class="placement-cell border border-gray-200 dark:border-gray-800 px-2 py-2 align-middle text-gray-700 dark:text-gray-300">
              <span class="whitespace-nowrap">{{ row.section }}</span>
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <template v-if="isViewOnlyRow(row)">
                <span class="table-cell-value">{{ row.ri_company }}</span>
              </template>
              <template v-else-if="isCompanyEditable(row) || (row.section === 'Facultative' && !row.is_total)">
                <select
                  :value="row.ri_company"
                  class="table-cell-select"
                  @change="patchCalc(row, 'ri_company', $event.target.value)"
                >
                  <option value="">Select Company</option>
                  <option v-for="opt in companyOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </template>
              <template v-else>
                <input :value="row.ri_company" type="text" readonly class="table-cell-readonly" />
              </template>
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value">{{ row.broker }}</span>
              <input v-else :value="row.broker" type="text" class="table-cell-input" @input="patchCalc(row, 'broker', $event.target.value)" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit' || row.section === 'Grand Total'" class="table-cell-value text-right">{{ displayRowValue(row, 'share_percentage') }}</span>
              <input v-else :value="row.share_percentage" type="text"
                :readonly="row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit' || row.section === 'Grand Total'"
:title="row.is_total ? 'Calculation Formula: Sum of Share % of rows above in this section' : (row.is_remaining ? 'Calculation Formula: Sum Insured ÷ Total Sum Insured × 100' : (row.ri_company === 'Reinsurer' ? 'Calculation Formula: Sum Insured ÷ Total Sum Insured × 100' : (row.ri_company === 'Surplus Limit' ? 'Surplus Limit from Treaty Setup' : (row.section === 'Grand Total' ? 'Sum of all sections' : ''))))"
                :class="(row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit' || row.section === 'Grand Total') ? 'table-cell-readonly text-right' : 'table-cell-input text-right'"
                @focus="!(row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit' || row.section === 'Grand Total') && focusCalc(row, 'share_percentage')"
                @input="!(row.is_total || row.is_remaining || row.ri_company === 'Reinsurer' || row.ri_company === 'Surplus Limit' || row.section === 'Grand Total') && patchCalc(row, 'share_percentage', $event.target.value)" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'sum_insured') }}</span>
              <input v-else :value="row.sum_insured" type="text"
                :readonly="!isSumInsuredEditable(row)"
:title="isSumInsuredEditable(row) ? 'Editable, capped at the Retention Max SI Limit from Treaty Setup' : (row.is_total ? 'Calculation Formula: Sum of Sum Insured of rows above in this section' : (row.is_remaining ? 'Calculation Formula: Total Sum Insured − Preceding Total Sum Insured − Retention Sum Insured' : (row.ri_company === 'Reinsurer' ? 'Calculation Formula: IF(Preceding Remaining Sum Insured > 2,500,000, 2,500,000, that value)' : (row.ri_company === 'Surplus Limit' ? 'Surplus Limit from Treaty Setup' : 'Calculation Formula: Total Sum Insured × Share %'))))"
                :class="isSumInsuredEditable(row) ? 'table-cell-input text-right' : 'table-cell-readonly text-right'"
                @focus="isSumInsuredEditable(row) && focusCalc(row, 'sum_insured')"
                @input="isSumInsuredEditable(row) && patchCalc(row, 'sum_insured', $event.target.value)" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'premium') }}</span>
              <input v-else :value="row.premium" type="text" readonly
                :title="row.is_total ? 'Calculation Formula: Sum of Premium of rows above in this section' : (row.is_remaining ? 'Calculation Formula: Total Premium − Preceding Total Premium − Retention Premium' : (row.ri_company === 'Reinsurer' ? 'Calculation Formula: Total Premium × Share %' : (row.ri_company === 'Surplus Limit' ? 'Calculation Formula: Total Premium × Share %' : 'Calculation Formula: Total Premium × Share %')))"
                class="table-cell-readonly text-right" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'ri_commission_rate') }}</span>
              <input v-else :value="row.ri_commission_rate" type="text" class="table-cell-input text-right" @focus="focusCalc(row, 'ri_commission_rate')" @input="patchCalc(row, 'ri_commission_rate', $event.target.value)" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'ri_commission') }}</span>
              <input v-else :value="row.ri_commission" type="text" readonly
                :title="row.is_total ? 'Calculation Formula: Sum of RI Commission of rows above in this section' : 'Calculation Formula: Premium × RI Commission Rate'"
                class="table-cell-readonly text-right" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'tds_on_ri_commission') }}</span>
              <input v-else :value="row.tds_on_ri_commission" type="text" readonly
                :title="row.is_total ? 'Calculation Formula: Sum of TDS on RI Commission of rows above in this section' : 'Calculation Formula: RI Commission × 5%'"
                class="table-cell-readonly text-right" />
            </td>
            <td class="border border-gray-200 dark:border-gray-800 align-top text-gray-700 dark:text-gray-300">
              <span v-if="isViewOnlyRow(row)" class="table-cell-value text-right">{{ displayRowValue(row, 'net_ri_commission') }}</span>
              <input v-else :value="row.net_ri_commission" type="text" readonly
                :title="row.is_total ? 'Calculation Formula: Sum of Net RI Commission of rows above in this section' : 'Calculation Formula: RI Commission - TDS on RI Commission'"
                class="table-cell-readonly text-right" />
            </td>
            <td v-if="!policyMode" class="border border-gray-200 dark:border-gray-800 align-top text-center">
              <div class="flex items-center justify-center gap-1">
                <button v-if="isCompanyEditable(row)" type="button" class="row-action-button" title="Add row" @click="addCalculationRow(row)"><Plus :size="13" /></button>
                <button v-if="isCompanyEditable(row)" type="button" class="row-action-button row-delete-button" title="Delete row" @click="deleteCalculationRow(row)"><Trash2 :size="13" /></button>
              </div>
            </td>
          </tr>
          </template>
        </tbody>
      </table>
    </div>

    <div v-if="!policyMode" class="mt-4 flex justify-end gap-3">
      <AppButton variant="primary" :loading="savingCalc" @click="saveCalculation">Save Calculation</AppButton>
    </div>
    </template>
    </div>
    <div v-if="policyMode" class="mt-4 flex justify-end">
      <AppButton variant="primary" :loading="savingCalc" @click="saveCalculation">Save to Distribution</AppButton>
    </div>
  </div>
</template>

<style scoped>
table tbody td { padding: 0.25rem 0.375rem; }
.highest-share-row > td:not(.placement-cell) { background-color: #fef3c7; }
.dark .highest-share-row > td:not(.placement-cell) { background-color: rgba(120, 53, 15, 0.28); }

.table-cell-input {
  width: 100%; min-width: 0; border-radius: 0.75rem; border: 1px solid #d1d5db;
  background-color: #ffffff; padding: 0.375rem 0.5rem; font-size: 0.75rem;
  color: #111827; outline: none; transition: border-color 0.15s, box-shadow 0.15s; appearance: none;
}
.table-cell-input::placeholder { color: #9ca3af; }
.table-cell-input:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.dark .table-cell-input { border-color: #374151; background-color: #1f2937; color: #f3f4f6; }
.dark .table-cell-input::placeholder { color: #6b7280; }
.dark .table-cell-input:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.table-cell-select {
  width: 100%; min-width: 0; border-radius: 0.75rem; border: 1px solid #d1d5db;
  background-color: #ffffff; padding: 0.375rem 0.5rem; font-size: 0.75rem;
  color: #111827; outline: none; transition: border-color 0.15s, box-shadow 0.15s; cursor: pointer;
}
.table-cell-select:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.dark .table-cell-select { border-color: #374151; background-color: #1f2937; color: #f3f4f6; }
.dark .table-cell-select:focus { border-color: transparent; box-shadow: 0 0 0 2px #6366f1; }

.table-cell-readonly {
  width: 100%; min-width: 0; border-radius: 0.75rem; border: 1px solid #e5e7eb;
  background-color: #f3f4f6; padding: 0.375rem 0.5rem; font-size: 0.75rem;
  font-weight: 600; color: #6b7280; cursor: not-allowed; outline: none;
}

.table-cell-value {
  display: block; width: 100%; min-height: 1.75rem; padding: 0.375rem 0.5rem;
  font-size: 0.75rem; font-weight: 600; color: #4b5563;
}

.add-row-button {
  width: 1.1rem; height: 1.1rem; flex: 0 0 1.1rem; border-radius: 9999px; border: 0;
  background: #e5e7eb; color: #4b5563; font-size: 0.8rem; line-height: 1; font-weight: 700; cursor: pointer;
}
.add-row-button:hover { background: #d1d5db; }
.row-action-button {
  display: inline-flex; width: 1.5rem; height: 1.5rem; align-items: center; justify-content: center;
  border: 0; border-radius: 0.25rem; background: #e5e7eb; color: #4b5563; cursor: pointer;
}
.row-action-button:hover { background: #d1d5db; }
.row-delete-button { color: #b91c1c; }
.row-delete-button:hover { background: #fee2e2; }
.dark .table-cell-readonly { border-color: #374151; background-color: rgba(31, 41, 55, 0.6); color: #9ca3af; }
</style>
