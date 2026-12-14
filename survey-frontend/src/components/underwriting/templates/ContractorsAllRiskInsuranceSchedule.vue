<template>
  <article class="contractors-all-risk-schedule watermarked-schedule" lang="en">
    <ScheduleCompanyHeading :data="companyHeadingData" language="en" />

    <h2 class="schedule-caption">CONTRACTORS ALL RISK INSURANCE SCHEDULE</h2>

    <section class="schedule-body">
      <table class="details-table">
        <tbody>
          <tr>
            <td rowspan="3">
              <div class="policy-cell">
                <strong>Policy No :</strong> <span>{{ value(data.policyNumber) }}</span>
              </div>
            </td>
            <td>
              <div><strong>Date:</strong> {{ value(data.issueDate) }}</div>
            </td>
          </tr>
          <tr>
            <td>
              <div><strong>Issued Time:</strong> {{ value(data.issueTime) }}</div>
            </td>
          </tr>
          <tr>
            <td>
              <div><strong>Agent / D.O.:</strong> {{ value(agentDo) }}</div>
            </td>
          </tr>
          <tr class="parties-row">
            <td>
              <strong>Name and address of Insured</strong>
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
              <strong>Title of Contract</strong>
              <p class="entry">{{ value(data.contractTitle) }}</p>
              <div class="lined-field">
                <strong>Contract No:</strong><span>{{ value(data.contractNumber) }}</span>
              </div>
              <strong>Site of Construction</strong>
              <p class="entry">{{ value(data.constructionSite) }}</p>
              <p><strong>Policy Bill :</strong> {{ value(data.policyBill) }}</p>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="section-title">
        <strong>Section-I</strong><br /><strong>Material Damage</strong>
      </div>
      <table class="insured-table material-table">
        <thead>
          <tr>
            <th>Insured Items</th>
            <th>Sum Insured</th>
            <th>Deductible</th>
          </tr>
        </thead>
        <tbody>
          <tr class="material-item-row contract-work-row">
            <td>
              <strong>1.Contract Work</strong>
              <div class="contract-description">
                Permanent and temporary work, including all materials to be incorporated herein)
              </div>
            </td>
            <td class="amount-column">{{ sumInsuredValue(data.contractWork) }}</td>
            <td class="deductible-cell">
              {{ value(data.contractWorkDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row">
            <td><strong>1.1 Contract Price</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.contractPrice) }}</td>
            <td class="deductible-cell">{{ value(data.contractPriceDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row compact-row">
            <td class="indent">
              <strong>Escalation {{ percentage(data.escalationRate, '15.00') }}</strong>
            </td>
            <td class="amount-column">{{ sumInsuredValue(data.escalationAmount) }}</td>
            <td></td>
          </tr>
          <tr class="material-item-row compact-row">
            <td class="indent"><strong>Total Contract Price</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.totalContractPrice) }}</td>
            <td class="deductible-cell">
              {{ value(data.totalContractPriceDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row subsection-start-row">
            <td><strong>1.2 Materials or Item supplied by the principal(s)</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.principalMaterials) }}</td>
            <td class="deductible-cell">{{ value(data.principalMaterialsDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row">
            <td><strong>2.Construction Plant and Equipment</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.plantEquipment) }}</td>
            <td class="deductible-cell">{{ value(data.plantEquipmentDeductible, '') }}</td>
          </tr>
          <tr class="material-item-row">
            <td><strong>3.Construction Machinery according to attached list</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.constructionMachinery) }}</td>
            <td class="deductible-cell">
              {{ value(data.constructionMachineryDeductible, '') }}
            </td>
          </tr>
          <tr class="material-item-row">
            <td><strong>4.Clearance of Debris (internal only)</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.debrisClearance) }}</td>
            <td class="deductible-cell">{{ value(data.debrisClearanceDeductible, '') }}</td>
          </tr>
          <tr class="total-row">
            <td><strong>Total Sum Insured under Section I: Rs</strong></td>
            <td class="amount-column emphasis">{{ sumInsuredValue(data.sectionITotal) }}</td>
            <td></td>
          </tr>
        </tbody>
      </table>

      <table class="risk-table">
        <thead>
          <tr>
            <th>Risk</th>
            <th>Limit of Indemnity(1)</th>
            <th>Deductibles</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Earthquake,Volcanism,tsunami</td>
            <td>{{ value(data.earthquakeLimit, 'As Above') }}</td>
            <td>{{ value(data.earthquakeDeductible, 'As Above') }}</td>
          </tr>
          <tr>
            <td>Storm,Cyclone,flood,Inundation,landslide</td>
            <td>{{ value(data.stormLimit, 'As Above') }}</td>
            <td>{{ value(data.stormDeductible, 'As Above') }}</td>
          </tr>
          <tr>
            <td colspan="3">
              (1)Limit of Indemnity in respect of each and every loss of damage and/or series of
              losses or damage arising out of any one event
            </td>
          </tr>
        </tbody>
      </table>

      <div class="section-title section-two">
        <strong>Section II</strong><br /><strong>Third Party Liability</strong>
      </div>
      <table class="insured-table liability-table">
        <thead>
          <tr>
            <th>Insured Items</th>
            <th>Limit of Indemnity(2)</th>
            <th>Deductibles</th>
          </tr>
        </thead>
        <tbody>
          <tr class="liability-item-row">
            <td><strong>1.Bodily Injury</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.bodilyInjuryLimit) }}</td>
            <td class="deductible-cell">
              {{ value(data.bodilyInjuryDeductible, '') }}
            </td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>1.1 anyone person</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.anyOnePersonLimit) }}</td>
            <td class="deductible-cell">{{ value(data.anyOnePersonDeductible, '') }}</td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>1.2 total</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.totalBodilyInjuryLimit) }}</td>
            <td></td>
          </tr>
          <tr class="liability-item-row">
            <td><strong>2. Property Damage</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.propertyDamageLimit) }}</td>
            <td class="deductible-cell">{{ value(data.propertyDamageDeductible, '') }}</td>
          </tr>
          <tr class="total-row">
            <td><strong>Total Sum Insured under Section II: Rs</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.sectionIITotal) }}</td>
            <td></td>
          </tr>
          <tr class="total-row">
            <td><strong>Total Sum Insured under Section I: Rs</strong></td>
            <td class="amount-column">{{ sumInsuredValue(data.sectionITotal) }}</td>
            <td></td>
          </tr>
          <tr class="grand-total-row">
            <td>
              <strong
                >Total Sum Insured &nbsp;&nbsp; (Addition of Section I and Section II) : Rs</strong
              >
            </td>
            <td class="amount-column">
              <strong>{{ sumInsuredValue(data.overallTotal) }}</strong>
            </td>
            <td></td>
          </tr>
          <tr>
            <td colspan="3">
              (2)Limit of Indemnity in respect of any one accident or series of accidents arising
              out of any one event
            </td>
          </tr>
        </tbody>
      </table>

      <section class="period-box">
        <p><strong>Period of Insurance</strong></p>
        <p><strong>(Subject to the provisions concerning the Period of Cover)</strong></p>
        <div class="period-line">
          <span>from</span><strong>{{ value(data.periodFrom) }}</strong
          ><span>to</span><strong>{{ value(data.periodTo) }}</strong
          ><span>{{ data.maintenancePeriod }}</span>
        </div>
      </section>

      <section class="endorsement-box">
        <template v-if="data.generalTemplate">
          <div class="general-template-content">{{ data.generalTemplate }}</div>
          <p class="general-template-period">
            Contract Period &nbsp;&nbsp;&nbsp; From: &nbsp; {{ value(data.periodFrom) }} &nbsp; To:
            {{ value(data.periodTo) }}
          </p>
        </template>
        <template v-else>
          <p>Incorporated into this Policy is Questionnaire and Proposal.</p>
          <p>The following endorsements are attached to and form part of Policy.</p>
          <div class="endorsement-content">{{ value(data.endorsements, defaultEndorsements) }}</div>
          <div class="aog-text">
            <p>The Act of God (AOG) shall mean.</p>
            <p>a. Landslide, Rock slide, Subsidence</p>
            <p>b. Flood and Inundation.</p>
            <p>c. Storm, Tempest, Hurricane, Typhon, Cyclone,</p>
            <p>The risk of RSD/MD/ST. are not covered by this policy.</p>
            <p>
              Contract Period &nbsp;&nbsp;&nbsp; From: &nbsp; {{ value(data.periodFrom) }} &nbsp; To:
              {{ value(data.periodTo) }}
            </p>
          </div>
          <p class="foreign-note">
            <strong>Note:</strong>
            {{
              value(
                data.foreignDebrisNote,
                'Removal of Foreign Debris Removal does not cover by this policy.',
              )
            }}
          </p>
        </template>
      </section>

      <footer class="premium-footer">
        <table class="premium-table">
          <tbody>
            <tr v-for="(premium, index) in data.premiumLines" :key="`${premium.label}-${index}`">
              <td>{{ premium.label }}</td>
              <td>Rs</td>
              <td>{{ value(premium.amount, '0.00') }}</td>
            </tr>
            <tr>
              <td>Stamp Duty</td>
              <td>Rs</td>
              <td>{{ value(data.stampDuty, '0.00') }}</td>
            </tr>
            <tr>
              <td>Vat&nbsp;&nbsp;&nbsp; {{ percentage(data.vatRate, '13.00') }}</td>
              <td>Rs</td>
              <td>{{ value(data.vatAmount, '0.00') }}</td>
            </tr>
            <tr class="premium-total">
              <td><strong>Total Premium</strong></td>
              <td><strong>Rs</strong></td>
              <td>
                <strong>{{ value(data.totalPremium, '0.00') }}</strong>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="signature-copy">
          <p>
            In witness whereof the undersigned being duly authorized by the Company and behalf of
            the Company has hereinto set his hand
          </p>
          <p class="company-signature">
            for&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            {{ value(data.witnessCompanyName, 'Insurance Limited') }}
          </p>
          <p class="authorized">Authorised Signature</p>
          <div><strong>Name:</strong> {{ value(data.authorizedName, '') }}</div>
          <div><strong>Designation:</strong> {{ value(data.authorizedDesignation, '') }}</div>
        </div>
      </footer>
    </section>
  </article>
