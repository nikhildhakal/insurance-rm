<script setup>
import { computed, ref, watch } from 'vue'
import api from '@/lib/axios'
import { formatNepaliAmount, toEnglishDigits } from '@/lib/nepaliNumbers'
import AppButton from '@/components/ui/AppButton.vue'
import ScheduleToolbar from '@/components/policies/steps/ScheduleToolbar.vue'
import CattleInsuranceSchedule from '@/components/underwriting/templates/CattleInsuranceSchedule.vue'
import BurglaryHouseBreakingInsuranceSchedule from '@/components/underwriting/templates/BurglaryHouseBreakingInsuranceSchedule.vue'
import BurglaryHouseBreakingInsuranceScheduleEnglish from '@/components/underwriting/templates/BurglaryHouseBreakingInsuranceScheduleEnglish.vue'
import CashInTransitInsuranceSchedule from '@/components/underwriting/templates/CashInTransitInsuranceSchedule.vue'
import CashInTransitInsuranceScheduleEnglish from '@/components/underwriting/templates/CashInTransitInsuranceScheduleEnglish.vue'
import MoneyInsuranceSchedule from '@/components/underwriting/templates/MoneyInsuranceSchedule.vue'
import MoneyInsuranceScheduleEnglish from '@/components/underwriting/templates/MoneyInsuranceScheduleEnglish.vue'
import HealthMicroInsuranceSchedule from '@/components/underwriting/templates/HealthMicroInsuranceSchedule.vue'
import HealthMicroInsuranceScheduleEnglish from '@/components/underwriting/templates/HealthMicroInsuranceScheduleEnglish.vue'
import HouseholdMicroInsuranceSchedule from '@/components/underwriting/templates/HouseholdMicroInsuranceSchedule.vue'
import HouseholdMicroInsuranceScheduleEnglish from '@/components/underwriting/templates/HouseholdMicroInsuranceScheduleEnglish.vue'
import PersonalAccidentMicroInsuranceSchedule from '@/components/underwriting/templates/PersonalAccidentMicroInsuranceSchedule.vue'
import PersonalAccidentMicroInsuranceScheduleEnglish from '@/components/underwriting/templates/PersonalAccidentMicroInsuranceScheduleEnglish.vue'
import PersonalAccidentInsuranceSchedule from '@/components/underwriting/templates/PersonalAccidentInsuranceSchedule.vue'
import PersonalAccidentInsuranceScheduleEnglish from '@/components/underwriting/templates/PersonalAccidentInsuranceScheduleEnglish.vue'
import GroupPersonalAccidentInsuranceSchedule from '@/components/underwriting/templates/GroupPersonalAccidentInsuranceSchedule.vue'
import GroupPersonalAccidentInsuranceScheduleEnglish from '@/components/underwriting/templates/GroupPersonalAccidentInsuranceScheduleEnglish.vue'
import FidelityGuaranteeInsuranceSchedule from '@/components/underwriting/templates/FidelityGuaranteeInsuranceSchedule.vue'
import FidelityGuaranteeInsuranceScheduleNepali from '@/components/underwriting/templates/FidelityGuaranteeInsuranceScheduleNepali.vue'
import SportInsuranceSchedule from '@/components/underwriting/templates/SportInsuranceSchedule.vue'
import SportInsuranceScheduleEnglish from '@/components/underwriting/templates/SportInsuranceScheduleEnglish.vue'
import TrekkingInsuranceSchedule from '@/components/underwriting/templates/TrekkingInsuranceSchedule.vue'
import TrekkingInsuranceScheduleNepali from '@/components/underwriting/templates/TrekkingInsuranceScheduleNepali.vue'
import TravelInsuranceSchedule from '@/components/underwriting/templates/TravelInsuranceSchedule.vue'
import TravelInsuranceScheduleNepali from '@/components/underwriting/templates/TravelInsuranceScheduleNepali.vue'
import ProfessionalIndemnityInsuranceSchedule from '@/components/underwriting/templates/ProfessionalIndemnityInsuranceSchedule.vue'
import ProfessionalIndemnityInsuranceScheduleNepali from '@/components/underwriting/templates/ProfessionalIndemnityInsuranceScheduleNepali.vue'
import BankersBlanketIndemnitySchedule from '@/components/underwriting/templates/BankersBlanketIndemnitySchedule.vue'
import BankersBlanketIndemnityScheduleEnglish from '@/components/underwriting/templates/BankersBlanketIndemnityScheduleEnglish.vue'
import DepositorInsuranceSchedule from '@/components/underwriting/templates/DepositorInsuranceSchedule.vue'
import DepositorInsuranceScheduleEnglish from '@/components/underwriting/templates/DepositorInsuranceScheduleEnglish.vue'
import PublicLiabilityInsuranceSchedule from '@/components/underwriting/templates/PublicLiabilityInsuranceSchedule.vue'
import PublicLiabilityInsuranceScheduleNepali from '@/components/underwriting/templates/PublicLiabilityInsuranceScheduleNepali.vue'
import ProductLiabilityInsuranceSchedule from '@/components/underwriting/templates/ProductLiabilityInsuranceSchedule.vue'
import ProductLiabilityInsuranceScheduleNepali from '@/components/underwriting/templates/ProductLiabilityInsuranceScheduleNepali.vue'
import GoatInsuranceSchedule from '@/components/underwriting/templates/GoatInsuranceSchedule.vue'
import HorseInsuranceSchedule from '@/components/underwriting/templates/HorseInsuranceSchedule.vue'
import AgricultureInsuranceScheduleEnglish from '@/components/underwriting/templates/AgricultureInsuranceScheduleEnglish.vue'
import BananaInsuranceSchedule from '@/components/underwriting/templates/BananaInsuranceSchedule.vue'
import CardamomInsuranceSchedule from '@/components/underwriting/templates/CardamomInsuranceSchedule.vue'
import FishInsuranceSchedule from '@/components/underwriting/templates/FishInsuranceSchedule.vue'
import FruitsInsuranceSchedule from '@/components/underwriting/templates/FruitsInsuranceSchedule.vue'
import MangoFarmingInsuranceSchedule from '@/components/underwriting/templates/MangoFarmingInsuranceSchedule.vue'
import LentilInsuranceSchedule from '@/components/underwriting/templates/LentilInsuranceSchedule.vue'
import KiwiFarmingInsuranceSchedule from '@/components/underwriting/templates/KiwiFarmingInsuranceSchedule.vue'
import GingerFarmingInsuranceSchedule from '@/components/underwriting/templates/GingerFarmingInsuranceSchedule.vue'
import TeaInsuranceSchedule from '@/components/underwriting/templates/TeaInsuranceSchedule.vue'
import SugarcaneInsuranceSchedule from '@/components/underwriting/templates/SugarcaneInsuranceSchedule.vue'
import TurmericFarmingInsuranceSchedule from '@/components/underwriting/templates/TurmericFarmingInsuranceSchedule.vue'
import LemonFarmingInsuranceSchedule from '@/components/underwriting/templates/LemonFarmingInsuranceSchedule.vue'
import GrasslandInsuranceSchedule from '@/components/underwriting/templates/GrasslandInsuranceSchedule.vue'
import TimurFarmingInsuranceSchedule from '@/components/underwriting/templates/TimurFarmingInsuranceSchedule.vue'
import MenthaFarmingInsuranceSchedule from '@/components/underwriting/templates/MenthaFarmingInsuranceSchedule.vue'
import WalnutFarmingInsuranceSchedule from '@/components/underwriting/templates/WalnutFarmingInsuranceSchedule.vue'
import OrangeFarmingInsuranceSchedule from '@/components/underwriting/templates/OrangeFarmingInsuranceSchedule.vue'
import JunarOrangeFarmingInsuranceSchedule from '@/components/underwriting/templates/JunarOrangeFarmingInsuranceSchedule.vue'
import DragonFruitFarmingInsuranceSchedule from '@/components/underwriting/templates/DragonFruitFarmingInsuranceSchedule.vue'
import CoffeeInsuranceSchedule from '@/components/underwriting/templates/CoffeeInsuranceSchedule.vue'
import HoneyBeeInsuranceSchedule from '@/components/underwriting/templates/HoneyBeeInsuranceSchedule.vue'
import MushroomInsuranceSchedule from '@/components/underwriting/templates/MushroomInsuranceSchedule.vue'
import PaddyInsuranceSchedule from '@/components/underwriting/templates/PaddyInsuranceSchedule.vue'
import PigInsuranceSchedule from '@/components/underwriting/templates/PigInsuranceSchedule.vue'
import PotatoInsuranceSchedule from '@/components/underwriting/templates/PotatoInsuranceSchedule.vue'
import VegetablesInsuranceSchedule from '@/components/underwriting/templates/VegetablesInsuranceSchedule.vue'
import SeedProductionInsuranceSchedule from '@/components/underwriting/templates/SeedProductionInsuranceSchedule.vue'
import PoultryInsuranceSchedule from '@/components/underwriting/templates/PoultryInsuranceSchedule.vue'
import OstrichInsuranceSchedule from '@/components/underwriting/templates/OstrichInsuranceSchedule.vue'
import PheasantKalijInsuranceSchedule from '@/components/underwriting/templates/PheasantKalijInsuranceSchedule.vue'
import ContractorsAllRiskInsuranceSchedule from '@/components/underwriting/templates/ContractorsAllRiskInsuranceSchedule.vue'
import ContractorsAllRiskInsuranceScheduleNepali from '@/components/underwriting/templates/ContractorsAllRiskInsuranceScheduleNepali.vue'
import MiscellaneousAllRiskInsuranceSchedule from '@/components/underwriting/templates/MiscellaneousAllRiskInsuranceSchedule.vue'
import MiscellaneousAllRiskInsuranceScheduleNepali from '@/components/underwriting/templates/MiscellaneousAllRiskInsuranceScheduleNepali.vue'
import ElectronicEquipmentInsuranceSchedule from '@/components/underwriting/templates/ElectronicEquipmentInsuranceSchedule.vue'
import ElectronicEquipmentInsuranceScheduleNepali from '@/components/underwriting/templates/ElectronicEquipmentInsuranceScheduleNepali.vue'
import MachineryLossOfProfitInsuranceSchedule from '@/components/underwriting/templates/MachineryLossOfProfitInsuranceSchedule.vue'
import MachineryLossOfProfitInsuranceScheduleNepali from '@/components/underwriting/templates/MachineryLossOfProfitInsuranceScheduleNepali.vue'
import PropertyLossOfProfitInsuranceSchedule from '@/components/underwriting/templates/PropertyLossOfProfitInsuranceSchedule.vue'
import PropertyLossOfProfitInsuranceScheduleNepali from '@/components/underwriting/templates/PropertyLossOfProfitInsuranceScheduleNepali.vue'
import MachineryInsuranceSchedule from '@/components/underwriting/templates/MachineryInsuranceSchedule.vue'
import MachineryInsuranceScheduleNepali from '@/components/underwriting/templates/MachineryInsuranceScheduleNepali.vue'
import ContractorsPlantMachineryInsuranceSchedule from '@/components/underwriting/templates/ContractorsPlantMachineryInsuranceSchedule.vue'
import ContractorsPlantMachineryInsuranceScheduleNepali from '@/components/underwriting/templates/ContractorsPlantMachineryInsuranceScheduleNepali.vue'
import ErectionAllRiskInsuranceSchedule from '@/components/underwriting/templates/ErectionAllRiskInsuranceSchedule.vue'
import ErectionAllRiskInsuranceScheduleNepali from '@/components/underwriting/templates/ErectionAllRiskInsuranceScheduleNepali.vue'
import MarineInsuranceSchedule from '@/components/underwriting/templates/MarineInsuranceSchedule.vue'
import MotorcycleInsuranceSchedule from '@/components/underwriting/templates/MotorcycleInsuranceSchedule.vue'
import MotorcycleInsuranceScheduleEnglish from '@/components/underwriting/templates/MotorcycleInsuranceScheduleEnglish.vue'
import EndorsementSchedule from '@/components/underwriting/templates/EndorsementSchedule.vue'
import { resolveTemplateText, warrantyText } from '@/lib/warrantyTemplateText'
import OwnershipTransferSchedule from '@/components/underwriting/templates/OwnershipTransferSchedule.vue'
import OwnershipTransferScheduleEnglish from '@/components/underwriting/templates/OwnershipTransferScheduleEnglish.vue'
import MarineEndorsementSchedule from '@/components/underwriting/templates/MarineEndorsementSchedule.vue'
import { endorsementHeader, endorsementReference } from '@/lib/endorsementHeader'
import { formatScheduleDay } from '@/lib/dateFormats'
import Schedule4 from '@/components/underwriting/templates/Schedule4.vue'
import Schedule6 from '@/components/underwriting/templates/Schedule6.vue'
import Schedule6English from '@/components/underwriting/templates/Schedule6English.vue'
import Schedule7 from '@/components/underwriting/templates/Schedule7.vue'
import Schedule7Property from '@/components/underwriting/templates/Schedule7Property.vue'
import Schedule7English from '@/components/underwriting/templates/Schedule7English.vue'
import Schedule7PropertyEnglish from '@/components/underwriting/templates/Schedule7PropertyEnglish.vue'
import { variantPdfKey } from '@/lib/scheduleLanguage'
import { provideScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { isStampExempt } from '@/lib/policyPremiumSummary'
import { useSiteSettingsStore } from '@/stores/siteSettings'
import { formatSchedulePartyName } from '@/components/underwriting/templates/data/scheduleRelationFormat'

const props = defineProps({
    policyId: { type: [Number, String], default: null },
    policy: { type: Object, default: () => ({}) },
    productCode: { type: [String, Number], default: null },
    isPropertyInsuranceProduct: { type: Boolean, default: false },
    isFloatingInsuranceProduct: { type: Boolean, default: false },
    isMarineInsuranceClass: { type: Boolean, default: false },
    isCattleInsuranceProduct: { type: Boolean, default: false },
    isBurglaryHouseBreakingProduct: { type: Boolean, default: false },
    isCashInTransitProduct: { type: Boolean, default: false },
    isMoneyInsuranceProduct: { type: Boolean, default: false },
    isHealthMicroInsuranceProduct: { type: Boolean, default: false },
    isHouseholdMicroInsuranceProduct: { type: Boolean, default: false },
    isPropertyMicroInsuranceProduct: { type: Boolean, default: false },
    isPersonalAccidentMicroInsuranceProduct: { type: Boolean, default: false },
    isPersonalAccidentProduct: { type: Boolean, default: false },
    isGroupPersonalAccidentProduct: { type: Boolean, default: false },
    isFidelityGuaranteeProduct: { type: Boolean, default: false },
    isSportInsuranceProduct: { type: Boolean, default: false },
    isTrekkingInsuranceProduct: { type: Boolean, default: false },
    isTravelInsuranceProduct: { type: Boolean, default: false },
    isProfessionalIndemnityProduct: { type: Boolean, default: false },
    isBankersBlanketIndemnityProduct: { type: Boolean, default: false },
    isDepositorInsuranceProduct: { type: Boolean, default: false },
    isPublicLiabilityInsuranceProduct: { type: Boolean, default: false },
    isProductLiabilityInsuranceProduct: { type: Boolean, default: false },
    isGoatInsuranceProduct: { type: Boolean, default: false },
    isHorseInsuranceProduct: { type: Boolean, default: false },
    isBananaInsuranceProduct: { type: Boolean, default: false },
    isCardamomInsuranceProduct: { type: Boolean, default: false },
    isFishInsuranceProduct: { type: Boolean, default: false },
    isFruitsInsuranceProduct: { type: Boolean, default: false },
    isMangoFarmingInsuranceProduct: { type: Boolean, default: false },
    isLentilInsuranceProduct: { type: Boolean, default: false },
    isKiwiFarmingInsuranceProduct: { type: Boolean, default: false },
    isGingerFarmingInsuranceProduct: { type: Boolean, default: false },
    isTeaInsuranceProduct: { type: Boolean, default: false },
    isSugarcaneInsuranceProduct: { type: Boolean, default: false },
    isTurmericFarmingInsuranceProduct: { type: Boolean, default: false },
    isLemonFarmingInsuranceProduct: { type: Boolean, default: false },
    isGrasslandInsuranceProduct: { type: Boolean, default: false },
    isTimurFarmingInsuranceProduct: { type: Boolean, default: false },
    isMenthaFarmingInsuranceProduct: { type: Boolean, default: false },
    isWalnutFarmingInsuranceProduct: { type: Boolean, default: false },
    isOrangeFarmingInsuranceProduct: { type: Boolean, default: false },
    isJunarOrangeFarmingInsuranceProduct: { type: Boolean, default: false },
    isDragonFruitFarmingInsuranceProduct: { type: Boolean, default: false },
    isCoffeeInsuranceProduct: { type: Boolean, default: false },
    isHoneyBeeInsuranceProduct: { type: Boolean, default: false },
    isMushroomInsuranceProduct: { type: Boolean, default: false },
    isPaddyInsuranceProduct: { type: Boolean, default: false },
    isPigInsuranceProduct: { type: Boolean, default: false },
    isPotatoInsuranceProduct: { type: Boolean, default: false },
    isVegetablesInsuranceProduct: { type: Boolean, default: false },
    isSeedProductionInsuranceProduct: { type: Boolean, default: false },
    isPoultryInsuranceProduct: { type: Boolean, default: false },
    isOstrichInsuranceProduct: { type: Boolean, default: false },
    isPheasantKalijInsuranceProduct: { type: Boolean, default: false },
    isContractorsAllRiskProduct: { type: Boolean, default: false },
    isMiscellaneousAllRiskProduct: { type: Boolean, default: false },
    isElectronicEquipmentProduct: { type: Boolean, default: false },
    isMachineryLossOfProfitProduct: { type: Boolean, default: false },
    isPropertyLossOfProfitProduct: { type: Boolean, default: false },
    isMachineryInsuranceProduct: { type: Boolean, default: false },
    isContractorsPlantMachineryProduct: { type: Boolean, default: false },
    isErectionAllRiskProduct: { type: Boolean, default: false },
    scheduleLoading: { type: Boolean, default: false },
    scheduleError: { type: String, default: '' },
    downloadingSchedule: { type: String, default: '' },
    schedule7Data: { type: Object, default: () => ({}) },
    cattleScheduleData: { type: Object, default: () => ({}) },
    burglaryHouseBreakingScheduleData: { type: Object, default: () => ({}) },
    cashInTransitScheduleData: { type: Object, default: () => ({}) },
    moneyInsuranceScheduleData: { type: Object, default: () => ({}) },
    healthMicroInsuranceScheduleData: { type: Object, default: () => ({}) },
    householdMicroInsuranceScheduleData: { type: Object, default: () => ({}) },
    propertyMicroInsuranceScheduleData: { type: Object, default: () => ({}) },
    personalAccidentMicroInsuranceScheduleData: { type: Object, default: () => ({}) },
    personalAccidentScheduleData: { type: Object, default: () => ({}) },
    groupPersonalAccidentScheduleData: { type: Object, default: () => ({}) },
    fidelityGuaranteeScheduleData: { type: Object, default: () => ({}) },
    sportInsuranceScheduleData: { type: Object, default: () => ({}) },
    trekkingInsuranceScheduleData: { type: Object, default: () => ({}) },
    travelInsuranceScheduleData: { type: Object, default: () => ({}) },
    professionalIndemnityScheduleData: { type: Object, default: () => ({}) },
    bankersBlanketIndemnityScheduleData: { type: Object, default: () => ({}) },
    depositorInsuranceScheduleData: { type: Object, default: () => ({}) },
    publicLiabilityScheduleData: { type: Object, default: () => ({}) },
    productLiabilityScheduleData: { type: Object, default: () => ({}) },
    goatScheduleData: { type: Object, default: () => ({}) },
    horseScheduleData: { type: Object, default: () => ({}) },
    bananaScheduleData: { type: Object, default: () => ({}) },
    cardamomScheduleData: { type: Object, default: () => ({}) },
    fishScheduleData: { type: Object, default: () => ({}) },
    fruitsScheduleData: { type: Object, default: () => ({}) },
    mangoScheduleData: { type: Object, default: () => ({}) },
    lentilScheduleData: { type: Object, default: () => ({}) },
    kiwiScheduleData: { type: Object, default: () => ({}) },
    gingerScheduleData: { type: Object, default: () => ({}) },
    teaScheduleData: { type: Object, default: () => ({}) },
    sugarcaneScheduleData: { type: Object, default: () => ({}) },
    turmericScheduleData: { type: Object, default: () => ({}) },
    lemonScheduleData: { type: Object, default: () => ({}) },
    grasslandScheduleData: { type: Object, default: () => ({}) },
    timurScheduleData: { type: Object, default: () => ({}) },
    menthaScheduleData: { type: Object, default: () => ({}) },
    walnutScheduleData: { type: Object, default: () => ({}) },
    orangeScheduleData: { type: Object, default: () => ({}) },
    junarOrangeScheduleData: { type: Object, default: () => ({}) },
    dragonFruitScheduleData: { type: Object, default: () => ({}) },
    coffeeScheduleData: { type: Object, default: () => ({}) },
    honeyBeeScheduleData: { type: Object, default: () => ({}) },
    mushroomScheduleData: { type: Object, default: () => ({}) },
    paddyScheduleData: { type: Object, default: () => ({}) },
    pigScheduleData: { type: Object, default: () => ({}) },
    potatoScheduleData: { type: Object, default: () => ({}) },
    vegetablesScheduleData: { type: Object, default: () => ({}) },
    seedProductionScheduleData: { type: Object, default: () => ({}) },
    poultryScheduleData: { type: Object, default: () => ({}) },
    ostrichScheduleData: { type: Object, default: () => ({}) },
    pheasantKalijScheduleData: { type: Object, default: () => ({}) },
    marineScheduleData: { type: Object, default: () => ({}) },
    contractorsAllRiskScheduleData: { type: Object, default: () => ({}) },
    miscellaneousAllRiskScheduleData: { type: Object, default: () => ({}) },
    electronicEquipmentScheduleData: { type: Object, default: () => ({}) },
    machineryLossOfProfitScheduleData: { type: Object, default: () => ({}) },
    propertyLossOfProfitScheduleData: { type: Object, default: () => ({}) },
    machineryInsuranceScheduleData: { type: Object, default: () => ({}) },
    contractorsPlantMachineryScheduleData: { type: Object, default: () => ({}) },
    erectionAllRiskScheduleData: { type: Object, default: () => ({}) },
    motorcycleScheduleData: { type: Object, default: () => ({}) },
    schedule4Data: { type: Object, default: () => ({}) },
    schedule6Rows: { type: Array, default: () => [] },
    schedule6Notes: { type: Array, default: () => [] },
    selectedProduct: { type: Object, default: null },
    alternateScheduleData: { type: Function, default: () => () => ({}) },
    scheduleAgentDoCodes: { type: String, default: '' },
})
provideScheduleAgentDo(computed(() => props.scheduleAgentDoCodes))
const siteSettings = useSiteSettingsStore()

const emit = defineEmits(['prev', 'next', 'download', 'register-ref'])

const isEndorsementPolicy = computed(() => {
    const policyType = String(props.policy.policy_type ?? '').trim().toLowerCase()

    return [
        'endorsement',
        'additional_policy',
        'refund_policy',
        'cancellation_policy',
        'ownership_transfer',
    ].includes(policyType) ||
        Boolean(props.policy.endorsement_type) ||
        (Boolean(props.policy.parent_policy_id) && policyType !== 'renewal_policy')
})

const departmentName = computed(() => String(
    props.selectedProduct?.department?.name ?? props.selectedProduct?.department_name ?? '',
).trim().toLowerCase())

const isMotorDepartment = computed(() => departmentName.value.includes('motor'))

const isMotorOwnershipTransferSchedule = computed(() => {
    const policyType = String(props.policy.policy_type ?? '').trim().toLowerCase()
    const endorsementType = String(props.policy.endorsement_type ?? '').trim().toLowerCase()

    return isMotorDepartment.value && (
        policyType === 'ownership_transfer' || endorsementType === 'ownership_transfer_endorsement'
    )
})

// Every class's endorsement prints on the shared endorsement schedule, in Nepali or English;
// motor ownership transfers use the transfer schedule in either language.
const showEndorsementSchedule = computed(
    () => isEndorsementPolicy.value || isMotorOwnershipTransferSchedule.value,
)

// Default language per department from Company Settings (marine / aviation English if not set).
const defaultScheduleLanguage = computed(() => siteSettings.scheduleLanguageFor({
    id: props.selectedProduct?.department_id ?? props.selectedProduct?.department?.id,
    name: departmentName.value || (props.isMarineInsuranceClass ? 'marine' : ''),
}))
const scheduleLanguage = ref(defaultScheduleLanguage.value)
watch(defaultScheduleLanguage, (language) => { scheduleLanguage.value = language })
const schedule6Language = computed(() => isMotorDepartment.value ? scheduleLanguage.value : 'ne')
// Marine and aviation schedules are English only: hide the language toggle.
const isEnglishOnlyDepartment = computed(() => /marine|aviation/i.test(departmentName.value) || props.isMarineInsuranceClass)

// Each language keeps its own preview slot and PDF target.
const endorsementDownloadKey = computed(() => {
    if (scheduleLanguage.value !== 'en') return 'endorsement'
    return isMotorOwnershipTransferSchedule.value ? 'ownershipTransferEnglish' : 'marineEndorsement'
})

const isRefundEndorsement = computed(
    () => ['refund_policy', 'cancellation_policy'].includes(props.policy.policy_type) ||
        ['refund_endorsement', 'cancellation_endorsement'].includes(props.policy.endorsement_type),
)

// Running sum insured of the policy up to this endorsement (raw number; each language formats it).
const totalSumInsured = ref('')
watch(
    () => (showEndorsementSchedule.value ? props.policyId : null),
    async (id) => {
        totalSumInsured.value = ''
        if (!id) return
        try {
            const { data } = await api.get(`/api/policies/${id}/history`)
            if (id === props.policyId) totalSumInsured.value = data.total_sum_insured ?? ''
        } catch (error) {
            console.error('Failed to load total sum insured', error)
        }
    },
    { immediate: true },
)

// Marine keeps its own sum insured; other classes use the running total, falling back to
// the policy's own sum insured when the total can't be worked out (e.g. 0 for unusual fields).
const endorsementSumInsured = computed(() => {
    const marineSumInsured = props.marineScheduleData?.sumInsured ?? ''
    if (props.isMarineInsuranceClass) return marineSumInsured
    return Number(totalSumInsured.value) > 0 ? totalSumInsured.value : marineSumInsured
})

const endorsementScheduleData = computed(() => {
    const policy = props.policy || {}
    const motorcycle = props.motorcycleScheduleData || {}
    const firstValue = (...values) =>
        values.find(value => value !== null && value !== undefined && value !== '') ?? ''

    const bankFinance = firstValue(motorcycle.bankFinance, policy.bank_finance_np, policy.bank_finance)
    const bankFinanceAddress = firstValue(
        motorcycle.bankFinanceAddress,
        policy.bank_finance_address_np,
        policy.bank_finance_address,
    )

    // Policy dates are formatted here, the motor schedule's are already formatted: a date is never formatted twice.
    const header = endorsementHeader(policy)
    const reference = endorsementReference(policy)

    return {
        // Risk text for an endorsement: the policy's Risk And Situation template (warranties step) first.
        riskDetails: firstValue(
            resolveTemplateText(warrantyText(motorcycle.warranties, 'risk_and_situation', 'ne'), {
                policy,
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            policy.risk_details,
            policy.risk_description,
        ),
        // Vehicle owner and insurance type lines are motor only.
        isMotor: isMotorDepartment.value,
        isRefund: isRefundEndorsement.value,
        referenceEndorsementNumber: reference.number,
        referenceDate: formatScheduleDay(reference.date),
        policyNumber: firstValue(
            policy.parent_policy_number,
            policy.policy_number,
            policy.policy_no,
            motorcycle.policyNumber,
        ),
        endorsementNumber: header.number,
        endorsementDate: firstValue(formatScheduleDay(header.date), motorcycle.issueDate),
        bankFinance,
        bankFinanceAddress,
        insuredName: firstValue(motorcycle.insuredName, policy.name_np, policy.insured_name),
        insuredAddress: firstValue(
            motorcycle.insuredAddress,
            policy.permanent_address_np,
            policy.insured_address,
        ),
        ownerName: bankFinance,
        ownerAddress: bankFinance ? bankFinanceAddress : '',
        careOfName: motorcycle.careOfName,
        careOfAddress: motorcycle.careOfAddress,
        agentDetails: motorcycle.agentDetails,
        issuePlace: firstValue(motorcycle.issuePlace, policy.issue_place),
        issueDate: firstValue(formatScheduleDay(policy.issue_date_ad), motorcycle.issueDate),
        issueTime: firstValue(policy.issue_time, motorcycle.riskStartTime),
        engineNumber: motorcycle.engineNumber,
        chassisNumber: motorcycle.chassisNumber,
        registrationNumber: motorcycle.registrationNumber,
        make: motorcycle.make,
        model: motorcycle.model,
        motorcycleInsuranceType: motorcycle.motorcycleInsuranceType,
        // The policy's Risk And Situation template text (warranties step) takes priority when filled.
        riskDetails: firstValue(
            resolveTemplateText(warrantyText(motorcycle.warranties, 'risk_and_situation', 'ne'), {
                policy,
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            policy.risk_details,
            policy.risk_description,
        ),
        premiumLines: motorcycle.premiumLines,
        vatRate: motorcycle.vatRate,
        vatAmount: motorcycle.vatAmount,
        ticketFee: motorcycle.ticketFee,
        totalPremium: motorcycle.totalPremium,
        sumInsured: endorsementSumInsured.value === '' ? '' : formatNepaliAmount(endorsementSumInsured.value),
        policyPeriodFrom: firstValue(formatScheduleDay(policy.policy_period_from), motorcycle.policyPeriodFrom),
        policyPeriodTo: firstValue(formatScheduleDay(policy.policy_period_to), motorcycle.policyPeriodTo),
        // Tax invoice number once generated, else the debit note (document) number.
        billNumber: firstValue(motorcycle.taxInvoiceNo, policy.document_no),
        authorizedSignature: firstValue(motorcycle.authorizedSignature, policy.authorized_signature),
        authorizedName: firstValue(motorcycle.authorizedName, policy.authorized_name),
        authorizedStamp: firstValue(motorcycle.authorizedStamp, policy.authorized_stamp),
        receiptNumber: motorcycle.receiptNumber,
        receiptDate: motorcycle.receiptDate,
        receiptTime: motorcycle.receiptTime,
        // Company settings: Nepali value first, English as the fallback.
        companyName: firstValue(
            siteSettings.companyNameNepali,
            siteSettings.companyName,
            props.schedule4Data?.stickerCompanyName,
            props.schedule4Data?.companyName,
        ),
        companyAddress: firstValue(
            siteSettings.companyAddressNepali,
            siteSettings.companyAddress,
            props.schedule4Data?.companyAddress,
        ),
        companyPhone: firstValue(siteSettings.companyPhone, props.schedule4Data?.companyPhone),
        companyFax: firstValue(siteSettings.companyFax, props.schedule4Data?.companyFax),
        companyEmail: firstValue(siteSettings.companyEmail, props.schedule4Data?.companyEmail),
        // The policy's General Template text (warranties step) takes priority when filled.
        // Text saved before @references were filled in is resolved against the policy here.
        endorsementWording: firstValue(
            resolveTemplateText(warrantyText(motorcycle.warranties, 'general_template', 'ne'), {
                policy,
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            policy.endorsement_wording,
            policy.endorsement_description,
            policy.endorsement_remarks,
        ),
    }
})

const ownershipTransferScheduleData = computed(() => {
    const policy = props.policy || {}
    const motorcycle = props.motorcycleScheduleData || {}
    const firstValue = (...values) =>
        values.find(value => value !== null && value !== undefined && value !== '') ?? ''
    const amount = value => {
        const normalized = String(value ?? '').replace(/,/g, '').trim()
        const parsed = Number(normalized)
        return Number.isFinite(parsed) ? parsed : 0
    }
    const transferFee = firstValue(
        policy.ownership_transfer_fee,
        policy.policy_data?.ownership_transfer_fee,
        policy.transfer_fee,
        policy.ownership_transfer_charge,
    )
    const vatRate = amount(firstValue(motorcycle.vatRate, policy.vat_rate, 13))
    // Ownership transfers carry stamp duty. Summaries saved before that rule still hold
    // exempt: true and a 0 amount, so use the saved amount only when it is above zero.
    const savedStamp = Number(
        (policy.policy_summary || policy.policy_data?.policy_summary)?.stamp_duty?.amount,
    )
    const ticketFee = isStampExempt(policy)
        ? 0
        : savedStamp > 0 ? savedStamp : siteSettings.defaultStampDuty
    const vatAmount = Math.round(amount(transferFee) * vatRate) / 100
    const totalPremium = Math.round((amount(transferFee) + vatAmount + amount(ticketFee)) * 100) / 100

    return {
        ...endorsementScheduleData.value,
        riskExpiryDate: firstValue(
            formatScheduleDay(firstValue(policy.policy_period_to, policy.risk_end_date)), motorcycle.policyPeriodTo,
        ),
        transferEffectiveDate: firstValue(
            formatScheduleDay(firstValue(policy.transfer_effective_date, policy.effective_date, policy.issue_date_ad)),
            motorcycle.issueDate,
        ),
        proposalDate: formatScheduleDay(firstValue(policy.proposal_date, policy.endorsement_date, policy.issue_date_ad)),
        transfereeName: formatSchedulePartyName(
            'insuredName',
            firstValue(policy.transferee_name, policy.new_insured_name, policy.insured_name, policy.name_np),
            { policy },
            'np',
        ),
        transferFee,
        sumInsured: firstValue(
            policy.sum_insured, policy.vehicle_declared_value, motorcycle.vehicleDeclaredValue,
        ),
        subTotal: transferFee,
        vatRate,
        vatAmount,
        ticketFee,
        totalPremium,
        premiumLines: [{ label: 'हस्तान्तरण शुल्क', amount: transferFee }],
    }
})

// English ownership transfer schedule: English insured / company details plus the same
// transfer fee, dates and totals as the Nepali transfer schedule.
const ownershipTransferEnglishScheduleData = computed(() => {
    const policy = props.policy || {}
    const transfer = ownershipTransferScheduleData.value
    const english = englishEndorsementScheduleData.value
    const firstValue = (...values) =>
        values.find(value => value !== null && value !== undefined && value !== '') ?? ''
    const latin = value => (value === null || value === undefined ? '' : toEnglishDigits(String(value)))

    return {
        ...english,
        // Already formatted by the Nepali transfer schedule data.
        riskExpiryDate: transfer.riskExpiryDate,
        transferEffectiveDate: transfer.transferEffectiveDate,
        proposalDate: transfer.proposalDate,
        transfereeName: formatSchedulePartyName(
            'insuredName',
            firstValue(policy.transferee_name, policy.new_insured_name, policy.insured_name, english.insuredName),
            { policy },
            'en',
        ),
        transferFee: latin(transfer.transferFee),
        premiumRows: [{ key: 'transferFee', label: 'Transfer Fee', amount: latin(transfer.transferFee) }],
        subTotal: latin(transfer.subTotal),
        stampDuty: latin(transfer.ticketFee),
        vatRate: latin(transfer.vatRate),
        vatAmount: latin(transfer.vatAmount),
        totalPremium: latin(transfer.totalPremium),
        sumInsured: latin(transfer.sumInsured),
    }
})

// English endorsement schedule for every class. Insured, bank, company and receipt details come
// from the English (marine) schedule data, which reads them from the client and policy for any class.
// Marine keeps its own premium rows; other classes take the premium block from the policy's
// calculation, the same figures the Nepali schedule prints.
const englishEndorsementScheduleData = computed(() => {
    const policy = props.policy || {}
    const marine = props.marineScheduleData || {}
    const calculated = props.motorcycleScheduleData || {}
    const firstValue = (...values) =>
        values.find(value => value !== null && value !== undefined && value !== '') ?? ''

    // Policy dates are formatted here, the marine schedule's are already formatted: a date is never formatted twice.
    const header = endorsementHeader(policy)
    const reference = endorsementReference(policy)
    // The calculated amounts may be in Devanagari digits; the English schedule parses and prints Latin ones.
    const latin = value => (value === null || value === undefined ? value : toEnglishDigits(String(value)))
    const premium = props.isMarineInsuranceClass
        ? {}
        : {
            premiumRows: (Array.isArray(calculated.premiumLines) ? calculated.premiumLines : []).map(
                (line, index) => ({ key: `${line.label}-${index}`, label: line.label, amount: latin(line.amount) }),
            ),
            stampDuty: latin(calculated.ticketFee),
            vatRate: latin(calculated.vatRate),
            vatAmount: latin(calculated.vatAmount),
            totalPremium: latin(calculated.totalPremium),
        }

    return {
        ...marine,
        ...premium,
        isMarine: props.isMarineInsuranceClass,
        sumInsured: endorsementSumInsured.value,
        policyPeriodFrom: firstValue(formatScheduleDay(policy.policy_period_from), marine.voyageFromDate),
        policyPeriodTo: firstValue(formatScheduleDay(policy.policy_period_to), marine.voyageToDate),
        isRefund: isRefundEndorsement.value,
        referenceEndorsementNumber: reference.number,
        referenceDate: formatScheduleDay(reference.date),
        policyNumber: firstValue(
            policy.parent_policy_number,
            policy.policy_number,
            marine.policyNumber,
        ),
        endorsementNumber: header.number,
        endorsementDate: firstValue(formatScheduleDay(header.date), marine.issueDate),
        issueDate: firstValue(formatScheduleDay(policy.issue_date_ad), marine.issueDate),
        issueTime: policy.issue_time,
        insuredName: formatSchedulePartyName(
            'insuredName',
            firstValue(marine.insuredName, policy.insured_name, policy.name),
            { policy },
            'en',
        ),
        insuredAddress: firstValue(marine.insuredAddress, policy.insured_address, policy.permanent_address),
        agentNo: firstValue(marine.agentNo, policy.agent_no),
        authorizedSignature: firstValue(marine.authorizedSignature, policy.authorized_signature),
        authorizedName: firstValue(marine.authorizedName, policy.authorized_name),
        authorizedStamp: firstValue(marine.authorizedStamp, policy.authorized_stamp),
        // Risk And Situation template text with its @references filled in, as on the motor schedule.
        riskAndSituation: firstValue(
            resolveTemplateText(warrantyText(marine.warranties ?? props.motorcycleScheduleData?.warranties, 'risk_and_situation', 'en'), {
                policy,
                language: 'en',
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            resolveTemplateText(String(marine.riskAndSituation ?? '').trim(), {
                policy,
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            policy.risk_and_situation,
            policy.subject_matter_insured,
        ),
        // Tax invoice number once generated, else the debit note (document) number.
        billNumber: firstValue(marine.taxInvoiceNo, policy.document_no),
        receiptNumber: firstValue(marine.premiumReceiptNumber, marine.receiptNumber, policy.receipt_number),
        receiptDate: firstValue(marine.premiumReceiptDate, marine.receiptDate, formatScheduleDay(policy.receipt_date)),
        // The policy's General Template text (warranties step) takes priority when filled.
        endorsementWording: firstValue(
            resolveTemplateText(String(marine.generalTemplate ?? '').trim(), {
                policy,
                defaultStampDuty: siteSettings.defaultStampDuty,
            }),
            policy.endorsement_wording,
            policy.endorsement_description,
            policy.endorsement_remarks,
        ),
    }
})

const showPersonalAccidentSchedule = computed(() => {
    if (props.isPersonalAccidentProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => [
        'miscellaneous-insurance-personal-accident-insurance-policy',
        'personal-accident-insurance-policy',
    ].includes(value)) || names.includes('personal accident insurance policy')
})

const showMoneyInsuranceSchedule = computed(() => {
    if (props.isMoneyInsuranceProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('money-insurance-policy')) ||
        names.some(value => ['money insurance policy', 'money insurance'].includes(value))
})

const showHealthMicroInsuranceSchedule = computed(() => {
    if (props.isHealthMicroInsuranceProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [props.productCode, product?.product_code, product?.code, product?.slug, product?.product_slug].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => value.endsWith('health-micro-insurance-policy')) ||
        names.includes('health micro insurance policy')
})

const showHouseholdMicroInsuranceSchedule = computed(() => {
    if (props.isHouseholdMicroInsuranceProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('house-hold-micro-insurance-policy')) ||
        names.some(value => ['house hold micro insurance policy', 'household micro insurance policy'].includes(value))
})

const showPropertyMicroInsuranceSchedule = computed(() => {
    if (props.isPropertyMicroInsuranceProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('property-micro-insurance-policy')) ||
        names.includes('property micro insurance policy')
})

const showPersonalAccidentMicroInsuranceSchedule = computed(() => {
    if (props.isPersonalAccidentMicroInsuranceProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('personal-accident-micro-insurance-policy')) ||
        names.includes('personal accident micro insurance policy')
})

const showGroupPersonalAccidentSchedule = computed(() => {
    if (props.isGroupPersonalAccidentProduct) return true

    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('group-personal-accident-insurance-policy')) ||
        names.some(value => [
            'group personal accident insurance policy',
            'group personal accident insurance',
        ].includes(value))
})

const showFidelityGuaranteeSchedule = computed(() => {
    if (props.isFidelityGuaranteeProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => [
        'miscellaneous-insurance-fidelity-guarantee-insurance-policy',
        'fidelity-guarantee-insurance-policy',
    ].includes(value)) || names.includes('fidelity guarantee insurance policy')
})

const showSportInsuranceSchedule = computed(() => {
    if (props.isSportInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => [
        'miscellaneous-insurance-sport-insurance-policy',
        'sport-insurance-policy',
    ].includes(value)) || names.some(value => ['sport insurance policy', 'sports insurance policy'].includes(value))
})

const showTrekkingInsuranceSchedule = computed(() => {
    if (props.isTrekkingInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => [
        'miscellaneous-insurance-trekking-insurance-policy',
        'trekking-insurance-policy',
    ].includes(value)) || names.some(value => [
        'trekking insurance policy',
        'trekking and expedition policy',
    ].includes(value))
})

const showTravelInsuranceSchedule = computed(() => {
    if (props.isTravelInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => /(^|-)travel-insurance-policy$/.test(value)) ||
        names.some(value => /^travel insurance( policy)?$/.test(value))
})

const showProfessionalIndemnitySchedule = computed(() => {
    if (props.isProfessionalIndemnityProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => value.endsWith('professional-indemnity-insurance-policy')) ||
        names.some(name => [
            'professional indemnity insurance policy',
            'professional indemnity policy',
        ].includes(name))
})

const showBankersBlanketIndemnitySchedule = computed(() => {
    if (props.isBankersBlanketIndemnityProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.includes('bankers-blanket-indemnity-insurance-policy') ||
        names.some(name => [
            'bankers blanket indemnity insurance policy',
            "banker's blanket insurance policy",
            'bankers blanket insurance policy',
        ].includes(name))
})

const showDepositorInsuranceSchedule = computed(() => {
    if (props.isDepositorInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => value.endsWith('depositor-insurance-policy')) ||
        names.includes('depositor insurance policy')
})

const showPublicLiabilityInsuranceSchedule = computed(() => {
    if (props.isPublicLiabilityInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)
    return identifiers.some(value => value.endsWith('public-liability-insurance-policy')) ||
        names.some(value => [
            'public liability insurance policy',
            'public liability insurance',
        ].includes(value))
})

const showProductLiabilityInsuranceSchedule = computed(() => {
    if (props.isProductLiabilityInsuranceProduct) return true
    const normalize = value => String(value ?? '').trim().toLowerCase()
    const product = props.selectedProduct
    const identifiers = [
        props.productCode,
        product?.product_code,
        product?.code,
        product?.slug,
        product?.product_slug,
    ].map(normalize)
    const names = [product?.product_name, product?.name].map(normalize)

    return identifiers.some(value => value.endsWith('product-liability-insurance-policy')) ||
        names.some(value => ['product liability insurance policy', 'product liability insurance'].includes(value))
})

const registerCattleScheduleRef = element => emit('register-ref', 'cattle', element)
const registerBurglaryHouseBreakingScheduleRef = element => emit('register-ref', 'burglaryHouseBreaking', element)
const registerCashInTransitScheduleRef = element => emit('register-ref', 'cashInTransit', element)
const registerMoneyInsuranceScheduleRef = element => emit('register-ref', 'moneyInsurance', element)
const registerHouseholdMicroInsuranceScheduleRef = element => emit('register-ref', 'householdMicroInsurance', element)
const registerHealthMicroInsuranceScheduleRef = element => emit('register-ref', 'healthMicroInsurance', element)
const registerPropertyMicroInsuranceScheduleRef = element => emit('register-ref', 'propertyMicroInsurance', element)
const registerPersonalAccidentMicroInsuranceScheduleRef = element => emit('register-ref', 'personalAccidentMicroInsurance', element)
const registerPersonalAccidentScheduleRef = element => emit('register-ref', 'personalAccident', element)
const registerGroupPersonalAccidentScheduleRef = element => emit('register-ref', 'groupPersonalAccident', element)
const registerFidelityGuaranteeScheduleRef = element => emit('register-ref', 'fidelityGuarantee', element)
const registerSportInsuranceScheduleRef = element => emit('register-ref', 'sportInsurance', element)
const registerTrekkingInsuranceScheduleRef = element => emit('register-ref', 'trekkingInsurance', element)
const registerTravelInsuranceScheduleRef = element => emit('register-ref', 'travelInsurance', element)
const registerProfessionalIndemnityScheduleRef = element => emit('register-ref', 'professionalIndemnity', element)
const registerBankersBlanketIndemnityScheduleRef = element => emit('register-ref', 'bankersBlanketIndemnity', element)
const registerDepositorInsuranceScheduleRef = element => emit('register-ref', 'depositorInsurance', element)
const registerPublicLiabilityScheduleRef = element => emit('register-ref', 'publicLiability', element)
const registerGoatScheduleRef = element => emit('register-ref', 'goat', element)
const registerHorseScheduleRef = element => emit('register-ref', 'horse', element)
const registerBananaScheduleRef = element => emit('register-ref', 'banana', element)
const registerCardamomScheduleRef = element => emit('register-ref', 'cardamom', element)
const registerFishScheduleRef = element => emit('register-ref', 'fish', element)
const registerFruitsScheduleRef = element => emit('register-ref', 'fruits', element)
const registerMangoScheduleRef = element => emit('register-ref', 'mango', element)
const registerLentilScheduleRef = element => emit('register-ref', 'lentil', element)
const registerKiwiScheduleRef = element => emit('register-ref', 'kiwi', element)
const registerGingerScheduleRef = element => emit('register-ref', 'ginger', element)
const registerTeaScheduleRef = element => emit('register-ref', 'tea', element)
const registerSugarcaneScheduleRef = element => emit('register-ref', 'sugarcane', element)
const registerTurmericScheduleRef = element => emit('register-ref', 'turmeric', element)
const registerLemonScheduleRef = element => emit('register-ref', 'lemon', element)
const registerGrasslandScheduleRef = element => emit('register-ref', 'grassland', element)
const registerTimurScheduleRef = element => emit('register-ref', 'timur', element)
const registerMenthaScheduleRef = element => emit('register-ref', 'mentha', element)
const registerWalnutScheduleRef = element => emit('register-ref', 'walnut', element)
const registerOrangeScheduleRef = element => emit('register-ref', 'orange', element)
const registerJunarOrangeScheduleRef = element => emit('register-ref', 'junarOrange', element)
const registerDragonFruitScheduleRef = element => emit('register-ref', 'dragonFruit', element)
const registerCoffeeScheduleRef = element => emit('register-ref', 'coffee', element)
const registerHoneyBeeScheduleRef = element => emit('register-ref', 'honeyBee', element)
const registerMushroomScheduleRef = element => emit('register-ref', 'mushroom', element)
const registerPaddyScheduleRef = element => emit('register-ref', 'paddy', element)
const registerPigScheduleRef = element => emit('register-ref', 'pig', element)
const registerPotatoScheduleRef = element => emit('register-ref', 'potato', element)
const registerVegetablesScheduleRef = element => emit('register-ref', 'vegetables', element)
const registerSeedProductionScheduleRef = element => emit('register-ref', 'seedProduction', element)
const registerPoultryScheduleRef = element => emit('register-ref', 'poultry', element)
const registerOstrichScheduleRef = element => emit('register-ref', 'ostrich', element)
const registerPheasantKalijScheduleRef = element => emit('register-ref', 'pheasantKalij', element)
const registerContractorsAllRiskScheduleRef = element => emit('register-ref', 'contractorsAllRisk', element)
const registerElectronicEquipmentScheduleRef = element => emit('register-ref', 'electronicEquipment', element)
const registerMachineryLossOfProfitScheduleRef = element => emit('register-ref', 'machineryLossOfProfit', element)
const registerPropertyLossOfProfitScheduleRef = element => emit('register-ref', 'propertyLossOfProfit', element)
const registerMachineryInsuranceScheduleRef = element => emit('register-ref', 'machineryInsurance', element)
const registerContractorsPlantMachineryScheduleRef = element => emit('register-ref', 'contractorsPlantMachinery', element)
const registerErectionAllRiskScheduleRef = element => emit('register-ref', 'erectionAllRisk', element)
const registerMarineScheduleRef = element => emit('register-ref', 'marine', element)
const registerSchedule7Ref = element => emit('register-ref', 'schedule7', element)
const registerSchedule6Ref = element => emit('register-ref', 'schedule6', element)
const registerMotorcycleScheduleRef = element => emit('register-ref', 'motorcycle', element)

// Agriculture / livestock classes share one Step 5 branch: the first class whose product flag is on.
const agricultureScheduleDefs = [
    { key: 'ostrich', flag: 'isOstrichInsuranceProduct', dataProp: 'ostrichScheduleData', component: OstrichInsuranceSchedule, register: registerOstrichScheduleRef },
    { key: 'pheasantKalij', flag: 'isPheasantKalijInsuranceProduct', dataProp: 'pheasantKalijScheduleData', component: PheasantKalijInsuranceSchedule, register: registerPheasantKalijScheduleRef },
    { key: 'poultry', flag: 'isPoultryInsuranceProduct', dataProp: 'poultryScheduleData', component: PoultryInsuranceSchedule, register: registerPoultryScheduleRef },
    { key: 'vegetables', flag: 'isVegetablesInsuranceProduct', dataProp: 'vegetablesScheduleData', component: VegetablesInsuranceSchedule, register: registerVegetablesScheduleRef },
    { key: 'seedProduction', flag: 'isSeedProductionInsuranceProduct', dataProp: 'seedProductionScheduleData', component: SeedProductionInsuranceSchedule, register: registerSeedProductionScheduleRef },
    { key: 'potato', flag: 'isPotatoInsuranceProduct', dataProp: 'potatoScheduleData', component: PotatoInsuranceSchedule, register: registerPotatoScheduleRef },
    { key: 'pig', flag: 'isPigInsuranceProduct', dataProp: 'pigScheduleData', component: PigInsuranceSchedule, register: registerPigScheduleRef },
    { key: 'paddy', flag: 'isPaddyInsuranceProduct', dataProp: 'paddyScheduleData', component: PaddyInsuranceSchedule, register: registerPaddyScheduleRef },
    { key: 'mushroom', flag: 'isMushroomInsuranceProduct', dataProp: 'mushroomScheduleData', component: MushroomInsuranceSchedule, register: registerMushroomScheduleRef },
    { key: 'honeyBee', flag: 'isHoneyBeeInsuranceProduct', dataProp: 'honeyBeeScheduleData', component: HoneyBeeInsuranceSchedule, register: registerHoneyBeeScheduleRef },
    { key: 'coffee', flag: 'isCoffeeInsuranceProduct', dataProp: 'coffeeScheduleData', component: CoffeeInsuranceSchedule, register: registerCoffeeScheduleRef },
    { key: 'walnut', flag: 'isWalnutFarmingInsuranceProduct', dataProp: 'walnutScheduleData', component: WalnutFarmingInsuranceSchedule, register: registerWalnutScheduleRef },
    { key: 'mentha', flag: 'isMenthaFarmingInsuranceProduct', dataProp: 'menthaScheduleData', component: MenthaFarmingInsuranceSchedule, register: registerMenthaScheduleRef },
    { key: 'timur', flag: 'isTimurFarmingInsuranceProduct', dataProp: 'timurScheduleData', component: TimurFarmingInsuranceSchedule, register: registerTimurScheduleRef },
    { key: 'grassland', flag: 'isGrasslandInsuranceProduct', dataProp: 'grasslandScheduleData', component: GrasslandInsuranceSchedule, register: registerGrasslandScheduleRef },
    { key: 'lemon', flag: 'isLemonFarmingInsuranceProduct', dataProp: 'lemonScheduleData', component: LemonFarmingInsuranceSchedule, register: registerLemonScheduleRef },
    { key: 'turmeric', flag: 'isTurmericFarmingInsuranceProduct', dataProp: 'turmericScheduleData', component: TurmericFarmingInsuranceSchedule, register: registerTurmericScheduleRef },
    { key: 'sugarcane', flag: 'isSugarcaneInsuranceProduct', dataProp: 'sugarcaneScheduleData', component: SugarcaneInsuranceSchedule, register: registerSugarcaneScheduleRef },
    { key: 'tea', flag: 'isTeaInsuranceProduct', dataProp: 'teaScheduleData', component: TeaInsuranceSchedule, register: registerTeaScheduleRef },
    { key: 'ginger', flag: 'isGingerFarmingInsuranceProduct', dataProp: 'gingerScheduleData', component: GingerFarmingInsuranceSchedule, register: registerGingerScheduleRef },
    { key: 'kiwi', flag: 'isKiwiFarmingInsuranceProduct', dataProp: 'kiwiScheduleData', component: KiwiFarmingInsuranceSchedule, register: registerKiwiScheduleRef },
    { key: 'lentil', flag: 'isLentilInsuranceProduct', dataProp: 'lentilScheduleData', component: LentilInsuranceSchedule, register: registerLentilScheduleRef },
    { key: 'mango', flag: 'isMangoFarmingInsuranceProduct', dataProp: 'mangoScheduleData', component: MangoFarmingInsuranceSchedule, register: registerMangoScheduleRef },
    { key: 'junarOrange', flag: 'isJunarOrangeFarmingInsuranceProduct', dataProp: 'junarOrangeScheduleData', component: JunarOrangeFarmingInsuranceSchedule, register: registerJunarOrangeScheduleRef },
    { key: 'orange', flag: 'isOrangeFarmingInsuranceProduct', dataProp: 'orangeScheduleData', component: OrangeFarmingInsuranceSchedule, register: registerOrangeScheduleRef },
    { key: 'dragonFruit', flag: 'isDragonFruitFarmingInsuranceProduct', dataProp: 'dragonFruitScheduleData', component: DragonFruitFarmingInsuranceSchedule, register: registerDragonFruitScheduleRef },
    { key: 'fruits', flag: 'isFruitsInsuranceProduct', dataProp: 'fruitsScheduleData', component: FruitsInsuranceSchedule, register: registerFruitsScheduleRef },
    { key: 'fish', flag: 'isFishInsuranceProduct', dataProp: 'fishScheduleData', component: FishInsuranceSchedule, register: registerFishScheduleRef },
    { key: 'cardamom', flag: 'isCardamomInsuranceProduct', dataProp: 'cardamomScheduleData', component: CardamomInsuranceSchedule, register: registerCardamomScheduleRef },
    { key: 'banana', flag: 'isBananaInsuranceProduct', dataProp: 'bananaScheduleData', component: BananaInsuranceSchedule, register: registerBananaScheduleRef },
    { key: 'horse', flag: 'isHorseInsuranceProduct', dataProp: 'horseScheduleData', component: HorseInsuranceSchedule, register: registerHorseScheduleRef },
    { key: 'goat', flag: 'isGoatInsuranceProduct', dataProp: 'goatScheduleData', component: GoatInsuranceSchedule, register: registerGoatScheduleRef },
    { key: 'cattle', flag: 'isCattleInsuranceProduct', dataProp: 'cattleScheduleData', component: CattleInsuranceSchedule, register: registerCattleScheduleRef },
]
const activeAgricultureSchedule = computed(() => {
    const def = agricultureScheduleDefs.find(item => props[item.flag])
    return def ? { ...def, data: props[def.dataProp] } : null
})
// Number/date printed on the Property item-list annex: the endorsement's own number once
// approved (never the draft number), otherwise the policy number.
const annexHeaderFor = (data = {}) => {
    if (!isEndorsementPolicy.value) {
        return { number: data.policyNumber || '', date: data.issueDateText || '' }
    }
    const header = endorsementHeader(props.policy || {}, data.issueDateText)
    return { number: header.number, date: header.date }
}
const itemListAnnexHeader = computed(() => annexHeaderFor(props.schedule7Data))
const englishSchedule7Data = computed(() => props.alternateScheduleData('schedule7'))
const englishItemListAnnexHeader = computed(() => annexHeaderFor(englishSchedule7Data.value))
const registerSchedule4Ref = element => emit('register-ref', 'schedule4', element)

</script>

<template>
    <section class="schedule-print-root rounded-lg border border-sky-200 bg-sky-50/30 p-4 dark:border-sky-900/50 dark:bg-sky-950/10">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Schedule Forms</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Preview and download the generated product schedules.</p>
            </div>
            <div class="flex items-center gap-2">
                <AppButton type="button" variant="secondary" @click="emit('prev')">Back</AppButton>
                <AppButton type="button" @click="emit('next')">Next</AppButton>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg bg-gray-200 p-3 dark:bg-gray-950">
            <div v-if="scheduleLoading" class="flex min-h-48 items-center justify-center text-sm text-gray-500 dark:text-gray-400">
                Loading schedule data...
            </div>
            <div v-else-if="scheduleError" class="flex min-h-48 items-center justify-center px-6 text-center text-sm text-red-600 dark:text-red-400">
                {{ scheduleError }}
            </div>
            <div v-else class="space-y-4">
                <template v-if="showEndorsementSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="endorsementDownloadKey"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            @download="emit('download', $event)"
                        />
                        <div
                            v-if="scheduleLanguage === 'en'"
                            key="endorsement-en"
                            :ref="registerMarineScheduleRef"
                            class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg"
                        >
                            <OwnershipTransferScheduleEnglish
                                v-if="isMotorOwnershipTransferSchedule"
                                :data="ownershipTransferEnglishScheduleData"
                            />
                            <MarineEndorsementSchedule v-else :data="englishEndorsementScheduleData" :compact-page-margins="isMotorDepartment" />
                        </div>
                        <div
                            v-else
                            key="endorsement-ne"
                            :ref="registerMotorcycleScheduleRef"
                            class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg"
                        >
                            <OwnershipTransferSchedule
                                v-if="isMotorOwnershipTransferSchedule"
                                :data="ownershipTransferScheduleData"
                                :selected-product="selectedProduct"
                            />
                            <EndorsementSchedule
                                v-else
                                :data="endorsementScheduleData"
                                :selected-product="selectedProduct"
                                :compact-page-margins="isMotorDepartment"
                            />
                        </div>
                    </div>
                </template>
                <template v-else-if="activeAgricultureSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey(activeAgricultureSchedule.key, scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="`${activeAgricultureSchedule.key}-${scheduleLanguage}`" :ref="activeAgricultureSchedule.register" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <component :is="activeAgricultureSchedule.component" v-if="scheduleLanguage === 'ne'" :data="activeAgricultureSchedule.data" :selected-product="selectedProduct" />
                            <AgricultureInsuranceScheduleEnglish v-else :schedule-key="activeAgricultureSchedule.key" :data="alternateScheduleData(activeAgricultureSchedule.key)" :selected-product="selectedProduct" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showProductLiabilityInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('productLiability', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div
                            :key="scheduleLanguage"
                            :ref="registerPublicLiabilityScheduleRef"
                            class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg"
                        >
                            <ProductLiabilityInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="productLiabilityScheduleData" />
                            <ProductLiabilityInsuranceScheduleNepali v-else :data="alternateScheduleData('productLiability')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showPublicLiabilityInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('publicLiability', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerPublicLiabilityScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <PublicLiabilityInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="publicLiabilityScheduleData" />
                            <PublicLiabilityInsuranceScheduleNepali v-else :data="alternateScheduleData('publicLiability')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showDepositorInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('depositorInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerDepositorInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <DepositorInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="depositorInsuranceScheduleData" />
                            <DepositorInsuranceScheduleEnglish v-else :data="alternateScheduleData('depositorInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showBankersBlanketIndemnitySchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('bankersBlanketIndemnity', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerBankersBlanketIndemnityScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <BankersBlanketIndemnitySchedule v-if="scheduleLanguage === 'ne'" :data="bankersBlanketIndemnityScheduleData" />
                            <BankersBlanketIndemnityScheduleEnglish v-else :data="alternateScheduleData('bankersBlanketIndemnity')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showProfessionalIndemnitySchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('professionalIndemnity', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerProfessionalIndemnityScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <ProfessionalIndemnityInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="professionalIndemnityScheduleData" />
                            <ProfessionalIndemnityInsuranceScheduleNepali v-else :data="alternateScheduleData('professionalIndemnity')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showTravelInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('travelInsurance', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerTravelInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <TravelInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="travelInsuranceScheduleData" />
                            <TravelInsuranceScheduleNepali v-else :data="alternateScheduleData('travelInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showTrekkingInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('trekkingInsurance', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerTrekkingInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <TrekkingInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="trekkingInsuranceScheduleData" />
                            <TrekkingInsuranceScheduleNepali v-else :data="alternateScheduleData('trekkingInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showSportInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('sportInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerSportInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <SportInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="sportInsuranceScheduleData" />
                            <SportInsuranceScheduleEnglish v-else :data="alternateScheduleData('sportInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showFidelityGuaranteeSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('fidelityGuarantee', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerFidelityGuaranteeScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <FidelityGuaranteeInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="fidelityGuaranteeScheduleData" />
                            <FidelityGuaranteeInsuranceScheduleNepali v-else :data="alternateScheduleData('fidelityGuarantee')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showPersonalAccidentSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('personalAccident', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerPersonalAccidentScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <PersonalAccidentInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="personalAccidentScheduleData" />
                            <PersonalAccidentInsuranceScheduleEnglish v-else :data="alternateScheduleData('personalAccident')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showGroupPersonalAccidentSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('groupPersonalAccident', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerGroupPersonalAccidentScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <GroupPersonalAccidentInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="groupPersonalAccidentScheduleData" />
                            <GroupPersonalAccidentInsuranceScheduleEnglish v-else :data="alternateScheduleData('groupPersonalAccident')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showHealthMicroInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('healthMicroInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerHealthMicroInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <HealthMicroInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="healthMicroInsuranceScheduleData" />
                            <HealthMicroInsuranceScheduleEnglish v-else :data="alternateScheduleData('healthMicroInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showPersonalAccidentMicroInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('personalAccidentMicroInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerPersonalAccidentMicroInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <PersonalAccidentMicroInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="personalAccidentMicroInsuranceScheduleData" />
                            <PersonalAccidentMicroInsuranceScheduleEnglish v-else :data="alternateScheduleData('personalAccidentMicroInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showPropertyMicroInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('propertyMicroInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerPropertyMicroInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <HouseholdMicroInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="propertyMicroInsuranceScheduleData" variant="property" />
                            <HouseholdMicroInsuranceScheduleEnglish v-else :data="alternateScheduleData('propertyMicroInsurance')" variant="property" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showHouseholdMicroInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('householdMicroInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerHouseholdMicroInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <HouseholdMicroInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="householdMicroInsuranceScheduleData" />
                            <HouseholdMicroInsuranceScheduleEnglish v-else :data="alternateScheduleData('householdMicroInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="showMoneyInsuranceSchedule">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('moneyInsurance', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerMoneyInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MoneyInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="moneyInsuranceScheduleData" />
                            <MoneyInsuranceScheduleEnglish v-else :data="alternateScheduleData('moneyInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isCashInTransitProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('cashInTransit', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerCashInTransitScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <CashInTransitInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="cashInTransitScheduleData" />
                            <CashInTransitInsuranceScheduleEnglish v-else :data="alternateScheduleData('cashInTransit')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isBurglaryHouseBreakingProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('burglaryHouseBreaking', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerBurglaryHouseBreakingScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <BurglaryHouseBreakingInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="burglaryHouseBreakingScheduleData" />
                            <BurglaryHouseBreakingInsuranceScheduleEnglish v-else :data="alternateScheduleData('burglaryHouseBreaking')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isErectionAllRiskProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('erectionAllRisk', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerErectionAllRiskScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <ErectionAllRiskInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="erectionAllRiskScheduleData" />
                            <ErectionAllRiskInsuranceScheduleNepali v-else :data="alternateScheduleData('erectionAllRisk')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isContractorsPlantMachineryProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('contractorsPlantMachinery', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerContractorsPlantMachineryScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <ContractorsPlantMachineryInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="contractorsPlantMachineryScheduleData" />
                            <ContractorsPlantMachineryInsuranceScheduleNepali v-else :data="alternateScheduleData('contractorsPlantMachinery')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isMachineryInsuranceProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('machineryInsurance', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerMachineryInsuranceScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MachineryInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="machineryInsuranceScheduleData" />
                            <MachineryInsuranceScheduleNepali v-else :data="alternateScheduleData('machineryInsurance')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isMachineryLossOfProfitProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('machineryLossOfProfit', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerMachineryLossOfProfitScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MachineryLossOfProfitInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="machineryLossOfProfitScheduleData" />
                            <MachineryLossOfProfitInsuranceScheduleNepali v-else :data="alternateScheduleData('machineryLossOfProfit')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isElectronicEquipmentProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('electronicEquipment', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerElectronicEquipmentScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <ElectronicEquipmentInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="electronicEquipmentScheduleData" />
                            <ElectronicEquipmentInsuranceScheduleNepali v-else :data="alternateScheduleData('electronicEquipment')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isMiscellaneousAllRiskProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('miscellaneousAllRisk', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerContractorsAllRiskScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MiscellaneousAllRiskInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="miscellaneousAllRiskScheduleData" />
                            <MiscellaneousAllRiskInsuranceScheduleNepali v-else :data="alternateScheduleData('miscellaneousAllRisk')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isContractorsAllRiskProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('contractorsAllRisk', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerContractorsAllRiskScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <ContractorsAllRiskInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="contractorsAllRiskScheduleData" />
                            <ContractorsAllRiskInsuranceScheduleNepali v-else :data="alternateScheduleData('contractorsAllRisk')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isMarineInsuranceClass">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            download-key="marine"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="false"
                            @download="emit('download', $event)"
                        />
                        <div :ref="registerMarineScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MarineInsuranceSchedule :data="marineScheduleData" :selected-product="selectedProduct" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isPropertyLossOfProfitProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('propertyLossOfProfit', scheduleLanguage, 'en')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerPropertyLossOfProfitScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <PropertyLossOfProfitInsuranceSchedule v-if="scheduleLanguage === 'en'" :data="propertyLossOfProfitScheduleData" />
                            <PropertyLossOfProfitInsuranceScheduleNepali v-else :data="alternateScheduleData('propertyLossOfProfit')" />
                        </div>
                    </div>
                </template>
                <template v-else-if="isPropertyInsuranceProduct">
                    <div class="space-y-2">
                        <ScheduleToolbar
                            :download-key="variantPdfKey('schedule7', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerSchedule7Ref" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <template v-if="scheduleLanguage === 'ne'">
                                <Schedule7 v-if="productCode === 'property-insurance-house-insurance'" :data="schedule7Data" :selectedProduct="selectedProduct"
                                    :item-list-header="itemListAnnexHeader" />
                                <Schedule7Property v-else :data="schedule7Data" :selectedProduct="selectedProduct"
                                    :item-list-header="itemListAnnexHeader"
                                    :is-floating-property="isFloatingInsuranceProduct" />
                            </template>
                            <template v-else>
                                <Schedule7English v-if="productCode === 'property-insurance-house-insurance'" :data="englishSchedule7Data" :selectedProduct="selectedProduct"
                                    :item-list-header="englishItemListAnnexHeader" />
                                <Schedule7PropertyEnglish v-else :data="englishSchedule7Data" :selectedProduct="selectedProduct"
                                    :item-list-header="englishItemListAnnexHeader"
                                    :is-floating-property="isFloatingInsuranceProduct" />
                            </template>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <div v-if="isMotorDepartment" class="space-y-2">
<ScheduleToolbar
                            :download-key="variantPdfKey('motorcycle', scheduleLanguage, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="!isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="scheduleLanguage" :ref="registerMotorcycleScheduleRef" class="mx-auto min-h-[297mm] w-[210mm] bg-white text-gray-950 shadow-lg">
                            <MotorcycleInsuranceSchedule v-if="scheduleLanguage === 'ne'" :data="motorcycleScheduleData" :selected-product="selectedProduct" />
                            <MotorcycleInsuranceScheduleEnglish v-else :data="alternateScheduleData('motorcycle')" :selected-product="selectedProduct" />
                        </div>
                    </div>
                    <div class="space-y-2">
<ScheduleToolbar
                            :download-key="variantPdfKey('schedule6', schedule6Language, 'ne')"
                            :downloading-schedule="downloadingSchedule"
                            v-model:language="scheduleLanguage"
                            :show-language="isMotorDepartment && !isEnglishOnlyDepartment"
                            @download="emit('download', $event)"
                        />
                        <div :key="schedule6Language" :ref="registerSchedule6Ref" class="mx-auto min-h-[297mm] w-[210mm] bg-white p-[3px] text-gray-950 shadow-lg">
                            <Schedule6
                                v-if="schedule6Language === 'ne'"
                                :rows="schedule6Rows"
                                :notes="schedule6Notes"
                                :selectedProduct="selectedProduct"
                                :data="motorcycleScheduleData"
                                :policy="policy"
                                :company-name="schedule4Data.stickerCompanyName"
                                :compact-motor-margins="isMotorDepartment"
                            />
                            <Schedule6English
                                v-else
                                :rows="schedule6Rows"
                                :notes="schedule6Notes"
                                :selectedProduct="selectedProduct"
                                :data="motorcycleScheduleData"
                                :policy="policy"
                                :company-name="schedule4Data.stickerCompanyName"
                                :compact-motor-margins="isMotorDepartment"
                            />
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>

<style>
@media screen {
  .schedule-print-root [class*="w-[210mm]"] {
    box-sizing: border-box;
    padding: 0.25in 0.5in 0.5in;
  }

  .schedule-print-root [class*="w-[210mm]"] > * {
    min-height: 0 !important;
  }

  .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page {
    padding: 0 !important;
  }

  .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page :is(table, th, td) {
    border: 1px solid #202020 !important;
  }
  .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page table {
    box-sizing: border-box;
    max-width: 100%;
    border-collapse: collapse;
  }
  .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page :is(
      .schedule-frame, .section-heading, .schedule-title, .policy-wording
    ) {
    border-width: 1px !important;
    border-color: #202020 !important;
  }

  .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule .schedule-frame,
  .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule-ne .schedule-frame {
    border: 1px solid #202020 !important;
    border-top: 0 !important;
  }
  .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) {
    border: 0 !important;
  }
  .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) tr > :first-child {
    border-left: 0 !important;
  }
  .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) tr > :last-child {
    border-right: 0 !important;
  }
  .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule .insured-table tr:first-child td,
  .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule-ne .insured-table tr:first-child td {
    border-top: 0 !important;
  }
}

/* Policy list "Print" frame: transparent page, app hidden, teleported dialog still shown. */
@media screen {
  html:has(> body.print-frame), body.print-frame { background: transparent !important; }
  body.print-frame #app { visibility: hidden; }
}

/* Policy list "Print": body.auto-print-mode prints only the schedule pages, one block per page group. */
@media print {
  @page { size: A4; margin: 0.25in 0.5in 0.5in; }
  .engineering-schedule-page.report-page {
    box-sizing: border-box;
    padding: 0.25in 0.5in 0.5in !important;
  }
  .engineering-schedule-page.report-page :is(table, th, td) {
    border: 1px solid #202020 !important;
  }
  .engineering-schedule-page.report-page table {
    box-sizing: border-box;
    max-width: 100%;
    border-collapse: collapse;
  }
  .engineering-schedule-page.report-page :is(
      .schedule-frame, .section-heading, .schedule-title, .policy-wording
    ) {
    border-width: 1px !important;
    border-color: #202020 !important;
  }
  .engineering-schedule-page.machinery-loss-profit-schedule.report-page .schedule-frame,
  .engineering-schedule-page.machinery-loss-profit-schedule-ne.report-page .schedule-frame {
    border: 1px solid #202020 !important;
    border-top: 0 !important;
  }
  .engineering-schedule-page.machinery-loss-profit-schedule.report-page :is(.meta-table, .insured-table),
  .engineering-schedule-page.machinery-loss-profit-schedule-ne.report-page :is(.meta-table, .insured-table) {
    border: 0 !important;
  }
  .engineering-schedule-page.machinery-loss-profit-schedule.report-page :is(.meta-table, .insured-table) tr > :first-child,
  .engineering-schedule-page.machinery-loss-profit-schedule-ne.report-page :is(.meta-table, .insured-table) tr > :first-child {
    border-left: 0 !important;
  }
  .engineering-schedule-page.machinery-loss-profit-schedule.report-page :is(.meta-table, .insured-table) tr > :last-child,
  .engineering-schedule-page.machinery-loss-profit-schedule-ne.report-page :is(.meta-table, .insured-table) tr > :last-child {
    border-right: 0 !important;
  }
  .engineering-schedule-page.machinery-loss-profit-schedule.report-page .insured-table tr:first-child td,
  .engineering-schedule-page.machinery-loss-profit-schedule-ne.report-page .insured-table tr:first-child td {
    border-top: 0 !important;
  }
  body.auto-print-mode * { visibility: hidden !important; }
  body.auto-print-mode .schedule-print-root,
  body.auto-print-mode .schedule-print-root * { visibility: visible !important; }
  body.auto-print-mode .app-main-scroll {
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }
  body.auto-print-mode .h-dvh {
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }
  body.auto-print-mode .schedule-print-root {
    position: static; width: auto; margin: 0; padding: 0; border: 0; background: #fff;
  }
  body.auto-print-mode .schedule-print-root button,
  body.auto-print-mode .schedule-print-root > div:first-child { display: none !important; }
  body.auto-print-mode .schedule-print-root .print-block { break-after: page; margin: 0; }
  body.auto-print-mode .schedule-print-root .print-block.print-skip { display: none !important; }
  body.auto-print-mode .schedule-print-root .print-block:last-child { break-after: auto; }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] {
    box-sizing: border-box;
    width: auto !important;
    min-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > * {
    min-height: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page {
    padding: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page :is(table, th, td) {
    border: 1px solid #202020 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page table {
    box-sizing: border-box;
    max-width: 100%;
    border-collapse: collapse;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .engineering-schedule-page :is(
      .schedule-frame, .section-heading, .schedule-title, .policy-wording
    ) {
    border-width: 1px !important;
    border-color: #202020 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule .schedule-frame,
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule-ne .schedule-frame {
    border: 1px solid #202020 !important;
    border-top: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) {
    border: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) tr > :first-child {
    border-left: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > :is(
      .machinery-loss-profit-schedule,
      .machinery-loss-profit-schedule-ne
    ) :is(.meta-table, .insured-table) tr > :last-child {
    border-right: 0 !important;
  }
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule .insured-table tr:first-child td,
  body.auto-print-mode .schedule-print-root [class*="w-[210mm]"] > .machinery-loss-profit-schedule-ne .insured-table tr:first-child td {
    border-top: 0 !important;
  }
}
</style>
