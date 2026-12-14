import { describe, expect, it } from 'vitest'
import {
  buildElectronicEquipmentNepaliScheduleData,
  buildElectronicEquipmentScheduleData,
} from '@/components/underwriting/templates/data/electronicEquipmentScheduleRelations'

const context = {
  policy: { policy_number: 'EE/2026/001' },
  client: { c_name: 'Ram', kyc_detail: { name: 'Ram', name_np: 'राम' } },
  insurer: { company_name: 'Prabhu Insurance Limited', name_np: 'प्रभु इन्स्योरेन्स लिमिटेड' },
  calculationData: {},
  calculations: {},
  agents: [],
  productionFields: [
    {
      control: 'table',
      value: 'specification_of_electronics_equipments_1',
      columns: [
        { value: 'description', label: 'Description', label_np: 'विवरण' },
        { value: 'qty', label: 'Quantity' },
      ],
    },
  ],
}

describe('buildElectronicEquipmentNepaliScheduleData', () => {
  it('uses the selected policy branch as the issue-place fallback', () => {
    const data = buildElectronicEquipmentScheduleData({
      ...context,
      policy: { ...context.policy, branch_name: 'Pokhara Branch' },
    })

    expect(data.issuePlace).toBe('Pokhara Branch')
  })

  it('overlays Nepali names and keeps the Nepali column labels', () => {
    const english = buildElectronicEquipmentScheduleData(context)
    const nepali = buildElectronicEquipmentNepaliScheduleData(english, context)
    expect(nepali.insuredName).toBe('राम')
    expect(nepali.companyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.witnessCompanyName).toBe('प्रभु इन्स्योरेन्स लिमिटेड')
    expect(nepali.equipmentColumns[0]).toMatchObject({ label: 'Description', labelNp: 'विवरण' })
    expect(nepali.equipmentColumns[1].labelNp).toBe('')
  })
})

describe('Electronic Equipment dynamic tables', () => {
  const table = (value, label, columns) => ({ control: 'table', value, label, columns })
  const fields = [
    table('spec_1', 'Specification', [
      { value: 'code', label: 'Code' },
      { value: 'item_suminsured', label: 'Item Suminsured', type: 'number' },
      { value: 'suminsured', label: 'Suminsured', type: 'number' },
    ]),
    table('third_1', 'Third Party Liability', [
      { value: 'description', label: 'Description' },
      { value: 'third_party_suminsured', label: 'Third Party Suminsured', type: 'number' },
    ]),
    table('accident_1', 'Accidental Insurance', [{ value: 'description', label: 'Description' }]),
    table('extra_1', 'Fourth', [{ value: 'description', label: 'Description' }]),
  ]
  const data = buildElectronicEquipmentScheduleData({
    ...context,
    productionFields: fields,
    policy: {
      spec_1: [
        { code: 'A', item_suminsured: 50, suminsured: 100000 },
        { code: 'B', item_suminsured: 50, suminsured: 50000 },
      ],
      third_1: [{ description: 'x', third_party_suminsured: 2000 }],
    },
  })

  it('keeps at most three tables, in product order', () => {
    expect(data.dynamicTables.map((item) => item.title)).toEqual([
      'Specification',
      'Third Party Liability',
      'Accidental Insurance',
    ])
  })

  it('totals each table on its last sum insured column, with lakh grouping', () => {
    expect(data.dynamicTables[0]).toMatchObject({ totalKey: 'suminsured', total: '1,50,000.00' })
    expect(data.dynamicTables[1].total).toBe('2,000.00')
    expect(data.dynamicTables[2]).toMatchObject({ totalKey: '', total: '', rows: [] })
  })
})

