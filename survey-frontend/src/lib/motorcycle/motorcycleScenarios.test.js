// @vitest-environment jsdom
// Motorcycle scenario matrix: configured formulas -> premium -> summary -> rendered schedule.
// Config comes from survey-api/database/seeders/data/motorcycle (exported from the configured product).
// Run: npx vitest run src/lib/motorcycle   Report: test-results/motorcycle-report.md
import { afterAll, afterEach, describe, expect, it, vi } from 'vitest'
import { appendFileSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import process from 'node:process'
import { flushPromises, mount, shallowMount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { useCalculationSheet } from '@/composables/useCalculationSheet'
import { buildPolicyPremiumSummary } from '@/lib/policyPremiumSummary'
import { calculatePolicyPeriodDuration, policyEffectiveFormulaValues } from '@/lib/policyEffectiveDuration'
import { classFieldTarget } from '@/lib/classFieldTargets'
import { buildMotorcycleScheduleData } from '@/components/underwriting/templates/data/motorcycleScheduleRelations'
import PolicyRiskPremiumStep from '@/components/policies/steps/PolicyRiskPremiumStep.vue'
import PolicyScheduleStep from '@/components/policies/steps/PolicyScheduleStep.vue'
import ScheduleField from '@/components/underwriting/helpers/ScheduleField.vue'
import ScheduleRow from '@/components/underwriting/helpers/ScheduleRow.vue'
import PremiumLine from '@/components/underwriting/helpers/PremiumLine.vue'
import MotorcycleInsuranceSchedule from '@/components/underwriting/templates/MotorcycleInsuranceSchedule.vue'
import { formatNepaliAmount, toNepaliDigits } from '@/lib/nepaliNumbers'
import { formatScheduleDate } from '@/lib/dateFormats'

vi.mock('@/lib/axios', () => ({ default: { get: vi.fn(async () => ({ data: {} })), post: vi.fn(async () => ({ data: {} })) } }))

setActivePinia(createPinia())

// A System Testing run passes its own folder with the live settings; the default is the saved copy.
const runDir = process.env.MOTORCYCLE_DATA
const dataDir = runDir || '../survey-api/database/seeders/data/motorcycle'
const readData = (file) => JSON.parse(readFileSync(`${dataDir}/${file}.json`, 'utf8'))
const config = readData('config')
const data = readData('scenarios')

const product = config.product
const classFields = product.policy_form_fields.filter((f) => f.value && !f.value.startsWith('section_'))
const formulaOptions = config.formula_rules.map((rule) => ({
  ...rule,
  value: rule.field_key,
  token_key: String(rule.particular).toLowerCase().replace(/[^a-z0-9]+/g, '_'),
  label: rule.particular,
}))
const settings = Object.fromEntries(config.department_settings.map((s) => [`settings_${s.key}`, Number(s.value)]))
const vat = config.vat.find((v) => v.is_default) || config.vat[0]
const rule = (prefix) => config.formula_rules.find((r) => r.field_key.startsWith(prefix)).formula_config

// ---------- independent expectation, read from the configured tables ----------
const norm = (v) => String(v).toLowerCase().replace(/[^a-z0-9]+/g, '')
const direct = (prefix, key) => {
  const hit = rule(prefix).direct_values.find((d) => norm(d.value) === norm(key))
  return hit ? Number(hit.amount) / 100 : 0
}
const inTier = (tiers, n) => tiers.find((t) => n >= Number(t.min ?? -Infinity) && n <= Number(t.max ?? Infinity))
const shortRate = (days) => inTier(rule('short_peirod').tiers, days).amount / 100

function expected(p) {
  const days = p.policy_period_days
  const comprehensive = p.motorcycle_insurance_type === 'Comprehensive'
  const factor = p.calculation_type === 'pro_rata' ? days / 365 : p.calculation_type === 'short_period' ? shortRate(days) : 1
  const si = p.sum_insured
  // Own damage, annual basis (configured: non-annual short period uses a flat 1.5%).
  const rate = p.calculation_type === 'short_period' ? 0.015 : direct('government_premium', p.government_type)
  let own = si * rate
  own *= 1 + inTier(rule('old_year').tiers, p.vehicle_age).amount / 100
  own *= 1 - direct('voluntary_excess', p.voluntary_excess)
  own *= 1 - direct('no_claim', p.no_claim_year)
  own *= 1 - direct('direct_discount', p.government_type)
  own = comprehensive ? Math.max(own * factor, 1000) : 0
  const table = rule('cc_wise').conditional_tables[p.government_type]
  const tpBase = inTier(table, p.cubic_capacity_cc).amount
  const thirdParty = tpBase * (1 - (comprehensive ? direct('no_claim', p.no_claim_year) : 0)) * factor
  // The configured risk rows have no cover condition, so both covers pay them.
  const risk =
    si * (direct('rsd_premium', p.rsd_terrorism_cover) + direct('terrorism_premium', p.rsd_terrorism_cover)) * factor +
    (norm(p.rsd_terrorism_cover) === 'yes' ? 250 : 0) // fixed amount, never reduced for the period
  const premium = own + thirdParty + risk
  const vatAmount = premium * Number(vat.vat_percentage) / 100
  const stamp = si < 100000 ? 10 : 20
  const money = (n) => Number(n).toFixed(2)
  const steps = [
    comprehensive
      ? `Own damage: sum insured ${si} x rate ${rate * 100}% x age loading ${100 + inTier(rule('old_year').tiers, p.vehicle_age).amount}% x voluntary excess discount ${direct('voluntary_excess', p.voluntary_excess) * 100}% off x no claim discount ${direct('no_claim', p.no_claim_year) * 100}% off x direct discount ${direct('direct_discount', p.government_type) * 100}% off x period factor ${factor.toFixed(4)}, minimum 1000 = ${money(own)}`
      : 'Own damage: none for Third Party = 0.00',
    `Third party: ${tpBase} (${p.cubic_capacity_cc} cc) x no claim discount ${(comprehensive ? direct('no_claim', p.no_claim_year) : 0) * 100}% off x period factor ${factor.toFixed(4)} = ${money(thirdParty)}`,
    `RSD / terrorism: sum insured x rates x period factor ${factor.toFixed(4)}, plus fixed 250 = ${money(risk)}`,
    `Premium ${money(premium)} + VAT ${money(vatAmount)} + stamp ${stamp} = ${money(premium + vatAmount + stamp)}`,
  ]
  return { own, thirdParty, risk, premium, vatAmount, stamp, total: premium + vatAmount + stamp, steps }
}

// ---------- run the real application logic ----------
function run(p, savedRows = null) {
  const rows = structuredClone(savedRows || config.rate_rows)
  const sheet = useCalculationSheet({
    rows,
    rateRows: rows,
    policy: { ...p, ...policyEffectiveFormulaValues(p), ...settings },
    classFields: classFields.map((f) => classFieldTarget(f, false)).filter(Boolean),
    formulaFieldOptions: classFields,
    linkedFieldOptions: [],
    formulaOptions,
    departmentSettingValues: settings,
    marineGoodsOptions: [],
  })
  const groups = sheet.calculationGroups.value
  const calculated = groups.flatMap((g) =>
    g.fields.map((row) => ({
      ...row,
      premium_amount: Number(sheet.calculationAmount(row)),
      risk_description_resolved: sheet.calculationDescription(row),
    })),
  )
  const missing = groups.flatMap((g) => g.fields.flatMap((r) => sheet.missingClassFields(r).map((f) => `row ${r.sort_order} (${r.field_key}) needs "${f.label || f.key}"`)))
  const summary = buildPolicyPremiumSummary({ settings: product.summary_settings, rows: calculated, policy: p, vatSetting: vat, defaultStampDuty: 20 })
  return { sheet, calculated, missing, summary, scheduleRows: sheet.scheduleRows.value }
}

// Row by row working, shown on the System Testing page.
function breakdown(p, result, steps = []) {
  const money = (n) => Number(Number(n || 0).toFixed(2))
  const fields = result.calculated.filter((row) => row.row_type !== 'group')
  // Depth 1 is the value other rows use through $n: before the row's own period factor.
  const referenced = (row) => money(result.sheet.calculationAmount(row, 1))
  const withValues = (expression) =>
    String(expression || '')
      .replace(/\$(\d+)/g, (_, n) => {
        const row = fields.find((r) => String(r.sort_order) === n)
        return row ? `[row ${n}: ${money(row.premium_amount)}]` : `[row ${n}: not applicable, 0]`
      })
      .replace(/#([A-Za-z_]\w*)/g, (_, key) => `[${key.replace(/_\d+$/, '')}: ${result.sheet.savedFormulaValue(key)}]`)
      .replace(/@([A-Za-z_]\w*)/g, (match, key) => (p[key] === undefined ? match : `[${key}: ${p[key]}]`))
  return {
    inputs: Object.fromEntries(['government_type', 'motorcycle_insurance_type', 'calculation_type', 'policy_period_days', 'sum_insured', 'cubic_capacity_cc', 'vehicle_age', 'voluntary_excess', 'no_claim_year', 'rsd_terrorism_cover'].map((k) => [k, p[k]])),
    rows: fields.map((row) => ({
      no: row.sort_order,
      description: row.risk_description_resolved,
      formula: row.custom_formula_expression || '',
      working: withValues(row.custom_formula_expression),
      referenced: referenced(row),
      shown: money(row.premium_amount),
    })),
    expected: steps,
  }
}

// Printed form fields with nothing filled in, listed for review (not errors). The signature block is completed by hand.
const handFilled = ['दस्तखत', 'नाम थर', 'छाप', 'दर्जा']
const emptyFields = (wrapper) =>
  [ScheduleField, ScheduleRow, PremiumLine]
    .flatMap((component) => wrapper.findAllComponents(component))
    .map((field) => field.props())
    .filter(({ label, value }) => !handFilled.includes(label) && /^[\s.…-]*$/.test(String(value ?? '')))
    .map(({ label }) => label.replace(/\s*[:：-]+\s*$/, ''))

function scheduleFor(p, customer, result, extra = {}) {
  const client = {
    c_name: customer.c_name,
    c_address: customer.c_address,
    c_phone: customer.c_phone,
    permanentAddressNp: customer.address_np,
    kyc_detail: { name_np: customer.name_np, name_en: customer.c_name, occupation: { value_np: customer.occupation_np } },
  }
  const scheduleData = buildMotorcycleScheduleData({
    policy: p,
    client,
    proposerClient: client,
    riskPremium: result.calculated,
    scheduleRows: result.scheduleRows,
    calculations: { vat_rate: result.summary.vat.rate, vat_amount: result.summary.vat.amount, stamp_duty: result.summary.stamp_duty.amount },
    scheduleFormFields: product.schedule_settings.policy_form_fields,
    product,
    premiumCollection: data.receipt,
    warranties: Object.fromEntries(config.warranty_templates.map((t) => [t.field_key, t.text])),
    agents: [],
    banks: [],
    ...extra,
  })
  // Same overrides as usePolicySchedulePdf.
  scheduleData.ticketFee = formatNepaliAmount(result.summary.stamp_duty.amount)
  scheduleData.vatAmount = formatNepaliAmount(result.summary.vat.amount)
  scheduleData.totalPremium = formatNepaliAmount(result.summary.total.amount)
  return scheduleData
}

// ---------- scenarios ----------
const policyFor = (ownership, cover, term) => {
  const { elapsedDays } = calculatePolicyPeriodDuration(term.from, term.to)
  return {
    ...data.class_information,
    ...data.policy_information,
    government_type: ownership.government_type,
    motorcycle_insurance_type: cover,
    vehicle_registration_no: ownership.registration,
    policy_number: 'TEST/MOT/0001',
    policy_type: 'fresh_policy',
    calculation_type: term.calculation_type,
    policy_period_from: term.from,
    policy_period_to: term.to,
    policy_period_days: elapsedDays,
  }
}
const { ownership, cover, term } = data.axes
// Business rule: a Third Party fresh or renewal policy is annual only. Its endorsements may be short period or pro-rata.
const annualOnly = (cv) => cv === 'Third Party'
const scenarios = Object.entries(ownership).flatMap(([o, own]) =>
  Object.entries(cover).flatMap(([c, cv]) =>
    Object.entries({ ...term, ...data.boundaries })
      .filter(([, tm]) => !annualOnly(cv) || tm.calculation_type === 'annual')
      .map(([t, tm]) => ({ name: `${o} / ${c} / ${t}`, own, cover: cv, term: tm })),
  ),
)

const report = []
// One line per finished check, so the System Testing page can show progress.
let recorded = 0
afterEach(({ task }) => {
  if (!runDir) return
  const entry = report.length > recorded ? report.at(-1) : null
  recorded = report.length
  const passed = task.result?.state !== 'fail' && !entry?.found.length
  const findings = entry?.found.length ? entry.found : (task.result?.errors || []).map((e) => `[error] ${e.message}`)
  appendFileSync(`${runDir}/results.jsonl`, `${JSON.stringify({ suite: 'premium', name: entry?.name || task.name, passed, findings, blanks: entry?.blanks, detail: entry?.detail })}\n`)
})
const near = (a, b) => Math.abs(Number(a) - Number(b)) <= 0.05
const check = (list, kind, label, actual, want) => {
  if (!near(actual, want)) list.push(`[${kind}] ${label}: expected ${Number(want).toFixed(2)}, got ${Number(actual).toFixed(2)}`)
}
const schedules = {}

function evaluateScenario(s) {
  const found = []
  const p = policyFor(s.own, s.cover, s.term)
  const result = run(p)
  const want = expected(p)
  const amount = (order) => result.calculated.find((r) => r.sort_order === order && r.row_type !== 'group')?.premium_amount ?? 0

  result.missing.forEach((m) => found.push(`[empty-input] ${m}`))
  // Shown subtotals must equal the shown rows they add up.
  if (s.cover === 'Comprehensive') {
    check(found, 'formula', `row 3 = row 1 + row 2 (row 1 shows ${amount(1).toFixed(2)}, row 2 shows ${amount(2).toFixed(2)})`, amount(3), amount(1) + amount(2))
    check(found, 'formula', `row 5 = row 3 - row 4 (row 3 shows ${amount(3).toFixed(2)}, row 4 shows ${amount(4).toFixed(2)})`, amount(5), amount(3) - amount(4))
    check(found, 'formula', `row 7 = row 5 - row 6 (row 5 shows ${amount(5).toFixed(2)}, row 6 shows ${amount(6).toFixed(2)})`, amount(7), amount(5) - amount(6))
    check(found, 'formula', `row 17 = rows 14+15+16 (row 14 shows ${amount(14).toFixed(2)}, row 15 shows ${amount(15).toFixed(2)}, row 16 shows ${amount(16).toFixed(2)})`, amount(17), amount(14) + amount(15) + amount(16))
  }
  check(found, 'formula', 'own damage total (row 10)', amount(10), want.own)
  check(found, 'formula', 'third party total (row 13)', amount(13), want.thirdParty)
  check(found, 'formula', 'risk group total (row 17)', amount(17), want.risk)
  check(found, 'formula', 'grand total (row 18)', amount(18), want.premium)
  check(found, 'summary', 'premium', result.summary.premium_total.amount, want.premium)
  check(found, 'summary', 'VAT', result.summary.vat.amount, want.vatAmount)
  check(found, 'summary', 'stamp duty', result.summary.stamp_duty.amount, want.stamp)
  check(found, 'summary', 'payable total', result.summary.total.amount, want.total)

  const scheduleData = scheduleFor(p, s.own.customer, result)
  const wrapper = mount(MotorcycleInsuranceSchedule, { props: { data: scheduleData, selectedProduct: product } })
  const text = wrapper.text()
  schedules[s.name] = { text, data: scheduleData }

  const blanks = emptyFields(wrapper)
  if (!scheduleData.premiumLines.length) found.push('[schedule-render] no premium lines')
  const printed = scheduleData.premiumLines.map((l) => `${l.label}=${l.amount}`).join('; ')
  if (!scheduleData.premiumLines.some((l) => l.amount === formatNepaliAmount(result.summary.premium_total.amount)))
    found.push(`[schedule-mismatch] premium ${result.summary.premium_total.amount} not among premium lines: ${printed}`)
  if (/undefined|NaN|\[object|@[a-z_]{3,}|#[a-z_]{3,}\d/i.test(text)) found.push(`[schedule-render] unresolved token in text: ${text.match(/.{0,40}(undefined|NaN|\[object|@[a-z_]{3,}|#[a-z_]{3,}\d).{0,40}/i)[0]}`)

  return { found, blanks, p, result, detail: breakdown(p, result, want.steps) }
}

describe('motorcycle scenario matrix', () => {
  it.each(scenarios)('$name', (s) => {
    const { found, blanks, detail } = evaluateScenario(s)
    report.push({ name: s.name, found, blanks, detail })
    expect(found).toEqual([])
  })
})

// Clause wording that is identical across policy types is not an error: it is configured later if needed.

describe('third party period type', () => {
  it.each(['fresh_policy', 'renewal_policy'])('third party %s offers annual only', async (policyType) => {
    const policy = { ...policyFor(ownership.non_government, 'Third Party', term.short_period), policy_type: policyType }
    const wrapper = shallowMount(PolicyRiskPremiumStep, { props: { policy, productName: product.product_name, riskPremium: [] } })
    await flushPromises()
    const select = wrapper.findAllComponents({ name: 'AppSelect' }).find((c) => c.props('label') === 'Policy Period Type')
    const extra = select.props('options').filter((o) => o.value !== 'annual')
    const found = extra.length
      ? [`[period-type] Third Party ${policyType.replace('_', ' ')} offers ${extra.map((o) => o.label).join(' and ')} in "Policy Period Type"; only Annual is allowed`]
      : []
    report.push({ name: `third party ${policyType} offers annual only`, found })
    expect(found).toEqual([])
  })
})

// ---------- endorsements ----------
// Additional / refund endorsements start blank: staff enter only the changed values.
const changeOnly = (p, value) => ({ ...p, declared_price_excluding_others_goods: 0, declared_value_of_others_property: value, sum_insured: value })
const endorsementCases = (p) => ({
  additional_policy: changeOnly(p, data.endorsement.added_accessories_value),
  refund_policy: changeOnly(p, data.endorsement.refund_accessories_value),
  cancellation_policy: p,
  // The fee is a class information field shown on the schedule, not a risk & premium row.
  ownership_transfer: { ...p, ownership_transfer_fee: 500 },
})
// A short period or pro-rata endorsement runs from its effective date to the policy expiry.
const endorsementTerm = (p, calculationType) => {
  const from = '2026-02-01'
  return {
    ...p,
    calculation_type: calculationType,
    policy_period_from: from,
    policy_period_days: calculatePolicyPeriodDuration(from, p.policy_period_to).elapsedDays,
  }
}
const endorsementTerms = ['short_period', 'pro_rata']

describe('endorsements', () => {
  it('additional policy charges only the third party difference when the cc changes', () => {
    const policy = policyFor(Object.values(ownership)[0], Object.values(cover).find(annualOnly), term.annual)
    const base = { ...policy, cubic_capacity_cc: 100 }
    const changed = { ...policy, cubic_capacity_cc: 160 }
    const thirdParty = (p) => run(p).calculated.find((r) => r.sort_order === 13 && r.row_type !== 'group').premium_amount
    const endorsed = { ...changed, policy_type: 'additional_policy', parent_policy_data: base }
    const difference = thirdParty(changed) - thirdParty(base)
    expect(difference).toBeGreaterThan(0)
    expect(thirdParty(endorsed)).toBeCloseTo(difference, 2)
  })

  const rows = Object.entries(ownership).flatMap(([o, own]) =>
    Object.entries(cover).flatMap(([c, cv]) =>
      Object.keys(endorsementCases({})).flatMap((type) =>
        [null, ...(annualOnly(cv) ? endorsementTerms : [])].map((calc) => ({
          name: [o, c, type, calc].filter(Boolean).join(' / '), own, cover: cv, type, calc,
        })),
      ),
    ),
  )
  it.each(rows)('$name', async (s) => {
    const found = []
    const annual = policyFor(s.own, s.cover, term.annual)
    const base = s.calc ? endorsementTerm(annual, s.calc) : annual
    const before = run(base)
    const p = {
      ...endorsementCases(base)[s.type],
      policy_type: s.type,
      endorsement_type: s.type === 'ownership_transfer' ? 'ownership_transfer_endorsement' : undefined,
      parent_policy_id: 1,
      parent_policy_data: base,
      endorsement_no: 'TEST/END/0001',
      is_approved: true,
      approved_at: '2026-02-01T10:00:00+05:45',
    }
    const result = run(p)
    const premium = result.summary.premium_total.amount

    if (s.calc) {
      const row = result.calculated.find((r) => r.sort_order === 13 && r.row_type !== 'group')
      // Unchanged third party was paid on the original policy, so additional / refund charge nothing.
      const thirdParty = ['additional_policy', 'refund_policy'].includes(s.type) ? 0 : expected(p).thirdParty
      check(found, 'formula', `${s.calc} third party total (row 13, ${p.policy_period_days} days)`, row?.premium_amount ?? 0, thirdParty)
    }
    if (['additional_policy', 'refund_policy'].includes(s.type)) {
      const sign = s.type === 'refund_policy' ? -1 : 1
      const value = p.sum_insured
      const changed = {
        ...base,
        declared_value_of_others_property: base.declared_value_of_others_property + sign * value,
        sum_insured: base.sum_insured + sign * value,
      }
      const difference = Math.abs(run(changed).summary.premium_total.amount - before.summary.premium_total.amount)
      check(found, 'endorsement', `${s.type} premium vs full recalculation difference`, premium, difference)
      if (result.summary.stamp_duty.amount) found.push(`[endorsement] stamp duty ${result.summary.stamp_duty.amount} calculated on screen (endorsements are saved without stamp duty)`)
    }
    if (s.type === 'cancellation_policy') check(found, 'endorsement', 'cancellation values copied unchanged', premium, before.summary.premium_total.amount)
    if (s.type === 'ownership_transfer') {
      // The copied rows must keep their figures even when the transfer's values differ (rolled-up sum insured).
      const saved = new Map(before.calculated.map((r) => [r.field_id || r.field_key, r.premium_amount]))
      const copied = config.rate_rows.map((r) =>
        saved.has(r.field_id || r.field_key) ? { ...r, premium_amount: saved.get(r.field_id || r.field_key), amount_edited: true } : r,
      )
      const kept = run({
        ...p,
        sum_insured: p.sum_insured * 2,
        declared_price_excluding_others_goods: (p.declared_price_excluding_others_goods || 0) * 2,
        declared_value_of_others_property: (p.declared_value_of_others_property || 0) * 2,
      }, copied)
      check(found, 'endorsement', 'ownership transfer keeps the copied premium', kept.summary.premium_total.amount, before.summary.premium_total.amount)
    }

    const motorcycle = scheduleFor(p, s.own.customer, result)
    const wrapper = mount(PolicyScheduleStep, {
      props: { policyId: 1, policy: { ...p, name_np: s.own.customer.name_np }, motorcycleScheduleData: motorcycle, selectedProduct: { ...product, department: config.department } },
    })
    await flushPromises()
    const text = wrapper.text()
    schedules[`endorsement ${s.name}`] = { text }
    const blanks = emptyFields(wrapper)
    if (/undefined|NaN|\[object/.test(text)) found.push('[endorsement-schedule] unresolved value in text')
    report.push({ name: `endorsement ${s.name}`, found, blanks, detail: breakdown(p, result, s.calc ? expected(p).steps : []) })
    expect(found).toEqual([])
  })
})

describe('motorcycle configuration checks', () => {
  it('tier tables do not overlap and agree with the built-in short period table', () => {
    const found = []
    config.formula_rules.forEach((r) => {
      const tables = [r.formula_config.tiers, ...Object.values(r.formula_config.conditional_tables || {})]
      tables.forEach((tiers) => (tiers || []).forEach((t, i) => {
        const next = tiers[i + 1]
        // Meeting at one value ("up to 150", "from 150") is fine: the first tier takes it.
        if (next && t.max !== null && Number(next.min) < Number(t.max)) found.push(`[config] ${r.field_key}: tiers overlap between ${next.min} and ${t.max}`)
      }))
    })
    ;[30, 90, 180, 250, 300, 364].forEach((days) => {
      const to = new Date(Date.UTC(2026, 0, 1) + days * 86400000).toISOString().slice(0, 10)
      // Third Party allows short period only on endorsements.
      const p = { ...policyFor(ownership.non_government, 'Third Party', { calculation_type: 'short_period', from: '2026-01-01', to }), policy_type: 'additional_policy' }
      const applied = run(p).calculated.find((r) => r.sort_order === 13 && r.row_type !== 'group').premium_amount / inTier(rule('cc_wise').conditional_tables.non_government, p.cubic_capacity_cc).amount
      if (!near(applied, shortRate(days))) found.push(`[config] short period ${days} days: third party applies ${(applied * 100).toFixed(0)}%, configured table says ${shortRate(days) * 100}%`)
    })
    report.push({ name: 'configuration', found })
    expect(found).toEqual([])
  })
})

// UPDATE_COMPUTED=1 rewrites the premiums the backend seeder stores.
function writeComputed() {
  const snapshot = (p) => {
    const result = run(p)
    const keys = ['field_key', 'field_id', 'row_type', 'group_key', 'sort_order', 'rate_type', 'risk_description_resolved', 'premium_amount']
    const rows = result.calculated.map((row) => Object.fromEntries(keys.map((k) => [k, row[k]])))
    return { policy_data: p, risk_premium: rows, policy_summary: result.summary }
  }
  const computed = Object.fromEntries(scenarios.map((s) => {
    const p = policyFor(s.own, s.cover, s.term)
    const terms = annualOnly(s.cover) ? [null, ...endorsementTerms] : [null]
    const endorsements = Object.fromEntries(terms.flatMap((calc) =>
      Object.entries(endorsementCases(calc ? endorsementTerm(p, calc) : p)).map(([type, change]) =>
        [[type, calc].filter(Boolean).join(' / '), snapshot({ ...change, policy_type: type })]),
    ))
    return [s.name, { customer: s.own.customer, ...snapshot(p), endorsements }]
  }))
  writeFileSync(`${dataDir}/computed.json`, JSON.stringify(computed))
}

afterAll(() => {
  if (process.env.UPDATE_COMPUTED) writeComputed()
  if (runDir) return
  mkdirSync('test-results', { recursive: true })
  const body = report.map((r) => `## ${r.found.length ? 'FAIL' : 'PASS'} ${r.name}\n${[...r.found, ...(r.blanks || []).map((b) => `Blank on schedule: ${b}`)].map((f) => `- ${f}`).join('\n')}`).join('\n\n')
  writeFileSync('test-results/motorcycle-report.md', `# Motorcycle scenario report\n\n${report.filter((r) => !r.found.length).length}/${report.length} passed\n\n${body}\n`)
  writeFileSync('test-results/motorcycle-schedules.txt', Object.entries(schedules).map(([n, s]) => `=== ${n}\n${s.text}`).join('\n\n'))
})
