<template>
  <AgricultureInsuranceScheduleLayoutEnglish
    v-if="config"
    :schedule-class="config.scheduleClass"
    :fallback-title="config.fallbackTitle"
    :show-dynamic-tables="Boolean(flags.showDynamicTables)"
    :inline-schedule-title="Boolean(flags.inlineScheduleTitle)"
    :owner-name-label="config.ownerNameLabel"
    :owner-show-occupation="Boolean(flags.ownerShowOccupation)"
    :owner-show-email="Boolean(flags.ownerShowEmail)"
    :show-variety="Boolean(flags.showVariety)"
    :variety-after-period="Boolean(flags.varietyAfterPeriod)"
    :variety-label="config.varietyLabel"
    :variety-value="config.varietyValue"
    :variety-rows="varietyRows"
    :location-title="config.locationTitle"
    :location-leading-label="config.locationLeadingLabel"
    :location-leading-value="field('leading')"
    :location-tail-label="config.locationTailLabel"
    :location-tail-value="field('tail')"
    :location-address="field('address')"
    :location-province="field('province')"
    :location-district="field('district')"
    :location-municipality="field('municipality')"
    :location-ward-number="field('wardNumber')"
    :location-tole="field('tole')"
    :policy-agent-heading="config.policyAgentHeading"
    :policy-agent-name-label="config.policyAgentNameLabel"
    :policy-total-count-label="config.policyTotalCountLabel"
    :policy-total-count-value="field('totalCount')"
    :policy-extra-rows="policyExtraRows"
    :policy-extra-paragraphs="policyExtraParagraphs"
    :premium-mode="config.premiumMode"
    :total-sum-insured-label="config.totalSumInsuredLabel"
    :show-terms="Boolean(flags.showTerms)"
    :crop-name="config.cropName"
    :terms-intro="resolve(config.termsIntro)"
    :terms-notices="config.termsNotices"
    :terms-items="config.termsItems"
    :terms-footer="config.termsFooter"
    :use-default-terms-content="flags.useDefaultTermsContent !== false"
    :show-accident-cover-note="Boolean(flags.showAccidentCoverNote)"
    :expanded-terms="Boolean(flags.expandedTerms)"
    :authorization-field-order="config.authorizationFieldOrder"
    :compact-authorization="Boolean(flags.compactAuthorization)"
    :note-text="config.noteText"
    :data="data"
    :selected-product="selectedProduct"
  >
    <template v-if="config.groupStatus" #afterLowerGrid>
      <InfoRow
        language="en"
        :label="config.groupStatus.label"
        :value="data[config.groupStatus.field]"
      />
    </template>
  </AgricultureInsuranceScheduleLayoutEnglish>
</template>

<script setup>
import { computed } from 'vue'
import AgricultureInsuranceScheduleLayoutEnglish from '@/components/underwriting/templates/AgricultureInsuranceScheduleLayoutEnglish.vue'
import InfoRow from '@/components/underwriting/templates/ScheduleInfoRow.vue'
import { agricultureEnglishScheduleConfig } from '@/components/underwriting/templates/data/agricultureEnglishScheduleConfig'

const props = defineProps({
  scheduleKey: { type: String, required: true },
  data: { type: Object, default: () => ({}) },
  selectedProduct: { type: Object, default: () => ({}) },
})

const config = computed(() => agricultureEnglishScheduleConfig[props.scheduleKey])
const flags = computed(() => config.value?.flags || {})
const field = (name) => {
  const dataKey = config.value?.fields?.[name]
  return dataKey ? (props.data?.[dataKey] ?? '') : ''
}
const resolve = (value) => (typeof value === 'function' ? value(props.data) : value || '')
const policyExtraRows = computed(() =>
  (config.value?.policyExtraRows || []).map((row) => ({
    label: row.label,
    value: props.data?.[row.field],
  })),
)
const policyExtraParagraphs = computed(() => {
  const paragraphs = config.value?.policyExtraParagraphs
  return typeof paragraphs === 'function' ? paragraphs(props.data) : paragraphs || []
})
const varietyRows = computed(() =>
  (config.value?.varietyRows || []).map((row) => ({
    label: row.label,
    value: row.literal ?? (props.data?.[row.field] || row.fallback || ''),
  })),
)
</script>
