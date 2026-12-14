<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Trash2 } from 'lucide-vue-next'
import AppButton from '@/components/ui/AppButton.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AppTeleport from '@/components/ui/AppTeleport.vue'
import MarineRates from './MarineRates.vue'
import { useCalculationSheet } from '@/composables/useCalculationSheet'
import { useFormulaValidation } from '@/composables/useFormulaValidation'
import { insuranceTypeOptions } from '@/components/underwriting/templates/data/motorcycleScheduleRelations'
import { governmentTypeOptions } from '@/components/policies/data/policyProductionFields'
import { renumberCalculationRows } from '@/lib/calculationRowReferences'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  rateRows: { type: Array, default: () => [] },
  policy: { type: Object, default: null },
  linkedFieldOptions: { type: Array, default: () => [] },
  linkedFieldSortOptions: { type: Array, default: () => [] },
  formulaFieldOptions: { type: Array, default: () => [] },
  formulaOptions: { type: Array, default: () => [] },
  departmentSettingValues: { type: Object, default: () => ({}) },
  canManageMarineRates: { type: Boolean, default: false },
  marineGoodsOptions: { type: Array, default: () => [] },
})
const emit = defineEmits(['update:rows', 'reorder:rows', 'sort-dirty', 'editing-rates'])

const showMarineRates = ref(false)
watch(showMarineRates, (val) => emit('editing-rates', val))

const {
  rowKey,
  availableFormulaFieldOptions,
  savedFormulaOptions,
  toDisplayFormula,
  toRealFormula,
  activeFormulaTail,
  normalizeFormulaText,
  replaceFormulaTail,
} = useCalculationSheet(props)

const { issuesFor } = useFormulaValidation({
  fieldOptions: () => availableFormulaFieldOptions.value,
  formulaOptions: () => props.formulaOptions,
  maxRow: () => props.rows.filter((row) => row.row_type !== 'group').length,
})

const formulaHelpOpen = ref(false)
const formulaSuggestKey = ref(null)
const formulaSuggestCaret = ref(0)
const riskDescriptionDraft = ref('')
const formulaExpressionDraft = ref('')
const rateTypeOptions = [
  { value: 'percent', label: 'Percent (%)' },
  { value: 'fixed', label: 'Fixed Amount' },
]
const rateFormulaTypeOptions = [
  { value: 'none', label: 'None' },
  { value: 'default_value', label: 'Default Value' },
  { value: 'select_formula', label: 'Select Formula' },
  { value: 'custom_formula', label: 'Create Formula' },
]
const descTextareaRefs = new Map()
const formulaTextareaRefs = new Map()
const sortOrderDirty = ref(false)
const activeSortRowKey = ref(null)
const formRoot = ref(null)
let resizeObserver = null

const resizeTextarea = (el) => {
  if (!el) return
  const computedStyle = window.getComputedStyle(el)
  const lineHeight = Number.parseFloat(computedStyle.lineHeight) || 20
  const paddingY =
    (Number.parseFloat(computedStyle.paddingTop) || 0) +
    (Number.parseFloat(computedStyle.paddingBottom) || 0)
  const minRows = Number.parseInt(el.getAttribute('rows') || '1', 10) || 1
  const minHeight = Math.max(lineHeight * minRows + paddingY, lineHeight + paddingY)
  el.style.height = 'auto'
  el.style.height = `${Math.max(el.scrollHeight || 0, minHeight)}px`
}
const vAutoResize = {
  mounted: (el) => requestAnimationFrame(() => resizeTextarea(el)),
  updated: (el) => requestAnimationFrame(() => resizeTextarea(el)),
}
const resizeAllTextareas = async (tries = 8) => {
  await nextTick()
  requestAnimationFrame(() => {
    const items = [...(formRoot.value?.querySelectorAll('textarea') || [])]
    items.forEach(resizeTextarea)
    if (tries > 0 && items.some((el) => !el.offsetParent || !el.scrollHeight)) {
      setTimeout(() => resizeAllTextareas(tries - 1), 80)
    }
  })
}


function patch(row, key, value) {
  emit(
    'update:rows',
    props.rows.map((item) => (item === row ? { ...item, [key]: value } : item)),
  )
}

const uniqueKey = (prefix) => `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`
const uniqueFieldId = () => `fld_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`

