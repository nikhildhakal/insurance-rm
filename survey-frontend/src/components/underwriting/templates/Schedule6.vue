<template>
  <article class="schedule-six watermarked-schedule" :lang="language">
    <section class="schedule-six-page" :class="{ 'motor-compact-page': compactMotorMargins }">
      <header class="schedule-six-header">
        <p>{{ displayValue(companyName || (language === 'en' ? '................ Co. Ltd.' : '................ कम्पनी लि.')) }}</p>
        <h1>{{ text('बीमाशुल्क गणना तालिका') }}</h1>
        <div class="schedule-six-policy-details">
          <span><strong>{{ text('बीमालेख नं.') }}:</strong> {{ displayValue(policy.policy_number ?? '') }}</span>
          <span><strong>{{ text('जारी मिति') }}:</strong> {{ displayValue(formatFieldValue('date', policy.issue_date_ad)) }}</span>
        </div>
      </header>

      <h2>{{ displayValue('१.') }} {{ displayValue(selectedProductName) }} ({{ governmentTypeLabel }}) {{ text('को बीमाशुल्क गणना तालिका:') }}</h2>

      <table class="premium-table">
        <colgroup>
          <col class="marker-column" />
          <col class="description-column" />
          <col class="value-column" />
        </colgroup>
        <tbody>
          <template v-for="row in effectiveRows" :key="row.id">
            <tr v-if="row.type === 'group'" class="section-heading-row">
              <th class="section-marker">{{ displayValue(row.suffix) }}</th>
              <th class="section-title">{{ localizedRowDescription(row) }}</th>
              <th class="section-value"></th>
            </tr>
            <tr
              v-else
              :class="[
                'calculation-row',
                {
                  'total-row': row.total,
                  'blank-row': row.blank,
                },
              ]"
            >
              <td class="marker-cell"></td>
              <td class="description-cell" :class="{ 'amount-value--strong': row.strong }">{{ localizedRowDescription(row) }}</td>
              <td class="value-cell">
                <div class="value-content">
                  <span class="currency-value" :class="{ 'amount-value--strong': row.strong }">{{ language === 'en' ? 'Rs.' : (row.currency ?? 'रु.') }}</span>
                  <span class="amount-value" :class="{ 'amount-value--strong': row.strong }">{{ displayValue(formatNepaliAmount(row.amount)) }}</span>
                  <span class="reference-value">{{ formatPremiumSuffix(row.suffix ?? row.reference) }}</span>
                </div>
              </td>
            </tr>
          </template>
          <tr class="summary-row">
            <td class="marker-cell"></td>
            <td class="description-cell summary-label">{{ text('टिकट') }}</td>
            <td class="value-cell summary-value">
              <div class="value-content">
                <span class="currency-value"><strong>{{ language === 'en' ? 'Rs.' : 'रु.' }}</strong></span>
                <span class="amount-value"><strong>{{ displayValue(formatNepaliAmount(data.ticketFee)) }}</strong></span>
                <span class="reference-value"></span>
              </div>
            </td>
          </tr>
          <tr class="summary-row">
            <td class="marker-cell"></td>
            <td class="description-cell summary-label">{{ displayValue(`${data.vatRate ?? '......'} % ${text('मूल्य अभिवृद्धि कर')}`) }}</td>
            <td class="value-cell summary-value">
              <div class="value-content">
                <span class="currency-value"><strong>{{ language === 'en' ? 'Rs.' : 'रु.' }}</strong></span>
                <span class="amount-value"><strong>{{ displayValue(formatNepaliAmount(data.vatAmount)) }}</strong></span>
                <span class="reference-value"></span>
              </div>
            </td>
          </tr>
          <tr class="summary-row summary-total-row">
            <td class="marker-cell"></td>
            <td class="description-cell summary-label">{{ text('कुल बीमाशुल्क') }}</td>
            <td class="value-cell summary-value">
              <div class="value-content">
                <span class="currency-value">{{ language === 'en' ? 'Rs.' : 'रु.' }}</span>
                <span class="amount-value">{{ displayValue(formatNepaliAmount(data.totalPremium)) }}</span>
                <span class="reference-value"></span>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <footer class="schedule-six-authorization">
        <div class="authorization-box">
          <p>{{ text('बीमक तर्फबाट अधिकार प्राप्त अधिकारीको -') }}</p>
          <ScheduleField :label="text('दस्तखत')" :value="displayValue(data.authorizedSignature)" :english-value="language === 'en'" />
          <ScheduleField :label="text('नाम थर')" :value="displayValue(data.authorizedName)" :english-value="language === 'en'" />
          <ScheduleField :label="text('छाप')" :value="displayValue(data.authorizedStamp)" :english-value="language === 'en'" />
          <ScheduleField :label="text('दर्जा')" :value="displayValue(data.authorizedDesignation)" :english-value="language === 'en'" />
        </div>
      </footer>

      <!-- <section v-if="effectiveNotes.length" class="schedule-notes">
        <h2>द्रष्टव्य:</h2>
        <div v-for="(note, index) in effectiveNotes" :key="index" class="note-item">
          <span>({{ displayValue(schedule6NoteMarker(index)) }})</span>
          <p>{{ displayValue(note) }}</p>
        </div>
      </section> -->
    </section>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { toEnglishDigits, toNepaliDigits, formatNepaliAmount } from '@/lib/nepaliNumbers'
