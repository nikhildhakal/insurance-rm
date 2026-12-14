import { computed, nextTick, ref } from 'vue'
import { toast } from 'vue-sonner'
import api from '@/lib/axios'
import {
  getPolicyDefaultFieldsForProduct,
  getDefaultProductionFieldsForProduct,
} from '@/components/policies/data/policyProductionFields'
import {
  normalPropertySampleRows,
  normalizeCurrencyExchangeValue,
  normalizePropertyRateValue,
  normalizeTechnicianValue,
  normalizeExtraField,
  normalizeExtraFields,
  normalizeBuilderField,
  sanitizeBuilderFieldForSave,
  isCustomProductField,
  normalizeFieldKey,
  fieldKeySuffix,
  fieldKeyFromLabel,
  excelFieldType,
  excelOptions,
  isEligibleSumInsuredLimitField,
  normalizeRemarksTableRows,
  defaultItemListColumns,
  normalizeItemList,
  normalizeItemListColumn,
  itemListColumnTypePatch,
} from '@/lib/policyUtils'

export function usePolicyFormBuilder(
  rateScope,
  selectedRateProduct,
  marineGoodsOptions,
  tabSaveState,
  tableSectionRef,
  tableCardRefs,
) {
  const productFormFields = ref([])
  const multiViewModalOpen = ref(false)
  const multiViewSearch = ref('')
  const propertyParentModalOpen = ref(false)
  const propertyParentSearch = ref('')
  const sumInsuredLimitModalOpen = ref(false)
  const sumInsuredLimitSearch = ref('')
  const productFieldEndRef = ref(null)
  const removeAllFieldsConfirmOpen = ref(false)
  const addingProductField = ref(false)
  const addingTableField = ref(false)

  const sortFormFields = (fields) =>
    fields
      .map((field, index) => ({ field, index }))
      .sort((left, right) => {
        const leftOrder = Number(left.field.sort_order)
        const rightOrder = Number(right.field.sort_order)
        const orderDifference =
          (Number.isFinite(leftOrder) ? leftOrder : left.index + 1) -
          (Number.isFinite(rightOrder) ? rightOrder : right.index + 1)

        return orderDifference || left.index - right.index
      })
      .map(({ field }) => field)

  const nonTableFormFields = computed(() =>
    sortFormFields(
      productFormFields.value.filter((field) => !['table', 'section'].includes(field.control)),
    ),
  )
  const tableFormFields = computed(() =>
    sortFormFields(productFormFields.value.filter((field) => field.control === 'table')),
  )
  const activeBuilderFields = computed(() => {
    if (!rateScope.product_id) return []
    return productFormFields.value.filter((field) => field.control !== 'section')
  })
  const filteredMultiViewFields = computed(() => {
    const isPropertyDepartment = (selectedRateProduct.value?.department?.name || '')
      .toLowerCase()
      .includes('property')
    let fields = productFormFields.value

    if (isPropertyDepartment) {
      fields = fields.filter((field) => !field.hidden)
    }

    if (!multiViewSearch.value) return fields
    const search = multiViewSearch.value.toLowerCase()
    return fields.filter(
      (field) =>
        field.label.toLowerCase().includes(search) || field.value.toLowerCase().includes(search),
    )
  })
  const filteredPropertyParentFields = computed(() => {
    const isPropertyDepartment = (selectedRateProduct.value?.department?.name || '')
      .toLowerCase()
      .includes('property')
    let fields = productFormFields.value.filter((field) => field.control !== 'section')

    if (isPropertyDepartment) {
      fields = fields.filter((field) => !field.hidden)
    }

    if (!propertyParentSearch.value) return fields
    const search = propertyParentSearch.value.toLowerCase()
    return fields.filter(
      (field) =>
        field.label.toLowerCase().includes(search) || field.value.toLowerCase().includes(search),
    )
  })
  const filteredSumInsuredLimitFields = computed(() => {
    const fields = productFormFields.value
      .flatMap((field) => {
        if (isEligibleSumInsuredLimitField(field)) {
          return [
            {
              field,
              tableField: null,
              key: `field:${field.ui_key}`,
              label: field.label,
              value: field.value,
            },
          ]
        }

        if (field.control !== 'table' || field.hidden) return []

        return (field.columns || [])
          .filter(isEligibleSumInsuredLimitField)
          .map((column) => ({
            field: column,
            tableField: field,
            key: `column:${field.ui_key}:${column.ui_key}`,
            label: `${field.label} - ${column.label}`,
            value: column.value,
          }))
      })
      .sort((a, b) => {
        const parentOrderDifference =
          Number(a.tableField?.sort_order || a.field.sort_order || 0) -
          Number(b.tableField?.sort_order || b.field.sort_order || 0)
        if (parentOrderDifference) return parentOrderDifference
        return Number(a.field.sort_order || 0) - Number(b.field.sort_order || 0)
      })

    if (!sumInsuredLimitSearch.value) return fields

    const search = sumInsuredLimitSearch.value.toLowerCase()
    return fields.filter(
      (candidate) =>
        String(candidate.label || '')
          .toLowerCase()
          .includes(search) ||
        String(candidate.value || '')
          .toLowerCase()
          .includes(search),
    )
  })
  const normalPropertySampleFields = computed(() =>
    normalPropertySampleRows.map((row, index) =>
      normalizeBuilderField(
        {
          value: row[1],
          label: row[0],
          ...excelFieldType(row[2]),
          defaultValue: row[3],
          options: excelOptions(row[4]),
          numeric: row[5] === 'Yes',
          sort_order: row[6],
          readonly: row[7] === 'Yes',
        },
        index,
      ),
    ),
  )

  const fieldTypeValue = (field) =>
    ['address', 'age', 'property_rates', 'currency_exchange', 'currency', 'exchange_rate'].includes(
      field.control,
    )
      ? field.control
      : field.control === 'input'
        ? `input:${field.type || 'text'}`
        : field.control

  function setFieldType(field, value) {
    if (value === 'districts') {
      patchProductField(field, {
        control: 'districts',
        type: '',
        numeric: false,
        options: [],
        defaultValue: '',
      })
      return
    }
    if (value === 'address') {
      patchProductField(field, { control: 'address', type: '', numeric: false, options: [] })
      return
    }
    if (value === 'age') {
      patchProductField(field, {
        control: 'age',
        type: '',
        numeric: false,
        options: [],
        defaultValue:
          field.control === 'age' && field.defaultValue && typeof field.defaultValue === 'object'
            ? field.defaultValue
            : '',
      })
      return
    }
    if (value === 'property_rates') {
      patchProductField(field, {
        control: 'property_rates',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizePropertyRateValue(field.defaultValue),
      })
      return
    }
    if (value === 'currency_exchange') {
      patchProductField(field, {
        control: 'currency_exchange',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(field.defaultValue),
      })
      return
    }
    if (value === 'currency') {
      patchProductField(field, {
        control: 'currency',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(field.defaultValue),
      })
      return
    }
    if (value === 'exchange_rate') {
      patchProductField(field, {
        control: 'exchange_rate',
        type: 'number',
        numeric: true,
        readonly: true,
        options: [],
        defaultValue: typeof field.defaultValue === 'string' ? field.defaultValue : '',
      })
      return
    }
    if (value === 'technician') {
      patchProductField(field, {
        control: 'technician',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizeTechnicianValue(field.defaultValue),
      })
      return
    }
    if (value === 'marine_goods') {
      patchProductField(field, { control: 'marine_goods', type: '', numeric: false, options: [] })
      return
    }
    if (value === 'vehicle_registration') {
      patchProductField(field, {
        control: 'vehicle_registration',
        type: '',
        numeric: false,
        options: [],
        defaultValue: null,
      })
      return
    }
    const [control, type = ''] = String(value).split(':')
    patchProductField(field, {
      control,
      type,
      numeric: type === 'number',
      options: ['select', 'radio', 'checkbox'].includes(control) ? field.options || [] : [],
      ...(['districts', 'technician', 'vehicle_registration'].includes(field.control)
        ? { defaultValue: '' }
        : {}),
    })
  }

  function patchProductField(field, patch) {
    productFormFields.value = productFormFields.value.map((item) =>
      item === field
        ? (() => {
            const updated = { ...item, ...patch }
            if (!isEligibleSumInsuredLimitField(updated)) updated.sum_insured_limit_field = 0
            if (updated.hidden && Array.isArray(updated.columns)) {
              updated.columns = updated.columns.map((column) => ({
                ...column,
                sum_insured_limit_field: 0,
              }))
            }
            if (updated.itemList?.targetColumn && !isItemListTargetValid(updated)) {
              updated.itemList = { ...updated.itemList, targetColumn: '' }
            }
            return updated
          })()
        : item,
    )
  }

  function toggleFieldExtra(field, enabled) {
    patchProductField(field, { extraField: enabled ? normalizeExtraField({}) : null })
  }

  function patchFieldExtra(field, patch) {
    patchProductField(field, { extraField: { ...field.extraField, ...patch } })
  }

  function updateProductFieldLabel(field, label) {
    const oldKey = field.value
    const patch = { label }
    if (isCustomProductField(field) && !field.key_locked) {
      patch.value = fieldKeyFromLabel(label, fieldKeySuffix(field))
    }
    patchProductField(field, patch)
    if (patch.value && oldKey && oldKey !== patch.value) renameKeyInAllFormulas(oldKey, patch.value)
  }

  function updateProductFieldKey(field, value) {
    const oldKey = field.value
    const newKey = normalizeFieldKey(value)
    patchProductField(field, { value: newKey, key_locked: true })
    if (oldKey && oldKey !== newKey) renameKeyInAllFormulas(oldKey, newKey)
  }
  function patchFieldOptions(field, value) {
    if (/@goods\b/i.test(value)) {
      value = value.replace(/@goods\b/i, marineGoodsOptions.value.map((o) => o.value).join('\n'))
    }
    patchProductField(field, {
      options: String(value || '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean)
        .map((item) => ({ value: item, label: item })),
    })
  }

  function addTableColumnField(tableField) {
    const next = (tableField.columns?.length || 0) + 1
    const suffix = Date.now()
    const newColumn = normalizeBuilderField(
      {
        value: `new_column_${suffix}`,
        label: 'New Column',
        control: 'input',
        type: 'text',
        is_custom: true,
        key_locked: false,
        sort_order: next,
        width: 'medium',
      },
      next - 1,
    )
    patchProductField(tableField, { columns: [...(tableField.columns || []), newColumn] })
  }

  function toggleColumnWidthMode(tableField, enabled) {
    patchProductField(tableField, { columnWidthEnabled: enabled })
  }
  function toggleNepaliColumnLabelMode(tableField, enabled) {
    patchProductField(tableField, { nepaliLabelEnabled: enabled })
  }
  function setColumnWidth(tableField, column, width) {
    patchTableColumn(tableField, column, { width })
  }
  function patchTableColumn(tableField, column, patch) {
    const columns = (tableField.columns || []).map((item) =>
      item === column
        ? (() => {
            const updated = {
              ...item,
              ...patch,
              ...(patch.extraFields ? { extraField: patch.extraFields[0] || null } : {}),
            }
            if (!isEligibleSumInsuredLimitField(updated)) updated.sum_insured_limit_field = 0
            return updated
          })()
        : item,
    )
    const renamedTarget =
      patch.value &&
      patch.value !== column.value &&
      tableField.itemList?.targetColumn === column.value
    patchProductField(tableField, {
      columns: columns.sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0)),
      ...(renamedTarget ? { itemList: { ...tableField.itemList, targetColumn: patch.value } } : {}),
    })
  }

  // ---- Per-row item list (Property tables) ----
  function isItemListTargetValid(tableField) {
    const target = (tableField.columns || []).find(
      (column) => column.value === tableField.itemList?.targetColumn,
    )
    return Boolean(target) && !target.hidden && (target.type === 'number' || target.numeric)
  }

  function patchItemList(tableField, patch) {
    patchProductField(tableField, {
      itemList: normalizeItemList({ ...tableField, itemList: { ...tableField.itemList, ...patch } }),
    })
  }

  function toggleItemList(tableField, enabled) {
    if (tableField.itemList) return patchItemList(tableField, { enabled })
    patchItemList(tableField, { enabled, columns: defaultItemListColumns() })
  }

  function addItemListColumn(tableField) {
    const columns = tableField.itemList?.columns || []
    const next = columns.length + 1
    patchItemList(tableField, {
      columns: [
        ...columns,
        normalizeItemListColumn(
          { value: `item_column_${Date.now()}`, label: 'New Column', sort_order: next },
          next - 1,
        ),
      ],
    })
  }

  function removeItemListColumn(tableField, column) {
    patchItemList(tableField, {
      columns: (tableField.itemList?.columns || []).filter((item) => item !== column),
    })
  }

  function patchItemListColumn(tableField, column, patch) {
    patchItemList(tableField, {
      columns: (tableField.itemList?.columns || []).map((item) =>
        item === column ? { ...item, ...patch } : item,
      ),
    })
  }

  function updateItemListColumnKey(tableField, column, value) {
    const baseKey = normalizeFieldKey(value)
    if (!baseKey) return
    const taken = new Set(
      (tableField.itemList?.columns || [])
        .filter((item) => item !== column)
        .map((item) => item.value),
    )
    let key = baseKey
    for (let suffix = 2; taken.has(key); suffix += 1) key = `${baseKey}_${suffix}`
    const totalColumn =
      tableField.itemList?.totalColumn === column.value ? key : tableField.itemList?.totalColumn
    patchItemList(tableField, {
      totalColumn,
      columns: (tableField.itemList?.columns || []).map((item) =>
        item === column ? { ...item, value: key } : item,
      ),
    })
  }

  function setItemListColumnType(tableField, column, value) {
    const typePatch = itemListColumnTypePatch(value)
    patchItemListColumn(tableField, column, {
      ...typePatch,
      options: typePatch.control === 'select' ? column.options || [] : [],
    })
  }

  function patchItemListColumnOptions(tableField, column, text) {
    patchItemListColumn(tableField, column, {
      options: String(text || '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean)
        .map((item) => ({ value: item, label: item })),
    })
  }

  function addColumnExtraField(tableField, column) {
    const extraFields = normalizeExtraFields(column)
    patchTableColumn(tableField, column, {
      extraFields: [
        ...extraFields,
        normalizeExtraField({
          control: 'input',
          type: 'text',
          options: [],
          defaultValue: '',
          label: 'Extra Field',
          value: `extra_${Date.now()}_${extraFields.length + 1}`,
          key_locked: false,
        }),
      ],
    })
  }
  function removeColumnExtraField(tableField, column, index) {
    patchTableColumn(tableField, column, {
      extraFields: normalizeExtraFields(column).filter((_, i) => i !== index),
    })
  }
  function patchColumnExtraField(tableField, column, index, patch) {
    patchTableColumn(tableField, column, {
      extraFields: normalizeExtraFields(column).map((item, i) =>
        i === index ? { ...item, ...patch } : item,
      ),
    })
  }

  function updateTableColumnLabel(tableField, column, label) {
    const oldKey = column.value
    const patch = { label }
    if (isCustomProductField(column) && !column.key_locked)
      patch.value = fieldKeyFromLabel(label, fieldKeySuffix(column))
    patchTableColumn(tableField, column, patch)
    if (patch.value && oldKey && oldKey !== patch.value) renameKeyInAllFormulas(oldKey, patch.value)
  }

  function updateTableColumnKey(tableField, column, value) {
    const oldKey = column.value
    const newKey = normalizeFieldKey(value)
    patchTableColumn(tableField, column, { value: newKey, key_locked: true })
    if (oldKey && oldKey !== newKey) renameKeyInAllFormulas(oldKey, newKey)
  }
  function setTableColumnType(tableField, column, value) {
    if (value === 'remarks') {
      const key = column.value || column.label
      const updatedColumns = (tableField.columns || []).map((item) =>
        item === column
          ? {
              ...item,
              control: 'remarks',
              type: 'textarea',
              numeric: false,
              options: [],
              sum_insured_limit_field: 0,
            }
          : item,
      )
      const clearPerRowColumnSetting = (settings) => {
        if (!settings || typeof settings !== 'object') return {}
        const cleaned = Array.isArray(settings) ? [] : {}
        Object.entries(settings).forEach(([rowIndex, rowSettings]) => {
          if (!rowSettings || typeof rowSettings !== 'object') return
          const nextRowSettings = { ...rowSettings }
          delete nextRowSettings[key]
          if (Object.keys(nextRowSettings).length) cleaned[rowIndex] = nextRowSettings
        })
        return cleaned
      }
      const totalFormulas = { ...tableField.totalFormulas }
      delete totalFormulas[key]
      patchProductField(tableField, {
        columns: updatedColumns.sort(
          (a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0),
        ),
        default_rows: normalizeRemarksTableRows(
          { ...tableField, columns: updatedColumns },
          tableField.default_rows,
        ),
        cellTypes: clearPerRowColumnSetting(tableField.cellTypes),
        cellOptions: clearPerRowColumnSetting(tableField.cellOptions),
        totalFormulas,
      })
      return
    }
    if (value === 'address')
      return patchTableColumn(tableField, column, {
        control: 'address',
        type: '',
        numeric: false,
        options: [],
      })
    if (value === 'age')
      return patchTableColumn(tableField, column, {
        control: 'age',
        type: '',
        numeric: false,
        options: [],
        defaultValue:
          column.control === 'age' && column.defaultValue && typeof column.defaultValue === 'object'
            ? column.defaultValue
            : '',
      })
    if (value === 'property_rates')
      return patchTableColumn(tableField, column, {
        control: 'property_rates',
        type: '',
        numeric: false,
        options: [],
      })
    if (value === 'currency_exchange')
      return patchTableColumn(tableField, column, {
        control: 'currency_exchange',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(column.defaultValue),
      })
    if (value === 'currency')
      return patchTableColumn(tableField, column, {
        control: 'currency',
        type: '',
        numeric: false,
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(column.defaultValue),
      })
    if (value === 'exchange_rate')
      return patchTableColumn(tableField, column, {
        control: 'exchange_rate',
        type: 'number',
        numeric: true,
        readonly: true,
        options: [],
        defaultValue: typeof column.defaultValue === 'string' ? column.defaultValue : '',
      })
    const [control, type = ''] = String(value).split(':')
    patchTableColumn(tableField, column, {
      control,
      type,
      numeric: type === 'number',
      options: ['select', 'radio', 'checkbox'].includes(control) ? column.options || [] : [],
    })
  }

  function extraFieldTypeValue(ef) {
    return ['address', 'property_rates', 'currency_exchange', 'currency', 'exchange_rate'].includes(
      ef.control,
    )
      ? ef.control
      : ef.control === 'input'
        ? `input:${ef.type || 'text'}`
        : ef.control
  }

  function setColumnExtraFieldType(tableField, column, value) {
    return setColumnExtraFieldTypeAtIndex(tableField, column, 0, value)
  }
  function setColumnExtraFieldTypeAtIndex(tableField, column, index, value) {
    const base = normalizeExtraFields(column)[index] || {}
    if (value === 'address') {
      return patchColumnExtraField(tableField, column, index, {
        control: 'address',
        type: '',
        options: [],
        defaultValue: '',
      })
    }
    if (value === 'property_rates') {
      return patchColumnExtraField(tableField, column, index, {
        control: 'property_rates',
        type: '',
        options: [],
        defaultValue: normalizePropertyRateValue(base.defaultValue),
      })
    }
    if (value === 'currency_exchange') {
      return patchColumnExtraField(tableField, column, index, {
        control: 'currency_exchange',
        type: '',
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(base.defaultValue),
      })
    }
    if (value === 'currency') {
      return patchColumnExtraField(tableField, column, index, {
        control: 'currency',
        type: '',
        options: [],
        defaultValue: normalizeCurrencyExchangeValue(base.defaultValue),
      })
    }
    if (value === 'exchange_rate') {
      return patchColumnExtraField(tableField, column, index, {
        control: 'exchange_rate',
        type: 'number',
        options: [],
        defaultValue: typeof base.defaultValue === 'string' ? base.defaultValue : '',
      })
    }
    const [control, type = ''] = String(value).split(':')
    patchColumnExtraField(tableField, column, index, {
      control,
      type,
      options: ['select', 'radio', 'checkbox'].includes(control) ? base.options || [] : [],
    })
  }

  function updateColumnExtraFieldLabel(tableField, column, label) {
    return updateColumnExtraFieldLabelAtIndex(tableField, column, 0, label)
  }
  function updateColumnExtraFieldLabelAtIndex(tableField, column, index, label) {
    const ef = normalizeExtraFields(column)[index]
    if (!ef) return
    const patch = { label }
    if (!ef.key_locked) patch.value = fieldKeyFromLabel(label, fieldKeySuffix(column))
    patchColumnExtraField(tableField, column, index, patch)
  }

  function updateColumnExtraFieldKey(tableField, column, value) {
    return updateColumnExtraFieldKeyAtIndex(tableField, column, 0, value)
  }
  function updateColumnExtraFieldKeyAtIndex(tableField, column, index, value) {
    const ef = normalizeExtraFields(column)[index]
    const oldKey = ef?.value
    const newKey = normalizeFieldKey(value)
    patchColumnExtraField(tableField, column, index, { value: newKey, key_locked: true })
    if (oldKey && oldKey !== newKey) renameKeyInAllFormulas(oldKey, newKey)
  }

  function patchTableColumnOptions(tableField, column, value) {
    patchTableColumn(tableField, column, {
      options: String(value || '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean)
        .map((item) => ({ value: item, label: item })),
    })
  }

  function removeTableColumnField(tableField, column) {
    const totalFormulas = { ...tableField.totalFormulas }
    delete totalFormulas[column.value || column.label]
    patchProductField(tableField, {
      columns: (tableField.columns || []).filter((item) => item !== column),
      totalFormulas,
    })
  }

  function renameKeyInAllFormulas(oldKey, newKey) {
    const escapedOldKey = oldKey.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    const rewrite = (str) => {
      if (typeof str !== 'string') return str
      return str
        .replace(new RegExp(`@${escapedOldKey}(?![a-zA-Z0-9_])`, 'g'), `@${newKey}`)
        .replace(
          new RegExp(`(\\$\\d+\\.)${escapedOldKey}(?![a-zA-Z0-9_])`, 'g'),
          (_, prefix) => `${prefix}${newKey}`,
        )
    }

    productFormFields.value = productFormFields.value.map((field) => {
      const next = { ...field, defaultValue: rewrite(field.defaultValue) }
      if (next.totalFormulas && typeof next.totalFormulas === 'object') {
        next.totalFormulas = Object.fromEntries(
          Object.entries(next.totalFormulas).map(([key, formula]) => [
            key === oldKey ? newKey : key,
            rewrite(formula),
          ]),
        )
      }
      if (next.visibleIf?.field === oldKey) {
        next.visibleIf = { ...next.visibleIf, field: newKey }
      }
      if (Array.isArray(next.section_fields)) {
        next.section_fields = next.section_fields.map((key) => (key === oldKey ? newKey : key))
      }
      if (next.extraField)
        next.extraField = {
          ...next.extraField,
          defaultValue: rewrite(next.extraField.defaultValue),
        }
      if (next.columns) {
        next.columns = next.columns.map((col) => {
          const nextCol = { ...col, defaultValue: rewrite(col.defaultValue) }
          if (nextCol.visibleIf?.field === oldKey) {
            nextCol.visibleIf = { ...nextCol.visibleIf, field: newKey }
          }
          const extras = normalizeExtraFields(col).map((ef) => ({
            ...ef,
            defaultValue: rewrite(ef.defaultValue),
          }))
          if (extras.length) nextCol.extraFields = extras
          return nextCol
        })
      }
      return next
    })
  }

  function toggleMultiViewField(field, selected) {
    field.multi_view_fields = selected ? 1 : 0
  }

  function togglePropertyParentField(field, selected) {
    if (field.control === 'section') {
      field.property_parent_fields = 0
      field.property_repeat_count = 0
      return
    }

    field.property_parent_fields = selected ? 1 : 0
    if (!selected) field.property_repeat_count = 0
  }

  function togglePropertyRepeatCountField(field, selected) {
    productFormFields.value.forEach((item) => {
      item.property_repeat_count = item === field && selected ? 1 : 0
    })
    if (selected) field.property_parent_fields = 1
  }

  function selectSumInsuredLimitField(candidate = null) {
    const selectedField = candidate?.field || null
    productFormFields.value = productFormFields.value.map((item) => ({
      ...item,
      sum_insured_limit_field:
        selectedField && item === selectedField && isEligibleSumInsuredLimitField(item) ? 1 : 0,
      columns: Array.isArray(item.columns)
        ? item.columns.map((column) => ({
            ...column,
            sum_insured_limit_field:
              selectedField &&
              column === selectedField &&
              isEligibleSumInsuredLimitField(column)
                ? 1
                : 0,
          }))
        : item.columns,
    }))
  }

  async function addProductField() {
    if (addingProductField.value) return
    addingProductField.value = true
    try {
      const next = productFormFields.value.length + 1
      const suffix = Date.now()
      productFormFields.value.push(
        normalizeBuilderField(
          {
            value: `new_field_${suffix}`,
            label: 'New Field',
            control: 'input',
            type: 'text',
            is_custom: true,
            key_locked: false,
            sort_order: next,
          },
          next - 1,
        ),
      )
      await nextTick()
      productFieldEndRef.value?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    } finally {
      addingProductField.value = false
    }
  }

  async function addTableField() {
    if (addingTableField.value) return
    addingTableField.value = true
    try {
      const next = productFormFields.value.length + 1
      const suffix = Date.now()
      productFormFields.value.push(
        normalizeBuilderField(
          {
            value: `new_table_${suffix}`,
            label: 'New Table',
            control: 'table',
            type: '',
            is_custom: true,
            key_locked: false,
            sort_order: next,
            columns: [],
          },
          next - 1,
        ),
      )

      await nextTick()
      const last = tableCardRefs?.value?.at(-1)
      ;(last?.$el ?? last)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    } finally {
      addingTableField.value = false
    }
  }

  function isUnusedNewField(field) {
    return (
      field &&
      field.is_custom &&
      field.label === 'New Field' &&
      typeof field.value === 'string' &&
      field.value.startsWith('new_field_')
    )
  }

  function cleanUnusedProductFields() {
    const before = productFormFields.value.length
    productFormFields.value = productFormFields.value.filter((f) => !isUnusedNewField(f))
    const after = productFormFields.value.length
    if (before !== after) toast.success('Removed unused new fields.')
  }

  function removeTableField(field) {
    productFormFields.value = productFormFields.value.filter((item) => item !== field)
  }

  function removeProductField(field) {
    productFormFields.value = productFormFields.value.filter((item) => item !== field)
  }

  function hideProductField(field) {
    patchProductField(field, {
      hidden: true,
      multi_view_fields: 0,
      property_parent_fields: 0,
      property_repeat_count: 0,
      sum_insured_limit_field: 0,
    })
  }

  function hideAllProductFields() {
    productFormFields.value = productFormFields.value.map((field) => ({
      ...field,
      hidden: true,
      multi_view_fields: 0,
      property_parent_fields: 0,
      property_repeat_count: 0,
      sum_insured_limit_field: 0,
      columns: Array.isArray(field.columns)
        ? field.columns.map((column) => ({ ...column, sum_insured_limit_field: 0 }))
        : field.columns,
    }))
  }

  function confirmRemoveAllProductFields() {
    hideAllProductFields()
    removeAllFieldsConfirmOpen.value = false
  }

  function resetProductFields() {
    const defaults = getPolicyDefaultFieldsForProduct(selectedRateProduct.value, [])
    productFormFields.value = defaults.length
      ? defaults.map(normalizeBuilderField)
      : getDefaultProductionFieldsForProduct(selectedRateProduct.value).map(normalizeBuilderField)
    toast.success('Fields reset to defaults.')
  }

  async function saveProductFormFields() {
    if (!rateScope.product_id) {
      toast.error('Select product first.')
      return false
    }
    const targetProductId = rateScope.product_id
    tabSaveState['product-form'].status = 'saving'
    try {
      const fields = productFormFields.value.map(sanitizeBuilderFieldForSave)
      await api.post('/api/policy/product-form-fields', {
        product_id: targetProductId,
        fields,
      })
      if (rateScope.product_id !== targetProductId) {
        tabSaveState['product-form'].status = 'idle'
        return false
      }
      tabSaveState['product-form'].status = 'saved'
      toast.success('Product information form saved')
      return true
    } catch (error) {
      tabSaveState['product-form'].status = 'idle'
      toast.error(error.response?.data?.message || 'Could not save product information form.')
      return false
    }
  }

  async function saveMultiViewFields() {
    if (await saveProductFormFields()) multiViewModalOpen.value = false
  }

  async function savePropertyParentFields() {
    if (await saveProductFormFields()) propertyParentModalOpen.value = false
  }

  async function saveSumInsuredLimitField() {
    if (await saveProductFormFields()) sumInsuredLimitModalOpen.value = false
  }

  return {
    productFormFields,
    nonTableFormFields,
    tableFormFields,
    activeBuilderFields,
    filteredMultiViewFields,
    filteredPropertyParentFields,
    filteredSumInsuredLimitFields,
    normalPropertySampleFields,
    multiViewModalOpen,
    multiViewSearch,
    propertyParentModalOpen,
    propertyParentSearch,
    sumInsuredLimitModalOpen,
    sumInsuredLimitSearch,
    productFieldEndRef,
    tableSectionRef,
    removeAllFieldsConfirmOpen,
    fieldTypeValue,
    setFieldType,
    patchProductField,
    toggleFieldExtra,
    patchFieldExtra,
    updateProductFieldLabel,
    updateProductFieldKey,
    patchFieldOptions,
    addTableColumnField,
    patchTableColumn,
    updateTableColumnLabel,
    updateTableColumnKey,
    setTableColumnType,
    extraFieldTypeValue,
    setColumnExtraFieldType,
    setColumnExtraFieldTypeAtIndex,
    updateColumnExtraFieldLabel,
    updateColumnExtraFieldLabelAtIndex,
    updateColumnExtraFieldKey,
    updateColumnExtraFieldKeyAtIndex,
    addColumnExtraField,
    removeColumnExtraField,
    patchColumnExtraField,
    patchTableColumnOptions,
    removeTableColumnField,
    toggleMultiViewField,
    togglePropertyParentField,
    togglePropertyRepeatCountField,
    selectSumInsuredLimitField,
    addProductField,
    addTableField,
    removeTableField,
    removeProductField,
    hideProductField,
    hideAllProductFields,
    confirmRemoveAllProductFields,
    resetProductFields,
    cleanUnusedProductFields,
    saveProductFormFields,
    saveMultiViewFields,
    savePropertyParentFields,
    saveSumInsuredLimitField,
    setColumnWidth,
    toggleColumnWidthMode,
    toggleNepaliColumnLabelMode,
    toggleItemList,
    patchItemList,
    addItemListColumn,
    removeItemListColumn,
    patchItemListColumn,
    updateItemListColumnKey,
    setItemListColumnType,
    patchItemListColumnOptions,
  }
}