function renumberRowsInCurrentOrder(rows, previousRows = props.rows) {
  return renumberCalculationRows(rows, previousRows)
}
function clearDescSuggestOnBlur(row) {
  setTimeout(() => {
    if (formulaSuggestKey.value === `${rowKey(row)}:desc`) {
      formulaSuggestKey.value = null
      riskDescriptionDraft.value = ''
    }
  }, 150)
}
function clearFormulaSuggestOnBlur(row) {
  setTimeout(() => {
    if (formulaSuggestKey.value === `${rowKey(row)}:formula`) {
      formulaSuggestKey.value = null
      formulaExpressionDraft.value = ''
    }
  }, 150)
}

function onFormulaExpressionFocus(row, event) {
  formulaExpressionDraft.value = event.target.value
  formulaSuggestCaret.value = event.target.selectionStart
  formulaSuggestKey.value = formulaInputContext(event.target.value, formulaSuggestCaret.value)
    ? `${rowKey(row)}:formula`
    : null
}

function onFormulaExpressionInput(row, event) {
  formulaExpressionDraft.value = event.target.value
  formulaSuggestCaret.value = event.target.selectionStart
  const context = formulaInputContext(event.target.value, formulaSuggestCaret.value)
  formulaSuggestKey.value = context
    ? `${rowKey(row)}:formula`
    : null
  const real = toRealFormula(event.target.value)
  patchFormulaExpression(row, real)
}

