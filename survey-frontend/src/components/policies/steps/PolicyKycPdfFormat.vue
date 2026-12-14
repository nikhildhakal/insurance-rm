<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Download } from 'lucide-vue-next'
import NepaliDate from 'nepali-date-converter'
import { formatDateOrEmpty } from '@/lib/dateFormats'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import { bsToAd } from '@/lib/bsToAd'
import AppButton from '@/components/ui/AppButton.vue'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { sanitizeFilenamePart } from '@/lib/policyUtils'
import { useSiteSettingsStore } from '@/stores/siteSettings'

const props = defineProps({
  clientId: { type: [String, Number], default: null },
  clientName: { type: String, default: '' },
})

const { generatePDF } = usePdfGenerator()
const siteSettings = useSiteSettingsStore()
const pdfContainer = ref(null)
const downloadingPdf = ref(false)
const client = ref(null)
const personalPhotoUrl = ref('')
const photoWarning = ref('')
const kyc = computed(() => client.value?.kyc_detail || {})
const family = computed(() => client.value?.family_detail || {})
const loading = ref(false)
const error = ref('')
const lookupWarning = ref('')
const locationWarning = ref('')
const companySettingsWarning = ref('')
const companySettings = ref({})
const lookupLabels = ref({})
const locationNames = ref({ districts: {}, municipalities: {} })
const policyMapEl = ref(null)
let locationNamesLoaded = false
let policyMap
let requestId = 0
const backendOrigin = api.defaults.baseURL?.replace(/\/api\/?$/, '') || ''

function photoUrl(path) {
  if (!path) return ''
  const value = String(path)
  if (value.startsWith('http')) return value
  const cleanPath = value.replace(/^\/?storage\//, '').replace(/^\//, '')
  const cache = kyc.value.updated_at ? `?v=${encodeURIComponent(kyc.value.updated_at)}` : ''
  return `${backendOrigin}/storage/${cleanPath}${cache}`
}

const labelOptions = ['gender', 'occupation', 'party_inspection_category']
const provinceNames = {
  1: 'Koshi',
  2: 'Madhesh',
  3: 'Bagmati',
  4: 'Gandaki',
  5: 'Lumbini',
  6: 'Karnali',
  7: 'Sudurpashchim',
}

function display(value) {
  if (value === null || value === undefined || value === '') return ''
  if (typeof value === 'object') return value.value_en || value.name || value.label || ''
  return String(value)
}

function provinceText(id, province) {
  return provinceNames[Number(id)] || display(province?.value_en || province?.name || id)
}

function districtText(id, district) {
  return display(district?.name || locationNames.value.districts[String(id)] || id)
}

function localLevelText(id, localLevel) {
  return display(localLevel?.name || locationNames.value.municipalities[String(id)] || id)
}

function lookupValue(type, key) {
  const value = kyc.value[key]
  if (!value) return ''
  const option = lookupLabels.value[type]?.find((row) => String(row.id) === String(value))
  return option?.value_en || display(value)
}

const riskCategoryLabel = computed(() =>
  String(lookupValue('party_inspection_category', 'party_inspection_category_id')).toLowerCase(),
)

function addressText(address) {
  return [
    display(address?.house_no),
    display(address?.tole),
    address?.ward_no ? `Ward ${address.ward_no}` : '',
    localLevelText(address?.local_level_id, address?.local_level),
    districtText(address?.district_id, address?.district),
    provinceText(address?.province_id, address?.province),
  ]
    .filter(Boolean)
    .join(', ')
}

const permanentAddress = computed(
  () =>
    client.value?.permanent_address_en ||
    client.value?.permanentAddressEn ||
    addressText(kyc.value),
)
const familyRows = computed(() => [
  { number: '1.', relation: 'Father', relationNp: 'बुबा', name: family.value.fathers_name },
  { number: '2.', relation: 'Mother (Optional)', relationNp: 'आमा', name: family.value.mothers_name },
  { number: '3.', relation: 'Grandfather', relationNp: 'बाजे', name: family.value.grandfathers_name },
  { number: '5.', relation: 'Grandmother (Optional)', relationNp: 'हजुरआमा', name: family.value.grandmothers_name },
  { number: '6.', relation: 'Spouse', relationNp: 'पति/पत्नी', name: family.value.spouse_name },
])
const customerIdCharacters = computed(() => {
  const code = String(client.value?.id || props.clientId || '').slice(0, 11)
  return Array.from({ length: 11 }, (_, index) => code[index] || '')
})
const nameCharacters = computed(() =>
  Array.from(String(kyc.value.name_en || props.clientName || client.value?.c_name || '').slice(0, 24)),
)
const dateGroups = [
  { label: 'DD', length: 2, offset: 0 },
  { label: 'MM', length: 2, offset: 2 },
  { label: 'Year', length: 4, offset: 4 },
]

function dateCharacters(value) {
  const parts = String(value || '').match(/\d+/g) || []
  if (parts.length < 3) return Array(8).fill('')

  const [day, month, year] = parts[0].length === 4
    ? [parts[2], parts[1], parts[0]]
    : [parts[0], parts[1], parts[2]]
  return Array.from(`${day.padStart(2, '0')}${month.padStart(2, '0')}${year.padStart(4, '0')}`.slice(0, 8))
}

function adToBs(value) {
  const date = String(value || '').slice(0, 10)
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) return ''
  try {
    return new NepaliDate(new Date(`${date}T00:00:00`)).format('YYYY-MM-DD')
  } catch {
    return ''
  }
}

const dobAd = computed(() => kyc.value.dob_ad || bsToAd(kyc.value.dob_bs) || '')
const dobBs = computed(() => kyc.value.dob_bs || adToBs(kyc.value.dob_ad))
const dobAdCharacters = computed(() => dateCharacters(dobAd.value))
const dobBsCharacters = computed(() => dateCharacters(dobBs.value))
const registrationDateCharacters = computed(() => dateCharacters(kyc.value.created_at))
const updatedDateCharacters = computed(() => dateCharacters(kyc.value.updated_at))

