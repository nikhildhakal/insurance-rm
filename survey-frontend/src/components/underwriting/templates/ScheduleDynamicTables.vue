<template>
  <div
    class="dynamic-tables"
    :class="{ 'schedule-format': scheduleFormat }"
    :style="{ '--dynamic-table-gap': tableGap }"
  >
    <section v-for="table in tables" :key="table.key" class="dynamic-table">
      <h3 v-if="showTitles && table.title" :class="{ 'outlined-title': scheduleFormat }">
        {{ show((language === 'ne' && table.titleNp) || table.title) }}
      </h3>
      <table>
        <colgroup v-if="weightedColumns">
          <col
            v-for="column in table.columns"
            :key="column.key"
            :style="{ width: columnWidth(column, table.columns) }"
          />
        </colgroup>
        <thead>
          <tr>
            <th v-for="column in table.columns" :key="column.key" :class="{ serial: column.serial }">
              {{ show((language === 'ne' && column.labelNp) || column.label) }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in table.rows" :key="index">
            <td
              v-for="column in table.columns.filter((item) => shouldRenderTableColumnCell(item, index))"
              :key="column.key"
              :rowspan="tableColumnCellRowspan(column, table.rows.length)"
              :class="{
                amount: column.numeric,
                serial: column.serial,
                remarks: isRemarksTableColumn(column),
                bold: column.bold,
              }"
            >
              {{ cell((isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.key], column, table) }}
            </td>
          </tr>
          <tr v-if="!table.rows.length">
            <td :colspan="table.columns.length">&nbsp;</td>
          </tr>
          <tr v-if="shouldShowTotal(table)" class="total-row">
            <template v-if="hasNumericTotals(table)">
              <td v-if="firstNumericIndex(table) > 0" :colspan="firstNumericIndex(table)">
                {{ show(table.totalLabel || totalLabel) }}
              </td>
              <td
                v-for="(column, index) in table.columns.slice(firstNumericIndex(table))"
                :key="column.key"
                :class="{ amount: column.numeric }"
              >
                <span v-if="column.numeric">
                  {{ cell(table.numericTotals?.[column.key], column, table) }}
                </span>
                <span v-else-if="firstNumericIndex(table) === 0 && index === 0">
                  {{ show(table.totalLabel || totalLabel) }}
                </span>
              </td>
            </template>
            <template v-else>
              <td v-if="totalIndex(table) > 0" :colspan="totalIndex(table)">
                {{ show(table.totalLabel || totalLabel) }}
              </td>
              <td class="amount">
                {{
                  cell(
                    table.total,
                    table.columns[totalIndex(table)] || { key: table.totalKey, numeric: true },
                    table,
                  )
                }}
              </td>
              <td
                v-if="table.columns.length - totalIndex(table) - 1 > 0"
                :colspan="table.columns.length - totalIndex(table) - 1"
              ></td>
            </template>
          </tr>
        </tbody>
      </table>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { toEnglishDigits, toNepaliDigits } from '@/lib/nepaliNumbers'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({
  tables: { type: Array, default: () => [] },
  language: { type: String, default: 'en' },
  weightedColumns: { type: Boolean, default: false },
  scheduleFormat: { type: Boolean, default: false },
  showTitles: { type: Boolean, default: true },
  preserveNumericDisplay: { type: Boolean, default: false },
  tableGap: { type: String, default: '5mm' },
})

const totalLabel = computed(() => (props.language === 'ne' ? 'जम्मा बीमाङ्क' : 'Total Sum Insured'))
const plainValue = (value) => {
  if (Array.isArray(value)) return value.map(plainValue).filter(Boolean).join(', ')
  if (value && typeof value === 'object') {
    return plainValue(
      props.language === 'ne'
        ? value.label_np ?? value.nepali_name ?? value.label ?? value.name ?? value.value ?? ''
        : value.label ?? value.name ?? value.value ?? value.label_np ?? '',
    )
  }
  return String(value ?? '').trim()
}
const show = (value) => {
  const text = plainValue(value)
  return props.language === 'ne' ? toNepaliDigits(text) : toEnglishDigits(text)
}
const totalIndex = (table) => table.columns.findIndex((column) => column.key === table.totalKey)
const shouldShowTotal = (table) => Boolean(table.showTotal || table.totalKey)
const hasNumericTotals = (table) => Object.keys(table.numericTotals || {}).length > 0
const firstNumericIndex = (table) => {
  const index = table.columns.findIndex(
    (column) => column.numeric && table.numericTotals?.[column.key] !== undefined,
  )
  return index < 0 ? 0 : index
}
const columnWidth = (column, columns) => {
  const weights = { small: 1, medium: 2, large: 3 }
  const weightOf = (item) => weights[item.width] || weights.medium
  const totalWeight = columns.reduce((total, item) => total + weightOf(item), 0)
  return `${(weightOf(column) / totalWeight) * 100}%`
}

// Render numeric inputs and sum-insured values consistently with two decimal places.
const cell = (value, column, table) => {
  const text = toEnglishDigits(String(value ?? '').trim())
  const isMoney =
    column.key === table.totalKey || /sum[_\s-]?(insured|assured)/i.test(column.key)
  const number = Number(text.replace(/,/g, ''))
  if ((!column.numeric && !isMoney) || !text || !Number.isFinite(number)) return show(value)
  return show(
    number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
  )
}
</script>

<style scoped>
/* Plain colours only: the server PDF loses borders written with a CSS variable shorthand. */
.dynamic-tables {
  display: block;
  margin: 2mm 0;
}
.schedule-format {
  margin: 0;
}
.dynamic-table {
  break-inside: avoid;
  page-break-inside: avoid;
}
.dynamic-table + .dynamic-table {
  margin-top: var(--dynamic-table-gap, 3mm);
}
h3 {
  margin: 0;
  padding: 3px;
  border: 1px solid #202020;
  border-bottom: 0;
  text-align: left;
  font-size: inherit;
  font-weight: 700;
  break-after: avoid;
}
.outlined-title {
  border-bottom: 0;
  padding: 4px 3px;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
th,
td {
  border: 1px solid #202020;
  padding: 1px 3px;
  vertical-align: top;
  overflow-wrap: anywhere;
}
th {
  text-align: left;
}
.schedule-format th {
  padding: 2px 3px;
  text-align: center;
}
.schedule-format td {
  padding: 2px 3px;
}
.schedule-format tbody tr:not(.total-row) td {
  height: 24px;
}
.schedule-format .total-row td {
  height: 23px;
  vertical-align: middle;
}
tr {
  break-inside: avoid;
}
.amount {
  text-align: right;
}
.serial {
  text-align: center;
}
.remarks {
  white-space: pre-wrap;
}
.bold {
  font-weight: 700;
}
.total-row td {
  font-weight: 700;
}
</style>
