<template>
  <article class="schedule-five watermarked-schedule" lang="ne">
    <section class="schedule-five-page">
      <header class="schedule-five-header">
        <p>अनुसूची - ५</p>
        <p>(दफा २.१२ सँग सम्बन्धित)</p>
        <div class="form-title-row">
          <h1>१. {{ selectedProduct?.product_name_np }} बीमाको प्रस्ताव फाराम:</h1>
          <strong>({{ displayValue(data.governmentTypeLabel || 'सरकारी /सरकारी बाहेक') }})</strong>
        </div>
      </header>

      <table class="identity-table form-table">
        <tbody>
          <tr>
            <th rowspan="5" class="vertical-heading">प्रस्तावकको</th>
            <td>पूरा नाम :</td>
            <td class="answer-cell">{{ displayValue(data.proposerName) }}</td>
            <th rowspan="5" class="vertical-heading related-heading">प्रस्तावित अन्य व्यक्तिको विवरण</th>
            <td>पूरा नाम :</td>
            <td class="answer-cell">{{ displayValue(data.relatedPersonName) }}</td>
          </tr>
          <tr>
            <td>ठेगाना :</td>
            <td class="answer-cell">{{ displayValue(data.proposerAddress) }}</td>
            <td>ठेगाना :</td>
            <td class="answer-cell">{{ displayValue(data.relatedPersonAddress) }}</td>
          </tr>
          <tr>
            <td>टेलिफोन :</td>
            <td class="answer-cell">{{ displayValue(data.proposerTelephone) }}</td>
            <td>टेलिफोन :</td>
            <td class="answer-cell">{{ displayValue(data.relatedPersonTelephone) }}</td>
          </tr>
          <tr>
            <td>ई-मेल :</td>
            <td class="answer-cell">{{ displayValue(data.proposerEmail) }}</td>
            <td>ई-मेल :</td>
            <td class="answer-cell">{{ displayValue(data.relatedPersonEmail) }}</td>
          </tr>
          <tr>
            <td>पेशा :</td>
            <td class="answer-cell">{{ displayValue(data.proposerOccupation) }}</td>
            <td>पेशा :</td>
            <td class="answer-cell">{{ displayValue(data.relatedPersonOccupation) }}</td>
          </tr>
        </tbody>
      </table>

      <table class="motorcycle-table form-table">
        <tbody>
          <tr>
            <th rowspan="7" class="vertical-heading">प्रस्तावित {{ selectedProduct?.product_name_np }}को</th>
            <td>इन्जिन नं.:</td>
            <td class="answer-cell">{{ displayValue(data.engineNumber) }}</td>
            <td>च्यासिस नं.:</td>
            <td class="answer-cell">{{ displayValue(data.chassisNumber) }}</td>
          </tr>
          <tr>
            <td>दर्ता नं.:</td>
            <td class="answer-cell">{{ displayValue(data.registrationNumber) }}</td>
            <td>बनाउने कम्पनी:</td>
            <td class="answer-cell">{{ displayValue(data.manufacturer) }}</td>
          </tr>
          <tr>
            <td>बनोट:</td>
            <td class="answer-cell">{{ displayValue(data.make) }}</td>
            <td>मोडेल:</td>
            <td class="answer-cell">{{ displayValue(data.model) }}</td>
          </tr>
          <tr>
            <td>बनेको वर्ष:</td>
            <td class="answer-cell">{{ displayValue(data.manufacturedYear) }}</td>
            <td>घन क्षमता (क्यूविक क्यापासिटी):</td>
            <td class="answer-cell">{{ displayValue(data.cubicCapacity) }}</td>
          </tr>
          <tr>
            <td colspan="2">सरसामान बाहेक {{ selectedProduct?.product_name_np }}को घोषित मूल्य: <span class="inline-answer">{{ displayValue(data.vehicleDeclaredValue) }}</span></td>
            <td>दर्ता मिति:</td>
            <td class="answer-cell">{{ displayValue(data.registrationDate) }}</td>
          </tr>
          <tr>
            <td colspan="2">सरसामानको विवरण सहित घोषित मूल्य: <span class="inline-answer">{{ displayValue(data.accessoriesDeclaredValue) }}</span></td>
            <td>खरिद मिति:</td>
            <td class="answer-cell">{{ displayValue(data.purchaseDate) }}</td>
          </tr>
          <tr>
            <td colspan="2">जम्मा घोषित मूल्य: <span class="inline-answer">{{ displayValue(data.totalDeclaredValue) }}</span></td>
            <td>खरिदको समयमा नयाँ वा पुरानो:</td>
            <td class="answer-cell">{{ displayValue(data.purchaseCondition) }}</td>
          </tr>
        </tbody>
      </table>

      <table v-if="firstPageQuestionnaireRows.length" class="questions-table form-table">
        <tbody>
          <QuestionRow
            v-for="(row, index) in firstPageQuestionnaireRows"
            :key="`schedule5-question-first-${index}`"
            :number="String(row.sn || '')"
            :answer="row.answer || ''"
          >
            {{ row.question || '' }}
          </QuestionRow>
        </tbody>
        <tbody v-if="false">
          <QuestionRow number="१" :answer="answer(1)">
            तपाईं निम्नमध्ये कुन प्रकारको बीमालेख लिन चाहनु हुन्छ ?<br />
            <span class="option-line">(क) व्यापक (प्याकेज) &nbsp;&nbsp;&nbsp;&nbsp; (ख) तेस्रो पक्षप्रतिको दायित्व</span>
          </QuestionRow>
          <QuestionRow number="२" :answer="answer(2)">
            के तपाईं मोटरसाइकलको दावीको सम्बन्धमा “स्वैच्छिक अधिक” वहन गर्न चाहनु हुन्छ ? चाहनु हुन्छ भने रकम खुलाउनु होस् ।
            <small>
              नोट: स्वैच्छिक अधिकको रुपमा रु. ५००, रु. १००० वा रु. २००० वहन गर्दा शुरु बीमाशुल्कमा क्रमशः १०%, १५% र २०% छुट पाइनेछ ।
            </small>
          </QuestionRow>
          <QuestionRow number="३" :answer="answer(3)">के मोटरसाइकल हाँक्न सिकाउने कार्यका लागि प्रयोग गरिन्छ ?</QuestionRow>
          <QuestionRow number="४" :answer="answer(4)">
            के मोटरसाइकल भाडा अथवा इनामको रुपमा प्रयोग गरिन्छ ? गरिन्छ भने सोको विवरण खुलाउनु होस् ।
          </QuestionRow>
          <QuestionRow number="५" :answer="answer(5)">सधैंजसो मोटरसाइकल राख्ने स्थानको ठेगाना उल्लेख गर्नुहोस् ।</QuestionRow>
          <QuestionRow number="६" :answer="answer(6)">धेरैजसो मोटरसाइकल खुल्ला स्थान वा ग्यारेजमध्ये कहाँ राखिन्छ ?</QuestionRow>
          <QuestionRow number="७" :answer="answer(7)">के मोटरसाइकल पूर्ण आवधिक मर्मत भएको अवस्थामा रहन्छ ?</QuestionRow>
          <QuestionRow number="८" :answer="answer(8)" tall>
            के तपाईंको मोटरसाइकल कहिल्यै दुर्घटनामा परेको थियो ? वा प्रस्तावकले वा सो मोटरसाइकल चढ्ने अन्य व्यक्तिले मोटरसाइकल सम्बन्धी कुनै दावी राखेका थिए ? वा उनीहरु माथि कुनै दावी गरिएको थियो ? यदि थिए भने सवारी साधनको क्षति वा तेस्रो व्यक्तिको क्षति बारे अलग-अलग विवरण दिनुहोस् ।
          </QuestionRow>
          <QuestionRow number="९" :answer="answer(9)" tall>
            के तपाईंले प्रस्तावित मोटरसाइकलको अन्य कुनै वीमा गर्नुभएको छ ? यदि छ भने वीमकको नाम र वीमा समाप्त हुने मिति खुलाउनु होस् ।
          </QuestionRow>
        </tbody>
      </table>
    </section>

    <section class="schedule-five-page continuation-page">
      <table v-if="continuationQuestionnaireRows.length" class="questions-table form-table continuation-table">
        <tbody>
          <QuestionRow
            v-for="(row, index) in continuationQuestionnaireRows"
            :key="`schedule5-question-continuation-${index}`"
            :number="String(row.sn || '')"
            :answer="row.answer || ''"
          >
            {{ row.question || '' }}
          </QuestionRow>
        </tbody>
        <tbody v-if="false">
          <QuestionRow number="१०" :answer="answer(10)" tall>
            के तपाईं विगतका बीमकहरुबाट दावी रहित (No-Claim Discount) छुट पाउनु भएको ? यदि पाउनु भएको भए कृपया छुट समेत खुल्ने गरी नवीकरण सूचना /प्रमाण-पत्र संलग्न गर्नुहोस् ।
          </QuestionRow>
          <tr class="question-row question-eleven">
            <td class="question-number">११</td>
            <td class="question-copy">
              के कुनै कम्पनी वा बीमकद्वारा कहिल्यै<br />
              (क) तपाईंको प्रस्ताव अस्वीकार गरेको थियो ?<br />
              (ख) विशेष शर्त राखिएको थियो ?<br />
              (ग) तपाईंको मोटरसाइकलको बीमालेख रद्द गरिएको वा नवीकरण गर्न अस्वीकार गरिएको थियो ?
            </td>
            <td class="question-answer grouped-answer">
              <span>(क) {{ groupedAnswer('a') }}</span>
              <span>(ख) {{ groupedAnswer('b') }}</span>
              <span>(ग) {{ groupedAnswer('c') }}</span>
            </td>
          </tr>
          <QuestionRow number="१२" :answer="answer(12)" tall>
            के प्रस्तावक वा सो मोटरसाइकल चलाउने कुनै व्यक्तिहरुको (यदि कोही छन् भने) सवारी चालक इजाजत-पत्र कहिल्यै रद्द गरिएको थियो ?
          </QuestionRow>
          <QuestionRow number="१३" :answer="answer(13)" tall>
            के तपाईं हडताल, हुलदंगा, नागरिक उपद्रव, द्वेषपूर्ण कार्य, विध्वंसात्मक कार्य तथा आतंककारी गतिविधि जोखिम समूह बीमा सुरक्षा गर्न चाहनु हुन्छ ?
          </QuestionRow>
          <tr class="question-row period-row">
            <td class="question-number">१४</td>
            <td colspan="2" class="question-copy">
              बीमा अवधि: <span class="period-fill">{{ dotted(data.policyPeriodFrom) }}</span> देखि
              <span class="period-fill">{{ dotted(data.policyPeriodTo) }}</span> सम्म
            </td>
          </tr>
        </tbody>
      </table>

      <section v-if="data.schedule5Notes" class="schedule-five-notes">
        <h2>Notes:</h2>
        <p>{{ displayValue(data.schedule5Notes) }}</p>
      </section>

      <p class="declaration">
        म/हामी यसद्वारा घोषणा गर्दछु/गर्दछौं कि माथि उल्लेखित विवरण साँचो हो र म/हामी सहमत छु/छौं कि यो घोषणा र माथि उल्लेखित उत्तर मेरो/हाम्रो र
        <span>{{ dotted(data.companyName) }}</span> कम्पनी बीचको करारको आधार हुनेछ ।
      </p>

      <div class="signature-row">
        <div>
          <span>मिति:</span>
          <strong>{{ displayValue(data.declarationDate) }}</strong>
        </div>
        <div>
          <span>अभिकर्ता :</span>
          <strong>{{ displayValue(data.agentName) }}</strong>
        </div>
        <div>
          <span>प्रस्तावकको हस्ताक्षर:</span>
          <strong>{{ displayValue(data.proposerSignature) }}</strong>
        </div>
      </div>
    </section>
  </article>
