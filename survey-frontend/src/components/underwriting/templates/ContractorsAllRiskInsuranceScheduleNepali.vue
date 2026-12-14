<template>
  <article class="contractors-all-risk-schedule-ne watermarked-schedule" lang="ne">
    <ScheduleCompanyHeading :data="companyHeadingData" language="ne" />

    <h2 class="schedule-caption">ठेकेदारको सम्पूर्ण जोखिम बीमालेख अनुसूची</h2>

    <section class="schedule-body">
      <table class="details-table">
        <tbody>
          <tr>
            <td rowspan="3">
              <div class="policy-cell">
                <strong>बीमालेख नं. :</strong> <span>{{ latin(data.policyNumber) }}</span>
              </div>
            </td>
            <td>
              <div><strong>मिति:</strong> {{ value(data.issueDate) }}</div>
            </td>
          </tr>
          <tr>
            <td>
              <div><strong>जारी समय:</strong> {{ value(data.issueTime) }}</div>
            </td>
          </tr>
          <tr>
            <td>
              <div><strong>अभिकर्ता / वि. अ.:</strong> {{ value(agentDo) }}</div>
            </td>
          </tr>
          <tr class="parties-row">
            <td>
              <strong>बीमितको नाम र ठेगाना</strong>
              <p class="entry multiline">
                {{
                  joined(
                    data.bankFinance,
                    data.bankFinanceAddress,
                    data.insuredName,
                    data.insuredAddress,
                    data.careOf,
                    data.accountInsured,
                    data.accountInsuredAddress,
                  )
                }}
              </p>
            </td>
            <td>
              <strong>ठेक्काको शीर्षक</strong>
              <p class="entry">{{ value(data.contractTitle) }}</p>
              <div class="lined-field">
                <strong>ठेक्का नं.:</strong><span>{{ value(data.contractNumber) }}</span>
              </div>
              <strong>निर्माण स्थल</strong>
              <p class="entry">{{ value(data.constructionSite) }}</p>
              <p><strong>बीमालेख बिल :</strong> {{ value(data.policyBill) }}</p>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="section-title">
        <strong>खण्ड-१</strong><br /><strong>भौतिक क्षति (Material Damage)</strong>
      </div>
      <table class="insured-table material-table">
        <thead>
          <tr>
            <th>बीमित वस्तुहरू</th>
            <th>बीमाङ्क रकम</th>
            <th>कटौती (Deductible)</th>
          </tr>
        </thead>
        <tbody>
          <tr class="material-item-row contract-work-row">
            <td>
              <strong>१. ठेक्का कार्य (Contract Work)</strong>
              <div class="contract-description">
                स्थायी तथा अस्थायी कार्य, त्यसमा समावेश हुने सबै सामग्री सहित
              </div>
            </td>
            <td class="amount-column">{{ sumInsuredValue(data.contractWork) }}</td>
            <td class="deductible-cell">
              {{ value(data.contractWorkDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row">
            <td><strong>१.१ ठेक्का मूल्य</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.contractPrice) }}</td>
            <td class="deductible-cell">{{ value(data.contractPriceDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row compact-row">
            <td class="indent">
              <strong>मूल्य वृद्धि (Escalation) {{ percentage(data.escalationRate, '15.00') }}</strong>
            </td>
            <td class="amount-column">{{ sumInsuredValue(data.escalationAmount) }}</td>
            <td></td>
          </tr>
          <tr class="material-item-row compact-row">
            <td class="indent"><strong>जम्मा ठेक्का मूल्य</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.totalContractPrice) }}</td>
            <td class="deductible-cell">
              {{ value(data.totalContractPriceDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row subsection-start-row">
            <td><strong>१.२ प्रमुख पक्ष (प्रिन्सिपल) ले उपलब्ध गराएको सामग्री वा वस्तु</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.principalMaterials) }}</td>
            <td class="deductible-cell">{{ value(data.principalMaterialsDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row">
            <td><strong>२. निर्माण संयन्त्र तथा उपकरण</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.plantEquipment) }}</td>
            <td class="deductible-cell">{{ value(data.plantEquipmentDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row">
            <td><strong>३. संलग्न सूची बमोजिमका निर्माण मेशिनरी</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.constructionMachinery) }}</td>
            <td class="deductible-cell">
              {{ value(data.constructionMachineryDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row">
            <td><strong>४. भग्नावशेष हटाउने खर्च (आन्तरिक मात्र)</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.debrisClearance) }}</td>
            <td class="deductible-cell">{{ value(data.debrisClearanceDeductible, '') }}</td>
          </tr>
          <tr class="total-row">
            <td><strong>खण्ड-१ अन्तर्गत जम्मा बीमाङ्क: रु</strong></td>
            <td class="amount-column emphasis">{{ sumInsuredValue(data.sectionITotal) }}</td>
            <td></td>
          </tr>
        </tbody>
      </table>

      <table class="risk-table">
        <thead>
          <tr>
            <th>जोखिम</th>
            <th>क्षतिपूर्तिको सीमा (१)</th>
            <th>कटौती</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>भूकम्प, ज्वालामुखी, सुनामी</td>
            <td>{{ value(data.earthquakeLimit, 'माथि बमोजिम') }}</td>
            <td>{{ value(data.earthquakeDeductible, 'माथि बमोजिम') }}</td>
          </tr>
          <tr>
            <td>आँधीबेहरी, चक्रवात, बाढी, डुबान, पहिरो</td>
            <td>{{ value(data.stormLimit, 'माथि बमोजिम') }}</td>
            <td>{{ value(data.stormDeductible, 'माथि बमोजिम') }}</td>
          </tr>
          <tr>
            <td colspan="3">
              (१) कुनै एक घटनाबाट उत्पन्न प्रत्येक क्षति तथा/वा क्षतिको श्रृङ्खलाका सम्बन्धमा क्षतिपूर्तिको सीमा
            </td>
          </tr>
        </tbody>
      </table>

      <div class="section-title section-two">
        <strong>खण्ड-२</strong><br /><strong>तेस्रो पक्ष दायित्व (Third Party Liability)</strong>
      </div>
      <table class="insured-table liability-table">
        <thead>
          <tr>
            <th>बीमित वस्तुहरू</th>
            <th>क्षतिपूर्तिको सीमा (२)</th>
            <th>कटौती</th>
          </tr>
        </thead>
        <tbody>
          <tr class="liability-item-row">
            <td><strong>१. शारीरिक चोटपटक</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.bodilyInjuryLimit) }}</td>
            <td class="deductible-cell">
              {{ value(data.bodilyInjuryDeductible, '') }}
            </td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>१.१ कुनै एक व्यक्ति</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.anyOnePersonLimit) }}</td>
            <td class="deductible-cell">{{ value(data.anyOnePersonDeductible, '') }}</td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>१.२ जम्मा</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.totalBodilyInjuryLimit) }}</td>
            <td></td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>२. सम्पत्ति क्षति</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.propertyDamageLimit) }}</td>
            <td class="deductible-cell">{{ value(data.propertyDamageDeductible, '') }}</td>
          </tr>
          <tr class="total-row">
            <td><strong>खण्ड-२ अन्तर्गत जम्मा बीमाङ्क: रु</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.sectionIITotal) }}</td>
            <td></td>
          </tr>
          <tr class="total-row">
            <td><strong>खण्ड-१ अन्तर्गत जम्मा बीमाङ्क: रु</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.sectionITotal) }}</td>
            <td></td>
          </tr>
          <tr class="grand-total-row">
            <td>
              <strong>जम्मा बीमाङ्क &nbsp;&nbsp; (खण्ड-१ र खण्ड-२ को जोड) : रु</strong>
            </td>
            <td class="amount-column">
              <strong>{{ sumInsuredValue(data.overallTotal) }}</strong>
            </td>
            <td></td>
          </tr>
          <tr>
            <td colspan="3">
              (२) कुनै एक दुर्घटना वा एउटै घटनाबाट उत्पन्न दुर्घटनाको श्रृङ्खलाका सम्बन्धमा क्षतिपूर्तिको सीमा
            </td>
          </tr>
        </tbody>
      </table>

      <section class="period-box">
        <p><strong>बीमा अवधि</strong></p>
        <p><strong>(रक्षावरण अवधिसम्बन्धी व्यवस्थाको अधीनमा रही)</strong></p>
        <div class="period-line">
          <span>देखि</span><strong>{{ value(data.periodFrom) }}</strong
          ><span>सम्म</span><strong>{{ value(data.periodTo) }}</strong
          ><span>{{ np(data.maintenancePeriod) }}</span>
        </div>
      </section>

      <section class="endorsement-box">
        <template v-if="data.generalTemplate">
          <div class="general-template-content">{{ data.generalTemplate }}</div>
          <p class="general-template-period">
            ठेक्का अवधि &nbsp;&nbsp;&nbsp; देखि: &nbsp; {{ value(data.periodFrom) }} &nbsp; सम्म:
            {{ value(data.periodTo) }}
          </p>
        </template>
        <template v-else>
          <p>यस बीमालेखमा प्रश्नावली तथा प्रस्ताव फारम समावेश गरिएको छ ।</p>
          <p>निम्न पृष्ठाङ्कनहरू यस बीमालेखसँग संलग्न छन् र यसको अङ्ग हुन् ।</p>
          <div class="endorsement-content">{{ value(data.endorsements, defaultEndorsements) }}</div>
          <div class="aog-text">
            <p>प्राकृतिक प्रकोप (Act of God – AOG) भन्नाले देहायका कुरा बुझिन्छ:</p>
            <p>क. पहिरो, चट्टान खस्ने, भू-धसान</p>
            <p>ख. बाढी तथा डुबान</p>
            <p>ग. आँधी, तुफान, हुरी, टाइफुन, चक्रवात</p>
            <p>RSD/MD/ST को जोखिम यस बीमालेखले रक्षावरण गर्दैन ।</p>
            <p>
              ठेक्का अवधि &nbsp;&nbsp;&nbsp; देखि: &nbsp; {{ value(data.periodFrom) }} &nbsp; सम्म:
              {{ value(data.periodTo) }}
            </p>
          </div>
          <p class="foreign-note">
            <strong>नोट:</strong>
            {{ value(data.foreignDebrisNote, 'बाह्य भग्नावशेष हटाउने खर्च यस बीमालेखले रक्षावरण गर्दैन ।') }}
          </p>
        </template>
      </section>

      <footer class="premium-footer">
        <table class="premium-table">
          <tbody>
            <tr v-for="(premium, index) in data.premiumLines" :key="`${premium.label}-${index}`">
              <td>{{ np(premium.label) }}</td>
              <td>रु</td>
              <td>{{ amount(premium.amount, '0.00') }}</td>
            </tr>
            <tr>
              <td>टिकट दस्तुर</td>
              <td>रु</td>
              <td>{{ amount(data.stampDuty, '0.00') }}</td>
            </tr>
            <tr>
              <td>मू.अ.कर&nbsp;&nbsp;&nbsp; {{ percentage(data.vatRate, '13.00') }}</td>
              <td>रु</td>
              <td>{{ amount(data.vatAmount, '0.00') }}</td>
            </tr>
            <tr class="premium-total">
              <td><strong>जम्मा बीमाशुल्क</strong></td>
              <td><strong>रु</strong></td>
              <td>
                <strong>{{ amount(data.totalPremium, '0.00') }}</strong>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="signature-copy">
          <p>
            यसको साक्षी स्वरूप, कम्पनीको तर्फबाट विधिवत् अधिकार प्राप्त तल हस्ताक्षर गर्ने व्यक्तिले कम्पनीको
            तर्फबाट यहाँ हस्ताक्षर गरेको छ ।
          </p>
          <p class="company-signature">
            निमित्त&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            {{ value(data.witnessCompanyName, 'इन्स्योरेन्स लिमिटेड') }}
          </p>
          <p class="authorized">अधिकृत हस्ताक्षर</p>
          <div><strong>नाम:</strong> {{ value(data.authorizedName, '') }}</div>
          <div><strong>पद:</strong> {{ value(data.authorizedDesignation, '') }}</div>
        </div>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
