// "showif(@field>value)" in a row description or group label hides it while false.
const showIfPattern = () => /showif\s*\(\s*@([A-Za-z_]\w*)\s*(>=|<=|==|!=|>|<)\s*([^()]*?)\s*\)/gi

export const stripShowIf = (text) => String(text || '').replace(showIfPattern(), '')

export const passesShowIf = (text, matches) =>
  [...String(text || '').matchAll(showIfPattern())].every(([, key, operator, expected]) =>
    matches(key, operator, expected),
  )