</template>

<script setup>
import { computed, defineComponent, h } from 'vue'
import { toNepaliDigits } from '@/lib/nepaliNumbers'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
  selectedProduct: {
    type: Object,
    default: () => ({})
  }
})

const questionnaireRows = computed(() => {
  if (!Array.isArray(props.data.questionnaireRows)) return []

  return props.data.questionnaireRows.filter((row) => (
    row && (row.sn || row.question || row.answer)
  ))
})
const firstPageQuestionnaireRows = computed(() => questionnaireRows.value.slice(0, 9))
const continuationQuestionnaireRows = computed(() => questionnaireRows.value.slice(9))

const displayValue = value => toNepaliDigits(value)
const answer = (number) => displayValue(props.data.answers?.[number] ?? props.data[`answer${number}`] ?? '')
const groupedAnswer = (key) => displayValue(props.data.answers?.[11]?.[key] ?? props.data[`answer11${key.toUpperCase()}`] ?? '')
const dotted = (value) => displayValue(value || '..............................')

const QuestionRow = defineComponent({
  props: {
    number: { type: String, required: true },
    answer: { type: [String, Number], default: '' },
    tall: { type: Boolean, default: false },
  },
  setup(componentProps, { slots }) {
    return () => h('tr', { class: ['question-row', { 'question-row-tall': componentProps.tall }] }, [
      h('td', { class: 'question-number' }, displayValue(componentProps.number)),
      h('td', { class: 'question-copy' }, slots.default?.()),
      h('td', { class: 'question-answer' }, displayValue(componentProps.answer)),
    ])
  },
})
</script>

