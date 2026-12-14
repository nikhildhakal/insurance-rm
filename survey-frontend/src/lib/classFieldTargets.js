const TYPED_CONTROLS = ['input', 'select', 'nepaliDate', 'districts']

// What a formula reads from a class field the user can fill, or null if it never waits on it.
export function classFieldTarget(field, perProperty) {
  // A risk nature / rate picker is read through its resolved "<field>_rate" value.
  const isRate = field.control === 'property_rates'
  if (!isRate && !TYPED_CONTROLS.includes(field.control)) return null
  if (field.hidden || field.disabled || field.readonly) return null
  if (!isRate && String(field.defaultValue ?? '').includes('@')) return null
  return {
    value: isRate ? `${field.value}_rate` : field.value,
    fieldKey: field.value,
    label: field.label,
    perProperty,
    // The rate is saved on each property; formulas can use it when they all agree.
    sharedAcrossProperties: isRate && perProperty,
  }
}
