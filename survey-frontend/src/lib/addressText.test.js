import test from 'node:test'
import assert from 'node:assert/strict'
import { formatAddressParts, isAddressValue } from './addressText.js'

const lookups = {
  provinces: [{ value: 3, label: 'Bagmati Province', label_np: 'बागमती प्रदेश' }],
  districts: [{ id: 10, name: 'Kathmandu', nepali_name: 'काठमाडौं' }],
  municipalities: [{ id: 100, name: 'Kathmandu', nepali_name: 'काठमाडौं', type: 'Metropolitan City', type_np: 'महानगरपालिका' }],
}
const address = { province_id: 3, district_id: 10, local_level_id: 100, ward_no: '5', tole: 'Thamel', house_no: '12' }

test('address parts read as one line in English and Nepali', () => {
  assert.equal(formatAddressParts(address, lookups, 'en'), 'House No. 12, Thamel, Ward No. 5, Kathmandu Metropolitan City, Kathmandu, Bagmati Province')
  assert.equal(formatAddressParts(address, lookups, 'ne'), 'घर नं. 12, Thamel, वडा नं. 5, काठमाडौं महानगरपालिका, काठमाडौं, बागमती प्रदेश')
})

test('ids without a lookup are left out, text parts stay', () => {
  assert.equal(formatAddressParts({ tole: 'Thamel', ward_no: '5', district_id: 99 }, lookups, 'en'), 'Thamel, Ward No. 5')
})

test('JSON text and objects are both recognised as addresses', () => {
  assert.equal(isAddressValue(address), true)
  assert.equal(isAddressValue(JSON.stringify(address)), true)
  assert.equal(isAddressValue('Kathmandu'), false)
  assert.equal(isAddressValue({ registration_status: 'x' }), false)
})

test('Nepali uses the lookup Nepali names over English names saved on the address', () => {
  const saved = { ...address, province_name: 'Bagmati Province', district_name: 'Kathmandu', local_level_name: 'Kathmandu', tole_np: 'ठमेल' }
  assert.equal(formatAddressParts(saved, lookups, 'ne'), 'घर नं. 12, ठमेल, वडा नं. 5, काठमाडौं महानगरपालिका, काठमाडौं, बागमती प्रदेश')
  assert.equal(formatAddressParts(saved, lookups, 'en'), 'House No. 12, Thamel, Ward No. 5, Kathmandu Metropolitan City, Kathmandu, Bagmati Province')
})

test('Nepali falls back to the saved English name without a lookup', () => {
  assert.equal(formatAddressParts({ district_id: 99, district_name: 'Lalitpur' }, lookups, 'ne'), 'Lalitpur')
})
