import {
  buildMiscellaneousScheduleData,
  buildRawCalculationPremiumRows,
  commonMiscellaneousScheduleRelations,
  presentScheduleValue,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import {
  stripNepaliParenthetical,
  toEnglishScheduleData,
} from '@/components/underwriting/templates/data/scheduleLanguageData'

const depositorSpecificRelations = [
  {
    target: 'zone',
    sources: ['policy.zone', 'policy.insured_zone'],
    prefixes: ['zone', 'insured_zone', 'address_zone'],
    labelPattern: /zone|अञ्चल/i,
  },
  {
    target: 'district',
    sources: ['policy.district', 'policy.insured_district'],
    prefixes: ['district', 'insured_district', 'address_district'],
    labelPattern: /district|जिल्ला/i,
  },
  {
    target: 'municipality',
    sources: ['policy.municipality', 'policy.local_level', 'policy.vdc_municipality'],
    prefixes: ['municipality', 'local_level', 'vdc_municipality', 'insured_municipality'],
    labelPattern: /municipality|local.*level|vdc|न\.पा|गा\.वि\.स|पालिका/i,
  },
  {
    target: 'wardNumber',
    sources: ['policy.ward_number', 'policy.ward_no'],
    prefixes: ['ward_number', 'ward_no', 'insured_ward_number'],
    labelPattern: /ward|वडा/i,
  },
  {
    target: 'tole',
    sources: ['policy.tole', 'policy.street'],
    prefixes: ['tole', 'street', 'insured_tole'],
    labelPattern: /tole|street|टोल/i,
  },
  {
    target: 'phoneNumber',
    sources: [
      'policy.phone_number',
      'client.phone',
      'client.mobile',
      'client.c_phone',
      'client.mobile_number',
    ],
    prefixes: ['phone_number', 'phone_no', 'mobile_number', 'mobile_no'],
    labelPattern: /phone|mobile|फोन|मोबाइल/i,
  },
  {
    target: 'email',
    sources: ['policy.email', 'client.email', 'client.c_email'],
    prefixes: ['email', 'email_address'],
    labelPattern: /e-?mail|इमेल/i,
  },
  {
    target: 'coveredRisk',
    sources: ['policy.covered_risk', 'policy.covered_risks', 'policy.risk_covered'],
    prefixes: ['covered_risk', 'covered_risks', 'risk_covered'],
    labelPattern: /covered.*risk|risk.*covered|रक्षावरण.*जोखिम/i,
  },
  {
    target: 'groupAccidentCoverage',
    sources: [
      'policy.total_number_of_person',
      'policy.group_accident_insurance',
      'policy.collective_accident_insurance',
    ],
    prefixes: [
      'total_number_of_person_',
      'total_number_of_person',
      'group_accident_insurance',
      'collective_accident_insurance',
      'group_personal_accident',
    ],
    labelPattern: /total.*number.*person|group.*accident|collective.*accident|कुल.*व्यक्ति.*संख्या|सामूहिक.*दुर्घटना/i,
  },
  {
    target: 'receiptNumber',
    sources: ['policy.receipt_number', 'policy.cash_receipt_number', 'policy.bill_number'],
    prefixes: ['receipt_number', 'cash_receipt_number', 'bill_number'],
    labelPattern: /(?:cash.*)?receipt.*(?:number|no)|नगदी.*रसिद.*नं/i,
  },
  {
    target: 'receiptIssueDate',
    sources: [
      'policy.receipt_issue_date',
      'policy.cash_receipt_issue_date',
      'policy.receipt_date',
    ],
    prefixes: ['receipt_issue_date', 'cash_receipt_issue_date', 'receipt_date'],
    labelPattern: /receipt.*(?:issue.*)?date|रसिद.*जारी.*मिति/i,
  },
  {
    target: 'receiptIssueTime',
    sources: [
      'policy.receipt_issue_time',
      'policy.cash_receipt_issue_time',
      'policy.receipt_time',
    ],
    prefixes: ['receipt_issue_time', 'cash_receipt_issue_time', 'receipt_time'],
    labelPattern: /receipt.*(?:issue.*)?time|रसिद.*जारी.*समय/i,
  },
  {
    target: 'accidentalInsuranceSumInsured',
    sources: ['policy.total_sum_insured_'],
    prefixes: ['total_sum_insured_'],
    labelPattern: /total.*sum.*insured|कुल.*बीमाङ्क/i,
  },
  {
    target: 'depositorCount',
    sources: [
      'policy.depositor_count',
      'policy.total_depositors',
      'policy.number_of_depositors',
      'policy.member_count',
    ],
    prefixes: [
      'depositor_count',
      'total_depositors',
      'number_of_depositors',
      'member_count',
      'total_members',
      'total_number_of_person_',
      'total_number_of_person',
    ],
    labelPattern: /depositor.*count|number.*depositors|member.*count|निक्षेपकर्ता.*संख्या|सदस्य.*संख्या/i,
  },
  {
    target: 'coverageDescription',
    sources: ['policy.coverage_description', 'policy.coverage_details'],
    prefixes: ['coverage_description', 'coverage_details', 'depositor_coverage_description'],
    labelPattern: /coverage.*description|coverage.*details|रक्षावरण.*विवरण/i,
  },
  {
    target: 'benefitCoverage',
    sources: ['policy.benefit_coverage', 'policy.benefit_schedule_coverage'],
    prefixes: ['benefit_coverage', 'benefit_schedule_coverage', 'facility_schedule_coverage'],
    labelPattern: /benefit.*coverage|facility.*schedule|सुविधा.*तालिका/i,
  },
]

const depositorTableCount = (context) => {
  const policy = context?.policy && typeof context.policy === 'object' ? context.policy : {}
  const fields = Array.isArray(context?.productionFields) ? context.productionFields : []
  const tableField = fields.find(
    (field) =>
      field?.control === 'table' &&
      /depositor|member|saving|निक्षेपकर्ता|सदस्य|बचतकर्ता/i.test(
        `${field?.value || ''} ${field?.label || ''} ${field?.label_np || ''}`,
      ),
  )
  const rows = tableField?.value ? policy[tableField.value] : null
  return Array.isArray(rows) ? rows.length : ''
}

export const depositorInsuranceScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...depositorSpecificRelations,
]