import { formatFieldValue } from '@/lib/fieldValueFormatter'
import ScheduleField from '../helpers/ScheduleField.vue'

const defaultTableData = [
  {
    id: 'own-damage',
    marker: 'अ)',
    title: 'सवारी साधनको क्षति / हानि-नोक्सानी विरुद्धको बीमा तथा दुर्घटना बीमा वापत:',
    rows: [
      {
        id: 'declared-value-premium',
        description: 'सि.सि. तथा घोषित मूल्य (सरसामान सहित) अनुसार बीमाशुल्क (घोषित मूल्यको ..... %)',
        currency: 'रु.',
        reference: '“क”',
      },
      {
        id: 'vehicle-age-loading',
        description: 'सवारी साधन ..... वर्ष पुरानो भए वापत थप बीमाशुल्क: “क” को ..... %',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'subtotal-b',
        description: '',
        currency: 'रु.',
        reference: '“ख”',
        blank: true,
      },
      {
        id: 'voluntary-excess-discount',
        description: 'बीमित स्वयंले व्यहोर्ने स्वेच्छिक अधिक रु. ..... वापत छुट: “ख” को ..... %',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'subtotal-c',
        description: '',
        currency: 'रु.',
        reference: '“ग”',
        blank: true,
      },
      {
        id: 'no-claim-discount',
        description: '..... वर्षसम्म दावी नगरे वापत छुट: “ग” को ..... प्रतिशत',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'subtotal-d',
        description: '',
        currency: 'रु.',
        reference: '“घ”',
        blank: true,
      },
      {
        id: 'direct-insurance-discount',
        description: 'प्रत्यक्ष बीमा वापत छुट: “घ” को १० प्रतिशत',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'own-damage-total',
        description: 'जम्मा (न्यूनतम रु. १००० हुनुपर्ने)',
        currency: 'रु.',
        reference: '',
        total: true,
      },
    ],
  },
  {
    id: 'third-party',
    marker: 'आ)',
    title: 'तेस्रो पक्ष प्रतिको दायित्व बीमा वापत:',
    rows: [
      {
        id: 'third-party-base-premium',
        description: 'सि. सि. अनुसारको बीमाशुल्क',
        currency: 'रु.',
        reference: '“ङ”',
      },
      {
        id: 'third-party-no-claim-discount',
        description: '..... वर्षसम्म दावी नगरे वापत छुट: “ङ” को ..... प्रतिशत',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'third-party-total',
        description: 'जम्मा',
        currency: 'रु.',
        reference: '',
        total: true,
      },
    ],
  },
  {
    id: 'risk-group',
    marker: 'इ)',
    title: 'जोखिम समूह थप गरे वापत:',
    rows: [
      {
        id: 'riot-strike-malicious-damage',
        description: '(क) हुलदंगा, हडताल र द्वेष (रिसइवी) पूर्ण कार्य (घोषित मूल्यको ..... का दरले)',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'terrorism-sabotage',
        description: '(ख) आतंककारी तथा विध्वंसात्मक कार्य (घोषित मूल्यको ..... का दरले)',
        currency: 'रु.',
        reference: '',
      },
      {
        id: 'risk-group-total',
        description: 'जम्मा',
        currency: 'रु.',
        reference: '',
        total: true,
      },
    ],
  },
]

const props = defineProps({
  language: {
    type: String,
    default: 'ne',
  },
  data: {
    type: Object,
    default: () => ({}),
  },
  notes: {
    type: [Array, String],
    default: undefined,
  },
  rows: {
    type: Array,
    default: () => [],
  },
  tableData: {
    type: Array,
    default: () => [],
  },
  selectedProduct: {
    type: Object,
    default: () => ({})
  },
  compactMotorMargins: {
    type: Boolean,
    default: false,
  },
  policy: {
    type: Object,
    default: () => ({}),
  },
  companyName: {
    type: String,
    default: '',
  },
})