async function downloadPdf() {
  if (!pdfContainer.value || downloadingPdf.value) return

  downloadingPdf.value = true
  try {
    const name = sanitizeFilenamePart(props.clientName || client.value?.c_name, 'Customer')
    const date = new Date().toISOString().slice(0, 10)
    const pdfUrl = await generatePDF(pdfContainer.value, `${name}_KYC_${date}.pdf`, {
      openInNewTab: true,
      deferOpenInNewTab: true,
    })
    toast.success('KYC PDF generated successfully.')
    await nextTick()
    if (pdfUrl) window.open(pdfUrl, '_blank', 'noopener,noreferrer')
  } catch (pdfError) {
    console.error('Failed to generate KYC PDF:', pdfError)
    toast.error(`Failed to generate KYC PDF: ${pdfError.message || 'unknown error'}`)
  } finally {
    downloadingPdf.value = false
  }
}

async function loadKyc() {
  const id = props.clientId
  const currentRequestId = ++requestId
  if (policyMap) {
    policyMap.remove()
    policyMap = undefined
  }
  client.value = null
  personalPhotoUrl.value = ''
  photoWarning.value = ''
  error.value = ''
  loading.value = false

  if (!id) return

  loading.value = true
  try {
    const { data } = await api.get(`/api/clients/${id}/kyc`)
    if (currentRequestId === requestId) client.value = data
    const { data: documents } = await api.get(`/api/clients/${id}/documents`)
    if (currentRequestId === requestId && documents.personal_photo_path) {
      personalPhotoUrl.value = photoUrl(documents.personal_photo_path)
    }
  } catch (requestError) {
    if (currentRequestId === requestId && !client.value) {
      error.value = requestError.response?.data?.message || 'Unable to load customer KYC details.'
    } else if (currentRequestId === requestId) {
      photoWarning.value = 'Unable to load the customer photo.'
    }
  } finally {
    if (currentRequestId === requestId) loading.value = false
  }
}

async function loadLookupLabels() {
  const results = await Promise.allSettled(
    labelOptions.map(async (type) => {
      const { data } = await api.get(`/api/lookups/${type}`)
      return [type, data]
    }),
  )

  lookupLabels.value = Object.fromEntries(
    results.filter((result) => result.status === 'fulfilled').map((result) => result.value),
  )
  const failedTypes = results
    .map((result, index) => (result.status === 'rejected' ? labelOptions[index] : ''))
    .filter(Boolean)
  lookupWarning.value = failedTypes.length
    ? `Unable to load ${failedTypes.join(', ')} lookup labels; saved values will be shown.`
    : ''
}

async function loadLocationNames() {
  const [districts, municipalities] = await Promise.allSettled([
    api.get('/api/districts'),
    api.get('/api/municipalities'),
  ])
  const names = { districts: {}, municipalities: {} }
  if (districts.status === 'fulfilled') {
    for (const item of districts.value.data || []) names.districts[String(item.id)] = item.name
  }
  if (municipalities.status === 'fulfilled') {
    for (const item of municipalities.value.data || []) names.municipalities[String(item.id)] = item.name
  }
  locationNames.value = names

  const failed = [
    districts.status === 'rejected' && 'district',
    municipalities.status === 'rejected' && 'municipality',
  ].filter(Boolean)
  locationWarning.value = failed.length
    ? `Unable to load ${failed.join(' and ')} names; saved IDs will be shown.`
    : ''
}

async function loadLeaflet() {
  if (window.L) return window.L
  await new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
    script.onload = resolve
    script.onerror = reject
    document.head.appendChild(script)
    const link = document.createElement('link')
    link.rel = 'stylesheet'
    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'
    document.head.appendChild(link)
  })
  return window.L
}

