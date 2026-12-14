import { isItemListActive, normalizeItemList, rowItemsOf } from '@/lib/policyUtils'

// Builds the "List attaching to and forming part of Policy" annex for Property schedules:
// every table row that has an item list becomes a group titled by the row's first column,
// and rows with the same first-column text (within one property) are merged.

const text = (value) => String(value ?? '').trim()
const amount = (value) => Number(value) || 0

// Table fields that have the per-row item list switched on.
export const itemListTableFields = (fields) =>
  (Array.isArray(fields) ? fields : [])
    .filter(isItemListActive)
    .map((field) => ({ ...field, itemList: normalizeItemList(field) }))
    .filter((field) => field.itemList?.enabled && field.itemList.columns.length)

const firstColumnOf = (field) => (field.columns || []).find((column) => !column.hidden)

const groupTitle = (row, field, rowIndex) => {
  const column = firstColumnOf(field)
  const value = column ? row?.[column.value] : ''
  const label =
    column?.options?.find((option) => text(option.value) === text(value))?.label || value
  return text(label) || `Row ${rowIndex + 1}`
}

/**
 * @returns {{ columns, totalColumn, totalLabel, sections: [{ key, label, groups }], grandTotal }}
 * or null when no property row has items. Columns come from the first item-list table found.
 */
// Built-in labels per language; column and option labels come from the product's item-list setup.
const ANNEX_TEXT = {
  en: { location: 'Location', sumInsured: 'Sum Insured' },
  ne: { location: 'स्थान', sumInsured: 'बीमाङ्क रकम' },
}

export function buildPropertyItemListAnnex(properties, fields, language = 'en') {
  const labels = ANNEX_TEXT[language] || ANNEX_TEXT.en
  const tableFields = itemListTableFields(fields)
  if (!tableFields.length) return null

  const records = Array.isArray(properties) ? properties : []
  const itemList = tableFields[0].itemList
  const columns = itemList.columns
  const totalColumn = itemList.totalColumn
  const itemTotal = (items) => items.reduce((sum, item) => sum + amount(item?.[totalColumn]), 0)

  const sections = records
    .map((record, recordIndex) => {
      const groups = new Map()
      tableFields.forEach((field) => {
        const rows = Array.isArray(record?.[field.value]) ? record[field.value] : []
        rows.forEach((row, rowIndex) => {
          const items = rowItemsOf(row).filter((item) =>
            columns.some((column) => text(item?.[column.value]) !== ''),
          )
          if (!items.length) return
          const title = groupTitle(row, field, rowIndex)
          const group = groups.get(title) || { key: `${recordIndex}-${title}`, title, items: [] }
          group.items.push(...items)
          groups.set(title, group)
        })
      })
      return {
        key: `property-${record?.order || recordIndex + 1}`,
        label: `${labels.location} ${record?.order || recordIndex + 1}`,
        groups: [...groups.values()].map((group) => ({
          ...group,
          total: totalColumn ? itemTotal(group.items) : null,
        })),
      }
    })
    .filter((section) => section.groups.length)

  if (!sections.length) return null

  let number = 0
  sections.forEach((section) =>
    section.groups.forEach((group) => {
      group.number = ++number
    }),
  )

  return {
    columns,
    totalColumn,
    totalLabel: columns.find((column) => column.value === totalColumn)?.label || labels.sumInsured,
    showSectionLabels: sections.length > 1 || records.length > 1,
    sections,
    grandTotal: totalColumn
      ? sections.reduce(
          (sum, section) => sum + section.groups.reduce((acc, group) => acc + group.total, 0),
          0,
        )
      : null,
  }
}