function formulaInputContext(value, caret = String(value || '').length) {
  const beforeCaret = String(value || '').slice(0, caret)
  const condition = beforeCaret.match(/@([A-Za-z_][A-Za-z0-9_]*)\s*==\s*([^+\-*/%()<>=!?:\s]*)$/u)
  if (condition) return { type: 'condition', match: condition, query: condition[2] || '' }

  const mention = beforeCaret.match(/([@#])([A-Za-z0-9_]*)$/u)
  return mention ? { type: 'mention', match: mention, query: mention[2] || '' } : null
}

const riskDescriptionSuggestions = (row) => {
  if (formulaSuggestKey.value !== `${rowKey(row)}:desc`) return []
  const context = formulaInputContext(riskDescriptionDraft.value, formulaSuggestCaret.value)
  if (!context) return []

  if (context.type === 'condition') {
    const fieldKey = context.match[1]
    const field = availableFormulaFieldOptions.value.find(
      (option) => option.alias === fieldKey || option.value === fieldKey,
    )
    const options = field?.options?.length
      ? field.options
      : field?.value === 'motorcycle_insurance_type'
        ? insuranceTypeOptions
        : []
    const query = context.query
    const result = options.filter(
      (option) =>
        !query ||
        normalizeFormulaText(`${option.label} ${option.value}`).includes(
          normalizeFormulaText(query),
        ),
    )
    return result
  }

  const query = normalizeFormulaText(context.query)
  const options =
    context.match[1] === '#' ? savedFormulaOptions.value : availableFormulaFieldOptions.value
  return options.filter(
    (option) => !query || normalizeFormulaText(`${option.label} ${option.value}`).includes(query),
  )
}
function onRiskDescriptionInput(row, event) {
  const value = event.target.value
  riskDescriptionDraft.value = value
  formulaSuggestCaret.value = event.target.selectionStart
  const active = Boolean(formulaInputContext(value, formulaSuggestCaret.value))
  formulaSuggestKey.value = active ? `${rowKey(row)}:desc` : null
  patchRiskDescription(row, toRealFormula(value))
}
function onRiskDescriptionFocus(row, event) {
  riskDescriptionDraft.value = event.target.value
  formulaSuggestCaret.value = event.target.selectionStart
  formulaSuggestKey.value = formulaInputContext(event.target.value, formulaSuggestCaret.value)
    ? `${rowKey(row)}:desc`
    : null
}
function insertGroupConditionValue(row, option) {
  const text = riskDescriptionDraft.value
  const context = formulaInputContext(text, formulaSuggestCaret.value)
  if (context?.type !== 'condition') return
  const queryStart = context.match.index + context.match[0].length - context.query.length
  const nextText = `${text.slice(0, queryStart)}${option.value}${text.slice(formulaSuggestCaret.value)}`
  const caret = queryStart + String(option.value).length
  riskDescriptionDraft.value = nextText
  patchRiskDescription(row, toRealFormula(nextText))
  formulaSuggestKey.value = null
  nextTick(() => {
    const el = descTextareaRefs.get(rowKey(row))
    if (el) {
      el.focus()
      el.setSelectionRange(caret, caret)
    }
  })
}
const formulaExpressionSuggestions = (row) => {
  if (formulaSuggestKey.value !== `${rowKey(row)}:formula`) return []
  const context = formulaInputContext(formulaExpressionDraft.value, formulaSuggestCaret.value)
  if (!context) return []

  if (context.type === 'condition') {
    const field = availableFormulaFieldOptions.value.find(
      (option) => option.alias === context.match[1] || option.value === context.match[1],
    )
    const query = normalizeFormulaText(context.query)
    return (field?.options || [])
      .filter(
        (option) =>
          !query || normalizeFormulaText(`${option.label} ${option.value}`).includes(query),
      )
      .map((option) => ({ ...option, conditionValue: true }))
  }

  const query = normalizeFormulaText(context.query)
  const options =
    context.match[1] === '#' ? savedFormulaOptions.value : availableFormulaFieldOptions.value
  return options.filter(
    (o) => !query || normalizeFormulaText(`${o.label} ${o.value}`).includes(query),
  )
}

const formulaIssues = (expression) =>
  /(?:^|[+\-*/%()<>=!?:\s])[@#][A-Za-z0-9_]*$/u.test(String(expression || '').trim())
    ? []
    : issuesFor(expression)
function insertRiskDescriptionField(row, option) {
  const symbol = option.token?.startsWith('#') ? '#' : '@'
  const token = toDisplayFormula(option.token || `${symbol}${option.value}`)
  const { text, caret } = replaceMentionAtCaret(
    riskDescriptionDraft.value,
    token,
    formulaSuggestCaret.value,
  )
  riskDescriptionDraft.value = text
  patchRiskDescription(row, toRealFormula(text))
  formulaSuggestKey.value = null
  nextTick(() => {
    const el = descTextareaRefs.get(rowKey(row))
    if (el) {
      el.focus()
      el.setSelectionRange(caret, caret)
    }
  })
}

function replaceMentionAtCaret(value, replacement, caret) {
  const text = String(value || '')
  const beforeCaret = text.slice(0, caret)
  const match = beforeCaret.match(/[@#][A-Za-z0-9_]*$/u)
  if (!match) return replaceFormulaTail(text, replacement, caret)
  const start = caret - match[0].length
  return {
    text: `${text.slice(0, start)}${replacement}${text.slice(caret)}`,
    caret: start + replacement.length,
  }
}

function pickRiskDescriptionOption(row, option) {
  if (
    formulaInputContext(riskDescriptionDraft.value, formulaSuggestCaret.value)?.type === 'condition'
  ) {
    insertGroupConditionValue(row, option)
  } else {
    insertRiskDescriptionField(row, option)
  }
}
function patchFormulaExpression(row, value) {
  let next = String(value || '').replace(/#{2,}/g, '#')
  const tail = activeFormulaTail(value).trim()
  const query = normalizeFormulaText(tail)
  if (tail && !tail.startsWith('@') && !tail.startsWith('#') && query.length >= 4) {
    const matches = availableFormulaFieldOptions.value.filter((option) =>
      normalizeFormulaText(`${option.label} ${option.value}`).includes(query),
    )
    if (matches.length === 1) next = replaceFormulaTail(value, matches[0].token).text
  }
  patch(row, 'custom_formula_expression', next)
}
function hasGovernmentCondition(row) {
  return /@(?:government_type|government_non_government)\s*==/i.test(
    String(row.custom_formula_expression || ''),
  )
}
function governmentConditionValue(row) {
  return String(row.custom_formula_expression || '').match(
    /@(?:government_type|government_non_government)\s*==\s*"(government|non_government)"/i,
  )?.[1] || ''
}
function setGovernmentCondition(row, value) {
  const current = toRealFormula(row.custom_formula_expression || '@government_type==')
  const next = current.replace(
    /@government_type\s*==\s*(?:"[^"]*"|@[A-Za-z_][A-Za-z0-9_]*)?/i,
    `@government_type==${JSON.stringify(value)}`,
  )
  patch(row, 'custom_formula_expression', next)
}
function patchRiskDescription(row, value) {
  emit(
    'update:rows',
    props.rows.map((item) =>
      item === row
        ? {
            ...item,
            risk_description: value,
            ...(row.row_type === 'group' ? { group_label: value } : {}),
          }
        : item,
    ),
  )
}
function insertFormulaField(row, option) {
  const currentContext = formulaInputContext(
    formulaExpressionDraft.value,
    formulaSuggestCaret.value,
  )
  if (currentContext?.type === 'condition') {
    const value = formulaExpressionDraft.value
    const context = currentContext || formulaInputContext(value, formulaSuggestCaret.value)
    if (context?.type !== 'condition') return
    const queryStart = context.match.index + context.match[0].length - context.query.length
    const replacement = JSON.stringify(String(option.value))
    const text = `${value.slice(0, queryStart)}${replacement}${value.slice(formulaSuggestCaret.value)}`
    const caret = queryStart + replacement.length
    formulaExpressionDraft.value = text
    const real = toRealFormula(text)
    patchFormulaExpression(row, real)
    formulaSuggestKey.value = null
    nextTick(() => {
      const el = formulaTextareaRefs.get(rowKey(row))
      if (el) {
        el.focus()
        el.setSelectionRange(caret, caret)
      }
    })
    return
  }
  const symbol = option.token?.startsWith('#') ? '#' : '@'
  const hasConditionValues = option.options?.length > 0
  const token = toDisplayFormula(option.token || `${symbol}${option.value}`)
  const replacement = hasConditionValues ? `${token}==` : token
  const { text, caret } = replaceMentionAtCaret(
    formulaExpressionDraft.value,
    replacement,
    formulaSuggestCaret.value,
  )
  formulaExpressionDraft.value = text
  patchFormulaExpression(row, toRealFormula(text))
  formulaSuggestCaret.value = caret
  formulaSuggestKey.value = hasConditionValues ? `${rowKey(row)}:formula` : null
  nextTick(() => {
    const el = formulaTextareaRefs.get(rowKey(row))
    if (el) {
      el.focus()
      el.setSelectionRange(caret, caret)
    }
  })
    return
}

function patchSuffix(row, value) {
  const text = String(value || '')
  const letter = text.match(/\p{L}/u)?.[0] || ''
  const suffix = letter + (letter && text.includes(')') ? ')' : '')
  patch(row, 'suffix', suffix)
}
function patchFieldSortOrder(row, value) {
  const nextValue = Number(String(value ?? '').replace(/[^\d]/g, '')) || 0
  sortOrderDirty.value = true
  activeSortRowKey.value = rowKey(row)
  emit('sort-dirty', true)
  emit(
    'update:rows',
    props.rows.map((item) => (item === row ? { ...item, sort_order: nextValue } : item)),
  )
}
function applySortOrder() {
  const targetKey = activeSortRowKey.value
  const targetRow = props.rows.find((row) => rowKey(row) === targetKey)
  const sorted = targetRow
    ? (() => {
        const remaining = props.rows.filter((row) => rowKey(row) !== targetKey)
        const targetSort = Number(targetRow.sort_order || 1)
        let visibleCount = 0
        let insertAt = remaining.length
        for (let index = 0; index < remaining.length; index++) {
          if (remaining[index].row_type === 'group') continue
          visibleCount++
          if (visibleCount >= Math.max(targetSort, 1)) {
            insertAt = index
            break
          }
        }
        return [...remaining.slice(0, insertAt), targetRow, ...remaining.slice(insertAt)]
      })()
    : [...props.rows]
        .map((row, index) => ({ row, index }))
        .sort((a, b) => {
          const ao = Number(a.row.sort_order || 0)
          const bo = Number(b.row.sort_order || 0)
          if (ao !== bo) return ao - bo
          return a.index - b.index
        })
        .map(({ row }) => row)
  const renumbered = renumberRowsInCurrentOrder(sorted)
  sortOrderDirty.value = false
  activeSortRowKey.value = null
  emit('sort-dirty', false)
  emit('update:rows', renumbered)
  emit('reorder:rows', renumbered)
}
function clearSortDirty() {
  sortOrderDirty.value = false
  activeSortRowKey.value = null
  emit('sort-dirty', false)
}
const formulaTypeSelections = ref([])
const rateTypeSelections = ref([])

function normalizedRateType(row) {
  return row.rate_type === 'fixed' ? 'fixed' : 'percent'
}

function normalizedFormulaType(row) {
  return ['none', 'default_value', 'select_formula', 'custom_formula'].includes(
    row.rate_formula_type,
  )
    ? row.rate_formula_type
    : 'none'
}

watch(
  () => props.rows.map(normalizedRateType),
  (types) => {
    rateTypeSelections.value = [...types]
  },
  { immediate: true },
)

watch(
  () => props.rows.map(normalizedFormulaType),
  (types) => {
    formulaTypeSelections.value = [...types]
  },
  { immediate: true },
)

function formulaType(row, rowIndex) {
  return formulaTypeSelections.value[rowIndex] ?? normalizedFormulaType(row)
}

function rateType(row, rowIndex) {
  return rateTypeSelections.value[rowIndex] ?? normalizedRateType(row)
}

function setRateType(rowIndex, value) {
  const nextSelections = [...rateTypeSelections.value]
  nextSelections[rowIndex] = value
  rateTypeSelections.value = nextSelections

  emit(
    'update:rows',
    props.rows.map((item, index) => ({
      ...item,
      ...(index === rowIndex ? { rate_type: value } : {}),
    })),
  )
}
function setRateFormulaType(rowIndex, value) {
  const nextSelections = [...formulaTypeSelections.value]
  nextSelections[rowIndex] = value
  formulaTypeSelections.value = nextSelections

  emit(
    'update:rows',
    props.rows.map((item, index) => ({
      ...item,
      ...(index === rowIndex
        ? {
            rate_formula_type: value,
            selected_formula_key: value === 'select_formula' ? item.selected_formula_key : null,
            custom_formula_expression:
              value === 'custom_formula' ? item.custom_formula_expression : null,
            default_value: value === 'default_value' ? item.default_value : null,
          }
        : {}),
    })),
  )
}

function nextGroupName() {
  const usedNames = new Set(
    props.rows
      .filter((row) => row.row_type === 'group')
      .map((row) => row.group_label || row.risk_description || ''),
  )
  let index = 0
  while (usedNames.has(`Group ${index < 26 ? String.fromCharCode(65 + index) : index + 1}`)) index++
  return `Group ${index < 26 ? String.fromCharCode(65 + index) : index + 1}`
}
function createGroupRows(name = nextGroupName()) {
  const groupKey = uniqueKey('group')
  const groupFieldId = uniqueKey('__group')
  return {
    groupKey,
    rows: [
      {
        field_id: groupFieldId,
        field_key: groupFieldId,
        risk_description: name,
        row_type: 'group',
        group_key: groupKey,
        group_label: name,
        rate: null,
        rate_type: 'percent',
      },
    ],
  }
}
function addGroup() {
  const group = createGroupRows()
  const rows = renumberRowsInCurrentOrder([...props.rows, ...group.rows])
  emit('update:rows', rows)
}
function addRow(
  groupKey = [...props.rows].reverse().find((r) => r.row_type === 'group')?.group_key,
) {
  let rows = [...props.rows]
  if (!groupKey) {
    const group = createGroupRows()
    groupKey = group.groupKey
    rows.push(...group.rows)
  }
  const groupIndex = rows.findIndex((row) => row.row_type === 'group' && row.group_key === groupKey)
  let insertAt = groupIndex >= 0 ? groupIndex + 1 : rows.length
  while (insertAt < rows.length && rows[insertAt].row_type !== 'group') insertAt++
  const fieldId = uniqueFieldId()
  rows.splice(insertAt, 0, {
    field_id: fieldId,
    field_key: fieldId,
    risk_description: '',
    row_type: 'field',
    group_key: groupKey,
    linked_field: '',
    linked_sort_order: null,
    rate: 0,
    rate_type: 'percent',
    rate_formula_type: 'none',
  })
  rows = renumberRowsInCurrentOrder(rows)
  emit('update:rows', rows)
}
function removeRow(row) {
  const rows =
    row.row_type === 'group'
      ? props.rows.filter((item) => item.group_key !== row.group_key)
      : props.rows.filter((item) => item !== row)
  emit('update:rows', renumberRowsInCurrentOrder(rows))
}

defineExpose({ addGroup, addRow, clearSortDirty })

watch(() => props.rows, resizeAllTextareas, { deep: true })

onMounted(() => {
  resizeAllTextareas()
  document.fonts?.ready?.then(resizeAllTextareas)
  resizeObserver = new ResizeObserver(() => resizeAllTextareas())
  if (formRoot.value) resizeObserver.observe(formRoot.value)
})
onBeforeUnmount(() => resizeObserver?.disconnect())
</script>

<template>
  <MarineRates v-if="showMarineRates" @close="showMarineRates = false" />

  <div v-else ref="formRoot" class="space-y-3">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Risk & Premium Rate Setup</p>
        <p class="text-xs text-gray-500">Editable calculation sheet</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="text-sm font-semibold text-sky-600 hover:text-sky-700 dark:text-sky-300"
          @click="formulaHelpOpen = true"
        >
          How to create formula
        </button>
        <AppButton
          v-if="canManageMarineRates"
          type="button"
          variant="success"
          size="sm"
          @click="showMarineRates = true"
        >
          Add/Update Rates
        </AppButton>
      </div>
    </div>

    <div class="w-full overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
      <table
        class="calc-sheet-table min-w-[800px] w-full table-fixed border-collapse bg-white text-sm dark:bg-gray-900"
      >
        <colgroup>
          <col class="w-[7.5rem]" />
          <col class="w-[30%]" />
          <col class="w-[7%]" />
          <col class="w-[40%]" />
          <col class="w-[15%]" />
        </colgroup>
        <thead
          class="bg-gray-100 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
        >
          <tr>
            <th class="sheet-head text-left">Sort No.</th>
            <th class="sheet-head text-left">Risk Description</th>
            <th class="sheet-head text-center">Suffix</th>
            <th class="sheet-head text-left">Premium Rate</th>
            <th class="sheet-head text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <template
            v-for="(row, index) in rows"
            :key="`${row.field_id || row.field_key || 'row'}:${index}`"
          >
            <tr v-if="row.row_type === 'group'" class="bg-sky-50 dark:bg-sky-950/30">
              <td class="cell px-1 py-1 text-xs font-bold uppercase text-sky-700 dark:text-sky-300">
                <div class="flex items-center justify-center gap-1">
                  <span>Group</span>
                  <input
                    :value="row.suffix || ''"
                    type="text"
                    maxlength="2"
                    pattern="\p{L}\)?"
                    aria-label="Group suffix"
                    class="w-9 rounded border border-sky-300 bg-transparent px-1 py-1 text-center normal-case outline-none focus:border-sky-500 dark:border-sky-800"
                    @input="patchSuffix(row, $event.target.value)"
                  />
                </div>
              </td>
              <td colspan="3" class="cell relative p-0">
                <input
                  :ref="
                    (el) => {
                      if (el) descTextareaRefs.set(rowKey(row), el)
                    }
                  "
                  :value="toDisplayFormula(row.risk_description || row.group_label || '')"
                  type="text"
                  class="w-full border-0 bg-transparent px-3 py-2 font-bold text-gray-900 outline-none dark:text-slate-100"
                  @focus="onRiskDescriptionFocus(row, $event)"
                  @blur="clearDescSuggestOnBlur(row)"
                  @input="onRiskDescriptionInput(row, $event)"
                />
                <div
                  v-if="riskDescriptionSuggestions(row).length"
                  class="absolute left-0 right-0 top-full z-20 mt-1 max-h-48 overflow-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
                >
                  <button
                    v-for="option in riskDescriptionSuggestions(row)"
                    :key="option.value"
                    type="button"
                    class="block w-full px-3 py-2 text-left text-sm text-gray-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800"
                    @mousedown.prevent="pickRiskDescriptionOption(row, option)"
                  >
                    <span class="block font-medium">{{ option.label }}</span>
                    <span class="block text-xs text-gray-500 dark:text-slate-400">{{
                      option.token
                    }}</span>
                  </button>
                </div>
              </td>
              <td class="cell px-1 py-1">
                <div class="flex min-w-0 items-center justify-end gap-0.5">
                  <AppButton type="button" variant="secondary" @click="addRow(row.group_key)"
                    >Add Field</AppButton
                  >
                  <AppButton
                    type="button"
                    variant="icon-danger"
                    custom-class="!p-1.5"
                    title="Delete group"
                    @click="removeRow(row)"
                  >
                    <Trash2 class="h-4 w-4" />
                  </AppButton>
                </div>
              </td>
            </tr>

            <tr v-else class="even:bg-gray-50 dark:even:bg-gray-800/30">
              <td class="cell p-0 align-top">
                <div class="flex min-w-0 flex-col items-center gap-1 px-1 py-1.5">
                  <input
                    :value="row.sort_order ?? index + 1"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    aria-label="Sort order"
                    min="1"
                    class="w-full min-w-0 border-0 bg-transparent px-1 py-1 text-center text-gray-900 outline-none [appearance:textfield] dark:text-slate-100 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                    @input="patchFieldSortOrder(row, $event.target.value)"
                  />
                  <button
                    v-if="sortOrderDirty && activeSortRowKey === rowKey(row)"
                    type="button"
                    class="w-full rounded-md bg-emerald-600 px-1.5 py-1 text-[11px] font-semibold leading-tight text-white shadow-sm hover:bg-emerald-700"
                    @click="applySortOrder"
                  >
                    Resort Sort & Save
                  </button>
                </div>
              </td>
              <td class="cell p-0 align-top relative">
                <textarea
                  v-auto-resize
                  :value="toDisplayFormula(row.risk_description)"
                  rows="2"
                  class="w-full resize-none overflow-hidden border-0 bg-transparent px-3 py-2 leading-5 text-gray-900 outline-none dark:text-slate-100"
                  :ref="
                    (el) => {
                      if (el) descTextareaRefs.set(rowKey(row), el)
                    }
                  "
                  @focus="onRiskDescriptionFocus(row, $event)"
                  @blur="clearDescSuggestOnBlur(row)"
                  @input="onRiskDescriptionInput(row, $event)"
                />
                <div
                  v-if="riskDescriptionSuggestions(row).length"
                  class="absolute left-0 right-0 top-full z-20 mt-1 max-h-48 overflow-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
                >
                  <button
                    v-for="option in riskDescriptionSuggestions(row)"
                    :key="option.value"
                    type="button"
                    class="block w-full px-3 py-2 text-left text-sm text-gray-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800"
                    @mousedown.prevent="pickRiskDescriptionOption(row, option)"
                  >
                    <span class="block font-medium">{{ option.label }}</span>
                    <span class="block text-xs text-gray-500 dark:text-slate-400">{{
                      option.token
                    }}</span>
                  </button>
                </div>
              </td>
              <td class="cell p-1 text-center">
                <input
                  :value="row.suffix || ''"
                  type="text"
                  maxlength="2"
                  pattern="\p{L}\)?"
                  aria-label="Premium suffix"
                  class="mx-auto block w-9 rounded border border-slate-300 bg-transparent px-1 py-1 text-center outline-none focus:border-sky-500 dark:border-slate-700"
                  @input="patchSuffix(row, $event.target.value)"
                />
              </td>
              <td class="cell p-0">
                <div class="grid min-w-0 grid-cols-1 gap-1 p-1">
                  <AppSelect
                    :key="`rate-type:${row.field_id || row.field_key || index}:${index}`"
                    :model-value="rateType(row, index)"
                    :options="rateTypeOptions"
                    :searchable="false"
                    :sort-options="false"
                    @update:model-value="setRateType(index, $event)"
                  />
                  <AppSelect
                    :key="`rate-formula-type:${row.field_id || row.field_key || index}:${index}`"
                    :model-value="formulaType(row, index)"
                    :options="rateFormulaTypeOptions"
                    :searchable="false"
                    :sort-options="false"
                    @update:model-value="setRateFormulaType(index, $event)"
                  />
                  <AppSelect
                    v-if="formulaType(row, index) === 'select_formula'"
                    :model-value="row.selected_formula_key"
                    :options="formulaOptions"
                    placeholder="Select formula"
                    @update:model-value="patch(row, 'selected_formula_key', $event)"
                  />
                  <input
                    v-else-if="formulaType(row, index) === 'default_value'"
                    :value="row.default_value"
                    type="text"
                    placeholder="Default value"
                    class="w-full rounded-md border border-slate-200 bg-transparent px-2 py-1.5 text-gray-900 outline-none dark:border-slate-700 dark:text-slate-100"
                    @input="patch(row, 'default_value', $event.target.value)"
                  />
                  <div v-else-if="formulaType(row, index) === 'custom_formula'" class="relative">
                    <AppSelect
                      v-if="hasGovernmentCondition(row)"
                      :model-value="governmentConditionValue(row)"
                      :options="governmentTypeOptions"
                      label="Government Type"
                      placeholder="Select Government / Non Government"
                      :searchable="false"
                      :sort-options="false"
                      @update:model-value="setGovernmentCondition(row, $event)"
                    />
                    <textarea
                      v-auto-resize
                      :ref="
                        (el) => {
                          if (el) formulaTextareaRefs.set(rowKey(row), el)
                        }
                      "
                      :value="toDisplayFormula(row.custom_formula_expression)"
                      rows="1"
                      placeholder="Example: 1.5%*@sum_insured"
                      class="w-full resize-none overflow-hidden rounded-md border border-slate-200 bg-transparent px-2 py-1.5 text-gray-900 outline-none dark:border-slate-700 dark:text-slate-100"
                      @focus="onFormulaExpressionFocus(row, $event)"
                      @blur="clearFormulaSuggestOnBlur(row)"
                      @input="onFormulaExpressionInput(row, $event)"
                    />
                    <p
                      v-for="issue in formulaIssues(row.custom_formula_expression)"
                      :key="issue"
                      class="mt-1 text-xs text-red-600"
                    >
                      {{ issue }}
                    </p>
                    <div
                      v-if="formulaExpressionSuggestions(row).length"
                      class="absolute left-0 right-0 top-full z-20 mt-1 max-h-48 overflow-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900"
                    >
                      <button
                        v-for="option in formulaExpressionSuggestions(row)"
                        :key="option.value"
                        type="button"
                        class="block w-full px-3 py-2 text-left text-sm text-gray-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800"
                        @mousedown.prevent="insertFormulaField(row, option)"
                      >
                        <span class="block font-medium">{{ option.label }}</span>
                        <span class="block text-xs text-gray-500 dark:text-slate-400">{{
                          option.token
                        }}</span>
                      </button>
                    </div>
                  </div>
                  <input
                    v-else
                    :value="row.rate"
                    type="number"
                    step="0.01"
                    placeholder="Rate"
                    class="w-full rounded-md border border-slate-200 bg-transparent px-2 py-1.5 text-gray-900 outline-none dark:border-slate-700 dark:text-slate-100"
                    @input="patch(row, 'rate', $event.target.value)"
                  />
                </div>
              </td>
              <td class="cell px-1 py-1 text-right">
                <AppButton
                  type="button"
                  variant="icon-danger"
                  custom-class="!p-1.5"
                  title="Delete field"
                  @click="removeRow(row)"
                >
                  <Trash2 class="h-4 w-4" />
                </AppButton>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <AppTeleport v-model="formulaHelpOpen" title="How To Create Formula" size="lg">
      <div class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
        <p>
          Use <strong>$</strong> for row amounts and <strong>@</strong> for linked policy fields.
          Row amounts are positive; write + or - in the formula.
        </p>
        <p>
          <strong>Supported operators:</strong> +, -, *, /, %, brackets, and if condition using ? :
        </p>
        <div class="rounded-xl bg-slate-100 p-3 dark:bg-slate-800">
          <p><strong>$1+$2</strong> adds rows 1 and 2.</p>
          <p><strong>$11-$12</strong> subtracts row 12 from row 11.</p>
          <p><strong>$1*$2</strong> multiplies rows 1 and 2.</p>
          <p><strong>$1%$2</strong> returns row 1 modulus row 2.</p>
          <p><strong>(($1+$2)/2)*3</strong> supports row refs and plain numbers.</p>
          <p><strong>1.5%*@sum_insured</strong> calculates 1.5% of Total Declared Value.</p>
          <p>
            <strong>($7-$8)&lt;1000?1000:0</strong> returns 1000 if rows 7 minus 8 is below 1000,
            else 0.
          </p>
          <p>
            <strong>$9==1000?1000:($7-$8)</strong> returns 1000 if row 9 is 1000, else rows 7 minus
            8.
          </p>
        </div>
        <p>
          <strong>Show a row only when a condition is true:</strong> write
          <strong>showif(condition)</strong> at the start of the row's Risk Description. Supports
          &gt;, &lt;, &gt;=, &lt;=, == and !=.
        </p>
        <div class="space-y-2 rounded-xl bg-slate-100 p-3 dark:bg-slate-800">
          <p class="break-words">
            <strong>showif(@total_declared_value_sum_insured&gt;2000000)</strong> थप: बांकी घोषित
            मूल्यको बीमा शुल्क (बाँकी घोषित मूल्यको #cc_wise_premium_more_than_20_lakh प्रतिशत)
          </p>
          <p>
            When false, the row is hidden, its amount is 0, and every formula using it (such as
            <strong>$2</strong>) recalculates with 0. Row references stay the same, so formulas need
            no editing. On a group heading, it hides the whole group.
          </p>
        </div>
        <p>
          For formula-table rules below, choose <strong>Select Formula</strong> and pick its
          heading. For direct calculation from row amounts, choose <strong>Create Formula</strong>.
        </p>
      </div>
    </AppTeleport>
  </div>
</template>

<style scoped>
.cell {
  border: 1px solid rgb(226 232 240);
  padding: 0.5rem 0.75rem;
  min-height: 36px;
}
@media (max-width: 768px) {
  .cell {
    padding: 0.4rem 0.5rem;
  }
}
.sheet-head {
  border: 1px solid rgb(203 213 225);
  padding: 0.5rem 0.75rem;
}
.calc-sheet-table textarea {
  box-sizing: border-box;
}
:global(.dark) .cell {
  border-color: rgb(15 23 42);
}
:global(.dark) .sheet-head {
  border-color: rgb(15 23 42);
}
html.dark .calc-sheet-table .cell,
body.dark .calc-sheet-table .cell,
.dark .calc-sheet-table .cell,
html.dark .calc-sheet-table .sheet-head,
body.dark .calc-sheet-table .sheet-head,
.dark .calc-sheet-table .sheet-head {
  border-color: rgba(51, 65, 85, 0.35) !important;
}
</style>