const governmentTypeLabel = computed(() => {
  const governmentTypes = [
    props.policy.government_type,
    ...Object.entries(props.policy)
      .filter(([key]) => key.startsWith('government_type_'))
      .map(([, value]) => value),
  ].map(value => String(value ?? '').trim().toLowerCase())
  const governmentType = governmentTypes.find(value => (
    value === 'government' || value === 'non_government'
  ))

  if (props.language === 'en') {
    return governmentType === 'government' ? 'Government' : 'Non-Government'
  }
  return governmentType === 'government' ? 'सरकारी' : 'सरकारी बाहेक'
})
const displayValue = (value, fallback = '') => props.language === 'en'
  ? toEnglishDigits(value ?? fallback)
  : toNepaliDigits(value ?? fallback)

const englishText = {
  'बीमाशुल्क गणना तालिका': 'Premium Calculation Table',
  'बीमालेख नं.': 'Policy No.',
  'जारी मिति': 'Date of Issue',
  'को बीमाशुल्क गणना तालिका:': 'Premium Calculation Table:',
  'टिकट': 'Stamp Duty',
  'मूल्य अभिवृद्धि कर': 'Value Added Tax',
  'कुल बीमाशुल्क': 'Total Premium',
  'बीमक तर्फबाट अधिकार प्राप्त अधिकारीको -': 'Authorized Officer on behalf of the Insurer:',
  'दस्तखत': 'Signature',
  'नाम थर': 'Name',
  'छाप': 'Stamp',
  'दर्जा': 'Designation',
  'सरकारी': 'Government',
  'सरकारी बाहेक': 'Non-Government',
}
const text = value => props.language === 'en' ? (englishText[value] ?? displayValue(value)) : displayValue(value)
const selectedProductName = computed(() => (
  props.selectedProduct?.product_name_en ||
  props.selectedProduct?.product_name_english ||
  props.selectedProduct?.product_name ||
  props.selectedProduct?.product_name_np ||
  ''
))

const englishRowText = {
  'own-damage': 'Premium for insurance against damage or loss of the vehicle and personal accident insurance:',
  'third-party': 'Premium for third-party liability insurance:',
  'risk-group': 'Additional premium for optional risk groups:',
  'declared-value-premium': 'Premium according to cubic capacity and declared value (including accessories) (.....% of the declared value)',
  'vehicle-age-loading': 'Additional premium for a vehicle ..... years old: .....% of (A)',
  'subtotal-b': '',
  'voluntary-excess-discount': 'Discount for voluntary excess of Rs. ..... borne by the insured: .....% of (B)',
  'subtotal-c': '',
  'no-claim-discount': 'Discount for no claims for ..... years: .....% of (C)',
  'subtotal-d': '',
  'direct-insurance-discount': 'Discount for direct insurance: 10% of (D)',
  'own-damage-total': 'Total (minimum Rs. 1,000)',
  'third-party-base-premium': 'Premium according to cubic capacity',
  'third-party-no-claim-discount': 'Discount for no claims for ..... years: ..... percent of (E)',
  'third-party-total': 'Total',
  'riot-strike-malicious-damage': '(a) Riot, strike and malicious damage (at the rate of ..... on the declared value)',
  'terrorism-sabotage': '(b) Terrorism and sabotage (at the rate of ..... on the declared value)',
  'risk-group-total': 'Total',
}
const englishTextByDescription = Object.fromEntries(
  defaultTableData.flatMap(section => [
    [section.title, englishRowText[section.id]],
    ...section.rows.map(row => [row.description, englishRowText[row.id]]),
  ]).filter(([description, translation]) => description && translation !== undefined),
)

const localizedRowDescription = row => {
  if (props.language !== 'en') return displayValue(row.description)
  return displayValue(row.englishDescription || englishRowText[row.id] || englishTextByDescription[row.description] || row.description)
}

const formatPremiumSuffix = value => {
  let suffix = String(value ?? '').trim().replace(/^\(/, '').replace(/\)$/, '')
  if (props.language === 'en') {
    suffix = suffix.replace(/[कखगघङ]/g, letter => ({
      क: 'A',
      ख: 'B',
      ग: 'C',
      घ: 'D',
      ङ: 'E',
    })[letter])
  }
  return suffix ? `(${displayValue(suffix)})` : ''
}