export function buildDepositorInsuranceScheduleData(context) {
  const data = buildMiscellaneousScheduleData(context, depositorInsuranceScheduleRelations)
  const premiumRows = buildRawCalculationPremiumRows(context, data)
  const depositorCount = presentScheduleValue(data.depositorCount)
    ? data.depositorCount
    : presentScheduleValue(data.groupAccidentCoverage)
      ? data.groupAccidentCoverage
      : depositorTableCount(context)
  return {
    ...data,
    depositorCount,
    // The schedule's sum insured row reads `sumInsured`; it is the policy's total sum insured.
    sumInsured: presentScheduleValue(data.sumInsured) ? data.sumInsured : data.totalSumInsured,
    premiumRows:
      premiumRows.length > 0
        ? premiumRows
        : [
            {
              label: '(१) सामूहिक दुर्घटना बीमा',
              rate: '',
              amount: data.grossPremium,
            },
            {
              label: 'प्रत्यक्ष छुट',
              rate: data.discountRate,
              amount: data.discountAmount ? `(${data.discountAmount})` : '',
            },
            { label: 'जम्मा', rate: '', amount: data.premiumAfterDiscount },
            {
              label: 'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य',
              rate: '',
              amount: data.riotPremium,
            },
            { label: 'जम्मा', rate: '', amount: data.premiumSubtotal },
            { label: 'थप टिकट दस्तुर रु.', rate: '', amount: data.stampDuty },
            {
              label: `थप ${data.vatRate || 13}% मू. अ. कर. रु.`,
              rate: '',
              amount: data.vatAmount,
            },
            { label: 'कुल जम्मा रु.', rate: '', amount: data.totalPremium, total: true },
          ].filter((row) => presentScheduleValue(row.amount)),
  }
}

// English twin: the native companyName reads insurer.name_np first, which the common overlay does not cover.
export const depositorEnglishRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

// English labels for the premium rows the native builder generates when no calculation rows exist.
const generatedPremiumLabels = {
  '(1) सामूहिक दुर्घटना बीमा': '(1) Group Accident Insurance',
  'प्रत्यक्ष छुट': 'Direct Discount',
  'जम्मा': 'Total',
  'हुलदंगा/आतंकवाद/द्वेषपूर्ण कार्य': 'Riot / Terrorism / Malicious Damage',
  'थप टिकट दस्तुर रु.': 'Add: Stamp Duty Rs.',
  'कुल जम्मा रु.': 'Total Rs.',
}

const englishGeneratedLabel = (label) => {
  const text = String(label ?? '')
  if (generatedPremiumLabels[text]) return generatedPremiumLabels[text]
  const vat = text.match(/^थप (.+)% मू\. अ\. कर\. रु\.$/)
  return vat ? `Add: VAT ${vat[1]}% Rs.` : text
}

export const buildDepositorEnglishScheduleData = (data, context) => {
  const english = toEnglishScheduleData(data, context, depositorEnglishRelations)
  // Stored calculation rows print as stored; only the generated fallback rows are relabelled.
  const generated = buildRawCalculationPremiumRows(context, data).length === 0
  return {
    ...english,
    coveredRisk: stripNepaliParenthetical(english.coveredRisk),
    coverageDescription: stripNepaliParenthetical(english.coverageDescription),
    benefitCoverage: stripNepaliParenthetical(english.benefitCoverage),
    premiumRows: generated
      ? (english.premiumRows || []).map((row) => ({ ...row, label: englishGeneratedLabel(row.label) }))
      : english.premiumRows,
  }
}
