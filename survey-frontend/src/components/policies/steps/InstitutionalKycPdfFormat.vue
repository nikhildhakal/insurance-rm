<script setup>
import { computed, nextTick, reactive, ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { Download } from 'lucide-vue-next'
import { useRoute } from 'vue-router'
import { toast } from 'vue-sonner'
import AppButton from '@/components/ui/AppButton.vue'
import { usePdfGenerator } from '@/composables/usePdfGenerator'
import { useClientKycStore } from '@/stores/clientKyc'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import api from '@/lib/axios'

const route = useRoute()
const store = useClientKycStore(route.params.clientId)
const siteSettings = useSiteSettingsStore()

const isInstitutionalCustomer = computed(() => {
  const label = store.kyc?.customer_type_label || ''
  return !!store.kyc?.customer_type_id && !/individual/i.test(label)
})

const institutionName = computed(() => isInstitutionalCustomer.value ? (store.kyc?.name_en || store.client?.c_name || '') : '')
const customerTypeLabel = computed(() => isInstitutionalCustomer.value ? (store.kyc?.customer_type_label || '') : '')
const entityTypeLabel = computed(() => isInstitutionalCustomer.value ? (store.company?.code || '') : '')
const businessTypeLabel = computed(() => isInstitutionalCustomer.value ? (store.company?.business_type || '') : '')
const entityChecked = type => !!entityTypeLabel.value && type.toLowerCase().includes(entityTypeLabel.value.toLowerCase())
const businessTypeIsOther = computed(() => businessTypeLabel.value && !['manufacturing', 'service', 'trading'].includes(businessTypeLabel.value.toLowerCase()))
const businessChecked = type => !!businessTypeLabel.value && (type.toLowerCase().startsWith(businessTypeLabel.value.toLowerCase()) || (type.startsWith('Other') && businessTypeIsOther.value))
const registrationNo = computed(() => isInstitutionalCustomer.value ? (store.company?.registration_no || '') : '')
const registrationDate = computed(() => isInstitutionalCustomer.value ? (store.company?.registration_date_bs || '') : '')
const registeredOffice = computed(() => isInstitutionalCustomer.value ? (store.company?.registration_body || '') : '')
const licenseNo = computed(() => isInstitutionalCustomer.value ? (store.company?.license_no || '') : '')
const licenseIssuedBy = computed(() => isInstitutionalCustomer.value ? (store.company?.license_issued_by || '') : '')
const licenseDate = computed(() => isInstitutionalCustomer.value ? (store.company?.license_issue_date_bs || '') : '')
const website = computed(() => isInstitutionalCustomer.value ? (store.company?.website || '') : '')
const panNo = computed(() => isInstitutionalCustomer.value ? (store.company?.pan_vat_no || store.kyc?.pan_vat_no || '') : '')
const panDate = computed(() => isInstitutionalCustomer.value ? (store.company?.pan_vat_registration_date_bs || store.kyc?.pan_vat_registration_date_bs || '') : '')
const telephone = computed(() => isInstitutionalCustomer.value ? (store.kyc?.phone_no || store.kyc?.mobile_number || '') : '')
const districts = ref([])
const municipalities = ref([])
const provinceNames = { 1: 'Koshi', 2: 'Madhesh', 3: 'Bagmati', 4: 'Gandaki', 5: 'Lumbini', 6: 'Karnali', 7: 'Sudurpashchim' }
const locationNames = ref({})
const districtName = computed(() => districts.value.find(item => String(item.id) === String(store.kyc?.district_id))?.name || '')
const localLevelName = computed(() => {
  const item = municipalities.value.find(value => String(value.id) === String(store.kyc?.local_level_id))
  return item ? `${item.name}${item.type ? ` (${item.type})` : ''}` : ''
})
const provinceName = computed(() => provinceNames[store.kyc?.province_id] || '')
const institutionMapEl = ref(null)
let institutionMap
const representativeAddress = (person, context = 'primary') => {
  const address = person?.addresses?.find(item => item.context === context)
  if (!address) return ''
  const name = id => locationNames.value[String(id)] || id || ''
  return [address.tole, address.ward_no ? `Ward ${address.ward_no}` : '', name(address.local_level_id), name(address.district_id), provinceNames[address.province_id] || ''].filter(Boolean).join(', ')
}
const representativeContact = (person) => [person?.mobile_number, person?.email].filter(Boolean).join(' / ')
const authorizedPerson = computed(() => store.signatories[0] || {})
const authorizedAddress = computed(() => (authorizedPerson.value.addresses || []).find(item => item.context === 'primary') || {})
const authorizedLookups = reactive({ gender: [], occupation: [] })
const lookupLabel = (type, id) => authorizedLookups[type].find(item => String(item.id) === String(id))?.value_en || ''
const clientId = computed(() => String(store.client?.id || store.clientId || ''))
const riskCategoryLabel = ref('')
const authorizedNameGroups = computed(() => {
  const parts = String(authorizedPerson.value.name || '').trim().split(/\s+/).filter(Boolean)
  return [parts[0] || '', parts.slice(1, -1).join(' '), parts.length > 1 ? parts.at(-1) : '']
})
const photoUrl = (person) => {
  const path = person?.photo_url || person?.photo_path || person?.photo?.url || person?.photo?.path || person?.photo
  if (!path) return ''
  const backendUrl = import.meta.env.VITE_BACKEND_URL || (import.meta.env.VITE_API_URL || '').replace(/\/api\/?$/, '')
  const value = String(path)
  if (value.startsWith('http')) {
    if (import.meta.env.DEV && value.includes('/storage/')) return value.slice(value.indexOf('/storage/'))
    return value
  }
  const cleanPath = value.replace(/^\/?storage\//, '').replace(/^\//, '')
  const cache = person?.updated_at ? `?v=${encodeURIComponent(person.updated_at)}` : ''
  if (import.meta.env.DEV) return `/storage/${cleanPath}${cache}`
  return `${backendUrl}/storage/${cleanPath}${cache}`
}
const representativeValue = (person, field) => ({
  Name: person?.name,
  "Father's Name": person?.fathers_name,
  'Grand Father': person?.grandfathers_name,
  Designation: person?.role,
  'Citizenship No.': person?.citizenship_no,
  'Permanent Address': representativeAddress(person),
  'Contact Address': representativeAddress(person),
  'Contact No./email': representativeContact(person),
  'Contact No./Email': representativeContact(person),
}[field] || '')

async function loadAddressLookups() {
  try {
    const [{ data: districtData }, { data: municipalityData }] = await Promise.all([
      api.get('/api/districts', { params: { province_id: store.kyc?.province_id } }),
      api.get('/api/municipalities', { params: { district_id: store.kyc?.district_id } }),
    ])
    districts.value = districtData || []
    municipalities.value = municipalityData || []
  } catch { /* keep address labels empty */ }
}
watch(() => [store.kyc?.province_id, store.kyc?.district_id], loadAddressLookups, { immediate: true })
onMounted(async () => {
  try {
    const [{ data: districts }, { data: municipalities }] = await Promise.all([api.get('/api/districts'), api.get('/api/municipalities')])
    locationNames.value = Object.fromEntries([...districts, ...municipalities].map(item => [String(item.id), item.name]))
  } catch { /* keep IDs as fallback */ }
  try {
    const [{ data: genders }, { data: occupations }, { data: riskCategories }] = await Promise.all([api.get('/api/lookups/gender'), api.get('/api/lookups/occupation'), api.get('/api/lookups/party_inspection_category')])
    authorizedLookups.gender = genders || []
    authorizedLookups.occupation = occupations || []
    riskCategoryLabel.value = riskCategories.find(item => String(item.id) === String(store.kyc?.party_inspection_category_id))?.value_en || ''
  } catch { /* keep selections unchecked if lookups are unavailable */ }
  try {
    const { data } = await api.get('/api/admin/lookup-types')
    const type = data.find(v => v.code === 'type_of_entity_code')
    entityTypes.value = (type?.values || []).filter(v => v.is_active !== false).map(v => v.value_en)
  } catch { /* use the public lookup below */ }
  if (!entityTypes.value.length) {
    try {
      const { data } = await api.get('/api/lookups/type_of_entity_code')
      entityTypes.value = (data || []).map(v => v.value_en)
    } catch { /* entity choices remain empty until configured */ }
  }
  await loadAddressLookups()
  await initInstitutionMap()
})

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

async function findInstitutionLocation() {
  if (store.kyc?.latitude && store.kyc?.longitude) return [Number(store.kyc.latitude), Number(store.kyc.longitude)]
  const queries = [
    [localLevelName.value, districtName.value, provinceName.value, 'Nepal'],
    [districtName.value, provinceName.value, 'Nepal'],
    ['Bharatpur', 'Chitwan', 'Bagmati', 'Nepal'],
    [provinceName.value, 'Nepal'],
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

async function initInstitutionMap() {
  if (!institutionMapEl.value) return
  try {
    const L = await loadLeaflet()
    const [lat, lon] = await findInstitutionLocation()
    institutionMap = L.map(institutionMapEl.value, {
      zoomControl: false,
      dragging: false,
      scrollWheelZoom: false,
      doubleClickZoom: false,
      boxZoom: false,
      keyboard: false,
      touchZoom: false,
    }).setView([lat, lon], store.kyc?.latitude ? 16 : 13)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(institutionMap)
    L.marker([lat, lon]).addTo(institutionMap)
  } catch { /* leave the map area available for PDF output */ }
}
onBeforeUnmount(() => { if (institutionMap) institutionMap.remove() })

const entityTypes = ref([])

const businessTypes = [
  'Manufacturing (उत्पादनमूलक)',
  'Service (सेवामूलक)',
  'Trading (व्यापारमूलक)',
  'Other (Specify) (अन्य उल्लेख गर्नुहोस्):',
]

const representativeHeaders = [
  ['Name', 'नाम'],
  ["Father's Name", 'बाबुको नाम'],
  ['Grand Father', 'बाजे'],
  ['Designation', 'पद'],
  ['Citizenship No.', 'नागरिकता नं.'],
  ['Permanent Address', 'स्थायी ठेगाना'],
  ['Contact No./Email', 'सम्पर्क नं. / इमेल'],
]

const boardFields = [
  ['Name', 'नाम'],
  ["Father's Name", 'बाबुको नाम'],
  ['Grand Father', 'बाजे'],
  ['Designation', 'पद'],
  ['Citizenship No.', 'नागरिकता नं.'],
  ['Permanent Address', 'स्थायी ठेगाना'],
  ['Contact Address', 'सम्पर्क ठेगाना'],
  ['Contact No./email', 'सम्पर्क नं. / इमेल'],
]

const additionalDocuments = [
  ['Information of Board of Directors (if more than 9)', 'Proof of permission for the business'],
  ['Certificate of Registration', 'Other Document of Registration on regulatory'],
  ['Constitution (MOA & AOA)', 'Rules and Regulation'],
  ['Agreement between partners', 'Board Minutes'],
  ['Certificate of Establishment', 'PAN Registration Certificate'],
]

const pdfDate = value => value ? new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date(value)).replace(/\//g, '') : ''
const kycCreatedDate = computed(() => pdfDate(store.kyc?.created_at || store.client?.created_at))
const kycUpdatedDate = computed(() => pdfDate(store.kyc?.updated_at || store.client?.updated_at))
const nextReviewDate = computed(() => {
  const value = store.kyc?.updated_at || store.client?.updated_at
  if (!value) return ''
  const date = new Date(value)
  date.setFullYear(date.getFullYear() + 2)
  return pdfDate(date)
})

const printRef = ref(null)
const isDownloadingPdf = ref(false)
const { generatePDF } = usePdfGenerator()
const printPdf = async () => {
  if (!printRef.value || isDownloadingPdf.value) return
  isDownloadingPdf.value = true
  try {
    await nextTick()
    const pdfUrl = await generatePDF(printRef.value, 'institutional-kyc.pdf', {
      openInNewTab: true,
      deferOpenInNewTab: true,
      pageSelector: '.institution-page',
      pageMarginMm: 6.35,
    })
    toast.success('Institutional KYC PDF generated successfully.')
    if (pdfUrl) window.open(pdfUrl, '_blank', 'noopener,noreferrer')
  } catch (error) {
    console.error('Failed to generate institutional KYC PDF:', error)
    toast.error(`Failed to generate Institutional KYC PDF: ${error.message || 'unknown error'}`)
  } finally {
    isDownloadingPdf.value = false
  }
}

</script>

<template>
  <div class="institution-preview">
    <div class="pdf-actions">
      <AppButton type="button" variant="primary" :loading="isDownloadingPdf" :disabled="isDownloadingPdf" @click="printPdf">
        <span>{{ isDownloadingPdf ? 'Preparing PDF...' : 'Download PDF' }}</span>
        <Download class="h-4 w-4" />
      </AppButton>
    </div>

    <div ref="printRef" class="institution-print-area">
      <article class="institution-page first-page">
      <header class="form-header">
        <div class="brand">
          <img v-if="siteSettings.siteLogo" :src="siteSettings.siteLogo" :alt="siteSettings.companyName" />
          <span>protecting your future.</span>
        </div>
        <div class="company-heading">
          <strong>{{ siteSettings.companyName || 'Insurance Company Limited' }}</strong>
          <small>काठमाडौं, नेपाल | फोन: ०१-५९७०००० | इमेल: info@insurance.com</small>
          <div class="form-title">
            <b>ग्राहक परिचय फाराम (संस्थागत)</b>
            <strong>Customer Information Form (Institutional)</strong>
          </div>
        </div>
      </header>

      <div class="date-row"><span>Date मिति :</span><span class="date-boxes"><i v-for="(char, index) in kycCreatedDate.split('')" :key="`header-${index}`">{{ char }}</i></span></div>

      <section class="applicant-section">
        <h3><b>1.</b> Applicants Details <small>(निवेदकको विवरण):</small></h3>
        <div class="institution-details">
          <p>Name of Institution (संस्थाको नाम) : <i>{{ institutionName }}</i></p>
          <p>Customer Type (ग्राहकको प्रकार) : <i>{{ customerTypeLabel }}</i></p>
          <div class="paired-line">
            <p>Type of Entity (संस्थाको प्रकार) : <i>{{ entityTypeLabel }}</i></p>
            <p>Type of Business (व्यवसायको प्रकार) : <i>{{ businessTypeLabel }}</i></p>
          </div>
          <div class="paired-line">
            <p>Registration Number (दर्ता नं.) : <i>{{ registrationNo }}</i></p>
            <p>Date of Registration (दर्ता मिति) : <i>{{ registrationDate }}</i></p>
          </div>
          <div class="paired-line">
            <p>Registered Office (दर्ता भएको कार्यालय) : <i>{{ registeredOffice }}</i></p>
            <p>License Issued by (इजाजतपत्र जारी गर्ने कार्यालय) : <i>{{ licenseIssuedBy }}</i></p>
          </div>
          <div class="paired-line">
            <p>License No. (इजाजतपत्र नं.) : <i>{{ licenseNo }}</i></p>
            <p>License Date (इजाजतपत्र प्राप्त मिति) : <i>{{ licenseDate }}</i></p>
          </div>
          <div class="paired-line">
            <p>PAN/VAT Registration No. <i>{{ panNo }}</i></p>
            <p>PAN Issued Date: <i>{{ panDate }}</i></p>
          </div>
          <p>Website (वेबसाइट) : <i>{{ website }}</i></p>
          <p>Address (ठेगाना) : <strong>Registered Address (दर्ता ठेगाना)</strong></p>
          <p>VDC/Municipality (गा.पा./न.पा.) : <i>{{ localLevelName }}</i></p>
          <p>District (जिल्ला) : <i>{{ districtName }}</i></p>
          <p>Province (प्रदेश) : <i>{{ provinceName }}</i></p>
          <p>Country (देश) : <i>Nepal</i></p>
          <p>Tel. No. (फोन नं.) : <i>{{ telephone }}</i></p>
        </div>
      </section>

      <section>
        <h3><b>2.</b> Types of Entity <small>(संस्थाको प्रकार):</small></h3>
        <div class="choice-grid entity-choices">
          <label v-for="type in entityTypes" :key="type"><i :class="{ checked: entityChecked(type) }"></i>{{ type }}</label>
        </div>
      </section>

      <section>
        <h3><b>3.</b> Types of Business <small>(व्यवसायको प्रकार):</small></h3>
        <div class="choice-grid business-choices">
          <label v-for="type in businessTypes" :key="type"><i :class="{ checked: businessChecked(type) }"></i>{{ type }}<template v-if="type.startsWith('Other') && businessTypeIsOther"> {{ businessTypeLabel }}</template></label>
        </div>
      </section>

      <section class="branches-section">
        <h3><b>4.</b> Number of Branches <small>(शाखा कार्यालयको संख्या):</small> <i></i></h3>
        <p>(Please use separate sheet for Branch and address) (कृपया शाखा तथा ठेगानाको लागि छुट्टै विवरण पेश गर्नु होला)</p>
      </section>

    </article>

    <article class="institution-page representatives-page">
      <section class="representatives-section">
        <h3><b>5.</b> Chief Executive/Country Representative/Member's Details <small>(प्रमुख कार्यकारी/प्रतिनिधिको विवरण):</small></h3>
        <p>(Please fill, if other than mentioned in S.No. 5) (यदि सि.नं. ५ भन्दा फरक भएमा भर्नुहोला)</p>
        <table>
          <thead><tr><th v-for="head in representativeHeaders" :key="head[0]">{{ head[0] }}<small>{{ head[1] }}</small></th></tr></thead>
          <tbody><tr v-for="row in 3" :key="row"><td v-for="head in representativeHeaders" :key="head[0]">{{ representativeValue(row === 1 ? authorizedPerson : null, head[0]) }}</td></tr></tbody>
        </table>
      </section>
      <section class="board-section board-preview-section">
        <h3><b>6.</b> Proprietor/Board of Director/Partner/Committee Member's Details <small>(प्रोप्राइटर/सञ्चालक/साझेदार/समिति सदस्यहरुको विवरण):</small></h3>
        <div class="board-grid">
          <div v-for="pair in 3" :key="pair" class="board-pair">
            <div class="board-photos">
              <div v-for="(person, index) in store.directors.slice((pair - 1) * 2, pair * 2)" :key="person.id" class="photo" :style="{ gridColumn: index === 0 ? '2' : '3' }"><img v-if="photoUrl(person)" :src="photoUrl(person)" alt="Photo" /><span v-else>Photo</span></div>
            </div>
            <div class="board-fields">
              <div v-for="field in boardFields" :key="field[0]" class="board-line"><span>{{ field[0] }} <small>({{ field[1] }})</small> :</span><i>{{ representativeValue(store.directors[(pair - 1) * 2], field[0]) }}</i><i>{{ representativeValue(store.directors[(pair - 1) * 2 + 1], field[0]) }}</i></div>
            </div>
          </div>
        </div>
      </section>
      <section class="holding-section">
        <h3><b>7.</b> Please provide following information of holding company, if institution is operated as subsidiary of foreign company <small>(यदि संस्था विदेशी कम्पनीको सहायक कम्पनी हो भने मूल कम्पनी सम्बन्धी तलको विवरण भर्नुहोस्):</small></h3>
        <p>a. Name of holding Company (मूल कम्पनीको नाम) : <i></i></p>
        <p>b. Address of holding Company (मूल कम्पनीको ठेगाना) : <i></i></p>
      </section>
    </article>

    <article class="institution-page third-page">
      <section class="map-section">
        <h3><b>8.</b> Location Map of Institution <small>(कार्यालय रहेको स्थानको नक्शा):</small></h3>
        <div ref="institutionMapEl" class="map-area"><span class="north-arrow">↑ <small>North<br />उत्तर</small></span></div>
      </section>

      <section class="declaration-section">
        <h3><b>9.</b> Declaration <small>(स्वघोषणा):</small></h3>
        <p>On behalf of Institution, I/We hereby declare that all the information and documents provided are correct &amp; true and I will inform immediately if any changes in information provided.</p>
        <p class="nepali">संस्थाको तर्फबाट, म/हामी यो घोषणा गर्दछु / गर्दछौं कि यहाँ उपलब्ध गराइएका सूचना तथा कागजातहरू सत्य/सही छन् र कुनै परिवर्तन भएमा तुरुन्त जानकारी गराउने छु ।</p>
        <div class="declaration-signatures">
          <div class="customer-signature">........................................<br />Signature of Customer<small>ग्राहकको हस्ताक्षर</small></div>
          <div class="thumbprints">
            <strong>Thumb Print of Authorized Person<small>अधिकृत व्यक्तिको औंठाछाप</small></strong>
            <div><span></span><span></span></div>
            <div class="thumb-labels"><span>Right<small>दायाँ</small></span><span>Left<small>बायाँ</small></span></div>
          </div>
        </div>
        <div class="date-row"><span>Date मिति :</span><span class="date-boxes"><i v-for="(char, index) in kycUpdatedDate.split('')" :key="`declaration-${index}`">{{ char }}</i></span></div>
      </section>

      <section class="documents-section">
        <h3>ADDITIONAL DOCUMENTS REQUIRED</h3>
        <div class="document-list">
          <span v-for="(row, index) in additionalDocuments" :key="index"><i>•</i>{{ row[0] }}</span>
          <span v-for="(row, index) in additionalDocuments" :key="`right-${index}`"><i>•</i>{{ row[1] }}</span>
        </div>
      </section>
    </article>

    <article class="institution-page fourth-page">
      <section class="authorized-section">
        <h3><b>10.</b> Details of the person authorized to transact insurance <small>(बीमा कारोबार गर्ने अख्तियार प्राप्त व्यक्तिको विवरण):</small></h3>
        <div class="authorized-name">
          <span>a. Full Name:</span><div class="character-boxes"><span v-for="(group, groupIndex) in authorizedNameGroups" :key="groupIndex" class="name-group"><i v-for="n in 8" :key="n">{{ group[n - 1] || '' }}</i></span></div>
          <div class="name-labels"><span>First Name</span><span>Middle Name</span><span>Last Name</span></div>
          <div class="write-line">पूरा नाम : <i>{{ authorizedPerson.name }}</i></div>
        </div>
        <div class="authorized-rows">
          <div class="gender-row"><span>b. Gender:<small>लिङ्ग</small></span><label><i :class="{ checked: /male/i.test(lookupLabel('gender', authorizedPerson.gender_id)) && !/female/i.test(lookupLabel('gender', authorizedPerson.gender_id)) }"></i>Male <small>पुरुष</small></label><label><i :class="{ checked: /female/i.test(lookupLabel('gender', authorizedPerson.gender_id)) }"></i>Female <small>महिला</small></label><label><i :class="{ checked: /other/i.test(lookupLabel('gender', authorizedPerson.gender_id)) }"></i>Others <small>अन्य</small></label><span>PAN No.<small>पान नं.</small></span><i class="entry">{{ authorizedPerson.pan_no }}</i></div>
          <div class="address-fields">
            <div><span>c. Permanent Address:<small>स्थायी ठेगाना</small></span><label>Province:<i>{{ provinceNames[authorizedAddress.province_id] }}</i></label><label>District:<i>{{ locationNames[String(authorizedAddress.district_id)] || authorizedAddress.district_id }}</i></label></div>
            <div><span></span><label>Metro P./Sub Metro P./Municipality:<i>{{ locationNames[String(authorizedAddress.local_level_id)] || authorizedAddress.local_level_id }}</i></label><label>Ward No.:<i>{{ authorizedAddress.ward_no }}</i></label><label>Street Tole / Village:<i>{{ authorizedAddress.tole }}</i></label></div>
          </div>
          <div class="write-line">d. Present Address: <i>{{ representativeAddress(authorizedPerson, 'present') || representativeAddress(authorizedPerson) }}</i><small>हालको ठेगाना</small></div>
          <div class="contact-row"><span>e. Contact Details:<small>सम्पर्क विवरण:</small></span><label>Mobile/Ph. No.:<i>{{ authorizedPerson.mobile_number }}</i></label><label>Email:<i>{{ authorizedPerson.email }}</i></label></div>
          <div class="birth-row"><span>f. Date of Birth:<small>जन्म मिति</small></span><label>A.D. {{ authorizedPerson.dob_ad }}</label><label>B.S. {{ authorizedPerson.dob_bs }}</label></div>
          <div class="identity-row"><span>g. Citizenship No.:<small>नागरिकता नं.</small></span><i>{{ authorizedPerson.citizenship_no }}</i><label>Issue District:<i>{{ authorizedPerson.citz_issue_district_id }}</i></label><label>Issued Date:<i>{{ authorizedPerson.citz_issue_date_bs }}</i></label></div>
          <div class="identity-row"><span>h. Passport No.:<small>राहदानी नं.</small></span><i>{{ authorizedPerson.passport_no }}</i><label>Issue Country:<i>{{ authorizedPerson.passport_issue_country }}</i></label><label>Issued Date:<i>{{ authorizedPerson.passport_issue_date_bs }}</i></label></div>
          <div class="occupation-row"><span>i. Occupation:<small>पेशा</small></span><div class="occupation-options"><label><i :class="{ checked: /salaried|government|private|salary|income/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Salaried-Govt./Private/Others</label><label><i :class="{ checked: /retired/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Retired-Govt./Private/Others</label><label><i :class="{ checked: /student/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Student</label><label><i :class="{ checked: /housewife/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Housewife</label><label><i :class="{ checked: /business|bank|financial|service|agriculture|construction|education|health|manufacturer|ngo|industry|tourism|yat[aā]yat/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Business</label><label><i :class="{ checked: /other/i.test(lookupLabel('occupation', authorizedPerson.occupation_id)) }"></i>Others, Please Specify: <i class="entry"></i></label><strong class="occupation-value">{{ lookupLabel('occupation', authorizedPerson.occupation_id) }}</strong></div></div>
        </div>
      </section>

      <section class="official-section">
        <h3>FOR OFFICIAL USE ONLY <small>(कार्यालय प्रयोजनको लागि मात्र)</small></h3>
        <div class="official-row"><span>Customer ID <small>खातावालाको परिचय:</small></span><div class="character-boxes"><i v-for="n in 11" :key="`id-${n}`">{{ clientId[n - 1] || '' }}</i></div></div>
        <div class="risk-row"><span>Risk Category:</span><label><i :class="{ checked: /low/i.test(riskCategoryLabel) }"></i>Low Risk</label><label><i :class="{ checked: /medium/i.test(riskCategoryLabel) }"></i>Medium Risk</label><label><i :class="{ checked: /high/i.test(riskCategoryLabel) }"></i>High Risk</label><label><i :class="{ checked: /pep|political/i.test(riskCategoryLabel) }"></i>PEPS</label></div>
        <div class="remarks">Remarks</div>
        <div class="review-date">KYC Next Review Date: <span class="date-boxes"><i v-for="(char, index) in nextReviewDate.split('')" :key="`review-${index}`">{{ char }}</i></span></div>
        <div class="staff-signatures"><span>Checked and Entered by</span><span>Verified by</span><span>Approved by</span></div>
      </section>
    </article>
    </div>
  </div>
</template>

<style scoped>
.institution-preview{min-width:760px;overflow:auto;padding:12px;background:#e5e7eb;color:#111;font-family:'Noto Sans Devanagari',Mangal,Arial,sans-serif}
.institution-print-area{display:block}
.pdf-actions{position:sticky;right:12px;bottom:12px;z-index:20;display:flex;justify-content:flex-end;padding:0 0 8px;pointer-events:none}
.pdf-actions>*{pointer-events:auto}
.institution-page{box-sizing:border-box;width:210mm;height:297mm;margin:0 auto 12px;padding:8mm 9mm;background:#fff;color:#111;font-family:'Noto Sans Devanagari',Mangal,Arial,sans-serif;font-size:8pt;line-height:1.2}
section{break-inside:avoid}
h3,p{margin:0}
h3{font-size:8.5pt;font-weight:400}
h3 b{margin-right:5mm}
h3 small,.board-line small{display:inline;font-size:7.5pt}
small{font-size:7pt}
.form-header{display:grid;grid-template-columns:45mm 1fr;gap:4mm;align-items:center;margin-bottom:2mm}
.brand{height:30mm;display:flex;flex-direction:column;justify-content:center;align-items:center}
.brand img{width:42mm;height:23mm;object-fit:contain}
.brand span{font-size:8pt;font-weight:700;font-style:italic}
.company-heading{text-align:left}
.company-heading>strong{display:block;font-size:19pt;line-height:1.1}
.company-heading>small{display:block}
.form-title{margin-top:1mm;padding:1mm;border:1px solid #222;border-radius:4mm;text-align:center}
.form-title b,.form-title strong{display:block;line-height:1.1}
.form-title b{font-size:11pt}.form-title strong{font-family:Georgia,serif;font-size:11pt}
.date-row{display:flex;align-items:center;gap:2mm;margin:1mm 0 2mm}
.date-boxes{display:inline-flex;gap:1mm;vertical-align:middle}
.date-boxes i{display:flex;align-items:center;justify-content:center;width:5.5mm;height:6mm;border:1px solid #777;font-size:7pt;line-height:1;text-align:center}
section{margin-bottom:2mm}
.applicant-section>h3{margin-bottom:1mm}
.institution-details{padding:1.5mm;border:1px solid #888}
.institution-details p,.paired-line{min-height:6.5mm;display:flex;align-items:center;gap:1mm}
.institution-details p>i,.paired-line p>i,.branches-section h3>i,.holding-section p>i{flex:1;border-bottom:1px dotted #222}
.institution-details p>strong{margin-left:12mm}
.paired-line{gap:2mm}
.paired-line p{flex:1;min-width:0}
.choice-grid{display:grid;grid-template-columns:1fr 1fr;gap:1mm 3mm;padding:1.5mm;border:1px solid #888}
.choice-grid label{display:flex;align-items:center;gap:1mm;min-height:5.5mm}
.choice-grid label i,.gender-row label>i,.occupation-options label>i,.risk-row label>i{flex:none;width:6mm;height:6mm;border:1px solid #777}
.choice-grid label i.checked{position:relative;background:transparent}.choice-grid label i.checked::after{content:'✓';position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:11pt;font-weight:700;line-height:1}
.business-choices{grid-template-columns:repeat(4,1fr)}
.business-choices label{align-items:flex-start}
.branches-section h3{display:flex;gap:1mm;align-items:center}
.branches-section h3>i{max-width:30mm}
.branches-section p,.representatives-section>p{margin-left:9mm}
table{width:calc(100% - 9mm);margin-left:9mm;border-collapse:collapse;table-layout:fixed;break-inside:avoid;page-break-inside:avoid}
thead{display:table-header-group}tr{break-inside:avoid;page-break-inside:avoid}
th,td{border:1px solid #777;text-align:center}
td{overflow-wrap:anywhere;word-break:break-word}
th{height:10mm;font-weight:400;line-height:1.05}
th small{display:block;line-height:1.1}
td{height:10mm}
.representatives-page,.second-page{padding-top:8mm}
.board-section{padding:2mm;border:2px solid #333}
.board-preview-section{padding:2mm;margin-top:2mm;border:2px solid #333}
.board-preview-section>h3{font-size:8pt}
.board-preview-section .board-pair{padding:1mm 0}
.board-preview-section .board-photos{grid-template-columns:45mm 1fr 1fr}
.board-preview-section .photo{width:16mm;height:18mm;margin-bottom:1mm}
.board-preview-section .board-line{grid-template-columns:45mm 1fr 1fr;min-height:4.5mm;gap:1mm;font-size:7pt}
.board-section>h3{margin-bottom:1mm}
.board-pair{padding:1.5mm 1mm}
.board-pair:not(:first-child){border-top:1px solid #555}
.board-photos{display:grid;grid-template-columns:53mm 1fr 1fr;padding-left:0}
.photo{grid-column:auto;width:22mm;height:25mm;margin:0 auto 3mm;border:1px solid #999;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.photo img{width:100%;height:100%;object-fit:cover}
.board-line{display:grid;grid-template-columns:53mm 1fr 1fr;align-items:center;gap:2mm;min-height:6.5mm}
.board-line>i{border-bottom:1px dotted #333;min-width:0;overflow-wrap:anywhere;word-break:break-word}
.holding-section{margin:2mm 0 0;padding:1mm}
.holding-section h3{line-height:1.35}
.holding-section p{display:flex;gap:1mm;margin:4mm 0}
.third-page{padding-top:8mm}
.map-section{margin-bottom:3mm}
.map-area{height:133mm;margin:1mm 1mm 0 9mm;border:1px solid #888;position:relative;z-index:0;isolation:isolate;overflow:hidden}
.map-area>span{display:flex;align-items:flex-start;gap:2mm;padding:2mm;font-size:17pt;line-height:1}
.map-area .north-arrow{position:absolute;z-index:500;top:0;left:0;background:#fff9;padding:2mm}
.map-area small{font-size:8pt}
.declaration-section{padding:1mm 2mm}
.declaration-section h3{margin-bottom:1mm}
.declaration-section p{margin:1mm 0;line-height:1.35}
.nepali{font-weight:600}
.declaration-signatures{display:flex;align-items:flex-end;justify-content:space-between;margin:5mm 1mm 1mm}
.customer-signature{padding-top:8mm;text-align:center}
.thumbprints{width:48mm;text-align:center}
.thumbprints strong{display:block;font-weight:400}
.thumbprints>div:nth-child(2){display:flex;justify-content:space-between;margin-top:1mm}
.thumbprints>div:nth-child(2) span{width:20mm;height:23mm;border:1px solid #888}
.thumb-labels{display:flex;justify-content:space-around}
.documents-section{margin-top:5mm;padding:2mm 0;border-top:1px solid #333;border-bottom:1px solid #333}
.documents-section h3{margin-bottom:2mm;text-align:center;font-size:10pt;font-weight:700}
.document-list{display:grid;grid-auto-flow:column;grid-template-rows:repeat(5,auto);gap:1mm 5mm}
.document-list span{display:flex;gap:7mm;align-items:center;min-height:6mm}
.document-list span i{font-size:12pt;font-style:normal}
.fourth-page{padding:8mm 9mm}
.authorized-section{padding:1mm 1.5mm;border:2px solid #333}
.authorized-section>h3{margin-bottom:2mm}
.authorized-name{position:relative;padding-left:7mm}
.character-boxes{display:inline-flex;gap:1mm}
.character-boxes i{box-sizing:border-box;width:6mm;height:7mm;padding:2px;border:1px solid #888;display:flex;align-items:center;justify-content:flex-start;text-align:left;font-style:normal}
.name-group{display:inline-flex;gap:1mm;margin-right:4mm}.name-group:last-child{margin-right:0}
.authorized-name>.character-boxes{margin-left:1mm}
.name-labels{display:grid;grid-template-columns:repeat(3,1fr);text-align:center;margin-left:17mm}
.write-line{display:flex;align-items:center;gap:2mm;min-height:9mm}
.write-line>i{flex:1;height:6mm;border:1px solid #999}
.authorized-section i{box-sizing:border-box;padding:2px;display:flex;align-items:center;justify-content:flex-start;text-align:left}
.authorized-name .character-boxes i{justify-content:center;text-align:center}
.authorized-section i.checked{position:relative;background:transparent;box-shadow:none}
.authorized-section i.checked::after{content:'✓';color:#111;font-size:11pt;font-weight:700;line-height:1;position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
.occupation-value{grid-column:1 / -1;font-weight:400;font-style:italic}
.authorized-rows{display:grid;gap:1.5mm}
.authorized-rows span small{display:block}
.gender-row,.contact-row,.birth-row,.identity-row{display:flex;align-items:center;gap:2mm;min-height:12mm}
.gender-row>span:first-child,.contact-row>span,.birth-row>span,.identity-row>span{width:24mm}
.gender-row label,.identity-row label,.contact-row label{display:flex;align-items:center;gap:1mm}
.gender-row label{width:24mm}
.gender-row .entry,.identity-row>i,.identity-row label>i,.contact-row label>i{flex:1;min-width:15mm;height:8mm;border:1px solid #999}
.address-fields>div{display:flex;gap:2mm;align-items:center;min-height:12mm}
.address-fields>div>span{width:24mm}
.address-fields label{display:flex;align-items:center;gap:1mm;flex:1}
.address-fields label>i{flex:1;height:8mm;border:1px solid #999}
.birth-row label{display:flex;align-items:center;gap:1mm}
.birth-row .date-boxes i{width:5mm;height:7mm}
.identity-row>i{flex:1}
.occupation-row{display:flex;gap:2mm}
.occupation-row>span{width:24mm}
.occupation-options{display:grid;flex:1;grid-template-columns:repeat(4,1fr);gap:1mm}
.occupation-options label{display:flex;align-items:center;gap:1mm}
.occupation-options .entry{width:35mm;height:7mm;border:1px solid #999}
.official-section{margin-top:2mm;padding:2mm;border-top:2px solid #333}
.official-section>h3{margin-bottom:1.5mm;padding:1.5mm;background:#222;color:#fff;text-align:center;font-weight:700}
.official-row,.risk-row,.review-date{display:flex;align-items:center;gap:2mm;min-height:9mm}
.official-row>span{width:45mm}
.risk-row{border-bottom:1px solid #777}
.risk-row>span{width:20mm}
.risk-row label{display:flex;align-items:center;gap:1mm}
.risk-row label>i.checked{position:relative;background:transparent}.risk-row label>i.checked::after{content:'✓';position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:11pt;font-weight:700;line-height:1}
.remarks{height:49mm;margin-top:2mm;padding:1mm;border:1px solid #999}
.review-date{margin-top:2mm}
.review-date .date-boxes{margin-left:1mm}
.staff-signatures{display:flex;justify-content:space-between;margin-top:15mm;text-align:center}
.staff-signatures span{width:31%;padding-top:1mm;border-top:1px dotted #333}
@media print{
  .institution-preview{min-width:0;overflow:visible;padding:0;background:#fff}
  .pdf-actions{display:none !important}
  .institution-print-area{display:block}
  .institution-page{margin:0;break-after:page;page-break-after:always}
  .institution-page:last-child{break-after:auto;page-break-after:auto}
}
</style>
