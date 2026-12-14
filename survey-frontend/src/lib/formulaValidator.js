import { analyze } from '@/lib/formulaEngine'

// Returns a list of human-readable problems. Empty list = valid.
// fieldKeys / formulaKeys: Set of valid keys. maxRow: number of rows a $N may reference.
export function validateFormula(expression, { fieldKeys, formulaKeys, maxRow } = {}) {
  const text = String(expression || '').trim()
  if (!text) return []
  const info = analyze(text)
  const issues = []

  const unknown = info.tokens.filter((t) => t.type === 'UNKNOWN').map((t) => t.raw)
  if (unknown.length) issues.push(`Unrecognized characters: ${[...new Set(unknown)].join(' ')}`)

  let depth = 0
  for (const t of info.tokens) {
    if (t.type === 'OP' && t.raw === '(') depth++
    if (t.type === 'OP' && t.raw === ')') depth--
    if (depth < 0) break
  }
  if (depth !== 0) issues.push('Unbalanced parentheses')

  for (const ref of info.refs) {
    if (ref.kind === 'field' && ref.key !== 'today' && fieldKeys && !fieldKeys.has(ref.key))
      issues.push(`Unknown field @${ref.key}`)
    if (ref.kind === 'formula' && formulaKeys && !formulaKeys.has(ref.key))
      issues.push(`Unknown formula #${ref.key}`)
    if (ref.kind === 'row' && maxRow && ref.rowNumber > maxRow)
      issues.push(`Row $${ref.rowNumber} does not exist`)
  }
  return [...new Set(issues)]
}
