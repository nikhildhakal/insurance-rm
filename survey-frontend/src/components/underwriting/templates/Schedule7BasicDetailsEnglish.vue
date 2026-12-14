<template>
  <section class="block" lang="en">
    <h2>(A) Basic Details</h2>

    <table class="detail-table basic-table">
      <tbody>
        <tr v-for="(row, index) in basicPairRows" :key="`pair-${index}`">
          <td class="sn-cell">{{ row.leftNo }}</td>
          <td class="label-cell">{{ row.leftLabel }}</td>
          <td class="value-cell">{{ row.leftValue }}</td>
          <td class="sn-cell">{{ row.rightNo }}</td>
          <td class="label-cell">{{ row.rightLabel }}</td>
          <td class="value-cell">{{ row.rightValue }}</td>
        </tr>

        <tr v-for="row in basicSingleRows" :key="row.no">
          <td class="sn-cell">{{ row.no }}</td>
          <td class="label-cell" colspan="2">{{ row.label }}</td>
          <td class="value-cell" colspan="3">{{ row.value }}</td>
        </tr>
      </tbody>
    </table>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { toEnglishDigits } from '@/lib/nepaliNumbers'

const props = defineProps({
  invoiceData: {
    type: Object,
    default: () => ({}),
  },
})

const hasText = (value) => String(value ?? '').trim().length > 0
const fieldValue = (value, fallback = '-') => (hasText(value) ? toEnglishDigits(value) : fallback)
const blankDate = 'Year .......... Month .......... Day .......... Time ..........'

const basicPairRows = computed(() => [
  {
    leftNo: '1.',
    leftLabel: 'Policy No.',
    leftValue: fieldValue(props.invoiceData.policyNumber),
    rightNo: '2.',
    rightLabel: 'Type of Policy',
    rightValue: fieldValue(props.invoiceData.policyType),
  },
  {
    leftNo: '3.',
    leftLabel: "Insurer's Code No.",
    leftValue: fieldValue(props.invoiceData.insuredCode),
    rightNo: '4.',
    rightLabel: "Insurer's Branch Code No.",
    rightValue: fieldValue(props.invoiceData.branchCode),
  },
  {
    leftNo: '5.',
    leftLabel: 'Customer Code No.',
    leftValue: fieldValue(props.invoiceData.customerCode),
    rightNo: '6.',
    rightLabel: 'Previous Policy No. (if any)',
    rightValue: fieldValue(props.invoiceData.previousPolicyNumber),
  },
])

const basicSingleRows = computed(() => [
  { no: '7.', label: 'Full Name of the Insured', value: fieldValue(props.invoiceData.insuredFullName) },
  { no: '8.', label: 'Address', value: fieldValue(props.invoiceData.insuredAddress) },
  { no: '9.', label: 'Contact', value: fieldValue(props.invoiceData.contactDetails) },
  {
    no: '10.',
    label: 'Name of Mortgagee Institution (if any)',
    value: fieldValue(
      hasText(props.invoiceData.associatedInstitutionName)
        ? props.invoiceData.associatedInstitutionName
        : props.invoiceData.insuredFullName,
    ),
  },
  { no: '11.', label: 'Name of Institution with Insurable Interest (if any)', value: fieldValue(props.invoiceData.beneficiaryInstitutionName) },
  { no: '12.', label: 'Date of Issue', value: fieldValue(props.invoiceData.issueDateText, blankDate) },
  { no: '13.', label: 'Date of Expiry', value: fieldValue(props.invoiceData.expiryDateText, blankDate) },
  { no: '14.', label: 'Policy Period', value: fieldValue(props.invoiceData.policyPeriod) },
  { no: '15.', label: 'Place of Issue', value: fieldValue(props.invoiceData.issuePlace) },
  { no: '16.', label: "Insurance Agent's Name", value: fieldValue(props.invoiceData.agentName) },
  { no: '17.', label: 'Insurance Agent Licence No.', value: fieldValue(props.invoiceData.agentLicenseNo) },
  { no: '18.', label: 'Registration No.', value: fieldValue(props.invoiceData.agentRegistrationNo) },
  { no: '19.', label: 'Marketing Code', value: fieldValue(props.invoiceData.agentMarketingCode) },
  { no: '20', label: 'Tax Invoice (Bill) No. and Date', value: fieldValue(props.invoiceData.taxBillNoDate) },
  { no: '21', label: 'Receipt No., Date and Time', value: fieldValue(props.invoiceData.receiptNoDateTime) },
])
</script>
<style scoped>
@import '../../../assets/schedule7.css';
</style>