import { formatNepaliAmount, toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'ne')

const defaultEndorsements = `003 मर्मतसम्भार भ्रमण रक्षावरण ।\n008 भूकम्प क्षेत्रमा रहेको संरचना सम्बन्धी ।\n011 वर्षा याममा मनसुन खण्डको अधीनमा रही कुनै काम गर्न नहुने ।\n012 तोकिएको मितिसम्म सम्पन्न कार्यको क्षति वा नोक्सानीको बहिष्करण ।\n72 घण्टे खण्ड`
const np = (input) => toNepaliDigits(String(input ?? '').trim())
const latin = (input) => toEnglishDigits(String(input ?? '').trim()) || '........................'
const value = (input, fallback = '........................') => np(input) || fallback
const amount = (input, fallback = '........................') => {
  const text = toEnglishDigits(String(input ?? '').trim())
  if (!text) return fallback
  const normalized = text.replace(/,/g, '')
  return /^-?\d+(?:\.\d+)?$/.test(normalized) ? formatNepaliAmount(normalized) : toNepaliDigits(text)
}
const sumInsuredValue = (input) => {
  const displayed = toEnglishDigits(String(input ?? '').trim())
  if (!displayed) return ''

  const number = Number(displayed.replace(/,/g, ''))
  if (Number.isFinite(number) && number === 0) return ''
  return amount(displayed)
}
const joined = (...parts) =>
  parts
    .map((part) => np(part))
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, np(fallback)).replace(/\s*%$/, '')}%`
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.contractors-all-risk-schedule-ne {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 8px;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.22;
}
.schedule-introduction p {
  margin: 0 0 3px;
}
.schedule-introduction {
  margin-top: 8px;
  font-size: 11px;
  text-align: left;
}
.schedule-caption {
  margin: 8px 0 9px;
  text-align: center;
  font-size: 13px;
  font-weight: 700;
}
.schedule-body {
  margin: 0 auto;
  width: 100%;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
td,
th {
  border: 1px solid #111;
  padding: 2px 3px;
  vertical-align: top;
}
th {
  text-align: left;
}
p {
  margin: 0 0 4px;
}
.details-table td {
  width: 50%;
}
.policy-cell {
  align-content: center;
  height: 45px;
}
.parties-row td {
  height: 205px;
}
.entry {
  color: #111;
  white-space: pre-line;
}
.entry.multiline {
  min-height: 80px;
}
.lined-field {
  display: grid;
  grid-template-columns: 76px 1fr;
  gap: 5px;
  min-height: 38px;
  margin: 8px 0 25px;
  padding-top: 7px;
  border-top: 1px solid #111;
  border-bottom: 1px solid #111;
}
.section-title {
  border: 1px solid #111;
  border-top: 0;
  padding: 5px;
  text-align: center;
}
.insured-table th:first-child,
.risk-table th:first-child {
  width: 52%;
}
.insured-table th:nth-child(2),
.risk-table th:nth-child(2) {
  width: 20%;
}
.material-table th:first-child {
  width: 46%;
}
.material-table th:nth-child(2) {
  width: 18%;
}
.material-table th:nth-child(3) {
  width: 36%;
}
.liability-table th:first-child {
  width: 46%;
}
.liability-table th:nth-child(2) {
  width: 18%;
}
.liability-table th:nth-child(3) {
  width: 36%;
}
.material-table .material-item-row td {
  height: 24px;
  border-top: 0;
  border-bottom: 0;
  padding-top: 2px;
  padding-bottom: 2px;
  vertical-align: top;
}
.material-table .compact-row td {
  height: 18px;
  padding-top: 1px;
  padding-bottom: 1px;
}
.material-table .contract-work-row td {
  padding-bottom: 7px;
}
.material-table .contract-description {
  margin-top: 4px;
}
.material-table .subsection-start-row td {
  padding-top: 7px;
}
.material-table td.indent {
  padding-left: 94px;
}
.amount-column {
  text-align: right;
  white-space: nowrap;
}
.deductible-cell {
  vertical-align: middle;
  font-weight: 500;
}
.material-table .deductible-cell {
  vertical-align: top;
}
.total-row td {
  height: 20px;
  vertical-align: middle;
}
.emphasis {
  color: #111;
}
.risk-table {
  margin-top: 30px;
}
.risk-table td:nth-child(n + 2) {
  text-align: right;
}
.section-two {
  margin-top: 42px;
  border-top: 1px solid #111;
}
.liability-table .liability-item-row td {
  min-height: 24px;
  border-top: 0;
  border-bottom: 0;
  padding-top: 2px;
  padding-bottom: 2px;
  vertical-align: top;
}
.grand-total-row td {
  height: 42px;
  vertical-align: middle;
}
.period-box {
  border: 1px solid #111;
  border-top: 0;
  min-height: 64px;
  padding: 3px;
}
.period-line {
  display: grid;
  grid-template-columns: 35px 95px 25px 95px 1fr;
  align-items: end;
  gap: 4px;
  margin-top: 19px;
}
.endorsement-box {
  min-height: 415px;
  border: 1px solid #111;
  border-top: 0;
  padding: 4px;
}
.general-template-content {
  white-space: pre-line;
}
.general-template-period {
  margin: 8px 0 0;
}
.endorsement-content {
  min-height: 95px;
  margin-top: 32px;
  white-space: pre-line;
  font-weight: 600;
}
.aog-text {
  margin-top: 12px;
}
.aog-text p {
  margin: 0;
}
.foreign-note {
  margin-top: 28px;
}
.premium-footer {
  display: grid;
  grid-template-columns: 50% 50%;
  align-items: start;
}
.premium-table td {
  padding: 1px 3px;
}
.premium-table td:first-child {
  width: 60%;
}
.premium-table td:nth-child(2) {
  width: 8%;
  text-align: center;
}
.premium-table td:last-child {
  text-align: right;
}
.premium-total td {
  border-bottom: 2px solid #111;
}
.signature-copy {
  padding: 4px 8px;
}
.signature-copy p {
  font-weight: 500;
}
.company-signature {
  text-align: right;
  font-weight: 700 !important;
}
.authorized {
  margin: 28px 0 22px;
  text-align: right;
}
.signature-copy div {
  margin-left: 55%;
  margin-bottom: 5px;
}
@media print {
  .contractors-all-risk-schedule-ne {
    max-width: none;
    padding: 4mm;
  }
  .contractors-all-risk-schedule-ne.report-page {
    padding: 0.25in 0.5in 0.5in !important;
  }
  .schedule-body {
    width: 100%;
  }
}
</style>
