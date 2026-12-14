// src/lib/vehicleRegistration.js
//
// Nepal registration plates handled by this field:
//
//  1. Zonal        zone code, lot number, category letter, vehicle number
//  2. Provincial   painted plates: state number or state name (plus optional office code),
//                  lot number, category letter, vehicle number
//  3. Embossed     state name, vehicle category, two-letter age code, vehicle number
//  4. Diplomatic   number, diplomatic code, number
//
// The form for every plate type is described by PLATE_TYPES at the bottom of this file.
// To add or change a plate type or one of its fields, edit that data only.
//
// Items marked VERIFY could not be confirmed against an official DoTM table.

export const NOT_REGISTERED_TEXT = 'To be implemented'

export const registrationStatusOptions = [
  { value: 'registered', label: 'Registered' },
  { value: 'not_registered', label: 'Not registered' },
]

// ---------------------------------------------------------------------------
// States. Older plates carry the state number (State 1 ... State 7); later
// plates carry the state name. Both are selectable and both are printed exactly
// as chosen.
// ---------------------------------------------------------------------------
export const provinces = [
  { number: '1', name: 'Koshi' },
  { number: '2', name: 'Madhesh' },
  { number: '3', name: 'Bagmati' },
  { number: '4', name: 'Gandaki' },
  { number: '5', name: 'Lumbini' },
  { number: '6', name: 'Karnali' },
  { number: '7', name: 'Sudurpashchim' },
]

const slug = (text) =>
  String(text)
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '_')

// numbered form: value state_1 ... state_7
const stateNumberChoices = provinces.map((p) => ({
  value: `state_${p.number}`,
  label: `State ${p.number} (${p.name})`,
  plateText: `State ${p.number}`,
  number: p.number,
}))

// named form: value koshi, madhesh, ...
const stateNameChoices = provinces.map((p) => ({
  value: slug(p.name),
  label: p.name,
  plateText: p.name,
  number: p.number,
}))

const toOption = ({ value, label }) => ({ value, label })

export const stateNumberOptions = stateNumberChoices.map(toOption)
export const stateNameOptions = stateNameChoices.map(toOption)
export const stateAnyOptions = [...stateNumberOptions, ...stateNameOptions]

const stateChoiceByValue = (value) =>
  [...stateNumberChoices, ...stateNameChoices].find((choice) => choice.value === value) || null

// ---------------------------------------------------------------------------
// Old zones (dissolved in 2015; zonal plates are still on the road)
// ---------------------------------------------------------------------------
export const zoneOptions = [
  { value: 'Me', label: 'Me – Mechi' },
  { value: 'Ko', label: 'Ko – Koshi' },
  { value: 'Sa', label: 'Sa – Sagarmatha' },
  { value: 'Ja', label: 'Ja – Janakpur' },
  { value: 'Ba', label: 'Ba – Bagmati' },
  { value: 'Na', label: 'Na – Narayani' },
  { value: 'Ga', label: 'Ga – Gandaki' },
  { value: 'Lu', label: 'Lu – Lumbini' },
  { value: 'Dh', label: 'Dh – Dhawalagiri' },
  { value: 'Ra', label: 'Ra – Rapti' },
  { value: 'Bhe', label: 'Bhe – Bheri' },
  { value: 'Ka', label: 'Ka – Karnali' },
  { value: 'Se', label: 'Se – Seti' },
  { value: 'Ma', label: 'Ma – Mahakali' },
]

// ---------------------------------------------------------------------------
// Category letter on zonal and provincial plates = ownership x vehicle size
// (Vehicle & Transport Management Rules 2054, Schedule 6).
// The dropdown sorts alphabetically by label, so labels start with the ownership
// to keep related codes together.
// ---------------------------------------------------------------------------
const HEAVY = 'Heavy / medium'
const LIGHT = 'Light'
const TWO_THREE = 'Two / three-wheeler'

const ownershipSizeCodes = [
  ['Ka', 'Private', HEAVY],
  ['Cha', 'Private', LIGHT],
  ['Pa', 'Private', TWO_THREE],
  ['Kha', 'Public', HEAVY],
  ['Ja', 'Public', LIGHT],
  ['Pha', 'Public', TWO_THREE],
  ['Ga', 'Government', HEAVY],
  ['Jha', 'Government', LIGHT],
  ['Ba', 'Government', TWO_THREE],
  ['Gha', 'National corporation', HEAVY],
  ['Nya', 'National corporation', LIGHT], // VERIFY romanisation
  ['Ya', 'Tourist', 'All sizes'],
]