</template>

<script setup>
import ScheduleCompanyHeading from '../helpers/ScheduleCompanyHeading.vue'
import { useScheduleCompanyHeading } from '@/composables/useScheduleCompanyHeading'
import { useScheduleAgentDo } from '@/composables/useScheduleAgentDo'
const props = defineProps({ data: { type: Object, default: () => ({}) } })
const companyHeadingData = useScheduleCompanyHeading(() => props.data, 'en')

const defaultEndorsements = `003 Maintenance visit Cover.\n008 Concerning structure in earthquake zones.\n011 No works should be carried out during the rainy time subject to the monsoon clause.\n012 Exclusion of Loss or Damage of the completed work till/ up to the stated date.\n72 Hours Clause`
const value = (input, fallback = '........................') =>
  String(input ?? '').trim() || fallback
const sumInsuredValue = (input) => {
  const displayed = String(input ?? '').trim()
  if (!displayed) return ''

  const amount = Number(displayed.replace(/,/g, ''))
  return Number.isFinite(amount) && amount === 0 ? '' : displayed
}
const joined = (...parts) =>
  parts
    .map((part) => String(part ?? '').trim())
    .filter(Boolean)
    .join('\n') || '........................'
const percentage = (input, fallback) => `${value(input, fallback).replace(/\s*%$/, '')}%`
const agentDo = useScheduleAgentDo(() => props.data.agentNumber)
</script>

<style scoped>
.contractors-all-risk-schedule {
  --rule: #111;
  width: 100%;
  max-width: 900px;
  margin: 0 auto;
  box-sizing: border-box;
  padding: 8px;
  color: #111;
  background: #fff;
  font-family: Inter, Roboto, Arial, sans-serif;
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
  border: 1px solid var(--rule);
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
  border-top: 1px solid var(--rule);
  border-bottom: 1px solid var(--rule);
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
  border-top: 1px solid var(--rule);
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
  border-bottom: 2px solid var(--rule);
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
  .contractors-all-risk-schedule {
    max-width: none;
    padding: 4mm;
  }
  .contractors-all-risk-schedule.report-page {
    padding: 0.25in 0.5in 0.5in !important;
  }
  .schedule-body {
    width: 100%;
  }
}
</style>
