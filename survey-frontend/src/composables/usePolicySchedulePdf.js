import { computed, nextTick, ref } from 'vue'
import { formatNepaliAmount } from '@/lib/nepaliNumbers'
import { DEFAULT_VAT_RATE, resolveStampDuty, resolveSummaryTotal } from '@/lib/policyPremiumSummary'
import { applyScheduleGroupConditions } from '@/lib/scheduleGroupConditions'
import { toast } from 'vue-sonner'
import { useAlternateScheduleData } from '@/composables/useAlternateScheduleData'
import api from '@/lib/axios'
import {
  buildMotorcycleEnglishScheduleData,
  buildMotorcycleScheduleData,
} from '@/components/underwriting/templates/data/motorcycleScheduleRelations'
import { buildCattleInsuranceScheduleData } from '@/components/underwriting/templates/data/cattleInsuranceScheduleRelations'
import {
  buildBurglaryHouseBreakingEnglishScheduleData,
  buildBurglaryHouseBreakingScheduleData,
} from '@/components/underwriting/templates/data/burglaryHouseBreakingScheduleRelations'
import {
  buildCashInTransitEnglishScheduleData,
  buildCashInTransitScheduleData,
} from '@/components/underwriting/templates/data/cashInTransitScheduleRelations'
import {
  buildMoneyEnglishScheduleData,
  buildMoneyInsuranceScheduleData,
} from '@/components/underwriting/templates/data/moneyInsuranceScheduleRelations'
import {
  buildHouseholdMicroInsuranceEnglishScheduleData,
  buildHouseholdMicroInsuranceScheduleData,
} from '@/components/underwriting/templates/data/householdMicroInsuranceScheduleRelations'
import {
  buildHealthMicroInsuranceScheduleData,
  buildHealthMicroEnglishScheduleData,
} from '@/components/underwriting/templates/data/healthMicroInsuranceScheduleRelations'
import {
  buildPropertyMicroInsuranceEnglishScheduleData,
  buildPropertyMicroInsuranceScheduleData,
} from '@/components/underwriting/templates/data/propertyMicroInsuranceScheduleRelations'
import {
  buildPersonalAccidentMicroInsuranceEnglishScheduleData,
  buildPersonalAccidentMicroInsuranceScheduleData,
} from '@/components/underwriting/templates/data/personalAccidentMicroInsuranceScheduleRelations'
import {
  buildPersonalAccidentEnglishScheduleData,
  buildPersonalAccidentScheduleData,
} from '@/components/underwriting/templates/data/personalAccidentScheduleRelations'
import {
  buildGroupPersonalAccidentEnglishScheduleData,
  buildGroupPersonalAccidentScheduleData,
} from '@/components/underwriting/templates/data/groupPersonalAccidentScheduleRelations'
import {
  buildFidelityGuaranteeNepaliScheduleData,
  buildFidelityGuaranteeScheduleData,
} from '@/components/underwriting/templates/data/fidelityGuaranteeScheduleRelations'
import {
  buildSportEnglishScheduleData,
  buildSportInsuranceScheduleData,
} from '@/components/underwriting/templates/data/sportInsuranceScheduleRelations'
import {
  buildTrekkingInsuranceNepaliScheduleData,
  buildTrekkingInsuranceScheduleData,
} from '@/components/underwriting/templates/data/trekkingInsuranceScheduleRelations'
import { resolveScheduleAgentDoCodes } from '@/components/underwriting/templates/data/agentScheduleIdentity'
import { buildAgricultureEnglishScheduleData } from '@/components/underwriting/templates/data/agricultureEnglishScheduleData'
import {
  buildTravelInsuranceNepaliScheduleData,
  buildTravelInsuranceScheduleData,
} from '@/components/underwriting/templates/data/travelInsuranceScheduleRelations'
import {
  buildProfessionalIndemnityNepaliScheduleData,
  buildProfessionalIndemnityScheduleData,
} from '@/components/underwriting/templates/data/professionalIndemnityScheduleRelations'
import {
  buildBankersBlanketEnglishScheduleData,
  buildBankersBlanketIndemnityScheduleData,
} from '@/components/underwriting/templates/data/bankersBlanketIndemnityScheduleRelations'
import {
  buildDepositorEnglishScheduleData,
  buildDepositorInsuranceScheduleData,
} from '@/components/underwriting/templates/data/depositorInsuranceScheduleRelations'
import {
  buildPublicLiabilityNepaliScheduleData,
  buildPublicLiabilityScheduleData,
} from '@/components/underwriting/templates/data/publicLiabilityScheduleRelations'
import { dynamicEnglishPolicyValue, firstEnglishScheduleValue } from '@/components/underwriting/templates/data/commonEnglishMiscellaneousScheduleRelations'
import { buildGoatInsuranceScheduleData } from '@/components/underwriting/templates/data/goatInsuranceScheduleRelations'
import { buildHorseInsuranceScheduleData } from '@/components/underwriting/templates/data/horseInsuranceScheduleRelations'
import { buildBananaInsuranceScheduleData } from '@/components/underwriting/templates/data/bananaInsuranceScheduleRelations'
import { buildCardamomInsuranceScheduleData } from '@/components/underwriting/templates/data/cardamomInsuranceScheduleRelations'
import { buildFishInsuranceScheduleData } from '@/components/underwriting/templates/data/fishInsuranceScheduleRelations'
import { buildFruitsInsuranceScheduleData } from '@/components/underwriting/templates/data/fruitsInsuranceScheduleRelations'
import { buildMangoFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/mangoFarmingInsuranceScheduleRelations'
import { buildLentilInsuranceScheduleData } from '@/components/underwriting/templates/data/lentilInsuranceScheduleRelations'
import { buildKiwiFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/kiwiFarmingInsuranceScheduleRelations'
import { buildGingerFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/gingerFarmingInsuranceScheduleRelations'
import { buildTeaInsuranceScheduleData } from '@/components/underwriting/templates/data/teaInsuranceScheduleRelations'
import { buildSugarcaneInsuranceScheduleData } from '@/components/underwriting/templates/data/sugarcaneInsuranceScheduleRelations'
import { buildTurmericFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/turmericFarmingInsuranceScheduleRelations'
import { buildLemonFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/lemonFarmingInsuranceScheduleRelations'
import { buildGrasslandInsuranceScheduleData } from '@/components/underwriting/templates/data/grasslandInsuranceScheduleRelations'
import { buildTimurFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/timurFarmingInsuranceScheduleRelations'
import { buildMenthaFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/menthaFarmingInsuranceScheduleRelations'
import { buildWalnutFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/walnutFarmingInsuranceScheduleRelations'
import { buildOrangeFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/orangeFarmingInsuranceScheduleRelations'
import { buildJunarOrangeFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/junarOrangeFarmingInsuranceScheduleRelations'
import { buildDragonFruitFarmingInsuranceScheduleData } from '@/components/underwriting/templates/data/dragonFruitFarmingInsuranceScheduleRelations'
import { buildCoffeeInsuranceScheduleData } from '@/components/underwriting/templates/data/coffeeInsuranceScheduleRelations'
import { buildHoneyBeeInsuranceScheduleData } from '@/components/underwriting/templates/data/honeyBeeInsuranceScheduleRelations'
import { buildMushroomInsuranceScheduleData } from '@/components/underwriting/templates/data/mushroomInsuranceScheduleRelations'
import { buildPaddyInsuranceScheduleData } from '@/components/underwriting/templates/data/paddyInsuranceScheduleRelations'
import { buildPigInsuranceScheduleData } from '@/components/underwriting/templates/data/pigInsuranceScheduleRelations'
import { buildPotatoInsuranceScheduleData } from '@/components/underwriting/templates/data/potatoInsuranceScheduleRelations'
import { buildVegetablesInsuranceScheduleData } from '@/components/underwriting/templates/data/vegetablesInsuranceScheduleRelations'
import { buildSeedProductionInsuranceScheduleData } from '@/components/underwriting/templates/data/seedProductionInsuranceScheduleRelations'
import { buildPoultryInsuranceScheduleData } from '@/components/underwriting/templates/data/poultryInsuranceScheduleRelations'
import { buildOstrichInsuranceScheduleData } from '@/components/underwriting/templates/data/ostrichInsuranceScheduleRelations'
import { buildPheasantKalijInsuranceScheduleData } from '@/components/underwriting/templates/data/pheasantKalijInsuranceScheduleRelations'
import { buildSchedule4Data } from '@/components/underwriting/templates/data/schedule4Relations'
import {
  buildSchedule7Data,
  buildSchedule7EnglishData,
} from '@/components/underwriting/templates/data/schedule7Relations'
import { buildTaxInvoiceData } from '@/components/underwriting/templates/data/taxInvoiceRelations'
import { sanitizeFilenamePart } from '@/lib/policyUtils'
import { useServerPdfGenerator } from '@/composables/useServerPdfGenerator'
import { useDistricts } from '@/composables/useDistricts'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { formatScheduleDay } from '@/lib/dateFormats'
import { buildMarineScheduleData } from '@/components/underwriting/templates/data/marineScheduleRelations'
import {
  buildContractorsAllRiskNepaliScheduleData,
  buildContractorsAllRiskScheduleData,
} from '@/components/underwriting/templates/data/contractorsAllRiskScheduleRelations'
import { buildMiscellaneousAllRiskScheduleData } from '@/components/underwriting/templates/data/miscellaneousAllRiskScheduleRelations'
import {
  buildElectronicEquipmentNepaliScheduleData,
  buildElectronicEquipmentScheduleData,
} from '@/components/underwriting/templates/data/electronicEquipmentScheduleRelations'
import {
  buildMachineryLossOfProfitNepaliScheduleData,
  buildMachineryLossOfProfitScheduleData,
} from '@/components/underwriting/templates/data/machineryLossOfProfitScheduleRelations'
import {
  buildPropertyLossOfProfitNepaliScheduleData,
  buildPropertyLossOfProfitScheduleData,
} from '@/components/underwriting/templates/data/propertyLossOfProfitScheduleRelations'
import {
  buildMachineryInsuranceNepaliScheduleData,
  buildMachineryInsuranceScheduleData,
} from '@/components/underwriting/templates/data/machineryInsuranceScheduleRelations'
import {
  buildContractorsPlantMachineryNepaliScheduleData,
  buildContractorsPlantMachineryScheduleData,
} from '@/components/underwriting/templates/data/contractorsPlantMachineryScheduleRelations'
import {
  buildErectionAllRiskNepaliScheduleData,
  buildErectionAllRiskScheduleData,
} from '@/components/underwriting/templates/data/erectionAllRiskScheduleRelations'
import { warrantyText } from '@/lib/warrantyTemplateText'
import { languageVariantTarget, variantPdfKey } from '@/lib/scheduleLanguage'

const { generateServerPDF } = useServerPdfGenerator()

export function usePolicySchedulePdf(
  policy,
  props,
  activeStep,
  hydrating,
  auth,
  generatePDF,
  motorcycleScheduleRef,
  schedule4Ref,
  schedule6Ref,
  schedule7Ref,
  marineScheduleRef,
  contractorsAllRiskScheduleRef,
  electronicEquipmentScheduleRef,
  machineryLossOfProfitScheduleRef,
  propertyLossOfProfitScheduleRef,
  machineryInsuranceScheduleRef,
  contractorsPlantMachineryScheduleRef,
  erectionAllRiskScheduleRef,
  personalAccidentScheduleRef,
  groupPersonalAccidentScheduleRef,
  fidelityGuaranteeScheduleRef,
  sportInsuranceScheduleRef,
  trekkingInsuranceScheduleRef,
  travelInsuranceScheduleRef,
  professionalIndemnityScheduleRef,
  bankersBlanketIndemnityScheduleRef,
  depositorInsuranceScheduleRef,
  publicLiabilityScheduleRef,
  cashInTransitScheduleRef,
  moneyInsuranceScheduleRef,
  healthMicroInsuranceScheduleRef,
  householdMicroInsuranceScheduleRef,
  propertyMicroInsuranceScheduleRef,
  personalAccidentMicroInsuranceScheduleRef,
  burglaryHouseBreakingScheduleRef,
  cattleScheduleRef,
  goatScheduleRef,
  horseScheduleRef,
  bananaScheduleRef,
  cardamomScheduleRef,
  fishScheduleRef,
  fruitsScheduleRef,
  mangoScheduleRef,
  lentilScheduleRef,
  kiwiScheduleRef,
  gingerScheduleRef,
  teaScheduleRef,
  sugarcaneScheduleRef,
  turmericScheduleRef,
  lemonScheduleRef,
  grasslandScheduleRef,
  timurScheduleRef,
  menthaScheduleRef,
  walnutScheduleRef,
  orangeScheduleRef,
  junarOrangeScheduleRef,
  dragonFruitScheduleRef,
  coffeeScheduleRef,
  honeyBeeScheduleRef,
  mushroomScheduleRef,
  paddyScheduleRef,
  pigScheduleRef,
  potatoScheduleRef,
  poultryScheduleRef,
  ostrichScheduleRef,
  pheasantKalijScheduleRef,
  vegetablesScheduleRef,
  seedProductionScheduleRef,
  taxInvoiceRef,
  selectedProduct,
  productScheduleSettings,
  schedule6Rows,
  clientName,
  productionFields,
  agents,
  banks,
  isPersonalAccidentProduct,
  calculatedRiskRows,
  devOfficers,
) {
  const { districts, load: loadDistricts } = useDistricts()
  const siteSettings = useSiteSettingsStore()
  const scheduleSource = ref(null)
  const scheduleInsurer = (insurer = {}) => ({
    ...insurer,
    signature_url: auth.user?.digital_signature_url || auth.user?.digital_signature,
    code: siteSettings.companyCode || insurer.code,
    company_name: siteSettings.companyName || insurer.company_name || insurer.name,
    name: siteSettings.companyNameNepali || insurer.name_np || insurer.name || siteSettings.companyName,
    name_np: siteSettings.companyNameNepali || insurer.name_np || insurer.name || siteSettings.companyName,
    address: siteSettings.companyAddress || insurer.address,
    address_np: siteSettings.companyAddressNepali || insurer.address_np || insurer.address,
    phone: siteSettings.companyPhone || insurer.phone,
    fax: siteSettings.companyFax || insurer.fax,
    email: siteSettings.companyEmail || insurer.email,
    website: siteSettings.companyWebsite || insurer.website,
    pan: siteSettings.companyPanNo || insurer.pan,
    pan_no: siteSettings.companyPanNo || insurer.pan_no || insurer.pan,
    vat_no: siteSettings.companyVatNo || insurer.vat_no,
  })
  const scheduleSummary = computed(
    () => policy?.policy_summary || scheduleSource.value?.policy_summary || {},
  )
  // Every schedule reads stamp duty and VAT from calculations.*:
  // - stamp_duty: the summary formula's amount, or the Default Stamp Duty setting.
  // - vat_rate / vat_amount: the summary's VAT (classwise VAT setting), or 13%.
  const scheduleCalculations = computed(() => {
    const calculations = scheduleSource.value?.calculation_summary || {}
    const summaryVat = scheduleSummary.value.vat
    const hasSummaryVat = summaryVat && Number.isFinite(Number(summaryVat.rate))
    return {
      ...calculations,
      ...(hasSummaryVat
        ? { vat_rate: Number(summaryVat.rate), vat_amount: summaryVat.amount }
        : { vat_rate: calculations.vat_rate ?? DEFAULT_VAT_RATE }),
      stamp_duty: resolveStampDuty(scheduleSummary.value, siteSettings.defaultStampDuty),
    }
  })
  const scheduleLoading = ref(false)
  const scheduleError = ref('')
  const scheduleTemplateLoadKey = ref('')
  const downloadingSchedule = ref('')

  let scheduleTemplateRequestId = 0
  let scheduleTemplateRequest = null
  let scheduleStepActive = false

  const loadScheduleDistricts = async () => {
    try {
      await loadDistricts(null)
    } catch {
      districts.value = []
    }
  }

  const isScheduleSettingsObject = (settings) =>
    settings && typeof settings === 'object' && !Array.isArray(settings)

  const buildSchedule6Rows = (rows) => {
    if (!Array.isArray(rows) || !rows.length) return []

    const mapped = rows
      .map((row, index) => {
        const isGroup = row.row_type === 'group'
        const isSubtotal = row.row_type === 'subtotal'

        return {
          id: row.field_id || row.field_key || `schedule6-row-${index}`,
          type: isGroup ? 'group' : 'field',
          description: isGroup
            ? row.group_label || row.risk_description || row.description || ''
            : row.risk_description_resolved ||
              row.risk_description ||
              row.description ||
              row.group_label ||
              '',
          englishDescription:
            row.risk_description_resolved_en ||
            row.risk_description_en ||
            row.group_label_en ||
            row.description_en ||
            '',
          amount: isGroup ? '' : (row.premium_amount ?? row.amount ?? row.value ?? ''),
          suffix: row.suffix || row.reference || '',
          total: isSubtotal,
        }
      })
      .filter((row) => row.description || row.type === 'group')
    const letters = ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ए', 'ऐ', 'ओ', 'औ']
    let groupIndex = 0
    mapped.forEach((row, i) => {
      if (row.type === 'group') {
        mapped[i] = { ...row, suffix: letters[groupIndex] ? `${letters[groupIndex]})` : '' }
        groupIndex++
      }
    })

    const lastFieldIndex = mapped.map((row) => row.type).lastIndexOf('field')
    if (lastFieldIndex !== -1) {
      mapped[lastFieldIndex] = { ...mapped[lastFieldIndex], strong: true }
    }

    return mapped
  }

  const scheduleSettingsForPreview = computed(() =>
    isScheduleSettingsObject(scheduleSource.value?.schedule_settings)
      ? scheduleSource.value.schedule_settings
      : {
          policy_form_fields: productScheduleSettings.policy_form_fields,
          schedule4_notes: productScheduleSettings.schedule4_notes,
          schedule6_notes: productScheduleSettings.schedule6_notes,
        },
  )

  // The print frame requests the schedule early, alongside the policy itself.
  let prefetched = null
  const scheduleParams = (departmentId, productId, documentNo) => ({
    client_id: props.clientId,
    department_id: departmentId,
    product_id: productId,
    document_no: documentNo || undefined,
  })
  function prefetchScheduleTemplateData(documentNo) {
    const params = scheduleParams(policy.department_id, policy.product_id, documentNo)
    const request = api.get('/api/policies/template-data', { params })
    request.catch(() => {}) // reported by loadScheduleTemplateData
    prefetched = { key: JSON.stringify(params), request }
  }

  async function loadScheduleTemplateData(scope = {}, force = false) {
    if (!props.clientId) {
      scheduleSource.value = null
      scheduleError.value = 'A customer is required to load the schedule form.'
      scheduleTemplateLoadKey.value = ''
      return
    }

    const departmentId = scope.department_id || policy.department_id || ''
    const productId = scope.product_id || policy.product_id || ''

    if (!departmentId || !productId) {
      scheduleSource.value = null
      scheduleError.value = ''
      scheduleTemplateLoadKey.value = ''
      scheduleLoading.value = activeStep.value === 4 || activeStep.value === 5
      return
    }

    const documentNo = String(policy.document_no || '').trim()
    const nextKey = `${props.clientId}:${departmentId}:${productId}:${documentNo}`
    if (!force && scheduleTemplateLoadKey.value === nextKey && scheduleSource.value) return
    if (scheduleTemplateRequest?.key === nextKey) return scheduleTemplateRequest.promise

    scheduleTemplateLoadKey.value = nextKey
    scheduleLoading.value = true
    scheduleError.value = ''

    const requestId = ++scheduleTemplateRequestId
    const promise = (async () => {
      try {
        const params = scheduleParams(departmentId, productId, documentNo)
        const early = prefetched?.key === JSON.stringify(params) ? prefetched.request : null
        if (early) prefetched = null // used once
        const { data } = await (early || api.get('/api/policies/template-data', { params }))
        if (requestId !== scheduleTemplateRequestId) return
        const policyData = data.policy_data || {}
        const insuredKyc = data.client?.kyc_detail || {}
        const careOfKyc = data.care_of_client?.kyc_detail || {}
        const bankFinanceKyc = data.bank_finance_client?.kyc_detail || {}
        const kycHonourValue = (kyc, language) => {
          const honour = kyc?.honour
          if (honour && typeof honour === 'object') {
            return language === 'np' ? honour.value_np || honour.value_en || '' : honour.value_en || ''
          }
          return typeof honour === 'string' ? honour : ''
        }
        policyData.honour_name_english = kycHonourValue(insuredKyc, 'en') || policyData.honour_name_english || ''
        policyData.honour = kycHonourValue(insuredKyc, 'np') || policyData.honour || ''
        policyData.care_of_name_en = careOfKyc.name_en || data.care_of_client?.c_name || policyData.care_of_name_en || ''
        policyData.care_of_name_np = careOfKyc.name_np || policyData.care_of_name_np || ''
        policyData.care_of_honour = kycHonourValue(careOfKyc, 'en') || data.care_of_client?.kyc_honour || policyData.care_of_honour || ''
        policyData.care_of_honour_np = careOfKyc.honour_np || kycHonourValue(careOfKyc, 'np') || policyData.care_of_honour_np || ''
        policyData.bank_finance_name_en = bankFinanceKyc.name_en || data.bank_finance_client?.c_name || policyData.bank_finance_name_en || ''
        policyData.bank_finance_name_np = bankFinanceKyc.name_np || policyData.bank_finance_name_np || ''
        policyData.bank_finance_honour = kycHonourValue(bankFinanceKyc, 'en') || data.bank_finance_client?.kyc_honour || policyData.bank_finance_honour || ''
        policyData.bank_finance_honour_np = bankFinanceKyc.honour_np || kycHonourValue(bankFinanceKyc, 'np') || policyData.bank_finance_honour_np || ''
        data.risk_premium = applyScheduleGroupConditions(data.risk_premium, policyData)
        data.calculation_result = applyScheduleGroupConditions(data.calculation_result, policyData)
        scheduleSource.value = {
          ...data,
          insurer: scheduleInsurer(data.insurer),
        }
        const scheduleRows =
          Array.isArray(data.risk_premium) && data.risk_premium.length
            ? data.risk_premium
            : data.calculation_result
        schedule6Rows.value = buildSchedule6Rows(scheduleRows)
      } catch (error) {
        if (requestId !== scheduleTemplateRequestId) return
        scheduleSource.value = null
        scheduleError.value = error.response?.data?.message || 'Failed to load schedule data.'
      } finally {
        if (requestId === scheduleTemplateRequestId) scheduleLoading.value = false
        if (scheduleTemplateRequest?.key === nextKey) scheduleTemplateRequest = null
      }
    })()
    scheduleTemplateRequest = { key: nextKey, promise }
    return promise
  }

  async function syncScheduleTemplateData(force = false) {
    const isScheduleOrInvoiceStep = [5, 6].includes(activeStep.value)
    if (!isScheduleOrInvoiceStep) {
      scheduleStepActive = false
      return
    }
    if (hydrating.value) return
    if (!policy.department_id || !policy.product_id) return
    force = force || !scheduleStepActive
    scheduleStepActive = true
    const tasks = [
      loadScheduleTemplateData(
        {
          department_id: policy.department_id,
          product_id: policy.product_id,
        },
        force,
      ),
    ]
    if (isPersonalAccidentProduct?.value) tasks.push(loadScheduleDistricts())
    else districts.value = []
    await Promise.all(tasks)
  }

  const schedulePdfTargets = {
    publicLiability: {
      serverPdf: true,
      ref: publicLiabilityScheduleRef,
      selectors: ['.public-liability-schedule'],
      filename: 'Public_Liability_Insurance_Schedule',
      label: 'Public Liability Insurance Schedule',
    },
    productLiability: {
      serverPdf: true,
      ref: publicLiabilityScheduleRef,
      selectors: ['.product-liability-schedule'],
      filename: 'Product_Liability_Insurance_Schedule',
      label: 'Product Liability Insurance Schedule',
    },
    depositorInsurance: {
      serverPdf: true,
      ref: depositorInsuranceScheduleRef,
      selectors: ['.depositor-insurance-schedule'],
      filename: 'Depositor_Insurance_Policy',
      label: 'Depositor Insurance Policy',
    },
    bankersBlanketIndemnity: {
      serverPdf: true,
      ref: bankersBlanketIndemnityScheduleRef,
      selectors: ['.bankers-blanket-schedule'],
      filename: 'Bankers_Blanket_Indemnity_Insurance_Policy',
      label: 'Bankers Blanket Indemnity Insurance Policy',
    },
    professionalIndemnity: {
      serverPdf: true,
      ref: professionalIndemnityScheduleRef,
      selectors: ['.professional-indemnity-schedule'],
      filename: 'Professional_Indemnity_Insurance_Policy',
      label: 'Professional Indemnity Insurance Policy',
    },
    travelInsurance: {
      serverPdf: true,
      ref: travelInsuranceScheduleRef,
      selectors: ['.travel-insurance-schedule'],
      filename: 'Travel_Insurance_Policy_Schedule',
      label: 'Travel Insurance Policy Schedule',
    },
    trekkingInsurance: {
      serverPdf: true,
      ref: trekkingInsuranceScheduleRef,
      selectors: ['.trekking-insurance-schedule'],
      filename: 'Trekking_And_Expedition_Policy_Schedule',
      label: 'Trekking and Expedition Policy Schedule',
    },
    sportInsurance: {
      serverPdf: true,
      ref: sportInsuranceScheduleRef,
      selectors: ['.sport-insurance-schedule'],
      filename: 'Sport_Insurance_Schedule',
      label: 'Sport Insurance Schedule',
    },
    fidelityGuarantee: {
      ref: fidelityGuaranteeScheduleRef,
      selectors: ['.fidelity-guarantee-schedule'],
      filename: 'Fidelity_Guarantee_Insurance_Schedule',
      label: 'Fidelity Guarantee Insurance Schedule',
    },
    personalAccident: {
      serverPdf: true,
      ref: personalAccidentScheduleRef,
      selectors: ['.personal-accident-schedule'],
      filename: 'Personal_Accident_Insurance_Schedule',
      label: 'Personal Accident Insurance Schedule',
    },
    groupPersonalAccident: {
      serverPdf: true,
      ref: groupPersonalAccidentScheduleRef,
      selectors: ['.group-personal-accident-schedule'],
      filename: 'Group_Personal_Accident_Insurance_Schedule',
      label: 'Group Personal Accident Insurance Schedule',
    },
    cashInTransit: {
      serverPdf: true,
      ref: cashInTransitScheduleRef,
      selectors: ['.cash-in-transit-schedule'],
      filename: 'Cash_In_Transit_Insurance_Schedule',
      label: 'Cash in Transit Insurance Schedule',
    },
    moneyInsurance: {
      serverPdf: true,
      ref: moneyInsuranceScheduleRef,
      selectors: ['.money-insurance-schedule'],
      filename: 'Money_Insurance_Policy_Schedule',
      label: 'Money Insurance Policy Schedule',
    },
    healthMicroInsurance: {
      ref: healthMicroInsuranceScheduleRef,
      selectors: ['.health-micro-schedule'],
      filename: 'Health_Micro_Insurance_Policy_Schedule',
      label: 'Health Micro Insurance Policy Schedule',
    },
    householdMicroInsurance: {
      ref: householdMicroInsuranceScheduleRef,
      selectors: ['.household-micro-insurance-schedule'],
      filename: 'Household_Micro_Insurance_Policy_Schedule',
      label: 'Household Micro Insurance Policy Schedule',
    },
    propertyMicroInsurance: {
      ref: propertyMicroInsuranceScheduleRef,
      selectors: ['.household-micro-insurance-schedule'],
      filename: 'Property_Micro_Insurance_Policy_Schedule',
      label: 'Property Micro Insurance Policy Schedule',
    },
    personalAccidentMicroInsurance: {
      ref: personalAccidentMicroInsuranceScheduleRef,
      selectors: ['.personal-accident-micro-insurance-schedule'],
      filename: 'Personal_Accident_Micro_Insurance_Policy_Schedule',
      label: 'Personal Accident Micro Insurance Policy Schedule',
    },
    burglaryHouseBreaking: {
      serverPdf: true,
      ref: burglaryHouseBreakingScheduleRef,
      selectors: ['.burglary-house-breaking-schedule'],
      filename: 'Burglary_House_Breaking_Insurance_Schedule',
      label: 'Burglary & House Breaking Insurance Schedule',
    },
    goat: {
      serverPdf: true,
      ref: goatScheduleRef,
      selectors: ['.goat-insurance-schedule'],
      filename: 'Goat_Insurance_Schedule',
      label: 'Goat Insurance Schedule',
    },
    horse: {
      ref: horseScheduleRef,
      selectors: ['.horse-insurance-schedule'],
      filename: 'Horse_Insurance_Schedule',
      label: 'Horse Insurance Schedule',
    },
    cattle: {
      serverPdf: true,
      ref: cattleScheduleRef,
      selectors: ['.cattle-insurance-schedule'],
      filename: 'Cattle_Insurance_Schedule',
      label: 'Cattle Insurance Schedule',
    },
    banana: {
      serverPdf: true,
      ref: bananaScheduleRef,
      selectors: ['.banana-insurance-schedule'],
      filename: 'Banana_Insurance_Schedule',
      label: 'Banana Insurance Schedule',
    },
    cardamom: {
      serverPdf: true,
      ref: cardamomScheduleRef,
      selectors: ['.cardamom-insurance-schedule'],
      filename: 'Cardamom_Insurance_Schedule',
      label: 'Cardamom Insurance Schedule',
    },
    fish: {
      serverPdf: true,
      ref: fishScheduleRef,
      selectors: ['.fish-insurance-schedule'],
      filename: 'Fish_Insurance_Schedule',
      label: 'Fish Insurance Schedule',
    },
    fruits: {
      serverPdf: true,
      ref: fruitsScheduleRef,
      selectors: ['.fruits-insurance-schedule'],
      filename: 'Fruits_Insurance_Schedule',
      label: 'Fruits Insurance Schedule',
    },
    mango: {
      ref: mangoScheduleRef,
      selectors: ['.mango-farming-insurance-schedule'],
      filename: 'Mango_Farming_Insurance_Schedule',
      label: 'Mango Farming Insurance Schedule',
    },
    lentil: {
      ref: lentilScheduleRef,
      selectors: ['.lentil-insurance-schedule'],
      filename: 'Lentil_Insurance_Schedule',
      label: 'Lentil Insurance Schedule',
    },
    kiwi: {
      ref: kiwiScheduleRef,
      selectors: ['.kiwi-farming-insurance-schedule'],
      filename: 'Kiwi_Farming_Insurance_Schedule',
      label: 'Kiwi Farming Insurance Schedule',
    },
    ginger: {
      ref: gingerScheduleRef,
      selectors: ['.ginger-farming-insurance-schedule'],
      filename: 'Ginger_Farming_Insurance_Schedule',
      label: 'Ginger Farming Insurance Schedule',
    },
    tea: {
      ref: teaScheduleRef,
      selectors: ['.tea-insurance-schedule'],
      filename: 'Tea_Insurance_Schedule',
      label: 'Tea Insurance Schedule',
    },
    sugarcane: {
      ref: sugarcaneScheduleRef,
      selectors: ['.sugarcane-insurance-schedule'],
      filename: 'Sugarcane_Insurance_Schedule',
      label: 'Sugarcane Insurance Schedule',
    },
    turmeric: {
      ref: turmericScheduleRef,
      selectors: ['.turmeric-farming-insurance-schedule'],
      filename: 'Turmeric_Farming_Insurance_Schedule',
      label: 'Turmeric Farming Insurance Schedule',
    },
    lemon: {
      ref: lemonScheduleRef,
      selectors: ['.lemon-farming-insurance-schedule'],
      filename: 'Lemon_Farming_Insurance_Schedule',
      label: 'Lemon Farming Insurance Schedule',
    },
    grassland: {
      ref: grasslandScheduleRef,
      selectors: ['.grassland-insurance-schedule'],
      filename: 'Grassland_Insurance_Schedule',
      label: 'Grassland Insurance Schedule',
    },
    timur: {
      ref: timurScheduleRef,
      selectors: ['.timur-farming-insurance-schedule'],
      filename: 'Timur_Farming_Insurance_Schedule',
      label: 'Timur Farming Insurance Schedule',
    },
    mentha: {
      ref: menthaScheduleRef,
      selectors: ['.mentha-farming-insurance-schedule'],
      filename: 'Mentha_Farming_Insurance_Schedule',
      label: 'Mentha Farming Insurance Schedule',
    },
    walnut: {
      ref: walnutScheduleRef,
      selectors: ['.walnut-farming-insurance-schedule'],
      filename: 'Walnut_Farming_Insurance_Schedule',
      label: 'Walnut Farming Insurance Schedule',
    },
    orange: {
      ref: orangeScheduleRef,
      selectors: ['.orange-farming-insurance-schedule'],
      filename: 'Orange_Farming_Insurance_Schedule',
      label: 'Orange Farming Insurance Schedule',
    },
    junarOrange: {
      ref: junarOrangeScheduleRef,
      selectors: ['.junar-orange-farming-insurance-schedule'],
      filename: 'Junar_Orange_Farming_Insurance_Schedule',
      label: 'Junar Orange Farming Insurance Schedule',
    },
    dragonFruit: {
      ref: dragonFruitScheduleRef,
      selectors: ['.dragon-fruit-farming-insurance-schedule'],
      filename: 'Dragon_Fruit_Farming_Insurance_Schedule',
      label: 'Dragon Fruit Farming Insurance Schedule',
    },
    coffee: {
      serverPdf: true,
      ref: coffeeScheduleRef,
      selectors: ['.coffee-insurance-schedule'],
      filename: 'Coffee_Insurance_Schedule',
      label: 'Coffee Insurance Schedule',
    },
    honeyBee: {
      serverPdf: true,
      ref: honeyBeeScheduleRef,
      selectors: ['.honey-bee-insurance-schedule'],
      filename: 'Honey_Bee_Insurance_Schedule',
      label: 'Honey Bee Insurance Schedule',
    },
    mushroom: {
      serverPdf: true,
      ref: mushroomScheduleRef,
      selectors: ['.mushroom-insurance-schedule'],
      filename: 'Mushroom_Insurance_Schedule',
      label: 'Mushroom Insurance Schedule',
    },
    paddy: {
      serverPdf: true,
      ref: paddyScheduleRef,
      selectors: ['.paddy-insurance-schedule'],
      filename: 'Paddy_Insurance_Schedule',
      label: 'Paddy Insurance Schedule',
    },
    pig: {
      serverPdf: true,
      ref: pigScheduleRef,
      selectors: ['.pig-insurance-schedule'],
      filename: 'Pig_Insurance_Schedule',
      label: 'Pig Insurance Schedule',
    },
    potato: {
      serverPdf: true,
      ref: potatoScheduleRef,
      selectors: ['.potato-insurance-schedule'],
      filename: 'Potato_Insurance_Schedule',
      label: 'Potato Insurance Schedule',
    },
    vegetables: {
      serverPdf: true,
      ref: vegetablesScheduleRef,
      selectors: ['.vegetables-insurance-schedule'],
      filename: 'Vegetables_Insurance_Schedule',
      label: 'Vegetables Insurance Schedule',
    },
    seedProduction: {
      serverPdf: true,
      ref: seedProductionScheduleRef,
      selectors: ['.seed-production-insurance-schedule'],
      filename: 'Seed_Production_Insurance_Schedule',
      label: 'Seed Production Insurance Schedule',
    },
    poultry: {
      serverPdf: true,
      ref: poultryScheduleRef,
      selectors: ['.poultry-insurance-schedule'],
      filename: 'Poultry_Insurance_Schedule',
      label: 'Poultry Insurance Schedule',
    },
    ostrich: {
      serverPdf: true,
      ref: ostrichScheduleRef,
      selectors: ['.ostrich-insurance-schedule'],
      filename: 'Ostrich_Insurance_Schedule',
      label: 'Ostrich Insurance Schedule',
    },
    pheasantKalij: {
      ref: pheasantKalijScheduleRef,
      selectors: ['.pheasant-kalij-insurance-schedule'],
      filename: 'Pheasant_Kalij_Insurance_Schedule',
      label: 'Pheasant Kalij Insurance Schedule',
    },
    marine: {
      serverPdf: true,
      ref: marineScheduleRef,
      selectors: ['.marine-schedule'],
      filename: 'Marine_Insurance_Schedule',
      label: 'Marine Insurance Schedule',
    },
    marineEndorsement: {
      serverPdf: true,
      ref: marineScheduleRef,
      // English endorsement schedule, used by every class.
      selectors: ['.marine-endorsement'],
      filename: 'Endorsement_Schedule_English',
      label: 'Endorsement Schedule (English)',
    },
    ownershipTransferEnglish: {
      serverPdf: true,
      ref: marineScheduleRef,
      selectors: ['.transfer-endorsement-en'],
      filename: 'Ownership_Transfer_Schedule_English',
      label: 'Ownership Transfer Schedule (English)',
    },
    contractorsAllRisk: {
      serverPdf: true,
      ref: contractorsAllRiskScheduleRef,
      selectors: ['.contractors-all-risk-schedule'],
      filename: 'Contractors_All_Risk_Insurance_Schedule',
      label: 'Contractors All Risk Insurance Schedule',
    },
    miscellaneousAllRisk: {
      serverPdf: true,
      ref: contractorsAllRiskScheduleRef,
      selectors: ['.misc-all-risk-schedule'],
      filename: 'Miscellaneous_All_Risk_Insurance_Schedule',
      label: 'Miscellaneous All Risk Insurance Schedule',
    },
    electronicEquipment: {
      serverPdf: true,
      ref: electronicEquipmentScheduleRef,
      selectors: ['.electronic-equipment-schedule'],
      filename: 'Electronic_Equipment_Insurance_Schedule',
      label: 'Electronic Equipment Insurance Schedule',
    },
    machineryLossOfProfit: {
      serverPdf: true,
      ref: machineryLossOfProfitScheduleRef,
      selectors: ['.machinery-loss-profit-schedule'],
      filename: 'Machinery_Loss_Of_Profit_Insurance_Schedule',
      label: 'Machinery Loss of Profit Insurance Schedule',
    },
    propertyLossOfProfit: {
      serverPdf: true,
      ref: propertyLossOfProfitScheduleRef,
      selectors: ['.property-loss-profit-schedule'],
      filename: 'Property_Loss_Of_Profit_Insurance_Schedule',
      label: 'Property Loss of Profit Insurance Schedule',
    },
    machineryInsurance: {
      serverPdf: true,
      ref: machineryInsuranceScheduleRef,
      selectors: ['.machinery-insurance-schedule'],
      filename: 'Machinery_Insurance_Schedule',
      label: 'Machinery Insurance Schedule',
    },
    contractorsPlantMachinery: {
      serverPdf: true,
      ref: contractorsPlantMachineryScheduleRef,
      selectors: ['.contractors-plant-machinery-schedule'],
      filename: 'Contractors_Plant_And_Machinery_Insurance_Schedule',
      label: 'Contractors Plant & Machinery Insurance Schedule',
    },
    erectionAllRisk: {
      serverPdf: true,
      ref: erectionAllRiskScheduleRef,
      selectors: ['.erection-all-risk-schedule'],
      filename: 'Erection_All_Risk_Insurance_Schedule',
      label: 'Erection All Risk Insurance Schedule',
    },
    motorcycle: {
      ref: motorcycleScheduleRef,
      selectors: ['.motorcycle-schedule'],
      // No trimWhitespace: the capture is already a full A4 page and trimming
      // stretched the content edge-to-edge, losing the schedule's own margins.
      filename: 'Motorcycle_Schedule',
      label: 'Motorcycle Schedule',
    },
    endorsement: {
      ref: motorcycleScheduleRef,
      selectors: ['.endorsement-schedule'],
      filename: 'Endorsement_Schedule',
      label: 'Endorsement Schedule',
    },
    schedule4: {
      ref: schedule4Ref,
      selectors: ['.document-section'],
      pageClasses: ['schedule-four'],
      filename: 'Schedule_4',
      label: 'Schedule 4',
    },
    schedule6: {
      ref: schedule6Ref,
      selectors: ['.schedule-six-page'],
      pageClasses: ['schedule-six'],
      filename: 'Schedule_6',
      label: 'Schedule 6',
    },
    schedule7: {
      serverPdf: true,
      ref: schedule7Ref,
      selectors: ['.schedule-page'],
      pageClasses: ['schedule-seven-page'],
      filename: 'Schedule_7',
      label: 'Schedule 7',
    },
  }

  const registerLanguageVariant = (baseKey, language) => {
    const base = schedulePdfTargets[baseKey]
    if (!base) throw new Error(`registerLanguageVariant: unknown base PDF target "${baseKey}"`)
    const nativeLanguage = language === 'en' ? 'ne' : 'en'
    schedulePdfTargets[variantPdfKey(baseKey, language, nativeLanguage)] = languageVariantTarget(base, language)
  }

  // Language variants
  registerLanguageVariant('healthMicroInsurance', 'en')
  registerLanguageVariant('motorcycle', 'en')
  registerLanguageVariant('moneyInsurance', 'en')
  registerLanguageVariant('cashInTransit', 'en')
  registerLanguageVariant('burglaryHouseBreaking', 'en')
  registerLanguageVariant('depositorInsurance', 'en')
  registerLanguageVariant('bankersBlanketIndemnity', 'en')
  registerLanguageVariant('personalAccident', 'en')
  registerLanguageVariant('sportInsurance', 'en')
  registerLanguageVariant('groupPersonalAccident', 'en')
  registerLanguageVariant('personalAccidentMicroInsurance', 'en')
  registerLanguageVariant('householdMicroInsurance', 'en')
  registerLanguageVariant('propertyMicroInsurance', 'en')
  registerLanguageVariant('travelInsurance', 'ne')
  registerLanguageVariant('trekkingInsurance', 'ne')
  registerLanguageVariant('professionalIndemnity', 'ne')
  registerLanguageVariant('publicLiability', 'ne')
  registerLanguageVariant('productLiability', 'ne')
  registerLanguageVariant('fidelityGuarantee', 'ne')
  registerLanguageVariant('schedule7', 'en')
  registerLanguageVariant('schedule6', 'en')
  registerLanguageVariant('contractorsAllRisk', 'ne')
  registerLanguageVariant('miscellaneousAllRisk', 'ne')
  registerLanguageVariant('electronicEquipment', 'ne')
  registerLanguageVariant('machineryInsurance', 'ne')
  registerLanguageVariant('machineryLossOfProfit', 'ne')
  registerLanguageVariant('propertyLossOfProfit', 'ne')
  registerLanguageVariant('contractorsPlantMachinery', 'ne')
  registerLanguageVariant('erectionAllRisk', 'ne')
  ;[
    'banana',
    'cardamom',
    'coffee',
    'dragonFruit',
    'fish',
    'fruits',
    'ginger',
    'goat',
    'grassland',
    'honeyBee',
    'horse',
    'junarOrange',
    'kiwi',
    'lemon',
    'lentil',
    'mango',
    'mentha',
    'mushroom',
    'orange',
    'ostrich',
    'paddy',
    'pheasantKalij',
    'pig',
    'potato',
    'poultry',
    'seedProduction',
    'sugarcane',
    'tea',
    'timur',
    'turmeric',
    'vegetables',
    'walnut',
    'cattle',
  ].forEach((key) => registerLanguageVariant(key, 'en'))

  const invoicePdfTarget = {
    ref: taxInvoiceRef,
    selectors: ['.tax-invoice', '.payment-receipt'],
    pageClasses: ['tax-invoice-page', 'payment-receipt-page'],
    filename: 'Tax_Invoice',
    label: 'Tax Invoice',
    pdfOptions: { trimWhitespace: { paddingMm: 2 }, pageMarginMm: 12.7 },
  }

  const buildScheduleFilename = (target) => {
    const sourceClient = scheduleSource.value?.client || {}
    const clientName = sanitizeFilenamePart(
      props.clientName || sourceClient.c_name || sourceClient.name,
      'Customer',
    )
    const date = new Date().toISOString().split('T')[0]
    return `${clientName}_${target.filename}_${date}.pdf`
  }

  const printedByName = computed(() => auth.user?.name || auth.user?.company_name || 'Unknown')

  const printedOnText = () => {
    const now = new Date()
    const pad = (value) => String(value).padStart(2, '0')
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`
  }

  const schedulePdfFooterOptions = () => ({
    footer: {
      leftText: `Printed By: ${printedByName.value}`,
      rightText: `Printed On: ${printedOnText()}`,
    },
  })

  const markSchedulePdfPages = (target) => {
    const container = target.ref.value
    if (!container) return null

    const addedClasses = []
    const pages = target.selectors.flatMap((selector) =>
      Array.from(container.querySelectorAll(selector)),
    )
    const temporaryClasses = ['report-page', ...(target.pageClasses || [])]

    pages.forEach((page) => {
      temporaryClasses.forEach((className) => {
        if (!page.classList.contains(className)) {
          page.classList.add(className)
          addedClasses.push([page, className])
        }
      })
    })

    return {
      pageCount: pages.length,
      cleanup: () => addedClasses.forEach(([page, className]) => page.classList.remove(className)),
    }
  }

  const downloadSchedulePdf = async (key) => {
    const target = schedulePdfTargets[key]
    if (!target || downloadingSchedule.value) return
    await nextTick()

    if (target.serverPdf) {
      const container = target.ref.value
      if (!container) {
        toast.error(`${target.label} preview is not ready for PDF download.`)
        return
      }
      downloadingSchedule.value = key
      try {
        const filename = buildScheduleFilename(target)
        await generateServerPDF(container, filename, {
          openInNewTab: true,
          endpoint: '/api/pdf/generate',
        })
        toast.success(`${target.label} PDF generated successfully.`)
      } catch (error) {
        console.error(`Failed to generate ${target.label} PDF:`, error)
        toast.error(`Failed to generate ${target.label} PDF: ${error.message || 'unknown error'}`)
      } finally {
        downloadingSchedule.value = ''
      }
      return
    }

    const markedPages = markSchedulePdfPages(target)
    if (!markedPages?.pageCount) {
      toast.error(`${target.label} preview is not ready for PDF download.`)
      return
    }
    downloadingSchedule.value = key
    try {
      await generatePDF(target.ref.value, buildScheduleFilename(target), {
        // No new tab: it would hide this one, which pauses rendering until the user returns.
        ...target.pdfOptions,
        ...schedulePdfFooterOptions(),
      })
      toast.success(`${target.label} PDF generated successfully.`)
    } catch (error) {
      console.error(`Failed to generate ${target.label} PDF:`, error)
      toast.error(`Failed to generate ${target.label} PDF: ${error.message || 'unknown error'}`)
    } finally {
      markedPages.cleanup()
      downloadingSchedule.value = ''
    }
  }

  const buildInvoiceFilename = () => {
    const sourceClient = scheduleSource.value?.client || {}
    const clientName = sanitizeFilenamePart(
      props.clientName || sourceClient.c_name || sourceClient.name,
      'Customer',
    )
    const date = new Date().toISOString().split('T')[0]
    return `${clientName}_${invoicePdfTarget.filename}_${date}.pdf`
  }

  const downloadInvoicePdf = async () => {
    const markedPages = markSchedulePdfPages(invoicePdfTarget)
    if (!markedPages?.pageCount) {
      toast.error(`${invoicePdfTarget.label} preview is not ready for PDF download.`)
      return
    }

    try {
      await generatePDF(invoicePdfTarget.ref.value, buildInvoiceFilename(), {
        ...invoicePdfTarget.pdfOptions,
        ...schedulePdfFooterOptions(),
      })
      toast.success(`${invoicePdfTarget.label} PDF generated successfully.`)
    } catch (error) {
      console.error(`Failed to generate ${invoicePdfTarget.label} PDF:`, error)
      toast.error(
        `Failed to generate ${invoicePdfTarget.label} PDF: ${error.message || 'unknown error'}`,
      )
    } finally {
      markedPages?.cleanup()
    }
  }

  const motorScheduleContext = computed(() => ({
    policy: scheduleSource.value?.policy_data || {},
    careOfClient: scheduleSource.value?.care_of_client || {},
    careOfBranch: scheduleSource.value?.care_of_branch || {},
    premiumCollection: scheduleSource.value?.premium_collection || null,
    taxInvoice: scheduleSource.value?.tax_invoice || null,
    riskPremium: scheduleSource.value?.risk_premium || [],
    warranties: scheduleSource.value?.warranties || {},
    client: scheduleSource.value?.client || {},
    proposerClient: scheduleSource.value?.proposer_client || {},
    clientName: clientName || props.clientName,
    calculations: scheduleCalculations.value,
    scheduleRows: schedule6Rows.value,
    scheduleFormFields: scheduleSettingsForPreview.value.policy_form_fields,
    product: selectedProduct.value,
    agents: agents.value,
    banks: banks.value,
  }))

  const motorcycleScheduleData = computed(() => {
    const data = buildMotorcycleScheduleData(motorScheduleContext.value)
    const summary = scheduleSummary.value
    const amountFromSummary = (value) => {
      if (value === null || value === undefined || value === '') return null
      const amount = Number(String(value).replace(/,/g, ''))
      return Number.isFinite(amount) ? amount : null
    }
    const stampDuty = resolveStampDuty(summary, siteSettings.defaultStampDuty)
    const vatAmount = amountFromSummary(summary.vat?.amount)
    const totalPremium = resolveSummaryTotal(summary, siteSettings.defaultStampDuty)

    // Issued only once the tax invoice is generated; endorsement bill numbers fall back to the debit note.
    data.taxInvoiceNo = scheduleSource.value?.tax_invoice?.invoice_no || ''
    data.ticketFee = formatNepaliAmount(stampDuty)
    if (vatAmount !== null) data.vatAmount = formatNepaliAmount(vatAmount)
    if (totalPremium !== null) data.totalPremium = formatNepaliAmount(totalPremium)

    return data
  })

  const cattleScheduleData = computed(() =>
    buildCattleInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const burglaryHouseBreakingScheduleData = computed(() =>
    buildBurglaryHouseBreakingScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      warranties: scheduleSource.value?.warranties || {},
      defaultStampDuty: siteSettings.defaultStampDuty,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const cashInTransitScheduleData = computed(() =>
    buildCashInTransitScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      warranties: scheduleSource.value?.warranties || {},
      defaultStampDuty: siteSettings.defaultStampDuty,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const scheduleContext = computed(() => ({
    policy: scheduleSource.value?.policy_data || policy,
    calculationData: scheduleSource.value?.calculation_result || [],
    riskPremium: scheduleSource.value?.risk_premium || [],
    calculations: scheduleCalculations.value,
    client: scheduleSource.value?.client || {},
    proposerClient: scheduleSource.value?.proposer_client || {},
    insurer: scheduleSource.value?.insurer || {},
    agents: agents.value,
    developmentOfficers: devOfficers?.value || [],
    warranties: scheduleSource.value?.warranties || {},
    defaultStampDuty: siteSettings.defaultStampDuty,
    productionFields:
      scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
  }))

  const moneyInsuranceScheduleData = computed(() =>
    buildMoneyInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      developmentOfficers: devOfficers?.value || [],
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const householdMicroInsuranceScheduleData = computed(() => {
    const savedPolicy = scheduleSource.value?.policy_data || {}
    const mergedPolicy = { ...policy, ...savedPolicy }
    mergedPolicy.risk_start_time = savedPolicy.risk_start_time || policy?.risk_start_time || ''
    mergedPolicy.policy_period_from_time =
      savedPolicy.policy_period_from_time || policy?.policy_period_from_time || ''

    return buildHouseholdMicroInsuranceScheduleData({
      policy: mergedPolicy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      developmentOfficers: devOfficers?.value || [],
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    })
  })

  const healthMicroInsuranceScheduleData = computed(() =>
    buildHealthMicroInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      developmentOfficers: devOfficers?.value || [],
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const propertyMicroInsuranceScheduleData = computed(() =>
    buildPropertyMicroInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const personalAccidentMicroInsuranceScheduleData = computed(() =>
    buildPersonalAccidentMicroInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const personalAccidentScheduleContext = computed(() => ({
    policy: scheduleSource.value?.policy_data || policy,
    calculationData: scheduleSource.value?.calculation_result || [],
    riskPremium: scheduleSource.value?.risk_premium || [],
    calculations: scheduleCalculations.value,
    client: scheduleSource.value?.client || {},
    proposerClient: scheduleSource.value?.proposer_client || {},
    insurer: scheduleSource.value?.insurer || {},
    agents: agents.value,
    districts: districts.value,
    productionFields:
      scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
  }))

  const personalAccidentScheduleData = computed(() =>
    buildPersonalAccidentScheduleData(personalAccidentScheduleContext.value),
  )

  const groupPersonalAccidentScheduleContext = computed(() => ({
    policy: scheduleSource.value?.policy_data || policy,
    calculationData: scheduleSource.value?.calculation_result || [],
    riskPremium: scheduleSource.value?.risk_premium || [],
    calculations: scheduleCalculations.value,
    client: scheduleSource.value?.client || {},
    proposerClient: scheduleSource.value?.proposer_client || {},
    insurer: scheduleSource.value?.insurer || {},
    agents: agents.value,
    productionFields:
      scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
  }))

  const groupPersonalAccidentScheduleData = computed(() =>
    buildGroupPersonalAccidentScheduleData(groupPersonalAccidentScheduleContext.value),
  )

  const fidelityGuaranteeScheduleData = computed(() =>
    buildFidelityGuaranteeScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const sportInsuranceScheduleContext = computed(() => ({
    policy: scheduleSource.value?.policy_data || policy,
    calculationData: scheduleSource.value?.calculation_result || [],
    riskPremium: scheduleSource.value?.risk_premium || [],
    calculations: scheduleCalculations.value,
    client: scheduleSource.value?.client || {},
    proposerClient: scheduleSource.value?.proposer_client || {},
    insurer: scheduleSource.value?.insurer || {},
    agents: agents.value,
    productionFields:
      scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
  }))

  const sportInsuranceScheduleData = computed(() =>
    buildSportInsuranceScheduleData(sportInsuranceScheduleContext.value),
  )

  const trekkingInsuranceScheduleData = computed(() =>
    buildTrekkingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const travelInsuranceScheduleData = computed(() =>
    buildTravelInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      policySummary: scheduleSource.value?.policy_summary || {},
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      developmentOfficers: devOfficers?.value || [],
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const professionalIndemnityScheduleData = computed(() =>
    buildProfessionalIndemnityScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const bankersBlanketIndemnityScheduleData = computed(() =>
    buildBankersBlanketIndemnityScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const depositorInsuranceScheduleData = computed(() =>
    buildDepositorInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const publicLiabilityScheduleData = computed(() =>
    buildPublicLiabilityScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const productLiabilityScheduleData = computed(() => {
    const scheduleContext = {
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }
    const data = buildPublicLiabilityScheduleData(scheduleContext)
    data.premiumRows = data.premiumRows.map((row) => ({
      ...row,
      label: row.label === 'Public Liability' ? 'Product Liability' : row.label,
    }))
    data.business =
      firstEnglishScheduleValue(scheduleContext, [
        'policy.products_insured',
        'policy.product_description',
        'policy.description_of_products',
        'policy.products',
        'policy.product_name',
      ]) ||
      dynamicEnglishPolicyValue(
        scheduleContext,
        /product|goods|manufactur/i,
        ['products_insured', 'product_description', 'description_of_products', 'products'],
      ) ||
      data.business
    data.territorialLimits =
      firstEnglishScheduleValue(scheduleContext, [
        'policy.territorial_limits',
        'policy.territorial_limit',
        'policy.territorial_scope',
        'policy.territory',
        'policy.territorial_extent',
      ]) ||
      dynamicEnglishPolicyValue(
        scheduleContext,
        /territorial|territory/i,
        [
          'territorial_limits',
          'territorial_limit',
          'territorial_scope',
          'territory',
          'territorial_extent',
        ],
      ) ||
      data.territorialLimits

    return data
  })

  const goatScheduleData = computed(() =>
    buildGoatInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const horseScheduleData = computed(() =>
    buildHorseInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const bananaScheduleData = computed(() =>
    buildBananaInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const cardamomScheduleData = computed(() =>
    buildCardamomInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const fishScheduleData = computed(() =>
    buildFishInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const fruitsScheduleData = computed(() =>
    buildFruitsInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const mangoScheduleData = computed(() =>
    buildMangoFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const lentilScheduleData = computed(() =>
    buildLentilInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const kiwiScheduleData = computed(() =>
    buildKiwiFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const gingerScheduleData = computed(() =>
    buildGingerFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const teaScheduleData = computed(() =>
    buildTeaInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const sugarcaneScheduleData = computed(() =>
    buildSugarcaneInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const turmericScheduleData = computed(() =>
    buildTurmericFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const lemonScheduleData = computed(() =>
    buildLemonFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const grasslandScheduleData = computed(() =>
    buildGrasslandInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const timurScheduleData = computed(() =>
    buildTimurFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const menthaScheduleData = computed(() =>
    buildMenthaFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const walnutScheduleData = computed(() =>
    buildWalnutFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const orangeScheduleData = computed(() =>
    buildOrangeFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const junarOrangeScheduleData = computed(() =>
    buildJunarOrangeFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const dragonFruitScheduleData = computed(() =>
    buildDragonFruitFarmingInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const coffeeScheduleData = computed(() =>
    buildCoffeeInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const honeyBeeScheduleData = computed(() =>
    buildHoneyBeeInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const mushroomScheduleData = computed(() =>
    buildMushroomInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const paddyScheduleData = computed(() =>
    buildPaddyInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const pigScheduleData = computed(() =>
    buildPigInsuranceScheduleData({
      policy: { ...policy, ...scheduleSource.value?.policy_data },
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const potatoScheduleData = computed(() =>
    buildPotatoInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const vegetablesScheduleData = computed(() =>
    buildVegetablesInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const seedProductionScheduleData = computed(() =>
    buildSeedProductionInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const poultryScheduleData = computed(() =>
    buildPoultryInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const ostrichScheduleData = computed(() =>
    buildOstrichInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const pheasantKalijScheduleData = computed(() =>
    buildPheasantKalijInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || [],
      riskPremium: scheduleSource.value?.risk_premium || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      proposerClient: scheduleSource.value?.proposer_client || {},
      clientName: clientName || props.clientName,
      agents: agents.value,
      productionFields:
        scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
    }),
  )

  const schedule4Data = computed(() => {
    if (
      !scheduleSource.value ||
      String(scheduleSource.value?.policy_data?.product_id) !== String(policy.product_id)
    ) {
      return buildSchedule4Data({
        policy: {},
        client: {},
        insurer: scheduleInsurer(),
        clientName: clientName || props.clientName,
      })
    }
    return buildSchedule4Data({
      policy: {
        ...scheduleSource.value?.policy_data,
        schedule4_notes: scheduleSettingsForPreview.value.schedule4_notes,
      },
      client: scheduleSource.value?.client || {},
      insurer: scheduleInsurer(scheduleSource.value?.insurer),
      clientName: clientName || props.clientName,
    })
  })

  const schedule6Notes = computed(() => scheduleSettingsForPreview.value.schedule6_notes)

  const schedule7Data = computed(() => {
    const calcData = scheduleSource.value?.calculation_result || {}

    const data = buildSchedule7Data({
      policy: scheduleSource.value?.policy_data || policy,
      taxInvoice: scheduleSource.value?.tax_invoice || null,
      premiumCollection: scheduleSource.value?.premium_collection || null,
      calculationData: calcData,
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
    data.properties = scheduleSource.value?.policy_data?.properties || policy.properties || []
    // Item-list annex page (Property tables with "Item List per row" enabled).
    data.policyFormFields = productionFields.value?.length
      ? productionFields.value
      : scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || []
    data.companyName = scheduleInsurer(scheduleSource.value?.insurer).company_name || ''
    return data
  })

  const marineScheduleData = computed(() => {
    const calcData = scheduleSource.value?.calculation_result || {}

    const data = buildMarineScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: calcData,
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      warranties: scheduleSource.value?.warranties || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
    const insurer = scheduleSource.value?.insurer || {}
    const client = scheduleSource.value?.client || {}
    const policyData = scheduleSource.value?.policy_data || policy
    data.companyAddress = insurer.address || ''
    data.companyPhone = insurer.phone || ''
    data.companyFax = insurer.fax || ''
    data.companyEmail = insurer.email || ''
    data.insuredName =
      data.insuredName || client.c_name || policyData.insured_name || policyData.name || ''
    // Prefer the full KYC address; c_address is only a short free-text value.
    data.insuredAddress =
      data.insuredAddress ||
      policyData.insured_address ||
      client.permanentAddressEn ||
      policyData.permanent_address ||
      client.c_address ||
      ''
    // English warranties text (Warranties step, English tab); Nepali text if no English was entered.
    data.riskAndSituation =
      warrantyText(scheduleSource.value?.warranties, 'risk_and_situation', 'en') ||
      policyData.risk_and_situation ||
      policyData.subject_matter_insured ||
      ''
    // General Template text (warranties step): the endorsement wording, as on the motor schedule.
    data.generalTemplate = warrantyText(scheduleSource.value?.warranties, 'general_template', 'en')
    data.receiptDate = policyData.receipt_date || ''
    // Marine voyage dates are the policy period.
    data.voyageFromDate = policyData.policy_period_from || policy.policy_period_from || ''
    data.voyageToDate = policyData.policy_period_to || policy.policy_period_to || ''
    const premiumCollection = scheduleSource.value?.premium_collection
    data.premiumReceiptNumber = premiumCollection?.receipt_no || ''
    data.premiumReceiptDate = premiumCollection?.collection_date || ''
    // HH:mm the premium was collected (viewer's local time), as on the motor schedule.
    const collectedAt = premiumCollection?.collected_at ? new Date(premiumCollection.collected_at) : null
    data.receiptTime =
      collectedAt && !Number.isNaN(collectedAt.getTime())
        ? `${String(collectedAt.getHours()).padStart(2, '0')}:${String(collectedAt.getMinutes()).padStart(2, '0')}`
        : policyData.receipt_time || ''
    // Tax invoice and premium receipt numbers, each blank until issued.
    // The debit note number is intentionally left blank for now.
    data.debitNoteNo = ''
    data.taxInvoiceNo = scheduleSource.value?.tax_invoice?.invoice_no || ''
    data.vatBillNo = data.taxInvoiceNo || data.vatBillNo
    data.receiptNumber = data.premiumReceiptNumber || data.receiptNumber
    // Dates set above from raw values; issue / questionnaire / invoice LC dates are already formatted by the relations.
    ;[
      'dispatchedOn',
      'blAwbCnRrDate',
      'receiptDate',
      'premiumReceiptDate',
      'voyageFromDate',
      'voyageToDate',
    ].forEach((key) => {
      data[key] = formatScheduleDay(data[key])
    })
    // Bank / finance is saved as a bank id (or name): print its English name and address,
    // as the motor schedule does in Nepali.
    const bankKey = String(policyData.bank_finance_id || policyData.bank_finance || '').trim()
    const bank = bankKey
      ? (Array.isArray(banks.value) ? banks.value : []).find(
          (item) => String(item?.id ?? '').trim() === bankKey || String(item?.bank_name ?? '').trim() === bankKey,
        )
      : null
    data.bankFinance = bank?.bank_name || data.bankFinance || ''
    data.bankFinanceAddress =
      bank?.address || data.bankFinanceAddress || policyData.bank_finance_address || ''
    const careOfClient = scheduleSource.value?.care_of_client
    const careOfBranch = scheduleSource.value?.care_of_branch
    data.careOfName = careOfClient?.kyc_detail?.name_en || careOfClient?.c_name || ''
    data.careOfAddress = careOfClient
      ? careOfBranch?.branch_address || careOfClient.permanentAddressEn || careOfClient.c_address || ''
      : ''
    data.properties = scheduleSource.value?.policy_data?.properties || policy.properties || []
    return data
  })

  const contractorsAllRiskScheduleData = computed(() => {
    const calcData = scheduleSource.value?.calculation_result || {}

    return buildContractorsAllRiskScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: calcData,
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      warranties: scheduleSource.value?.warranties || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
  })

  const miscellaneousAllRiskScheduleData = computed(() =>
    buildMiscellaneousAllRiskScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData:
        calculatedRiskRows.value?.length
          ? calculatedRiskRows.value
          : scheduleSource.value?.calculation_result || [],
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      productionFields: productionFields.value,
      agents: agents.value,
    }),
  )

  const electronicEquipmentScheduleData = computed(() => {
    return buildElectronicEquipmentScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value?.length
        ? productionFields.value
        : scheduleSource.value?.policy_form_fields || selectedProduct.value?.policy_form_fields || [],
      agents: agents.value,
    })
  })

  const machineryLossOfProfitScheduleData = computed(() => {
    return buildMachineryLossOfProfitScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
  })

  const propertyLossOfProfitScheduleData = computed(() => {
    return buildPropertyLossOfProfitScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
      banks: banks.value,
      bankFinanceClient: scheduleSource.value?.bank_finance_client || {},
      careOfClient: scheduleSource.value?.care_of_client || {},
      careOfBranch: scheduleSource.value?.care_of_branch || {},
    })
  })

  const machineryInsuranceScheduleData = computed(() => {
    return buildMachineryInsuranceScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
      banks: banks.value,
      bankFinanceClient: scheduleSource.value?.bank_finance_client || {},
      careOfClient: scheduleSource.value?.care_of_client || {},
      careOfBranch: scheduleSource.value?.care_of_branch || {},
    })
  })

  const contractorsPlantMachineryScheduleData = computed(() => {
    return buildContractorsPlantMachineryScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
  })

  const erectionAllRiskScheduleData = computed(() => {
    return buildErectionAllRiskScheduleData({
      policy: scheduleSource.value?.policy_data || policy,
      calculationData: scheduleSource.value?.calculation_result || {},
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      clientName: props.clientName,
      product: selectedProduct.value,
      productionFields: productionFields.value,
      agents: agents.value,
    })
  })

  const taxInvoiceBaseData = computed(() =>
    buildTaxInvoiceData({
      policy,
      calculations: scheduleCalculations.value,
      client: scheduleSource.value?.client || {},
      insurer: scheduleSource.value?.insurer || {},
      scheduleRows: schedule6Rows.value,
      clientName: clientName || props.clientName,
      agents: agents.value,
    }),
  )

  const taxInvoiceData = computed(() => taxInvoiceBaseData.value)

  const alternateScheduleSources = {
    // Alternate-language sources
    healthMicroInsurance: {
      data: healthMicroInsuranceScheduleData,
      native: 'ne',
      build: buildHealthMicroEnglishScheduleData,
    },
    motorcycle: {
      data: motorcycleScheduleData,
      native: 'ne',
      build: (data) => buildMotorcycleEnglishScheduleData(data, motorScheduleContext.value),
    },
    moneyInsurance: {
      data: moneyInsuranceScheduleData,
      native: 'ne',
      build: buildMoneyEnglishScheduleData,
    },
    cashInTransit: {
      data: cashInTransitScheduleData,
      native: 'ne',
      build: buildCashInTransitEnglishScheduleData,
    },
    burglaryHouseBreaking: {
      data: burglaryHouseBreakingScheduleData,
      native: 'ne',
      build: buildBurglaryHouseBreakingEnglishScheduleData,
    },
    depositorInsurance: {
      data: depositorInsuranceScheduleData,
      native: 'ne',
      build: buildDepositorEnglishScheduleData,
    },
    bankersBlanketIndemnity: {
      data: bankersBlanketIndemnityScheduleData,
      native: 'ne',
      build: buildBankersBlanketEnglishScheduleData,
    },
    personalAccident: {
      data: personalAccidentScheduleData,
      native: 'ne',
      build: (data) =>
        buildPersonalAccidentEnglishScheduleData(data, personalAccidentScheduleContext.value),
    },
    sportInsurance: {
      data: sportInsuranceScheduleData,
      native: 'ne',
      build: (data) => buildSportEnglishScheduleData(data, sportInsuranceScheduleContext.value),
    },
    groupPersonalAccident: {
      data: groupPersonalAccidentScheduleData,
      native: 'ne',
      build: (data) =>
        buildGroupPersonalAccidentEnglishScheduleData(
          data,
          groupPersonalAccidentScheduleContext.value,
        ),
    },
    personalAccidentMicroInsurance: {
      data: personalAccidentMicroInsuranceScheduleData,
      native: 'ne',
      build: buildPersonalAccidentMicroInsuranceEnglishScheduleData,
    },
    householdMicroInsurance: {
      data: householdMicroInsuranceScheduleData,
      native: 'ne',
      build: buildHouseholdMicroInsuranceEnglishScheduleData,
    },
    propertyMicroInsurance: {
      data: propertyMicroInsuranceScheduleData,
      native: 'ne',
      build: buildPropertyMicroInsuranceEnglishScheduleData,
    },
    travelInsurance: {
      data: travelInsuranceScheduleData,
      native: 'en',
      build: buildTravelInsuranceNepaliScheduleData,
    },
    trekkingInsurance: {
      data: trekkingInsuranceScheduleData,
      native: 'en',
      build: buildTrekkingInsuranceNepaliScheduleData,
    },
    professionalIndemnity: {
      data: professionalIndemnityScheduleData,
      native: 'en',
      build: buildProfessionalIndemnityNepaliScheduleData,
    },
    publicLiability: {
      data: publicLiabilityScheduleData,
      native: 'en',
      build: buildPublicLiabilityNepaliScheduleData,
    },
    banana: { data: bananaScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    cardamom: { data: cardamomScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    coffee: { data: coffeeScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    dragonFruit: { data: dragonFruitScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    fish: { data: fishScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    fruits: { data: fruitsScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    ginger: { data: gingerScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    goat: { data: goatScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    grassland: { data: grasslandScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    honeyBee: { data: honeyBeeScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    horse: { data: horseScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    junarOrange: { data: junarOrangeScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    kiwi: { data: kiwiScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    lemon: { data: lemonScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    lentil: { data: lentilScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    mango: { data: mangoScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    mentha: { data: menthaScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    mushroom: { data: mushroomScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    orange: { data: orangeScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    ostrich: { data: ostrichScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    paddy: { data: paddyScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    pheasantKalij: { data: pheasantKalijScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    pig: { data: pigScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    potato: { data: potatoScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    poultry: { data: poultryScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    seedProduction: { data: seedProductionScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    sugarcane: { data: sugarcaneScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    tea: { data: teaScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    timur: { data: timurScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    turmeric: { data: turmericScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    vegetables: { data: vegetablesScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    walnut: { data: walnutScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    cattle: { data: cattleScheduleData, native: 'ne', build: buildAgricultureEnglishScheduleData },
    contractorsAllRisk: {
      data: contractorsAllRiskScheduleData,
      native: 'en',
      build: buildContractorsAllRiskNepaliScheduleData,
    },
    miscellaneousAllRisk: { data: miscellaneousAllRiskScheduleData, native: 'en' },
    schedule7: { data: schedule7Data, native: 'ne', build: buildSchedule7EnglishData },
    erectionAllRisk: {
      data: erectionAllRiskScheduleData,
      native: 'en',
      build: buildErectionAllRiskNepaliScheduleData,
    },
    contractorsPlantMachinery: {
      data: contractorsPlantMachineryScheduleData,
      native: 'en',
      build: buildContractorsPlantMachineryNepaliScheduleData,
    },
    machineryLossOfProfit: {
      data: machineryLossOfProfitScheduleData,
      native: 'en',
      build: buildMachineryLossOfProfitNepaliScheduleData,
    },
    propertyLossOfProfit: {
      data: propertyLossOfProfitScheduleData,
      native: 'en',
      build: buildPropertyLossOfProfitNepaliScheduleData,
    },
    machineryInsurance: {
      data: machineryInsuranceScheduleData,
      native: 'en',
      build: buildMachineryInsuranceNepaliScheduleData,
    },
    electronicEquipment: {
      data: electronicEquipmentScheduleData,
      native: 'en',
      build: buildElectronicEquipmentNepaliScheduleData,
    },
    fidelityGuarantee: {
      data: fidelityGuaranteeScheduleData,
      native: 'en',
      build: buildFidelityGuaranteeNepaliScheduleData,
    },
    productLiability: {
      data: productLiabilityScheduleData,
      native: 'en',
      build: buildPublicLiabilityNepaliScheduleData,
    },
  }
  const scheduleAgentDoCodes = computed(() => resolveScheduleAgentDoCodes(scheduleContext.value))
  const alternateScheduleData = useAlternateScheduleData({
    sources: alternateScheduleSources,
    context: scheduleContext,
  })

  return {
    alternateScheduleData,
    scheduleAgentDoCodes,
    scheduleSource,
    scheduleLoading,
    scheduleError,
    scheduleTemplateLoadKey,
    downloadingSchedule,
    loadScheduleTemplateData,
    prefetchScheduleTemplateData,
    syncScheduleTemplateData,
    motorcycleScheduleData,
    cattleScheduleData,
    burglaryHouseBreakingScheduleData,
    cashInTransitScheduleData,
    moneyInsuranceScheduleData,
    householdMicroInsuranceScheduleData,
    healthMicroInsuranceScheduleData,
    propertyMicroInsuranceScheduleData,
    personalAccidentMicroInsuranceScheduleData,
    personalAccidentScheduleData,
    groupPersonalAccidentScheduleData,
    fidelityGuaranteeScheduleData,
    sportInsuranceScheduleData,
    trekkingInsuranceScheduleData,
    travelInsuranceScheduleData,
    professionalIndemnityScheduleData,
    bankersBlanketIndemnityScheduleData,
    depositorInsuranceScheduleData,
    publicLiabilityScheduleData,
    productLiabilityScheduleData,
    goatScheduleData,
    horseScheduleData,
    bananaScheduleData,
    cardamomScheduleData,
    fishScheduleData,
    fruitsScheduleData,
    mangoScheduleData,
    lentilScheduleData,
    kiwiScheduleData,
    gingerScheduleData,
    teaScheduleData,
    sugarcaneScheduleData,
    turmericScheduleData,
    lemonScheduleData,
    grasslandScheduleData,
    timurScheduleData,
    menthaScheduleData,
    walnutScheduleData,
    orangeScheduleData,
    junarOrangeScheduleData,
    dragonFruitScheduleData,
    coffeeScheduleData,
    honeyBeeScheduleData,
    mushroomScheduleData,
    paddyScheduleData,
    pigScheduleData,
    potatoScheduleData,
    vegetablesScheduleData,
    seedProductionScheduleData,
    poultryScheduleData,
    ostrichScheduleData,
    pheasantKalijScheduleData,
    schedule4Data,
    schedule7Data,
    marineScheduleData,
    contractorsAllRiskScheduleData,
    miscellaneousAllRiskScheduleData,
    electronicEquipmentScheduleData,
    machineryLossOfProfitScheduleData,
    propertyLossOfProfitScheduleData,
    machineryInsuranceScheduleData,
    contractorsPlantMachineryScheduleData,
    erectionAllRiskScheduleData,
    taxInvoiceBaseData,
    taxInvoiceData,
    schedule6Notes,
    scheduleSettingsForPreview: scheduleSettingsForPreview,
    schedulePdfTargets,
    invoicePdfTarget,
    downloadSchedulePdf,
    downloadInvoicePdf,
    markSchedulePdfPages,
    buildScheduleFilename,
    buildInvoiceFilename,
    printedByName,
    printedOnText,
    schedulePdfFooterOptions,
  }
}
