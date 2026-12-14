import test from 'node:test'
import assert from 'node:assert/strict'
import { endorsementHeader, endorsementReference } from './endorsementHeader.js'

const draft = { document_no: 'MOT/MCY/DRAFT/1', issue_date_ad: '2026-11-24' }

test('unapproved: no number, policy issue date', () => {
    assert.deepEqual(endorsementHeader({ ...draft, endorsement_no: 'X' }), { number: '', date: '2026-11-24' })
})

test('unapproved: falls back to the given issue date', () => {
    assert.equal(endorsementHeader({}, '2026-11-20').date, '2026-11-20')
})

test('approved: endorsement number and approval date in Nepal time', () => {
    const policy = { ...draft, is_approved: true, endorsement_no: 'MOT/ADD/1', approved_at: '2026-11-26 20:00:00' }
    assert.deepEqual(endorsementHeader(policy), { number: 'MOT/ADD/1', date: '2026-11-27' })
})

test('approved without a number never shows the draft number', () => {
    assert.deepEqual(endorsementHeader({ ...draft, is_approved: true }), { number: '', date: '2026-11-24' })
})

test('reference: previous endorsement number and its approval date', () => {
    const policy = { schedule_reference: {
        previous_endorsement: { endorsement_no: 'MOT/ADD/1', approved_at: '2026-11-26 20:00:00', issue_date_ad: '2026-11-20' },
        original_policy: { policy_number: 'POL-1', issue_date_ad: '2026-01-01' },
    } }
    assert.deepEqual(endorsementReference(policy), { number: 'MOT/ADD/1', date: '2026-11-27' })
})

test('reference: no previous endorsement uses the original policy date', () => {
    const policy = { schedule_reference: {
        previous_endorsement: null,
        original_policy: { policy_number: 'POL-1', issue_date_ad: '2026-01-01', approved_at: '2026-01-05 10:00:00' },
    } }
    assert.deepEqual(endorsementReference(policy), { number: '', date: '2026-01-01' })
})

test('reference: nothing loaded gives blanks', () => {
    assert.deepEqual(endorsementReference({}), { number: '', date: '' })
})
