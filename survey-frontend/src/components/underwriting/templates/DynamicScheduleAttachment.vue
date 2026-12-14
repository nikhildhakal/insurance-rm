<template>
  <section
    v-if="dynamicTables.length"
    class="dynamic-attachment-page"
    :class="{ 'inline-attachment': inline }"
  >
    <header v-if="!inline">
      <h2><strong>{{ title }}</strong></h2>
      <div class="policy-number">
        <strong>{{ text.policyNo }}</strong> <span>{{ toEnglishDigits(data.policyNumber ?? '') }}</span>
      </div>
    </header>
    <section v-for="table in dynamicTables" :key="table.key" class="table-section">
      <h3 v-if="table.title">{{ table.title }}</h3>
      <table>
        <thead>
          <tr>
            <th class="serial">{{ text.serial }}</th>
            <th v-for="column in table.columns" :key="column.value">{{ column.label }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in table.rows" :key="`${table.key}-${index}`">
            <td class="serial">{{ display(index + 1) }}</td>
            <template v-for="column in table.columns" :key="column.value">
            <td
              v-if="shouldRenderTableColumnCell(column, index)"
              :rowspan="tableColumnCellRowspan(column, table.rows.length)"
              :class="{
                amount: column.value === table.totalColumn?.value,
                'remarks-cell': isRemarksTableColumn(column),
              }"
            >
              {{
                display(
                  formatValue(
                    (isRemarksTableColumn(column) ? table.rows[0] : row)?.[column.value],
                    column,
                  ),
                )
              }}
            </td>
            </template>
          </tr>
        </tbody>
        <tfoot v-if="table.totalColumn">
          <tr>
            <th :colspan="table.columns.length">{{ totalLabelText }}</th>
            <td class="amount">{{ display(formatValue(table.total, table.totalColumn, true)) }}</td>
          </tr>
        </tfoot>
      </table>
    </section>
    <footer v-if="!inline">
      <p>{{ text.forLabel }} {{ display(data.companyName || '..................................') }}</p>
      <p>{{ text.signatory }}</p>
    </footer>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import {
  ATTACHMENT_TEXT,
  attachmentDisplay,
  attachmentLabel,
  attachmentRawValue,
} from '@/components/underwriting/templates/data/dynamicAttachmentText'
import { toEnglishDigits } from '@/lib/nepaliNumbers'
import {
  isRemarksTableColumn,
  shouldRenderTableColumnCell,
  tableColumnCellRowspan,
} from '@/lib/policyUtils'

