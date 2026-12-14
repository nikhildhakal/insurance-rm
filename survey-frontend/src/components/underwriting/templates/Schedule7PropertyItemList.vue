<template>
  <section v-if="annex" class="schedule-page item-list-page" :lang="language">
    <h2 class="item-list-title">
      {{ text.titleBefore }}
      <span class="fill">{{ policyNumber || '....................' }}</span>
      {{ text.titleAfter }}
      <span class="fill">{{ dateText || '....................' }}</span>
    </h2>

    <template v-for="section in annex.sections" :key="section.key">
      <!-- Each group is its own unbreakable block, so a page never cuts a group in half. -->
      <div v-for="(group, groupIndex) in section.groups" :key="group.key" class="item-group">
        <table class="item-table">
          <colgroup>
            <col class="col-group-no" />
            <col class="col-sno" />
            <col
              v-for="(column, columnIndex) in annex.columns"
              :key="column.value"
              :class="columnIndex > 0 && column.numeric ? 'col-numeric' : ''"
            />
          </colgroup>
          <tbody>
            <tr v-if="annex.showSectionLabels && groupIndex === 0" class="section-row">
              <td :colspan="columnCount">{{ digits(section.label) }}</td>
            </tr>
            <tr class="group-title-row">
              <td class="center">{{ digits(group.number) }}</td>
              <td :colspan="columnCount - 1">{{ groupTitle(group.title) }}</td>
            </tr>
            <tr class="head-row">
              <td></td>
              <td class="center">{{ text.serial }}</td>
              <td v-for="column in annex.columns" :key="column.value" class="center">
                {{ column.label }}
              </td>
            </tr>
            <tr v-for="(item, itemIndex) in group.items" :key="itemIndex">
              <td></td>
              <td class="center">{{ digits(itemIndex + 1) }}</td>
              <td
                v-for="column in annex.columns"
                :key="column.value"
                :class="column.numeric ? 'num' : ''"
              >
                {{ cellText(column, item[column.value]) }}
              </td>
            </tr>
            <tr v-if="annex.totalColumn" class="sum-row">
              <td></td>
              <td v-if="sumLabelSpan > 0" :colspan="sumLabelSpan"></td>
              <td class="label">{{ text.groupSum }}</td>
              <td class="num">{{ formatAmount(group.total) }}</td>
              <td v-if="sumTrailingSpan > 0" :colspan="sumTrailingSpan"></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <div class="item-list-end">
      <table v-if="annex.totalColumn" class="item-table">
        <colgroup>
          <col class="col-group-no" />
          <col class="col-sno" />
          <col
            v-for="(column, columnIndex) in annex.columns"
            :key="column.value"
            :class="columnIndex > 0 && column.numeric ? 'col-numeric' : ''"
          />
        </colgroup>
        <tbody>
          <tr class="sum-row grand-total-row">
            <td></td>
            <td v-if="sumLabelSpan > 0" :colspan="sumLabelSpan"></td>
            <td class="label">{{ text.total }} {{ annex.totalLabel }}</td>
            <td class="num">{{ formatAmount(annex.grandTotal) }}</td>
            <td v-if="sumTrailingSpan > 0" :colspan="sumTrailingSpan"></td>
          </tr>
        </tbody>
      </table>

      <div class="item-list-sign">
        <p>{{ text.forCompany }} {{ companyName || text.companyFallback }}</p>
        <p class="sign-gap">{{ text.signature }}</p>
        <p>{{ text.staffName }}</p>
        <p>{{ text.designation }}</p>
        <p>{{ text.date }}</p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { toNepaliDigits } from '@/lib/nepaliNumbers'
import { stripNepaliParenthetical } from './data/scheduleLanguageData'
import { buildPropertyItemListAnnex } from './data/propertyItemListRelations'

const TEXT = {
  en: {
    titleBefore: 'List attaching to and forming part of Policy/Endorsement No.',
    titleAfter: 'Dated:',
    serial: 'S.No.',
    groupSum: 'Group Sum',
    total: 'Total',
    forCompany: 'For,',
    companyFallback: '...................... Insurance Limited',
    signature: 'Signature',
    staffName: 'Staff Name',
    designation: 'Designation',
    date: 'Date',
  },
  ne: {
    titleBefore: 'संलग्न सूची (यसको अभिन्न अङ्ग) – बीमालेख / पृष्ठाङ्कन नं.',
    titleAfter: 'मिति:',
    serial: 'क्र.सं.',
    groupSum: 'समूह जम्मा',
    total: 'जम्मा',
    forCompany: 'निमित्त,',
    companyFallback: '...................... इन्स्योरेन्स लिमिटेड',
    signature: 'हस्ताक्षर',
    staffName: 'कर्मचारीको नाम',
    designation: 'पद',
    date: 'मिति',
  },
}

