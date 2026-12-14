export const validators = {
    phone: v => /^\d{10}$/.test(v) || 'Must be exactly 10 digits',
    email: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Invalid email format',
    idNo: v => /^[0-9\-/]+$/.test(v) || 'Only numbers, - and / allowed',
}