export const ownershipCategoryOptions = ownershipSizeCodes.map(([code, ownership, size]) => ({
  value: code,
  label: `${ownership} – ${size} (${code})`,
}))

// ---------------------------------------------------------------------------
// Embossed plates: vehicle category A to K
// ---------------------------------------------------------------------------
export const embossedCategoryOptions = [
  ['A', 'Motorcycle, scooter, moped'],
  ['B', 'Car, jeep, cargo / delivery van'],
  ['C', 'Tempo, auto rickshaw'],
  ['C1', 'E-rickshaw'],
  ['D', 'Power tiller'],
  ['E', 'Tractor'],
  ['F', 'Minibus, mini truck'],
  ['G', 'Truck, bus, lorry'],
  ['H', 'Road roller, dozer'],
  ['H1', 'Dozer'],
  ['H2', 'Road roller'],
  ['I', 'Crane, fire brigade, loader'],
  ['I1', 'Crane'],
  ['I2', 'Fire brigade'],
  ['I3', 'Loader'],
  ['J1', 'Excavator'],
  ['J2', 'Backhoe loader'],
  ['J3', 'Grader'],
  ['J4', 'Forklift'],
  ['J5', 'Other heavy equipment'],
  ['K', ''], // VERIFY: sources list K but disagree on what it covers
].map(([code, text]) => ({ value: code, label: text ? `${code} – ${text}` : code }))

export const diplomaticCodeOptions = [
  { value: 'CD', label: 'CD – Corps Diplomatique' },
  { value: 'HCC', label: 'HCC – Honorary consular' }, // VERIFY
]

// ---------------------------------------------------------------------------
// Plate type schema. Each field:
//   key        property stored on the value object
//   label      shown above the control
//   kind       'select' | 'text'
//   options    (select) list of { value, label }
//   lookup     (select, optional) lookup type code. Options are loaded from Settings > Lookups
//              (filtered by the policy's product) and `options` is only the offline fallback.
//   input      (text) 'digits' | 'letters'   (letters are upper-cased)
//   maxLength  (text)
//   required   defaults to true; set false for optional parts
// format(value) builds the printable plate string.
// ---------------------------------------------------------------------------
const join = (...parts) => parts.filter((part) => part !== '' && part != null).join(' ')

export const PLATE_TYPES = [
  {
    value: 'zonal',
    label: 'Zonal (old plates)',
    fields: [
      {
        key: 'zone',
        label: 'Zone',
        kind: 'select',
        options: zoneOptions,
        placeholder: 'Select zone',
      },
      { key: 'lot_no', label: 'Lot No.', kind: 'text', input: 'digits', maxLength: 3 },
      {
        key: 'category',
        label: 'Category',
        kind: 'select',
        lookup: 'vehicle_registration_category',
        options: ownershipCategoryOptions,
        placeholder: 'Select category',
      },
      { key: 'number', label: 'Vehicle No.', kind: 'text', input: 'digits', maxLength: 4 },
    ],
    format: (v) => join(v.zone, v.lot_no, v.category, v.number),
  },
  {
    value: 'provincial',
    label: 'Provincial (painted)',
    fields: [
      {
        key: 'province',
        label: 'State',
        kind: 'select',
        options: stateAnyOptions,
        placeholder: 'Select state',
      },
      {
        key: 'office_code',
        label: 'Transport office code',
        kind: 'text',
        input: 'digits',
        maxLength: 3,
        required: false,
      },
      { key: 'lot_no', label: 'Lot No.', kind: 'text', input: 'digits', maxLength: 3 },
      {
        key: 'category',
        label: 'Category',
        kind: 'select',
        lookup: 'vehicle_registration_category',
        options: ownershipCategoryOptions,
        placeholder: 'Select category',
      },
      { key: 'number', label: 'Vehicle No.', kind: 'text', input: 'digits', maxLength: 4 },
    ],
    format: (v) => {
      const state = stateChoiceByValue(v.province)
      const head = state ? `${state.plateText}${v.office_code ? `-${v.office_code}` : ''}` : ''
      return join(head, v.lot_no, v.category, v.number)
    },
  },
  {
    value: 'embossed',
    label: 'Embossed (new plates)',
    fields: [
      {
        key: 'province',
        label: 'State',
        kind: 'select',
        options: stateNameOptions,
        placeholder: 'Select state',
      },
      {
        key: 'category',
        label: 'Vehicle category',
        kind: 'select',
        lookup: 'vehicle_embossed_category',
        options: embossedCategoryOptions,
        placeholder: 'Select category',
      },
      {
        key: 'series',
        label: 'Age code (2 letters)',
        kind: 'text',
        input: 'letters',
        maxLength: 2,
      },
      { key: 'number', label: 'Vehicle No.', kind: 'text', input: 'digits', maxLength: 4 },
    ],
    format: (v) => join(stateChoiceByValue(v.province)?.plateText, v.category, v.series, v.number),
  },
  {
    value: 'diplomatic',
    label: 'Diplomatic',
    fields: [
      {
        key: 'series_no',
        label: 'Number before code',
        kind: 'text',
        input: 'digits',
        maxLength: 3,
      },
      {
        key: 'diplomatic_code',
        label: 'Code',
        kind: 'select',
        options: diplomaticCodeOptions,
        placeholder: 'Select code',
      },
      { key: 'number', label: 'Number after code', kind: 'text', input: 'digits', maxLength: 4 },
    ],
    format: (v) => join(v.series_no, v.diplomatic_code, v.number),
  },
]

