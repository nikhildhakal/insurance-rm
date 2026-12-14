// Ledgers are chart of accounts heads. Voucher lines pick them directly; type and
// sub type come from the ledger.

const subTypeOf = chart => chart?.account_sub_type || chart?.accountSubType || null

// Picker option: "D11.01 - TDS on Motor Agency Commission".
export function ledgerOption(chart) {
  return {
    value: String(chart.id),
    label: [chart.code, chart.account_name].filter(Boolean).join(' - '),
  }
}

// "Liabilities › TDS on Agency Commission", shown under the picked ledger.
export function ledgerPath(chart) {
  const subType = subTypeOf(chart)
  const type = subType?.account_type || subType?.accountType || null
  return [type?.name, subType?.name].filter(Boolean).join(' › ')
}

// Groups that can be the parent of `editingId`: same account type, not itself or anything under it.
export function parentGroupOptions(groups, accountTypeId, editingId = null) {
  const blocked = new Set(editingId ? [String(editingId)] : [])
  let found = blocked.size > 0
  while (found) {
    found = false
    for (const group of groups) {
      if (!blocked.has(String(group.id)) && blocked.has(String(group.parent_id))) {
        blocked.add(String(group.id))
        found = true
      }
    }
  }
  return groups
    .filter(group => String(group.account_type_id) === String(accountTypeId) && !blocked.has(String(group.id)))
    .map(group => ({ value: String(group.id), label: `${group.code} - ${group.name}` }))
}

// Order field → number to save: null when blank, undefined when it isn't a whole number up to 999999.
export function parseOrder(value) {
  const text = String(value ?? '').trim()
  if (!text) return null
  return /^\d{1,6}$/.test(text) ? Number(text) : undefined
}

// Ledger group filter options in tree order, labelled with the path from the account type:
// "Income › Gross Premium Income › Direct Premium Income (A.10)".
export function groupPathOptions(groups) {
  const ids = new Set(groups.map(group => group.id))
  const ordered = [...groups].sort((a, b) => a.account_type_id - b.account_type_id
    || (a.sort_order ?? Infinity) - (b.sort_order ?? Infinity)
    || String(a.code).localeCompare(String(b.code), undefined, { numeric: true }))
  const children = new Map()
  for (const group of ordered) {
    const parent = ids.has(group.parent_id) ? group.parent_id : null
    children.set(parent, [...(children.get(parent) || []), group])
  }

  const options = []
  const seen = new Set()
  const walk = (group, path) => {
    if (seen.has(group.id)) return
    seen.add(group.id)
    const names = [...path, group.name]
    options.push({ value: String(group.id), label: `${names.join(' › ')} (${group.code})`, type: group.account_type_id })
    for (const child of children.get(group.id) || []) walk(child, names)
  }
  const start = group => walk(group, [group.account_type?.name].filter(Boolean))
  ;(children.get(null) || []).forEach(start)
  // Groups only reachable through a loop still get listed.
  ordered.forEach(start)

  return options.sort((a, b) => a.type - b.type).map(({ value, label }) => ({ value, label }))
}

// Next code for a new ledger under a sub type: sub type "D.11" with D11.01..D11.10 → "D11.11".
export function suggestLedgerCode(subTypeCode, existingCodes) {
  const prefix = String(subTypeCode || '').replace(/\./g, '')
  if (!prefix) return ''
  const serials = existingCodes
    .map(code => String(code || ''))
    .filter(code => code.startsWith(`${prefix}.`))
    .map(code => Number(code.slice(prefix.length + 1)))
    .filter(Number.isInteger)
  const next = (serials.length ? Math.max(...serials) : 0) + 1
  return `${prefix}.${String(next).padStart(2, '0')}`
}

// Picker option that adds the typed name as a new ledger; picking it opens the add-ledger form.
const NEW_LEDGER = '__new_ledger__:'

export function addLedgerOption(search, existingNames) {
  const name = String(search || '').trim()
  if (!name) return null
  const taken = existingNames.some(existing => String(existing || '').trim().toLowerCase() === name.toLowerCase())
  return taken ? null : { value: `${NEW_LEDGER}${name}`, label: `+ Add ledger "${name}"` }
}

export function newLedgerName(value) {
  const text = String(value || '')
  return text.startsWith(NEW_LEDGER) ? text.slice(NEW_LEDGER.length) : null
}

// Picker filter: the add option always shows; other ledgers match the typed text.
export function filterLedgerOption(option, search) {
  return newLedgerName(option.value) !== null || option.label.toLowerCase().includes(String(search || '').toLowerCase())
}
