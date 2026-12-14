// Fixed English labels produced by the shared liability builders (Public / Product / Professional
// Indemnity), translated for the Nepali schedules. Labels coming from the product's calculation or
// table setup are not in this list and print as stored.
const LIABILITY_LABELS = {
  'basic premium': 'आधारभूत बीमाशुल्क',
  'public liability': 'सार्वजनिक दायित्व',
  'product liability': 'उत्पादन दायित्व',
  'stamp duty': 'टिकट दस्तुर',
  'net premium': 'खुद बीमाशुल्क',
  'anyone accident': 'कुनै पनि एक दुर्घटना',
  'anyone period of indemnity': 'कुनै पनि एक क्षतिपूर्ति अवधि',
}

export const translateLiabilityLabel = (label) => {
  const text = String(label ?? '').trim()
  const vat = text.match(/^VAT\s*([\d.,]+)\s*%$/i)
  if (vat) return `मू.अ.कर ${vat[1]} %`
  return LIABILITY_LABELS[text.toLowerCase()] || text
}
