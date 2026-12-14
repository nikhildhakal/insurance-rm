<template>
  <article class="insurance-rates" lang="ne">
    <section class="insurance-rates-page">
      <h1>
        <span>{{ effectiveData.heading.number }}</span>
        <span>{{ effectiveData.heading.title }}</span>
      </h1>

      <table class="rates-table">
        <colgroup>
          <col class="cc-column" />
          <col class="base-rate-column" />
          <col class="age-rate-column" />
          <col class="age-rate-column" />
          <col class="third-party-column" />
        </colgroup>
        <thead>
          <tr>
            <th rowspan="3">{{ effectiveData.columns.cubicCapacity }}</th>
            <th colspan="3" class="own-damage-heading">{{ effectiveData.columns.ownDamage }}</th>
            <th rowspan="3" class="third-party-heading">{{ effectiveData.columns.thirdParty }}</th>
          </tr>
          <tr>
            <th colspan="3">{{ effectiveData.columns.vehicleAge }}</th>
          </tr>
          <tr>
            <th v-for="band in effectiveData.ageBands" :key="band.key">
              <span>{{ band.label }}</span>
              <span v-if="band.reference" class="reference">{{ band.reference }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(rate, index) in effectiveData.rates" :key="rate.id || index">
            <td>{{ rate.cubicCapacity }}</td>
            <td v-for="band in effectiveData.ageBands" :key="band.key">
              {{ rate.ageRates?.[band.key] || '' }}
            </td>
            <td>{{ rate.thirdPartyPremium }}</td>
          </tr>
        </tbody>
      </table>

      <p class="rates-note">
        <strong>{{ effectiveData.note.label }}</strong>
        <span>{{ effectiveData.note.text }}</span>
      </p>
    </section>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { defaultInsuranceRatesData } from './data/insuranceRatesData'

const props = defineProps({
  data: {
    type: Object,
    default: () => ({}),
  },
})

const effectiveData = computed(() => ({
  ...defaultInsuranceRatesData,
  ...props.data,
  heading: { ...defaultInsuranceRatesData.heading, ...props.data.heading },
  columns: { ...defaultInsuranceRatesData.columns, ...props.data.columns },
  note: { ...defaultInsuranceRatesData.note, ...props.data.note },
  ageBands: props.data.ageBands?.length ? props.data.ageBands : defaultInsuranceRatesData.ageBands,
  rates: Array.isArray(props.data.rates) ? props.data.rates : defaultInsuranceRatesData.rates,
}))
</script>

<style scoped>
.insurance-rates {
  width: 100%;
  margin: 0;
  color: #111;
  background: #fff;
  font-family: 'Mukta', serif;
  font-size: 15px;
  line-height: 1.45;
}

.insurance-rates-page {
  min-height: 297mm;
  box-sizing: border-box;
  padding: 15mm 12mm;
  background: #fff;
}

h1 {
  display: flex;
  gap: 8px;
  margin: 0 0 12px;
  font-size: 16px;
  font-weight: 700;
  letter-spacing: 0;
}

.rates-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.rates-table th,
.rates-table td {
  padding: 7px 8px;
  border: 1.35px solid #222;
  vertical-align: middle;
  overflow-wrap: anywhere;
}

.rates-table th {
  font-weight: 700;
  text-align: center;
}

.rates-table td {
  text-align: left;
}

.cc-column {
  width: 18%;
}

.base-rate-column {
  width: 25%;
}

.age-rate-column {
  width: 18.5%;
}

.third-party-column {
  width: 20%;
}

.own-damage-heading {
  font-size: 16px;
  line-height: 1.55;
}

.third-party-heading {
  line-height: 1.65;
}

.reference {
  display: block;
  margin-top: 2px;
}

.rates-note {
  display: flex;
  gap: 6px;
  margin: 5px 0 0;
  line-height: 1.45;
}

.rates-note strong {
  flex: none;
  text-decoration: underline;
  text-underline-offset: 2px;
}

@media print {
  .insurance-rates-page {
    min-height: 297mm;
  }
}
</style>

