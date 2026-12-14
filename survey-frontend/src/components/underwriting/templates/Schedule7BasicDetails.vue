<template>
  <section class="block">
    <h2>(क) मूलभूत विवरण</h2>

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
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({
  invoiceData: {
    type: Object,
    default: () => ({}),
  },
})

const display = value => toNepaliDigits(value ?? '')
const hasText = value => String(value ?? '').trim().length > 0
const fieldValue = (value, fallback = '-') => (hasText(value) ? display(value) : fallback)
// Policy numbers stay in English digits.
const englishFieldValue = (value, fallback = '-') => (hasText(value) ? toEnglishDigits(value) : fallback)

const basicPairRows = computed(() => [
  {
    leftNo: '१.',
    leftLabel: 'बीमालेख नं.',
    leftValue: englishFieldValue(props.invoiceData.policyNumber),
    rightNo: '२.',
    rightLabel: 'बीमालेखको प्रकार',
    rightValue: fieldValue(props.invoiceData.policyType),
  },
  {
    leftNo: '३.',
    leftLabel: 'बीमकको कोड नं.',
    leftValue: fieldValue(props.invoiceData.insuredCode),
    rightNo: '४.',
    rightLabel: 'बीमकको शाखाको कोड नं.',
    rightValue: fieldValue(props.invoiceData.branchCode),
  },
  {
    leftNo: '५.',
    leftLabel: 'ग्राहक कोड नं.',
    leftValue: fieldValue(props.invoiceData.customerCode),
    rightNo: '६.',
    rightLabel: 'पूर्व बीमालेख नं. (यदि भए)',
    rightValue: englishFieldValue(props.invoiceData.previousPolicyNumber),
  },
])

const basicSingleRows = computed(() => [
  { no: '७.', label: 'बीमितको पूरा नाम थर', value: fieldValue(props.invoiceData.insuredFullName) },
  { no: '८.', label: 'ठेगाना', value: fieldValue(props.invoiceData.insuredAddress) },
  { no: '९.', label: 'सम्पर्क', value: fieldValue(props.invoiceData.contactDetails) },
  { no: '१०.', label: 'धितोबन्धक लिने संस्थाको नाम (यदि भए)', value: fieldValue(hasText(props.invoiceData.associatedInstitutionName) ? props.invoiceData.associatedInstitutionName : props.invoiceData.insuredFullName) },
  { no: '११.', label: 'बीमायोग्य हित रहने संस्थाको नाम (यदि भए)', value: fieldValue(props.invoiceData.beneficiaryInstitutionName) },
  { no: '१२.', label: 'बीमालेख जारी मिति', value: fieldValue(props.invoiceData.issueDateText, 'साल .......... महिना .......... गते .......... बजे') },
  { no: '१३.', label: 'बीमालेख समाप्ति मिति', value: fieldValue(props.invoiceData.expiryDateText, 'साल .......... महिना .......... गते .......... बजे') },
  { no: '१४.', label: 'बीमालेखको अवधि', value: fieldValue(props.invoiceData.policyPeriod) },
  { no: '१५.', label: 'बीमालेख जारी भएको स्थान', value: fieldValue(props.invoiceData.issuePlace) },
  { no: '१६.', label: 'बीमा अभिकर्ताको नाम', value: fieldValue(props.invoiceData.agentName) },
  { no: '१७.', label: 'बीमा अभिकर्ता इजाजतपत्र नं.', value: fieldValue(props.invoiceData.agentLicenseNo) },
  { no: '१८.', label: 'दर्ता नं', value: fieldValue(props.invoiceData.agentRegistrationNo) },
  { no: '१९.', label: 'मार्केटिङ कोड', value: fieldValue(props.invoiceData.agentMarketingCode) },
  { no: '२०', label: 'कर बिजक (विल) को नं. र मिति', value: fieldValue(props.invoiceData.taxBillNoDate) },
  { no: '२१', label: 'रसिदको नं., मिति र समय', value: fieldValue(props.invoiceData.receiptNoDateTime) },
])
</script>
<style scoped>
@import '../../../assets/schedule7.css';
</style>
