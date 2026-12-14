// "* (@calculation_type=="Short period" ? #rates : 100%)" scales the amount; it is not the row's rate.
const multiplier = String.raw`\(\s*@calculation_type\b[^()?]*\?[^()]*:\s*100\s*%\s*\)`
const pattern = new RegExp(String.raw`\*\s*${multiplier}|${multiplier}\s*\*`, 'gi')

// Brackets around the whole remainder would break splitting it at "?" and ":".
function unwrap(text) {
  if (!text.startsWith('(') || !text.endsWith(')')) return text
  let depth = 0
  for (let i = 0; i < text.length - 1; i++) {
    if (text[i] === '(') depth++
    else if (text[i] === ')' && --depth === 0) return text
  }
  return unwrap(text.slice(1, -1).trim())
}

export const stripPeriodMultiplier = (expression) =>
  unwrap(String(expression || '').replace(pattern, '').trim())
