// approved_at is stored in UTC; the printed date is the Nepal calendar date.
const nepalDay = (value) => {
    const text = String(value ?? '').trim()
    if (!text) return ''
    const iso = text.replace(' ', 'T')
    const date = new Date(/(Z|[+-]\d{2}:?\d{2})$/.test(iso) ? iso : `${iso}Z`)
    return Number.isNaN(date.getTime())
        ? ''
        : new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Kathmandu' }).format(date)
}

// Endorsement number and "मिति" printed on endorsement schedules. The draft
// document number is never printed: a number exists only after approval.
export function endorsementHeader(policy = {}, fallbackIssueDate = '') {
    const approved = Boolean(policy.is_approved)

    return {
        number: (approved && policy.endorsement_no) || '',
        date: (approved && nepalDay(policy.approved_at)) || policy.issue_date_ad || fallbackIssueDate || '',
    }
}

// Number and date in the "attached to" line above an endorsement schedule's table:
// the previous approved endorsement on the policy, else the original policy (no number).
export function endorsementReference(policy = {}) {
    const reference = policy.schedule_reference || {}
    const previous = reference.previous_endorsement
    if (previous?.endorsement_no) {
        return {
            number: previous.endorsement_no,
            date: nepalDay(previous.approved_at) || previous.issue_date_ad || '',
        }
    }
    const original = reference.original_policy || {}
    return {
        number: '',
        date: original.issue_date_ad || nepalDay(original.approved_at) || '',
    }
}