async function findPolicyLocation() {
  if (kyc.value.latitude && kyc.value.longitude) return [Number(kyc.value.latitude), Number(kyc.value.longitude)]
  const queries = [
    [localLevelText(kyc.value.local_level_id, kyc.value.local_level), districtText(kyc.value.district_id, kyc.value.district), provinceText(kyc.value.province_id, kyc.value.province), 'Nepal'],
    [districtText(kyc.value.district_id, kyc.value.district), provinceText(kyc.value.province_id, kyc.value.province), 'Nepal'],
    ['Bharatpur', 'Chitwan', 'Bagmati', 'Nepal'],
    [provinceText(kyc.value.province_id, kyc.value.province), 'Nepal'],
  ].map(parts => parts.filter(Boolean).join(', '))
  for (const query of queries) {
    try {
      const response = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=np&q=${encodeURIComponent(query)}`, { headers: { 'Accept-Language': 'en' } })
      const result = (await response.json())[0]
      if (result) return [Number(result.lat), Number(result.lon)]
    } catch { /* try the next broader location */ }
  }
  return [27.6833, 84.4333]
}

async function initPolicyMap() {
  if (!policyMapEl.value || !client.value || policyMap) return
  try {
    const L = await loadLeaflet()
    const [lat, lon] = await findPolicyLocation()
    policyMap = L.map(policyMapEl.value, { zoomControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false }).setView([lat, lon], kyc.value.latitude ? 16 : 13)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(policyMap)
    L.marker([lat, lon]).addTo(policyMap)
  } catch { /* leave the map area available for PDF output */ }
}

async function loadCompanySettings() {
  try {
    const { data } = await api.get('/api/site-settings', { params: { section: 'company' } })
    companySettings.value = Object.fromEntries(
      (data?.data || []).map((setting) => [
        setting.key,
        display(setting.value ?? setting.value_text ?? setting.value_number ?? setting.value_boolean),
      ]),
    )
  } catch (requestError) {
    companySettingsWarning.value =
      requestError.response?.data?.message || 'Unable to load company settings.'
  }
}

const companyName = computed(
  () => companySettings.value.company_name || companySettings.value.company_name_nepali || '',
)
const companyAddressLine = computed(() =>
  [
    companySettings.value.company_address,
    companySettings.value.company_phone && `फोन: ${companySettings.value.company_phone}`,
    companySettings.value.company_fax && `फ्याक्स: ${companySettings.value.company_fax}`,
  ]
    .filter(Boolean)
    .join(' | '),
)
const companyContactLine = computed(() =>
  [
    companySettings.value.company_email && `इमेल: ${companySettings.value.company_email}`,
    companySettings.value.company_website && `वेब साइट: ${companySettings.value.company_website}`,
  ]
    .filter(Boolean)
    .join(' | '),
)

watch(() => props.clientId, loadKyc, { immediate: true })
watch([client, loading], async () => {
  if (!client.value || loading.value || !locationNamesLoaded) return
  await nextTick()
  await initPolicyMap()
})
onMounted(loadLookupLabels)
onMounted(loadCompanySettings)
onMounted(async () => {
  await loadLocationNames()
  locationNamesLoaded = true
  await nextTick()
  await initPolicyMap()
})
onBeforeUnmount(() => { if (policyMap) policyMap.remove() })
</script>

<template>
  <div class="kyc-preview-shell">
    <p v-if="lookupWarning" class="mb-2 text-xs text-amber-700" role="status">{{ lookupWarning }}</p>
    <p v-if="locationWarning" class="mb-2 text-xs text-amber-700" role="status">{{ locationWarning }}</p>
    <p v-if="companySettingsWarning" class="mb-2 text-xs text-amber-700" role="status">{{ companySettingsWarning }}</p>
    <p v-if="photoWarning" class="mb-2 text-xs text-amber-700" role="status">{{ photoWarning }}</p>
    <div v-if="loading" class="py-16 text-center text-sm text-gray-500">Loading customer report...</div>
    <div v-else-if="error" class="py-12 text-center text-sm text-red-600">{{ error }}</div>
    <div v-else-if="!clientId" class="py-12 text-center text-sm text-gray-500">
      Select an insured client to view the individual KYC form.
    </div>
    <template v-else>
    <div class="mb-3 flex justify-end">
      <AppButton type="button" variant="primary" size="sm" :loading="downloadingPdf" @click="downloadPdf">
        <span>{{ downloadingPdf ? 'Downloading...' : 'Download PDF' }}</span>
        <Download class="h-4 w-4" />
      </AppButton>
    </div>
    <div ref="pdfContainer">
    <article class="kyc-paper report-page">
      <header class="kyc-header">
        <div class="kyc-brand">
          <img :src="siteSettings.siteLogo" :alt="siteSettings.companyName" />
        </div>
        <div class="company-heading">
          <strong v-if="companyName">{{ companyName }}</strong>
          <small v-if="companyAddressLine">{{ companyAddressLine }}</small>
          <small v-if="companyContactLine">{{ companyContactLine }}</small>
          <div class="kyc-heading">
            <h1>ग्राहक परिचय फाराम (व्यक्तिगत)</h1>
            <h2>Customer Information Form (Individual)</h2>
          </div>
        </div>
        <div class="kyc-photo">
          <img v-if="personalPhotoUrl" :src="personalPhotoUrl" alt="Customer photo" />
          <template v-else>Photo<span class="label-np">फोटो</span></template>
        </div>
      </header>

      <div class="kyc-fields">
        <div class="kyc-row date-row">
          <strong>Date <span class="label-np">मिति</span>:</strong>
          <span class="date-boxes">
            <span v-for="group in dateGroups" :key="group.label" class="date-group">
              <span class="date-group-boxes"><i v-for="index in group.length" :key="index">{{ registrationDateCharacters[group.offset + index - 1] }}</i></span>
              <small>{{ group.label }}</small>
            </span>
          </span>
        </div>

        <div class="kyc-row name-row">
          <strong><span class="section-number">1.</span><span>Full Name:</span></strong>
          <div class="name-character-boxes">
            <i v-for="n in 24" :key="n">{{ nameCharacters[n - 1] || '' }}</i>
          </div>
        </div>
        <div class="kyc-subline">
          <span>First Name</span>
          <span>Middle Name</span>
          <span>Last Name</span>
        </div>
        <div class="kyc-row name-nepali-row">
          <strong>पूरा नाम:</strong>
          <div class="filled-value">{{ kyc.name_np }}</div>
        </div>

        <div class="kyc-row marital-status-row">
          <strong><span class="section-number">2.</span><span>Marital Status:<span class="label-np">वैवाहिक अवस्था</span></span></strong>
          <span class="choice"><i :class="{ checked: kyc.marital_status === 'Married' }"></i><span>Married<small class="label-np">विवाहित</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.marital_status === 'Unmarried' }"></i><span>Unmarried<small class="label-np">अविवाहित</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.marital_status === 'Other' }"></i><span class="other-option"><span>Others, Please Specify:<span class="other-answer-line"><span>{{ kyc.marital_status === 'Other' ? kyc.marital_status_other : '' }}</span></span></span><small class="label-np">अन्य, कृपया खुलाउनुहोस्</small></span></span>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">3.</span><span>Gender:<span class="label-np">लिङ्ग</span></span></strong>
          <span class="choice"><i :class="{ checked: /male/i.test(lookupValue('gender', 'gender_id')) && !/female/i.test(lookupValue('gender', 'gender_id')) }"></i><span>Male<small class="label-np">पुरुष</small></span></span>
          <span class="choice"><i :class="{ checked: /female/i.test(lookupValue('gender', 'gender_id')) }"></i><span>Female<small class="label-np">महिला</small></span></span>
          <span class="choice"><i></i><span>Others<small class="label-np">अन्य</small></span></span>
          <span class="pan-no-field"><span>PAN No.<small class="label-np">पान नं.</small></span><b>{{ kyc.pan_vat_no }}</b></span>
        </div>

        <div class="kyc-row address-row">
          <strong class="permanent-address-row-label"><span class="section-number">4.</span><span><span class="permanent-address-label">Permanent Address:</span><span class="label-np">स्थायी ठेगाना</span></span></strong>
          <div class="address-fields">
            <div class="address-field province-field"><span>Province:<small class="label-np">प्रदेश</small></span><b>{{ provinceText(kyc.province_id, kyc.province) }}</b></div>
            <div class="address-field district-field"><span>District:<small class="label-np">जिल्ला</small></span><b>{{ districtText(kyc.district_id, kyc.district) }}</b></div>
            <div class="address-field local-level-field"><span>Metro P./Sub Metro P./Municipality:<small class="label-np">म.न.पा./उप म.न.पा./गा.पा.</small></span><b>{{ localLevelText(kyc.local_level_id, kyc.local_level) }}</b></div>
            <div class="address-field ward-field"><span>Ward No.:<small class="label-np">वडा नं.</small></span><b>{{ kyc.ward_no }}</b></div>
            <div class="address-field tole-field"><span>Street Tole / Village:<small class="label-np">गल्ली/टोल</small></span><b>{{ kyc.tole }}</b></div>
          </div>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">5.</span><span>Present Address:<span class="label-np">हालको ठेगाना</span></span></strong>
          <div class="filled-value">{{ client.c_address || permanentAddress }}</div>
        </div>
        <div class="kyc-row mailing-address-row">
          <strong><span class="section-number">6.</span><span><span class="mailing-address-label">Correspondence/Mailing Address:</span><span class="label-np">पत्राचार गर्ने ठेगाना</span></span></strong>
          <div class="filled-value">{{ client.c_address || permanentAddress }}</div>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">7.</span><span>Contact Details:<span class="label-np">सञ्चार माध्यम विवरण</span></span></strong>
          <div class="contact-fields">
            <div class="contact-entry"><span>Mobile/Ph. No.:<small class="label-np">मोबाइल/फोन नं.</small></span><b>{{ kyc.mobile_number || kyc.phone_no || client.c_phone }}</b></div>
            <div class="contact-entry"><span>Email:<small class="label-np">इमेल</small></span><b>{{ kyc.email_id || client.email }}</b></div>
          </div>
        </div>

        <div class="kyc-row">
          <strong><span class="section-number">8.</span><span>Date of Birth:<span class="label-np">जन्म मिति</span></span></strong>
          <span class="birth-date-value">
            <span>A.D.<small class="label-np">इ.सं.</small></span>
            <span class="date-boxes">
              <span v-for="group in dateGroups" :key="group.label" class="date-group">
                <span class="date-group-boxes">
                  <i v-for="index in group.length" :key="index">{{ dobAdCharacters[group.offset + index - 1] }}</i>
                </span>
                <small>{{ group.label }}</small>
              </span>
            </span>
          </span>
          <span class="birth-date-value">
            <span>B.S.<small class="label-np">वि.सं.</small></span>
            <span class="date-boxes">
              <span v-for="group in dateGroups" :key="group.label" class="date-group">
                <span class="date-group-boxes">
                  <i v-for="index in group.length" :key="index">{{ dobBsCharacters[group.offset + index - 1] }}</i>
                </span>
                <small>{{ group.label }}</small>
              </span>
            </span>
          </span>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">9.</span><span>Citizenship No.:<span class="label-np">नागरिकता नं.</span></span></strong>
          <div class="identity-fields">
            <div class="identity-entry"><b>{{ kyc.citizenship_no }}</b></div>
            <div class="identity-entry"><span>Issue District:<small class="label-np">जारी जिल्ला</small></span><b>{{ districtText(kyc.id_issue_district_id, kyc.id_issue_district) }}</b></div>
            <div class="identity-entry"><span>Issued Date:<small class="label-np">जारी मिति</small></span><b>{{ formatDateOrEmpty(kyc.id_issue_date_bs, "bs") }}</b></div>
          </div>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">10.</span><span>Passport No.:<span class="label-np">राहदानी नं.</span></span></strong>
          <div class="identity-fields">
            <div class="identity-entry"><b>{{ kyc.passport_no }}</b></div>
            <div class="identity-entry"><span>Issue District:<small class="label-np">जारी जिल्ला</small></span><b>{{ districtText(kyc.passport_issue_district_id, kyc.passport_issue_district) }}</b></div>
            <div class="identity-entry"><span>Issued Date:<small class="label-np">जारी मिति</small></span><b>{{ formatDateOrEmpty(kyc.passport_issue_date_bs, "bs") }}</b></div>
          </div>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">11.</span><span>NID No.:<span class="label-np">राष्ट्रिय परिचयपत्र नं.</span></span></strong>
          <div class="identity-fields">
            <div class="identity-entry"><b>{{ kyc.national_id_no }}</b></div>
            <div class="identity-entry"><span>Issue District:<small class="label-np">जारी जिल्ला</small></span><b>{{ districtText(kyc.nid_issue_district_id, kyc.nid_issue_district) }}</b></div>
            <div class="identity-entry"><span>Issued Date:<small class="label-np">जारी मिति</small></span><b>{{ formatDateOrEmpty(kyc.nid_issue_date_bs, "bs") }}</b></div>
          </div>
        </div>

        <div class="kyc-row occupation-row">
          <strong><span class="section-number">12.</span><span>Occupation:<span class="label-np">पेशा</span></span></strong>
          <div class="occupation-options">
            <span class="choice"><i></i><span>Salaried-Govt./Private/Others<small class="label-np">तलब-सरकारी/प्राइभेट/अन्य</small></span></span>
            <span class="choice"><i></i><span>Retired-Govt./Private/Others<small class="label-np">निवृत्त-सरकारी/प्राइभेट/अन्य</small></span></span>
            <span class="choice"><i></i><span>Student<small class="label-np">विद्यार्थी</small></span></span>
            <span class="choice"><i></i><span>Housewife<small class="label-np">गृहिणी</small></span></span>
            <span class="choice"><i></i><span>Business<small class="label-np">व्यवसाय</small></span></span>
            <div class="occupation-other"><span class="choice"><i></i></span><span>Others, Please Specify:<small class="label-np">अन्य, कृपया खुलाउनुहोस्</small></span><b>{{ lookupValue('occupation', 'occupation_id') }}</b></div>
          </div>
        </div>
        <div class="kyc-row">
          <strong><span class="section-number">13.</span><span>Religion:<span class="label-np">धर्म</span></span></strong>
          <span class="choice"><i :class="{ checked: kyc.religion === 'Hindu' }"></i><span>Hindu<small class="label-np">हिन्दु</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.religion === 'Buddhist' }"></i><span>Buddhist<small class="label-np">बौद्ध</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.religion === 'Christian' }"></i><span>Christian<small class="label-np">इसाई</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.religion === 'Other' }"></i><span class="other-option"><span>Others, Please Specify:<span class="other-answer-line"><span>{{ kyc.religion === 'Other' ? kyc.religion_other : '' }}</span></span></span><small class="label-np">अन्य, कृपया खुलाउनुहोस्</small></span></span>
        </div>
        <div class="family-heading"><strong><span class="section-number">14.</span><span>Family Details: <span class="label-np">पारिवारिक विवरण</span></span></strong></div>
        <table class="family-table">
          <thead>
            <tr><th>S.No.<small class="label-np">क्र.सं.</small></th><th>Relation<small class="label-np">नाता</small></th><th>Full Name<small class="label-np">पूरा नाम</small></th></tr>
          </thead>
          <tbody>
            <tr v-for="row in familyRows" :key="row.number">
              <td>{{ row.number }}</td><td>{{ row.relation }}<small class="label-np">{{ row.relationNp }}</small></td><td>{{ row.name }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </article>
    <article class="kyc-paper kyc-continuation report-page">
      <div class="continuation-fields">
        <section class="continuation-question">
          <strong><span class="section-number">13.</span><span>Are you or any of your family members politically exposed person?
            <small class="label-np">तपाईं वा तपाईंको परिवारका कुनै सदस्य राजनीतिक रूपमा आबद्ध व्यक्ति हुनुहुन्छ?</small>
          </span>
          </strong>
          <span class="choice"><i :class="{ checked: kyc.is_politically_exposed_person === false || kyc.is_politically_exposed_person === 0 }"></i><span>No<small class="label-np">नरहेको</small></span></span>
          <span class="choice"><i :class="{ checked: kyc.is_politically_exposed_person }"></i><span>Yes<small class="label-np">रहेको</small></span></span>
        </section>

        <section class="continuation-question">
          <strong><span class="section-number">14.</span><span>Do you have beneficial owner?
            <small class="label-np">के तपाईको हिताधिकारी हुनुहुन्छ?</small>
          </span>
          </strong>
          <span class="choice"><i></i><span>No<small class="label-np">छैन</small></span></span>
          <span class="choice"><i></i><span>Yes, please write name and relationship:<small class="label-np">छ, कृपया नाम र नाता खुलाउनुहोस्</small></span></span>
          <div class="answer-line"></div>
        </section>

        <section class="continuation-question">
          <strong><span class="section-number">15.</span><span>Declaration of Convicted / Non-convicted for any crime in past
            <small class="label-np">विगतमा कुनै अपराधमा दोषी ठहर भएको/नभएको घोषणा</small>
          </span>
          </strong>
          <span class="choice"><i></i><span>No<small class="label-np">नरहेको</small></span></span>
          <span class="choice"><i></i><span>Yes, Please Specify<small class="label-np">रहेको, कृपया खुलाउनुहोस्</small></span></span>
          <div class="answer-line"></div>
        </section>

        <section class="permit-section">
          <div class="continuation-question">
            <strong><span class="section-number">16.</span><span>Do you hold residential permit of foreign country?
              <small class="label-np">के तपाईंसँग विदेशमा बसोबास गर्ने अनुमति छ ?</small>
            </span>
            </strong>
            <span class="choice"><i></i><span>No<small class="label-np">छैन</small></span></span>
            <span class="choice"><i></i><span>Yes, Please specify following details.<small class="label-np">छ, कृपया निम्न विवरण खुलाउनुहोस्</small></span></span>
          </div>
          <div class="residential-status">
            <span>Residential Status:<small class="label-np">बसोबास स्थिति</small></span>
            <span class="choice"><i></i><span>Citizen<small class="label-np">नागरिक</small></span></span>
            <span class="choice"><i></i><span>Permanent Resident<small class="label-np">स्थायी निवासी</small></span></span>
            <span class="choice"><i></i><span>Resident (Staying for 180 days or more in a year)<small class="label-np">बसोबास गरेको एक वर्षमा १८० दिन वा सोभन्दा बढी</small></span></span>
          </div>
        </section>

        <section class="location-section">
          <div class="location-heading">
            <span class="section-number">17.</span>
            <strong>Location Map of your residence:<small class="label-np">गृहको घर ठेगानाको नक्सा:</small></strong>
            <div class="landmark-field">
              <span>Nearest Landmark<small class="label-np">नजिकको सीमा चिन्ह</small></span>
              <div class="answer-line"></div>
            </div>
          </div>
          <div ref="policyMapEl" class="location-map"><span class="north-arrow">↑ <small>North<br />उत्तर</small></span></div>
        </section>

        <section class="declaration-section">
          <strong class="declaration-heading">Declaration <span class="label-np">घोषणा</span></strong>
          <p>
            I hereby declare that the information provided by me/us in this form and documents provided to the insurance are true and correct.
            If found otherwise, I shall bear the consequences thereof and I will inform immediately if any changes in the information.
          </p>
          <p class="label-np">
            यस फाराममा दिएको सूचना तथा कम्पनीलाई उपलब्ध गराएका कागजातहरू सही र दुरुस्त छन् भनी म प्रमाणित गर्दछु । यदि उपलब्ध गराएका सूचना तथा कागजात
            झुठो ठहरेमा म कानुन बमोजिम सहुँला र कुनै परिवर्तन भएमा तुरुन्त जानकारी गराउनेछु ।
          </p>
          <div class="signatures">
            <div class="signature-column">
              <div class="signature-line">
                <span>........................................</span>
                <strong>Signature of Customer<small class="label-np">ग्राहकको दस्तखत</small></strong>
              </div>
              <div class="kyc-row date-row continuation-date">
                <strong>Date <span class="label-np">मिति</span>:</strong>
                <span class="date-boxes">
                  <span v-for="group in dateGroups" :key="group.label" class="date-group">
                    <span class="date-group-boxes"><i v-for="index in group.length" :key="index">{{ updatedDateCharacters[group.offset + index - 1] }}</i></span>
                    <small>{{ group.label }}</small>
                  </span>
                </span>
              </div>
            </div>
            <div class="thumbprints">
              <strong>Thumb Print of Customer<small class="label-np">ग्राहकको औंठाछाप</small></strong>
              <div><span></span><span></span></div>
              <div class="thumb-labels"><small>Right<small class="label-np">दायाँ</small></small><small>Left<small class="label-np">बायाँ</small></small></div>
            </div>
          </div>
        </section>

        <section class="documents-section">
          <h2>DOCUMENTS REQUIRED</h2>
          <ul>
            <li>Citizenship</li>
            <li>Utility Bill</li>
            <li>Passport</li>
            <li>Map of Locality Issued by Related Officer (if applicable)</li>
            <li>Voter's Identity Card</li>
            <li>Land Ownership Certificate</li>
          </ul>
        </section>

        <section class="official-section">
          <h2>FOR OFFICIAL USE ONLY <span>(कार्यालय प्रयोजनको लागि मात्र)</span></h2>
          <div class="official-row">
            <span>Customer ID <small class="label-np">खातावालाको परिचयपत्र:</small></span>
            <span class="date-boxes"><i v-for="(character, index) in customerIdCharacters" :key="`customer-id-${index}`">{{ character }}</i></span>
          </div>
          <div class="official-row risk-row">
            <span>Risk Category:<small class="label-np">जोखिम वर्ग</small></span>
            <span class="choice"><i :class="{ checked: /low/i.test(riskCategoryLabel) }"></i><span>Low Risk<small class="label-np">न्यून जोखिम</small></span></span>
            <span class="choice"><i :class="{ checked: /medium/i.test(riskCategoryLabel) }"></i><span>Medium Risk<small class="label-np">मध्यम जोखिम</small></span></span>
            <span class="choice"><i :class="{ checked: /high/i.test(riskCategoryLabel) }"></i><span>High Risk<small class="label-np">उच्च जोखिम</small></span></span>
            <span class="choice"><i :class="{ checked: kyc.is_politically_exposed_person || /pep|political/i.test(riskCategoryLabel) }"></i><span>PEPS<small class="label-np">राजनीतिक रूपमा संवेदनशील व्यक्ति</small></span></span>
          </div>
          <div class="remarks-box">Remarks <span class="label-np">कैफियत</span></div>
          <div class="review-row">
            <div>
              <span>KYC Next Review Date:</span>
              <span class="date-boxes">
                <span v-for="group in dateGroups" :key="group.label" class="date-group">
                  <span class="date-group-boxes"><i v-for="index in group.length" :key="index"></i></span>
                  <small>{{ group.label }}</small>
                </span>
              </span>
            </div>
            <span>Approved by:<span class="approved-by-line">....................................................</span><small class="label-np">स्वीकृत गर्ने</small></span>
          </div>
          <div class="verification-row">
            <span>........................................<strong>Checked and Entered by<small class="label-np">जाँच तथा प्रविष्ट गर्ने</small></strong></span>
            <span>........................................<strong>Verified by<small class="label-np">प्रमाणित गर्ने</small></strong></span>
          </div>
        </section>
      </div>
    </article>
    </div>
    </template>
  </div>
</template>

<style scoped>
.kyc-preview-shell {
  min-width: 760px;
  overflow: auto;
  padding: 12px;
  background: #e5e7eb;
}

.kyc-paper {
  box-sizing: border-box;
  width: 210mm;
  min-height: 297mm;
  margin: 0 auto;
  padding: 5mm 11mm 8mm;
  background: #fff;
  color: #111;
  font-family: 'Noto Sans Devanagari', Mangal, Arial, sans-serif;
  font-size: 8pt;
  line-height: 1.15;
}

.kyc-continuation {
  box-sizing: border-box;
  margin: 12px auto 0;
  font-size: 8pt;
}

.continuation-fields {
  box-sizing: border-box;
  display: flex;
  min-height: 275mm;
  flex-direction: column;
  gap: 3mm;
  padding: 3mm;
  border: 2px solid #222;
}

.continuation-question {
  display: flex;
  align-items: flex-start;
  gap: 2mm;
  min-height: 9mm;
}

.continuation-question > strong {
  flex: 1;
  font-weight: 400;
}

.continuation-question > strong:has(> .section-number) {
  min-width: 0;
}

.continuation-question .choice {
  gap: 1mm;
}

.continuation-question .choice i,
.residential-status .choice i,
.risk-row .choice i {
  width: 7mm;
  height: 7mm;
}

.answer-line {
  min-width: 35mm;
  min-height: 8mm;
  border: 1px solid #777;
}

.permit-section .continuation-question > strong > span:not(.section-number) {
  white-space: nowrap;
}

.permit-section .continuation-question .label-np {
  white-space: normal;
}

.residential-status {
  display: grid;
  grid-template-columns: 24mm 22mm 34mm minmax(0, 1fr);
  align-items: start;
  padding-left: 7mm;
}

.residential-status > span:first-child,
.location-heading > strong {
  font-weight: 400;
}

.residential-status .choice {
  align-items: flex-start;
  white-space: normal;
}

.residential-status > span:first-child {
  line-height: 1.1;
}

.residential-status .choice > span {
  min-width: 0;
  white-space: nowrap;
}

.residential-status .choice .label-np {
  white-space: normal;
}

.location-heading {
  display: grid;
  grid-template-columns: 7mm minmax(0, 1fr) minmax(0, 1.3fr);
  align-items: start;
}

.location-heading > .section-number {
  grid-column: 1;
  grid-row: 1;
}

.location-heading > strong {
  grid-column: 2;
  grid-row: 1;
}

.landmark-field {
  display: grid;
  grid-template-columns: 30mm minmax(0, 1fr);
  align-items: end;
  gap: 2mm;
  grid-column: 3;
  grid-row: 1;
}

.landmark-field > span {
  line-height: 1.1;
}

.landmark-field .answer-line {
  min-width: 0;
  min-height: 8mm;
}

.location-map {
  box-sizing: border-box;
  width: calc(100% - 7mm);
  height: 55mm;
  margin: 1.5mm 0 0 7mm;
  border: 1px solid #333;
  position: relative;
  z-index: 0;
  isolation: isolate;
  overflow: hidden;
}

.location-map .north-arrow {
  position: absolute;
  z-index: 500;
  top: 0;
  left: 0;
  display: flex;
  align-items: flex-start;
  gap: 2mm;
  padding: 2mm;
  background: #fff9;
  font-size: 17pt;
  line-height: 1;
}

.location-map small {
  font-size: 8pt;
}

.declaration-section {
  min-height: 25mm;
}

.declaration-heading .label-np {
  display: inline;
  margin-left: 1mm;
}

.declaration-section > p {
  margin: 1mm 0;
  line-height: 1.35;
}

.declaration-section > .label-np {
  font-size: 7.5pt;
  font-weight: 700;
}

.signatures {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 40mm;
  align-items: flex-start;
  gap: 4mm;
  margin-top: 0;
  text-align: center;
}

.signature-column {
  width: 100%;
  min-width: 0;
  justify-self: start;
}

.thumbprints > div:first-of-type {
  display: flex;
  justify-content: center;
  gap: 1mm;
  margin-top: 0;
}

.thumbprints .label-np {
  margin-top: 0;
}

.thumbprints {
  flex: 0 0 40mm;
  margin-top: -1mm;
}

.thumbprints > div:first-of-type span {
  width: 20mm;
  height: 22mm;
  border: 1px solid #777;
}

.thumb-labels {
  display: flex;
  justify-content: space-around;
  line-height: 1;
}

.thumb-labels .label-np {
  font-size: 7pt;
}

.signature-line {
  width: 40mm;
  margin-top: 9mm;
}

.signature-line > span,
.signature-line > strong {
  display: block;
}

.signature-line > span {
  height: 0;
  border-top: 2px dotted #111;
  font-size: 0;
}

.signature-line > strong {
  text-align: center;
}

.continuation-date {
  display: flex;
  width: 100%;
  margin-top: 4mm;
  gap: 0;
  text-align: left;
}

.continuation-date > strong {
  flex: none !important;
  width: auto !important;
  white-space: nowrap;
}

.continuation-date > .date-boxes {
  flex: none;
  margin-left: 1mm;
}

.documents-section {
  border-top: 1px solid #333;
  border-bottom: 1px solid #333;
  padding: 1mm 0;
}

.documents-section h2,
.official-section h2 {
  margin: 0;
  text-align: center;
  font-size: 10pt;
  font-weight: 700;
}

.documents-section ul {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr;
  gap: 1mm 3mm;
  margin: 1mm 0 0;
  padding-left: 3mm;
  list-style: disc;
}

.documents-section li {
  break-inside: avoid;
}

.documents-section li .label-np {
  font-size: 7pt;
}

.official-section h2 {
  margin-bottom: 2mm;
  background: #222;
  color: #fff;
  padding: 2mm;
}

.official-section h2 span {
  font-size: 7.5pt;
}

.official-row,
.review-row,
.verification-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 2mm;
  min-height: 9mm;
}

.official-row .date-boxes i,
.review-row .date-boxes i {
  width: 6mm;
  height: 7mm;
}

.risk-row .choice {
  gap: 1mm;
}

.risk-row > span:first-child {
  white-space: nowrap;
}

.risk-row > span:first-child .label-np {
  display: block;
  white-space: nowrap;
}

.remarks-box {
  height: 18mm;
  margin: 2mm 0;
  border: 1px solid #555;
  padding: 1mm;
}

.review-row > div {
  display: flex;
  align-items: center;
  gap: 2mm;
}

.review-row > div > span:first-child {
  white-space: nowrap;
}

.review-row > div > .date-boxes {
  margin-left: 1mm;
}

.review-row > span:last-child {
  font-weight: 700;
}

.approved-by-line {
  margin-left: 1mm;
}

.verification-row {
  align-items: flex-end;
  min-height: 15mm;
  margin-top: 3mm;
}

.verification-row > span {
  width: 40mm;
  text-align: center;
  font-size: 0;
}

.verification-row > span::before {
  content: '';
  display: block;
  border-top: 2px dotted #111;
  margin-bottom: 1mm;
}

.verification-row strong {
  display: block;
  font-size: 8pt;
}

.kyc-header {
  position: relative;
  display: grid;
  grid-template-columns: 45mm minmax(0, 1fr);
  align-items: start;
  min-height: 33mm;
  padding-right: 25mm;
}

.kyc-brand {
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
}

.kyc-brand img {
  width: 42mm;
  height: 23mm;
  object-fit: contain;
}

.kyc-brand span {
  font-size: 8pt;
  font-weight: 700;
  font-style: italic;
}

.company-heading {
  align-self: start;
  text-align: center;
}

.company-heading > strong {
  display: block;
  font-size: 19pt;
  line-height: 1.1;
}

.company-heading > small {
  display: block;
  font-size: 8pt;
}

.kyc-heading {
  display: grid;
  box-sizing: border-box;
  height: 16mm;
  min-height: 16mm;
  align-content: center;
  justify-items: center;
  width: 85%;
  margin-right: auto;
  margin-left: auto;
  margin-top: 1mm;
  padding: 0 1mm;
  border: 1px solid #222;
  border-radius: 4mm;
  text-align: center;
}

.kyc-heading h1,
.kyc-heading h2 {
  display: block;
  margin: 0 !important;
  font-weight: 700;
  line-height: 1;
  white-space: nowrap;
}

.kyc-heading h1 {
  font-size: 11pt;
}

.kyc-heading h2 {
  font-size: 11pt;
  margin-top: 0.5mm !important;
}

.kyc-photo {
  position: absolute;
  top: 16mm;
  right: 3mm;
  z-index: 1;
  display: flex;
  width: 24mm;
  height: 29mm;
  align-items: center;
  justify-content: center;
  border: 1px solid #222;
  background: #fff;
  font-size: 8pt;
}

.kyc-photo img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: fill;
}

.label-np {
  display: block;
  margin-top: 1mm;
  font-family: 'Noto Sans Devanagari', Mangal, Arial, sans-serif;
  font-size: 7.5pt;
  font-weight: 400;
  line-height: 1.2;
}

.choice .label-np,
.family-table .label-np {
  font-size: 7pt;
}

.kyc-fields {
  box-sizing: border-box;
  display: flex;
  min-height: 240mm;
  flex-direction: column;
  justify-content: space-between;
  padding: 3mm;
  border: 2px solid #222;
}

.kyc-row {
  display: flex;
  align-items: center;
  min-height: 7mm;
  gap: 4px;
  break-inside: avoid;
}

.marital-status-row {
  gap: 3mm;
}

.kyc-row > strong {
  flex: 0 0 30mm;
  font-weight: 400;
}

strong:has(> .section-number) {
  display: grid;
  grid-template-columns: 7mm minmax(0, 1fr);
  align-content: start;
}

.section-number {
  grid-column: 1;
  grid-row: 1;
}

.name-nepali-row > strong {
  box-sizing: border-box;
  padding-left: 7mm;
}

strong:has(> .section-number) > span:not(.section-number) {
  grid-column: 2;
  grid-row: 1;
  min-width: 0;
}

.mailing-address-row > strong {
  flex-basis: 52mm;
}

.kyc-row > strong.permanent-address-row-label {
  flex-basis: 35mm;
}

.permanent-address-label {
  white-space: nowrap;
}

.mailing-address-label {
  white-space: nowrap;
}

.date-row {
  min-height: 9mm;
}

.date-row > strong .label-np {
  display: inline;
  margin-left: 1mm;
}

.date-boxes {
  display: flex;
  align-items: flex-start;
  gap: 1.5mm;
}

.date-group {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5mm;
}

.date-group-boxes {
  display: flex;
  gap: 0.6mm;
}

.date-boxes i {
  width: 6mm;
  height: 6mm;
  border: 1px solid #888;
  display: flex;
  align-items: center;
  justify-content: center;
  font-style: normal;
  line-height: 1;
}

.date-group > small {
  font-size: 7pt;
  line-height: 1;
  white-space: nowrap;
}

.birth-date-value {
  display: flex;
  min-width: 0;
  flex: 1;
  align-items: flex-start;
  gap: 1mm;
}

.birth-date-value > span:first-child {
  padding-top: 1mm;
}

.birth-date-value .date-boxes {
  gap: 1mm;
}

.name-row .name-character-boxes {
  display: grid;
  min-width: 0;
  flex: 1;
  grid-template-columns: repeat(24, minmax(0, 1fr));
  gap: 0.6mm;
}

.name-character-boxes i {
  display: grid;
  min-width: 0;
  height: 7mm;
  place-items: center;
  border: 1px solid #777;
  font-style: normal;
}

.filled-value,
.field-value {
  min-height: 6mm;
  flex: 1;
  border: 1px solid #999;
  padding: 1mm;
}

.filled-value {
  display: flex;
  align-items: center;
  font-weight: 600;
}

.kyc-subline {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin: -1mm 0 -1mm 30mm;
  font-size: 7pt;
  text-align: center;
  white-space: nowrap;
}

.choice {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  white-space: nowrap;
}

.choice i {
  display: inline-flex;
  width: 6mm;
  height: 6mm;
  align-items: center;
  justify-content: center;
  border: 1px solid #888;
  line-height: 1;
}

.choice i.checked::after {
  content: '✓';
  font-size: 10pt;
}

.other-answer-line {
  position: relative;
  display: inline-block;
  width: 20mm;
  height: 0;
  margin-left: 1mm;
  border-bottom: 0.2mm solid #111;
  vertical-align: baseline;
}

.other-answer-line > span {
  position: absolute;
  bottom: 0;
  left: 0;
  white-space: nowrap;
}

.other-option {
  display: inline-flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.2;
}

.field-value {
  display: flex;
  align-items: center;
  gap: 2mm;
}

.field-value .label-np {
  white-space: nowrap;
}

.field-value b {
  font-weight: 400;
}

.pan-no-field {
  display: flex;
  min-width: 0;
  flex: 1;
  align-items: center;
  gap: 1mm;
}

.pan-no-field > span {
  flex: 0 0 auto;
  white-space: nowrap;
}

.pan-no-field > b {
  display: flex;
  align-items: center;
  box-sizing: border-box;
  min-width: 0;
  min-height: 8mm;
  flex: 1;
  padding: 1mm;
  border: 1px solid #999;
  font-weight: 400;
}

.contact-fields {
  display: grid;
  min-width: 0;
  flex: 1;
  grid-template-columns: 1.2fr 1fr;
  gap: 2mm;
}

.contact-entry,
.identity-entry {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 1mm;
}

.contact-entry > span,
.identity-entry > span {
  flex: 0 0 auto;
}

.identity-entry > span {
  white-space: nowrap;
}

.contact-entry:first-child > span {
  flex-basis: 25mm;
}

.contact-entry > b,
.identity-entry > b,
.address-field > b,
.occupation-other > b {
  display: flex;
  align-items: center;
  box-sizing: border-box;
  min-width: 0;
  min-height: 8mm;
  flex: 1;
  padding: 1mm;
  border: 1px solid #999;
  font-weight: 400;
}

.identity-fields {
  display: grid;
  min-width: 0;
  flex: 1;
  grid-template-columns: 1fr 1.15fr 1fr;
  gap: 2mm;
}

.address-row {
  align-items: flex-start;
  min-height: 18mm;
  gap: 1mm;
}

.address-fields {
  display: grid;
  flex: 1;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 1mm 3mm;
}

.address-field {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 1mm;
}

.province-field,
.district-field {
  grid-column: span 3;
}

.local-level-field {
  grid-column: span 3;
}

.ward-field {
  grid-column: span 1;
}

.tole-field {
  grid-column: span 2;
}

.address-field > span {
  flex: 0 0 auto;
  line-height: 1.1;
}

.address-field .label-np {
  white-space: nowrap;
}

.address-field > b {
  flex: 1;
}

.local-level-field > span {
  flex: 0 1 36mm;
  white-space: nowrap;
}

.ward-field > span {
  flex: 1;
  white-space: nowrap;
}

.tole-field > span {
  white-space: nowrap;
}

.occupation-row {
  display: grid;
  grid-template-columns: 30mm minmax(0, 1fr);
  align-items: start;
  min-height: 14mm;
}

.occupation-row > strong {
  width: 30mm;
}

.occupation-options {
  display: grid;
  grid-template-columns: 1.5fr 1.5fr 0.65fr 0.7fr;
  gap: 1mm;
}

.occupation-options .choice {
  align-items: flex-start;
  white-space: normal;
}

.occupation-options .choice > span {
  min-width: 0;
  white-space: nowrap;
}

.occupation-options .choice .label-np {
  white-space: normal;
}

.occupation-other {
  display: flex;
  min-width: 0;
  grid-column: span 3;
  align-items: center;
  gap: 1mm;
}

.occupation-other > span:not(.choice) {
  flex: 0 0 45mm;
}

.occupation-other > b {
  box-sizing: border-box;
  min-width: 0;
  min-height: 8mm;
  flex: 1;
  border: 1px solid #999;
  font-weight: 400;
}

.family-heading {
  margin: 2mm 0 1mm;
}

.family-heading strong {
  font-weight: 400;
}

.family-table {
  width: calc(100% - 7mm);
  margin-left: 7mm;
  border-collapse: collapse;
  font-size: 8pt;
}

.family-table th,
.family-table td {
  height: 8mm;
  border: 1px solid #777;
  padding: 1mm 2mm;
  text-align: left;
  font-weight: 400;
}

.family-table th:first-child,
.family-table td:first-child {
  width: 12mm;
  text-align: center;
}

.family-table th:nth-child(2),
.family-table td:nth-child(2) {
  width: 45mm;
}

.family-table th .label-np {
  font-weight: 400;
}

@media print {
  .kyc-preview-shell {
    min-width: 0;
    padding: 0;
    background: #fff;
  }

  .kyc-paper {
    margin: 0;
    box-shadow: none;
  }

  .kyc-continuation {
    break-before: page;
    page-break-before: always;
  }
}
</style>