<style scoped>
.schedule-five {
  width: 100%;
  margin: 0;
  color: #111;
  background: #fff;
  font-family: 'Noto Sans Devanagari', 'Arial Unicode MS', 'Arial', 'Helvetica', sans-serif;
  font-size: 13px;
  line-height: 1.35;
}

.schedule-five-page {
  min-height: 297mm;
  box-sizing: border-box;
  padding: 12mm 12mm 13mm;
  background: #fff;
}

.schedule-five-header {
  text-align: center;
  font-weight: 700;
}

.schedule-five-header p {
  margin: 0;
  font-size: 16px;
}

.form-title-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 16px;
  margin: 4px 0 6px;
  text-align: left;
}

.form-title-row h1,
.form-title-row strong {
  margin: 0;
  font-size: 15px;
}

.form-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.form-table th,
.form-table td {
  height: 23px;
  padding: 2px 6px;
  border: 1.2px solid #222;
  vertical-align: middle;
  overflow-wrap: anywhere;
}

.identity-table .vertical-heading,
.motorcycle-table .vertical-heading {
  width: 42px;
}

.vertical-heading {
  padding: 4px 2px !important;
  font-weight: 400;
  writing-mode: vertical-rl;
  transform: rotate(180deg);
  text-align: center;
}

.identity-table td:nth-of-type(odd) {
  width: 88px;
}

