import { describe, expect, it } from 'vitest'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { healthMicroEnglishRelations } from '@/components/underwriting/templates/data/healthMicroInsuranceScheduleRelations'

describe('healthMicroEnglishRelations', () => {
  it('replaces the Nepali company address with the English one', () => {
    const data = { companyAddress: 'काठमाडौं', insuranceCoverage: '१२' }
    const context = { insurer: { address: 'Kathmandu', address_np: 'काठमाडौं' } }
    const result = toEnglishScheduleData(data, context, healthMicroEnglishRelations)
    expect(result.companyAddress).toBe('Kathmandu')
    expect(result.insuranceCoverage).toBe('12')
  })

  it('keeps the native address when no English one exists', () => {
    const result = toEnglishScheduleData({ companyAddress: 'Pokhara' }, { insurer: {} }, healthMicroEnglishRelations)
    expect(result.companyAddress).toBe('Pokhara')
  })
})
