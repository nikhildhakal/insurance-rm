const num = v => Number(String(v ?? '').replace(/,/g, '')) || 0
const typeOf = t => String(t.treaty_type || '').trim().toLowerCase()

// Treaties of one department + class, numbered 1..n in Treaty Setup sequence order.
export function scopeTreaties(treaties, departmentId, productId) {
  return treaties
    .filter(t => String(t.department_id) === String(departmentId) && String(t.product_id) === String(productId)
      && !t.disabled && t.distribution_type !== 'Claim')
    .sort((a, b) => num(a.sequence) - num(b.sequence) || num(a.id) - num(b.id))
}

// Rows up to Retention form one block sharing their combined limit; each later treaty
// takes what remains up to its own limit; Facultative takes all that is left.
export function buildDistribution(treaties, sumInsured, premium) {
  const totalPremium = num(premium)
  // Premium-based distributions still need a basis when the policy has no SI.
  const total = num(sumInsured) || totalPremium
  const share = value => (total ? value / total * 100 : 0)
  const money = value => ({ value, percentage: share(value), premium: totalPremium * share(value) / 100 })
  const blockEnd = Math.max(0, treaties.findIndex(t => typeOf(t) === 'retention'))
  const blockCap = treaties.slice(0, blockEnd + 1).reduce((s, t) => s + num(t.amount_limit), 0)
  const exceedsBlockCap = total > blockCap
  const lastCapped = treaties.reduce((last, t, i) => (typeOf(t).startsWith('facultative') ? last : i), -1)
  const rows = []
  let limit = 0, used = 0, basisTotal = 0

  treaties.forEach((t, i) => {
    const facultative = typeOf(t).startsWith('facultative')
    const amount = num(t.amount_limit)
    const percent = num(t.percent_limit)
    const basis = percent ? total * percent / 100 : 0
    const left = Math.max(0, total - used)
    let value
    if (facultative) value = left
    else if (percent) {
      const useConfiguredLimit = i < blockEnd && exceedsBlockCap
      value = Math.min(useConfiguredLimit ? amount || Infinity : basis, amount || Infinity, left)
    }
    else if (i <= blockEnd && typeOf(t) === 'retention') value = Math.min(left, Math.max(0, blockCap - used))
    else value = Math.min(left, amount)
    used += value
    limit += amount
    basisTotal += basis
    rows.push({ key: `t${t.id ?? i}`, sequence: i + 1, name: t.treaty_type, calculationType: t.calculation_type || 'Premium', amount, percent, basis, ...money(value) })

    if (i === blockEnd) {
      rows.push({ key: `sub${i}`, isTotal: true, amount: limit, basis: basisTotal, ...money(used) })
      rows.push({ key: `rem${i}`, isTotal: true, label: 'Remaining', value: Math.max(0, total - used) })
    } else if (i > blockEnd && !facultative) {
      rows.push({ key: `rem${i}`, isTotal: true, name: i === lastCapped ? 'Total Treaty Limit' : '', amount: limit, label: 'Remaining', ...money(Math.max(0, total - used)) })
    }
  })

  return { rows, total: { amount: limit, ...money(used) } }
}

const TDS_RATE = 0.05 // TDS on RI commission
const MONEY_KEYS = ['share', 'sumInsured', 'premium', 'commission', 'tds', 'net']
const addUp = rows => Object.fromEntries(MONEY_KEYS.map(key => [key, rows.reduce((s, r) => s + num(r[key]), 0)]))

// Splits each placement of buildDistribution() (taken as 100%) among its Share Distribution companies.
export function buildDetail(placements, shares, sumInsured, premium) {
  const sections = placements.filter(p => p.sequence).map(p => {
    const retention = typeOf({ treaty_type: p.name }) === 'retention'
    const calculationType = String(p.calculationType || 'Premium').trim().toLowerCase()
    const matchesCalculationType = share => {
      // A policy row without a type is legacy Premium data, not a row for every section.
      const shareType = String(share.type || share.calculation_type || 'Premium').trim().toLowerCase()
      return shareType === 'all' || shareType === calculationType
    }
    // "local" shares are a policy's own edited copies; they may also override retention.
    const own = shares.filter(s => s.local && typeOf(s) === typeOf({ treaty_type: p.name }) && matchesCalculationType(s))
    const members = retention
      ? (own.length ? own : [{ id: 'self', company: { company_name: "Company's Retention" }, share_percent: 100 }])
      : shares.filter(s => typeOf(s) === typeOf({ treaty_type: p.name })
        && !/claim/i.test(s.distribution_type || '') && matchesCalculationType(s))
        .sort((a, b) => num(a.id) - num(b.id))
    const rows = members.map(s => {
      const share = num(s.share_percent)
      const part = p.premium * share / 100
      const rate = num(s.commission_percent)
      const commission = part * rate / 100
      const tds = commission * TDS_RATE
      return { key: s.id, company: s.company?.company_name || '-', share, sumInsured: p.value * share / 100, premium: part, rate, commission, tds, net: commission - tds }
    })
    // Anything not covered by company shares (missing setup or shares below 100%).
    const total = addUp(rows)
    return { sequence: p.sequence, name: p.name, calculationType: p.calculationType || 'Premium', rows, total, unallocated: p.value - total.sumInsured }
  })
  // Subtotal before Facultative and again at the end, each with what is still remaining.
  const summary = list => {
    const total = addUp(list.map(s => s.total))
    return { ...total, remainingSumInsured: num(sumInsured) - total.sumInsured, remainingPremium: num(premium) - total.premium }
  }
  const facultative = sections.findIndex(s => typeOf({ treaty_type: s.name }).startsWith('facultative'))
  if (facultative > 0) sections[facultative - 1].summary = summary(sections.slice(0, facultative))
  return { sections, total: summary(sections) }
}
