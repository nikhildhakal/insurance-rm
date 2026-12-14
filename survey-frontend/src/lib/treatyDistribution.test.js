import test from 'node:test'
import assert from 'node:assert/strict'
import { buildDetail } from './treatyDistribution.js'

const placements = [
  { sequence: 1, name: 'Quota Share', calculationType: 'Premium', value: 1000, premium: 100 },
  { sequence: 2, name: 'Quota Share', calculationType: 'Third Party', value: 2000, premium: 200 },
]

test('policy shares are isolated by calculation type for the same treaty', () => {
  const detail = buildDetail(placements, [
    { id: 1, local: true, treaty_type: 'Quota Share', type: 'Premium', company: { company_name: 'Premium RI' }, share_percent: 25 },
    { id: 2, local: true, treaty_type: 'Quota Share', type: 'Third Party', company: { company_name: 'Third Party RI' }, share_percent: 75 },
  ], 3000, 300)

  assert.deepEqual(detail.sections.map(section => section.rows.map(row => [row.company, row.share])), [
    [['Premium RI', 25]],
    [['Third Party RI', 75]],
  ])
})

test('adding a policy share for one calculation type does not populate another', () => {
  const detail = buildDetail(placements, [
    { id: 1, local: true, treaty_type: 'Quota Share', type: 'Premium', company: { company_name: 'Premium RI' }, share_percent: 25 },
  ], 3000, 300)

  assert.deepEqual(detail.sections.map(section => section.rows.map(row => row.company)), [['Premium RI'], []])
})