const props = defineProps({
  properties: { type: Array, default: () => [] },
  fields: { type: Array, default: () => [] },
  policyNumber: { type: String, default: '' },
  policyDate: { type: String, default: '' },
  companyName: { type: String, default: '' },
  // The annex has always printed in English; 'ne' is used only where a caller asks for it.
  language: { type: String, default: 'en' },
  // Set by the English schedules: drop the "(Nepali)" part of stored option text. The annex under
  // the Nepali schedule keeps it, as it always has.
  englishOnly: { type: Boolean, default: false },
})

const text = computed(() => TEXT[props.language] || TEXT.en)
const digits = (value) => (props.language === 'ne' ? toNepaliDigits(String(value ?? '')) : value)
const dateText = computed(() => digits(props.policyDate))
const english = (value) => (props.englishOnly ? stripNepaliParenthetical(value) : value)
const groupTitle = (title) => english(title)

const annex = computed(() =>
  buildPropertyItemListAnnex(props.properties, props.fields, props.language),
)

// Group-number column + S.No. column + one per item column.
const columnCount = computed(() => 2 + (annex.value?.columns.length || 0))
const totalIndex = computed(() =>
  annex.value ? annex.value.columns.findIndex((column) => column.value === annex.value.totalColumn) : -1,
)
// "Group Sum" sits in the cell right before the total; S.No. + item columns before it fill the gap.
const sumLabelSpan = computed(() => Math.max(totalIndex.value, 0))
const sumTrailingSpan = computed(() =>
  annex.value ? annex.value.columns.length - totalIndex.value - 1 : 0,
)

const formatAmount = (value) => {
  const number = Number(value) || 0
  return number === 0
    ? '-'
    : digits(number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
}

const cellText = (column, value) => {
  if (value === undefined || value === null || value === '') return ''
  if (column.value === annex.value?.totalColumn) return formatAmount(value)
  if (column.control === 'select') {
    const option = column.options?.find((item) => String(item.value) === String(value))
    return digits(english(option?.label || value))
  }
  return digits(value)
}
</script>

<style scoped>
/* Same sheet size and margins as the schedule page in Schedule7Property.vue. */
.item-list-page {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  margin: 0 auto;
  padding: 4mm 4mm 4mm;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', Arial, sans-serif;
  font-size: 12px;
  line-height: 1.35;
  color: #111;
  break-before: page;
  page-break-before: always;
}

.item-list-title {
  margin: 0 0 2mm;
  font-size: 13px;
  font-weight: 700;
  text-align: center;
}

.item-list-title .fill {
  font-weight: 600;
}

.item-group,
.item-list-end {
  break-inside: avoid;
  page-break-inside: avoid;
}

.item-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

/* Consecutive group tables share one border line so the list reads as one grid. */
.item-group + .item-group .item-table,
.item-list-end .item-table {
  margin-top: -1px;
}

.item-table td {
  border: 1px solid #222;
  padding: 0.6mm 1.2mm;
  vertical-align: top;
  overflow-wrap: anywhere;
}

.col-group-no {
  width: 8mm;
}

.col-sno {
  width: 12mm;
}

.col-numeric {
  width: 34mm;
}

.center {
  text-align: center;
}

.num {
  text-align: right;
}

.section-row td,
.group-title-row td,
.head-row td,
.sum-row td {
  font-weight: 700;
}

.head-row td:nth-child(2) {
  text-decoration: underline;
}

.item-list-sign {
  margin-top: 10mm;
  margin-left: auto;
  width: 45%;
}

.item-list-sign p {
  margin: 0 0 1mm;
}

.item-list-sign .sign-gap {
  margin-top: 12mm;
}

@media screen {
  .item-list-page {
    border-top: 1px dashed #9ca3af;
  }
}

@media print {
  .item-list-page {
    width: 210mm;
    min-height: 297mm;
    padding: 7mm 10mm 7mm 15mm;
    -webkit-box-decoration-break: clone;
    box-decoration-break: clone;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .item-group,
  .item-list-end {
    break-inside: avoid !important;
    page-break-inside: avoid !important;
  }
}
</style>
