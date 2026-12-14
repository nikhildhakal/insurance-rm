/**
 * formulaEngine.js
 *
 * Shared tokenizer + parser for formula expressions used by BOTH:
 *   - Table Field formulas (usePolicyTableFields.js / formulaEval.js dialect)
 *   - Risk & Premium formulas (useCalculationSheet.js dialect)
 *
 * This file does NOT decide what "$5", "@key", or "#key" MEAN.
 * It only recognizes that they exist and builds one consistent structure
 * describing the expression. Each dialect supplies its own "resolver"
 * (see bottom of file) that says what each reference actually resolves to.
 *
 * Recognized token types:
 *   ROW_REF      -> $5   or  $5.column_key
 *   FIELD_REF    -> @some_field_key
 *   FORMULA_REF  -> #some_saved_formula_key
 *   NUMBER       -> 123, 12.5
 *   PERCENT      -> 12%, (@field)%, (#formula)%   <- literal % sign attached
 *   OPERATOR     -> + - * / % (arithmetic, not the percent sign) ( ) < > <= >= == != ? :
 *   STRING       -> "some text"  (for equality checks against option values)
 */

// ---------- 1. TOKENIZER ----------
// Turns a raw expression string into a flat list of tokens.
// This replaces the scattered regex .replace() chains in formulaEval.js
// and useCalculationSheet.js with ONE consistent recognition pass.
const warned = new Set()
const warn = (message, detail) => {
  if (import.meta.env.DEV) console.warn(`[formulaEngine] ${message}`, detail)
}
const warnOnce = (message, detail, key = JSON.stringify(detail)) => {
  if (warned.has(`${message}:${key}`)) return
  warned.add(`${message}:${key}`)
  warn(message, detail)
}
const TOKEN_PATTERNS = [
  { type: 'ROW_REF', regex: /^\$(\d+)(?:\.([a-zA-Z0-9_]+))?/ },
  { type: 'FIELD_REF', regex: /^@([a-zA-Z_][a-zA-Z0-9_]*)/ },
  { type: 'FORMULA_REF', regex: /^#([a-zA-Z_][a-zA-Z0-9_]*)/ },
  { type: 'STRING', regex: /^"([^"\\]|\\.)*"/ },
  { type: 'NUMBER', regex: /^(?:\d+(?:\.\d+)?|\.\d+)/ },
  { type: 'PERCENT_SIGN', regex: /^%/ }, // handled contextually by parser (literal % vs modulo)
  { type: 'OP', regex: /^(<=|>=|==|!=|[+\-*/()<>=?:])/ },
  { type: 'WHITESPACE', regex: /^\s+/ },
  { type: 'FUNC', regex: /^([a-zA-Z_][a-zA-Z0-9_]*)(?=\s*\()/ },
  { type: 'NULL', regex: /^null(?![a-zA-Z0-9_])/ },
]

export function tokenize(expression) {
  const src = String(expression || '')
  const tokens = []
  let pos = 0

  while (pos < src.length) {
    const remaining = src.slice(pos)
    let matched = false

    for (const { type, regex } of TOKEN_PATTERNS) {
      const match = remaining.match(regex)
      if (match) {
        matched = true
        pos += match[0].length
        if (type === 'WHITESPACE') break // skip, don't emit a token
        tokens.push({
          type,
          raw: match[0],
          // capture groups vary by pattern; store them generically
          groups: match.slice(1),
        })
        break
      }
    }

    if (!matched) {
      // Unrecognized character — surface it rather than silently dropping it.
      // Dialects can decide how strict to be; the engine itself just reports it.
      tokens.push({ type: 'UNKNOWN', raw: remaining[0], groups: [] })
      pos += 1
    }
  }

  return tokens
}

// ---------- 2. STRUCTURE BUILDER ----------
// Walks the token list and groups tokens into a small structured description:
//   - which REF tokens appear (row/field/formula), each tagged with whether
//     a literal "%" immediately follows it (percent-of-reference case)
//   - whether the expression contains a ternary (? :)
//   - whether a bare numeric "%" literal appears (e.g. "12%")
//   - the list of numeric-literal percents, in order, for display purposes
//
// This does NOT evaluate anything. It answers, definitively and in one place,
// the questions that were previously answered by 4 different regexes:
//   "hasPercentLiteral", "hasFormulaPercent", "hasPercentFormula", "hasRowReference"

export function analyze(expression) {
  const tokens = tokenize(expression)
  const refs = []
  let hasTernary = false
  let hasRowReference = false
  const percentLiterals = []

  for (let i = 0; i < tokens.length; i++) {
    const tok = tokens[i]
    const next = tokens[i + 1]
    const isPercentNext = next && next.type === 'PERCENT_SIGN'

    if (tok.type === 'ROW_REF') {
      hasRowReference = true
      refs.push({
        kind: 'row',
        rowNumber: Number(tok.groups[0]),
        column: tok.groups[1] || null,
        isPercent: isPercentNext,
      })
    }
    if (tok.type === 'FIELD_REF') {
      refs.push({ kind: 'field', key: tok.groups[0], isPercent: isPercentNext })
    }
    if (tok.type === 'FORMULA_REF') {
      refs.push({ kind: 'formula', key: tok.groups[0], isPercent: isPercentNext })
    }
    if (tok.type === 'NUMBER' && isPercentNext) {
      percentLiterals.push(Number(tok.raw))
    }
    if (tok.type === 'OP' && (tok.raw === '?' || tok.raw === ':')) {
      hasTernary = true
    }
  }

  return {
    tokens,
    refs, // every @field / #formula / $row reference found, each tagged isPercent
    hasTernary,
    hasRowReference,
    percentLiterals, // e.g. [12] for "12%" appearing literally in the text
  }
}

// ---------- 3. RESOLVER INTERFACE (contract, not implementation) ----------
// Each dialect (table-field, risk-premium) implements an object matching
// this shape. The engine's `evaluate()` function (built in step 1.3/1.4,
// once this file is approved) will call these methods instead of any
// dialect reaching into its own regex logic.
//
// resolver = {
//   resolveRow(rowNumber, column)   -> { value: number, isPercent: boolean }
//   resolveField(key)               -> { value: number|string, isPercent: boolean }
//   resolveFormula(key)             -> { value: number, isPercent: boolean }
// }
//
// Table Field dialect's resolveRow: array-index into tableContext.rows (unchanged behavior)
// Risk & Premium dialect's resolveRow: sort_order search + recursive calculationAmount (unchanged behavior)
//
// Because `isPercent` now comes from a REAL lookup (does formulaOptions[key]
// have rule_type 'tier' with amount_type 'percent'?) instead of a regex
// guessing from the expression text, the Government Subsidy bug class
// (percent-ness missed for a formula-referenced tier) cannot recur.

// ---------- 4. EVALUATOR ----------
// Real parser, no Function()/eval. Precedence (low->high):
// ternary, equality, comparison, + -, * /, unary, postfix %
// onError is called when the expression cannot be read.
// onUsedRef receives each @field / #formula the result depends on: not those on the
// unused side of "? :", nor those compared with null or "". It never changes the result.
export function evaluate(expression, resolver, fallback = 0, onError, onUsedRef) {
  const tokens = tokenize(expression)
  if (tokens.some((t) => t.type === 'UNKNOWN')) {
    warn('unrecognized characters', {
      expression,
      unknown: tokens.filter((t) => t.type === 'UNKNOWN').map((t) => t.raw),
    })
    onError?.()
    return fallback
  }
  const hasRefs = tokens.some((t) => ['ROW_REF', 'FIELD_REF', 'FORMULA_REF'].includes(t.type))
  let i = 0
  const used = []
  const isEmptyLiteral = (from, to) =>
    to - from === 1 && (tokens[from].type === 'NULL' || tokens[from].raw === '""')
  const isOp = (...ops) => tokens[i]?.type === 'OP' && ops.includes(tokens[i].raw)
  const fail = () => {
    throw new Error('bad formula')
  }

  const primary = () => {
    const tok = tokens[i++]
    if (!tok) fail()
    if (tok.type === 'NUMBER') {
      const n = Number(tok.raw)
      const isPercent = tokens[i]?.type === 'PERCENT_SIGN'
      if (hasRefs || isPercent || tok.raw.includes('.')) return n
      return resolver.resolveBareRow?.(n) ?? n
    }
    if (tok.type === 'NULL') return null
    if (tok.type === 'FUNC') {
      if (tok.groups[0].toLowerCase() !== 'sum' || !isOp('(')) fail()
      i++
      const a = tokens[i++]
      if (a?.type !== 'ROW_REF' || !isOp(':')) fail()
      i++
      const b = tokens[i++]
      if (b?.type !== 'ROW_REF' || !isOp(')')) fail()
      i++
      return resolver.resolveRange(Number(a.groups[0]), Number(b.groups[0]))
    }
    if (tok.type === 'ROW_REF') {
      const v = resolver.resolveRow(Number(tok.groups[0]))
      if (v === null || v === undefined)
        warn('unresolved row reference', { ref: tok.raw, expression })
      return v
    }
    if (tok.type === 'FIELD_REF') {
      used.push({ kind: 'field', key: tok.groups[0] })
      const v = resolver.resolveField(tok.groups[0])
      if (v === null || v === undefined)
        warnOnce('unresolved field', { ref: tok.raw, expression })
      return v
    }
    if (tok.type === 'FORMULA_REF') {
      used.push({ kind: 'formula', key: tok.groups[0] })
      const v = resolver.resolveFormula(tok.groups[0])
      if (v === null || v === undefined) warn('unresolved formula', { ref: tok.raw, expression })
      return v
    }
    if (tok.type === 'STRING') {
      let text
      try {
        text = JSON.parse(tok.raw)
      } catch {
        text = tok.raw.slice(1, -1)
      }
      return resolver.normalizeString ? resolver.normalizeString(text) : text
    }
    if (tok.type === 'OP' && tok.raw === '(') {
      const v = ternary()
      if (!isOp(')')) fail()
      i++
      return v
    }
    return fail()
  }
  const postfix = () => {
    let v = primary()
    while (tokens[i]?.type === 'PERCENT_SIGN') {
      i++
      v = Number(v) / 100
    }
    return v
  }
  const unary = () => {
    if (isOp('-')) {
      i++
      return -unary()
    }
    if (isOp('+')) {
      i++
      return +unary()
    }
    return postfix()
  }
  const mul = () => {
    let l = unary()
    while (isOp('*', '/')) {
      const op = tokens[i++].raw
      const r = unary()
      l = op === '*' ? l * r : l / r
    }
    return l
  }
  const add = () => {
    let l = mul()
    while (isOp('+', '-')) {
      const op = tokens[i++].raw
      const r = mul()
      l = op === '+' ? l + r : l - r
    }
    return l
  }
  const compare = () => {
    let l = add()
    while (isOp('<', '>', '<=', '>=')) {
      const op = tokens[i++].raw
      const r = add()
      l = op === '<' ? l < r : op === '>' ? l > r : op === '<=' ? l <= r : l >= r
    }
    return l
  }
  const equality = () => {
    const leftStart = i
    const leftUsed = used.length
    let l = compare()
    while (isOp('==', '!=', '=')) {
      const leftEnd = i
      const op = tokens[i++].raw
      const rightStart = i
      const rightUsed = used.length
      const r = compare()
      // A formula testing for emptiness handles the empty field itself.
      if (isEmptyLiteral(rightStart, i)) used.splice(leftUsed, rightUsed - leftUsed)
      else if (isEmptyLiteral(leftStart, leftEnd)) used.splice(rightUsed)
      // An empty field reads as "" and must still match "null".
      const bothEmpty = (l === null || l === '') && (r === null || r === '')
      l = op === '!=' ? !bothEmpty && l != r : bothEmpty || (op === '==' ? l == r : l === r)
    }
    return l
  }
  const ternary = () => {
    const cond = equality()
    if (!isOp('?')) return cond
    i++
    const aStart = used.length
    const a = ternary()
    if (!isOp(':')) fail()
    i++
    const bStart = used.length
    const b = ternary()
    if (cond) used.splice(bStart)
    else used.splice(aStart, bStart - aStart)
    return cond ? a : b
  }

  try {
    const result = ternary()
    if (i < tokens.length) fail()
    if (onUsedRef) used.forEach(onUsedRef)
    if (!Number.isFinite(Number(result))) {
      warnOnce('non-numeric result', { expression, result })
    }
    return Number.isFinite(Number(result)) ? Number(result) : fallback
  } catch (err) {
    warn('evaluation failed', { expression, error: err.message })
    onError?.()
    return fallback
  }
}