.related-heading {
  width: 62px !important;
}

.answer-cell {
  min-width: 0;
}

.motorcycle-table {
  margin-top: 4px;
}

.motorcycle-table td:nth-child(2),
.motorcycle-table td:nth-child(4) {
  width: 142px;
}

.inline-answer {
  margin-left: 8px;
}

.questions-table {
  margin-top: 7px;
}

.questions-table :deep(.question-row > td) {
  height: 23px;
  padding: 5px;
  border: 1.2px solid #222;
  vertical-align: top;
}

.questions-table :deep(.question-number) {
  width: 28px;
  padding: 4px;
  text-align: center;
}

.questions-table :deep(.question-copy) {
  width: 68%;
  padding: 5px 8px;
  text-align: justify;
}

.questions-table :deep(.question-answer) {
  padding: 5px;
}

.questions-table :deep(.question-row-tall > td) {
  min-height: 64px;
}

.option-line {
  display: inline-block;
  margin: 3px 0 0 15px;
}

.question-copy small {
  display: block;
  margin-top: 4px;
  font-size: 11px;
  line-height: 1.35;
}

.continuation-page {
  break-before: page;
}

.continuation-table {
  margin-top: 0;
}

.continuation-table :deep(.question-copy) {
  width: 70%;
  font-size: 14px;
  line-height: 1.55;
}

.continuation-table :deep(.question-row > td) {
  min-height: 48px;
}

.continuation-table :deep(.question-row-tall > td),
.question-eleven > td {
  height: 95px;
}

.grouped-answer {
  vertical-align: middle !important;
}

.grouped-answer span {
  display: block;
  margin: 8px 0;
}

.period-row td {
  height: 34px !important;
}

.period-fill {
  display: inline-block;
  min-width: 155px;
  text-align: center;
}

.schedule-five-notes {
  margin: 10px 12px 0;
  break-inside: avoid;
}

.schedule-five-notes h2 {
  margin: 0 0 3px;
  font-size: 13px;
  font-weight: 700;
}

.schedule-five-notes p {
  margin: 0;
  line-height: 1.65;
  white-space: pre-wrap;
}

.declaration {
  margin: 9px 12px 0;
  font-size: 13px;
  line-height: 1.8;
  text-align: justify;
}

.declaration span {
  display: inline-block;
  min-width: 85px;
  text-align: center;
}

.signature-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
  margin-top: 34mm;
}

.signature-row > div {
  display: flex;
  min-width: 0;
  gap: 8px;
}

.signature-row > div:nth-child(2) {
  justify-content: center;
}

.signature-row > div:nth-child(3) {
  justify-content: flex-end;
}

.signature-row strong {
  min-width: 0;
  font-weight: 400;
  overflow-wrap: anywhere;
}

@media (max-width: 700px) {
  .schedule-five {
    min-width: 680px;
  }
}

@media print {
  .schedule-five {
    width: 100%;
    print-color-adjust: exact;
  }

  .schedule-five-page {
    min-height: 297mm;
    break-after: page;
  }

  .schedule-five-page:last-child {
    break-after: auto;
  }
}
</style>
