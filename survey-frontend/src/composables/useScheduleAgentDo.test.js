import { describe, expect, it } from 'vitest'
import { resolveScheduleAgentDoCodes } from '@/components/underwriting/templates/data/agentScheduleIdentity'

const officers = [
  { id: 7, agent_marketing_code: 'DO-MK-7' },
  { id: 8, agent_marketing_code: '' },
]

describe('resolveScheduleAgentDoCodes', () => {
  it('joins the agent licence no and the development officer marketing code with a slash', () => {
    const context = {
      policy: { agent_license_no: 'L-12', development_officer: 7 },
      developmentOfficers: officers,
    }
    expect(resolveScheduleAgentDoCodes(context)).toBe('L-12 / DO-MK-7')
  })

  it('uses the agent marketing code when the officer has none', () => {
    const context = {
      policy: { agent_license_no: 'L-12', development_officer: 8, agent_marketing_code: 'AG-MK' },
      developmentOfficers: officers,
    }
    expect(resolveScheduleAgentDoCodes(context)).toBe('L-12 / AG-MK')
  })

  it('skips missing parts and duplicates', () => {
    expect(resolveScheduleAgentDoCodes({ policy: { agent_license_no: 'L-12' } })).toBe('L-12')
    expect(
      resolveScheduleAgentDoCodes({
        policy: { agent_license_no: 'X1', development_officer: 7 },
        developmentOfficers: [{ id: 7, agent_marketing_code: 'X1' }],
      }),
    ).toBe('X1')
    expect(resolveScheduleAgentDoCodes({ policy: { development_officer: 7 } })).toBe('')
  })

  it('reads the agent record when the policy has no values', () => {
    const context = {
      policy: { agency: 5 },
      agents: [{ id: 5, license_no: 'AG-1', agent_marketing_code: 'M2' }],
    }
    expect(resolveScheduleAgentDoCodes(context)).toBe('AG-1 / M2')
  })
})
