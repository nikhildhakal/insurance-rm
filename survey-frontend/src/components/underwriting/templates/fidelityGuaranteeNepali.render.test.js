import { expect, it, vi } from 'vitest'
import { createSSRApp } from 'vue'
import { renderToString } from 'vue/server-renderer'
import { createPinia, setActivePinia } from 'pinia'
import FidelityGuaranteeInsuranceScheduleNepali from './FidelityGuaranteeInsuranceScheduleNepali.vue'

vi.mock('@/lib/axios', () => ({ default: { get: vi.fn(async () => ({ data: {} })), post: vi.fn(async () => ({ data: {} })) } }))

it('renders Nepali labels and digits, keeping the policy number Latin', async () => {
  // The company heading reads the company settings store.
  setActivePinia(createPinia())
  const html = await renderToString(
    createSSRApp(FidelityGuaranteeInsuranceScheduleNepali, {
      data: {
        policyNumber: 'FG/2026/001',
        insuredName: 'राम',
        totalSumInsured: '500000',
        stampDuty: 20,
        premiumLines: [],
        tableFields: [
          { control: 'table', value: 'employee_1', label: 'Employees', columns: [{ value: 'name', label: 'Name' }] },
        ],
        tableRows: { employee_1: [{ name: 'Hari' }] },
      },
    }),
  )
  expect(html).toContain('अभिकर्ता / वि. अ.')
  expect(html).toContain('FG/2026/001')
  expect(html).toContain('५,००,०००')
  expect(html).toContain('१ जना कर्मचारी')
})
