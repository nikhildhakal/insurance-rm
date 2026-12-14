import {
  buildRawCalculationPremiumRows,
  buildMiscellaneousScheduleData,
  commonMiscellaneousScheduleRelations,
} from '@/components/underwriting/templates/data/commonMiscellaneousScheduleRelations'
import { toEnglishScheduleData } from '@/components/underwriting/templates/data/scheduleLanguageData'
import { resolveTemplateText, warrantyText } from '@/lib/warrantyTemplateText'

const generalTemplateText = (context, language) =>
  resolveTemplateText(warrantyText(context?.warranties, 'general_template', language), {
    fields: context?.productionFields || [],
    policy: context?.policy || {},
    defaultStampDuty: context?.defaultStampDuty,
    // The language of the schedule, so English text names address parts in English.
    language,
    // Province, district and municipality names, when the caller has loaded them.
    lookups: context?.addressLookups,
  })

const cashInTransitSpecificRelations = [
  {
    target: 'proposalDate',
    sources: ['policy.proposal_date'],
    prefixes: ['proposal_date'],
    labelPattern: /proposal.*date|प्रस्ताव.*मिति/i,
  },
  {
    target: 'invoiceNumber',
    sources: ['policy.invoice_number', 'policy.bill_number'],
    prefixes: ['invoice_number', 'bill_number'],
    labelPattern: /invoice|bill|विजक/i,
  },
  {
    target: 'business',
    sources: ['policy.business', 'policy.occupation'],
    prefixes: ['business', 'occupation'],
    labelPattern: /business|occupation|व्यवसाय/i,
  },
  {
    target: 'placeOfUse',
    sources: ['policy.place_of_use'],
    prefixes: ['place_of_use', 'usage_location'],
    labelPattern: /place.*use|use.*place|प्रयोग.*ठाउँ/i,
  },
  {
    target: 'additionalRisks',
    sources: ['policy.additional_risks'],
    prefixes: ['additional_risks'],
    labelPattern: /additional.*risk|अतिरिक्त.*जोखिम/i,
  },
]

export const cashInTransitScheduleRelations = [
  ...commonMiscellaneousScheduleRelations,
  ...cashInTransitSpecificRelations,
]

export const buildCashInTransitScheduleData = (context) => {
  const data = buildMiscellaneousScheduleData(context, cashInTransitScheduleRelations)
  return {
    ...data,
    premiumRows: buildRawCalculationPremiumRows(context, data),
    generalTemplate: generalTemplateText(context, 'ne'),
  }
}

// English twin: the native companyName reads insurer.name_np first, which the common overlay does not cover.
export const cashInTransitEnglishRelations = [
  {
    target: 'companyName',
    sources: ['insurer.company_name', 'policy.insurer_name', 'insurer.name'],
  },
]

export const buildCashInTransitEnglishScheduleData = (data, context) => ({
  ...toEnglishScheduleData(data, context, cashInTransitEnglishRelations),
  generalTemplate: generalTemplateText(context, 'en'),
})
