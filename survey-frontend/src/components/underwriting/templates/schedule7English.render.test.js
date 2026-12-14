import { describe, expect, it, vi } from 'vitest'
import { createSSRApp } from 'vue'
import { renderToString } from 'vue/server-renderer'

vi.mock('@/lib/axios', () => ({ default: { get: vi.fn(async () => ({ data: [] })) } }))

const { default: Schedule7English } = await import('./Schedule7English.vue')
const { default: Schedule7PropertyEnglish } = await import('./Schedule7PropertyEnglish.vue')

const record = (order) => ({
  order,
  location_of_property_1: { province_id: 3, ward_no: 4, tole: 'Dudhpati' },
  type_of_construction_1: 'Pakki (पक्की)',
  total_sum_insured_1: 500000,
  insuredRate: 1.5,
  properties_within_the_building_premises_1: [
    { properties_1: 'Premises (परिसर)', sum_insured_1: 300000 },
    { properties_1: 'Building (भवन)', sum_insured_1: 200000, mode_of_occupancy_1: 'Residential (आवासीय)' },
  ],
})

const data = {
  policyNumber: 'P/1',
  insuredFullName: 'Ram',
  vatRate: 13,
  ticketFee: '20.00',
  premium: '750.00',
  buildingAmount: '2,00,000.00',
  properties: [record(1), record(2)],
  policyFormFields: [
    {
      control: 'table',
      value: 'properties_within_the_building_premises_1',
      columns: [{ value: 'properties_1', label: 'Properties' }],
      itemList: {
        enabled: true,
        columns: [{ value: 'item_name', label: 'Item Name', control: 'input', type: 'text' }],
      },
    },
  ],
}
data.properties.forEach((property) =>
  property.properties_within_the_building_premises_1.forEach((row) => {
    row.__items = [{ item_name: 'Item A' }]
  }),
)

const render = (component) => renderToString(createSSRApp(component, { data, selectedProduct: {} }))

describe('English Schedule 7 templates', () => {
  it.each([
    ['house', Schedule7English],
    ['property', Schedule7PropertyEnglish],
  ])('renders the %s schedule without Devanagari', async (_name, component) => {
    const html = await render(component)
    expect(html).toContain('Total Premium Calculation')
    expect(html.match(/[ऀ-ॿ]+/g)).toBeNull()
  })

  it('labels each location and strips the Nepali part of stored options', async () => {
    const html = await render(Schedule7PropertyEnglish)
    expect(html).toContain('Location 2')
    expect(html).toContain('Residential')
    expect(html).toContain('Ward No. 4')
  })

  it('drops the Nepali part of item list group titles', async () => {
    const html = await render(Schedule7PropertyEnglish)
    expect(html).toContain('item-list-page')
    expect(html).not.toContain('परिसर')
  })
})