const props = defineProps({
  data: { type: Object, default: () => ({}) },
  title: { type: String, default: '' },
  totalLabel: { type: String, default: '' },
  numericDecimals: { type: Number, default: null },
  inline: { type: Boolean, default: false },
  language: { type: String, default: 'ne' },
})
const text = computed(() => ATTACHMENT_TEXT[props.language] || ATTACHMENT_TEXT.ne)
const totalLabelText = computed(() => props.totalLabel || text.value.totalLabel)
const display = (value) => attachmentDisplay(value, props.language)
const hidden = (value) => [true, 1, '1', 'true'].includes(value)
const label = (item) => attachmentLabel(item, props.language)
const rawValue = (value) => attachmentRawValue(value, props.language)
const formatValue = (value, column, forceNumeric = false) => {
  const text = rawValue(value)
  const normalized = text
    .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
    .replace(/,/g, '')
  const numericColumn =
    forceNumeric ||
    column?.numeric ||
    String(column?.type ?? '').toLowerCase() === 'number' ||
    String(column?.input_type ?? '').toLowerCase() === 'number'
  if (numericColumn && Number.isInteger(props.numericDecimals) && props.numericDecimals >= 0) {
    const number = Number(normalized)
    return Number.isFinite(number)
      ? new Intl.NumberFormat('en-IN', {
          minimumFractionDigits: props.numericDecimals,
          maximumFractionDigits: props.numericDecimals,
        }).format(number)
      : text
  }
  const match = normalized.match(/^(-?\d+)(?:\.(\d+))?$/)
  if (!match) return text
  const number = Number(normalized)
  const digits = match[2]?.length || 0
  return Number.isFinite(number)
    ? new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
      }).format(number)
    : text
}
const numeric = (value) => {
  const number = Number(
    rawValue(value)
      .replace(/[०-९]/g, (digit) => String('०१२३४५६७८९'.indexOf(digit)))
      .replace(/[^0-9.-]/g, ''),
  )
  return Number.isFinite(number) ? number : 0
}
const dynamicTables = computed(() => {
  const fields = Array.isArray(props.data.tableFields) ? props.data.tableFields : []
  const rowsByField =
    props.data.tableRows && typeof props.data.tableRows === 'object' ? props.data.tableRows : {}
  return fields
    .filter((field) => field?.control === 'table' && field?.value && !hidden(field.hidden))
    .map((field) => {
      const columns = Array.isArray(field.columns)
        ? field.columns
            .filter((column) => column?.value && !hidden(column.hidden))
            .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
            .map((column) => ({ ...column, label: label(column) }))
        : []
      const rows = Array.isArray(rowsByField[field.value])
        ? rowsByField[field.value]
        : Array.isArray(field.default_rows)
          ? field.default_rows
          : []
      const totalColumn = columns.find(
        (column) =>
          !isRemarksTableColumn(column) &&
          /sum[_\s-]?(insured|assured)|insured[_\s-]?amount|बीमांक|बीमाङ्क|विमांक/i.test(
            `${column.value} ${column.label}`,
          ),
      )
      return {
        key: field.value,
        title: label(field),
        columns,
        rows,
        totalColumn,
        total: totalColumn
          ? rows.reduce((sum, row) => sum + numeric(row?.[totalColumn.value]), 0)
          : 0,
      }
    })
    .filter((table) => table.columns.length)
})
</script>

<style scoped>
.dynamic-attachment-page {
  width: 210mm;
  min-height: 297mm;
  box-sizing: border-box;
  padding: 29mm 9mm 10mm;
  background: #fff;
  color: #111;
  font-family: 'Noto Sans Devanagari', 'Mangal', Arial, sans-serif;
  font-size: 13px;
  font-weight: 600;
  break-before: page;
  page-break-before: always;
}
.dynamic-attachment-page.inline-attachment {
  width: 100%;
  min-height: 0;
  padding: 0;
  font: inherit;
  break-before: auto;
  page-break-before: auto;
}
h2 {
  margin: 0 0 2mm;
  text-align: center;
  font-size: 13px;
}
header .policy-number {
  display: grid;
  grid-template-columns: 48mm 1fr;
  min-height: 6mm;
  align-items: end;
  border-bottom: 1px solid #111;
}
.table-section + .table-section {
  margin-top: 5mm;
}
h3 {
  margin: 0;
  padding: 1mm;
  border: 1.5px solid #111;
  border-bottom: 0;
  text-align: center;
  font-size: 13px;
}
table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}
th,
td {
  height: 6mm;
  box-sizing: border-box;
  padding: 0.5mm 1mm;
  border: 1.5px solid #111;
  vertical-align: middle;
  overflow-wrap: anywhere;
  font-weight: 600;
}
.remarks-cell {
  vertical-align: top;
  white-space: pre-wrap;
}
th {
  text-align: left;
  font-weight: 700;
}
.serial {
  width: 9%;
  text-align: left;
}
.amount,
th:last-child,
td:last-child {
  width: 22%;
  text-align: right;
}
tfoot th {
  text-align: right;
}
footer {
  width: 40%;
  margin: 0 0 0 auto;
  padding-top: 1mm;
}
footer p {
  margin: 0;
}
footer p + p {
  margin-top: 13mm;
}
@media print {
  .dynamic-attachment-page {
    break-after: auto;
    page-break-after: auto;
  }
}
</style>
