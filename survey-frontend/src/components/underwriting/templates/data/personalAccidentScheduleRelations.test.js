import { expect, test } from 'vitest'
import {
  buildPersonalAccidentEnglishScheduleData,
  buildPersonalAccidentScheduleData,
} from './personalAccidentScheduleRelations'

test('personal accident schedules use proposer addresses in each schedule language', () => {
  const context = {
    policy: {},
    client: {
      permanentAddressNp: 'बीमितको नेपाली ठेगाना',
      permanentAddressEn: 'Insured English address',
    },
    proposerClient: {
      permanentAddressNp: 'प्रस्तावकको नेपाली ठेगाना',
      permanentAddressEn: 'Proposer English address',
    },
    insurer: {},
    calculationData: [],
    riskPremium: [],
    productionFields: [],
  }

  const nepaliData = buildPersonalAccidentScheduleData(context)
  const englishData = buildPersonalAccidentEnglishScheduleData(nepaliData, context)

  expect(nepaliData.proposerAddress).toBe('प्रस्तावकको नेपाली ठेगाना')
  expect(englishData.proposerAddress).toBe('Proposer English address')
})
