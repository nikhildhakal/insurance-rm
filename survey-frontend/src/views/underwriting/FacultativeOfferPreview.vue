<script setup>
import { computed } from 'vue'

const props = defineProps({ offer: { type: Object, required: true } })
const offerDate = computed(() => new Intl.DateTimeFormat('en-US', {
  weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
}).format(new Date()))
const format = value => Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const percent = value => value === undefined || value === null || value === '' ? '-' : Number(value).toFixed(4)
</script>

<template>
  <div class="space-y-4 text-sm text-gray-800 dark:text-gray-100">
    <div>
      <p class="font-medium">{{ offer.company.company_name }}</p>
      <p>{{ offer.companyAddress }}</p>
    </div>
    <div class="flex justify-between gap-4"><span>Ref No.: {{ offer.refNo }}</span><span>{{ offerDate }}</span></div>
    <p>Dear Sir,<br />We are pleased to offer Period Extension facultative Re-Insurance as below.</p>
    <div class="grid grid-cols-[9rem_1fr] gap-y-2">
      <span>Insured</span><span>{{ offer.insured }}</span>
      <span>Policy From</span><span>{{ offer.periodFrom }}</span>
      <span>Policy To</span><span>{{ offer.periodTo }}</span>
      <span>Total Premium</span><span>NRs. {{ format(offer.totalPremium) }}</span>
      <span>Personal Accident</span><span>NRs. {{ format(offer.personalAccident) }}</span>
      <span>RSD/MD/ST</span><span>NRs. {{ format(offer.rsdMdSt) }}</span>
      <span>Third Party</span><span>NRs. {{ format(offer.thirdParty) }}</span>
      <span>Risk Covered</span><span>{{ offer.riskCovered }}</span>
      <span>Sum Insured</span><span>NRs. {{ format(offer.row.sumInsured) }}</span>
      <span>Our Retention</span><span>NRs. {{ format(offer.retention) }}</span>
      <span>Facultative Offered</span><span>NRs. {{ format(offer.row.sumInsured) }}</span>
      <span>Gross Premium</span><span>NRs. {{ format(offer.row.premium) }}</span>
      <span>Period</span><span>{{ offer.periodFrom }} to {{ offer.periodTo }}</span>
      <span>Rate</span><span>@ {{ percent(offer.row.rate) }}%</span>
      <span>RI Commission</span><span>{{ percent(offer.row.rate) }}% including all Service Charges</span>
    </div>
    <p>Thanking You</p>
    <p class="pt-4">
      <span v-if="offer.senderName" class="block">{{ offer.senderName }}</span>
      <span v-if="offer.senderRole" class="block">{{ offer.senderRole }}</span>
      Reinsurance Department
    </p>
  </div>
</template>