export const plateTypeOptions = PLATE_TYPES.map(({ value, label }) => ({ value, label }))

export const getPlateType = (value) => PLATE_TYPES.find((type) => type.value === value) || null

// ---------------------------------------------------------------------------
// Value helpers
// ---------------------------------------------------------------------------
const ALL_FIELD_KEYS = [...new Set(PLATE_TYPES.flatMap((type) => type.fields.map((f) => f.key)))]

export const emptyVehicleRegistration = () => ({
  registration_status: '', // 'registered' | 'not_registered'
  plate_type: '', // 'zonal' | 'provincial' | 'embossed' | 'diplomatic'
  ...Object.fromEntries(ALL_FIELD_KEYS.map((key) => [key, ''])),
  display: '', // printable string, always kept in sync
})

export function buildVehicleDisplay(v) {
  if (v.registration_status === 'not_registered') return NOT_REGISTERED_TEXT
  if (v.registration_status !== 'registered') return ''
  return getPlateType(v.plate_type)?.format(v) || ''
}

// Accepts an object, a legacy plain string, or null.
export function normalizeVehicleRegistration(raw) {
  const base = emptyVehicleRegistration()
  if (!raw) return base
  if (typeof raw === 'string') return { ...base, display: raw }
  const next = { ...base, ...raw }

  // values saved by earlier versions of this field
  if (next.plate_type === 'zone') next.plate_type = 'zonal'
  if (raw.region_code && !raw.zone && next.plate_type === 'zonal') next.zone = raw.region_code
  if (/^[1-7]$/.test(String(next.province))) {
    const legacy = provinces.find((p) => p.number === String(next.province))
    next.province = next.plate_type === 'embossed' ? slug(legacy.name) : `state_${legacy.number}`
  }
  return next
}

// Always returns a value with a fresh `display` string.
export function withVehicleDisplay(v) {
  const next = { ...emptyVehicleRegistration(), ...v }
  next.display = buildVehicleDisplay(next)
  return next
}

// Cleans what the user types into a text field according to the schema.
export function sanitizeVehicleInput(field, raw) {
  let text = String(raw ?? '')
  if (field.input === 'digits') text = text.replace(/\D/g, '')
  else if (field.input === 'letters') text = text.replace(/[^a-zA-Z]/g, '').toUpperCase()
  return field.maxLength ? text.slice(0, field.maxLength) : text
}

// Human-readable list of what is still missing. Empty array = complete.
export function getVehicleRegistrationIssues(raw) {
  const v = normalizeVehicleRegistration(raw)
  if (v.registration_status === 'not_registered') return []
  if (v.registration_status !== 'registered') return ['Select registered or not registered']
  const type = getPlateType(v.plate_type)
  if (!type) return ['Select the type of number plate']
  return type.fields
    .filter((field) => field.required !== false && !v[field.key])
    .map((field) => `${field.label} is required`)
}

export const isVehicleRegistrationComplete = (raw) => getVehicleRegistrationIssues(raw).length === 0