const effectiveRows = computed(() => {
  if (props.rows.length) {
    const letters = ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ए', 'ऐ', 'ओ', 'औ']
    let groupIndex = 0
    let previousNonZeroAmount = null
    let hasZeroAmountBefore = false

    return props.rows.reduce((visibleRows, row) => {
      if (row.type === 'group') {
        const letter = letters[groupIndex++]
        previousNonZeroAmount = null
        hasZeroAmountBefore = false
        visibleRows.push({ ...row, suffix: letter ? `${props.language === 'en' ? String.fromCharCode(65 + groupIndex - 1) : letter})` : '' })
        return visibleRows
      }

      const amountText = row.amount == null ? '' : toEnglishDigits(row.amount).replace(/,/g, '').trim()
      const amount = amountText === '' ? null : Number(amountText)
      const isFiniteAmount = amount !== null && Number.isFinite(amount)

      if (isFiniteAmount && amount === 0) {
        hasZeroAmountBefore = true
        return visibleRows
      }

      if (
        isFiniteAmount &&
        hasZeroAmountBefore &&
        previousNonZeroAmount !== null &&
        amount === previousNonZeroAmount
      ) {
        hasZeroAmountBefore = false
        return visibleRows
      }

      hasZeroAmountBefore = false
      if (isFiniteAmount) previousNonZeroAmount = amount
      visibleRows.push(row)
      return visibleRows
    }, [])
  }

  const sections = props.tableData.length ? props.tableData : defaultTableData

  const rows = sections.flatMap((section, index) => [
    {
      id: `group-${section.id}`,
      type: 'group',
      suffix: props.language === 'en' ? `${String.fromCharCode(65 + index)})` : section.marker,
      description: section.title,
    },
    ...section.rows.map(row => ({ amount: '', type: 'field', ...row })),
  ])

  if (rows.length) {
    rows[rows.length - 1] = { ...rows[rows.length - 1], strong: true }
  }

  return rows
})
</script>

<style scoped>
.schedule-six {
  width: 100%;
  margin: 0;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', 'Arial', 'Helvetica', sans-serif;
  font-size: 14px;
  line-height: 1.35;
}

.schedule-six[lang="en"] {
  font-family: Arial, Helvetica, sans-serif;
}

.schedule-six-page {
  min-height: 297mm;
  box-sizing: border-box;
  padding: 13mm 12mm 14mm;
  background: #fff;
}

.schedule-six-page.motor-compact-page,
.schedule-six-page.motor-compact-page.report-page {
  padding: 0 1mm 3mm 3mm !important;
}

.schedule-six-authorization {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 48%;
  margin-top: 1mm;
  padding: 5px 0;
}

.authorization-box {
  grid-column: 2;
  min-height: 78px;
  padding: 0 5px;
}

.authorization-box p {
  margin: 0 0 2px;
}

.schedule-six-header {
  text-align: center;
  font-weight: 700;
}

.schedule-six-header p,
.schedule-six-header h1 {
  margin: 0;
  font-size: 16px;
  line-height: 1.45;
}

.schedule-six-policy-details {
  display: flex;
  justify-content: space-between;
  margin-top: 6px;
  font-size: 13px;
  font-weight: 400;
}

.schedule-six-page > h2 {
  margin: 10px 0 18px;
  font-size: 15px;
  font-weight: 700;
}

.premium-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.premium-table th,
.premium-table td {
  height: 30px;
  padding: 4px 7px;
  border: 1px solid #222;
  vertical-align: middle;
  overflow-wrap: anywhere;
}

.amount-value--strong {
  font-weight: 700;
}

.marker-column {
  width: 7%;
}

.description-column {
  width: 70%;
}

.value-column {
  width: 23%;
}

.section-marker {
  padding: 5px 3px !important;
  vertical-align: top !important;
  font-weight: 400;
  text-align: center;
}

.section-title {
  text-align: left;
  font-weight: 700;
}

.section-value {
  width: 23%;
}

.marker-cell {
  width: 7%;
}

.description-cell {
  width: 70%;
}

.value-cell {
  white-space: nowrap;
}

.value-content {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 5px;
  align-items: center;
}

.currency-value {
  text-align: left;
}

.amount-value {
  min-width: 0;
  text-align: right;
  overflow-wrap: anywhere;
  white-space: normal;
}

.reference-value {
  min-width: 20px;
  text-align: right;
}

.blank-row td {
  height: 25px;
}

.summary-row td {
  height: 26px;
  border: 1px solid #222;
}

.summary-label {
  font-weight: 700;
}

.summary-total-row .summary-label,
.summary-total-row .summary-value {
  font-weight: 700;
}

.total-row .description-cell {
  font-weight: 700;
  text-align: right;
}

.total-row .value-cell {
  font-weight: 700;
}

.schedule-notes {
  margin-top: 14px;
  font-size: 13px;
}

.schedule-notes h2 {
  display: inline;
  margin: 0;
  font-size: inherit;
  font-weight: 700;
  text-decoration: underline;
  text-underline-offset: 2px;
}

.note-item {
  display: grid;
  grid-template-columns: 32px 1fr;
  gap: 6px;
  margin-left: 42px;
}

.note-item p {
  margin: 0 0 5px;
  line-height: 1.65;
  text-align: justify;
}

@media (max-width: 700px) {
  .schedule-six {
    min-width: 680px;
  }
}

@media print {
  .schedule-six {
    width: 100%;
    print-color-adjust: exact;
  }

  .schedule-six-page {
    min-height: 297mm;
  }
}
</style>
