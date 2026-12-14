import { describe, expect, it } from 'vitest'
import { createSSRApp } from 'vue'
import { renderToString } from 'vue/server-renderer'
import {
  buildContractorsPlantMachineryNepaliScheduleData,
  buildContractorsPlantMachineryScheduleData,
} from '@/components/underwriting/templates/data/contractorsPlantMachineryScheduleRelations'
import ScheduleDynamicTables from '@/components/underwriting/templates/ScheduleDynamicTables.vue'

const context = {
  policy: { policy_number: 'CPM/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: {},
  calculations: {},
  agents: [],
  productionFields: [],
}

describe('buildContractorsPlantMachineryNepaliScheduleData', () => {
  it('overlays Nepali names and keeps computed values', () => {
    const english = buildContractorsPlantMachineryScheduleData(context)
    const nepali = buildContractorsPlantMachineryNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.premiumLines).toEqual(english.premiumLines)
  })

  it('formats dynamic location fields for both schedule languages', () => {
    const dynamicContext = {
      ...context,
      policy: {
        ...context.policy,
        location_of_insured_property_1: {
          house_no: '12',
          tole: 'Thamel',
          ward_no: '5',
          district_name: 'Kathmandu',
          province_name: 'Bagmati Province',
        },
        brief_description_of_equipment_1: 'Excavator',
      },
    }
    const english = buildContractorsPlantMachineryScheduleData(dynamicContext)
    const nepali = buildContractorsPlantMachineryNepaliScheduleData(english, dynamicContext)

    expect(english.riskLocation).toBe('House No. 12, Thamel, Ward No. 5, Kathmandu, Bagmati Province')
    expect(nepali.riskLocation).toBe('घर नं. 12, Thamel, वडा नं. 5, Kathmandu, Bagmati Province')
    expect(english.propertyDescription).toBe('Excavator')
    expect(nepali.propertyDescription).toBe('Excavator')
  })

  it('combines dynamic province, district, and local-level fields', () => {
    const dynamicContext = {
      ...context,
      policy: {
        ...context.policy,
        location_of_insured_property_province: 'Bagmati Province',
        location_of_insured_property_district: 'Kathmandu',
        location_of_insured_property_local_level: 'Kathmandu Metropolitan City',
        location_of_insured_property_ward_no: '5',
      },
    }

    const english = buildContractorsPlantMachineryScheduleData(dynamicContext)
    expect(english.riskLocation).toBe(
      'Ward No. 5, Kathmandu Metropolitan City, Kathmandu, Bagmati Province',
    )
  })

  it('resolves bank and C/O details from the linked bank, client, and branch', () => {
    const partyContext = {
      ...context,
      policy: { ...context.policy, bank_finance_id: 7, care_of: 9 },
      banks: [
        {
          id: 7,
          bank_name: 'Nabil Bank',
          bank_name_np: 'नबिल बैंक',
          address: 'Durbar Marg',
          address_np: 'दरबारमार्ग',
        },
      ],
      careOfClient: { kyc_detail: { name_en: 'Sita', name_np: 'सीता' } },
      careOfBranch: { branch_address: 'Lekhnath', branch_address_np: 'लेखनाथ' },
    }

    const english = buildContractorsPlantMachineryScheduleData(partyContext)
    const nepali = buildContractorsPlantMachineryNepaliScheduleData(english, partyContext)

    expect(english.bankFinance).toBe('M/s Nabil Bank')
    expect(english.bankFinanceAddress).toBe('Durbar Marg')
    expect(english.careOfName).toBe('M/s Sita')
    expect(english.careOfAddress).toBe('Lekhnath')
    expect(nepali.bankFinance).toBe('श्री नबिल बैंक')
    expect(nepali.bankFinanceAddress).toBe('दरबारमार्ग')
    expect(nepali.careOfName).toBe('श्री सीता')
    expect(nepali.careOfAddress).toBe('लेखनाथ')
  })

  it('shows saved numeric column totals in schedules without totaling year columns', async () => {
    const tableKey = 'specification_of_machinary_plant_insured_a_1'
    const dynamicContext = {
      ...context,
      productionFields: [
        {
          control: 'table',
          value: tableKey,
          label: 'Plant items',
          columns: [
            {
              value: 'manufacture_year',
              label: 'Year',
              control: 'input',
              type: 'year',
              numeric: true,
            },
            { value: 'quantity', label: 'Quantity', control: 'input', type: 'number' },
            { value: 'sum_insured', label: 'Sum Insured', control: 'input', type: 'number' },
          ],
        },
      ],
      policy: {
        ...context.policy,
        [tableKey]: [{ manufacture_year: '2020', quantity: '2', sum_insured: '500' }],
        total_manufacture_year: 2020,
        total_quantity: 99,
        total_sum_insured: 1234,
      },
    }

    const english = buildContractorsPlantMachineryScheduleData(dynamicContext)
    const table = english.itemTables[0]
    expect(table.numericTotals).toEqual({ quantity: '99', sum_insured: '1,234' })

    const renderSchedule = (tables, language = 'en') =>
      renderToString(createSSRApp(ScheduleDynamicTables, { tables, language }))
    const englishHtml = await renderSchedule(english.itemTables)
    const englishTotalRow = englishHtml.match(/<tr class="total-row">([\s\S]*?)<\/tr>/)?.[1] || ''
    expect(englishHtml).not.toContain('class="serial-number"')
    expect(englishHtml).not.toContain('>SN</th>')
    expect(englishTotalRow).toContain('99')
    expect(englishTotalRow).toContain('1,234')
    expect(englishTotalRow).not.toContain('2020')

    const nepali = buildContractorsPlantMachineryNepaliScheduleData(english, dynamicContext)
    const nepaliHtml = await renderSchedule(nepali.itemTables, 'ne')
    const nepaliTotalRow = nepaliHtml.match(/<tr class="total-row">([\s\S]*?)<\/tr>/)?.[1] || ''
    expect(nepaliTotalRow).toContain('९९')
    expect(nepaliTotalRow).toContain('१,२३४')
    expect(nepaliTotalRow).not.toContain('२०२०')
  })
})
